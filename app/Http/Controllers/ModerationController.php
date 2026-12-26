<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Acp\AcpWarningController;
use App\Models\AuditLog;
use App\Models\Board;
use App\Models\Poll;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Thread;
use App\Models\ThreadRating;
use App\Models\ThreadRead;
use App\Models\ThreadSubscription;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserWarning;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ModerationController extends Controller
{
    protected function authorizeModerator(?string $permission = null, ?Board $board = null): void
    {
        $user = Auth::user();
        if ($user === null) {
            abort(403, 'Nur Moderatoren und Administratoren dürfen diese Aktion ausführen.');
        }
        if ($permission !== null) {
            if (! $user->canPermission($permission, $board)) {
                abort(403, 'Fehlende Moderationsberechtigung ('.$permission.').');
            }

            return;
        }
        if (! $user->canModerate($board)) {
            abort(403, 'Nur Moderatoren und Administratoren dürfen diese Aktion ausführen.');
        }
    }

    public function togglePin(Thread $thread): RedirectResponse
    {
        $this->authorizeModerator('mod.pin', $thread->board);
        $thread->update(['is_pinned' => ! $thread->is_pinned]);
        AuditLog::record('moderation', $thread->is_pinned ? 'thread.pin' : 'thread.unpin', ($thread->is_pinned ? 'Thema angepinnt: ' : 'Thema entpinnt: ').$thread->title, $thread);

        return back()->with('status', $thread->is_pinned ? 'Thema wurde als Wichtig angepinnt.' : 'Thema wurde entpinnt.');
    }

    public function toggleClose(Thread $thread): RedirectResponse
    {
        $user = Auth::user();
        $isOwnAllowed = $user !== null && $thread->user_id === $user->id && $user->canPermission('thread.close_own', $thread->board);
        if (! $isOwnAllowed) {
            $this->authorizeModerator('mod.close', $thread->board);
        }
        $thread->update(['is_closed' => ! $thread->is_closed]);
        AuditLog::record('moderation', $thread->is_closed ? 'thread.close' : 'thread.open', ($thread->is_closed ? 'Thema geschlossen: ' : 'Thema geöffnet: ').$thread->title, $thread);

        return back()->with('status', $thread->is_closed ? 'Thema wurde geschlossen.' : 'Thema wurde wieder geöffnet.');
    }

    public function toggleAnnouncement(Thread $thread): RedirectResponse
    {
        $this->authorizeModerator('mod.pin', $thread->board);
        $thread->update(['is_announcement' => ! $thread->is_announcement]);
        AuditLog::record('moderation', 'thread.announcement', ($thread->is_announcement ? 'Als Ankündigung markiert: ' : 'Ankündigung entfernt: ').$thread->title, $thread);

        return back()->with('status', $thread->is_announcement ? 'Thema ist jetzt eine Ankündigung.' : 'Ankündigung entfernt.');
    }

    public function moveThread(Request $request, Thread $thread): RedirectResponse
    {
        $this->authorizeModerator('mod.move', $thread->board);

        $validated = $request->validate([
            'target_board_id' => ['required', 'integer', 'exists:boards,id'],
        ]);

        $targetBoard = Board::query()->findOrFail($validated['target_board_id']);
        if ($targetBoard->is_category || $targetBoard->external_url) {
            return back()->withErrors(['target_board_id' => 'Ziel-Forum ist ungültig.']);
        }
        if (! Auth::user()?->canPermission('mod.move', $targetBoard)) {
            abort(403, 'Keine Moderationsberechtigung zum Verschieben in das Zielforum.');
        }

        $oldBoard = $thread->board;

        DB::transaction(function () use ($thread, $oldBoard, $targetBoard): void {
            $authorIds = $thread->posts()->pluck('user_id');
            $thread->update(['board_id' => $targetBoard->id]);
            $oldBoard->recalculateStats();
            $targetBoard->recalculateStats();
            if ((bool) $oldBoard->count_user_posts !== (bool) $targetBoard->count_user_posts) {
                \App\Support\ForumCounterService::recalculateUsersByIds($authorIds);
            }
        });

        AuditLog::record('moderation', 'thread.move', 'Thema „'.$thread->title.'“ von „'.$oldBoard->title.'“ nach „'.$targetBoard->title.'“ verschoben.', $thread);

        return redirect()->route('forum.thread', $thread)->with('status', 'Thema wurde nach "'.$targetBoard->title.'" verschoben.');
    }

    public function deleteThread(Thread $thread): RedirectResponse
    {
        $user = Auth::user();
        $hasForeignReplies = $thread->posts()->where('user_id', '!=', $thread->user_id)->exists();
        $isOwnAllowed = $user !== null
            && $thread->user_id === $user->id
            && ! $hasForeignReplies
            && $user->canPermission('thread.delete_own', $thread->board);

        if (! $isOwnAllowed) {
            $this->authorizeModerator('mod.delete_posts', $thread->board);
        }

        $board = $thread->board;

        $deletedTitle = $thread->title;

        DB::transaction(function () use ($thread, $board): void {
            $authorIds = $thread->posts()->pluck('user_id')->unique();
            $thread->update(['deleted_by_user_id' => Auth::id()]);
            $thread->delete();
            $board->recalculateStats();

            foreach ($authorIds as $uid) {
                $u = User::find($uid);
                if ($u !== null) {
                    \App\Support\ForumCounterService::recalculateUserPostCount($u);
                }
            }
        });

        AuditLog::record('moderation', 'thread.delete', 'Thema „'.$deletedTitle.'“ aus „'.$board->title.'“ in den Papierkorb verschoben.', $board);

        return redirect()->route('forum.board', $board)->with('status', 'Thema wurde in den Papierkorb verschoben.');
    }

    public function bulkBoardAction(Request $request, Board $board): RedirectResponse
    {
        $this->authorizeModerator();

        $validated = $request->validate([
            'thread_ids' => ['required', 'array', 'min:1'],
            'thread_ids.*' => ['integer', 'exists:threads,id'],
            'action' => ['required', 'in:close,open,pin,unpin,move,delete'],
            'target_board_id' => ['nullable', 'integer', 'exists:boards,id'],
        ]);

        $threads = Thread::query()->where('board_id', $board->id)->whereIn('id', $validated['thread_ids'])->get();
        if ($threads->isEmpty()) {
            return back()->withErrors(['thread_ids' => 'Keine gültigen Themen ausgewählt.']);
        }

        $action = $validated['action'];

        DB::transaction(function () use ($threads, $action, $board, $validated): void {
            $affectedBoards = collect([$board]);
            $affectedUserIds = collect();

            foreach ($threads as $thread) {
                match ($action) {
                    'close' => $thread->update(['is_closed' => true]),
                    'open' => $thread->update(['is_closed' => false]),
                    'pin' => $thread->update(['is_pinned' => true]),
                    'unpin' => $thread->update(['is_pinned' => false]),
                    'move' => (function () use ($thread, $validated, &$affectedBoards, &$affectedUserIds): void {
                        $target = Board::find($validated['target_board_id'] ?? 0);
                        if ($target !== null && ! $target->is_category && ! $target->external_url) {
                            $affectedUserIds = $affectedUserIds->merge($thread->posts()->pluck('user_id'));
                            $thread->update(['board_id' => $target->id]);
                            $affectedBoards->push($target);
                        }
                    })(),
                    'delete' => (function () use ($thread, &$affectedUserIds): void {
                        $affectedUserIds = $affectedUserIds->merge($thread->posts()->pluck('user_id'));
                        $thread->delete();
                    })(),
                };
            }

            foreach ($affectedBoards->unique('id') as $b) {
                $b->recalculateStats();
            }

            \App\Support\ForumCounterService::recalculateUsersByIds($affectedUserIds);
        });

        AuditLog::record('moderation', 'board.bulk_'.$action, 'Massen-Moderation ('.$action.') für '.$threads->count().' Thema/Themen in „'.$board->title.'“.', $board);

        return back()->with('status', 'Massen-Moderation ('.$action.') für '.$threads->count().' Thema/Themen ausgeführt.');
    }

    public function mergeThread(Request $request, Thread $thread): RedirectResponse
    {
        $sourceBoard = $thread->board;
        $this->authorizeModerator('mod.merge', $sourceBoard);

        $validated = $request->validate([
            'target_thread_id' => ['required', 'integer', Rule::exists('threads', 'id')->whereNull('deleted_at')],
        ]);

        $target = Thread::query()->findOrFail($validated['target_thread_id']);
        if ($target->id === $thread->id) {
            return back()->withErrors(['target_thread_id' => 'Ein Thema kann nicht mit sich selbst zusammengeführt werden.']);
        }

        $targetBoard = $target->board;
        $this->authorizeModerator('mod.merge', $targetBoard);

        $sourcePoll = Poll::query()->where('thread_id', $thread->id)->first();
        $targetPoll = Poll::query()->where('thread_id', $target->id)->first();
        if ($sourcePoll !== null && $targetPoll !== null) {
            return back()->withErrors([
                'target_thread_id' => 'Beide Themen enthalten eine Umfrage. Bitte entferne zuerst eine der Umfragen, bevor du die Themen zusammenführst.',
            ]);
        }

        $sourceTitle = $thread->title;

        DB::transaction(function () use ($thread, $target, $sourceBoard, $targetBoard, $sourcePoll): void {
            // 1. Move ALL posts including soft-deleted ones without restoring them (prevents FK cascade data loss)
            Post::withTrashed()
                ->where('thread_id', $thread->id)
                ->update(['thread_id' => $target->id]);

            // 2. Move source poll (with all options & votes) when target has no poll
            if ($sourcePoll !== null) {
                $sourcePoll->update(['thread_id' => $target->id]);
            }

            // 3. Preserve thread subscriptions (avoid duplicate unique (user_id, thread_id))
            $existingSubUserIds = ThreadSubscription::query()
                ->where('thread_id', $target->id)
                ->pluck('user_id')
                ->all();
            ThreadSubscription::query()
                ->where('thread_id', $thread->id)
                ->when($existingSubUserIds !== [], fn ($q) => $q->whereNotIn('user_id', $existingSubUserIds))
                ->update(['thread_id' => $target->id]);
            ThreadSubscription::query()->where('thread_id', $thread->id)->delete();

            // 4. Preserve thread ratings (avoid duplicate unique (thread_id, user_id))
            $existingRatingUserIds = ThreadRating::query()
                ->where('thread_id', $target->id)
                ->pluck('user_id')
                ->all();
            ThreadRating::query()
                ->where('thread_id', $thread->id)
                ->when($existingRatingUserIds !== [], fn ($q) => $q->whereNotIn('user_id', $existingRatingUserIds))
                ->update(['thread_id' => $target->id]);
            ThreadRating::query()->where('thread_id', $thread->id)->delete();

            // 5. Preserve thread read markers (keep the latest read_at when both exist)
            $sourceReads = ThreadRead::query()->where('thread_id', $thread->id)->get();
            foreach ($sourceReads as $sRead) {
                $tRead = ThreadRead::query()
                    ->where('thread_id', $target->id)
                    ->where('user_id', $sRead->user_id)
                    ->first();
                if ($tRead === null) {
                    $sRead->update(['thread_id' => $target->id]);
                } else {
                    if ($sRead->read_at && ($tRead->read_at === null || $sRead->read_at->gt($tRead->read_at))) {
                        $tRead->update(['read_at' => $sRead->read_at]);
                    }
                    $sRead->delete();
                }
            }

            // 6. Safely remove now-empty source thread without losing any dependent records
            $thread->update(['last_post_id' => null]);
            $thread->forceDelete();

            $target->recalculateStats();
            $target->recalculateRating();
            $sourceBoard->recalculateStats();
            if ($targetBoard->id !== $sourceBoard->id) {
                $targetBoard->recalculateStats();
                if ((bool) $sourceBoard->count_user_posts !== (bool) $targetBoard->count_user_posts) {
                    \App\Support\ForumCounterService::recalculateUsersByIds($target->posts()->pluck('user_id'));
                }
            }
        });

        AuditLog::record('moderation', 'thread.merge', 'Thema „'.$sourceTitle.'“ mit „'.$target->title.'“ zusammengeführt.', $target);

        return redirect()->route('forum.thread', $target)->with('status', 'Themen wurden erfolgreich zusammengeführt.');
    }

    public function splitPost(Request $request, Post $post): RedirectResponse
    {
        $this->authorizeModerator();

        $sourceThread = $post->thread;
        if ($sourceThread->posts()->count() <= 1) {
            return back()->withErrors(['split' => 'Der einzige Beitrag eines Themas kann nicht abgetrennt werden.']);
        }

        $validated = $request->validate([
            'new_title' => ['required', 'string', 'min:2', 'max:180'],
        ]);

        $newThread = DB::transaction(function () use ($post, $sourceThread, $validated): Thread {
            $newThread = Thread::create([
                'board_id' => $sourceThread->board_id,
                'user_id' => $post->user_id,
                'title' => $validated['new_title'],
                'last_post_id' => $post->id,
                'last_post_at' => $post->created_at,
            ]);

            $post->update([
                'thread_id' => $newThread->id,
                'title' => $validated['new_title'],
            ]);

            $sourceThread->recalculateStats();
            $newThread->recalculateStats();
            $sourceThread->board->recalculateStats();

            return $newThread;
        });

        AuditLog::record('moderation', 'post.split', 'Beitrag #'.$post->id.' in neues Thema „'.$newThread->title.'“ abgetrennt.', $newThread);

        return redirect()->route('forum.thread', $newThread)->with('status', 'Beitrag wurde in das neue Thema "'.$newThread->title.'" abgetrennt.');
    }

    public function warnPost(Request $request, Post $post): RedirectResponse
    {
        $this->authorizeModerator();

        if (! Setting::featureEnabled('feature_warnings')) {
            abort(404);
        }

        $target = $post->user;
        if ($target === null || $target->is_admin) {
            return back()->withErrors(['warn' => 'Dieser Benutzer kann nicht verwarnt werden.']);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'points' => ['required', 'integer', 'min:1', 'max:10'],
            'expires_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        $days = (int) ($validated['expires_days'] ?? 30);

        $warning = UserWarning::create([
            'user_id' => $target->id,
            'issued_by_user_id' => Auth::id(),
            'post_id' => $post->id,
            'reason' => $validated['reason'],
            'points' => (int) $validated['points'],
            'expires_at' => $days > 0 ? now()->addDays($days) : null,
        ]);

        $autoBanned = AcpWarningController::applyThresholdConsequences($target);

        UserNotification::notifyUser(
            $target,
            'warning',
            'Du hast eine Verwarnung erhalten ('.$warning->points.' '.($warning->points === 1 ? 'Punkt' : 'Punkte').')',
            $warning->reason,
            $post->permalinkUrl(),
            Auth::user()
        );

        AuditLog::record(
            'moderation',
            'warning.issue',
            'Verwarnung ('.$warning->points.' Pkt.) an '.$target->name.' für Beitrag #'.$post->id.': '.$warning->reason.($autoBanned ? ' [Auto-Sperre ausgelöst]' : ''),
            $warning
        );

        $msg = 'Verwarnung an '.$target->name.' ('.$warning->points.' Punkte) wurde erteilt.';
        if ($autoBanned) {
            $msg .= ' Das Punkte-Limit wurde erreicht — das Konto wurde automatisch gesperrt.';
        }

        return back()->with('status', $msg)->withFragment('post-'.$post->id);
    }
}
