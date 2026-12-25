<?php

use App\Awards\AwardService;
use App\Models\UpdateRun;
use App\Updater\ReleaseManifest;
use App\Updater\TufMetadataVerifier;
use App\Updater\UpdateService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('awards:evaluate-time-based', function () {
    $service = new AwardService;
    if (! AwardService::isEnabled()) {
        $this->info('Auszeichnungsmodul ist deaktiviert – übersprungen.');

        return;
    }
    $count = $service->recalculateAll(true, 'core');
    $this->info("Zeitabhängige Auszeichnungen geprüft: {$count} neue Vergaben.");
})->purpose('Prüft zeit- und aktivitätsabhängige Auszeichnungen für Bestandsmitglieder');

Artisan::command('astrabb:update:check {--force : Ignoriert den Cache und prüft sofort}', function (UpdateService $updater) {
    $result = $updater->checkForUpdates((bool) $this->option('force'));
    $status = (string) ($result['status'] ?? 'unknown');
    $this->info("AstraBB Update-Check [{$status}]: Installiert {$result['installed_version']}, Neueste ".($result['latest_version'] ?? '–'));
    if (! empty($result['error'])) {
        $this->error($result['error']);
    }
})->purpose('Prüft den signierten AstraBB-Update-Kanal auf neue kompatible Versionen');

Artisan::command('astrabb:update:recover {--action=status : status|resume|rollback} {--run= : Optionale UpdateRun-ID}', function (UpdateService $updater) {
    $runId = $this->option('run');
    $run = $runId
        ? UpdateRun::find((int) $runId)
        : UpdateRun::query()->whereIn('status', ['running', 'failed'])->latest('id')->first();

    if ($run === null) {
        $this->info('Kein aktiver oder fehlgeschlagener Update-Lauf gefunden.');

        return;
    }

    $action = (string) $this->option('action');
    $this->line("Update-Lauf #{$run->id}: {$run->from_version} → {$run->to_version} | Status: {$run->status} | Schritt: {$run->current_step}");

    if ($action === 'resume') {
        $run = $updater->resumeRun($run);
        $run = $updater->runToCompletion($run);
        $this->info("Ergebnis nach Fortsetzen: {$run->status} (Schritt: {$run->current_step})");
    } elseif ($action === 'rollback') {
        $run = $updater->rollbackRun($run);
        $this->info("Rollback abgeschlossen. Status: {$run->status}");
    }
})->purpose('CLI-Wiederherstellung für unterbrochene oder fehlgeschlagene AstraBB-Updates');

