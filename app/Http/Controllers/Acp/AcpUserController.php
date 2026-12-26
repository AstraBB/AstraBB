<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AcpUserController extends Controller
{
    public function index(Request $request): View
    {
        $q = $request->string('q')->trim()->toString();
        $groupId = $request->integer('group_id') ?: null;
        $status = $request->string('status', 'all')->toString();
        $sort = $request->string('sort', 'id')->toString();
        $dir = $request->string('dir', 'asc')->toString() === 'desc' ? 'desc' : 'asc';

        $query = User::query()->with('group');

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            });
        }

        if ($groupId !== null) {
            $query->where('user_group_id', $groupId);
        }

        if ($status === 'banned') {
            $query->where('is_banned', true);
        } elseif ($status === 'unapproved') {
            $query->where('is_approved', false);
        } elseif ($status === 'active') {
            $query->where('is_banned', false)->where('is_approved', true);
        }

        match ($sort) {
            'name' => $query->orderBy('name', $dir),
            'posts' => $query->orderBy('posts_count', $dir),
            'created' => $query->orderBy('created_at', $dir),
            'activity' => $query->orderBy('last_activity_at', $dir),
            default => $query->orderBy('id', $dir),
        };

        $users = $query->paginate(25)->withQueryString();
        $groups = UserGroup::query()->orderBy('sort_order')->get();

        return view('acp.users.index', compact('users', 'groups', 'q', 'groupId', 'status', 'sort', 'dir'));
    }

    public function create(): View
    {
        $groups = UserGroup::query()->orderBy('sort_order')->get();
        $defaultSafeGroup = $this->resolveDefaultSafeGroup($groups);
        $canAssignPrivileged = (bool) Auth::user()?->is_admin;

        return view('acp.users.create', compact('groups', 'defaultSafeGroup', 'canAssignPrivileged'));
    }

    /**
     * Resolve the default unprivileged registered-member group.
     * NEVER returns an ACP, moderation, team, or banned/non-viewing group.
     *
     * @param  \Illuminate\Support\Collection<int, UserGroup>  $groups
     */
    private function resolveDefaultSafeGroup(\Illuminate\Support\Collection $groups): ?UserGroup
    {
        return $groups->first(fn (UserGroup $g): bool => ! $g->can_access_acp
            && ! $g->can_moderate
            && ! $g->is_team
            && (bool) $g->can_view_board
        );
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,ban,unban,assign_group'],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'target_group_id' => ['nullable', 'integer', 'exists:user_groups,id'],
        ]);

        $actor = Auth::user();
        $targets = User::query()->whereIn('id', $validated['user_ids'])->get();
        $affected = 0;
        $skippedProtected = 0;

        foreach ($targets as $target) {
            $isProtected = $target->id === $actor->id || $this->isLastActiveAdmin($target);

            if ($validated['action'] === 'approve') {
                $target->update(['is_approved' => true]);
                $affected++;
            } elseif ($validated['action'] === 'ban') {
                if ($isProtected) {
                    $skippedProtected++;
                    continue;
                }
                $target->update(['is_banned' => true]);
                $affected++;
            } elseif ($validated['action'] === 'unban') {
                $target->update(['is_banned' => false, 'ban_reason' => null]);
                $affected++;
            } elseif ($validated['action'] === 'assign_group' && ! empty($validated['target_group_id'])) {
                if ($isProtected && ! $target->is_admin) {
                    $skippedProtected++;
                    continue;
                }
                $target->update(['user_group_id' => (int) $validated['target_group_id']]);
                $affected++;
            }
        }

        AuditLog::record('admin', 'user.bulk.'.$validated['action'], 'Sammelaktion „'.$validated['action'].'“ auf '.$affected.' Benutzer angewendet'.($skippedProtected > 0 ? ' ('.$skippedProtected.' geschützte Konten übersprungen)' : '').'.');

        $msg = 'Sammelaktion auf '.$affected.' Benutzer angewendet.';
        if ($skippedProtected > 0) {
            $msg .= ' '.$skippedProtected.' geschützte Admin-/Eigenkonten wurden übersprungen.';
        }

        return back()->with('status', $msg);
    }

    private function isLastActiveAdmin(User $user): bool
    {
        if (! $user->is_admin) {
            return false;
        }

        return User::query()
            ->where('is_admin', true)
            ->where('is_banned', false)
            ->where('id', '!=', $user->id)
            ->doesntExist();
    }

    public function store(Request $request): RedirectResponse
    {
        $groups = UserGroup::query()->orderBy('sort_order')->get();
        $defaultSafeGroup = $this->resolveDefaultSafeGroup($groups);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:32', 'unique:users,name'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'user_group_id' => [$defaultSafeGroup ? 'nullable' : 'required', 'integer', 'exists:user_groups,id'],
            'is_admin' => ['nullable', 'boolean'],
        ]);

        $actor = Auth::user();
        $wantsAdmin = $request->boolean('is_admin');

        $targetGroupId = ! empty($validated['user_group_id'])
            ? (int) $validated['user_group_id']
            : $defaultSafeGroup?->id;

        if ($targetGroupId === null) {
            return back()->withInput()->withErrors([
                'user_group_id' => 'Bitte wähle eine gültige Benutzergruppe aus.',
            ]);
        }

        $targetGroup = $groups->firstWhere('id', $targetGroupId);
        if ($targetGroup === null) {
            return back()->withInput()->withErrors([
                'user_group_id' => 'Die gewählte Benutzergruppe existiert nicht.',
            ]);
        }

        // Prevent privilege escalation: only Super-Admins may grant Super-Admin flag or ACP-access groups
        if (($wantsAdmin || $targetGroup->can_access_acp) && ! $actor?->is_admin) {
            abort(403, 'Nur Super-Administratoren dürfen Administrator-Rechte oder ACP-Gruppen vergeben.');
        }

        $created = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'user_group_id' => $targetGroup->id,
            'is_admin' => $wantsAdmin,
            'rank_title' => 'Neuling',
            'rank_stars' => 1,
        ]);

        AuditLog::record('admin', 'user.create', 'Benutzer „'.$created->name.'“ im ACP angelegt (Gruppe: '.$targetGroup->title.($wantsAdmin ? ', Super-Admin' : '').').', $created);

        return redirect()->route('acp.users.index')->with('status', 'Benutzer „'.$validated['name'].'“ wurde angelegt.');
    }

    public function edit(User $user): View
    {
        $groups = UserGroup::query()->orderBy('sort_order')->get();
        $activeSessions = \Illuminate\Support\Facades\Schema::hasTable('sessions')
            ? \Illuminate\Support\Facades\DB::table('sessions')
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            : collect();

        return view('acp.users.edit', compact('user', 'groups', 'activeSessions'));
    }

    public function revokeSession(User $user, string $sessionId): RedirectResponse
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            \Illuminate\Support\Facades\DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', $sessionId)
                ->delete();
        }

        AuditLog::record('admin', 'user.session.revoke', 'Einzelne Sitzung für Benutzer „'.$user->name.'“ widerrufen.', $user);

        return back()->with('status', 'Sitzung wurde widerrufen.');
    }

    public function revokeAllSessions(Request $request, User $user): RedirectResponse
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            $query = \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id);
            if ($user->id === Auth::id()) {
                $query->where('id', '!=', $request->session()->getId());
            }
            $query->delete();
        }

        AuditLog::record('admin', 'user.sessions.revoke_all', 'Aktive Sitzungen für Benutzer „'.$user->name.'“ widerrufen.', $user);

        return back()->with('status', 'Aktive Sitzungen wurden widerrufen.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:32', 'unique:users,name,'.$user->id],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'user_group_id' => ['nullable', 'integer', 'exists:user_groups,id'],
            'custom_title' => ['nullable', 'string', 'max:64'],
            'rank_stars' => ['nullable', 'integer', 'min:1', 'max:10'],
            'location' => ['nullable', 'string', 'max:100'],
            'signature' => ['nullable', 'string', 'max:1500'],
            'is_admin' => ['nullable', 'boolean'],
            'is_banned' => ['nullable', 'boolean'],
            'ban_reason' => ['nullable', 'string', 'max:255'],
            'new_password' => ['nullable', 'string', 'min:6'],
        ]);

        $wantsAdmin = $request->boolean('is_admin');
        if (! $wantsAdmin && $this->isLastActiveAdmin($user)) {
            return back()->withErrors(['is_admin' => 'Dem letzten aktiven Administrator können die Administratorrechte nicht entzogen werden.']);
        }

        $updates = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'user_group_id' => ($validated['user_group_id'] ?? null) ?: null,
            'custom_title' => ($validated['custom_title'] ?? null) ?: null,
            'rank_stars' => (int) ($validated['rank_stars'] ?? 1),
            'location' => ($validated['location'] ?? null) ?: null,
            'signature' => ($validated['signature'] ?? null) ?: null,
            'is_admin' => $wantsAdmin,
            'is_banned' => ($user->id === Auth::id() || $this->isLastActiveAdmin($user)) ? false : $request->boolean('is_banned'),
            'is_approved' => $user->id === Auth::id() ? true : $request->boolean('is_approved', true),
            'ban_reason' => ($validated['ban_reason'] ?? null) ?: null,
        ];

        if (! empty($validated['new_password'])) {
            $updates['password'] = Hash::make($validated['new_password']);
        }

        $wasBanned = $user->is_banned;
        $user->update($updates);

        if (! $wasBanned && $user->is_banned) {
            AuditLog::record('moderation', 'user.ban', 'Benutzer „'.$user->name.'“ gesperrt'.($user->ban_reason ? ': '.$user->ban_reason : '.'), $user);
        } elseif ($wasBanned && ! $user->is_banned) {
            AuditLog::record('moderation', 'user.unban', 'Sperre für Benutzer „'.$user->name.'“ aufgehoben.', $user);
        } else {
            AuditLog::record('admin', 'user.update', 'Benutzerkonto „'.$user->name.'“ aktualisiert.', $user);
        }

        return redirect()->route('acp.users.index')->with('status', 'Benutzer "'.$user->name.'" wurde aktualisiert.');
    }

    public function approve(User $user): RedirectResponse
    {
        $user->update(['is_approved' => true]);
        AuditLog::record('admin', 'user.approve', 'Benutzer „'.$user->name.'“ freigeschaltet.', $user);

        return back()->with('status', 'Benutzer "'.$user->name.'" wurde freigeschaltet.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->withErrors(['user' => 'Du kannst dein eigenes Admin-Konto nicht löschen.']);
        }

        $name = $user->name;
        $user->delete();
        AuditLog::record('admin', 'user.delete', 'Benutzerkonto „'.$name.'“ gelöscht.');

        return redirect()->route('acp.users.index')->with('status', 'Benutzer "'.$name.'" wurde gelöscht.');
    }
}
