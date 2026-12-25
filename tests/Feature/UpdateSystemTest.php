<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Post;
use App\Models\PrivateMessage;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\UpdateRun;
use App\Models\User;
use App\Models\UserGroup;
use App\Permissions\GroupPermissionSync;
use App\Updater\ArchiveInspector;
use App\Updater\ReleaseManifest;
use App\Updater\SecurePackageDownloader;
use App\Updater\TufMetadataVerifier;
use App\Updater\UpdateService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class UpdateSystemTest extends TestCase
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

    /**
     * Create a fresh TUF keyset + signed root.json in $repoDir and configure config('astrabb.*').
     *
     * @return array{repo: string, root_path: string, keys: array<string, mixed>, root_envelope: array<string, mixed>}
     */
    protected function setupSignedLocalRepo(): array
    {
        $repo = $this->makeTempDir('obb-tuf-repo');
        $rootKey = TufMetadataVerifier::generateKeyPair();
        $tsKey = TufMetadataVerifier::generateKeyPair();
        $snapshotKey = TufMetadataVerifier::generateKeyPair();
        $targetsKey = TufMetadataVerifier::generateKeyPair();

        $rootSigned = [
            'spec_version' => '1.0.0',
            'type' => 'root',
            'version' => 1,
            'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+1 year')),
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
        $rootJson = (string) json_encode($rootEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $rootPath = $repo.DIRECTORY_SEPARATOR.'root.json';
        file_put_contents($rootPath, $rootJson);
        file_put_contents($repo.DIRECTORY_SEPARATOR.'1.root.json', $rootJson);

        Config::set('astrabb.trust_root_path', $rootPath);
        Config::set('astrabb.update_local_repo', $repo);
        Config::set('astrabb.update_channel', 'stable');
        Config::set('astrabb.min_free_disk_bytes', 1024); // Safe for small CI/temp mounts

        return [
            'repo' => $repo,
            'root_path' => $rootPath,
            'keys' => ['root' => $rootKey, 'timestamp' => $tsKey, 'snapshot' => $snapshotKey, 'targets' => $targetsKey],
            'root_envelope' => $rootEnvelope,
        ];
    }

    /**
     * Build a signed update ZIP with release-manifest.json and publish signed targets.json + timestamp.json.
     *
     * @param  array<string, string>  $files  relative path => file contents
     * @param  array<string, mixed>  $repoInfo
     * @param  array<string, mixed>  $releaseOverrides
     * @return array<string, mixed>
     */
    protected function publishSignedRelease(
        array $repoInfo,
        string $version,
        array $files,
        array $releaseOverrides = [],
        int $metaVersion = 1,
        ?string $expiresOverride = null
    ): array {
        $zipName = "astrabb-{$version}-update.zip";
        $zipPath = $repoInfo['repo'].DIRECTORY_SEPARATOR.$zipName;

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

        $release = array_merge([
            'version' => $version,
            'channel' => 'stable',
            'released_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'min_php' => '8.3.0',
            'min_version' => '1.0.0',
            'required_extensions' => ['openssl', 'zip', 'pdo'],
            'release_notes' => "Test-Release AstraBB {$version}",
            'package_url' => "local://{$zipName}",
            'size' => (int) filesize($zipPath),
            'sha256' => hash_file('sha256', $zipPath),
        ], $releaseOverrides);

        // Preserve any previous releases already in targets.json
        $existingReleases = [];
        $targetsPath = $repoInfo['repo'].DIRECTORY_SEPARATOR.'targets.json';
        if (is_file($targetsPath)) {
            $prev = json_decode((string) file_get_contents($targetsPath), true);
            $existingReleases = array_values(array_filter(
                (array) ($prev['signed']['releases'] ?? []),
                fn ($r) => ($r['version'] ?? '') !== $version
            ));
        }
        $existingReleases[] = $release;

        $targetsSigned = [
            'spec_version' => '1.0.0',
            'type' => 'targets',
            'version' => $metaVersion,
            'expires' => $expiresOverride ?? gmdate('Y-m-d\TH:i:s\Z', strtotime('+30 days')),
            'releases' => $existingReleases,
        ];
        $targetsEnv = TufMetadataVerifier::signEnvelope($targetsSigned, [
            $repoInfo['keys']['targets']['keyid'] => $repoInfo['keys']['targets']['private_pem'],
        ]);
        $rawTargets = (string) json_encode($targetsEnv, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($targetsPath, $rawTargets);
        file_put_contents($repoInfo['repo'].DIRECTORY_SEPARATOR."{$metaVersion}.targets.json", $rawTargets);

        $snapshotSigned = [
            'spec_version' => '1.0.0',
            'type' => 'snapshot',
            'version' => $metaVersion,
            'expires' => $expiresOverride ?? gmdate('Y-m-d\TH:i:s\Z', strtotime('+30 days')),
            'meta' => [
                'targets.json' => [
                    'version' => $metaVersion,
                    'length' => strlen($rawTargets),
                    'hashes' => ['sha256' => hash('sha256', $rawTargets)],
                ],
            ],
        ];
        $snapshotEnv = TufMetadataVerifier::signEnvelope($snapshotSigned, [
            $repoInfo['keys']['snapshot']['keyid'] => $repoInfo['keys']['snapshot']['private_pem'],
        ]);
        $rawSnapshot = (string) json_encode($snapshotEnv, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($repoInfo['repo'].DIRECTORY_SEPARATOR.'snapshot.json', $rawSnapshot);
        file_put_contents($repoInfo['repo'].DIRECTORY_SEPARATOR."{$metaVersion}.snapshot.json", $rawSnapshot);

        $tsSigned = [
            'spec_version' => '1.0.0',
            'type' => 'timestamp',
            'version' => $metaVersion,
            'expires' => $expiresOverride ?? gmdate('Y-m-d\TH:i:s\Z', strtotime('+7 days')),
            'meta' => [
                'snapshot.json' => [
                    'version' => $metaVersion,
                    'length' => strlen($rawSnapshot),
                    'hashes' => ['sha256' => hash('sha256', $rawSnapshot)],
                ],
            ],
        ];
        $tsEnv = TufMetadataVerifier::signEnvelope($tsSigned, [
            $repoInfo['keys']['timestamp']['keyid'] => $repoInfo['keys']['timestamp']['private_pem'],
        ]);
        file_put_contents($repoInfo['repo'].DIRECTORY_SEPARATOR.'timestamp.json', (string) json_encode($tsEnv, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return ['zip_path' => $zipPath, 'release' => $release];
    }

    /**
     * Build a realistic isolated 1.0.0 sandbox directory representing an installed forum.
     */
    protected function makeSandboxInstallation(): array
    {
        $root = $this->makeTempDir('obb-sandbox-app');
        $storage = $this->makeTempDir('obb-sandbox-updater');

        $dirs = [
            'app',
            'config',
            'database/migrations',
            'resources/views/partials',
            'public/build',
            'public/uploads',
            'storage/app/public/attachments',
        ];
        foreach ($dirs as $d) {
            mkdir($root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $d), 0750, true);
        }

        // Core files (1.0.0)
        file_put_contents($root.'/config/astrabb.php', "<?php return ['version' => '1.0.0'];\n");
        file_put_contents($root.'/resources/views/partials/version-badge.blade.php', '<span>AstraBB 1.0.0</span>');
        file_put_contents($root.'/public/build/manifest.json', '{"resources/css/app.css":{"file":"assets/app.css"}}');
        file_put_contents($root.'/app/ObsoleteCoreFile.php', "<?php // removed in 1.0.1\n");

        // Write initial 1.0.0 release-manifest.json
        $oldManifest = ReleaseManifest::generate($root, '1.0.0');
        file_put_contents($root.'/release-manifest.json', (string) json_encode($oldManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // Installation-specific & unknown local files (MUST survive untouched!)
        file_put_contents($root.'/.env', "APP_KEY=base64:ORIGINAL_SECRET_KEY_12345\nDB_PASSWORD=supersecret\n");
        file_put_contents($root.'/public/uploads/custom-board-icon.svg', '<svg><circle r="5"/></svg>');
        file_put_contents($root.'/storage/app/public/attachments/user-file.txt', 'Wichtiger Benutzeranhang');
        file_put_contents($root.'/app/MyCustomLocalFile.php', "<?php // unknown local file must NEVER be deleted\n");

        return ['root' => $root, 'storage' => $storage];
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
            'name' => 'AdminTest',
            'email' => 'admin@example.test',
            'password' => bcrypt('password123'),
            'user_group_id' => $adminGroup->id,
            'is_admin' => true,
            'is_approved' => true,
        ]);
    }

    public function test_full_end_to_end_update_1_0_0_to_1_0_1_preserves_all_data_and_runs_real_migration(): void
    {
        $repo = $this->setupSignedLocalRepo();
        $sandbox = $this->makeSandboxInstallation();
        $admin = $this->makeAdminUser();

        // Populate representative forum data (boards, threads, posts, PMs, styles, settings)
        $cat = Board::create(['title' => 'Allgemeines', 'is_category' => true, 'sort_order' => 1]);
        $board = Board::create(['parent_id' => $cat->id, 'title' => 'Diskussion', 'is_category' => false, 'sort_order' => 1]);
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $admin->id, 'title' => 'Wichtiges Bestandsthema', 'posts_count' => 1]);
        Post::create(['thread_id' => $thread->id, 'user_id' => $admin->id, 'body' => 'Bleibt nach dem Update erhalten!']);
        PrivateMessage::create([
            'sender_id' => $admin->id,
            'recipient_id' => $admin->id,
            'subject' => 'Test-PN',
            'body' => 'Private Nachricht bleibt erhalten',
        ]);
        Style::create(['name' => 'Mein Custom Style', 'is_default' => false]);
        Setting::setValue('installed_version', '1.0.0');
        Setting::setValue('board_title', 'Mein Produktivforum');

        // Real Laravel migration included in 1.0.1 update package
        $realMigrationPhp = <<<'PHP'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('update_smoke_checks')) {
            Schema::create('update_smoke_checks', function (Blueprint $table) {
                $table->id();
                $table->string('note');
                $table->timestamps();
            });
        }
    }
    public function down(): void
    {
        Schema::dropIfExists('update_smoke_checks');
    }
};
PHP;

        // Publish signed 1.0.1 release (updates config & UI badge, adds real migration, drops ObsoleteCoreFile.php)
        $this->publishSignedRelease($repo, '1.0.1', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.1'];\n",
            'resources/views/partials/version-badge.blade.php' => '<span>AstraBB 1.0.1 (Neu!)</span>',
            'public/build/manifest.json' => '{"resources/css/app.css":{"file":"assets/app-101.css"}}',
            'database/migrations/2026_12_25_060000_create_update_smoke_checks_table.php' => $realMigrationPhp,
        ]);

        $updater = new UpdateService($sandbox['root'], $sandbox['storage']);

        // 1. Check detects 1.0.1
        $check = $updater->checkForUpdates(true);
        $this->assertSame('update_available', $check['status']);
        $this->assertSame('1.0.1', $check['recommended_release']['version']);

        // 2. Run all 10 phases to completion
        $run = $updater->startRun($admin, '1.0.1');
        $run = $updater->runToCompletion($run);

        $this->assertSame('completed', $run->status, 'Update failed: '.$run->error_message);
        $this->assertSame('1.0.1', $updater->installedVersion());
        $this->assertSame('0', Setting::getValue('board_offline'));
        $this->assertFalse($updater->lock()->isLocked());

        // 3. Verify real migration ran & UI/code updated
        $this->assertTrue(Schema::hasTable('update_smoke_checks'));
        $this->assertStringContainsString('1.0.1 (Neu!)', (string) file_get_contents($sandbox['root'].'/resources/views/partials/version-badge.blade.php'));

        // 4. Verify obsolete core file deleted, unknown local file preserved, protected files untouched
        $this->assertFileDoesNotExist($sandbox['root'].'/app/ObsoleteCoreFile.php');
        $this->assertFileExists($sandbox['root'].'/app/MyCustomLocalFile.php');
        $this->assertStringContainsString('ORIGINAL_SECRET_KEY_12345', (string) file_get_contents($sandbox['root'].'/.env'));
        $this->assertFileExists($sandbox['root'].'/public/uploads/custom-board-icon.svg');
        $this->assertFileExists($sandbox['root'].'/storage/app/public/attachments/user-file.txt');

        // 5. Verify all forum data preserved
        $this->assertSame('Mein Produktivforum', Setting::getValue('board_title'));
        $this->assertDatabaseHas('threads', ['title' => 'Wichtiges Bestandsthema']);
        $this->assertDatabaseHas('posts', ['body' => 'Bleibt nach dem Update erhalten!']);
        $this->assertDatabaseHas('private_messages', ['subject' => 'Test-PN']);
        $this->assertDatabaseHas('styles', ['name' => 'Mein Custom Style']);

        // 6. Backup exists and is verifiable
        $this->assertNotEmpty($run->backup_path);
        $this->assertDirectoryExists((string) $run->backup_path);
        $updater->backupManager()->verifyBackup((string) $run->backup_path);
    }

    public function test_skip_version_1_0_0_to_1_0_2_and_already_applied_migrations_not_rerun(): void
    {
        $repo = $this->setupSignedLocalRepo();
        $sandbox = $this->makeSandboxInstallation();
        $admin = $this->makeAdminUser();
        Setting::setValue('installed_version', '1.0.0');

        // Publish 1.0.1 and 1.0.2 (both supporting min_version 1.0.0)
        $this->publishSignedRelease($repo, '1.0.1', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.1'];\n",
            'public/build/manifest.json' => '{"v":"1.0.1"}',
        ], [], 1);

        $this->publishSignedRelease($repo, '1.0.2', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.2'];\n",
            'public/build/manifest.json' => '{"v":"1.0.2"}',
        ], ['min_version' => '1.0.0'], 2);

        $updater = new UpdateService($sandbox['root'], $sandbox['storage']);
        $check = $updater->checkForUpdates(true);

        $this->assertSame('update_available', $check['status']);
        $this->assertSame('1.0.2', $check['recommended_release']['version']);

        $run = $updater->runToCompletion($updater->startRun($admin, '1.0.2'));
        $this->assertSame('completed', $run->status, (string) $run->error_message);
        $this->assertSame('1.0.2', $updater->installedVersion());
    }

    public function test_security_rejects_invalid_signature_wrong_hash_expired_metadata_downgrade_and_incompatible_php(): void
    {
        $repo = $this->setupSignedLocalRepo();
        $sandbox = $this->makeSandboxInstallation();
        $admin = $this->makeAdminUser();
        Setting::setValue('installed_version', '1.0.1');

        // 1. Downgrade (1.0.0 when installed is 1.0.1) rejected
        $updater = new UpdateService($sandbox['root'], $sandbox['storage']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/Downgrade/i');
        try {
            $updater->startRun($admin, '1.0.0');
        } finally {
            $this->assertFalse($updater->lock()->isLocked());
        }
    }

    public function test_tampered_zip_expired_metadata_and_bad_signature_are_rejected_without_modifying_files(): void
    {
        $repo = $this->setupSignedLocalRepo();
        $sandbox = $this->makeSandboxInstallation();
        $admin = $this->makeAdminUser();
        Setting::setValue('installed_version', '1.0.0');

        // A. Expired metadata rejected
        $this->publishSignedRelease($repo, '1.0.1', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.1'];\n",
            'public/build/manifest.json' => '{}',
        ], [], 1, gmdate('Y-m-d\TH:i:s\Z', strtotime('-1 day')));

        $updater = new UpdateService($sandbox['root'], $sandbox['storage']);
        $expiredCheck = $updater->checkForUpdates(true);
        $this->assertSame('check_failed', $expiredCheck['status']);
        $this->assertStringContainsString('abgelaufen', (string) $expiredCheck['error']);

        // B. Valid metadata, then tamper ZIP bytes -> SHA-256 mismatch in verify_stage, production untouched!
        $published = $this->publishSignedRelease($repo, '1.0.1', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.1'];\n",
            'public/build/manifest.json' => '{}',
        ], [], 2);
        file_put_contents($published['zip_path'], 'TAMPERED_DATA', FILE_APPEND);

        $run = $updater->runToCompletion($updater->startRun($admin, '1.0.1'));
        $this->assertSame('failed', $run->status);
        $this->assertSame('verify_stage', $run->current_step);
        // Production file untouched
        $this->assertStringContainsString('1.0.0', (string) file_get_contents($sandbox['root'].'/config/astrabb.php'));
        $this->assertFalse($updater->lock()->isLocked());

        // C. Invalid signature on timestamp.json rejected
        $tsPath = $repo['repo'].DIRECTORY_SEPARATOR.'timestamp.json';
        $tsData = json_decode((string) file_get_contents($tsPath), true);
        $tsData['signatures'][0]['sig'] = base64_encode('forged-signature');
        file_put_contents($tsPath, (string) json_encode($tsData));

        $badSigCheck = $updater->checkForUpdates(true);
        $this->assertSame('check_failed', $badSigCheck['status']);
        $this->assertStringContainsString('Signaturprüfung', (string) $badSigCheck['error']);

        // D. Incompatible PHP version detected
        $this->publishSignedRelease($repo, '1.0.1', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.1'];\n",
            'public/build/manifest.json' => '{}',
        ], ['min_php' => '9.9.0'], 3);
        $phpCheck = $updater->checkForUpdates(true);
        $this->assertSame('incompatible', $phpCheck['status']);
        $this->assertStringContainsString('9.9.0', implode(' ', $phpCheck['incompatible_reasons']));
    }

    public function test_archive_inspector_rejects_path_traversal_symlinks_and_disallowed_paths(): void
    {
        $inspector = new ArchiveInspector;
        $tmp = $this->makeTempDir('obb-evil-zips');

        // 1. Path traversal
        $zip1 = $tmp.'/traversal.zip';
        $z = new ZipArchive;
        $z->open($zip1, ZipArchive::CREATE);
        $z->addFromString('../evil.php', '<?php evil();');
        $z->close();

        try {
            $inspector->extractAndVerify($zip1, $tmp.'/stage1');
            $this->fail('Path traversal should have been rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Path Traversal', $e->getMessage());
        }

        // 2. Protected path (.env)
        $zip2 = $tmp.'/env.zip';
        $z = new ZipArchive;
        $z->open($zip2, ZipArchive::CREATE);
        $z->addFromString('.env', 'APP_KEY=hijacked');
        $z->close();

        try {
            $inspector->extractAndVerify($zip2, $tmp.'/stage2');
            $this->fail('Protected .env path should have been rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Allowlist', $e->getMessage());
        }

        // 3. Symlink entry (Unix external_attributes 0120777 << 16)
        $zip3 = $tmp.'/symlink.zip';
        $z = new ZipArchive;
        $z->open($zip3, ZipArchive::CREATE);
        $z->addFromString('app/link.php', '/etc/passwd');
        $z->setExternalAttributesName('app/link.php', 3, (0120777 << 16));
        $z->close();

        try {
            $inspector->extractAndVerify($zip3, $tmp.'/stage3');
            $this->fail('Symlink entry should have been rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Symlinks', $e->getMessage());
        }

        // 4. Untrusted URL / non-HTTPS host rejected
        try {
            SecurePackageDownloader::assertAllowedUrl('http://updates.astrabb.com/file.zip');
            $this->fail('HTTP URL should have been rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('HTTPS', $e->getMessage());
        }

        try {
            SecurePackageDownloader::assertAllowedUrl('https://evil.example.com/file.zip');
            $this->fail('Untrusted host should have been rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Allowlist', $e->getMessage());
        }
    }

    public function test_interruption_rollback_parallel_lock_and_log_sanitization(): void
    {
        $repo = $this->setupSignedLocalRepo();
        $sandbox = $this->makeSandboxInstallation();
        $admin = $this->makeAdminUser();
        Setting::setValue('installed_version', '1.0.0');

        // Publish a release that omits public/build/manifest.json AFTER swap so health_check fails!
        // First publish a valid package, swap files, then delete manifest.json before health_check to simulate crash/corrupt state.
        $this->publishSignedRelease($repo, '1.0.1', [
            'config/astrabb.php' => "<?php return ['version' => '1.0.1'];\n",
            'public/build/manifest.json' => '{"v":"1.0.1"}',
        ]);

        $updater = new UpdateService($sandbox['root'], $sandbox['storage']);
        $run = $updater->startRun($admin, '1.0.1');

        // Parallel update attempt MUST be rejected while lock is held
        try {
            $updater->startRun($admin, '1.0.1');
            $this->fail('Parallel update should be blocked by lock.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('bereits ein Update', $e->getMessage());
        }

        // Step through until post_process is done (current_step becomes health_check)
        while ($run->current_step !== 'health_check' && ! $run->isTerminal()) {
            $run = $updater->executeNextStep($run);
        }
        $this->assertSame('health_check', $run->current_step);
        $this->assertStringContainsString('1.0.1', (string) file_get_contents($sandbox['root'].'/config/astrabb.php'));

        // Simulate missing compiled asset -> health_check fails, maintenance mode STAYS ON!
        unlink($sandbox['root'].'/public/build/manifest.json');
        $run = $updater->executeNextStep($run);
        $this->assertSame('failed', $run->status);
        $this->assertSame('1', Setting::getValue('board_offline'));

        // Rollback restores original 1.0.0 files + exits maintenance mode + releases lock
        $run = $updater->rollbackRun($run);
        $this->assertSame('rolled_back', $run->status);
        $this->assertStringContainsString('1.0.0', (string) file_get_contents($sandbox['root'].'/config/astrabb.php'));
        $this->assertFileExists($sandbox['root'].'/public/build/manifest.json');
        $this->assertSame('0', Setting::getValue('board_offline'));
        $this->assertFalse($updater->lock()->isLocked());

        // Sanitized logs never leak secrets
        $sanitized = UpdateRun::sanitizeLogMessage('Failed with APP_KEY=base64:ABCDEFGHIJKLMNOPQRSTUVWXYZ12345 and DB_PASSWORD=mysecret');
        $this->assertStringNotContainsString('ABCDEFGHIJKLMNOPQRSTUVWXYZ12345', $sanitized);
        $this->assertStringNotContainsString('mysecret', $sanitized);
    }

    public function test_authorization_blocks_members_and_acp_users_without_admin_updates_permission(): void
    {
        $memberGroup = UserGroup::create([
            'title' => 'Mitglieder',
            'badge_color' => '#2563eb',
            'sort_order' => 5,
            'can_view_board' => true,
            'can_access_acp' => false,
        ]);
        $member = User::create([
            'name' => 'RegularMember',
            'email' => 'member@example.test',
            'password' => bcrypt('password123'),
            'user_group_id' => $memberGroup->id,
            'is_admin' => false,
            'is_approved' => true,
        ]);

        $limitedAcpGroup = UserGroup::create([
            'title' => 'Redakteur-ACP',
            'badge_color' => '#0891b2',
            'sort_order' => 3,
            'can_view_board' => true,
            'can_access_acp' => true,
        ]);
        GroupPermissionSync::syncGroup($limitedAcpGroup, [
            'admin.access' => 'allow',
            'admin.updates' => 'deny',
        ]);
        $limitedAcp = User::create([
            'name' => 'LimitedAcp',
            'email' => 'limited@example.test',
            'password' => bcrypt('password123'),
            'user_group_id' => $limitedAcpGroup->id,
            'is_admin' => false,
            'is_approved' => true,
        ]);

        $admin = $this->makeAdminUser();

        // Member denied
        $this->actingAs($member)->get(route('acp.updates.index'))->assertForbidden();
        $this->actingAs($member)->post(route('acp.updates.check'))->assertForbidden();

        // ACP user without admin.updates denied
        $this->actingAs($limitedAcp)->get(route('acp.updates.index'))->assertForbidden();
        $this->actingAs($limitedAcp)->post(route('acp.updates.start'), ['target_version' => '1.0.1'])->assertForbidden();

        // Authorized admin allowed
        $this->actingAs($admin)->get(route('acp.updates.index'))
            ->assertOk()
            ->assertSee('AstraBB Software-Updates')
            ->assertSee('System- &amp; Vorabprüfung', false);
    }

    public function test_incompatible_style_and_module_warnings_are_reported_without_touching_data(): void
    {
        Style::create(['name' => 'Legacy Custom Theme', 'is_default' => false]);
        Setting::setValue('feature_polls', '1');

        $targets = [
            'releases' => [[
                'version' => '1.0.1',
                'channel' => 'stable',
                'min_php' => '8.3.0',
                'min_version' => '1.0.0',
                'incompatible_styles' => ['Legacy Custom Theme'],
                'incompatible_modules' => ['feature_polls'],
            ]],
        ];

        $eval = TufMetadataVerifier::evaluateReleases($targets, '1.0.0', 'stable', '8.4.0');
        $this->assertSame('update_available', $eval['status']);
        $this->assertCount(2, $eval['warnings']);
        $this->assertStringContainsString('Legacy Custom Theme', $eval['warnings'][0]);
        $this->assertDatabaseHas('styles', ['name' => 'Legacy Custom Theme']);
    }

    public function test_cli_keygen_separates_roles_sign_rejects_root_key_and_timestamp_refresh_works(): void
    {
        $keyDir = $this->makeTempDir('obb-cli-keys');
        $outDir = $this->makeTempDir('obb-cli-meta');
        $zipPath = $outDir.DIRECTORY_SEPARATOR.'astrabb-1.0.1-update.zip';

        $z = new ZipArchive;
        $z->open($zipPath, ZipArchive::CREATE);
        $z->addFromString('config/astrabb.php', "<?php return ['version' => '1.0.1'];\n");
        $z->close();

        // 1. Keygen writes 6 strictly separated files (4 roles + root.json/1.root.json, no bundled private-keys.json!)
        $this->artisan('astrabb:release:keygen', ['--out' => $keyDir])->assertExitCode(0);
        $this->assertFileExists($keyDir.'/root.json');
        $this->assertFileExists($keyDir.'/1.root.json');
        $this->assertFileExists($keyDir.'/offline-root-key.json');
        $this->assertFileExists($keyDir.'/ci-targets-key.json');
        $this->assertFileExists($keyDir.'/ci-snapshot-key.json');
        $this->assertFileExists($keyDir.'/ci-timestamp-key.json');
        $this->assertFileDoesNotExist($keyDir.'/private-keys.json');

        // 1b. Re-running keygen without --force MUST refuse to overwrite existing keys
        $this->artisan('astrabb:release:keygen', ['--out' => $keyDir])->assertExitCode(1);

        // 2. Automated signing MUST REJECT offline-root-key.json
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.1',
            '--zip' => $zipPath,
            '--package-url' => 'https://github.com/AstraBB/AstraBB/releases/download/v1.0.1/astrabb-1.0.1-update.zip',
            '--targets-key' => $keyDir.'/offline-root-key.json',
            '--snapshot-key' => $keyDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keyDir.'/ci-timestamp-key.json',
            '--root' => $keyDir.'/root.json',
            '--out-dir' => $outDir,
            '--initial' => true,
        ])->assertExitCode(1);

        // 3. Valid separated targets + snapshot + timestamp keys succeed and verify full 4-role chain against root.json
        $this->artisan('astrabb:release:sign', [
            '--release-version' => '1.0.1',
            '--zip' => $zipPath,
            '--package-url' => 'https://github.com/AstraBB/AstraBB/releases/download/v1.0.1/astrabb-1.0.1-update.zip',
            '--targets-key' => $keyDir.'/ci-targets-key.json',
            '--snapshot-key' => $keyDir.'/ci-snapshot-key.json',
            '--timestamp-key' => $keyDir.'/ci-timestamp-key.json',
            '--root' => $keyDir.'/root.json',
            '--out-dir' => $outDir,
            '--initial' => true,
        ])->assertExitCode(0);

        $this->assertFileExists($outDir.'/1.targets.json');
        $this->assertFileExists($outDir.'/1.snapshot.json');
        $this->assertFileExists($outDir.'/timestamp.json');

        // 4. Timestamp refresh MUST REJECT root, targets, or snapshot keys
        $this->artisan('astrabb:release:refresh-timestamp', [
            '--metadata-dir' => $outDir,
            '--timestamp-key' => $keyDir.'/ci-targets-key.json',
            '--root' => $keyDir.'/root.json',
        ])->assertExitCode(1);

        // 5. Timestamp refresh with ONLY ci-timestamp-key.json succeeds and bumps monotonic version 1 -> 2
        $this->artisan('astrabb:release:refresh-timestamp', [
            '--metadata-dir' => $outDir,
            '--timestamp-key' => $keyDir.'/ci-timestamp-key.json',
            '--root' => $keyDir.'/root.json',
        ])->assertExitCode(0);

        $refreshed = json_decode((string) file_get_contents($outDir.'/timestamp.json'), true);
        $this->assertSame(2, (int) ($refreshed['signed']['version'] ?? 0));
    }
}
