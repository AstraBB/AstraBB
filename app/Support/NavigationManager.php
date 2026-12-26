<?php

namespace App\Support;

use App\Models\Board;
use App\Models\CustomPage;
use App\Models\NavigationItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Central, cached, module- and permission-aware navigation manager for all AstraBB themes.
 */
class NavigationManager
{
    public const CACHE_KEY = 'obb.navigation.raw_tree.v1';

    /**
     * Built-in system & module targets addressable by stable route key.
     *
     * @return array<string, array{label: string, route: string, type: string, module: string|null, auth: string|null}>
     */
    public static function systemTargets(): array
    {
        return [
            'forum.index' => ['label' => 'Forum', 'route' => 'forum.index', 'type' => 'system', 'module' => null, 'auth' => null],
            'search.new' => ['label' => 'Neue Beiträge', 'route' => 'search.new', 'type' => 'system', 'module' => null, 'auth' => null],
            'members.index' => ['label' => 'Mitglieder', 'route' => 'members.index', 'type' => 'system', 'module' => 'members_list', 'auth' => null],
            'team' => ['label' => 'Team', 'route' => 'team', 'type' => 'system', 'module' => 'team_page', 'auth' => null],
            'stats' => ['label' => 'Statistik', 'route' => 'stats', 'type' => 'system', 'module' => 'stats', 'auth' => null],
            'online' => ['label' => 'Wer ist online?', 'route' => 'online', 'type' => 'system', 'module' => 'online_list', 'auth' => null],
            'bookmarks.index' => ['label' => 'Lesezeichen', 'route' => 'bookmarks.index', 'type' => 'system', 'module' => null, 'auth' => 'members'],
            'pm.index' => ['label' => 'Private Nachrichten', 'route' => 'pm.index', 'type' => 'module', 'module' => 'pm', 'auth' => 'members'],
            'portal' => ['label' => 'Portal', 'route' => 'portal', 'type' => 'module', 'module' => 'portal', 'auth' => null],
            'faq' => ['label' => 'FAQ', 'route' => 'faq', 'type' => 'module', 'module' => 'faq', 'auth' => null],
            'awards.index' => ['label' => 'Auszeichnungen', 'route' => 'awards.index', 'type' => 'module', 'module' => 'awards', 'auth' => null],
            'calendar.index' => ['label' => 'Kalender', 'route' => 'calendar.index', 'type' => 'module', 'module' => 'calendar', 'auth' => null],
            'ucp.index' => ['label' => 'Einstellungen', 'route' => 'ucp.index', 'type' => 'system', 'module' => null, 'auth' => 'members'],
            'members.me' => ['label' => 'Mein Profil', 'route' => 'members.show', 'type' => 'system', 'module' => null, 'auth' => 'members'],
            'ucp.subscriptions' => ['label' => 'Abonnierte Themen', 'route' => 'ucp.index', 'type' => 'system', 'module' => null, 'auth' => 'members'],
            'search.index' => ['label' => 'Suche', 'route' => 'search.index', 'type' => 'system', 'module' => null, 'auth' => null],
        ];
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Seed default navigation once (migrating existing CustomPage show_in_nav/show_in_footer flags cleanly).
     */
    public static function ensureDefaultNavigation(): void
    {
        if (! Schema::hasTable('navigation_items')) {
            return;
        }

        if (Setting::getValue('navigation_seeded', '0') === '1' || NavigationItem::query()->exists()) {
            if (Setting::getValue('navigation_seeded', '0') !== '1') {
                Setting::setValue('navigation_seeded', '1', 'internal', 'Navigation initialisiert', 'boolean');
            }

            return;
        }

        static::seedDefaultItems(preserveExistingPages: true);
    }

    /**
     * Reset ONLY navigation_items back to AstraBB defaults (never deletes CMS pages or content).
     */
    public static function resetToDefaults(): void
    {
        if (! Schema::hasTable('navigation_items')) {
            return;
        }

        NavigationItem::query()->delete();
        static::seedDefaultItems(preserveExistingPages: true);
        static::flushCache();
    }

    protected static function seedDefaultItems(bool $preserveExistingPages): void
    {
        $mainDefaults = [
            ['title' => 'Forum', 'type' => 'system', 'target_key' => 'forum.index', 'sort_order' => 10],
            ['title' => 'Portal', 'type' => 'module', 'target_key' => 'portal', 'sort_order' => 20],
            ['title' => 'Neue Beiträge', 'type' => 'system', 'target_key' => 'search.new', 'sort_order' => 30],
            ['title' => 'Mitglieder', 'type' => 'system', 'target_key' => 'members.index', 'sort_order' => 40],
            ['title' => 'Team', 'type' => 'system', 'target_key' => 'team', 'sort_order' => 50],
            ['title' => 'Kalender', 'type' => 'module', 'target_key' => 'calendar.index', 'sort_order' => 60],
            ['title' => 'Statistik', 'type' => 'system', 'target_key' => 'stats', 'sort_order' => 70],
            ['title' => 'FAQ', 'type' => 'module', 'target_key' => 'faq', 'sort_order' => 80],
        ];

        foreach ($mainDefaults as $item) {
            NavigationItem::create(array_merge([
                'location' => NavigationItem::LOCATION_MAIN,
                'is_active' => true,
                'visibility' => 'all',
            ], $item));
        }

        $userDefaults = [
            ['title' => 'Mein Profil', 'type' => 'system', 'target_key' => 'members.me', 'visibility' => 'members', 'sort_order' => 10],
            ['title' => 'Private Nachrichten', 'type' => 'module', 'target_key' => 'pm.index', 'visibility' => 'members', 'sort_order' => 20],
            ['title' => 'Einstellungen', 'type' => 'system', 'target_key' => 'ucp.index', 'visibility' => 'members', 'sort_order' => 30],
            ['title' => 'Lesezeichen', 'type' => 'system', 'target_key' => 'bookmarks.index', 'visibility' => 'members', 'sort_order' => 40],
            ['title' => 'Abonnierte Themen', 'type' => 'system', 'target_key' => 'ucp.subscriptions', 'visibility' => 'members', 'sort_order' => 50],
        ];

        foreach ($userDefaults as $item) {
            NavigationItem::create(array_merge([
                'location' => NavigationItem::LOCATION_USER,
                'is_active' => true,
            ], $item));
        }

        if ($preserveExistingPages && Schema::hasTable('custom_pages')) {
            CustomPage::ensureDefaultPages();
            $pages = CustomPage::query()->orderBy('sort_order')->orderBy('title')->get();
            $navSort = 80;
            $footerSort = 10;
            foreach ($pages as $page) {
                if ($page->slug === 'faq') {
                    // FAQ is linked via the dedicated 'faq' module entry (no duplicate links!)
                    continue;
                }
                if ($page->show_in_nav) {
                    NavigationItem::create([
                        'location' => NavigationItem::LOCATION_MAIN,
                        'title' => $page->effectiveNavTitle(),
                        'type' => NavigationItem::TYPE_PAGE,
                        'target_id' => $page->id,
                        'is_active' => true,
                        'visibility' => 'all',
                        'sort_order' => $navSort,
                    ]);
                    $navSort += 10;
                }
                if ($page->show_in_footer) {
                    NavigationItem::create([
                        'location' => NavigationItem::LOCATION_FOOTER,
                        'title' => $page->effectiveNavTitle(),
                        'type' => NavigationItem::TYPE_PAGE,
                        'target_id' => $page->id,
                        'is_active' => true,
                        'visibility' => 'all',
                        'sort_order' => $footerSort,
                    ]);
                    $footerSort += 10;
                }
            }
        }

        Setting::setValue('navigation_seeded', '1', 'internal', 'Navigation initialisiert', 'boolean');
        static::flushCache();
    }

    /**
     * Resolve visible navigation items for a location, dynamically respecting user permissions & module flags.
     *
     * @param  array<string, bool>  $features
     * @return list<array<string, mixed>>
     */
    public static function resolveForFrontend(string $location, ?User $user, array $features = []): array
    {
        if (! Schema::hasTable('navigation_items')) {
            return [];
        }

        static::ensureDefaultNavigation();

        $allRaw = Cache::remember(self::CACHE_KEY, 300, function (): array {
            return NavigationItem::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (NavigationItem $n): array => $n->getAttributes())
                ->all();
        });

        /** @var Collection<int, NavigationItem> $all */
        $all = NavigationItem::hydrate($allRaw);
        $locItems = $all->where('location', $location)->where('is_active', true)->values();

        if ($locItems->isEmpty()) {
            return [];
        }

        // Batch-load referenced pages and boards (zero N+1 queries!)
        $pageIds = $locItems->where('type', NavigationItem::TYPE_PAGE)->pluck('target_id')->filter()->unique()->all();
        $boardIds = $locItems->whereIn('type', [NavigationItem::TYPE_BOARD, NavigationItem::TYPE_CATEGORY])->pluck('target_id')->filter()->unique()->all();

        $pagesById = $pageIds !== [] ? CustomPage::query()->whereIn('id', $pageIds)->get()->keyBy('id') : collect();
        $boardsById = $boardIds !== [] ? Board::query()->whereIn('id', $boardIds)->get()->keyBy('id') : collect();

        $parents = $locItems->whereNull('parent_id')->values();
        $childrenByParent = $locItems->whereNotNull('parent_id')->groupBy('parent_id');

        $resolved = [];
        foreach ($parents as $item) {
            if (! $item->isVisibleFor($user)) {
                continue;
            }

            if ($item->type === NavigationItem::TYPE_DROPDOWN) {
                $childNodes = [];
                foreach ($childrenByParent->get($item->id, collect()) as $child) {
                    if (! $child->isVisibleFor($user)) {
                        continue;
                    }
                    $rChild = static::resolveLeafItem($child, $user, $features, $pagesById, $boardsById);
                    if ($rChild !== null) {
                        $childNodes[] = $rChild;
                    }
                }
                // Hide empty dropdowns automatically (Section 21)
                if ($childNodes === []) {
                    continue;
                }
                $anyChildActive = collect($childNodes)->contains(fn (array $c): bool => (bool) $c['active']);
                $resolved[] = [
                    'id' => $item->id,
                    'title' => $item->title,
                    'type' => NavigationItem::TYPE_DROPDOWN,
                    'url' => null,
                    'icon' => $item->icon,
                    'open_in_new_tab' => false,
                    'active' => $anyChildActive,
                    'children' => $childNodes,
                ];
            } else {
                $leaf = static::resolveLeafItem($item, $user, $features, $pagesById, $boardsById);
                if ($leaf !== null) {
                    $resolved[] = $leaf;
                }
            }
        }

        return $resolved;
    }

