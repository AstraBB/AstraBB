<?php

namespace App\Http\Controllers;

use App\Support\InstallerState;
use Database\Seeders\CleanInstallSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PDO;
use Throwable;

class InstallController extends Controller
{
    public function index(Request $request): View
    {
        if (InstallerState::isInstalled()) {
            abort(404);
        }

        $checks = $this->systemChecks();
        $allPassed = collect($checks)->every(fn (array $c): bool => $c['ok']);
        $detectedUrl = rtrim($request->getSchemeAndHttpHost().$request->getBaseUrl(), '/');

        return view('install.index', [
            'checks' => $checks,
            'allPassed' => $allPassed,
            'detectedUrl' => $detectedUrl,
        ]);
    }

    public function testDatabase(Request $request): JsonResponse
    {
        if (InstallerState::isInstalled()) {
            abort(404);
        }

        $data = $request->validate([
            'db_connection' => ['required', 'in:mysql,sqlite'],
            'db_host' => ['nullable', 'string', 'max:255'],
            'db_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'db_database' => ['nullable', 'string', 'max:255'],
            'db_username' => ['nullable', 'string', 'max:255'],
            'db_password' => ['nullable', 'string', 'max:255'],
        ]);

        if ($data['db_connection'] === 'mysql' && (($data['db_host'] ?? '') === '' || ($data['db_database'] ?? '') === '' || ($data['db_username'] ?? '') === '')) {
            return response()->json(['ok' => false, 'message' => 'Bitte Host, Datenbankname und Benutzer ausfüllen.']);
        }

        $error = $this->testDatabaseConnection($data);

        return response()->json([
            'ok' => $error === null,
            'message' => $error === null ? 'Verbindung erfolgreich.' : $error,
        ]);
    }

