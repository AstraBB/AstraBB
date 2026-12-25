<?php

namespace App\Updater;

use RuntimeException;
use ZipArchive;

/**
 * Safely inspects and extracts a verified AstraBB update ZIP into an isolated
 * staging directory. Rejects path traversal, absolute paths, symlinks, zip bombs,
 * files outside the ReleaseManifest allowlist, and manifest hash mismatches.
 */
class ArchiveInspector
{
    /**
     * @return array{file_count: int, total_bytes: int, manifest: array<string, mixed>}
     */
    public function extractAndVerify(string $zipPath, string $stagingDir): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP-Erweiterung ext-zip ist nicht verfügbar.');
        }

        $zip = new ZipArchive;
        $opened = $zip->open($zipPath, ZipArchive::RDONLY);
        if ($opened !== true) {
            throw new RuntimeException('Update-Archiv ist kein gültiges ZIP-Archiv (Fehlercode '.$opened.').');
        }

        $maxUncompressed = (int) config('astrabb.max_uncompressed_bytes', 350 * 1024 * 1024);
        $totalUncompressed = 0;
        $fileCount = 0;

        try {
            // Pass 1: Strict validation of every single entry BEFORE extracting anything
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    throw new RuntimeException("Archiv-Eintrag #{$i} konnte nicht gelesen werden.");
                }

                $rawName = (string) $stat['name'];

                // Reject null bytes, drive letters, leading slashes, path traversal
                if (
                    str_contains($rawName, "\0")
                    || str_starts_with($rawName, '/')
                    || str_starts_with($rawName, '\\')
                    || preg_match('/^[A-Za-z]:/', $rawName)
                    || preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $rawName)
                ) {
                    throw new RuntimeException("Unzulässiger Archivpfad (Path Traversal / absoluter Pfad): {$rawName}");
                }

                // Reject symlinks (Unix file type bits via getExternalAttributesIndex)
                $opsys = 0;
                $attr = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attr)) {
                    $unixMode = ($attr >> 16) & 0xFFFF;
                    if (($unixMode & 0xF000) === 0xA000) {
                        throw new RuntimeException("Symlinks im Update-Archiv sind nicht erlaubt: {$rawName}");
                    }
                }

                // Directory entry
                if (str_ends_with($rawName, '/')) {
                    continue;
                }

                $normalized = ReleaseManifest::normalizePath($rawName);
                if (! ReleaseManifest::isAllowed($normalized)) {
                    throw new RuntimeException("Datei liegt außerhalb der erlaubten Update-Allowlist: {$normalized}");
                }

                $entrySize = max(0, (int) ($stat['size'] ?? 0));
                $totalUncompressed += $entrySize;
                if ($totalUncompressed > $maxUncompressed) {
                    throw new RuntimeException('Entpackte Archivgröße überschreitet das Sicherheitslimit (Zip-Bomb-Schutz).');
                }
                $fileCount++;
            }

            if ($fileCount === 0) {
                throw new RuntimeException('Update-Archiv enthält keine gültigen Dateien.');
            }

            // Prepare clean isolated staging directory
            if (is_dir($stagingDir)) {
                static::deleteDirectory($stagingDir);
            }
            if (! @mkdir($stagingDir, 0750, true)) {
                throw new RuntimeException('Staging-Verzeichnis konnte nicht angelegt werden.');
            }

            // Pass 2: Extract validated files individually via stream (no blind extractTo)
            $realStaging = realpath($stagingDir);
            if ($realStaging === false) {
                throw new RuntimeException('Staging-Pfad konnte nicht aufgelöst werden.');
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $rawName = (string) $zip->getNameIndex($i);
                if (str_ends_with($rawName, '/')) {
                    continue;
                }

                $normalized = ReleaseManifest::normalizePath($rawName);
                $targetPath = $realStaging.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $normalized);
                $targetDir = dirname($targetPath);

                if (! is_dir($targetDir) && ! @mkdir($targetDir, 0750, true)) {
                    throw new RuntimeException("Staging-Unterverzeichnis konnte nicht erstellt werden: {$normalized}");
                }

                $stream = $zip->getStream($rawName);
                if ($stream === false) {
                    throw new RuntimeException("Datei konnte nicht aus Archiv gelesen werden: {$normalized}");
                }

                $out = @fopen($targetPath, 'wb');
                if ($out === false) {
                    fclose($stream);
                    throw new RuntimeException("Staging-Datei konnte nicht geschrieben werden: {$normalized}");
                }

                stream_copy_to_stream($stream, $out);
                fclose($stream);
                fclose($out);
            }
        } finally {
            $zip->close();
        }

        // Pass 3: Verify release-manifest.json inside staging matches every extracted file
        $manifest = ReleaseManifest::loadFrom($stagingDir);
        if ($manifest === null) {
            throw new RuntimeException('Update-Archiv enthält keine gültige release-manifest.json.');
        }

        foreach ($manifest['files'] as $rel => $meta) {
            $norm = ReleaseManifest::normalizePath($rel);
            if (! ReleaseManifest::isAllowed($norm)) {
                throw new RuntimeException("Manifest verweist auf unzulässigen Pfad: {$norm}");
            }
            $stagedFile = $stagingDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $norm);
            if (! is_file($stagedFile)) {
                throw new RuntimeException("Im Manifest gelistete Datei fehlt im Archiv: {$norm}");
            }
            $actualHash = hash_file('sha256', $stagedFile);
            if ($actualHash === false || ! hash_equals(strtolower((string) ($meta['sha256'] ?? '')), strtolower($actualHash))) {
                throw new RuntimeException("SHA-256-Abweichung innerhalb des Archivs bei Datei: {$norm}");
            }
        }

        return [
            'file_count' => $fileCount,
            'total_bytes' => $totalUncompressed,
            'manifest' => $manifest,
        ];
    }

    public static function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = @scandir($dir);
        if (! is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $full = $dir.DIRECTORY_SEPARATOR.$item;
            if (is_dir($full) && ! is_link($full)) {
                static::deleteDirectory($full);
            } else {
                @unlink($full);
            }
        }

        @rmdir($dir);
    }
}
