<?php

namespace App\Support;

use App\Models\Board;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for forum, thread, and user post counters (Phase 1.4).
 *
 * Canonical counting semantics:
 * - A post counts toward a user's `posts_count` iff:
 *   1) the post itself is NOT soft-deleted (`posts.deleted_at IS NULL`),
 *   2) its parent thread is NOT soft-deleted (`threads.deleted_at IS NULL`), and
 *   3) its board has `count_user_posts = true`.
 * - A board's `threads_count` and `posts_count` count only non-soft-deleted threads
 *   and non-soft-deleted posts inside those threads.
 */
class ForumCounterService
{
    /**
     * Total non-soft-deleted posts whose parent thread is also not soft-deleted.
     */
    public static function totalVisiblePosts(): int
    {
        return Post::query()->whereHas('thread')->count();
    }

    /**
     * Total non-soft-deleted threads.
     */
    public static function totalVisibleThreads(): int
    {
        return Thread::query()->count();
    }

    public static function recalculateUserPostCount(User $user): int
    {
        $count = Post::query()
            ->where('posts.user_id', $user->id)
            ->whereHas('thread', function ($tq): void {
                $tq->whereHas('board', fn ($bq) => $bq->where('count_user_posts', true));
            })
            ->count();

        if ((int) $user->posts_count !== $count) {
            $user->forceFill(['posts_count' => $count])->saveQuietly();
        }

        return $count;
    }

    /**
     * @param  iterable<int|string|null>  $userIds
     */
    public static function recalculateUsersByIds(iterable $userIds): void
    {
        $ids = [];
        foreach ($userIds as $id) {
            if ($id !== null && (int) $id > 0) {
                $ids[] = (int) $id;
            }
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return;
        }

        foreach (User::query()->whereIn('id', $ids)->get() as $user) {
            static::recalculateUserPostCount($user);
        }
    }

    public static function recalculateThread(Thread $thread): void
    {
        $thread->recalculateStats();
    }

    public static function recalculateBoard(Board $board): void
    {
        $board->recalculateStats();
    }

    /**
     * Full idempotent recalculation across all threads, boards, and users (transactional).
     */
    public static function recalculateAll(): void
    {
        DB::transaction(function (): void {
            foreach (Thread::query()->cursor() as $thread) {
                $thread->recalculateStats();
            }

            foreach (Board::query()->cursor() as $board) {
                $board->recalculateStats();
            }

            foreach (User::query()->cursor() as $user) {
                static::recalculateUserPostCount($user);
            }
        });

        Cache::forget('obb.forum.stats');
    }
}
