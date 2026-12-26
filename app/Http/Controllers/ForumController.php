<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Board;
use App\Models\CustomProfileField;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\Post;
use App\Models\PostBookmark;
use App\Models\PostReport;
use App\Models\PostRevision;
use App\Models\PostThank;
use App\Models\Setting;
use App\Models\ShoutboxMessage;
use App\Models\Style;
use App\Models\Thread;
use App\Models\ThreadRating;
use App\Models\ThreadRead;
use App\Models\ThreadSubscription;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserRelation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ForumController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $categories = Board::query()
            ->whereNull('parent_id')
            ->where('is_category', true)
            ->where('is_hidden', false)
            ->orderBy('sort_order')
            ->with([
                'groupPermissions',
                'children' => fn ($q) => $q->where('is_hidden', false)->orderBy('sort_order')->with([
                    'groupPermissions',
                    'children' => fn ($sq) => $sq->where('is_hidden', false)->orderBy('sort_order')->with('groupPermissions'),
                    'lastPost.user.group',
                    'lastPost.thread',
                ]),
            ])
            ->get()
            ->filter(fn (Board $cat): bool => $cat->userCan($user, 'can_view'))
            ->each(function (Board $cat) use ($user): void {
                $cat->setRelation(
                    'children',
                    $cat->children->filter(fn (Board $b): bool => $b->userCan($user, 'can_view'))->values()
                );
            })
            ->values();

        $unreadBoardIds = [];
        if ($user !== null) {
            $since = $user->last_visit_at ?? now()->subDays(7);
            $recentThreads = Thread::query()
                ->where('last_post_at', '>', $since)
                ->get(['id', 'board_id', 'last_post_at']);

            $reads = ThreadRead::query()
                ->where('user_id', $user->id)
                ->whereIn('thread_id', $recentThreads->pluck('id'))
                ->pluck('read_at', 'thread_id');

            foreach ($recentThreads as $t) {
                $readAt = $reads[$t->id] ?? null;
                if ($readAt === null || $t->last_post_at->gt($readAt)) {
                    $unreadBoardIds[$t->board_id] = true;
                }
            }
        }

        $onlineUsers = User::query()
            ->with('group')
            ->where('last_activity_at', '>=', now()->subMinutes(15))
            ->orderByDesc('last_activity_at')
            ->get();

        $todayBirthdays = User::query()
            ->whereNotNull('birthday')
            ->get()
            ->filter(fn (User $u): bool => $u->birthday !== null && $u->birthday->format('m-d') === now()->format('m-d'))
            ->values();

        $shoutboxEnabled = Setting::getValue('shoutbox_enabled', '1') === '1';
        $shoutboxMessages = $shoutboxEnabled
            ? ShoutboxMessage::query()->with('user.group')->latest('id')->limit(15)->get()->reverse()->values()
            : collect();

        $onlineCount = $onlineUsers->count();
        $recordCount = (int) Setting::getValue('online_record_count', 0);
        $recordAt = (string) Setting::getValue('online_record_at', '');
        if ($onlineCount > $recordCount) {
            $recordCount = $onlineCount;
            $recordAt = now()->format('d.m.Y H:i');
            Setting::setValue('online_record_count', (string) $recordCount, 'internal', 'Online-Rekord', 'integer');
            Setting::setValue('online_record_at', $recordAt, 'internal', 'Online-Rekord Datum', 'string');
        }

        $firstUser = User::query()->orderBy('created_at')->first();
        $boardDays = max(1, (int) ($firstUser?->created_at?->diffInDays(now()) ?? 1));
        $postsTotal = \App\Support\ForumCounterService::totalVisiblePosts();

        $stats = [
            'users' => User::count(),
            'threads' => Thread::count(),
            'posts' => $postsTotal,
            'posts_per_day' => number_format($postsTotal / $boardDays, 2, ',', '.'),
            'newest_user' => User::latest('id')->first(),
            'online_record_count' => $recordCount,
            'online_record_at' => $recordAt ?: now()->format('d.m.Y H:i'),
        ];

        $boardViewMode = (string) Setting::getValue('default_board_view_mode', 'modern');
        if (! in_array($boardViewMode, ['modern', 'classic'], true)) {
            $boardViewMode = 'modern';
        }

        return view('forum.index', compact(
            'categories',
            'stats',
            'onlineUsers',
            'unreadBoardIds',
            'todayBirthdays',
            'shoutboxEnabled',
            'shoutboxMessages',
            'boardViewMode'
        ));
    }

    public function goToPost(Post $post): RedirectResponse
    {
        return redirect()->to($post->permalinkUrl());
    }

    public function goToFirstUnread(Thread $thread): RedirectResponse
    {
        return redirect()->to($thread->firstUnreadUrl(Auth::user()));
    }

    public function goToLastPost(Thread $thread): RedirectResponse
    {
        return redirect()->to($thread->lastPostUrl());
    }

    public function markAllRead(): RedirectResponse
    {
        $user = Auth::user();
        if ($user !== null) {
            $user->update(['last_visit_at' => now()]);
        }

        return redirect()->route('forum.index')->with('status', 'Alle Foren wurden als gelesen markiert.');
    }

    public function category(Request $request, string $slug): View
    {
        $user = Auth::user();
        $canSeeHidden = $user !== null && ($user->is_admin || $user->canAccessAcp());

        $category = Board::query()
            ->where('is_category', true)
            ->where('slug', $slug)
            ->with(['groupPermissions', 'parent.groupPermissions'])
            ->firstOrFail();

        if ($category->is_hidden && ! $canSeeHidden) {
            abort(404);
        }

        if (! $category->userCan($user, 'can_view')) {
            abort(403, 'Du hast keine Berechtigung, diese Kategorie zu betreten.');
        }

        // Verify ancestor chain visibility so protected parent categories cannot be bypassed via direct URL
        $cursor = $category->parent;
        $seen = [$category->id => true];
        while ($cursor !== null && ! isset($seen[$cursor->id])) {
            $seen[$cursor->id] = true;
            if ($cursor->is_hidden && ! $canSeeHidden) {
                abort(404);
            }
            if (! $cursor->userCan($user, 'can_view')) {
                abort(403, 'Du hast keine Berechtigung, diese Kategorie zu betreten.');
            }
            $cursor = $cursor->parent;
        }

        $category->load([
            'children' => fn ($q) => $q->where('is_hidden', false)->orderBy('sort_order')->with([
                'groupPermissions',
                'children' => fn ($sq) => $sq->where('is_hidden', false)->orderBy('sort_order')->with('groupPermissions'),
                'lastPost.user.group',
                'lastPost.thread',
            ]),
        ]);

        // Filter visible direct child forums and visible subforums strictly by can_view
        $visibleChildren = $category->children
            ->filter(fn (Board $b): bool => $b->userCan($user, 'can_view'))
            ->each(function (Board $b) use ($user): void {
                $b->setRelation(
                    'children',
                    $b->children->filter(fn (Board $sub): bool => $sub->userCan($user, 'can_view'))->values()
                );
            })
            ->values();
        $category->setRelation('children', $visibleChildren);

        $accessibleBoardIds = $category->collectVisibleDescendantBoardIds($user);

        // Compute unread board IDs scoped to this category's accessible boards
        $unreadBoardIds = [];
        $unreadThreadIds = [];
        if ($user !== null && ! empty($accessibleBoardIds)) {
            $since = $user->last_visit_at ?? now()->subDays(7);
            $recentThreads = Thread::query()
                ->whereIn('board_id', $accessibleBoardIds)
                ->where('last_post_at', '>', $since)
                ->get(['id', 'board_id', 'last_post_at']);

            $reads = ThreadRead::query()
                ->where('user_id', $user->id)
                ->whereIn('thread_id', $recentThreads->pluck('id'))
                ->pluck('read_at', 'thread_id');

            foreach ($recentThreads as $t) {
                $readAt = $reads[$t->id] ?? null;
                if ($readAt === null || $t->last_post_at->gt($readAt)) {
                    $unreadBoardIds[$t->board_id] = true;
                    $unreadThreadIds[$t->id] = true;
                }
            }
        }

        // Optional "Aktive Themen dieser Kategorie" block — strictly filtered BEFORE sort & pagination
        $activeThreads = null;
        $threadIdsWithAttachments = [];
        if ($category->show_active_threads) {
            if (! empty($accessibleBoardIds)) {
                $perPage = max(5, (int) Setting::getValue('threads_per_page', 15));
                $activeThreads = Thread::query()
                    ->whereIn('board_id', $accessibleBoardIds)
                    ->with(['user.group', 'board', 'lastPost.user.group', 'poll'])
                    ->withExists('posts as has_attachments')
                    ->orderByDesc('last_post_at')
                    ->paginate($perPage)
                    ->withQueryString();

                foreach ($activeThreads as $t) {
                    if ($t->has_attachments) {
                        $threadIdsWithAttachments[$t->id] = true;
                    }
                }
            } else {
                $activeThreads = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15, 1, [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]);
            }
        }

        $boardViewMode = (string) Setting::getValue('default_board_view_mode', 'modern');
        if (! in_array($boardViewMode, ['modern', 'classic'], true)) {
            $boardViewMode = 'modern';
        }

        $breadcrumbs = $category->ancestorBreadcrumbs($user);
        $breadcrumbs[] = ['label' => $category->title];

        return view('forum.category', compact(
            'category',
            'breadcrumbs',
            'unreadBoardIds',
            'unreadThreadIds',
            'activeThreads',
            'threadIdsWithAttachments',
            'boardViewMode'
        ));
    }

    public function markCategoryRead(string $slug): RedirectResponse
    {
        $user = Auth::user();
        if ($user === null) {
            abort(403);
        }

        $canSeeHidden = $user->is_admin || $user->canAccessAcp();
        $category = Board::query()
            ->where('is_category', true)
            ->where('slug', $slug)
            ->with('groupPermissions')
            ->firstOrFail();

        if ($category->is_hidden && ! $canSeeHidden) {
            abort(404);
        }

        if (! $category->userCan($user, 'can_view')) {
            abort(403, 'Du hast keine Berechtigung, diese Kategorie als gelesen zu markieren.');
        }

        $accessibleBoardIds = $category->collectVisibleDescendantBoardIds($user);
        if (! empty($accessibleBoardIds)) {
            $since = $user->last_visit_at ?? now()->subDays(7);
            $threadIds = Thread::query()
                ->whereIn('board_id', $accessibleBoardIds)
                ->where('last_post_at', '>', $since)
                ->pluck('id');

            $now = now();
            foreach ($threadIds as $tid) {
                ThreadRead::updateOrCreate(
                    ['user_id' => $user->id, 'thread_id' => $tid],
                    ['read_at' => $now]
                );
            }
        }

        return redirect()
            ->route('forum.category', ['slug' => $category->resolvedSlug()])
            ->with('status', 'Alle Foren in „'.$category->title.'“ wurden als gelesen markiert.');
    }

    public function board(Request $request, Board $board): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $board->userCan($user, 'board.read_threads')) {
            abort(403, 'Du hast keine Berechtigung, Themen in diesem Forum zu lesen.');
        }

        if ($board->is_category) {
            return redirect()->route('forum.category', ['slug' => $board->resolvedSlug()]);
        }

        if ($board->external_url) {
            return redirect()->away($board->external_url);
        }

        $board->load([
            'parent',
            'children' => fn ($q) => $q->where('is_hidden', false)->orderBy('sort_order')->with(['groupPermissions', 'lastPost.user', 'lastPost.thread']),
        ]);

        $perPage = max(5, (int) Setting::getValue('threads_per_page', 20));
        $filter = (string) $request->query('filter', 'all');
        $allowedFilters = ['all', 'unread', 'unanswered', 'popular', 'polls'];
        if ($board->allow_best_answer) {
            $allowedFilters[] = 'solved';
            $allowedFilters[] = 'unsolved';
        }
        if (! in_array($filter, $allowedFilters, true)) {
            $filter = 'all';
        }
        $sort = (string) $request->query('sort', 'last_post');
        if (! in_array($sort, ['last_post', 'created', 'replies', 'views', 'rating'], true)) {
            $sort = 'last_post';
        }
        $q = trim((string) $request->query('q', ''));
        $hasActiveFilter = $filter !== 'all' || $q !== '';

        $totalBoardThreads = $board->threads()->count();
        $pinnedCount = $board->threads()
            ->where(fn ($query) => $query->where('is_announcement', true)->orWhere('is_pinned', true))
            ->count();

        $pinnedThreads = $hasActiveFilter
            ? collect()
            : $board->threads()
                ->where(function ($query): void {
                    $query->where('is_announcement', true)->orWhere('is_pinned', true);
                })
                ->with(['user.group', 'lastPost.user.group', 'poll'])
                ->withExists('posts as has_attachments')
                ->orderByDesc('is_announcement')
                ->orderByDesc('is_pinned')
                ->orderByDesc('last_post_at')
                ->get();

        $threadsQuery = $board->threads()
            ->with(['user.group', 'lastPost.user.group', 'poll']);

        if (! $hasActiveFilter) {
            $threadsQuery->where('is_announcement', false)->where('is_pinned', false);
        }

        if ($q !== '') {
            $threadsQuery->where(function ($sub) use ($q): void {
                $sub->where('title', 'like', '%'.$q.'%')
                    ->orWhereHas('posts', fn ($pq) => $pq->where('body', 'like', '%'.$q.'%'));
            });
        }

        if ($filter === 'unanswered') {
            $threadsQuery->where('replies_count', 0);
        } elseif ($filter === 'solved' && $board->allow_best_answer) {
            $threadsQuery->where('is_solved', true);
        } elseif ($filter === 'unsolved' && $board->allow_best_answer) {
            $threadsQuery->where('is_solved', false);
        } elseif ($filter === 'popular') {
            $threadsQuery->where(fn ($sub) => $sub->where('replies_count', '>=', 5)->orWhere('views_count', '>=', 50));
        } elseif ($filter === 'polls') {
            $threadsQuery->whereHas('poll');
        } elseif ($filter === 'unread' && $user !== null) {
            $readMap = ThreadRead::query()->where('user_id', $user->id)->pluck('read_at', 'thread_id');
            $candidateIds = $board->threads()->get(['id', 'last_post_at'])->filter(function ($t) use ($readMap, $user): bool {
                if ($t->last_post_at === null) {
                    return false;
                }
                $readAt = $readMap[$t->id] ?? null;

                return $readAt === null
                    ? ($user->last_visit_at === null || $t->last_post_at->gt($user->last_visit_at))
                    : $t->last_post_at->gt($readAt);
            })->pluck('id')->all();

            $threadsQuery->whereIn('id', $candidateIds ?: [0]);
        }

        match ($sort) {
            'created' => $threadsQuery->orderByDesc('created_at'),
            'replies' => $threadsQuery->orderByDesc('replies_count')->orderByDesc('last_post_at'),
            'views' => $threadsQuery->orderByDesc('views_count')->orderByDesc('last_post_at'),
            'rating' => $threadsQuery->orderByDesc('rating_avg')->orderByDesc('rating_count')->orderByDesc('last_post_at'),
            default => $threadsQuery->orderByDesc('last_post_at'),
        };

        $threads = $threadsQuery->paginate($perPage)->withQueryString();

        $allListedThreads = $pinnedThreads->concat($threads->items());

        $unreadThreadIds = [];
        if ($user !== null && $allListedThreads->isNotEmpty()) {
            $reads = ThreadRead::query()
                ->where('user_id', $user->id)
                ->whereIn('thread_id', $allListedThreads->pluck('id'))
                ->pluck('read_at', 'thread_id');

            foreach ($allListedThreads as $t) {
                $readAt = $reads[$t->id] ?? null;
                if ($t->last_post_at !== null) {
                    if ($readAt === null && ($user->last_visit_at === null || $t->last_post_at->gt($user->last_visit_at))) {
                        $unreadThreadIds[$t->id] = true;
                    } elseif ($readAt !== null && $t->last_post_at->gt($readAt)) {
                        $unreadThreadIds[$t->id] = true;
                    }
                }
            }
        }

        $threadIdsWithAttachments = $allListedThreads->isNotEmpty()
            ? Attachment::query()
                ->whereIn('post_id', Post::query()->whereIn('thread_id', $allListedThreads->pluck('id'))->select('id'))
                ->join('posts', 'attachments.post_id', '=', 'posts.id')
                ->pluck('posts.thread_id')
                ->flip()
                ->all()
            : [];

        $allBoards = $user?->canModerate()
            ? Board::query()->where('is_category', false)->whereNull('external_url')->orderBy('title')->get()
            : collect();

        return view('forum.board', compact(
            'board',
            'pinnedThreads',
            'threads',
            'unreadThreadIds',
            'threadIdsWithAttachments',
            'allBoards',
            'filter',
            'sort',
            'q',
            'totalBoardThreads',
            'pinnedCount'
        ));
    }

    public function createThread(Board $board): View
    {
        $user = Auth::user();
        if ($board->is_category || $board->is_closed || $board->external_url || ! $board->userCan($user, 'can_start_thread')) {
            abort(403, 'In diesem Forum können keine neuen Themen erstellt werden.');
        }

        $board->load('parent');

        return view('forum.thread-create', compact('board'));
    }

    public function storeThread(Request $request, Board $board): RedirectResponse
    {
        $user = Auth::user();
        if ($board->is_category || $board->is_closed || $board->external_url || ! $board->userCan($user, 'can_start_thread')) {
            abort(403, 'In diesem Forum können keine Themen erstellt werden.');
        }

        if ($user->isWarningMuted()) {
            return back()->withErrors(['body' => 'Du hast aktuell zu viele aktive Verwarnungspunkte und kannst vorübergehend keine neuen Themen erstellen.'])->withInput();
        }

        if ($floodError = $this->checkFloodControl($user)) {
            return back()->withErrors(['body' => $floodError])->withInput();
        }

        $maxKb = max(128, (int) Setting::getValue('max_attachment_kb', 4096));
        $allowedExts = (string) Setting::getValue('allowed_attachment_exts', 'jpg,jpeg,png,gif,webp,zip,pdf,txt');

        $prefixesEnabled = Setting::featureEnabled('feature_thread_prefixes');
        $allowedPrefixes = $prefixesEnabled ? $board->availablePrefixes() : [];

        $validated = $request->validate([
            'prefix' => array_filter([
                'nullable',
                'string',
                'max:40',
                $prefixesEnabled && $allowedPrefixes !== [] ? Rule::in($allowedPrefixes) : null,
            ]),
            'thread_type' => ['nullable', 'in:normal,pinned,announcement'],
            'title' => ['required', 'string', 'min:2', 'max:180'],
            'body' => ['required', 'string', 'min:2'],
            'show_signature' => ['nullable', 'boolean'],
            'parse_bbcode' => ['nullable', 'boolean'],
            'parse_smilies' => ['nullable', 'boolean'],
            'poll_question' => ['nullable', 'string', 'max:180'],
            'poll_options' => ['nullable', 'string', 'max:2000'],
            'poll_multiple' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'max:'.$maxKb, 'mimes:'.$allowedExts],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:'.$maxKb, 'mimes:'.$allowedExts],
        ]);

        $thread = DB::transaction(function () use ($board, $user, $validated, $request, $prefixesEnabled, $allowedPrefixes): Thread {
            $now = now();
            $threadType = $user->canPermission('mod.pin', $board) ? ($validated['thread_type'] ?? 'normal') : 'normal';
            $canUsePrefixes = $prefixesEnabled && $user->canPermission('thread.use_prefixes', $board);
            $prefixValue = ($canUsePrefixes && $allowedPrefixes !== [] && ! empty($validated['prefix']) && in_array($validated['prefix'], $allowedPrefixes, true))
                ? $validated['prefix']
                : null;

            $thread = Thread::create([
                'board_id' => $board->id,
                'user_id' => $user->id,
                'title' => $validated['title'],
                'prefix' => $prefixValue,
                'is_pinned' => $threadType === 'pinned',
                'is_announcement' => $threadType === 'announcement',
                'last_post_at' => $now,
            ]);

            $post = Post::create([
                'thread_id' => $thread->id,
                'user_id' => $user->id,
                'title' => $validated['title'],
                'body' => $validated['body'],
                'ip_address' => $request->ip(),
                'show_signature' => $request->has('show_signature') ? $request->boolean('show_signature') : true,
                'parse_bbcode' => $request->has('parse_bbcode') ? $request->boolean('parse_bbcode') : $board->allow_bbcode,
                'parse_smilies' => $request->has('parse_smilies') ? $request->boolean('parse_smilies') : $board->allow_smilies,
            ]);

            $this->storeUploadedAttachments($request, $post, $board, $user);

            $pollQuestion = trim((string) ($validated['poll_question'] ?? ''));
            $pollRawOptions = trim((string) ($validated['poll_options'] ?? ''));
            if (Setting::featureEnabled('feature_polls') && $user->canPermission('poll.create', $board) && $pollQuestion !== '' && $pollRawOptions !== '') {
                $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $pollRawOptions))));
                if (count($lines) >= 2) {
                    $poll = Poll::create([
                        'thread_id' => $thread->id,
                        'question' => $pollQuestion,
                        'is_multiple' => $request->boolean('poll_multiple'),
                    ]);
                    foreach (array_slice($lines, 0, 15) as $idx => $label) {
                        PollOption::create([
                            'poll_id' => $poll->id,
                            'label' => mb_substr($label, 0, 150),
                            'sort_order' => $idx + 1,
                        ]);
                    }
                }
            }

            $thread->update(['last_post_id' => $post->id]);

            $board->increment('threads_count');
            $board->increment('posts_count');
            $board->update(['last_post_id' => $post->id]);

            if ($board->count_user_posts) {
                $user->increment('posts_count');
            }

            return $thread;
        });

        if ($user->canPermission('post.mention_users', $board)) {
            UserNotification::notifyMentions(
                $validated['body'],
                $thread->title,
                route('forum.thread', $thread, false),
                $user
            );
        }

        (new \App\Awards\AwardService)->evaluateUser($user, true, 'core');

        return redirect()->route('forum.thread', $thread)->with('status', 'Neues Thema wurde erstellt.');
    }

    public function thread(Request $request, Thread $thread): View
    {
        $user = Auth::user();
        if (! $thread->board->userCan($user, 'board.read_threads')) {
            abort(403, 'Du hast keine Berechtigung, dieses Thema zu lesen.');
        }

        $thread->increment('views_count');
        $thread->load(['board.parent', 'user.group', 'poll.options', 'lastPost']);

        $firstUnreadUrl = $user !== null ? $thread->firstUnreadUrl($user) : null;

        if ($user !== null) {
            ThreadRead::query()->updateOrCreate(
                ['user_id' => $user->id, 'thread_id' => $thread->id],
                ['read_at' => now()]
            );
        }

        $perPage = max(5, (int) Setting::getValue('posts_per_page', 15));

        $posts = $thread->posts()
            ->with(['user.group', 'attachments', 'editedBy', 'thanks.user', 'revisions.editor'])
            ->paginate($perPage);

        $bookmarkedPostIds = ($user !== null && Schema::hasTable('post_bookmarks'))
            ? PostBookmark::query()
                ->where('user_id', $user->id)
                ->whereIn('post_id', $posts->pluck('id'))
                ->pluck('post_id')
                ->flip()
                ->all()
            : [];

        $postbitCustomFields = Schema::hasTable('custom_profile_fields')
            ? CustomProfileField::query()->where('is_active', true)->where('show_in_postbit', true)->orderBy('sort_order')->get()
            : collect();

        $postbitOptions = Setting::postbitOptions();

        $postAuthorAwards = collect();
        if ($postbitOptions['show_awards'] && \App\Awards\AwardService::isEnabled()) {
            $authorIds = $posts->pluck('user_id')->filter()->unique()->values()->all();
            if ($authorIds !== []) {
                $viewerIsTeam = $user !== null && ($user->is_admin || $user->canModerate());
                $viewerEarnedSecretIds = ($user !== null && ! $viewerIsTeam)
                    ? \App\Models\UserAward::query()
                        ->where('user_id', $user->id)
                        ->whereNull('revoked_at')
                        ->pluck('award_id')
                        ->all()
                    : [];

                $postAuthorAwards = \App\Models\UserAward::query()
                    ->select('user_awards.*')
                    ->join('awards', 'user_awards.award_id', '=', 'awards.id')
                    ->whereIn('user_awards.user_id', $authorIds)
                    ->whereNull('user_awards.revoked_at')
                    ->where('awards.status', 'active')
                    ->when(! $viewerIsTeam, function ($q) use ($user, $viewerEarnedSecretIds): void {
                        $q->where(function ($sub) use ($user, $viewerEarnedSecretIds): void {
                            $sub->where('awards.is_secret', false);
                            if ($user !== null) {
                                $sub->orWhere('user_awards.user_id', $user->id);
                                if ($viewerEarnedSecretIds !== []) {
                                    $sub->orWhereIn('awards.id', $viewerEarnedSecretIds);
                                }
                            }
                        });
                    })
                    ->with('award')
                    ->orderBy('awards.sort_order')
                    ->orderBy('user_awards.granted_at')
                    ->get()
                    ->groupBy('user_id')
                    ->map(fn ($items) => $items->take(6)->values());
            }
        }

        $isSubscribed = $user !== null && ThreadSubscription::query()
            ->where('user_id', $user->id)
            ->where('thread_id', $thread->id)
            ->exists();

        $userHasVoted = false;
        if ($user !== null && $thread->poll !== null) {
            $userHasVoted = PollVote::query()
                ->where('poll_id', $thread->poll->id)
                ->where('user_id', $user->id)
                ->exists();
        }

        $userRating = $user !== null
            ? ThreadRating::query()->where('thread_id', $thread->id)->where('user_id', $user->id)->value('rating')
            : null;

        $ignoredUserIds = $user !== null
            ? UserRelation::query()->where('user_id', $user->id)->where('type', 'ignore')->pluck('target_user_id')->all()
            : [];

        $prevThread = Thread::query()
            ->where('board_id', $thread->board_id)
            ->where('id', '<', $thread->id)
            ->orderByDesc('id')
            ->first();

        $nextThread = Thread::query()
            ->where('board_id', $thread->board_id)
            ->where('id', '>', $thread->id)
            ->orderBy('id')
            ->first();

        $allBoards = $user?->canModerate()
            ? Board::query()->where('is_category', false)->whereNull('external_url')->orderBy('title')->get()
            : collect();

        $mergeTargets = $user?->canModerate()
            ? Thread::query()->where('id', '!=', $thread->id)->orderByDesc('last_post_at')->limit(30)->get(['id', 'title'])
            : collect();

        $jumpBoards = Board::query()
            ->whereNull('parent_id')
            ->where('is_category', true)
            ->where('is_hidden', false)
            ->orderBy('sort_order')
            ->with(['children' => fn ($q) => $q->where('is_hidden', false)->whereNull('external_url')->orderBy('sort_order')->with('groupPermissions')])
            ->get()
            ->each(function (Board $cat) use ($user): void {
                $cat->setRelation('children', $cat->children->filter(fn (Board $b): bool => $b->userCan($user, 'can_view'))->values());
            });

        $pendingQuote = null;
        if (
            $user !== null
            && $request->filled('quote_post')
            && ((! $thread->is_closed && ! $thread->board->is_closed) || $user->canModerate())
            && $user->canPermission('can_reply')
            && $thread->board->userCan($user, 'can_reply')
        ) {
            $qp = $thread->posts()->with('user')->find($request->integer('quote_post'));
            if ($qp !== null) {
                $qpNumber = $thread->posts()->where('id', '<=', $qp->id)->count();
                $pendingQuote = [
                    'id' => $qp->id,
                    'number' => $qpNumber,
                    'author' => $qp->user?->name ?? 'Mitglied',
                    'body' => $qp->body,
                ];
            }
        }

        return view('forum.thread', compact(
            'thread',
            'posts',
            'isSubscribed',
            'userHasVoted',
            'userRating',
            'ignoredUserIds',
            'prevThread',
            'nextThread',
            'allBoards',
            'mergeTargets',
            'jumpBoards',
            'bookmarkedPostIds',
            'postbitCustomFields',
            'postbitOptions',
            'postAuthorAwards',
            'firstUnreadUrl',
            'pendingQuote'
        ));
    }

    public function printThread(Thread $thread): View
    {
        $thread->load(['board.parent', 'posts.user', 'posts.attachments']);

        return view('forum.thread-print', compact('thread'));
    }

    public function storePost(Request $request, Thread $thread): RedirectResponse
    {
        $user = Auth::user();
        if (($thread->is_closed || $thread->board->is_closed) && ! $user->canModerate()) {
            abort(403, 'Dieses Thema ist geschlossen.');
        }

        if (! $thread->board->userCan($user, 'can_reply')) {
            abort(403, 'Du hast keine Berechtigung zum Antworten in diesem Forum.');
        }

        if ($user->isWarningMuted()) {
            return back()->withErrors(['body' => 'Du hast aktuell zu viele aktive Verwarnungspunkte und kannst vorübergehend keine Antworten schreiben.'])->withInput();
        }

        if ($user->isWarningMuted()) {
            return back()->withErrors(['body' => 'Du hast aktuell zu viele aktive Verwarnungspunkte und kannst vorübergehend keine neuen Themen erstellen.'])->withInput();
        }

        if ($floodError = $this->checkFloodControl($user)) {
            return back()->withErrors(['body' => $floodError])->withInput();
        }

        $maxKb = max(128, (int) Setting::getValue('max_attachment_kb', 4096));
        $allowedExts = (string) Setting::getValue('allowed_attachment_exts', 'jpg,jpeg,png,gif,webp,zip,pdf,txt');

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'min:2'],
            'show_signature' => ['nullable', 'boolean'],
            'parse_bbcode' => ['nullable', 'boolean'],
            'parse_smilies' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'max:'.$maxKb, 'mimes:'.$allowedExts],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:'.$maxKb, 'mimes:'.$allowedExts],
        ]);

        $post = DB::transaction(function () use ($thread, $user, $validated, $request): Post {
            $post = Post::create([
                'thread_id' => $thread->id,
                'user_id' => $user->id,
                'title' => ($validated['title'] ?? null) ?: 'RE: '.$thread->title,
                'body' => $validated['body'],
                'ip_address' => $request->ip(),
                'show_signature' => $request->has('show_signature') ? $request->boolean('show_signature') : true,
                'parse_bbcode' => $request->has('parse_bbcode') ? $request->boolean('parse_bbcode') : $thread->board->allow_bbcode,
                'parse_smilies' => $request->has('parse_smilies') ? $request->boolean('parse_smilies') : $thread->board->allow_smilies,
            ]);

            $this->storeUploadedAttachments($request, $post, $thread->board, $user);

            $thread->increment('replies_count');
            $thread->update([
                'last_post_id' => $post->id,
                'last_post_at' => $post->created_at,
            ]);

            $thread->board->increment('posts_count');
            $thread->board->update(['last_post_id' => $post->id]);

            if ($thread->board->count_user_posts) {
                $user->increment('posts_count');
            }

            return $post;
        });

        $postUrl = $post->permalinkUrl();
        $mentionedIds = UserNotification::notifyMentions(
            $validated['body'],
            $thread->title,
            $postUrl,
            $user
        );

        $replyTargets = ThreadSubscription::query()
            ->where('thread_id', $thread->id)
            ->pluck('user_id')
            ->all();
        if ($thread->user_id) {
            $replyTargets[] = $thread->user_id;
        }
        $replyTargets = array_values(array_unique($replyTargets));
        foreach ($replyTargets as $targetUserId) {
            if ($targetUserId === $user->id || in_array($targetUserId, $mentionedIds, true)) {
                continue;
            }
            UserNotification::notifyUser(
                $targetUserId,
                'reply',
                $user->name.' hat auf dein Thema geantwortet',
                $thread->title,
                $postUrl,
                $user
            );
        }

        $awardService = new \App\Awards\AwardService;
        $awardService->evaluateUser($user, true, 'core');
        if ($thread->user && $thread->user_id !== $user->id) {
            $awardService->evaluateUser($thread->user, true, 'core');
        }

        return redirect()->to($postUrl)->with('status', 'Beitrag wurde gespeichert.');
    }

    public function editPost(Post $post): View
    {
        $user = Auth::user();
        $canEdit = $user->canModerate() || ($post->user_id === $user->id && $user->canPermission('can_edit_own_posts'));
        if (! $canEdit) {
            abort(403, 'Du darfst diesen Beitrag nicht bearbeiten.');
        }

        $post->load(['thread.board.parent', 'attachments']);
        $isFirstPost = $post->thread->posts()->value('id') === $post->id;

        return view('forum.post-edit', compact('post', 'isFirstPost'));
    }

    public function updatePost(Request $request, Post $post): RedirectResponse
    {
        $user = Auth::user();
        $canEdit = $user->canModerate() || ($post->user_id === $user->id && $user->canPermission('can_edit_own_posts'));
        if (! $canEdit) {
            abort(403, 'Du darfst diesen Beitrag nicht bearbeiten.');
        }

        $maxKb = max(128, (int) Setting::getValue('max_attachment_kb', 4096));
        $allowedExts = (string) Setting::getValue('allowed_attachment_exts', 'jpg,jpeg,png,gif,webp,zip,pdf,txt');

        $prefixesEnabled = Setting::featureEnabled('feature_thread_prefixes');
        $allowedPrefixes = $prefixesEnabled ? $post->thread->board->availablePrefixes() : [];
        if ($post->thread->prefix && ! in_array($post->thread->prefix, $allowedPrefixes, true)) {
            $allowedPrefixes[] = $post->thread->prefix;
        }

        $validated = $request->validate([
            'prefix' => array_filter([
                'nullable',
                'string',
                'max:40',
                $prefixesEnabled && $allowedPrefixes !== [] ? Rule::in($allowedPrefixes) : null,
            ]),
            'thread_type' => ['nullable', 'in:normal,pinned,announcement'],
            'title' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'min:2'],
            'edit_reason' => ['nullable', 'string', 'max:180'],
            'show_signature' => ['nullable', 'boolean'],
            'parse_bbcode' => ['nullable', 'boolean'],
            'parse_smilies' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:'.$maxKb, 'mimes:'.$allowedExts],
        ]);

        if ($post->body !== $validated['body'] && Schema::hasTable('post_revisions')) {
            PostRevision::create([
                'post_id' => $post->id,
                'editor_user_id' => $user->id,
                'old_body' => $post->body,
                'edit_reason' => ($validated['edit_reason'] ?? null) ?: null,
            ]);
        }

        $post->update([
            'title' => ($validated['title'] ?? null) ?: $post->title,
            'body' => $validated['body'],
            'edited_at' => now(),
            'edited_by_user_id' => $user->id,
            'edit_reason' => ($validated['edit_reason'] ?? null) ?: null,
            'show_signature' => $request->boolean('show_signature'),
            'parse_bbcode' => $request->boolean('parse_bbcode'),
            'parse_smilies' => $request->boolean('parse_smilies'),
        ]);

        $this->storeUploadedAttachments($request, $post, $post->thread->board, $user);

        $firstPostId = $post->thread->posts()->value('id');
        if ($firstPostId === $post->id) {
            $threadUpdates = [];
            if (! empty($validated['title'])) {
                $threadUpdates['title'] = $validated['title'];
            }
            if ($prefixesEnabled && $request->exists('prefix')) {
                $submittedPrefix = ($validated['prefix'] ?? null) ?: null;
                $threadUpdates['prefix'] = ($submittedPrefix !== null && in_array($submittedPrefix, $allowedPrefixes, true))
                    ? $submittedPrefix
                    : null;
            }
            if ($user->canModerate() && $request->filled('thread_type')) {
                $threadUpdates['is_pinned'] = $validated['thread_type'] === 'pinned';
                $threadUpdates['is_announcement'] = $validated['thread_type'] === 'announcement';
            }
            if ($threadUpdates !== []) {
                $post->thread->update($threadUpdates);
            }
        }

        return redirect()->to($post->permalinkUrl())->with('status', 'Beitrag wurde aktualisiert.');
    }

    public function deletePost(Post $post): RedirectResponse
    {
        $user = Auth::user();
        $canDelete = $user->canModerate() || ($post->user_id === $user->id && $user->canPermission('can_delete_own_posts'));
        if (! $canDelete) {
            abort(403, 'Du darfst diesen Beitrag nicht löschen.');
        }

        $thread = $post->thread;
        $board = $thread->board;
        $postCount = $thread->posts()->count();

        DB::transaction(function () use ($post, $thread, $board, $postCount, $user): void {
            if ($postCount <= 1) {
                $thread->update(['deleted_by_user_id' => $user->id]);
                $thread->delete();
            } else {
                if ((int) $thread->best_answer_post_id === (int) $post->id) {
                    $thread->update([
                        'best_answer_post_id' => null,
                        'is_solved' => false,
                    ]);
                }
                $post->update(['deleted_by_user_id' => $user->id]);
                $post->delete();
                $thread->recalculateStats();
            }

            $board->recalculateStats();
            if ($post->user) {
                \App\Support\ForumCounterService::recalculateUserPostCount($post->user);
            }
        });

        if ($postCount <= 1) {
            return redirect()->route('forum.board', $board)->with('status', 'Thema wurde in den Papierkorb verschoben.');
        }

        return redirect()->route('forum.thread', $thread)->with('status', 'Beitrag wurde in den Papierkorb verschoben.');
    }

    /**
     * View edit history of a post with strict server-side visibility & board permission checks.
     */
    public function postRevisions(Post $post): View
    {
        $user = Auth::user();
        $post->load(['thread.board', 'user', 'revisions.editor']);
        $board = $post->thread?->board;

        if (! $board || ! $board->userCan($user, 'can_view')) {
            abort(403, 'Keine Berechtigung für dieses Forum.');
        }

        $visibility = (string) Setting::getValue('post_history_visibility', 'author_and_moderators');
        $isMod = $user !== null && ($user->canModerate() || $board->userCan($user, 'can_moderate'));
        $isAuthor = $user !== null && (int) $post->user_id === (int) $user->id;

        $allowed = match ($visibility) {
            'moderators' => $isMod,
            'members' => $user !== null,
            default => $isMod || $isAuthor,
        };

        if (! $allowed || ($post->trashed() && ! $isMod)) {
            abort(403, 'Keine Berechtigung zur Einsicht der Bearbeitungshistorie.');
        }

        return view('forum.post-revisions', [
            'post' => $post,
            'thread' => $post->thread,
            'board' => $board,
            'revisions' => $post->revisions,
        ]);
    }

    /**
     * Mark a post as the thread's single best answer (solved).
     */
    public function markBestAnswer(Thread $thread, Post $post): RedirectResponse
    {
        $user = Auth::user();
        $board = $thread->board;

        if (! $board || ! $board->allow_best_answer) {
            abort(403, 'In diesem Forum ist die Funktion „Beste Antwort“ nicht aktiviert.');
        }

        if ((int) $post->thread_id !== (int) $thread->id || $post->trashed()) {
            abort(404, 'Beitrag gehört nicht zu diesem Thema.');
        }

        $canMark = $user !== null && (
            (int) $thread->user_id === (int) $user->id
            || $user->canModerate()
            || $board->userCan($user, 'can_moderate')
        );

        if (! $canMark) {
            abort(403, 'Du darfst in diesem Thema keine beste Antwort markieren.');
        }

        $thread->update([
            'best_answer_post_id' => $post->id,
            'is_solved' => true,
        ]);

        // One-time deduplicated notification to answer author (never self-notify)
        if ($post->user_id && (int) $post->user_id !== (int) $user->id) {
            $postLink = $post->permalinkUrl();
            $alreadyNotified = \App\Models\UserNotification::query()
                ->where('user_id', $post->user_id)
                ->where('type', 'best_answer')
                ->where('url', $postLink)
                ->exists();

            if (! $alreadyNotified) {
                \App\Models\UserNotification::notifyUser(
                    $post->user_id,
                    'best_answer',
                    'Beste Antwort',
                    'Dein Beitrag in „'.$thread->title.'“ wurde als beste Antwort markiert.',
                    $postLink,
                    $user->id
                );
            }
        }

        return redirect()->to($post->permalinkUrl())->with('status', 'Beitrag wurde als beste Antwort markiert.');
    }

    /**
     * Clear the best answer / solved status of a thread.
     */
    public function clearBestAnswer(Thread $thread): RedirectResponse
    {
        $user = Auth::user();
        $board = $thread->board;

        if (! $board || ! $board->allow_best_answer) {
            abort(403, 'In diesem Forum ist die Funktion „Beste Antwort“ nicht aktiviert.');
        }

        $canClear = $user !== null && (
            (int) $thread->user_id === (int) $user->id
            || $user->canModerate()
            || $board->userCan($user, 'can_moderate')
        );

        if (! $canClear) {
            abort(403, 'Du darfst die Markierung in diesem Thema nicht entfernen.');
        }

        $thread->update([
            'best_answer_post_id' => null,
            'is_solved' => false,
        ]);

        return redirect()->route('forum.thread', $thread)->with('status', 'Markierung „Beste Antwort“ wurde entfernt.');
    }

    public function votePoll(Request $request, Poll $poll): RedirectResponse
    {
        if (! Setting::featureEnabled('feature_polls')) {
            abort(404);
        }

        $user = Auth::user();
        if (! $user->canPermission('can_vote_polls') || $poll->isClosed()) {
            abort(403, 'Du kannst bei dieser Umfrage nicht abstimmen.');
        }

        $alreadyVoted = PollVote::query()->where('poll_id', $poll->id)->where('user_id', $user->id)->exists();
        if ($alreadyVoted) {
            return back()->with('status', 'Du hast bei dieser Umfrage bereits abgestimmt.');
        }

        $optionIds = $poll->is_multiple
            ? (array) $request->input('options', [])
            : array_filter([$request->input('option')]);

        $validIds = $poll->options()->whereIn('id', $optionIds)->pluck('id');
        if ($validIds->isEmpty()) {
            return back()->withErrors(['poll' => 'Bitte wähle mindestens eine Antwortmöglichkeit aus.']);
        }

        DB::transaction(function () use ($poll, $user, $validIds): void {
            foreach ($validIds as $optionId) {
                PollVote::create([
                    'poll_id' => $poll->id,
                    'poll_option_id' => $optionId,
                    'user_id' => $user->id,
                ]);
                PollOption::query()->whereKey($optionId)->increment('votes_count');
            }
        });

        return back()->with('status', 'Deine Stimme wurde gezählt.');
    }

    public function toggleSubscription(Thread $thread): RedirectResponse
    {
        $user = Auth::user();
        $existing = ThreadSubscription::query()
            ->where('user_id', $user->id)
            ->where('thread_id', $thread->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return back()->with('status', 'Thema wurde aus den Favoriten entfernt.');
        }

        ThreadSubscription::create([
            'user_id' => $user->id,
            'thread_id' => $thread->id,
        ]);

        return back()->with('status', 'Thema wurde zu deinen Favoriten hinzugefügt.');
    }

    public function reportPost(Request $request, Post $post): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        PostReport::create([
            'post_id' => $post->id,
            'user_id' => Auth::id(),
            'reason' => $validated['reason'],
            'status' => 'open',
        ]);

        return back()->with('status', 'Der Beitrag wurde den Moderatoren gemeldet.');
    }

    public function downloadAttachment(Attachment $attachment): StreamedResponse
    {
        $board = $attachment->post?->thread?->board;
        if ($board !== null && ! $board->userCan(Auth::user(), 'can_view')) {
            abort(403, 'Du hast keine Berechtigung, diesen Dateianhang herunterzuladen.');
        }

        if (! Storage::disk('public')->exists($attachment->stored_path)) {
            abort(404, 'Dateianhang nicht gefunden.');
        }

        $attachment->increment('downloads_count');

        return Storage::disk('public')->download($attachment->stored_path, $attachment->original_name);
    }

    public function previewAttachment(Attachment $attachment): StreamedResponse
    {
        $board = $attachment->post?->thread?->board;
        if ($board !== null && ! $board->userCan(Auth::user(), 'can_view')) {
            abort(403, 'Du hast keine Berechtigung, diese Bildvorschau anzusehen.');
        }

        if (! $attachment->isImage() || ! Storage::disk('public')->exists($attachment->stored_path)) {
            abort(404, 'Bildvorschau nicht gefunden.');
        }

        return Storage::disk('public')->response($attachment->stored_path);
    }

    public function showAvatar(string $filename): StreamedResponse
    {
        $safe = basename($filename);
        if ($safe !== $filename || ! preg_match('/^[A-Za-z0-9._-]+\.(jpg|jpeg|png|gif|webp)$/i', $safe)) {
            abort(404);
        }

        $path = 'avatars/'.$safe;
        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path, $safe, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function showLogo(string $filename): StreamedResponse
    {
        $safe = basename($filename);
        if ($safe !== $filename || ! preg_match('/^[A-Za-z0-9._-]+\.(jpg|jpeg|png|gif|webp|svg)$/i', $safe)) {
            abort(404);
        }

        $path = 'logos/'.$safe;
        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path, $safe, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    public function destroyAttachment(Attachment $attachment): RedirectResponse
    {
        $user = Auth::user();
        $post = $attachment->post;
        $canEdit = $user->canModerate() || ($post->user_id === $user->id && $user->canPermission('can_edit_own_posts'));
        if (! $canEdit) {
            abort(403, 'Du darfst diesen Dateianhang nicht löschen.');
        }

        if (Storage::disk('public')->exists($attachment->stored_path)) {
            Storage::disk('public')->delete($attachment->stored_path);
        }

        $attachment->delete();

        return back()->with('status', 'Dateianhang wurde entfernt.');
    }

    protected function storeUploadedAttachments(Request $request, Post $post, Board $board, User $user): void
    {
        if (! $board->allow_attachments || ! $user->canPermission('can_upload_attachments')) {
            return;
        }

        $files = [];
        if ($request->hasFile('attachments')) {
            $files = array_merge($files, (array) $request->file('attachments'));
        }
        if ($request->hasFile('attachment')) {
            $files[] = $request->file('attachment');
        }

        foreach ($files as $file) {
            if ($file === null || ! $file->isValid()) {
                continue;
            }
            $path = $file->store('attachments', 'public');
            Attachment::create([
                'post_id' => $post->id,
                'user_id' => $user->id,
                'original_name' => $file->getClientOriginalName(),
                'stored_path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'size_bytes' => $file->getSize() ?: 0,
            ]);
        }
    }

    public function toggleThanks(Post $post): RedirectResponse
    {
        if (! Setting::featureEnabled('feature_thanks')) {
            abort(404);
        }

        $user = Auth::user();
        if ($post->user_id === $user->id) {
            return back()->with('status', 'Du kannst dich nicht bei deinem eigenen Beitrag bedanken.');
        }

        $existing = PostThank::query()
            ->where('post_id', $post->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return back()->with('status', 'Danksagung wurde zurückgenommen.')->withFragment('post-'.$post->id);
        }

        PostThank::create([
            'post_id' => $post->id,
            'user_id' => $user->id,
        ]);

        if ($post->user_id) {
            UserNotification::notifyUser(
                $post->user_id,
                'thanks',
                $user->name.' hat sich für deinen Beitrag bedankt',
                $post->thread?->title,
                $post->permalinkUrl(),
                $user
            );
        }

        $awardService = new \App\Awards\AwardService;
        $awardService->evaluateUser($user, true, 'thanks');
        if ($post->user && $post->user_id !== $user->id) {
            $awardService->evaluateUser($post->user, true, 'thanks');
        }

        return back()->with('status', 'Du hast dich für diesen Beitrag bedankt.')->withFragment('post-'.$post->id);
    }

    public function rateThread(Request $request, Thread $thread): RedirectResponse
    {
        if (! Setting::featureEnabled('feature_thread_ratings')) {
            abort(404);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        ThreadRating::query()->updateOrCreate(
            ['thread_id' => $thread->id, 'user_id' => Auth::id()],
            ['rating' => (int) $validated['rating']]
        );

        $thread->recalculateRating();

        return back()->with('status', 'Deine Bewertung ('.$validated['rating'].' von 10) wurde gespeichert.');
    }

    protected function checkFloodControl(User $user): ?string
    {
        if ($user->canModerate()) {
            return null;
        }

        $seconds = (int) Setting::getValue('flood_control_seconds', 15);
        if ($seconds <= 0) {
            return null;
        }

        $lastPost = Post::query()->where('user_id', $user->id)->latest('created_at')->first();
        if ($lastPost !== null && $lastPost->created_at->gt(now()->subSeconds($seconds))) {
            $wait = max(1, $seconds - (int) $lastPost->created_at->diffInSeconds(now()));

            return 'Flood-Control aktiv: Bitte warte noch '.$wait.' Sekunde(n) bis zum nächsten Beitrag.';
        }

        return null;
    }

    public function switchStyle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'style_id' => ['required', 'integer', 'exists:styles,id'],
        ]);

        $style = Style::query()->where('is_active', true)->findOrFail($validated['style_id']);
        session(['obb_style_id' => $style->id]);

        if (Auth::check()) {
            Auth::user()->update(['style_id' => $style->id]);
        }

        return back()->with('status', 'Style gewechselt zu: '.$style->name);
    }

    public function toggleBookmark(Request $request, Post $post): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $existing = PostBookmark::query()
            ->where('user_id', $user->id)
            ->where('post_id', $post->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            if ($request->expectsJson()) {
                return response()->json(['bookmarked' => false]);
            }

            return back()->with('status', 'Lesezeichen entfernt.');
        }

        PostBookmark::create([
            'user_id' => $user->id,
            'post_id' => $post->id,
            'note' => trim((string) $request->input('note', '')) ?: null,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['bookmarked' => true]);
        }

        return back()->with('status', 'Beitrag zu deinen Lesezeichen hinzugefügt.');
    }

    public function bookmarks(): View
    {
        $bookmarks = PostBookmark::query()
            ->where('user_id', Auth::id())
            ->with(['post.user.group', 'post.thread.board'])
            ->latest('id')
            ->paginate(20);

        return view('forum.bookmarks', compact('bookmarks'));
    }

    public function uploadInlineImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
        ]);

        $path = $request->file('image')->store('inline-images', 'public');
        $url = route('uploads.inline-image.show', ['filename' => basename($path)], false);

        return response()->json([
            'url' => $url,
            'bbcode' => '[img]'.$url.'[/img]',
        ]);
    }

    public function showInlineImage(string $filename)
    {
        if (! preg_match('/^[a-zA-Z0-9._-]+$/', $filename)) {
            abort(404);
        }

        $path = 'inline-images/'.$filename;
        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path);
    }
}
