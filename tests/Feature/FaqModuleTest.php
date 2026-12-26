<?php

namespace Tests\Feature;

use App\Models\CustomPage;
use App\Models\FaqCategory;
use App\Models\FaqItem;
use App\Models\NavigationItem;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserGroup;
use App\Permissions\PermissionResolver;
use App\Support\FaqManager;
use App\Support\NavigationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FaqModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        FaqManager::flushCache();
        NavigationManager::flushCache();
    }

    protected function admin(): User
    {
        return User::where('name', 'Admin')->firstOrFail();
    }

    protected function member(): User
    {
        return User::where('name', 'RetroFan')->firstOrFail();
    }

    public function test_fresh_install_seeds_7_categories_and_32_questions_idempotently_with_no_duplicate_nav_links(): void
    {
        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('Häufig gestellte Fragen')
            ->assertSee('Allgemeines')
            ->assertSee('Wie kann ich mich registrieren?')
            ->assertSee('Hilfe &amp; Support', false)
            ->assertSee('aria-label="Breadcrumb"', false);

        $this->assertSame(7, FaqCategory::count());
        $this->assertSame(32, FaqItem::count());

        // Deleting a default question must NOT recreate it on subsequent requests
        $first = FaqItem::where('slug', 'wie-kann-ich-mich-registrieren')->firstOrFail();
        $first->delete();
        FaqManager::flushCache();

        $this->get(route('faq'))->assertOk()->assertDontSee('Wie kann ich mich registrieren?');
        $this->assertSame(31, FaqItem::count());

        // Navigation has at most ONE FAQ link in main navigation
        NavigationManager::ensureDefaultNavigation();
        $mainNav = NavigationManager::resolveForFrontend(NavigationItem::LOCATION_MAIN, null, ['faq' => true]);
        $faqLinks = collect($mainNav)->filter(fn (array $n) => $n['url'] === route('faq'));
        $this->assertCount(1, $faqLinks);
    }

    public function test_module_deactivation_and_reactivation_preserves_data_and_hides_public_access(): void
    {
        FaqManager::ensureInitialized();
        $this->assertSame(32, FaqItem::count());

        // Disable FAQ module
        Setting::setValue('feature_faq', '0');
        FaqManager::flushCache();
        NavigationManager::flushCache();

        $this->get(route('faq'))->assertNotFound();
        $this->get(route('sitemap.xml'))->assertOk()->assertDontSee('<loc>'.route('faq').'</loc>', false);

        // Data is preserved in DB
        $this->assertSame(32, FaqItem::count());

        // Re-enable -> everything is back
        Setting::setValue('feature_faq', '1');
        FaqManager::flushCache();
        $this->get(route('faq'))->assertOk()->assertSee('Wie kann ich mich registrieren?');
        $this->get(route('sitemap.xml'))->assertOk()->assertSee('<loc>'.route('faq').'</loc>', false);
    }

    public function test_module_dependent_questions_hide_and_reappear_with_module_status(): void
    {
        FaqManager::ensureInitialized();

        // Disable awards & PM -> related questions disappear
        Setting::setValue('feature_awards', '0');
        Setting::setValue('feature_pm', '0');
        FaqManager::flushCache();

        $this->get(route('faq'))
            ->assertOk()
            ->assertDontSee('Was sind Auszeichnungen?')
            ->assertDontSee('Wie sende ich einem Mitglied eine private Nachricht?')
            ->assertSee('Wie kann ich mich registrieren?');

        // Re-enable -> questions reappear
        Setting::setValue('feature_awards', '1');
        Setting::setValue('feature_pm', '1');
        FaqManager::flushCache();

        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('Was sind Auszeichnungen?')
            ->assertSee('Wie sende ich einem Mitglied eine private Nachricht?');
    }

    public function test_public_search_category_filter_visibility_and_command_palette_integration(): void
    {
        FaqManager::ensureInitialized();
        $cat = FaqCategory::firstOrFail();

        // Create a draft & a members-only private question
        FaqItem::create([
            'faq_category_id' => $cat->id,
            'slug' => 'geheimer-entwurf',
            'question' => 'Geheimer Entwurf Zyklon',
            'answer_html' => '<p>Versteckt</p>',
            'is_published' => false,
            'visibility' => FaqItem::VISIBILITY_PUBLIC,
        ]);

        FaqItem::create([
            'faq_category_id' => $cat->id,
            'slug' => 'nur-mitglieder-zyklon',
            'question' => 'Mitgliederfrage Zyklon',
            'answer_html' => '<p>Geheimer Mitgliedertipp</p>',
            'is_published' => true,
            'visibility' => FaqItem::VISIBILITY_MEMBERS,
        ]);
        FaqManager::flushCache();

        // Guest search on /faq finds public answer text, hides draft & members-only, sets noindex on filtered URL
        $this->get(route('faq', ['q' => 'Glockensymbol']))
            ->assertOk()
            ->assertSee('Wo finde ich meine Benachrichtigungen?')
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->get(route('faq', ['q' => 'Zyklon']))
            ->assertOk()
            ->assertSee('Keine passenden Fragen gefunden.')
            ->assertDontSee('Geheimer Entwurf Zyklon')
            ->assertDontSee('Mitgliederfrage Zyklon');

        // Member sees members-only FAQ (with safe <mark> highlight), still NOT draft
        $this->actingAs($this->member())->get(route('faq', ['q' => 'Zyklon']))
            ->assertOk()
            ->assertSee('Mitgliederfrage <mark class="faq-mark">Zyklon</mark>', false)
            ->assertDontSee('Geheimer Entwurf');

        // Global forum search & command palette integrate visible FAQ items with direct anchor links
        $this->actingAs($this->member())->get(route('search.index', ['q' => 'Zyklon']))
            ->assertOk()
            ->assertSee('Mitgliederfrage Zyklon')
            ->assertSee('/faq#nur-mitglieder-zyklon')
            ->assertDontSee('Geheimer Entwurf Zyklon');

        $this->actingAs($this->member())->getJson(route('command-palette.search', ['scope' => 'forum', 'q' => 'Zyklon']))
            ->assertOk()
            ->assertSee('Mitgliederfrage Zyklon')
            ->assertDontSee('Geheimer Entwurf Zyklon');
    }

    public function test_acp_faq_crud_sanitization_category_delete_protection_and_permissions(): void
    {
        $admin = $this->admin();
        $member = $this->member();
        FaqManager::ensureInitialized();

        // Unauthorized member gets 403
        $this->actingAs($member)->get(route('acp.faq.index'))->assertForbidden();

        // Restricted editor with only admin.faq.view cannot edit/delete/settings
        $viewerGroup = UserGroup::create(['title' => 'FAQ Leser', 'can_access_acp' => true]);
        DB::table('group_permissions')->where('user_group_id', $viewerGroup->id)->delete();
        DB::table('group_permissions')->insert([
            ['user_group_id' => $viewerGroup->id, 'permission_key' => 'admin.access', 'value' => 'allow', 'created_at' => now(), 'updated_at' => now()],
            ['user_group_id' => $viewerGroup->id, 'permission_key' => 'admin.faq.view', 'value' => 'allow', 'created_at' => now(), 'updated_at' => now()],
        ]);
        PermissionResolver::flushCache();
        $viewer = User::create([
            'name' => 'FaqViewer',
            'email' => 'faqviewer@example.test',
            'password' => bcrypt('password'),
            'user_group_id' => $viewerGroup->id,
        ]);

        $this->actingAs($viewer)->get(route('acp.faq.index'))->assertOk();
        $this->actingAs($viewer)->get(route('acp.faq.create'))->assertForbidden();
        $this->actingAs($viewer)->get(route('acp.faq.categories'))->assertForbidden();
        $this->actingAs($viewer)->get(route('acp.faq.settings'))->assertForbidden();

        // Admin creates a new question with XSS payload -> sanitized server-side
        $cat1 = FaqCategory::orderBy('sort_order')->firstOrFail();
        $cat2 = FaqCategory::orderBy('sort_order')->skip(1)->firstOrFail();

        $this->actingAs($admin)->post(route('acp.faq.store'), [
            'faq_category_id' => $cat1->id,
            'question' => 'Sichere Testfrage?',
            'slug' => 'sichere-testfrage',
            'answer_html' => '<p>Sicherer Text</p><script>alert(1)</script><a href="javascript:alert(2)">Bad</a>',
            'is_published' => '1',
            'visibility' => 'public',
        ])->assertRedirect(route('acp.faq.index'));

        $created = FaqItem::where('slug', 'sichere-testfrage')->firstOrFail();
        $this->assertStringNotContainsString('<script', $created->answer_html);
        $this->assertStringNotContainsString('javascript:', $created->answer_html);

        // Slug rename creates redirect entry
        $this->actingAs($admin)->put(route('acp.faq.update', $created), [
            'faq_category_id' => $cat1->id,
            'question' => 'Sichere Testfrage?',
            'slug' => 'neue-testfrage',
            'answer_html' => '<p>Aktualisiert</p>',
            'is_published' => '1',
            'visibility' => 'public',
        ])->assertRedirect();

        $this->assertDatabaseHas('faq_slug_redirects', [
            'old_slug' => 'sichere-testfrage',
            'faq_item_id' => $created->id,
        ]);

        // Duplicate & Delete
        $this->actingAs($admin)->post(route('acp.faq.duplicate', $created))->assertRedirect();
        $copy = FaqItem::where('slug', 'like', 'neue-testfrage-kopie%')->firstOrFail();
        $this->assertFalse($copy->is_published);
        $this->actingAs($admin)->delete(route('acp.faq.destroy', $copy))->assertRedirect();
        $this->assertDatabaseMissing('faq_items', ['id' => $copy->id]);

        // Category delete protection: refuses silently deleting a category that still has questions
        $this->actingAs($admin)->delete(route('acp.faq.categories.destroy', $cat1))
            ->assertRedirect()
            ->assertSessionHasErrors('category');
        $this->assertDatabaseHas('faq_categories', ['id' => $cat1->id]);

        // Category delete with move_to_category_id moves questions cleanly and deletes category
        $countInCat1 = $cat1->items()->count();
        $this->actingAs($admin)->delete(route('acp.faq.categories.destroy', $cat1), [
            'delete_mode' => 'move',
            'move_to_category_id' => $cat2->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('faq_categories', ['id' => $cat1->id]);
        $this->assertSame($cat2->id, $created->fresh()->faq_category_id);
        $this->assertGreaterThanOrEqual($countInCat1, $cat2->items()->count());

        // FAQ settings reject unsafe javascript: support URL, accept safe HTTPS URL
        $this->actingAs($admin)->put(route('acp.faq.settings.update'), [
            'faq_title' => 'Hilfe & FAQ',
            'faq_support_type' => 'url',
            'faq_support_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('faq_support_url');

        $this->actingAs($admin)->put(route('acp.faq.settings.update'), [
            'faq_title' => 'Hilfe & FAQ',
            'faq_intro' => 'Willkommen in der Hilfe.',
            'faq_show_search' => '1',
            'faq_show_categories' => '1',
            'faq_single_open' => '1',
            'faq_support_type' => 'url',
            'faq_support_url' => 'https://example.com/support',
            'faq_support_label' => 'Support kontaktieren',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('Hilfe &amp; FAQ', false)
            ->assertSee('Support kontaktieren')
            ->assertSee('data-single-open="true"', false);
    }

    public function test_legacy_cms_faq_migration_preserves_custom_content_and_respects_unpublished_decision(): void
    {
        // Case A: Customized legacy CMS FAQ -> preserved as fallback until explicit import
        Setting::setValue('faq_initialized', '0');
        FaqCategory::query()->delete();
        FaqItem::query()->delete();

        CustomPage::query()->updateOrCreate(
            ['slug' => 'faq'],
            [
                'title' => 'Unsere Spezial-FAQ',
                'content' => '<h2>Eigene Frage Eins</h2><p>Eigene Antwort Eins.</p><h2>Eigene Frage Zwei</h2><p>Eigene Antwort Zwei.</p>',
                'content_format' => 'html',
                'status' => CustomPage::STATUS_PUBLISHED,
                'is_published' => true,
                'visibility' => CustomPage::VISIBILITY_PUBLIC,
            ]
        );
        FaqManager::flushCache();

        // Public /faq keeps serving legacy custom page until admin imports
        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('Eigene Frage Eins')
            ->assertSee('Eigene Antwort Eins.');
        $this->assertTrue(FaqManager::hasPendingLegacyImport());

        // Admin triggers controlled import -> creates draft FAQ items without losing content
        $this->actingAs($this->admin())->post(route('acp.faq.import-legacy'))->assertRedirect();
        $this->assertFalse(FaqManager::hasPendingLegacyImport());
        $this->assertDatabaseHas('faq_items', ['question' => 'Eigene Frage Eins', 'is_published' => false]);
        $this->assertDatabaseHas('faq_items', ['question' => 'Eigene Frage Zwei', 'is_published' => false]);

        // Case B: Operator intentionally unpublished legacy CMS FAQ -> module stays disabled
        Setting::setValue('faq_initialized', '0');
        Setting::setValue('feature_faq', '1');
        CustomPage::where('slug', 'faq')->update([
            'status' => CustomPage::STATUS_UNPUBLISHED,
            'is_published' => false,
        ]);
        FaqManager::flushCache();
        FaqManager::ensureInitialized();

        $this->assertFalse(FaqManager::isEnabled());
        $this->get(route('faq'))->assertNotFound();

        // Empty catalog shows quick-seed button in ACP and POST seed-defaults populates all 7 categories & 32 items
        FaqCategory::query()->delete();
        FaqItem::query()->delete();
        $this->actingAs($this->admin())->get(route('acp.faq.index'))
            ->assertOk()
            ->assertSee('Standard-FAQs importieren (32 Fragen)');
        $this->actingAs($this->admin())->post(route('acp.faq.seed-defaults'))
            ->assertRedirect(route('acp.faq.index'));
        $this->assertSame(7, FaqCategory::count());
        $this->assertSame(32, FaqItem::count());
    }
}
