<?php

namespace App\Support;

class InstallerState
{
    public static function lockFilePath(): string
    {
        return storage_path('app/installed.lock');
    }

    public static function isInstalled(): bool
    {
        return is_file(static::lockFilePath());
    }

    public static function markInstalled(): void
    {
        $dir = dirname(static::lockFilePath());
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents(
            static::lockFilePath(),
            json_encode([
                'installed_at' => now()->toIso8601String(),
                'app' => 'AstraBB 1.0.0 Remake',
                'php' => PHP_VERSION,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }
}
