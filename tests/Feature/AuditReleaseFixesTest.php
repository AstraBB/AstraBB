<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\CmsContentConverter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditReleaseFixesTest extends TestCase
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
            ]
        );

        return User::factory()->create([
            'is_admin' => true,
            'is_banned' => false,
            'user_group_id' => $group->id,
        ]);
    }

    public function test_editor_mode_conversion_handles_empty_content_and_preserves_spoilers_losslessly(): void
    {
        $admin = $this->createAdmin();

        // Empty content roundtrip must succeed cleanly
        $this->actingAs($admin)->postJson(route('editor.convert-mode'), [
            'from' => 'bbcode',
            'to' => 'html',
            'content' => '',
        ])->assertOk()->assertExactJson(['content' => '', 'warnings' => []]);

        $this->actingAs($admin)->postJson(route('editor.convert-mode'), [
            'from' => 'html',
            'to' => 'bbcode',
            'content' => '<p></p>',
        ])->assertOk()->assertExactJson(['content' => '', 'warnings' => []]);

        // Spoiler BBCode -> HTML preserves data-bbcode-spoiler and NEVER turns into visible "Spoiler anzeigen" text
        $original = "[b]Fett[/b] und [i]Kursiv[/i]\n\n[spoiler]Nur Test[/spoiler]";
        $html = CmsContentConverter::bbcodeToHtml($original);
        $this->assertStringContainsString('data-bbcode-spoiler="1"', $html);
        $this->assertStringNotContainsString('Spoiler anzeigen', $html);

        // HTML -> BBCode roundtrip restores [spoiler]Nur Test[/spoiler] cleanly
        $back = CmsContentConverter::htmlToBbcode($html);
        $this->assertStringContainsString('[b]Fett[/b]', $back);
        $this->assertStringContainsString('[i]Kursiv[/i]', $back);
        $this->assertStringContainsString('[spoiler]Nur Test[/spoiler]', $back);
    }

    public function test_navigation_preview_endpoint_filters_guest_user_menu_correctly(): void
    {
        $admin = $this->createAdmin();

        // Guest preview for user menu MUST return zero member items and a helpful notice
        $res = $this->actingAs($admin)->getJson(route('acp.navigation.preview', [
            'location' => 'user',
            'role' => 'guest',
        ]));
        $res->assertOk();
        $this->assertSame([], $res->json('items'));
        $this->assertStringContainsString('Für Gäste ist kein Benutzermenü sichtbar', (string) $res->json('notice'));
    }

    public function test_effective_permissions_guest_simulation_persists_across_board_filter_submit(): void
    {
        $admin = $this->createAdmin();
        $cat = Board::create(['title' => 'Allgemeines', 'is_category' => true, 'sort_order' => 1]);
        $board = Board::create(['title' => 'News & Ankündigungen', 'parent_id' => $cat->id, 'is_category' => false, 'sort_order' => 1]);

        $res = $this->actingAs($admin)->get(route('acp.permissions.effective', [
            'simulate' => 'guest',
            'board_id' => $board->id,
        ]));
        $res->assertOk();
        $res->assertSee('Gast (nicht angemeldet)');
        $res->assertSee('name="simulate" value="guest"', false);
        $res->assertDontSee('Owner / Root-Schutz');
    }

    public function test_2fa_is_completely_removed_from_routes_and_schema(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('ucp.security.2fa.setup'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('ucp.security.2fa.confirm'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('ucp.security.2fa.disable'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('users', 'two_factor_secret'));
    }
}
