<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Models\UserGroup;
use App\Updater\ArchiveInspector;
use App\Updater\ReleaseManifest;
use App\Updater\TufMetadataVerifier;
use App\Updater\UpdateService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

/**
 * Mandatory pre-release acceptance test suite covering all 11 security & release scenarios
 * with ephemeral test keys (NEVER production keys).
 */
class TufReleaseAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    protected array $tempDirs = [];

    protected function tearDown(): void
    {
        foreach ($this->tempDirs as $dir) {
            ArchiveInspector::deleteDirectory($dir);
        }
        parent::tearDown();
    }

    protected function makeTempDir(string $prefix): string
    {
        $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.$prefix.'-'.bin2hex(random_bytes(5));
        mkdir($dir, 0750, true);
        $this->tempDirs[] = $dir;

        return $dir;
    }

    protected function makeAdminUser(): User
    {
        $adminGroup = UserGroup::create([
            'title' => 'Administratoren',
            'badge_color' => '#dc2626',
            'sort_order' => 1,
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_access_acp' => true,
            'can_moderate' => true,
        ]);

        return User::create([
            'name' => 'ReleaseAdmin',
            'email' => 'release-admin@example.test',
            'password' => bcrypt('password123'),
            'user_group_id' => $adminGroup->id,
            'is_admin' => true,
            'is_approved' => true,
        ]);
    }

    /**
     * @param  array<string, string>  $files
     */
    protected function createUpdateZip(string $repoDir, string $version, array $files): string
    {
        $zipName = "astrabb-{$version}-update.zip";
        $zipPath = $repoDir.DIRECTORY_SEPARATOR.$zipName;

        $manifestFiles = [];
        foreach ($files as $rel => $content) {
            $norm = ReleaseManifest::normalizePath($rel);
            $manifestFiles[$norm] = [
                'sha256' => hash('sha256', $content),
                'size' => strlen($content),
            ];
        }
        ksort($manifestFiles);

        $manifest = [
            'version' => $version,
            'generated_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'files' => $manifestFiles,
        ];

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
        foreach ($files as $rel => $content) {
            $zip->addFromString(ReleaseManifest::normalizePath($rel), $content);
        }
        $zip->addFromString('release-manifest.json', (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->close();

        return $zipPath;
    }

    /**
     * @return array{root: string, storage: string}
     */
    protected function makeSandboxInstallation(string $version = '1.0.0'): array
    {
        $root = $this->makeTempDir('astrabb-sandbox');
        $storage = $this->makeTempDir('astrabb-updater-storage');

        foreach (['app', 'config', 'database/migrations', 'resources/views', 'public/build', 'public/uploads', 'storage/app/private'] as $d) {
            mkdir($root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $d), 0750, true);
        }

        file_put_contents($root.'/config/astrabb.php', "<?php return ['version' => '{$version}'];\n");
        file_put_contents($root.'/public/build/manifest.json', '{"v":"'.$version.'"}');
        $manifest = ReleaseManifest::generate($root, $version);
        file_put_contents($root.'/release-manifest.json', (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        file_put_contents($root.'/.env', "APP_KEY=base64:TEST_ORIGINAL_KEY\n");

        return ['root' => $root, 'storage' => $storage];
    }

    /**
     * Scenarios 1, 2, 3, 5:
     * - Initial release 1.0.0 (and anti-reset guard without --initial)
     * - Multiple timestamp refreshes between releases (v1 -> v2 -> v3)
     * - Update 1.0.0 -> 1.0.1 preserving history & monotonic versions
     * - Subsequent update 1.0.1 -> 1.0.2 preserving all 3 releases
     */
    public function test_acceptance_initial_release_sequential_updates_and_multiple_timestamp_refreshes(): void
    {
        $keysDir = $this->makeTempDir('tuf-acc-keys');
        $metaDir = $this->makeTempDir('tuf-acc-meta');
        $sandbox = $this->makeSandboxInstallation('1.0.0');
        $admin = $this->makeAdminUser();
        Setting::setValue('installed_version', '1.0.0');

        // Generate 4-role test keyset
        $this->artisan('astrabb:release:keygen', ['--out' => $keysDir])->assertExitCode(0);

        // Build 1.0.0 ZIP
        $zip100 = $this->createUpdateZip($metaDir, '1.0.0', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.0'];\n",
            'public/build/manifest.json' => '{"v":"1.0.0"}',
        ]);

        // Guard: signing WITHOUT --initial when no history exists MUST FAIL (anti-reset!)
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.0',
            '--zip' => $zip100,
            '--package-url' => 'local://astrabb-1.0.0-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $metaDir,
        ])->assertExitCode(1);

        // Scenario 1: Initial release 1.0.0 with --initial
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.0',
            '--zip' => $zip100,
            '--package-url' => 'local://astrabb-1.0.0-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $metaDir,
            '--initial' => true,
        ])->assertExitCode(0);

        // Verify consistent snapshot files exist
        $this->assertFileExists($metaDir.'/1.root.json');
        $this->assertFileExists($metaDir.'/1.targets.json');
        $this->assertFileExists($metaDir.'/1.snapshot.json');
        $this->assertFileExists($metaDir.'/timestamp.json');

        // Scenario 5: Multiple timestamp refreshes between releases (timestamp v1 -> v2 -> v3)
        $this->artisan('astrabb:release:refresh-timestamp', [
            '--metadata-dir' => $metaDir,
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
        ])->assertExitCode(0);
        $this->artisan('astrabb:release:refresh-timestamp', [
            '--metadata-dir' => $metaDir,
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
        ])->assertExitCode(0);

        $tsAfterRefresh = json_decode((string) file_get_contents($metaDir.'/timestamp.json'), true);
        $this->assertSame(3, (int) $tsAfterRefresh['signed']['version']);
        $this->assertSame(1, (int) $tsAfterRefresh['signed']['meta']['snapshot.json']['version']);

        // Configure client against local signed repo
        Config::set('astrabb.trust_root_path', $keysDir.'/root.json');
        Config::set('astrabb.update_local_repo', $metaDir);
        Config::set('astrabb.min_free_disk_bytes', 1024);

        $updater = new UpdateService($sandbox['root'], $sandbox['storage']);
        $check100 = $updater->checkForUpdates(true);
        $this->assertSame('up_to_date', $check100['status']);
        $this->assertSame('3', Setting::getValue('tuf_timestamp_version'));

        // Scenario 2: Publish 1.0.1 (no --initial!) -> targets v2, snapshot v2, timestamp v4
        $zip101 = $this->createUpdateZip($metaDir, '1.0.1', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.1'];\n",
            'public/build/manifest.json' => '{"v":"1.0.1"}',
        ]);
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.1',
            '--zip' => $zip101,
            '--package-url' => 'local://astrabb-1.0.1-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $metaDir,
        ])->assertExitCode(0);

        $targetsV2 = json_decode((string) file_get_contents($metaDir.'/2.targets.json'), true);
        $this->assertSame(2, (int) $targetsV2['signed']['version']);
        $this->assertCount(2, $targetsV2['signed']['releases']); // 1.0.0 preserved + 1.0.1 added
        $tsV4 = json_decode((string) file_get_contents($metaDir.'/timestamp.json'), true);
        $this->assertSame(4, (int) $tsV4['signed']['version']);

        // Run update 1.0.0 -> 1.0.1
        $check101 = $updater->checkForUpdates(true);
        $this->assertSame('update_available', $check101['status']);
        $this->assertSame('1.0.1', $check101['recommended_release']['version']);
        $run101 = $updater->runToCompletion($updater->startRun($admin, '1.0.1'));
        $this->assertSame('completed', $run101->status, (string) $run101->error_message);
        $this->assertSame('1.0.1', $updater->installedVersion());

        // Scenario 3: Publish 1.0.2 -> targets v3, snapshot v3, timestamp v5; update 1.0.1 -> 1.0.2
        $zip102 = $this->createUpdateZip($metaDir, '1.0.2', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.2'];\n",
            'public/build/manifest.json' => '{"v":"1.0.2"}',
        ]);
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.2',
            '--zip' => $zip102,
            '--package-url' => 'local://astrabb-1.0.2-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $metaDir,
        ])->assertExitCode(0);

        $targetsV3 = json_decode((string) file_get_contents($metaDir.'/3.targets.json'), true);
        $this->assertCount(3, $targetsV3['signed']['releases']); // 1.0.0, 1.0.1, 1.0.2 all preserved

        $run102 = $updater->runToCompletion($updater->startRun($admin, '1.0.2'));
        $this->assertSame('completed', $run102->status, (string) $run102->error_message);
        $this->assertSame('1.0.2', $updater->installedVersion());

        // Expiry check command succeeds cleanly
        $this->artisan('astrabb:release:check-expiry', [
            '--metadata-dir' => $metaDir,
            '--root' => $keysDir.'/root.json',
        ])->assertExitCode(0);
    }

    /**
     * Scenario 4: Skipping a version (1.0.0 -> 1.0.2 directly).
     */
    public function test_acceptance_skip_version_1_0_0_to_1_0_2(): void
    {
        $keysDir = $this->makeTempDir('tuf-skip-keys');
        $metaDir = $this->makeTempDir('tuf-skip-meta');
        $sandbox = $this->makeSandboxInstallation('1.0.0');
        $admin = $this->makeAdminUser();
        Setting::setValue('installed_version', '1.0.0');

        $this->artisan('astrabb:release:keygen', ['--out' => $keysDir])->assertExitCode(0);

        foreach (['1.0.0', '1.0.1', '1.0.2'] as $i => $ver) {
            $zip = $this->createUpdateZip($metaDir, $ver, [
                'config/astrabb.php' => "<?php return ['version' => '{$ver}'];\n",
                'public/build/manifest.json' => '{"v":"'.$ver.'"}',
            ]);
            $args = [
                '--release-version' => $ver,
                '--zip' => $zip,
                '--package-url' => "local://astrabb-{$ver}-update.zip",
                '--targets-key' => $keysDir.'/ci-targets-key.json',
                '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
                '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
                '--root' => $keysDir.'/root.json',
                '--out-dir' => $metaDir,
            ];
            if ($i === 0) {
                $args['--initial'] = true;
            }
            $this->artisan('astrabb:release:sign', $args)->assertExitCode(0);
        }

        Config::set('astrabb.trust_root_path', $keysDir.'/root.json');
        Config::set('astrabb.update_local_repo', $metaDir);
        Config::set('astrabb.min_free_disk_bytes', 1024);

        $updater = new UpdateService($sandbox['root'], $sandbox['storage']);
        $check = $updater->checkForUpdates(true);
        $this->assertSame('update_available', $check['status']);
        $this->assertSame('1.0.2', $check['recommended_release']['version']);

        $run = $updater->runToCompletion($updater->startRun($admin, '1.0.2'));
        $this->assertSame('completed', $run->status, (string) $run->error_message);
        $this->assertSame('1.0.2', $updater->installedVersion());
    }

    /**
     * Scenario 6: Concurrent release and timestamp refresh race protection
     * (shared workflow concurrency group + non-force git push rejection on stale metadata).
     */
    public function test_acceptance_concurrent_release_and_timestamp_refresh_conflict_protection(): void
    {
        // 1. Verify release.yml and tuf-timestamp-refresh.yml share the exact same concurrency group
        $releaseYml = (string) file_get_contents(base_path('.github/workflows/release.yml'));
        $refreshYml = (string) file_get_contents(base_path('.github/workflows/tuf-timestamp-refresh.yml'));
        $this->assertStringContainsString('group: astrabb-tuf-metadata-publish', $releaseYml);
        $this->assertStringContainsString('group: astrabb-tuf-metadata-publish', $refreshYml);
        $this->assertStringContainsString('cancel-in-progress: false', $releaseYml);
        $this->assertStringContainsString('cancel-in-progress: false', $refreshYml);

        // 2. Simulate concurrent publish race against a bare Git remote for tuf-metadata
        $keysDir = $this->makeTempDir('tuf-race-keys');
        $bareRepo = $this->makeTempDir('tuf-race-bare');
        $cloneRelease = $this->makeTempDir('tuf-race-release');
        $cloneRefresh = $this->makeTempDir('tuf-race-refresh');

        $this->artisan('astrabb:release:keygen', ['--out' => $keysDir])->assertExitCode(0);

        $exec = function (string $cmd): array {
            $out = [];
            $code = 0;
            exec($cmd.' 2>&1', $out, $code);

            return ['code' => $code, 'output' => implode("\n", $out)];
        };

        $this->assertSame(0, $exec('git init --bare '.escapeshellarg($bareRepo))['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRelease).' init')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRelease).' checkout --orphan tuf-metadata')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRelease).' config user.name "Test"')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRelease).' config user.email "test@example.test"')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRelease).' remote add origin '.escapeshellarg($bareRepo))['code']);

        $zip100 = $this->createUpdateZip($cloneRelease, '1.0.0', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.0'];\n",
            'public/build/manifest.json' => '{"v":"1.0.0"}',
        ]);
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.0',
            '--zip' => $zip100,
            '--package-url' => 'local://astrabb-1.0.0-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $cloneRelease,
            '--initial' => true,
        ])->assertExitCode(0);

        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRelease).' add root.json 1.root.json targets.json 1.targets.json snapshot.json 1.snapshot.json timestamp.json')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRelease).' commit -m "init 1.0.0"')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRelease).' push origin tuf-metadata')['code']);

        // Second runner clones the same base commit concurrently (binary/LF-preserving checkout)
        ArchiveInspector::deleteDirectory($cloneRefresh);
        $this->assertSame(0, $exec('git -c core.autocrlf=false clone --branch tuf-metadata --single-branch '.escapeshellarg($bareRepo).' '.escapeshellarg($cloneRefresh))['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRefresh).' config user.name "Test"')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRefresh).' config user.email "test@example.test"')['code']);

        // Refresh runner wins first and pushes timestamp v2
        $this->artisan('astrabb:release:refresh-timestamp', [
            '--metadata-dir' => $cloneRefresh,
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
        ])->assertExitCode(0);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRefresh).' add timestamp.json')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRefresh).' commit -m "refresh ts v2"')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRefresh).' push origin tuf-metadata')['code']);

        // Release runner signs 1.0.1 based on stale state and attempts non-force push -> MUST BE REJECTED!
        $zip101 = $this->createUpdateZip($cloneRelease, '1.0.1', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.1'];\n",
            'public/build/manifest.json' => '{"v":"1.0.1"}',
        ]);
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.1',
            '--zip' => $zip101,
            '--package-url' => 'local://astrabb-1.0.1-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $cloneRelease,
        ])->assertExitCode(0);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRelease).' add root.json targets.json 2.targets.json snapshot.json 2.snapshot.json timestamp.json')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($cloneRelease).' commit -m "stale 1.0.1"')['code']);

        $stalePush = $exec('git -C '.escapeshellarg($cloneRelease).' push origin tuf-metadata');
        $this->assertNotSame(0, $stalePush['code'], 'Stale concurrent non-force push must be rejected by Git.');
    }

    /**
     * Scenarios 7, 8, 9:
     * - Missing or invalid signing keys (and keygen overwrite protection)
     * - Expired metadata (root, timestamp, snapshot, targets)
     * - Metadata tampering & rollback attacks
     */
    public function test_acceptance_missing_keys_expired_metadata_and_tampering_are_rejected(): void
    {
        $keysDir = $this->makeTempDir('tuf-sec-keys');
        $otherKeysDir = $this->makeTempDir('tuf-sec-other-keys');
        $metaDir = $this->makeTempDir('tuf-sec-meta');

        $this->artisan('astrabb:release:keygen', ['--out' => $keysDir])->assertExitCode(0);
        $this->artisan('astrabb:release:keygen', ['--out' => $otherKeysDir])->assertExitCode(0);

        $zip100 = $this->createUpdateZip($metaDir, '1.0.0', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.0'];\n",
            'public/build/manifest.json' => '{"v":"1.0.0"}',
        ]);

        // 7a. Missing key file rejected
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.0',
            '--zip' => $zip100,
            '--package-url' => 'local://astrabb-1.0.0-update.zip',
            '--targets-key' => $keysDir.'/missing.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $metaDir,
            '--initial' => true,
        ])->assertExitCode(1);

        // 7b. Wrong role key (targets key passed as snapshot key) rejected
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.0',
            '--zip' => $zip100,
            '--package-url' => 'local://astrabb-1.0.0-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-targets-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $metaDir,
            '--initial' => true,
        ])->assertExitCode(1);

        // 7c. Untrusted key (from a different keyset) fails root verification
        try {
            $this->artisan('astrabb:release:sign', [
                '--release-version' => '1.0.0',
                '--zip' => $zip100,
                '--package-url' => 'local://astrabb-1.0.0-update.zip',
                '--targets-key' => $otherKeysDir.'/ci-targets-key.json',
                '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
                '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
                '--root' => $keysDir.'/root.json',
                '--out-dir' => $metaDir,
                '--initial' => true,
            ]);
            $this->fail('Signing with untrusted key should fail verification.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Signaturprüfung', $e->getMessage());
        }

        // Valid initial sign
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.0',
            '--zip' => $zip100,
            '--package-url' => 'local://astrabb-1.0.0-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $metaDir,
            '--initial' => true,
        ])->assertExitCode(0);

        // Scenario 8: Expired metadata checks for all 4 roles via simulated future clock
        $rootEnv = json_decode((string) file_get_contents($metaDir.'/root.json'), true);
        $tsEnv = json_decode((string) file_get_contents($metaDir.'/timestamp.json'), true);
        $rawSnap = (string) file_get_contents($metaDir.'/snapshot.json');
        $rawTargets = (string) file_get_contents($metaDir.'/targets.json');

        $rootSigned = TufMetadataVerifier::verifyRoot($rootEnv);

        // Timestamp expires in +7d -> fails at +8d
        try {
            TufMetadataVerifier::verifyTimestamp($tsEnv, $rootSigned, null, CarbonImmutable::now('UTC')->addDays(8));
            $this->fail('Expired timestamp should be rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('abgelaufen', $e->getMessage());
        }

        // Snapshot expires in +30d -> fails at +31d
        $tsSigned = TufMetadataVerifier::verifyTimestamp($tsEnv, $rootSigned);
        try {
            TufMetadataVerifier::verifySnapshot($rawSnap, $rootSigned, $tsSigned, null, CarbonImmutable::now('UTC')->addDays(31));
            $this->fail('Expired snapshot should be rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('abgelaufen', $e->getMessage());
        }

        // Targets expires in +90d -> fails at +91d
        $snapSigned = TufMetadataVerifier::verifySnapshot($rawSnap, $rootSigned, $tsSigned);
        try {
            TufMetadataVerifier::verifyTargets($rawTargets, $rootSigned, $snapSigned, null, CarbonImmutable::now('UTC')->addDays(91));
            $this->fail('Expired targets should be rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('abgelaufen', $e->getMessage());
        }

        // Root expires in +3y -> fails at +4y
        try {
            TufMetadataVerifier::verifyRoot($rootEnv, null, null, CarbonImmutable::now('UTC')->addYears(4));
            $this->fail('Expired root should be rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('abgelaufen', $e->getMessage());
        }

        // Scenario 9: Tampered snapshot.json rejected
        try {
            TufMetadataVerifier::verifySnapshot($rawSnap.' ', $rootSigned, $tsSigned);
            $this->fail('Tampered snapshot.json should be rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Integritätsfehler', $e->getMessage());
        }

        // Scenario 9: Tampered targets.json rejected
        try {
            TufMetadataVerifier::verifyTargets($rawTargets.' ', $rootSigned, $snapSigned);
            $this->fail('Tampered targets.json should be rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Integritätsfehler', $e->getMessage());
        }

        // Scenario 9: Rollback attack rejected (minVersion 2 vs version 1)
        try {
            TufMetadataVerifier::verifySnapshot($rawSnap, $rootSigned, $tsSigned, 2);
            $this->fail('Snapshot rollback should be rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Rollback-Schutz', $e->getMessage());
        }

        // Scenario 9: Duplicate release version rejected by release:sign
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.0',
            '--zip' => $zip100,
            '--package-url' => 'local://astrabb-1.0.0-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $metaDir,
        ])->assertExitCode(1);
    }

    /**
     * Scenario 10: Full offline key rotation (v1 -> v2) with client chained verification,
     * plus rejection of skipped v1 -> v3 and unsigned-by-old-root v2.
     */
    public function test_acceptance_key_rotation_v1_to_v2_and_invalid_rotation_rejection(): void
    {
        $v1Keys = $this->makeTempDir('tuf-rot-v1');
        $v2Keys = $this->makeTempDir('tuf-rot-v2');
        $metaDir = $this->makeTempDir('tuf-rot-meta');
        $sandbox = $this->makeSandboxInstallation('1.0.0');
        Setting::setValue('installed_version', '1.0.0');

        // Generate v1 keys & publish 1.0.0
        $this->artisan('astrabb:release:keygen', ['--out' => $v1Keys])->assertExitCode(0);
        $zip100 = $this->createUpdateZip($metaDir, '1.0.0', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.0'];\n",
            'public/build/manifest.json' => '{"v":"1.0.0"}',
        ]);
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.0',
            '--zip' => $zip100,
            '--package-url' => 'local://astrabb-1.0.0-update.zip',
            '--targets-key' => $v1Keys.'/ci-targets-key.json',
            '--snapshot-key' => $v1Keys.'/ci-snapshot-key.json',
            '--timestamp-key' => $v1Keys.'/ci-timestamp-key.json',
            '--root' => $v1Keys.'/root.json',
            '--out-dir' => $metaDir,
            '--initial' => true,
        ])->assertExitCode(0);

        // Client trusts bundled v1 root.json
        Config::set('astrabb.trust_root_path', $v1Keys.'/root.json');
        Config::set('astrabb.update_local_repo', $metaDir);

        $updater = new UpdateService($sandbox['root'], $sandbox['storage']);
        $this->assertSame('up_to_date', $updater->checkForUpdates(true)['status']);
        $this->assertSame('1', Setting::getValue('tuf_root_version'));

        // Offline rotate ALL 4 roles v1 -> v2
        $this->artisan('astrabb:release:rotate-root', [
            '--current-root' => $v1Keys.'/root.json',
            '--old-root-key' => $v1Keys.'/offline-root-key.json',
            '--out' => $v2Keys,
            '--rotate-root' => true,
            '--rotate-targets' => true,
            '--rotate-snapshot' => true,
            '--rotate-timestamp' => true,
        ])->assertExitCode(0);

        // Publish rotated 2.root.json + root.json and sign 1.0.1 with the NEW v2 online keys!
        copy($v2Keys.'/2.root.json', $metaDir.'/2.root.json');
        copy($v2Keys.'/root.json', $metaDir.'/root.json');

        $zip101 = $this->createUpdateZip($metaDir, '1.0.1', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.1'];\n",
            'public/build/manifest.json' => '{"v":"1.0.1"}',
        ]);
        // Re-sign fresh metadata chain under v2 keys (note: previous metadata was signed by rotated-out v1 keys, so we initialize v2 online chain)
        $metaV2Dir = $this->makeTempDir('tuf-rot-meta-v2');
        copy($v2Keys.'/2.root.json', $metaV2Dir.'/2.root.json');
        copy($v1Keys.'/1.root.json', $metaV2Dir.'/1.root.json');
        copy($zip101, $metaV2Dir.'/astrabb-1.0.1-update.zip');

        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.1',
            '--zip' => $metaV2Dir.'/astrabb-1.0.1-update.zip',
            '--package-url' => 'local://astrabb-1.0.1-update.zip',
            '--targets-key' => $v2Keys.'/ci-targets-key-v2.json',
            '--snapshot-key' => $v2Keys.'/ci-snapshot-key-v2.json',
            '--timestamp-key' => $v2Keys.'/ci-timestamp-key-v2.json',
            '--root' => $v2Keys.'/root.json',
            '--out-dir' => $metaV2Dir,
            '--initial' => true,
        ])->assertExitCode(0);

        // Client STILL only has bundled v1 root.json, points to repo with 2.root.json + v2-signed metadata!
        Config::set('astrabb.update_local_repo', $metaV2Dir);
        $checkAfterRotation = $updater->checkForUpdates(true);
        $this->assertSame('update_available', $checkAfterRotation['status'], (string) ($checkAfterRotation['error'] ?? ''));
        $this->assertSame('1.0.1', $checkAfterRotation['recommended_release']['version']);
        $this->assertSame('2', Setting::getValue('tuf_root_version'));
        $this->assertFileExists($sandbox['storage'].'/trusted-root.json');

        // Reject skipped root version (v1 -> v3 without v2)
        $v1RootEnv = json_decode((string) file_get_contents($v1Keys.'/root.json'), true);
        $v1RootSigned = TufMetadataVerifier::verifyRoot($v1RootEnv);
        $v1RootKey = json_decode((string) file_get_contents($v1Keys.'/offline-root-key.json'), true);
        $skippedV3Signed = array_merge($v1RootSigned, ['version' => 3]);
        $skippedV3Env = TufMetadataVerifier::signEnvelope($skippedV3Signed, [$v1RootKey['keyid'] => $v1RootKey['private_pem']]);
        try {
            TufMetadataVerifier::verifyRoot($skippedV3Env, $v1RootSigned, 2);
            $this->fail('Skipping root version 1 -> 3 must be rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Ungültige Root-Rotation', $e->getMessage());
        }

        // Reject root v2 signed ONLY by new root key (missing old root v1 signature)
        $rogueRootKey = TufMetadataVerifier::generateKeyPair();
        $rogueV2Signed = $v1RootSigned;
        $rogueV2Signed['version'] = 2;
        $rogueV2Signed['keys'][$rogueRootKey['keyid']] = [
            'keytype' => 'ecdsa',
            'scheme' => 'ecdsa-sha2-nistp256',
            'keyval' => ['public' => $rogueRootKey['public_pem']],
        ];
        $rogueV2Signed['roles']['root'] = ['keyids' => [$rogueRootKey['keyid']], 'threshold' => 1];
        $rogueV2Env = TufMetadataVerifier::signEnvelope($rogueV2Signed, [$rogueRootKey['keyid'] => $rogueRootKey['private_pem']]);
        try {
            TufMetadataVerifier::verifyRoot($rogueV2Env, $v1RootSigned, 2);
            $this->fail('Root rotation not signed by old root must be rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Schlüsselrotation', $e->getMessage());
        }
    }

    /**
     * Maintenance & Alerting:
     * - Controlled targets.json renewal (>90 days without a new software release)
     * - Preserves all existing releases verbatim, bumps versions monotonically
     * - Machine-readable expiry report JSON for GitHub Issue alerting
     */
    public function test_acceptance_controlled_targets_renewal_and_expiry_alert_report(): void
    {
        $keysDir = $this->makeTempDir('tuf-renew-keys');
        $metaDir = $this->makeTempDir('tuf-renew-meta');
        $reportPath = $metaDir.DIRECTORY_SEPARATOR.'expiry-report.json';

        $this->artisan('astrabb:release:keygen', ['--out' => $keysDir])->assertExitCode(0);
        $zip100 = $this->createUpdateZip($metaDir, '1.0.0', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.0'];\n",
            'public/build/manifest.json' => '{"v":"1.0.0"}',
        ]);
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.0',
            '--zip' => $zip100,
            '--package-url' => 'local://astrabb-1.0.0-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $metaDir,
            '--initial' => true,
        ])->assertExitCode(0);

        // Reject root key in renew-targets
        $this->artisan('astrabb:release:renew-targets', [
            '--metadata-dir' => $metaDir,
            '--targets-key' => $keysDir.'/offline-root-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
        ])->assertExitCode(1);

        // Valid controlled renewal without a new software release
        $this->artisan('astrabb:release:renew-targets', [
            '--metadata-dir' => $metaDir,
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
        ])->assertExitCode(0);

        $renewedTargets = json_decode((string) file_get_contents($metaDir.'/2.targets.json'), true);
        $this->assertSame(2, (int) $renewedTargets['signed']['version']);
        $this->assertCount(1, $renewedTargets['signed']['releases']);
        $this->assertSame('1.0.0', $renewedTargets['signed']['releases'][0]['version']);

        // Expiry report JSON triggers warning when warn-targets threshold is exceeded (e.g. 120d > 90d)
        $this->artisan('astrabb:release:check-expiry', [
            '--metadata-dir' => $metaDir,
            '--root' => $keysDir.'/root.json',
            '--warn-targets' => 120,
            '--json-out' => $reportPath,
        ])->assertExitCode(0);

        $report = json_decode((string) file_get_contents($reportPath), true);
        $this->assertTrue($report['chain_valid']);
        $this->assertFalse($report['has_expired']);
        $this->assertTrue($report['has_warning']);
        $this->assertTrue($report['roles']['targets']['warning']);
    }

    /**
     * Isolated Staging Release Pipeline + Interrupted Publish Recovery + One-Click Update
     * using separate test keys and isolated bare Git metadata remote (zero production impact).
     */
    public function test_acceptance_isolated_staging_release_resumable_publish_and_one_click_update(): void
    {
        $keysDir = $this->makeTempDir('tuf-stg-keys');
        $bareRemote = $this->makeTempDir('tuf-stg-remote');
        $runner1 = $this->makeTempDir('tuf-stg-r1');
        $runner2Fail = $this->makeTempDir('tuf-stg-r2-fail');
        $runner2Resume = $this->makeTempDir('tuf-stg-r2-resume');
        $publishedMirror = $this->makeTempDir('tuf-stg-mirror');
        $sandbox = $this->makeSandboxInstallation('1.0.0');
        $admin = $this->makeAdminUser();
        Setting::setValue('installed_version', '1.0.0');

        $this->artisan('astrabb:release:keygen', ['--out' => $keysDir])->assertExitCode(0);

        $exec = function (string $cmd): array {
            $out = [];
            $code = 0;
            exec($cmd.' 2>&1', $out, $code);

            return ['code' => $code, 'output' => implode("\n", $out)];
        };

        // 1. Initialize isolated staging bare remote & publish 1.0.0
        $this->assertSame(0, $exec('git init --bare '.escapeshellarg($bareRemote))['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner1).' init')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner1).' checkout --orphan tuf-metadata')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner1).' config user.name "Staging Bot"')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner1).' config user.email "staging@example.test"')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner1).' remote add origin '.escapeshellarg($bareRemote))['code']);
        file_put_contents($runner1.'/.gitattributes', "*.json -text\n");

        $zip100 = $this->createUpdateZip($publishedMirror, '1.0.0', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.0'];\n",
            'public/build/manifest.json' => '{"v":"1.0.0"}',
        ]);
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.0',
            '--zip' => $zip100,
            '--package-url' => 'local://astrabb-1.0.0-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $runner1,
            '--initial' => true,
        ])->assertExitCode(0);

        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner1).' add .gitattributes root.json 1.root.json targets.json 1.targets.json snapshot.json 1.snapshot.json timestamp.json')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner1).' commit -m "staging v1.0.0"')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner1).' push origin tuf-metadata')['code']);

        // 2. Simulate an interrupted 1.0.1 publish (ZIP uploaded to mirror, metadata signed locally, runner dies BEFORE push!)
        $zip101 = $this->createUpdateZip($publishedMirror, '1.0.1', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.1'];\n",
            'public/build/manifest.json' => '{"v":"1.0.1"}',
        ]);
        ArchiveInspector::deleteDirectory($runner2Fail);
        $this->assertSame(0, $exec('git -c core.autocrlf=false clone --branch tuf-metadata --single-branch '.escapeshellarg($bareRemote).' '.escapeshellarg($runner2Fail))['code']);
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.1',
            '--zip' => $zip101,
            '--package-url' => 'local://astrabb-1.0.1-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $runner2Fail,
        ])->assertExitCode(0);
        // Runner dies before pushing! Remote is still cleanly at v1.0.0.

        // 3. Resume 1.0.1 publish on a fresh runner -> cleanly verifies remote v1.0.0 history, signs v1.0.1 (v2), pushes!
        ArchiveInspector::deleteDirectory($runner2Resume);
        $this->assertSame(0, $exec('git -c core.autocrlf=false clone --branch tuf-metadata --single-branch '.escapeshellarg($bareRemote).' '.escapeshellarg($runner2Resume))['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner2Resume).' config user.name "Staging Bot"')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner2Resume).' config user.email "staging@example.test"')['code']);
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.1',
            '--zip' => $zip101,
            '--package-url' => 'local://astrabb-1.0.1-update.zip',
            '--targets-key' => $keysDir.'/ci-targets-key.json',
            '--snapshot-key' => $keysDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keysDir.'/ci-timestamp-key.json',
            '--root' => $keysDir.'/root.json',
            '--out-dir' => $runner2Resume,
        ])->assertExitCode(0);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner2Resume).' add root.json targets.json 2.targets.json snapshot.json 2.snapshot.json timestamp.json')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner2Resume).' commit -m "staging v1.0.1 resumed"')['code']);
        $this->assertSame(0, $exec('git -C '.escapeshellarg($runner2Resume).' push origin tuf-metadata')['code']);

        // 4. Mirror published tuf-metadata checkout alongside ZIPs and run One-Click Update from 1.0.0 -> 1.0.1
        $checkoutDir = $this->makeTempDir('tuf-stg-checkout');
        ArchiveInspector::deleteDirectory($checkoutDir);
        $this->assertSame(0, $exec('git -c core.autocrlf=false clone --branch tuf-metadata --single-branch '.escapeshellarg($bareRemote).' '.escapeshellarg($checkoutDir))['code']);
        copy($zip100, $checkoutDir.'/astrabb-1.0.0-update.zip');
        copy($zip101, $checkoutDir.'/astrabb-1.0.1-update.zip');

        Config::set('astrabb.trust_root_path', $keysDir.'/root.json');
        Config::set('astrabb.update_local_repo', $checkoutDir);
        Config::set('astrabb.min_free_disk_bytes', 1024);

        $updater = new UpdateService($sandbox['root'], $sandbox['storage']);
        $check = $updater->checkForUpdates(true);
        $this->assertSame('update_available', $check['status']);
        $this->assertSame('1.0.1', $check['recommended_release']['version']);

        $run = $updater->runToCompletion($updater->startRun($admin, '1.0.1'));
        $this->assertSame('completed', $run->status, (string) $run->error_message);
        $this->assertSame('1.0.1', $updater->installedVersion());
        $this->assertStringContainsString('1.0.1', (string) file_get_contents($sandbox['root'].'/config/astrabb.php'));
    }
}
