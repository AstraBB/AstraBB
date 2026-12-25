<?php

namespace App\Updater;

use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * TUF-model cryptographic metadata & release package verifier.
 *
 * Uses PHP's built-in OpenSSL library (NIST P-256 ECDSA + SHA-256, standard TUF
 * scheme 'ecdsa-sha2-nistp256') — zero custom cryptography and compatible with
 * standard shared hosting environments (no ext-sodium required).
 *
 * Verifies the full 4-role TUF trust chain:
 *  - root.json      (key trust, 4 roles & thresholds, expiration, sequential N -> N+1 key rotation)
 *  - timestamp.json (freshness/anti-freeze, snapshot.json version + length + SHA-256)
 *  - snapshot.json  (consistent repository state, targets.json version + length + SHA-256)
 *  - targets.json   (signed release catalog & target hashes, SemVer, min_php, min_version)
 *  - package file   (exact byte length + SHA-256)
 */
class TufMetadataVerifier
{
    public static function canonicalJson(mixed $data): string
    {
        $normalized = static::sortRecursive($data);
        $json = json_encode($normalized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new RuntimeException('Metadaten konnten nicht kanonisch serialisiert werden.');
        }

        return $json;
    }

    protected static function sortRecursive(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map([static::class, 'sortRecursive'], $value);
        }

        ksort($value, SORT_STRING);
        foreach ($value as $k => $v) {
            $value[$k] = static::sortRecursive($v);
        }

