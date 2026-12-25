<?php
/**
 * AstraBB – Blitz-Setup
 *
 * Lade diese Datei zusammen mit astrabb-X.Y.Z-install.zip in dein Webspace-Verzeichnis,
 * rufe sie im Browser auf und klicke auf "Entpacken & starten".
 * Das Entpacken läuft direkt auf dem Server (ZipArchive) und ist dadurch um ein Vielfaches
 * schneller als Entpacken per Web-Dateimanager oder Upload tausender Einzeldateien per FTP.
 * Danach löscht sich diese Datei samt ZIP selbst und leitet zum Installations-Assistenten weiter.
 */

declare(strict_types=1);

@set_time_limit(0);
@ini_set('memory_limit', '256M');
@ini_set('display_errors', '0');

$dir = __DIR__;
$zips = glob($dir.DIRECTORY_SEPARATOR.'astrabb-*.zip') ?: [];
$zipPath = $zips[0] ?? null;
$alreadyExtracted = is_file($dir.'/artisan') && is_dir($dir.'/vendor');

function respond(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if ($alreadyExtracted) {
        respond(['ok' => true, 'redirect' => 'install', 'files' => 0]);
    }
    if (! class_exists('ZipArchive')) {
        respond(['ok' => false, 'message' => 'Die PHP-Erweiterung "zip" ist auf diesem Server nicht aktiv. Bitte entpacke das ZIP manuell im Dateimanager.'], 500);
    }
    if ($zipPath === null) {
        respond(['ok' => false, 'message' => 'Die Datei astrabb-…-release.zip wurde nicht neben dieser Datei gefunden.'], 400);
    }
    if (! is_writable($dir)) {
        respond(['ok' => false, 'message' => 'Dieses Verzeichnis ist nicht beschreibbar (Schreibrechte prüfen).'], 500);
    }

    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        respond(['ok' => false, 'message' => 'Das ZIP-Archiv konnte nicht geöffnet werden (Upload unvollständig? Bitte erneut hochladen).'], 500);
    }

    // Zip-Slip-Schutz
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string) $zip->getNameIndex($i);
        if (str_contains($name, '..') || str_starts_with($name, '/') || preg_match('~^[A-Za-z]:~', $name)) {
            $zip->close();
            respond(['ok' => false, 'message' => 'Das Archiv enthält ungültige Pfade und wurde nicht entpackt.'], 400);
        }
    }

    $count = $zip->numFiles;
    if (! $zip->extractTo($dir)) {
        $zip->close();
        respond(['ok' => false, 'message' => 'Beim Entpacken ist ein Fehler aufgetreten (freier Speicherplatz prüfen).'], 500);
    }
    $zip->close();

    foreach (['storage', 'storage/app', 'storage/framework', 'storage/logs', 'bootstrap/cache'] as $rel) {
        @chmod($dir.'/'.$rel, 0775);
    }

    // Prepare initial production-safe .env with a fresh random APP_KEY & file session/cache so /install boots without DB
    $envPath = $dir.'/.env';
    $envExample = $dir.'/.env.example';
    if (! is_file($envPath) && is_file($envExample)) {
        $envContent = (string) file_get_contents($envExample);
        $freshKey = 'base64:'.base64_encode(random_bytes(32));
        $replacements = [
            '/^APP_ENV=.*$/m' => 'APP_ENV=production',
            '/^APP_DEBUG=.*$/m' => 'APP_DEBUG=false',
            '/^APP_KEY=.*$/m' => 'APP_KEY='.$freshKey,
            '/^SESSION_DRIVER=.*$/m' => 'SESSION_DRIVER=file',
            '/^CACHE_STORE=.*$/m' => 'CACHE_STORE=file',
            '/^QUEUE_CONNECTION=.*$/m' => 'QUEUE_CONNECTION=sync',
        ];
        foreach ($replacements as $pattern => $replacement) {
            $envContent = preg_replace($pattern, $replacement, $envContent) ?? $envContent;
        }
        @file_put_contents($envPath, $envContent);
    }

    // Safe root .htaccess fallback until the domain's document root is pointed to /public
    $htaccessPath = $dir.'/.htaccess';
    if (! is_file($htaccessPath)) {
        $fallbackHtaccess = "<IfModule mod_rewrite.c>\n    RewriteEngine On\n    RewriteBase /\n    RewriteRule (^|/)\\.(?!well-known/) - [F,L]\n    RewriteCond %{REQUEST_URI} !^/public/\n    RewriteCond %{DOCUMENT_ROOT}/public%{REQUEST_URI} -f\n    RewriteRule ^(.*)$ public/$1 [L]\n    RewriteCond %{REQUEST_URI} !^/public/\n    RewriteRule ^(.*)$ public/index.php [L]\n</IfModule>\n";
        @file_put_contents($htaccessPath, $fallbackHtaccess);
    }

    @unlink($zipPath);
    @unlink(__FILE__);

    respond(['ok' => true, 'redirect' => 'install', 'files' => $count]);
}

