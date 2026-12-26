<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Post;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StyleguideRunde8Test extends TestCase
{
    use RefreshDatabase;

    private UserGroup $adminGroup;

    private User $admin;

    private Board $category;

    private Board $board;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminGroup = UserGroup::create([
            'title' => 'Administratoren',
            'singular_title' => 'Administrator',
            'badge_color' => '#b91c1c',
            'is_team' => true,
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_edit_own_posts' => true,
            'can_delete_own_posts' => true,
            'can_upload_attachments' => true,
            'can_use_pm' => true,
            'can_vote_polls' => true,
            'can_moderate' => true,
            'can_access_acp' => true,
            'sort_order' => 1,
        ]);

        Style::create([
            'name' => 'AstraBB V1',
            'is_default' => true,
            'is_active' => true,
            'icon_pack_dir' => 'images/icons/default',
            'css_vars' => ['template_pack' => 'astra-v1'],
        ]);

        $this->admin = User::factory()->create([
            'name' => 'AdminR8',
            'is_admin' => true,
            'is_approved' => true,
            'user_group_id' => $this->adminGroup->id,
        ]);

        $this->category = Board::create([
            'title' => 'Community',
            'slug' => 'community',
            'is_category' => true,
            'sort_order' => 1,
        ]);

        $this->board = Board::create([
            'parent_id' => $this->category->id,
            'title' => 'Allgemeine Diskussionen',
            'slug' => 'allgemeine-diskussionen',
            'is_category' => false,
            'sort_order' => 1,
        ]);
    }

    public function test_board_filter_bar_combines_filter_search_sort_and_reset(): void
    {
        $t1 = Thread::create([
            'board_id' => $this->board->id,
            'user_id' => $this->admin->id,
            'title' => 'Alpha Frage ohne Antwort',
            'slug' => 'alpha-frage',
            'replies_count' => 0,
            'last_post_at' => now(),
        ]);
        Post::create(['thread_id' => $t1->id, 'user_id' => $this->admin->id, 'body' => 'Hallo']);

        $res = $this->actingAs($this->admin)->get(route('forum.board', [
            'board' => $this->board,
            'filter' => 'unanswered',
            'q' => 'Alpha',
            'sort' => 'created',
        ]));

        $res->assertOk();
        $res->assertSee('ov1-filter-shell', false);
        $res->assertSee('placeholder="Im Forum suchen"', false);
        $res->assertSee('aria-label="In diesem Forum suchen"', false);
        $res->assertSee('aria-current="page"', false);
        $res->assertSee('Zurücksetzen');
        $res->assertSee('Alpha Frage ohne Antwort');
        // Filter links preserve sort & q
        $res->assertSee('sort=created', false);
        $res->assertSee('q=Alpha', false);
    }

    public function test_guest_auth_pages_share_h1_and_large_primary_action(): void
    {
        $forgot = $this->get(route('password.request'));
        $forgot->assertOk();
        $forgot->assertSee('<h1', false);
        $forgot->assertSee('Passwort vergessen');
        $forgot->assertSee('ov1-btn-primary ov1-btn-lg', false);
        $forgot->assertSee('Link anfordern');

        $reset = $this->get(route('password.reset', ['token' => 'demo-token', 'email' => 'test@example.com']));
        $reset->assertOk();
        $reset->assertSee('<h1', false);
        $reset->assertSee('Neues Passwort setzen');
        $reset->assertSee('ov1-btn-primary ov1-btn-lg', false);
        $reset->assertSee('Passwort speichern');
    }

    public function test_members_name_sort_is_ascending_and_preserves_letter(): void
    {
        User::factory()->create(['name' => 'ZebraUser', 'user_group_id' => $this->adminGroup->id]);
        User::factory()->create(['name' => 'AntonUser', 'user_group_id' => $this->adminGroup->id]);

        $res = $this->get(route('members.index', ['sort' => 'name']));
        $res->assertOk();
        $res->assertSeeInOrder(['AdminR8', 'AntonUser', 'ZebraUser']);

        // Letter link preserves sort=name
        $res->assertSee('letter=A&amp;sort=name', false);
    }

    public function test_ucp_jump_nav_matches_heading_and_uniform_save_buttons(): void
    {
        $this->actingAs($this->admin)->get(route('ucp.index', ['tab' => 'profil']))
            ->assertOk()
            ->assertSee('ov1-btn-primary ov1-btn-md">Profil speichern</button>', false);

        $this->actingAs($this->admin)->get(route('ucp.index', ['tab' => 'avatar']))
            ->assertOk()
            ->assertSee('ov1-btn-primary ov1-btn-md">Speichern</button>', false);

        $this->actingAs($this->admin)->get(route('ucp.index', ['tab' => 'konto']))
            ->assertOk()
            ->assertSee('ov1-btn-primary ov1-btn-md">Kontodaten speichern</button>', false);

        $this->actingAs($this->admin)->get(route('ucp.index', ['tab' => 'kontakte']))
            ->assertOk()
            ->assertSee('Kontakte (Buddy- &amp; Ignorier-Liste)', false);
    }

    public function test_dev_ui_styleguide_page_renders_real_components(): void
    {
        $res = $this->get(route('dev.ui-styleguide'));
        $res->assertOk();
        $res->assertSee('AstraBB · UI-Styleguide 1.0');
        $res->assertSee('ov1-filter-shell', false);
        $res->assertSee('ov1-btn-primary ov1-btn-lg', false);
        $res->assertSee('ov1-btn-danger-solid ov1-btn-md', false);
    }
}
