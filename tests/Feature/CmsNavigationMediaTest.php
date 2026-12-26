<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\CmsMedia;
use App\Models\CmsPageRedirect;
use App\Models\CmsPageRevision;
use App\Models\CustomPage;
use App\Models\NavigationItem;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserGroup;
use App\Permissions\PermissionResolver;
use App\Support\CmsHtmlSanitizer;
use App\Support\NavigationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsNavigationMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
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

    // =========================================================================
    // 1. CMS PAGES: LIFECYCLE, DRAFT-ON-PUBLISHED, VISIBILITY, REVISIONS, SEO
    // =========================================================================

    public function test_cms_page_crud_draft_publish_unpublish_duplicate_trash_restore_and_force_delete(): void
    {
        $admin = $this->admin();

        // Overview & create screen
        $this->actingAs($admin)->get(route('acp.pages.index'))->assertOk()->assertSee('Seiten');
        $this->actingAs($admin)->get(route('acp.pages.create'))->assertOk()->assertSee('Neue Seite erstellen');

        // Create as draft
        $this->actingAs($admin)->post(route('acp.pages.store'), [
            'title' => 'Community Leitfaden',
            'subtitle' => 'Alles Wichtige auf einen Blick',
            'slug' => 'community-leitfaden',
            'content_format' => 'html',
            'content' => '<h2>Willkommen</h2><p>Das ist der erste Entwurf.</p>',
            'layout' => 'reading',
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
            'submit_action' => 'save_draft',
            'show_title' => '1',
            'show_toc' => '1',
        ])->assertRedirect();

        $page = CustomPage::where('slug', 'community-leitfaden')->firstOrFail();
        $this->assertSame(CustomPage::STATUS_DRAFT, $page->status);
        $this->assertGreaterThanOrEqual(1, $page->revisions()->count());

        // Draft is not accessible to guests (404), but ACP preview works
        auth()->logout();
        $this->get(route('pages.show', 'community-leitfaden'))->assertNotFound();
        $this->actingAs($admin)->get(route('acp.pages.preview', $page))
            ->assertOk()
            ->assertSee('Vorschau')
            ->assertSee('Das ist der erste Entwurf.');

        // Publish page
        $this->actingAs($admin)->post(route('acp.pages.publish', $page))->assertRedirect();
        $page->refresh();
        $this->assertSame(CustomPage::STATUS_PUBLISHED, $page->status);
        $this->assertNotNull($page->published_at);

        // Publicly visible with TOC & breadcrumbs, no hidden fallback subtitle when empty
        $this->get(route('pages.show', 'community-leitfaden'))
            ->assertOk()
            ->assertSee('Community Leitfaden')
            ->assertSee('Das ist der erste Entwurf.')
            ->assertSee('aria-label="Breadcrumb"', false);

        // Built-in /rules with empty subtitle must NOT inject a hidden hardcoded subtitle
        CustomPage::ensureDefaultPages();
        $rules = CustomPage::where('slug', 'rules')->firstOrFail();
        $rules->update(['subtitle' => null, 'show_breadcrumbs' => false]);
        $this->get(route('rules'))
            ->assertOk()
            ->assertDontSee('Gemeinsame Regeln für ein respektvolles Miteinander in der Community.')
            ->assertDontSee('aria-label="Breadcrumb"', false);
        $rules->update(['show_breadcrumbs' => true]);
        $this->get(route('rules'))
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false);

        // Pending draft on published page: live stays unchanged until published
        $this->actingAs($admin)->put(route('acp.pages.update', $page), [
            'title' => 'Community Leitfaden v2 (Entwurf)',
            'slug' => 'community-leitfaden',
            'content_format' => 'html',
            'content' => '<p>Geheimer neuer Entwurfstext.</p>',
            'layout' => 'reading',
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
            'submit_action' => 'save_draft',
            'content_version' => $page->content_version,
        ])->assertRedirect();

        $page->refresh();
        $this->assertTrue($page->hasPendingDraft());

        // Guests still see old live content
        auth()->logout();
        $this->get(route('pages.show', 'community-leitfaden'))
            ->assertOk()
            ->assertSee('Das ist der erste Entwurf.')
            ->assertDontSee('Geheimer neuer Entwurfstext.');

        // ACP preview shows draft content
        $this->actingAs($admin)->get(route('acp.pages.preview', $page))
            ->assertOk()
            ->assertSee('Geheimer neuer Entwurfstext.');

        // Publish pending draft -> live updates
        $this->actingAs($admin)->post(route('acp.pages.publish', $page))->assertRedirect();
        $page->refresh();
        $this->assertFalse($page->hasPendingDraft());
        auth()->logout();
        $this->get(route('pages.show', 'community-leitfaden'))
            ->assertOk()
            ->assertSee('Geheimer neuer Entwurfstext.');

        // Unpublish -> inaccessible publicly
        $this->actingAs($admin)->post(route('acp.pages.unpublish', $page))->assertRedirect();
        auth()->logout();
        $this->get(route('pages.show', 'community-leitfaden'))->assertNotFound();

        // Duplicate -> creates new draft with unique slug
        $this->actingAs($admin)->post(route('acp.pages.duplicate', $page))->assertRedirect();
        $copy = CustomPage::where('id', '!=', $page->id)->where('slug', 'like', 'community-leitfaden%')->first();
        $this->assertNotNull($copy);
        $this->assertSame(CustomPage::STATUS_DRAFT, $copy->status);

        // Soft-delete -> restore -> force-delete
        $this->actingAs($admin)->delete(route('acp.pages.destroy', $copy))->assertRedirect();
        $this->assertSoftDeleted('custom_pages', ['id' => $copy->id]);

        $this->actingAs($admin)->post(route('acp.pages.restore', $copy->id))->assertRedirect();
        $this->assertDatabaseHas('custom_pages', ['id' => $copy->id, 'deleted_at' => null]);

        $this->actingAs($admin)->delete(route('acp.pages.destroy', $copy))->assertRedirect();
        $this->actingAs($admin)->delete(route('acp.pages.force-destroy', $copy->id))->assertRedirect();
        $this->assertDatabaseMissing('custom_pages', ['id' => $copy->id]);
    }

    public function test_cms_page_visibility_rules_for_guests_members_team_and_specific_groups(): void
    {
        $admin = $this->admin();
        $member = $this->member();
        $memberGroupId = $member->user_group_id;
        $adminGroupId = $admin->user_group_id;

        $membersOnly = CustomPage::create([
            'title' => 'Mitgliederbereich',
            'slug' => 'mitgliederbereich',
            'content' => '<p>Nur für Mitglieder</p>',
            'content_format' => 'html',
            'status' => CustomPage::STATUS_PUBLISHED,
            'is_published' => true,
            'visibility' => CustomPage::VISIBILITY_MEMBERS,
        ]);

        $guestsOnly = CustomPage::create([
            'title' => 'Willkommen Gast',
            'slug' => 'willkommen-gast',
            'content' => '<p>Nur für Gäste</p>',
            'content_format' => 'html',
            'status' => CustomPage::STATUS_PUBLISHED,
            'is_published' => true,
            'visibility' => CustomPage::VISIBILITY_GUESTS,
        ]);

        $teamOnly = CustomPage::create([
            'title' => 'Team-Handbuch',
            'slug' => 'team-handbuch',
            'content' => '<p>Internes Team-Wissen</p>',
            'content_format' => 'html',
            'status' => CustomPage::STATUS_PUBLISHED,
            'is_published' => true,
            'visibility' => CustomPage::VISIBILITY_TEAM,
        ]);

        $groupOnly = CustomPage::create([
            'title' => 'Admin-Exklusiv',
            'slug' => 'admin-exklusiv',
            'content' => '<p>Nur bestimmte Gruppe</p>',
            'content_format' => 'html',
            'status' => CustomPage::STATUS_PUBLISHED,
            'is_published' => true,
            'visibility' => CustomPage::VISIBILITY_GROUPS,
            'allowed_group_ids' => [$adminGroupId],
        ]);

        // Guests
        $this->get(route('pages.show', $membersOnly->slug))->assertForbidden();
        $this->get(route('pages.show', $guestsOnly->slug))->assertOk()->assertSee('Nur für Gäste');
        $this->get(route('pages.show', $teamOnly->slug))->assertForbidden();
        $this->get(route('pages.show', $groupOnly->slug))->assertForbidden();

        // Normal Member
        $this->actingAs($member)->get(route('pages.show', $membersOnly->slug))->assertOk();
        $this->actingAs($member)->get(route('pages.show', $guestsOnly->slug))->assertForbidden();
        $this->actingAs($member)->get(route('pages.show', $teamOnly->slug))->assertForbidden();
        $this->actingAs($member)->get(route('pages.show', $groupOnly->slug))->assertForbidden();

        // Admin (Team + in allowed_group_ids)
        $this->actingAs($admin)->get(route('pages.show', $membersOnly->slug))->assertOk();
        $this->actingAs($admin)->get(route('pages.show', $teamOnly->slug))->assertOk();
        $this->actingAs($admin)->get(route('pages.show', $groupOnly->slug))->assertOk();
        $this->assertNotEquals($memberGroupId, $adminGroupId);
    }

    public function test_cms_html_sanitizer_strips_xss_scripts_iframes_svg_and_unsafe_urls(): void
    {
        $dirty = '<h2>Sicher</h2>'
            . '<p onclick="alert(1)" style="color:red;background:url(javascript:alert(1))">Text</p>'
            . '<script>alert("xss")</script>'
            . '<iframe src="https://evil.example"></iframe>'
            . '<svg onload="alert(2)"><script>alert(3)</script></svg>'
            . '<a href="javascript:alert(4)">Bad Link</a>'
            . '<a href="https://example.com" target="_blank">Good Link</a>'
            . '<img src="data:text/html,<script>alert(5)</script>" onerror="alert(6)">';

        $clean = CmsHtmlSanitizer::sanitize($dirty);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringNotContainsString('<svg', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('data:text/html', $clean);
        $this->assertStringContainsString('https://example.com', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
    }

    public function test_cms_bbcode_preservation_and_mode_conversion_with_loss_warning(): void
    {
        $admin = $this->admin();

        // Existing BBCode page renders properly without forced overwrite
        $bbPage = CustomPage::create([
            'title' => 'Legacy BBCode Seite',
            'slug' => 'legacy-bbcode',
            'content' => '[b]Wichtig[/b] und [url=https://example.com]Link[/url]',
            'content_format' => 'bbcode',
            'status' => CustomPage::STATUS_PUBLISHED,
            'is_published' => true,
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
        ]);

        $this->get(route('pages.show', 'legacy-bbcode'))
            ->assertOk()
            ->assertSee('<strong>Wichtig</strong>', false)
            ->assertSee('https://example.com');

        // HTML -> BBCode conversion detects incompatible structures (tables, checklists)
        $res = $this->actingAs($admin)->postJson(route('acp.pages.convert-mode'), [
            'from' => 'html',
            'to' => 'bbcode',
            'content' => '<table><tr><th>A</th></tr><tr><td>B</td></tr></table><ul data-type="taskList"><li>Task</li></ul>',
        ])->assertStatus(409);

        $res->assertJson(['ok' => false, 'requires_confirmation' => true]);
        $this->assertNotEmpty($res->json('warnings'));

        // Empty content mode switch (BBCode <-> HTML) succeeds without validation error
        $this->actingAs($admin)->postJson(route('acp.pages.convert-mode'), [
            'from' => 'bbcode',
            'to' => 'html',
            'content' => '',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->actingAs($admin)->postJson(route('acp.pages.convert-mode'), [
            'from' => 'html',
            'to' => 'bbcode',
            'content' => '',
        ])->assertOk()->assertJson(['ok' => true, 'content' => '']);
    }

    public function test_cms_revisions_and_restore_append_new_revision(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('acp.pages.store'), [
            'title' => 'Versionsseite',
            'slug' => 'versionsseite',
            'content_format' => 'html',
            'content' => '<p>Version Eins</p>',
            'layout' => 'standard',
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
            'submit_action' => 'publish',
        ])->assertRedirect();

        $page = CustomPage::where('slug', 'versionsseite')->firstOrFail();
        $firstRev = $page->revisions()->orderBy('revision_number')->firstOrFail();

        $this->actingAs($admin)->put(route('acp.pages.update', $page), [
            'title' => 'Versionsseite',
            'slug' => 'versionsseite',
            'content_format' => 'html',
            'content' => '<p>Version Zwei</p>',
            'layout' => 'standard',
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
            'submit_action' => 'publish',
            'content_version' => $page->content_version,
        ])->assertRedirect();

        $page->refresh();
        $countBeforeRestore = $page->revisions()->count();
        $this->assertGreaterThanOrEqual(2, $countBeforeRestore);

        // View revisions UI
        $this->actingAs($admin)->get(route('acp.pages.revisions', $page))->assertOk()->assertSee('Versionsverlauf');

        // Restore first revision -> appends a NEW revision rather than deleting history
        $this->actingAs($admin)->post(route('acp.pages.revisions.restore', [$page, $firstRev]))->assertRedirect();
        $page->refresh();

        $this->assertStringContainsString('Version Eins', $page->content);
        $this->assertSame($countBeforeRestore + 1, $page->revisions()->count());
        $latestRev = CmsPageRevision::where('custom_page_id', $page->id)->orderByDesc('revision_number')->firstOrFail();
        $this->assertStringContainsString('Wiederhergestellt', (string) $latestRev->change_summary);
    }

    public function test_cms_reserved_slugs_rejected_and_slug_change_creates_301_redirect(): void
    {
        $admin = $this->admin();

        // Reserved slug must be rejected
        $this->actingAs($admin)->post(route('acp.pages.store'), [
            'title' => 'Verbotener Slug',
            'slug' => 'acp',
            'content_format' => 'html',
            'content' => '<p>Test</p>',
            'layout' => 'standard',
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
            'submit_action' => 'publish',
        ])->assertSessionHasErrors('slug');

        // Create published page and rename slug -> 301 redirect from old slug
        $this->actingAs($admin)->post(route('acp.pages.store'), [
            'title' => 'Alte Seite',
            'slug' => 'alter-slug',
            'content_format' => 'html',
            'content' => '<p>Inhalt</p>',
            'layout' => 'standard',
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
            'submit_action' => 'publish',
        ])->assertRedirect();

        $page = CustomPage::where('slug', 'alter-slug')->firstOrFail();

        $this->actingAs($admin)->put(route('acp.pages.update', $page), [
            'title' => 'Neue Seite',
            'slug' => 'neuer-slug',
            'content_format' => 'html',
            'content' => '<p>Inhalt</p>',
            'layout' => 'standard',
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
            'submit_action' => 'publish',
            'content_version' => $page->content_version,
        ])->assertRedirect();

        $this->assertDatabaseHas('cms_page_redirects', [
            'old_slug' => 'alter-slug',
            'custom_page_id' => $page->id,
        ]);

        $this->get(route('pages.show', 'alter-slug'))
            ->assertStatus(301)
            ->assertRedirect(route('pages.show', 'neuer-slug'));
    }

    public function test_cms_autosave_and_optimistic_conflict_detection(): void
    {
        $admin = $this->admin();
        $page = CustomPage::create([
            'title' => 'Autosave Test',
            'slug' => 'autosave-test',
            'content' => '<p>Initial</p>',
            'content_format' => 'html',
            'status' => CustomPage::STATUS_DRAFT,
            'is_published' => false,
            'content_version' => 3,
        ]);

        // Matching version succeeds (keeps content_version so subsequent form save stays valid)
        $this->actingAs($admin)->postJson(route('acp.pages.autosave', $page), [
            'title' => 'Autosave Aktualisiert',
            'content' => '<p>Zwischengespeichert</p>',
            'content_format' => 'html',
            'content_version' => 3,
        ])->assertOk()->assertJson(['ok' => true, 'content_version' => 3]);

        // Stale version returns 409 conflict
        $this->actingAs($admin)->postJson(route('acp.pages.autosave', $page), [
            'title' => 'Veralteter Tab',
            'content' => '<p>Konflikt</p>',
            'content_format' => 'html',
            'content_version' => 2,
        ])->assertStatus(409)->assertJson(['conflict' => true]);
    }

    public function test_cms_seo_meta_sitemap_xml_and_public_search_integration(): void
    {
        $publicPage = CustomPage::create([
            'title' => 'Öffentlicher Ratgeber',
            'slug' => 'oeffentlicher-ratgeber',
            'content' => '<p>Einzigartiger Suchbegriff Quantenforum.</p>',
            'content_format' => 'html',
            'status' => CustomPage::STATUS_PUBLISHED,
            'is_published' => true,
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
            'seo_title' => 'SEO Titel Ratgeber',
            'meta_description' => 'SEO Beschreibung für Suchmaschinen',
            'is_indexable' => true,
        ]);

        $noindexPage = CustomPage::create([
            'title' => 'Geheime Noindex Seite',
            'slug' => 'noindex-seite',
            'content' => '<p>Quantenforum Noindex</p>',
            'content_format' => 'html',
            'status' => CustomPage::STATUS_PUBLISHED,
            'is_published' => true,
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
            'is_indexable' => false,
        ]);

        $privatePage = CustomPage::create([
            'title' => 'Internes Mitgliederdokument',
            'slug' => 'internes-dokument',
            'content' => '<p>Quantenforum Privat</p>',
            'content_format' => 'html',
            'status' => CustomPage::STATUS_PUBLISHED,
            'is_published' => true,
            'visibility' => CustomPage::VISIBILITY_MEMBERS,
        ]);

        $draftPage = CustomPage::create([
            'title' => 'Entwurf Seite',
            'slug' => 'entwurf-seite',
            'content' => '<p>Quantenforum Entwurf</p>',
            'content_format' => 'html',
            'status' => CustomPage::STATUS_DRAFT,
            'is_published' => false,
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
        ]);

        // SEO tags rendered in <head>
        $this->get(route('pages.show', $publicPage->slug))
            ->assertOk()
            ->assertSee('<meta name="description" content="SEO Beschreibung für Suchmaschinen">', false)
            ->assertSee('<meta property="og:title" content="SEO Titel Ratgeber">', false)
            ->assertSee('rel="canonical"', false);

        $this->get(route('pages.show', $noindexPage->slug))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        // /sitemap.xml includes ONLY published, public, indexable pages
        $this->get(route('sitemap.xml'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('pages.show', $publicPage->slug))
            ->assertDontSee(route('pages.show', $noindexPage->slug))
            ->assertDontSee(route('pages.show', $privatePage->slug))
            ->assertDontSee(route('pages.show', $draftPage->slug));

        // Public search finds public CMS page, hides private & draft from guests
        $this->get(route('search.index', ['q' => 'Quantenforum']))
            ->assertOk()
            ->assertSee('Öffentlicher Ratgeber')
            ->assertDontSee('Internes Mitgliederdokument')
            ->assertDontSee('Entwurf Seite');

        // Logged-in member sees members-only page in search, still not draft
        $this->actingAs($this->member())->get(route('search.index', ['q' => 'Quantenforum']))
            ->assertOk()
            ->assertSee('Öffentlicher Ratgeber')
            ->assertSee('Internes Mitgliederdokument')
            ->assertDontSee('Entwurf Seite');
    }

    // =========================================================================
    // 2. CENTRAL NAVIGATION MANAGER
    // =========================================================================

    public function test_navigation_crud_dropdowns_module_hiding_and_reset_preserves_cms_pages(): void
    {
        $admin = $this->admin();
        $member = $this->member();

        // Unauthorized member gets 403
        $this->actingAs($member)->get(route('acp.navigation.index'))->assertForbidden();

        // Admin accesses navigation manager (auto-seeds defaults)
        $this->actingAs($admin)->get(route('acp.navigation.index'))->assertOk()->assertSee('Navigation');

        // Create a dropdown container + child CMS page
        $cmsPage = CustomPage::create([
            'title' => 'Hilfezentrum',
            'slug' => 'hilfezentrum',
            'content' => '<p>Hilfe</p>',
            'content_format' => 'html',
            'status' => CustomPage::STATUS_PUBLISHED,
            'is_published' => true,
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
        ]);

        $this->actingAs($admin)->post(route('acp.navigation.store'), [
            'location' => NavigationItem::LOCATION_MAIN,
            'title' => 'Ressourcen',
            'type' => NavigationItem::TYPE_DROPDOWN,
            'visibility' => 'all',
            'is_active' => '1',
        ])->assertRedirect();

        $dropdown = NavigationItem::where('title', 'Ressourcen')->firstOrFail();

        // Empty dropdown is automatically hidden on frontend!
        session()->forget('status');
        $this->get(route('forum.index'))->assertOk()->assertDontSee('Ressourcen');

        // Add child link pointing to CMS page
        $this->actingAs($admin)->post(route('acp.navigation.store'), [
            'location' => NavigationItem::LOCATION_MAIN,
            'parent_id' => $dropdown->id,
            'title' => 'Hilfe-Center',
            'type' => NavigationItem::TYPE_PAGE,
            'target_id' => $cmsPage->id,
            'visibility' => 'all',
            'is_active' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('navigation_items', [
            'title' => 'Hilfe-Center',
            'parent_id' => $dropdown->id,
            'target_id' => $cmsPage->id,
        ]);

        // Now dropdown + child appear on frontend
        $this->get(route('forum.index'))
            ->assertOk()
            ->assertSee('Ressourcen')
            ->assertSee('Hilfe-Center');

        // Disable portal module -> Portal nav item disappears automatically
        Setting::setValue('feature_portal', '0');
        NavigationManager::flushCache();
        $resolvedMain = NavigationManager::resolveForFrontend(NavigationItem::LOCATION_MAIN, null, [
            'portal' => false,
            'calendar' => true,
            'members_list' => true,
            'team_page' => true,
            'stats' => true,
            'online_list' => true,
            'pm' => true,
        ]);
        $this->assertFalse(collect($resolvedMain)->contains('target_key', 'portal'));

        // Reorder endpoint works
        $items = NavigationItem::where('location', NavigationItem::LOCATION_MAIN)->whereNull('parent_id')->orderBy('sort_order')->get();
        $reversed = $items->reverse()->values()->map(fn (NavigationItem $n, int $idx) => [
            'id' => $n->id,
            'parent_id' => null,
            'sort_order' => ($idx + 1) * 10,
        ])->all();

        $this->actingAs($admin)->postJson(route('acp.navigation.reorder'), [
            'location' => NavigationItem::LOCATION_MAIN,
            'order' => $reversed,
        ])->assertOk()->assertJson(['ok' => true]);

        // Reset to defaults removes custom nav items but NEVER deletes CMS pages
        $this->actingAs($admin)->post(route('acp.navigation.reset'))->assertRedirect();
        $this->assertDatabaseMissing('navigation_items', ['title' => 'Ressourcen']);
        $this->assertDatabaseHas('custom_pages', ['id' => $cmsPage->id, 'slug' => 'hilfezentrum']);
    }

    // =========================================================================
    // 3. CENTRAL MEDIA LIBRARY
    // =========================================================================

    public function test_media_upload_security_uuid_serving_metadata_and_usage_delete_protection(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $member = $this->member();

        // Unauthorized member gets 403
        $this->actingAs($member)->get(route('acp.media.index'))->assertForbidden();

        // Valid PNG upload succeeds
        $png = UploadedFile::fake()->image('banner.png', 320, 180);
        $uploadRes = $this->actingAs($admin)->postJson(route('acp.media.upload'), [
            'files' => [$png],
        ])->assertStatus(201);

        $mediaId = $uploadRes->json('uploaded.0.id');
        $media = CmsMedia::findOrFail($mediaId);
        $originalUuid = $media->uuid;

        // Served via stable UUID URL with nosniff + sandbox CSP headers
        $this->get(route('cms.media.show', $media->uuid))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Reject executable PHP file
        $phpFile = UploadedFile::fake()->createWithContent('shell.php', '<?php echo "pwned"; ?>');
        $this->actingAs($admin)->postJson(route('acp.media.upload'), [
            'files' => [$phpFile],
        ])->assertStatus(422);

        // SVG with embedded <script> is sanitized (no script tag survives)
        $dirtySvg = UploadedFile::fake()->createWithContent(
            'icon.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script><circle cx="10" cy="10" r="8"/></svg>'
        );
        $svgRes = $this->actingAs($admin)->postJson(route('acp.media.upload'), [
            'files' => [$dirtySvg],
        ]);
        if ($svgRes->status() === 200) {
            $svgMedia = CmsMedia::findOrFail($svgRes->json('uploaded.0.id'));
            $storedSvg = Storage::disk('public')->get($svgMedia->path);
            $this->assertStringNotContainsString('<script', strtolower((string) $storedSvg));
            $this->assertStringNotContainsString('onload', strtolower((string) $storedSvg));
        } else {
            $svgRes->assertStatus(422);
        }

        // Metadata update keeps UUID URL intact
        $this->actingAs($admin)->put(route('acp.media.update', $media), [
            'display_name' => 'Hero Banner',
            'alt_text' => 'Community Banner',
            'caption' => 'Willkommen bei AstraBB',
        ])->assertRedirect();

        $media->refresh();
        $this->assertSame($originalUuid, $media->uuid);
        $this->assertSame('Hero Banner', $media->display_name);

        // Reference media in a CMS page -> delete protection blocks deletion while in use
        $refPage = CustomPage::create([
            'title' => 'Seite mit Bild',
            'slug' => 'seite-mit-bild',
            'content' => '<p><img src="' . $media->url() . '" alt="Test"></p>',
            'content_format' => 'html',
            'status' => CustomPage::STATUS_PUBLISHED,
            'is_published' => true,
        ]);

        $this->actingAs($admin)->getJson(route('acp.media.usages', $media))
            ->assertOk()
            ->assertJsonCount(1, 'usages');

        $this->actingAs($admin)->delete(route('acp.media.destroy', $media))
            ->assertRedirect()
            ->assertSessionHasErrors('media');
        $this->assertDatabaseHas('cms_media', ['id' => $media->id]);

        // Once reference is removed, deletion succeeds cleanly
        $refPage->forceDelete();
        $this->actingAs($admin)->delete(route('acp.media.destroy', $media))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('cms_media', ['id' => $media->id]);
    }

    // =========================================================================
    // 4. GRANULAR ACP PERMISSIONS & DYNAMIC VERSION DISPLAY
    // =========================================================================

    public function test_granular_cms_permissions_and_dynamic_version_display(): void
    {
        $admin = $this->admin();

        // Create a restricted editor group with ONLY admin.access + admin.pages.view (no publish, no delete, no nav)
        $editorGroup = UserGroup::create([
            'title' => 'CMS Leser',
            'can_access_acp' => true,
        ]);
        DB::table('group_permissions')->where('user_group_id', $editorGroup->id)->delete();
        DB::table('group_permissions')->insert([
            ['user_group_id' => $editorGroup->id, 'permission_key' => 'admin.access', 'value' => 'allow', 'created_at' => now(), 'updated_at' => now()],
            ['user_group_id' => $editorGroup->id, 'permission_key' => 'admin.pages.view', 'value' => 'allow', 'created_at' => now(), 'updated_at' => now()],
        ]);
        PermissionResolver::flushCache();

        $editor = User::create([
            'name' => 'CmsViewer',
            'email' => 'cmsviewer@example.test',
            'password' => bcrypt('password'),
            'user_group_id' => $editorGroup->id,
        ]);

        CustomPage::ensureDefaultPages();
        $page = CustomPage::where('slug', 'faq')->firstOrFail();

        $this->actingAs($editor)->get(route('acp.pages.index'))->assertOk();
        $this->actingAs($editor)->get(route('acp.pages.create'))->assertForbidden();
        $this->actingAs($editor)->post(route('acp.pages.publish', $page))->assertForbidden();
        $this->actingAs($editor)->delete(route('acp.pages.destroy', $page))->assertForbidden();
        $this->actingAs($editor)->get(route('acp.navigation.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('acp.media.index'))->assertForbidden();

        $version = config('astrabb.version');
        $package = json_decode(file_get_contents(base_path('package.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertMatchesRegularExpression('/\A\d+\.\d+\.\d+\z/', $version);
        $this->assertSame($package['version'], $version);

        $this->get(route('forum.index'))
            ->assertOk()
            ->assertSee('AstraBB ' . $version);

        $this->actingAs($admin)->get(route('acp.dashboard'))
            ->assertOk()
            ->assertSee('AstraBB ' . $version)
            ->assertSee('<meta name="csrf-token"', false);
    }
}
