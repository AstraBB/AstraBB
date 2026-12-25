<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use App\Permissions\GroupPermissionSync;
use App\Permissions\PermissionResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GranularPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function makeGroup(string $title, array $overrides = [], array $granular = [], array $limits = []): UserGroup
    {
        $group = UserGroup::create(array_merge([
            'title' => $title,
            'singular_title' => $title,
            'badge_color' => '#2563eb',
            'badge_color_dark' => '#60a5fa',
            'sort_order' => 10,
            'can_view_board' => true,
            'can_start_thread' => false,
            'can_reply' => false,
            'can_edit_own_post' => false,
            'can_delete_own_post' => false,
            'can_upload_attachments' => false,
            'can_use_pm' => false,
            'can_vote_poll' => false,
            'can_moderate' => false,
            'can_access_acp' => false,
            'show_on_team_page' => false,
        ], $overrides));

        if ($granular !== [] || $limits !== []) {
            GroupPermissionSync::syncGroup($group, $granular, $limits);
        }

        return $group;
    }

    protected function makeUser(UserGroup $group, array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'User_'.uniqid(),
            'email' => uniqid('u').'@example.test',
            'password' => bcrypt('password123'),
            'user_group_id' => $group->id,
            'is_admin' => false,
            'is_banned' => false,
            'is_approved' => true,
        ], $overrides));
    }

    public function test_multi_group_neutral_plus_allow_grants_and_explicit_deny_overrides_allow(): void
    {
        $baseGroup = $this->makeGroup('Basis', [], [
            'general.enter_forum' => 'allow',
            'board.view' => 'allow',
            'board.read_threads' => 'allow',
            'thread.create' => 'unset',
        ]);
        $vipGroup = $this->makeGroup('VIP', [], [
            'thread.create' => 'allow',
        ]);
        $restrictedGroup = $this->makeGroup('Schreibsperre', [], [
            'thread.create' => 'deny',
        ]);

        $user = $this->makeUser($baseGroup);
        $this->assertFalse($user->canPermission('thread.create'));

        // Neutral base + allow secondary -> allowed
        DB::table('user_group_memberships')->insert([
            'user_id' => $user->id,
            'user_group_id' => $vipGroup->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        PermissionResolver::flushCache();

        $decision = PermissionResolver::explain($user, 'thread.create');
        $this->assertTrue($decision->allowed);
        $this->assertSame('VIP', $decision->sourceGroup);

        // Add explicit deny group -> denied
        DB::table('user_group_memberships')->insert([
            'user_id' => $user->id,
            'user_group_id' => $restrictedGroup->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        PermissionResolver::flushCache();

        $denied = PermissionResolver::explain($user, 'thread.create');
        $this->assertFalse($denied->allowed);
        $this->assertSame('Schreibsperre', $denied->sourceGroup);
    }

    public function test_board_and_category_inheritance_and_local_override(): void
    {
        $memberGroup = $this->makeGroup('Mitglieder', [], [
            'general.enter_forum' => 'allow',
            'board.view' => 'allow',
            'board.read_threads' => 'allow',
            'thread.create' => 'unset',
        ]);
        $user = $this->makeUser($memberGroup);

        $category = Board::create([
            'title' => 'Community',
            'is_category' => true,
            'sort_order' => 1,
        ]);
        $forumA = Board::create([
            'parent_id' => $category->id,
            'title' => 'Forum A',
            'is_category' => false,
            'sort_order' => 1,
        ]);
        $subforumA1 = Board::create([
            'parent_id' => $forumA->id,
            'title' => 'Unterforum A1',
            'is_category' => false,
            'sort_order' => 1,
        ]);

        // Category allows thread.create -> subforum inherits allow
        GroupPermissionSync::syncBoardGroupOverrides($category, $memberGroup, [
            'thread.create' => 'allow',
        ]);
        $this->assertTrue($user->canPermission('thread.create', $forumA));
        $this->assertTrue($user->canPermission('thread.create', $subforumA1));

        // Forum A denies thread.create -> Forum A and Subforum A1 denied
        GroupPermissionSync::syncBoardGroupOverrides($forumA, $memberGroup, [
            'thread.create' => 'deny',
        ]);
        $this->assertFalse($user->canPermission('thread.create', $forumA));
        $this->assertFalse($user->canPermission('thread.create', $subforumA1));

        // Subforum A1 explicitly allows -> Subforum A1 allowed again, Forum A still denied
        GroupPermissionSync::syncBoardGroupOverrides($subforumA1, $memberGroup, [
            'thread.create' => 'allow',
        ]);
        $this->assertFalse($user->canPermission('thread.create', $forumA));
        $this->assertTrue($user->canPermission('thread.create', $subforumA1));
    }

    public function test_board_view_separated_from_board_read_threads(): void
    {
        $group = $this->makeGroup('Nur Übersicht', [], [
            'general.enter_forum' => 'allow',
            'board.view' => 'allow',
            'board.read_threads' => 'deny',
        ]);
        $user = $this->makeUser($group);

        $category = Board::create(['title' => 'Kat', 'is_category' => true, 'sort_order' => 1]);
        $board = Board::create(['parent_id' => $category->id, 'title' => 'Teaser-Forum', 'is_category' => false, 'sort_order' => 1]);
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $user->id, 'title' => 'Geheimes Thema', 'posts_count' => 1]);
        Post::create(['thread_id' => $thread->id, 'user_id' => $user->id, 'body' => 'Inhalt']);

        $this->assertTrue($board->userCan($user, 'board.view'));
        $this->assertFalse($board->userCan($user, 'board.read_threads'));

        // Board appears on index, but opening board or thread returns 403
        $this->actingAs($user)->get(route('forum.index'))->assertOk()->assertSee('Teaser-Forum');
        $this->actingAs($user)->get(route('forum.board', $board))->assertForbidden();
        $this->actingAs($user)->get(route('forum.thread', $thread))->assertForbidden();
    }

    public function test_local_moderator_in_board_a_cannot_moderate_board_b(): void
    {
        $group = $this->makeGroup('Bereichs-Mod', [], [
            'general.enter_forum' => 'allow',
            'board.view' => 'allow',
            'board.read_threads' => 'allow',
            'mod.close' => 'unset',
        ]);
        $mod = $this->makeUser($group);
        $author = $this->makeUser($group);

        $cat = Board::create(['title' => 'Kat', 'is_category' => true, 'sort_order' => 1]);
        $boardA = Board::create(['parent_id' => $cat->id, 'title' => 'Board A', 'is_category' => false, 'sort_order' => 1]);
        $boardB = Board::create(['parent_id' => $cat->id, 'title' => 'Board B', 'is_category' => false, 'sort_order' => 2]);

        $threadA = Thread::create(['board_id' => $boardA->id, 'user_id' => $author->id, 'title' => 'Thread A', 'posts_count' => 1]);
        $threadB = Thread::create(['board_id' => $boardB->id, 'user_id' => $author->id, 'title' => 'Thread B', 'posts_count' => 1]);

        GroupPermissionSync::syncBoardGroupOverrides($boardA, $group, [
            'mod.close' => 'allow',
        ]);

        // Allowed in Board A
        $this->actingAs($mod)
            ->post(route('mod.thread.close', $threadA))
            ->assertRedirect();
        $this->assertTrue((bool) $threadA->fresh()->is_closed);

        // Forbidden in Board B
        $this->actingAs($mod)
            ->post(route('mod.thread.close', $threadB))
            ->assertForbidden();
        $this->assertFalse((bool) $threadB->fresh()->is_closed);
    }

    public function test_delegated_acp_admin_without_users_or_styles_permission_gets_403(): void
    {
        $groupAdmin = $this->makeGroup('Gruppen-Verwalter', [
            'can_access_acp' => true,
        ], [
            'admin.access' => 'allow',
            'admin.groups' => 'allow',
            'admin.users' => 'deny',
            'admin.styles' => 'unset',
        ]);

        $delegated = $this->makeUser($groupAdmin);

        $this->actingAs($delegated)->get(route('acp.dashboard'))->assertOk();
        $this->actingAs($delegated)->get(route('acp.groups.index'))->assertOk();
        $this->actingAs($delegated)->get(route('acp.permissions.effective'))->assertOk();
        $this->actingAs($delegated)->get(route('acp.users.index'))->assertForbidden();
        $this->actingAs($delegated)->get(route('acp.styles.index'))->assertForbidden();
    }

    public function test_disabled_module_revokes_permission_without_losing_saved_group_value(): void
    {
        $group = $this->makeGroup('Mitglieder', [], [
            'general.enter_forum' => 'allow',
            'board.view' => 'allow',
            'board.read_threads' => 'allow',
            'thread.create' => 'allow',
            'poll.create' => 'allow',
            'poll.vote' => 'allow',
        ]);
        $user = $this->makeUser($group);

        Setting::setValue('feature_polls', '1');
        PermissionResolver::flushCache();
        $this->assertTrue($user->canPermission('poll.create'));
        $this->assertTrue($user->canPermission('poll.vote'));

        // Disable polls module
        Setting::setValue('feature_polls', '0');
        PermissionResolver::flushCache();

        $dec = PermissionResolver::explain($user, 'poll.create');
        $this->assertFalse($dec->allowed);
        $this->assertTrue($dec->moduleDisabled);
        $this->assertFalse($user->canPermission('poll.vote'));

        // Saved DB value must still be 'allow'
        $saved = DB::table('group_permissions')
            ->where('user_group_id', $group->id)
            ->where('permission_key', 'poll.create')
            ->value('value');
        $this->assertSame('allow', $saved);

        // Re-enable polls module -> permission works again
        Setting::setValue('feature_polls', '1');
        PermissionResolver::flushCache();
        $this->assertTrue($user->canPermission('poll.create'));
    }

    public function test_numeric_limits_resolve_most_generous_across_groups(): void
    {
        $g1 = $this->makeGroup('Standard', [], [], [
            'pm.max_stored' => 50,
            'post.min_interval' => 30,
        ]);
        $g2 = $this->makeGroup('Supporter', [], [], [
            'pm.max_stored' => 250,
            'post.min_interval' => 10,
        ]);
        $g3 = $this->makeGroup('Unlimited', [], [], [
            'pm.max_stored' => -1,
        ]);

        $user = $this->makeUser($g1);
        $this->assertSame(50, $user->permissionLimit('pm.max_stored'));
        $this->assertSame(30, $user->permissionLimit('post.min_interval'));

        // Add Supporter: higher max (250) and lower flood interval (10) win
        DB::table('user_group_memberships')->insert([
            'user_id' => $user->id,
            'user_group_id' => $g2->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        PermissionResolver::flushCache();
        $this->assertSame(250, $user->permissionLimit('pm.max_stored'));
        $this->assertSame(10, $user->permissionLimit('post.min_interval'));

        // Add Unlimited: -1 beats 250
        DB::table('user_group_memberships')->insert([
            'user_id' => $user->id,
            'user_group_id' => $g3->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        PermissionResolver::flushCache();
        $this->assertSame(-1, $user->permissionLimit('pm.max_stored'));
    }

    public function test_acp_group_create_two_colors_board_permissions_and_effective_inspector(): void
    {
        $adminGroup = $this->makeGroup('Administratoren', [
            'can_access_acp' => true,
            'can_moderate' => true,
        ], [
            'admin.access' => 'allow',
            'admin.groups' => 'allow',
            'admin.boards' => 'allow',
        ]);
        $admin = $this->makeUser($adminGroup, ['is_admin' => true]);

        $cat = Board::create(['title' => 'Allgemeines', 'is_category' => true, 'sort_order' => 1]);
        $board = Board::create(['parent_id' => $cat->id, 'title' => 'Diskussion', 'is_category' => false, 'sort_order' => 1]);

        // Create new group with 2 colors + singular title + preset
        $this->actingAs($admin)->post(route('acp.groups.store'), [
            'title' => 'Redakteure',
            'singular_title' => 'Redakteur',
            'badge_color' => '#0284c7',
            'badge_color_dark' => '#38bdf8',
            'sort_order' => 15,
            'is_team' => '1',
            'preset' => 'member',
        ])->assertRedirect();

        $created = UserGroup::where('title', 'Redakteure')->firstOrFail();
        $this->assertSame('#0284c7', $created->badge_color);
        $this->assertSame('#38bdf8', $created->badge_color_dark);
        $this->assertSame('Redakteur', $created->singular_title);
        $this->assertTrue((bool) $created->is_team);

        // Groups overview shows "Bearbeiten & Rechte"
        $this->actingAs($admin)->get(route('acp.groups.index'))
            ->assertOk()
            ->assertSee('Bearbeiten &amp; Rechte', false);

        // Edit group page renders granular sections + limits
        $this->actingAs($admin)->get(route('acp.groups.edit', $created))
            ->assertOk()
            ->assertSee('Eigene Themen umbenennen')
            ->assertSee('Grenzwerte');

        // Board permissions page + save + reset
        $this->actingAs($admin)->get(route('acp.boards.permissions', ['board' => $board, 'group_id' => $created->id]))
            ->assertOk()
            ->assertSee('Geerbter Wert');

        $this->actingAs($admin)->put(route('acp.boards.permissions.update', $board), [
            'user_group_id' => $created->id,
            'overrides' => [
                'thread.create' => 'deny',
                'board.read_threads' => 'allow',
            ],
        ])->assertRedirect();

        $this->assertSame('deny', DB::table('board_permission_overrides')
            ->where('board_id', $board->id)
            ->where('user_group_id', $created->id)
            ->where('permission_key', 'thread.create')
            ->value('value'));

        $this->actingAs($admin)->post(route('acp.boards.permissions.reset', $board), [
            'user_group_id' => $created->id,
        ])->assertRedirect();

        $this->assertSame(0, DB::table('board_permission_overrides')
            ->where('board_id', $board->id)
            ->where('user_group_id', $created->id)
            ->count());

        // Effective permissions inspector
        $this->actingAs($admin)->get(route('acp.permissions.effective', [
            'user_id' => $admin->id,
            'board_id' => $board->id,
        ]))->assertOk()->assertSee('Effektive Rechte prüfen')->assertSee('Owner / Root-Schutz');
    }
}
