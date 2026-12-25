<?php

namespace App\Http\Controllers;

use App\Models\CmsPageRedirect;
use App\Models\CustomPage;
use App\Support\CmsContentConverter;
use App\Models\CustomProfileField;
use App\Models\PostThank;
use App\Models\ProfileGuestbookEntry;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\UserNotification;
use App\Models\UserRelation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        if (! Setting::featureEnabled('feature_members_list')) {
            abort(404);
        }

        $query = User::query()->with('group');

        $letter = $request->string('letter')->trim()->toString();
        if ($letter !== '' && strlen($letter) === 1) {
            $query->where('name', 'like', $letter.'%');
        }

        $search = $request->string('q')->trim()->toString();
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $sort = $request->string('sort', 'posts')->toString();
        $defaultDir = $sort === 'name' ? 'asc' : 'desc';
        $rawDir = $request->string('dir', $defaultDir)->toString();
        $dir = $rawDir === 'asc' ? 'asc' : 'desc';

        match ($sort) {
            'name' => $query->orderBy('name', $dir),
            'joined' => $query->orderBy('created_at', $dir),
            'activity' => $query->orderBy('last_activity_at', $dir),
            default => $query->orderBy('posts_count', $dir),
        };

        $members = $query->paginate(25)->withQueryString();

        return view('members.index', compact('members', 'letter', 'search', 'sort', 'dir'));
    }

    public function show(User $user): View
    {
        $user->load('group');

        $viewer = Auth::user();
        $recentPosts = $user->posts()
            ->with('thread.board')
            ->latest('created_at')
            ->limit(25)
            ->get()
            ->filter(fn ($p) => $p->thread && $p->thread->board && ! $p->thread->board->is_hidden && $p->thread->board->userCan($viewer, 'can_view'))
            ->take(10)
            ->values();

        $threadsCount = $user->threads()->count();
        $repliesReceivedCount = (int) $user->threads()->sum('replies_count');
        $thanksReceivedCount = PostThank::query()
            ->join('posts', 'post_thanks.post_id', '=', 'posts.id')
            ->where('posts.user_id', $user->id)
            ->whereNull('posts.deleted_at')
            ->count();
        $thanksGivenCount = PostThank::query()
            ->where('user_id', $user->id)
            ->count();

        $daysSinceJoined = max(1, (int) $user->created_at->diffInDays(now()));
        $postsPerDay = number_format($user->posts_count / $daysSinceJoined, 2, ',', '.');
        $monthsSinceJoined = (int) $user->created_at->diffInMonths(now());
        $yearsSinceJoined = (int) $user->created_at->diffInYears(now());
        if ($yearsSinceJoined >= 1) {
            $membershipDuration = $yearsSinceJoined === 1 ? 'Seit 1 Jahr' : "Seit {$yearsSinceJoined} Jahren";
        } elseif ($monthsSinceJoined >= 1) {
            $membershipDuration = $monthsSinceJoined === 1 ? 'Seit 1 Monat' : "Seit {$monthsSinceJoined} Monaten";
        } elseif ($daysSinceJoined > 1) {
            $membershipDuration = "Seit {$daysSinceJoined} Tagen";
        } else {
            $membershipDuration = 'Neu dabei';
        }

        $customFields = Schema::hasTable('custom_profile_fields')
            ? CustomProfileField::query()->where('is_active', true)->orderBy('sort_order')->get()
            : collect();

        $guestbookEntries = (Schema::hasTable('profile_guestbook_entries') && $user->guestbook_enabled)
            ? $user->guestbookEntries()->with('author.group')->limit(20)->get()
            : collect();

        $isIgnored = Auth::check() && UserRelation::query()
            ->where('user_id', Auth::id())
            ->where('target_user_id', $user->id)
            ->where('type', 'ignore')
            ->exists();

        $isBuddy = Auth::check() && UserRelation::query()
            ->where('user_id', Auth::id())
            ->where('target_user_id', $user->id)
            ->where('type', 'buddy')
            ->exists();

        // Real earned awards from the optional Awards module (zero hardcoded examples!)
        $earnedAwards = collect();
        $totalAwardsCount = 0;
        if (\App\Awards\AwardService::isEnabled()) {
            $awardQuery = \App\Models\UserAward::query()
                ->select('user_awards.*')
                ->join('awards', 'user_awards.award_id', '=', 'awards.id')
                ->where('user_awards.user_id', $user->id)
                ->whereNull('user_awards.revoked_at')
                ->with('award')
                ->orderBy('awards.sort_order')
                ->orderBy('user_awards.granted_at');

            $totalAwardsCount = (clone $awardQuery)->count();
            $earnedAwards = $awardQuery->limit(4)->get();
        }

        return view('members.show', compact(
            'user',
            'recentPosts',
            'threadsCount',
            'repliesReceivedCount',
            'thanksReceivedCount',
            'thanksGivenCount',
            'postsPerDay',
            'membershipDuration',
            'customFields',
            'guestbookEntries',
            'isIgnored',
            'isBuddy',
            'earnedAwards',
            'totalAwardsCount'
        ));
    }

    public function awards(User $user): View
    {
        if (! \App\Awards\AwardService::isEnabled()) {
            abort(404);
        }

        $user->load('group');

        $earnedAwards = \App\Models\UserAward::query()
            ->select('user_awards.*')
            ->join('awards', 'user_awards.award_id', '=', 'awards.id')
            ->where('user_awards.user_id', $user->id)
            ->whereNull('user_awards.revoked_at')
            ->with('award')
            ->orderBy('awards.sort_order')
            ->orderBy('user_awards.granted_at')
            ->get();

        return view('members.awards', compact('user', 'earnedAwards'));
    }

    public function storeGuestbookEntry(Request $request, User $user): RedirectResponse
    {
        if (! $user->guestbook_enabled) {
            abort(403, 'Das Gästebuch dieses Benutzers ist deaktiviert.');
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        ProfileGuestbookEntry::create([
            'profile_user_id' => $user->id,
            'author_user_id' => Auth::id(),
            'body' => $validated['body'],
        ]);

        if ($user->id !== Auth::id()) {
            UserNotification::notifyUser(
                $user,
                'mention',
                Auth::user()->name.' hat einen Eintrag in deinem Gästebuch hinterlassen',
                \Illuminate\Support\Str::limit($validated['body'], 80),
                route('members.show', $user, false).'#guestbook',
                Auth::user()
            );
        }

        return redirect()->to(route('members.show', $user).'#guestbook')->with('status', 'Gästebucheintrag wurde gespeichert.');
    }

    public function destroyGuestbookEntry(ProfileGuestbookEntry $entry): RedirectResponse
    {
        $me = Auth::user();
        if ($entry->author_user_id !== $me->id && $entry->profile_user_id !== $me->id && ! $me->canModerate()) {
            abort(403);
        }

        $entry->delete();

        return back()->with('status', 'Gästebucheintrag wurde gelöscht.');
    }

    public function toggleIgnore(User $user): RedirectResponse
    {
        $me = Auth::user();
        if ($me->id === $user->id) {
            return back()->withErrors(['ignore' => 'Du kannst dich nicht selbst ignorieren.']);
        }

        $existing = UserRelation::query()
            ->where('user_id', $me->id)
            ->where('target_user_id', $user->id)
            ->where('type', 'ignore')
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return back()->with('status', $user->name.' wird nicht mehr ignoriert.');
        }

        UserRelation::create([
            'user_id' => $me->id,
            'target_user_id' => $user->id,
            'type' => 'ignore',
        ]);

        return back()->with('status', 'Beiträge von '.$user->name.' werden ab sofort ausgeblendet.');
    }

    public function team(): View
    {
        if (! Setting::featureEnabled('feature_team_page')) {
            abort(404);
        }

        $teamGroups = UserGroup::query()
            ->where('is_team', true)
            ->orderBy('sort_order')
            ->with(['users' => fn ($q) => $q->orderBy('name')])
            ->get();

        return view('members.team', compact('teamGroups'));
    }

    public function online(): View
    {
        if (! Setting::featureEnabled('feature_online_list')) {
            abort(404);
        }

        $onlineUsers = User::query()
            ->with('group')
            ->where('last_activity_at', '>=', now()->subMinutes(15))
            ->orderByDesc('last_activity_at')
            ->get();

        return view('forum.online', compact('onlineUsers'));
    }

    public function faq(): View
    {
        return $this->showPage('faq');
    }

    public function rules(): View
    {
        return $this->showPage('rules');
    }

    public function showPage(string $slug): View|\Illuminate\Http\RedirectResponse
    {
        CustomPage::ensureDefaultPages();

        $page = CustomPage::query()
            ->with(['coverImage', 'ogImage'])
            ->where('slug', $slug)
            ->first();

        // Check permanent 301 slug redirects if not found directly
        if ($page === null) {
            $redirect = CmsPageRedirect::query()->with('page')->where('old_slug', $slug)->first();
            if ($redirect !== null && $redirect->page !== null && $redirect->page->isVisibleFor(auth()->user(), allowUnpublishedForEditors: true)) {
                return redirect()->to($redirect->page->publicUrl(), 301);
            }
            abort(404);
        }

        // Strict server-side visibility & publication check (Section 8 & 15)
        if (! $page->isVisibleFor(auth()->user(), allowUnpublishedForEditors: true)) {
            if (! $page->isPublishedStatus()) {
                abort(404);
            }
            abort(403, 'Du hast keine Berechtigung, diese Seite anzuzeigen.');
        }

        $rendered = CmsContentConverter::renderPageContent(
            (string) $page->content,
            (string) ($page->content_format ?: CustomPage::FORMAT_BBCODE)
        );

        return view('forum.page', [
            'page' => $page,
            'pageTitle' => $page->title === 'F.A.Q.' ? 'FAQ' : $page->title,
            'pageSubtitle' => $page->subtitle,
            'content' => $page->content,
            'renderedHtml' => $rendered['html'],
            'tocItems' => $rendered['toc'],
            'isPreview' => false,
            'isDraftPreview' => false,
            'previewStyle' => null,
            'availablePreviewStyles' => collect(),
        ]);
    }
}
