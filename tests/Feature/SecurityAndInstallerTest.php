<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Models\Attachment;
use App\Models\Board;
use App\Models\BoardGroupPermission;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\BbCode;
use App\Support\InstallerState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAndInstallerTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_and_honeypot_registration_protection(): void
    {
        $this->seed();

        $response = $this->get(route('forum.index'));
        $response->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Honeypot filled -> rejected
        $this->post(route('register'), [
            'name' => 'SpamBot',
            'email' => 'bot@example.com',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'website_url' => 'https://spam.example.com',
        ])->assertStatus(422);

        $this->assertDatabaseMissing('users', ['email' => 'bot@example.com']);
    }

    public function test_password_reset_sends_email_never_leaks_session_link_and_expires(): void
    {
        $this->seed();
        Mail::fake();

        $user = User::where('name', 'Admin')->firstOrFail();

        $response = $this->post(route('password.email'), ['email' => $user->email]);
        $response->assertRedirect();
        $response->assertSessionMissing('reset_link_preview');

        $capturedUrl = null;
        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use ($user, &$capturedUrl): bool {
            $capturedUrl = $mail->resetUrl;

            return $mail->hasTo($user->email);
        });

        $this->assertNotNull($capturedUrl);
        parse_str((string) parse_url($capturedUrl, PHP_URL_QUERY), $query);
        $token = basename((string) parse_url($capturedUrl, PHP_URL_PATH));

        // Backdate token by 61 minutes -> must be rejected as expired
        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $query['email'],
            'password' => 'NewSecurePass123',
            'password_confirmation' => 'NewSecurePass123',
        ])->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check('NewSecurePass123', $user->fresh()->password));
    }

    public function test_attachments_enforce_board_permissions_and_reject_svg_preview(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = User::where('name', 'Admin')->firstOrFail();
        $memberGroup = UserGroup::where('title', 'Registrierte Benutzer')->firstOrFail();
        $member = User::create([
            'user_group_id' => $memberGroup->id,
            'name' => 'Normalo',
            'email' => 'normalo@example.com',
            'password' => Hash::make('Password123'),
            'is_approved' => true,
        ]);

        $category = Board::where('is_category', true)->firstOrFail();
        $secretBoard = Board::create([
            'parent_id' => $category->id,
            'title' => 'Internes Teamforum',
            'is_category' => false,
            'sort_order' => 99,
            'allow_attachments' => true,
        ]);

        // Deny Registrierte Benutzer from viewing secretBoard
        BoardGroupPermission::create([
            'board_id' => $secretBoard->id,
            'user_group_id' => $memberGroup->id,
            'can_view' => false,
            'can_start_thread' => false,
            'can_reply' => false,
        ]);

        $thread = Thread::create([
            'board_id' => $secretBoard->id,
            'user_id' => $admin->id,
            'title' => 'Geheim',
            'last_post_at' => now(),
        ]);
        $post = Post::create([
            'thread_id' => $thread->id,
            'user_id' => $admin->id,
            'title' => 'Geheim',
            'body' => 'Top secret',
        ]);

        Storage::disk('public')->put('attachments/secret.png', 'fake-png-bytes');
        $att = Attachment::create([
            'post_id' => $post->id,
            'user_id' => $admin->id,
            'original_name' => 'secret.png',
            'stored_path' => 'attachments/secret.png',
            'mime_type' => 'image/png',
            'size_bytes' => 14,
        ]);

        // Member cannot download, preview, or embed via [attach]
        $this->actingAs($member)->get(route('attachments.download', $att))->assertStatus(403);
        $this->actingAs($member)->get(route('attachments.preview', $att))->assertStatus(403);

        $renderedForMember = BbCode::render('[attach]'.$att->id.'[/attach]');
        $this->assertStringNotContainsString('secret.png', $renderedForMember);

        // Admin CAN download and embed
        $this->actingAs($admin)->get(route('attachments.download', $att))->assertStatus(200);
        $renderedForAdmin = BbCode::render('[attach]'.$att->id.'[/attach]');
        $this->assertStringContainsString('secret.png', $renderedForAdmin);

        // SVG must NOT be treated as an inline previewable image
        $svgAtt = new Attachment([
            'original_name' => 'xss.svg',
            'mime_type' => 'image/svg+xml',
        ]);
        $this->assertFalse($svgAtt->isImage());
    }

    public function test_web_installer_runs_clean_setup_and_locks_itself(): void
    {
        $lockPath = InstallerState::lockFilePath();
        $hadLock = is_file($lockPath);
        $previousLock = $hadLock ? file_get_contents($lockPath) : null;

        try {
            if (is_file($lockPath)) {
                unlink($lockPath);
            }

            // Installer page accessible when not yet locked
            $this->get(route('install.index'))
                ->assertStatus(200)
                ->assertSee('Systemprüfung')
                ->assertSee('Forum jetzt sauber installieren');

            // Run clean install
            $this->post(route('install.store'), [
                'db_connection' => 'sqlite',
                'app_url' => 'https://mein-forum.de',
                'board_title' => 'Mein Cleanes AstraBB',
                'board_subtitle' => 'Ohne Demo-Ballast',
                'admin_name' => 'ChefAdmin',
                'admin_email' => 'chef@mein-forum.de',
                'admin_password' => 'SuperSicher123!',
                'admin_password_confirmation' => 'SuperSicher123!',
                'mail_mailer' => 'log',
            ])
                ->assertStatus(200)
                ->assertSee('Installation erfolgreich abgeschlossen!')
                ->assertSee('ChefAdmin');

            // Clean data present, no demo spam
            $this->assertTrue(InstallerState::isInstalled());
            $this->assertSame('Mein Cleanes AstraBB', Setting::getValue('board_title'));
            $this->assertSame(1, User::query()->count());
            $this->assertDatabaseHas('users', ['name' => 'ChefAdmin', 'email' => 'chef@mein-forum.de']);
            $this->assertSame(1, Style::query()->count());
            $this->assertDatabaseHas('styles', ['name' => 'AstraBB V1', 'is_default' => true]);

            // FAQ & Rules seeded by CleanInstallSeeder are displayed in the frontend
            $this->get(route('faq'))
                ->assertStatus(200)
                ->assertSee('Wie erstelle ich ein neues Thema?')
                ->assertDontSee('Noch keine F.A.Q. hinterlegt.');
            $this->get(route('rules'))
                ->assertStatus(200)
                ->assertSee('1. Umgangston')
                ->assertDontSee('Noch keine Forenregeln hinterlegt.');

            // Installer permanently locked (404)
            $this->get(route('install.index'))->assertStatus(404);
            $this->post(route('install.store'), [])->assertStatus(404);
        } finally {
            if ($hadLock && $previousLock !== null) {
                file_put_contents($lockPath, $previousLock);
            } elseif (! $hadLock && is_file($lockPath)) {
                unlink($lockPath);
            }
        }
    }

    public function test_legacy_board_faq_and_board_rules_settings_display_and_auto_migrate(): void
    {
        $this->seed();
        $admin = User::where('name', 'Admin')->firstOrFail();

        // Simulate an older CleanInstallSeeder database with legacy keys and 'textarea' types
        Setting::query()->whereIn('key', ['faq_text', 'rules_text'])->delete();
        Setting::setValue('board_faq', '[b]Alte FAQ[/b]', 'pages', 'F.A.Q. Inhalt (BBCode)', 'textarea');
        Setting::setValue('board_rules', '[b]Alte Regeln[/b]', 'pages', 'Forenregeln (BBCode)', 'textarea');

        // Frontend immediately displays legacy values even before ACP is opened
        $this->get(route('faq'))->assertStatus(200)->assertSee('Alte FAQ');
        $this->get(route('rules'))->assertStatus(200)->assertSee('Alte Regeln');

        // Opening ACP Settings auto-migrates legacy keys & types (FAQ/Rules editing itself moved to Seiten-CMS)
        $this->actingAs($admin)
            ->get(route('acp.settings'))
            ->assertStatus(200);

        $this->assertDatabaseMissing('settings', ['key' => 'board_faq']);
        $this->assertDatabaseMissing('settings', ['key' => 'board_rules']);
        $this->assertDatabaseHas('settings', ['key' => 'faq_text', 'type' => 'text', 'value' => '[b]Alte FAQ[/b]']);
        $this->assertDatabaseHas('settings', ['key' => 'rules_text', 'type' => 'text', 'value' => '[b]Alte Regeln[/b]']);
    }

    public function test_admin_can_log_in_during_maintenance_mode(): void
    {
        $this->seed();

        $admin = User::where('name', 'Admin')->firstOrFail();
        $admin->forceFill(['password' => Hash::make('AdminSecret123')])->save();

        Setting::setValue('board_offline', '1', 'general', 'Wartungsmodus', 'boolean');
        Setting::setValue('board_offline_message', 'Kurze Wartung.', 'general', 'Wartungstext', 'text');

        // Guests see 503 maintenance page on /
        $this->get(route('forum.index'))
            ->assertStatus(503)
            ->assertSee('Wartungsmodus')
            ->assertSee('Kurze Wartung.');

        // Login form is accessible
        $this->get(route('login'))->assertStatus(200);

        // POST /login works even while board_offline = 1
        $this->post('/login', [
            'name' => $admin->name,
            'password' => 'AdminSecret123',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($admin);

        // Authenticated admin can view forum despite maintenance mode
        $this->get(route('forum.index'))->assertStatus(200);
    }

    public function test_https_request_automatically_upgrades_http_app_url_without_manual_reconfiguration(): void
    {
        $this->seed();
        config(['app.url' => 'http://community.example.test']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://community.example.test');
        \Illuminate\Support\Facades\URL::forceScheme(null);

        $response = $this->get('https://community.example.test/faq');
        $response->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains')
            ->assertSee('https://community.example.test/faq', false);

        $this->assertSame('https://community.example.test', config('app.url'));

        // Reset forced URL state for subsequent tests
        \Illuminate\Support\Facades\URL::forceRootUrl(null);
        \Illuminate\Support\Facades\URL::forceScheme(null);
    }
}
