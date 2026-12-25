<?php

namespace App\Permissions;

use App\Models\Board;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single authoritative permission & limit resolver used across frontend, controllers, ACP & Effective Inspector.
 *
 * Conflict & inheritance rules:
 * 1. Collect all active groups of the user (primary + secondary memberships; Guests group if unauthenticated).
 * 2. Per group, walk most-specific to global: target subforum -> parent board(s) -> category -> global group value.
 * 3. Across groups: explicit 'deny' overrides 'allow'; without 'deny', any 'allow' grants; otherwise denied.
 * 4. Verify prerequisite chain ('requires') and active module status ('module').
 * 5. Owner/Root ($user->is_admin && ! $user->is_banned) always keeps full administrative safety access (except disabled modules).
 */
class PermissionResolver
{
    private const CACHE_VERSION_KEY = 'obb_perm_cache_version';

    /** @var array<string, mixed> */
    private static array $requestMemo = [];

    public static function flushCache(): void
    {
        self::$requestMemo = [];
        try {
            $next = ((int) Cache::get(self::CACHE_VERSION_KEY, 1)) + 1;
            Cache::forever(self::CACHE_VERSION_KEY, $next);
        } catch (\Throwable) {
            // Ignore cache errors during early boot
        }
    }

    public static function can(?User $user, string $permissionKey, ?Board $board = null): bool
    {
        return static::explain($user, $permissionKey, $board)->allowed;
    }

    public static function explain(?User $user, string $permissionKey, ?Board $board = null): PermissionDecision
    {
        $key = PermissionRegistry::resolveLegacyKey($permissionKey);
        $catalog = PermissionRegistry::all();
        $meta = $catalog[$key] ?? null;

        if ($meta === null) {
            return new PermissionDecision($key, false, 'Unbekannte Berechtigung (Standardverweigerung).');
        }

        // 1. Check module status first — disabled modules NEVER grant effective permissions
        $moduleKey = $meta['module'] ?? null;
        if ($moduleKey !== null) {
            $flags = Setting::featureFlags();
            if (array_key_exists($moduleKey, $flags) && ! $flags[$moduleKey]) {
                return new PermissionDecision(
                    $key,
                    false,
                    'Modul „'.$moduleKey.'“ ist deaktiviert.',
                    null,
                    'Modulstatus',
                    true
                );
            }
        }

        // 2. Banned or unapproved accounts are denied everything
        if ($user !== null && ($user->is_banned || $user->is_approved === false)) {
            $reason = $user->is_banned ? 'Benutzerkonto ist gesperrt.' : 'Benutzerkonto ist noch nicht freigeschaltet.';

            return new PermissionDecision($key, false, $reason, null, 'Kontostatus');
        }

        // 3. Root / Owner admin safety net (never locked out)
        if ($user !== null && $user->is_admin) {
            return new PermissionDecision($key, true, 'Erlaubt (Vollberechtigter Administrator / Owner).', 'Administrator', 'Owner-Status');
        }

        // 4. Verify prerequisite chain recursively
        foreach ($meta['requires'] ?? [] as $depKey) {
            $depDecision = static::explain($user, $depKey, $board);
            if (! $depDecision->allowed) {
                $depLabel = $catalog[$depKey]['label'] ?? $depKey;

                return new PermissionDecision(
                    $key,
                    false,
                    'Voraussetzung „'.$depLabel.'“ nicht erfüllt ('.$depDecision->reason.').',
                    $depDecision->sourceGroup,
                    $depDecision->sourceLevel,
                    $depDecision->moduleDisabled,
                    $depKey
                );
            }
        }

        // 5. Resolve effective groups for this user
        $groups = static::resolveUserGroups($user);
        if ($groups->isEmpty()) {
            // Safe guest fallback when no guest group row exists yet
            if ($user === null && in_array($key, ['general.enter_forum', 'board.view', 'board.read_threads', 'general.search', 'general.view_members', 'general.view_profiles', 'general.view_team', 'attachment.download', 'attachment.view_images'], true)) {
                return new PermissionDecision($key, true, 'Erlaubt (Öffentlicher Gast-Standard).', 'Gäste', 'Standard');
            }

            return new PermissionDecision($key, false, 'Keine gültige Benutzergruppe zugeordnet (Standardverweigerung).');
        }

        $boardChain = ($board !== null && $meta['scope'] === 'board')
            ? static::boardHierarchyChain($board)
            : [];

        $hasGranularTables = static::hasGranularTables();
        $allowDecision = null;

        foreach ($groups as $group) {
            $groupResult = $hasGranularTables
                ? static::resolveForSingleGroup($group, $key, $boardChain)
                : static::resolveLegacyForSingleGroup($group, $key, $board);

            if ($groupResult === null) {
                continue; // Neutral / unset
            }

            if ($groupResult['value'] === 'deny') {
                return new PermissionDecision(
                    $key,
                    false,
                    'Verweigert · Gruppe: '.$group->title.' · '.$groupResult['source'].'.',
                    $group->title,
                    $groupResult['source']
                );
            }

            if ($groupResult['value'] === 'allow' && $allowDecision === null) {
                $allowDecision = new PermissionDecision(
                    $key,
                    true,
                    'Erlaubt · Gruppe: '.$group->title.' · '.$groupResult['source'].'.',
                    $group->title,
                    $groupResult['source']
                );
            }
        }

        if ($allowDecision !== null) {
            return $allowDecision;
        }

        return new PermissionDecision(
            $key,
            false,
            'Nicht freigegeben (alle zugeordneten Gruppen sind neutral/nicht gesetzt → Standardverweigerung).',
            null,
            'Standard'
        );
    }

