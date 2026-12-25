<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\CalendarEvent;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Support\BbCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Runde4RegressionTest extends TestCase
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

    public function test_guest_quote_and_reply_redirect_and_single_use_quote_preparation(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $board = Board::where('is_category', false)->whereNull('external_url')->where('is_closed', false)->firstOrFail();
        $thread = Thread::where('board_id', $board->id)->firstOrFail();
        $post = $thread->posts()->firstOrFail();

        // Guest on board sees "Zum Erstellen anmelden"
        $this->get(route('forum.board', $board))
            ->assertStatus(200)
            ->assertSee('Zum Erstellen anmelden')
            ->assertDontSee('Anmelden für Thema');

        // Guest on thread sees "Zum Zitieren anmelden" with quote_post param (no dead JS button)
        $this->get(route('forum.thread', $thread))
            ->assertStatus(200)
            ->assertSee('Zum Zitieren anmelden')
            ->assertSee('quote_post%3D'.$post->id, false);

        // Guest follows quote login link -> logs in -> lands on thread with pendingQuote
        $admin = User::where('name', 'Admin')->firstOrFail();
        $admin->update(['password' => bcrypt('secret-pass-r4')]);

        $redirectTarget = route('forum.thread', ['thread' => $thread, 'quote_post' => $post->id], false).'#quick-reply';
        $this->get(route('login', ['redirect' => $redirectTarget]))->assertStatus(200);

        $this->post('/login', [
            'name' => $admin->name,
            'password' => 'secret-pass-r4',
        ])->assertRedirect($redirectTarget);

        // Authenticated landing with quote_post renders pending quote payload
        $this->actingAs($admin)
            ->get(route('forum.thread', ['thread' => $thread, 'quote_post' => $post->id]))
            ->assertStatus(200)
            ->assertSee('obb_applied_quote_', false)
            ->assertSee('ov1-quote-status', false);
    }

    public function test_aborted_quote_login_does_not_leak_into_later_normal_login(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $thread = Thread::firstOrFail();
        $post = $thread->posts()->firstOrFail();
        $admin = User::where('name', 'Admin')->firstOrFail();
        $admin->update(['password' => bcrypt('secret-pass-r4')]);

        // Start quote login flow, then abandon and open normal /login
        $this->get(route('login', ['redirect' => "/thread/{$thread->id}?quote_post={$post->id}#quick-reply"]))->assertStatus(200);
        $this->get(route('login'))->assertStatus(200);

        $this->post('/login', [
            'name' => $admin->name,
            'password' => 'secret-pass-r4',
        ])->assertRedirect(route('forum.index'));
    }

    public function test_dark_mode_link_tokens_and_bbcode_signature_colors(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        // Free-form BBCode [color=green] preserves light color & computes dark-safe color
        $rendered = BbCode::render('[color=green][b]Super-Moderatorin[/b][/color]');
        $this->assertStringContainsString('--bb-c-light:green', $rendered);
        $this->assertStringContainsString('--bb-c-dark:#65D99A', $rendered);
        $this->assertStringContainsString('obb-bb-color', $rendered);

        // Dark mode CSS defines Sky 400 link & primary button tokens
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('--obb-link-color: var(--color-sky-400, #00bcff)', false)
            ->assertSee('--obb-primary-ink: #061B31', false);
    }

    public function test_classic_category_collapse_includes_column_header_and_aria(): void
    {
        $this->seed();
        $this->useOriginV1Style();
        Setting::setValue('default_board_view_mode', 'classic');

        $category = Board::where('is_category', true)->where('is_hidden', false)->orderBy('sort_order')->firstOrFail();

        $response = $this->get('/');
        $response->assertStatus(200);
        $html = $response->getContent();

        $this->assertStringContainsString('aria-controls="ov1-cat-body-'.$category->id.'"', $html);
        $this->assertStringContainsString('aria-expanded="true"', $html);
        $this->assertStringContainsString('aria-label="Kategorie '.$category->title.' ein- oder ausklappen"', $html);

        // Verify the Classic column headings ("Letzter Beitrag") appear AFTER <div id="ov1-cat-body-{id}">
        $bodyPos = strpos($html, 'id="ov1-cat-body-'.$category->id.'"');
        $colHeaderPos = strpos($html, 'Letzter Beitrag', (int) $bodyPos);
        $this->assertNotFalse($bodyPos);
        $this->assertNotFalse($colHeaderPos);
        $this->assertGreaterThan($bodyPos, $colHeaderPos);
    }

    public function test_mobile_thread_metadata_keeps_author_and_replies_separate_from_board(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $response = $this->get(route('search.new', ['hours' => 168]));
        $response->assertStatus(200);
        $html = $response->getContent();

        // Mobile meta uses flex-wrap for author + replies and puts board in its own "in <a...>" line
        $this->assertStringContainsString('obb-role-text font-medium break-words', $html);
        $this->assertStringContainsString('in <a href="', $html);
    }

    public function test_calendar_renders_mobile_chronological_agenda_with_weekend_and_multi_entries(): void
    {
        $this->seed();
        $this->useOriginV1Style();
        $admin = User::where('name', 'Admin')->firstOrFail();

        // Saturday 2026-12-12 (2 events) + Sunday 2026-12-13 (1 event)
        CalendarEvent::create([
            'user_id' => $admin->id,
            'title' => 'Samstag-Event Eins',
            'description' => 'Erster Termin am Wochenende',
            'event_date' => '2026-12-12',
            'is_public' => true,
        ]);
        CalendarEvent::create([
            'user_id' => $admin->id,
            'title' => 'Samstag-Event Zwei',
            'description' => 'Zweiter Termin am selben Tag',
            'event_date' => '2026-12-12',
            'is_public' => true,
        ]);
        CalendarEvent::create([
            'user_id' => $admin->id,
            'title' => 'Sonntag-Community-Talk',
            'event_date' => '2026-12-13',
            'is_public' => true,
        ]);

        $this->get(route('calendar.index', ['year' => 2026, 'month' => 12]))
            ->assertStatus(200)
            ->assertSee('obb-cal-agenda', false)
            ->assertSee('Monatsliste')
            ->assertSee('Monatsraster')
            ->assertSee('Samstag, 12.12.2026')
            ->assertSee('Sonntag, 13.12.2026')
            ->assertSee('Samstag-Event Eins')
            ->assertSee('Samstag-Event Zwei')
            ->assertSee('Sonntag-Community-Talk')
            ->assertSee('2 Einträge');
    }

    public function test_logo_kerning_tablet_search_and_portal_order(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('aria-label="AstraBB"', false)
            ->assertSee('viewBox="-4 0 225 64"', false)
            ->assertSee('ov1-kbd-shortcut hidden lg:inline-flex', false)
            ->assertSee('aria-label="Forum durchsuchen (Strg+K)"', false);

        $portalHtml = $this->get(route('portal'))->assertStatus(200)->getContent();
        $centerPos = strpos($portalHtml, 'lg:col-start-4');
        $leftPos = strpos($portalHtml, 'lg:col-start-1');
        $this->assertNotFalse($centerPos);
        $this->assertNotFalse($leftPos);
        $this->assertLessThan($leftPos, $centerPos);
    }
}