    public function store(Request $request): View|RedirectResponse
    {
        if (InstallerState::isInstalled()) {
            abort(404);
        }

        $checks = $this->systemChecks();
        if (! collect($checks)->every(fn (array $c): bool => $c['ok'])) {
            return back()->withErrors(['system' => 'Bitte behebe zuerst die fehlenden Systemvoraussetzungen.'])->withInput();
        }

        $validated = $request->validate([
            'db_connection' => ['required', 'in:mysql,sqlite'],
            'db_host' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:255'],
            'db_port' => ['required_if:db_connection,mysql', 'nullable', 'integer', 'min:1', 'max:65535'],
            'db_database' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:255'],
            'db_username' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:255'],
            'db_password' => ['nullable', 'string', 'max:255'],
            'app_url' => ['required', 'url', 'max:255'],
            'board_title' => ['required', 'string', 'min:2', 'max:100'],
            'board_subtitle' => ['nullable', 'string', 'max:150'],
            'admin_name' => ['required', 'string', 'min:2', 'max:32'],
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'mail_mailer' => ['required', 'in:smtp,log'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_scheme' => ['nullable', 'in:tls,ssl,'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
        ]);

        // 1. Test database connection before writing anything
        $connectionError = $this->testDatabaseConnection($validated);
        if ($connectionError !== null) {
            return back()->withErrors(['db_connection' => $connectionError])->withInput();
        }

        // 2. Write production .env (skip overwriting real .env when running PHPUnit)
        if (! app()->runningUnitTests()) {
            $envContent = $this->buildEnvContent($validated);
            if (@file_put_contents(base_path('.env'), $envContent) === false) {
                return back()->withErrors(['system' => 'Die Datei .env konnte nicht geschrieben werden. Bitte prüfe die Schreibrechte im Stammverzeichnis.'])->withInput();
            }

            // 3. Apply new DB config dynamically for this request
            $this->applyRuntimeDatabaseConfig($validated);
        }

        // 4. Run migrations & clean seeder
        try {
            if (! app()->runningUnitTests()) {
                Artisan::call('migrate', ['--force' => true]);
            }

            (new CleanInstallSeeder)->run([
                'board_title' => $validated['board_title'],
                'board_subtitle' => ($validated['board_subtitle'] ?? '') ?: 'Community Forum',
                'app_url' => rtrim((string) $validated['app_url'], '/'),
                'admin_name' => $validated['admin_name'],
                'admin_email' => $validated['admin_email'],
                'admin_password' => $validated['admin_password'],
            ]);

            \App\Models\Setting::setValue('installed_version', (string) config('astrabb.version', '1.0.0'));
            \App\Models\Setting::setValue('installed_at', now()->toIso8601String());
            \App\Models\Setting::setValue('completed_upgrade_steps', '[]');

            InstallerState::markInstalled();

            if (! app()->runningUnitTests()) {
                Artisan::call('config:clear');
                Artisan::call('view:clear');
                Artisan::call('cache:clear');
            }
        } catch (Throwable $e) {
            return back()->withErrors(['system' => 'Fehler bei der Installation: '.$e->getMessage()])->withInput();
        }

        return view('install.complete', [
            'boardTitle' => $validated['board_title'],
            'adminName' => $validated['admin_name'],
            'appUrl' => rtrim($validated['app_url'], '/'),
        ]);
    }

    /**
     * @return array<int, array{label: string, ok: bool, detail: string}>
     */
    protected function systemChecks(): array
    {
        $phpOk = version_compare(PHP_VERSION, '8.3.0', '>=');
        $hasDbDriver = extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite');
        $requiredExtensions = ['pdo', 'mbstring', 'openssl', 'fileinfo', 'tokenizer', 'ctype', 'json', 'xml'];
        $missingExts = array_values(array_filter($requiredExtensions, fn (string $ext): bool => ! extension_loaded($ext)));

        $envPath = base_path('.env');
        $envWritable = is_file($envPath) ? is_writable($envPath) : is_writable(base_path());

        return [
            [
                'label' => 'PHP-Version (>= 8.3)',
                'ok' => $phpOk,
                'detail' => 'Installiert: PHP '.PHP_VERSION,
            ],
            [
                'label' => 'Datenbank-Treiber (PDO MySQL oder SQLite)',
                'ok' => $hasDbDriver,
                'detail' => trim((extension_loaded('pdo_mysql') ? 'pdo_mysql ' : '').(extension_loaded('pdo_sqlite') ? 'pdo_sqlite' : '')) ?: 'Kein PDO-Treiber gefunden',
            ],
            [
                'label' => 'PHP-Erweiterungen',
                'ok' => $missingExts === [],
                'detail' => $missingExts === [] ? 'Alle benötigten Extensions aktiv' : 'Fehlend: '.implode(', ', $missingExts),
            ],
            [
                'label' => 'Schreibrechte: storage/ & bootstrap/cache/',
                'ok' => is_writable(storage_path()) && is_writable(storage_path('framework')) && is_writable(storage_path('logs')) && is_writable(base_path('bootstrap/cache')),
                'detail' => is_writable(storage_path()) ? 'Beschreibbar' : 'Bitte CHMOD 755/775 für storage/ und bootstrap/cache/ setzen',
            ],
            [
                'label' => 'Schreibrechte: .env Konfiguration',
                'ok' => $envWritable,
                'detail' => $envWritable ? 'Beschreibbar' : 'Stammverzeichnis oder .env ist nicht beschreibbar',
            ],
            [
                'label' => 'Kompilierte Assets (public/build/manifest.json)',
                'ok' => is_file(public_path('build/manifest.json')),
                'detail' => is_file(public_path('build/manifest.json')) ? 'Vorhanden' : 'Fehlt – bitte npm run build ausführen',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function testDatabaseConnection(array $data): ?string
    {
        if (app()->runningUnitTests()) {
            return null;
        }

        if ($data['db_connection'] === 'sqlite') {
            $sqlitePath = database_path('database.sqlite');
            if (! is_file($sqlitePath)) {
                if (@touch($sqlitePath) === false) {
                    return 'Die SQLite-Datei database/database.sqlite konnte nicht angelegt werden.';
                }
            }
            if (! is_writable($sqlitePath)) {
                return 'Die SQLite-Datei database/database.sqlite ist nicht beschreibbar.';
            }

            return null;
        }

        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $data['db_host'],
                (int) ($data['db_port'] ?: 3306),
                $data['db_database']
            );
            new PDO($dsn, (string) $data['db_username'], (string) ($data['db_password'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);

            return null;
        } catch (Throwable $e) {
            return 'Datenbankverbindung fehlgeschlagen: '.$e->getMessage();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function applyRuntimeDatabaseConfig(array $data): void
    {
        if ($data['db_connection'] === 'sqlite') {
            Config::set('database.default', 'sqlite');
            Config::set('database.connections.sqlite.database', database_path('database.sqlite'));
            DB::purge('sqlite');
            DB::reconnect('sqlite');

            return;
        }

        Config::set('database.default', 'mysql');
        Config::set('database.connections.mysql.host', $data['db_host']);
        Config::set('database.connections.mysql.port', (int) ($data['db_port'] ?: 3306));
        Config::set('database.connections.mysql.database', $data['db_database']);
        Config::set('database.connections.mysql.username', $data['db_username']);
        Config::set('database.connections.mysql.password', (string) ($data['db_password'] ?? ''));
        DB::purge('mysql');
        DB::reconnect('mysql');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function buildEnvContent(array $data): string
    {
        $appKey = 'base64:'.base64_encode(random_bytes(32));
        $isHttps = str_starts_with(strtolower((string) $data['app_url']), 'https://');
        $fromAddress = ($data['mail_from_address'] ?? '') ?: $data['admin_email'];
        $mailMailer = $data['mail_mailer'] === 'smtp' && ! empty($data['mail_host']) ? 'smtp' : 'log';

        $lines = [
            'APP_NAME='.$this->envEscape((string) $data['board_title']),
            'APP_ENV=production',
            'APP_KEY='.$appKey,
            'APP_DEBUG=false',
            'APP_URL='.$this->envEscape(rtrim((string) $data['app_url'], '/')),
            'APP_TIMEZONE=Europe/Berlin',
            '',
            'APP_LOCALE=de',
            'APP_FALLBACK_LOCALE=de',
            'APP_FAKER_LOCALE=de_DE',
            '',
            'BCRYPT_ROUNDS=12',
            '',
            'LOG_CHANNEL=stack',
            'LOG_STACK=single',
            'LOG_LEVEL=warning',
            '',
            'DB_CONNECTION='.$data['db_connection'],
        ];

        if ($data['db_connection'] === 'mysql') {
            $lines[] = 'DB_HOST='.$this->envEscape((string) $data['db_host']);
            $lines[] = 'DB_PORT='.(int) ($data['db_port'] ?: 3306);
            $lines[] = 'DB_DATABASE='.$this->envEscape((string) $data['db_database']);
            $lines[] = 'DB_USERNAME='.$this->envEscape((string) $data['db_username']);
            $lines[] = 'DB_PASSWORD='.$this->envEscape((string) ($data['db_password'] ?? ''));
        }

        $lines = array_merge($lines, [
            '',
            'SESSION_DRIVER=file',
            'SESSION_LIFETIME=120',
            'SESSION_ENCRYPT=true',
            'SESSION_PATH=/',
            'SESSION_SECURE_COOKIE='.($isHttps ? 'true' : 'false'),
            'SESSION_HTTP_ONLY=true',
            'SESSION_SAME_SITE=lax',
            '',
            'CACHE_STORE=file',
            'QUEUE_CONNECTION=sync',
            'FILESYSTEM_DISK=local',
            '',
            'MAIL_MAILER='.$mailMailer,
            'MAIL_SCHEME='.$this->envEscape((string) ($data['mail_scheme'] ?? '')),
            'MAIL_HOST='.$this->envEscape((string) ($data['mail_host'] ?? '127.0.0.1')),
            'MAIL_PORT='.(int) ($data['mail_port'] ?: 587),
            'MAIL_USERNAME='.$this->envEscape((string) ($data['mail_username'] ?? '')),
            'MAIL_PASSWORD='.$this->envEscape((string) ($data['mail_password'] ?? '')),
            'MAIL_FROM_ADDRESS='.$this->envEscape((string) $fromAddress),
            'MAIL_FROM_NAME='.$this->envEscape((string) $data['board_title']),
            '',
        ]);

        return implode("\n", $lines);
    }

    protected function envEscape(string $value): string
    {
        if ($value === '') {
            return '""';
        }

        if (preg_match('/[\s#"\'\\\\$]/', $value)) {
            $escaped = str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value);

            return '"'.$escaped.'"';
        }

        return $value;
    }
}