    /**
     * Resolve effective numeric limit across all groups of a user.
     * Returns -1 for unlimited, or an integer >= 0.
     *
     * @return array{value: int, source: string}
     */
    public static function resolveLimit(?User $user, string $limitKey): array
    {
        $limits = PermissionRegistry::limits();
        $spec = $limits[$limitKey] ?? null;
        if ($spec === null) {
            return ['value' => 0, 'source' => 'Unbekannt'];
        }

        if ($user !== null && $user->is_admin && ! $user->is_banned) {
            if ($spec['allow_unlimited']) {
                return ['value' => -1, 'source' => 'Administrator (Unbegrenzt)'];
            }

            return [
                'value' => $spec['prefer'] === 'lower' ? $spec['min'] : $spec['max'],
                'source' => 'Administrator',
            ];
        }

        if (! static::hasGranularTables()) {
            return ['value' => $spec['default'], 'source' => 'Systemstandard'];
        }

        $groups = static::resolveUserGroups($user);
        if ($groups->isEmpty()) {
            return ['value' => $spec['default'], 'source' => 'Systemstandard'];
        }

        $rows = DB::table('group_limits')
            ->whereIn('user_group_id', $groups->pluck('id')->all())
            ->where('limit_key', $limitKey)
            ->whereNotNull('value')
            ->get()
            ->keyBy('user_group_id');

        $best = null;
        $bestSource = 'Systemstandard';

        foreach ($groups as $group) {
            $row = $rows->get($group->id);
            if ($row === null || $row->value === null) {
                continue;
            }
            $val = (int) $row->value;

            if ($best === null) {
                $best = $val;
                $bestSource = 'Gruppe: '.$group->title;

                continue;
            }

            // Most generous wins: higher for maxima (-1 = unlimited is highest), lower for min intervals
            if ($spec['prefer'] === 'higher') {
                if ($val === -1 || ($best !== -1 && $val > $best)) {
                    $best = $val;
                    $bestSource = 'Gruppe: '.$group->title;
                }
            } else {
                if ($val < $best) {
                    $best = $val;
                    $bestSource = 'Gruppe: '.$group->title;
                }
            }
        }

        if ($best === null) {
            return ['value' => $spec['default'], 'source' => 'Systemstandard'];
        }

        return ['value' => $best, 'source' => $bestSource];
    }

    /**
     * Describe what a single group inherits for a board-scoped permission (for the ACP board override UI).
     *
     * @return array{value: 'allow'|'deny'|'unset', source: string}
     */
    public static function describeInheritedForBoardGroup(Board $board, UserGroup $group, string $permissionKey): array
    {
        $chain = static::boardHierarchyChain($board);
        // Skip index 0 (the board itself) to see what it inherits from parents or global group
        $parentChain = array_slice($chain, 1);

        $res = static::resolveForSingleGroup($group, $permissionKey, $parentChain);
        if ($res === null) {
            return ['value' => 'unset', 'source' => 'Global nicht gesetzt (Standard: Verweigert)'];
        }

        return $res;
    }

