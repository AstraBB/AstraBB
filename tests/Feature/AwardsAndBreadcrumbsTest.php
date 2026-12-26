<?php

namespace Tests\Feature;

use App\Awards\AwardService;
use App\Models\Award;
use App\Models\Board;
use App\Models\Post;
use App\Models\PostThank;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserAward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AwardsAndBreadcrumbsTest extends TestCase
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

    public function test_fresh_install_seeds_16_defaults_once_and_respects_edits_and_deletions(): void
    {
        $this->seed();
        $service = new AwardService;

        $this->assertSame(16, Award::count());
        $this->assertDatabaseHas('awards', [
            'slug' => 'goldener-stern',
            'name' => 'Goldener Stern',
            'description' => 'Für außergewöhnliches Engagement und besondere Verdienste um die Community.',
            'icon' => 'star',
            'color' => '#eab308',
            'grant_mode' => 'manual',
            'sort_order' => 160,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('awards', ['slug' => 'erster-funke', 'grant_mode' => 'automatic']);

        // Edit one default & delete another
        $edited = Award::where('slug', 'querbeet')->firstOrFail();
        $edited->update(['name' => 'Querbeet Spezial', 'description' => 'In drei Foren mitgemischt.']);

        Award::where('slug', 'comeback')->delete();

        // Running seedDefaultAwardsOnce again (e.g. on update) must NOT recreate deleted or overwrite edited
        $service->seedDefaultAwardsOnce();

        $this->assertSame(15, Award::count());
        $this->assertDatabaseMissing('awards', ['slug' => 'comeback']);
        $this->assertDatabaseHas('awards', ['slug' => 'querbeet', 'name' => 'Querbeet Spezial']);
    }

    public function test_combined_and_or_rules_with_disabled_bedankomat_and_reactivation_no_duplicates(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $user = User::where('is_admin', false)->firstOrFail();
        $other = User::where('is_admin', true)->firstOrFail();
        $board = Board::where('is_category', false)->where('is_hidden', false)->whereNull('external_url')->firstOrFail();

        // Clean existing posts for deterministic threshold testing
        Post::where('user_id', $user->id)->forceDelete();
        Thread::where('user_id', $user->id)->forceDelete();
        UserAward::where('user_id', $user->id)->delete();

        // Create 1 own thread + 1 reply by $other
        $thread = Thread::create(['board_id' => $board->id, 'user_id' => $user->id, 'title' => 'Test-Thema', 'last_post_at' => now()]);
        Post::create(['thread_id' => $thread->id, 'user_id' => $user->id, 'body' => 'Startpost']);
        Post::create(['thread_id' => $thread->id, 'user_id' => $other->id, 'body' => 'Antwort von jemand anderem']);

        // Award 1: AND rule requiring Core (1 post) AND Thanks (1 received) -> MUST be blocked when Thanks is off
        $andAward = Award::create([
            'slug' => 'test-and-thanks',
            'name' => 'UND mit Bedankomat',
            'description' => 'Braucht beides',
            'icon' => 'trophy',
            'color' => '#00a6f4',
            'status' => 'active',
            'grant_mode' => 'automatic',
            'rules' => [
                'match' => 'all',
                'conditions' => [
                    ['type' => 'metric', 'source' => 'core', 'metric' => 'posts_count', 'operator' => 'gte', 'value' => 1],
                    ['type' => 'metric', 'source' => 'thanks', 'metric' => 'distinct_thankers', 'operator' => 'gte', 'value' => 1],
                ],
            ],
        ]);

        // Award 2: A AND (B OR C) like "Stammgast mit Herz" -> MUST succeed via Core OR-branch even when Thanks is off!
        $orBranchAward = Award::create([
            'slug' => 'stammgast-mit-herz-test',
            'name' => 'Stammgast mit Herz',
            'description' => 'Aktiv und im Gespräch',
            'icon' => 'heart',
            'color' => '#ec4899',
            'status' => 'active',
            'grant_mode' => 'automatic',
            'rules' => [
                'match' => 'all',
                'conditions' => [
                    ['type' => 'metric', 'source' => 'core', 'metric' => 'active_days', 'operator' => 'gte', 'value' => 1],
                    [
                        'type' => 'group',
                        'match' => 'any',
                        'conditions' => [
                            ['type' => 'metric', 'source' => 'thanks', 'metric' => 'distinct_thankers', 'operator' => 'gte', 'value' => 5],
                            ['type' => 'metric', 'source' => 'core', 'metric' => 'threads_with_other_replies', 'operator' => 'gte', 'value' => 1],
                        ],
                    ],
                ],
            ],
        ]);

        // Disable Bedankomat
        Setting::setValue('feature_thanks', '0');

        $service = new AwardService;
        $service->evaluateUser($user, false);

        // AND rule blocked, OR-branch rule granted!
        $this->assertDatabaseMissing('user_awards', ['user_id' => $user->id, 'award_id' => $andAward->id]);
        $this->assertDatabaseHas('user_awards', ['user_id' => $user->id, 'award_id' => $orBranchAward->id]);

        // Re-enable Bedankomat, add 1 thank from $other (self-thanks must NOT count!)
        Setting::setValue('feature_thanks', '1');
        $ownPost = Post::where('user_id', $user->id)->firstOrFail();
        PostThank::create(['post_id' => $ownPost->id, 'user_id' => $user->id]); // self-thank -> ignored
        $service->evaluateUser($user, false);
        $this->assertDatabaseMissing('user_awards', ['user_id' => $user->id, 'award_id' => $andAward->id]);

        PostThank::create(['post_id' => $ownPost->id, 'user_id' => $other->id]); // real thank
        $service->evaluateUser($user, false);
        $this->assertDatabaseHas('user_awards', ['user_id' => $user->id, 'award_id' => $andAward->id]);

        // Repeated evaluation produces zero duplicates
        $this->assertSame(0, $service->evaluateUser($user, false));
        $this->assertSame(1, UserAward::where('user_id', $user->id)->where('award_id', $andAward->id)->count());
    }

    public function test_manual_grant_revoke_blocks_auto_regrant_and_module_toggle_hides_profile_section(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $member = User::where('is_admin', false)->firstOrFail();
        $award = Award::where('slug', 'erster-funke')->firstOrFail();

        $service = new AwardService;
        $service->grantManual($award, $member, $admin, 'Interne Testnotiz XYZ', false);

        // Profile shows award but NEVER internal reason
        $this->get(route('members.show', $member))
            ->assertStatus(200)
            ->assertSee('Auszeichnungen')
            ->assertSee($award->name)
            ->assertDontSee('Interne Testnotiz XYZ');

        // Full awards page works when enabled
        $this->get(route('members.awards', $member))
            ->assertStatus(200)
            ->assertSee($award->name);

        // Manual revoke blocks auto re-grant
        $service->revokeManual($award, $member, $admin, 'Zurückgezogen');
        $service->evaluateUser($member, false);
        $this->assertDatabaseHas('user_awards', [
            'user_id' => $member->id,
            'award_id' => $award->id,
            'block_auto_regrant' => true,
        ]);

        // Disabling module hides profile section & returns 404 on /members/{user}/awards, while keeping DB rows
        $service->unblockAutoGrant($award, $member);
        $service->grantManual($award, $member, $admin, null, false);
        Setting::setValue('feature_awards', '0');

        $this->get(route('members.show', $member))
            ->assertStatus(200)
            ->assertDontSee('Auszeichnungen');
        $this->get(route('members.awards', $member))->assertStatus(404);
        $this->assertDatabaseHas('user_awards', ['user_id' => $member->id, 'award_id' => $award->id]);
    }

    public function test_breadcrumb_omits_duplicate_thread_title_and_works_with_deep_nesting(): void
    {
        $this->seed();
        $this->useOriginV1Style();

        $admin = User::where('is_admin', true)->firstOrFail();
        $cat = Board::where('is_category', true)->firstOrFail();

        // Build a 5-level deep board hierarchy
        $parent = $cat;
        for ($i = 1; $i <= 4; $i++) {
            $parent = Board::create([
                'parent_id' => $parent->id,
                'title' => "Ebene {$i} Bereich",
                'is_category' => false,
                'sort_order' => $i,
            ]);
        }

        $thread = Thread::create([
            'board_id' => $parent->id,
            'user_id' => $admin->id,
            'title' => 'EINZIGARTIGER_THREADTITEL_OHNE_DUPLIKAT',
            'last_post_at' => now(),
        ]);
        Post::create(['thread_id' => $thread->id, 'user_id' => $admin->id, 'body' => 'Inhalt']);

        $response = $this->actingAs($admin)->get(route('forum.thread', $thread));
        $response->assertStatus(200);
        $html = $response->getContent();

        $response->assertSee('data-ov1-breadcrumb', false);
        $response->assertSee('aria-label="Weitere Navigationsebenen"', false);
        $response->assertSee('Ebene 4 Bereich');
        // Extract <nav ... data-ov1-breadcrumb ... </nav> and verify thread title is NOT duplicated inside breadcrumb!
        preg_match('/<nav[^>]*data-ov1-breadcrumb[^>]*>.*?<\/nav>/s', $html, $m);
        $this->assertNotEmpty($m);
        $this->assertStringNotContainsString('EINZIGARTIGER_THREADTITEL_OHNE_DUPLIKAT', $m[0]);
        $this->assertStringNotContainsString('Druckvorschau', $m[0]);
    }
}
