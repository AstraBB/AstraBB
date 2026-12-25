<?php

namespace Tests\Feature;

use App\Awards\AwardRuleEngine;
use App\Models\Board;
use App\Models\FaqCategory;
use App\Models\FaqItem;
use App\Models\NavigationItem;
use App\Models\Post;
use App\Models\PrivateMessage;
use App\Models\Setting;
use App\Models\Thread;
use App\Models\User;
use App\Support\FaqManager;
use App\Support\NavigationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditPhase1RegressionTest extends TestCase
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

    // 1.1 P0: Internal TUF/updater keys must never be exposed or writable via ACP settings
    public function test_1_1_internal_tuf_and_updater_keys_are_hidden_and_protected_against_tampering(): void
    {
        $admin = $this->admin();
        $member = $this->member();

        // Simulate legacy state where TUF keys were stored in 'general'
        Setting::setValue('tuf_root_version', '5', 'general');
        Setting::setValue('tuf_snapshot_version', '12', 'general');
        Setting::setValue('tuf_targets_version', '8', 'general');
        Setting::setValue('tuf_timestamp_version', '42', 'general');
        Setting::setValue('last_update_check_at', '2026-12-25T10:00:00Z', 'general');
        Setting::setValue('last_update_check_result', '{"status":"up_to_date"}', 'general');

        // ACP Allgemein must NOT render any internal keys
        $this->actingAs($admin)->get(route('acp.settings', 'general'))
            ->assertOk()
            ->assertDontSee('tuf_root_version')
            ->assertDontSee('tuf_snapshot_version')
            ->assertDontSee('tuf_targets_version')
            ->assertDontSee('tuf_timestamp_version')
            ->assertDontSee('last_update_check_at')
            ->assertDontSee('last_update_check_result');

        // Tampered PUT to /acp/settings/general and generic /acp/settings cannot alter internal values
        foreach ([route('acp.settings.update', 'general'), route('acp.settings.update')] as $endpoint) {
            $this->actingAs($admin)->put($endpoint, [
                'settings' => [
                    'board_title' => 'AstraBB Sicher',
                    'tuf_root_version' => '0',
                    'tuf_snapshot_version' => '0',
                    'tuf_targets_version' => '0',
                    'tuf_timestamp_version' => '0',
                    'last_update_check_at' => '1999-01-01',
                    'last_update_check_result' => '{"status":"hacked"}',
                ],
            ])->assertRedirect();
        }

        $this->assertSame('AstraBB Sicher', Setting::getValue('board_title'));
        $this->assertSame('5', Setting::getValue('tuf_root_version'));
        $this->assertSame('12', Setting::getValue('tuf_snapshot_version'));
        $this->assertSame('8', Setting::getValue('tuf_targets_version'));
        $this->assertSame('42', Setting::getValue('tuf_timestamp_version'));
        $this->assertSame('2026-12-25T10:00:00Z', Setting::getValue('last_update_check_at'));
        $this->assertSame('{"status":"up_to_date"}', Setting::getValue('last_update_check_result'));

        // Unauthorized member rejected
        $this->actingAs($member)->put(route('acp.settings.update', 'general'), [
            'settings' => ['board_title' => 'Hacked'],
        ])->assertForbidden();
    }

    // 1.2 P1: Central user navigation renders Private Nachrichten + counter in desktop account menu
    public function test_1_2_user_navigation_renders_private_messages_and_unread_counter_in_account_menu(): void
    {
        $admin = $this->admin();
        $member = $this->member();
        NavigationManager::resetToDefaults();

        // Create an unread PM for member
        PrivateMessage::create([
            'sender_id' => $admin->id,
            'recipient_id' => $member->id,
            'subject' => 'Test PN',
            'body' => 'Hallo',
            'is_read' => false,
        ]);

        // Default main nav includes Neue Beiträge on fresh install
        $main = NavigationManager::resolveForFrontend(NavigationItem::LOCATION_MAIN, $member, Setting::featureFlags());
        $this->assertTrue(collect($main)->contains('target_key', 'search.new'));

        // User menu contains Private Nachrichten with PM route and Logout remains separate
        $userNav = NavigationManager::resolveForFrontend(NavigationItem::LOCATION_USER, $member, Setting::featureFlags());
        $this->assertTrue(collect($userNav)->contains('target_key', 'pm.index'));

        $this->actingAs($member)->get(route('forum.index'))
            ->assertOk()
            ->assertSee('Private Nachrichten')
            ->assertSee(route('pm.index'));

        // Disabling PM module hides Private Nachrichten from user nav automatically
        Setting::setValue('feature_pm', '0');
        NavigationManager::flushCache();
        $userNavOff = NavigationManager::resolveForFrontend(NavigationItem::LOCATION_USER, $member, Setting::featureFlags());
        $this->assertFalse(collect($userNavOff)->contains('target_key', 'pm.index'));
    }

    // 1.3 P1: Board tree in ACP -> Benutzerrechte follows actual parent_id hierarchy
    public function test_1_3_effective_permissions_board_dropdown_respects_true_parent_hierarchy(): void
    {
        $admin = $this->admin();

        $catGeneral = Board::create(['title' => 'Kategorie Eins', 'is_category' => true, 'sort_order' => 1]);
        $catSupport = Board::create(['title' => 'Kategorie Zwei', 'is_category' => true, 'sort_order' => 2]);

        // Overlapping sort_order = 1 inside Kategorie Zwei!
        $boardInCat2 = Board::create([
            'title' => 'Installation & Updates',
            'parent_id' => $catSupport->id,
            'is_category' => false,
            'sort_order' => 1,
        ]);
        $boardInCat1 = Board::create([
            'title' => 'Neuigkeiten',
            'parent_id' => $catGeneral->id,
            'is_category' => false,
            'sort_order' => 2,
        ]);

        $hierarchy = Board::flatHierarchy();
        $titles = $hierarchy->pluck('title')->values()->all();

        $posCat1 = array_search('Kategorie Eins', $titles, true);
        $posBoard1 = array_search('Neuigkeiten', $titles, true);
        $posCat2 = array_search('Kategorie Zwei', $titles, true);
        $posBoard2 = array_search('Installation & Updates', $titles, true);

        $this->assertLessThan($posBoard1, $posCat1);
        $this->assertLessThan($posCat2, $posBoard1);
        $this->assertLessThan($posBoard2, $posCat2);
        $this->assertSame(1, $hierarchy->firstWhere('id', $boardInCat2->id)->tree_depth);

        $this->actingAs($admin)->get(route('acp.permissions.effective'))
            ->assertOk()
            ->assertSeeInOrder(['Kategorie Eins', 'Neuigkeiten', 'Kategorie Zwei', 'Installation &amp; Updates'], false);
    }

    // 1.4 P1: Post counters stay consistent across create, soft-delete, restore, and force-delete
    public function test_1_4_post_counters_remain_consistent_across_thread_soft_delete_restore_and_force_delete(): void
    {
        $admin = $this->admin();
        $board = Board::where('is_category', false)->where('count_user_posts', true)->firstOrFail();

        $this->actingAs($admin)->post(route('acp.maintenance.recalculate'))->assertRedirect();
        $admin->refresh();
        $board->refresh();
        $initialUserPosts = $admin->posts_count;
        $initialBoardPosts = $board->posts_count;

        // Create a new thread
        $this->actingAs($admin)->post(route('forum.thread.store', $board), [
            'title' => 'Zähler-Testthema',
            'body' => 'Erster Beitrag im Testthema.',
        ])->assertRedirect();

        $thread = Thread::where('title', 'Zähler-Testthema')->firstOrFail();
        $this->assertSame($initialUserPosts + 1, $admin->fresh()->posts_count);
        $this->assertSame($initialBoardPosts + 1, $board->fresh()->posts_count);

        // Soft-delete the thread -> user posts_count MUST drop back immediately (no ghost +1!)
        $this->actingAs($admin)->delete(route('mod.thread.destroy', $thread))->assertRedirect();
        $this->assertSame($initialUserPosts, $admin->fresh()->posts_count);
        $this->assertSame($initialBoardPosts, $board->fresh()->posts_count);

        // Restore from trash -> counters increment back
        $this->actingAs($admin)->post(route('acp.trash.threads.restore', $thread->id))->assertRedirect();
        $this->assertSame($initialUserPosts + 1, $admin->fresh()->posts_count);
        $this->assertSame($initialBoardPosts + 1, $board->fresh()->posts_count);

        // Soft-delete + Force-delete -> counters stay exact
        $this->actingAs($admin)->delete(route('mod.thread.destroy', $thread))->assertRedirect();
        $this->actingAs($admin)->delete(route('acp.trash.threads.force-delete', $thread->id))->assertRedirect();
        $this->assertSame($initialUserPosts, $admin->fresh()->posts_count);
        $this->assertSame($initialBoardPosts, $board->fresh()->posts_count);
    }

    // 1.5 P1: FAQ empty states, idempotent import & hide-nav-when-empty
    public function test_1_5_faq_empty_states_idempotent_import_and_hide_nav_when_empty(): void
    {
        $admin = $this->admin();
        FaqManager::ensureInitialized();
        FaqCategory::query()->delete();
        FaqItem::query()->delete();
        FaqManager::flushCache();

        // Empty FAQ without search shows distinct empty message (not search failure)
        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('Es wurden noch keine FAQ veröffentlicht.')
            ->assertDontSee('Keine passenden Fragen gefunden.');

        // Empty FAQ WITH search shows search failure
        $this->get(route('faq', ['q' => 'Unbekannt']))
            ->assertOk()
            ->assertSee('Keine passenden Fragen gefunden.');

        // Hide FAQ nav link when empty if configured
        Setting::setValue('faq_hide_nav_when_empty', '1', 'internal');
        NavigationManager::flushCache();
        $mainNav = NavigationManager::resolveForFrontend(NavigationItem::LOCATION_MAIN, null, Setting::featureFlags());
        $this->assertFalse(collect($mainNav)->contains('target_key', 'faq'));

        // Idempotent import creates 32 items once and 0 duplicates on second run
        $this->actingAs($admin)->post(route('acp.faq.seed-defaults'))->assertRedirect();
        $this->assertSame(32, FaqItem::count());

        $first = FaqItem::firstOrFail();
        $first->update(['question' => 'Individuell angepasst?']);

        $this->actingAs($admin)->post(route('acp.faq.seed-defaults'))->assertRedirect();
        $this->assertSame(32, FaqItem::count());
        $this->assertSame('Individuell angepasst?', $first->fresh()->question);
    }

    // 1.6 P1: Pluralization 0/1/2 & Award rule singular/plural
    public function test_1_6_german_pluralization_and_award_rule_grammar(): void
    {
        $this->assertSame('0 Themen', trans_choice('astrabb.threads', 0, ['formatted' => '0']));
        $this->assertSame('1 Thema', trans_choice('astrabb.threads', 1, ['formatted' => '1']));
        $this->assertSame('2 Themen', trans_choice('astrabb.threads', 2, ['formatted' => '2']));

        $this->assertSame('0 Beiträge', trans_choice('astrabb.posts', 0, ['formatted' => '0']));
        $this->assertSame('1 Beitrag', trans_choice('astrabb.posts', 1, ['formatted' => '1']));
        $this->assertSame('2 Beiträge', trans_choice('astrabb.posts', 2, ['formatted' => '2']));

        $this->assertSame('1 Style', trans_choice('astrabb.styles', 1, ['formatted' => '1']));
        $this->assertSame('in 1 Thema', trans_choice('astrabb.in_threads', 1, ['formatted' => '1']));

        $engine = app(AwardRuleEngine::class);
        $summary1 = $engine->describeRules([
            'operator' => 'all',
            'conditions' => [['type' => 'metric', 'source' => 'core', 'metric' => 'posts_count', 'operator' => 'gte', 'value' => 1]],
        ]);
        $this->assertSame('Mindestens 1 veröffentlichter Beitrag', $summary1);

        $summary5 = $engine->describeRules([
            'operator' => 'all',
            'conditions' => [['type' => 'metric', 'source' => 'core', 'metric' => 'posts_count', 'operator' => 'gte', 'value' => 5]],
        ]);
        $this->assertSame('Mindestens 5 veröffentlichte Beiträge', $summary5);
    }

    // 1.7 P1: Update status clearly distinguishes failed check & preflight readiness
    public function test_1_7_update_status_displays_failed_check_and_preflight_without_contradiction(): void
    {
        $admin = $this->admin();

        Setting::setValue('last_update_check_at', '2026-12-25T14:00:00Z', 'internal');
        Setting::setValue('last_update_check_result', json_encode([
            'status' => 'check_failed',
            'error' => 'Timeout beim Verbinden',
            'checked_at' => '2026-12-25T14:00:00Z',
        ]), 'internal');

        $this->actingAs($admin)->get(route('acp.updates.index'))
            ->assertOk()
            ->assertSee('Prüfung fehlgeschlagen')
            ->assertDontSee('Noch nicht geprüft')
            ->assertSee('Alle Systemanforderungen erfüllt')
            ->assertDontSee('Bereit für Ein-Klick-Update');
    }

    // 1.8 P1: HTTPS base URL recommendation shown without mutating stored board_url
    public function test_1_8_https_recommendation_shown_when_board_url_is_http_and_untrusted_proxy_header_ignored(): void
    {
        $admin = $this->admin();
        Setting::setValue('board_url', 'http://community.example.test', 'general');

        // Direct HTTPS request shows recommendation without overwriting stored board_url
        $this->actingAs($admin)->get('https://community.example.test/acp/settings/general')
            ->assertOk()
            ->assertSee('HTTPS-Empfehlung:')
            ->assertSee('https://community.example.test');

        $this->assertSame('http://community.example.test', Setting::getValue('board_url'));

        // Spoofed X-Forwarded-Proto header on plain HTTP must NOT trigger HSTS
        $plain = $this->get('http://community.example.test/faq', ['X-Forwarded-Proto' => 'https']);
        $plain->assertOk();
        $this->assertNull($plain->headers->get('Strict-Transport-Security'));
    }
}
