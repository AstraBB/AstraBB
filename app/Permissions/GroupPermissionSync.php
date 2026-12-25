<?php

namespace App\Permissions;

use App\Models\Board;
use App\Models\BoardGroupPermission;
use App\Models\UserGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GroupPermissionSync
{
    /**
     * Save tri-state global permissions ('allow'|'deny'|'unset') and numeric limits for a UserGroup,
     * and keep legacy boolean columns synchronized for backwards compatibility.
     *
     * @param  array<string, string>  $permissions  [permission_key => 'allow'|'deny'|'unset']
     * @param  array<string, mixed>  $limits  [limit_key => ''|'unlimited'|numeric]
     * @return array{changed_permissions: list<string>, changed_limits: list<string>}
     */
    public static function syncGroup(UserGroup $group, array $permissions, array $limits = []): array
    {
        $catalog = PermissionRegistry::all();
        $now = now();
        $changedPerms = [];

        if (Schema::hasTable('group_permissions')) {
            $existing = DB::table('group_permissions')
                ->where('user_group_id', $group->id)
                ->pluck('value', 'permission_key')
                ->all();

            foreach ($catalog as $key => $meta) {
                if (! array_key_exists($key, $permissions)) {
                    continue;
                }
                $val = (string) $permissions[$key];
                $prev = $existing[$key] ?? 'unset';
                $normalized = in_array($val, ['allow', 'deny'], true) ? $val : 'unset';

                if ($prev !== $normalized) {
                    $changedPerms[] = "{$key}: {$prev} → {$normalized}";
                }

                if ($normalized === 'unset') {
                    DB::table('group_permissions')
                        ->where('user_group_id', $group->id)
                        ->where('permission_key', $key)
                        ->delete();
                } else {
                    DB::table('group_permissions')->updateOrInsert(
                        ['user_group_id' => $group->id, 'permission_key' => $key],
                        ['value' => $normalized, 'updated_at' => $now, 'created_at' => $now]
                    );
                }
            }
        }

        // Keep legacy boolean columns synchronized so legacy queries/displays stay accurate
        $current = Schema::hasTable('group_permissions')
            ? DB::table('group_permissions')->where('user_group_id', $group->id)->pluck('value', 'permission_key')->all()
            : [];

        $isAllow = static fn (string $k): bool => ($current[$k] ?? null) === 'allow';
        $hasAnyMod = $isAllow('mod.pin') || $isAllow('mod.close') || $isAllow('mod.move')
            || $isAllow('mod.merge') || $isAllow('mod.split') || $isAllow('mod.edit_posts')
            || $isAllow('mod.delete_posts') || $isAllow('mod.warn') || $isAllow('mod.ban')
            || $isAllow('mod.reports') || $isAllow('mod.trash');

        $group->forceFill([
            'can_view_board' => $isAllow('board.view') || $isAllow('board.read_threads'),
            'can_start_thread' => $isAllow('thread.create'),
            'can_reply' => $isAllow('post.reply'),
            'can_edit_own_posts' => $isAllow('post.edit_own'),
            'can_delete_own_posts' => $isAllow('post.delete_own'),
            'can_upload_attachments' => $isAllow('attachment.upload'),
            'can_use_pm' => $isAllow('pm.access'),
            'can_vote_polls' => $isAllow('poll.vote'),
            'can_moderate' => $hasAnyMod,
            'can_access_acp' => $isAllow('admin.access'),
        ])->saveQuietly();

        // Sync numeric group limits
        $changedLimits = [];
        if (Schema::hasTable('group_limits') && $limits !== []) {
            $limitSpecs = PermissionRegistry::limits();
            $existingLimits = DB::table('group_limits')
                ->where('user_group_id', $group->id)
                ->pluck('value', 'limit_key')
                ->all();

            foreach ($limitSpecs as $lKey => $spec) {
                if (! array_key_exists($lKey, $limits)) {
                    continue;
                }
                $raw = $limits[$lKey];
                $mode = is_array($raw) ? (string) ($raw['mode'] ?? 'inherit') : (string) $raw;
                $num = is_array($raw) ? ($raw['value'] ?? null) : null;

                $stored = null;
                if ($mode === 'unlimited' && $spec['allow_unlimited']) {
                    $stored = -1;
                } elseif ($mode === 'custom' && $num !== null && $num !== '') {
                    $stored = max($spec['min'], min($spec['max'], (int) $num));
                } elseif (is_numeric($raw)) {
                    $intVal = (int) $raw;
                    $stored = $intVal === -1 && $spec['allow_unlimited']
                        ? -1
                        : max($spec['min'], min($spec['max'], $intVal));
                }

                $prev = array_key_exists($lKey, $existingLimits) ? $existingLimits[$lKey] : null;
                if ($prev !== $stored) {
                    $changedLimits[] = "{$lKey}: ".($prev ?? 'Standard').' → '.($stored ?? 'Standard');
                }

                if ($stored === null) {
                    DB::table('group_limits')
                        ->where('user_group_id', $group->id)
                        ->where('limit_key', $lKey)
                        ->delete();
                } else {
                    DB::table('group_limits')->updateOrInsert(
                        ['user_group_id' => $group->id, 'limit_key' => $lKey],
                        ['value' => $stored, 'updated_at' => $now, 'created_at' => $now]
                    );
                }
            }
        }

        PermissionResolver::flushCache();

        return [
            'changed_permissions' => $changedPerms,
            'changed_limits' => $changedLimits,
        ];
    }

    /**
     * Save tri-state board overrides ('allow'|'deny'|'inherit') for a single board & group.
     *
     * @param  array<string, string>  $overrides
     */
    public static function syncBoardGroupOverrides(Board $board, UserGroup $group, array $overrides): void
    {
        $boardPerms = PermissionRegistry::boardScoped();
        $now = now();

        if (Schema::hasTable('board_permission_overrides')) {
            foreach ($boardPerms as $key => $meta) {
                if (! array_key_exists($key, $overrides)) {
                    continue;
                }
                $val = (string) $overrides[$key];
                if ($val === 'allow' || $val === 'deny') {
                    DB::table('board_permission_overrides')->updateOrInsert(
                        [
                            'board_id' => $board->id,
                            'user_group_id' => $group->id,
                            'permission_key' => $key,
                        ],
                        ['value' => $val, 'updated_at' => $now, 'created_at' => $now]
                    );
                } else {
                    DB::table('board_permission_overrides')
                        ->where('board_id', $board->id)
                        ->where('user_group_id', $group->id)
                        ->where('permission_key', $key)
                        ->delete();
                }
            }

            // Keep legacy BoardGroupPermission synchronized
            $current = DB::table('board_permission_overrides')
                ->where('board_id', $board->id)
                ->where('user_group_id', $group->id)
                ->pluck('value', 'permission_key')
                ->all();

            $toTri = static fn (string $k): ?bool => match ($current[$k] ?? null) {
                'allow' => true,
                'deny' => false,
                default => null,
            };

            $canView = $toTri('board.view');
            $canStart = $toTri('thread.create');
            $canReply = $toTri('post.reply');

            if ($canView === null && $canStart === null && $canReply === null) {
                BoardGroupPermission::query()
                    ->where('board_id', $board->id)
                    ->where('user_group_id', $group->id)
                    ->delete();
            } else {
                BoardGroupPermission::query()->updateOrCreate(
                    ['board_id' => $board->id, 'user_group_id' => $group->id],
                    [
                        'can_view' => $canView,
                        'can_start_thread' => $canStart,
                        'can_reply' => $canReply,
                    ]
                );
            }
        }

        PermissionResolver::flushCache();
    }

    /**
     * Preset permission arrays for quick group creation profiles.
     *
     * @return array<string, string>
     */
    public static function presetPermissions(string $profile): array
    {
        return match ($profile) {
            'member' => array_fill_keys([
                'general.enter_forum', 'board.view', 'board.read_threads', 'general.search',
                'general.view_members', 'general.view_profiles', 'general.view_team',
                'thread.create', 'post.reply', 'post.edit_own', 'thread.rename_own', 'thread.close_own',
                'thread.use_prefixes', 'poll.create', 'poll.vote', 'post.report', 'post.mention_users',
                'post.embed_links', 'post.embed_images',
                'attachment.upload', 'attachment.download', 'attachment.view_images', 'attachment.delete_own',
                'profile.avatar', 'profile.banner', 'profile.signature',
                'pm.access', 'pm.send', 'pm.receive', 'pm.reply',
                'module.thanks.view', 'module.thanks.give', 'module.thanks.revoke',
                'module.shoutbox.view', 'module.shoutbox.post', 'module.calendar.view',
                'module.awards.view', 'module.bookmarks.use',
            ], 'allow'),
            'moderator' => array_fill_keys([
                'general.enter_forum', 'board.view', 'board.read_threads', 'general.search',
                'general.view_members', 'general.view_profiles', 'general.view_team',
                'thread.create', 'post.reply', 'post.edit_own', 'post.delete_own',
                'thread.rename_own', 'thread.delete_own', 'thread.close_own',
                'thread.use_prefixes', 'poll.create', 'poll.vote', 'post.report', 'post.mention_users',
                'post.embed_links', 'post.embed_images',
                'attachment.upload', 'attachment.download', 'attachment.view_images', 'attachment.delete_own',
                'profile.avatar', 'profile.banner', 'profile.signature', 'profile.custom_title',
                'pm.access', 'pm.send', 'pm.receive', 'pm.reply',
                'mod.pin', 'mod.close', 'mod.move', 'mod.merge', 'mod.split',
                'mod.edit_posts', 'mod.delete_posts', 'mod.warn', 'mod.reports', 'mod.trash', 'mod.logs',
                'module.thanks.view', 'module.thanks.give', 'module.thanks.revoke',
                'module.shoutbox.view', 'module.shoutbox.post', 'module.shoutbox.moderate',
                'module.calendar.view', 'module.calendar.create', 'module.calendar.manage',
                'module.awards.view', 'module.bookmarks.use',
            ], 'allow'),
            'guest' => array_fill_keys([
                'general.enter_forum', 'board.view', 'board.read_threads', 'general.search',
                'general.view_members', 'general.view_profiles', 'general.view_team',
                'attachment.download', 'attachment.view_images',
                'module.thanks.view', 'module.shoutbox.view', 'module.calendar.view', 'module.awards.view',
            ], 'allow'),
            default => [], // 'neutral' -> all unset (ideal for additive roles like Entwickler/Supporter)
        };
    }

    /**
     * Populate granular permissions for a newly seeded group from its legacy boolean columns.
     */
    public static function seedFromLegacyBooleans(UserGroup $group): void
    {
        $isGuest = str_contains(mb_strtolower($group->title), 'gast') || str_contains(mb_strtolower($group->title), 'gäste');
        $perms = [];

        if ($group->can_view_board) {
            foreach (static::presetPermissions('guest') as $k => $v) {
                $perms[$k] = $v;
            }
        }
        if ($group->can_start_thread) {
            foreach (['thread.create', 'thread.use_prefixes', 'poll.create', 'thread.rename_own', 'thread.close_own', 'post.mention_users', 'post.embed_links', 'post.embed_images'] as $k) {
                $perms[$k] = 'allow';
            }
        }
        if ($group->can_reply) {
            foreach (['post.reply', 'post.report', 'post.mention_users', 'post.embed_links', 'post.embed_images', 'module.thanks.give', 'module.thanks.revoke', 'module.shoutbox.post', 'module.bookmarks.use'] as $k) {
                $perms[$k] = 'allow';
            }
        }
        if ($group->can_edit_own_posts) {
            foreach (['post.edit_own', 'profile.avatar', 'profile.banner', 'profile.signature'] as $k) {
                $perms[$k] = 'allow';
            }
        }
        if ($group->can_delete_own_posts) {
            foreach (['post.delete_own', 'thread.delete_own', 'attachment.delete_own'] as $k) {
                $perms[$k] = 'allow';
            }
        }
        if ($group->can_upload_attachments) {
            $perms['attachment.upload'] = 'allow';
        }
        if ($group->can_use_pm && ! $isGuest) {
            foreach (['pm.access', 'pm.send', 'pm.receive', 'pm.reply'] as $k) {
                $perms[$k] = 'allow';
            }
        }
        if ($group->can_vote_polls) {
            $perms['poll.vote'] = 'allow';
        }
        if ($group->can_moderate) {
            foreach (['mod.pin', 'mod.close', 'mod.move', 'mod.merge', 'mod.split', 'mod.edit_posts', 'mod.delete_posts', 'mod.warn', 'mod.ban', 'mod.reports', 'mod.trash', 'mod.logs', 'module.shoutbox.moderate', 'module.calendar.create', 'module.calendar.manage'] as $k) {
                $perms[$k] = 'allow';
            }
        }
        if ($group->can_access_acp) {
            foreach ([
                'general.bypass_maintenance', 'profile.custom_title', 'admin.access', 'admin.boards',
                'admin.users', 'admin.groups', 'admin.permissions', 'admin.modules', 'admin.styles',
                'admin.smilies', 'admin.settings', 'admin.logs', 'admin.updates',
                'admin.pages.view', 'admin.pages.create', 'admin.pages.edit', 'admin.pages.publish',
                'admin.pages.delete', 'admin.pages.restore', 'admin.pages.revisions',
                'admin.media.view', 'admin.media.upload', 'admin.media.delete', 'admin.navigation.manage',
                'admin.faq.view', 'admin.faq.edit', 'admin.faq.publish',
                'admin.faq.delete', 'admin.faq.categories', 'admin.faq.settings',
                'module.awards.grant', 'module.awards.manage',
            ] as $k) {
                $perms[$k] = 'allow';
            }
        }

        static::syncGroup($group, $perms);
    }
}
