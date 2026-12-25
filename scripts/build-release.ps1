<#
.SYNOPSIS
    Erstellt ein sauberes, sofort upload-fähiges Release-ZIP (dist/astrabb-1.0.0-release.zip)
    für All-Inkl & normalen PHP-Webspace inkl. Web-Installer (/install) ohne Demo-Daten.
#>

$ErrorActionPreference = 'Stop'

$Root = Split-Path -Parent $PSScriptRoot
$DistDir = Join-Path $Root 'dist'
$StageDir = Join-Path $env:TEMP 'astrabb-1.0.0-release-staging'
$ZipPath = Join-Path $DistDir 'astrabb-1.0.0-release.zip'

# Ensure PHP, Composer & Node are in PATH (Windows herd-lite / WinGet / standard locations)
$extraPaths = @(
    (Join-Path $env:USERPROFILE '.config\herd-lite\bin'),
    'C:\Users\Phil\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe',
    'C:\Program Files\nodejs'
)
foreach ($p in $extraPaths) {
    if (Test-Path $p) {
        $env:Path = "$p;$env:Path"
    }
}

Write-Host '==> 1. Frontend-Assets kompilieren (vite build)...' -ForegroundColor Cyan
Push-Location $Root
try {
    $foundNpm = Get-Command npm.cmd -ErrorAction SilentlyContinue
    $npmCmd = if ($foundNpm) { $foundNpm.Source } else { 'npm' }
    & $npmCmd run build
    if ($LASTEXITCODE -ne 0) { throw 'vite build fehlgeschlagen.' }
} finally {
    Pop-Location
}

Write-Host '==> 2. Sauberes Staging-Verzeichnis vorbereiten...' -ForegroundColor Cyan
if (-not (Test-Path $DistDir)) { New-Item -ItemType Directory -Path $DistDir -Force | Out-Null }
if (Test-Path $StageDir) { Remove-Item $StageDir -Recurse -Force }
if (Test-Path $ZipPath) { Remove-Item $ZipPath -Force }
New-Item -ItemType Directory -Path $StageDir -Force | Out-Null

$copyDirs = @('app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes')
foreach ($dir in $copyDirs) {
    $src = Join-Path $Root $dir
    $dst = Join-Path $StageDir $dir
    Copy-Item $src $dst -Recurse -Force
}

$copyFiles = @('artisan', 'composer.json', 'composer.lock', 'ALL-INKL-INSTALL.md')
foreach ($file in $copyFiles) {
    $src = Join-Path $Root $file
    if (Test-Path $src) {
        Copy-Item $src (Join-Path $StageDir $file) -Force
    }
}

# Remove local database, demo seeders/factories, storage symlink, hot file, bootstrap caches
$removePaths = @(
    'database\database.sqlite',
    'database\factories',
    'database\seeders\DatabaseSeeder.php',
    'database\seeders\DemoContentSeeder.php',
    'public\hot',
    'public\storage'
)
foreach ($rel in $removePaths) {
    $full = Join-Path $StageDir $rel
    if (Test-Path $full) { Remove-Item $full -Recurse -Force }
}

Get-ChildItem (Join-Path $StageDir 'bootstrap\cache') -Filter '*.php' -ErrorAction SilentlyContinue | Remove-Item -Force

# Create clean empty storage structure (WITHOUT installed.lock, logs, or demo uploads)
$storageDirs = @(
    'storage\app\private',
    'storage\app\public\attachments',
    'storage\app\public\avatars',
    'storage\framework\cache\data',
    'storage\framework\sessions',
    'storage\framework\testing',
    'storage\framework\views',
    'storage\logs'
)
foreach ($sDir in $storageDirs) {
    $full = Join-Path $StageDir $sDir
    New-Item -ItemType Directory -Path $full -Force | Out-Null
    Set-Content -Path (Join-Path $full '.gitignore') -Value "*`n!.gitignore`n" -NoNewline
}

