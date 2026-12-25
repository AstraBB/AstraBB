<?php

namespace App\Updater;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Defines the explicit AstraBB update allowlist, protected installation paths,
 * and SHA-256 core file manifest generation/comparison.
 */
class ReleaseManifest
{
    /**
     * Top-level directories and files allowed to be updated from a verified release package.
     * Everything outside this allowlist is rejected during archive inspection.
     *
     * @var list<string>
     */
    public const ALLOWED_PREFIXES = [
        'app/',
        'bootstrap/',
        'config/',
        'database/migrations/',
        'database/seeders/CleanInstallSeeder.php',
        'lang/',
        'public/build/',
        'public/index.php',
        'public/.htaccess',
        'public/update-recovery.php',
        'resources/',
        'routes/',
        'vendor/',
        'artisan',
        'composer.json',
        'composer.lock',
        'release-manifest.json',
    ];

    /**
     * Paths that are strictly installation-specific and MUST NEVER be overwritten or deleted.
     *
     * @var list<string>
     */
    public const PROTECTED_PREFIXES = [
        '.env',
        '.htaccess',
        'storage/',
        'database/database.sqlite',
        'database/database.sqlite-wal',
        'database/database.sqlite-shm',
        'public/uploads/',
        'public/storage/',
        'public/custom/',
        'bootstrap/cache/',
        'config/updater-trust/local-',
    ];

    public static function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);

        return ltrim($path, '/');
    }

    public static function isProtected(string $relativePath): bool
    {
        $norm = static::normalizePath($relativePath);

        foreach (self::PROTECTED_PREFIXES as $prefix) {
            if (str_ends_with($prefix, '/')) {
                if (str_starts_with($norm, $prefix) || $norm === rtrim($prefix, '/')) {
                    return true;
                }
            } elseif ($norm === $prefix) {
                return true;
            }
        }

        return false;
    }

    public static function isAllowed(string $relativePath): bool
    {
        $norm = static::normalizePath($relativePath);

        if ($norm === '' || str_contains($norm, '..') || str_starts_with($relativePath, '/') || preg_match('/^[A-Za-z]:/', $relativePath)) {
            return false;
        }

        if (static::isProtected($norm)) {
            return false;
        }

        foreach (self::ALLOWED_PREFIXES as $prefix) {
            if (str_ends_with($prefix, '/')) {
                if (str_starts_with($norm, $prefix)) {
                    return true;
                }
            } elseif ($norm === $prefix) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate a deterministic SHA-256 manifest of all allowed core files under $rootDir.
     *
     * @return array{version: string, generated_at: string, files: array<string, array{sha256: string, size: int}>}
     */
    public static function generate(string $rootDir, string $version): array
    {
        $rootDir = rtrim($rootDir, '/\\');
        $files = [];

        foreach (self::ALLOWED_PREFIXES as $entry) {
            if ($entry === 'release-manifest.json') {
                continue;
            }

            $full = $rootDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, rtrim($entry, '/'));
            if (is_file($full)) {
                $rel = static::normalizePath($entry);
                if (! static::isProtected($rel)) {
                    $files[$rel] = [
                        'sha256' => hash_file('sha256', $full) ?: '',
                        'size' => (int) filesize($full),
                    ];
                }
            } elseif (is_dir($full)) {
                $it = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($full, RecursiveDirectoryIterator::SKIP_DOTS)
                );
                /** @var SplFileInfo $file */
                foreach ($it as $file) {
                    if (! $file->isFile()) {
                        continue;
                    }
                    $rel = static::normalizePath(substr($file->getPathname(), strlen($rootDir) + 1));
                    if (! static::isAllowed($rel)) {
                        continue;
                    }
                    $files[$rel] = [
                        'sha256' => hash_file('sha256', $file->getPathname()) ?: '',
                        'size' => (int) $file->getSize(),
                    ];
                }
            }
        }

        ksort($files);

        return [
            'version' => $version,
            'generated_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'files' => $files,
        ];
    }

    /**
     * Load the installed core manifest if present.
     *
     * @return array{version: string, generated_at?: string, files: array<string, array{sha256: string, size: int}>}|null
     */
    public static function loadFrom(string $rootDir): ?array
    {
        $path = rtrim($rootDir, '/\\').DIRECTORY_SEPARATOR.'release-manifest.json';
        if (! is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || ! isset($decoded['files']) || ! is_array($decoded['files'])) {
            return null;
        }

        return $decoded;
    }

    /**
     * Detect local manual edits to core files compared to the installed release-manifest.json.
     *
     * @return list<string>
     */
    public static function detectModifiedCoreFiles(string $rootDir): array
    {
        $manifest = static::loadFrom($rootDir);
        if ($manifest === null) {
            return [];
        }

        $modified = [];
        $rootDir = rtrim($rootDir, '/\\');

        foreach ($manifest['files'] as $rel => $meta) {
            if (! static::isAllowed($rel)) {
                continue;
            }
            $full = $rootDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (! is_file($full)) {
                continue;
            }
            $actual = @hash_file('sha256', $full);
            if ($actual !== false && isset($meta['sha256']) && ! hash_equals((string) $meta['sha256'], $actual)) {
                $modified[] = $rel;
            }
        }

        return $modified;
    }

    /**
     * Compute obsolete core files to remove: present in old manifest, absent in new manifest,
     * and still strictly inside the allowlist (unknown local files are NEVER returned).
     *
     * @param  array<string, mixed>|null  $oldManifest
     * @param  array<string, mixed>  $newManifest
     * @return list<string>
     */
    public static function computeObsoleteFiles(?array $oldManifest, array $newManifest): array
    {
        if ($oldManifest === null || ! isset($oldManifest['files']) || ! is_array($oldManifest['files'])) {
            return [];
        }

        $newFiles = is_array($newManifest['files'] ?? null) ? $newManifest['files'] : [];
        $obsolete = [];

        foreach (array_keys($oldManifest['files']) as $oldPath) {
            if (! array_key_exists($oldPath, $newFiles) && static::isAllowed($oldPath)) {
                $obsolete[] = $oldPath;
            }
        }

        return $obsolete;
    }
}
