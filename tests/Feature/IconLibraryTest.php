<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Style;
use App\Models\User;
use App\Support\BoardIcons;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IconLibraryTest extends TestCase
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

    public function test_icon_catalog_has_all_131_unique_icons_valid_categories_and_synonym_search(): void
    {
        $catalog = BoardIcons::catalog();
        $validCats = array_keys(BoardIcons::categories());

        $this->assertCount(134, $catalog);
        $this->assertSame('Auto', $catalog['car']['label']);

        foreach ($catalog as $key => $meta) {
            $this->assertNotEmpty($meta['label'], "Icon {$key} missing label");
            $this->assertNotEmpty($meta['paths'], "Icon {$key} missing SVG paths");
            $this->assertNotEmpty($meta['categories'], "Icon {$key} missing categories");
            foreach ($meta['categories'] as $cat) {
                $this->assertContains($cat, $validCats, "Icon {$key} has unknown category {$cat}");
                $this->assertNotSame('all', $cat);
            }
            $svg = (string) BoardIcons::svg($key);
            $this->assertStringContainsString('<svg ', $svg);
            $this->assertStringContainsString($meta['paths'], $svg);
        }

        // Verify German & English synonyms + umlaut folding
        $this->assertStringContainsString('bug', BoardIcons::searchHaystack('bug', $catalog['bug']));
        $this->assertStringContainsString('markt', BoardIcons::searchHaystack('shopping-cart', $catalog['shopping-cart']));
        $this->assertStringContainsString('film', BoardIcons::searchHaystack('clapperboard', $catalog['clapperboard']));
        $this->assertStringContainsString('podcast', BoardIcons::searchHaystack('mic', $catalog['mic']));
        $this->assertStringContainsString('fussball', BoardIcons::searchHaystack('goal', $catalog['goal']));
        $this->assertStringContainsString('fußball', BoardIcons::searchHaystack('goal', $catalog['goal']));
        $this->assertStringContainsString('git', BoardIcons::searchHaystack('git-branch', $catalog['git-branch']));
        $this->assertStringContainsString('faq', BoardIcons::searchHaystack('circle-help', $catalog['circle-help']));
    }

    public function test_svg_upload_sanitization_regression_preserves_current_color_and_strips_xss(): void
    {
        $dirty = '<svg viewBox="0 0 24 24" onload="alert(1)"><script>evil()</script><path stroke="currentColor" d="M2 2h20"/></svg>';
        $clean = BoardIcons::sanitizeSvg($dirty);

        $this->assertNotNull($clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onload', $clean);
        $this->assertStringContainsString('currentColor', $clean);
    }

    public function test_shared_icon_picker_renders_in_acp_boards_categories_and_awards_and_frontend_renders_new_icon(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $category = Board::where('is_category', true)->firstOrFail();
        $board = Board::where('is_category', false)->firstOrFail();

        // 1. ACP Board Edit
        $this->actingAs($admin)
            ->get(route('acp.boards.edit', $board))
            ->assertStatus(200)
            ->assertSee('134 Icons')
            ->assertSee('Automatisch')
            ->assertSee('Forum &amp; Support', false)
            ->assertSee('Technik &amp; Entwicklung', false)
            ->assertSee('Gaming &amp; Medien', false)
            ->assertSee('Sport &amp; Freizeit', false)
            ->assertSee('Alltag &amp; Gesellschaft', false)
            ->assertSee('Filmklappe');

        // 2. ACP Board Create
        $this->actingAs($admin)
            ->get(route('acp.boards.index'))
            ->assertStatus(200)
            ->assertSee('create-board-icon-wrap', false)
            ->assertSee('134 Icons');

        // 3. ACP Category Edit
        $this->actingAs($admin)
            ->get(route('acp.boards.edit', $category))
            ->assertStatus(200)
            ->assertSee('edit-category-icon-picker', false)
            ->assertSee('Kein Icon')
            ->assertSee('134 Icons');

        // 4. ACP Award Create
        $this->actingAs($admin)
            ->get(route('acp.awards.create'))
            ->assertStatus(200)
            ->assertSee('acp-award-icon-picker', false)
            ->assertSee('134 Icons');

        // 5. Assign new icon to board & verify frontend rendering
        $board->update(['icon' => 'clapperboard', 'icon_color' => '#00bcff']);
        $this->get(route('forum.index'))
            ->assertStatus(200)
            ->assertSee('M20.2 6 3 11', false);
    }
}