    /**
     * @param  array<string, bool>  $features
     * @param  Collection<int, CustomPage>  $pagesById
     * @param  Collection<int, Board>  $boardsById
     * @return array<string, mixed>|null
     */
    protected static function resolveLeafItem(
        NavigationItem $item,
        ?User $user,
        array $features,
        Collection $pagesById,
        Collection $boardsById
    ): ?array {
        $sysTargets = static::systemTargets();
        $url = null;
        $active = false;

        if ($item->type === NavigationItem::TYPE_SYSTEM || $item->type === NavigationItem::TYPE_MODULE) {
            $key = (string) ($item->target_key ?? '');
            $spec = $sysTargets[$key] ?? null;
            if ($spec === null || ! Route::has($spec['route'])) {
                return null;
            }
            if ($spec['module'] !== null && isset($features[$spec['module']]) && ! $features[$spec['module']]) {
                return null;
            }
            if ($spec['auth'] === 'members' && $user === null) {
                return null;
            }
            if ($key === 'pm.index' && $user !== null && ! $user->canPermission('pm.access')) {
                return null;
            }
            if ($key === 'faq' && Setting::getValue('faq_hide_nav_when_empty', '0') === '1' && ! FaqManager::hasPendingLegacyImport() && FaqManager::visibleTreeFor($user)->isEmpty()) {
                return null;
            }
            if ($key === 'members.me') {
                if ($user === null) {
                    return null;
                }
                $url = route('members.show', $user);
                $active = request()->routeIs('members.show') && (int) request()->route('user')?->id === (int) $user->id;
            } elseif ($key === 'ucp.subscriptions') {
                $url = route('ucp.index', ['tab' => 'abonnements']);
                $active = request()->routeIs('ucp.index') && request()->query('tab') === 'abonnements';
            } else {
                $url = route($spec['route']);
                $active = request()->routeIs($spec['route'])
                    || ($spec['route'] === 'forum.index' && request()->routeIs('forum.board', 'forum.thread', 'forum.category'))
                    || ($spec['route'] === 'members.index' && request()->routeIs('members.show'))
                    || ($spec['route'] === 'pm.index' && request()->routeIs('pm.*'));
            }
        } elseif ($item->type === NavigationItem::TYPE_PAGE) {
            /** @var CustomPage|null $page */
            $page = $pagesById->get((int) $item->target_id);
            if ($page === null || ! $page->isPublishedStatus() || ! $page->isVisibleFor($user)) {
                return null;
            }
            $url = $page->publicUrl();
            $active = url()->current() === $url;
        } elseif ($item->type === NavigationItem::TYPE_BOARD || $item->type === NavigationItem::TYPE_CATEGORY) {
            /** @var Board|null $board */
            $board = $boardsById->get((int) $item->target_id);
            if ($board === null || $board->is_hidden) {
                return null;
            }
            if ($item->type === NavigationItem::TYPE_CATEGORY && $board->is_category && $board->slug && Route::has('forum.category')) {
                $url = route('forum.category', $board->slug);
            } else {
                $url = route('forum.board', $board);
            }
            $active = url()->current() === $url;
        } elseif ($item->type === NavigationItem::TYPE_EXTERNAL || $item->type === NavigationItem::TYPE_INTERNAL) {
            $rawUrl = trim((string) ($item->target_url ?? ''));
            if (! CmsHtmlSanitizer::isSafeUrl($rawUrl, allowRelative: true, allowHash: true, allowMailto: true)) {
                return null;
            }
            $url = $rawUrl;
            $active = $item->type === NavigationItem::TYPE_INTERNAL && (request()->getRequestUri() === $rawUrl || url()->current() === url($rawUrl));
        } else {
            return null;
        }

        return [
            'id' => $item->id,
            'title' => $item->title,
            'type' => $item->type,
            'target_key' => $item->target_key,
            'url' => $url,
            'icon' => $item->icon,
            'open_in_new_tab' => $item->type === NavigationItem::TYPE_EXTERNAL && $item->open_in_new_tab,
            'active' => $active,
            'children' => [],
        ];
    }