        return $value;
    }

    /**
     * Generate a standard NIST P-256 ECDSA key pair via OpenSSL.
     *
     * @return array{keyid: string, keytype: string, scheme: string, public_pem: string, private_pem: string}
     */
    public static function generateKeyPair(): array
    {
        if (! extension_loaded('openssl')) {
            throw new RuntimeException('Die PHP-Erweiterung OpenSSL ist nicht verfügbar.');
        }

        $res = @openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ]);

        if ($res === false) {
            // Fallback for Windows PHP builds without OPENSSL_CONF pointing to openssl.cnf
            $cnf = static::locateOpenSslConfig();
            if ($cnf !== null) {
                $res = @openssl_pkey_new([
                    'private_key_type' => OPENSSL_KEYTYPE_EC,
                    'curve_name' => 'prime256v1',
                    'config' => $cnf,
                ]);
            }
        }

        if ($res === false) {
            throw new RuntimeException('OpenSSL konnte kein ECDSA-P256-Schlüsselpaar erzeugen: '.(openssl_error_string() ?: 'Unbekannter Fehler'));
        }

        $privatePem = '';
        $exportOpts = [];
        if ($cnf = static::locateOpenSslConfig()) {
            $exportOpts['config'] = $cnf;
        }
        if (! @openssl_pkey_export($res, $privatePem, null, $exportOpts)) {
            throw new RuntimeException('Privater Schlüssel konnte nicht exportiert werden.');
        }

        $details = openssl_pkey_get_details($res);
        if (! is_array($details) || empty($details['key'])) {
            throw new RuntimeException('Öffentlicher Schlüssel konnte nicht extrahiert werden.');
        }

        $publicPem = trim((string) $details['key']);
        $keyid = hash('sha256', static::canonicalJson([
            'keytype' => 'ecdsa',
            'scheme' => 'ecdsa-sha2-nistp256',
            'keyval' => ['public' => $publicPem],
        ]));

        return [
            'keyid' => $keyid,
            'keytype' => 'ecdsa',
            'scheme' => 'ecdsa-sha2-nistp256',
            'public_pem' => $publicPem,
            'private_pem' => trim($privatePem),
        ];
    }

    /**
     * Sign a TUF `signed` payload with one or more private keys.
     *
     * @param  array<string, mixed>  $signed
     * @param  array<string, string>  $keyIdToPrivatePem
     * @return array{signed: array<string, mixed>, signatures: list<array{keyid: string, sig: string}>}
     */
    public static function signEnvelope(array $signed, array $keyIdToPrivatePem): array
    {
        $canonical = static::canonicalJson($signed);
        $signatures = [];

        foreach ($keyIdToPrivatePem as $keyid => $privatePem) {
            $signature = '';
            $ok = openssl_sign($canonical, $signature, $privatePem, OPENSSL_ALGO_SHA256);
            if (! $ok) {
                throw new RuntimeException('Signatur konnte mit Schlüssel '.$keyid.' nicht erstellt werden.');
            }
            $signatures[] = [
                'keyid' => (string) $keyid,
                'sig' => base64_encode($signature),
            ];
        }

        return [
            'signed' => $signed,
            'signatures' => $signatures,
        ];
    }

    /**
     * Verify a TUF root document (with strict sequential N -> N+1 key-rotation validation against previous trusted root).
     *
     * @param  array<string, mixed>  $rootEnvelope
     * @param  array<string, mixed>|null  $previousTrustedSignedRoot
     * @return array<string, mixed> Verified `signed` root payload
     */
    public static function verifyRoot(
        array $rootEnvelope,
        ?array $previousTrustedSignedRoot = null,
        ?int $minVersion = null,
        ?CarbonImmutable $now = null,
        bool $checkExpiry = true
    ): array {
        $signed = static::extractSigned($rootEnvelope, 'root');
        if ($checkExpiry) {
            static::assertNotExpired($signed, 'root', $now);
        }

        $version = (int) ($signed['version'] ?? 0);
        if ($version < 1) {
            throw new RuntimeException('Ungültige Root-Metadatenversion.');
        }
        if ($minVersion !== null && $version < $minVersion) {
            throw new RuntimeException("Rollback-Schutz: Root-Version {$version} ist älter als bekannte Version {$minVersion}.");
        }

        $keys = $signed['keys'] ?? [];
        $roles = $signed['roles'] ?? [];
        if (! is_array($keys) || ! is_array($roles)) {
            throw new RuntimeException('Root-Vertrauensanker enthält keine gültigen Schlüssel oder Rollen.');
        }

        // Enforce all 4 top-level TUF roles with valid keyids & threshold >= 1
        foreach (['root', 'timestamp', 'snapshot', 'targets'] as $requiredRole) {
            $roleDef = $roles[$requiredRole] ?? null;
            if (! is_array($roleDef) || empty($roleDef['keyids']) || ! is_array($roleDef['keyids'])) {
                throw new RuntimeException("Root-Vertrauensanker definiert keine gültigen Schlüssel für die Rolle „{$requiredRole}“.");
            }
            $threshold = (int) ($roleDef['threshold'] ?? 0);
            if ($threshold < 1 || $threshold > count(array_unique($roleDef['keyids']))) {
                throw new RuntimeException("Ungültiger Signaturschwellenwert für Rolle „{$requiredRole}“ im Root-Dokument.");
            }
        }

        $rootRole = $roles['root'];

        // Verify self-signature under new root keys
        static::verifyThresholdSignatures(
            $rootEnvelope,
            $keys,
            (array) $rootRole['keyids'],
            (int) $rootRole['threshold'],
            'root'
        );

        // If rotating from a previous trusted root, enforce sequential N -> N+1 and verify under OLD root threshold too
        if ($previousTrustedSignedRoot !== null) {
            $prevVersion = (int) ($previousTrustedSignedRoot['version'] ?? 0);
            if ($version !== $prevVersion + 1) {
                throw new RuntimeException("Ungültige Root-Rotation: erwartet Version ".($prevVersion + 1).", erhalten Version {$version}.");
            }
            $oldRole = $previousTrustedSignedRoot['roles']['root'] ?? [];
            static::verifyThresholdSignatures(
                $rootEnvelope,
                (array) ($previousTrustedSignedRoot['keys'] ?? []),
                (array) ($oldRole['keyids'] ?? []),
                max(1, (int) ($oldRole['threshold'] ?? 1)),
                'root (Schlüsselrotation)'
            );
        }

        return $signed;
    }

    /**
     * Check whether timestamp or snapshot keys changed between two root versions (TUF 1.0 §5.3.11).
     *
     * @param  array<string, mixed>  $oldRootSigned
     * @param  array<string, mixed>  $newRootSigned
     */
    public static function didOnlineRolesRotate(array $oldRootSigned, array $newRootSigned): bool
    {
        foreach (['timestamp', 'snapshot'] as $role) {
            $oldIds = (array) ($oldRootSigned['roles'][$role]['keyids'] ?? []);
            $newIds = (array) ($newRootSigned['roles'][$role]['keyids'] ?? []);
            sort($oldIds);
            sort($newIds);
            if ($oldIds !== $newIds) {
                return true;
            }
        }

        return false;
    }

    /**
     * Verify TUF timestamp.json against a verified root document.
     *
     * @param  array<string, mixed>  $timestampEnvelope
     * @param  array<string, mixed>  $trustedRootSigned
     * @return array<string, mixed>
     */
    public static function verifyTimestamp(
        array $timestampEnvelope,
        array $trustedRootSigned,
        ?int $minVersion = null,
        ?CarbonImmutable $now = null
    ): array {
        $signed = static::extractSigned($timestampEnvelope, 'timestamp');
        static::assertNotExpired($signed, 'timestamp', $now);

        $version = (int) ($signed['version'] ?? 0);
        if ($version < 1) {
            throw new RuntimeException('Ungültige Timestamp-Metadatenversion.');
        }
        if ($minVersion !== null && $version < $minVersion) {
            throw new RuntimeException("Rollback-Schutz: Timestamp-Version {$version} ist älter als bekannte Version {$minVersion}.");
        }

        $role = $trustedRootSigned['roles']['timestamp'] ?? null;
        if (! is_array($role) || empty($role['keyids'])) {
            throw new RuntimeException('Root-Dokument definiert keine Schlüssel für die Rolle „timestamp“.');
        }

        static::verifyThresholdSignatures(
            $timestampEnvelope,
            (array) ($trustedRootSigned['keys'] ?? []),
            (array) $role['keyids'],
            max(1, (int) ($role['threshold'] ?? 1)),
            'timestamp'
        );

        $snapshotMeta = $signed['meta']['snapshot.json'] ?? null;
        if (
            ! is_array($snapshotMeta)
            || (int) ($snapshotMeta['version'] ?? 0) < 1
            || (int) ($snapshotMeta['length'] ?? 0) < 1
            || ! preg_match('/^[a-f0-9]{64}$/i', (string) ($snapshotMeta['hashes']['sha256'] ?? ''))
        ) {
            throw new RuntimeException('Timestamp-Metadaten enthalten keinen gültigen Verweis auf snapshot.json.');
        }

        return $signed;
    }

    /**
     * Verify raw snapshot.json bytes against verified timestamp.json + trusted root.
     *
     * @param  array<string, mixed>  $trustedRootSigned
     * @param  array<string, mixed>  $verifiedTimestampSigned
     * @return array<string, mixed>
     */
    public static function verifySnapshot(
        string $rawSnapshotJson,
        array $trustedRootSigned,
        array $verifiedTimestampSigned,
        ?int $minVersion = null,
        ?CarbonImmutable $now = null
    ): array {
        $expectedMeta = $verifiedTimestampSigned['meta']['snapshot.json'] ?? [];
        $expectedVersion = (int) ($expectedMeta['version'] ?? 0);
        $expectedLength = (int) ($expectedMeta['length'] ?? -1);
        $expectedSha256 = strtolower((string) ($expectedMeta['hashes']['sha256'] ?? ''));

        if (strlen($rawSnapshotJson) !== $expectedLength) {
            throw new RuntimeException('Integritätsfehler: Größe von snapshot.json stimmt nicht mit signiertem Timestamp überein.');
        }

        $actualSha256 = hash('sha256', $rawSnapshotJson);
        if (! hash_equals($expectedSha256, $actualSha256)) {
            throw new RuntimeException('Integritätsfehler: SHA-256 von snapshot.json stimmt nicht mit signiertem Timestamp überein.');
        }

        $envelope = json_decode($rawSnapshotJson, true);
        if (! is_array($envelope)) {
            throw new RuntimeException('snapshot.json ist kein gültiges JSON.');
        }

        $signed = static::extractSigned($envelope, 'snapshot');
        static::assertNotExpired($signed, 'snapshot', $now);

        $version = (int) ($signed['version'] ?? 0);
        if ($version < 1) {
            throw new RuntimeException('Ungültige Snapshot-Metadatenversion.');
        }
        if ($version !== $expectedVersion) {
            throw new RuntimeException("Integritätsfehler: Snapshot-Version {$version} stimmt nicht mit Timestamp-Verweis (v{$expectedVersion}) überein.");
        }
        if ($minVersion !== null && $version < $minVersion) {
            throw new RuntimeException("Rollback-Schutz: Snapshot-Version {$version} ist älter als bekannte Version {$minVersion}.");
        }

        $role = $trustedRootSigned['roles']['snapshot'] ?? null;
        if (! is_array($role) || empty($role['keyids'])) {
            throw new RuntimeException('Root-Dokument definiert keine Schlüssel für die Rolle „snapshot“.');
        }

        static::verifyThresholdSignatures(
            $envelope,
            (array) ($trustedRootSigned['keys'] ?? []),
            (array) $role['keyids'],
            max(1, (int) ($role['threshold'] ?? 1)),
            'snapshot'
        );

        $targetsMeta = $signed['meta']['targets.json'] ?? null;
        if (
            ! is_array($targetsMeta)
            || (int) ($targetsMeta['version'] ?? 0) < 1
            || (int) ($targetsMeta['length'] ?? 0) < 1
            || ! preg_match('/^[a-f0-9]{64}$/i', (string) ($targetsMeta['hashes']['sha256'] ?? ''))
        ) {
            throw new RuntimeException('Snapshot-Metadaten enthalten keinen gültigen Verweis auf targets.json.');
        }

        return $signed;
    }

    /**
     * Verify raw targets.json bytes against verified snapshot.json + trusted root.
     *
     * @param  array<string, mixed>  $trustedRootSigned
     * @param  array<string, mixed>  $verifiedSnapshotSigned
     * @return array<string, mixed>
     */
    public static function verifyTargets(
        string $rawTargetsJson,
        array $trustedRootSigned,
        array $verifiedSnapshotSigned,
        ?int $minVersion = null,
        ?CarbonImmutable $now = null
    ): array {
        $expectedMeta = $verifiedSnapshotSigned['meta']['targets.json'] ?? [];
        $expectedVersion = (int) ($expectedMeta['version'] ?? 0);
        $expectedLength = (int) ($expectedMeta['length'] ?? -1);
        $expectedSha256 = strtolower((string) ($expectedMeta['hashes']['sha256'] ?? ''));

        if (strlen($rawTargetsJson) !== $expectedLength) {
            throw new RuntimeException('Integritätsfehler: Größe von targets.json stimmt nicht mit signiertem Snapshot überein.');
        }

        $actualSha256 = hash('sha256', $rawTargetsJson);
        if (! hash_equals($expectedSha256, $actualSha256)) {
            throw new RuntimeException('Integritätsfehler: SHA-256 von targets.json stimmt nicht mit signiertem Snapshot überein.');
        }

        $envelope = json_decode($rawTargetsJson, true);
        if (! is_array($envelope)) {
            throw new RuntimeException('targets.json ist kein gültiges JSON.');
        }

        $signed = static::extractSigned($envelope, 'targets');
        static::assertNotExpired($signed, 'targets', $now);

        $version = (int) ($signed['version'] ?? 0);
        if ($version < 1) {
            throw new RuntimeException('Ungültige Targets-Metadatenversion.');
        }
        if ($version !== $expectedVersion) {
            throw new RuntimeException("Integritätsfehler: Targets-Version {$version} stimmt nicht mit Snapshot-Verweis (v{$expectedVersion}) überein.");
        }
        if ($minVersion !== null && $version < $minVersion) {
            throw new RuntimeException("Rollback-Schutz: Targets-Version {$version} ist älter als bekannte Version {$minVersion}.");
        }

        $role = $trustedRootSigned['roles']['targets'] ?? null;
        if (! is_array($role) || empty($role['keyids'])) {
            throw new RuntimeException('Root-Dokument definiert keine Schlüssel für die Rolle „targets“.');
        }

        static::verifyThresholdSignatures(
            $envelope,
            (array) ($trustedRootSigned['keys'] ?? []),
            (array) $role['keyids'],
            max(1, (int) ($role['threshold'] ?? 1)),
            'targets'
        );

        // If TUF standard `targets` map is present alongside `releases`, verify exact consistency
        if (isset($signed['targets']) && is_array($signed['targets']) && is_array($signed['releases'] ?? null)) {
            foreach ($signed['releases'] as $rel) {
                if (! is_array($rel) || empty($rel['version'])) {
                    continue;
                }
                $artifactName = 'astrabb-'.$rel['version'].'-update.zip';
                if (isset($signed['targets'][$artifactName]) && is_array($signed['targets'][$artifactName])) {
                    $tEntry = $signed['targets'][$artifactName];
                    $tLen = (int) ($tEntry['length'] ?? -1);
                    $tHash = strtolower((string) ($tEntry['hashes']['sha256'] ?? ''));
                    if ($tLen !== (int) ($rel['size'] ?? -2) || ! hash_equals($tHash, strtolower((string) ($rel['sha256'] ?? '')))) {
                        throw new RuntimeException("Integritätsfehler: targets-Eintrag für {$artifactName} widerspricht dem Release-Eintrag.");
                    }
                }
            }
        }

        return $signed;
    }

    /**
     * Inspect expiration status of any signed TUF metadata document for proactive maintenance warnings.
     *
     * @param  array<string, mixed>  $signed
     * @return array{role: string, version: int, expires: string, days_remaining: float, expired: bool, warning: bool}
     */
    public static function inspectExpiry(array $signed, int $warnBeforeDays, ?CarbonImmutable $now = null): array
    {
        $role = (string) ($signed['type'] ?? 'unknown');
        $version = (int) ($signed['version'] ?? 0);
        $expiresRaw = (string) ($signed['expires'] ?? '');
        $reference = $now ?? CarbonImmutable::now('UTC');

        if ($expiresRaw === '') {
            return [
                'role' => $role,
                'version' => $version,
                'expires' => '',
                'days_remaining' => -1.0,
                'expired' => true,
                'warning' => true,
            ];
        }

        $expires = CarbonImmutable::parse($expiresRaw)->utc();
        $seconds = $reference->diffInSeconds($expires, false);
        $days = round($seconds / 86400, 2);

        return [
            'role' => $role,
            'version' => $version,
            'expires' => $expires->toIso8601String(),
            'days_remaining' => $days,
            'expired' => $seconds <= 0,
            'warning' => $days <= $warnBeforeDays,
        ];
    }

    /**
     * Evaluate signed release catalog against the currently installed version and PHP runtime.
     *
     * @param  array<string, mixed>  $targetsSigned
     * @return array{
     *     status: 'up_to_date'|'update_available'|'intermediate_required'|'incompatible',
     *     installed_version: string,
     *     latest_version: string|null,
     *     recommended_release: array<string, mixed>|null,
     *     latest_release: array<string, mixed>|null,
     *     incompatible_reasons: list<string>,
     *     intermediate_version: string|null,
     *     warnings: list<string>,
     *     releases: list<array<string, mixed>>
     * }
     */
    public static function evaluateReleases(
        array $targetsSigned,
        string $installedVersion,
        string $channel = 'stable',
        ?string $phpVersion = null
    ): array {
        $phpVersion = $phpVersion ?? PHP_VERSION;
        $rawReleases = is_array($targetsSigned['releases'] ?? null) ? $targetsSigned['releases'] : [];

        // Filter by channel & valid SemVer
        $releases = [];
        foreach ($rawReleases as $rel) {
            if (! is_array($rel) || empty($rel['version'])) {
                continue;
            }
            $relVer = (string) $rel['version'];
            if (! preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $relVer)) {
                continue;
            }
            $relChannel = (string) ($rel['channel'] ?? 'stable');
            if ($channel === 'stable' && $relChannel !== 'stable') {
                continue;
            }
            $releases[] = $rel;
        }

        // Sort descending by SemVer using version_compare (NEVER float or lexical)
        usort($releases, fn (array $a, array $b): int => version_compare((string) $b['version'], (string) $a['version']));

        // Filter strictly newer releases (no downgrade!)
        $newer = array_values(array_filter(
            $releases,
            fn (array $r): bool => version_compare((string) $r['version'], $installedVersion, '>')
        ));

        if ($newer === []) {
            return [
                'status' => 'up_to_date',
                'installed_version' => $installedVersion,
                'latest_version' => $releases[0]['version'] ?? $installedVersion,
                'recommended_release' => null,
                'latest_release' => $releases[0] ?? null,
                'incompatible_reasons' => [],
                'intermediate_version' => null,
                'warnings' => [],
                'releases' => $releases,
            ];
        }

        $latest = $newer[0];
        $latestReasons = static::checkReleaseCompatibility($latest, $installedVersion, $phpVersion);

        if ($latestReasons === []) {
            return [
                'status' => 'update_available',
                'installed_version' => $installedVersion,
                'latest_version' => (string) $latest['version'],
                'recommended_release' => $latest,
                'latest_release' => $latest,
                'incompatible_reasons' => [],
                'intermediate_version' => null,
                'warnings' => static::collectCompatibilityWarnings($latest),
                'releases' => $releases,
            ];
        }

        // Check if an intermediate version is compatible and unlocks the upgrade path
        foreach (array_slice($newer, 1) as $candidate) {
            if (static::checkReleaseCompatibility($candidate, $installedVersion, $phpVersion) === []) {
                return [
                    'status' => 'intermediate_required',
                    'installed_version' => $installedVersion,
                    'latest_version' => (string) $latest['version'],
                    'recommended_release' => $candidate,
                    'latest_release' => $latest,
                    'incompatible_reasons' => $latestReasons,
                    'intermediate_version' => (string) $candidate['version'],
                    'warnings' => static::collectCompatibilityWarnings($candidate),
                    'releases' => $releases,
                ];
            }
        }

        return [
            'status' => 'incompatible',
            'installed_version' => $installedVersion,
            'latest_version' => (string) $latest['version'],
            'recommended_release' => null,
            'latest_release' => $latest,
            'incompatible_reasons' => $latestReasons,
            'intermediate_version' => null,
            'warnings' => [],
            'releases' => $releases,
        ];
    }

    /**
     * @param  array<string, mixed>  $release
     * @return list<string>
     */
    public static function checkReleaseCompatibility(array $release, string $installedVersion, string $phpVersion): array
    {
        $reasons = [];

        if (version_compare((string) ($release['version'] ?? '0.0.0'), $installedVersion, '<=')) {
            $reasons[] = 'Zielversion ist nicht neuer als die installierte Version (Downgrades sind gesperrt).';
        }

        $minPhp = (string) ($release['min_php'] ?? '8.3.0');
        if (version_compare($phpVersion, $minPhp, '<')) {
            $reasons[] = "Erfordert mindestens PHP {$minPhp} (aktuell aktiv: PHP {$phpVersion}).";
        }

        $minVersion = (string) ($release['min_version'] ?? '1.0.0');
        if (version_compare($installedVersion, $minVersion, '<')) {
            $reasons[] = "Direktes Update erfordert mindestens AstraBB {$minVersion} (aktuell installiert: {$installedVersion}). Bitte zuerst die Zwischenversion installieren.";
        }

        $requiredExts = is_array($release['required_extensions'] ?? null) ? $release['required_extensions'] : [];
        foreach ($requiredExts as $ext) {
            if (! extension_loaded((string) $ext)) {
                $reasons[] = "Erforderliche PHP-Erweiterung fehlt: {$ext}.";
            }
        }

        return $reasons;
    }

    /**
     * Detect warnings about incompatible installed styles or enabled modules declared in release metadata.
     *
     * @param  array<string, mixed>  $release
     * @return list<string>
     */
    public static function collectCompatibilityWarnings(array $release): array
    {
        $warnings = [];

        $incompatibleStyles = is_array($release['incompatible_styles'] ?? null) ? $release['incompatible_styles'] : [];
        if ($incompatibleStyles !== [] && class_exists(\App\Models\Style::class)) {
            try {
                $installedStyles = \App\Models\Style::query()->pluck('name')->all();
                foreach ($incompatibleStyles as $stName) {
                    if (in_array($stName, $installedStyles, true)) {
                        $warnings[] = "Installierter Style „{$stName}“ ist laut Release-Hinweisen möglicherweise nicht vollständig kompatibel und sollte nach dem Update geprüft werden.";
                    }
                }
            } catch (\Throwable) {
                // Ignore if DB not ready
            }
        }

        $incompatibleModules = is_array($release['incompatible_modules'] ?? null) ? $release['incompatible_modules'] : [];
        if ($incompatibleModules !== [] && class_exists(\App\Models\Setting::class)) {
            try {
                foreach ($incompatibleModules as $modKey) {
                    if (\App\Models\Setting::featureEnabled((string) $modKey, false)) {
                        $warnings[] = "Aktives Modul „{$modKey}“ meldet Kompatibilitätshinweise für diese Version.";
                    }
                }
            } catch (\Throwable) {
                // Ignore
            }
        }

        return $warnings;
    }

    /**
     * Verify exact file size and SHA-256 checksum of a downloaded release archive.
     *
     * @param  array<string, mixed>  $release
     */
    public static function verifyPackageFile(string $filePath, array $release): void
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw new RuntimeException('Heruntergeladenes Update-Paket wurde nicht gefunden oder ist nicht lesbar.');
        }

        $expectedSize = (int) ($release['size'] ?? 0);
        $expectedSha256 = strtolower((string) ($release['sha256'] ?? ''));

        if ($expectedSize <= 0 || ! preg_match('/^[a-f0-9]{64}$/', $expectedSha256)) {
            throw new RuntimeException('Signierte Metadaten enthalten keine gültige Paketgröße oder SHA-256-Prüfsumme.');
        }

        $actualSize = (int) filesize($filePath);
        if ($actualSize !== $expectedSize) {
            throw new RuntimeException("Dateigröße stimmt nicht überein (erwartet: {$expectedSize} Bytes, erhalten: {$actualSize} Bytes).");
        }

        $actualSha256 = hash_file('sha256', $filePath);
        if ($actualSha256 === false || ! hash_equals($expectedSha256, strtolower($actualSha256))) {
            throw new RuntimeException('SHA-256-Prüfsumme des Update-Pakets stimmt nicht mit den signierten Metadaten überein.');
        }
    }

    /**
     * @param  array<string, mixed>  $envelope
     * @return array<string, mixed>
     */
    protected static function extractSigned(array $envelope, string $expectedType): array
    {
        if (! isset($envelope['signed']) || ! is_array($envelope['signed'])) {
            throw new RuntimeException("Ungültiges Metadatenformat für „{$expectedType}“ (Feld 'signed' fehlt).");
        }

        $signed = $envelope['signed'];
        if (($signed['type'] ?? null) !== $expectedType) {
            throw new RuntimeException("Unerwarteter Metadatentyp: erwartet „{$expectedType}“.");
        }

        return $signed;
    }

    /**
     * @param  array<string, mixed>  $signed
     */
    protected static function assertNotExpired(array $signed, string $roleName, ?CarbonImmutable $now = null): void
    {
        $expiresRaw = (string) ($signed['expires'] ?? '');
        if ($expiresRaw === '') {
            throw new RuntimeException("Metadaten „{$roleName}“ enthalten kein Ablaufdatum.");
        }

        try {
            $expires = CarbonImmutable::parse($expiresRaw);
        } catch (\Throwable) {
            throw new RuntimeException("Ablaufdatum in Metadaten „{$roleName}“ ist ungültig.");
        }

        $reference = $now ?? CarbonImmutable::now('UTC');
        if ($expires->lessThanOrEqualTo($reference)) {
            throw new RuntimeException("Signierte Metadaten „{$roleName}“ sind am {$expires->toIso8601String()} abgelaufen.");
        }
    }

    /**
     * @param  array<string, mixed>  $envelope
     * @param  array<string, mixed>  $trustedKeys
     * @param  list<string>  $roleKeyIds
     */
    protected static function verifyThresholdSignatures(
        array $envelope,
        array $trustedKeys,
        array $roleKeyIds,
        int $threshold,
        string $roleName
    ): void {
        $signatures = $envelope['signatures'] ?? [];
        if (! is_array($signatures) || $signatures === []) {
            throw new RuntimeException("Metadaten „{$roleName}“ enthalten keine kryptografischen Signaturen.");
        }

        $canonical = static::canonicalJson($envelope['signed']);
        $validKeyIds = [];

        foreach ($signatures as $sigEntry) {
            if (! is_array($sigEntry) || empty($sigEntry['keyid']) || empty($sigEntry['sig'])) {
                continue;
            }
            $keyid = (string) $sigEntry['keyid'];
            if (! in_array($keyid, $roleKeyIds, true) || isset($validKeyIds[$keyid])) {
                continue;
            }

            $keySpec = $trustedKeys[$keyid] ?? null;
            $publicPem = is_array($keySpec) ? ($keySpec['keyval']['public'] ?? null) : null;
            if (! is_string($publicPem) || $publicPem === '') {
                continue;
            }

            $rawSig = base64_decode((string) $sigEntry['sig'], true);
            if ($rawSig === false) {
                continue;
            }

            $verified = @openssl_verify($canonical, $rawSig, $publicPem, OPENSSL_ALGO_SHA256);
            if ($verified === 1) {
                $validKeyIds[$keyid] = true;
            }
        }

        if (count($validKeyIds) < $threshold) {
            throw new RuntimeException("Signaturprüfung für „{$roleName}“ fehlgeschlagen (gültige vertrauenswürdige Signaturen: ".count($validKeyIds).", erforderlich: {$threshold}).");
        }
    }

    protected static function locateOpenSslConfig(): ?string
    {
        $candidates = [
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'openssl.cnf',
            'C:\\Program Files\\Common Files\\SSL\\openssl.cnf',
            '/etc/ssl/openssl.cnf',
        ];

        foreach ($candidates as $path) {
            if (is_string($path) && $path !== '' && is_file($path)) {
                return $path;
            }
        }

        // Minimal fallback openssl.cnf for Windows PHP builds (e.g. Herd-Lite) that ship without one
        $fallback = sys_get_temp_dir().DIRECTORY_SEPARATOR.'astrabb-openssl-minimal.cnf';
        if (! is_file($fallback)) {
            @file_put_contents($fallback, "[req]\ndistinguished_name = req_dn\n[req_dn]\n");
        }

        return is_file($fallback) ? $fallback : null;
    }
}
