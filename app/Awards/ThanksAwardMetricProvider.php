<?php

namespace App\Awards;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ThanksAwardMetricProvider implements AwardMetricProviderInterface
{
    public function sourceKey(): string
    {
        return 'thanks';
    }

    public function sourceLabel(): string
    {
        return 'Bedankomat';
    }

    public function isAvailable(): bool
    {
        return Schema::hasTable('post_thanks') && Setting::featureEnabled('feature_thanks');
    }

    public function unavailableReason(): ?string
    {
        return $this->isAvailable() ? null : 'Bedankomat deaktiviert';
    }

    public function metrics(): array
    {
        return [
            'thanks_received' => [
                'label' => 'Erhaltene Bedankungen',
                'summary_template' => 'Mindestens :value erhaltene Bedankungen',
                'unit' => 'Bedankungen',
            ],
            'distinct_thanked_users' => [
                'label' => 'Unterschiedlichen Mitgliedern gedankt',
                'summary_template' => 'Mindestens :value unterschiedlichen anderen Mitgliedern gedankt',
                'unit' => 'Mitglieder',
            ],
            'distinct_thankers' => [
                'label' => 'Unterschiedliche Bedankende (gesamt)',
                'summary_template' => 'Von mindestens :value unterschiedlichen Mitgliedern eine Bedankung erhalten',
                'unit' => 'Mitglieder',
            ],
            'max_distinct_thankers_single_post' => [
                'label' => 'Unterschiedliche Bedankende für denselben Beitrag',
                'summary_template' => 'Mindestens :value unterschiedliche Mitglieder danken für denselben Beitrag',
                'unit' => 'Mitglieder',
            ],
            'posts_with_3_plus_thankers' => [
                'label' => 'Eigene Beiträge mit mind. 3 unterschiedlichen Bedankenden',
                'summary_template' => 'Mindestens :value eigene Beiträge mit jeweils mindestens 3 unterschiedlichen Bedankenden',
                'unit' => 'Beiträge',
            ],
        ];
    }

    public function evaluate(User $user, string $metric, array $condition = []): ?int
    {
        if (! $this->isAvailable()) {
            return null;
        }

        $boardIds = CoreAwardMetricProvider::publicCountingBoardIds();
        if ($boardIds === []) {
            return 0;
        }

        return match ($metric) {
            'thanks_received' => (int) DB::table('post_thanks')
                ->join('posts', 'post_thanks.post_id', '=', 'posts.id')
                ->join('threads', 'posts.thread_id', '=', 'threads.id')
                ->whereNull('posts.deleted_at')
                ->whereNull('threads.deleted_at')
                ->whereIn('threads.board_id', $boardIds)
                ->where('posts.user_id', $user->id)
                ->where('post_thanks.user_id', '!=', $user->id)
                ->count(),

            'distinct_thanked_users' => (int) DB::table('post_thanks')
                ->join('posts', 'post_thanks.post_id', '=', 'posts.id')
                ->join('threads', 'posts.thread_id', '=', 'threads.id')
                ->whereNull('posts.deleted_at')
                ->whereNull('threads.deleted_at')
                ->whereIn('threads.board_id', $boardIds)
                ->where('post_thanks.user_id', $user->id)
                ->where('posts.user_id', '!=', $user->id)
                ->distinct('posts.user_id')
                ->count('posts.user_id'),

            'distinct_thankers' => (int) DB::table('post_thanks')
                ->join('posts', 'post_thanks.post_id', '=', 'posts.id')
                ->join('threads', 'posts.thread_id', '=', 'threads.id')
                ->whereNull('posts.deleted_at')
                ->whereNull('threads.deleted_at')
                ->whereIn('threads.board_id', $boardIds)
                ->where('posts.user_id', $user->id)
                ->where('post_thanks.user_id', '!=', $user->id)
                ->distinct('post_thanks.user_id')
                ->count('post_thanks.user_id'),

            'max_distinct_thankers_single_post' => (int) (DB::table('post_thanks')
                ->join('posts', 'post_thanks.post_id', '=', 'posts.id')
                ->join('threads', 'posts.thread_id', '=', 'threads.id')
                ->whereNull('posts.deleted_at')
                ->whereNull('threads.deleted_at')
                ->whereIn('threads.board_id', $boardIds)
                ->where('posts.user_id', $user->id)
                ->where('post_thanks.user_id', '!=', $user->id)
                ->selectRaw('posts.id as pid, COUNT(DISTINCT post_thanks.user_id) as thankers_cnt')
                ->groupBy('posts.id')
                ->orderByDesc('thankers_cnt')
                ->value('thankers_cnt') ?? 0),

            'posts_with_3_plus_thankers' => (int) DB::table('post_thanks')
                ->join('posts', 'post_thanks.post_id', '=', 'posts.id')
                ->join('threads', 'posts.thread_id', '=', 'threads.id')
                ->whereNull('posts.deleted_at')
                ->whereNull('threads.deleted_at')
                ->whereIn('threads.board_id', $boardIds)
                ->where('posts.user_id', $user->id)
                ->where('post_thanks.user_id', '!=', $user->id)
                ->selectRaw('posts.id')
                ->groupBy('posts.id')
                ->havingRaw('COUNT(DISTINCT post_thanks.user_id) >= 3')
                ->get()
                ->count(),

            default => null,
        };
    }
}
