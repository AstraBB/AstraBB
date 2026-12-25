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

Artisan::command('astrabb:release:keygen {--out= : Ausgabeverzeichnis für getrennte Rollenschlüssel & root.json} {--force : Bestehende Schlüsseldateien ausdrücklich überschreiben}', function () {
    $outDir = (string) ($this->option('out') ?: storage_path('app/private/release-keys'));
    $force = (bool) $this->option('force');

    if (! is_dir($outDir)) {
        mkdir($outDir, 0700, true);
    }

    $targetFiles = [
        'root.json',
        '1.root.json',
        'offline-root-key.json',
        'ci-targets-key.json',
        'ci-snapshot-key.json',
        'ci-timestamp-key.json',
    ];

    if (! $force) {
        $existing = array_values(array_filter(
            $targetFiles,
            fn (string $f): bool => is_file($outDir.DIRECTORY_SEPARATOR.$f)
        ));
        if ($existing !== []) {
            $this->error('ABBRUCH: Vorhandene Schlüssel-/Root-Dateien im Zielverzeichnis werden nicht überschrieben: '.implode(', ', $existing).'. Nutze --force nur bewusst in einer Testumgebung!');

            return 1;
        }
    }

    $rootKey = TufMetadataVerifier::generateKeyPair();
    $tsKey = TufMetadataVerifier::generateKeyPair();
    $snapshotKey = TufMetadataVerifier::generateKeyPair();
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
            $snapshotKey['keyid'] => ['keytype' => 'ecdsa', 'scheme' => 'ecdsa-sha2-nistp256', 'keyval' => ['public' => $snapshotKey['public_pem']]],
            $targetsKey['keyid'] => ['keytype' => 'ecdsa', 'scheme' => 'ecdsa-sha2-nistp256', 'keyval' => ['public' => $targetsKey['public_pem']]],
        ],
        'roles' => [
            'root' => ['keyids' => [$rootKey['keyid']], 'threshold' => 1],
            'timestamp' => ['keyids' => [$tsKey['keyid']], 'threshold' => 1],
            'snapshot' => ['keyids' => [$snapshotKey['keyid']], 'threshold' => 1],
            'targets' => ['keyids' => [$targetsKey['keyid']], 'threshold' => 1],
        ],
    ];

    $rootEnvelope = TufMetadataVerifier::signEnvelope($rootSigned, [$rootKey['keyid'] => $rootKey['private_pem']]);
    TufMetadataVerifier::verifyRoot($rootEnvelope);

    $rootJson = (string) json_encode($rootEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    // Strictly separate key files by role (NEVER bundle root private key with online CI keys!)
    file_put_contents($outDir.DIRECTORY_SEPARATOR.'root.json', $rootJson);
    file_put_contents($outDir.DIRECTORY_SEPARATOR.'1.root.json', $rootJson);
    file_put_contents($outDir.DIRECTORY_SEPARATOR.'offline-root-key.json', (string) json_encode(array_merge(['role' => 'root'], $rootKey), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    file_put_contents($outDir.DIRECTORY_SEPARATOR.'ci-targets-key.json', (string) json_encode(array_merge(['role' => 'targets'], $targetsKey), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    file_put_contents($outDir.DIRECTORY_SEPARATOR.'ci-snapshot-key.json', (string) json_encode(array_merge(['role' => 'snapshot'], $snapshotKey), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    file_put_contents($outDir.DIRECTORY_SEPARATOR.'ci-timestamp-key.json', (string) json_encode(array_merge(['role' => 'timestamp'], $tsKey), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    @chmod($outDir.DIRECTORY_SEPARATOR.'offline-root-key.json', 0600);
    @chmod($outDir.DIRECTORY_SEPARATOR.'ci-targets-key.json', 0600);
    @chmod($outDir.DIRECTORY_SEPARATOR.'ci-snapshot-key.json', 0600);
    @chmod($outDir.DIRECTORY_SEPARATOR.'ci-timestamp-key.json', 0600);

    $this->info("Getrennte 4-Rollen-TUF-Schlüssel erzeugt in: {$outDir}");
    $this->line('  1. root.json / 1.root.json -> Öffentlich, nach config/updater-trust/root.json committen');
    $this->line('  2. offline-root-key.json   -> NUR OFFLINE aufbewahren (NIEMALS in GitHub Secrets / CI!)');
    $this->line('  3. ci-targets-key.json     -> GitHub Environment Secret ASTRABB_TUF_TARGETS_KEY');
    $this->line('  4. ci-snapshot-key.json    -> GitHub Environment Secret ASTRABB_TUF_SNAPSHOT_KEY');
    $this->line('  5. ci-timestamp-key.json   -> GitHub Environment Secret ASTRABB_TUF_TIMESTAMP_KEY');

    return 0;
})->purpose('Erzeugt strikt getrennte 4-Rollen-TUF-Schlüssel (Offline-Root, Targets, Snapshot, Timestamp) & root.json');

Artisan::command('astrabb:release:rotate-root {--current-root=} {--old-root-key=} {--out=} {--rotate-root} {--rotate-targets} {--rotate-snapshot} {--rotate-timestamp} {--expires-years=3} {--force}', function () {
    $currentRootPath = (string) $this->option('current-root');
    $oldRootKeyPath = (string) $this->option('old-root-key');
    $outDir = (string) $this->option('out');

    if (! is_file($currentRootPath) || ! is_file($oldRootKeyPath) || $outDir === '') {
        $this->error('Erforderliche Optionen: --current-root, --old-root-key, --out');

        return 1;
    }

    $oldRootEnv = json_decode((string) file_get_contents($currentRootPath), true);
    $oldRootKey = json_decode((string) file_get_contents($oldRootKeyPath), true);
    if (! is_array($oldRootEnv) || ! is_array($oldRootKey) || ($oldRootKey['role'] ?? '') !== 'root') {
        $this->error('Ungültige Root-Datei oder --old-root-key (role=root erforderlich).');

        return 1;
    }

    $oldSigned = TufMetadataVerifier::verifyRoot($oldRootEnv, null, null, null, false);
    $nextVersion = ((int) $oldSigned['version']) + 1;

    if (! is_dir($outDir)) {
        mkdir($outDir, 0700, true);
    }

    $nextRootFile = $outDir.DIRECTORY_SEPARATOR."{$nextVersion}.root.json";
    if (! (bool) $this->option('force') && is_file($nextRootFile)) {
        $this->error("ABBRUCH: {$nextRootFile} existiert bereits. Nutze --force zum Überschreiben.");

        return 1;
    }

    $newKeys = (array) $oldSigned['keys'];
    $newRoles = (array) $oldSigned['roles'];
    $signWith = [$oldRootKey['keyid'] => $oldRootKey['private_pem']];
    $generatedFiles = [];

    $roleMap = [
        'root' => ['opt' => 'rotate-root', 'file' => "offline-root-key-v{$nextVersion}.json"],
        'targets' => ['opt' => 'rotate-targets', 'file' => "ci-targets-key-v{$nextVersion}.json"],
        'snapshot' => ['opt' => 'rotate-snapshot', 'file' => "ci-snapshot-key-v{$nextVersion}.json"],
        'timestamp' => ['opt' => 'rotate-timestamp', 'file' => "ci-timestamp-key-v{$nextVersion}.json"],
    ];

    foreach ($roleMap as $role => $cfg) {
        if (! (bool) $this->option($cfg['opt'])) {
            continue;
        }
        $kp = TufMetadataVerifier::generateKeyPair();
        $newKeys[$kp['keyid']] = [
            'keytype' => 'ecdsa',
            'scheme' => 'ecdsa-sha2-nistp256',
            'keyval' => ['public' => $kp['public_pem']],
        ];
        $newRoles[$role] = [
            'keyids' => [$kp['keyid']],
            'threshold' => 1,
        ];
        if ($role === 'root') {
            $signWith[$kp['keyid']] = $kp['private_pem'];
        }
        $keyFile = $outDir.DIRECTORY_SEPARATOR.$cfg['file'];
        file_put_contents($keyFile, (string) json_encode(array_merge(['role' => $role], $kp), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        @chmod($keyFile, 0600);
        $generatedFiles[] = $cfg['file'];
    }

    // Prune unused keys no longer referenced by any active role
    $activeKeyIds = [];
    foreach ($newRoles as $rDef) {
        foreach ((array) ($rDef['keyids'] ?? []) as $kid) {
            $activeKeyIds[$kid] = true;
        }
    }
    $newKeys = array_intersect_key($newKeys, $activeKeyIds);

    $years = max(1, (int) $this->option('expires-years'));
    $newRootSigned = [
        'spec_version' => '1.0.0',
        'type' => 'root',
        'version' => $nextVersion,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime("+{$years} years")),
        'consistent_snapshot' => (bool) ($oldSigned['consistent_snapshot'] ?? true),
        'keys' => $newKeys,
        'roles' => $newRoles,
    ];

    $newRootEnvelope = TufMetadataVerifier::signEnvelope($newRootSigned, $signWith);
    // Strict TUF N -> N+1 rotation verification (old + new root thresholds)
    TufMetadataVerifier::verifyRoot($newRootEnvelope, $oldSigned, $nextVersion);

    $json = (string) json_encode($newRootEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    file_put_contents($nextRootFile, $json);
    file_put_contents($outDir.DIRECTORY_SEPARATOR.'root.json', $json);

    $this->info("Root-Rotation v{$oldSigned['version']} → v{$nextVersion} erfolgreich erzeugt und verifiziert.");
    if ($generatedFiles !== []) {
        $this->line('Neue Schlüsseldateien: '.implode(', ', $generatedFiles));
    }

    return 0;
})->purpose('Rotiert TUF-Root- und/oder Online-Rollenschlüssel offline mit N -> N+1 Kettenprüfung');

Artisan::command('astrabb:release:sign {--release-version=} {--zip=} {--package-url=} {--targets-key=} {--snapshot-key=} {--timestamp-key=} {--out-dir=} {--root= : Pfad zu root.json (Pflicht zur Kettenprüfung)} {--min-php=8.3.0} {--min-version=1.0.0} {--notes=} {--initial : Erstveröffentlichung ohne vorherige Metadatenhistorie zulassen} {--allow-expired-previous : Abgelaufene Vormetadaten bei Notfall-Wiederherstellung zulassen}', function () {
    $version = (string) $this->option('release-version');
    $zipPath = (string) $this->option('zip');
    $packageUrl = (string) $this->option('package-url');
    $targetsKeyPath = (string) $this->option('targets-key');
    $snapshotKeyPath = (string) $this->option('snapshot-key');
    $timestampKeyPath = (string) $this->option('timestamp-key');
    $outDir = (string) $this->option('out-dir');
    $rootPath = (string) ($this->option('root') ?: config('astrabb.trust_root_path', base_path('config/updater-trust/root.json')));

    if (
        $version === ''
        || ! is_file($zipPath)
        || $packageUrl === ''
        || ! is_file($targetsKeyPath)
        || ! is_file($snapshotKeyPath)
        || ! is_file($timestampKeyPath)
        || $outDir === ''
        || ! is_file($rootPath)
    ) {
        $this->error('Erforderliche Optionen: --release-version, --zip, --package-url, --targets-key, --snapshot-key, --timestamp-key, --out-dir, --root');

        return 1;
    }

    $targetsKey = json_decode((string) file_get_contents($targetsKeyPath), true);
    $snapshotKey = json_decode((string) file_get_contents($snapshotKeyPath), true);
    $tsKey = json_decode((string) file_get_contents($timestampKeyPath), true);

    // Hard security guards: NEVER accept root private keys or bundled multi-role key files
    foreach ([
        ['data' => $targetsKey, 'role' => 'targets', 'opt' => '--targets-key'],
        ['data' => $snapshotKey, 'role' => 'snapshot', 'opt' => '--snapshot-key'],
        ['data' => $tsKey, 'role' => 'timestamp', 'opt' => '--timestamp-key'],
    ] as $check) {
        $k = $check['data'];
        if (! is_array($k) || ($k['role'] ?? '') !== $check['role'] || isset($k['root']) || empty($k['keyid']) || empty($k['private_pem'])) {
            $this->error("SICHERHEITSVERSTOSS: {$check['opt']} muss ein reiner {$check['role']}-Schlüssel (role={$check['role']}) sein. Root- oder gebündelte Schlüssel werden abgelehnt!");

            return 1;
        }
    }

    $rootEnv = json_decode((string) file_get_contents($rootPath), true);
    if (! is_array($rootEnv)) {
        $this->error('root.json ist ungültig.');

        return 1;
    }
    $trustedRoot = TufMetadataVerifier::verifyRoot($rootEnv);

    if (! is_dir($outDir)) {
        mkdir($outDir, 0750, true);
    }

    $existingTsPath = $outDir.DIRECTORY_SEPARATOR.'timestamp.json';
    $existingSnapPath = $outDir.DIRECTORY_SEPARATOR.'snapshot.json';
    $existingTargetsPath = $outDir.DIRECTORY_SEPARATOR.'targets.json';
    $hasExistingHistory = is_file($existingTsPath) || is_file($existingSnapPath) || is_file($existingTargetsPath);

    $releases = [];
    $targetsVersion = 1;
    $snapshotVersion = 1;
    $tsVersion = 1;

    if (! $hasExistingHistory) {
        if (! (bool) $this->option('initial')) {
            $this->error('ABBRUCH: Keine vorherige TUF-Metadatenhistorie in --out-dir gefunden. Verhindere stillen Versionsreset auf v1! Für das allererste Release --initial angeben.');

            return 1;
        }
    } else {
        if (! is_file($existingTsPath) || ! is_file($existingSnapPath) || ! is_file($existingTargetsPath)) {
            $this->error('ABBRUCH: Unvollständige Metadatenhistorie in --out-dir (timestamp.json, snapshot.json oder targets.json fehlt).');

            return 1;
        }

        // Cryptographically verify existing published history BEFORE creating the next release!
        $verifyNow = (bool) $this->option('allow-expired-previous')
            ? \Carbon\CarbonImmutable::createFromTimestampUTC(1)
            : null;

        try {
            $prevTsEnv = json_decode((string) file_get_contents($existingTsPath), true);
            if (! is_array($prevTsEnv)) {
                throw new RuntimeException('Vorherige timestamp.json ist kein gültiges JSON.');
            }
            $prevTsSigned = TufMetadataVerifier::verifyTimestamp($prevTsEnv, $trustedRoot, null, $verifyNow);
            $prevSnapRaw = (string) file_get_contents($existingSnapPath);
            $prevSnapSigned = TufMetadataVerifier::verifySnapshot($prevSnapRaw, $trustedRoot, $prevTsSigned, null, $verifyNow);
            $prevTargetsRaw = (string) file_get_contents($existingTargetsPath);
            $prevTargetsSigned = TufMetadataVerifier::verifyTargets($prevTargetsRaw, $trustedRoot, $prevSnapSigned, null, $verifyNow);
        } catch (Throwable $e) {
            $this->error('ABBRUCH: Bestehende Metadatenhistorie konnte nicht kryptografisch verifiziert werden: '.$e->getMessage());

            return 1;
        }

        $releases = is_array($prevTargetsSigned['releases'] ?? null) ? $prevTargetsSigned['releases'] : [];
        foreach ($releases as $existingRel) {
            if ((string) ($existingRel['version'] ?? '') === $version) {
                $this->error("ABBRUCH: Release-Version {$version} existiert bereits in der signierten Metadatenhistorie (unveränderliche Releases dürfen nicht überschrieben werden).");

                return 1;
            }
        }

        $targetsVersion = ((int) $prevTargetsSigned['version']) + 1;
        $snapshotVersion = ((int) $prevSnapSigned['version']) + 1;
        $tsVersion = ((int) $prevTsSigned['version']) + 1;
    }

    $zipSize = (int) filesize($zipPath);
    $zipSha256 = (string) hash_file('sha256', $zipPath);

    $releases[] = [
        'version' => $version,
        'channel' => 'stable',
        'released_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'min_php' => (string) $this->option('min-php'),
        'min_version' => (string) $this->option('min-version'),
        'required_extensions' => ['openssl', 'zip', 'pdo', 'mbstring'],
        'release_notes' => (string) ($this->option('notes') ?: "AstraBB {$version}"),
        'package_url' => $packageUrl,
        'size' => $zipSize,
        'sha256' => $zipSha256,
    ];

    // Build standard TUF `targets` map matching all releases
    $tufTargetsMap = [];
    foreach ($releases as $rel) {
        if (! is_array($rel) || empty($rel['version'])) {
            continue;
        }
        $artifact = 'astrabb-'.$rel['version'].'-update.zip';
        $tufTargetsMap[$artifact] = [
            'length' => (int) ($rel['size'] ?? 0),
            'hashes' => ['sha256' => (string) ($rel['sha256'] ?? '')],
            'custom' => [
                'version' => (string) $rel['version'],
                'channel' => (string) ($rel['channel'] ?? 'stable'),
                'min_php' => (string) ($rel['min_php'] ?? '8.3.0'),
                'min_version' => (string) ($rel['min_version'] ?? '1.0.0'),
            ],
        ];
    }
    ksort($tufTargetsMap);

    $targetsSigned = [
        'spec_version' => '1.0.0',
        'type' => 'targets',
        'version' => $targetsVersion,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+90 days')),
        'targets' => $tufTargetsMap,
        'releases' => $releases,
    ];
    $targetsEnvelope = TufMetadataVerifier::signEnvelope($targetsSigned, [$targetsKey['keyid'] => $targetsKey['private_pem']]);
    $rawTargets = (string) json_encode($targetsEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    $snapshotSigned = [
        'spec_version' => '1.0.0',
        'type' => 'snapshot',
        'version' => $snapshotVersion,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+30 days')),
        'meta' => [
            'targets.json' => [
                'version' => $targetsVersion,
                'length' => strlen($rawTargets),
                'hashes' => ['sha256' => hash('sha256', $rawTargets)],
            ],
        ],
    ];
    $snapshotEnvelope = TufMetadataVerifier::signEnvelope($snapshotSigned, [$snapshotKey['keyid'] => $snapshotKey['private_pem']]);
    $rawSnapshot = (string) json_encode($snapshotEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    $tsSigned = [
        'spec_version' => '1.0.0',
        'type' => 'timestamp',
        'version' => $tsVersion,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+7 days')),
        'meta' => [
            'snapshot.json' => [
                'version' => $snapshotVersion,
                'length' => strlen($rawSnapshot),
                'hashes' => ['sha256' => hash('sha256', $rawSnapshot)],
            ],
        ],
    ];
    $tsEnvelope = TufMetadataVerifier::signEnvelope($tsSigned, [$tsKey['keyid'] => $tsKey['private_pem']]);
    $rawTimestamp = (string) json_encode($tsEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    // Mandatory full 4-role chain verification BEFORE writing any files
    $verifiedTs = TufMetadataVerifier::verifyTimestamp($tsEnvelope, $trustedRoot, $tsVersion);
    $verifiedSnap = TufMetadataVerifier::verifySnapshot($rawSnapshot, $trustedRoot, $verifiedTs, $snapshotVersion);
    TufMetadataVerifier::verifyTargets($rawTargets, $trustedRoot, $verifiedSnap, $targetsVersion);

    // Write consistent-snapshot versioned files AND unprefixed current pointers
    $rawRoot = (string) json_encode($rootEnv, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    file_put_contents($outDir.DIRECTORY_SEPARATOR."{$trustedRoot['version']}.root.json", $rawRoot);
    file_put_contents($outDir.DIRECTORY_SEPARATOR.'root.json', $rawRoot);
    file_put_contents($outDir.DIRECTORY_SEPARATOR."{$targetsVersion}.targets.json", $rawTargets);
    file_put_contents($existingTargetsPath, $rawTargets);
    file_put_contents($outDir.DIRECTORY_SEPARATOR."{$snapshotVersion}.snapshot.json", $rawSnapshot);
    file_put_contents($existingSnapPath, $rawSnapshot);
    file_put_contents($existingTsPath, $rawTimestamp);

    $this->info("Signierte 4-Rollen-TUF-Metadaten geschrieben (root v{$trustedRoot['version']}, targets v{$targetsVersion}, snapshot v{$snapshotVersion}, timestamp v{$tsVersion}) in {$outDir}.");

    return 0;
})->purpose('Signiert vollständige 4-Rollen-TUF-Metadaten (targets, snapshot, timestamp) mit Historienprüfung');

Artisan::command('astrabb:release:refresh-timestamp {--metadata-dir= : Verzeichnis mit veröffentlichter Metadatenhistorie} {--timestamp-key=} {--snapshot-key= : Optionaler Snapshot-Schlüssel zur Erneuerung von snapshot.json} {--root= : Pfad zu root.json zur Kettenprüfung} {--allow-expired-previous : Erneuerung auch nach bereits abgelaufenem Timestamp erlauben}', function () {
    $metaDir = (string) $this->option('metadata-dir');
    $timestampKeyPath = (string) $this->option('timestamp-key');
    $snapshotKeyPath = (string) ($this->option('snapshot-key') ?: '');
    $rootPath = (string) ($this->option('root') ?: config('astrabb.trust_root_path', base_path('config/updater-trust/root.json')));

    if ($metaDir === '' || ! is_dir($metaDir) || ! is_file($timestampKeyPath) || ! is_file($rootPath)) {
        $this->error('Erforderliche Optionen: --metadata-dir, --timestamp-key, --root');

        return 1;
    }

    $tsKey = json_decode((string) file_get_contents($timestampKeyPath), true);
    if (! is_array($tsKey) || ($tsKey['role'] ?? '') !== 'timestamp' || isset($tsKey['root']) || isset($tsKey['targets']) || isset($tsKey['snapshot'])) {
        $this->error('SICHERHEITSVERSTOSS: --timestamp-key muss ein reiner Timestamp-Schlüssel (role=timestamp) sein.');

        return 1;
    }

    $rootEnv = json_decode((string) file_get_contents($rootPath), true);
    if (! is_array($rootEnv)) {
        $this->error('root.json ist ungültig.');

        return 1;
    }
    $trustedRoot = TufMetadataVerifier::verifyRoot($rootEnv);

    $tsPath = $metaDir.DIRECTORY_SEPARATOR.'timestamp.json';
    $snapPath = $metaDir.DIRECTORY_SEPARATOR.'snapshot.json';
    $targetsPath = $metaDir.DIRECTORY_SEPARATOR.'targets.json';
    if (! is_file($tsPath) || ! is_file($snapPath) || ! is_file($targetsPath)) {
        $this->error('ABBRUCH: Vollständige Metadatenhistorie (timestamp.json, snapshot.json, targets.json) in --metadata-dir erforderlich.');

        return 1;
    }

    $verifyNow = (bool) $this->option('allow-expired-previous')
        ? \Carbon\CarbonImmutable::createFromTimestampUTC(1)
        : null;

    // Cryptographically verify existing published chain BEFORE refreshing
    try {
        $prevTsEnv = json_decode((string) file_get_contents($tsPath), true);
        if (! is_array($prevTsEnv)) {
            throw new RuntimeException('Vorherige timestamp.json ist kein gültiges JSON.');
        }
        $prevTsSigned = TufMetadataVerifier::verifyTimestamp($prevTsEnv, $trustedRoot, null, $verifyNow);
        $rawSnapshot = (string) file_get_contents($snapPath);
        $prevSnapSigned = TufMetadataVerifier::verifySnapshot($rawSnapshot, $trustedRoot, $prevTsSigned, null, $verifyNow);
        $rawTargets = (string) file_get_contents($targetsPath);
        $prevTargetsSigned = TufMetadataVerifier::verifyTargets($rawTargets, $trustedRoot, $prevSnapSigned, null, null);
    } catch (Throwable $e) {
        $this->error('ABBRUCH: Bestehende Metadatenkette ist ungültig oder targets.json ist abgelaufen: '.$e->getMessage());

        return 1;
    }

    $snapshotVersion = (int) $prevSnapSigned['version'];

    // Optional snapshot renewal when --snapshot-key is provided
    if ($snapshotKeyPath !== '') {
        if (! is_file($snapshotKeyPath)) {
            $this->error('--snapshot-key Datei nicht gefunden.');

            return 1;
        }
        $snapKey = json_decode((string) file_get_contents($snapshotKeyPath), true);
        if (! is_array($snapKey) || ($snapKey['role'] ?? '') !== 'snapshot' || isset($snapKey['root'])) {
            $this->error('SICHERHEITSVERSTOSS: --snapshot-key muss ein reiner Snapshot-Schlüssel (role=snapshot) sein.');

            return 1;
        }
        $snapshotVersion = $snapshotVersion + 1;
        $newSnapSigned = [
            'spec_version' => '1.0.0',
            'type' => 'snapshot',
            'version' => $snapshotVersion,
            'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+30 days')),
            'meta' => [
                'targets.json' => [
                    'version' => (int) $prevTargetsSigned['version'],
                    'length' => strlen($rawTargets),
                    'hashes' => ['sha256' => hash('sha256', $rawTargets)],
                ],
            ],
        ];
        $newSnapEnv = TufMetadataVerifier::signEnvelope($newSnapSigned, [$snapKey['keyid'] => $snapKey['private_pem']]);
        $rawSnapshot = (string) json_encode($newSnapEnv, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    } else {
        // Ensure existing snapshot is not expired if we are NOT renewing it
        TufMetadataVerifier::verifySnapshot($rawSnapshot, $trustedRoot, $prevTsSigned, null, null);
    }

    $tsVersion = ((int) $prevTsSigned['version']) + 1;
    $tsSigned = [
        'spec_version' => '1.0.0',
        'type' => 'timestamp',
        'version' => $tsVersion,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+7 days')),
        'meta' => [
            'snapshot.json' => [
                'version' => $snapshotVersion,
                'length' => strlen($rawSnapshot),
                'hashes' => ['sha256' => hash('sha256', $rawSnapshot)],
            ],
        ],
    ];
    $tsEnvelope = TufMetadataVerifier::signEnvelope($tsSigned, [$tsKey['keyid'] => $tsKey['private_pem']]);
    $rawTimestamp = (string) json_encode($tsEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    // Mandatory full chain verification BEFORE writing
    $verifiedTs = TufMetadataVerifier::verifyTimestamp($tsEnvelope, $trustedRoot, $tsVersion);
    $verifiedSnap = TufMetadataVerifier::verifySnapshot($rawSnapshot, $trustedRoot, $verifiedTs, $snapshotVersion);
    TufMetadataVerifier::verifyTargets($rawTargets, $trustedRoot, $verifiedSnap, (int) $prevTargetsSigned['version']);

    if ($snapshotKeyPath !== '') {
        file_put_contents($metaDir.DIRECTORY_SEPARATOR."{$snapshotVersion}.snapshot.json", $rawSnapshot);
        file_put_contents($snapPath, $rawSnapshot);
    }
    file_put_contents($tsPath, $rawTimestamp);

    $this->info("timestamp.json v{$tsVersion} erneuert (gültig bis {$tsSigned['expires']}, snapshot v{$snapshotVersion}).");

    return 0;
})->purpose('Erneuert timestamp.json (und optional snapshot.json) mit vollständiger Ketten- und Historienprüfung');

Artisan::command('astrabb:release:renew-targets {--metadata-dir= : Verzeichnis mit veröffentlichter Metadatenhistorie} {--targets-key=} {--snapshot-key=} {--timestamp-key=} {--root= : Pfad zu root.json zur Kettenprüfung} {--allow-expired-previous : Erneuerung auch nach bereits abgelaufenen Metadaten (Notfall)}', function () {
    $metaDir = (string) $this->option('metadata-dir');
    $targetsKeyPath = (string) $this->option('targets-key');
    $snapshotKeyPath = (string) $this->option('snapshot-key');
    $timestampKeyPath = (string) $this->option('timestamp-key');
    $rootPath = (string) ($this->option('root') ?: config('astrabb.trust_root_path', base_path('config/updater-trust/root.json')));

    if (
        $metaDir === ''
        || ! is_dir($metaDir)
        || ! is_file($targetsKeyPath)
        || ! is_file($snapshotKeyPath)
        || ! is_file($timestampKeyPath)
        || ! is_file($rootPath)
    ) {
        $this->error('Erforderliche Optionen: --metadata-dir, --targets-key, --snapshot-key, --timestamp-key, --root');

        return 1;
    }

    $targetsKey = json_decode((string) file_get_contents($targetsKeyPath), true);
    $snapshotKey = json_decode((string) file_get_contents($snapshotKeyPath), true);
    $tsKey = json_decode((string) file_get_contents($timestampKeyPath), true);

    foreach ([
        ['data' => $targetsKey, 'role' => 'targets', 'opt' => '--targets-key'],
        ['data' => $snapshotKey, 'role' => 'snapshot', 'opt' => '--snapshot-key'],
        ['data' => $tsKey, 'role' => 'timestamp', 'opt' => '--timestamp-key'],
    ] as $check) {
        $k = $check['data'];
        if (! is_array($k) || ($k['role'] ?? '') !== $check['role'] || isset($k['root']) || empty($k['keyid']) || empty($k['private_pem'])) {
            $this->error("SICHERHEITSVERSTOSS: {$check['opt']} muss ein reiner {$check['role']}-Schlüssel (role={$check['role']}) sein.");

            return 1;
        }
    }

    $rootEnv = json_decode((string) file_get_contents($rootPath), true);
    if (! is_array($rootEnv)) {
        $this->error('root.json ist ungültig.');

        return 1;
    }
    $trustedRoot = TufMetadataVerifier::verifyRoot($rootEnv);

    $tsPath = $metaDir.DIRECTORY_SEPARATOR.'timestamp.json';
    $snapPath = $metaDir.DIRECTORY_SEPARATOR.'snapshot.json';
    $targetsPath = $metaDir.DIRECTORY_SEPARATOR.'targets.json';
    if (! is_file($tsPath) || ! is_file($snapPath) || ! is_file($targetsPath)) {
        $this->error('ABBRUCH: Vollständige Metadatenhistorie (timestamp.json, snapshot.json, targets.json) in --metadata-dir erforderlich.');

        return 1;
    }

    $verifyNow = (bool) $this->option('allow-expired-previous')
        ? \Carbon\CarbonImmutable::createFromTimestampUTC(1)
        : null;

    try {
        $prevTsEnv = json_decode((string) file_get_contents($tsPath), true);
        if (! is_array($prevTsEnv)) {
            throw new RuntimeException('Vorherige timestamp.json ist kein gültiges JSON.');
        }
        $prevTsSigned = TufMetadataVerifier::verifyTimestamp($prevTsEnv, $trustedRoot, null, $verifyNow);
        $prevSnapSigned = TufMetadataVerifier::verifySnapshot((string) file_get_contents($snapPath), $trustedRoot, $prevTsSigned, null, $verifyNow);
        $prevTargetsSigned = TufMetadataVerifier::verifyTargets((string) file_get_contents($targetsPath), $trustedRoot, $prevSnapSigned, null, $verifyNow);
    } catch (Throwable $e) {
        $this->error('ABBRUCH: Bestehende Metadatenhistorie konnte nicht verifiziert werden: '.$e->getMessage());

        return 1;
    }

    $targetsVersion = ((int) $prevTargetsSigned['version']) + 1;
    $snapshotVersion = ((int) $prevSnapSigned['version']) + 1;
    $tsVersion = ((int) $prevTsSigned['version']) + 1;

    $newTargetsSigned = $prevTargetsSigned;
    $newTargetsSigned['version'] = $targetsVersion;
    $newTargetsSigned['expires'] = gmdate('Y-m-d\TH:i:s\Z', strtotime('+90 days'));

    $targetsEnvelope = TufMetadataVerifier::signEnvelope($newTargetsSigned, [$targetsKey['keyid'] => $targetsKey['private_pem']]);
    $rawTargets = (string) json_encode($targetsEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    $snapshotSigned = [
        'spec_version' => '1.0.0',
        'type' => 'snapshot',
        'version' => $snapshotVersion,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+30 days')),
        'meta' => [
            'targets.json' => [
                'version' => $targetsVersion,
                'length' => strlen($rawTargets),
                'hashes' => ['sha256' => hash('sha256', $rawTargets)],
            ],
        ],
    ];
    $snapshotEnvelope = TufMetadataVerifier::signEnvelope($snapshotSigned, [$snapshotKey['keyid'] => $snapshotKey['private_pem']]);
    $rawSnapshot = (string) json_encode($snapshotEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    $tsSigned = [
        'spec_version' => '1.0.0',
        'type' => 'timestamp',
        'version' => $tsVersion,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+7 days')),
        'meta' => [
            'snapshot.json' => [
                'version' => $snapshotVersion,
                'length' => strlen($rawSnapshot),
                'hashes' => ['sha256' => hash('sha256', $rawSnapshot)],
            ],
        ],
    ];
    $tsEnvelope = TufMetadataVerifier::signEnvelope($tsSigned, [$tsKey['keyid'] => $tsKey['private_pem']]);
    $rawTimestamp = (string) json_encode($tsEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    // Mandatory full chain verification BEFORE writing
    $verifiedTs = TufMetadataVerifier::verifyTimestamp($tsEnvelope, $trustedRoot, $tsVersion);
    $verifiedSnap = TufMetadataVerifier::verifySnapshot($rawSnapshot, $trustedRoot, $verifiedTs, $snapshotVersion);
    TufMetadataVerifier::verifyTargets($rawTargets, $trustedRoot, $verifiedSnap, $targetsVersion);

    file_put_contents($metaDir.DIRECTORY_SEPARATOR."{$targetsVersion}.targets.json", $rawTargets);
    file_put_contents($targetsPath, $rawTargets);
    file_put_contents($metaDir.DIRECTORY_SEPARATOR."{$snapshotVersion}.snapshot.json", $rawSnapshot);
    file_put_contents($snapPath, $rawSnapshot);
    file_put_contents($tsPath, $rawTimestamp);

    $this->info("Targets-Metadaten ohne neuen Software-Release erneuert: targets v{$targetsVersion} (+90d), snapshot v{$snapshotVersion} (+30d), timestamp v{$tsVersion} (+7d).");

    return 0;
})->purpose('Erneuert targets.json, snapshot.json & timestamp.json kontrolliert ohne neuen Code-Release');

Artisan::command('astrabb:release:check-expiry {--metadata-dir=} {--root=} {--warn-root=90} {--warn-targets=21} {--warn-snapshot=10} {--warn-timestamp=3} {--github-annotations} {--json-out= : Optionaler Dateipfad für maschinenlesbaren JSON-Bericht}', function () {
    $metaDir = (string) $this->option('metadata-dir');
    $rootPath = (string) ($this->option('root') ?: ($metaDir !== '' ? $metaDir.DIRECTORY_SEPARATOR.'root.json' : config('astrabb.trust_root_path', base_path('config/updater-trust/root.json'))));
    $ghAnnotations = (bool) $this->option('github-annotations');
    $jsonOut = (string) ($this->option('json-out') ?: '');

    if ($metaDir === '' || ! is_dir($metaDir) || ! is_file($rootPath)) {
        $this->error('Erforderliche Optionen: --metadata-dir und vorhandene root.json');

        return 1;
    }

    $thresholds = [
        'root' => (int) $this->option('warn-root'),
        'targets' => (int) $this->option('warn-targets'),
        'snapshot' => (int) $this->option('warn-snapshot'),
        'timestamp' => (int) $this->option('warn-timestamp'),
    ];

    $rootEnv = json_decode((string) file_get_contents($rootPath), true);
    $tsEnv = json_decode((string) file_get_contents($metaDir.DIRECTORY_SEPARATOR.'timestamp.json'), true);
    $rawSnap = (string) @file_get_contents($metaDir.DIRECTORY_SEPARATOR.'snapshot.json');
    $rawTargets = (string) @file_get_contents($metaDir.DIRECTORY_SEPARATOR.'targets.json');

    $anyExpired = false;
    $anyWarning = false;
    $report = [
        'checked_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'chain_valid' => true,
        'chain_error' => null,
        'has_expired' => false,
        'has_warning' => false,
        'roles' => [],
    ];

    try {
        $rootSigned = TufMetadataVerifier::verifyRoot((array) $rootEnv, null, null, null, false);
        $tsSigned = TufMetadataVerifier::verifyTimestamp((array) $tsEnv, $rootSigned, null, \Carbon\CarbonImmutable::createFromTimestampUTC(1));
        $snapSigned = TufMetadataVerifier::verifySnapshot($rawSnap, $rootSigned, $tsSigned, null, \Carbon\CarbonImmutable::createFromTimestampUTC(1));
        $targetsSigned = TufMetadataVerifier::verifyTargets($rawTargets, $rootSigned, $snapSigned, null, \Carbon\CarbonImmutable::createFromTimestampUTC(1));
    } catch (Throwable $e) {
        $report['chain_valid'] = false;
        $report['chain_error'] = $e->getMessage();
        $report['has_expired'] = true;
        if ($jsonOut !== '') {
            file_put_contents($jsonOut, (string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }
        if ($ghAnnotations) {
            $this->line('::error::TUF-Metadatenkette beschädigt: '.$e->getMessage());
        } else {
            $this->error('TUF-Metadatenkette beschädigt: '.$e->getMessage());
        }

        return 1;
    }

    foreach (['root' => $rootSigned, 'timestamp' => $tsSigned, 'snapshot' => $snapSigned, 'targets' => $targetsSigned] as $role => $signed) {
        $info = TufMetadataVerifier::inspectExpiry($signed, $thresholds[$role]);
        $report['roles'][$role] = $info;
        $msg = sprintf('%s.json v%d: läuft ab %s (%.1f Tage verbleibend)', $role, $info['version'], $info['expires'], $info['days_remaining']);

        if ($info['expired']) {
            $anyExpired = true;
            $this->line($ghAnnotations ? "::error::ABGELAUFEN – {$msg}" : "FEHLER (ABGELAUFEN): {$msg}");
        } elseif ($info['warning']) {
            $anyWarning = true;
            $this->line($ghAnnotations ? "::warning::BALD ABGELAUFEN – {$msg}" : "WARNUNG: {$msg}");
        } else {
            $this->info("OK: {$msg}");
        }
    }

    $report['has_expired'] = $anyExpired;
    $report['has_warning'] = $anyWarning;
    if ($jsonOut !== '') {
        file_put_contents($jsonOut, (string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    return $anyExpired ? 1 : 0;
})->purpose('Prüft die vollständige TUF-Metadatenkette und warnt rechtzeitig vor Ablauf von Root/Targets/Snapshot/Timestamp');

Schedule::command('awards:evaluate-time-based')->daily();
Schedule::command('astrabb:update:check')->daily();
