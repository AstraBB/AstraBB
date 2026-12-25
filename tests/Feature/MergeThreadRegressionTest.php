<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\Post;
use App\Models\Thread;
use App\Models\ThreadRating;
use App\Models\ThreadRead;
use App\Models\ThreadSubscription;
use App\Models\User;
use App\Models\UserGroup;
use App\Permissions\GroupPermissionSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MergeThreadRegressionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $memberA;

    private User $memberB;

    private Board $boardA;

    private Board $boardB;

    protected function setUp(): void
    {
        parent::setUp();

        $adminGroup = UserGroup::create([
            'title' => 'Administratoren',
            'badge_color' => '#dc2626',
            'sort_order' => 1,
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_moderate' => true,
            'can_access_acp' => true,
        ]);

        $memberGroup = UserGroup::create([
            'title' => 'Mitglieder',
            'badge_color' => '#2563eb',
            'sort_order' => 5,
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
        ]);

        $this->admin = User::factory()->create([
            'name' => 'MergeAdmin',
            'user_group_id' => $adminGroup->id,
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $this->memberA = User::factory()->create([
            'name' => 'MemberA',
            'user_group_id' => $memberGroup->id,
            'is_approved' => true,
        ]);

        $this->memberB = User::factory()->create([
            'name' => 'MemberB',
            'user_group_id' => $memberGroup->id,
            'is_approved' => true,
        ]);

        $category = Board::create([
            'title' => 'Kategorie',
            'is_category' => true,
            'sort_order' => 1,
        ]);

        $this->boardA = Board::create([
            'parent_id' => $category->id,
            'title' => 'Quellforum',
            'is_category' => false,
            'sort_order' => 1,
        ]);

        $this->boardB = Board::create([
            'parent_id' => $category->id,
            'title' => 'Zielforum',
            'is_category' => false,
            'sort_order' => 2,
        ]);
    }

    public function test_merge_preserves_soft_deleted_posts_without_restoring_them_and_transfers_poll_subscriptions_ratings_and_reads(): void
    {
        $source = Thread::create([
            'board_id' => $this->boardA->id,
            'user_id' => $this->memberA->id,
            'title' => 'Quellthema',
            'last_post_at' => now(),
        ]);
        $target = Thread::create([
            'board_id' => $this->boardB->id,
            'user_id' => $this->memberB->id,
            'title' => 'Zielthema',
            'last_post_at' => now(),
        ]);

        $activeSourcePost = Post::create([
            'thread_id' => $source->id,
            'user_id' => $this->memberA->id,
            'body' => 'Aktiver Quellbeitrag',
        ]);
        $trashedSourcePost = Post::create([
            'thread_id' => $source->id,
            'user_id' => $this->memberA->id,
            'body' => 'Gelöschter Quellbeitrag im Papierkorb',
            'deleted_by_user_id' => $this->admin->id,
        ]);
        $trashedSourcePost->delete();

        Post::create([
            'thread_id' => $target->id,
            'user_id' => $this->memberB->id,
            'body' => 'Aktiver Zielbeitrag',
        ]);

        // Poll + option + vote on source thread (target has no poll)
        $poll = Poll::create([
            'thread_id' => $source->id,
            'question' => 'Welche Option?',
        ]);
        $opt = PollOption::create([
            'poll_id' => $poll->id,
            'label' => 'Option A',
            'votes_count' => 1,
            'sort_order' => 1,
        ]);
        PollVote::create([
            'poll_id' => $poll->id,
            'poll_option_id' => $opt->id,
            'user_id' => $this->memberA->id,
        ]);

        // Subscriptions: memberA subscribed to source only, memberB subscribed to BOTH
        ThreadSubscription::create(['user_id' => $this->memberA->id, 'thread_id' => $source->id]);
        ThreadSubscription::create(['user_id' => $this->memberB->id, 'thread_id' => $source->id]);
        ThreadSubscription::create(['user_id' => $this->memberB->id, 'thread_id' => $target->id]);

        // Ratings: memberA rated source (8), memberB rated source (4) and target (10) -> target keeps memberB=10 and gains memberA=8 (avg 9.0)
        ThreadRating::create(['user_id' => $this->memberA->id, 'thread_id' => $source->id, 'rating' => 8]);
        ThreadRating::create(['user_id' => $this->memberB->id, 'thread_id' => $source->id, 'rating' => 4]);
        ThreadRating::create(['user_id' => $this->memberB->id, 'thread_id' => $target->id, 'rating' => 10]);

        // Reads: memberA read source only, memberB read source MORE recently than target
        $older = now()->subHours(2);
        $newer = now()->subMinutes(5);
        ThreadRead::create(['user_id' => $this->memberA->id, 'thread_id' => $source->id, 'read_at' => $newer]);
        ThreadRead::create(['user_id' => $this->memberB->id, 'thread_id' => $source->id, 'read_at' => $newer]);
        ThreadRead::create(['user_id' => $this->memberB->id, 'thread_id' => $target->id, 'read_at' => $older]);

        $this->actingAs($this->admin)
            ->post(route('mod.thread.merge', $source), ['target_thread_id' => $target->id])
            ->assertRedirect(route('forum.thread', $target));

        // Source thread completely removed (no empty ghost thread)
        $this->assertDatabaseMissing('threads', ['id' => $source->id]);

        // Active post transferred
        $this->assertSame($target->id, $activeSourcePost->fresh()->thread_id);

        // Soft-deleted post transferred AND still soft-deleted (NOT restored, NOT cascade-deleted!)
        $trashedAfter = Post::withTrashed()->find($trashedSourcePost->id);
        $this->assertNotNull($trashedAfter);
        $this->assertSame($target->id, $trashedAfter->thread_id);
        $this->assertTrue($trashedAfter->trashed());
        $this->assertSame($this->admin->id, $trashedAfter->deleted_by_user_id);

        // Poll, option & vote preserved on target thread
        $this->assertDatabaseHas('polls', ['id' => $poll->id, 'thread_id' => $target->id]);
        $this->assertDatabaseHas('poll_options', ['id' => $opt->id, 'poll_id' => $poll->id, 'votes_count' => 1]);
        $this->assertDatabaseHas('poll_votes', ['poll_id' => $poll->id, 'user_id' => $this->memberA->id]);

        // Subscriptions merged without duplicates
        $this->assertDatabaseHas('thread_subscriptions', ['user_id' => $this->memberA->id, 'thread_id' => $target->id]);
        $this->assertDatabaseHas('thread_subscriptions', ['user_id' => $this->memberB->id, 'thread_id' => $target->id]);
        $this->assertSame(2, ThreadSubscription::where('thread_id', $target->id)->count());

        // Ratings merged without duplicates & recalculated (8 + 10) / 2 = 9.0
        $this->assertDatabaseHas('thread_ratings', ['user_id' => $this->memberA->id, 'thread_id' => $target->id, 'rating' => 8]);
        $this->assertDatabaseHas('thread_ratings', ['user_id' => $this->memberB->id, 'thread_id' => $target->id, 'rating' => 10]);
        $this->assertSame(2, $target->fresh()->rating_count);
        $this->assertEquals(9.0, (float) $target->fresh()->rating_avg);

        // Reads transferred & newest timestamp preserved
        $this->assertDatabaseHas('thread_reads', ['user_id' => $this->memberA->id, 'thread_id' => $target->id]);
        $memberBRead = ThreadRead::where('user_id', $this->memberB->id)->where('thread_id', $target->id)->firstOrFail();
        $this->assertTrue($memberBRead->read_at->greaterThanOrEqualTo($newer->subSecond()));
    }

    public function test_merge_is_rejected_cleanly_when_both_threads_have_a_poll(): void
    {
        $source = Thread::create([
            'board_id' => $this->boardA->id,
            'user_id' => $this->memberA->id,
            'title' => 'Umfrage-Thema 1',
            'last_post_at' => now(),
        ]);
        $target = Thread::create([
            'board_id' => $this->boardA->id,
            'user_id' => $this->memberB->id,
            'title' => 'Umfrage-Thema 2',
            'last_post_at' => now(),
        ]);

        $post1 = Post::create(['thread_id' => $source->id, 'user_id' => $this->memberA->id, 'body' => 'Post 1']);
        Post::create(['thread_id' => $target->id, 'user_id' => $this->memberB->id, 'body' => 'Post 2']);

        $poll1 = Poll::create(['thread_id' => $source->id, 'question' => 'Umfrage 1?']);
        $poll2 = Poll::create(['thread_id' => $target->id, 'question' => 'Umfrage 2?']);

        $this->actingAs($this->admin)
            ->post(route('mod.thread.merge', $source), ['target_thread_id' => $target->id])
            ->assertSessionHasErrors('target_thread_id');

        // Nothing modified, zero data lost
        $this->assertDatabaseHas('threads', ['id' => $source->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('threads', ['id' => $target->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('polls', ['id' => $poll1->id, 'thread_id' => $source->id]);
        $this->assertDatabaseHas('polls', ['id' => $poll2->id, 'thread_id' => $target->id]);
        $this->assertSame($source->id, $post1->fresh()->thread_id);
    }

    public function test_merge_enforces_granular_mod_merge_permission_on_both_source_and_target_board(): void
    {
        $modGroup = UserGroup::create([
            'title' => 'Teil-Moderatoren',
            'badge_color' => '#0891b2',
            'sort_order' => 3,
            'can_view_board' => true,
            'can_moderate' => true,
        ]);
        // Group has global mod.merge = unset (only board-specific grants)
        GroupPermissionSync::syncGroup($modGroup, [
            'board.view' => 'allow',
            'mod.merge' => 'unset',
        ]);

        $mod = User::factory()->create([
            'name' => 'ScopedMod',
            'user_group_id' => $modGroup->id,
            'is_admin' => false,
            'is_approved' => true,
        ]);

        $source = Thread::create([
            'board_id' => $this->boardA->id,
            'user_id' => $this->memberA->id,
            'title' => 'Quellthema Scoped',
            'last_post_at' => now(),
        ]);
        $target = Thread::create([
            'board_id' => $this->boardB->id,
            'user_id' => $this->memberB->id,
            'title' => 'Zielthema Scoped',
            'last_post_at' => now(),
        ]);
        Post::create(['thread_id' => $source->id, 'user_id' => $this->memberA->id, 'body' => 'Quellpost']);
        Post::create(['thread_id' => $target->id, 'user_id' => $this->memberB->id, 'body' => 'Zielpost']);

        // 1. Grant mod.merge ONLY on source board (boardA), NOT target board (boardB) -> 403!
        DB::table('board_permission_overrides')->insert([
            'board_id' => $this->boardA->id,
            'user_group_id' => $modGroup->id,
            'permission_key' => 'mod.merge',
            'value' => 'allow',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        \App\Permissions\PermissionResolver::flushCache();

        $this->actingAs($mod)
            ->post(route('mod.thread.merge', $source), ['target_thread_id' => $target->id])
            ->assertForbidden();
        $this->assertDatabaseHas('threads', ['id' => $source->id]);

        // 2. Grant mod.merge ONLY on target board (boardB), revoke on source board (boardA) -> 403!
        DB::table('board_permission_overrides')->where('board_id', $this->boardA->id)->delete();
        DB::table('board_permission_overrides')->insert([
            'board_id' => $this->boardB->id,
            'user_group_id' => $modGroup->id,
            'permission_key' => 'mod.merge',
            'value' => 'allow',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        \App\Permissions\PermissionResolver::flushCache();

        $this->actingAs($mod)
            ->post(route('mod.thread.merge', $source), ['target_thread_id' => $target->id])
            ->assertForbidden();
        $this->assertDatabaseHas('threads', ['id' => $source->id]);

        // 3. Grant mod.merge on BOTH source and target boards -> succeeds!
        DB::table('board_permission_overrides')->insert([
            'board_id' => $this->boardA->id,
            'user_group_id' => $modGroup->id,
            'permission_key' => 'mod.merge',
            'value' => 'allow',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        \App\Permissions\PermissionResolver::flushCache();

        $this->actingAs($mod)
            ->post(route('mod.thread.merge', $source), ['target_thread_id' => $target->id])
            ->assertRedirect(route('forum.thread', $target));
        $this->assertDatabaseMissing('threads', ['id' => $source->id]);
    }
}
