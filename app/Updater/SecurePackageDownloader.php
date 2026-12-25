<?php

namespace App\Updater;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Fetches signed TUF metadata and release archives strictly over HTTPS
 * from allowlisted hosts with TLS verification enabled (or from an explicitly
 * configured local signed test repository during dev/testing).
 *
 * Sends zero telemetry, forum URLs, or administrator data.
 */
class SecurePackageDownloader
{
    public function isLocalTestRepoEnabled(): bool
    {
        $localRepo = config('astrabb.update_local_repo');

        return is_string($localRepo) && $localRepo !== '' && is_dir($localRepo);
    }

    public function fetchMetadataFile(string $filename): string
    {
        if (! preg_match('/^[a-z0-9._-]+$/i', $filename)) {
            throw new RuntimeException('Ungültiger Metadaten-Dateiname.');
        }

        if ($this->isLocalTestRepoEnabled()) {
            $path = rtrim((string) config('astrabb.update_local_repo'), '/\\').DIRECTORY_SEPARATOR.$filename;
            if (! is_file($path) || ! is_readable($path)) {
                throw new RuntimeException("Lokale Test-Metadatendatei nicht gefunden: {$filename}");
            }

            $content = @file_get_contents($path);
            if ($content === false) {
                throw new RuntimeException("Lokale Test-Metadatendatei konnte nicht gelesen werden: {$filename}");
            }

            return $content;
        }

        $baseUrl = rtrim((string) config('astrabb.update_base_url'), '/');
        $url = $baseUrl.'/'.$filename;

        return $this->fetchHttpsString($url, 2 * 1024 * 1024); // 2 MB max for JSON metadata
    }

    /**
     * Download a release package to $destinationPath (outside webroot), verifying
     * HTTPS + allowed host (including redirects) and size limits.
     */
    public function downloadPackage(string $packageUrl, string $destinationPath): void
    {
        $destDir = dirname($destinationPath);
        if (! is_dir($destDir) && ! @mkdir($destDir, 0750, true)) {
            throw new RuntimeException('Temporäres Download-Verzeichnis konnte nicht angelegt werden.');
        }

        // Local signed test repository mode (local://filename.zip)
        if ($this->isLocalTestRepoEnabled() && str_starts_with($packageUrl, 'local://')) {
            $relName = basename(substr($packageUrl, strlen('local://')));
            $src = rtrim((string) config('astrabb.update_local_repo'), '/\\').DIRECTORY_SEPARATOR.$relName;
            if (! is_file($src) || ! is_readable($src)) {
                throw new RuntimeException("Lokales Test-Paket nicht gefunden: {$relName}");
            }
            $maxBytes = (int) config('astrabb.max_package_bytes', 100 * 1024 * 1024);
            if ((int) filesize($src) > $maxBytes) {
                throw new RuntimeException('Paket überschreitet die zulässige Maximalgröße.');
            }
            if (! @copy($src, $destinationPath)) {
                throw new RuntimeException('Lokales Test-Paket konnte nicht in den Download-Bereich kopiert werden.');
            }

            return;
        }

        $maxBytes = (int) config('astrabb.max_package_bytes', 100 * 1024 * 1024);
        $finalUrl = $this->resolveAllowedRedirectUrl($packageUrl);

        $response = Http::withOptions([
            'verify' => true,
            'allow_redirects' => false,
            'timeout' => (int) config('astrabb.download_timeout', 60),
            'sink' => $destinationPath,
        ])->withHeaders([
            'User-Agent' => 'AstraBB-Updater',
            'Accept' => 'application/zip, application/octet-stream',
        ])->get($finalUrl);

        if (! $response->successful()) {
            @unlink($destinationPath);
            throw new RuntimeException('Paket-Download fehlgeschlagen (HTTP '.$response->status().').');
        }

        if (! is_file($destinationPath) || (int) filesize($destinationPath) <= 0) {
            @unlink($destinationPath);
            throw new RuntimeException('Heruntergeladenes Paket ist leer.');
        }

        if ((int) filesize($destinationPath) > $maxBytes) {
            @unlink($destinationPath);
            throw new RuntimeException('Heruntergeladenes Paket überschreitet das Größenlimit.');
        }
    }

    public static function assertAllowedUrl(string $url): void
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            throw new RuntimeException('Ungültige Update-URL.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($scheme !== 'https') {
            throw new RuntimeException('Nur verschlüsselte HTTPS-Update-URLs sind zulässig.');
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $allowedHosts = array_map('strtolower', (array) config('astrabb.allowed_hosts', []));
        if ($host === '' || ! in_array($host, $allowedHosts, true)) {
            throw new RuntimeException("Update-Host „{$host}“ steht nicht auf der offiziellen Allowlist.");
        }
    }

    protected function resolveAllowedRedirectUrl(string $url, int $maxHops = 3): string
    {
        $current = $url;
        for ($i = 0; $i <= $maxHops; $i++) {
            static::assertAllowedUrl($current);

            $head = Http::withOptions([
                'verify' => true,
                'allow_redirects' => false,
                'timeout' => 15,
            ])->withHeaders([
                'User-Agent' => 'AstraBB-Updater',
            ])->head($current);

            if (in_array($head->status(), [301, 302, 303, 307, 308], true)) {
                $location = (string) $head->header('Location');
                if ($location === '') {
                    throw new RuntimeException('Weiterleitung ohne Zieladresse abgelehnt.');
                }
                static::assertAllowedUrl($location);
                $current = $location;

                continue;
            }

            return $current;
        }

        throw new RuntimeException('Zu viele HTTP-Weiterleitungen beim Paket-Download.');
    }

    protected function fetchHttpsString(string $url, int $maxBytes): string
    {
        static::assertAllowedUrl($url);

        $response = Http::withOptions([
            'verify' => true,
            'allow_redirects' => false,
            'timeout' => 20,
        ])->withHeaders([
            'User-Agent' => 'AstraBB-Updater',
            'Accept' => 'application/json',
        ])->get($url);

        if (! $response->successful()) {
            throw new RuntimeException('Update-Metadaten konnten nicht geladen werden (HTTP '.$response->status().').');
        }

        $body = $response->body();
        if (strlen($body) > $maxBytes) {
            throw new RuntimeException('Metadaten-Antwort überschreitet das zulässige Größenlimit.');
        }

        return $body;
    }
}
