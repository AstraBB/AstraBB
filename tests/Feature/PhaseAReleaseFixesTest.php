<?php

namespace Tests\Feature;

use App\Awards\AwardService;
use App\Models\Award;
use App\Models\Board;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserAward;
use App\Models\UserGroup;
use App\Support\BbCode;
use App\Support\ForumCounterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseAReleaseFixesTest extends TestCase
{
    use RefreshDatabase;

    private function seedGroups(): array
    {
        $adminGroup = UserGroup::create([
            'title' => 'Administratoren',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_moderate' => true,
            'can_access_acp' => true,
            'is_team' => true,
            'sort_order' => 1,
        ]);

        $memberGroup = UserGroup::create([
            'title' => 'Mitglieder',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_moderate' => false,
            'can_access_acp' => false,
            'is_team' => false,
            'sort_order' => 4,
        ]);

        $bannedGroup = UserGroup::create([
            'title' => 'Gesperrt',
            'can_view_board' => false,
            'can_moderate' => false,
            'can_access_acp' => false,
            'is_team' => false,
            'sort_order' => 5,
        ]);

        return [$adminGroup, $memberGroup, $bannedGroup];
    }

    public function test_safe_user_creation_has_no_inline_form_defaults_to_unprivileged_group_and_blocks_escalation(): void
    {
        [$adminGroup, $memberGroup] = $this->seedGroups();
        $superAdmin = User::factory()->create(['user_group_id' => $adminGroup->id, 'is_admin' => true]);

        // 1. User index no longer contains the old inline create form
        $this->actingAs($superAdmin)->get(route('acp.users.index'))
            ->assertOk()
            ->assertDontSee('Neuen Benutzer anlegen</h2>', false);

        // 2. Dedicated create page preselects unprivileged member group, never Admin
        $this->actingAs($superAdmin)->get(route('acp.users.create'))
            ->assertOk()
            ->assertSee('value="'.$memberGroup->id.'" selected', false)
            ->assertSee('Privilegiert: ACP-Zugriff');

        // 3. Creating a user with empty group safely assigns default unprivileged group (never admin)
        $this->actingAs($superAdmin)->post(route('acp.users.store'), [
            'name' => 'SafeStandardUser',
            'email' => 'safe-standard@example.test',
            'password' => 'secret123',
            'user_group_id' => '',
        ])->assertRedirect(route('acp.users.index'));

        $created = User::where('name', 'SafeStandardUser')->firstOrFail();
        $this->assertSame($memberGroup->id, $created->user_group_id);
        $this->assertFalse((bool) $created->is_admin);

        // 4. Invalid group ID rejected
        $this->actingAs($superAdmin)->post(route('acp.users.store'), [
            'name' => 'BadGroupUser',
            'email' => 'bad-group@example.test',
            'password' => 'secret123',
            'user_group_id' => 999999,
        ])->assertSessionHasErrors('user_group_id');

        // 5. Non-Super-Admin with ACP access CANNOT escalate by setting is_admin=1 or assigning ACP group
        $limitedAdminGroup = UserGroup::create([
            'title' => 'User-Manager',
            'can_view_board' => true,
            'can_access_acp' => true,
            'sort_order' => 2,
        ]);
        $limitedAdmin = User::factory()->create(['user_group_id' => $limitedAdminGroup->id, 'is_admin' => false]);

        $this->actingAs($limitedAdmin)->post(route('acp.users.store'), [
            'name' => 'EscalationAttempt1',
            'email' => 'esc1@example.test',
            'password' => 'secret123',
            'user_group_id' => $memberGroup->id,
            'is_admin' => '1',
        ])->assertForbidden();

        $this->actingAs($limitedAdmin)->post(route('acp.users.store'), [
            'name' => 'EscalationAttempt2',
            'email' => 'esc2@example.test',
            'password' => 'secret123',
            'user_group_id' => $adminGroup->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['name' => 'EscalationAttempt1']);
        $this->assertDatabaseMissing('users', ['name' => 'EscalationAttempt2']);
    }

    public function test_spoiler_contents_are_redacted_in_all_excerpts_while_original_post_and_code_blocks_stay_intact(): void
    {
        $body = "Vorher sichtbar [spoiler]GEHEIM_EINS[/spoiler] Mitte [spoiler=Titel]\nZeile 1\n[spoiler]NESTED_SECRET[/spoiler]\nZeile 2\n[/spoiler] Nachher sichtbar [code][spoiler]CODE_EXAMPLE[/spoiler][/code]";

        // 1. Plain excerpt (search snippets, quick search)
        $plain = BbCode::plainExcerpt($body, 400);
        $this->assertStringContainsString('Vorher sichtbar', $plain);
        $this->assertStringContainsString('Mitte', $plain);
        $this->assertStringContainsString('Nachher sichtbar', $plain);
        $this->assertStringContainsString('[Spoiler]', $plain);
        $this->assertStringNotContainsString('GEHEIM_EINS', $plain);
        $this->assertStringNotContainsString('NESTED_SECRET', $plain);
        $this->assertStringContainsString('CODE_EXAMPLE', $plain);

        // 2. Profile preview HTML ("Letzte Beiträge")
        $profileHtml = BbCode::profilePreviewHtml($body, 400);
        $this->assertStringContainsString('Vorher sichtbar', $profileHtml);
        $this->assertStringContainsString('[Spoiler]', $profileHtml);
        $this->assertStringNotContainsString('GEHEIM_EINS', $profileHtml);
        $this->assertStringNotContainsString('NESTED_SECRET', $profileHtml);

        // 3. Rich Portal Excerpt
        $portalExcerpt = BbCode::renderExcerpt($body, 400);
        $this->assertStringContainsString('Vorher sichtbar', $portalExcerpt['html']);
        $this->assertStringContainsString('[Spoiler]', $portalExcerpt['html']);
        $this->assertStringNotContainsString('GEHEIM_EINS', $portalExcerpt['html']);
        $this->assertStringNotContainsString('NESTED_SECRET', $portalExcerpt['html']);

        // 4. Full rendered post still renders interactive <details> spoiler with intact content
        $rendered = BbCode::render($body);
        $this->assertStringContainsString('<details', $rendered);
        $this->assertStringContainsString('Spoiler anzeigen', $rendered);
        $this->assertStringContainsString('GEHEIM_EINS', $rendered);
    }

    public function test_post_counters_exclude_soft_deleted_threads_and_award_erster_funke_triggers_on_first_public_post(): void
    {
        [$adminGroup, $memberGroup] = $this->seedGroups();
        $author = User::factory()->create(['user_group_id' => $memberGroup->id, 'posts_count' => 0]);
        $mod = User::factory()->create(['user_group_id' => $adminGroup->id, 'is_admin' => true]);

        Setting::setValue('feature_awards', '1', 'features', 'Auszeichnungen', 'boolean');
        (new AwardService)->seedDefaultAwardsOnce();

        $countingBoard = Board::create([
            'title' => 'Öffentliches Forum',
            'is_category' => false,
            'is_hidden' => false,
            'count_user_posts' => true,
            'sort_order' => 1,
        ]);
        $offTopicBoard = Board::create([
            'title' => 'Off-Topic (ohne Zählung)',
            'is_category' => false,
            'is_hidden' => false,
            'count_user_posts' => false,
            'sort_order' => 2,
        ]);

        // Author creates first thread via controller -> posts_count=1, totalVisiblePosts=1, "Erster Funke" granted!
        $this->actingAs($author)->post(route('forum.thread.store', $countingBoard), [
            'title' => 'Mein erster Beitrag',
            'body' => 'Hallo zusammen!',
        ])->assertRedirect();

        $author->refresh();
        $this->assertSame(1, (int) $author->posts_count);
        $this->assertSame(1, ForumCounterService::totalVisiblePosts());

        $ersterFunke = Award::where('slug', 'erster-funke')->firstOrFail();
        $this->assertTrue(
            UserAward::where('user_id', $author->id)->where('award_id', $ersterFunke->id)->whereNull('revoked_at')->exists(),
            'Erster Funke muss beim ersten veröffentlichten Beitrag im öffentlichen Zählforum vergeben werden.'
        );

        // Moving thread to a non-counting board updates author posts_count to 0 while totalVisiblePosts stays 1
        $thread = Thread::firstOrFail();
        $this->actingAs($mod)->post(route('mod.thread.move', $thread), [
            'target_board_id' => $offTopicBoard->id,
        ])->assertRedirect();

        $this->assertSame(0, (int) $author->fresh()->posts_count);
        $this->assertSame(1, ForumCounterService::totalVisiblePosts());

        // Soft-deleting the thread excludes its post from totalVisiblePosts()!
        $thread->delete();
        $this->assertSame(0, ForumCounterService::totalVisiblePosts());
    }
}
