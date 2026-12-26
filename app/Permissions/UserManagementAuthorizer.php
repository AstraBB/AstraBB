<?php

namespace App\Permissions;

use App\Models\Board;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single authoritative authorization helper for ACP user management.
 * Delegates all effective-permission checks to PermissionResolver & PermissionRegistry.
 */
class UserManagementAuthorizer
{
    /**
     * Determine whether a group grants any ACP/admin permission (granular, board override, or legacy boolean).
     */
    public static function groupGrantsAcpAccess(UserGroup $group): bool
    {
        if ($group->can_access_acp) {
            return true;
        }

        if (Schema::hasTable('group_permissions')) {
            $hasAdminPerm = DB::table('group_permissions')
                ->where('user_group_id', $group->id)
                ->where('value', 'allow')
                ->where('permission_key', 'like', 'admin.%')
                ->exists();
            if ($hasAdminPerm) {
                return true;
            }
        }

        if (Schema::hasTable('board_permission_overrides')) {
            $hasBoardAdmin = DB::table('board_permission_overrides')
                ->where('user_group_id', $group->id)
                ->where('value', 'allow')
                ->where('permission_key', 'like', 'admin.%')
                ->exists();
            if ($hasBoardAdmin) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether a group grants moderation or team privileges (granular, board override, or legacy boolean).
     */
    public static function groupGrantsModeration(UserGroup $group): bool
    {
        if ($group->can_moderate || $group->is_team) {
            return true;
        }

        if (Schema::hasTable('group_permissions')) {
            $hasModPerm = DB::table('group_permissions')
                ->where('user_group_id', $group->id)
                ->where('value', 'allow')
                ->where('permission_key', 'like', 'mod.%')
                ->exists();
            if ($hasModPerm) {
                return true;
            }
        }

        if (Schema::hasTable('board_permission_overrides')) {
            $hasBoardMod = DB::table('board_permission_overrides')
                ->where('user_group_id', $group->id)
                ->where('value', 'allow')
                ->where('permission_key', 'like', 'mod.%')
                ->exists();
            if ($hasBoardMod) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether a group is a guest, banned, or read-only/restricted group
     * that must NEVER be auto-selected as the default group for new registered users.
     */
    public static function groupIsGuestOrRestricted(UserGroup $group): bool
    {
        $lower = mb_strtolower(trim((string) $group->title));
        if (
            str_contains($lower, 'gäst')
            || $lower === 'gast'
            || $lower === 'guest'
            || $lower === 'guests'
            || str_contains($lower, 'gesperrt')
            || str_contains($lower, 'banned')
            || str_contains($lower, 'deaktiv')
        ) {
            return true;
        }

        if (! $group->can_view_board) {
            return true;
        }

        if (Schema::hasTable('group_permissions')) {
            $rows = DB::table('group_permissions')
                ->where('user_group_id', $group->id)
                ->pluck('value', 'permission_key');

            if ($rows->isNotEmpty()) {
                if (($rows->get('general.enter_forum') ?? null) !== 'allow') {
                    return true;
                }
                $canPost = ($rows->get('thread.create') ?? null) === 'allow'
                    || ($rows->get('post.reply') ?? null) === 'allow';
                if (! $canPost) {
                    return true;
                }

                return false;
            }
        }

        return ! $group->can_start_thread && ! $group->can_reply;
    }

    /**
     * Resolve the explicit default safe registered-member group.
     * Excludes ACP, moderation, team, guest, and restricted groups.
     * Returns null when no unambiguous safe default exists (forcing explicit selection).
     *
     * @param  Collection<int, UserGroup>  $groups
     */
    public static function resolveDefaultSafeGroup(Collection $groups): ?UserGroup
    {
        $safe = $groups->filter(fn (UserGroup $g): bool => ! self::groupGrantsAcpAccess($g)
            && ! self::groupGrantsModeration($g)
            && ! self::groupIsGuestOrRestricted($g)
        )->values();

        if ($safe->isEmpty()) {
            return null;
        }

        // Prefer the explicit registered-member group regardless of sort_order
        $explicit = $safe->first(function (UserGroup $g): bool {
            $lower = mb_strtolower(trim((string) $g->title));

            return str_contains($lower, 'registrierte')
                || str_contains($lower, 'mitglieder')
                || str_contains($lower, 'registered')
                || $lower === 'members'
                || $lower === 'benutzer';
        });

        if ($explicit !== null) {
            return $explicit;
        }

        // Only auto-select when there is a single unambiguous safe group
        return $safe->count() === 1 ? $safe->first() : null;
    }

    /**
     * Whether $actor is allowed to assign $group to a user.
     * Non-Super-Admins may never assign ACP-privileged groups or any moderation/sensitive permission they do not hold.
     */
    public static function canAssignGroup(User $actor, UserGroup $group): bool
    {
        if ($actor->is_admin) {
            return true;
        }

        if (self::groupGrantsAcpAccess($group)) {
            return false;
        }

        $catalog = PermissionRegistry::all();

        if (Schema::hasTable('group_permissions')) {
            $allowedKeys = DB::table('group_permissions')
                ->where('user_group_id', $group->id)
                ->where('value', 'allow')
                ->pluck('permission_key');

            foreach ($allowedKeys as $key) {
                if (str_starts_with($key, 'admin.')) {
                    return false;
                }
                $isRestrictedGlobal = str_starts_with($key, 'mod.')
                    || ! empty($catalog[$key]['sensitive'])
                    || $key === 'general.bypass_maintenance';
                if ($isRestrictedGlobal && ! PermissionResolver::can($actor, $key)) {
                    return false;
                }
            }
        }

        if (Schema::hasTable('board_permission_overrides')) {
            // 1. Any explicit board-level 'allow' granted by $group (e.g. private board view/read/post/attachment/mod)
            //    must also be held by $actor on that exact board.
            $boardAllows = DB::table('board_permission_overrides')
                ->where('user_group_id', $group->id)
                ->where('value', 'allow')
                ->get(['board_id', 'permission_key']);

            $boardCache = [];
            foreach ($boardAllows as $row) {
                $key = (string) $row->permission_key;
                if (str_starts_with($key, 'admin.')) {
                    return false;
                }
                $boardId = (int) $row->board_id;
                $board = $boardCache[$boardId] ??= Board::query()->find($boardId);
                if ($board !== null && ! PermissionResolver::can($actor, $key, $board)) {
                    return false;
                }
            }

            // 2. Private boards configured via 'deny' overrides on other groups (where $group retains access
            //    via global allow or parent inheritance): ensure $group cannot grant board.view / board.read_threads
            //    on any restricted board that $actor itself cannot view/read.
            $restrictedBoardIds = DB::table('board_permission_overrides')
                ->whereIn('permission_key', ['board.view', 'board.read_threads'])
                ->distinct()
                ->pluck('board_id');

            if ($restrictedBoardIds->isNotEmpty()) {
                $probeUser = new User([
                    'user_group_id' => $group->id,
                    'is_admin' => false,
                    'is_banned' => false,
                    'is_approved' => true,
                ]);
                $probeUser->id = 0;

                foreach ($restrictedBoardIds as $boardId) {
                    $boardId = (int) $boardId;
                    $board = $boardCache[$boardId] ??= Board::query()->find($boardId);
                    if ($board === null) {
                        continue;
                    }
                    foreach (['board.view', 'board.read_threads'] as $boardPerm) {
                        if (PermissionResolver::can($probeUser, $boardPerm, $board)
                            && ! PermissionResolver::can($actor, $boardPerm, $board)
                        ) {
                            return false;
                        }
                    }
                }
            }
        }

        // Legacy fallback when group has moderation/team flag without granular mod.* rows
        if ($group->can_moderate || $group->is_team) {
            $actorGroups = PermissionResolver::resolveUserGroups($actor);
            $actorIsMod = $actorGroups->contains(fn (UserGroup $g): bool => self::groupGrantsModeration($g));
            if (! $actorIsMod) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether $actor is allowed to manage (edit, password/email change, ban, unban, approve, delete, revoke sessions) $target.
     * Non-Super-Admins may never modify Super-Admins, other ACP-privileged accounts, or accounts holding higher privileges.
     */
    public static function canManageTarget(User $actor, User $target): bool
    {
        if ($actor->is_admin) {
            return true;
        }

        if ($target->is_admin) {
            return false;
        }

        if ($target->id === $actor->id) {
            return true;
        }

        if (PermissionResolver::can($target, 'admin.access')) {
            return false;
        }

        $targetGroups = PermissionResolver::resolveUserGroups($target);
        foreach ($targetGroups as $group) {
            if (self::groupGrantsAcpAccess($group) || ! self::canAssignGroup($actor, $group)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether $user is the last active, approved Super-Administrator.
     */
    public static function isLastActiveAdmin(User $user): bool
    {
        if (! $user->is_admin) {
            return false;
        }

        return User::query()
            ->where('is_admin', true)
            ->where('is_banned', false)
            ->where('is_approved', true)
            ->where('id', '!=', $user->id)
            ->doesntExist();
    }
}
