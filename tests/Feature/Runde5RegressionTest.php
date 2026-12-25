<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\BoardGroupPermission;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\BbCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Runde5RegressionTest extends TestCase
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

    public function test_bbcode_render_excerpt_handles_long_lists_nested_formatting_links_quotes_and_code_examples(): void
    {
        // 1. Long BBCode list truncated cleanly at complete <li> boundaries (zero raw [list] / [*])
        $longList = "[b]Hallo Community![/b]\n\nWir haben viele Neuerungen:\n[list]\n"
            ."[*]Erster Highlight-Punkt mit ausreichend Text für einen realistischen Eintrag.\n"
            ."[*]Zweiter Highlight-Punkt mit [b][i][color=green]verschachtelter Formatierung[/color][/i][/b].\n"
            ."[*]Dritter Highlight-Punkt mit Link [url=https://example.org]AstraBB Doku[/url].\n"
            ."[*]Vierter Highlight-Punkt der über die maximale Vorschaulänge hinausgeht und sauber ausgelassen wird.\n"
            ."[*]Fünfter Highlight-Punkt ebenfalls außerhalb der Kürzung.\n"
            ."[/list]";

        $excerpt = BbCode::renderExcerpt($longList, 230);
        $this->assertTrue($excerpt['truncated']);
        $this->assertStringNotContainsString('[list]', $excerpt['html']);
        $this->assertStringNotContainsString('[*]', $excerpt['html']);
        $this->assertStringNotContainsString('[/list]', $excerpt['html']);
        $this->assertStringContainsString('<ul', $excerpt['html']);
        $this->assertStringContainsString('<li>Erster Highlight-Punkt', $excerpt['html']);
        $this->assertStringNotContainsString('Fünfter Highlight-Punkt', $excerpt['html']);

        // 2. Nested formatting, links, and quotes close cleanly
        $rich = "[quote=Admin]Wichtiger Hinweis[/quote]\nHier ist ein [b][i]wichtiger[/i][/b] [url=https://example.org]Link[/url] mit noch sehr viel weiterem Text dahinter.";
        $richEx = BbCode::renderExcerpt($rich, 65);
        $this->assertTrue($richEx['truncated']);
        $this->assertStringContainsString('obb-quote', $richEx['html']);
        $this->assertStringNotContainsString('[quote', $richEx['html']);

        // 3. Literal BBCode examples inside [code] blocks are preserved
        $codePost = "Beispiel für Listen:\n[code][list]\n[*]Punkt A\n[/list][/code]";
        $codeEx = BbCode::renderExcerpt($codePost, 400);
        $this->assertFalse($codeEx['truncated']);
        $this->assertStringContainsString('[list]', $codeEx['html']);
        $this->assertStringContainsString('[*]Punkt A', $codeEx['html']);

        $plainCode = BbCode::plainExcerpt($codePost, 200);
        $this->assertStringContainsString('[list]', $plainCode);
        $this->assertStringContainsString('[*]Punkt A', $plainCode);

        // 4. Portal renders long news post with clean HTML list & single truncation notice
        $this->seed();
        $this->useOriginV1Style();
        $newsBoardId = (int) Setting::getValue('portal_news_board_id', 2);
        $newsBoard = Board::find($newsBoardId) ?? Board::where('is_category', false)->whereNull('external_url')->firstOrFail();
        $admin = User::where('name', 'Admin')->firstOrFail();

        $t = Thread::create([
            'board_id' => $newsBoard->id,
            'user_id' => $admin->id,
            'title' => 'Portal Listen-Test News',
            'last_post_at' => now()->addMinute(),
            'created_at' => now()->addMinute(),
        ]);
        Post::create([
            'thread_id' => $t->id,
            'user_id' => $admin->id,
            'body' => str_repeat("Einleitungstext zur Ankündigung für alle Mitglieder. ", 8)."\n".$longList,
            'parse_bbcode' => true,
            'parse_smilies' => true,
        ]);

        $portalHtml = $this->get(route('portal'))->assertStatus(200)->getContent();
        $this->assertStringContainsString('Portal Listen-Test News', $portalHtml);
        $this->assertStringNotContainsString('[list]', $portalHtml);
        $this->assertStringNotContainsString('[*]', $portalHtml);
        $this->assertStringContainsString('Vorschau gekürzt', $portalHtml);
    }

    public function test_title_only_search_deduplicates_per_thread_keeps_same_title_threads_and_handles_large_threads(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('name', 'Admin')->firstOrFail();
        $board = Board::where('is_category', false)->whereNull('external_url')->where('is_closed', false)->firstOrFail();

        // Thread 1 with 4 posts (like MonstersGame thread 65)
        $t1 = Thread::create([
            'board_id' => $board->id,
            'user_id' => $admin->id,
            'title' => 'MonstersGame Nostalgie',
            'replies_count' => 3,
            'views_count' => 40,
            'last_post_at' => now(),
        ]);
        $lastP1 = null;
        for ($i = 1; $i <= 4; $i++) {
            $lastP1 = Post::create([
                'thread_id' => $t1->id,
                'user_id' => $admin->id,
                'body' => "Antwort Nummer {$i} im Thema.",
            ]);
        }
        $t1->update(['last_post_id' => $lastP1->id]);

        // Title-only search returns exactly 1 Thema (not 4 posts!)
        $this->get(route('search.index', ['q' => 'MonstersGame', 'title_only' => '1']))
            ->assertStatus(200)
            ->assertSee('1 Thema gefunden')
            ->assertSee('3 Antworten')
            ->assertSee('Zum letzten Beitrag');

        // Second distinct thread with IDENTICAL title -> BOTH must appear (2 Themen gefunden)
        $t2 = Thread::create([
            'board_id' => $board->id,
            'user_id' => $admin->id,
            'title' => 'MonstersGame Nostalgie',
            'replies_count' => 25, // > page size 20!
            'views_count' => 120,
            'last_post_at' => now()->addMinute(),
        ]);
        $lastP2 = null;
        for ($i = 1; $i <= 26; $i++) {
            $lastP2 = Post::create([
                'thread_id' => $t2->id,
                'user_id' => $admin->id,
                'body' => "Großer Thread Beitrag {$i}.",
            ]);
        }
        $t2->update(['last_post_id' => $lastP2->id]);

        $res = $this->get(route('search.index', ['q' => 'MonstersGame', 'title_only' => '1', 'sort' => 'replies']));
        $res->assertStatus(200)
            ->assertSee('2 Themen gefunden')
            ->assertSee('25 Antworten')
            ->assertSee(route('forum.thread', $t1), false)
            ->assertSee(route('forum.thread', $t2), false);

        // min_replies filter works accurately at thread level
        $this->get(route('search.index', ['q' => 'MonstersGame', 'title_only' => '1', 'min_replies' => '10']))
            ->assertStatus(200)
            ->assertSee('1 Thema gefunden')
            ->assertSee('25 Antworten');
    }

    public function test_fulltext_search_keeps_multiple_body_hits_deduplicates_pure_title_matches_and_distinguishes_badges(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('name', 'Admin')->firstOrFail();
        $board = Board::where('is_category', false)->whereNull('external_url')->where('is_closed', false)->firstOrFail();

        // Thread A: keyword ONLY in thread title (3 posts, none contain keyword in body) -> must appear ONCE as "Thema"
        $tTitle = Thread::create([
            'board_id' => $board->id,
            'user_id' => $admin->id,
            'title' => 'QuarzKomet Titel-Only-Diskussion',
            'replies_count' => 2,
            'last_post_at' => now(),
        ]);
        for ($i = 1; $i <= 3; $i++) {
            Post::create([
                'thread_id' => $tTitle->id,
                'user_id' => $admin->id,
                'title' => $i === 1 ? 'QuarzKomet Titel-Only-Diskussion' : 'RE: QuarzKomet Titel-Only-Diskussion',
                'body' => "Ganz normaler Beitrag {$i} ohne das Stichwort.",
            ]);
        }

        // Thread B: keyword in TWO different post bodies (not in title) -> BOTH posts appear as "Beitrag"
        $tBody = Thread::create([
            'board_id' => $board->id,
            'user_id' => $admin->id,
            'title' => 'Allgemeines Sammelthema',
            'replies_count' => 2,
            'last_post_at' => now(),
        ]);
        $pHit1 = Post::create(['thread_id' => $tBody->id, 'user_id' => $admin->id, 'body' => 'Erste Fundstelle für QuarzKomet im Fließtext.']);
        Post::create(['thread_id' => $tBody->id, 'user_id' => $admin->id, 'body' => 'Irrelevante Zwischenantwort.']);
        $pHit2 = Post::create(['thread_id' => $tBody->id, 'user_id' => $admin->id, 'body' => 'Zweite echte Fundstelle für QuarzKomet weiter unten.']);

        $res = $this->get(route('search.index', ['q' => 'QuarzKomet']));
        $res->assertStatus(200)
            ->assertSee('3 Treffer gefunden') // 1 pure title hit + 2 genuine body hits!
            ->assertSee('Erste Fundstelle für QuarzKomet')
            ->assertSee('Zweite echte Fundstelle für QuarzKomet')
            ->assertSee('Thema')
            ->assertSee('Beitrag')
            ->assertSee($pHit1->permalinkUrl(), false)
            ->assertSee($pHit2->permalinkUrl(), false);
    }

    public function test_command_palette_uses_german_schnellsuche_close_button_and_focus_trap(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $this->get(route('search.index'))
            ->assertStatus(200)
            ->assertDontSee('Command Palette')
            ->assertSee('Schnellsuche')
            ->assertSee('id="obb-cmd-close"', false)
            ->assertSee('setBackgroundInert', false)
            ->assertSee('getFocusableElements', false);
    }

    public function test_p2_polls_badges_calendar_birthdays_and_guest_post_actions(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        // Polls page omits duplicate "Umfrage" pill on thread rows and gives mobile titles line-clamp-3
        $pollsHtml = $this->get(route('search.polls'))->assertStatus(200)->getContent();
        $this->assertStringContainsString('line-clamp-3 sm:line-clamp-2', $pollsHtml);
        $this->assertStringNotContainsString('>Umfrage</span>', $pollsHtml);

        // Calendar agenda uses accessible birthday icon + break-words member name
        $user = User::where('name', 'Admin')->firstOrFail();
        $user->update(['birthday' => '1995-12-03']);
        $this->get(route('calendar.index', ['year' => 2026, 'month' => 12]))
            ->assertStatus(200)
            ->assertSee('aria-label="Geburtstag"', false)
            ->assertSee('obb-role-text font-semibold hover:underline break-words', false);

        // Guest post actions clearly show "Zum Antworten anmelden" alongside "Zum Zitieren anmelden"
        $thread = Thread::where('is_closed', false)->firstOrFail();
        $this->get(route('forum.thread', $thread))
            ->assertStatus(200)
            ->assertSee('Zum Antworten anmelden')
            ->assertSee('Zum Zitieren anmelden');
    }
}
