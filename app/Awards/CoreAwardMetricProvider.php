<?php

namespace App\Awards;

use App\Models\Board;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CoreAwardMetricProvider implements AwardMetricProviderInterface
{
    public function sourceKey(): string
    {
        return 'core';
    }

    public function sourceLabel(): string
    {
        return 'Kern';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function unavailableReason(): ?string
    {
        return null;
    }

    public function metrics(): array
    {
        return [
            'posts_count' => [
                'label' => 'Veröffentlichte Beiträge',
                'summary_template' => 'Mindestens :value veröffentlichte Beiträge',
                'unit' => 'Beiträge',
                'supports_board_filter' => true,
            ],
            'threads_started' => [
                'label' => 'Eigene Themen gestartet',
                'summary_template' => 'Mindestens :value eigene Themen gestartet',
                'unit' => 'Themen',
                'supports_board_filter' => true,
            ],
            'first_replies_other_threads' => [
                'label' => 'Erste Antwort in fremden Themen',
                'summary_template' => 'Erste sichtbare Antwort in mindestens :value fremden Themen',
                'unit' => 'Themen',
            ],
            'max_distinct_repliers_in_own_thread' => [
                'label' => 'Unterschiedliche Antwortende in einem eigenen Thema',
                'summary_template' => 'Mindestens :value verschiedene andere Mitglieder antworten in einem eigenen Thema',
                'unit' => 'Mitglieder',
            ],
            'threads_with_other_replies' => [
                'label' => 'Eigene Themen mit Antwort von jemand anderem',
                'summary_template' => 'In mindestens :value eigenen Themen eine Antwort von jemand anderem erhalten',
                'unit' => 'Themen',
            ],
            'active_days' => [
                'label' => 'Unterschiedliche aktive Kalendertage',
                'summary_template' => 'An mindestens :value verschiedenen Kalendertagen geschrieben',
                'unit' => 'Tage',
            ],
            'distinct_counting_boards' => [
                'label' => 'Verschiedene zählende Foren',
                'summary_template' => 'In mindestens :value verschiedenen zählenden Foren geschrieben',
                'unit' => 'Foren',
            ],
            'max_comeback_gap_days' => [
                'label' => 'Pause vor neuem Beitrag (Comeback)',
                'summary_template' => 'Neuer Beitrag nach mindestens :value Tagen Pause',
                'unit' => 'Tage',
            ],
            'membership_days' => [
                'label' => 'Mitgliedsdauer in Tagen',
                'summary_template' => 'Mindestens :value Tage Mitglied',
                'unit' => 'Tage',
            ],
            'membership_years' => [
                'label' => 'Mitgliedsdauer in vollen Jahren',
                'summary_template' => 'Mindestens :value volle Mitgliedsjahre',
                'unit' => 'Jahre',
            ],
        ];
    }

    /**
     * Publicly visible & post-counting board IDs (excludes hidden boards, categories, non-counting boards,
     * and boards explicitly denied to guests so public awards never leak private forum activity).
     *
     * @param  array<int, int>|null  $filterBoardIds
     * @return array<int, int>
     */
    public static function publicCountingBoardIds(?array $filterBoardIds = null): array
    {
        $boards = Board::query()
            ->where('is_category', false)
            ->where('is_hidden', false)
            ->where('count_user_posts', true)
            ->whereNull('external_url')
            ->with('groupPermissions')
            ->get();

        $allowed = [];
        foreach ($boards as $b) {
            if (! $b->userCan(null, 'can_view')) {
                continue;
            }
            $allowed[] = (int) $b->id;
        }

        if ($filterBoardIds !== null && $filterBoardIds !== []) {
            $cleanFilter = array_map('intval', $filterBoardIds);
            $allowed = array_values(array_intersect($allowed, $cleanFilter));
        }

        return $allowed;
    }

    public function evaluate(User $user, string $metric, array $condition = []): ?int
    {
        $filterBoardIds = ! empty($condition['board_ids']) && is_array($condition['board_ids'])
            ? array_values(array_filter(array_map('intval', $condition['board_ids']), fn (int $id): bool => $id > 0))
            : null;

        return match ($metric) {
            'membership_days' => $user->created_at ? max(0, (int) $user->created_at->diffInDays(now())) : 0,
            'membership_years' => $user->created_at ? max(0, (int) $user->created_at->diffInYears(now())) : 0,
            'posts_count' => $this->countPosts($user, $filterBoardIds),
            'threads_started' => $this->countThreadsStarted($user, $filterBoardIds),
            'first_replies_other_threads' => $this->countFirstRepliesInOtherThreads($user),
            'max_distinct_repliers_in_own_thread' => $this->maxDistinctRepliersInOwnThread($user),
            'threads_with_other_replies' => $this->countOwnThreadsWithOtherReplies($user),
            'active_days' => $this->countActiveCalendarDays($user),
            'distinct_counting_boards' => $this->countDistinctCountingBoards($user),
            'max_comeback_gap_days' => $this->maxComebackGapDays($user),
            default => null,
        };
    }

    private function countPosts(User $user, ?array $filterBoardIds): int
    {
        $boardIds = self::publicCountingBoardIds($filterBoardIds);
        if ($boardIds === []) {
            return 0;
        }

        return Post::query()
            ->join('threads', 'posts.thread_id', '=', 'threads.id')
            ->whereNull('posts.deleted_at')
            ->whereNull('threads.deleted_at')
            ->whereIn('threads.board_id', $boardIds)
            ->where('posts.user_id', $user->id)
            ->count();
    }

    private function countThreadsStarted(User $user, ?array $filterBoardIds): int
    {
        $boardIds = self::publicCountingBoardIds($filterBoardIds);
        if ($boardIds === []) {
            return 0;
        }

        return Thread::query()
            ->whereNull('deleted_at')
            ->whereIn('board_id', $boardIds)
            ->where('user_id', $user->id)
            ->count();
    }

    private function countFirstRepliesInOtherThreads(User $user): int
    {
        $boardIds = self::publicCountingBoardIds();
        if ($boardIds === []) {
            return 0;
        }

        // Candidate threads started by someone else where $user has posted at least once
        $candidateThreadIds = Post::query()
            ->join('threads', 'posts.thread_id', '=', 'threads.id')
            ->whereNull('posts.deleted_at')
            ->whereNull('threads.deleted_at')
            ->whereIn('threads.board_id', $boardIds)
            ->where('threads.user_id', '!=', $user->id)
            ->where('posts.user_id', $user->id)
            ->distinct()
            ->pluck('threads.id');

        if ($candidateThreadIds->isEmpty()) {
            return 0;
        }

        $count = 0;
        foreach ($candidateThreadIds as $threadId) {
            $thread = Thread::query()->select(['id', 'user_id'])->find($threadId);
            if (! $thread) {
                continue;
            }
            // First visible post by a member other than the thread starter
            $firstReply = Post::query()
                ->where('thread_id', $threadId)
                ->whereNull('deleted_at')
                ->where('user_id', '!=', $thread->user_id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->first(['user_id']);

            if ($firstReply !== null && (int) $firstReply->user_id === (int) $user->id) {
                $count++;
            }
        }

        return $count;
    }

    private function maxDistinctRepliersInOwnThread(User $user): int
    {
        $boardIds = self::publicCountingBoardIds();
        if ($boardIds === []) {
            return 0;
        }

        $row = DB::table('posts')
            ->join('threads', 'posts.thread_id', '=', 'threads.id')
            ->whereNull('posts.deleted_at')
            ->whereNull('threads.deleted_at')
            ->whereIn('threads.board_id', $boardIds)
            ->where('threads.user_id', $user->id)
            ->where('posts.user_id', '!=', $user->id)
            ->selectRaw('threads.id as tid, COUNT(DISTINCT posts.user_id) as repliers_cnt')
            ->groupBy('threads.id')
            ->orderByDesc('repliers_cnt')
            ->first();

        return (int) ($row->repliers_cnt ?? 0);
    }

    private function countOwnThreadsWithOtherReplies(User $user): int
    {
        $boardIds = self::publicCountingBoardIds();
        if ($boardIds === []) {
            return 0;
        }

        return (int) DB::table('posts')
            ->join('threads', 'posts.thread_id', '=', 'threads.id')
            ->whereNull('posts.deleted_at')
            ->whereNull('threads.deleted_at')
            ->whereIn('threads.board_id', $boardIds)
            ->where('threads.user_id', $user->id)
            ->where('posts.user_id', '!=', $user->id)
            ->distinct('threads.id')
            ->count('threads.id');
    }

    private function countActiveCalendarDays(User $user): int
    {
        $boardIds = self::publicCountingBoardIds();
        if ($boardIds === []) {
            return 0;
        }

        $tz = (string) config('app.timezone', 'Europe/Berlin');
        $timestamps = Post::query()
            ->join('threads', 'posts.thread_id', '=', 'threads.id')
            ->whereNull('posts.deleted_at')
            ->whereNull('threads.deleted_at')
            ->whereIn('threads.board_id', $boardIds)
            ->where('posts.user_id', $user->id)
            ->pluck('posts.created_at');

        $days = [];
        foreach ($timestamps as $ts) {
            if ($ts === null) {
                continue;
            }
            $days[Carbon::parse($ts)->timezone($tz)->toDateString()] = true;
        }

        return count($days);
    }

    private function countDistinctCountingBoards(User $user): int
    {
        $boardIds = self::publicCountingBoardIds();
        if ($boardIds === []) {
            return 0;
        }

        return (int) DB::table('posts')
            ->join('threads', 'posts.thread_id', '=', 'threads.id')
            ->whereNull('posts.deleted_at')
            ->whereNull('threads.deleted_at')
            ->whereIn('threads.board_id', $boardIds)
            ->where('posts.user_id', $user->id)
            ->distinct('threads.board_id')
            ->count('threads.board_id');
    }

    private function maxComebackGapDays(User $user): int
    {
        $boardIds = self::publicCountingBoardIds();
        if ($boardIds === []) {
            return 0;
        }

        $timestamps = Post::query()
            ->join('threads', 'posts.thread_id', '=', 'threads.id')
            ->whereNull('posts.deleted_at')
            ->whereNull('threads.deleted_at')
            ->whereIn('threads.board_id', $boardIds)
            ->where('posts.user_id', $user->id)
            ->orderBy('posts.created_at')
            ->orderBy('posts.id')
            ->pluck('posts.created_at');

        if ($timestamps->count() < 2) {
            return 0;
        }

        $maxGap = 0;
        $prev = null;
        foreach ($timestamps as $ts) {
            $cur = Carbon::parse($ts);
            if ($prev !== null) {
                $gap = (int) $prev->diffInDays($cur);
                if ($gap > $maxGap) {
                    $maxGap = $gap;
                }
            }
            $prev = $cur;
        }

        return $maxGap;
    }
}
