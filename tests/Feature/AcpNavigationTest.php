<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostReport;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserGroup;
use App\Permissions\PermissionResolver;
use App\Support\AcpNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AcpNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_acp_sidebar_matches_required_group_order_labels_and_active_state(): void
    {
        $admin = User::where('name', 'Admin')->firstOrFail();

        $groups = AcpNavigation::groupsFor($admin);
        $this->assertSame([
            'Übersicht',
            'Foren & Moderation',
            'Benutzer & Rechte',
            'Inhalte & Navigation',
            'Design & Darstellung',
            'Kommunikation',
            'System & Einstellungen',
        ], array_column($groups, 'label'));

        $response = $this->actingAs($admin)->get(route('acp.permissions.effective'));
        $response->assertOk()
            ->assertSeeInOrder([
                'Übersicht',
                'Dashboard',
                'Foren &amp; Moderation',
                'Foren verwalten',
                'Meldungen',
                'Verwarnungen',
                'Papierkorb',
                'Benutzer &amp; Rechte',
                'Benutzer',
                'Benutzergruppen',
                'Benutzerrechte',
                'Profilfelder',
                'Benutzerränge',
                'Auszeichnungen',
                'Inhalte &amp; Navigation',
                'Seiten',
                'Navigation',
                'FAQ',
                'Portal-Editor',
                'Medienbibliothek',
                'Design &amp; Darstellung',
                'Styles',
                'Smilies',
                'Anzeigeeinstellungen',
                'Kommunikation',
                'Massenbenachrichtigungen',
                'System &amp; Einstellungen',
                'Allgemein',
                'Module',
                'Dateianhänge',
                'Registrierung &amp; Sicherheit',
                'Audit-Log',
                'Software-Updates',
                'Wartung',
            ], false)
            ->assertDontSee('Effektive Rechte')
            ->assertSee('data-acp-nav-group="users_permissions"', false)
            ->assertSee('data-has-active="true"', false);
    }

    public function test_acp_navigation_respects_module_toggles_and_restores_on_reenable(): void
    {
        $admin = User::where('name', 'Admin')->firstOrFail();

        Setting::setValue('feature_awards', '0');
        Setting::setValue('feature_portal', '0');
        Setting::setValue('feature_warnings', '0');

        $labels = collect(AcpNavigation::groupsFor($admin))
            ->flatMap(fn (array $g) => array_column($g['items'], 'label'))
            ->all();

        $this->assertNotContains('Auszeichnungen', $labels);
        $this->assertNotContains('Portal-Editor', $labels);
        $this->assertNotContains('Verwarnungen', $labels);
        $this->assertContains('Module', $labels);

        // Re-enable modules -> entries return in their designated positions
        Setting::setValue('feature_awards', '1');
        Setting::setValue('feature_portal', '1');
        Setting::setValue('feature_warnings', '1');

        $restoredLabels = collect(AcpNavigation::groupsFor($admin))
            ->flatMap(fn (array $g) => array_column($g['items'], 'label'))
            ->all();

        $this->assertContains('Auszeichnungen', $restoredLabels);
        $this->assertContains('Portal-Editor', $restoredLabels);
        $this->assertContains('Verwarnungen', $restoredLabels);
    }

    public function test_acp_navigation_hides_unauthorized_items_and_empty_groups_and_syncs_search(): void
    {
        $restrictedGroup = UserGroup::create([
            'title' => 'Seiten-Redakteur',
            'can_access_acp' => true,
        ]);
        DB::table('group_permissions')->where('user_group_id', $restrictedGroup->id)->delete();
        DB::table('group_permissions')->insert([
            ['user_group_id' => $restrictedGroup->id, 'permission_key' => 'admin.access', 'value' => 'allow', 'created_at' => now(), 'updated_at' => now()],
            ['user_group_id' => $restrictedGroup->id, 'permission_key' => 'admin.pages.view', 'value' => 'allow', 'created_at' => now(), 'updated_at' => now()],
        ]);
        PermissionResolver::flushCache();

        $editor = User::create([
            'name' => 'AcpNavEditor',
            'email' => 'acpnaveditor@example.test',
            'password' => bcrypt('password'),
            'user_group_id' => $restrictedGroup->id,
        ]);

        // Set cached update available — restricted editor without admin.updates must NOT see it
        Setting::setValue('last_update_check_result', json_encode([
            'status' => 'update_available',
            'latest_version' => '1.0.9',
        ]));

        $groups = AcpNavigation::groupsFor($editor);
        $itemKeys = collect($groups)->flatMap(fn (array $g) => array_column($g['items'], 'key'))->all();

        $this->assertContains('pages', $itemKeys);
        $this->assertNotContains('users', $itemKeys);
        $this->assertNotContains('groups', $itemKeys);
        $this->assertNotContains('permissions', $itemKeys);
        $this->assertNotContains('navigation', $itemKeys);
        $this->assertNotContains('media', $itemKeys);
        $this->assertNotContains('styles', $itemKeys);
        $this->assertNotContains('smilies', $itemKeys);
        $this->assertNotContains('audit_log', $itemKeys);
        $this->assertNotContains('updates', $itemKeys);

        // ACP search respects same permission boundaries
        $this->actingAs($editor)->getJson(route('command-palette.search', ['scope' => 'acp', 'q' => 'Software-Updates']))
            ->assertOk()
            ->assertDontSee('Software-Updates');

        // Full admin finds new labels AND legacy synonyms ("Effektive Rechte", "Medienverwaltung")
        $admin = User::where('name', 'Admin')->firstOrFail();
        $this->actingAs($admin)->getJson(route('command-palette.search', ['scope' => 'acp', 'q' => 'Effektive Rechte']))
            ->assertOk()
            ->assertSee('Benutzerrechte');
        $this->actingAs($admin)->getJson(route('command-palette.search', ['scope' => 'acp', 'q' => 'Medienverwaltung']))
            ->assertOk()
            ->assertSee('Medienbibliothek');
    }

    public function test_acp_dynamic_counters_show_only_actionable_non_zero_badges(): void
    {
        $admin = User::where('name', 'Admin')->firstOrFail();

        PostReport::query()->delete();
        Setting::setValue('last_update_check_result', json_encode(['status' => 'up_to_date']));

        $itemsByKey = collect(AcpNavigation::groupsFor($admin))
            ->flatMap(fn (array $g) => $g['items'])
            ->keyBy('key');

        $this->assertNull($itemsByKey['reports']['counter']);
        $this->assertNull($itemsByKey['updates']['counter']);

        // Add 1 open report & cached update available -> counters appear
        $post = Post::query()->firstOrFail();
        PostReport::create([
            'post_id' => $post->id,
            'user_id' => $admin->id,
            'reason' => 'Spam-Test',
            'status' => 'open',
        ]);
        Setting::setValue('last_update_check_result', json_encode([
            'status' => 'update_available',
            'latest_version' => '1.0.9',
        ]));

        $itemsAfter = collect(AcpNavigation::groupsFor($admin))
            ->flatMap(fn (array $g) => $g['items'])
            ->keyBy('key');

        $this->assertSame(1, $itemsAfter['reports']['counter']);
        $this->assertSame('1.0.9', $itemsAfter['updates']['counter']);
    }
}
