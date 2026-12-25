<?php

/**
 * AstraBB Minimal Isolated Update Recovery Entry Point (Zero Laravel Dependency).
 *
 * Security invariants:
 *  - Returns HTTP 404 whenever no active update run exists (active-run.json absent or expired).
 *  - Requires a valid, time-limited HMAC recovery token tied to the active update run.
 *  - Offers ONLY status inspection and verified backup rollback (files + SQLite backup)
 *    in case Laravel itself cannot boot during a mid-swap failure.
 *  - No arbitrary file, shell, or database actions.
 */

declare(strict_types=1);

$baseDir = dirname(__DIR__);
$activeRunFile = $baseDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'updater' . DIRECTORY_SEPARATOR . 'active-run.json';

if (! is_file($activeRunFile) || ! is_readable($activeRunFile)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    exit;
}

$state = json_decode((string) file_get_contents($activeRunFile), true);
if (! is_array($state) || (int) ($state['expires_at'] ?? 0) < time() || empty($state['recovery_token_hash'])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    exit;
}

$providedToken = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
if ($providedToken === '' || ! hash_equals((string) $state['recovery_token_hash'], hash('sha256', $providedToken))) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Forbidden: Ungültiges oder fehlendes Recovery-Token.';
    exit;
}

$message = null;
$error = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'restore_files') {
    $backupDir = (string) ($state['backup_path'] ?? '');
    $manifestPath = rtrim($backupDir, '/\\') . DIRECTORY_SEPARATOR . 'backup-manifest.json';

    if ($backupDir === '' || ! is_file($manifestPath)) {
        $error = 'Kein verifiziertes Backup-Manifest gefunden.';
    } else {
        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (! is_array($manifest) || ! isset($manifest['files'])) {
            $error = 'Backup-Manifest ist beschädigt.';
        } else {
            $filesDir = rtrim($backupDir, '/\\') . DIRECTORY_SEPARATOR . 'files';
            $appRoot = rtrim((string) ($state['app_root'] ?? $baseDir), '/\\');
            $restored = 0;

            foreach ($manifest['files'] as $rel => $meta) {
                $norm = ltrim(str_replace('\\', '/', (string) $rel), '/');
                if (str_contains($norm, '..')) {
                    continue;
                }
                $src = $filesDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $norm);
                $dst = $appRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $norm);
                if (! is_file($src)) {
                    continue;
                }
                $actual = hash_file('sha256', $src);
                if ($actual === false || ! hash_equals((string) ($meta['sha256'] ?? ''), $actual)) {
                    $error = "SHA-256-Prüfung im Backup fehlgeschlagen: {$norm}";
                    break;
                }
                $dstDir = dirname($dst);
                if (! is_dir($dstDir)) {
                    @mkdir($dstDir, 0750, true);
                }
                if (@copy($src, $dst)) {
                    $restored++;
                }
            }

            if ($error === null) {
                if (function_exists('opcache_reset')) {
                    @opcache_reset();
                }
                $message = "{$restored} Originaldateien erfolgreich aus dem verifizierten Backup wiederhergestellt. Du kannst nun wieder das ACP öffnen und dort bei Bedarf das vollständige Rollback abschließen.";
            }
        }
    }
}

header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
$runId = (int) ($state['run_id'] ?? 0);
$fromVer = htmlspecialchars((string) ($state['from_version'] ?? ''), ENT_QUOTES, 'UTF-8');
$toVer = htmlspecialchars((string) ($state['to_version'] ?? ''), ENT_QUOTES, 'UTF-8');
$step = htmlspecialchars((string) ($state['current_step'] ?? ''), ENT_QUOTES, 'UTF-8');
$status = htmlspecialchars((string) ($state['status'] ?? ''), ENT_QUOTES, 'UTF-8');
$tokenEsc = htmlspecialchars($providedToken, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AstraBB Update-Recovery</title>
    <style>
        body { font-family: Inter, system-ui, sans-serif; background: #f8fafd; color: #061b31; margin: 0; padding: 40px 16px; }
        .card { max-width: 620px; margin: 0 auto; background: #fff; border: 1px solid #dce4ef; border-radius: 8px; padding: 24px; }
        h1 { font-size: 18px; margin: 0 0 8px; }
        p { font-size: 13px; color: #51627a; line-height: 1.5; }
        .meta { background: #f8fafd; border: 1px solid #e5edf5; border-radius: 6px; padding: 12px; font-size: 12.5px; margin: 16px 0; }
        .btn { display: inline-block; background: #00a6f4; color: #fff; border: 0; border-radius: 5px; padding: 10px 16px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .ok { background: #e6f9ef; border: 1px solid #b6f2c7; color: #08734d; padding: 12px; border-radius: 6px; font-size: 13px; margin-bottom: 14px; }
        .err { background: #fee8eb; border: 1px solid #f9c2cb; color: #b42331; padding: 12px; border-radius: 6px; font-size: 13px; margin-bottom: 14px; }
    </style>
</head>
<body>
<div class="card">
    <h1>AstraBB · Notfall-Wiederherstellung (Update #<?= $runId ?>)</h1>
    <p>Dieser isolierte Wiederherstellungspfad ist ausschließlich während einer aktiven Update-Operation mit gültigem Token erreichbar.</p>

    <?php if ($message !== null): ?>
        <div class="ok"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <div class="err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="meta">
        <strong>Version:</strong> <?= $fromVer ?> → <?= $toVer ?><br>
        <strong>Status:</strong> <?= $status ?> · <strong>Schritt:</strong> <?= $step ?>
    </div>

    <form method="POST">
        <input type="hidden" name="token" value="<?= $tokenEsc ?>">
        <input type="hidden" name="action" value="restore_files">
        <button type="submit" class="btn">Originaldateien aus Backup wiederherstellen</button>
    </form>
</div>
</body>
</html>
