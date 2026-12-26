<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Runde9RegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function useOriginV1Style(): void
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

    public function test_mobile_mehr_drawer_is_scrollable_with_safe_area_and_escape_focus_return(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $response = $this->get(route('forum.index'));
        $response->assertStatus(200);
        $response->assertSee('overflow-y: auto;', false);
        $response->assertSee('overscroll-behavior: contain;', false);
        $response->assertSee('--ov1-mobile-header-h', false);
        $response->assertSee('safe-area-inset-bottom', false);
        $response->assertSee('preventScroll: true', false);
    }

    public function test_sky_contrast_tokens_and_dark_page_header_contrast_are_present(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $response = $this->get(route('forum.index'));
        $response->assertStatus(200);
        $response->assertSee('--ov1-brand-mark: var(--color-sky-400, #00bcff);', false);
        $response->assertSee('--obb-primary: var(--color-sky-400, #00bcff);', false);
        $response->assertSee('--obb-primary-hover: var(--color-sky-300, #74d4ff);', false);
        $response->assertSee('--obb-primary-ink: #061B31;', false);
        $response->assertSee('--obb-accent-text: var(--color-sky-700, #0069a8);', false);
        $response->assertSee('--obb-focus-ring: var(--color-sky-700, #0069a8);', false);
        $response->assertSee('color: #B4C2D7 !important;', false);
    }

    public function test_thread_view_uses_compact_mehr_menu_and_mobile_hierarchy(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $thread = Thread::firstOrFail();

        $response = $this->actingAs($admin)->get(route('forum.thread', $thread));
        $response->assertStatus(200);
        $response->assertSee('ov1-post-more-menu', false);
        $response->assertSee('data-ov1-breadcrumb', false);
        $response->assertSee('min-w-[44px] min-h-[44px]', false);
        $response->assertSee('Beitrag melden');
        $response->assertSee('Bearbeiten');
        $response->assertSee('Löschen');
    }

    public function test_calendar_only_prefills_today_on_current_month_and_handles_year_rollover(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();

        // Current month prefills today
        $this->actingAs($admin)
            ->get(route('calendar.index'))
            ->assertStatus(200)
            ->assertSee('id="cal-date" type="date" name="event_date" value="'.now()->toDateString().'"', false);

        // Next month (including year rollover) leaves event_date empty instead of today
        $nextYear = now()->year + 1;
        $this->actingAs($admin)
            ->get(route('calendar.index', ['year' => $nextYear, 'month' => 1]))
            ->assertStatus(200)
            ->assertSee('id="cal-date" type="date" name="event_date" value=""', false);

        // Creating an event on Jan 15 of next year displays it on Jan 15 in both Agenda & Grid
        $this->actingAs($admin)
            ->post(route('calendar.store'), [
                'title' => 'Neujahrs-Release-Party',
                'event_date' => sprintf('%04d-01-15', $nextYear),
                'description' => 'Test-Termin nach Jahreswechsel',
                'is_public' => '1',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('calendar.index', ['year' => $nextYear, 'month' => 1]))
            ->assertStatus(200)
            ->assertSee('Neujahrs-Release-Party')
            ->assertSee('15.01.'.$nextYear);
    }

    public function test_board_splits_stats_columns_and_empty_state_has_single_reset_action(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $board = Board::where('is_category', false)->whereNull('external_url')->firstOrFail();

        // Separate desktop columns
        $this->actingAs($admin)
            ->get(route('forum.board', $board))
            ->assertStatus(200)
            ->assertSee('<div class="lg:col-span-1 text-center">Antworten</div>', false)
            ->assertSee('<div class="lg:col-span-1 text-center">Aufrufe</div>', false)
            ->assertDontSee('Antworten / Aufrufe');

        // Empty search + filter state offers single clear reset label and only ONE "Neues Thema" button (in header)
        $emptyResponse = $this->actingAs($admin)
            ->get(route('forum.board', ['board' => $board, 'filter' => 'unanswered', 'q' => 'zzznonexistentxyz']));
        $emptyResponse->assertStatus(200);
        $emptyResponse->assertSee('Alle Filter zurücksetzen');
        $this->assertSame(1, substr_count($emptyResponse->getContent(), '>Neues Thema<') + substr_count($emptyResponse->getContent(), "Neues Thema\n"));
    }

    public function test_online_user_avatars_are_decorative_to_prevent_duplicate_screenreader_names(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $admin->forceFill(['avatar_url' => '/images/demo-avatar.png', 'last_activity_at' => now()])->save();

        $html = $this->actingAs($admin)->get(route('forum.index'))->assertStatus(200)->getContent();
        $this->assertStringContainsString('alt="" aria-hidden="true" class="w-4 h-4 rounded-full object-cover', $html);
    }
}
