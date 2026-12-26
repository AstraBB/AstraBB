<?php

namespace Tests\Feature;

use App\Awards\AwardService;
use App\Models\Award;
use App\Models\Board;
use App\Models\CalendarEvent;
use App\Models\CalendarEventRsvp;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserAward;
use App\Models\UserGroup;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditPhase3RegressionTest extends TestCase
{
    use RefreshDatabase;

    private function createMember(string $name = 'Member', bool $canMod = false): User
    {
        $group = UserGroup::create([
            'title' => 'Group '.$name.' '.uniqid(),
            'can_view_board' => true,
            'can_post' => true,
            'can_reply' => true,
            'can_start_thread' => true,
            'can_edit_own_posts' => true,
            'can_delete_own_posts' => true,
            'can_moderate' => $canMod,
        ]);

        return User::factory()->create([
            'name' => $name,
            'is_admin' => false,
            'user_group_id' => $group->id,
        ]);
    }

    private function activateAstraV1(): void
    {
        Style::create([
            'name' => 'AstraBB V1',
            'is_default' => true,
            'is_active' => true,
            'css_vars' => ['template_pack' => 'astra-v1'],
        ]);
    }

    public function test_thread_create_uses_central_editor_and_applies_board_template_only_on_fresh_draft(): void
    {
        $this->activateAstraV1();
        $member = $this->createMember('Alice');
        $cat = Board::create(['title' => 'Support', 'is_category' => true, 'sort_order' => 1]);
        $boardWithTemplate = Board::create([
            'title' => 'Fehlerberichte',
            'parent_id' => $cat->id,
            'is_category' => false,
            'sort_order' => 1,
            'thread_template' => "[b]Fehlerbeschreibung:[/b]\n\n[b]Version:[/b]",
        ]);
        $plainBoard = Board::create([
            'title' => 'Allgemein',
            'parent_id' => $cat->id,
            'is_category' => false,
            'sort_order' => 2,
        ]);

        // Board with template pre-fills template on fresh draft
        $res = $this->actingAs($member)->get(route('forum.thread.create', $boardWithTemplate));
        $res->assertOk();
        $res->assertSee('data-astra-editor', false);
        $res->assertSee('[b]Fehlerbeschreibung:[/b]');

        // Existing flashed old input is NEVER overwritten by template
        $resWithOld = $this->actingAs($member)
            ->withSession(['_old_input' => ['body' => 'Mein bereits geschriebener Text']])
            ->get(route('forum.thread.create', $boardWithTemplate));
        $resWithOld->assertOk();
        $resWithOld->assertSee('Mein bereits geschriebener Text');
        $resWithOld->assertDontSee('[b]Fehlerbeschreibung:[/b]');

        // Board without template does not inject template text
        $plainRes = $this->actingAs($member)->get(route('forum.thread.create', $plainBoard));
        $plainRes->assertOk();
        $plainRes->assertDontSee('[b]Fehlerbeschreibung:[/b]');
    }

    public function test_post_edit_history_enforces_visibility_and_thread_renders_multiquote(): void
    {
        $this->activateAstraV1();
        $author = $this->createMember('Author');
        $other = $this->createMember('Other');
        $mod = $this->createMember('Mod', true);

        $cat = Board::create(['title' => 'Cat', 'is_category' => true, 'sort_order' => 1]);
        $board = Board::create(['title' => 'Board', 'parent_id' => $cat->id, 'is_category' => false, 'sort_order' => 1]);
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $author->id, 'title' => 'Edit History Thread']);
        $post = Post::create(['thread_id' => $thread->id, 'user_id' => $author->id, 'body' => 'Neue Fassung', 'edited_at' => now()]);
        PostRevision::create([
            'post_id' => $post->id,
            'edited_by_user_id' => $author->id,
            'old_body' => 'Ursprüngliche Fassung',
            'edit_reason' => 'Tippfehler',
        ]);

        // Multi-quote controls present in thread view
        $threadRes = $this->actingAs($author)->get(route('forum.thread', $thread));
        $threadRes->assertOk();
        $threadRes->assertSee('ov1ToggleMultiQuote', false);
        $threadRes->assertSee('id="ov1-multiquote-bar"', false);

        // Default visibility: author_and_moderators
        $this->actingAs($author)->get(route('forum.post.revisions', $post))->assertOk()->assertSee('Ursprüngliche Fassung');
        $this->actingAs($mod)->get(route('forum.post.revisions', $post))->assertOk()->assertSee('Ursprüngliche Fassung');
        $this->actingAs($other)->get(route('forum.post.revisions', $post))->assertForbidden();

        // Restricted to moderators only
        Setting::setValue('post_history_visibility', 'moderators', 'general');
        $this->actingAs($author)->get(route('forum.post.revisions', $post))->assertForbidden();
        $this->actingAs($mod)->get(route('forum.post.revisions', $post))->assertOk();
    }

    public function test_best_answer_workflow_permissions_filter_and_deletion_cleanup(): void
    {
        $this->activateAstraV1();
        $author = $this->createMember('Frager');
        $helper = $this->createMember('Helfer');
        $stranger = $this->createMember('Fremder');

        $cat = Board::create(['title' => 'Support', 'is_category' => true, 'sort_order' => 1]);
        $supportBoard = Board::create([
            'title' => 'Hilfe',
            'parent_id' => $cat->id,
            'is_category' => false,
            'sort_order' => 1,
            'allow_best_answer' => true,
        ]);
        $normalBoard = Board::create([
            'title' => 'Smalltalk',
            'parent_id' => $cat->id,
            'is_category' => false,
            'sort_order' => 2,
            'allow_best_answer' => false,
        ]);

        $thread = Thread::create(['board_id' => $supportBoard->id, 'user_id' => $author->id, 'title' => 'Wie löse ich X?']);
        $qPost = Post::create(['thread_id' => $thread->id, 'user_id' => $author->id, 'body' => 'Frage']);
        $aPost = Post::create(['thread_id' => $thread->id, 'user_id' => $helper->id, 'body' => 'Lösung']);

        $normalThread = Thread::create(['board_id' => $normalBoard->id, 'user_id' => $author->id, 'title' => 'Smalltalk']);
        $normalPost = Post::create(['thread_id' => $normalThread->id, 'user_id' => $helper->id, 'body' => 'Hi']);

        // Disabled board rejects marking
        $this->actingAs($author)->post(route('forum.thread.best-answer', [$normalThread, $normalPost]))->assertForbidden();

        // Stranger cannot mark best answer
        $this->actingAs($stranger)->post(route('forum.thread.best-answer', [$thread, $aPost]))->assertForbidden();

        // Thread author marks best answer -> solved + one-time notification
        $this->actingAs($author)->post(route('forum.thread.best-answer', [$thread, $aPost]))->assertRedirect();
        $thread->refresh();
        $this->assertTrue($thread->is_solved);
        $this->assertSame($aPost->id, (int) $thread->best_answer_post_id);
        $this->assertSame(1, UserNotification::where('user_id', $helper->id)->where('type', 'best_answer')->count());

        // Re-marking same post does not spam duplicate notifications
        $this->actingAs($author)->post(route('forum.thread.best-answer', [$thread, $aPost]))->assertRedirect();
        $this->assertSame(1, UserNotification::where('user_id', $helper->id)->where('type', 'best_answer')->count());

        // Board filter solved vs unsolved
        $this->get(route('forum.board', ['board' => $supportBoard, 'filter' => 'solved']))->assertOk()->assertSee('Wie löse ich X?');
        $this->get(route('forum.board', ['board' => $supportBoard, 'filter' => 'unsolved']))->assertOk()->assertDontSee('Wie löse ich X?');

        // Deleting marked answer automatically clears solved state
        $this->actingAs($helper)->delete(route('forum.post.destroy', $aPost))->assertRedirect();
        $thread->refresh();
        $this->assertFalse($thread->is_solved);
        $this->assertNull($thread->best_answer_post_id);
    }

    public function test_calendar_supports_multiday_recurrence_visibility_and_rsvp(): void
    {
        Setting::setValue('feature_calendar', '1', 'features');
        $owner = $this->createMember('Owner');
        $other = $this->createMember('Other');

        // Create recurring multi-day public event
        $this->actingAs($owner)->post(route('calendar.store'), [
            'title' => 'Wöchentlicher Community-Treff',
            'event_date' => '2026-12-01',
            'end_date' => '2026-12-02',
            'recurrence' => 'weekly',
            'recurrence_until' => '2026-12-20',
            'visibility' => 'public',
        ])->assertRedirect();

        // Create private event
        $privateEvent = CalendarEvent::create([
            'user_id' => $owner->id,
            'title' => 'Geheimer Privat-Termin',
            'event_date' => '2026-12-10',
            'is_public' => false,
            'visibility' => CalendarEvent::VISIBILITY_PRIVATE,
        ]);

        // Other user sees public recurring event, NEVER private event
        $calRes = $this->actingAs($other)->get(route('calendar.index', ['year' => 2026, 'month' => 12]));
        $calRes->assertOk();
        $calRes->assertSee('Wöchentlicher Community-Treff');
        $calRes->assertDontSee('Geheimer Privat-Termin');

        // RSVP on public event succeeds, RSVP on private event is forbidden
        $publicEvent = CalendarEvent::where('title', 'Wöchentlicher Community-Treff')->firstOrFail();
        $this->actingAs($other)->post(route('calendar.rsvp', $publicEvent), ['status' => 'going'])->assertRedirect();
        $this->assertDatabaseHas('calendar_event_rsvps', [
            'calendar_event_id' => $publicEvent->id,
            'user_id' => $other->id,
            'status' => CalendarEventRsvp::STATUS_GOING,
        ]);
        $this->actingAs($other)->post(route('calendar.rsvp', $privateEvent), ['status' => 'going'])->assertForbidden();

        // Module disabled -> 404
        Setting::setValue('feature_calendar', '0', 'features');
        $this->get(route('calendar.index'))->assertNotFound();
    }

    public function test_awards_overview_shows_measurable_progress_hides_secret_and_supports_profile_pinning(): void
    {
        $this->activateAstraV1();
        Setting::setValue('feature_awards', '1', 'features');
        $member = $this->createMember('Sammler');
        $cat = Board::create(['title' => 'Cat', 'is_category' => true, 'sort_order' => 1]);
        $board = Board::create(['title' => 'Board', 'parent_id' => $cat->id, 'is_category' => false, 'sort_order' => 1, 'count_user_posts' => true]);
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $member->id, 'title' => 'Award Posts']);
        for ($i = 1; $i <= 5; $i++) {
            Post::create(['thread_id' => $thread->id, 'user_id' => $member->id, 'body' => 'Post '.$i]);
        }

        $autoAward = Award::create([
            'slug' => 'ten-posts',
            'name' => '10 Beiträge',
            'description' => 'Schreibe 10 Beiträge.',
            'icon' => 'star',
            'color' => '#00a6f4',
            'status' => 'active',
            'is_secret' => false,
            'grant_mode' => 'automatic',
            'rules' => [
                'match' => 'all',
                'conditions' => [
                    ['type' => 'metric', 'source' => 'core', 'metric' => 'posts_count', 'operator' => 'gte', 'value' => 10],
                ],
            ],
            'sort_order' => 1,
        ]);

        $secretAward = Award::create([
            'slug' => 'secret-hero',
            'name' => 'Geheimer Held',
            'description' => 'Streng geheime Bedingung XYZ',
            'icon' => 'trophy',
            'color' => '#f9b900',
            'status' => 'active',
            'is_secret' => true,
            'grant_mode' => 'manual',
            'sort_order' => 2,
        ]);

        $earnedAward = Award::create([
            'slug' => 'early-bird',
            'name' => 'Frühstarter',
            'description' => 'Von Anfang an dabei.',
            'icon' => 'sparkles',
            'color' => '#00b261',
            'status' => 'active',
            'is_secret' => false,
            'grant_mode' => 'manual',
            'sort_order' => 3,
        ]);

        UserAward::create([
            'user_id' => $member->id,
            'award_id' => $earnedAward->id,
            'source' => 'manual',
            'granted_at' => now(),
        ]);

        $service = app(AwardService::class);
        $progress = $service->progressForUser($autoAward, $member);
        $this->assertTrue($progress['measurable']);
        $this->assertSame(50, $progress['pct']);
        $this->assertSame('5 / 10', $progress['label']);

        $manualProgress = $service->progressForUser($earnedAward, $member);
        $this->assertFalse($manualProgress['measurable']);

        // Awards overview masks secret award and shows progress for automatic award
        $res = $this->actingAs($member)->get(route('awards.index'));
        $res->assertOk();
        $res->assertSee('10 Beiträge');
        $res->assertSee('5 / 10');
        $res->assertSee('Geheime Auszeichnung');
        $res->assertDontSee('Streng geheime Bedingung XYZ');

        // Toggle profile pinning on earned award
        $this->actingAs($member)->post(route('ucp.awards.pin', $earnedAward))->assertRedirect();
        $this->assertTrue((bool) UserAward::where('user_id', $member->id)->where('award_id', $earnedAward->id)->value('is_pinned_profile'));

        // Module disabled -> 404
        Setting::setValue('feature_awards', '0', 'features');
        $this->get(route('awards.index'))->assertNotFound();
    }
}
