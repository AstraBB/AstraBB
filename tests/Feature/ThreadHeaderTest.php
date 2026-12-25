<?php

namespace Tests\Feature;

use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThreadHeaderTest extends TestCase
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

    public function test_moderator_sees_three_row_thread_header_with_exact_action_order_and_icon_metadata(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $thread = Thread::query()->whereNotNull('prefix')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('forum.thread', $thread));
        $response->assertStatus(200);

        // 3-row CSS Grid + inline prefix before H1
        $response->assertSee('id="ov1-thread-head"', false);
        $response->assertSee('class="ov1-th-grid"', false);
        $response->assertSeeInOrder([
            'data-th-prefix',
            e($thread->prefix),
            'data-th-heading',
            e($thread->title),
        ], false);

        // Exact 4 action controls in order (Subscribe, Moderieren, Weitere Aktionen [Letzter Beitrag first -> Neues Thema -> Druckvorschau], Antworten)
        $response->assertSeeInOrder([
            'data-th-bar',
            'data-th-meta',
            'data-th-meta-last-post',
            'data-th-icon-group',
            'data-th-action-sub',
            'Thema abonnieren',
            'data-th-action-mod',
            'Moderieren',
            'data-th-action-more',
            'Weitere Aktionen',
            'data-th-menu-last-post',
            'Letzter Beitrag',
            'Neues Thema',
            'Druckvorschau',
            'ov1-th-reply-btn',
            'Antworten',
        ], false);

        // Metadata row without "Erstellt von"
        $response->assertDontSee('Erstellt von');
        $response->assertSee('Letzter Beitrag');
    }

    public function test_regular_member_does_not_see_moderation_shield_and_new_thread_is_only_in_more_menu(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $member = User::where('is_admin', false)
            ->whereHas('group', fn ($q) => $q->where('can_moderate', false)->where('can_access_acp', false))
            ->firstOrFail();
        $thread = Thread::query()->where('is_closed', false)->firstOrFail();

        $response = $this->actingAs($member)->get(route('forum.thread', $thread));
        $response->assertStatus(200);
        $response->assertSee('data-th-action-sub>', false);
        $response->assertDontSee('data-th-action-mod>', false);
        $response->assertSee('data-th-action-more>', false);
        $response->assertSee('Neues Thema');
        $response->assertSee('Druckvorschau');
    }

    public function test_thread_without_prefix_and_guest_view_render_cleanly(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $thread = Thread::query()->where('is_closed', false)->firstOrFail();
        $thread->forceFill(['prefix' => null])->save();

        $response = $this->get(route('forum.thread', $thread));
        $response->assertStatus(200);
        $response->assertDontSee('class="obb-prefix-badge ov1-th-prefix"', false);
        $response->assertSee('Anmelden zum Antworten');
        $response->assertDontSee('data-th-action-sub>', false);
        $response->assertDontSee('data-th-action-mod>', false);
        $response->assertSee('data-th-action-more>', false);
        $response->assertSee('Druckvorschau');
    }

    public function test_closed_thread_hides_reply_button_for_regular_member(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $member = User::where('is_admin', false)
            ->whereHas('group', fn ($q) => $q->where('can_moderate', false))
            ->firstOrFail();
        $thread = Thread::query()->firstOrFail();
        $thread->forceFill(['is_closed' => true])->save();

        $response = $this->actingAs($member)->get(route('forum.thread', $thread));
        $response->assertStatus(200);
        $response->assertDontSee('class="ov1-btn-primary ov1-th-reply-btn"', false);
        $response->assertSee('Geschlossen');
    }
}
