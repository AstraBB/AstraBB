<?php

namespace Tests\Feature;

use App\Models\FaqCategory;
use App\Models\FaqItem;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\BoardIcons;
use App\Support\FaqManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FaqUxUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        $group = UserGroup::create([
            'title' => 'Administratoren',
            'can_view_board' => true,
            'can_access_acp' => true,
            'sort_order' => 1,
        ]);

        return User::factory()->create([
            'user_group_id' => $group->id,
            'is_admin' => true,
        ]);
    }

    public function test_default_faq_icons_and_labels_match_specification_and_public_view_never_forces_speech_bubble(): void
    {
        FaqManager::ensureInitialized();

        // All 8 required icon keys exist in central BoardIcons registry with German labels
        foreach (['list', 'info', 'messages-square', 'search', 'bell', 'award', 'palette', 'life-buoy'] as $key) {
            $this->assertNotNull(BoardIcons::svgOrNull($key), "Icon {$key} must exist in BoardIcons");
            $this->assertNotSame('Kein Icon', BoardIcons::label($key));
        }

        // Empty or unknown icon returns null (no forced speech bubble fallback!)
        $this->assertNull(BoardIcons::svgOrNull(null));
        $this->assertNull(BoardIcons::svgOrNull(''));
        $this->assertNull(BoardIcons::svgOrNull('unknown-legacy-icon-xyz'));
        $this->assertSame('Kein Icon', BoardIcons::label(null));

        // Verify all 7 default categories have exact expected icons & Kommunikation preserves legacy slug
        $expected = [
            'allgemeines' => ['Allgemeines', 'info'],
            'themen-und-beitraege' => ['Themen & Beiträge', 'messages-square'],
            'suche-und-navigation' => ['Suche & Navigation', 'search'],
            'nachrichten-und-benachrichtigungen' => ['Kommunikation', 'bell'],
            'community-und-auszeichnungen' => ['Community & Auszeichnungen', 'award'],
            'darstellung-und-einstellungen' => ['Darstellung & Einstellungen', 'palette'],
            'hilfe-und-support' => ['Hilfe & Support', 'life-buoy'],
        ];

        foreach ($expected as $slug => [$title, $icon]) {
            $cat = FaqCategory::where('slug', $slug)->first();
            $this->assertNotNull($cat, "Missing default category {$slug}");
            $this->assertSame($title, $cat->title);
            $this->assertSame($icon, $cat->icon);
        }

        // Public FAQ renders "Alle Fragen" with list icon and preserves legacy category slug URL
        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('Alle Fragen')
            ->assertSee('Kommunikation');

        $this->get(route('faq', ['kategorie' => 'nachrichten-und-benachrichtigungen']))
            ->assertOk()
            ->assertSee('Kommunikation');
    }

    public function test_idempotent_default_icon_migration_respects_custom_and_empty_values(): void
    {
        FaqManager::ensureInitialized();

        // Simulate legacy state for suche-und-navigation & nachrichten-und-benachrichtigungen,
        // while keeping darstellung-und-einstellungen intentionally empty ("Kein Icon")
        DB::table('faq_categories')->where('slug', 'suche-und-navigation')->update(['icon' => 'compass']);
        DB::table('faq_categories')->where('slug', 'nachrichten-und-benachrichtigungen')->update(['title' => 'Nachrichten & Benachrichtigungen']);
        DB::table('faq_categories')->where('slug', 'darstellung-und-einstellungen')->update(['icon' => null]);

        // Also customize allgemeines title & icon — must NEVER be touched
        DB::table('faq_categories')->where('slug', 'allgemeines')->update(['title' => 'Start & Einstieg', 'icon' => 'star']);

        $migration = require database_path('migrations/2026_12_26_120000_update_default_faq_category_icons_and_labels.php');
        $migration->up();

        $this->assertSame('search', FaqCategory::where('slug', 'suche-und-navigation')->value('icon'));
        $this->assertSame('Kommunikation', FaqCategory::where('slug', 'nachrichten-und-benachrichtigungen')->value('title'));
        // Intentionally empty icon MUST stay null
        $this->assertNull(FaqCategory::where('slug', 'darstellung-und-einstellungen')->value('icon'));
        // Customized title & icon MUST stay untouched
        $this->assertSame('Start & Einstieg', FaqCategory::where('slug', 'allgemeines')->value('title'));
        $this->assertSame('star', FaqCategory::where('slug', 'allgemeines')->value('icon'));
    }

    public function test_acp_faq_grouped_questions_consistent_tabs_and_filter_empty_states(): void
    {
        $admin = $this->makeAdmin();
        FaqManager::ensureInitialized();

        // All 3 ACP FAQ subpages render identical tab labels & dynamic counts
        $this->actingAs($admin)->get(route('acp.faq.index'))
            ->assertOk()
            ->assertSee('Fragen (32)')
            ->assertSee('Kategorien (7)')
            ->assertSee('Einstellungen')
            ->assertSee('Neue Frage')
            ->assertSee('faq-groups-container')
            ->assertSee('id="faq-bulk-bar" class="hidden', false);

        $this->actingAs($admin)->get(route('acp.faq.categories'))
            ->assertOk()
            ->assertSee('Fragen (32)')
            ->assertSee('Kategorien (7)')
            ->assertSee('Einstellungen')
            ->assertSee('Neue Kategorie')
            ->assertDontSee('Neue Kategorie anlegen');

        $this->actingAs($admin)->get(route('acp.faq.settings'))
            ->assertOk()
            ->assertSee('Fragen (32)')
            ->assertSee('Kategorien (7)')
            ->assertSee('Einstellungen');

        // Search with no matches shows filter empty state (not empty catalog state)
        $this->actingAs($admin)->get(route('acp.faq.index', ['q' => 'zzzz-no-such-faq-999']))
            ->assertOk()
            ->assertSee('Keine passenden Fragen gefunden')
            ->assertSee('Filter zurücksetzen')
            ->assertDontSee('Noch keine FAQ-Einträge vorhanden');

        // Search by slug still works
        $this->actingAs($admin)->get(route('acp.faq.index', ['q' => 'passwort-vergessen']))
            ->assertOk()
            ->assertSee('Ich habe mein Passwort vergessen.');
    }

    public function test_acp_category_form_icon_validation_slug_preservation_toggle_and_atomic_delete(): void
    {
        $admin = $this->makeAdmin();
        FaqManager::ensureInitialized();

        // Dedicated create form renders visual icon picker
        $this->actingAs($admin)->get(route('acp.faq.categories.create'))
            ->assertOk()
            ->assertSee('Neue Kategorie erstellen')
            ->assertSee('faq-cat-icon-picker')
            ->assertSee('Kein Icon');

        // Invalid icon rejected by server validation
        $this->actingAs($admin)->post(route('acp.faq.categories.store'), [
            'title' => 'Ungültiges Icon',
            'icon' => 'not-a-real-icon-key',
            'visibility' => 'public',
        ])->assertSessionHasErrors('icon');

        // Create category with valid icon
        $this->actingAs($admin)->post(route('acp.faq.categories.store'), [
            'title' => 'Kontosicherheit',
            'description' => 'Hinweise rund um sichere Zugänge.',
            'icon' => 'shield',
            'visibility' => 'public',
            'is_active' => '1',
        ])->assertRedirect(route('acp.faq.categories'));

        $cat = FaqCategory::where('title', 'Kontosicherheit')->firstOrFail();
        $originalSlug = $cat->slug;
        $this->assertSame('shield', $cat->icon);

        // Edit form renders & title change preserves existing slug
        $this->actingAs($admin)->get(route('acp.faq.categories.edit', $cat))
            ->assertOk()
            ->assertSee('Kategorie bearbeiten: Kontosicherheit')
            ->assertSee('Schild');

        $this->actingAs($admin)->put(route('acp.faq.categories.update', $cat), [
            'title' => 'Sicherheit & Konto',
            'description' => 'Aktualisiert',
            'icon' => '', // Explicitly "Kein Icon"
            'visibility' => 'members',
            'is_active' => '1',
        ])->assertRedirect(route('acp.faq.categories'));

        $cat->refresh();
        $this->assertSame('Sicherheit & Konto', $cat->title);
        $this->assertSame($originalSlug, $cat->slug);
        $this->assertNull($cat->icon);
        $this->assertSame('members', $cat->visibility);

        // Toggle active status
        $this->actingAs($admin)->post(route('acp.faq.categories.toggle', $cat))
            ->assertRedirect(route('acp.faq.categories'));
        $this->assertFalse($cat->fresh()->is_active);

        // Add an item to test atomic delete protections
        $item = FaqItem::create([
            'faq_category_id' => $cat->id,
            'slug' => 'test-sicherheit-frage',
            'question' => 'Test-Frage Sicherheit?',
            'answer_html' => '<p>Antwort</p>',
            'is_published' => true,
            'visibility' => 'public',
            'sort_order' => 10,
        ]);

        // Deleting non-empty category without mode rejected
        $this->actingAs($admin)->delete(route('acp.faq.categories.destroy', $cat))
            ->assertSessionHasErrors('category');
        $this->assertDatabaseHas('faq_categories', ['id' => $cat->id]);

        // Self-reference move rejected
        $this->actingAs($admin)->delete(route('acp.faq.categories.destroy', $cat), [
            'delete_mode' => 'move',
            'move_to_category_id' => $cat->id,
        ])->assertSessionHasErrors('category');
        $this->assertDatabaseHas('faq_categories', ['id' => $cat->id]);

        // Valid move atomically reassigns question and deletes category
        $targetCat = FaqCategory::where('slug', 'allgemeines')->firstOrFail();
        $this->actingAs($admin)->delete(route('acp.faq.categories.destroy', $cat), [
            'delete_mode' => 'move',
            'move_to_category_id' => $targetCat->id,
        ])->assertRedirect(route('acp.faq.categories'));

        $this->assertDatabaseMissing('faq_categories', ['id' => $cat->id]);
        $this->assertSame($targetCat->id, $item->fresh()->faq_category_id);
    }
}
