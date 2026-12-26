<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Post;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Support\BbCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForumAndEditorUiPolishTest extends TestCase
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

    public function test_forum_overview_removes_subforum_label_and_hides_mobile_stats(): void
    {
        $this->seed();
        $this->useV1Style();

        $parent = Board::where('is_category', false)->firstOrFail();
        Board::create([
            'title' => 'Unterforum Alpha',
            'slug' => 'unterforum-alpha',
            'parent_id' => $parent->id,
            'is_category' => false,
            'sort_order' => 1,
        ]);

        $res = $this->get(route('forum.index'));
        $res->assertOk();
        $res->assertDontSee('Unterforen:');
        $res->assertSee('Unterforum Alpha');
        $res->assertSee('aria-label="Unterforen von ', false);
    }

    public function test_thread_postbit_consolidated_actions_multiquote_and_flat_editor_toolbar(): void
    {
        $this->seed();
        $this->useV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $thread = Thread::firstOrFail();

        $res = $this->actingAs($admin)->get(route('forum.thread', $thread));
        $res->assertOk();

        // Multi-quote renamed from "+ Zitat" to "Mehrfachzitat"
        $res->assertDontSee('>+ Zitat<', false);
        $res->assertSee('Mehrfachzitat');
        $res->assertSee('Zitate einfügen');
        $res->assertSee('Leeren');

        // Consolidated post actions: Bearbeiten direct, Copy link & Report in Mehr menu
        $res->assertSee('Bearbeiten');
        $res->assertSee('Beitragslink kopieren');
        $res->assertSee('Beitrag melden');

        // Flat editor toolbar with 4 groups, list buttons, simplified placeholder & subtle upload hint
        $res->assertSee('astra-tb-btn', false);
        $res->assertSee('data-editor-action="bulletList"', false);
        $res->assertSee('data-editor-action="orderedList"', false);
        $res->assertSee('placeholder="Schreibe deine Antwort …"', false);
        $res->assertSee('Bilder per Drag &amp; Drop oder Strg+V anhängen', false);
    }

    public function test_bbcode_renders_ordered_and_unordered_lists(): void
    {
        $ordered = BbCode::render("[list=1]\n[*]Eins\n[*]Zwei\n[/list]");
        $this->assertStringContainsString('<ol class="list-decimal list-inside my-1">', $ordered);
        $this->assertStringContainsString('<li>Eins</li><li>Zwei</li>', $ordered);

        $unordered = BbCode::render("[list]\n[*]Alpha\n[*]Beta\n[/list]");
        $this->assertStringContainsString('<ul class="list-disc list-inside my-1">', $unordered);
        $this->assertStringContainsString('<li>Alpha</li><li>Beta</li>', $unordered);
    }
}
