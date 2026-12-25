<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Models\Attachment;
use App\Models\Board;
use App\Models\BoardGroupPermission;
use App\Models\CalendarEvent;
use App\Models\Post;
use App\Models\Setting;
use App\Models\ShoutboxMessage;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExtendedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_quoted_attachment_renders_cross_post_and_badwords_are_censored(): void
    {
        Storage::fake('public');
        $this->seed();

        $admin = User::where('name', 'Admin')->firstOrFail();
        $thread = Thread::firstOrFail();
        $file = UploadedFile::fake()->create('quoted.png', 10, 'image/png');

        $this->actingAs($admin)->post(route('forum.post.store', $thread), [
            'body' => 'Originalbild',
            'attachments' => [$file],
        ])->assertRedirect();

        $att = Attachment::where('original_name', 'quoted.png')->firstOrFail();

        // Reply quotes [attach]ID[/attach] belonging to the previous post
        $this->actingAs($admin)->post(route('forum.post.store', $thread), [
            'body' => '[quote=Admin]Schau mal [attach]'.$att->id.'[/attach][/quote] Krass!',
        ])->assertRedirect();

        $this->get(route('forum.thread', $thread))
            ->assertStatus(200)
            ->assertSee($att->previewUrl(), false)
            ->assertDontSee('[attach]'.$att->id.'[/attach]');

        // Badwords + live preview endpoint
        Setting::setValue('badwords', 'schimpfwort');
        Setting::setValue('badword_replacement', '***');

        $this->actingAs($admin)
            ->postJson(route('bbcode.preview'), ['body' => '[b]Hallo[/b] schimpfwort :)'])
            ->assertStatus(200)
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, '<strong>Hallo</strong>') && str_contains($html, '***') && ! str_contains($html, 'schimpfwort'));
    }

    public function test_board_specific_permissions_and_flood_control_and_ignore_list(): void
    {
        $this->seed();

        $admin = User::where('name', 'Admin')->firstOrFail();
        $member = User::where('name', 'RetroFan')->firstOrFail();
        $memberGroup = UserGroup::where('title', 'Registrierte Benutzer')->firstOrFail();
        $board = Board::where('title', 'News & Ankündigungen')->firstOrFail();

        // Restrict News board from regular members
        BoardGroupPermission::create([
            'board_id' => $board->id,
            'user_group_id' => $memberGroup->id,
            'can_view' => false,
            'can_start_thread' => false,
            'can_reply' => false,
        ]);

        $this->actingAs($member)->get(route('forum.board', $board))->assertStatus(403);
        $this->actingAs($admin)->get(route('forum.board', $board))->assertStatus(200);

        // Allow viewing & replying in Styles board, test flood control
        $stylesBoard = Board::where('title', 'Styles & Grafiken')->firstOrFail();
        $stylesThread = $stylesBoard->threads()->firstOrFail();

        $this->actingAs($member)->post(route('forum.post.store', $stylesThread), ['body' => 'Erster Post'])->assertRedirect();
        $this->actingAs($member)->post(route('forum.post.store', $stylesThread), ['body' => 'Zweiter Post sofort'])
            ->assertSessionHasErrors('body');

        // Ignore list collapses ignored author's post
        $this->actingAs($member)->post(route('ucp.relations.store'), [
            'username' => 'Admin',
            'type' => 'ignore',
        ])->assertRedirect();

        $this->actingAs($member)->get(route('forum.thread', $stylesThread))
            ->assertStatus(200)
            ->assertSee('Ignorier-Liste');
    }

    public function test_portal_calendar_stats_shoutbox_thanks_and_thread_ratings(): void
    {
        $this->seed();

        $admin = User::where('name', 'Admin')->firstOrFail();
        $member = User::where('name', 'RetroFan')->firstOrFail();
        $member->update(['birthday' => now()->subYears(25)->toDateString()]);

        $this->get(route('portal'))->assertStatus(200)->assertSee('Aktuelle News');
        $this->get(route('calendar.index'))->assertStatus(200)->assertSee('RetroFan');
        $this->get(route('stats'))->assertStatus(200)->assertSee('Top 10 Poster');
        $this->get(route('forum.index'))->assertStatus(200)->assertSee('Heutige Geburtstage')->assertSee('Shoutbox')->assertSee('aktive Themen der letzten 24h')->assertSee('aktuelle Umfragen');
        $this->get(route('search.new', ['hours' => 24]))->assertStatus(200)->assertSee('Aktive Themen der letzten 24 Stunden');
        $this->get(route('search.polls'))->assertStatus(200)->assertSee('Aktuelle Umfragen im Forum');

        // Calendar event create & delete
        $this->actingAs($admin)->post(route('calendar.store'), [
            'title' => 'Foren-Stammtisch',
            'event_date' => now()->toDateString(),
        ])->assertRedirect();
        $event = CalendarEvent::where('title', 'Foren-Stammtisch')->firstOrFail();
        $this->actingAs($admin)->delete(route('calendar.destroy', $event))->assertRedirect();

        // Shoutbox post & delete
        $this->actingAs($member)->post(route('shoutbox.store'), ['body' => 'Hi Shoutbox!'])->assertRedirect();
        $msg = ShoutboxMessage::where('body', 'Hi Shoutbox!')->firstOrFail();
        $this->actingAs($admin)->delete(route('shoutbox.destroy', $msg))->assertRedirect();

        // Bedankomat & Thread rating
        $thread = Thread::firstOrFail();
        $post = $thread->posts()->firstOrFail();

        $this->actingAs($member)->post(route('forum.post.thanks', $post))->assertRedirect();
        $this->assertDatabaseHas('post_thanks', ['post_id' => $post->id, 'user_id' => $member->id]);

        $this->actingAs($member)->post(route('forum.thread.rate', $thread), ['rating' => 10])->assertRedirect();
        $this->assertEquals(10.0, (float) $thread->fresh()->rating_avg);
        $this->get(route('forum.thread', $thread))
            ->assertStatus(200)
            ->assertSee('Thema bewerten:')
            ->assertSee('nicht lesenswert')
            ->assertSee('lesenswert');
    }

    public function test_bulk_moderation_merge_split_approval_and_password_reset(): void
    {
        $this->seed();

        $admin = User::where('name', 'Admin')->firstOrFail();
        $board = Board::where('title', 'News & Ankündigungen')->firstOrFail();
        $thread = $board->threads()->firstOrFail();

        // Bulk close
        $this->actingAs($admin)->post(route('mod.board.bulk', $board), [
            'thread_ids' => [$thread->id],
            'action' => 'close',
        ])->assertRedirect();
        $this->assertTrue($thread->fresh()->is_closed);

        // Split post into new thread
        $secondPost = $thread->posts()->skip(1)->firstOrFail();
        $this->actingAs($admin)->post(route('mod.post.split', $secondPost), [
            'new_title' => 'Abgetrenntes Thema',
        ])->assertRedirect();
        $splitThread = Thread::where('title', 'Abgetrenntes Thema')->firstOrFail();

        // Merge split thread back into original thread
        $this->actingAs($admin)->post(route('mod.thread.merge', $splitThread), [
            'target_thread_id' => $thread->id,
        ])->assertRedirect(route('forum.thread', $thread));
        $this->assertDatabaseMissing('threads', ['id' => $splitThread->id]);

        // Admin approval flow
        $this->post(route('logout'));
        Setting::setValue('require_admin_approval', '1');
        $this->post(route('register'), [
            'name' => 'NeuerUser',
            'email' => 'neu@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('login'));

        $newUser = User::where('name', 'NeuerUser')->firstOrFail();
        $this->assertFalse($newUser->is_approved);

        // Cannot log in before approval
        $this->post(route('login'), ['name' => 'NeuerUser', 'password' => 'secret123'])
            ->assertSessionHasErrors('name');

        // Admin approves user
        $this->actingAs($admin)->post(route('acp.users.approve', $newUser))->assertRedirect();
        $this->assertTrue($newUser->fresh()->is_approved);

        // Password reset flow via real Mailable
        Mail::fake();
        $this->post(route('logout'));
        $this->post(route('password.email'), ['email' => 'neu@example.com'])
            ->assertRedirect()
            ->assertSessionMissing('reset_link_preview');

        $resetUrl = null;
        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use (&$resetUrl): bool {
            $resetUrl = $mail->resetUrl;

            return $mail->hasTo('neu@example.com');
        });
        $this->assertNotEmpty($resetUrl);

        parse_str((string) parse_url($resetUrl, PHP_URL_QUERY), $query);
        $token = basename((string) parse_url($resetUrl, PHP_URL_PATH));

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $query['email'],
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('newpass123', $newUser->fresh()->password));
    }

    public function test_feature_toggles_separated_pinned_threads_and_first_post_editing(): void
    {
        $this->seed();

        $admin = User::where('name', 'Admin')->firstOrFail();
        $board = Board::where('title', 'News & Ankündigungen')->firstOrFail();
        $thread = $board->threads()->firstOrFail();
        $firstPost = $thread->posts()->firstOrFail();

        // Board separates Announcements/Important from regular Threads & highlights Polls
        $this->get(route('forum.board', $board))
            ->assertStatus(200)
            ->assertSee('Ankündigungen &amp; wichtige Themen', false)
            ->assertSee('Umfrage:')
            ->assertSee('Themen');

        // Multi-page thread renders inline page links "( 📄 1 2 3 4 ... letzte Seite )" in board list
        $thread->update(['replies_count' => 90]);
        $this->get(route('forum.board', $board))
            ->assertStatus(200)
            ->assertSee('letzte Seite');

        // Editing first post allows changing thread_type & icon
        $this->actingAs($admin)
            ->put(route('forum.post.update', $firstPost), [
                'title' => $thread->title,
                'body' => $firstPost->body,
                'icon' => 'idea',
                'thread_type' => 'pinned',
                'show_signature' => true,
                'parse_bbcode' => true,
                'parse_smilies' => true,
            ])
            ->assertRedirect();

        $this->assertEquals('idea', $thread->fresh()->icon);
        $this->assertTrue($thread->fresh()->is_pinned);
        $this->assertFalse($thread->fresh()->is_announcement);

        // Disabling features in ACP blocks their routes cleanly with 404
        Setting::setValue('feature_portal', false);
        Setting::setValue('feature_calendar', false);
        Setting::setValue('feature_stats', false);
        Setting::setValue('feature_pm', false);
        Setting::setValue('feature_thanks', false);
        Setting::setValue('feature_thread_ratings', false);
        Setting::setValue('feature_team_page', false);
        Setting::setValue('feature_birthdays', false);

        $this->get(route('portal'))->assertStatus(404);
        $this->get(route('calendar.index'))->assertStatus(404);
        $this->get(route('stats'))->assertStatus(404);
        $this->get(route('team'))->assertStatus(404);
        $this->get(route('members.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('pm.index'))->assertStatus(404);
        $this->actingAs($admin)->get(route('members.show', $admin))->assertStatus(200)->assertDontSee('PN senden');
        $this->actingAs($admin)->get(route('members.index'))->assertStatus(200)->assertDontSee(route('pm.create'));
        $this->actingAs($admin)->post(route('forum.post.thanks', $firstPost))->assertStatus(404);
        $this->actingAs($admin)->post(route('forum.thread.rate', $thread), ['rating' => 5])->assertStatus(404);
    }
}
