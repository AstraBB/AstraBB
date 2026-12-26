<?php

namespace App\Updater;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\UpdateRun;
use App\Models\User;
use App\Permissions\PermissionResolver;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Central AstraBB Update Orchestrator & Resumable 10-Phase State Machine.
 */
class UpdateService
{
    protected string $appRoot;

    protected string $storageDir;

    protected SecurePackageDownloader $downloader;

    protected ArchiveInspector $inspector;

    protected UpdateLock $lock;

    protected BackupManager $backup;

    public function __construct(
        ?string $appRoot = null,
        ?string $storageDir = null,
        ?SecurePackageDownloader $downloader = null
    ) {
        $this->appRoot = $appRoot ?? base_path();
        $this->storageDir = $storageDir ?? storage_path('app/private/updater');
        $this->downloader = $downloader ?? new SecurePackageDownloader;
        $this->inspector = new ArchiveInspector;
        $this->lock = new UpdateLock($this->storageDir);
        $this->backup = new BackupManager($this->storageDir.DIRECTORY_SEPARATOR.'backups', $this->appRoot);
    }

    public function codeVersion(): string
    {
        return (string) config('astrabb.version', '1.0.0');
    }

    public function installedVersion(): string
    {
        try {
            if (Schema::hasTable('settings')) {
                $val = Setting::getValue('installed_version');
                if (is_string($val) && $val !== '') {
                    return $val;
                }
            }
        } catch (Throwable) {
            // Fallback
        }

        return $this->codeVersion();
    }

