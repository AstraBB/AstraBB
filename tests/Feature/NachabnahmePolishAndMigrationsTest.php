<?php

namespace Tests\Feature;

use App\Models\Award;
use App\Models\Board;
use App\Models\FaqCategory;
use App\Models\Post;
use App\Models\Rank;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserAward;
use App\Models\UserGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NachabnahmePolishAndMigrationsTest extends TestCase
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

    public function test_acp_display_settings_are_grouped_in_exact_order_without_duplicates_and_save_cleanly(): void
    {
        $this->seed();
        $admin = User::where('is_admin', true)->firstOrFail();

        $res = $this->actingAs($admin)->get(route('acp.settings', 'display'));
        $res->assertOk();

        $html = $res->getContent();
        $posGeneral = strpos($html, 'Allgemeine Darstellung');
        $posPostbit = $posGeneral !== false ? strpos($html, 'Beitragsansicht', $posGeneral) : false;
        $posPortal = $posPostbit !== false ? strpos($html, '>Portal<', $posPostbit) : false;

        $this->assertNotFalse($posGeneral);
        $this->assertNotFalse($posPostbit);
        $this->assertNotFalse($posPortal);
        $this->assertLessThan($posPostbit, $posGeneral);
        $this->assertLessThan($posPortal, $posPostbit);

        // Verify each key appears once in its designated section and not interleaved
        $posBoardView = strpos($html, 'name="settings[default_board_view_mode]"', $posGeneral);
        $posShowOnline = strpos($html, 'name="settings[postbit_show_online_status]"', $posGeneral);
        $posPortalNews = strpos($html, 'name="settings[portal_news_board_id]"', $posGeneral);

        $this->assertNotFalse($posBoardView);
        $this->assertNotFalse($posShowOnline);
        $this->assertNotFalse($posPortalNews);
        $this->assertGreaterThan($posGeneral, $posBoardView);
        $this->assertLessThan($posPostbit, $posBoardView);
        $this->assertGreaterThan($posPostbit, $posShowOnline);
        $this->assertLessThan($posPortal, $posShowOnline);
        $this->assertGreaterThan($posPortal, $posPortalNews);

        // Saving display settings updates changed keys without wiping unrelated settings
        $originalBoardTitle = Setting::getValue('board_title', 'AstraBB');
        $saveRes = $this->actingAs($admin)->put(route('acp.settings.update', 'display'), [
            'settings' => [
                'default_board_view_mode' => 'classic',
                'date_format_style' => 'human',
                'posts_per_page' => '20',
                'threads_per_page' => '25',
                'postbit_show_avatar' => '1',
                'postbit_show_rank_title' => '1',
                'postbit_show_online_status' => '1',
                'postbit_show_rank_stars' => '1',
                'postbit_show_awards' => '0',
                'postbit_show_profile_fields' => '1',
                'portal_news_board_id' => '',
            ],
        ]);
        $saveRes->assertRedirect();
        $this->assertSame('20', Setting::getValue('posts_per_page'));
        $this->assertSame('1', Setting::getValue('postbit_show_rank_stars'));
        $this->assertSame($originalBoardTitle, Setting::getValue('board_title'));
    }

    public function test_postbit_avatar_online_dot_uses_12px_box_border_and_is_hidden_when_offline(): void
    {
        $this->seed();
        $this->useV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $admin->update(['last_activity_at' => now()]);

        $board = Board::where('is_category', false)->firstOrFail();
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $admin->id, 'title' => 'Dot Size Test']);
        Post::create(['thread_id' => $thread->id, 'user_id' => $admin->id, 'body' => 'Beitrag']);

        $res = $this->actingAs($admin)->get(route('forum.thread', $thread));
        $res->assertOk();
        $html = $res->getContent();

        $this->assertStringContainsString('aria-label="Online"', $html);
        $this->assertStringContainsString('box-border', $html);
        $this->assertStringContainsString('md:w-3 md:h-3', $html);
        $this->assertStringNotContainsString('ring-2 ring-[#fcfdff]', $html);
        $this->assertStringNotContainsString('md:w-3.5 md:h-3.5', $html);

        // When feature_online_list is disabled, no online dot is rendered
        Setting::setValue('feature_online_list', '0');
        $resOff = $this->actingAs($admin)->get(route('forum.thread', $thread));
        $resOff->assertOk();
        $resOff->assertDontSee('aria-label="Online"', false);
    }

    public function test_cms_and_faq_editors_use_consolidated_flat_svg_toolbar_and_save_content(): void
    {
        $this->seed();
        $admin = User::where('is_admin', true)->firstOrFail();

        $pageRes = $this->actingAs($admin)->get(route('acp.pages.create'));
        $pageRes->assertOk();
        $pageRes->assertSee('class="cms-toolbar"', false);
        $pageRes->assertSee('class="cms-tb-btn"', false);
        $pageRes->assertDontSee('>Bild +<', false);
        $pageRes->assertDontSee('>Medien<', false);

        $faqRes = $this->actingAs($admin)->get(route('acp.faq.create'));
        $faqRes->assertOk();
        $faqRes->assertSee('class="cms-toolbar"', false);
        $faqRes->assertSee('class="cms-tb-btn"', false);
        $faqRes->assertSee('initAstraCmsEditor', false);
        $faqRes->assertDontSee('AstraCmsEditor.create', false);

        $category = FaqCategory::firstOrFail();
        $storeRes = $this->actingAs($admin)->post(route('acp.faq.store'), [
            'faq_category_id' => $category->id,
            'question' => 'Testfrage Editor Konsolidierung?',
            'answer_html' => '<p>Antwort mit <strong>Fett</strong> und <em>Kursiv</em>.</p>',
            'visibility' => 'public',
            'is_published' => '1',
        ]);
        $storeRes->assertRedirect();
        $this->assertDatabaseHas('faq_items', [
            'question' => 'Testfrage Editor Konsolidierung?',
        ]);
    }

    public function test_clean_install_seeds_8_ranks_including_moderator_and_goldener_stern(): void
    {
        $this->seed();

        $this->assertSame(8, Rank::count());
        $modGroup = UserGroup::where('title', 'Moderatoren')->firstOrFail();
        $this->assertDatabaseHas('ranks', [
            'title' => 'Moderator',
            'min_posts' => 0,
            'stars' => 3,
            'user_group_id' => $modGroup->id,
        ]);

        $this->assertDatabaseHas('awards', [
            'slug' => 'goldener-stern',
            'name' => 'Goldener Stern',
            'icon' => 'star',
            'color' => '#eab308',
            'grant_mode' => 'manual',
            'sort_order' => 160,
            'status' => 'active',
        ]);
        $this->assertDatabaseMissing('awards', ['slug' => 'goldene-diskette']);
    }

    public function test_award_migration_migrates_untouched_v111_default_and_preserves_recipients_and_flags(): void
    {
        $this->seed();
        $admin = User::where('is_admin', true)->firstOrFail();
        $member = User::factory()->create(['is_approved' => true]);

        // Simulate v1.1.1 untouched default goldene-diskette (inactive + secret to verify preservation)
        Award::where('slug', 'goldener-stern')->delete();
        $awardId = DB::table('awards')->insertGetId([
            'slug' => 'goldene-diskette',
            'name' => 'Goldene Diskette',
            'description' => 'Für einen besonderen Beitrag zur Community.',
            'icon' => 'save',
            'color' => '#eab308',
            'status' => 'inactive',
            'is_secret' => true,
            'grant_mode' => 'manual',
            'rules' => null,
            'sort_order' => 160,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);

        $grantedAt = now()->subDays(5)->startOfSecond();
        $revokedAt = now()->subDays(2)->startOfSecond();
        $ua1 = UserAward::create([
            'user_id' => $admin->id,
            'award_id' => $awardId,
            'source' => 'manual',
            'granted_at' => $grantedAt,
            'reason' => 'Treues Mitglied',
            'is_pinned_profile' => true,
        ]);
        $ua2 = UserAward::create([
            'user_id' => $member->id,
            'award_id' => $awardId,
            'source' => 'manual',
            'granted_at' => $grantedAt,
            'revoked_at' => $revokedAt,
            'revoke_reason' => 'Test-Entzug',
            'is_pinned_profile' => false,
        ]);

        $migration = require database_path('migrations/2026_12_26_151000_replace_default_goldene_diskette_with_goldener_stern.php');
        $migration->up();
        // Run twice to verify idempotency
        $migration->up();

        $migrated = Award::findOrFail($awardId);
        $this->assertSame('goldener-stern', $migrated->slug);
        $this->assertSame('Goldener Stern', $migrated->name);
        $this->assertSame('Für außergewöhnliches Engagement und besondere Verdienste um die Community.', $migrated->description);
        $this->assertSame('star', $migrated->icon);
        $this->assertSame('#eab308', $migrated->color);
        $this->assertSame('manual', $migrated->grant_mode);
        $this->assertSame(160, $migrated->sort_order);
        // Preserved operator state
        $this->assertSame('inactive', $migrated->status);
        $this->assertTrue((bool) $migrated->is_secret);

        // Preserved user awards
        $this->assertDatabaseHas('user_awards', [
            'id' => $ua1->id,
            'award_id' => $awardId,
            'user_id' => $admin->id,
            'is_pinned_profile' => 1,
            'reason' => 'Treues Mitglied',
        ]);
        $this->assertDatabaseHas('user_awards', [
            'id' => $ua2->id,
            'award_id' => $awardId,
            'user_id' => $member->id,
            'revoke_reason' => 'Test-Entzug',
        ]);
        $this->assertNotNull($ua2->fresh()->revoked_at);
    }

    public function test_award_migration_skips_customized_deleted_or_existing_goldener_stern(): void
    {
        $this->seed();
        $migration = require database_path('migrations/2026_12_26_151000_replace_default_goldene_diskette_with_goldener_stern.php');

        // Case 1: Customized goldene-diskette (description changed) -> must NOT be overwritten
        Award::where('slug', 'goldener-stern')->delete();
        $customId = DB::table('awards')->insertGetId([
            'slug' => 'goldene-diskette',
            'name' => 'Goldene Diskette',
            'description' => 'Eigene Retro-Beschreibung der Community.',
            'icon' => 'save',
            'color' => '#eab308',
            'status' => 'active',
            'is_secret' => false,
            'grant_mode' => 'manual',
            'rules' => null,
            'sort_order' => 160,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration->up();
        $this->assertSame('goldene-diskette', Award::findOrFail($customId)->slug);
        $this->assertSame('Eigene Retro-Beschreibung der Community.', Award::findOrFail($customId)->description);

        // Case 2: Intentionally deleted -> must NOT be recreated
        Award::where('id', $customId)->delete();
        $migration->up();
        $this->assertDatabaseMissing('awards', ['slug' => 'goldener-stern']);
        $this->assertDatabaseMissing('awards', ['slug' => 'goldene-diskette']);

        // Case 3: Manual "Goldener Stern" already exists alongside untouched goldene-diskette -> skip without duplicates
        DB::table('awards')->insert([
            [
                'slug' => 'custom-stern',
                'name' => 'Goldener Stern',
                'description' => 'Manuell angelegt',
                'icon' => 'star',
                'color' => '#f59e0b',
                'status' => 'active',
                'is_secret' => false,
                'grant_mode' => 'manual',
                'rules' => null,
                'sort_order' => 50,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slug' => 'goldene-diskette',
                'name' => 'Goldene Diskette',
                'description' => 'Für einen besonderen Beitrag zur Community.',
                'icon' => 'save',
                'color' => '#eab308',
                'status' => 'active',
                'is_secret' => false,
                'grant_mode' => 'manual',
                'rules' => null,
                'sort_order' => 160,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        $migration->up();
        $this->assertSame(1, Award::where('name', 'Goldener Stern')->count());
        $this->assertDatabaseHas('awards', ['slug' => 'goldene-diskette']);
    }

    public function test_moderator_rank_migration_handles_missing_custom_and_other_group_same_name_safely(): void
    {
        $this->seed();
        $modGroup = UserGroup::where('title', 'Moderatoren')->firstOrFail();
        $memberGroup = UserGroup::where('title', 'Registrierte Benutzer')->firstOrFail();
        $migration = require database_path('migrations/2026_12_26_150000_ensure_default_moderator_rank.php');

        // Case 1: Moderatoren has no rank, while another group has a rank titled "Moderator"
        Rank::where('user_group_id', $modGroup->id)->delete();
        Rank::create([
            'title' => 'Moderator',
            'min_posts' => 999,
            'stars' => 2,
            'user_group_id' => $memberGroup->id,
        ]);

        $migration->up();
        // Run twice to verify idempotency
        $migration->up();

        $this->assertSame(1, Rank::where('user_group_id', $modGroup->id)->count());
        $this->assertDatabaseHas('ranks', [
            'title' => 'Moderator',
            'min_posts' => 0,
            'stars' => 3,
            'user_group_id' => $modGroup->id,
        ]);

        // Case 2: Moderatoren already has a custom rank -> migration must NOT add a duplicate
        Rank::where('user_group_id', $modGroup->id)->update(['title' => 'Community-Mod', 'stars' => 4]);
        $migration->up();
        $this->assertSame(1, Rank::where('user_group_id', $modGroup->id)->count());
        $this->assertSame('Community-Mod', Rank::where('user_group_id', $modGroup->id)->value('title'));
    }
}