    /**
     * Synchronize a CMS page's navigation placement cleanly without creating duplicates (Section 24).
     */
    public static function syncPagePlacement(CustomPage $page, bool $inMain, bool $inFooter, ?int $dropdownParentId = null): void
    {
        if (! Schema::hasTable('navigation_items')) {
            return;
        }

        static::ensureDefaultNavigation();

        // Main navigation
        $existingMain = NavigationItem::query()
            ->where('location', NavigationItem::LOCATION_MAIN)
            ->where('type', NavigationItem::TYPE_PAGE)
            ->where('target_id', $page->id)
            ->first();

        if ($inMain) {
            $validParent = null;
            if ($dropdownParentId !== null && $dropdownParentId > 0) {
                $p = NavigationItem::query()
                    ->where('id', $dropdownParentId)
                    ->where('location', NavigationItem::LOCATION_MAIN)
                    ->where('type', NavigationItem::TYPE_DROPDOWN)
                    ->first();
                $validParent = $p?->id;
            }

            if ($existingMain !== null) {
                $existingMain->update([
                    'title' => $page->effectiveNavTitle(),
                    'parent_id' => $validParent,
                    'icon' => $page->icon,
                    'is_active' => true,
                ]);
            } else {
                $maxSort = (int) NavigationItem::query()->where('location', NavigationItem::LOCATION_MAIN)->max('sort_order');
                NavigationItem::create([
                    'location' => NavigationItem::LOCATION_MAIN,
                    'parent_id' => $validParent,
                    'title' => $page->effectiveNavTitle(),
                    'type' => NavigationItem::TYPE_PAGE,
                    'target_id' => $page->id,
                    'icon' => $page->icon,
                    'is_active' => true,
                    'visibility' => 'all',
                    'sort_order' => $maxSort + 10,
                ]);
            }
        } elseif ($existingMain !== null) {
            $existingMain->delete();
        }

        // Footer navigation
        $existingFooter = NavigationItem::query()
            ->where('location', NavigationItem::LOCATION_FOOTER)
            ->where('type', NavigationItem::TYPE_PAGE)
            ->where('target_id', $page->id)
            ->first();

        if ($inFooter) {
            if ($existingFooter !== null) {
                $existingFooter->update([
                    'title' => $page->effectiveNavTitle(),
                    'is_active' => true,
                ]);
            } else {
                $maxSort = (int) NavigationItem::query()->where('location', NavigationItem::LOCATION_FOOTER)->max('sort_order');
                NavigationItem::create([
                    'location' => NavigationItem::LOCATION_FOOTER,
                    'title' => $page->effectiveNavTitle(),
                    'type' => NavigationItem::TYPE_PAGE,
                    'target_id' => $page->id,
                    'is_active' => true,
                    'visibility' => 'all',
                    'sort_order' => $maxSort + 10,
                ]);
            }
        } elseif ($existingFooter !== null) {
            $existingFooter->delete();
        }

        static::flushCache();
    }

