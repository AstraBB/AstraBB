<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Board;
use App\Models\BoardGroupPermission;
use App\Models\Post;
use App\Models\Rank;
use App\Models\Setting;
use App\Models\Smiley;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuditPhase4RegressionTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $name = 'Admin'): User
    {
        $group = UserGroup::firstOrCreate(
            ['title' => 'Administratoren'],
            [
                'is_admin' => true,
                'is_team' => true,
                'can_access_acp' => true,
                'can_moderate' => true,
                'can_view_board' => true,
                'can_post' => true,
                'can_reply' => true,
                'can_start_thread' => true,
            ]
        );

        return User::factory()->create([
            'name' => $name,
            'is_admin' => true,
            'is_banned' => false,
            'user_group_id' => $group->id,
            'password' => Hash::make('secret123'),
        ]);
    }

    public function test_board_toggle_duplicate_config_only_copy_permissions_and_cycle_guard(): void
    {
        $admin = $this->createAdmin();
        $memberGroup = UserGroup::create(['title' => 'Mitglieder', 'can_view_board' => true]);

        $cat = Board::create(['title' => 'Kat', 'is_category' => true, 'sort_order' => 1]);
        $source = Board::create([
            'title' => 'Quell-Forum',
            'parent_id' => $cat->id,
            'is_category' => false,
            'sort_order' => 1,
            'allow_best_answer' => true,
            'thread_template' => 'Vorlage Text',
        ]);
        $child = Board::create(['title' => 'Unterforum', 'parent_id' => $source->id, 'is_category' => false, 'sort_order' => 1]);
        $target = Board::create(['title' => 'Ziel-Forum', 'parent_id' => $cat->id, 'is_category' => false, 'sort_order' => 2]);

        $thread = Thread::create(['board_id' => $source->id, 'user_id' => $admin->id, 'title' => 'Vertraulicher Thread']);
        Post::create(['thread_id' => $thread->id, 'user_id' => $admin->id, 'body' => 'Inhalt']);

        BoardGroupPermission::create([
            'board_id' => $source->id,
            'user_group_id' => $memberGroup->id,
            'can_view' => false,
            'can_start_thread' => false,
            'can_reply' => false,
            'can_moderate' => false,
        ]);

        // Cycle prevention: moving $source under its own $child must fail
        $this->actingAs($admin)->put(route('acp.boards.update', $source), [
            'title' => 'Quell-Forum',
            'parent_id' => $child->id,
        ])->assertSessionHasErrors('parent_id');

        // Quick toggle closed
        $this->actingAs($admin)->post(route('acp.boards.toggle-closed', $source))->assertRedirect();
        $this->assertTrue($source->fresh()->is_closed);

        // Duplicate: copies config & permissions, ZERO threads/posts
        $this->actingAs($admin)->post(route('acp.boards.duplicate', $source))->assertRedirect();
        $clone = Board::where('title', 'Quell-Forum (Kopie)')->firstOrFail();
        $this->assertTrue($clone->allow_best_answer);
        $this->assertSame('Vorlage Text', $clone->thread_template);
        $this->assertSame(0, $clone->threads()->count());
        $this->assertDatabaseHas('board_group_permissions', [
            'board_id' => $clone->id,
            'user_group_id' => $memberGroup->id,
        ]);

        // Copy permissions to target board
        $this->actingAs($admin)->post(route('acp.boards.copy-permissions', $target), [
            'source_board_id' => $source->id,
            'mode' => 'replace',
        ])->assertRedirect();
        $this->assertDatabaseHas('board_group_permissions', [
            'board_id' => $target->id,
            'user_group_id' => $memberGroup->id,
        ]);
    }

    public function test_users_filter_bulk_action_and_last_admin_owner_protection(): void
    {
        $admin = $this->createAdmin('RootAdmin');
        $memberGroup = UserGroup::create(['title' => 'Mitglieder', 'can_view_board' => true]);
        $member = User::factory()->create([
            'name' => 'RegularUser',
            'is_admin' => false,
            'is_approved' => false,
            'user_group_id' => $memberGroup->id,
        ]);
        User::factory()->create([
            'name' => 'ApprovedMember',
            'is_admin' => false,
            'is_approved' => true,
            'user_group_id' => $memberGroup->id,
        ]);

        // Filtered index
        $this->actingAs($admin)->get(route('acp.users.index', ['status' => 'unapproved', 'sort' => 'name', 'dir' => 'asc']))
            ->assertOk()
            ->assertSee('RegularUser')
            ->assertDontSee('ApprovedMember');

        // Cannot strip admin from the last active admin
        $this->actingAs($admin)->put(route('acp.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'is_admin' => false,
        ])->assertSessionHasErrors('is_admin');
        $this->assertTrue($admin->fresh()->is_admin);

        // Bulk ban skips protected admin/self while banning regular member
        $this->actingAs($admin)->post(route('acp.users.bulk'), [
            'action' => 'ban',
            'user_ids' => [$admin->id, $member->id],
        ])->assertRedirect();
        $this->assertFalse($admin->fresh()->is_banned);
        $this->assertTrue($member->fresh()->is_banned);
    }

    public function test_groups_duplicate_compare_and_readonly_guest_and_group_simulation(): void
    {
        $admin = $this->createAdmin();
        $g1 = UserGroup::create(['title' => 'Moderatoren', 'can_view_board' => true, 'can_moderate' => true]);
        $g2 = UserGroup::create(['title' => 'Gäste', 'is_guest' => true, 'can_view_board' => true]);

        // Duplicate group
        $this->actingAs($admin)->post(route('acp.groups.duplicate', $g1))->assertRedirect();
        $this->assertDatabaseHas('user_groups', ['title' => 'Moderatoren (Kopie)']);

        // Compare two groups
        $this->actingAs($admin)->get(route('acp.groups.compare', ['group_a' => $g1->id, 'group_b' => $g2->id]))
            ->assertOk()
            ->assertSee('Moderatoren')
            ->assertSee('Gäste');

        // Read-only Guest simulation without real user
        $this->actingAs($admin)->get(route('acp.permissions.effective', ['simulate' => 'guest']))
            ->assertOk()
            ->assertSee('Gast (nicht angemeldet)')
            ->assertSee('Simulation (schreibgeschützt)');

        // Read-only Group simulation
        $this->actingAs($admin)->get(route('acp.permissions.effective', ['simulate_group_id' => $g1->id]))
            ->assertOk()
            ->assertSee('Simulation: Moderatoren');
    }

    public function test_ranks_and_smilies_can_be_updated_in_place_with_duplicate_code_validation(): void
    {
        $admin = $this->createAdmin();
        $rank = Rank::create(['title' => 'Anfänger', 'min_posts' => 0, 'stars' => 1]);
        $s1 = Smiley::create(['code' => ':)', 'title' => 'Lächeln', 'fallback_glyph' => '🙂', 'sort_order' => 1]);
        $s2 = Smiley::create(['code' => ':D', 'title' => 'Grinsen', 'fallback_glyph' => '😄', 'sort_order' => 2]);

        // In-place rank update & duplicate
        $this->actingAs($admin)->put(route('acp.ranks.update', $rank), [
            'title' => 'Einsteiger',
            'min_posts' => 5,
            'stars' => 2,
        ])->assertRedirect();
        $this->assertSame('Einsteiger', $rank->fresh()->title);

        $this->actingAs($admin)->post(route('acp.ranks.duplicate', $rank))->assertRedirect();
        $this->assertDatabaseHas('ranks', ['title' => 'Einsteiger (Kopie)']);

        // In-place smiley update succeeds with own code, rejects duplicate code from $s2
        $this->actingAs($admin)->put(route('acp.smilies.update', $s1), [
            'code' => ':)',
            'title' => 'Freundliches Lächeln',
            'category' => 'Emotionen',
        ])->assertRedirect();
        $this->assertSame('Freundliches Lächeln', $s1->fresh()->title);

        $this->actingAs($admin)->put(route('acp.smilies.update', $s1), [
            'code' => ':D',
            'title' => 'Kollision',
        ])->assertSessionHasErrors('code');
    }

    public function test_mail_settings_encrypt_password_never_echo_it_and_email_verification_works(): void
    {
        Mail::fake();
        $admin = $this->createAdmin();

        // Save SMTP settings with password
        $this->actingAs($admin)->put(route('acp.settings.mail.update'), [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.example.org',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'mailer@example.org',
            'mail_password' => 'SuperSecretSmtpPass99!',
            'mail_from_address' => 'noreply@example.org',
            'mail_from_name' => 'AstraBB Test',
            'require_email_verification' => true,
        ])->assertRedirect();

        // Password stored encrypted, NEVER echoed back to HTML or audit log
        $storedEnc = (string) Setting::getValue('mail_password_encrypted', '');
        $this->assertNotSame('', $storedEnc);
        $this->assertNotSame('SuperSecretSmtpPass99!', $storedEnc);
        $this->assertSame('SuperSecretSmtpPass99!', Crypt::decryptString($storedEnc));

        $secPage = $this->actingAs($admin)->get(route('acp.settings', 'security'));
        $secPage->assertOk();
        $secPage->assertDontSee('SuperSecretSmtpPass99!');
        $secPage->assertSee('Verwarnungs-Sanktionsschwellen');

        $auditDump = AuditLog::pluck('summary')->implode("\n");
        $this->assertStringNotContainsString('SuperSecretSmtpPass99!', $auditDump);

        // Mail test send
        $this->actingAs($admin)->post(route('acp.settings.mail-test'), [
            'test_email' => 'ops@example.com',
        ])->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['action' => 'mail.test_send']);

        // Email verification token flow
        $newUser = User::factory()->create(['email_verified_at' => null]);
        \App\Http\Controllers\SecurityController::sendVerificationEmail($newUser);
        $newUser->refresh();
        $this->assertNotNull($newUser->email_verification_token);
        $this->assertNotNull($newUser->email_verification_expires_at);

        // Invalid token rejected
        $this->get(route('verification.verify', ['user' => $newUser->id, 'token' => 'wrong-token']))
            ->assertRedirect(route('forum.index'))
            ->assertSessionHasErrors('verification');
        $this->assertNull($newUser->fresh()->email_verified_at);

        // Editor visual <-> BBCode conversion endpoint (spoiler is now lossless)
        $conv = $this->actingAs($admin)->postJson(route('editor.convert-mode'), [
            'from' => 'bbcode',
            'to' => 'html',
            'content' => '[b]Hallo[/b] [spoiler]Geheim[/spoiler]',
        ]);
        $conv->assertOk();
        $conv->assertJsonStructure(['content', 'warnings']);
        $this->assertStringContainsString('data-bbcode-spoiler="1"', (string) $conv->json('content'));
        $this->assertEmpty($conv->json('warnings'));

        // Truly unsupported BBCode tags still report a conversion warning
        $convWarn = $this->actingAs($admin)->postJson(route('editor.convert-mode'), [
            'from' => 'bbcode',
            'to' => 'html',
            'content' => '[font=Arial]Test[/font]',
        ]);
        $convWarn->assertOk();
        $this->assertNotEmpty($convWarn->json('warnings'));

        // UCP session revocation requires password confirmation
        $this->actingAs($admin)->post(route('ucp.security.sessions.revoke-others'), [
            'current_password' => 'wrong',
        ])->assertSessionHasErrors('current_password');
        $this->actingAs($admin)->post(route('ucp.security.sessions.revoke-others'), [
            'current_password' => 'secret123',
        ])->assertRedirect();

        // Dedicated create user page renders
        $this->actingAs($admin)->get(route('acp.users.create'))
            ->assertOk()
            ->assertSee('Neues Benutzerkonto erstellen');

        // Grouped module management renders
        $this->actingAs($admin)->get(route('acp.settings', 'features'))
            ->assertOk()
            ->assertSee('Community')
            ->assertSee('Kommunikation')
            ->assertSee('Diskussionen &amp; Moderation', false);
    }

    public function test_support_diagnostics_export_contains_no_secrets_and_backup_prune_validates_minimum(): void
    {
        $admin = $this->createAdmin();

        $diagRes = $this->actingAs($admin)->get(route('acp.updates.diagnostics'));
        $diagRes->assertOk();
        $json = $diagRes->getContent();
        $data = json_decode($json, true);

        $this->assertArrayHasKey('astrabb', $data);
        $this->assertArrayHasKey('runtime', $data);
        $this->assertArrayHasKey('preflight', $data);
        $this->assertStringNotContainsString((string) config('app.key'), $json);
        $this->assertStringNotContainsString($admin->email, $json);

        // Backup prune enforces minimum keep >= 2
        $this->actingAs($admin)->post(route('acp.updates.backups.prune'), ['keep' => 1])
            ->assertSessionHasErrors('keep');
        $this->actingAs($admin)->post(route('acp.updates.backups.prune'), ['keep' => 3])
            ->assertRedirect(route('acp.updates.index'));
    }
}
