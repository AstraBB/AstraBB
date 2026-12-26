<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AcpTrashController extends Controller
{
    public function index(): View
    {
        $trashedThreads = Thread::onlyTrashed()
            ->with(['board', 'user', 'deletedBy'])
            ->latest('deleted_at')
            ->limit(50)
            ->get();

        $trashedPosts = Post::onlyTrashed()
            ->with(['thread.board', 'user', 'deletedBy'])
            ->latest('deleted_at')
            ->limit(50)
            ->get();

        return view('acp.trash', compact('trashedThreads', 'trashedPosts'));
    }

    public function restoreThread(int $threadId): RedirectResponse
    {
        $thread = Thread::onlyTrashed()->findOrFail($threadId);

        DB::transaction(function () use ($thread): void {
            $thread->restore();
            $thread->update(['deleted_by_user_id' => null]);
            $thread->recalculateStats();
            $thread->board?->recalculateStats();
            \App\Support\ForumCounterService::recalculateUsersByIds($thread->posts()->pluck('user_id'));
        });

        AuditLog::record('moderation', 'thread.restore', 'Thema „'.$thread->title.'“ aus dem Papierkorb wiederhergestellt.', $thread);

        return back()->with('status', 'Thema wurde wiederhergestellt.');
    }

    public function forceDeleteThread(int $threadId): RedirectResponse
    {
        $thread = Thread::onlyTrashed()->findOrFail($threadId);
        $title = $thread->title;

        DB::transaction(function () use ($thread): void {
            $authorIds = $thread->posts()->withTrashed()->pluck('user_id');
            $board = $thread->board;
            $thread->posts()->withTrashed()->forceDelete();
            $thread->forceDelete();
            $board?->recalculateStats();
            \App\Support\ForumCounterService::recalculateUsersByIds($authorIds);
        });

        AuditLog::record('moderation', 'thread.force_delete', 'Thema „'.$title.'“ endgültig gelöscht.');

        return back()->with('status', 'Thema wurde endgültig entfernt.');
    }

    public function restorePost(int $postId): RedirectResponse
    {
        $post = Post::onlyTrashed()->findOrFail($postId);

        DB::transaction(function () use ($post): void {
            $post->restore();
            $post->update(['deleted_by_user_id' => null]);
            $post->thread?->recalculateStats();
            $post->thread?->board?->recalculateStats();
            if ($post->user) {
                \App\Support\ForumCounterService::recalculateUserPostCount($post->user);
            }
        });

        AuditLog::record('moderation', 'post.restore', 'Beitrag #'.$post->id.' aus dem Papierkorb wiederhergestellt.', $post);

        return back()->with('status', 'Beitrag wurde wiederhergestellt.');
    }

    public function forceDeletePost(int $postId): RedirectResponse
    {
        $post = Post::onlyTrashed()->findOrFail($postId);
        DB::transaction(function () use ($post): void {
            $userId = $post->user_id;
            $thread = $post->thread;
            $board = $thread?->board;
            $post->forceDelete();
            $thread?->recalculateStats();
            $board?->recalculateStats();
            \App\Support\ForumCounterService::recalculateUsersByIds([$userId]);
        });

        AuditLog::record('moderation', 'post.force_delete', 'Beitrag #'.$postId.' endgültig gelöscht.');

        return back()->with('status', 'Beitrag wurde endgültig entfernt.');
    }
}
