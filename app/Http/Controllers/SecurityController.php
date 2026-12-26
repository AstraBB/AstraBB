<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class SecurityController extends Controller
{
    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        $user = Auth::user();
        if (! Hash::check($validated['current_password'], (string) $user->password)) {
            return back()->withErrors(['current_password' => 'Das aktuelle Passwort ist nicht korrekt.']);
        }

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        AuditLog::record('security', 'user.sessions.revoke_others', 'Alle anderen aktiven Sitzungen widerrufen.', $user);

        return back()->with('status', 'Alle anderen aktiven Sitzungen wurden abgemeldet.');
    }

    /**
     * Save ACP SMTP / Mail configuration without blindly overwriting .env.
     * Password is encrypted at rest and never rendered back to HTML.
     */
    public function updateMailSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mail_mailer' => ['required', 'in:env,smtp,sendmail,log'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_encryption' => ['nullable', 'in:,tls,ssl'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'clear_mail_password' => ['nullable', 'boolean'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:120'],
            'require_email_verification' => ['nullable', 'boolean'],
        ]);

        Setting::setValue('mail_mailer', $validated['mail_mailer'], 'mail', 'E-Mail-Transport', 'text');
        Setting::setValue('mail_host', trim((string) ($validated['mail_host'] ?? '')), 'mail', 'SMTP-Host', 'text');
        Setting::setValue('mail_port', (string) ($validated['mail_port'] ?? 587), 'mail', 'SMTP-Port', 'integer');
        Setting::setValue('mail_encryption', (string) ($validated['mail_encryption'] ?? ''), 'mail', 'Verschlüsselung', 'text');
        Setting::setValue('mail_username', trim((string) ($validated['mail_username'] ?? '')), 'mail', 'SMTP-Benutzername', 'text');
        Setting::setValue('mail_from_address', trim((string) ($validated['mail_from_address'] ?? '')), 'mail', 'Absender-E-Mail', 'text');
        Setting::setValue('mail_from_name', trim((string) ($validated['mail_from_name'] ?? '')), 'mail', 'Absendername', 'text');
        Setting::setValue('require_email_verification', $request->boolean('require_email_verification') ? '1' : '0', 'security', 'E-Mail-Verifizierung bei Registrierung', 'boolean');

        if ($request->boolean('clear_mail_password')) {
            Setting::setValue('mail_password_encrypted', '', 'internal', 'SMTP-Passwort (verschlüsselt)', 'text');
        } elseif (isset($validated['mail_password']) && $validated['mail_password'] !== '') {
            Setting::setValue('mail_password_encrypted', Crypt::encryptString($validated['mail_password']), 'internal', 'SMTP-Passwort (verschlüsselt)', 'text');
        }

        AuditLog::record('admin', 'mail.settings.update', 'E-Mail-Konfiguration aktualisiert (Transport: '.$validated['mail_mailer'].', Zugangsdaten nicht protokolliert).');

        return back()->with('status', 'E-Mail-Einstellungen wurden gespeichert.');
    }

    /**
     * Apply ACP mail configuration on top of .env defaults when explicitly configured (not 'env').
     */
    public static function applyRuntimeMailConfig(): void
    {
        $mailer = (string) Setting::getValue('mail_mailer', 'env');
        if ($mailer === 'env' || $mailer === '') {
            return;
        }

        Config::set('mail.default', $mailer);
        if ($mailer === 'smtp') {
            $host = trim((string) Setting::getValue('mail_host', ''));
            if ($host !== '') {
                Config::set('mail.mailers.smtp.host', $host);
            }
            $port = (int) Setting::getValue('mail_port', 587);
            if ($port > 0) {
                Config::set('mail.mailers.smtp.port', $port);
            }
            $enc = (string) Setting::getValue('mail_encryption', '');
            Config::set('mail.mailers.smtp.encryption', $enc !== '' ? $enc : null);
            $user = trim((string) Setting::getValue('mail_username', ''));
            Config::set('mail.mailers.smtp.username', $user !== '' ? $user : null);

            $encPass = (string) Setting::getValue('mail_password_encrypted', '');
            if ($encPass !== '') {
                try {
                    Config::set('mail.mailers.smtp.password', Crypt::decryptString($encPass));
                } catch (Throwable) {
                    // Leave password unset if decryption fails
                }
            }
        }

        $fromAddr = trim((string) Setting::getValue('mail_from_address', ''));
        if ($fromAddr !== '') {
            Config::set('mail.from.address', $fromAddr);
        }
        $fromName = trim((string) Setting::getValue('mail_from_name', ''));
        if ($fromName !== '') {
            Config::set('mail.from.name', $fromName);
        }
    }

    public function sendTestMail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ]);

        self::applyRuntimeMailConfig();
        $boardTitle = (string) Setting::getValue('board_title', 'AstraBB');

        try {
            Mail::raw(
                "Dies ist eine Test-E-Mail von {$boardTitle}.\n\nWenn du diese Nachricht erhältst, funktioniert der E-Mail-Versand deiner AstraBB-Installation.",
                function ($message) use ($validated, $boardTitle): void {
                    $message->to($validated['test_email'])
                        ->subject("[{$boardTitle}] Test-E-Mail");
                }
            );
        } catch (Throwable $e) {
            return back()->withErrors(['test_email' => 'E-Mail-Testversand fehlgeschlagen: '.mb_substr($e->getMessage(), 0, 200)]);
        }

        AuditLog::record('admin', 'mail.test_send', 'Test-E-Mail erfolgreich versendet (ohne Zugangsdaten).');

        return back()->with('status', 'Test-E-Mail wurde an '.$validated['test_email'].' versendet.');
    }

    /**
     * Send or resend an email verification link with 24h expiry.
     */
    public static function sendVerificationEmail(User $user): void
    {
        $plainToken = Str::random(48);
        $user->forceFill([
            'email_verification_token' => hash('sha256', $plainToken),
            'email_verification_expires_at' => now()->addHours(24),
        ])->save();

        self::applyRuntimeMailConfig();
        $boardTitle = (string) Setting::getValue('board_title', 'AstraBB');
        $verifyUrl = route('verification.verify', ['user' => $user->id, 'token' => $plainToken]);

        Mail::raw(
            "Hallo {$user->name},\n\nbitte bestätige deine E-Mail-Adresse für {$boardTitle} über folgenden Link (24 Stunden gültig):\n\n{$verifyUrl}\n",
            function ($message) use ($user, $boardTitle): void {
                $message->to($user->email)
                    ->subject("[{$boardTitle}] E-Mail-Adresse bestätigen");
            }
        );
    }

    public function verifyEmail(Request $request, User $user, string $token): RedirectResponse
    {
        if ($user->email_verified_at !== null) {
            return redirect()->route('forum.index')->with('status', 'Deine E-Mail-Adresse wurde bereits bestätigt.');
        }

        $expectedHash = (string) ($user->email_verification_token ?? '');
        $expired = empty($user->email_verification_expires_at)
            || \Carbon\Carbon::parse($user->email_verification_expires_at)->isPast();

        if ($expectedHash === '' || $expired || ! hash_equals($expectedHash, hash('sha256', $token))) {
            return redirect()->route('forum.index')->withErrors(['verification' => 'Der Bestätigungslink ist ungültig oder abgelaufen. Bitte fordere einen neuen Link an.']);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'email_verification_token' => null,
            'email_verification_expires_at' => null,
        ])->save();

        return redirect()->route('forum.index')->with('status', 'Deine E-Mail-Adresse wurde erfolgreich bestätigt.');
    }

    public function resendVerification(): RedirectResponse
    {
        $user = Auth::user();
        if ($user->email_verified_at !== null) {
            return back()->with('status', 'Deine E-Mail-Adresse ist bereits bestätigt.');
        }

        self::sendVerificationEmail($user);

        return back()->with('status', 'Ein neuer Bestätigungslink wurde an deine E-Mail-Adresse gesendet.');
    }
}