    public function installedAt(): ?string
    {
        try {
            $val = Setting::getValue('installed_at');

            return is_string($val) && $val !== '' ? $val : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function lock(): UpdateLock
    {
        return $this->lock;
    }

    public function backupManager(): BackupManager
    {
        return $this->backup;
    }

    /**
     * Return cached update check without performing a network request on page load.
     *
     * @return array<string, mixed>|null
     */
    public function cachedCheckResult(): ?array
    {
        try {
            $raw = Setting::getValue('last_update_check_result');
            if (! is_string($raw) || $raw === '') {
                return null;
            }
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function lastCheckedAt(): ?string
    {
        try {
            $val = Setting::getValue('last_update_check_at');

            return is_string($val) && $val !== '' ? $val : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function lastSuccessfulCheckAt(): ?string
    {
        try {
            $val = trim((string) Setting::getValue('last_update_check_success_at', ''));
            if ($val !== '') {
                return $val;
            }

            $cached = $this->cachedCheckResult();
            if (is_array($cached) && ($cached['status'] ?? '') !== 'check_failed' && ! empty($cached['checked_at'])) {
                return (string) $cached['checked_at'];
            }

            return null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Read-only TUF metadata version diagnostics for the ACP updater page (Phase 1.1).
     *
     * @return array{root: int, timestamp: int, snapshot: int, targets: int}
     */
    public function tufVersionDiagnostics(): array
    {
        return [
            'root' => (int) Setting::getValue('tuf_root_version', '0'),
            'timestamp' => (int) Setting::getValue('tuf_timestamp_version', '0'),
            'snapshot' => (int) Setting::getValue('tuf_snapshot_version', '0'),
            'targets' => (int) Setting::getValue('tuf_targets_version', '0'),
        ];
    }

    /**
     * Fetch & cryptographically verify TUF metadata (root -> timestamp -> targets)
     * and evaluate available compatible releases.
     *
     * @return array<string, mixed>
     */
    public function checkForUpdates(bool $force = false, ?string $phpVersion = null): array
    {
        if (! $force) {
            $cached = $this->cachedCheckResult();
            $lastAt = $this->lastCheckedAt();
            if ($cached !== null && $lastAt !== null) {
                $ttl = (int) config('astrabb.check_cache_ttl_minutes', 360);
                if (now()->diffInMinutes($lastAt, true) < $ttl) {
                    return $cached;
                }
            }
        }

        $installed = $this->installedVersion();
        $channel = (string) config('astrabb.update_channel', 'stable');

        try {
            $verified = $this->fetchAndVerifyTufMetadata();
            $eval = TufMetadataVerifier::evaluateReleases($verified['targets'], $installed, $channel, $phpVersion);
            $eval['checked_at'] = now()->toIso8601String();
            $eval['channel'] = $channel;
            $eval['source_mode'] = $this->downloader->isLocalTestRepoEnabled() ? 'local_test_repo' : 'official_https';
            $eval['error'] = null;

            Setting::setValue('last_update_check_at', $eval['checked_at'], 'internal');
            Setting::setValue('last_update_check_success_at', $eval['checked_at'], 'internal');
            Setting::setValue('last_update_check_result', (string) json_encode($eval), 'internal');

            return $eval;
        } catch (Throwable $e) {
            $result = [
                'status' => 'check_failed',
                'installed_version' => $installed,
                'latest_version' => null,
                'recommended_release' => null,
                'latest_release' => null,
                'incompatible_reasons' => [],
                'intermediate_version' => null,
                'warnings' => [],
                'releases' => [],
                'checked_at' => now()->toIso8601String(),
                'channel' => $channel,
                'source_mode' => $this->downloader->isLocalTestRepoEnabled() ? 'local_test_repo' : 'official_https',
                'error' => $e->getMessage(),
            ];

            Setting::setValue('last_update_check_at', $result['checked_at'], 'internal');
            Setting::setValue('last_update_check_result', (string) json_encode($result), 'internal');

            return $result;
        }
    }

    /**
     * Comprehensive preflight checks before allowing a one-click update.
     *
     * @param  array<string, mixed>|null  $targetRelease
     * @return array{ok: bool, checks: list<array{key: string, label: string, ok: bool, detail: string, hint: string|null}>, modified_core_files: list<string>}
     */
    public function preflightChecks(?array $targetRelease = null): array
    {
        $checks = [];

        // 1. PHP Version
        $minPhp = (string) ($targetRelease['min_php'] ?? '8.3.0');
        $phpOk = version_compare(PHP_VERSION, $minPhp, '>=');
        $checks[] = [
            'key' => 'php_version',
            'label' => "PHP-Version (>= {$minPhp})",
            'ok' => $phpOk,
            'detail' => 'Aktiv: PHP '.PHP_VERSION,
            'hint' => $phpOk ? null : "Bitte im Hosting-Panel mindestens PHP {$minPhp} aktivieren.",
        ];

        // 2. Required Extensions (OpenSSL + ZipArchive + PDO)
        $neededExts = ['openssl', 'zip', 'pdo', 'mbstring', 'json'];
        $missing = array_values(array_filter($neededExts, fn (string $e): bool => ! extension_loaded($e)));
        $checks[] = [
            'key' => 'extensions',
            'label' => 'PHP-Erweiterungen (OpenSSL, ZIP, PDO)',
            'ok' => $missing === [],
            'detail' => $missing === [] ? 'Alle erforderlichen Erweiterungen geladen' : 'Fehlend: '.implode(', ', $missing),
            'hint' => $missing === [] ? null : 'Aktiviere die fehlenden PHP-Erweiterungen beim Hoster oder nutze das manuelle Update.',
        ];

        // 3. Database Connection
        $dbOk = true;
        $dbDetail = 'Verbindung stabil ('.config('database.default').')';
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $dbOk = false;
            $dbDetail = 'Datenbank nicht erreichbar: '.$e->getMessage();
        }
        $checks[] = [
            'key' => 'database',
            'label' => 'Datenbankverbindung',
            'ok' => $dbOk,
            'detail' => $dbDetail,
            'hint' => $dbOk ? null : 'Prüfe die Datenbank-Zugangsdaten in der .env-Datei.',
        ];

        // 4. Write permissions on core directories + updater storage
        $writeTargets = [
            'app' => $this->appRoot.DIRECTORY_SEPARATOR.'app',
            'resources' => $this->appRoot.DIRECTORY_SEPARATOR.'resources',
            'database/migrations' => $this->appRoot.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations',
            'storage/updater' => $this->storageDir,
        ];
        $unwritable = [];
        foreach ($writeTargets as $label => $path) {
            if (! is_dir($path) && $label === 'storage/updater') {
                @mkdir($path, 0750, true);
            }
            if (! is_dir($path) || ! is_writable($path)) {
                $unwritable[] = $label;
            }
        }
        $checks[] = [
            'key' => 'write_permissions',
            'label' => 'Schreibrechte (Programmdateien & Updater-Speicher)',
            'ok' => $unwritable === [],
            'detail' => $unwritable === [] ? 'Alle Zielpfade beschreibbar' : 'Nicht beschreibbar: '.implode(', ', $unwritable),
            'hint' => $unwritable === [] ? null : 'Dein PHP-Prozess darf Programmdateien nicht ändern. Nutze die manuelle Update-Anleitung (keine unsicheren chmod-777-Rechte vergeben).',
        ];

        // 5. Free Disk Space
        $minFree = (int) config('astrabb.min_free_disk_bytes', 150 * 1024 * 1024);
        $freeBytes = @disk_free_space($this->appRoot);
        $diskOk = $freeBytes === false ? true : ($freeBytes >= $minFree);
        $freeMb = $freeBytes === false ? 'unbekannt' : number_format($freeBytes / 1048576, 0, ',', '.').' MB frei';
        $reqMb = number_format($minFree / 1048576, 0, ',', '.').' MB';
        $checks[] = [
            'key' => 'disk_space',
            'label' => "Freier Speicherplatz (>= {$reqMb})",
            'ok' => $diskOk,
            'detail' => $freeMb,
            'hint' => $diskOk ? null : 'Schaffe mindestens '.$reqMb.' freien Speicherplatz (z. B. alte Backups entfernen), bevor das Update gestartet wird.',
        ];

        // 6. Backup & Restore Capability
        $backupOk = $this->backup->canCreateBackup();
        $checks[] = [
            'key' => 'backup_capability',
            'label' => 'Sicherung & Wiederherstellung (außerhalb Webroot)',
            'ok' => $backupOk,
            'detail' => $backupOk ? 'Konsistentes Datei- & DB-Backup verfügbar' : 'Backup-Pfad nicht beschreibbar oder DB-Treiber nicht unterstützt',
            'hint' => $backupOk ? null : 'Ohne verifizierte Sicherung ist kein automatisches Ein-Klick-Update möglich. Bitte zuerst manuell sichern.',
        ];

        // 7. No parallel update lock active
        $lockFree = ! $this->lock->isLocked();
        $checks[] = [
            'key' => 'update_lock',
            'label' => 'Update-Sperre',
            'ok' => $lockFree,
            'detail' => $lockFree ? 'Keine parallele Update-Operation aktiv' : 'Es läuft bereits ein Update (Sperre aktiv)',
            'hint' => $lockFree ? null : 'Warte auf den Abschluss der laufenden Aktualisierung oder nutze die Wiederaufnahme.',
        ];

        $allOk = ! in_array(false, array_column($checks, 'ok'), true);
        $modifiedCore = ReleaseManifest::detectModifiedCoreFiles($this->appRoot);

        return [
            'ok' => $allOk,
            'checks' => $checks,
            'modified_core_files' => $modifiedCore,
        ];
    }

    /**
     * Start a new resumable 10-phase update run.
     */
    public function startRun(User $actor, string $targetVersion): UpdateRun
    {
        if ($this->lock->isLocked()) {
            throw new RuntimeException('Es läuft bereits ein Update. Parallele Updates sind gesperrt.');
        }

        $installed = $this->installedVersion();
        if (version_compare($targetVersion, $installed, '<=')) {
            throw new RuntimeException("Zielversion {$targetVersion} ist nicht neuer als die installierte Version {$installed} (Downgrade abgelehnt).");
        }

        $run = UpdateRun::create([
            'from_version' => $installed,
            'to_version' => $targetVersion,
            'channel' => (string) config('astrabb.update_channel', 'stable'),
            'status' => 'running',
            'current_step' => 'prepare',
            'step_progress' => [
                'completed_steps' => [],
                'migrations_ran' => false,
                'recovery_token' => bin2hex(random_bytes(24)),
            ],
            'log' => [],
            'started_by_user_id' => $actor->id,
            'started_at' => now(),
        ]);

        $this->lock->acquire($run->id, $actor->id);
        $run->appendLog('prepare', "Update-Lauf #{$run->id} gestartet: {$installed} → {$targetVersion} durch {$actor->name}.");
        $run->save();

        $this->syncActiveRunFile($run);
        AuditLog::record('admin', 'update.start', "Software-Update {$installed} → {$targetVersion} gestartet (Lauf #{$run->id}).", $run);

        return $run;
    }

    /**
     * Execute exactly ONE step of the 10-phase state machine and persist progress.
     * Safe for short Shared-Hosting requests and resumable after browser reload/timeout.
     */
    public function executeNextStep(UpdateRun $run): UpdateRun
    {
        $run->refresh();
        if ($run->isTerminal()) {
            return $run;
        }

        $this->lock->acquire($run->id, $run->started_by_user_id);
        $this->lock->touch($run->id);

        $step = (string) $run->current_step;

        try {
            match ($step) {
                'prepare' => $this->stepPrepare($run),
                'download' => $this->stepDownload($run),
                'verify_stage' => $this->stepVerifyAndStage($run),
                'maintenance' => $this->stepEnableMaintenance($run),
                'backup' => $this->stepCreateBackup($run),
                'swap_files' => $this->stepSwapFiles($run),
                'migrate' => $this->stepMigrate($run),
                'post_process' => $this->stepPostProcess($run),
                'health_check' => $this->stepHealthCheck($run),
                'finalize' => $this->stepFinalize($run),
                default => throw new RuntimeException("Unbekannter Update-Schritt: {$step}"),
            };
        } catch (Throwable $e) {
            $run->status = 'failed';
            $run->error_message = UpdateRun::sanitizeLogMessage($e->getMessage());
            $run->appendLog($step, 'Fehler: '.$e->getMessage(), 'error');
            $run->save();

            // Early steps (before maintenance/swap) leave production untouched and release lock safely
            if (in_array($step, ['prepare', 'download', 'verify_stage'], true)) {
                $this->lock->release($run->id);
                $this->lock->clearActiveRunState();
            } else {
                // Keep maintenance mode active and keep active-run.json for recovery/rollback!
                $this->syncActiveRunFile($run);
            }

            AuditLog::record('admin', 'update.failed', "Update #{$run->id} in Schritt „{$step}“ fehlgeschlagen: ".$run->error_message, $run);
        }

        return $run->fresh() ?? $run;
    }

    /**
     * Execute all remaining steps synchronously (for CLI or automated tests).
     */
    public function runToCompletion(UpdateRun $run): UpdateRun
    {
        $guard = 0;
        while (! $run->isTerminal() && $guard < 15) {
            $run = $this->executeNextStep($run);
            $guard++;
        }

        return $run;
    }

    /**
     * Resume a failed or interrupted run from its last incomplete step.
     */
    public function resumeRun(UpdateRun $run): UpdateRun
    {
        if ($run->status === 'completed' || $run->status === 'rolled_back') {
            return $run;
        }

        $run->status = 'running';
        $run->error_message = null;
        $run->appendLog($run->current_step, 'Update-Lauf wird ab Schritt „'.$run->current_step.'“ fortgesetzt.');
        $run->save();

        $this->lock->acquire($run->id, $run->started_by_user_id);
        $this->syncActiveRunFile($run);

        return $run;
    }

    /**
     * Roll back a failed update using the verified backup (restoring BOTH files and DB if migrations ran).
     */
    public function rollbackRun(UpdateRun $run): UpdateRun
    {
        if (empty($run->backup_path) || ! is_dir($run->backup_path)) {
            throw new RuntimeException('Kein gültiges Backup für die Wiederherstellung vorhanden.');
        }

        $progress = is_array($run->step_progress) ? $run->step_progress : [];
        $restoreDb = (bool) ($progress['migrations_ran'] ?? false) || in_array($run->current_step, ['migrate', 'post_process', 'health_check', 'finalize'], true);

        $this->backup->restoreBackup($run->backup_path, $restoreDb);

        // Clear caches after restore
        try {
            Artisan::call('view:clear');
            Cache::flush();
            PermissionResolver::flushCache();
        } catch (Throwable) {
            // Non-fatal
        }

        // Re-fetch or re-create run state after DB restore
        $existingRun = UpdateRun::find($run->id);
        if ($existingRun !== null) {
            $existingRun->status = 'rolled_back';
            $existingRun->finished_at = now();
            $existingRun->appendLog('rollback', 'Wiederherstellung erfolgreich (Dateien'.($restoreDb ? ' + Datenbank' : '').' auf '.$run->from_version.' zurückgesetzt).');
            $existingRun->save();
            $run = $existingRun;
        }

        // Restore previous maintenance mode state
        $wasOffline = (bool) ($progress['was_offline_before'] ?? false);
        if (! $wasOffline) {
            Setting::setValue('board_offline', '0');
        }

        $this->lock->release($run->id);
        $this->lock->clearActiveRunState();

        AuditLog::record('admin', 'update.rollback', "Update #{$run->id} auf Version {$run->from_version} zurückgerollt.", $run);

        return $run;
    }

    // -------------------------------------------------------------------------
    // 10 State-Machine Steps
    // -------------------------------------------------------------------------

    protected function stepPrepare(UpdateRun $run): void
    {
        $verified = $this->fetchAndVerifyTufMetadata();
        $release = $this->findReleaseInTargets($verified['targets'], $run->to_version);

        $compatErrors = TufMetadataVerifier::checkReleaseCompatibility($release, $run->from_version, PHP_VERSION);
        if ($compatErrors !== []) {
            throw new RuntimeException('Kompatibilitätsprüfung fehlgeschlagen: '.implode(' ', $compatErrors));
        }

        $preflight = $this->preflightChecks($release);
        // Ignore update_lock check here since THIS run holds the lock
        $blocking = array_filter($preflight['checks'], fn (array $c): bool => ! $c['ok'] && $c['key'] !== 'update_lock');
        if ($blocking !== []) {
            $msgs = array_map(fn (array $c): string => $c['label'].': '.$c['detail'], $blocking);
            throw new RuntimeException('Vorabprüfung fehlgeschlagen: '.implode('; ', $msgs));
        }

        $progress = $run->step_progress ?? [];
        $progress['release_meta'] = $release;
        $progress['tuf_versions'] = [
            'root' => $verified['root']['version'],
            'timestamp' => $verified['timestamp']['version'],
            'snapshot' => $verified['snapshot']['version'],
            'targets' => $verified['targets']['version'],
        ];
        $progress['completed_steps'][] = 'prepare';

        $run->step_progress = $progress;
        $run->current_step = 'download';
        $run->appendLog('prepare', "Vorabprüfung bestanden. Signierte Metadaten für {$run->to_version} verifiziert.");
        $run->save();
        $this->syncActiveRunFile($run);
    }

    protected function stepDownload(UpdateRun $run): void
    {
        $progress = $run->step_progress ?? [];
        $release = $progress['release_meta'] ?? null;
        if (! is_array($release) || empty($release['package_url'])) {
            throw new RuntimeException('Keine signierte Paketadresse für den Download vorhanden.');
        }

        $downloadPath = $this->storageDir.DIRECTORY_SEPARATOR.'downloads'.DIRECTORY_SEPARATOR.'run-'.$run->id.'-'.$run->to_version.'.zip';
        $this->downloader->downloadPackage((string) $release['package_url'], $downloadPath);

        $progress['download_path'] = $downloadPath;
        $progress['completed_steps'][] = 'download';

        $run->step_progress = $progress;
        $run->current_step = 'verify_stage';
        $run->appendLog('download', 'Update-Paket in geschützten Bereich geladen ('.number_format((int) filesize($downloadPath), 0, ',', '.').' Bytes).');
        $run->save();
        $this->syncActiveRunFile($run);
    }

    protected function stepVerifyAndStage(UpdateRun $run): void
    {
        $progress = $run->step_progress ?? [];
        $release = (array) ($progress['release_meta'] ?? []);
        $downloadPath = (string) ($progress['download_path'] ?? '');

        // Verify exact size + SHA-256 against signed TUF targets metadata
        TufMetadataVerifier::verifyPackageFile($downloadPath, $release);

        // Extract into isolated staging dir with strict path traversal, symlink, allowlist & manifest checks
        $stagingDir = $this->storageDir.DIRECTORY_SEPARATOR.'staging'.DIRECTORY_SEPARATOR.'run-'.$run->id;
        $staged = $this->inspector->extractAndVerify($downloadPath, $stagingDir);

        $progress['staging_file_count'] = $staged['file_count'];
        $progress['completed_steps'][] = 'verify_stage';

        $run->staging_path = $stagingDir;
        $run->step_progress = $progress;
        $run->current_step = 'maintenance';
        $run->appendLog('verify_stage', "SHA-256, Signatur, Archivpfade und Manifest verifiziert ({$staged['file_count']} Dateien in Staging bereitgestellt). Produktive Dateien unverändert.");
        $run->save();
        $this->syncActiveRunFile($run);
    }

    protected function stepEnableMaintenance(UpdateRun $run): void
    {
        $progress = $run->step_progress ?? [];
        $progress['was_offline_before'] = Setting::getValue('board_offline', '0') === '1';
        $progress['previous_offline_message'] = Setting::getValue('board_offline_message', '');

        Setting::setValue('board_offline', '1');
        Setting::setValue('board_offline_message', "AstraBB wird gerade auf Version {$run->to_version} aktualisiert. Bitte versuche es in wenigen Augenblicken erneut.");

        $progress['completed_steps'][] = 'maintenance';
        $run->step_progress = $progress;
        $run->current_step = 'backup';
        $run->appendLog('maintenance', 'Wartungsmodus aktiviert (Schreibzugriffe gesperrt, ACP-Fortschritt bleibt erreichbar).');
        $run->save();
        $this->syncActiveRunFile($run);
    }

    protected function stepCreateBackup(UpdateRun $run): void
    {
        $stagingDir = (string) $run->staging_path;
        $newManifest = ReleaseManifest::loadFrom($stagingDir);
        if ($newManifest === null) {
            throw new RuntimeException('Staging-Manifest fehlt.');
        }

        $oldManifest = ReleaseManifest::loadFrom($this->appRoot);
        $obsolete = ReleaseManifest::computeObsoleteFiles($oldManifest, $newManifest);

        $affected = array_keys($newManifest['files']);
        $affected = array_values(array_unique(array_merge($affected, $obsolete)));

        $newOnly = [];
        $appRoot = rtrim($this->appRoot, '/\\');
        foreach (array_keys($newManifest['files']) as $rel) {
            $norm = ReleaseManifest::normalizePath((string) $rel);
            $full = $appRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $norm);
            if (! file_exists($full) && ! is_link($full)) {
                $newOnly[] = $norm;
            }
        }
        // Track release-manifest.json as newly created when the pre-update installation did not have one
        $existingManifestPath = $appRoot.DIRECTORY_SEPARATOR.'release-manifest.json';
        if (! file_exists($existingManifestPath) && ! is_link($existingManifestPath)) {
            $newOnly[] = 'release-manifest.json';
        }

        $backupResult = $this->backup->createBackup($run->id, $run->from_version, $affected, $newOnly);

        $progress = $run->step_progress ?? [];
        $progress['obsolete_files'] = $obsolete;
        $progress['backup_summary'] = $backupResult;
        $progress['completed_steps'][] = 'backup';

        $run->backup_path = $backupResult['backup_dir'];
        $run->step_progress = $progress;
        $run->current_step = 'swap_files';
        $run->appendLog('backup', "Konsistente Sicherung erstellt & verifiziert ({$backupResult['file_count']} Dateien + Datenbank).");
        $run->save();
        $this->syncActiveRunFile($run);
    }

    protected function stepSwapFiles(UpdateRun $run): void
    {
        $stagingDir = (string) $run->staging_path;
        $newManifest = ReleaseManifest::loadFrom($stagingDir);
        if ($newManifest === null) {
            throw new RuntimeException('Staging-Manifest für Dateiwechsel nicht gefunden.');
        }

        $appRoot = rtrim($this->appRoot, '/\\');
        $swapped = 0;

        foreach (array_keys($newManifest['files']) as $rel) {
            $norm = ReleaseManifest::normalizePath($rel);
            if (! ReleaseManifest::isAllowed($norm)) {
                throw new RuntimeException("Unzulässiger Zielpfad beim Dateiwechsel blockiert: {$norm}");
            }

            $src = $stagingDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $norm);
            $dst = $appRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $norm);
            $dstDir = dirname($dst);

            if (! is_dir($dstDir) && ! @mkdir($dstDir, 0750, true)) {
                throw new RuntimeException("Zielverzeichnis konnte nicht angelegt werden: {$norm}");
            }

            // Copy to temp file in same directory, then rename for atomic per-file replacement
            $tmpDst = $dst.'.obb-new';
            if (! @copy($src, $tmpDst)) {
                @unlink($tmpDst);
                throw new RuntimeException("Datei konnte nicht nach {$norm} kopiert werden.");
            }
            if (! @rename($tmpDst, $dst)) {
                // Windows fallback if file handle busy
                if (! @copy($tmpDst, $dst)) {
                    @unlink($tmpDst);
                    throw new RuntimeException("Datei konnte nicht ersetzt werden: {$norm}");
                }
                @unlink($tmpDst);
            }
            $swapped++;
        }

        // Write updated release-manifest.json
        $stagedManifest = $stagingDir.DIRECTORY_SEPARATOR.'release-manifest.json';
        if (is_file($stagedManifest)) {
            @copy($stagedManifest, $appRoot.DIRECTORY_SEPARATOR.'release-manifest.json');
        }

        // Delete ONLY explicitly obsolete core files from manifest diff (never unknown local files)
        $progress = $run->step_progress ?? [];
        $removed = 0;
        foreach ((array) ($progress['obsolete_files'] ?? []) as $oldRel) {
            $norm = ReleaseManifest::normalizePath((string) $oldRel);
            if (! ReleaseManifest::isAllowed($norm)) {
                continue;
            }
            $full = $appRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $norm);
            if (is_file($full) && @unlink($full)) {
                $removed++;
            }
        }

        $progress['swapped_files'] = $swapped;
        $progress['removed_obsolete_files'] = $removed;
        $progress['completed_steps'][] = 'swap_files';

        $run->step_progress = $progress;
        $run->current_step = 'migrate';
        $run->appendLog('swap_files', "Dateiwechsel abgeschlossen ({$swapped} Dateien aktualisiert, {$removed} veraltete Kern-Dateien entfernt).");
        $run->save();
        $this->syncActiveRunFile($run);
    }

    protected function stepMigrate(UpdateRun $run): void
    {
        $progress = $run->step_progress ?? [];
        $progress['migrations_ran'] = true;
        $run->step_progress = $progress;
        $run->save();
        $this->syncActiveRunFile($run);

        // Run ONLY pending migrations from the target root (NEVER migrate:fresh or migrate:reset)
        $migrationsDir = rtrim($this->appRoot, '/\\').DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations';
        $params = ['--force' => true];
        if (realpath($this->appRoot) !== realpath(base_path()) && is_dir($migrationsDir)) {
            $params['--path'] = $migrationsDir;
            $params['--realpath'] = true;
        }

        $exitCode = Artisan::call('migrate', $params);
        $output = trim(Artisan::output());
        if ($exitCode !== 0) {
            throw new RuntimeException('Datenbankmigration fehlgeschlagen (Exit '.$exitCode.'): '.$output);
        }

        // Run idempotent versioned upgrade steps
        $upgradeSteps = UpgradeStepRegistry::runPending($run->to_version);

        $progress['migration_output'] = $output;
        $progress['upgrade_steps_executed'] = $upgradeSteps;
        $progress['completed_steps'][] = 'migrate';

        $run->step_progress = $progress;
        $run->current_step = 'post_process';
        $run->appendLog('migrate', 'Ausstehende Migrationen erfolgreich angewendet.'.($upgradeSteps !== [] ? ' Upgrade-Schritte: '.implode(', ', $upgradeSteps) : ''));
        $run->save();
        $this->syncActiveRunFile($run);
    }

    protected function stepPostProcess(UpdateRun $run): void
    {
        try {
            Artisan::call('view:clear');
            Artisan::call('route:clear');
            Artisan::call('config:clear');
        } catch (Throwable) {
            // Best effort
        }

        Cache::flush();
        PermissionResolver::flushCache();

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        $progress = $run->step_progress ?? [];
        $progress['completed_steps'][] = 'post_process';

        $run->step_progress = $progress;
        $run->current_step = 'health_check';
        $run->appendLog('post_process', 'Laravel-Caches geleert und OPcache aktualisiert.');
        $run->save();
        $this->syncActiveRunFile($run);
    }

    protected function stepHealthCheck(UpdateRun $run): void
    {
        // 1. Database reachable
        DB::connection()->getPdo();

        // 2. Compiled frontend manifest exists in target root
        $assetManifest = rtrim($this->appRoot, '/\\').DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'build'.DIRECTORY_SEPARATOR.'manifest.json';
        if (! is_file($assetManifest)) {
            throw new RuntimeException('Gesundheitsprüfung fehlgeschlagen: Kompilierte Frontend-Assets (public/build/manifest.json) fehlen.');
        }

        // 3. Core autoloader & config readable
        $configFile = rtrim($this->appRoot, '/\\').DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'astrabb.php';
        if (! is_file($configFile)) {
            throw new RuntimeException('Gesundheitsprüfung fehlgeschlagen: config/astrabb.php fehlt.');
        }

        // 4. Verify core routes exist in router (zero test data created!)
        $router = app('router');
        if (! $router->has('forum.index') || ! $router->has('acp.updates.index')) {
            throw new RuntimeException('Gesundheitsprüfung fehlgeschlagen: Zentrale Foren- oder ACP-Routen fehlen.');
        }

        $progress = $run->step_progress ?? [];
        $progress['completed_steps'][] = 'health_check';

        $run->step_progress = $progress;
        $run->current_step = 'finalize';
        $run->appendLog('health_check', 'Gesundheitsprüfung bestanden (Code, Datenbank, Assets und Routen intakt).');
        $run->save();
        $this->syncActiveRunFile($run);
    }

    protected function stepFinalize(UpdateRun $run): void
    {
        $progress = $run->step_progress ?? [];

        // Persist newly installed version + monotonic TUF metadata versions
        Setting::setValue('installed_version', $run->to_version, 'internal');
        Setting::setValue('installed_at', now()->toIso8601String(), 'internal');

        $tufVers = (array) ($progress['tuf_versions'] ?? []);
        if (! empty($tufVers['root'])) {
            Setting::setValue('tuf_root_version', (string) $tufVers['root'], 'internal');
        }
        if (! empty($tufVers['timestamp'])) {
            Setting::setValue('tuf_timestamp_version', (string) $tufVers['timestamp'], 'internal');
        }
        if (! empty($tufVers['snapshot'])) {
            Setting::setValue('tuf_snapshot_version', (string) $tufVers['snapshot'], 'internal');
        }
        if (! empty($tufVers['targets'])) {
            Setting::setValue('tuf_targets_version', (string) $tufVers['targets'], 'internal');
        }

        // Exit maintenance mode (unless forum was already intentionally offline before update)
        $wasOffline = (bool) ($progress['was_offline_before'] ?? false);
        if (! $wasOffline) {
            Setting::setValue('board_offline', '0');
            if (isset($progress['previous_offline_message'])) {
                Setting::setValue('board_offline_message', (string) $progress['previous_offline_message']);
            }
        }

        // Clean up temporary staging & downloaded ZIP (backup is preserved!)
        if (! empty($run->staging_path) && is_dir($run->staging_path)) {
            ArchiveInspector::deleteDirectory($run->staging_path);
        }
        if (! empty($progress['download_path']) && is_file((string) $progress['download_path'])) {
            @unlink((string) $progress['download_path']);
        }

        $progress['completed_steps'][] = 'finalize';
        $run->step_progress = $progress;
        $run->status = 'completed';
        $run->finished_at = now();
        $run->appendLog('finalize', "Update auf AstraBB {$run->to_version} erfolgreich abgeschlossen! Wartungsmodus beendet, Sperre gelöst.");
        $run->save();

        // Clear cached update result so next view reflects up-to-date status
        Setting::setValue('last_update_check_result', '', 'internal');

        $this->lock->release($run->id);
        $this->lock->clearActiveRunState();

        AuditLog::record('admin', 'update.completed', "AstraBB erfolgreich von {$run->from_version} auf {$run->to_version} aktualisiert.", $run);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Fetch and cryptographically verify the complete 4-role TUF chain:
     * Root (including sequential N -> N+1 rotation) -> Timestamp -> Snapshot -> Targets.
     *
     * @return array{root: array<string, mixed>, timestamp: array<string, mixed>, snapshot: array<string, mixed>, targets: array<string, mixed>}
     */
    protected function fetchAndVerifyTufMetadata(): array
    {
        $trustPath = (string) config('astrabb.trust_root_path', base_path('config/updater-trust/root.json'));
        if (! is_file($trustPath)) {
            throw new RuntimeException('Vertrauensanker (config/updater-trust/root.json) wurde nicht gefunden.');
        }

        $localRootEnvelope = json_decode((string) file_get_contents($trustPath), true);
        if (! is_array($localRootEnvelope)) {
            throw new RuntimeException('Lokaler Vertrauensanker (root.json) ist kein gültiges JSON.');
        }

        // Load previously rotated trusted root if persisted and newer than bundled root.json
        $persistedRootPath = $this->storageDir.DIRECTORY_SEPARATOR.'trusted-root.json';
        if (is_file($persistedRootPath)) {
            $persistedEnv = json_decode((string) file_get_contents($persistedRootPath), true);
            if (
                is_array($persistedEnv)
                && (int) ($persistedEnv['signed']['version'] ?? 0) > (int) ($localRootEnvelope['signed']['version'] ?? 0)
            ) {
                $localRootEnvelope = $persistedEnv;
            }
        }

        $minRootVer = (int) Setting::getValue('tuf_root_version', '1');
        // During rotation, an old root may be expired; final root expiry is enforced after rotation loop (TUF 1.0 §5.3.10)
        $trustedRoot = TufMetadataVerifier::verifyRoot($localRootEnvelope, null, $minRootVer, null, false);
        $initialRoot = $trustedRoot;
        $rotated = false;
        $latestRootEnvelope = $localRootEnvelope;

        // Sequential root rotation: fetch (N+1).root.json up to a bounded step limit
        $maxRotations = 20;
        for ($step = 0; $step < $maxRotations; $step++) {
            $nextVer = ((int) $trustedRoot['version']) + 1;
            $remoteRootRaw = null;
            try {
                $remoteRootRaw = $this->downloader->fetchMetadataFile("{$nextVer}.root.json");
            } catch (Throwable) {
                // Fallback: check unprefixed root.json only if its version is strictly > current
                try {
                    $fallbackRaw = $this->downloader->fetchMetadataFile('root.json');
                    $fallbackEnv = json_decode($fallbackRaw, true);
                    $fallbackVer = is_array($fallbackEnv) ? (int) ($fallbackEnv['signed']['version'] ?? 0) : 0;
                    if ($fallbackVer > (int) $trustedRoot['version']) {
                        $remoteRootRaw = $fallbackRaw;
                    }
                } catch (Throwable) {
                    // No newer root published
                }
            }

            if ($remoteRootRaw === null) {
                break;
            }

            $remoteRootEnvelope = json_decode($remoteRootRaw, true);
            if (! is_array($remoteRootEnvelope)) {
                throw new RuntimeException("Rotierte Root-Metadaten ({$nextVer}.root.json) sind kein gültiges JSON.");
            }

            // Enforces sequential N -> N+1 and verifies under BOTH old & new root thresholds
            $trustedRoot = TufMetadataVerifier::verifyRoot($remoteRootEnvelope, $trustedRoot, $nextVer, null, false);
            $latestRootEnvelope = $remoteRootEnvelope;
            $rotated = true;
        }

        // TUF 1.0 §5.3.10: Final trusted root MUST NOT be expired
        $trustedRoot = TufMetadataVerifier::verifyRoot($latestRootEnvelope, null, (int) $trustedRoot['version'], null, true);

        if ($rotated) {
            if (! is_dir($this->storageDir)) {
                @mkdir($this->storageDir, 0750, true);
            }
            @file_put_contents($persistedRootPath, (string) json_encode($latestRootEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            Setting::setValue('tuf_root_version', (string) $trustedRoot['version'], 'internal');

            // TUF 1.0 §5.3.11: Reset timestamp/snapshot rollback counters if online role keys changed
            if (TufMetadataVerifier::didOnlineRolesRotate($initialRoot, $trustedRoot)) {
                Setting::setValue('tuf_timestamp_version', '0', 'internal');
                Setting::setValue('tuf_snapshot_version', '0', 'internal');
            }
        }

        $consistentSnapshot = (bool) ($trustedRoot['consistent_snapshot'] ?? true);

        // Step 2: Verify timestamp.json
        $minTsVer = (int) Setting::getValue('tuf_timestamp_version', '0') ?: null;
        $rawTimestamp = $this->downloader->fetchMetadataFile('timestamp.json');
        $tsEnvelope = json_decode($rawTimestamp, true);
        if (! is_array($tsEnvelope)) {
            throw new RuntimeException('timestamp.json ist kein gültiges JSON.');
        }
        $verifiedTimestamp = TufMetadataVerifier::verifyTimestamp($tsEnvelope, $trustedRoot, $minTsVer);

        // Step 3: Verify snapshot.json (version-prefixed when consistent_snapshot is true)
        $snapshotVersion = (int) ($verifiedTimestamp['meta']['snapshot.json']['version'] ?? 0);
        $snapshotFilename = $consistentSnapshot ? "{$snapshotVersion}.snapshot.json" : 'snapshot.json';
        $minSnapshotVer = (int) Setting::getValue('tuf_snapshot_version', '0') ?: null;
        $rawSnapshot = $this->downloader->fetchMetadataFile($snapshotFilename);
        $verifiedSnapshot = TufMetadataVerifier::verifySnapshot($rawSnapshot, $trustedRoot, $verifiedTimestamp, $minSnapshotVer);

        // Step 4: Verify targets.json (version-prefixed when consistent_snapshot is true)
        $targetsVersion = (int) ($verifiedSnapshot['meta']['targets.json']['version'] ?? 0);
        $targetsFilename = $consistentSnapshot ? "{$targetsVersion}.targets.json" : 'targets.json';
        $minTargetsVer = (int) Setting::getValue('tuf_targets_version', '0') ?: null;
        $rawTargets = $this->downloader->fetchMetadataFile($targetsFilename);
        $verifiedTargets = TufMetadataVerifier::verifyTargets($rawTargets, $trustedRoot, $verifiedSnapshot, $minTargetsVer);

        // Persist verified monotonic metadata versions (anti-rollback across checks)
        Setting::setValue('tuf_root_version', (string) $trustedRoot['version'], 'internal');
        Setting::setValue('tuf_timestamp_version', (string) $verifiedTimestamp['version'], 'internal');
        Setting::setValue('tuf_snapshot_version', (string) $verifiedSnapshot['version'], 'internal');
        Setting::setValue('tuf_targets_version', (string) $verifiedTargets['version'], 'internal');

        return [
            'root' => $trustedRoot,
            'timestamp' => $verifiedTimestamp,
            'snapshot' => $verifiedSnapshot,
            'targets' => $verifiedTargets,
        ];
    }

    /**
     * @param  array<string, mixed>  $targetsSigned
     * @return array<string, mixed>
     */
    protected function findReleaseInTargets(array $targetsSigned, string $version): array
    {
        foreach ((array) ($targetsSigned['releases'] ?? []) as $rel) {
            if (is_array($rel) && (string) ($rel['version'] ?? '') === $version) {
                return $rel;
            }
        }

        throw new RuntimeException("Zielversion {$version} ist in den signierten Release-Metadaten nicht vorhanden.");
    }

    protected function syncActiveRunFile(UpdateRun $run): void
    {
        $progress = is_array($run->step_progress) ? $run->step_progress : [];

        $this->lock->writeActiveRunState([
            'run_id' => $run->id,
            'from_version' => $run->from_version,
            'to_version' => $run->to_version,
            'status' => $run->status,
            'current_step' => $run->current_step,
            'backup_path' => $run->backup_path,
            'migrations_ran' => (bool) ($progress['migrations_ran'] ?? false),
            'recovery_token_hash' => hash('sha256', (string) ($progress['recovery_token'] ?? '')),
            'expires_at' => time() + 7200, // 2 hours
            'app_root' => $this->appRoot,
            'updated_at' => time(),
        ]);
    }
}
