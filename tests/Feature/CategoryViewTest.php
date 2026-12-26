<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\BoardGroupPermission;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryViewTest extends TestCase
{
    use RefreshDatabase;

    private function useOriginV1Style(): void
    {
        Style::query()->update(['is_default' => false]);
        $style = Style::updateOrCreate(
            ['name' => 'AstraBB V1'],
            [
                'css_vars' => ['template_pack' => 'astra-v1'],
                'logo_path' => 'images/astrabb-logo.png',
                'is_default' => true,
                'is_active' => true,
            ]
        );
        User::query()->update(['style_id' => $style->id]);
    }

    public function test_category_links_on_index_and_breadcrumbs_point_to_category_page(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $category = Board::where('is_category', true)->where('is_hidden', false)->orderBy('sort_order')->firstOrFail();
        $board = Board::where('parent_id', $category->id)->where('is_category', false)->firstOrFail();
        $thread = Thread::where('board_id', $board->id)->firstOrFail();

        $categoryUrl = route('forum.category', ['slug' => $category->resolvedSlug()]);

        // Homepage links category title in banner
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('href="'.$categoryUrl.'"', false);

        // Board & Thread breadcrumbs link the category
        $this->get(route('forum.board', $board))
            ->assertStatus(200)
            ->assertSee('href="'.$categoryUrl.'"', false);

        $this->get(route('forum.thread', $thread))
            ->assertStatus(200)
            ->assertSee('href="'.$categoryUrl.'"', false);

        // Direct category route renders single H1, child board, no shoutbox, no other categories
        $catResponse = $this->get($categoryUrl);
        $catResponse->assertStatus(200);
        $catResponse->assertSee($category->title);
        $catResponse->assertSee($board->title);
        $catResponse->assertDontSee('id="shoutbox"', false);
        $this->assertSame(1, substr_count($catResponse->getContent(), '<h1'));
    }

    public function test_category_renders_in_both_classic_and_modern_view_and_handles_empty_category(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $category = Board::where('is_category', true)->orderBy('sort_order')->firstOrFail();

        Setting::setValue('default_board_view_mode', 'classic');
        $this->get(route('forum.category', ['slug' => $category->resolvedSlug()]))
            ->assertStatus(200)
            ->assertSee('Letzter Beitrag');

        Setting::setValue('default_board_view_mode', 'modern');
        $this->get(route('forum.category', ['slug' => $category->resolvedSlug()]))
            ->assertStatus(200)
            ->assertSee('ov1-bento-card', false);

        // Empty category shows empty message and hides mark-read button
        $emptyCat = Board::create([
            'title' => 'Leere Testkategorie',
            'is_category' => true,
            'is_hidden' => false,
            'sort_order' => 99,
        ]);
        $admin = User::where('is_admin', true)->firstOrFail();
        $this->actingAs($admin)
            ->get(route('forum.category', ['slug' => $emptyCat->resolvedSlug()]))
            ->assertStatus(200)
            ->assertSee('Hier sind noch keine Foren verfügbar.')
            ->assertDontSee('Kategorie als gelesen markieren');
    }

    public function test_permissions_and_active_threads_never_leak_restricted_content(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $member = User::where('is_admin', false)
            ->whereHas('group', fn ($q) => $q->where('is_team', false)->where('can_access_acp', false))
            ->firstOrFail();
        $memberGroup = $member->group;
        $admin = User::where('is_admin', true)->firstOrFail();

        $category = Board::create([
            'title' => 'Gemischte Kategorie',
            'is_category' => true,
            'show_active_threads' => true,
            'sort_order' => 50,
        ]);

        $publicBoard = Board::create([
            'parent_id' => $category->id,
            'title' => 'Öffentliches Forum',
            'is_category' => false,
            'sort_order' => 1,
        ]);
        $secretBoard = Board::create([
            'parent_id' => $category->id,
            'title' => 'Geheimes Team-Forum',
            'is_category' => false,
            'sort_order' => 2,
        ]);

        // Restrict secretBoard for memberGroup & guests
        foreach (UserGroup::where('can_access_acp', false)->get() as $grp) {
            BoardGroupPermission::create([
                'board_id' => $secretBoard->id,
                'user_group_id' => $grp->id,
                'can_view' => false,
                'can_start_thread' => false,
                'can_reply' => false,
            ]);
        }

        Thread::create([
            'board_id' => $publicBoard->id,
            'user_id' => $admin->id,
            'title' => 'Sichtbares Thema in Kategorie',
            'last_post_at' => now(),
        ]);
        Thread::create([
            'board_id' => $secretBoard->id,
            'user_id' => $admin->id,
            'title' => 'STRENG_GEHEIMES_THEMA_999',
            'last_post_at' => now(),
        ]);

        // Regular member sees public board & thread, NEVER secret board or secret thread
        $this->actingAs($member)
            ->get(route('forum.category', ['slug' => $category->resolvedSlug()]))
            ->assertStatus(200)
            ->assertSee('Aktive Themen dieser Kategorie')
            ->assertSee('Öffentliches Forum')
            ->assertSee('Sichtbares Thema in Kategorie')
            ->assertDontSee('Geheimes Team-Forum')
            ->assertDontSee('STRENG_GEHEIMES_THEMA_999');

        // Hidden category -> 404 for guest & member, 200 for admin
        $hiddenCat = Board::create([
            'title' => 'Versteckte Kategorie',
            'is_category' => true,
            'is_hidden' => true,
            'sort_order' => 60,
        ]);
        $this->get(route('forum.category', ['slug' => $hiddenCat->resolvedSlug()]))->assertStatus(404);
        $this->actingAs($member)->get(route('forum.category', ['slug' => $hiddenCat->resolvedSlug()]))->assertStatus(404);
        $this->actingAs($admin)->get(route('forum.category', ['slug' => $hiddenCat->resolvedSlug()]))->assertStatus(200);
    }

    public function test_mark_category_read_only_marks_that_category_for_current_user(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $users = User::where('is_admin', false)->take(2)->get();
        $user1 = $users[0];
        $user2 = $users[1];
        $user1->forceFill(['last_visit_at' => now()->subDays(2)])->save();
        $user2->forceFill(['last_visit_at' => now()->subDays(2)])->save();

        $categories = Board::where('is_category', true)->where('is_hidden', false)->orderBy('sort_order')->take(2)->get();
        $catA = $categories[0];
        $catB = $categories[1];
        $boardA = Board::where('parent_id', $catA->id)->where('is_category', false)->firstOrFail();
        $boardB = Board::where('parent_id', $catB->id)->where('is_category', false)->firstOrFail();

        $threadA = Thread::create([
            'board_id' => $boardA->id,
            'user_id' => $user2->id,
            'title' => 'Ungelesen in Kat A',
            'last_post_at' => now(),
        ]);
        $threadB = Thread::create([
            'board_id' => $boardB->id,
            'user_id' => $user2->id,
            'title' => 'Ungelesen in Kat B',
            'last_post_at' => now(),
        ]);

        // User 1 marks Category A as read
        $this->actingAs($user1)
            ->post(route('forum.category.mark-read', ['slug' => $catA->resolvedSlug()]))
            ->assertRedirect(route('forum.category', ['slug' => $catA->resolvedSlug()]));

        // Thread A is now read for User 1, Thread B is still unread for User 1, Thread A is still unread for User 2
        $this->assertDatabaseHas('thread_reads', ['user_id' => $user1->id, 'thread_id' => $threadA->id]);
        $this->assertDatabaseMissing('thread_reads', ['user_id' => $user1->id, 'thread_id' => $threadB->id]);
        $this->assertDatabaseMissing('thread_reads', ['user_id' => $user2->id, 'thread_id' => $threadA->id]);
    }

    public function test_acp_category_slug_umlauts_uniqueness_stability_and_active_threads_toggle(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();

        // Create category with umlauts -> auto slug
        $cat1 = Board::create([
            'title' => 'Änderungen & Öl',
            'is_category' => true,
            'sort_order' => 80,
        ]);
        $this->assertSame('aenderungen-oel', $cat1->slug);

        // Duplicate name gets -2 suffix
        $cat2 = Board::create([
            'title' => 'Änderungen & Öl',
            'is_category' => true,
            'sort_order' => 81,
        ]);
        $this->assertSame('aenderungen-oel-2', $cat2->slug);

        // Renaming via ACP without changing slug keeps slug stable, persists icon & show_active_threads
        $this->actingAs($admin)
            ->put(route('acp.boards.update', $cat1), [
                'title' => 'Neuer Kategoriename',
                'slug' => '',
                'icon' => 'megaphone',
                'is_category' => '1',
                'show_active_threads' => '1',
                'sort_order' => 80,
            ])
            ->assertRedirect(route('acp.boards.edit', $cat1));

        $cat1->refresh();
        $this->assertSame('aenderungen-oel', $cat1->slug);
        $this->assertSame('megaphone', $cat1->icon);
        $this->assertTrue($cat1->show_active_threads);

        // Duplicate slug via ACP is rejected
        $this->actingAs($admin)
            ->put(route('acp.boards.update', $cat2), [
                'title' => 'Kategorie 2',
                'slug' => 'aenderungen-oel',
                'is_category' => '1',
                'sort_order' => 81,
            ])
            ->assertSessionHasErrors('slug');
    }
}