    /**
     * Collect all active UserGroup models for a user (primary + secondary memberships).
     *
     * @return Collection<int, UserGroup>
     */
    public static function resolveUserGroups(?User $user): Collection
    {
        $memoKey = 'groups_'.($user ? $user->id.'_'.($user->user_group_id ?? 0) : 'guest');
        if (isset(self::$requestMemo[$memoKey])) {
            return self::$requestMemo[$memoKey];
        }

        if ($user === null) {
            $guestGroup = UserGroup::query()
                ->where(function ($q) {
                    $q->whereRaw('LOWER(title) LIKE ?', ['%gäste%'])
                        ->orWhereRaw('LOWER(title) = ?', ['gast']);
                })
                ->first();

            return self::$requestMemo[$memoKey] = $guestGroup ? collect([$guestGroup]) : collect();
        }

        $groupIds = [];
        if ($user->user_group_id) {
            $groupIds[] = (int) $user->user_group_id;
        }

        if (Schema::hasTable('user_group_memberships')) {
            $extra = DB::table('user_group_memberships')
                ->where('user_id', $user->id)
                ->pluck('user_group_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $groupIds = array_values(array_unique(array_merge($groupIds, $extra)));
        }

        if ($groupIds === []) {
            return self::$requestMemo[$memoKey] = collect();
        }

        return self::$requestMemo[$memoKey] = UserGroup::query()
            ->whereIn('id', $groupIds)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @param  list<Board>  $boardChain  Ordered from most specific (target) to top category
     * @return array{value: 'allow'|'deny', source: string}|null
     */
    protected static function resolveForSingleGroup(UserGroup $group, string $key, array $boardChain): ?array
    {
        $map = static::loadPermissionMaps();

        foreach ($boardChain as $b) {
            $bVal = $map['board'][$b->id][$group->id][$key] ?? null;
            if ($bVal === 'allow' || $bVal === 'deny') {
                $kind = $b->is_category ? 'Kategorie' : 'Forum';

                return ['value' => $bVal, 'source' => $kind.' „'.$b->title.'“'];
            }
        }

        $gVal = $map['global'][$group->id][$key] ?? null;
        if ($gVal === 'allow' || $gVal === 'deny') {
            return ['value' => $gVal, 'source' => 'Globale Gruppenregel'];
        }

        return null;
    }

    /**
     * Legacy fallback if migration has not run yet.
     *
     * @return array{value: 'allow'|'deny', source: string}|null
     */
    protected static function resolveLegacyForSingleGroup(UserGroup $group, string $key, ?Board $board): ?array
    {
        $colMap = [
            'general.enter_forum' => 'can_view_board',
            'board.view' => 'can_view_board',
            'board.read_threads' => 'can_view_board',
            'thread.create' => 'can_start_thread',
            'post.reply' => 'can_reply',
            'post.edit_own' => 'can_edit_own_posts',
            'post.delete_own' => 'can_delete_own_posts',
            'attachment.upload' => 'can_upload_attachments',
            'pm.access' => 'can_use_pm',
            'poll.vote' => 'can_vote_polls',
            'admin.access' => 'can_access_acp',
        ];
        $col = $colMap[$key] ?? null;
        if ($col === null) {
            return null;
        }

        return ! empty($group->{$col}) ? ['value' => 'allow', 'source' => 'Globale Gruppenregel (Legacy)'] : null;
    }

    /**
     * @return list<Board>
     */
    protected static function boardHierarchyChain(Board $board): array
    {
        $memoKey = 'chain_'.$board->id;
        if (isset(self::$requestMemo[$memoKey])) {
            return self::$requestMemo[$memoKey];
        }

        $chain = [];
        $visited = [];
        $cursor = $board;
        while ($cursor !== null && ! isset($visited[$cursor->id])) {
            $visited[$cursor->id] = true;
            $chain[] = $cursor;
            $cursor = $cursor->parent_id ? Board::query()->find($cursor->parent_id) : null;
        }

        return self::$requestMemo[$memoKey] = $chain;
    }

    /**
     * Load all global & board permission maps once per request (cached across requests via version key).
     *
     * @return array{global: array<int, array<string, string>>, board: array<int, array<int, array<string, string>>>}
     */
    protected static function loadPermissionMaps(): array
    {
        if (isset(self::$requestMemo['maps'])) {
            return self::$requestMemo['maps'];
        }

        $ver = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        $cacheKey = 'obb_perm_maps_v'.$ver;

        $maps = Cache::remember($cacheKey, now()->addMinutes(10), function (): array {
            $global = [];
            foreach (DB::table('group_permissions')->get(['user_group_id', 'permission_key', 'value']) as $row) {
                $global[(int) $row->user_group_id][$row->permission_key] = $row->value;
            }

            $board = [];
            foreach (DB::table('board_permission_overrides')->get(['board_id', 'user_group_id', 'permission_key', 'value']) as $row) {
                $board[(int) $row->board_id][(int) $row->user_group_id][$row->permission_key] = $row->value;
            }

            return ['global' => $global, 'board' => $board];
        });

        return self::$requestMemo['maps'] = $maps;
    }

    protected static function hasGranularTables(): bool
    {
        if (! isset(self::$requestMemo['has_tables'])) {
            self::$requestMemo['has_tables'] = Schema::hasTable('group_permissions') && Schema::hasTable('board_permission_overrides');
        }

        return self::$requestMemo['has_tables'];
    }
}
