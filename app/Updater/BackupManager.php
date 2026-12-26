<?php

namespace App\Updater;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

/**
 * Creates, verifies, and restores consistent backups of database + original files
 * outside the webroot (storage/app/private/updater/backups/).
 *
 * Works on Shared Hosting without shell/exec/mysqldump (pure PHP PDO for MySQL,
 * verified binary copy for SQLite).
 */
class BackupManager
{
    public function __construct(
        protected string $backupsRoot,
        protected string $appRoot
    ) {}

    public function canCreateBackup(): bool
    {
        $driver = (string) config('database.default', 'sqlite');
        if (! in_array($driver, ['sqlite', 'mysql', 'mariadb'], true)) {
            return false;
        }

        if (! is_dir($this->backupsRoot)) {
            if (! @mkdir($this->backupsRoot, 0750, true) && ! is_dir($this->backupsRoot)) {
                return false;
            }
        }

        return is_writable($this->backupsRoot);
    }

    /**
     * Create a complete, verified backup before modifying production files or running migrations.
     *
     * @param  list<string>  $affectedRelativePaths  Files that will be overwritten or deleted
     * @param  list<string>  $newOnlyRelativePaths   Brand-new files that did not exist before (for clean rollback)
     * @return array{backup_dir: string, db_file: string, file_count: int, total_bytes: int}
     */
    public function createBackup(
        int $runId,
        string $fromVersion,
        array $affectedRelativePaths,
        array $newOnlyRelativePaths = []
    ): array {
        if (! $this->canCreateBackup()) {
            throw new RuntimeException('Backup-Verzeichnis ist nicht beschreibbar oder Datenbanktreiber wird nicht unterstützt.');
        }

        $safeVer = preg_replace('/[^0-9A-Za-z._-]/', '_', $fromVersion) ?: 'unknown';
        $backupDir = rtrim($this->backupsRoot, '/\\').DIRECTORY_SEPARATOR.'run-'.$runId.'-'.$safeVer.'-'.gmdate('YmdHis');
        $filesDir = $backupDir.DIRECTORY_SEPARATOR.'files';

        if (! @mkdir($filesDir, 0750, true)) {
            throw new RuntimeException('Sicherungsverzeichnis konnte nicht erstellt werden.');
        }

        // 1. Database backup
        $dbBackupInfo = $this->backupDatabase($backupDir);

        // 2. File backup (always include .env & release-manifest.json if present + all affected files)
        $pathsToBackup = array_values(array_unique(array_merge(
            ['.env', 'release-manifest.json'],
            $affectedRelativePaths
        )));

        $backedUpFiles = [];
        $totalBytes = $dbBackupInfo['size'];
        $appRoot = rtrim($this->appRoot, '/\\');

        foreach ($pathsToBackup as $rel) {
            $norm = ReleaseManifest::normalizePath($rel);
            $src = $appRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $norm);
            if (! is_file($src)) {
                continue;
            }

            $dst = $filesDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $norm);
            $dstParent = dirname($dst);
            if (! is_dir($dstParent) && ! @mkdir($dstParent, 0750, true)) {
                throw new RuntimeException("Backup-Unterverzeichnis konnte nicht angelegt werden: {$norm}");
            }

            if (! @copy($src, $dst)) {
                throw new RuntimeException("Datei konnte nicht gesichert werden: {$norm}");
            }

            $hash = hash_file('sha256', $dst);
            $size = (int) filesize($dst);
            if ($hash === false) {
                throw new RuntimeException("Prüfsumme für Sicherungsdatei fehlgeschlagen: {$norm}");
            }

