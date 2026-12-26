<?php

namespace Tests\Feature;

use App\Http\Controllers\CommunityController;
use App\Models\Board;
use App\Models\CustomPage;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\BreadcrumbBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditPhase2RegressionTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $group = UserGroup::firstOrCreate(
            ['title' => 'Administratoren'],
            [
                'is_admin' => true,
                'is_team' => true,
                'can_access_acp' => true,
                'can_moderate' => true,
                'can_view_board' => true,
                'can_post' => true,
                'can_reply' => true,
                'can_start_thread' => true,
                'can_edit_own_posts' => true,
                'can_delete_own_posts' => true,
                'permissions' => ['pm.access' => true],
            ]
        );

        return User::factory()->create([
            'is_admin' => true,
            'user_group_id' => $group->id,
        ]);
    }

    private function createMember(array $permissions = ['pm.access' => true]): User
    {
        $group = UserGroup::create([
            'title' => 'Mitglieder '.uniqid(),
            'can_view_board' => true,
            'can_post' => true,
            'can_reply' => true,
            'can_start_thread' => true,
            'permissions' => $permissions,
        ]);

        return User::factory()->create([
            'is_admin' => false,
            'user_group_id' => $group->id,
        ]);
    }

    public function test_deterministic_initials_and_avatar_palette_are_consistent(): void
    {
        $alice = User::factory()->create(['name' => 'Alice Wonderland']);
        $bob = User::factory()->create(['name' => 'Bob']);

        $this->assertSame('AW', $alice->initials());
        $this->assertSame('B', $bob->initials());
        $this->assertSame($alice->avatarPalette(), $alice->avatarPalette());
        $this->assertSame('#ffffff', $alice->avatarPalette()['fg']);
        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $alice->avatarPalette()['bg']);
    }

    public function test_acp_layout_has_single_h1_short_search_placeholder_and_accessible_drawer(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('acp.pages.index'));
        $response->assertOk();

        $html = $response->getContent();
        $this->assertSame(1, preg_match_all('/<h1\b/i', $html), 'ACP page must render exactly one <h1>.');
        $response->assertSee('ACP durchsuchen …');
        $response->assertSee('id="acp-drawer-toggle"', false);
        $response->assertSee('aria-controls="acp-sidebar"', false);
        $response->assertSee('acp-sticky-actions', false);
        $response->assertDontSee('acp-mono text-[11px] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]"></span>
                        Forum online', false);
    }

    private function activateAstraV1Style(): void
    {
        Style::create([
            'name' => 'AstraBB V1',
            'is_default' => true,
            'is_active' => true,
            'css_vars' => ['template_pack' => 'astra-v1'],
        ]);
    }

    public function test_classic_board_overview_renders_intermediate_responsive_stage(): void
    {
        $this->activateAstraV1Style();
        Setting::setValue('default_board_view_mode', 'classic', 'general');
        $cat = Board::create(['title' => 'Allgemeines', 'is_category' => true, 'sort_order' => 1]);
        Board::create(['title' => 'News', 'parent_id' => $cat->id, 'is_category' => false, 'sort_order' => 1]);

        $response = $this->get(route('forum.index'));
        $response->assertOk();
        $response->assertSee('md:grid-cols-[minmax(0,60%)_minmax(0,40%)]', false);
        $response->assertSee('xl:grid-cols-[minmax(0,50%)_8%_8%_minmax(0,34%)]', false);
        $response->assertSee('scroll-padding-top: var(--ov1-header-offset', false);
    }

    public function test_breadcrumb_builder_preserves_clickable_category_on_new_thread_and_thread(): void
    {
        $member = $this->createMember();
        $cat = Board::create(['title' => 'Support-Bereich', 'is_category' => true, 'sort_order' => 1]);
        $board = Board::create(['title' => 'Hilfe & Fragen', 'parent_id' => $cat->id, 'is_category' => false, 'sort_order' => 1]);
        $thread = Thread::create([
            'board_id' => $board->id,
            'user_id' => $member->id,
            'title' => 'Eindeutiger Threadtitel XYZ',
        ]);
        Post::create([
            'thread_id' => $thread->id,
            'user_id' => $member->id,
            'body' => 'Hallo Welt',
        ]);

        $newThreadCrumbs = BreadcrumbBuilder::forNewThread($board, $member);
        $this->assertCount(2, $newThreadCrumbs);
        $this->assertSame('Support-Bereich', $newThreadCrumbs[0]['label']);
        $this->assertNotEmpty($newThreadCrumbs[0]['url']);
        $this->assertSame('Hilfe & Fragen', $newThreadCrumbs[1]['label']);

        $createRes = $this->actingAs($member)->get(route('forum.thread.create', $board));
        $createRes->assertOk();
        $createRes->assertSee('Support-Bereich');
        $createRes->assertSee('Hilfe &amp; Fragen', false);

        $threadCrumbs = BreadcrumbBuilder::forThread($thread, $member);
        $this->assertCount(2, $threadCrumbs);
        $this->assertNotContains('Eindeutiger Threadtitel XYZ', array_column($threadCrumbs, 'label'));
    }

    public function test_profile_respects_self_actions_and_pm_permission_and_default_banner(): void
    {
        Setting::setValue('feature_pm', '1', 'features');
        $viewerWithoutPm = $this->createMember(['pm.access' => false]);
        $target = $this->createMember(['pm.access' => true]);

        // Own profile shows "Profil bearbeiten", never "PN senden" or "Benutzer ignorieren"
        $selfRes = $this->actingAs($viewerWithoutPm)->get(route('members.show', $viewerWithoutPm));
        $selfRes->assertOk();
        $selfRes->assertSee('obb-empty-banner', false);
        $selfRes->assertSee('Profil bearbeiten');
        $selfRes->assertDontSee('PN senden');
        $selfRes->assertDontSee('Benutzer ignorieren');

        // Foreign profile hides "PN senden" when viewer lacks pm.access
        $foreignRes = $this->actingAs($viewerWithoutPm)->get(route('members.show', $target));
        $foreignRes->assertOk();
        $foreignRes->assertDontSee('PN senden');
        $foreignRes->assertSee('Benutzer ignorieren');
    }

    public function test_members_alphabet_grid_and_team_hides_empty_groups(): void
    {
        Setting::setValue('feature_members_list', '1', 'features');
        $admin = $this->createAdmin();
        UserGroup::create([
            'title' => 'Leere Teamgruppe',
            'is_team' => true,
            'can_view_board' => true,
        ]);

        $membersRes = $this->get(route('members.index'));
        $membersRes->assertOk();
        $membersRes->assertSee('aria-label="Alphabetfilter"', false);

        $teamRes = $this->actingAs($admin)->get(route('team'));
        $teamRes->assertOk();
        $teamRes->assertSee('Administratoren');
        $teamRes->assertDontSee('Leere Teamgruppe');
    }

    public function test_stats_enforces_peak_hour_threshold_and_supports_period_selector(): void
    {
        $this->activateAstraV1Style();
        Setting::setValue('feature_stats', '1', 'features');
        $member = $this->createMember();
        $cat = Board::create(['title' => 'Kategorie', 'is_category' => true, 'sort_order' => 1]);
        $board = Board::create(['title' => 'Diskussion', 'parent_id' => $cat->id, 'is_category' => false, 'sort_order' => 1]);
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $member->id, 'title' => 'Statistik-Test']);

        Post::create(['thread_id' => $thread->id, 'user_id' => $member->id, 'body' => 'Beitrag 1']);

        // Below threshold (< 10 posts) -> neutral hint, no arbitrary 00:00 peak
        $lowRes = $this->get(route('stats', ['period' => 7]));
        $lowRes->assertOk();
        $lowRes->assertSee('Mind. '.CommunityController::MIN_POSTS_FOR_PEAK_HOUR.' Beiträge nötig');
        $lowRes->assertSee('Beitrags-Verlauf der letzten 7 Tage');
        $lowRes->assertSee('Forum insgesamt');

        // At threshold (>= 10 posts) -> peak hour shown
        for ($i = 2; $i <= CommunityController::MIN_POSTS_FOR_PEAK_HOUR; $i++) {
            Post::create(['thread_id' => $thread->id, 'user_id' => $member->id, 'body' => 'Beitrag '.$i]);
        }

        $highRes = $this->get(route('stats', ['period' => 90]));
        $highRes->assertOk();
        $highRes->assertSee('Meiste Aktivität');
        $highRes->assertSee('Beitrags-Verlauf der letzten 90 Tage');
    }

    public function test_cms_reading_layout_uses_prose_measure(): void
    {
        $page = CustomPage::create([
            'title' => 'Leseseite',
            'slug' => 'leseseite-test',
            'content' => 'Dies ist eine Leseseite.',
            'status' => CustomPage::STATUS_PUBLISHED,
            'is_published' => true,
            'layout' => 'reading',
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
        ]);

        $res = $this->get($page->publicUrl());
        $res->assertOk();
        $res->assertSee('max-w-[75ch]', false);
    }
}