# Generate clean pre-install .env (installer replaces APP_KEY, DB & SMTP during /install)
$tmpBytes = New-Object byte[] 32
[System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($tmpBytes)
$tempAppKey = 'base64:' + [Convert]::ToBase64String($tmpBytes)

$preInstallEnv = @"
APP_NAME="AstraBB 1.0.0"
APP_ENV=production
APP_KEY=$tempAppKey
APP_DEBUG=false
APP_URL=https://example.com
APP_TIMEZONE=Europe/Berlin

APP_LOCALE=de
APP_FALLBACK_LOCALE=de
APP_FAKER_LOCALE=de_DE

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_PATH=/
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local

MAIL_MAILER=log
MAIL_FROM_ADDRESS="noreply@example.com"
MAIL_FROM_NAME="AstraBB 1.0.0"
"@
$utf8NoBom = New-Object System.Text.UTF8Encoding $false
[System.IO.File]::WriteAllText((Join-Path $StageDir '.env'), $preInstallEnv.Replace("`r`n", "`n"), $utf8NoBom)

Write-Host '==> 3. Produktions-Dependencies installieren (composer install --no-dev)...' -ForegroundColor Cyan
Push-Location $StageDir
try {
    $foundComposer = Get-Command composer.bat -ErrorAction SilentlyContinue
    $composerCmd = if ($foundComposer) { $foundComposer.Source } else { 'composer' }
    & $composerCmd install --no-dev --optimize-autoloader --no-interaction --prefer-dist
    if ($LASTEXITCODE -ne 0) { throw 'composer install --no-dev fehlgeschlagen.' }
} finally {
    Pop-Location
}

Write-Host '==> 3b. Unbenötigte Sprach-/Dialekt- & Doku-Dateien aus vendor/ entfernen...' -ForegroundColor Cyan
$vendorDir = Join-Path $StageDir 'vendor'

# Carbon ships ~824 locale/dialect files; keep only German & English
$carbonLangDir = Join-Path $vendorDir 'nesbot\carbon\src\Carbon\Lang'
if (Test-Path $carbonLangDir) {
    $keepCarbonLocales = @('de.php', 'de_DE.php', 'de_AT.php', 'de_CH.php', 'en.php', 'en_US.php', 'en_GB.php')
    $removedCarbon = 0
    Get-ChildItem -Path $carbonLangDir -File | ForEach-Object {
        if ($keepCarbonLocales -notcontains $_.Name) {
            Remove-Item $_.FullName -Force
            $removedCarbon++
        }
    }
    Write-Host "    Carbon-Sprachdateien entfernt: $removedCarbon (behalten: $($keepCarbonLocales -join ', '))" -ForegroundColor DarkGray
}

# Remove non-runtime docs/CI/meta files inside vendor/ (keeping vendor/composer/ untouched)
$removedMeta = 0
Get-ChildItem -Path $vendorDir -Recurse -Directory -Force -ErrorAction SilentlyContinue | Where-Object {
    $_.FullName -notlike "*\vendor\composer*" -and $_.Name -in @('.github', 'docs', 'doc')
} | ForEach-Object {
    if (Test-Path $_.FullName) {
        $removedMeta += (Get-ChildItem $_.FullName -Recurse -File -Force -ErrorAction SilentlyContinue).Count
        Remove-Item $_.FullName -Recurse -Force -ErrorAction SilentlyContinue
    }
}

Get-ChildItem -Path $vendorDir -Recurse -File -Force -ErrorAction SilentlyContinue | Where-Object {
    $_.FullName -notlike "*\vendor\composer*" -and (
        $_.Extension -in @('.md', '.rst', '.neon', '.dist') -or
        $_.Name -match '^(LICENSE|LICENCE|CHANGELOG|README|UPGRADE|SECURITY|CONTRIBUTING|AUTHORS|CREDITS)(\..*)?$' -or
        $_.Name -in @('.gitignore', '.gitattributes', '.editorconfig', 'phpunit.xml', 'phpunit.xml.dist', 'psalm.xml', 'phpstan.neon', 'phpstan.neon.dist')
    )
} | ForEach-Object {
    Remove-Item $_.FullName -Force -ErrorAction SilentlyContinue
    $removedMeta++
}
Write-Host "    Doku-/Meta-Dateien aus vendor/ entfernt: $removedMeta" -ForegroundColor DarkGray

# Aggressive pruning: each file costs noticeable unzip time on shared hosting -> drop test suites, examples & dev leftovers
$pruneDirNames = @('tests', 'Tests', 'test', 'Test', 'examples', 'example', 'benchmarks', 'bin', '.idea', '.vscode', 'stubs-dev')
$removedDirs = 0
Get-ChildItem -Path $vendorDir -Recurse -Directory -Force -ErrorAction SilentlyContinue | Where-Object {
    $_.FullName -notlike "*\vendor\composer*" -and $_.FullName -notlike "*\vendor\bin*" -and $_.Name -in $pruneDirNames
} | Sort-Object { $_.FullName.Length } -Descending | ForEach-Object {
    if (Test-Path $_.FullName) {
        Remove-Item $_.FullName -Recurse -Force -ErrorAction SilentlyContinue
        $removedDirs++
    }
}
Write-Host "    Test-/Beispiel-Ordner aus vendor/ entfernt: $removedDirs" -ForegroundColor DarkGray

# Root .htaccess fallback: works even before the domain's document root is pointed to /public
$rootHtaccess = @'
<IfModule mod_rewrite.c>
    RewriteEngine On
    # Never expose hidden files (except .well-known)
    RewriteRule (^|/)\.(?!well-known/) - [F,L]
    # Route everything through /public (Laravel front controller lives there)
    RewriteCond %{REQUEST_URI} !^/public/
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
'@
[System.IO.File]::WriteAllText((Join-Path $StageDir '.htaccess'), $rootHtaccess.Replace("`r`n", "`n"), $utf8NoBom)

Write-Host '==> 4. Linux-kompatibles ZIP-Archiv packen...' -ForegroundColor Cyan
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$fileCount = 0
$zip = [System.IO.Compression.ZipFile]::Open($ZipPath, [System.IO.Compression.ZipArchiveMode]::Create)
try {
    $baseLen = $StageDir.Length + 1
    Get-ChildItem -Path $StageDir -Recurse -File -Force | ForEach-Object {
        $entryName = $_.FullName.Substring($baseLen).Replace('\', '/')
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
            $zip,
            $_.FullName,
            $entryName,
            [System.IO.Compression.CompressionLevel]::Optimal
        ) | Out-Null
        $fileCount++
    }
} finally {
    $zip.Dispose()
}

Remove-Item $StageDir -Recurse -Force

# Blitz-Setup (entpackt serverseitig per ZipArchive und startet den Installer)
Copy-Item (Join-Path $PSScriptRoot 'astrabb-setup.php') (Join-Path $DistDir 'astrabb-setup.php') -Force

$sizeMb = [Math]::Round((Get-Item $ZipPath).Length / 1MB, 2)
Write-Host ""
Write-Host "Fertig! Upload-Paket erstellt:" -ForegroundColor Green
Write-Host "  $ZipPath ($sizeMb MB, $fileCount Dateien)" -ForegroundColor Yellow
Write-Host "  $(Join-Path $DistDir 'astrabb-setup.php') (Blitz-Setup, zusammen mit dem ZIP hochladen)" -ForegroundColor Yellow
Write-Host "Siehe ALL-INKL-INSTALL.md für die 3-Schritte-Anleitung." -ForegroundColor Gray