            $backedUpFiles[$norm] = [
                'sha256' => $hash,
                'size' => $size,
            ];
            $totalBytes += $size;
        }

        $normalizedNewOnly = [];
        foreach ($newOnlyRelativePaths as $newRel) {
            $norm = ReleaseManifest::normalizePath((string) $newRel);
            if ($norm === '' || ! ReleaseManifest::isAllowed($norm) || ReleaseManifest::isProtected($norm)) {
                continue;
            }
            $existingPath = $appRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $norm);
            // Only record paths that genuinely did not exist before the update
            if (! file_exists($existingPath) && ! is_link($existingPath)) {
                $normalizedNewOnly[$norm] = true;
            }
        }

        $manifest = [
            'run_id' => $runId,
            'from_version' => $fromVersion,
            'created_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'database' => $dbBackupInfo,
            'files' => $backedUpFiles,
            'new_only_files' => array_keys($normalizedNewOnly),
        ];

        $manifestPath = $backupDir.DIRECTORY_SEPARATOR.'backup-manifest.json';
        if (@file_put_contents($manifestPath, (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
            throw new RuntimeException('Backup-Manifest konnte nicht geschrieben werden.');
        }

        // 3. Verify backup integrity immediately — an unreadable/corrupt backup NEVER counts as success
        $this->verifyBackup($backupDir);

        return [
            'backup_dir' => $backupDir,
            'db_file' => $dbBackupInfo['file'],
            'file_count' => count($backedUpFiles),
            'total_bytes' => $totalBytes,
        ];
    }

    /**
     * Verify that backup manifest, database dump, and every backed-up file exist and match SHA-256.
     *
     * @return array<string, mixed>
     */
    public function verifyBackup(string $backupDir): array
    {
        $manifestPath = rtrim($backupDir, '/\\').DIRECTORY_SEPARATOR.'backup-manifest.json';
        if (! is_file($manifestPath) || ! is_readable($manifestPath)) {
            throw new RuntimeException('Backup-Manifest fehlt oder ist nicht lesbar.');
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (! is_array($manifest) || ! isset($manifest['database'], $manifest['files'])) {
            throw new RuntimeException('Backup-Manifest ist beschädigt.');
        }

        $dbRel = (string) ($manifest['database']['file'] ?? '');
        $dbFull = rtrim($backupDir, '/\\').DIRECTORY_SEPARATOR.$dbRel;
        if ($dbRel === '' || ! is_file($dbFull) || ! is_readable($dbFull) || (int) filesize($dbFull) <= 0) {
            throw new RuntimeException('Datenbank-Sicherung fehlt oder ist leer.');
        }

        $actualDbHash = hash_file('sha256', $dbFull);
        if ($actualDbHash === false || ! hash_equals((string) ($manifest['database']['sha256'] ?? ''), $actualDbHash)) {
            throw new RuntimeException('Datenbank-Sicherung ist beschädigt (SHA-256-Abweichung).');
        }

        $filesDir = rtrim($backupDir, '/\\').DIRECTORY_SEPARATOR.'files';
        foreach ($manifest['files'] as $rel => $meta) {
            $full = $filesDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (! is_file($full) || ! is_readable($full)) {
                throw new RuntimeException("Gesicherte Datei fehlt im Backup: {$rel}");
            }
            $actual = hash_file('sha256', $full);
            if ($actual === false || ! hash_equals((string) ($meta['sha256'] ?? ''), $actual)) {
                throw new RuntimeException("Gesicherte Datei ist beschädigt: {$rel}");
            }
        }

        return $manifest;
    }

    /**
     * Restore both original files AND database backup atomically/consistently.
     */
    public function restoreBackup(string $backupDir, bool $restoreDatabase = true): void
    {
        $manifest = $this->verifyBackup($backupDir);
        $filesDir = rtrim($backupDir, '/\\').DIRECTORY_SEPARATOR.'files';
        $appRoot = rtrim($this->appRoot, '/\\');
        $realAppRoot = realpath($appRoot);
        if ($realAppRoot === false) {
            throw new RuntimeException('Anwendungsverzeichnis für Wiederherstellung nicht auflösbar.');
        }

        $backedUpSet = array_keys((array) ($manifest['files'] ?? []));
        $backedUpMap = array_fill_keys(array_map([ReleaseManifest::class, 'normalizePath'], $backedUpSet), true);

        // 1. Remove ONLY brand-new allowlisted files that were added by the failed update
        foreach ((array) ($manifest['new_only_files'] ?? []) as $newRel) {
            $norm = ReleaseManifest::normalizePath((string) $newRel);
            if ($norm === '' || isset($backedUpMap[$norm])) {
                continue;
            }
            if (! ReleaseManifest::isAllowed($norm) || ReleaseManifest::isProtected($norm)) {
                continue;
            }
            $full = $appRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $norm);
            if (is_link($full)) {
                continue;
            }
            if (is_file($full) && $this->isPathContainedInRoot(dirname($full), $realAppRoot)) {
                @unlink($full);
                $this->pruneEmptyParentDirs(dirname($full), $realAppRoot);
            }
        }

        // 2. Restore original backed-up files (overwriting modified files & restoring removed obsolete files)
        foreach ($manifest['files'] as $rel => $_) {
            $norm = ReleaseManifest::normalizePath((string) $rel);
            if ($norm === '' || str_contains($norm, '..')) {
                continue;
            }
            // Only .env, release-manifest.json, or allowlisted non-protected core files may be restored
            if ($norm !== '.env' && (! ReleaseManifest::isAllowed($norm) || ReleaseManifest::isProtected($norm))) {
                continue;
            }
            $src = $filesDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $norm);
            $dst = $appRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $norm);
            if (is_link($dst)) {
                throw new RuntimeException("Symlink-Ziel bei Wiederherstellung blockiert: {$norm}");
            }
            $dstDir = dirname($dst);
            if (! is_dir($dstDir)) {
                @mkdir($dstDir, 0750, true);
            }
            if (! $this->isPathContainedInRoot($dstDir, $realAppRoot)) {
                throw new RuntimeException("Zielpfad außerhalb des Anwendungsverzeichnisses blockiert: {$norm}");
            }
            if (! @copy($src, $dst)) {
                throw new RuntimeException("Originaldatei konnte bei der Wiederherstellung nicht zurückkopiert werden: {$norm}");
            }
        }

        // 3. Restore consistent database backup when requested (e.g. after migrations ran)
        if ($restoreDatabase) {
            $this->restoreDatabase($backupDir, (array) $manifest['database']);
        }
    }

    protected function isPathContainedInRoot(string $dir, string $realAppRoot): bool
    {
        $realDir = realpath($dir);
        if ($realDir === false) {
            return false;
        }
        $normRoot = rtrim(str_replace('\\', '/', $realAppRoot), '/');
        $normDir = rtrim(str_replace('\\', '/', $realDir), '/');

        return $normDir === $normRoot || str_starts_with($normDir, $normRoot.'/');
    }

    protected function pruneEmptyParentDirs(string $dir, string $realAppRoot): void
    {
        $normRoot = rtrim(str_replace('\\', '/', $realAppRoot), '/');
        $current = $dir;

        for ($depth = 0; $depth < 12; $depth++) {
            $realCur = realpath($current);
            if ($realCur === false || is_link($current)) {
                break;
            }
            $normCur = rtrim(str_replace('\\', '/', $realCur), '/');
            if ($normCur === $normRoot || ! str_starts_with($normCur, $normRoot.'/')) {
                break;
            }
            $relDir = substr($normCur, strlen($normRoot) + 1);
            if (ReleaseManifest::isProtected($relDir.'/')) {
                break;
            }
            $entries = @scandir($realCur);
            if (! is_array($entries) || count($entries) > 2) {
                break;
            }
            if (! @rmdir($realCur)) {
                break;
            }
            $current = dirname($realCur);
        }
    }

    /**
     * List existing backups sorted newest-first.
     *
     * @return list<array{name: string, path: string, from_version: string, created_at: string, file_count: int, size_bytes: int}>
     */
    public function listBackups(): array
    {
        if (! is_dir($this->backupsRoot)) {
            return [];
        }

        $entries = [];
        foreach (scandir($this->backupsRoot) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $dir = rtrim($this->backupsRoot, '/\\').DIRECTORY_SEPARATOR.$item;
            $manifestPath = $dir.DIRECTORY_SEPARATOR.'backup-manifest.json';
            if (! is_dir($dir) || ! is_file($manifestPath)) {
                continue;
            }
            $m = json_decode((string) @file_get_contents($manifestPath), true);
            if (! is_array($m)) {
                continue;
            }
            $totalSize = (int) ($m['database']['size'] ?? 0);
            foreach ((array) ($m['files'] ?? []) as $fm) {
                $totalSize += (int) ($fm['size'] ?? 0);
            }
            $entries[] = [
                'name' => $item,
                'path' => $dir,
                'from_version' => (string) ($m['from_version'] ?? 'unbekannt'),
                'created_at' => (string) ($m['created_at'] ?? ''),
                'file_count' => count((array) ($m['files'] ?? [])),
                'size_bytes' => $totalSize,
            ];
        }

        usort($entries, fn (array $a, array $b): int => strcmp($b['created_at'], $a['created_at']));

        return $entries;
    }

    public function deleteBackupByName(string $name): bool
    {
        if (! preg_match('/^[A-Za-z0-9._-]+$/', $name)) {
            return false;
        }
        $dir = rtrim($this->backupsRoot, '/\\').DIRECTORY_SEPARATOR.$name;
        if (! is_dir($dir)) {
            return false;
        }
        ArchiveInspector::deleteDirectory($dir);

        return ! is_dir($dir);
    }

    /**
     * @return array{driver: string, file: string, sha256: string, size: int}
     */
    protected function backupDatabase(string $backupDir): array
    {
        $driver = (string) config('database.default', 'sqlite');

        if ($driver === 'sqlite') {
            $dbPath = (string) config('database.connections.sqlite.database');
            if ($dbPath === ':memory:') {
                // In-memory SQLite (unit tests): serialize schema & data as SQL dump via PDO
                return $this->dumpSqliteMemoryToFile($backupDir);
            }

            if (! is_file($dbPath) || ! is_readable($dbPath)) {
                throw new RuntimeException('SQLite-Datenbankdatei konnte für das Backup nicht gelesen werden.');
            }

            $outFile = 'database.sqlite';
            $outPath = $backupDir.DIRECTORY_SEPARATOR.$outFile;

            // Flush WAL checkpoint if active before copying
            try {
                DB::statement('PRAGMA wal_checkpoint(TRUNCATE)');
            } catch (\Throwable) {
                // Non-WAL mode or read-only pragma
            }

            if (! @copy($dbPath, $outPath)) {
                throw new RuntimeException('SQLite-Datenbank konnte nicht gesichert werden.');
            }

            return [
                'driver' => 'sqlite',
                'file' => $outFile,
                'sha256' => hash_file('sha256', $outPath) ?: '',
                'size' => (int) filesize($outPath),
            ];
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            return $this->dumpMysqlViaPdo($backupDir);
        }

        throw new RuntimeException("Datenbanktreiber „{$driver}“ unterstützt kein automatisches Ein-Klick-Backup.");
    }

    /**
     * Pure-PHP PDO dump for in-memory SQLite tests (creates a real verifiable SQL snapshot).
     *
     * @return array{driver: string, file: string, sha256: string, size: int}
     */
    protected function dumpSqliteMemoryToFile(string $backupDir): array
    {
        $pdo = DB::connection()->getPdo();
        $outFile = 'database-sqlite.sql';
        $outPath = $backupDir.DIRECTORY_SEPARATOR.$outFile;

        $sql = "-- AstraBB SQLite Backup\nPRAGMA defer_foreign_keys=ON;\n";
        $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($tables as $t) {
            $name = (string) $t['name'];
            $createSql = (string) $t['sql'];
            $sql .= "DROP TABLE IF EXISTS \"{$name}\";\n{$createSql};\n";
        }

        foreach ($tables as $t) {
            $name = (string) $t['name'];
            $rows = $pdo->query("SELECT * FROM \"{$name}\"")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $cols = implode(', ', array_map(fn ($c) => '"'.$c.'"', array_keys($row)));
                $vals = implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row)));
                $sql .= "INSERT INTO \"{$name}\" ({$cols}) VALUES ({$vals});\n";
            }
        }
        if (@file_put_contents($outPath, $sql) === false) {
            throw new RuntimeException('SQLite-Backup-Dump konnte nicht geschrieben werden.');
        }

        return [
            'driver' => 'sqlite_sql',
            'file' => $outFile,
            'sha256' => hash_file('sha256', $outPath) ?: '',
            'size' => (int) filesize($outPath),
        ];
    }

    /**
     * Pure-PHP PDO MySQL/MariaDB SQL dump (works on Shared Hosting without exec/mysqldump).
     *
     * @return array{driver: string, file: string, sha256: string, size: int}
     */
    protected function dumpMysqlViaPdo(string $backupDir): array
    {
        $pdo = DB::connection()->getPdo();
        $outFile = 'database-mysql.sql';
        $outPath = $backupDir.DIRECTORY_SEPARATOR.$outFile;

        $fh = @fopen($outPath, 'wb');
        if ($fh === false) {
            throw new RuntimeException('MySQL-Backup-Datei konnte nicht erstellt werden.');
        }

        try {
            fwrite($fh, "-- AstraBB MySQL Backup (".gmdate('Y-m-d\TH:i:s\Z').")\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

            foreach ($tables as $table) {
                $tName = (string) $table;
                $createRow = $pdo->query("SHOW CREATE TABLE `{$tName}`")->fetch(PDO::FETCH_ASSOC);
                $createSql = (string) ($createRow['Create Table'] ?? '');
                fwrite($fh, "DROP TABLE IF EXISTS `{$tName}`;\n{$createSql};\n");

                $stmt = $pdo->query("SELECT * FROM `{$tName}`");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $cols = implode(', ', array_map(fn ($c) => '`'.$c.'`', array_keys($row)));
                    $vals = implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row)));
                    fwrite($fh, "INSERT INTO `{$tName}` ({$cols}) VALUES ({$vals});\n");
                }
                fwrite($fh, "\n");
            }

            fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($fh);
        }

        return [
            'driver' => 'mysql',
            'file' => $outFile,
            'sha256' => hash_file('sha256', $outPath) ?: '',
            'size' => (int) filesize($outPath),
        ];
    }

    /**
     * @param  array<string, mixed>  $dbMeta
     */
    protected function restoreDatabase(string $backupDir, array $dbMeta): void
    {
        $driver = (string) ($dbMeta['driver'] ?? '');
        $file = rtrim($backupDir, '/\\').DIRECTORY_SEPARATOR.(string) ($dbMeta['file'] ?? '');

        if ($driver === 'sqlite') {
            $dbPath = (string) config('database.connections.sqlite.database');
            DB::disconnect();
            if (! @copy($file, $dbPath)) {
                throw new RuntimeException('SQLite-Datenbank-Backup konnte nicht wiederhergestellt werden.');
            }
            DB::reconnect();

            return;
        }

        if ($driver === 'sqlite_sql') {
            $pdo = DB::connection()->getPdo();
            // Defer FK checks (works inside transactions too) and replay clean schema + rows
            $pdo->exec('PRAGMA defer_foreign_keys=ON;');
            $pdo->exec('PRAGMA foreign_keys=OFF;');
            $existing = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
            // Reverse order / multi-pass drop in case FK enforcement is active inside transaction
            for ($pass = 0; $pass < 3 && $existing !== []; $pass++) {
                $remaining = [];
                foreach ($existing as $tbl) {
                    try {
                        $pdo->exec('DROP TABLE IF EXISTS "'.$tbl.'";');
                    } catch (\Throwable) {
                        $remaining[] = $tbl;
                    }
                }
                $existing = $remaining;
            }
            $pdo->exec((string) file_get_contents($file));

            return;
        }

        if ($driver === 'mysql') {
            $pdo = DB::connection()->getPdo();
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            try {
                // Drop ALL current tables (including any brand-new tables created by the failed update's migrations)
                $existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
                foreach ($existingTables as $tbl) {
                    $safeTbl = str_replace('`', '``', (string) $tbl);
                    $pdo->exec("DROP TABLE IF EXISTS `{$safeTbl}`");
                }

                // Replay SQL statements individually (works even when MYSQL_ATTR_MULTI_STATEMENTS is disabled)
                foreach ($this->splitSqlStatements((string) file_get_contents($file)) as $statement) {
                    $pdo->exec($statement);
                }
            } finally {
                $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            }
        }
    }

    /**
     * Split a PDO-generated SQL dump into individual executable statements,
     * respecting single-quoted string literals and backslash/doubled-quote escapes.
     *
     * @return list<string>
     */
    protected function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buf = '';
        $inString = false;
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';

            if (! $inString && $ch === '-' && $next === '-') {
                // Skip single-line SQL comment
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            if ($ch === "'") {
                if ($inString) {
                    if ($next === "'") {
                        $buf .= "''";
                        $i++;
                        continue;
                    }
                    $inString = false;
                } else {
                    $inString = true;
                }
                $buf .= $ch;
                continue;
            }

            if ($inString && $ch === '\\' && $next !== '') {
                $buf .= $ch.$next;
                $i++;
                continue;
            }

            if (! $inString && $ch === ';') {
                $trimmed = trim($buf);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buf = '';
                continue;
            }

            $buf .= $ch;
        }

        $trimmed = trim($buf);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }
}