$phpOk = version_compare(PHP_VERSION, '8.3.0', '>=');
$zipExt = class_exists('ZipArchive');
$ready = $phpOk && $zipExt && ($zipPath !== null || $alreadyExtracted);
$zipSize = $zipPath ? round(filesize($zipPath) / 1048576, 1) : 0;
?><!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>AstraBB – Setup</title>
<style>
:root{--ink:#061b31;--soft:#50617a;--muted:#64748d;--line:#e5edf5;--line2:#d4dee9;--bg:#f8fafd;--sky:#00bcff;--sky3:#74d4ff;--sky100:#dff2fe;--sky50:#f0f9ff;--sky700:#0069a8;--ok:#08734d;--bad:#b42331}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;font-size:14px;line-height:1.5;color:var(--ink);background:var(--bg) radial-gradient(#d9e5f1 1px,transparent 1px) 0 0/22px 22px;-webkit-font-smoothing:antialiased}
.card{width:100%;max-width:520px;background:#fff;border:1px solid var(--line);border-radius:8px;box-shadow:0 5px 14px rgba(0,55,112,.08),0 2px 8px rgba(0,59,137,.05);overflow:hidden}
.head{display:flex;align-items:center;justify-content:space-between;padding:16px 22px;border-bottom:1px solid var(--line)}
.logo{font-weight:800;font-size:22px;letter-spacing:-.03em}.logo b{color:var(--sky)}
.chip{display:inline-flex;align-items:center;gap:6px;height:26px;padding:0 10px;border-radius:999px;background:var(--sky50);border:1px solid var(--sky100);color:var(--sky700);font-size:12px;font-weight:600}
.chip i{width:7px;height:7px;border-radius:50%;background:var(--sky)}
.body{padding:24px 22px 26px}
h1{margin:0;font-size:24px;line-height:30px;letter-spacing:-.025em;font-weight:600}
p{margin:6px 0 0;color:var(--soft)}
ul{list-style:none;margin:18px 0 0;padding:0;border:1px solid var(--line);border-radius:6px}
li{display:flex;align-items:center;gap:10px;padding:10px 14px;border-top:1px solid #edf2f7;font-size:13.5px}
li:first-child{border-top:0}
li .ic{flex:none;width:20px;height:20px;border-radius:50%;color:#fff;font-size:12px;font-weight:700;display:inline-flex;align-items:center;justify-content:center}
li .ok{background:#00b261}li .bad{background:var(--bad)}
li small{margin-left:auto;color:var(--muted);font-size:12.5px}
.btn{width:100%;margin-top:20px;height:46px;border-radius:5px;border:1px solid var(--sky);background:var(--sky);color:var(--ink);font:inherit;font-weight:600;font-size:14.5px;cursor:pointer;transition:background .15s cubic-bezier(.2,0,0,1)}
.btn:hover{background:var(--sky3);border-color:var(--sky3)}
.btn:focus-visible{outline:2px solid var(--sky700);outline-offset:2px}
.btn[disabled]{background:#cfe9f7;border-color:#cfe9f7;color:#6b8299;cursor:not-allowed}
.err{margin-top:14px;padding:10px 14px;border:1px solid #f6c9ce;border-radius:6px;background:#fff5f6;color:var(--bad);font-size:13.5px}
.prog{display:none;margin-top:20px;text-align:center}
.spin{width:36px;height:36px;margin:0 auto 12px;border-radius:50%;border:3px solid var(--sky100);border-top-color:var(--sky);animation:s .8s linear infinite}
@keyframes s{to{transform:rotate(360deg)}}
.bar{height:6px;border-radius:999px;background:var(--sky100);overflow:hidden;margin-top:12px}
.bar i{display:block;height:100%;width:10%;border-radius:999px;background:linear-gradient(90deg,#0084d1,var(--sky),var(--sky3));transition:width .8s cubic-bezier(.2,0,0,1)}
code{background:var(--sky50);border:1px solid var(--sky100);border-radius:4px;padding:1px 5px;font-size:12.5px}
</style>
</head>
<body>
<main class="card">
    <div class="head"><span class="logo">Astra<b>BB</b></span><span class="chip"><i></i> Blitz-Setup</span></div>
    <div class="body">
        <h1>Bereit zum Entpacken</h1>
        <p>Ein Klick entpackt AstraBB direkt auf deinem Server – danach geht es nahtlos zum Installations-Assistenten.</p>
        <ul>
            <li><span class="ic <?= $phpOk ? 'ok' : 'bad' ?>"><?= $phpOk ? '✓' : '!' ?></span>PHP-Version (≥ 8.3)<small>PHP <?= htmlspecialchars(PHP_VERSION) ?></small></li>
            <li><span class="ic <?= $zipExt ? 'ok' : 'bad' ?>"><?= $zipExt ? '✓' : '!' ?></span>ZIP-Unterstützung<small><?= $zipExt ? 'aktiv' : 'fehlt' ?></small></li>
            <li><span class="ic <?= ($zipPath !== null || $alreadyExtracted) ? 'ok' : 'bad' ?>"><?= ($zipPath !== null || $alreadyExtracted) ? '✓' : '!' ?></span>Release-Archiv<small><?= $alreadyExtracted ? 'bereits entpackt' : ($zipPath ? htmlspecialchars(basename($zipPath)).' · '.$zipSize.' MB' : 'nicht gefunden') ?></small></li>
        </ul>
        <div class="err" id="err" style="display:none" role="alert"></div>
        <button class="btn" id="go" <?= $ready ? '' : 'disabled' ?>>Entpacken &amp; starten</button>
        <div class="prog" id="prog" aria-live="polite">
            <div class="spin" aria-hidden="true"></div>
            <b id="lbl">Dateien werden entpackt …</b>
            <div class="bar" aria-hidden="true"><i id="bar"></i></div>
        </div>
    </div>
</main>
<script>
(function(){
  var go=document.getElementById('go'),prog=document.getElementById('prog'),err=document.getElementById('err'),bar=document.getElementById('bar'),lbl=document.getElementById('lbl');
  go.addEventListener('click',function(){
    go.style.display='none';err.style.display='none';prog.style.display='block';
    setTimeout(function(){bar.style.width='70%'},50);
    fetch(location.pathname,{method:'POST',headers:{'Accept':'application/json'}})
      .then(function(r){return r.json().catch(function(){return{ok:false,message:'Unerwartete Server-Antwort. Bitte Seite neu laden – ggf. wurde bereits entpackt.'}})})
      .then(function(j){
        if(!j.ok){throw new Error(j.message||'Unbekannter Fehler')}
        bar.style.width='92%';lbl.textContent='Fertig – Installations-Assistent wird geöffnet …';
        var candidates=['install','public/install','public/index.php/install','index.php/install'];
        function tryNext(idx){
          if(idx>=candidates.length){location.href=j.redirect||'install';return;}
          var target=candidates[idx];
          fetch(target,{method:'GET',redirect:'follow',headers:{'Accept':'text/html'}})
            .then(function(resp){
              if(resp.ok){bar.style.width='100%';location.href=resp.url||target;}
              else{tryNext(idx+1);}
            })
            .catch(function(){tryNext(idx+1);});
        }
        tryNext(0);
      })
      .catch(function(e){prog.style.display='none';go.style.display='block';err.textContent=e.message;err.style.display='block';});
  });
})();
</script>
</body>
</html>
