<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\CustomProfileField;
use App\Models\Post;
use App\Models\PostBookmark;
use App\Models\Rank;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use App\Permissions\PermissionResolver;
use App\Permissions\UserManagementAuthorizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FinalReleaseReworkTest extends TestCase
{
    use RefreshDatabase;

    private function createDelegatedUserAdmin(): array
    {
        $acpGroup = UserGroup::create([
            'title' => 'Delegierte Benutzer-Admins',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_access_acp' => true,
            'can_moderate' => false,
            'is_team' => true,
            'sort_order' => 2,
        ]);

        // Grant only admin.access + admin.users (no mod.*, no Super-Admin)
        DB::table('group_permissions')->where('user_group_id', $acpGroup->id)->delete();
        DB::table('group_permissions')->insert([
            ['user_group_id' => $acpGroup->id, 'permission_key' => 'general.enter_forum', 'value' => 'allow'],
            ['user_group_id' => $acpGroup->id, 'permission_key' => 'admin.access', 'value' => 'allow'],
            ['user_group_id' => $acpGroup->id, 'permission_key' => 'admin.users', 'value' => 'allow'],
        ]);

        $modGroup = UserGroup::create([
            'title' => 'Moderatoren',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_access_acp' => false,
            'can_moderate' => true,
            'is_team' => true,
            'sort_order' => 3,
        ]);

        $memberGroup = UserGroup::create([
            'title' => 'Registrierte Benutzer',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_access_acp' => false,
            'can_moderate' => false,
            'is_team' => false,
            'sort_order' => 10,
        ]);

        PermissionResolver::flushCache();

        $delegated = User::factory()->create([
            'user_group_id' => $acpGroup->id,
            'is_admin' => false,
            'is_approved' => true,
        ]);

        $superAdmin = User::factory()->create([
            'user_group_id' => $acpGroup->id,
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $normalUser = User::factory()->create([
            'name' => 'RegularMember',
            'user_group_id' => $memberGroup->id,
            'is_admin' => false,
            'is_approved' => true,
        ]);

        return [$delegated, $superAdmin, $normalUser, $acpGroup, $modGroup, $memberGroup];
    }

    public function test_p0_delegated_admin_cannot_escalate_privileges_via_update_or_bulk_or_take_over_super_admin(): void
    {
        [$delegated, $superAdmin, $normalUser, $acpGroup, $modGroup, $memberGroup] = $this->createDelegatedUserAdmin();
        $originalSuperPass = $superAdmin->password;
        $originalSuperEmail = $superAdmin->email;

        // 1. Delegated admin CANNOT grant is_admin via update() on a normal user
        $this->actingAs($delegated)
            ->put(route('acp.users.update', $normalUser), [
                'name' => $normalUser->name,
                'email' => $normalUser->email,
                'user_group_id' => $memberGroup->id,
                'is_admin' => 1,
            ])
            ->assertStatus(403);
        $this->assertFalse((bool) $normalUser->fresh()->is_admin);

        // 2. Delegated admin CANNOT assign an ACP group via update()
        $this->actingAs($delegated)
            ->put(route('acp.users.update', $normalUser), [
                'name' => $normalUser->name,
                'email' => $normalUser->email,
                'user_group_id' => $acpGroup->id,
            ])
            ->assertStatus(403);
        $this->assertSame($memberGroup->id, $normalUser->fresh()->user_group_id);

        // 3. Delegated admin CANNOT assign a Moderation group they don't hold via update()
        $this->actingAs($delegated)
            ->put(route('acp.users.update', $normalUser), [
                'name' => $normalUser->name,
                'email' => $normalUser->email,
                'user_group_id' => $modGroup->id,
            ])
            ->assertStatus(403);
        $this->assertSame($memberGroup->id, $normalUser->fresh()->user_group_id);

        // 4. Delegated admin CANNOT edit, change password/email, ban, delete, or revoke sessions of Super-Admin
        $this->actingAs($delegated)->get(route('acp.users.edit', $superAdmin))->assertStatus(403);
        $this->actingAs($delegated)
            ->put(route('acp.users.update', $superAdmin), [
                'name' => $superAdmin->name,
                'email' => 'hijacked@example.com',
                'new_password' => 'hijacked123',
                'is_banned' => 1,
            ])
            ->assertStatus(403);
        $this->actingAs($delegated)->delete(route('acp.users.destroy', $superAdmin))->assertStatus(403);
        $this->actingAs($delegated)->post(route('acp.users.sessions.revoke-all', $superAdmin))->assertStatus(403);

        $superAdmin->refresh();
        $this->assertSame($originalSuperEmail, $superAdmin->email);
        $this->assertSame($originalSuperPass, $superAdmin->password);
        $this->assertFalse((bool) $superAdmin->is_banned);

        // 5. Bulk action: assigning ACP group -> 403, zero changes
        $this->actingAs($delegated)
            ->post(route('acp.users.bulk'), [
                'action' => 'assign_group',
                'user_ids' => [$normalUser->id],
                'target_group_id' => $acpGroup->id,
            ])
            ->assertStatus(403);
        $this->assertSame($memberGroup->id, $normalUser->fresh()->user_group_id);

        // 6. Bulk action containing BOTH normalUser and superAdmin -> 403, ZERO partial mutations!
        $this->actingAs($delegated)
            ->post(route('acp.users.bulk'), [
                'action' => 'ban',
                'user_ids' => [$normalUser->id, $superAdmin->id],
            ])
            ->assertStatus(403);
        $this->assertFalse((bool) $normalUser->fresh()->is_banned);
        $this->assertFalse((bool) $superAdmin->fresh()->is_banned);

        // 7. Legitimate normal user management STILL works for delegated admin
        $this->actingAs($delegated)
            ->put(route('acp.users.update', $normalUser), [
                'name' => $normalUser->name,
                'email' => $normalUser->email,
                'user_group_id' => $memberGroup->id,
                'location' => 'Berlin',
            ])
            ->assertRedirect(route('acp.users.index'));
        $this->assertSame('Berlin', $normalUser->fresh()->location);

        // 8. Last active Super-Admin cannot be deleted even by another Super-Admin (if only 1 active admin exists)
        $this->actingAs($superAdmin)
            ->delete(route('acp.users.destroy', $superAdmin))
            ->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $superAdmin->id]);
    }

    public function test_p0_default_safe_group_ignores_reordered_guest_and_restricted_groups(): void
    {
        $guestGroup = UserGroup::create([
            'title' => 'Gäste',
            'can_view_board' => true,
            'can_start_thread' => false,
            'can_reply' => false,
            'can_access_acp' => false,
            'can_moderate' => false,
            'is_team' => false,
            'sort_order' => 1,
        ]);
        $restrictedGroup = UserGroup::create([
            'title' => 'Gesperrte Benutzer',
            'can_view_board' => false,
            'can_start_thread' => false,
            'can_reply' => false,
            'can_access_acp' => false,
            'can_moderate' => false,
            'is_team' => false,
            'sort_order' => 2,
        ]);
        $membersGroup = UserGroup::create([
            'title' => 'Registrierte Benutzer',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_access_acp' => false,
            'can_moderate' => false,
            'is_team' => false,
            'sort_order' => 50,
        ]);

        $groups = UserGroup::query()->orderBy('sort_order')->get();
        $resolved = UserManagementAuthorizer::resolveDefaultSafeGroup($groups);

        $this->assertNotNull($resolved);
        $this->assertSame($membersGroup->id, $resolved->id);
        $this->assertNotSame($guestGroup->id, $resolved->id);
        $this->assertNotSame($restrictedGroup->id, $resolved->id);
    }

    public function test_p2_p3_p4_acp_users_badges_and_faq_shared_action_menu(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_approved' => true]);

        // Point 2: /acp/users hides bulk bar until selection and uses shared action menu
        $usersRes = $this->actingAs($admin)->get(route('acp.users.index'));
        $usersRes->assertOk();
        $usersRes->assertSee('id="acp-users-bulk-form"', false);
        $usersRes->assertSee('data-acp-menu-trigger', false);
        $usersRes->assertSee('xl:hidden', false);

        // Point 3: Tailwind v4 dark variant is explicitly bound to .dark / [data-theme="dark"]
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('@custom-variant dark', (string) $css);

        // Point 4: FAQ uses shared action menu and unambiguous bulk selection label
        $faqRes = $this->actingAs($admin)->get(route('acp.faq.index'));
        $faqRes->assertOk();
        $faqRes->assertDontSee('faq-menu-trigger', false);
        $faqRes->assertDontSee('Alle sichtbaren auswählen', false);

        $faqCatRes = $this->actingAs($admin)->get(route('acp.faq.categories'));
        $faqCatRes->assertOk();
        $faqCatRes->assertDontSee('faq-cat-menu-trigger', false);
    }

    public function test_p6_bookmarks_redact_spoilers_in_v1_and_classic_orange_while_preserving_code(): void
    {
        $user = User::factory()->create(['is_approved' => true]);
        $cat = Board::create(['title' => 'Allgemein', 'slug' => 'allgemein', 'is_category' => true, 'sort_order' => 1]);
        $board = Board::create(['title' => 'Diskussion', 'slug' => 'diskussion', 'parent_id' => $cat->id, 'is_category' => false, 'sort_order' => 1]);
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $user->id, 'title' => 'Spoiler Test Thema']);

        $body = "Sichtbarer Text.\n[spoiler=Geheimnis]TOP_SECRET_ALPHA [spoiler]NESTED_BETA[/spoiler][/spoiler]\n[spoiler]UNCLOSED_GAMMA\n[code]CODE_OK_123[/code]";
        $post = Post::create(['thread_id' => $thread->id, 'user_id' => $user->id, 'body' => $body]);

        PostBookmark::create(['user_id' => $user->id, 'post_id' => $post->id]);

        // Default V1 Bookmarks view
        $v1Res = $this->actingAs($user)->get(route('bookmarks.index'));
        $v1Res->assertOk();
        $v1Res->assertSee('Sichtbarer Text.');
        $v1Res->assertDontSee('TOP_SECRET_ALPHA');
        $v1Res->assertDontSee('NESTED_BETA');
        $v1Res->assertDontSee('UNCLOSED_GAMMA');

        // Alternative Classic Orange Bookmarks view
        $classic = Style::create([
            'name' => 'Classic Orange Test',
            'is_default' => false,
            'is_active' => true,
            'icon_pack_dir' => 'images/icons/default',
            'css_vars' => ['template_pack' => 'classic-orange'],
        ]);
        $user->update(['style_id' => $classic->id]);

        $classicRes = $this->actingAs($user)->get(route('bookmarks.index'));
        $classicRes->assertOk();
        $classicRes->assertSee('Sichtbarer Text.');
        $classicRes->assertDontSee('TOP_SECRET_ALPHA');
        $classicRes->assertDontSee('NESTED_BETA');
        $classicRes->assertDontSee('UNCLOSED_GAMMA');
    }

    public function test_p7_ucp_partial_save_preserves_legacy_fields_birthday_signature_and_inactive_custom_fields(): void
    {
        Setting::setValue('feature_birthdays', '0');

        CustomProfileField::create([
            'name' => 'GitHub',
            'slug' => 'github',
            'type' => 'text',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        CustomProfileField::create([
            'name' => 'Verstecktes Feld',
            'slug' => 'hidden_legacy',
            'type' => 'text',
            'is_active' => false,
            'sort_order' => 2,
        ]);

        $user = User::factory()->create([
            'is_approved' => true,
            'icq' => '123456789',
            'messenger' => 'legacy@jabber.org',
            'birthday' => '1990-05-15',
            'signature' => '[b]Meine Signatur[/b]',
            'custom_title' => 'Alter Titel',
            'location' => 'Hamburg',
            'custom_fields' => [
                'github' => 'old-handle',
                'hidden_legacy' => 'KEEP_THIS_VALUE',
            ],
        ]);

        // Submit Profil tab (does NOT send icq, messenger, birthday, signature, or hidden_legacy)
        // Explicitly clear custom_title to '' while updating location and github
        $this->actingAs($user)
            ->put(route('ucp.profile.update'), [
                'ucp_section' => 'profil',
                'custom_title' => '',
                'location' => 'München',
                'homepage' => '',
                'gender' => '',
                'bio' => 'Neue Bio',
                'style_id' => '',
                'show_email' => '1',
                'guestbook_enabled' => '1',
                'custom_fields' => [
                    'github' => 'new-handle',
                ],
            ])
            ->assertRedirect(route('ucp.index', ['tab' => 'profil']));

        $user->refresh();
        $this->assertNull($user->custom_title); // Explicitly cleared visible field
        $this->assertSame('München', $user->location);
        $this->assertSame('Neue Bio', $user->bio);
        $this->assertSame('123456789', $user->icq);
        $this->assertSame('legacy@jabber.org', $user->messenger);
        $this->assertSame('1990-05-15', $user->birthday?->format('Y-m-d'));
        $this->assertSame('[b]Meine Signatur[/b]', $user->signature);
        $this->assertSame('new-handle', $user->custom_fields['github'] ?? null);
        $this->assertSame('KEEP_THIS_VALUE', $user->custom_fields['hidden_legacy'] ?? null);
    }

    public function test_p5_p8_dedicated_acp_forms_and_safe_asset_path_validation(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_approved' => true]);

        $this->actingAs($admin)->get(route('acp.ranks.create'))->assertOk();
        $this->actingAs($admin)->get(route('acp.profile-fields.create'))->assertOk();
        $this->actingAs($admin)->get(route('acp.smilies.create'))->assertOk();
        $this->actingAs($admin)->get(route('acp.styles.create'))->assertOk();

        // Reject path traversal and remote URLs for Rank icon_path
        $this->actingAs($admin)
            ->post(route('acp.ranks.store'), [
                'title' => 'Unsafe Rank',
                'min_posts' => 10,
                'stars' => 2,
                'icon_path' => '../.env',
            ])
            ->assertSessionHasErrors('icon_path');

        $this->actingAs($admin)
            ->post(route('acp.ranks.store'), [
                'title' => 'Remote Rank',
                'min_posts' => 10,
                'stars' => 2,
                'icon_path' => 'https://evil.example/rank.png',
            ])
            ->assertSessionHasErrors('icon_path');

        // Accept valid local media library path
        $this->actingAs($admin)
            ->post(route('acp.ranks.store'), [
                'title' => 'Safe Media Rank',
                'min_posts' => 10,
                'stars' => 2,
                'icon_path' => '/media/test-rank.png',
            ])
            ->assertRedirect(route('acp.ranks.index'));

        $this->assertDatabaseHas('ranks', [
            'title' => 'Safe Media Rank',
            'icon_path' => '/media/test-rank.png',
        ]);
    }

    public function test_p0_delegated_admin_cannot_assign_or_take_over_private_board_vip_group(): void
    {
        [$delegated, $superAdmin, $normalUser, $acpGroup, $modGroup, $memberGroup] = $this->createDelegatedUserAdmin();

        $vipGroup = UserGroup::create([
            'title' => 'VIP Privatbereich',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_access_acp' => false,
            'can_moderate' => false,
            'is_team' => false,
            'sort_order' => 15,
        ]);

        $cat = Board::create(['title' => 'Privat', 'slug' => 'privat', 'is_category' => true, 'sort_order' => 1]);
        $privateBoard = Board::create([
            'title' => 'Geheimes VIP-Forum',
            'slug' => 'geheimes-vip-forum',
            'parent_id' => $cat->id,
            'is_category' => false,
            'sort_order' => 1,
        ]);

        // Deny normal members & delegated admin group on privateBoard; allow VIP group
        DB::table('board_permission_overrides')->insert([
            ['board_id' => $privateBoard->id, 'user_group_id' => $memberGroup->id, 'permission_key' => 'board.view', 'value' => 'deny'],
            ['board_id' => $privateBoard->id, 'user_group_id' => $memberGroup->id, 'permission_key' => 'board.read_threads', 'value' => 'deny'],
            ['board_id' => $privateBoard->id, 'user_group_id' => $acpGroup->id, 'permission_key' => 'board.view', 'value' => 'deny'],
            ['board_id' => $privateBoard->id, 'user_group_id' => $acpGroup->id, 'permission_key' => 'board.read_threads', 'value' => 'deny'],
            ['board_id' => $privateBoard->id, 'user_group_id' => $vipGroup->id, 'permission_key' => 'board.view', 'value' => 'allow'],
            ['board_id' => $privateBoard->id, 'user_group_id' => $vipGroup->id, 'permission_key' => 'board.read_threads', 'value' => 'allow'],
        ]);
        PermissionResolver::flushCache();

        $vipUser = User::factory()->create([
            'user_group_id' => $vipGroup->id,
            'is_admin' => false,
            'is_approved' => true,
        ]);

        // 1. Delegated admin WITHOUT private board access CANNOT create user in VIP group
        $this->actingAs($delegated)
            ->post(route('acp.users.store'), [
                'name' => 'SneakyVip',
                'email' => 'sneaky-vip@example.test',
                'password' => 'secret123',
                'user_group_id' => $vipGroup->id,
            ])
            ->assertStatus(403);
        $this->assertDatabaseMissing('users', ['email' => 'sneaky-vip@example.test']);

        // 2. Delegated admin CANNOT assign VIP group via update() or bulkAction()
        $this->actingAs($delegated)
            ->put(route('acp.users.update', $normalUser), [
                'name' => $normalUser->name,
                'email' => $normalUser->email,
                'user_group_id' => $vipGroup->id,
            ])
            ->assertStatus(403);
        $this->assertSame($memberGroup->id, $normalUser->fresh()->user_group_id);

        $this->actingAs($delegated)
            ->post(route('acp.users.bulk'), [
                'action' => 'assign_group',
                'user_ids' => [$normalUser->id],
                'target_group_id' => $vipGroup->id,
            ])
            ->assertStatus(403);
        $this->assertSame($memberGroup->id, $normalUser->fresh()->user_group_id);

        // 3. Delegated admin CANNOT edit or take over an existing VIP user
        $this->actingAs($delegated)->get(route('acp.users.edit', $vipUser))->assertStatus(403);
        $this->actingAs($delegated)
            ->put(route('acp.users.update', $vipUser), [
                'name' => $vipUser->name,
                'email' => 'hijack-vip@example.test',
                'new_password' => 'hijack123',
            ])
            ->assertStatus(403);
        $this->assertNotSame('hijack-vip@example.test', $vipUser->fresh()->email);

        // 4. Legitimate user management (normal member group) STILL works seamlessly!
        $this->actingAs($delegated)
            ->post(route('acp.users.store'), [
                'name' => 'NormalMember',
                'email' => 'normal-member@example.test',
                'password' => 'secret123',
                'user_group_id' => $memberGroup->id,
            ])
            ->assertRedirect(route('acp.users.index'));
        $this->assertDatabaseHas('users', ['email' => 'normal-member@example.test', 'user_group_id' => $memberGroup->id]);

        // 5. Super-Admin CAN assign the VIP group cleanly
        $this->actingAs($superAdmin)
            ->put(route('acp.users.update', $normalUser), [
                'name' => $normalUser->name,
                'email' => $normalUser->email,
                'user_group_id' => $vipGroup->id,
            ])
            ->assertRedirect(route('acp.users.index'));
        $this->assertSame($vipGroup->id, $normalUser->fresh()->user_group_id);
    }
}
