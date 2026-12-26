<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetMail;
use App\Models\Setting;
use App\Models\Style;
use App\Models\User;
use App\Models\UserGroup;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View
    {
        $redirect = trim((string) $request->query('redirect', ''));
        if ($redirect !== '' && $this->isSafeRedirect($redirect, $request)) {
            session(['url.intended' => $redirect]);
        } elseif (str_contains((string) session('url.intended', ''), 'quote_post=')) {
            session()->forget('url.intended');
        }

        return view('auth.login');
    }

    protected function isSafeRedirect(string $url, Request $request): bool
    {
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }
        $parsed = parse_url($url);

        return is_array($parsed)
            && isset($parsed['host'])
            && strcasecmp($parsed['host'], (string) $request->getHost()) === 0;
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'name' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();
            if ($user->is_banned) {
                $reason = $user->ban_reason ?: 'Dein Benutzerkonto wurde gesperrt.';
                Auth::logout();

                return back()->withErrors(['name' => 'Zugang gesperrt: '.$reason])->onlyInput('name');
            }

            if (! $user->is_approved) {
                Auth::logout();

                return back()->withErrors(['name' => 'Dein Benutzerkonto wartet noch auf Freischaltung durch einen Administrator.'])->onlyInput('name');
            }

            $request->session()->regenerate();
            $user->update(['last_activity_at' => now()]);

            return redirect()->intended(route('forum.index'));
        }

        return back()->withErrors([
            'name' => 'Benutzername oder Passwort stimmt nicht.',
        ])->onlyInput('name');
    }

    public function showRegister(): View
    {
        $enabled = Setting::getValue('registration_enabled', '1') === '1';

        return view('auth.register', compact('enabled'));
    }

    public function checkUsername(Request $request): JsonResponse
    {
        $name = trim((string) $request->query('name', ''));
        if (mb_strlen($name) < 2) {
            return response()->json(['available' => false, 'message' => 'Mindestens 2 Zeichen erforderlich.']);
        }
        if (mb_strlen($name) > 32) {
            return response()->json(['available' => false, 'message' => 'Maximal 32 Zeichen erlaubt.']);
        }

        $exists = User::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists();

        return response()->json([
            'available' => ! $exists,
            'message' => $exists ? 'Dieser Benutzername ist bereits vergeben.' : 'Benutzername ist verfügbar!',
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        if (Setting::getValue('registration_enabled', '1') !== '1') {
            return back()->withErrors(['name' => 'Die Registrierung ist derzeit deaktiviert.']);
        }

        // Silent honeypot protection against simple registration bots
        if ($request->filled('website_url')) {
            abort(422, 'Ungültige Anfrage.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:32', 'unique:users,name'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $defaultGroup = UserGroup::query()->where('title', 'Registrierte Benutzer')->first();
        $defaultStyle = Style::query()->where('is_default', true)->first();
        $requiresApproval = Setting::getValue('require_admin_approval', '0') === '1';

        $user = User::create([
            'user_group_id' => $defaultGroup?->id,
            'style_id' => $defaultStyle?->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'rank_title' => 'Neuling',
            'rank_stars' => 1,
            'is_approved' => ! $requiresApproval,
            'last_activity_at' => now(),
            'last_visit_at' => now(),
        ]);

        $requiresVerification = Setting::getValue('require_email_verification', '0') === '1';
        if ($requiresVerification) {
            try {
                SecurityController::sendVerificationEmail($user);
            } catch (\Throwable) {
                // Keep account usable and allow resending verification email from UCP
            }
        }

        if ($requiresApproval) {
            return redirect()->route('login')->with('status', 'Registrierung erfolgreich! Dein Konto muss noch von einem Administrator im ACP freigeschaltet werden.');
        }

        Auth::login($user);

        $welcome = $requiresVerification
            ? 'Willkommen im Forum, '.$user->name.'! Bitte bestätige noch deine E-Mail-Adresse über den gesendeten Link.'
            : 'Willkommen im Forum, '.$user->name.'!';

        return redirect()->route('forum.index')->with('status', $welcome);
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $genericMessage = 'Falls ein Konto mit dieser E-Mail-Adresse existiert, wurde ein Passwort-Reset-Link per E-Mail versendet.';

        $user = User::query()->where('email', $validated['email'])->first();
        if ($user === null) {
            return back()->with('status', $genericMessage);
        }

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);

        try {
            Mail::to($user->email)->send(new PasswordResetMail($user, $resetUrl));
        } catch (\Throwable $e) {
            Log::error('Password reset mail failed: '.$e->getMessage());
        }

        return back()->with('status', $genericMessage);
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $validated['email'])->first();
        if ($record === null || ! Hash::check($validated['token'], $record->token)) {
            return back()->withErrors(['email' => 'Der Reset-Link ist ungültig oder abgelaufen.']);
        }

        if ($record->created_at === null || Carbon::parse($record->created_at)->lt(now()->subMinutes(60))) {
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

            return back()->withErrors(['email' => 'Der Reset-Link ist abgelaufen. Bitte fordere einen neuen an.']);
        }

        $user = User::query()->where('email', $validated['email'])->first();
        if ($user === null) {
            return back()->withErrors(['email' => 'Benutzer nicht gefunden.']);
        }

        $user->update(['password' => Hash::make($validated['password'])]);
        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        return redirect()->route('login')->with('status', 'Dein Passwort wurde erfolgreich zurückgesetzt. Du kannst dich jetzt anmelden.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('forum.index');
    }
}
