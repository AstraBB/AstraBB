<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\CustomPage;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Thread;
use App\Models\ThreadRead;
use App\Support\FaqManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $boards = Board::query()
            ->where('is_category', false)
            ->whereNull('external_url')
            ->where('is_hidden', false)
            ->with('groupPermissions')
            ->orderBy('title')
            ->get()
            ->filter(fn (Board $b): bool => $b->userCan($user, 'can_view'))
            ->values();

        $visibleBoardIds = $boards->pluck('id');

        $q = $request->string('q')->trim()->toString();
        $author = $request->string('author')->trim()->toString();
        $boardId = $request->integer('board_id');
        $timeframe = (string) $request->query('timeframe', '');
        $titleOnly = $request->boolean('title_only');
        $minReplies = max(0, $request->integer('min_replies'));
        $onlyPolls = $request->boolean('only_polls');
        $sort = (string) $request->query('sort', 'newest');
        if (! in_array($sort, ['newest', 'oldest', 'replies', 'views'], true)) {
            $sort = 'newest';
        }

        $hasCriteria = $q !== '' || $author !== '' || $boardId > 0 || $timeframe !== '' || $minReplies > 0 || $onlyPolls;
        $results = null;
        $searchMode = $titleOnly ? 'threads' : 'posts';

        if ($hasCriteria) {
            $cutoff = match ($timeframe) {
                '24h' => now()->subDay(),
                '7d' => now()->subDays(7),
                '30d' => now()->subDays(30),
                '365d' => now()->subYear(),
                default => null,
            };

            if ($titleOnly) {
                // Title mode: query strictly at thread level BEFORE counting and pagination (1 row per visible thread)
                $query = Thread::query()
                    ->with(['user.group', 'board', 'poll', 'firstPost', 'lastPost.user.group'])
                    ->whereIn('threads.board_id', $visibleBoardIds);

                if ($boardId > 0) {
                    $query->where('threads.board_id', $boardId);
                }
                if ($minReplies > 0) {
                    $query->where('threads.replies_count', '>=', $minReplies);
                }
                if ($onlyPolls) {
                    $query->whereHas('poll');
                }
                if ($q !== '') {
                    $query->where('threads.title', 'like', '%'.$q.'%');
                }
                if ($author !== '') {
                    $query->whereHas('user', fn ($uq) => $uq->where('name', 'like', '%'.$author.'%'));
                }
                if ($cutoff !== null) {
                    $query->where('threads.created_at', '>=', $cutoff);
                }

                match ($sort) {
                    'oldest' => $query->orderBy('threads.created_at')->orderBy('threads.id'),
                    'replies' => $query->orderByDesc('threads.replies_count')->orderByDesc('threads.last_post_at'),
                    'views' => $query->orderByDesc('threads.views_count')->orderByDesc('threads.last_post_at'),
                    default => $query->orderByDesc('threads.created_at')->orderByDesc('threads.id'),
                };

                $results = $query->paginate(20)->withQueryString();
            } else {
                // Fulltext mode: genuine post-body matches stay per post; pure thread-title matches appear once (opening post only)
                $query = Post::query()
                    ->with(['user.group', 'thread.board', 'thread.poll', 'thread.user.group', 'thread.lastPost.user.group'])
                    ->whereHas('thread', function ($tq) use ($visibleBoardIds, $boardId, $minReplies, $onlyPolls): void {
                        $tq->whereIn('board_id', $visibleBoardIds);
                        if ($boardId > 0) {
                            $tq->where('board_id', $boardId);
                        }
                        if ($minReplies > 0) {
                            $tq->where('replies_count', '>=', $minReplies);
                        }
                        if ($onlyPolls) {
                            $tq->whereHas('poll');
                        }
                    });

                if ($q !== '') {
                    $query->where(function ($sub) use ($q): void {
                        $sub->where('posts.body', 'like', '%'.$q.'%')
                            ->orWhere(function ($customTitleHit) use ($q): void {
                                $customTitleHit->where('posts.title', 'like', '%'.$q.'%')
                                    ->where('posts.title', 'not like', 'RE: %')
                                    ->whereRaw('posts.id = (SELECT MIN(p2.id) FROM posts AS p2 WHERE p2.thread_id = posts.thread_id AND p2.deleted_at IS NULL)');
                            })
                            ->orWhere(function ($titleHit) use ($q): void {
                                $titleHit->whereHas('thread', fn ($tq) => $tq->where('title', 'like', '%'.$q.'%'))
                                    ->whereRaw('posts.id = (SELECT MIN(p2.id) FROM posts AS p2 WHERE p2.thread_id = posts.thread_id AND p2.deleted_at IS NULL)');
                            });
                    });
                }

                if ($author !== '') {
                    $query->whereHas('user', fn ($uq) => $uq->where('name', 'like', '%'.$author.'%'));
                }

                if ($cutoff !== null) {
                    $query->where('posts.created_at', '>=', $cutoff);
                }

                match ($sort) {
                    'oldest' => $query->oldest('posts.created_at')->orderBy('posts.id'),
                    'replies' => $query->join('threads as st', 'posts.thread_id', '=', 'st.id')->orderByDesc('st.replies_count')->orderByDesc('posts.created_at')->select('posts.*'),
                    'views' => $query->join('threads as st', 'posts.thread_id', '=', 'st.id')->orderByDesc('st.views_count')->orderByDesc('posts.created_at')->select('posts.*'),
                    default => $query->latest('posts.created_at')->orderByDesc('posts.id'),
                };

                $results = $query->paginate(20)->withQueryString();
            }
        }

        // Public/visible CMS page & FAQ matches (strictly respecting publication & visibility permissions)
        $cmsPageResults = collect();
        $faqResults = collect();
        if ($q !== '' && $author === '' && $boardId === 0 && ! $onlyPolls) {
            $faqModuleActive = FaqManager::isEnabled() && ! FaqManager::hasPendingLegacyImport();
            $cmsPageResults = CustomPage::query()
                ->where('status', CustomPage::STATUS_PUBLISHED)
                ->when($faqModuleActive, fn ($sub) => $sub->where('slug', '!=', 'faq'))
                ->where(function ($sub) use ($q): void {
                    $sub->where('title', 'like', '%'.$q.'%')
                        ->orWhere('subtitle', 'like', '%'.$q.'%')
                        ->orWhere('content', 'like', '%'.$q.'%');
                })
                ->orderBy('title')
                ->limit(10)
                ->get()
                ->filter(fn (CustomPage $p): bool => $p->isVisibleFor($user))
                ->values();

            if ($faqModuleActive) {
                $faqResults = FaqManager::visibleTreeFor($user, null, $q)
                    ->flatMap(fn (array $entry) => $entry['items']->map(fn ($item) => [
                        'item' => $item,
                        'category' => $entry['category'],
                    ]))
                    ->take(10)
                    ->values();
            }
        }

        return view('search.index', compact(
            'boards',
            'q',
            'author',
            'boardId',
            'timeframe',
            'titleOnly',
            'minReplies',
            'onlyPolls',
            'sort',
            'searchMode',
            'results',
            'cmsPageResults',
            'faqResults'
        ));
    }

    public function newPosts(Request $request): View
    {
        $user = Auth::user();
        $hasLastVisit = $user !== null && $user->last_visit_at !== null;
        $requestedHours = $request->query('hours');

        if ($requestedHours !== null && (int) $requestedHours > 0) {
            $hours = min(720, (int) $requestedHours);
            $mode = $hours === 24 ? '24h' : '7d';
            $since = now()->subHours($hours);
        } elseif ($hasLastVisit && $request->query('mode') === 'since_visit') {
            $hours = 0;
            $mode = 'since_visit';
            $since = $user->last_visit_at;
        } elseif ($hasLastVisit && $requestedHours === null) {
            $hours = 0;
            $mode = 'since_visit';
            $since = $user->last_visit_at;
        } else {
            // Default for guests (and users without prior visit timestamp): last 7 days
            $hours = 168;
            $mode = '7d';
            $since = now()->subHours(168);
        }

        $visibleBoardIds = Board::query()
            ->where('is_category', false)
            ->whereNull('external_url')
            ->where('is_hidden', false)
            ->with('groupPermissions')
            ->get()
            ->filter(fn (Board $b): bool => $b->userCan($user, 'can_view'))
            ->pluck('id');

        $threads = Thread::query()
            ->with(['board', 'user.group', 'lastPost.user.group', 'poll'])
            ->whereIn('board_id', $visibleBoardIds)
            ->where('last_post_at', '>=', $since)
            ->orderByDesc('last_post_at')
            ->paginate(25)
            ->withQueryString();

        $unreadThreadIds = $this->resolveUnreadThreadIds($user, collect($threads->items()));

        $heading = match ($mode) {
            '24h' => 'Aktive Themen der letzten 24 Stunden',
            '7d' => 'Neue Beiträge der letzten 7 Tage',
            default => 'Neue Beiträge',
        };
        $subtitle = match ($mode) {
            '24h' => 'Alle Diskussionen mit Aktivität innerhalb der letzten 24 Stunden.',
            '7d' => 'Alle Diskussionen mit Aktivität in den letzten 7 Tagen.',
            default => 'Alle Themen mit neuen Antworten seit '.\App\Support\HumanDate::text($since).'.',
        };

        return view('search.new', compact('threads', 'since', 'heading', 'subtitle', 'unreadThreadIds', 'hours', 'mode', 'hasLastVisit'));
    }

    public function polls(): View
    {
        if (! Setting::featureEnabled('feature_polls')) {
            abort(404);
        }

        $user = Auth::user();
        $visibleBoardIds = Board::query()
            ->where('is_category', false)
            ->whereNull('external_url')
            ->where('is_hidden', false)
            ->with('groupPermissions')
            ->get()
            ->filter(fn (Board $b): bool => $b->userCan($user, 'can_view'))
            ->pluck('id');

        $threads = Thread::query()
            ->whereHas('poll')
            ->whereIn('board_id', $visibleBoardIds)
            ->with(['board', 'user.group', 'poll.options', 'lastPost.user.group'])
            ->orderByDesc('last_post_at')
            ->paginate(20);

        $unreadThreadIds = $this->resolveUnreadThreadIds($user, collect($threads->items()));

        return view('search.polls', compact('threads', 'unreadThreadIds'));
    }

    protected function resolveUnreadThreadIds($user, $threads): array
    {
        if ($user === null || $threads->isEmpty()) {
            return [];
        }

        $reads = ThreadRead::query()
            ->where('user_id', $user->id)
            ->whereIn('thread_id', $threads->pluck('id'))
            ->pluck('read_at', 'thread_id');

        $unread = [];
        foreach ($threads as $t) {
            if ($t->last_post_at === null) {
                continue;
            }
            $readAt = $reads[$t->id] ?? null;
            if ($readAt === null && ($user->last_visit_at === null || $t->last_post_at->gt($user->last_visit_at))) {
                $unread[$t->id] = true;
            } elseif ($readAt !== null && $t->last_post_at->gt($readAt)) {
                $unread[$t->id] = true;
            }
        }

        return $unread;
    }
}
