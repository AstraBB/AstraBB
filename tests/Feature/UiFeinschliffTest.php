<?php

namespace Tests\Feature;

use App\Models\PrivateMessage;
use App\Models\Style;
use App\Models\User;
use App\Support\BbCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiFeinschliffTest extends TestCase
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

    public function test_shared_motion_tokens_typography_and_subforum_chips(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('--ov1-ease: cubic-bezier(0.2, 0, 0, 1);', false);
        $response->assertSee('font-variant-numeric: tabular-nums;', false);
        $response->assertSee('ov1-subforum-chip', false);
        $response->assertSee('ov1-collapsible', false);
        $response->assertSee('ov1-collapse-chevron', false);
    }

    public function test_pm_inbox_uses_outline_envelopes_and_sr_only_status_instead_of_red_neu(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $sender = User::where('id', '!=', $admin->id)->firstOrFail();

        PrivateMessage::create([
            'sender_id' => $sender->id,
            'recipient_id' => $admin->id,
            'subject' => 'Ungelesene Test-PN',
            'body' => 'Hallo!',
            'is_read' => false,
        ]);
        PrivateMessage::create([
            'sender_id' => $sender->id,
            'recipient_id' => $admin->id,
            'subject' => 'Gelesene Test-PN',
            'body' => 'Schon gelesen.',
            'is_read' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('pm.index'));
        $response->assertStatus(200);
        $response->assertDontSee('>NEU<', false);
        $response->assertSee('<span class="sr-only">Status</span>', false);
        $response->assertSee('<span class="sr-only">Ungelesen</span>', false);
        $response->assertSee('<span class="sr-only">Gelesen</span>', false);
        $response->assertSee('Ungelesene Test-PN');
        $response->assertSee('Gelesene Test-PN');
    }

    public function test_profile_uses_panel_headers_unified_stats_and_more_actions_menu(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $member = User::where('id', '!=', $admin->id)->firstOrFail();
        $member->forceFill(['last_activity_at' => now()])->save();

        $response = $this->actingAs($admin)->get(route('members.show', $member));
        $response->assertStatus(200);
        $response->assertSee('ov1-panel-header', false);
        $response->assertSee('min-h-[48px] px-5', false);
        $response->assertDontSee('Gerade online');
        $response->assertSee('Status: Online');
        $response->assertSee('PN senden');
        $response->assertSee('Alle Beiträge');
        $response->assertSee('Profillink kopieren');
        $response->assertSee('Benutzer ignorieren');
        $response->assertSee('Im ACP bearbeiten');
        $response->assertSee('erhaltene Bedankungen');
    }

    public function test_profile_preview_html_shortens_urls_and_highlights_mentions(): void
    {
        $raw = '[quote=Admin]Alter Text[/quote]Hallo @Phil, schau mal hier: https://www.example.com/very/long/path/to/article?foo=bar&baz=123 [b]super[/b]!';
        $html = BbCode::profilePreviewHtml($raw, 220);

        $this->assertStringNotContainsString('[quote', $html);
        $this->assertStringNotContainsString('[b]', $html);
        $this->assertStringContainsString('@Phil', $html);
        $this->assertStringContainsString('href="https://www.example.com/very/long/path/to/article?foo=bar&amp;baz=123"', $html);
        $this->assertStringContainsString('>example.com</a>', $html);
    }
}
