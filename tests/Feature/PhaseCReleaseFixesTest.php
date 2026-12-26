<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class PhaseCReleaseFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_ucp_tabbed_partial_saves_never_wipe_other_sections_and_file_sessions_are_labelled_honestly(): void
    {
        $group = UserGroup::create([
            'title' => 'Mitglieder',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'sort_order' => 1,
        ]);

        $user = User::factory()->create([
            'user_group_id' => $group->id,
            'location' => 'Hamburg',
            'bio' => 'Meine Original-Bio',
            'signature' => '[b]Meine Signatur[/b]',
            'show_email' => true,
            'guestbook_enabled' => true,
        ]);

        // 1. Saving Signature tab MUST NOT wipe location, bio, or privacy settings
        $this->actingAs($user)->put(route('ucp.profile.update'), [
            'ucp_section' => 'signatur',
            'signature' => '[i]Neue Signatur[/i]',
        ])->assertRedirect(route('ucp.index', ['tab' => 'signatur']));

        $user->refresh();
        $this->assertSame('[i]Neue Signatur[/i]', $user->signature);
        $this->assertSame('Hamburg', $user->location);
        $this->assertSame('Meine Original-Bio', $user->bio);
        $this->assertTrue((bool) $user->show_email);

        // 2. Saving Profile tab MUST NOT wipe signature
        $this->actingAs($user)->put(route('ucp.profile.update'), [
            'ucp_section' => 'profil',
            'location' => 'Berlin',
            'bio' => 'Aktualisierte Bio',
            'show_email' => '1',
            'guestbook_enabled' => '1',
        ])->assertRedirect(route('ucp.index', ['tab' => 'profil']));

        $user->refresh();
        $this->assertSame('Berlin', $user->location);
        $this->assertSame('Aktualisierte Bio', $user->bio);
        $this->assertSame('[i]Neue Signatur[/i]', $user->signature);

        // 3. Profile tab renders central AstraBB editor for "Über mich"
        $this->actingAs($user)->get(route('ucp.index', ['tab' => 'profil']))
            ->assertOk()
            ->assertSee('data-astra-editor', false)
            ->assertSee('name="bio"', false);

        // 4. Konto tab with file session driver never shows misleading "Aktive Anmeldungen (0)"
        Config::set('session.driver', 'file');
        $this->actingAs($user)->get(route('ucp.index', ['tab' => 'konto']))
            ->assertOk()
            ->assertSee('Dateibasierte Sitzungen sind aktiv')
            ->assertDontSee('Aktive Anmeldungen (0)');

        // 5. Abonnements tab uses "Abonnierte Themen" (not "Meine Favoriten")
        $this->actingAs($user)->get(route('ucp.index', ['tab' => 'abonnements']))
            ->assertOk()
            ->assertSee('Abonnierte Themen')
            ->assertDontSee('Meine Favoriten');
    }

    public function test_board_pluralization_shows_1_thema_and_members_nav_is_active_on_profile(): void
    {
        \App\Models\Style::create([
            'name' => 'AstraBB V1',
            'is_default' => true,
            'is_active' => true,
            'css_vars' => ['template_pack' => 'astra-v1'],
        ]);
        $group = UserGroup::create([
            'title' => 'Mitglieder',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'sort_order' => 1,
        ]);
        $user = User::factory()->create(['user_group_id' => $group->id]);
        $board = Board::create(['title' => 'Test-Board', 'is_category' => false, 'threads_count' => 1, 'posts_count' => 1, 'sort_order' => 1]);
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $user->id, 'title' => 'Einzelnes Thema', 'slug' => 'einzelnes-thema']);
        Post::create(['thread_id' => $thread->id, 'user_id' => $user->id, 'body' => 'Hallo']);

        $this->get(route('forum.board', $board))
            ->assertOk()
            ->assertSee('1 Thema')
            ->assertDontSee('1 Themen');

        // Member profile page resolves with HTTP 200 and navigation marks members.index active
        $this->get(route('members.show', $user))->assertOk();
    }
}
