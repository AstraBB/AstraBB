<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Support\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SecurityController extends Controller
{
    public function setupTwoFactor(): RedirectResponse
    {
        $user = Auth::user();
        $secret = TotpService::generateSecret();

        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_confirmed_at' => null,
        ])->save();

        $issuer = (string) Setting::getValue('board_title', 'AstraBB');
        $uri = TotpService::otpAuthUri($issuer, $user->email, $secret);

        return back()
            ->with('status', '2FA-Einrichtung gestartet. Bestätige den 6-stelligen Code aus deiner Authenticator-App.')
            ->with('two_factor_setup_secret', $secret)
            ->with('two_factor_setup_uri', $uri);
    }

    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16'],
        ]);

        $user = Auth::user();
        if (empty($user->two_factor_secret)) {
            return back()->withErrors(['code' => 'Es wurde keine 2FA-Einrichtung gestartet.']);
        }

        try {
            $secret = Crypt::decryptString((string) $user->two_factor_secret);
        } catch (Throwable) {
            return back()->withErrors(['code' => '2FA-Geheimnis konnte nicht gelesen werden. Bitte Einrichtung neu starten.']);
        }

        if (! TotpService::verify($secret, $validated['code'])) {
            return back()->withErrors(['code' => 'Der eingegebene 2FA-Code ist ungültig oder abgelaufen.']);
        }

        $recovery = TotpService::generateRecoveryCodes(8);

        $user->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($recovery['hashed'], JSON_THROW_ON_ERROR)),
            'two_factor_confirmed_at' => now(),
        ])->save();

        AuditLog::record('security', 'user.2fa.enabled', 'Zwei-Faktor-Authentifizierung (TOTP) aktiviert.', $user);

        return back()
            ->with('status', 'Zwei-Faktor-Authentifizierung wurde erfolgreich aktiviert.')
            ->with('two_factor_recovery_codes', $recovery['plain']);
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        $user = Auth::user();
        if (! Hash::check($validated['current_password'], (string) $user->password)) {
            return back()->withErrors(['current_password' => 'Das aktuelle Passwort ist nicht korrekt.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLog::record('security', 'user.2fa.disabled', 'Zwei-Faktor-Authentifizierung deaktiviert.', $user);

        return back()->with('status', 'Zwei-Faktor-Authentifizierung wurde deaktiviert.');
    }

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

    public function sendTestMail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ]);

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
}
