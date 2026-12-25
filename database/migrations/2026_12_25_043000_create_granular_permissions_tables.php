<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_group_memberships')) {
            Schema::create('user_group_memberships', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_group_id')->constrained('user_groups')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['user_id', 'user_group_id']);
            });
        }

        if (! Schema::hasTable('group_permissions')) {
            Schema::create('group_permissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_group_id')->constrained('user_groups')->cascadeOnDelete();
                $table->string('permission_key', 96)->index();
                $table->string('value', 16); // 'allow' | 'deny'
                $table->timestamps();
                $table->unique(['user_group_id', 'permission_key']);
            });
        }

        if (! Schema::hasTable('board_permission_overrides')) {
            Schema::create('board_permission_overrides', function (Blueprint $table) {
                $table->id();
                $table->foreignId('board_id')->constrained('boards')->cascadeOnDelete();
                $table->foreignId('user_group_id')->constrained('user_groups')->cascadeOnDelete();
                $table->string('permission_key', 96)->index();
                $table->string('value', 16); // 'allow' | 'deny'
                $table->timestamps();
                $table->unique(['board_id', 'user_group_id', 'permission_key'], 'board_group_perm_unique');
            });
        }

        if (! Schema::hasTable('group_limits')) {
            Schema::create('group_limits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_group_id')->constrained('user_groups')->cascadeOnDelete();
                $table->string('limit_key', 96)->index();
                $table->integer('value')->nullable(); // null = inherit/default, -1 = unlimited, >= 0 = explicit limit
                $table->timestamps();
                $table->unique(['user_group_id', 'limit_key']);
            });
        }

        $this->backfillFromLegacyColumns();
    }

    public function down(): void
    {
        Schema::dropIfExists('group_limits');
        Schema::dropIfExists('board_permission_overrides');
        Schema::dropIfExists('group_permissions');
        Schema::dropIfExists('user_group_memberships');
    }

    protected function backfillFromLegacyColumns(): void
    {
        if (! Schema::hasTable('user_groups')) {
            return;
        }

        $now = now();
        $groups = DB::table('user_groups')->get();

        foreach ($groups as $g) {
            $isGuest = str_contains(mb_strtolower((string) $g->title), 'gast') || str_contains(mb_strtolower((string) $g->title), 'gäste');
            $grants = [];

            if (! empty($g->can_view_board)) {
                $grants = array_merge($grants, [
                    'general.enter_forum',
                    'board.view',
                    'board.read_threads',
                    'general.search',
                    'general.view_members',
                    'general.view_profiles',
                    'general.view_team',
                    'attachment.download',
                    'attachment.view_images',
                    'module.thanks.view',
                    'module.shoutbox.view',
                    'module.calendar.view',
                    'module.awards.view',
                ]);
            }

            if (! empty($g->can_start_thread)) {
                $grants = array_merge($grants, [
                    'thread.create',
                    'thread.use_prefixes',
                    'poll.create',
                    'thread.rename_own',
                    'thread.close_own',
                    'post.mention_users',
                    'post.embed_links',
                    'post.embed_images',
                ]);
            }

            if (! empty($g->can_reply)) {
                $grants = array_merge($grants, [
                    'post.reply',
                    'post.report',
                    'post.mention_users',
                    'post.embed_links',
                    'post.embed_images',
                    'module.thanks.give',
                    'module.thanks.revoke',
                    'module.shoutbox.post',
                    'module.bookmarks.use',
                ]);
            }

            if (! empty($g->can_edit_own_posts)) {
                $grants = array_merge($grants, [
                    'post.edit_own',
                    'profile.avatar',
                    'profile.banner',
                    'profile.signature',
                ]);
            }

            if (! empty($g->can_delete_own_posts)) {
                $grants = array_merge($grants, [
                    'post.delete_own',
                    'thread.delete_own',
                    'attachment.delete_own',
                ]);
            }

            if (! empty($g->can_upload_attachments)) {
                $grants[] = 'attachment.upload';
            }

            if (! empty($g->can_use_pm) && ! $isGuest) {
                $grants = array_merge($grants, [
                    'pm.access',
                    'pm.send',
                    'pm.receive',
                    'pm.reply',
                ]);
            }

            if (! empty($g->can_vote_polls)) {
                $grants[] = 'poll.vote';
            }

            if (! empty($g->can_moderate)) {
                $grants = array_merge($grants, [
                    'mod.pin',
                    'mod.close',
                    'mod.move',
                    'mod.merge',
                    'mod.split',
                    'mod.edit_posts',
                    'mod.delete_posts',
                    'mod.warn',
                    'mod.ban',
                    'mod.reports',
                    'mod.trash',
                    'mod.logs',
                    'module.shoutbox.moderate',
                    'module.calendar.create',
                    'module.calendar.manage',
                ]);
            }

            if (! empty($g->can_access_acp)) {
                $grants = array_merge($grants, [
                    'general.bypass_maintenance',
                    'profile.custom_title',
                    'admin.access',
                    'admin.boards',
                    'admin.users',
                    'admin.groups',
                    'admin.permissions',
                    'admin.modules',
                    'admin.styles',
                    'admin.smilies',
                    'admin.settings',
                    'admin.logs',
                    'module.awards.grant',
                    'module.awards.manage',
                ]);
            }

            foreach (array_values(array_unique($grants)) as $key) {
                DB::table('group_permissions')->insertOrIgnore([
                    'user_group_id' => $g->id,
                    'permission_key' => $key,
                    'value' => 'allow',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (Schema::hasTable('board_group_permissions')) {
            $overrides = DB::table('board_group_permissions')->get();
            foreach ($overrides as $ov) {
                $map = [
                    'can_view' => ['board.view', 'board.read_threads'],
                    'can_start_thread' => ['thread.create'],
                    'can_reply' => ['post.reply'],
                ];
                foreach ($map as $col => $keys) {
                    if ($ov->{$col} === null) {
                        continue;
                    }
                    $val = $ov->{$col} ? 'allow' : 'deny';
                    foreach ($keys as $permKey) {
                        DB::table('board_permission_overrides')->insertOrIgnore([
                            'board_id' => $ov->board_id,
                            'user_group_id' => $ov->user_group_id,
                            'permission_key' => $permKey,
                            'value' => $val,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }
    }
};
