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

    public function duplicate(UserGroup $group): RedirectResponse
    {
        $copy = DB::transaction(function () use ($group): UserGroup {
            $clone = UserGroup::create([
                'title' => $group->title.' (Kopie)',
                'singular_title' => $group->singular_title,
                'badge_color' => $group->badge_color,
                'badge_color_dark' => $group->badge_color_dark,
                'sort_order' => ((int) $group->sort_order) + 1,
                'is_team' => $group->is_team,
                'can_view_board' => $group->can_view_board,
                'can_start_thread' => $group->can_start_thread,
                'can_reply' => $group->can_reply,
                'can_edit_own_posts' => $group->can_edit_own_posts,
                'can_delete_own_posts' => $group->can_delete_own_posts,
                'can_upload_attachments' => $group->can_upload_attachments,
                'can_use_pm' => $group->can_use_pm,
                'can_vote_polls' => $group->can_vote_polls,
                'can_moderate' => $group->can_moderate,
                'can_access_acp' => $group->can_access_acp,
            ]);

            $savedPermissions = DB::table('group_permissions')
                ->where('user_group_id', $group->id)
                ->pluck('value', 'permission_key')
                ->all();
            $savedLimits = DB::table('group_limits')
                ->where('user_group_id', $group->id)
                ->pluck('value', 'limit_key')
                ->all();

            GroupPermissionSync::syncGroup($clone, $savedPermissions, $savedLimits);

            return $clone;
        });

        AuditLog::record('admin', 'group.duplicate', 'Benutzergruppe „'.$group->title.'“ als „'.$copy->title.'“ dupliziert.', $copy);

        return redirect()->route('acp.groups.edit', $copy)->with('status', 'Benutzergruppe wurde als „'.$copy->title.'“ dupliziert.');
    }

    public function compare(Request $request): View
    {
        $groups = UserGroup::query()->orderBy('sort_order')->get();
        $groupA = $groups->firstWhere('id', $request->integer('group_a')) ?? $groups->first();
        $groupB = $groups->firstWhere('id', $request->integer('group_b')) ?? $groups->skip(1)->first() ?? $groupA;

        $permsA = $groupA ? DB::table('group_permissions')->where('user_group_id', $groupA->id)->pluck('value', 'permission_key')->all() : [];
        $permsB = $groupB ? DB::table('group_permissions')->where('user_group_id', $groupB->id)->pluck('value', 'permission_key')->all() : [];

        $rows = [];
        foreach (PermissionRegistry::all() as $key => $meta) {
            $valA = $permsA[$key] ?? 'unset';
            $valB = $permsB[$key] ?? 'unset';
            $rows[] = [
                'key' => $key,
                'meta' => $meta,
                'a' => $valA,
                'b' => $valB,
                'diff' => $valA !== $valB,
            ];
        }

        return view('acp.groups.compare', compact('groups', 'groupA', 'groupB', 'rows'));
    }

    public function effectivePermissions(Request $request): View
    {
        $users = User::query()->with('group')->orderBy('name')->get(['id', 'name', 'user_group_id', 'is_admin', 'is_banned']);
        $allGroups = UserGroup::query()->orderBy('sort_order')->get();
        $boards = Board::flatHierarchy(['id', 'parent_id', 'title', 'is_category', 'sort_order']);

        $simulateGuest = $request->query('simulate') === 'guest' || $request->query('mode') === 'guest';
        $simulateGroupId = ! $simulateGuest && $request->query('simulate_group_id') !== null && $request->query('simulate_group_id') !== ''
            ? (int) $request->query('simulate_group_id')
            : null;

        $simulatedGroup = $simulateGroupId ? $allGroups->firstWhere('id', $simulateGroupId) : null;
        $isSimulation = $simulateGuest || $simulatedGroup !== null;
        $diagnosisMode = $simulateGuest ? 'guest' : ($simulatedGroup !== null ? 'group' : 'user');

        $selectedUser = null;
        if ($simulateGuest) {
            // Guest simulation: NEVER fall back to any user/admin!
            $selectedUser = null;
        } elseif ($simulatedGroup !== null) {
            if ($simulatedGroup->is_guest) {
                $simulateGuest = true;
                $diagnosisMode = 'guest';
                $selectedUser = null;
            } else {
                $synthetic = new User([
                    'name' => 'Simulation: '.$simulatedGroup->title,
                    'user_group_id' => $simulatedGroup->id,
                    'is_admin' => false,
                    'is_banned' => false,
                ]);
                $synthetic->setRelation('group', $simulatedGroup);
                $selectedUser = $synthetic;
            }
        } else {
            $requestedUserId = $request->query('user_id');
            if ($requestedUserId !== null && $requestedUserId !== '') {
                $selectedUser = $users->firstWhere('id', (int) $requestedUserId);
            } else {
                $selectedUser = $users->first();
            }
        }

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

        if ($selectedUser !== null || $simulateGuest) {
            $userGroups = $simulateGuest
                ? PermissionResolver::resolveUserGroups(null)
                : ($simulatedGroup !== null ? collect([$simulatedGroup]) : PermissionResolver::resolveUserGroups($selectedUser));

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
            'allGroups',
            'boards',
            'selectedUser',
            'simulatedGroup',
            'simulateGuest',
            'isSimulation',
            'selectedBoard',
            'statusFilter',
            'sections',
            'decisions',
            'effectiveLimits',
            'userGroups'
        ));
    }
}
