<?php

namespace App\Updater;

use RuntimeException;

/**
 * Atomic server-side lock preventing parallel update operations across web requests and CLI.
 * Also manages the minimal flat-file active-run.json state used by the standalone recovery entry point.
 */
class UpdateLock
{
    public function __construct(
        protected string $storageDir
    ) {}

    public function lockPath(): string
    {
        return rtrim($this->storageDir, '/\\').DIRECTORY_SEPARATOR.'update.lock';
    }

    public function activeRunPath(): string
    {
        return rtrim($this->storageDir, '/\\').DIRECTORY_SEPARATOR.'active-run.json';
    }

    public function isLocked(): bool
    {
        $path = $this->lockPath();
        if (! is_file($path)) {
            return false;
        }

        $data = $this->readLock();
        if ($data === null) {
            return true;
        }

        // Consider lock stale after 30 minutes of complete inactivity
        $updatedAt = (int) ($data['updated_at'] ?? 0);
        if ($updatedAt > 0 && (time() - $updatedAt) > 1800) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function readLock(): ?array
    {
        $path = $this->lockPath();
        if (! is_file($path)) {
            return null;
        }
        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function acquire(int $runId, ?int $userId = null): void
    {
        $dir = dirname($this->lockPath());
        if (! is_dir($dir) && ! @mkdir($dir, 0750, true)) {
            throw new RuntimeException('Update-Arbeitsverzeichnis konnte nicht angelegt werden.');
        }

        if ($this->isLocked()) {
            $existing = $this->readLock();
            if (($existing['run_id'] ?? null) !== $runId) {
                throw new RuntimeException('Es läuft bereits eine andere Update-Operation (Sperre aktiv). Bitte warte, bis sie abgeschlossen ist.');
            }
        }

        $payload = json_encode([
            'run_id' => $runId,
            'user_id' => $userId,
            'pid' => getmypid() ?: 0,
            'acquired_at' => time(),
            'updated_at' => time(),
        ], JSON_PRETTY_PRINT);

        // Atomic create or refresh for same runId
        $tmp = $this->lockPath().'.tmp.'.bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, (string) $payload, LOCK_EX) === false) {
            throw new RuntimeException('Update-Sperre konnte nicht geschrieben werden.');
        }

        if (! @rename($tmp, $this->lockPath())) {
            @unlink($tmp);
            throw new RuntimeException('Update-Sperre konnte nicht atomar aktiviert werden.');
        }
    }

    public function touch(int $runId): void
    {
        $existing = $this->readLock();
        if ($existing !== null && ($existing['run_id'] ?? null) === $runId) {
            $existing['updated_at'] = time();
            @file_put_contents($this->lockPath(), (string) json_encode($existing, JSON_PRETTY_PRINT), LOCK_EX);
        }
    }

    public function release(?int $expectedRunId = null): void
    {
        $path = $this->lockPath();
        if (! is_file($path)) {
            return;
        }

        if ($expectedRunId !== null) {
            $existing = $this->readLock();
            if ($existing !== null && ($existing['run_id'] ?? null) !== $expectedRunId) {
                return;
            }
        }

        @unlink($path);
    }

    /**
     * Persist minimal flat-file state for standalone recovery (active only during an update).
     *
     * @param  array<string, mixed>  $state
     */
    public function writeActiveRunState(array $state): void
    {
        $dir = dirname($this->activeRunPath());
        if (! is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        @file_put_contents(
            $this->activeRunPath(),
            (string) json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function readActiveRunState(): ?array
    {
        $path = $this->activeRunPath();
        if (! is_file($path)) {
            return null;
        }
        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function clearActiveRunState(): void
    {
        $path = $this->activeRunPath();
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
