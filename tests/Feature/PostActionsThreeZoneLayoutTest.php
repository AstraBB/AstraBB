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
use Tests\TestCase;

class PostActionsThreeZoneLayoutTest extends TestCase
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

    public function test_post_actions_are_strictly_separated_across_header_profile_and_footer_with_central_scroll_top(): void
    {
        $this->seed();
        $this->useV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $memberGroup = UserGroup::where('title', 'Registrierte Benutzer')->firstOrFail();
        $author = User::factory()->create([
            'name' => 'WebsiteAutor',
            'user_group_id' => $memberGroup->id,
            'is_admin' => false,
            'is_approved' => true,
            'homepage' => 'https://astrabb.example.org',
        ]);

        $board = Board::where('is_category', false)->firstOrFail();
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $author->id, 'title' => 'Drei-Zonen-Test']);
        $post = Post::create(['thread_id' => $thread->id, 'user_id' => $author->id, 'body' => 'Hallo drei Zonen!']);

        $res = $this->actingAs($admin)->get(route('forum.thread', $thread));
        $res->assertOk();
        $html = $res->getContent();

        // Extract article HTML for our post
        $articleStart = strpos($html, 'id="post-'.$post->id.'"');
        $this->assertNotFalse($articleStart);
        $articleEnd = strpos($html, '</article>', $articleStart);
        $this->assertNotFalse($articleEnd);
        $article = substr($html, $articleStart, $articleEnd - $articleStart);

        // Extract header, aside, footer within article
        preg_match('/<header\b[^>]*>(.*?)<\/header>/s', $article, $headerMatch);
        preg_match('/<aside\b[^>]*>(.*?)<\/aside>/s', $article, $asideMatch);
        preg_match('/<footer\b[^>]*>(.*?)<\/footer>/s', $article, $footerMatch);

        $header = $headerMatch[1] ?? '';
        $aside = $asideMatch[1] ?? '';
        $footer = $footerMatch[1] ?? '';

        // 1. Header: Bearbeiten -> Weitere Beitragsaktionen -> #1
        $posEdit = strpos($header, 'Beitrag bearbeiten');
        $posMore = strpos($header, 'Weitere Beitragsaktionen');
        $posNum = strpos($header, '#1</a>');
        $this->assertNotFalse($posEdit);
        $this->assertNotFalse($posMore);
        $this->assertNotFalse($posNum);
        $this->assertLessThan($posMore, $posEdit);
        $this->assertLessThan($posNum, $posMore);
        $this->assertStringContainsString('Beitragslink kopieren', $header);
        $this->assertStringContainsString('Beitrag löschen', $header);

        // 2. Profile Column: PN, safe Website (rel="noopener noreferrer ugc"), Beiträge; no standalone "Profil" button
        $this->assertStringContainsString('Private Nachricht an WebsiteAutor senden', $aside);
        $this->assertStringContainsString('https://astrabb.example.org', $aside);
        $this->assertStringContainsString('rel="noopener noreferrer ugc"', $aside);
        $this->assertStringContainsString('Beiträge von WebsiteAutor ansehen', $aside);
        $this->assertStringContainsString('Benutzeraktionen für WebsiteAutor', $aside);
        $this->assertStringNotContainsString('>Profil<', $aside);

        // 3. Footer: ONLY Bedanken, Zitieren, icon-only Mehrfachzitat (no Bearbeiten, Mehr, Profil/PN/WWW, Nach oben)
        $this->assertStringContainsString('Bedanken', $footer);
        $this->assertStringContainsString('Zitieren', $footer);
        $this->assertStringContainsString('aria-label="Mehrfachzitat"', $footer);
        $this->assertStringNotContainsString('<span>Mehrfachzitat</span>', $footer);
        $this->assertStringNotContainsString('Bearbeiten', $footer);
        $this->assertStringNotContainsString('Weitere Beitragsaktionen', $footer);
        $this->assertStringNotContainsString('>Profil<', $footer);
        $this->assertStringNotContainsString('>WWW<', $footer);
        $this->assertStringNotContainsString('Nach oben', $footer);

        // 4. Central Scroll-to-Top button rendered exactly once on the page
        $this->assertSame(1, substr_count($html, 'id="ov1-scroll-top-btn"'));
    }

    public function test_user_actions_remain_visible_when_profile_fields_and_avatar_are_disabled_and_reject_unsafe_urls(): void
    {
        $this->seed();
        $this->useV1Style();

        Setting::setValue('postbit_show_avatar', '0');
        Setting::setValue('postbit_show_profile_fields', '0');
        Setting::setValue('feature_pm', '0');
        Setting::setValue('feature_thanks', '0');

        $admin = User::where('is_admin', true)->firstOrFail();
        $memberGroup = UserGroup::where('title', 'Registrierte Benutzer')->firstOrFail();
        $author = User::factory()->create([
            'name' => 'UnsafeUrlAutor',
            'user_group_id' => $memberGroup->id,
            'is_admin' => false,
            'is_approved' => true,
            'homepage' => 'javascript:alert(1)',
        ]);

        $board = Board::where('is_category', false)->firstOrFail();
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $author->id, 'title' => 'Unsafe URL Test']);
        $post = Post::create(['thread_id' => $thread->id, 'user_id' => $author->id, 'body' => 'Test']);

        $res = $this->actingAs($admin)->get(route('forum.thread', $thread));
        $res->assertOk();
        $html = $res->getContent();

        // Unsafe javascript: URL must never be rendered
        $this->assertStringNotContainsString('javascript:alert(1)', $html);
        // PM & Thanks disabled -> hidden
        $this->assertStringNotContainsString('Private Nachricht an UnsafeUrlAutor senden', $html);
        $this->assertStringNotContainsString('Bedanken', $html);
        // User search action still available despite disabled profile fields & avatar
        $this->assertStringContainsString('Beiträge von UnsafeUrlAutor ansehen', $html);
        // Author username link still points to profile
        $this->assertStringContainsString(route('members.show', $author), $html);
    }

    public function test_guest_and_regular_member_only_see_permitted_actions_and_server_enforces_authorization(): void
    {
        $this->seed();
        $this->useV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $memberGroup = UserGroup::where('title', 'Registrierte Benutzer')->firstOrFail();
        $member = User::factory()->create([
            'name' => 'NormalMember',
            'user_group_id' => $memberGroup->id,
            'is_admin' => false,
            'is_approved' => true,
        ]);

        $board = Board::where('is_category', false)->firstOrFail();
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $admin->id, 'title' => 'Rechte-Test']);
        $adminPost = Post::create(['thread_id' => $thread->id, 'user_id' => $admin->id, 'body' => 'Admin-Text']);

        // Guest view
        $guestRes = $this->get(route('forum.thread', $thread));
        $guestRes->assertOk();
        $guestRes->assertSee('Weitere Beitragsaktionen');
        $guestRes->assertSee('Beitragslink kopieren');
        $guestRes->assertDontSee('Beitrag bearbeiten');
        $guestRes->assertDontSee('Beitrag löschen');
        $guestRes->assertDontSee('Beitrag melden');

        // Regular member viewing admin's post
        $memberRes = $this->actingAs($member)->get(route('forum.thread', $thread));
        $memberRes->assertOk();
        $memberRes->assertSee('Bedanken');
        $memberRes->assertSee('Zitieren');
        $memberRes->assertSee('aria-label="Mehrfachzitat"', false);
        $memberRes->assertSee('Beitrag melden');
        $memberRes->assertDontSee('Beitrag bearbeiten');
        $memberRes->assertDontSee('Beitrag löschen');
        $memberRes->assertDontSee('Beitrag abtrennen');

        // Direct unauthorized requests remain blocked server-side
        $this->actingAs($member)->get(route('forum.post.edit', $adminPost))->assertForbidden();
        $this->actingAs($member)->delete(route('forum.post.destroy', $adminPost))->assertForbidden();
    }
}
