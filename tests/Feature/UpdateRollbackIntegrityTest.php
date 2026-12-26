<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\CustomPage;
use App\Models\FaqCategory;
use App\Models\FaqItem;
use App\Models\NavigationItem;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use App\Updater\ArchiveInspector;
use App\Updater\BackupManager;
use App\Updater\ReleaseManifest;
use App\Updater\TufMetadataVerifier;
use App\Updater\UpdateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;
use ZipArchive;

class UpdateRollbackIntegrityTest extends TestCase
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
     * Collect deterministic relative-path => sha256 map for every file in $root,
     * excluding the updater's own private state directory (storage/app/private/updater).
     *
     * @return array<string, string>
     */
    protected function snapshotFileHashes(string $root): array
    {
        $hashes = [];
        $root = rtrim($root, '/\\');
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $file */
        foreach ($it as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $rel = ReleaseManifest::normalizePath(substr($file->getPathname(), strlen($root) + 1));
            if (str_starts_with($rel, 'storage/app/private/updater/')) {
                continue;
            }
            $hashes[$rel] = (string) hash_file('sha256', $file->getPathname());
        }

        ksort($hashes);

        return $hashes;
    }

    protected function setupSignedTestRepo(string $targetVersion, array $packageFiles): string
    {
        $repo = $this->makeTempDir('astrabb-rb-repo');
        $rootKey = TufMetadataVerifier::generateKeyPair();
        $tsKey = TufMetadataVerifier::generateKeyPair();
        $snapKey = TufMetadataVerifier::generateKeyPair();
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
                $snapKey['keyid'] => ['keytype' => 'ecdsa', 'scheme' => 'ecdsa-sha2-nistp256', 'keyval' => ['public' => $snapKey['public_pem']]],
                $targetsKey['keyid'] => ['keytype' => 'ecdsa', 'scheme' => 'ecdsa-sha2-nistp256', 'keyval' => ['public' => $targetsKey['public_pem']]],
            ],
            'roles' => [
                'root' => ['keyids' => [$rootKey['keyid']], 'threshold' => 1],
                'timestamp' => ['keyids' => [$tsKey['keyid']], 'threshold' => 1],
                'snapshot' => ['keyids' => [$snapKey['keyid']], 'threshold' => 1],
                'targets' => ['keyids' => [$targetsKey['keyid']], 'threshold' => 1],
            ],
        ];

        $rootEnvelope = TufMetadataVerifier::signEnvelope($rootSigned, [$rootKey['keyid'] => $rootKey['private_pem']]);
        $rootJson = (string) json_encode($rootEnvelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($repo.'/root.json', $rootJson);
        file_put_contents($repo.'/1.root.json', $rootJson);

        // Build release-manifest.json and signed ZIP
        $manifestFiles = [];
        foreach ($packageFiles as $rel => $content) {
            $manifestFiles[$rel] = [
                'sha256' => hash('sha256', $content),
                'size' => strlen($content),
            ];
        }
        ksort($manifestFiles);
        $releaseManifest = [
            'version' => $targetVersion,
            'generated_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'files' => $manifestFiles,
        ];

        $zipName = "astrabb-{$targetVersion}-update.zip";
        $zipPath = $repo.'/'.$zipName;
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
        foreach ($packageFiles as $rel => $content) {
            $zip->addFromString($rel, $content);
        }
        $zip->addFromString('release-manifest.json', (string) json_encode($releaseManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->close();

        $zipHash = (string) hash_file('sha256', $zipPath);
        $zipSize = (int) filesize($zipPath);

        $targetsSigned = [
            'spec_version' => '1.0.0',
            'type' => 'targets',
            'version' => 1,
            'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+90 days')),
            'releases' => [
                [
                    'version' => $targetVersion,
                    'channel' => 'stable',
                    'released_at' => gmdate('Y-m-d\TH:i:s\Z'),
                    'min_php' => '8.3.0',
                    'min_version' => '1.0.0',
                    'required_extensions' => ['openssl', 'zip', 'pdo'],
                    'release_notes' => 'Rollback integrity test release',
                    'package_url' => 'local://'.$zipName,
                    'sha256' => $zipHash,
                    'size' => $zipSize,
                ],
            ],
        ];
        $targetsEnv = TufMetadataVerifier::signEnvelope($targetsSigned, [$targetsKey['keyid'] => $targetsKey['private_pem']]);
        $targetsJson = (string) json_encode($targetsEnv, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($repo.'/targets.json', $targetsJson);
        file_put_contents($repo.'/1.targets.json', $targetsJson);

        $snapshotSigned = [
            'spec_version' => '1.0.0',
            'type' => 'snapshot',
            'version' => 1,
            'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+30 days')),
            'meta' => [
                'targets.json' => [
                    'version' => 1,
                    'length' => strlen($targetsJson),
                    'hashes' => ['sha256' => hash('sha256', $targetsJson)],
                ],
            ],
        ];
        $snapEnv = TufMetadataVerifier::signEnvelope($snapshotSigned, [$snapKey['keyid'] => $snapKey['private_pem']]);
        $snapJson = (string) json_encode($snapEnv, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($repo.'/snapshot.json', $snapJson);
        file_put_contents($repo.'/1.snapshot.json', $snapJson);

        $tsSigned = [
            'spec_version' => '1.0.0',
            'type' => 'timestamp',
            'version' => 1,
            'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+7 days')),
            'meta' => [
                'snapshot.json' => [
                    'version' => 1,
                    'length' => strlen($snapJson),
                    'hashes' => ['sha256' => hash('sha256', $snapJson)],
                ],
            ],
        ];
        $tsEnv = TufMetadataVerifier::signEnvelope($tsSigned, [$tsKey['keyid'] => $tsKey['private_pem']]);
        file_put_contents($repo.'/timestamp.json', (string) json_encode($tsEnv, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        Config::set('astrabb.trust_root_path', $repo.'/root.json');
        Config::set('astrabb.update_local_repo', $repo);
        Config::set('astrabb.update_channel', 'stable');
        Config::set('astrabb.min_free_disk_bytes', 1024);

        return $repo;
    }

    public function test_rollback_restores_exact_pre_update_file_inventory_and_hashes_and_removes_only_update_created_files(): void
    {
        $appRoot = $this->makeTempDir('astrabb-rb-app');
        $storageDir = $appRoot.'/storage/app/private/updater';

        // 1. Create pre-update managed core files + obsolete file + protected user/config files
        $write = function (string $rel, string $content) use ($appRoot): void {
            $full = $appRoot.'/'.$rel;
            @mkdir(dirname($full), 0750, true);
            file_put_contents($full, $content);
        };

        $write('config/astrabb.php', "<?php return ['version' => '1.1.0'];\n");
        $write('app/ExistingCore.php', "<?php // original v1.1.0\n");
        $write('app/ObsoleteCore.php', "<?php // obsolete file removed by v1.1.1\n");
        $write('bootstrap/app.php', "<?php // bootstrap\n");
        $write('database/migrations/.gitkeep', '');
        $write('resources/views/.gitkeep', '');
        $write('routes/web.php', "<?php // routes\n");
        $write('public/build/manifest.json', '{"app.js":{"file":"assets/app-old.js"}}');
        $write('.env', "APP_NAME=AstraBB\nAPP_KEY=base64:test\n");
        $write('storage/app/public/attachments/user-upload.txt', 'USER_ATTACHMENT_DATA');
        $write('public/uploads/banner.png', 'PNG_USER_BANNER_BYTES');
        $write('public/custom/custom-style.css', 'body { color: #0ea5e9; }');

        // Pre-update installed release-manifest.json (so ObsoleteCore.php is detected as obsolete during swap)
        $oldManifest = ReleaseManifest::generate($appRoot, '1.1.0');
        $write('release-manifest.json', (string) json_encode($oldManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // Seed existing DB data to verify full DB rollback as well
        $group = UserGroup::create([
            'title' => 'Admins',
            'can_view_board' => true,
            'can_access_acp' => true,
            'sort_order' => 1,
        ]);
        $admin = User::factory()->create(['user_group_id' => $group->id, 'is_admin' => true, 'name' => 'RollbackAdmin']);
        $board = Board::create(['title' => 'General', 'is_category' => false, 'sort_order' => 1]);
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $admin->id, 'title' => 'Pre-Rollback Thread', 'slug' => 'pre-rollback-thread']);
        Post::create(['thread_id' => $thread->id, 'user_id' => $admin->id, 'body' => 'Original post body']);
        Setting::setValue('installed_version', '1.1.0');
        Setting::setValue('board_title', 'Mein Produktiv-Forum');
        Setting::setValue('board_offline', '0');
        Style::create(['name' => 'Custom User Style', 'is_default' => false, 'is_active' => true, 'css_vars' => ['page_bg' => '#ffffff']]);
        CustomPage::create(['slug' => 'imprint', 'title' => 'Impressum', 'content' => 'Rechtliches', 'content_format' => 'bbcode', 'is_published' => true, 'status' => 'published', 'visibility' => 'public']);
        $faqCat = FaqCategory::create(['title' => 'Allgemein', 'slug' => 'allgemein', 'sort_order' => 1, 'is_active' => true]);
        FaqItem::create(['faq_category_id' => $faqCat->id, 'slug' => 'q1', 'question' => 'Frage 1?', 'answer_html' => '<p>Antwort 1</p>', 'is_published' => true, 'visibility' => 'public', 'sort_order' => 1]);
        NavigationItem::create(['location' => 'main', 'title' => 'Custom Link', 'type' => 'external', 'target_url' => 'https://example.org', 'visibility' => 'all', 'is_active' => true, 'sort_order' => 10]);

        // Snapshot exact pre-update file inventory & SHA-256 hashes
        $preFileHashes = $this->snapshotFileHashes($appRoot);

        // 2. Build signed update package (1.1.1) that overwrites ExistingCore, removes ObsoleteCore,
        //    adds a brand-new file in a brand-new directory, AND includes a deliberately failing migration
        $this->setupSignedTestRepo('1.1.1', [
            'config/astrabb.php' => "<?php return ['version' => '1.1.1'];\n",
            'app/ExistingCore.php' => "<?php // updated v1.1.1\n",
            'app/NewFeatureDir/SubDir/AddedByUpdate.php' => "<?php // brand-new file in new nested directory\n",
            'public/build/manifest.json' => '{"app.js":{"file":"assets/app-new.js"}}',
            'database/migrations/2099_12_31_000000_failing_update_migration.php' => <<<'PHP'
<?php
use Illuminate\Database\Migrations\Migration;
return new class extends Migration {
    public function up(): void {
        throw new \RuntimeException('Deliberate migration failure for rollback hash verification');
    }
    public function down(): void {}
};
PHP,
        ]);

        // 3. Execute update via UpdateService -> must fail cleanly in migrate step
        $service = new UpdateService($appRoot, $storageDir);
        $check = $service->checkForUpdates(true);
        $this->assertSame('update_available', $check['status']);

        $run = $service->startRun($admin, '1.1.1');
        $run = $service->runToCompletion($run);

        $this->assertSame('failed', $run->status);
        $this->assertSame('migrate', $run->current_step);
        $this->assertSame('1', Setting::getValue('board_offline'));

        // Verify the swap actually happened before rollback
        $this->assertFileExists($appRoot.'/app/NewFeatureDir/SubDir/AddedByUpdate.php');
        $this->assertFileExists($appRoot.'/database/migrations/2099_12_31_000000_failing_update_migration.php');
        $this->assertFileDoesNotExist($appRoot.'/app/ObsoleteCore.php');
        $this->assertStringContainsString('updated v1.1.1', (string) file_get_contents($appRoot.'/app/ExistingCore.php'));

        // 4. Perform rollback
        $rolledBack = $service->rollbackRun($run);
        $this->assertSame('rolled_back', $rolledBack->status);
        $this->assertSame('0', Setting::getValue('board_offline'));

        // 5. Compare FULL recursive file inventory & SHA-256 hashes before update vs. after rollback!
        $postFileHashes = $this->snapshotFileHashes($appRoot);
        $this->assertSame($preFileHashes, $postFileHashes);

        // Explicitly confirm newly added files AND newly created empty directories were removed
        $this->assertFileDoesNotExist($appRoot.'/app/NewFeatureDir/SubDir/AddedByUpdate.php');
        $this->assertDirectoryDoesNotExist($appRoot.'/app/NewFeatureDir');
        $this->assertFileDoesNotExist($appRoot.'/database/migrations/2099_12_31_000000_failing_update_migration.php');

        // Explicitly confirm obsolete file & overwritten files & protected files are intact
        $this->assertFileExists($appRoot.'/app/ObsoleteCore.php');
        $this->assertSame('USER_ATTACHMENT_DATA', file_get_contents($appRoot.'/storage/app/public/attachments/user-upload.txt'));
        $this->assertSame('PNG_USER_BANNER_BYTES', file_get_contents($appRoot.'/public/uploads/banner.png'));
        $this->assertSame('body { color: #0ea5e9; }', file_get_contents($appRoot.'/public/custom/custom-style.css'));

        // Confirm DB data preserved
        $this->assertSame('1.1.0', Setting::getValue('installed_version'));
        $this->assertSame('Mein Produktiv-Forum', Setting::getValue('board_title'));
        $this->assertDatabaseHas('posts', ['body' => 'Original post body']);
        $this->assertDatabaseHas('styles', ['name' => 'Custom User Style']);
        $this->assertDatabaseHas('custom_pages', ['slug' => 'imprint']);
        $this->assertDatabaseHas('faq_items', ['slug' => 'q1']);
        $this->assertDatabaseHas('navigation_items', ['title' => 'Custom Link']);
    }

    public function test_rollback_never_deletes_protected_or_traversal_paths_even_if_listed_in_new_only_files(): void
    {
        $appRoot = $this->makeTempDir('astrabb-rb-guard');
        $backupsRoot = $appRoot.'/storage/app/private/updater/backups';
        $outsideFile = sys_get_temp_dir().'/astrabb-outside-'.bin2hex(random_bytes(4)).'.txt';
        file_put_contents($outsideFile, 'OUTSIDE_SECRET');

        try {
            @mkdir($appRoot.'/app', 0750, true);
            @mkdir($appRoot.'/public/uploads', 0750, true);
            @mkdir($appRoot.'/public/custom', 0750, true);
            @mkdir($appRoot.'/storage/app/public/attachments', 0750, true);

            file_put_contents($appRoot.'/.env', 'APP_KEY=secret');
            file_put_contents($appRoot.'/app/Core.php', '<?php // v1');
            file_put_contents($appRoot.'/public/uploads/photo.jpg', 'PHOTO');
            file_put_contents($appRoot.'/public/custom/theme.css', 'CSS');
            file_put_contents($appRoot.'/storage/app/public/attachments/doc.pdf', 'PDF');

            $bm = new BackupManager($backupsRoot, $appRoot);
            $res = $bm->createBackup(99, '1.1.0', ['app/Core.php'], ['app/OnlyNew.php']);

            // Simulate update writing app/OnlyNew.php and overwriting app/Core.php
            file_put_contents($appRoot.'/app/OnlyNew.php', '<?php // added');
            file_put_contents($appRoot.'/app/Core.php', '<?php // v2');

            // Tamper backup-manifest.json new_only_files with protected & traversal paths
            $manifestPath = $res['backup_dir'].'/backup-manifest.json';
            $manifest = json_decode((string) file_get_contents($manifestPath), true);
            $manifest['new_only_files'] = [
                'app/OnlyNew.php',
                '.env',
                'public/uploads/photo.jpg',
                'public/custom/theme.css',
                'storage/app/public/attachments/doc.pdf',
                '../'.basename($outsideFile),
            ];
            file_put_contents($manifestPath, (string) json_encode($manifest, JSON_PRETTY_PRINT));

            $bm->restoreBackup($res['backup_dir'], false);

            // Legitimate new-only core file was deleted & Core.php was restored
            $this->assertFileDoesNotExist($appRoot.'/app/OnlyNew.php');
            $this->assertSame('<?php // v1', file_get_contents($appRoot.'/app/Core.php'));

            // ALL protected & outside files remain untouched!
            $this->assertSame('APP_KEY=secret', file_get_contents($appRoot.'/.env'));
            $this->assertSame('PHOTO', file_get_contents($appRoot.'/public/uploads/photo.jpg'));
            $this->assertSame('CSS', file_get_contents($appRoot.'/public/custom/theme.css'));
            $this->assertSame('PDF', file_get_contents($appRoot.'/storage/app/public/attachments/doc.pdf'));
            $this->assertSame('OUTSIDE_SECRET', file_get_contents($outsideFile));
        } finally {
            @unlink($outsideFile);
        }
    }

    public function test_rollback_removes_newly_created_release_manifest_even_from_legacy_108_109_backup(): void
    {
        $appRoot = $this->makeTempDir('astrabb-rb-legacy-manifest');
        $backupsRoot = $appRoot.'/storage/app/private/updater/backups';

        @mkdir($appRoot.'/app', 0750, true);
        file_put_contents($appRoot.'/.env', 'APP_KEY=secret');
        file_put_contents($appRoot.'/app/Core.php', '<?php // v1.0.9');
        // Deliberately NO release-manifest.json prior to update (like a fresh 1.0.8/1.0.9 install)

        $bm = new BackupManager($backupsRoot, $appRoot);
        // Simulate legacy 1.0.8/1.0.9 createBackup() which did NOT include release-manifest.json in new_only_files
        $res = $bm->createBackup(108, '1.0.9', ['app/Core.php'], ['app/NewFile.php']);

        // Simulate swap_files writing release-manifest.json + NewFile.php + overwriting Core.php
        file_put_contents($appRoot.'/release-manifest.json', '{"version":"1.1.0","files":{}}');
        file_put_contents($appRoot.'/app/NewFile.php', '<?php // new');
        file_put_contents($appRoot.'/app/Core.php', '<?php // v1.1.0');

        $bm->restoreBackup($res['backup_dir'], false);

        $this->assertFileDoesNotExist($appRoot.'/release-manifest.json');
        $this->assertFileDoesNotExist($appRoot.'/app/NewFile.php');
        $this->assertSame('<?php // v1.0.9', file_get_contents($appRoot.'/app/Core.php'));
    }

    public function test_rollback_after_mid_swap_failure_restores_exact_pre_update_file_inventory_and_hashes(): void
    {
        $appRoot = $this->makeTempDir('astrabb-rb-midswap');
        $storageDir = $appRoot.'/storage/app/private/updater';

        $write = function (string $rel, string $content) use ($appRoot): void {
            $full = $appRoot.'/'.$rel;
            @mkdir(dirname($full), 0750, true);
            file_put_contents($full, $content);
        };

        $write('config/astrabb.php', "<?php return ['version' => '1.1.0'];\n");
        $write('app/AAA_FirstCore.php', "<?php // original first\n");
        $write('app/ZZZ_LastCore.php', "<?php // original last\n");
        $write('bootstrap/app.php', "<?php\n");
        $write('database/migrations/.gitkeep', '');
        $write('resources/views/.gitkeep', '');
        $write('routes/web.php', "<?php\n");
        $write('public/build/manifest.json', '{"app.js":{"file":"assets/app-old.js"}}');
        $write('.env', "APP_NAME=AstraBB\n");
        $write('storage/app/public/attachments/keep.txt', 'KEEP_ME');
        $write('release-manifest.json', (string) json_encode(ReleaseManifest::generate($appRoot, '1.1.0'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $group = UserGroup::create(['title' => 'Admins', 'can_view_board' => true, 'can_access_acp' => true, 'sort_order' => 1]);
        $admin = User::factory()->create(['user_group_id' => $group->id, 'is_admin' => true]);
        Setting::setValue('installed_version', '1.1.0');
        Setting::setValue('board_offline', '0');

        $preFileHashes = $this->snapshotFileHashes($appRoot);

        $this->setupSignedTestRepo('1.1.1', [
            'app/AAA_FirstCore.php' => "<?php // overwritten BEFORE mid-swap error\n",
            'app/BBB_NewDir/AddedBeforeError.php' => "<?php // created BEFORE mid-swap error\n",
            'app/ZZZ_LastCore.php' => "<?php // will fail to copy\n",
            'config/astrabb.php' => "<?php return ['version' => '1.1.1'];\n",
            'public/build/manifest.json' => '{"app.js":{"file":"assets/app-new.js"}}',
        ]);

        $service = new UpdateService($appRoot, $storageDir);
        $run = $service->startRun($admin, '1.1.1');

        // Step up to swap_files
        foreach (['prepare', 'download', 'verify_stage', 'maintenance', 'backup'] as $step) {
            $this->assertSame($step, $run->current_step);
            $run = $service->executeNextStep($run);
            $this->assertSame('running', $run->status);
        }
        $this->assertSame('swap_files', $run->current_step);

        // Force a genuine mid-swap I/O failure AFTER AAA_FirstCore.php and BBB_NewDir/AddedBeforeError.php are swapped
        @unlink($run->staging_path.'/app/ZZZ_LastCore.php');

        $run = $service->executeNextStep($run);
        $this->assertSame('failed', $run->status);
        $this->assertSame('swap_files', $run->current_step);
        $this->assertSame('1', Setting::getValue('board_offline'));

        // Confirm partial swap actually occurred before rollback
        $this->assertStringContainsString('overwritten BEFORE mid-swap error', (string) file_get_contents($appRoot.'/app/AAA_FirstCore.php'));
        $this->assertFileExists($appRoot.'/app/BBB_NewDir/AddedBeforeError.php');

        // Rollback must completely undo the partial swap
        $rb = $service->rollbackRun($run);
        $this->assertSame('rolled_back', $rb->status);
        $this->assertSame('0', Setting::getValue('board_offline'));

        $postFileHashes = $this->snapshotFileHashes($appRoot);
        $this->assertSame($preFileHashes, $postFileHashes);
        $this->assertDirectoryDoesNotExist($appRoot.'/app/BBB_NewDir');
    }

    public function test_managed_table_discovery_excludes_foreign_application_tables(): void
    {
        $bm = new BackupManager($this->makeTempDir('astrabb-rb-tbls'), base_path());
        $managed = $bm->discoverManagedTableNames();

        $this->assertContains('migrations', $managed);
        $this->assertContains('users', $managed);
        $this->assertContains('boards', $managed);
        $this->assertContains('faq_items', $managed);
        $this->assertNotContains('other_app_records', $managed);
        $this->assertNotContains('wp_posts', $managed);
    }
}
