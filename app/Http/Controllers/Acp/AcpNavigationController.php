<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Board;
use App\Models\CustomPage;
use App\Models\NavigationItem;
use App\Models\Setting;
use App\Models\UserGroup;
use App\Support\BoardIcons;
use App\Support\CmsHtmlSanitizer;
use App\Support\NavigationManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcpNavigationController extends Controller
{
    public function index(Request $request): View
    {
        NavigationManager::ensureDefaultNavigation();

        $location = (string) $request->query('location', NavigationItem::LOCATION_MAIN);
        if (! in_array($location, [NavigationItem::LOCATION_MAIN, NavigationItem::LOCATION_FOOTER, NavigationItem::LOCATION_USER], true)) {
            $location = NavigationItem::LOCATION_MAIN;
        }

        $items = NavigationItem::query()
            ->where('location', $location)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $dropdowns = NavigationItem::query()
            ->where('location', $location)
            ->where('type', NavigationItem::TYPE_DROPDOWN)
            ->orderBy('sort_order')
            ->get();

        $systemTargets = NavigationManager::systemTargets();
        $cmsPages = CustomPage::query()->orderBy('title')->get(['id', 'slug', 'title', 'status']);
        $boards = Board::query()->where('is_category', false)->orderBy('title')->get(['id', 'title']);
        $categories = Board::query()->where('is_category', true)->orderBy('sort_order')->get(['id', 'title']);
        $groups = UserGroup::query()->orderBy('sort_order')->get(['id', 'title']);
        $iconList = array_keys(BoardIcons::catalog());

        $features = [
            'portal' => Setting::featureEnabled('feature_portal'),
            'calendar' => Setting::featureEnabled('feature_calendar'),
            'stats' => Setting::featureEnabled('feature_stats'),
            'pm' => Setting::featureEnabled('feature_pm'),
            'members_list' => Setting::featureEnabled('feature_members_list'),
            'team_page' => Setting::featureEnabled('feature_team_page'),
            'online_list' => Setting::featureEnabled('feature_online_list'),
        ];

        return view('acp.navigation.index', compact(
            'location',
            'items',
            'dropdowns',
            'systemTargets',
            'cmsPages',
            'boards',
            'categories',
            'groups',
            'iconList',
            'features'
        ));
    }

    /**
     * Read-only live navigation preview using the exact same NavigationManager::resolveForFrontend() logic as the frontend.
     */
    public function preview(Request $request): JsonResponse
    {
        $location = (string) $request->query('location', NavigationItem::LOCATION_MAIN);
        if (! in_array($location, [NavigationItem::LOCATION_MAIN, NavigationItem::LOCATION_FOOTER, NavigationItem::LOCATION_USER], true)) {
            $location = NavigationItem::LOCATION_MAIN;
        }

        $role = (string) $request->query('role', 'member');
        $groupId = $request->integer('group_id') ?: null;

        $simulatedUser = null;
        $notice = null;

        if ($role === 'guest') {
            $simulatedUser = null;
            if ($location === NavigationItem::LOCATION_USER) {
                return response()->json([
                    'items' => [],
                    'notice' => 'Für Gäste ist kein Benutzermenü sichtbar — im Frontend erscheinen stattdessen „Anmelden“ und „Registrieren“.',
                ]);
            }
        } elseif ($role === 'group' && $groupId !== null) {
            $grp = UserGroup::query()->find($groupId);
            if ($grp !== null && ! $grp->is_guest) {
                $simulatedUser = new \App\Models\User([
                    'name' => 'Simulation: '.$grp->title,
                    'user_group_id' => $grp->id,
                    'is_admin' => false,
                    'is_banned' => false,
                ]);
                $simulatedUser->setRelation('group', $grp);
            } elseif ($grp !== null && $grp->is_guest && $location === NavigationItem::LOCATION_USER) {
                return response()->json([
                    'items' => [],
                    'notice' => 'Für die Gäste-Gruppe ist kein Benutzermenü sichtbar — im Frontend erscheinen stattdessen „Anmelden“ und „Registrieren“.',
                ]);
            }
        } else {
            $memberGroup = UserGroup::query()->where('is_guest', false)->where('is_admin', false)->orderBy('sort_order')->first();
            $simulatedUser = new \App\Models\User([
                'name' => 'Simulation: Mitglied',
                'user_group_id' => $memberGroup?->id,
                'is_admin' => false,
                'is_banned' => false,
            ]);
            if ($memberGroup) {
                $simulatedUser->setRelation('group', $memberGroup);
            }
        }

        $resolved = NavigationManager::resolveForFrontend($location, $simulatedUser);

        $serialized = array_map(static function (array $item): array {
            return [
                'title' => (string) ($item['title'] ?? ''),
                'type' => (string) ($item['type'] ?? 'link'),
                'children' => array_map(
                    static fn (array $ch): array => ['title' => (string) ($ch['title'] ?? '')],
                    (array) ($item['children'] ?? [])
                ),
            ];
        }, $resolved);

        return response()->json([
            'items' => $serialized,
            'notice' => $notice,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateItem($request);

        $maxSort = (int) NavigationItem::query()
            ->where('location', $validated['location'])
            ->where('parent_id', $validated['parent_id'])
            ->max('sort_order');

        $item = NavigationItem::create(array_merge($validated, [
            'sort_order' => $maxSort + 10,
        ]));

        NavigationManager::flushCache();
        AuditLog::record('admin', 'navigation.create', 'Menüeintrag „'.$item->title.'“ ('.$item->location.') hinzugefügt.', $item);

        return redirect()->route('acp.navigation.index', ['location' => $item->location])
            ->with('status', 'Menüeintrag „'.$item->title.'“ wurde hinzugefügt.');
    }

    public function update(Request $request, NavigationItem $item): RedirectResponse
    {
        $validated = $this->validateItem($request, $item);

        // Prevent nesting a dropdown inside another dropdown or inside itself
        if ($item->type === NavigationItem::TYPE_DROPDOWN) {
            $validated['parent_id'] = null;
        } elseif ($validated['parent_id'] === $item->id) {
            $validated['parent_id'] = null;
        }

        $item->update($validated);
        NavigationManager::flushCache();

        AuditLog::record('admin', 'navigation.update', 'Menüeintrag „'.$item->title.'“ ('.$item->location.') aktualisiert.', $item);

        return redirect()->route('acp.navigation.index', ['location' => $item->location])
            ->with('status', 'Menüeintrag „'.$item->title.'“ wurde gespeichert.');
    }

    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'location' => ['required', Rule::in([NavigationItem::LOCATION_MAIN, NavigationItem::LOCATION_FOOTER, NavigationItem::LOCATION_USER])],
            'order' => ['required', 'array'],
            'order.*.id' => ['required', 'integer', 'exists:navigation_items,id'],
            'order.*.parent_id' => ['nullable', 'integer', 'exists:navigation_items,id'],
            'order.*.sort_order' => ['required', 'integer'],
        ]);

        $location = $validated['location'];
        $validDropdownIds = NavigationItem::query()
            ->where('location', $location)
            ->where('type', NavigationItem::TYPE_DROPDOWN)
            ->pluck('id')
            ->all();

        foreach ($validated['order'] as $entry) {
            $item = NavigationItem::query()->where('location', $location)->find((int) $entry['id']);
            if ($item === null) {
                continue;
            }
            $parentId = $entry['parent_id'] ? (int) $entry['parent_id'] : null;
            if ($item->type === NavigationItem::TYPE_DROPDOWN || ($parentId !== null && ! in_array($parentId, $validDropdownIds, true))) {
                $parentId = null;
            }
            $item->update([
                'parent_id' => $parentId,
                'sort_order' => (int) $entry['sort_order'],
            ]);
        }

        NavigationManager::flushCache();
        AuditLog::record('admin', 'navigation.reorder', 'Navigationsreihenfolge ('.$location.') gespeichert.');

        return response()->json(['ok' => true]);
    }

    public function toggle(NavigationItem $item): RedirectResponse
    {
        $item->update(['is_active' => ! $item->is_active]);
        NavigationManager::flushCache();
        AuditLog::record('admin', 'navigation.toggle', 'Menüeintrag „'.$item->title.'“ '.($item->is_active ? 'aktiviert' : 'deaktiviert').'.', $item);

        return back()->with('status', 'Menüeintrag „'.$item->title.'“ wurde '.($item->is_active ? 'aktiviert' : 'deaktiviert').'.');
    }

    public function destroy(NavigationItem $item): RedirectResponse
    {
        $title = $item->title;
        $loc = $item->location;
        $item->delete();
        NavigationManager::flushCache();

        AuditLog::record('admin', 'navigation.delete', 'Menüeintrag „'.$title.'“ ('.$loc.') gelöscht.');

        return redirect()->route('acp.navigation.index', ['location' => $loc])
            ->with('status', 'Menüeintrag „'.$title.'“ wurde entfernt.');
    }

    public function reset(): RedirectResponse
    {
        NavigationManager::resetToDefaults();
        AuditLog::record('admin', 'navigation.reset', 'Standardnavigation wiederhergestellt.');

        return redirect()->route('acp.navigation.index')
            ->with('status', 'Die Standardnavigation wurde wiederhergestellt (CMS-Seiten blieben unverändert).');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateItem(Request $request, ?NavigationItem $existing = null): array
    {
        $validated = $request->validate([
            'location' => ['required', Rule::in([NavigationItem::LOCATION_MAIN, NavigationItem::LOCATION_FOOTER, NavigationItem::LOCATION_USER])],
            'title' => ['required', 'string', 'min:1', 'max:120'],
            'type' => ['required', Rule::in([
                NavigationItem::TYPE_SYSTEM,
                NavigationItem::TYPE_MODULE,
                NavigationItem::TYPE_PAGE,
                NavigationItem::TYPE_BOARD,
                NavigationItem::TYPE_CATEGORY,
                NavigationItem::TYPE_EXTERNAL,
                NavigationItem::TYPE_INTERNAL,
                NavigationItem::TYPE_DROPDOWN,
            ])],
            'parent_id' => ['nullable', 'integer', 'exists:navigation_items,id'],
            'target_key' => ['nullable', 'string', 'max:120'],
            'target_id' => ['nullable', 'integer'],
            'target_url' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:64'],
            'visibility' => ['required', Rule::in(['all', 'guests', 'members', 'team', 'groups'])],
            'allowed_group_ids' => ['nullable', 'array'],
            'allowed_group_ids.*' => ['integer', 'exists:user_groups,id'],
        ]);

        // Enforce safe URL schemes for external/internal targets
        if (in_array($validated['type'], [NavigationItem::TYPE_EXTERNAL, NavigationItem::TYPE_INTERNAL], true)) {
            $url = trim((string) ($validated['target_url'] ?? ''));
            if (! CmsHtmlSanitizer::isSafeUrl($url, allowRelative: true, allowHash: true, allowMailto: true)) {
                abort(422, 'Ungültiges oder unsicheres Linkziel.');
            }
            $validated['target_url'] = $url;
        } else {
            $validated['target_url'] = null;
        }

        if (! in_array($validated['type'], [NavigationItem::TYPE_SYSTEM, NavigationItem::TYPE_MODULE], true)) {
            $validated['target_key'] = null;
        }
        if (! in_array($validated['type'], [NavigationItem::TYPE_PAGE, NavigationItem::TYPE_BOARD, NavigationItem::TYPE_CATEGORY], true)) {
            $validated['target_id'] = null;
        }

        // Only allow parent_id pointing to a dropdown in the same location
        $parentId = isset($validated['parent_id']) && $validated['parent_id'] ? (int) $validated['parent_id'] : null;
        if ($parentId !== null) {
            $parent = NavigationItem::query()
                ->where('id', $parentId)
                ->where('location', $validated['location'])
                ->where('type', NavigationItem::TYPE_DROPDOWN)
                ->first();
            $parentId = $parent?->id;
        }

        return [
            'location' => $validated['location'],
            'parent_id' => $validated['type'] === NavigationItem::TYPE_DROPDOWN ? null : $parentId,
            'title' => trim($validated['title']),
            'type' => $validated['type'],
            'target_key' => $validated['target_key'] ?? null,
            'target_id' => isset($validated['target_id']) ? (int) $validated['target_id'] : null,
            'target_url' => $validated['target_url'] ?? null,
            'icon' => ($validated['icon'] ?? '') !== '' ? $validated['icon'] : null,
            'open_in_new_tab' => $validated['type'] === NavigationItem::TYPE_EXTERNAL && $request->boolean('open_in_new_tab'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : ($existing?->is_active ?? true),
            'visibility' => $validated['visibility'],
            'allowed_group_ids' => $validated['visibility'] === 'groups'
                ? array_values(array_map('intval', (array) ($validated['allowed_group_ids'] ?? [])))
                : null,
        ];
    }
}
