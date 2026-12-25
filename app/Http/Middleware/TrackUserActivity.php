<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Models\User;
use App\Support\InstallerState;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('install*') || (! app()->runningUnitTests() && ! InstallerState::isInstalled())) {
            return $next($request);
        }

        $user = Auth::user();

        if ($user !== null) {
            if ($user->is_banned && ! $request->routeIs('logout')) {
                $reason = $user->ban_reason ?: 'Dein Benutzerkonto wurde gesperrt.';
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['name' => 'Zugang gesperrt: '.$reason]);
            }

            if ($user->last_activity_at === null || $user->last_activity_at->lt(now()->subMinutes(15))) {
                $user->last_visit_at = $user->last_activity_at ?? now();
            }

            $user->last_activity_at = now();
            $user->last_location = $this->resolveLocation($request);
            $user->saveQuietly();
        }

        if (app()->isLocal() && ! app()->runningUnitTests()) {
            $this->simulateLocalOnlinePresence($user?->id);
        }

        if (Setting::getValue('board_offline', '0') === '1') {
            $allowed = $request->is('acp*', 'login', 'logout', 'forgot-password', 'reset-password*')
                || $request->routeIs('login', 'login.*', 'logout', 'password.*');
            $canBypass = $user !== null && ($user->canAccessAcp() || $user->canPermission('general.bypass_maintenance'));
            if (! $allowed && ! $canBypass) {
                return response()->view('forum.offline', [
                    'message' => Setting::getValue('board_offline_message', 'Das Forum befindet sich derzeit im Wartungsmodus.'),
                ], 503);
            }
        }

        return $next($request);
    }

    protected function resolveLocation(Request $request): string
    {
        return match (true) {
            $request->is('acp*') => 'Im Admin Control Panel (ACP)',
            $request->routeIs('portal') => 'Auf dem Portal',
            $request->routeIs('calendar.*') => 'Im Kalender',
            $request->routeIs('stats') => 'Betrachtet die Statistik',
            $request->routeIs('forum.index') => 'In der Foren-Übersicht',
            $request->routeIs('forum.board') => 'Betrachtet ein Forum',
            $request->routeIs('forum.thread') => 'Liest ein Thema',
            $request->routeIs('pm.*') => 'In der PN-Box',
            $request->routeIs('ucp.*') => 'Im Benutzer-Kontrollzentrum (Profil)',
            $request->routeIs('members.*') => 'In der Mitgliederliste',
            $request->routeIs('team') => 'Betrachtet die Team-Seite',
            $request->routeIs('search.*') => 'Nutzt die Suchfunktion',
            $request->routeIs('online') => 'Schaut, wer online ist',
            $request->routeIs('faq') => 'Liest die F.A.Q.',
            $request->routeIs('rules') => 'Liest die Forenregeln',
            default => 'Im Forum unterwegs',
        };
    }

    protected function simulateLocalOnlinePresence(?int $excludeUserId): void
    {
        if (Cache::has('obb_local_sim_online')) {
            return;
        }

        Cache::put('obb_local_sim_online', true, now()->addMinutes(2));

        $candidates = User::query()
            ->where('is_banned', false)
            ->when($excludeUserId !== null, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->get(['id', 'last_activity_at', 'last_location']);

        if ($candidates->isEmpty()) {
            return;
        }

        $targetCount = min($candidates->count(), random_int(11, 14));
        $locations = [
            'In der Foren-Übersicht',
            'Liest ein Thema',
            'Betrachtet ein Forum',
            'Auf dem Portal',
            'In der Mitgliederliste',
            'Betrachtet die Team-Seite',
            'In der PN-Box',
            'Nutzt die Suchfunktion',
            'Schaut, wer online ist',
            'Im Kalender',
        ];

        $selected = $candidates->shuffle()->take($targetCount);
        foreach ($selected as $idx => $member) {
            User::query()
                ->where('id', $member->id)
                ->update([
                    'last_activity_at' => now()->subMinutes(($idx % 10) + 1),
                    'last_location' => $locations[array_rand($locations)],
                ]);
        }
    }
}
