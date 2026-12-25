<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\PrefixPalette;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Runde3RegressionTest extends TestCase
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

    public function test_dark_mode_tokens_svg_logo_and_user_group_singular_dark_roles(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('name', 'Admin')->firstOrFail();
        $modGroup = UserGroup::where('title', 'Moderatoren')->firstOrFail();

        $this->assertSame('Moderator', $modGroup->resolvedSingularTitle());
        $this->assertSame('#60a5fa', $modGroup->resolvedDarkColor());

        // ACP update of singular_title & badge_color_dark
        $this->actingAs($admin)
            ->put(route('acp.groups.update', $modGroup), [
                'title' => $modGroup->title,
                'singular_title' => 'Community-Moderator',
                'badge_color' => '#1e40af',
                'badge_color_dark' => '#82B8FF',
                'is_team' => '1',
                'can_moderate' => '1',
                'can_post' => '1',
            ])
            ->assertRedirect(route('acp.groups.edit', $modGroup));

        $modGroup->refresh();
        $this->assertSame('Community-Moderator', $modGroup->resolvedSingularTitle());
        $this->assertSame('#82B8FF', $modGroup->resolvedDarkColor());

        // Frontend index renders inline AstraBB SVG logo & dark mode tokens
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('aria-label="AstraBB"', false)
            ->assertSee('--color-background: #111827', false)
            ->assertSee('Themen insgesamt');
    }

    public function test_prefix_palette_and_acp_board_prefix_colors(): void
    {
        $this->seed();

        $admin = User::where('name', 'Admin')->firstOrFail();
        $board = Board::where('is_category', false)->whereNull('external_url')->firstOrFail();
        Setting::setValue('feature_thread_prefixes', '1');

        $this->assertSame('blue', PrefixPalette::resolveColorKey('Bug'));
        $this->assertStringContainsString('--pfx-d-fg:#74d4ff', PrefixPalette::inlineCssVars('Bug'));

        $affectedThread = $board->threads()->first();
        if ($affectedThread) {
            $affectedThread->update(['prefix' => 'AltTag']);
        }

        $this->actingAs($admin)
            ->put(route('acp.boards.update', $board), [
                'title' => $board->title,
                'description' => $board->description,
                'parent_id' => $board->parent_id,
                'sort_order' => $board->sort_order,
                'thread_prefixes' => "Release\nBug\nCustomTag",
                'prefix_colors' => [
                    'CustomTag' => 'orange',
                ],
            ])
            ->assertRedirect(route('acp.boards.edit', $board));

        $board->refresh();
        $this->assertSame('orange', PrefixPalette::resolveColorKey('CustomTag', $board));
        $this->assertStringContainsString('--pfx-d-fg:#FDBA74', PrefixPalette::inlineCssVars('CustomTag', $board));
        if ($affectedThread) {
            $this->assertNull($affectedThread->fresh()->prefix);
        }
    }

    public function test_multipage_thread_last_post_permalink_lands_on_correct_page(): void
    {
        $this->seed();

        $admin = User::where('name', 'Admin')->firstOrFail();
        $board = Board::where('is_category', false)->whereNull('external_url')->firstOrFail();
        Setting::setValue('feature_thread_prefixes', '1');
        $perPage = max(1, (int) Setting::getValue('posts_per_page', 15));

        $thread = Thread::create([
            'board_id' => $board->id,
            'user_id' => $admin->id,
            'title' => 'Mehrseitiges Regressionsthema (39 Beiträge)',
            'replies_count' => 38,
            'views_count' => 10,
            'last_post_at' => now(),
        ]);

        $lastPost = null;
        for ($i = 1; $i <= 39; $i++) {
            $lastPost = Post::create([
                'thread_id' => $thread->id,
                'user_id' => $admin->id,
                'body' => "Beitrag Nummer {$i} im Regressionsthema.",
                'created_at' => now()->subMinutes(40 - $i),
                'updated_at' => now()->subMinutes(40 - $i),
            ]);
        }

        $thread->update(['last_post_id' => $lastPost->id]);
        $expectedPage = (int) ceil(39 / $perPage);
        $permalink = $lastPost->permalinkUrl();

        $this->assertStringContainsString("page={$expectedPage}#post-{$lastPost->id}", $permalink);

        $this->get(route('forum.thread', ['thread' => $thread, 'page' => $expectedPage]))
            ->assertStatus(200)
            ->assertSee("Beitrag Nummer 39 im Regressionsthema.")
            ->assertSee("id=\"post-{$lastPost->id}\"", false);
    }

    public function test_board_context_aware_empty_state_for_unanswered_filter(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $board = Board::where('is_category', false)->whereNull('external_url')->firstOrFail();
        Thread::where('board_id', $board->id)->update(['replies_count' => 3]);

        $this->get(route('forum.board', ['board' => $board, 'filter' => 'unanswered']))
            ->assertStatus(200)
            ->assertSee('Alle Themen wurden beantwortet!')
            ->assertSee('Filter zurücksetzen');
    }

    public function test_new_posts_guest_defaults_to_7_days_and_hides_since_visit(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $this->get(route('search.new'))
            ->assertStatus(200)
            ->assertSee('7 Tage')
            ->assertDontSee('Seit Besuch');

        $user = User::where('name', 'Admin')->firstOrFail();
        $user->update(['last_visit_at' => now()->subHours(6)]);

        $this->actingAs($user)
            ->get(route('search.new'))
            ->assertStatus(200)
            ->assertSee('Seit Besuch');
    }

    public function test_guest_login_redirect_returns_to_exact_thread(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $thread = Thread::firstOrFail();
        $user = User::where('name', 'Admin')->firstOrFail();
        $user->update(['password' => bcrypt('secret-pass-123')]);

        $target = "/thread/{$thread->id}#quick-reply";

        $this->get(route('login', ['redirect' => $target]))->assertStatus(200);

        $this->post('/login', [
            'name' => $user->name,
            'password' => 'secret-pass-123',
        ])->assertRedirect($target);
    }

    public function test_portal_personal_overview_and_online_overflow_indicator(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        // Guest sees welcome CTA instead of duplicate navigation
        $this->get(route('portal'))
            ->assertStatus(200)
            ->assertSee('Kostenlos registrieren');

        // Create > 15 online users to trigger "+N weitere"
        $memberGroup = UserGroup::where('title', 'Mitglieder')->first();
        for ($i = 1; $i <= 18; $i++) {
            User::create([
                'name' => "OnlineTester{$i}",
                'email' => "online{$i}@example.test",
                'password' => bcrypt('password123'),
                'user_group_id' => $memberGroup?->id,
                'last_activity_at' => now()->subMinute(),
            ]);
        }

        $admin = User::where('name', 'Admin')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('portal'))
            ->assertStatus(200)
            ->assertSee('Hallo, Admin!')
            ->assertSee('Ungelesene Themen')
            ->assertSee('weitere');
    }

    public function test_profile_uses_singular_role_and_meaningful_kpi_sublabels(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $modGroup = UserGroup::where('title', 'Moderatoren')->firstOrFail();
        $mod = User::create([
            'name' => 'ModTesterR3',
            'email' => 'modr3@example.test',
            'password' => bcrypt('password123'),
            'user_group_id' => $modGroup->id,
        ]);

        $this->get(route('members.show', $mod))
            ->assertStatus(200)
            ->assertSee('Moderator')
            ->assertDontSee('Eigene Diskussionen')
            ->assertSee('0 Antworten');
    }

    public function test_custom_astrabb_error_pages_render(): void
    {
        $this->seed();

        $this->get('/diese-seite-existiert-garantiert-nicht-404')
            ->assertStatus(404)
            ->assertSee('Seite nicht gefunden')
            ->assertSee('AstraBB');

        $memberGroup = UserGroup::where('title', 'Mitglieder')->first();
        $member = User::create([
            'name' => 'NormaloR3',
            'email' => 'normalo@example.test',
            'password' => bcrypt('password123'),
            'user_group_id' => $memberGroup?->id,
        ]);

        $this->actingAs($member)
            ->get('/acp')
            ->assertStatus(403)
            ->assertSee('Zugriff verweigert')
            ->assertSee('AstraBB');
    }
}
