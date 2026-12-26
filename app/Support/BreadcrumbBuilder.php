<?php

namespace App\Support;

use App\Models\Board;
use App\Models\Thread;
use App\Models\User;

/**
 * Canonical breadcrumb trail builder along the actual Category/Board hierarchy.
 *
 * Conventions:
 * - Never duplicates the current page's H1 title (the breadcrumb component renders clickable parents only).
 * - Respects board visibility/permissions via Board::ancestorBreadcrumbs().
 * - Standalone top-level pages (Members, Team, Stats, Calendar, FAQ) omit redundant home-only breadcrumbs
 *   unless explicitly configured (e.g. CMS pages with show_breadcrumbs enabled).
 */
class BreadcrumbBuilder
{
    /**
     * Parent trail for a category or board view (all visible ancestors above $board).
     *
     * @return array<int, array{label: string, url: string}>
     */
    public static function forBoard(Board $board, ?User $viewer = null): array
    {
        return $board->ancestorBreadcrumbs($viewer);
    }

    /**
     * Parent trail for a thread view (all visible ancestors + the thread's own board).
     *
     * @return array<int, array{label: string, url: string}>
     */
    public static function forThread(Thread $thread, ?User $viewer = null): array
    {
        $board = $thread->board;
        if (! $board) {
            return [];
        }

        $crumbs = $board->ancestorBreadcrumbs($viewer);
        $crumbs[] = [
            'label' => $board->title,
            'url' => route('forum.board', $board),
        ];

        return $crumbs;
    }

    /**
     * Parent trail for creating a new thread inside $board (ancestors + $board).
     *
     * @return array<int, array{label: string, url: string}>
     */
    public static function forNewThread(Board $board, ?User $viewer = null): array
    {
        $crumbs = $board->ancestorBreadcrumbs($viewer);
        $crumbs[] = [
            'label' => $board->title,
            'url' => route('forum.board', $board),
        ];

        return $crumbs;
    }

    /**
     * Parent trail for sub-actions inside a thread (e.g. edit post, reply page):
     * ancestors + board + thread link.
     *
     * @return array<int, array{label: string, url: string}>
     */
    public static function forThreadSubpage(Thread $thread, ?User $viewer = null): array
    {
        $crumbs = static::forThread($thread, $viewer);
        $crumbs[] = [
            'label' => $thread->title,
            'url' => route('forum.thread', $thread),
        ];

        return $crumbs;
    }
}