Artisan::command('astrabb:release:manifest {--root= : Projektverzeichnis} {--release-version= : Release-Version} {--out= : Zieldatei für release-manifest.json}', function () {
    $root = (string) ($this->option('root') ?: base_path());
    $version = (string) ($this->option('release-version') ?: config('astrabb.version', '1.0.0'));
    $out = (string) ($this->option('out') ?: rtrim($root, '/\\').DIRECTORY_SEPARATOR.'release-manifest.json');

    $manifest = ReleaseManifest::generate($root, $version);
    file_put_contents($out, (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $this->info('Manifest erstellt: '.$out.' ('.count($manifest['files']).' Kern-Dateien)');
})->purpose('Erzeugt das SHA-256-Dateimanifest (release-manifest.json) für ein AstraBB-Release');

Artisan::command('astrabb:release:keygen {--out= : Ausgabeverzeichnis für getrennte Rollenschlüssel & root.json}', function () {
    $outDir = (string) ($this->option('out') ?: storage_path('app/private/release-keys'));
    if (! is_dir($outDir)) {
        mkdir($outDir, 0700, true);
    }

    $rootKey = TufMetadataVerifier::generateKeyPair();
    $tsKey = TufMetadataVerifier::generateKeyPair();
    $targetsKey = TufMetadataVerifier::generateKeyPair();

    $rootSigned = [
        'spec_version' => '1.0.0',
        'type' => 'root',
        'version' => 1,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+3 years')),
        'consistent_snapshot' => true,
        'keys' => [
            $rootKey['keyid'] => ['keytype' => 'ecdsa', 'scheme' => 'ecdsa-sha2-nistp256', 'keyval' => ['public' => $rootKey['public_pem']]],
            $tsKey['keyid'] => ['keytype' => 'ecdsa', 'scheme' => 'ecdsa-sha2-nistp256', 'keyval' => ['public' => $tsKey['public_pem']]],
            $targetsKey['keyid'] => ['keytype' => 'ecdsa', 'scheme' => 'ecdsa-sha2-nistp256', 'keyval' => ['public' => $targetsKey['public_pem']]],
        ],
        'roles' => [
            'root' => ['keyids' => [$rootKey['keyid']], 'threshold' => 1],
            'timestamp' => ['keyids' => [$tsKey['keyid']], 'threshold' => 1],
            'targets' => ['keyids' => [$targetsKey['keyid']], 'threshold' => 1],
        ],
    ];

    $rootEnvelope = TufMetadataVerifier::signEnvelope($rootSigned, [$rootKey['keyid'] => $rootKey['private_pem']]);
    TufMetadataVerifier::verifyRoot($rootEnvelope);

    // Strictly separate key files by role (NEVER bundle root private key with online CI keys!)
    file_put_contents($outDir.DIRECTORY_SEPARATOR.'root.json', (string) json_encode($rootEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    file_put_contents($outDir.DIRECTORY_SEPARATOR.'offline-root-key.json', (string) json_encode(array_merge(['role' => 'root'], $rootKey), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    file_put_contents($outDir.DIRECTORY_SEPARATOR.'ci-targets-key.json', (string) json_encode(array_merge(['role' => 'targets'], $targetsKey), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    file_put_contents($outDir.DIRECTORY_SEPARATOR.'ci-timestamp-key.json', (string) json_encode(array_merge(['role' => 'timestamp'], $tsKey), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    @chmod($outDir.DIRECTORY_SEPARATOR.'offline-root-key.json', 0600);
    @chmod($outDir.DIRECTORY_SEPARATOR.'ci-targets-key.json', 0600);
    @chmod($outDir.DIRECTORY_SEPARATOR.'ci-timestamp-key.json', 0600);

    $this->info("Getrennte TUF-Schlüsselrollen erzeugt in: {$outDir}");
    $this->line('  1. root.json             -> Öffentlich, nach config/updater-trust/root.json committen');
    $this->line('  2. offline-root-key.json -> NUR OFFLINE aufbewahren (NIEMALS in GitHub Secrets / CI!)');
    $this->line('  3. ci-targets-key.json   -> GitHub Secret ASTRABB_TUF_TARGETS_KEY (nur geschützte Release-Tags)');
    $this->line('  4. ci-timestamp-key.json -> GitHub Secret ASTRABB_TUF_TIMESTAMP_KEY (Release & wöchentlicher Refresh)');
})->purpose('Erzeugt strikt getrennte TUF-ECDSA-P256-Schlüsselrollen (Offline-Root, CI-Targets, CI-Timestamp) & root.json');

Artisan::command('astrabb:release:sign {--release-version=} {--zip=} {--package-url=} {--targets-key=} {--timestamp-key=} {--out-dir=} {--root= : Optionaler Pfad zu root.json zur sofortigen Verifikation} {--min-php=8.3.0} {--min-version=1.0.0} {--notes=}', function () {
    $version = (string) $this->option('release-version');
    $zipPath = (string) $this->option('zip');
    $packageUrl = (string) $this->option('package-url');
    $targetsKeyPath = (string) $this->option('targets-key');
    $timestampKeyPath = (string) $this->option('timestamp-key');
    $outDir = (string) $this->option('out-dir');

    if ($version === '' || ! is_file($zipPath) || $packageUrl === '' || ! is_file($targetsKeyPath) || ! is_file($timestampKeyPath) || $outDir === '') {
        $this->error('Erforderliche Optionen: --release-version, --zip, --package-url, --targets-key, --timestamp-key, --out-dir');

        return 1;
    }

    $targetsKey = json_decode((string) file_get_contents($targetsKeyPath), true);
    $tsKey = json_decode((string) file_get_contents($timestampKeyPath), true);

    // Hard security guard: NEVER accept a root private key or bundled multi-role key file in automated signing
    if (! is_array($targetsKey) || ($targetsKey['role'] ?? '') !== 'targets' || isset($targetsKey['root'])) {
        $this->error('SICHERHEITSVERSTOSS: --targets-key muss ein reiner Targets-Schlüssel (role=targets) sein. Private Root-Schlüssel werden abgelehnt!');

        return 1;
    }
    if (! is_array($tsKey) || ($tsKey['role'] ?? '') !== 'timestamp' || isset($tsKey['root'])) {
        $this->error('SICHERHEITSVERSTOSS: --timestamp-key muss ein reiner Timestamp-Schlüssel (role=timestamp) sein. Private Root-Schlüssel werden abgelehnt!');

        return 1;
    }

    if (! is_dir($outDir)) {
        mkdir($outDir, 0750, true);
    }

    $releases = [];
    $targetsVersion = 1;
    $existingTargetsPath = $outDir.DIRECTORY_SEPARATOR.'targets.json';
    if (is_file($existingTargetsPath)) {
        $prev = json_decode((string) file_get_contents($existingTargetsPath), true);
        if (is_array($prev['signed']['releases'] ?? null)) {
            $releases = array_values(array_filter(
                $prev['signed']['releases'],
                fn ($r) => ($r['version'] ?? '') !== $version
            ));
            $targetsVersion = ((int) ($prev['signed']['version'] ?? 0)) + 1;
        }
    }

    $releases[] = [
        'version' => $version,
        'channel' => 'stable',
        'released_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'min_php' => (string) $this->option('min-php'),
        'min_version' => (string) $this->option('min-version'),
        'required_extensions' => ['openssl', 'zip', 'pdo', 'mbstring'],
        'release_notes' => (string) ($this->option('notes') ?: "AstraBB {$version}"),
        'package_url' => $packageUrl,
        'size' => (int) filesize($zipPath),
        'sha256' => hash_file('sha256', $zipPath),
    ];

    $targetsSigned = [
        'spec_version' => '1.0.0',
        'type' => 'targets',
        'version' => $targetsVersion,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+90 days')),
        'releases' => $releases,
    ];
    $targetsEnvelope = TufMetadataVerifier::signEnvelope($targetsSigned, [$targetsKey['keyid'] => $targetsKey['private_pem']]);
    $rawTargets = (string) json_encode($targetsEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    $tsVersion = 1;
    $existingTsPath = $outDir.DIRECTORY_SEPARATOR.'timestamp.json';
    if (is_file($existingTsPath)) {
        $prevTs = json_decode((string) file_get_contents($existingTsPath), true);
        $tsVersion = ((int) ($prevTs['signed']['version'] ?? 0)) + 1;
    }

    $tsSigned = [
        'spec_version' => '1.0.0',
        'type' => 'timestamp',
        'version' => $tsVersion,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+14 days')),
        'meta' => [
            'targets.json' => [
                'version' => $targetsVersion,
                'length' => strlen($rawTargets),
                'hashes' => ['sha256' => hash('sha256', $rawTargets)],
            ],
        ],
    ];
    $tsEnvelope = TufMetadataVerifier::signEnvelope($tsSigned, [$tsKey['keyid'] => $tsKey['private_pem']]);

    // Optional immediate chain verification against root.json
    $rootPath = (string) ($this->option('root') ?: '');
    if ($rootPath !== '' && is_file($rootPath)) {
        $rootEnv = json_decode((string) file_get_contents($rootPath), true);
        $trustedRoot = TufMetadataVerifier::verifyRoot($rootEnv);
        $verifiedTs = TufMetadataVerifier::verifyTimestamp($tsEnvelope, $trustedRoot);
        TufMetadataVerifier::verifyTargets($rawTargets, $trustedRoot, $verifiedTs);
    }

    file_put_contents($existingTargetsPath, $rawTargets);
    file_put_contents($existingTsPath, (string) json_encode($tsEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    $this->info("Signierte TUF-Metadaten (targets.json v{$targetsVersion}, timestamp.json v{$tsVersion}) in {$outDir} geschrieben.");
})->purpose('Signiert TUF-Metadaten (targets.json & timestamp.json) strikt mit getrennten Targets-/Timestamp-Schlüsseln');

Artisan::command('astrabb:release:refresh-timestamp {--targets=} {--timestamp-key=} {--out=} {--prev-timestamp= : Vorherige timestamp.json für monotone Versionserhöhung} {--root= : Pfad zu root.json zur Kettenprüfung}', function () {
    $targetsPath = (string) $this->option('targets');
    $timestampKeyPath = (string) $this->option('timestamp-key');
    $outPath = (string) $this->option('out');

    if (! is_file($targetsPath) || ! is_file($timestampKeyPath) || $outPath === '') {
        $this->error('Erforderliche Optionen: --targets, --timestamp-key, --out');

        return 1;
    }

    $tsKey = json_decode((string) file_get_contents($timestampKeyPath), true);
    if (! is_array($tsKey) || ($tsKey['role'] ?? '') !== 'timestamp' || isset($tsKey['root']) || isset($tsKey['targets'])) {
        $this->error('SICHERHEITSVERSTOSS: --timestamp-key muss ein reiner Timestamp-Schlüssel (role=timestamp) sein.');

        return 1;
    }

    $rawTargets = (string) file_get_contents($targetsPath);
    $targetsEnv = json_decode($rawTargets, true);
    if (! is_array($targetsEnv) || ! isset($targetsEnv['signed']['version'])) {
        $this->error('targets.json ist ungültig.');

        return 1;
    }

    $tsVersion = 1;
    $prevTsPath = (string) ($this->option('prev-timestamp') ?: '');
    if ($prevTsPath !== '' && is_file($prevTsPath)) {
        $prevTs = json_decode((string) file_get_contents($prevTsPath), true);
        $tsVersion = ((int) ($prevTs['signed']['version'] ?? 0)) + 1;
    }

    $tsSigned = [
        'spec_version' => '1.0.0',
        'type' => 'timestamp',
        'version' => $tsVersion,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+14 days')),
        'meta' => [
            'targets.json' => [
                'version' => (int) $targetsEnv['signed']['version'],
                'length' => strlen($rawTargets),
                'hashes' => ['sha256' => hash('sha256', $rawTargets)],
            ],
        ],
    ];
    $tsEnvelope = TufMetadataVerifier::signEnvelope($tsSigned, [$tsKey['keyid'] => $tsKey['private_pem']]);

    $rootPath = (string) ($this->option('root') ?: '');
    if ($rootPath !== '' && is_file($rootPath)) {
        $rootEnv = json_decode((string) file_get_contents($rootPath), true);
        $trustedRoot = TufMetadataVerifier::verifyRoot($rootEnv);
        $verifiedTs = TufMetadataVerifier::verifyTimestamp($tsEnvelope, $trustedRoot);
        TufMetadataVerifier::verifyTargets($rawTargets, $trustedRoot, $verifiedTs);
    }

    file_put_contents($outPath, (string) json_encode($tsEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $this->info("timestamp.json v{$tsVersion} erneuert (gültig bis {$tsSigned['expires']}).");
})->purpose('Erneuert timestamp.json ohne neuen Release ausschließlich mit dem Timestamp-Schlüssel');

Schedule::command('awards:evaluate-time-based')->daily();
Schedule::command('astrabb:update:check')->daily();
