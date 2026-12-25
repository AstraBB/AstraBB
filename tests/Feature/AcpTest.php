<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Post;
use App\Models\PostReport;
use App\Models\Rank;
use App\Models\Setting;
use App\Models\Smiley;
use App\Models\Style;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AcpTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_acp(): void
    {
        $this->seed();
        $member = User::where('name', 'RetroFan')->firstOrFail();

        $this->get(route('acp.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($member)->get(route('acp.dashboard'))->assertStatus(403);
    }

    public function test_admin_can_access_all_acp_pages_and_manage_resources(): void
    {
        $this->seed();
        $admin = User::where('name', 'Admin')->firstOrFail();

        // All ACP GET pages
        $this->actingAs($admin)->get(route('acp.dashboard'))->assertStatus(200)->assertSee('Dashboard')->assertSee('ACP');
        $this->actingAs($admin)->get(route('acp.settings'))->assertStatus(200)->assertSee('Allgemein');
        $this->actingAs($admin)->get(route('acp.settings', 'features'))->assertStatus(200)->assertSee('Module &amp; Features', false)->assertSee('„Wer ist online?“')->assertDontSee('aktivieren');
        $this->actingAs($admin)->get(route('acp.settings', 'security'))->assertStatus(200)->assertSee('Registrierung &amp; Sicherheit', false);
        $this->actingAs($admin)->get(route('acp.reports'))->assertStatus(200)->assertSee('Gemeldete Beiträge');
        $this->actingAs($admin)->get(route('acp.maintenance'))->assertStatus(200)->assertSee('Wartung');
        $this->actingAs($admin)->get(route('acp.boards.index'))->assertStatus(200)->assertSee('Forenstruktur');
        $this->actingAs($admin)->get(route('acp.users.index'))->assertStatus(200)->assertSee('Benutzerliste');
        $this->actingAs($admin)->get(route('acp.groups.index'))->assertStatus(200)->assertSee('Administratoren');
        $this->actingAs($admin)->get(route('acp.ranks.index'))->assertStatus(200)->assertSee('Foren-Legende');
        $this->actingAs($admin)->get(route('acp.smilies.index'))->assertStatus(200)->assertSee('Smilies verwalten');
        $this->actingAs($admin)->get(route('acp.styles.index'))->assertStatus(200)->assertSee('AstraBB Classic Orange');

        // Create board
        $cat = Board::where('is_category', true)->firstOrFail();
        $this->actingAs($admin)->post(route('acp.boards.store'), [
            'parent_id' => $cat->id,
            'title' => 'Off-Topic Lounge',
            'description' => 'Alles mögliche',
            'sort_order' => 5,
        ])->assertRedirect(route('acp.boards.index'));
        $this->assertDatabaseHas('boards', ['title' => 'Off-Topic Lounge']);

        // Create group (redirects directly to granular permissions edit page)
        $this->actingAs($admin)->post(route('acp.groups.store'), [
            'title' => 'VIP-Mitglieder',
            'badge_color' => '#9333ea',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
        ])->assertRedirect();
        $this->assertDatabaseHas('user_groups', ['title' => 'VIP-Mitglieder']);

        // Create rank & smiley & style
        $this->actingAs($admin)->post(route('acp.ranks.store'), [
            'title' => 'Urgestein',
            'min_posts' => 1000,
            'stars' => 6,
        ])->assertRedirect();
        $this->assertDatabaseHas('ranks', ['title' => 'Urgestein']);

        $this->actingAs($admin)->post(route('acp.smilies.store'), [
            'code' => ':party:',
            'title' => 'Party',
            'fallback_glyph' => '🎉',
        ])->assertRedirect();
        $this->assertDatabaseHas('smilies', ['code' => ':party:']);

        $this->actingAs($admin)->post(route('acp.styles.store'), [
            'name' => 'Custom Retro Green',
            'icon_pack_dir' => 'images/icons/green',
        ])->assertRedirect(route('acp.styles.index'));
        $this->assertDatabaseHas('styles', ['name' => 'Custom Retro Green']);

        // Update settings
        $this->actingAs($admin)->put(route('acp.settings.update'), [
            'settings' => [
                'board_title' => 'Mein AstraBB 1.0.0 Board',
                'board_subtitle' => 'Test',
                'board_offline' => '0',
                'board_offline_message' => 'Offline',
                'registration_enabled' => '1',
                'threads_per_page' => '25',
                'posts_per_page' => '15',
                'max_attachment_kb' => '4096',
                'allowed_attachment_exts' => 'jpg,png,zip',
                'rules_text' => 'Regeln',
                'faq_text' => 'FAQ',
            ],
        ])->assertRedirect();
        $this->assertEquals('Mein AstraBB 1.0.0 Board', Setting::getValue('board_title'));

        // Resolve report & run maintenance
        $post = Post::firstOrFail();
        $report = PostReport::create([
            'post_id' => $post->id,
            'user_id' => $admin->id,
            'reason' => 'Prüfung',
            'status' => 'open',
        ]);
        $this->actingAs($admin)->post(route('acp.reports.resolve', $report))->assertRedirect();
        $this->assertEquals('resolved', $report->fresh()->status);

        $this->actingAs($admin)->post(route('acp.maintenance.recalculate'))->assertRedirect();
    }

    public function test_admin_can_edit_custom_css_export_and_import_styles(): void
    {
        $this->seed();
        $admin = User::where('name', 'Admin')->firstOrFail();
        $style = Style::where('is_default', true)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('acp.styles.update', $style), [
                'name' => $style->name,
                'icon_pack_dir' => 'images/icons/default',
                'is_active' => true,
                'css_vars' => $style->resolvedVars(),
                'bg_images' => ['tabletitle_bg' => 'images/custom_title.gif'],
                'custom_css' => '.obb-custom-marker { opacity: 0.99; }',
            ])
            ->assertRedirect(route('acp.styles.index'));

        // Verify default style custom_css renders for guests (admin uses seeded Classic Orange style)
        $this->app['auth']->logout();
        $this->get('/')->assertStatus(200)->assertSee('.obb-custom-marker', false);

        $exportResponse = $this->actingAs($admin)
            ->get(route('acp.styles.export', $style))
            ->assertStatus(200);

        $exported = json_decode($exportResponse->getContent(), true);
        $this->assertEquals('obb-1.0.0-style-v1', $exported['format']);
        $this->assertEquals('.obb-custom-marker { opacity: 0.99; }', $exported['custom_css']);

        $exported['name'] = 'Importierter Retro Style';

        $this->actingAs($admin)
            ->post(route('acp.styles.import'), [
                'style_json' => json_encode($exported),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('styles', [
            'name' => 'Importierter Retro Style',
            'custom_css' => '.obb-custom-marker { opacity: 0.99; }',
        ]);
    }

    public function test_admin_can_change_board_url_and_legacy_avatars_resolve_to_new_domain(): void
    {
        $this->seed();
        Storage::fake('public');
        Storage::disk('public')->put('avatars/legacy-avatar.png', 'fake-png');
        Storage::disk('public')->put('avatars/legacy-storage.jpg', 'fake-jpg');

        $admin = User::where('name', 'Admin')->firstOrFail();
        $mod = User::where('name', 'ModMax')->firstOrFail();
        $member = User::where('name', 'RetroFan')->firstOrFail();

        // Legacy uploaded avatars with old domain (/avatars/ and /storage/avatars/) & an external avatar URL
        $admin->update(['avatar_url' => 'https://alte-domain.de/avatars/legacy-avatar.png']);
        $mod->update(['avatar_url' => 'https://alte-domain.de/storage/avatars/legacy-storage.jpg']);
        $member->update(['avatar_url' => 'https://cdn.example.org/external-avatar.png']);

        // Invalid URL is rejected
        $this->actingAs($admin)
            ->put(route('acp.settings.update', 'general'), [
                'settings' => [
                    'board_url' => 'not a valid url!!!',
                ],
            ])
            ->assertSessionHasErrors('settings.board_url');

        // Valid new domain is saved (normalized without trailing slash) and rewrites local avatars to relative path
        $this->actingAs($admin)
            ->put(route('acp.settings.update', 'general'), [
                'settings' => [
                    'board_url' => 'https://neue-domain.de/',
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('https://neue-domain.de', Setting::getValue('board_url'));
        $this->assertSame('/avatars/legacy-avatar.png', $admin->fresh()->avatar_url);
        $this->assertSame('/avatars/legacy-storage.jpg', $mod->fresh()->avatar_url);
        $this->assertSame('https://cdn.example.org/external-avatar.png', $member->fresh()->avatar_url);

        try {
            URL::forceRootUrl('https://neue-domain.de');
            URL::forceScheme('https');
            $this->assertSame('https://neue-domain.de/avatars/legacy-avatar.png', $admin->fresh()->resolvedAvatarUrl());
            $this->assertSame('https://neue-domain.de/avatars/legacy-storage.jpg', $mod->fresh()->resolvedAvatarUrl());
            $this->assertSame('https://cdn.example.org/external-avatar.png', $member->fresh()->resolvedAvatarUrl());
            $this->assertNull($admin->fresh()->externalAvatarUrl());
            $this->assertNull($mod->fresh()->externalAvatarUrl());
            $this->assertSame('https://cdn.example.org/external-avatar.png', $member->fresh()->externalAvatarUrl());
        } finally {
            URL::forceRootUrl(null);
            URL::forceScheme(null);
        }
    }
}
