<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Board;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserGroup;
use App\Permissions\GroupPermissionSync;
use App\Permissions\PermissionRegistry;
use App\Permissions\PermissionResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AcpGroupController extends Controller
{
    public function index(): View
    {
        $groups = UserGroup::query()->withCount('users')->orderBy('sort_order')->get();

        return view('acp.groups.index', compact('groups'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:64'],
            'singular_title' => ['nullable', 'string', 'max:64'],
            'badge_color' => ['nullable', 'string', 'max:32'],
            'badge_color_dark' => ['nullable', 'string', 'max:32'],
            'sort_order' => ['nullable', 'integer'],
            'preset' => ['nullable', 'in:member,moderator,guest,neutral'],
        ]);

        $group = UserGroup::create([
            'title' => $validated['title'],
            'singular_title' => ($validated['singular_title'] ?? null) ?: null,
            'badge_color' => ($validated['badge_color'] ?? null) ?: '#0069a8',
            'badge_color_dark' => ($validated['badge_color_dark'] ?? null) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 10),
            'is_team' => $request->boolean('is_team'),
            'can_view_board' => false,
            'can_start_thread' => false,
            'can_reply' => false,
            'can_edit_own_posts' => false,
            'can_delete_own_posts' => false,
            'can_upload_attachments' => false,
            'can_use_pm' => false,
            'can_vote_polls' => false,
            'can_moderate' => false,
            'can_access_acp' => false,
        ]);

        $preset = (string) ($validated['preset'] ?? 'neutral');
        $presetPerms = GroupPermissionSync::presetPermissions($preset);
        $fullMap = [];
        foreach (array_keys(PermissionRegistry::all()) as $k) {
            $fullMap[$k] = $presetPerms[$k] ?? 'unset';
        }
        GroupPermissionSync::syncGroup($group, $fullMap);

        AuditLog::record('admin', 'group.create', 'Benutzergruppe „'.$group->title.'“ angelegt (Vorlage: '.$preset.').', $group);

        return redirect()->route('acp.groups.edit', $group)->with('status', 'Benutzergruppe „'.$group->title.'“ wurde angelegt. Du kannst jetzt alle Einzelrechte feinjustieren.');
    }

    public function edit(UserGroup $group): View
    {
        $sections = PermissionRegistry::sections();
        $allPermissions = PermissionRegistry::all();
        $limits = PermissionRegistry::limits();
        $featureFlags = Setting::featureFlags();

        $savedPermissions = DB::table('group_permissions')
            ->where('user_group_id', $group->id)
            ->pluck('value', 'permission_key')
            ->all();

        $savedLimits = DB::table('group_limits')
            ->where('user_group_id', $group->id)
            ->pluck('value', 'limit_key')
            ->all();

        return view('acp.groups.edit', compact(
            'group',
            'sections',
            'allPermissions',
            'limits',
            'featureFlags',
            'savedPermissions',
            'savedLimits'
        ));
    }

    public function update(Request $request, UserGroup $group): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:64'],
            'singular_title' => ['nullable', 'string', 'max:64'],
            'badge_color' => ['nullable', 'string', 'max:32'],
            'badge_color_dark' => ['nullable', 'string', 'max:32'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $group->update([
            'title' => $validated['title'],
            'singular_title' => ($validated['singular_title'] ?? null) ?: null,
            'badge_color' => ($validated['badge_color'] ?? null) ?: '#000000',
            'badge_color_dark' => ($validated['badge_color_dark'] ?? null) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_team' => $request->boolean('is_team'),
        ]);

        $incomingPerms = (array) $request->input('permissions', []);
        $incomingLimits = (array) $request->input('limits', []);

        // Prevent non-owner delegated admins from escalating permissions they do not possess themselves
        $actor = $request->user();
        if ($actor !== null && ! $actor->is_admin) {
            foreach ($incomingPerms as $pKey => $pVal) {
                if ($pVal === 'allow' && ! $actor->canPermission((string) $pKey)) {
                    unset($incomingPerms[$pKey]);
                }
            }
        }

        $diff = GroupPermissionSync::syncGroup($group, $incomingPerms, $incomingLimits);

        $summaryParts = [];
        if ($diff['changed_permissions'] !== []) {
            $summaryParts[] = count($diff['changed_permissions']).' Rechte geändert ('.implode(', ', array_slice($diff['changed_permissions'], 0, 6)).(count($diff['changed_permissions']) > 6 ? ' …' : '').')';
        }
        if ($diff['changed_limits'] !== []) {
            $summaryParts[] = count($diff['changed_limits']).' Grenzwerte geändert';
        }
        $detail = $summaryParts !== [] ? ' – '.implode('; ', $summaryParts) : '';

        AuditLog::record('admin', 'group.update', 'Benutzergruppe „'.$group->title.'“ aktualisiert'.$detail.'.', $group);

        return redirect()->route('acp.groups.edit', $group)->with('status', 'Benutzergruppe „'.$group->title.'“ wurde gespeichert.');
    }

    public function destroy(UserGroup $group): RedirectResponse
    {
        if ($group->users()->exists()) {
            return back()->withErrors(['group' => 'Diese Gruppe enthält noch Benutzer. Bitte weise sie zuerst einer anderen Gruppe zu.']);
        }

        $title = $group->title;
        $group->delete();
        AuditLog::record('admin', 'group.delete', 'Benutzergruppe „'.$title.'“ gelöscht.');

        return redirect()->route('acp.groups.index')->with('status', 'Benutzergruppe wurde gelöscht.');
    }

    public function boardPermissions(Request $request, Board $board): View
    {
        $groups = UserGroup::query()->orderBy('sort_order')->get();
        $selectedGroupId = (int) $request->query('group_id', $groups->first()?->id ?? 0);
        $selectedGroup = $groups->firstWhere('id', $selectedGroupId) ?? $groups->first();

        $boardPerms = PermissionRegistry::boardScoped();
        $featureFlags = Setting::featureFlags();
        $localOverrides = [];
        $inheritedInfo = [];

        if ($selectedGroup !== null) {
            $localOverrides = DB::table('board_permission_overrides')
                ->where('board_id', $board->id)
                ->where('user_group_id', $selectedGroup->id)
                ->pluck('value', 'permission_key')
                ->all();

            foreach (array_keys($boardPerms) as $pKey) {
                $inheritedInfo[$pKey] = PermissionResolver::describeInheritedForBoardGroup($board, $selectedGroup, $pKey);
            }
        }

        return view('acp.boards.permissions', compact(
            'board',
            'groups',
            'selectedGroup',
            'boardPerms',
            'featureFlags',
            'localOverrides',
            'inheritedInfo'
        ));
    }

    public function updateBoardPermissions(Request $request, Board $board): RedirectResponse
    {
        $validated = $request->validate([
            'user_group_id' => ['required', 'integer', 'exists:user_groups,id'],
            'overrides' => ['nullable', 'array'],
        ]);

        $group = UserGroup::query()->findOrFail($validated['user_group_id']);
        GroupPermissionSync::syncBoardGroupOverrides($board, $group, (array) ($validated['overrides'] ?? []));

        AuditLog::record('admin', 'board.permissions', 'Lokale Forenrechte für „'.$board->title.'“ / Gruppe „'.$group->title.'“ aktualisiert.', $board);

        return redirect()
            ->route('acp.boards.permissions', ['board' => $board, 'group_id' => $group->id])
            ->with('status', 'Lokale Forenrechte für Gruppe „'.$group->title.'“ wurden gespeichert.');
    }

    public function resetBoardPermissions(Request $request, Board $board): RedirectResponse
    {
        $validated = $request->validate([
            'user_group_id' => ['required', 'integer', 'exists:user_groups,id'],
        ]);

        $group = UserGroup::query()->findOrFail($validated['user_group_id']);
        $empty = [];
        foreach (array_keys(PermissionRegistry::boardScoped()) as $k) {
            $empty[$k] = 'inherit';
        }
        GroupPermissionSync::syncBoardGroupOverrides($board, $group, $empty);

        AuditLog::record('admin', 'board.permissions.reset', 'Alle lokalen Forenrechte für „'.$board->title.'“ / Gruppe „'.$group->title.'“ zurückgesetzt.', $board);

        return redirect()
            ->route('acp.boards.permissions', ['board' => $board, 'group_id' => $group->id])
            ->with('status', 'Alle lokalen Überschreibungen für Gruppe „'.$group->title.'“ wurden zurückgesetzt (alles auf Vererben).');
    }

    public function effectivePermissions(Request $request): View
    {
        $users = User::query()->with('group')->orderBy('name')->get(['id', 'name', 'user_group_id', 'is_admin', 'is_banned']);
        $boards = Board::query()->orderBy('sort_order')->get(['id', 'parent_id', 'title', 'is_category']);

        $selectedUserId = (int) $request->query('user_id', $users->first()?->id ?? 0);
        $selectedUser = $users->firstWhere('id', $selectedUserId) ?? $users->first();

        $selectedBoardId = $request->query('board_id') ? (int) $request->query('board_id') : null;
        $selectedBoard = $selectedBoardId ? $boards->firstWhere('id', $selectedBoardId) : null;

        $statusFilter = (string) $request->query('status', 'all');
        if (! in_array($statusFilter, ['all', 'allowed', 'denied', 'module_off'], true)) {
            $statusFilter = 'all';
        }

        $sections = PermissionRegistry::sections();
        $allPermissions = PermissionRegistry::all();
        $decisions = [];
        $effectiveLimits = [];
        $userGroups = collect();

        if ($selectedUser !== null) {
            $userGroups = PermissionResolver::resolveUserGroups($selectedUser);
            foreach ($allPermissions as $key => $meta) {
                $decision = PermissionResolver::explain($selectedUser, $key, $selectedBoard);
                if ($statusFilter === 'allowed' && ! $decision->allowed) {
                    continue;
                }
                if ($statusFilter === 'denied' && ($decision->allowed || $decision->moduleDisabled)) {
                    continue;
                }
                if ($statusFilter === 'module_off' && ! $decision->moduleDisabled) {
                    continue;
                }
                $decisions[$meta['section']][$key] = [
                    'meta' => $meta,
                    'decision' => $decision,
                ];
            }

            foreach (PermissionRegistry::limits() as $lKey => $lSpec) {
                $effectiveLimits[$lKey] = [
                    'spec' => $lSpec,
                    'resolved' => PermissionResolver::resolveLimit($selectedUser, $lKey),
                ];
            }
        }

        return view('acp.permissions.effective', compact(
            'users',
            'boards',
            'selectedUser',
            'selectedBoard',
            'statusFilter',
            'sections',
            'decisions',
            'effectiveLimits',
            'userGroups'
        ));
    }
}
