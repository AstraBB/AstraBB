<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserWarning;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AcpWarningController extends Controller
{
    public function index(Request $request): View
    {
        $warningsEnabled = Setting::featureEnabled('feature_warnings');
        $muteThreshold = (int) Setting::getValue('warning_mute_points', 5);
        $banThreshold = (int) Setting::getValue('warning_ban_points', 10);
        $filter = $request->string('status', 'all')->toString();

        $query = UserWarning::query()
            ->with(['user.group', 'issuer', 'revoker', 'post.thread'])
            ->latest('id');

        if ($filter === 'active') {
            $query->active();
        } elseif ($filter === 'revoked') {
            $query->whereNotNull('revoked_at');
        }

        $warnings = $query->paginate(25)->withQueryString();
        $users = User::query()->where('is_admin', false)->orderBy('name')->get(['id', 'name']);

        // Summary of users who have at least one warning (for 1-click "Delete all warnings of user")
        $warnedUserIds = UserWarning::query()->distinct()->pluck('user_id');
        $warnedUsers = $warnedUserIds->isNotEmpty()
            ? User::query()
                ->with('group')
                ->whereIn('id', $warnedUserIds)
                ->withCount('warnings')
                ->orderBy('name')
                ->get()
                ->map(function (User $u): array {
                    return [
                        'user' => $u,
                        'total_count' => $u->warnings_count,
                        'active_points' => $u->activeWarningPoints(),
                    ];
                })
                ->sortByDesc('active_points')
                ->values()
            : collect();

        return view('acp.warnings', compact(
            'warnings',
            'users',
            'warnedUsers',
            'warningsEnabled',
            'muteThreshold',
            'banThreshold',
            'filter'
        ));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'warning_mute_points' => ['required', 'integer', 'min:0', 'max:100'],
            'warning_ban_points' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        Setting::setValue('warning_mute_points', (string) $validated['warning_mute_points'], 'security', 'Schreibsperre ab aktiven Verwarnungspunkten (0 = deaktiviert)', 'integer');
        Setting::setValue('warning_ban_points', (string) $validated['warning_ban_points'], 'security', 'Automatische Konto-Sperre ab aktiven Verwarnungspunkten (0 = deaktiviert)', 'integer');

        AuditLog::record(
            'admin',
            'warnings.settings',
            'Verwarnungs-Schwellenwerte angepasst (Schreibsperre ab '.$validated['warning_mute_points'].' Pkt., Konto-Sperre ab '.$validated['warning_ban_points'].' Pkt.).'
        );

        return back()->with('status', 'Verwarnungs-Regeln wurden gespeichert.');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! Setting::featureEnabled('feature_warnings')) {
            return back()->withErrors(['warnings' => 'Das Verwarnungs-System ist aktuell in den Modul-Einstellungen deaktiviert.']);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'points' => ['required', 'integer', 'min:1', 'max:10'],
            'expires_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        $target = User::query()->findOrFail($validated['user_id']);
        if ($target->is_admin) {
            return back()->withErrors(['user_id' => 'Super-Administratoren können nicht verwarnt werden.']);
        }

        $days = (int) ($validated['expires_days'] ?? 30);
        $expiresAt = $days > 0 ? now()->addDays($days) : null;

        $warning = UserWarning::create([
            'user_id' => $target->id,
            'issued_by_user_id' => Auth::id(),
            'reason' => $validated['reason'],
            'notes' => ($validated['notes'] ?? null) ?: null,
            'points' => (int) $validated['points'],
            'expires_at' => $expiresAt,
        ]);

        $autoBanned = static::applyThresholdConsequences($target);

        UserNotification::notifyUser(
            $target,
            'warning',
            'Du hast eine Verwarnung erhalten ('.$warning->points.' '.($warning->points === 1 ? 'Punkt' : 'Punkte').')',
            $warning->reason,
            route('members.show', $target, false),
            Auth::user()
        );

        AuditLog::record(
            'moderation',
            'warning.issue',
            'Verwarnung ('.$warning->points.' Pkt.) an '.$target->name.' erteilt: '.$warning->reason.($autoBanned ? ' [Auto-Sperre ausgelöst]' : ''),
            $warning
        );

        $msg = 'Verwarnung für '.$target->name.' ('.$warning->points.' Punkte) wurde erteilt.';
        if ($autoBanned) {
            $msg .= ' Das Punkte-Limit wurde erreicht — das Konto wurde automatisch gesperrt.';
        }

        return back()->with('status', $msg);
    }

    public function revoke(UserWarning $warning): RedirectResponse
    {
        if ($warning->revoked_at === null) {
            $warning->update([
                'revoked_at' => now(),
                'revoked_by_user_id' => Auth::id(),
            ]);

            AuditLog::record(
                'moderation',
                'warning.revoke',
                'Verwarnung #'.$warning->id.' von '.($warning->user?->name ?? 'Benutzer').' zurückgenommen.',
                $warning
            );
        }

        return back()->with('status', 'Verwarnung #'.$warning->id.' wurde zurückgenommen.');
    }

    public function destroyUserWarnings(User $user): RedirectResponse
    {
        $count = $user->warnings()->count();
        if ($count > 0) {
            $user->warnings()->delete();

            AuditLog::record(
                'moderation',
                'warning.clear_user',
                'Alle '.$count.' Verwarnungen von '.$user->name.' wurden vollständig gelöscht.',
                $user
            );
        }

        return back()->with('status', 'Alle '.$count.' Verwarnungen von '.$user->name.' wurden gelöscht.');
    }

    public static function applyThresholdConsequences(User $target): bool
    {
        if ($target->is_admin || $target->canModerate() || $target->is_banned) {
            return false;
        }

        $banThreshold = (int) Setting::getValue('warning_ban_points', 10);
        if ($banThreshold > 0 && $target->activeWarningPoints() >= $banThreshold) {
            $target->update([
                'is_banned' => true,
                'ban_reason' => 'Automatische Sperre: Limit von '.$banThreshold.' Verwarnungspunkten erreicht.',
            ]);

            return true;
        }

        return false;
    }
}
