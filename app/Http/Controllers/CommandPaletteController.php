<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\CustomPage;
use App\Models\Setting;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\AcpNavigation;
use App\Support\FaqManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommandPaletteController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $user = Auth::user();
        $q = trim((string) $request->query('q', ''));
        $qLower = mb_strtolower($q);
        $scope = $request->query('scope') === 'acp' ? 'acp' : 'forum';

        if ($scope === 'acp') {
            if (! $user?->canAccessAcp()) {
                abort(403);
            }

            return $this->searchAcp($user, $q, $qLower);
        }

        return $this->searchForum($user, $q, $qLower);
    }

    protected function searchAcp(User $user, string $q, string $qLower): JsonResponse
    {
        $items = [];

        // 1) Central ACP Navigation (respects exact permissions, modules, renamed labels & legacy synonyms)
        foreach (AcpNavigation::groupsFor($user) as $group) {
            foreach ($group['items'] as $navItem) {
                $haystack = mb_strtolower(
                    $navItem['label'].' '.$navItem['subtitle'].' '.$group['label'].' '.implode(' ', $navItem['synonyms'])
                );
                if ($qLower === '' || str_contains($haystack, $qLower)) {
                    $items[] = [
                        'group' => $group['label'],
                        'title' => $navItem['label'],
                        'subtitle' => $navItem['subtitle'],
                        'url' => $navItem['url'],
                        'badge' => $navItem['badge_label'],
                    ];
                }
            }
        }

        // 2) Individual Settings search (when typing >= 2 chars)
        if (mb_strlen($q) >= 2) {
            $groupToSection = [];
            foreach (Setting::acpSections() as $secKey => $secMeta) {
                foreach ($secMeta['groups'] as $grp) {
                    $groupToSection[$grp] = [$secKey, $secMeta['title']];
                }
            }

            $matchedSettings = Setting::query()
                ->where(function ($sub) use ($q): void {
                    $sub->where('label', 'like', '%'.$q.'%')
                        ->orWhere('key', 'like', '%'.$q.'%');
                })
                ->limit(6)
                ->get();

            foreach ($matchedSettings as $setting) {
                if (! isset($groupToSection[$setting->group])) {
                    continue;
                }
                [$secKey, $secTitle] = $groupToSection[$setting->group];
                $items[] = [
                    'group' => 'Einstellungen',
                    'title' => $setting->label,
                    'subtitle' => 'Bereich: '.$secTitle,
                    'url' => route('acp.settings', $secKey),
                    'badge' => 'Option',
                ];
            }
        }

        // 3) Users -> direct to ACP User Edit!
        $userQuery = User::query()->with('group');
        if (mb_strlen($q) >= 1) {
            $userQuery->where(function ($sub) use ($q): void {
                $sub->where('name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            })->orderBy('name')->limit(6);

            foreach ($userQuery->get() as $member) {
                $items[] = [
                    'group' => 'Benutzer bearbeiten',
                    'title' => $member->name,
                    'subtitle' => ($member->group?->title ?? 'Mitglied').' · '.$member->email,
                    'url' => route('acp.users.edit', $member),
                    'badge' => 'Edit',
                ];
            }
        }

        // 4) Boards -> direct to ACP Board Edit!
        if (mb_strlen($q) >= 1) {
            $boards = Board::query()
                ->where('title', 'like', '%'.$q.'%')
                ->orderBy('sort_order')
                ->limit(5)
                ->get();

            foreach ($boards as $board) {
                $items[] = [
                    'group' => 'Foren bearbeiten',
                    'title' => $board->title,
                    'subtitle' => $board->is_category ? 'Kategorie im ACP bearbeiten' : 'Forum & Präfixe im ACP bearbeiten',
                    'url' => route('acp.boards.edit', $board),
                    'badge' => 'Forum',
                ];
            }

            // 5) User Groups -> ACP Group Edit
            foreach (UserGroup::query()->where('title', 'like', '%'.$q.'%')->limit(4)->get() as $grp) {
                $items[] = [
                    'group' => 'Gruppen bearbeiten',
                    'title' => $grp->title,
                    'subtitle' => 'Berechtigungen & Farbe bearbeiten',
                    'url' => route('acp.groups.edit', $grp),
                    'badge' => 'Gruppe',
                ];
            }

            // 6) Styles -> ACP Style Edit
            foreach (Style::query()->where('name', 'like', '%'.$q.'%')->limit(4)->get() as $style) {
                $items[] = [
                    'group' => 'Styles bearbeiten',
                    'title' => $style->name,
                    'subtitle' => $style->is_default ? 'Standard-Design bearbeiten' : 'Farben, Template-Pack & CSS',
                    'url' => route('acp.styles.edit', $style),
                    'badge' => 'Style',
                ];
            }

            // 7) CMS Pages -> ACP Page Edit
            foreach (CustomPage::query()->where('title', 'like', '%'.$q.'%')->orWhere('slug', 'like', '%'.$q.'%')->limit(4)->get() as $page) {
                $items[] = [
                    'group' => 'Seiten bearbeiten',
                    'title' => $page->title,
                    'subtitle' => '/'.$page->slug.' im Seiten-CMS bearbeiten',
                    'url' => route('acp.pages.edit', $page),
                    'badge' => 'CMS',
                ];
            }
        }

        return response()->json(['items' => array_slice($items, 0, 24)]);
    }

    protected function searchForum(?User $user, string $q, string $qLower): JsonResponse
    {
        $items = [];

        // 1) Quick Actions & Navigation
        $quickLinks = [
            ['group' => 'Navigation', 'title' => 'Foren-Übersicht', 'subtitle' => 'Startseite des Forums', 'url' => route('forum.index'), 'badge' => 'Forum'],
            ['group' => 'Navigation', 'title' => 'Neue Beiträge', 'subtitle' => 'Aktuelle Diskussionen der letzten Tage', 'url' => route('search.new'), 'badge' => 'Neu'],
            ['group' => 'Navigation', 'title' => 'Suche', 'subtitle' => 'Erweiterte Forensuche öffnen', 'url' => route('search.index'), 'badge' => 'Suche'],
        ];

        if (Setting::featureEnabled('feature_stats')) {
            $quickLinks[] = ['group' => 'Navigation', 'title' => 'Statistiken & Analytics', 'subtitle' => 'Aktivität, Top-Mitglieder und Foren-Verteilung', 'url' => route('stats'), 'badge' => 'Stats'];
        }
        if (Setting::featureEnabled('feature_members_list')) {
            $quickLinks[] = ['group' => 'Navigation', 'title' => 'Mitgliederliste', 'subtitle' => 'Alle registrierten Mitglieder durchsuchen', 'url' => route('members.index'), 'badge' => 'User'];
        }
        if (Setting::featureEnabled('feature_team_page')) {
            $quickLinks[] = ['group' => 'Navigation', 'title' => 'Forenteam', 'subtitle' => 'Administratoren & Moderatoren', 'url' => route('team'), 'badge' => 'Team'];
        }
        if ($user !== null) {
            $quickLinks[] = ['group' => 'Konto', 'title' => 'Benachrichtigungen', 'subtitle' => '@Mentions, Antworten & Hinweise', 'url' => route('notifications.index'), 'badge' => 'Glocke'];
            if (Setting::featureEnabled('feature_pm')) {
                $quickLinks[] = ['group' => 'Konto', 'title' => 'PN-Box (Private Nachrichten)', 'subtitle' => 'Posteingang & neue Nachricht schreiben', 'url' => route('pm.index'), 'badge' => 'PN'];
            }
            $quickLinks[] = ['group' => 'Konto', 'title' => 'Mein Profil & Einstellungen', 'subtitle' => 'Avatar, Signatur & Konto bearbeiten', 'url' => route('ucp.index'), 'badge' => 'UCP'];
        }

        if ($user?->canAccessAcp()) {
            $quickLinks[] = ['group' => 'Administration', 'title' => 'Admin Control Panel (ACP)', 'subtitle' => 'Zum Administrationsbereich wechseln', 'url' => route('acp.dashboard'), 'badge' => 'ACP'];
        }

        foreach ($quickLinks as $link) {
            if ($qLower === '' || str_contains(mb_strtolower($link['title'].' '.$link['subtitle'].' '.$link['group']), $qLower)) {
                $items[] = $link;
            }
        }

        // 2) Custom Pages
        foreach (CustomPage::publishedCached() as $page) {
            if ($qLower === '' || str_contains(mb_strtolower($page->title.' '.$page->slug), $qLower)) {
                $items[] = [
                    'group' => 'Seiten',
                    'title' => $page->title,
                    'subtitle' => '/'.$page->slug,
                    'url' => $page->publicUrl(),
                    'badge' => 'Seite',
                ];
            }
        }

        // 3) Visible Boards
        $visibleBoards = Board::query()
            ->where('is_category', false)
            ->where('is_hidden', false)
            ->whereNull('external_url')
            ->with('groupPermissions')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (Board $b): bool => $b->userCan($user, 'can_view'))
            ->values();

        $visibleBoardIds = $visibleBoards->pluck('id')->all();

        $matchedBoards = $visibleBoards
            ->filter(fn (Board $b): bool => $qLower === '' || str_contains(mb_strtolower($b->title.' '.($b->description ?? '')), $qLower))
            ->take($qLower === '' ? 5 : 6);

        foreach ($matchedBoards as $board) {
            $items[] = [
                'group' => 'Foren',
                'title' => $board->title,
                'subtitle' => trans_choice('astrabb.threads', (int) $board->threads_count, ['formatted' => number_format($board->threads_count, 0, ',', '.')]).' · '.trans_choice('astrabb.posts', (int) $board->posts_count, ['formatted' => number_format($board->posts_count, 0, ',', '.')]),
                'url' => route('forum.board', $board),
                'badge' => 'Forum',
            ];
        }

        // 4) Threads
        if ($visibleBoardIds !== []) {
            $threadQuery = Thread::query()
                ->with('board')
                ->whereIn('board_id', $visibleBoardIds);

            if (mb_strlen($q) >= 2) {
                $threadQuery->where('title', 'like', '%'.$q.'%')->orderByDesc('last_post_at')->limit(7);
            } else {
                $threadQuery->orderByDesc('last_post_at')->limit(4);
            }

            foreach ($threadQuery->get() as $thread) {
                $items[] = [
                    'group' => 'Themen',
                    'title' => ($thread->prefix && Setting::featureEnabled('feature_thread_prefixes') ? '['.$thread->prefix.'] ' : '').$thread->title,
                    'subtitle' => ($thread->board?->title ?? 'Forum').' · '.$thread->replies_count.' Antworten',
                    'url' => route('forum.thread', $thread),
                    'badge' => 'Thread',
                ];
            }
        }

        // 5) Published & visible FAQ items (direct link to /faq#<slug>, Section 6)
        if (mb_strlen($q) >= 2 && FaqManager::isEnabled() && ! FaqManager::hasPendingLegacyImport()) {
            $faqMatches = FaqManager::visibleTreeFor($user, null, $q)
                ->flatMap(fn (array $entry) => $entry['items']->map(fn ($item) => [
                    'item' => $item,
                    'category' => $entry['category'],
                ]))
                ->take(5);

            foreach ($faqMatches as $hit) {
                $items[] = [
                    'group' => 'FAQ',
                    'title' => $hit['item']->question,
                    'subtitle' => 'FAQ · '.$hit['category']->title,
                    'url' => $hit['item']->publicUrl(),
                    'badge' => 'FAQ',
                ];
            }
        }

        // 5) Members
        if (mb_strlen($q) >= 2 && (Setting::featureEnabled('feature_members_list') || $user?->canAccessAcp())) {
            $members = User::query()
                ->with('group')
                ->where('name', 'like', '%'.$q.'%')
                ->orderByDesc('posts_count')
                ->limit(5)
                ->get();

            foreach ($members as $member) {
                $items[] = [
                    'group' => 'Mitglieder',
                    'title' => $member->name,
                    'subtitle' => ($member->group?->title ?? 'Mitglied').' · '.trans_choice('astrabb.posts', (int) $member->posts_count, ['formatted' => number_format($member->posts_count, 0, ',', '.')]),
                    'url' => route('members.show', $member),
                    'badge' => '@User',
                ];
            }
        }

        return response()->json(['items' => array_slice($items, 0, 24)]);
    }
}
