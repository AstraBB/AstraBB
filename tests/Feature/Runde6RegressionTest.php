<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Runde6RegressionTest extends TestCase
{
    use RefreshDatabase;

    private UserGroup $adminGroup;

    private UserGroup $memberGroup;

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

        $this->memberGroup = UserGroup::create([
            'title' => 'Mitglieder',
            'singular_title' => 'Mitglied',
            'badge_color' => '#2563eb',
            'is_team' => false,
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_edit_own_posts' => true,
            'can_delete_own_posts' => false,
            'can_upload_attachments' => true,
            'can_use_pm' => true,
            'can_vote_polls' => true,
            'can_moderate' => false,
            'can_access_acp' => false,
            'sort_order' => 10,
        ]);

        Style::create([
            'name' => 'AstraBB V1',
            'is_default' => true,
            'is_active' => true,
            'icon_pack_dir' => 'images/icons/default',
            'css_vars' => ['template_pack' => 'astra-v1'],
        ]);

        $this->admin = User::factory()->create([
            'name' => 'AdminTest',
            'is_admin' => true,
            'is_approved' => true,
            'user_group_id' => $this->adminGroup->id,
            'created_at' => Carbon::parse('2025-01-01 10:00:00'),
        ]);

        $this->category = Board::create([
            'title' => 'Allgemeines',
            'slug' => 'allgemeines',
            'is_category' => true,
            'sort_order' => 1,
        ]);

        $this->board = Board::create([
            'parent_id' => $this->category->id,
            'title' => 'News & Ankündigungen',
            'slug' => 'news-ankuendigungen',
            'is_category' => false,
            'allow_bbcode' => true,
            'allow_smilies' => true,
            'allow_attachments' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_p1_single_preview_per_editor_and_german_toolbar_labels(): void
    {
        $thread = Thread::create([
            'board_id' => $this->board->id,
            'user_id' => $this->admin->id,
            'title' => 'Test-Thema',
            'slug' => 'test-thema',
            'last_post_at' => now(),
        ]);

        Post::create([
            'thread_id' => $thread->id,
            'user_id' => $this->admin->id,
            'body' => 'Erster Beitrag',
        ]);

        $threadRes = $this->actingAs($this->admin)->get(route('forum.thread', $thread));
        $threadRes->assertOk();
        $threadRes->assertSee('id="reply-body-preview-btn"', false);
        $threadRes->assertSee('id="reply-body-preview-box"', false);
        $threadRes->assertDontSee('id="preview-box-reply-body"', false);
        $threadRes->assertDontSee('onclick="obbPreview(\'reply-body\')"', false);
        $threadRes->assertSee('Zentrieren');
        $threadRes->assertSee('Zitat');
        $threadRes->assertSee('Bild einfügen');
        $threadRes->assertDontSee('>Center<', false);
        $threadRes->assertDontSee('>Quote<', false);
        $threadRes->assertDontSee('>IMG<', false);

        $createRes = $this->actingAs($this->admin)->get(route('forum.thread.create', $this->board));
        $createRes->assertOk();
        $createRes->assertSee('id="new-thread-body-preview-btn"', false);
        $createRes->assertSee('id="new-thread-body-preview-box"', false);
        $createRes->assertDontSee('id="preview-box-new-thread-body"', false);
        $createRes->assertDontSee('onclick="obbPreview(\'new-thread-body\')"', false);
    }

    public function test_p1_acp_recent_users_sorted_chronologically_with_id_tiebreaker(): void
    {
        // Create 6 users whose IDs and created_at timestamps are intentionally out of order
        $u1 = User::factory()->create(['name' => 'AlphaOld', 'user_group_id' => $this->memberGroup->id, 'created_at' => Carbon::parse('2026-01-10 10:00:00')]);
        $u2 = User::factory()->create(['name' => 'BetaNewest', 'user_group_id' => $this->memberGroup->id, 'created_at' => Carbon::parse('2026-12-03 12:00:00')]);
        $u3 = User::factory()->create(['name' => 'GammaTieLowId', 'user_group_id' => $this->memberGroup->id, 'created_at' => Carbon::parse('2026-08-15 12:00:00')]);
        $u4 = User::factory()->create(['name' => 'DeltaMiddle', 'user_group_id' => $this->memberGroup->id, 'created_at' => Carbon::parse('2026-04-30 12:00:00')]);
        $u5 = User::factory()->create(['name' => 'EpsilonTieHighId', 'user_group_id' => $this->memberGroup->id, 'created_at' => Carbon::parse('2026-08-15 12:00:00')]);
        $u6 = User::factory()->create(['name' => 'ZetaSecondNewest', 'user_group_id' => $this->memberGroup->id, 'created_at' => Carbon::parse('2026-10-20 12:00:00')]);

        $res = $this->actingAs($this->admin)->get(route('acp.dashboard'));
        $res->assertOk();

        // Top 5 must be: BetaNewest (12-03), ZetaSecondNewest (10-20), EpsilonTieHighId (08-15, higher ID), GammaTieLowId (08-15, lower ID), DeltaMiddle (04-30)
        // AlphaOld (01-10) and AdminTest (2025-01-01) must NOT be in the top 5
        $res->assertSeeInOrder([
            'BetaNewest',
            'ZetaSecondNewest',
            'EpsilonTieHighId',
            'GammaTieLowId',
            'DeltaMiddle',
        ]);
        $res->assertDontSee('AlphaOld');
    }

    public function test_p2_new_thread_layout_field_order_and_header_profile_link_a11y(): void
    {
        $res = $this->actingAs($this->admin)->get(route('forum.thread.create', $this->board));
        $res->assertOk();

        $html = $res->getContent();
        $res->assertSee('Neues Thema');
        $res->assertSee('Zielforum: News &amp; Ankündigungen', false);
        $res->assertSee('Themenoptionen');

        // Title input must appear BEFORE thread_type radio buttons
        $titlePos = strpos($html, 'name="title"');
        $typePos = strpos($html, 'name="thread_type"');
        $this->assertNotFalse($titlePos);
        $this->assertNotFalse($typePos);
        $this->assertLessThan($typePos, $titlePos, 'Titel muss vor dem administrativen Thementyp stehen.');

        // Header desktop profile link must not repeat username via img alt
        $res->assertDontSee('alt="AdminTest" class="w-6 h-6', false);
    }

    public function test_p2_ucp_has_in_page_jump_navigation_and_section_anchors(): void
    {
        $res = $this->actingAs($this->admin)->get(route('ucp.index'));
        $res->assertOk();

        foreach (['#ucp-profil', '#ucp-signatur', '#ucp-avatar', '#ucp-konto', '#ucp-beziehungen', '#ucp-favoriten'] as $href) {
            $res->assertSee('href="'.$href.'"', false);
            $id = ltrim($href, '#');
            $res->assertSee('id="'.$id.'"', false);
        }
    }

    public function test_p2_acp_tables_have_explicit_delete_labels_and_narrow_details(): void
    {
        $boardsRes = $this->actingAs($this->admin)->get(route('acp.boards.index'));
        $boardsRes->assertOk();
        $boardsRes->assertSee('Löschen');
        $boardsRes->assertSee('Details &amp; Löschen', false);
        $boardsRes->assertDontSee('>✕</button>', false);

        $groupsRes = $this->actingAs($this->admin)->get(route('acp.groups.index'));
        $groupsRes->assertOk();
        $groupsRes->assertSee('Berechtigungen &amp; Löschen', false);
        $groupsRes->assertSee('Löschen');
        $groupsRes->assertDontSee('>✕</button>', false);

        $usersRes = $this->actingAs($this->admin)->get(route('acp.users.index'));
        $usersRes->assertOk();
        $usersRes->assertSee('Details &amp; weitere Aktionen', false);

        $stylesRes = $this->actingAs($this->admin)->get(route('acp.styles.index'));
        $stylesRes->assertOk();
        $stylesRes->assertSee('Details &amp; weitere Aktionen', false);
    }

    public function test_p3_dashboard_counts_hierarchy_and_portal_news_board_selector(): void
    {
        Setting::setValue('portal_news_board_id', (string) $this->board->id, 'community', 'Forum-ID für Portal-News', 'integer');

        $dashRes = $this->actingAs($this->admin)->get(route('acp.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('1');
        $dashRes->assertSee('in 1 Kategorie');
        $dashRes->assertSee('Foren verwalten');
        $dashRes->assertSee('Wartung');

        $settingsRes = $this->actingAs($this->admin)->get(route('acp.settings', 'display'));
        $settingsRes->assertOk();
        $settingsRes->assertSee('Allgemeines › News &amp; Ankündigungen (ID #'.$this->board->id.')', false);
    }

    public function test_authenticated_session_persists_across_extended_search(): void
    {
        $this->actingAs($this->admin)
            ->get(route('search.index', ['q' => 'Test', 'title_only' => 1]))
            ->assertOk()
            ->assertSee('AdminTest');

        $this->actingAs($this->admin)
            ->get(route('search.index', ['q' => 'Test']))
            ->assertOk()
            ->assertSee('AdminTest');

        $this->actingAs($this->admin)
            ->get(route('ucp.index'))
            ->assertOk()
            ->assertSee('Einstellungen &amp; Profil', false);
    }
}
