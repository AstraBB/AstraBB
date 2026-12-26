<?php
declare(strict_types=1);

/**
 * CI-only MariaDB/MySQL Upgrade, Backup, Resume & Rollback E2E Verification.
 * Runs against a real MariaDB 11.4 instance in GitHub Actions (verify-mariadb).
 */
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Attachment;
use App\Models\Board;
use App\Models\BoardGroupPermission;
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
use App\Updater\ReleaseManifest;
use App\Updater\TufMetadataVerifier;
use App\Updater\UpdateService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

$driver = DB::connection()->getDriverName();
echo "MARIADB_E2E_DRIVER={$driver}\n";
if (! in_array($driver, ['mariadb', 'mysql'], true)) {
    fwrite(STDERR, "ERROR: Expected mariadb/mysql driver, got {$driver}\n");
    exit(1);
}

$tmpRoot = sys_get_temp_dir().'/astrabb-mariadb-e2e-'.bin2hex(random_bytes(4));
mkdir($tmpRoot, 0750, true);

$fail = function (string $msg) use ($tmpRoot): never {
    ArchiveInspector::deleteDirectory($tmpRoot);
    fwrite(STDERR, "MARIADB_E2E_FAIL: {$msg}\n");
    exit(2);
};

$snapshotHashes = function (string $root): array {
    $hashes = [];
    $root = rtrim($root, '/\\');
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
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
};

