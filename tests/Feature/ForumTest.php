<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Board;
use App\Models\Poll;
use App\Models\Post;
use App\Models\PrivateMessage;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ForumTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_forum_and_community_pages_render(): void
    {
        $this->seed();

        $board = Board::where('is_category', false)->whereNull('external_url')->firstOrFail();
        $thread = Thread::firstOrFail();
        $user = User::firstOrFail();

        $this->get('/')->assertStatus(200)->assertSee('News & Ankündigungen');
        $this->get(route('forum.board', $board))->assertStatus(200)->assertSee($board->title);
        $this->get(route('forum.thread', $thread))->assertStatus(200)->assertSee($thread->title)->assertSee('Beitrag');
        $this->get(route('forum.thread.print', $thread))->assertStatus(200)->assertSee($thread->title);
        $this->get(route('members.index'))->assertStatus(200)->assertSee('Mitgliederverzeichnis');
        $this->get(route('members.show', $user))->assertStatus(200)->assertSee($user->name);
        $this->get(route('team'))->assertStatus(200)->assertSee('Unser Team');
        $this->get(route('online'))->assertStatus(200)->assertSee('Wer ist online?');
        $this->get(route('faq'))->assertStatus(200)->assertSee('Häufig gestellte Fragen');
        $this->get(route('rules'))->assertStatus(200)->assertSee('Forenregeln');
        $this->get(route('search.index', ['q' => 'Willkommen']))->assertStatus(200)->assertSee('Suchergebnisse');
        $this->get(route('search.new'))->assertStatus(200)->assertSee('Neue Beiträge');
        $this->get(route('login'))->assertStatus(200)->assertSee('Anmelden');
        $this->get(route('register'))->assertStatus(200)->assertSee('Registrierung');
    }

    public function test_authenticated_user_can_create_thread_with_poll_reply_edit_vote_subscribe_and_report(): void
    {
        $this->seed();
        $admin = User::where('name', 'Admin')->firstOrFail();
        $board = Board::where('title', 'News & Ankündigungen')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('forum.thread.create', $board))
            ->assertStatus(200)
            ->assertSee('Neues Thema')
            ->assertSee('Thema erstellen');

        $this->actingAs($admin)
            ->post(route('forum.thread.store', $board), [
                'prefix' => 'Frage',
                'title' => 'Test-Thema mit Umfrage',
                'body' => '[b]Fetter Text[/b] :)',
                'poll_question' => 'Gefällt dir AstraBB 1.0.0?',
                'poll_options' => "Ja klar\nAuf jeden Fall",
            ])
            ->assertRedirect();

        $thread = Thread::where('title', 'Test-Thema mit Umfrage')->firstOrFail();
        $poll = Poll::where('thread_id', $thread->id)->firstOrFail();
        $option = $poll->options()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('forum.poll.vote', $poll), ['option' => $option->id])
            ->assertRedirect();
        $this->assertEquals(1, $option->fresh()->votes_count);

        $this->actingAs($admin)
            ->post(route('forum.post.store', $thread), [
                'body' => 'Meine Antwort mit [quote]Zitat[/quote]',
            ])
            ->assertRedirect();

        $reply = Post::where('body', 'Meine Antwort mit [quote]Zitat[/quote]')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('forum.post.update', $reply), [
                'title' => 'Bearbeitet',
                'body' => 'Aktualisierter Beitrag',
                'edit_reason' => 'Tippfehler',
                'show_signature' => true,
                'parse_bbcode' => true,
                'parse_smilies' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('posts', ['id' => $reply->id, 'body' => 'Aktualisierter Beitrag', 'edit_reason' => 'Tippfehler']);

        $this->actingAs($admin)->post(route('forum.thread.subscribe', $thread))->assertRedirect();
        $this->assertDatabaseHas('thread_subscriptions', ['user_id' => $admin->id, 'thread_id' => $thread->id]);

        $this->actingAs($admin)->post(route('forum.post.report', $reply), ['reason' => 'Testmeldung'])->assertRedirect();
        $this->assertDatabaseHas('post_reports', ['post_id' => $reply->id, 'reason' => 'Testmeldung', 'status' => 'open']);
    }

    public function test_ucp_pm_box_style_switch_and_moderation_work(): void
    {
        $this->seed();
        $admin = User::where('name', 'Admin')->firstOrFail();
        $member = User::where('name', 'RetroFan')->firstOrFail();
        $thread = Thread::firstOrFail();

        // User CP
        $this->actingAs($member)->get(route('ucp.index'))->assertStatus(200);
        $this->actingAs($member)->put(route('ucp.profile.update'), [
            'location' => 'München',
            'signature' => '[b]Neue Signatur[/b]',
        ])->assertRedirect();
        $this->assertEquals('München', $member->fresh()->location);

        // Style switch
        $altStyle = Style::where('name', 'AstraBB Atelier')->firstOrFail();
        $this->actingAs($member)->post(route('style.switch'), ['style_id' => $altStyle->id])->assertRedirect();
        $this->assertEquals($altStyle->id, $member->fresh()->style_id);

        // PN-Box
        $this->actingAs($member)->post(route('pm.store'), [
            'recipient' => 'Admin',
            'subject' => 'Hallo Admin',
            'body' => 'Kurze Nachricht per PN :)',
        ])->assertRedirect();

        $pm = PrivateMessage::where('subject', 'Hallo Admin')->firstOrFail();
        $this->assertFalse($pm->is_read);

        $this->actingAs($admin)->get(route('pm.show', $pm))->assertStatus(200)->assertSee('Hallo Admin');
        $this->assertTrue($pm->fresh()->is_read);

        // Moderation permissions
        $this->actingAs($member)->post(route('mod.thread.close', $thread))->assertStatus(403);
        $this->actingAs($admin)->post(route('mod.thread.close', $thread))->assertRedirect();
        $this->assertTrue($thread->fresh()->is_closed);
    }

    public function test_smilies_cache_works_with_database_store_and_serializable_classes_disabled(): void
    {
        $this->seed();
        config(['cache.default' => 'database', 'cache.serializable_classes' => false]);

        $admin = User::where('name', 'Admin')->firstOrFail();

        // First call populates database cache, second call reads from database cache
        $this->get(route('members.show', $admin))->assertStatus(200)->assertSee($admin->name);
        $this->get(route('members.show', $admin))->assertStatus(200)->assertSee($admin->name);
    }

    public function test_image_attachments_render_inline_and_support_attach_bbcode(): void
    {
        Storage::fake('public');
        $this->seed();

        $admin = User::where('name', 'Admin')->firstOrFail();
        $thread = Thread::firstOrFail();

        $file = UploadedFile::fake()->create('photo.jpg', 12, 'image/jpeg');

        $this->actingAs($admin)
            ->post(route('forum.post.store', $thread), [
                'body' => 'Hier ist mein Foto!',
                'attachments' => [$file],
            ])
            ->assertRedirect();

        $attachment = Attachment::where('original_name', 'photo.jpg')->firstOrFail();
        $this->assertTrue($attachment->isImage());

        // Automatically shown in "Angehängte Bilder:" box
        $this->get(route('forum.thread', $thread))
            ->assertStatus(200)
            ->assertSee('Angehängte Bilder:')
            ->assertSee($attachment->previewUrl(), false);

        // Preview route serves the file
        $this->get($attachment->previewUrl())->assertStatus(200);

        // Inline [attach]ID[/attach] embeds in post body and avoids duplicate bottom box
        $post = $attachment->post;
        $post->update(['body' => 'Direkt im Text: [attach]'.$attachment->id.'[/attach]']);

        $this->get(route('forum.thread', $thread))
            ->assertStatus(200)
            ->assertDontSee('Angehängte Bilder:')
            ->assertSee($attachment->previewUrl(), false);

        // Author can delete attachment
        $this->actingAs($admin)
            ->delete(route('attachments.destroy', $attachment))
            ->assertRedirect();
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
    }
}
