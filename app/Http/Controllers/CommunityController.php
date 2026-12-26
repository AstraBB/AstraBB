<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\CalendarEvent;
use App\Models\Poll;
use App\Models\PortalModule;
use App\Models\Post;
use App\Models\PostBookmark;
use App\Models\PostThank;
use App\Models\Setting;
use App\Models\ShoutboxMessage;
use App\Models\Thread;
use App\Models\ThreadSubscription;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\BbCode;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CommunityController extends Controller
{
    public function portal(): View
    {
        if (! Setting::featureEnabled('feature_portal')) {
            abort(404);
        }

        $user = Auth::user();
        $visibleBoardIds = Board::query()
            ->where('is_category', false)
            ->where('is_hidden', false)
            ->whereNull('external_url')
            ->get()
            ->filter(fn (Board $b): bool => $b->userCan($user, 'can_view'))
            ->pluck('id');

        $newsBoardId = (int) Setting::getValue('portal_news_board_id', 2);
        $newsThreads = Thread::query()
            ->whereIn('board_id', $visibleBoardIds)
            ->when($newsBoardId > 0 && $visibleBoardIds->contains($newsBoardId), fn ($q) => $q->where('board_id', $newsBoardId))
            ->with(['user.group', 'board', 'posts' => fn ($q) => $q->with('attachments')->limit(1)])
            ->latest('created_at')
            ->limit(5)
            ->get();

        $latestThreads = Thread::query()
            ->whereIn('board_id', $visibleBoardIds)
            ->with(['board', 'user.group', 'lastPost.user.group'])
            ->orderByDesc('last_post_at')
            ->limit(10)
            ->get();

        $activePoll = Poll::query()
            ->whereHas('thread', fn ($q) => $q->whereIn('board_id', $visibleBoardIds))
            ->with(['options', 'thread'])
            ->latest('id')
            ->first();

        $upcomingEvents = CalendarEvent::query()
            ->where('is_public', true)
            ->whereDate('event_date', '>=', today())
            ->orderBy('event_date')
            ->limit(5)
            ->get();

        $topPosters = User::query()
            ->with('group')
            ->orderByDesc('posts_count')
            ->limit(5)
            ->get();

        $onlineUsers = User::query()
            ->with('group')
            ->where('last_activity_at', '>=', now()->subMinutes(15))
            ->orderByDesc('last_activity_at')
            ->get();

        $stats = [
            'users' => User::count(),
            'threads' => Thread::count(),
            'posts' => \App\Support\ForumCounterService::totalVisiblePosts(),
            'newest_user' => User::latest('id')->first(),
        ];

        $todayBirthdays = Setting::featureEnabled('feature_birthdays')
            ? User::query()
                ->whereNotNull('birthday')
                ->get()
                ->filter(fn (User $u): bool => $u->birthday !== null && $u->birthday->format('m-d') === now()->format('m-d'))
                ->values()
            : collect();

        $portalColumns = ['left' => collect(), 'center' => collect(), 'right' => collect()];
        if (Schema::hasTable('portal_modules')) {
            PortalModule::ensureDefaults();
            $modules = PortalModule::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
            foreach (['left', 'center', 'right'] as $col) {
                $portalColumns[$col] = $modules->where('column', $col)->values();
            }
        }

        $portalPersonal = null;
        if ($user !== null) {
            $cutoff = $user->last_visit_at ?? now()->subDays(14);
            $unreadThreadsCount = Thread::query()
                ->whereIn('board_id', $visibleBoardIds)
                ->where('last_post_at', '>', $cutoff)
                ->whereNotExists(function ($q) use ($user): void {
                    $q->select(DB::raw(1))
                        ->from('thread_reads')
                        ->whereColumn('thread_reads.thread_id', 'threads.id')
                        ->where('thread_reads.user_id', $user->id)
                        ->whereColumn('thread_reads.read_at', '>=', 'threads.last_post_at');
                })
                ->count();

            $portalPersonal = [
                'unread_threads' => $unreadThreadsCount,
                'unread_notifications' => Schema::hasTable('user_notifications') ? $user->unreadNotificationsCount() : 0,
                'unread_pms' => Schema::hasTable('private_messages') ? $user->unreadPmCount() : 0,
                'subscriptions' => Schema::hasTable('thread_subscriptions')
                    ? ThreadSubscription::query()->where('user_id', $user->id)->count()
                    : 0,
                'bookmarks' => Schema::hasTable('post_bookmarks')
                    ? PostBookmark::query()->where('user_id', $user->id)->count()
                    : 0,
                'posts_count' => (int) $user->posts_count,
            ];
        }

        return view('forum.portal', compact(
            'newsThreads',
            'latestThreads',
            'activePoll',
            'upcomingEvents',
            'topPosters',
            'onlineUsers',
            'todayBirthdays',
            'stats',
            'portalColumns',
            'portalPersonal'
        ));
    }

    public function calendar(Request $request): View
    {
        if (! Setting::featureEnabled('feature_calendar')) {
            abort(404);
        }

        $year = max(1970, min(2100, $request->integer('year', (int) now()->year)));
        $month = max(1, min(12, $request->integer('month', (int) now()->month)));

        $current = Carbon::create($year, $month, 1)->startOfDay();
        $monthEnd = $current->copy()->endOfMonth()->endOfDay();
        $prev = $current->copy()->subMonth();
        $next = $current->copy()->addMonth();
        $viewer = Auth::user();

        $allEvents = CalendarEvent::query()
            ->with(['user.group', 'group', 'thread.board', 'rsvps'])
            ->where('event_date', '<=', $monthEnd->toDateString())
            ->orderBy('event_date')
            ->get()
            ->filter(fn (CalendarEvent $e): bool => $e->isVisibleTo($viewer));

        $grouped = [];
        foreach ($allEvents as $ev) {
            foreach ($ev->occurrenceDatesInWindow($current, $monthEnd) as $occDate) {
                $dayNum = (int) $occDate->day;
                $grouped[$dayNum] ??= collect();
                $grouped[$dayNum]->push($ev);
            }
        }
        $events = collect($grouped);

        $birthdays = Setting::featureEnabled('feature_birthdays')
            ? User::query()
                ->with('group')
                ->whereNotNull('birthday')
                ->get()
                ->filter(fn (User $u): bool => $u->birthday !== null && (int) $u->birthday->month === $month)
                ->groupBy(fn (User $u): int => (int) $u->birthday->day)
            : collect();

        $calendarGroups = \App\Models\UserGroup::query()->orderBy('sort_order')->get(['id', 'title']);
        $readableBoardIds = Board::query()
            ->where('is_category', false)
            ->where('is_hidden', false)
            ->get()
            ->filter(fn (Board $b): bool => $b->userCan($viewer, 'can_view'))
            ->pluck('id');
        $readableThreads = Thread::query()
            ->whereIn('board_id', $readableBoardIds)
            ->with('board:id,title')
            ->latest('last_post_at')
            ->limit(60)
            ->get(['id', 'board_id', 'title']);

        return view('forum.calendar', compact('current', 'prev', 'next', 'events', 'birthdays', 'calendarGroups', 'readableThreads'));
    }

    public function storeCalendarEvent(Request $request): RedirectResponse
    {
        if (! Setting::featureEnabled('feature_calendar')) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'event_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:event_date'],
            'is_all_day' => ['nullable', 'boolean'],
            'start_time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'end_time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'recurrence' => ['nullable', 'in:none,weekly,monthly,yearly'],
            'recurrence_until' => ['nullable', 'date', 'after_or_equal:event_date'],
            'visibility' => ['nullable', 'in:public,private,group'],
            'user_group_id' => ['nullable', 'integer', 'exists:user_groups,id'],
            'thread_id' => ['nullable', 'integer', 'exists:threads,id'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $user = Auth::user();
        $date = Carbon::parse($validated['event_date']);
        $visibility = $validated['visibility']
            ?? (($request->has('is_public') ? $request->boolean('is_public') : true) ? CalendarEvent::VISIBILITY_PUBLIC : CalendarEvent::VISIBILITY_PRIVATE);

        $threadId = $validated['thread_id'] ?? null;
        if ($threadId !== null) {
            $linkedThread = Thread::with('board')->find($threadId);
            if (! $linkedThread || ! $linkedThread->board || ! $linkedThread->board->userCan($user, 'can_view')) {
                return back()->withErrors(['thread_id' => 'Das verknüpfte Diskussionsthema ist nicht lesbar.'])->withInput();
            }
        }

        CalendarEvent::create([
            'user_id' => $user->id,
            'title' => $validated['title'],
            'description' => ($validated['description'] ?? null) ?: null,
            'event_date' => $date->toDateString(),
            'end_date' => ($validated['end_date'] ?? null) ? Carbon::parse($validated['end_date'])->toDateString() : null,
            'is_all_day' => $request->has('is_all_day') ? $request->boolean('is_all_day') : empty($validated['start_time']),
            'start_time' => ($validated['start_time'] ?? null) ?: null,
            'end_time' => ($validated['end_time'] ?? null) ?: null,
            'recurrence' => $validated['recurrence'] ?? CalendarEvent::RECURRENCE_NONE,
            'recurrence_until' => ($validated['recurrence_until'] ?? null) ? Carbon::parse($validated['recurrence_until'])->toDateString() : null,
            'is_public' => $visibility === CalendarEvent::VISIBILITY_PUBLIC,
            'visibility' => $visibility,
            'user_group_id' => $visibility === CalendarEvent::VISIBILITY_GROUP ? ($validated['user_group_id'] ?? $user->user_group_id) : null,
            'thread_id' => $threadId,
        ]);

        return redirect()->route('calendar.index', ['year' => $date->year, 'month' => $date->month])
            ->with('status', 'Termin wurde im Kalender eingetragen.');
    }

    public function updateCalendarEvent(Request $request, CalendarEvent $event): RedirectResponse
    {
        if (! Setting::featureEnabled('feature_calendar')) {
            abort(404);
        }

        $user = Auth::user();
        if ($event->user_id !== $user->id && ! $user->canModerate()) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'event_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:event_date'],
            'recurrence' => ['nullable', 'in:none,weekly,monthly,yearly'],
            'recurrence_until' => ['nullable', 'date', 'after_or_equal:event_date'],
            'visibility' => ['nullable', 'in:public,private,group'],
            'user_group_id' => ['nullable', 'integer', 'exists:user_groups,id'],
            'thread_id' => ['nullable', 'integer', 'exists:threads,id'],
        ]);

        $visibility = $validated['visibility'] ?? $event->visibility ?? CalendarEvent::VISIBILITY_PUBLIC;
        $date = Carbon::parse($validated['event_date']);

        $event->update([
            'title' => $validated['title'],
            'description' => ($validated['description'] ?? null) ?: null,
            'event_date' => $date->toDateString(),
            'end_date' => ($validated['end_date'] ?? null) ? Carbon::parse($validated['end_date'])->toDateString() : null,
            'recurrence' => $validated['recurrence'] ?? CalendarEvent::RECURRENCE_NONE,
            'recurrence_until' => ($validated['recurrence_until'] ?? null) ? Carbon::parse($validated['recurrence_until'])->toDateString() : null,
            'is_public' => $visibility === CalendarEvent::VISIBILITY_PUBLIC,
            'visibility' => $visibility,
            'user_group_id' => $visibility === CalendarEvent::VISIBILITY_GROUP ? ($validated['user_group_id'] ?? $event->user_group_id) : null,
            'thread_id' => $validated['thread_id'] ?? null,
        ]);

        return back()->with('status', 'Termin wurde aktualisiert.');
    }

    public function rsvpCalendarEvent(Request $request, CalendarEvent $event): RedirectResponse
    {
        if (! Setting::featureEnabled('feature_calendar')) {
            abort(404);
        }

        $user = Auth::user();
        if (! $event->isVisibleTo($user)) {
            abort(403, 'Dieser Termin ist für dich nicht sichtbar.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:going,maybe,declined'],
        ]);

        \App\Models\CalendarEventRsvp::updateOrCreate(
            ['calendar_event_id' => $event->id, 'user_id' => $user->id],
            ['status' => $validated['status']]
        );

        return back()->with('status', 'Teilnahmestatus gespeichert.');
    }

    public function destroyCalendarEvent(CalendarEvent $event): RedirectResponse
    {
        $user = Auth::user();
        if ($event->user_id !== $user->id && ! $user->canModerate()) {
            abort(403);
        }

        $event->delete();

        return back()->with('status', 'Termin wurde gelöscht.');
    }

    public function awards(\App\Awards\AwardService $awardService): View
    {
        if (! \App\Awards\AwardService::isEnabled()) {
            abort(404);
        }

        $viewer = Auth::user();
        $awards = \App\Models\Award::query()
            ->where('status', 'active')
            ->withCount('activeUserAwards')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $totalActiveUsers = max(1, User::query()->where('is_banned', false)->count());
        $earnedMap = $viewer
            ? \App\Models\UserAward::query()
                ->where('user_id', $viewer->id)
                ->whereNull('revoked_at')
                ->get()
                ->keyBy('award_id')
            : collect();

        $awardItems = $awards->map(function (\App\Models\Award $award) use ($viewer, $earnedMap, $totalActiveUsers, $awardService): array {
            $earned = $earnedMap->get($award->id);
            $isEarned = $earned !== null;
            $hideDetails = $award->is_secret && ! $isEarned;
            $progress = ($viewer !== null && ! $hideDetails && ! $isEarned)
                ? $awardService->progressForUser($award, $viewer)
                : ['measurable' => false, 'pct' => $isEarned ? 100 : 0, 'label' => null];

            return [
                'award' => $award,
                'earned' => $earned,
                'is_earned' => $isEarned,
                'hide_details' => $hideDetails,
                'rarity_pct' => round(($award->active_user_awards_count / $totalActiveUsers) * 100, 1),
                'progress' => $progress,
            ];
        });

        return view('forum.awards', compact('awardItems', 'totalActiveUsers'));
    }

    public function togglePinAward(\App\Models\Award $award): RedirectResponse
    {
        if (! \App\Awards\AwardService::isEnabled()) {
            abort(404);
        }

        $user = Auth::user();
        $record = \App\Models\UserAward::query()
            ->where('user_id', $user->id)
            ->where('award_id', $award->id)
            ->whereNull('revoked_at')
            ->firstOrFail();

        if (! $record->is_pinned_profile) {
            $pinnedCount = \App\Models\UserAward::query()
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->where('is_pinned_profile', true)
                ->count();
            if ($pinnedCount >= 6) {
                return back()->withErrors(['award' => 'Es können maximal 6 Auszeichnungen im Profil angepinnt werden.']);
            }
        }

        $record->update(['is_pinned_profile' => ! $record->is_pinned_profile]);

        return back()->with('status', $record->is_pinned_profile ? 'Auszeichnung im Profil hervorgehoben.' : 'Hervorhebung entfernt.');
    }

    public function storeShoutbox(Request $request): RedirectResponse
    {
        if (Setting::getValue('shoutbox_enabled', '1') !== '1') {
            abort(403, 'Die Shoutbox ist deaktiviert.');
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:400'],
        ]);

        if (Auth::user()?->isWarningMuted()) {
            return back()->withErrors(['body' => 'Du kannst wegen aktiver Verwarnungspunkte aktuell keine Shoutbox-Nachrichten schreiben.']);
        }

        ShoutboxMessage::create([
            'user_id' => Auth::id(),
            'body' => $validated['body'],
        ]);

        UserNotification::notifyMentions(
            $validated['body'],
            'Shoutbox',
            route('forum.index', [], false).'#shoutbox',
            Auth::user()
        );

        return back();
    }

    public function destroyShoutbox(ShoutboxMessage $message): RedirectResponse
    {
        $user = Auth::user();
        if ($message->user_id !== $user->id && ! $user->canModerate()) {
            abort(403);
        }

        $message->delete();

        return back();
    }

    /**
     * Minimum number of posts required before displaying a "most active hour" peak.
     */
    public const MIN_POSTS_FOR_PEAK_HOUR = 10;

    public function stats(Request $request): View
    {
        if (! Setting::featureEnabled('feature_stats')) {
            abort(404);
        }

        $requestedPeriod = (int) $request->query('period', 30);
        $periodDays = in_array($requestedPeriod, [7, 30, 90], true) ? $requestedPeriod : 30;

        $user = Auth::user();
        $visibleBoardIds = Board::query()
            ->where('is_category', false)
            ->where('is_hidden', false)
            ->whereNull('external_url')
            ->get()
            ->filter(fn (Board $b): bool => $b->userCan($user, 'can_view'))
            ->pluck('id');

        $totalUsers = User::count();
        $totalThreads = Thread::count();
        $totalPosts = \App\Support\ForumCounterService::totalVisiblePosts();
        $totalViews = (int) Thread::whereIn('board_id', $visibleBoardIds)->sum('views_count');
        $postsLast7Days = Post::where('created_at', '>=', now()->subDays(7))->count();
        $postsLast30Days = Post::where('created_at', '>=', now()->subDays(30))->count();
        $onlineCount = User::where('last_activity_at', '>=', now()->subMinutes(15))->count();

        $totals = [
            'users' => $totalUsers,
            'boards' => Board::where('is_category', false)->count(),
            'threads' => $totalThreads,
            'posts' => $totalPosts,
            'views' => $totalViews,
            'online' => $onlineCount,
            'posts_7d' => $postsLast7Days,
            'posts_30d' => $postsLast30Days,
            'avg_posts_per_user' => $totalUsers > 0 ? round($totalPosts / $totalUsers, 1) : 0,
            'avg_posts_per_thread' => $totalThreads > 0 ? round($totalPosts / $totalThreads, 1) : 0,
            'avg_replies_per_thread' => $totalThreads > 0 ? round(max(0, $totalPosts - $totalThreads) / $totalThreads, 1) : 0,
        ];

        $topPosters = User::query()->with('group')->orderByDesc('posts_count')->limit(14)->get();
        $topBoards = Board::query()->whereIn('id', $visibleBoardIds)->orderByDesc('posts_count')->limit(8)->get();
        $mostViewedThreads = Thread::query()->whereIn('board_id', $visibleBoardIds)->with(['board', 'user'])->orderByDesc('views_count')->limit(6)->get();
        $mostRepliedThreads = Thread::query()->whereIn('board_id', $visibleBoardIds)->with(['board', 'user'])->orderByDesc('replies_count')->limit(6)->get();

        // 1) Daily activity for the selected period (7, 30 or 90 days; SQLite + MySQL agnostic)
        $startDay = now()->subDays($periodDays - 1)->startOfDay();
        $recentPostDates = Post::query()
            ->where('created_at', '>=', $startDay)
            ->pluck('created_at');

        $dailyCounts = [];
        for ($i = 0; $i < $periodDays; $i++) {
            $d = $startDay->copy()->addDays($i);
            $dailyCounts[$d->format('Y-m-d')] = [
                'date' => $d->format('d.m.'),
                'full' => $d->format('d.m.Y'),
                'count' => 0,
            ];
        }
        foreach ($recentPostDates as $ts) {
            $key = $ts->format('Y-m-d');
            if (isset($dailyCounts[$key])) {
                $dailyCounts[$key]['count']++;
            }
        }
        $dailyActivity = array_values($dailyCounts);
        $periodPosts = array_sum(array_column($dailyActivity, 'count'));
        $maxDaily = max(1, max(array_column($dailyActivity, 'count')));

        // 2) Activity by hour of day (0..23) & weekday (1=Mo..7=So) across all posts
        $allPostDates = Post::query()->pluck('created_at');
        $hourlyCounts = array_fill(0, 24, 0);
        $weekdayLabels = [1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So'];
        $weekdayCounts = array_fill(1, 7, 0);

        foreach ($allPostDates as $ts) {
            $hourlyCounts[(int) $ts->format('G')]++;
            $weekdayCounts[(int) $ts->format('N')]++;
        }

        $minPeakHourPosts = self::MIN_POSTS_FOR_PEAK_HOUR;
        $hasEnoughPeakData = $allPostDates->count() >= $minPeakHourPosts;
        $peakHour = $hasEnoughPeakData ? (array_keys($hourlyCounts, max($hourlyCounts))[0] ?? 0) : null;
        $maxHourly = max(1, max($hourlyCounts));
        $maxWeekday = max(1, max($weekdayCounts));

        $weekdayActivity = [];
        foreach ($weekdayLabels as $num => $label) {
            $weekdayActivity[] = [
                'label' => $label,
                'count' => $weekdayCounts[$num],
                'pct' => round(($weekdayCounts[$num] / $maxWeekday) * 100, 1),
            ];
        }

        // 3) Board post share for Donut Chart (Top 5 + Sonstige)
        $donutColors = ['#533afd', '#f44bcc', '#ff6118', '#00b261', '#0ea5e9', '#95a4ba'];
        $boardDistribution = [];
        $top5Boards = $topBoards->take(5);
        $top5Sum = (int) $top5Boards->sum('posts_count');
        $otherSum = max(0, $totalPosts - $top5Sum);

        foreach ($top5Boards->values() as $idx => $b) {
            $boardDistribution[] = [
                'label' => $b->title,
                'count' => (int) $b->posts_count,
                'pct' => $totalPosts > 0 ? round(($b->posts_count / $totalPosts) * 100, 1) : 0,
                'color' => $donutColors[$idx],
                'url' => route('forum.board', $b),
            ];
        }
        if ($otherSum > 0) {
            $boardDistribution[] = [
                'label' => 'Weitere Foren',
                'count' => $otherSum,
                'pct' => $totalPosts > 0 ? round(($otherSum / $totalPosts) * 100, 1) : 0,
                'color' => $donutColors[5],
                'url' => route('forum.index'),
            ];
        }

        // 4) Community Highlights: Longest active member, most thanks received, most popular post, most read thread
        $longestMember = User::query()
            ->with('group')
            ->where('posts_count', '>', 0)
            ->orderBy('created_at')
            ->first();

        $mostThankedRow = PostThank::query()
            ->join('posts', 'post_thanks.post_id', '=', 'posts.id')
            ->whereNull('posts.deleted_at')
            ->select('posts.user_id', DB::raw('COUNT(*) as thanks_total'))
            ->groupBy('posts.user_id')
            ->orderByDesc('thanks_total')
            ->first();
        $mostThankedUser = $mostThankedRow ? User::with('group')->find($mostThankedRow->user_id) : null;
        $mostThankedCount = (int) ($mostThankedRow->thanks_total ?? 0);

        $mostThankedPostRow = PostThank::query()
            ->select('post_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('post_id')
            ->orderByDesc('cnt')
            ->first();
        $mostThankedPost = $mostThankedPostRow
            ? Post::query()->with(['user.group', 'thread'])->find($mostThankedPostRow->post_id)
            : null;
        $mostThankedPostCount = (int) ($mostThankedPostRow->cnt ?? 0);

        $mostReadThread = $mostViewedThreads->first();

        // 5) Activity Heatmap (7 weekdays x 6 four-hour blocks)
        $heatmapBuckets = ['00–04', '04–08', '08–12', '12–16', '16–20', '20–24'];
        $heatmapMatrix = [];
        foreach ($weekdayLabels as $dNum => $dLabel) {
            $heatmapMatrix[$dNum] = ['label' => $dLabel, 'cells' => array_fill(0, 6, 0)];
        }
        $heatmapMax = 1;
        foreach ($allPostDates as $ts) {
            $dNum = (int) $ts->format('N');
            $bIdx = (int) floor(((int) $ts->format('G')) / 4);
            $heatmapMatrix[$dNum]['cells'][$bIdx]++;
            if ($heatmapMatrix[$dNum]['cells'][$bIdx] > $heatmapMax) {
                $heatmapMax = $heatmapMatrix[$dNum]['cells'][$bIdx];
            }
        }

        // 6) Member Growth (last 6 months cumulative)
        $memberGrowth = [];
        $monthNamesShort = [1 => 'Jan', 2 => 'Feb', 3 => 'Mär', 4 => 'Apr', 5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Dez'];
        for ($m = 5; $m >= 0; $m--) {
            $endOfMonth = now()->subMonths($m)->endOfMonth();
            $memberGrowth[] = [
                'label' => $monthNamesShort[(int) $endOfMonth->month].' '.$endOfMonth->format('y'),
                'count' => User::where('created_at', '<=', $endOfMonth)->count(),
            ];
        }
        $maxMemberGrowth = max(1, max(array_column($memberGrowth, 'count')));

        // 7) Automatic Community Year-in-Review
        $reviewYear = (int) now()->year;
        $yearStart = now()->startOfYear();
        $yearPosts = Post::where('created_at', '>=', $yearStart)->count();
        $yearThreads = Thread::where('created_at', '>=', $yearStart)->count();
        $yearUsers = User::where('created_at', '>=', $yearStart)->count();
        $yearThanks = PostThank::where('created_at', '>=', $yearStart)->count();
        $yearTopUserRow = Post::query()
            ->where('created_at', '>=', $yearStart)
            ->select('user_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('user_id')
            ->orderByDesc('cnt')
            ->first();
        $yearReview = [
            'year' => $reviewYear,
            'posts' => $yearPosts,
            'threads' => $yearThreads,
            'new_users' => $yearUsers,
            'thanks' => $yearThanks,
            'top_user' => $yearTopUserRow ? User::with('group')->find($yearTopUserRow->user_id) : $topPosters->first(),
            'top_user_posts' => (int) ($yearTopUserRow->cnt ?? 0),
            'top_thread' => Thread::whereIn('board_id', $visibleBoardIds)->where('created_at', '>=', $yearStart)->orderByDesc('replies_count')->first() ?? $mostRepliedThreads->first(),
            'top_board' => $topBoards->first(),
        ];

        return view('forum.stats', compact(
            'totals',
            'topPosters',
            'topBoards',
            'mostViewedThreads',
            'mostRepliedThreads',
            'dailyActivity',
            'periodDays',
            'periodPosts',
            'maxDaily',
            'hourlyCounts',
            'maxHourly',
            'peakHour',
            'hasEnoughPeakData',
            'minPeakHourPosts',
            'weekdayActivity',
            'boardDistribution',
            'longestMember',
            'mostThankedUser',
            'mostThankedCount',
            'mostThankedPost',
            'mostThankedPostCount',
            'mostReadThread',
            'heatmapBuckets',
            'heatmapMatrix',
            'heatmapMax',
            'memberGrowth',
            'maxMemberGrowth',
            'yearReview'
        ));
    }

    public function previewBbCode(Request $request): JsonResponse
    {
        $text = (string) $request->input('body', '');
        $parseBbcode = $request->boolean('parse_bbcode', true);
        $parseSmilies = $request->boolean('parse_smilies', true);

        return response()->json([
            'html' => BbCode::render($text, $parseBbcode, $parseSmilies),
        ]);
    }

    /**
     * Lossless mode switch between Visual HTML (Tiptap) and BBCode for the central AstraBB editor.
     */
    public function convertEditorMode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'in:html,bbcode'],
            'to' => ['required', 'in:html,bbcode'],
            'content' => ['nullable', 'string', 'max:200000'],
        ]);

        $content = (string) ($validated['content'] ?? '');
        if ($validated['from'] === $validated['to']) {
            return response()->json(['content' => $content, 'warnings' => []]);
        }

        $warnings = [];
        if ($validated['from'] === 'bbcode' && $validated['to'] === 'html') {
            if (preg_match('/\[(size|font|attach|youtube|media)\b/i', $content)) {
                $warnings[] = 'Hinweis: Spezielle BBCode-Tags wie [size] oder [attach] werden als Rohtext erhalten.';
            }
            $converted = \App\Support\CmsContentConverter::bbcodeToHtml($content);

            return response()->json(['content' => $converted, 'warnings' => $warnings]);
        }

        $converted = \App\Support\CmsContentConverter::htmlToBbcode($content);

        return response()->json(['content' => $converted, 'warnings' => $warnings]);
    }
}
