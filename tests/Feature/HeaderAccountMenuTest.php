<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderAccountMenuTest extends TestCase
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

    public function test_guest_sees_desktop_auth_buttons_and_mobile_only_login_icon_without_personal_actions(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('hidden md:flex items-center gap-2', false);
        $response->assertSee('flex md:hidden items-center', false);
        $response->assertSee('Anmelden');
        $response->assertSee('Registrieren');
        $response->assertDontSee('id="ov1-account-menu-btn"', false);
        $response->assertDontSee('<details class="relative obb-bell-dropdown', false);
        $response->assertDontSee('aria-label="Administration"', false);
    }

    public function test_regular_member_sees_account_menu_in_order_and_no_acp_shield(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $member = User::where('is_admin', false)->whereHas('group', fn ($q) => $q->where('can_access_acp', false))->firstOrFail();
        $member->forceFill(['name' => 'SehrLangerCommunityBenutzername2026'])->save();

        $response = $this->actingAs($member)->get('/');
        $response->assertStatus(200);
        $response->assertSee('id="ov1-account-menu-btn"', false);
        $response->assertSee('aria-expanded="false"', false);
        $response->assertSee('aria-controls="ov1-account-menu-panel"', false);
        $response->assertSee('SehrLangerCommunityBenutzername2026');
        $response->assertDontSee('aria-label="Administration"', false);

        // Exact order of the 5 account menu items + dynamic routes
        $response->assertSeeInOrder([
            route('members.show', $member),
            'Mein Profil',
            route('ucp.index'),
            'Einstellungen',
            route('bookmarks.index'),
            'Lesezeichen',
            route('ucp.index', ['tab' => 'abonnements']),
            'Abonnierte Themen',
            route('logout'),
            'Abmelden',
        ], false);
    }

    public function test_admin_sees_acp_shield_and_shared_header_across_subpages(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $board = Board::where('is_category', false)->whereNull('external_url')->firstOrFail();
        $thread = Thread::firstOrFail();

        foreach ([route('forum.index'), route('forum.board', $board), route('forum.thread', $thread), route('ucp.index')] as $url) {
            $response = $this->actingAs($admin)->get($url);
            $response->assertStatus(200);
            $response->assertSee('aria-label="Administration"', false);
            $response->assertSee('id="ov1-account-menu-btn"', false);
            $response->assertSee('ov1-header-icon-btn', false);
        }
    }

    public function test_notification_bell_counts_for_0_1_99_and_100(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $member = User::where('is_admin', false)->firstOrFail();
        UserNotification::where('user_id', $member->id)->delete();

        // 0 unread
        $r0 = $this->actingAs($member)->get('/');
        $r0->assertStatus(200);
        $r0->assertSee('aria-label="Benachrichtigungen"', false);
        $r0->assertDontSee('ungelesen)"', false);

        // 1 unread
        UserNotification::create([
            'user_id' => $member->id,
            'type' => 'reply',
            'title' => 'Test 1',
            'url' => '/',
        ]);
        $r1 = $this->actingAs($member)->get('/');
        $r1->assertStatus(200);
        $r1->assertSee('aria-label="Benachrichtigungen (1 ungelesen)"', false);

        // 99 unread
        $rows = [];
        for ($i = 2; $i <= 99; $i++) {
            $rows[] = [
                'user_id' => $member->id,
                'type' => 'reply',
                'title' => 'Test '.$i,
                'url' => '/',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        UserNotification::insert($rows);
        $r99 = $this->actingAs($member)->get('/');
        $r99->assertStatus(200);
        $r99->assertSee('aria-label="Benachrichtigungen (99 ungelesen)"', false);
        $r99->assertDontSee('99+');

        // 100 unread -> badge shows "99+", aria-label keeps actual count "100"
        UserNotification::create([
            'user_id' => $member->id,
            'type' => 'reply',
            'title' => 'Test 100',
            'url' => '/',
        ]);
        $r100 = $this->actingAs($member)->get('/');
        $r100->assertStatus(200);
        $r100->assertSee('aria-label="Benachrichtigungen (100 ungelesen)"', false);
        $r100->assertSee('99+');
    }
}