    /**
     * Compute human-readable availability status for ACP navigation display (Section 23).
     *
     * @param  array<string, bool>  $features
     * @return array{ok: bool, label: string}
     */
    public static function acpItemStatus(NavigationItem $item, array $features): array
    {
        if (! $item->is_active) {
            return ['ok' => false, 'label' => 'Deaktiviert'];
        }

        if ($item->type === NavigationItem::TYPE_SYSTEM || $item->type === NavigationItem::TYPE_MODULE) {
            $spec = static::systemTargets()[(string) $item->target_key] ?? null;
            if ($spec === null) {
                return ['ok' => false, 'label' => 'Ziel unbekannt'];
            }
            if ($spec['module'] !== null && isset($features[$spec['module']]) && ! $features[$spec['module']]) {
                return ['ok' => false, 'label' => 'Modul deaktiviert'];
            }

            return ['ok' => true, 'label' => 'Aktiv'];
        }

        if ($item->type === NavigationItem::TYPE_PAGE) {
            $page = CustomPage::withTrashed()->find($item->target_id);
            if ($page === null || $page->trashed()) {
                return ['ok' => false, 'label' => 'Seite gelöscht'];
            }
            if (! $page->isPublishedStatus()) {
                return ['ok' => false, 'label' => 'Seite unveröffentlicht'];
            }

            return ['ok' => true, 'label' => 'Aktiv'];
        }

        if ($item->type === NavigationItem::TYPE_BOARD || $item->type === NavigationItem::TYPE_CATEGORY) {
            $board = Board::find($item->target_id);
            if ($board === null) {
                return ['ok' => false, 'label' => 'Forum gelöscht'];
            }
            if ($board->is_hidden) {
                return ['ok' => false, 'label' => 'Forum versteckt'];
            }

            return ['ok' => true, 'label' => 'Aktiv'];
        }

        return ['ok' => true, 'label' => 'Aktiv'];
    }
}
