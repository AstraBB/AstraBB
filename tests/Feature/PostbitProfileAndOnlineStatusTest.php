<?php

namespace Tests\Feature;

use App\Models\Award;
use App\Models\Board;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserAward;
use App\Models\UserGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostbitProfileAndOnlineStatusTest extends TestCase
{
    use RefreshDatabase;

    private function useV1Style(): void
    {
        $style = Style::query()->firstOrCreate(
            ['name' => 'AstraBB V1 Test'],
            [
                'is_default' => true,
                'is_active' => true,
                'icon_pack_dir' => 'images/icons/default',
                'css_vars' => ['template_pack' => 'astra-v1'],
            ]
        );
        Style::query()->where('id', '!=', $style->id)->update(['is_default' => false]);
        $style->update(['is_default' => true, 'is_active' => true]);
        User::query()->update(['style_id' => $style->id]);
    }

    public function test_default_postbit_restores_team_badge_hides_stars_awards_and_renders_online_dot_only_when_online(): void
    {
        $this->seed();
        $this->useV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $admin->update(['last_activity_at' => now()]);

        $memberGroup = UserGroup::where('title', 'Registrierte Benutzer')->firstOrFail();
        $offlineMember = User::factory()->create([
            'name' => 'OfflineMitglied',
            'user_group_id' => $memberGroup->id,
            'is_admin' => false,
            'is_approved' => true,
            'last_activity_at' => now()->subHours(2),
        ]);

        $board = Board::where('is_category', false)->firstOrFail();
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $admin->id, 'title' => 'Postbit Standard Test']);
        Post::create(['thread_id' => $thread->id, 'user_id' => $admin->id, 'body' => 'Admin Beitrag']);
        Post::create(['thread_id' => $thread->id, 'user_id' => $offlineMember->id, 'body' => 'Member Beitrag']);

        // Grant an active award to Admin — must stay hidden by default!
        $award = Award::first();
        if ($award) {
            UserAward::create([
                'user_id' => $admin->id,
                'award_id' => $award->id,
                'granted_at' => now(),
                'granted_by_type' => 'manual',
            ]);
        }

        $res = $this->actingAs($admin)->get(route('forum.thread', $thread));
        $res->assertOk();

        // Team badge restored for Admin
        $res->assertSee('obb-role-badge', false);
        $res->assertSee('Administrator');
        // No stars, no awards, no separate "Offline" text line in default config
        $res->assertDontSee('Sterne"');
        $res->assertDontSee('Auszeichnungen von');
        $res->assertDontSee('>Offline<', false);
        // Online dot rendered ONCE (only for online Admin, NOT for offlineMember!)
        $html = $res->getContent();
        $this->assertSame(1, substr_count($html, 'aria-label="Online"'));
        // Profile info visible with "Mitglied seit"
        $res->assertSee('Mitglied seit');
    }

    public function test_acp_display_settings_toggle_postbit_elements_and_respect_secret_awards_and_online_module(): void
    {
        $this->seed();
        $this->useV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $admin->update(['last_activity_at' => now()]);
        $memberGroup = UserGroup::where('title', 'Registrierte Benutzer')->firstOrFail();
        $viewer = User::factory()->create([
            'name' => 'NormalViewer',
            'user_group_id' => $memberGroup->id,
            'is_admin' => false,
            'is_approved' => true,
        ]);

        $board = Board::where('is_category', false)->firstOrFail();
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $admin->id, 'title' => 'ACP Toggle Test']);
        Post::create(['thread_id' => $thread->id, 'user_id' => $admin->id, 'body' => 'Hallo Welt']);

        $publicAward = Award::create([
            'slug' => 'public-test-award',
            'name' => 'Öffentlicher Test-Award',
            'description' => 'Sichtbar',
            'icon' => 'star',
            'color' => '#eab308',
            'status' => 'active',
            'is_secret' => false,
            'grant_mode' => 'manual',
            'sort_order' => 10,
        ]);
        $secretAward = Award::create([
            'slug' => 'secret-test-award',
            'name' => 'Geheimer Test-Award',
            'description' => 'Geheim',
            'icon' => 'lock',
            'color' => '#64748d',
            'status' => 'active',
            'is_secret' => true,
            'grant_mode' => 'manual',
            'sort_order' => 20,
        ]);
        UserAward::create(['user_id' => $admin->id, 'award_id' => $publicAward->id, 'granted_at' => now(), 'granted_by_type' => 'manual']);
        UserAward::create(['user_id' => $admin->id, 'award_id' => $secretAward->id, 'granted_at' => now(), 'granted_by_type' => 'manual']);

        // 1. ACP Display settings page shows "Beitragsansicht" section
        $this->actingAs($admin)->get(route('acp.settings', 'display'))
            ->assertOk()
            ->assertSee('Beitragsansicht')
            ->assertSee('Rangsterne und Ranggrafiken anzeigen')
            ->assertSee('Auszeichnungen anzeigen');

        // 2. Enable stars & awards via ACP display settings
        $this->actingAs($admin)->put(route('acp.settings.update', 'display'), [
            'settings' => [
                'default_board_view_mode' => 'modern',
                'date_format_style' => 'human',
                'threads_per_page' => 20,
                'posts_per_page' => 15,
                'postbit_show_avatar' => '1',
                'postbit_show_rank_title' => '1',
                'postbit_show_rank_stars' => '1',
                'postbit_show_online_status' => '1',
                'postbit_show_awards' => '1',
                'postbit_show_profile_fields' => '1',
            ],
        ])->assertRedirect();

        // Normal viewer sees stars & public award, but NOT the secret award!
        $viewerRes = $this->actingAs($viewer)->get(route('forum.thread', $thread));
        $viewerRes->assertOk();
        $viewerRes->assertSee('Sterne');
        $viewerRes->assertSee('Öffentlicher Test-Award');
        $viewerRes->assertDontSee('Geheimer Test-Award');

        // 3. Disable avatar, rank title, and profile fields -> online dot also disappears, username stays visible
        $this->actingAs($admin)->put(route('acp.settings.update', 'display'), [
            'settings' => [
                'default_board_view_mode' => 'modern',
                'date_format_style' => 'human',
                'threads_per_page' => 20,
                'posts_per_page' => 15,
                'postbit_show_avatar' => '0',
                'postbit_show_rank_title' => '0',
                'postbit_show_rank_stars' => '0',
                'postbit_show_online_status' => '1',
                'postbit_show_awards' => '0',
                'postbit_show_profile_fields' => '0',
            ],
        ])->assertRedirect();

        $minimalRes = $this->actingAs($viewer)->get(route('forum.thread', $thread));
        $minimalRes->assertOk();
        $minimalRes->assertSee($admin->name);
        $minimalRes->assertDontSee('aria-label="Online"', false);
        $minimalRes->assertDontSee('class="obb-role-badge', false);
        $minimalRes->assertDontSee('Mitglied seit');

        // 4. Global online module off suppresses online dot even if postbit_show_online_status=1 & show_avatar=1
        Setting::setValue('postbit_show_avatar', '1');
        Setting::setValue('feature_online_list', '0');
        $noOnlineRes = $this->actingAs($viewer)->get(route('forum.thread', $thread));
        $noOnlineRes->assertOk();
        $noOnlineRes->assertDontSee('aria-label="Online"', false);
    }
}
