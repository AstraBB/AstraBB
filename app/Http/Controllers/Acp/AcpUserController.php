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
        $query = User::query()->with('group');

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            });
        }

        $users = $query->orderBy('id')->paginate(25)->withQueryString();
        $groups = UserGroup::query()->orderBy('sort_order')->get();

        return view('acp.users.index', compact('users', 'groups', 'q'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:32', 'unique:users,name'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'user_group_id' => ['nullable', 'integer', 'exists:user_groups,id'],
            'is_admin' => ['nullable', 'boolean'],
        ]);

        $created = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'user_group_id' => ($validated['user_group_id'] ?? null) ?: null,
            'is_admin' => $request->boolean('is_admin'),
            'rank_title' => 'Neuling',
            'rank_stars' => 1,
        ]);

        AuditLog::record('admin', 'user.create', 'Benutzer „'.$created->name.'“ im ACP angelegt.', $created);

        return redirect()->route('acp.users.index')->with('status', 'Benutzer "'.$validated['name'].'" wurde angelegt.');
    }

    public function edit(User $user): View
    {
        $groups = UserGroup::query()->orderBy('sort_order')->get();

        return view('acp.users.edit', compact('user', 'groups'));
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

        $updates = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'user_group_id' => ($validated['user_group_id'] ?? null) ?: null,
            'custom_title' => ($validated['custom_title'] ?? null) ?: null,
            'rank_stars' => (int) ($validated['rank_stars'] ?? 1),
            'location' => ($validated['location'] ?? null) ?: null,
            'signature' => ($validated['signature'] ?? null) ?: null,
            'is_admin' => $request->boolean('is_admin'),
            'is_banned' => $user->id === Auth::id() ? false : $request->boolean('is_banned'),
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