$buildSignedRepo = function (string $repoDir, string $version, array $files): void {
    @mkdir($repoDir, 0750, true);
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
    $rootJson = (string) json_encode(TufMetadataVerifier::signEnvelope($rootSigned, [$rootKey['keyid'] => $rootKey['private_pem']]), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    file_put_contents($repoDir.'/root.json', $rootJson);
    file_put_contents($repoDir.'/1.root.json', $rootJson);

    $manifestFiles = [];
    foreach ($files as $rel => $content) {
        $manifestFiles[$rel] = ['sha256' => hash('sha256', $content), 'size' => strlen($content)];
    }
    ksort($manifestFiles);
    $manifest = ['version' => $version, 'generated_at' => gmdate('Y-m-d\TH:i:s\Z'), 'files' => $manifestFiles];

    $zipName = "astrabb-{$version}-update.zip";
    $zipPath = $repoDir.'/'.$zipName;
    $zip = new ZipArchive;
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Cannot create test update ZIP');
    }
    foreach ($files as $rel => $content) {
        $zip->addFromString($rel, $content);
    }
    $zip->addFromString('release-manifest.json', (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $zip->close();

    $targetsSigned = [
        'spec_version' => '1.0.0',
        'type' => 'targets',
        'version' => 1,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+90 days')),
        'releases' => [[
            'version' => $version,
            'channel' => 'stable',
            'released_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'min_php' => '8.3.0',
            'min_version' => '1.0.0',
            'required_extensions' => ['openssl', 'zip', 'pdo'],
            'release_notes' => "MariaDB CI Test {$version}",
            'package_url' => 'local://'.$zipName,
            'sha256' => (string) hash_file('sha256', $zipPath),
            'size' => (int) filesize($zipPath),
        ]],
    ];
    $targetsJson = (string) json_encode(TufMetadataVerifier::signEnvelope($targetsSigned, [$targetsKey['keyid'] => $targetsKey['private_pem']]), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    file_put_contents($repoDir.'/targets.json', $targetsJson);
    file_put_contents($repoDir.'/1.targets.json', $targetsJson);

    $snapSigned = [
        'spec_version' => '1.0.0',
        'type' => 'snapshot',
        'version' => 1,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+30 days')),
        'meta' => ['targets.json' => ['version' => 1, 'length' => strlen($targetsJson), 'hashes' => ['sha256' => hash('sha256', $targetsJson)]]],
    ];
    $snapJson = (string) json_encode(TufMetadataVerifier::signEnvelope($snapSigned, [$snapKey['keyid'] => $snapKey['private_pem']]), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    file_put_contents($repoDir.'/snapshot.json', $snapJson);
    file_put_contents($repoDir.'/1.snapshot.json', $snapJson);

    $tsSigned = [
        'spec_version' => '1.0.0',
        'type' => 'timestamp',
        'version' => 1,
        'expires' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+7 days')),
        'meta' => ['snapshot.json' => ['version' => 1, 'length' => strlen($snapJson), 'hashes' => ['sha256' => hash('sha256', $snapJson)]]],
    ];
    file_put_contents($repoDir.'/timestamp.json', (string) json_encode(TufMetadataVerifier::signEnvelope($tsSigned, [$tsKey['keyid'] => $tsKey['private_pem']]), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    Config::set('astrabb.trust_root_path', $repoDir.'/root.json');
    Config::set('astrabb.update_local_repo', $repoDir);
    Config::set('astrabb.update_channel', 'stable');
    Config::set('astrabb.min_free_disk_bytes', 1024);
};

$resetMariaDb = function (): void {
    $pdo = DB::connection()->getPdo();
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tbl) {
        $pdo->exec('DROP TABLE IF EXISTS `'.str_replace('`', '``', (string) $tbl).'`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
};

try {
    // =========================================================================
    // SCENARIO 1: Real v1.0.9 -> 1.1.0 Upgrade on MariaDB 11.4 with existing data
    //             + foreign non-AstraBB table in shared database!
    // =========================================================================
    echo "=== MARIADB SCENARIO 1: v1.0.9 -> 1.1.0 Upgrade (Shared DB with Foreign Table) ===\n";
    $resetMariaDb();

    // Create a foreign (non-AstraBB) application table with data in the same MariaDB database
    $pdo = DB::connection()->getPdo();
    $pdo->exec('CREATE TABLE `other_app_records` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `payload` VARCHAR(191) NOT NULL) ENGINE=InnoDB');
    $pdo->exec("INSERT INTO `other_app_records` (`payload`) VALUES ('foreign-row-before-upgrade')");

    // Extract actual v1.0.9 migrations from git tag v1.0.9 (if available; fallback to all pre-phase3 migrations)
    $v109MigDir = $tmpRoot.'/v109-migrations';
    mkdir($v109MigDir, 0750, true);
    $allMigs = glob(__DIR__.'/../database/migrations/*.php') ?: [];
    sort($allMigs);
    $new110Migs = [];
    foreach ($allMigs as $mFile) {
        $base = basename($mFile);
        if (str_starts_with($base, '2026_12_26_100000_') || str_starts_with($base, '2026_12_26_110000_')) {
            $new110Migs['database/migrations/'.$base] = (string) file_get_contents($mFile);
        } else {
            copy($mFile, $v109MigDir.'/'.$base);
        }
    }
    if (count($new110Migs) < 2) {
        $fail('Expected at least 2 new 1.1.0 migrations');
    }

    // Run v1.0.9 schema migrations on MariaDB 11.4 + CleanInstallSeeder
    $exit = Artisan::call('migrate', ['--path' => $v109MigDir, '--realpath' => true, '--force' => true]);
    if ($exit !== 0) {
        $fail('v1.0.9 migrations failed on MariaDB: '.Artisan::output());
    }
    Artisan::call('db:seed', ['--class' => 'CleanInstallSeeder', '--force' => true]);

    // Seed rich existing production data in MariaDB
    $adminGroup = UserGroup::where('can_access_acp', true)->firstOrFail();
    $memberGroup = UserGroup::where('can_access_acp', false)->where('can_view_board', true)->first() ?? $adminGroup;
    $admin = User::create(['user_group_id' => $adminGroup->id, 'name' => 'MdbAdmin', 'email' => 'mdb-admin@example.test', 'password' => Hash::make('secret123'), 'is_admin' => true]);
    $member = User::create(['user_group_id' => $memberGroup->id, 'name' => 'MdbMember', 'email' => 'mdb-member@example.test', 'password' => Hash::make('secret123'), 'is_admin' => false]);
    $board = Board::where('is_category', false)->firstOrFail();
    BoardGroupPermission::updateOrCreate(['board_id' => $board->id, 'user_group_id' => $memberGroup->id], ['can_view' => true, 'can_start_thread' => true, 'can_reply' => true]);
    $thread = Thread::create(['board_id' => $board->id, 'user_id' => $member->id, 'title' => 'MariaDB Thema', 'slug' => 'mariadb-thema']);
    $post = Post::create(['thread_id' => $thread->id, 'user_id' => $member->id, 'body' => 'MariaDB Beitragstext [b]intakt[/b]']);
    $attachment = Attachment::create(['post_id' => $post->id, 'user_id' => $member->id, 'original_name' => 'mdb-proof.txt', 'stored_path' => 'attachments/mdb-proof.txt', 'mime_type' => 'text/plain', 'size' => 12]);
    Setting::setValue('installed_version', '1.0.9');
    Setting::setValue('board_title', 'MariaDB Produktiv-Forum');
    Setting::setValue('board_offline', '0');
    $style = Style::create(['name' => 'MariaDB Custom Style', 'is_default' => false, 'is_active' => true, 'css_vars' => ['page_bg' => '#ffffff']]);
    $page = CustomPage::create(['slug' => 'mdb-info', 'title' => 'MariaDB Seite', 'content' => 'Inhalt', 'content_format' => 'bbcode', 'is_published' => true, 'status' => 'published', 'visibility' => 'public']);
    $faqCat = FaqCategory::first() ?? FaqCategory::create(['title' => 'MDB', 'slug' => 'mdb', 'sort_order' => 1, 'is_active' => true]);
    $faq = FaqItem::create(['faq_category_id' => $faqCat->id, 'slug' => 'mdb-faq', 'question' => 'MariaDB FAQ?', 'answer_html' => '<p>Ja!</p>', 'is_published' => true, 'visibility' => 'public', 'sort_order' => 99]);
    $nav = NavigationItem::create(['location' => 'main', 'title' => 'MariaDB Nav', 'type' => 'external', 'target_url' => 'https://example.org/mdb', 'visibility' => 'all', 'is_active' => true, 'sort_order' => 99]);

    $appRoot = $tmpRoot.'/app-root';
    $storageDir = $appRoot.'/storage/app/private/updater';
    $writeApp = function (string $rel, string $content) use ($appRoot): void {
        $full = $appRoot.'/'.$rel;
        @mkdir(dirname($full), 0750, true);
        file_put_contents($full, $content);
    };
    $writeApp('config/astrabb.php', "<?php return ['version' => '1.0.9'];\n");
    $writeApp('app/Existing.php', "<?php // v1.0.9\n");
    $writeApp('app/Obsolete.php', "<?php // removed in 1.1.0\n");
    $writeApp('bootstrap/app.php', "<?php\n");
    $writeApp('resources/views/.gitkeep', '');
    $writeApp('routes/web.php', "<?php\n");
    $writeApp('public/build/manifest.json', '{"app.js":{"file":"assets/app-109.js"}}');
    $writeApp('.env', "APP_NAME=AstraBB\n");
    $writeApp('storage/app/public/attachments/mdb-proof.txt', 'MDB_PROOF_12');
    $writeApp('public/uploads/logo.png', 'USER_UPLOAD');
    foreach (glob($v109MigDir.'/*.php') ?: [] as $mf) {
        $writeApp('database/migrations/'.basename($mf), (string) file_get_contents($mf));
    }
    $writeApp('release-manifest.json', (string) json_encode(ReleaseManifest::generate($appRoot, '1.0.9'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    $pkg110 = array_merge([
        'config/astrabb.php' => "<?php return ['version' => '1.1.0'];\n",
        'app/Existing.php' => "<?php // v1.1.0\n",
        'public/build/manifest.json' => '{"app.js":{"file":"assets/app-110.js"}}',
    ], $new110Migs);
    $buildSignedRepo($tmpRoot.'/repo-110', '1.1.0', $pkg110);

    $service = new UpdateService($appRoot, $storageDir);
    $run1 = $service->runToCompletion($service->startRun($admin, '1.1.0'));
    if ($run1->status !== 'completed') {
        $fail("Scenario 1 failed at {$run1->current_step}: {$run1->error_message}");
    }

    $assertData = function (string $label) use ($member, $thread, $post, $attachment, $style, $page, $faq, $nav, $appRoot, $fail): void {
        if (! User::where('id', $member->id)->where('name', 'MdbMember')->exists()) $fail("{$label}: member lost");
        if (! Thread::where('id', $thread->id)->where('title', 'MariaDB Thema')->exists()) $fail("{$label}: thread lost");
        if (! Post::where('id', $post->id)->where('body', 'MariaDB Beitragstext [b]intakt[/b]')->exists()) $fail("{$label}: post lost");
        if (! Attachment::where('id', $attachment->id)->where('original_name', 'mdb-proof.txt')->exists()) $fail("{$label}: attachment db lost");
        if (file_get_contents($appRoot.'/storage/app/public/attachments/mdb-proof.txt') !== 'MDB_PROOF_12') $fail("{$label}: attachment file lost");
        if (file_get_contents($appRoot.'/public/uploads/logo.png') !== 'USER_UPLOAD') $fail("{$label}: upload file lost");
        if (Setting::getValue('board_title') !== 'MariaDB Produktiv-Forum') $fail("{$label}: setting lost");
        if (! Style::where('id', $style->id)->where('name', 'MariaDB Custom Style')->exists()) $fail("{$label}: style lost");
        if (! CustomPage::where('id', $page->id)->where('slug', 'mdb-info')->exists()) $fail("{$label}: cms page lost");
        if (! FaqItem::where('id', $faq->id)->where('slug', 'mdb-faq')->exists()) $fail("{$label}: faq lost");
        if (! NavigationItem::where('id', $nav->id)->where('title', 'MariaDB Nav')->exists()) $fail("{$label}: nav lost");
    };

    $assertData('Scenario 1');
    if (Setting::getValue('installed_version') !== '1.1.0' || ! Schema::hasColumn('users', 'email_verification_token') || Schema::hasColumn('users', 'two_factor_secret')) {
        $fail('Scenario 1 schema/version mismatch');
    }
    $foreignRows1 = DB::table('other_app_records')->pluck('payload')->all();
    if ($foreignRows1 !== ['foreign-row-before-upgrade']) {
        $fail('Scenario 1 altered foreign table other_app_records!');
    }
    echo "SCENARIO 1 PASSED (v1.0.9 -> 1.1.0 on MariaDB, all AstraBB & foreign table data intact)\n";

    // =========================================================================
    // SCENARIO 2: MariaDB Intentional Failure (creates orphan table) -> Rollback
    //             Verifies foreign table (incl. concurrent write!) is NEVER touched,
    //             and truncated DB backup aborts BEFORE dropping any table!
    // =========================================================================
    echo "=== MARIADB SCENARIO 2: Intentional Failure + Full Rollback + Foreign Table Protection ===\n";
    $preRollbackHashes = $snapshotHashes($appRoot);

    $failingMigCode = <<<'PHP'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('ci_rollback_orphan_table', function (Blueprint $table) {
            $table->id();
            $table->string('note');
        });
        throw new \RuntimeException('Intentional MariaDB migration failure after DDL');
    }
    public function down(): void {
        Schema::dropIfExists('ci_rollback_orphan_table');
    }
};
PHP;

    $buildSignedRepo($tmpRoot.'/repo-111-fail', '1.1.1', [
        'config/astrabb.php' => "<?php return ['version' => '1.1.1'];\n",
        'app/Existing.php' => "<?php // v1.1.1\n",
        'app/NewDir/AddedIn111.php' => "<?php // new\n",
        'public/build/manifest.json' => '{"app.js":{"file":"assets/app-111.js"}}',
        'database/migrations/2099_12_31_000000_ci_mdb_fail.php' => $failingMigCode,
    ]);

    $run2 = $service->runToCompletion($service->startRun($admin, '1.1.1'));
    if ($run2->status !== 'failed' || $run2->current_step !== 'migrate') {
        $fail("Scenario 2 expected migrate failure, got {$run2->status} at {$run2->current_step}");
    }
    if (! Schema::hasTable('ci_rollback_orphan_table')) {
        $fail('Scenario 2 expected ci_rollback_orphan_table to exist before rollback');
    }

    // Write a NEW row into the foreign app's table AFTER AstraBB's backup was taken.
    // AstraBB's rollback MUST NOT drop, overwrite, or revert other_app_records!
    DB::table('other_app_records')->insert(['payload' => 'foreign-row-during-update']);

    // Verify truncated backup aborts BEFORE dropping any table
    $corruptBackupDir = $tmpRoot.'/corrupt-backup';
    mkdir($corruptBackupDir.'/files', 0750, true);
    $truncSql = "-- Truncated\nSET FOREIGN_KEY_CHECKS=0;\nDROP TABLE IF EXISTS `users`;\n";
    file_put_contents($corruptBackupDir.'/database-mysql.sql', $truncSql);
    file_put_contents($corruptBackupDir.'/backup-manifest.json', (string) json_encode([
        'run_id' => 999,
        'from_version' => '1.1.0',
        'created_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'database' => ['driver' => 'mysql', 'file' => 'database-mysql.sql', 'sha256' => hash('sha256', $truncSql), 'size' => strlen($truncSql), 'tables' => ['users']],
        'files' => [],
        'new_only_files' => [],
    ]));
    $rejectedTruncated = false;
    try {
        $service->backupManager()->restoreBackup($corruptBackupDir, true);
    } catch (\RuntimeException) {
        $rejectedTruncated = true;
    }
    if (! $rejectedTruncated || ! Schema::hasTable('users') || ! Schema::hasTable('other_app_records')) {
        $fail('Scenario 2 did not safely reject truncated MySQL dump before dropping tables!');
    }

    $rb = $service->rollbackRun($run2);
    if ($rb->status !== 'rolled_back' || Setting::getValue('board_offline') !== '0') {
        $fail("Scenario 2 rollback failed: status={$rb->status}");
    }
    if (Schema::hasTable('ci_rollback_orphan_table')) {
        $fail('Scenario 2 orphan table was NOT dropped during MariaDB rollback!');
    }
    $foreignRows2 = DB::table('other_app_records')->orderBy('id')->pluck('payload')->all();
    if ($foreignRows2 !== ['foreign-row-before-upgrade', 'foreign-row-during-update']) {
        $fail('Scenario 2 rollback touched foreign table other_app_records: '.json_encode($foreignRows2));
    }
    $postRollbackHashes = $snapshotHashes($appRoot);
    if ($preRollbackHashes !== $postRollbackHashes) {
        $fail('Scenario 2 file inventory/hash mismatch after rollback!');
    }
    $assertData('Scenario 2');
    echo "SCENARIO 2 PASSED (MariaDB orphan table dropped, foreign table untouched, truncated dump rejected, exact file hashes & all data restored)\n";

    // =========================================================================
    // SCENARIO 3: MariaDB Intentional Failure -> Resume -> Completion
    // =========================================================================
    echo "=== MARIADB SCENARIO 3: Intentional Failure + Resume ===\n";
    $run3 = $service->runToCompletion($service->startRun($admin, '1.1.1'));
    if ($run3->status !== 'failed' || $run3->current_step !== 'migrate') {
        $fail("Scenario 3 expected migrate failure, got {$run3->status}");
    }

    // Fix the failing migration (drop orphan table if created + create clean verified table) and resume!
    $fixedMigCode = <<<'PHP'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::dropIfExists('ci_rollback_orphan_table');
        if (! Schema::hasTable('ci_resume_verified_table')) {
            Schema::create('ci_resume_verified_table', function (Blueprint $table) {
                $table->id();
                $table->string('status');
            });
        }
    }
    public function down(): void {
        Schema::dropIfExists('ci_resume_verified_table');
    }
};
PHP;
    @unlink($appRoot.'/database/migrations/2099_12_31_000000_ci_mdb_fail.php');
    file_put_contents($appRoot.'/database/migrations/2099_12_31_000001_ci_mdb_resume.php', $fixedMigCode);

    $resumed = $service->resumeRun($run3);
    $resumed = $service->runToCompletion($resumed);
    if ($resumed->status !== 'completed' || Setting::getValue('installed_version') !== '1.1.1' || Setting::getValue('board_offline') !== '0') {
        $fail("Scenario 3 resume failed: status={$resumed->status} error={$resumed->error_message}");
    }
    if (! Schema::hasTable('ci_resume_verified_table')) {
        $fail('Scenario 3 expected ci_resume_verified_table after resume');
    }
    $assertData('Scenario 3');
    echo "SCENARIO 3 PASSED (MariaDB resume completed to 1.1.1, all data intact)\n";
    echo "ALL_MARIADB_E2E_UPGRADE_TESTS_PASSED\n";
} finally {
    ArchiveInspector::deleteDirectory($tmpRoot);
}
