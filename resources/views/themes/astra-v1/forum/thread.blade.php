@extends('layouts.astra')

@section('title', $thread->title.' – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $avatarColors = ['#00a6f4', '#ff6118', '#00b261', '#00bcff', '#e8a30b', '#ea2261', '#0ea5e9'];
        $postOffset = ($posts->currentPage() - 1) * $posts->perPage();

        $parentBreadcrumbs = \App\Support\BreadcrumbBuilder::forThread($thread, auth()->user());
        $canReplyThread = ((! $thread->is_closed && ! $thread->board->is_closed) || auth()->user()?->canModerate());
        $canStartNewThread = auth()->check() && ! $thread->board->is_closed && auth()->user()->canPermission('can_start_thread');
        $canModThread = auth()->check() && auth()->user()->canModerate();
        $showPrefix = ($obbFeatures['thread_prefixes'] ?? false) && ! empty($thread->prefix);
        $threadAuthorAvatar = $thread->user?->resolvedAvatarUrl();
        $threadAuthorInitialColor = $avatarColors[($thread->user_id ?? 0) % count($avatarColors)];
    @endphp

    {{-- 1. Open 3-Row Thread Header (16px exact spacing to following content block; independent Meta/Actions row with Stages A/B/C) --}}
    <section id="ov1-thread-head" class="pt-2 !mb-4 ov1-page-header">
        <div class="ov1-th-grid" data-th-stage="c">
            {{-- Row 1: Full-Width Clickable Parent Breadcrumb --}}
            <div class="ov1-th-bc min-w-0">
                <x-breadcrumb :items="$parentBreadcrumbs" />
            </div>

            {{-- Row 2: Full-Width Inline Prefix + H1 Title Group (hanging indent preserved) --}}
            <div class="ov1-th-title-group" data-th-title-group>
                @if ($showPrefix)
                    <span
                        class="obb-prefix-badge ov1-th-prefix"
                        data-th-prefix
                        style="{{ \App\Support\PrefixPalette::inlineCssVars($thread->prefix, $thread->board) }}"
                    >{{ $thread->prefix }}</span>
                @endif

                <h1
                    class="text-[24px] leading-[30px] sm:text-[30px] sm:leading-[36px] font-semibold tracking-[-0.025em] text-[#061b31] min-w-0 break-words"
                    data-th-heading
                >{{ $thread->title }}</h1>
            </div>

            {{-- Row 3: Independent Meta + Actions Row (8px below Title Group; Stage A/B side-by-side 36px centered, Stage C stacked) --}}
            <div class="ov1-th-bar" data-th-bar>
                {{-- Left: 5 Icon-Based Metadata Groups (NO "Erstellt von", NO separator dots) --}}
                <div class="ov1-th-meta text-[13px] leading-[20px] font-normal text-[#64748d]" data-th-meta>
                    {{-- 1. Author (18×18px round avatar + link) --}}
                    <span class="inline-flex items-center gap-[6px] min-w-0" data-th-meta-item>
                        @if ($thread->user)
                            <x-avatar :user="$thread->user" size="2xs" alt="" />
                            <a href="{{ route('members.show', $thread->user) }}" class="font-medium text-[#061b31] hover:text-sky-700 hover:underline break-words">
                                {{ $thread->user->name }}
                            </a>
                        @else
                            <span aria-hidden="true" class="w-[18px] h-[18px] rounded-full bg-[#64748d] text-white text-[9.5px] font-semibold flex items-center justify-center shrink-0">G</span>
                            <span>Gelöschter Benutzer</span>
                        @endif
                    </span>

                    {{-- 2. Created Time (14px Clock icon) --}}
                    <span class="inline-flex items-center gap-[6px] shrink-0 whitespace-nowrap" data-th-meta-item>
                        <svg class="w-[14px] h-[14px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span>{!! \App\Support\HumanDate::html($thread->created_at) !!}</span>
                    </span>

                    {{-- 3. Replies (14px Speech Bubble icon, singular/plural) --}}
                    <span class="inline-flex items-center gap-[6px] shrink-0 whitespace-nowrap tabular-nums" data-th-meta-item>
                        <svg class="w-[14px] h-[14px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                        <span>{{ number_format($thread->replies_count, 0, ',', '.') }} {{ $thread->replies_count === 1 ? 'Antwort' : 'Antworten' }}</span>
                    </span>

                    {{-- 4. Views (14px Eye icon, singular/plural) --}}
                    <span class="inline-flex items-center gap-[6px] shrink-0 whitespace-nowrap tabular-nums" data-th-meta-item>
                        <svg class="w-[14px] h-[14px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <span>{{ number_format($thread->views_count, 0, ',', '.') }} {{ $thread->views_count === 1 ? 'Aufruf' : 'Aufrufe' }}</span>
                    </span>

                    {{-- 5. Last Post (14px ArrowDown icon + breadcrumb link color; moves to 3-dot menu in Stages B & C) --}}
                    @if ($thread->last_post_id)
                        <a href="{{ $thread->lastPostUrl() }}" class="ov1-bc-link inline-flex items-center gap-[6px] shrink-0 whitespace-nowrap text-sky-700 hover:text-sky-800 hover:underline underline-offset-2 font-medium transition-colors" data-th-meta-item data-th-meta-last-post>
                            <svg class="w-[14px] h-[14px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
                            <span>Letzter Beitrag</span>
                        </a>
                    @endif

                    @if ($thread->is_solved)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[4px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#08734d] text-[11.5px] font-medium shrink-0 whitespace-nowrap" data-th-meta-item>
                            ✓ Gelöst
                        </span>
                        @if ($thread->best_answer_post_id && $thread->bestAnswerPost)
                            <a href="{{ $thread->bestAnswerPost->permalinkUrl() }}" class="inline-flex items-center gap-1 text-[#08734d] hover:underline font-medium shrink-0 whitespace-nowrap" data-th-meta-item>
                                Zur besten Antwort
                            </a>
                        @endif
                    @endif

                    @if ($thread->is_closed)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[4px] bg-[#fee8eb] border border-[#fbc7cf] text-[#be123c] text-[11.5px] font-medium shrink-0 whitespace-nowrap" data-th-meta-item>
                            Geschlossen
                        </span>
                    @endif
                </div>

                {{-- Right: Single Set of 36px Actions (8px icon gaps, 16px before Antworten, flush right) --}}
                <div class="ov1-th-actions" data-th-actions>
                    <div class="ov1-th-icon-group" data-th-icon-group>
                        {{-- Pos 1: Subscribe 36×36px Bell Icon Button --}}
                        @auth
                            <form method="POST" action="{{ route('forum.thread.subscribe', $thread) }}" class="inline-flex m-0" data-th-action-sub>
                                @csrf
                                <button
                                    type="submit"
                                    class="ov1-header-icon-btn ov1-tooltip-trigger {{ $isSubscribed ? 'is-subscribed' : '' }}"
                                    aria-label="{{ $isSubscribed ? 'Abo beenden' : 'Thema abonnieren' }}"
                                    aria-pressed="{{ $isSubscribed ? 'true' : 'false' }}"
                                >
                                    @if ($isSubscribed)
                                        <svg class="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/><path d="m9.5 11 1.7 1.7 3.5-3.5"/></svg>
                                    @else
                                        <svg class="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                                    @endif
                                    <span class="ov1-tooltip-bubble" role="tooltip">{{ $isSubscribed ? 'Abo beenden' : 'Thema abonnieren' }}</span>
                                </button>
                            </form>
                        @endauth

                        {{-- Pos 2: Moderation 36×36px Shield Icon Button (only for permitted moderators) --}}
                        @if ($canModThread)
                            <details class="relative inline-flex ov1-post-more-menu" data-th-action-mod>
                                <summary
                                    class="ov1-header-icon-btn ov1-tooltip-trigger list-none select-none"
                                    aria-label="Moderieren"
                                >
                                    <svg class="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                                    <span class="ov1-tooltip-bubble" role="tooltip">Moderieren</span>
                                </summary>
                                <div class="absolute right-0 top-full mt-1.5 z-40 w-72 max-w-[calc(100vw-24px)] rounded-[6px] bg-white border border-[#e5edf5] p-3.5 space-y-3 text-[12.5px]" style="box-shadow: var(--ov1-shadow-md);">
                                    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-dashed border-[#e5edf5]">
                                        <span class="font-semibold text-[#061b31]">Themen-Moderation</span>
                                        <form method="POST" action="{{ route('mod.thread.close', $thread) }}" class="inline m-0">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-[4px] bg-[#f8fafd] hover:bg-[#f0f9ff] border border-[#d4dee9] hover:border-[#00a6f4] text-[12px] font-medium text-[#061b31] hover:text-sky-700 cursor-pointer">
                                                {{ $thread->is_closed ? 'Öffnen' : 'Schließen' }}
                                            </button>
                                        </form>
                                    </div>

                                    @if ($allBoards->count() > 1)
                                        <form method="POST" action="{{ route('mod.thread.move', $thread) }}" class="space-y-1.5">
                                            @csrf
                                            <label class="block text-[11.5px] font-medium text-[#50617a]">In anderes Forum verschieben:</label>
                                            <div class="flex items-center gap-1.5">
                                                <select name="target_board_id" class="obb-input flex-1 min-w-0 !py-1 !text-[12px]">
                                                    @foreach ($allBoards as $b)
                                                        <option value="{{ $b->id }}" @selected($b->id === $thread->board_id)>{{ $b->title }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="ov1-btn-primary ov1-btn-sm !min-h-[30px] !px-2.5 !text-[12px] shrink-0">OK</button>
                                            </div>
                                        </form>
                                    @endif

                                    @if ($mergeTargets->isNotEmpty())
                                        <form method="POST" action="{{ route('mod.thread.merge', $thread) }}" class="space-y-1.5" onsubmit="return confirm('Dieses Thema in das gewählte Thema zusammenführen?')">
                                            @csrf
                                            <label class="block text-[11.5px] font-medium text-[#50617a]">Mit Thema zusammenführen:</label>
                                            <div class="flex items-center gap-1.5">
                                                <select name="target_thread_id" class="obb-input flex-1 min-w-0 !py-1 !text-[12px]">
                                                    @foreach ($mergeTargets as $mt)
                                                        <option value="{{ $mt->id }}">#{{ $mt->id }} {{ \Illuminate\Support\Str::limit($mt->title, 26) }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="ov1-btn-primary ov1-btn-sm !min-h-[30px] !px-2.5 !text-[12px] shrink-0">OK</button>
                                            </div>
                                        </form>
                                    @endif

                                    <div class="pt-2.5 border-t border-dashed border-[#e5edf5] flex items-center justify-between gap-2">
                                        <span class="text-[11px] text-[#64748d]">In Papierkorb verschieben</span>
                                        <form method="POST" action="{{ route('mod.thread.destroy', $thread) }}" class="inline shrink-0 m-0" onsubmit="return confirm('Komplettes Thema in den Papierkorb verschieben?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="obb-btn-danger !py-1 !px-2.5 !text-[11.5px]">Löschen</button>
                                        </form>
                                    </div>
                                </div>
                            </details>
                        @endif

                        {{-- Pos 3: Weitere Aktionen 36×36px Three-Dots Icon Button (Last Post first in Stages B/C, then Neues Thema, Druckvorschau + narrow overflow) --}}
                        <details class="relative inline-flex ov1-post-more-menu" data-th-action-more>
                            <summary
                                class="ov1-header-icon-btn ov1-tooltip-trigger list-none select-none"
                                aria-label="Weitere Aktionen"
                            >
                                <svg class="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="5" cy="12" r="1.25"/><circle cx="12" cy="12" r="1.25"/><circle cx="19" cy="12" r="1.25"/></svg>
                                <span class="ov1-tooltip-bubble" role="tooltip">Weitere Aktionen</span>
                            </summary>
                            <div class="absolute right-0 top-full mt-1.5 z-40 w-56 max-w-[calc(100vw-24px)] rounded-[6px] bg-white border border-[#e5edf5] py-1.5 text-[13px]" style="box-shadow: var(--ov1-shadow-md);">
                                @if ($thread->last_post_id)
                                    <a href="{{ $thread->lastPostUrl() }}" class="hidden items-center gap-2.5 min-h-[38px] px-3.5 text-[#061b31] hover:bg-[#f0f9ff] hover:text-sky-700 font-medium transition-colors" data-th-menu-last-post>
                                        <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
                                        <span>Letzter Beitrag</span>
                                    </a>
                                @endif

                                @if ($canStartNewThread)
                                    <a href="{{ route('forum.thread.create', $thread->board) }}" class="flex items-center gap-2.5 min-h-[38px] px-3.5 text-[#061b31] hover:bg-[#f0f9ff] hover:text-sky-700 font-medium transition-colors">
                                        <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                                        <span>Neues Thema</span>
                                    </a>
                                @endif

                                <a href="{{ route('forum.thread.print', $thread) }}" target="_blank" rel="noopener" class="flex items-center gap-2.5 min-h-[38px] px-3.5 text-[#061b31] hover:bg-[#f0f9ff] hover:text-sky-700 font-medium transition-colors">
                                    <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                                    <span>Druckvorschau</span>
                                </a>

                                @auth
                                    <form method="POST" action="{{ route('forum.thread.subscribe', $thread) }}" class="hidden m-0" data-th-menu-sub>
                                        @csrf
                                        <button type="submit" class="w-full text-left flex items-center gap-2.5 min-h-[38px] px-3.5 text-[#061b31] hover:bg-[#f0f9ff] hover:text-sky-700 font-medium bg-transparent border-0 cursor-pointer transition-colors">
                                            <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                                            <span>{{ $isSubscribed ? 'Abo beenden' : 'Thema abonnieren' }}</span>
                                        </button>
                                    </form>
                                @endauth

                                @if ($canModThread)
                                    <div class="hidden" data-th-menu-mod>
                                        <div class="my-1 border-t border-dashed border-[#e5edf5]"></div>
                                        <form method="POST" action="{{ route('mod.thread.close', $thread) }}" class="m-0">
                                            @csrf
                                            <button type="submit" class="w-full text-left flex items-center gap-2.5 min-h-[38px] px-3.5 text-[#50617a] hover:bg-[#f0f9ff] hover:text-sky-700 font-medium bg-transparent border-0 cursor-pointer transition-colors">
                                                <span>{{ $thread->is_closed ? 'Thema öffnen' : 'Thema schließen' }}</span>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('mod.thread.destroy', $thread) }}" class="m-0" onsubmit="return confirm('Komplettes Thema in den Papierkorb verschieben?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-full text-left flex items-center gap-2.5 min-h-[38px] px-3.5 text-[#b42331] hover:bg-[#fff5f6] font-medium bg-transparent border-0 cursor-pointer transition-colors">
                                                <span>Thema löschen</span>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </details>
                    </div>

                    {{-- Pos 4: Primary Button "Antworten" with 16px reply arrow (16px gap after icon group) --}}
                    @if ($canReplyThread)
                        @auth
                            <a href="#quick-reply" class="ov1-btn-primary ov1-th-reply-btn">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 17 4 12 9 7"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>
                                <span>Antworten</span>
                            </a>
                        @else
                            <a href="{{ route('login', ['redirect' => request()->fullUrl().'#quick-reply']) }}" class="ov1-btn-primary ov1-th-reply-btn">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 17 4 12 9 7"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>
                                <span>Anmelden zum Antworten</span>
                            </a>
                        @endauth
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Main Posts Workspace (exact 24px gap below Thread Header) --}}
    <section class="flex-1 space-y-4 sm:space-y-5 !mt-0">
        {{-- Optional Poll Card --}}
        @if ($obbFeatures['polls'] && $thread->poll)
            @php
                $poll = $thread->poll;
                $totalVotes = $poll->totalVotes();
                $canVote = auth()->check() && auth()->user()->canPermission('can_vote_polls') && ! $userHasVoted && ! $poll->isClosed();
            @endphp
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="px-5 py-3.5 bg-[#f0f9ff] border-b border-[#dff2fe] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="ov1-mono text-[11px] font-semibold uppercase tracking-[0.06em] text-[#00a6f4]">Umfrage</span>
                        <span class="text-[#bac8da]">·</span>
                        <h2 class="text-[15px] font-semibold text-[#061b31]">{{ $poll->question }}</h2>
                    </div>
                    <span class="ov1-mono text-[12px] text-[#50617a]">{{ $totalVotes }} {{ $totalVotes === 1 ? 'Stimme' : 'Stimmen' }}</span>
                </div>

                <div class="p-5">
                    @if ($canVote)
                        <form method="POST" action="{{ route('forum.poll.vote', $poll) }}" class="space-y-2.5">
                            @csrf
                            @foreach ($poll->options as $opt)
                                <label class="flex items-center gap-2.5 p-3 rounded-[5px] border border-[#e5edf5] hover:border-[#00a6f4] hover:bg-[#f8fafd] cursor-pointer transition-colors">
                                    @if ($poll->is_multiple)
                                        <input type="checkbox" name="options[]" value="{{ $opt->id }}" class="text-[#00a6f4]">
                                    @else
                                        <input type="radio" name="option" value="{{ $opt->id }}" required class="text-[#00a6f4]">
                                    @endif
                                    <span class="text-[14px] font-medium text-[#061b31]">{{ $opt->label }}</span>
                                </label>
                            @endforeach
                            <div class="pt-1">
                                <button type="submit" class="ov1-btn-primary ov1-btn-md">Abstimmen</button>
                            </div>
                        </form>
                    @else
                        <div class="space-y-3">
                            @foreach ($poll->options as $opt)
                                @php $pct = $totalVotes > 0 ? round(($opt->votes_count / $totalVotes) * 100, 1) : 0; @endphp
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-[13.5px]">
                                        <span class="font-medium text-[#061b31]">{{ $opt->label }}</span>
                                        <span class="ov1-mono text-[12px] text-[#50617a]"><strong>{{ $opt->votes_count }}</strong> ({{ $pct }}%)</span>
                                    </div>
                                    <div class="ov1-poll-track h-2.5 w-full rounded-full bg-[#edf2f7] overflow-hidden">
                                        <div class="h-full rounded-full ov1-gradient-bar" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif

        @if ($posts->hasPages())
            <div>
                {{ $posts->links('partials.origin-pagination') }}
            </div>
        @endif

        {{-- Individual Post Cards --}}
        <div class="space-y-4">
            @foreach ($posts as $index => $post)
                @php
                    $postNumber = $postOffset + $index + 1;
                    $rank = $post->user->resolvedRank();
                    $authorAvatar = $post->user->resolvedAvatarUrl();
                    $badgeColor = $avatarColors[$post->user_id % count($avatarColors)];
                    $isIgnored = in_array($post->user_id, $ignoredUserIds, true);
                    $isBookmarked = isset($bookmarkedPostIds[$post->id]);
                    $canEdit = auth()->check() && (auth()->user()->canModerate() || ($post->user_id === auth()->id() && auth()->user()->canPermission('can_edit_own_posts')));
                    $canDelete = auth()->check() && (auth()->user()->canModerate() || ($post->user_id === auth()->id() && auth()->user()->canPermission('can_delete_own_posts')));
                    $userThanked = auth()->check() && $post->thanks->contains('user_id', auth()->id());
                    $embeddedIds = \App\Support\BbCode::embeddedAttachmentIds($post->body);
                    $remainingAttachments = $post->attachments->reject(fn ($a) => in_array($a->id, $embeddedIds, true));
                    $imageAttachments = $remainingAttachments->filter(fn ($a) => $a->isImage());
                    $fileAttachments = $remainingAttachments->reject(fn ($a) => $a->isImage());

                    $userGroup = $post->user->group;
                    $roleTitle = $userGroup?->resolvedSingularTitle();
                    $showRoleBadge = $roleTitle && ($post->user->is_admin || $userGroup?->is_team || $userGroup?->can_access_acp || $userGroup?->can_moderate);
                    $roleCss = $userGroup?->roleCssVars() ?? '';
                @endphp

                @if ($isIgnored)
                    <div class="rounded-[6px] bg-white border border-dashed border-[#d4dee9] px-5 py-3 flex items-center justify-between gap-3 text-[13px] text-[#64748d]">
                        <span>Dieser Beitrag von <strong class="text-[#061b31]">{{ $post->user->name }}</strong> ist ausgeblendet (Ignorier-Liste).</span>
                        <button type="button" onclick="document.getElementById('post-{{ $post->id }}').classList.toggle('hidden')" class="px-3 py-1 rounded-[4px] bg-[#f8fafd] border border-[#d4dee9] text-[#061b31] text-[12px] font-medium cursor-pointer">
                            Trotzdem anzeigen
                        </button>
                    </div>
                @endif

                @php
                    $canReplyHere = ((! $thread->is_closed && ! $thread->board->is_closed) || auth()->user()?->canModerate())
                        && (! auth()->check() || (auth()->user()->canPermission('can_reply') && $thread->board->userCan(auth()->user(), 'can_reply')));
                    $canWarnHere = auth()->check() && auth()->user()->canModerate() && $obbFeatures['warnings'] && ! $post->user->is_admin;
                    $canSplitHere = auth()->check() && auth()->user()->canModerate() && $posts->total() > 1;
                    $guestThreadPageParam = $posts->currentPage() > 1 ? ['page' => $posts->currentPage()] : [];
                    $guestReplyTarget = route('forum.thread', array_merge(['thread' => $thread], $guestThreadPageParam), false).'#quick-reply';
                    $guestQuoteTarget = route('forum.thread', array_merge(['thread' => $thread, 'quote_post' => $post->id], $guestThreadPageParam), false).'#quick-reply';
                @endphp

                <article
                    id="post-{{ $post->id }}"
                    data-post-id="{{ $post->id }}"
                    data-post-author="{{ $post->user->name }}"
                    class="rounded-[6px] bg-white border border-[#e5edf5] overflow-visible {{ $isIgnored ? 'hidden' : '' }}"
                >
                    @php
                        $isBestAnswer = (int) $thread->best_answer_post_id === (int) $post->id;
                        $canManageBestAnswer = $thread->board->allow_best_answer && auth()->check() && (
                            (int) $thread->user_id === (int) auth()->id()
                            || auth()->user()->canModerate()
                            || $thread->board->userCan(auth()->user(), 'can_moderate')
                        );
                        $authorAwards = ($postAuthorAwards ?? collect())->get($post->user_id, collect());
                        $hasRevisions = $post->edited_at && $post->revisions->isNotEmpty() && ($canEdit || auth()->user()?->canModerate());
                        $rankIconUrl = null;
                        if (! empty($rank['icon_path'])) {
                            if (str_starts_with($rank['icon_path'], '/')) {
                                $rankIconUrl = $rank['icon_path'];
                            } elseif (file_exists(public_path($rank['icon_path']))) {
                                $rankIconUrl = asset($rank['icon_path']);
                            }
                        }

                        // Safe external homepage validation (only http/https)
                        $rawHomepage = trim((string) ($post->user->homepage ?? ''));
                        $safeHomepage = ($rawHomepage !== '' && preg_match('#^https?://#i', $rawHomepage) && filter_var($rawHomepage, FILTER_VALIDATE_URL))
                            ? $rawHomepage
                            : null;

                        $canPmAuthor = auth()->check() && $obbFeatures['pm'] && $post->user !== null;
                        $canSearchAuthorPosts = true;
                        $hasUserActions = $canPmAuthor || $safeHomepage !== null || $canSearchAuthorPosts;
                        // Post management overflow menu has at least "Beitragslink kopieren" for every viewer
                        $hasPostMoreActions = true;
                    @endphp
                    {{-- 1. Post Header Bar: Date & Status on left | Management (Bearbeiten, Mehr) + #N on right --}}
                    <header class="px-4 sm:px-5 py-2 {{ $isBestAnswer ? 'bg-[#e6f9ef] border-[#b6f2c7]' : 'bg-[#f8fafd] border-[#e5edf5]' }} border-b rounded-t-[6px] flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            <span class="text-[12.5px] text-[#64748d]">{!! \App\Support\HumanDate::html($post->created_at) !!}</span>
                            @if ($isBestAnswer)
                                <x-status-badge variant="success">✓ Beste Antwort</x-status-badge>
                            @endif
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0 ml-auto">
                            {{-- Bearbeiten (only when permitted; compact icon-only on narrow screens, icon + text on sm+) --}}
                            @if ($canEdit)
                                <a
                                    href="{{ route('forum.post.edit', $post) }}"
                                    class="inline-flex items-center justify-center gap-1.5 min-w-[44px] min-h-[44px] md:min-w-0 md:min-h-[28px] px-2 md:px-2.5 rounded-[4px] bg-white hover:bg-[#f0f9ff] border border-[#d4dee9] hover:border-[#00a6f4] text-[12px] font-medium text-[#061b31] hover:text-[#0069a8] transition-colors"
                                    title="Beitrag bearbeiten"
                                    aria-label="Beitrag bearbeiten"
                                >
                                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                    <span class="hidden sm:inline">Bearbeiten</span>
                                </a>
                            @endif

                            {{-- Mehr-Menü (Weitere Beitragsaktionen) --}}
                            @if ($hasPostMoreActions)
                                <details class="relative inline-flex ov1-post-more-menu" data-post-more-menu>
                                    <summary
                                        title="Weitere Beitragsaktionen"
                                        aria-label="Weitere Beitragsaktionen"
                                        class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] md:min-w-[28px] md:min-h-[28px] rounded-[4px] bg-white hover:bg-[#f0f9ff] border border-[#d4dee9] hover:border-[#00a6f4] text-[#50617a] hover:text-[#0069a8] cursor-pointer list-none select-none transition-colors"
                                    >
                                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
                                    </summary>
                                    <div data-ov1-menu-panel class="absolute right-0 top-full mt-1.5 z-40 w-56 max-w-[calc(100vw-24px)] rounded-[6px] bg-white border border-[#e5edf5] py-1.5 text-[13px]" style="box-shadow: var(--ov1-shadow-md);">
                                        <button
                                            type="button"
                                            onclick="window.ov1CopyPostLink(@js($post->permalinkUrl()), this)"
                                            class="w-full text-left flex items-center gap-2 px-3.5 py-2 text-[#061b31] hover:bg-[#f0f9ff] hover:text-[#0069a8] font-medium bg-transparent border-0 cursor-pointer transition-colors"
                                        >
                                            Beitragslink kopieren
                                        </button>

                                        @auth
                                            <form method="POST" action="{{ route('forum.post.bookmark', $post) }}" class="m-0">
                                                @csrf
                                                <button type="submit" class="w-full text-left flex items-center gap-2 px-3.5 py-2 text-[#061b31] hover:bg-[#f0f9ff] hover:text-[#0069a8] font-medium bg-transparent border-0 cursor-pointer transition-colors">
                                                    {{ $isBookmarked ? 'Lesezeichen entfernen' : 'Lesezeichen speichern' }}
                                                </button>
                                            </form>
                                        @endauth

                                        @if ($hasRevisions)
                                            <a href="{{ route('forum.post.revisions', $post) }}" class="flex items-center gap-2 px-3.5 py-2 text-[#061b31] hover:bg-[#f0f9ff] hover:text-[#0069a8] font-medium transition-colors">
                                                Bearbeitungshistorie ({{ $post->revisions->count() }})
                                            </a>
                                        @endif

                                        @if ($canManageBestAnswer)
                                            @if ($isBestAnswer)
                                                <form method="POST" action="{{ route('forum.thread.best-answer.clear', $thread) }}" class="m-0">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="w-full text-left flex items-center gap-2 px-3.5 py-2 text-[#08734d] hover:bg-[#e6f9ef] font-medium bg-transparent border-0 cursor-pointer transition-colors">
                                                        Beste Antwort entfernen
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('forum.thread.best-answer', [$thread, $post]) }}" class="m-0">
                                                    @csrf
                                                    <button type="submit" class="w-full text-left flex items-center gap-2 px-3.5 py-2 text-[#08734d] hover:bg-[#e6f9ef] font-medium bg-transparent border-0 cursor-pointer transition-colors">
                                                        Als beste Antwort markieren
                                                    </button>
                                                </form>
                                            @endif
                                        @endif

                                        @auth
                                            <button
                                                type="button"
                                                onclick="this.closest('details').removeAttribute('open'); document.getElementById('report-form-{{ $post->id }}').classList.toggle('hidden')"
                                                class="w-full text-left flex items-center gap-2 px-3.5 py-2 text-[#50617a] hover:bg-[#f8fafd] hover:text-[#061b31] font-medium bg-transparent border-0 cursor-pointer transition-colors"
                                            >
                                                Beitrag melden
                                            </button>

                                            @if ($canWarnHere || $canSplitHere)
                                                <div class="my-1 border-t border-dashed border-[#e5edf5]"></div>
                                                @if ($canWarnHere)
                                                    <button
                                                        type="button"
                                                        onclick="this.closest('details').removeAttribute('open'); document.getElementById('warn-form-{{ $post->id }}').classList.toggle('hidden')"
                                                        class="w-full text-left flex items-center gap-2 px-3.5 py-2 text-[#805100] hover:bg-[#fff2d8]/70 font-medium bg-transparent border-0 cursor-pointer transition-colors"
                                                    >
                                                        Verwarnen
                                                    </button>
                                                @endif
                                                @if ($canSplitHere)
                                                    <button
                                                        type="button"
                                                        onclick="this.closest('details').removeAttribute('open'); document.getElementById('split-form-{{ $post->id }}').classList.toggle('hidden')"
                                                        class="w-full text-left flex items-center gap-2 px-3.5 py-2 text-[#50617a] hover:bg-[#f0f9ff] hover:text-[#0069a8] font-medium bg-transparent border-0 cursor-pointer transition-colors"
                                                    >
                                                        Beitrag abtrennen
                                                    </button>
                                                @endif
                                            @endif

                                            @if ($canDelete)
                                                <div class="my-1 border-t border-[#e5edf5]"></div>
                                                <form method="POST" action="{{ route('forum.post.destroy', $post) }}" class="m-0" onsubmit="return confirm('Beitrag in den Papierkorb verschieben?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="w-full text-left flex items-center gap-2 px-3.5 py-2 text-[#b42331] hover:bg-[#fee8eb] font-medium bg-transparent border-0 cursor-pointer transition-colors">
                                                        Beitrag löschen
                                                    </button>
                                                </form>
                                            @endif
                                        @endauth
                                    </div>
                                </details>
                            @endif

                            {{-- Permalink (#N) --}}
                            <a
                                href="{{ $post->permalinkUrl() }}"
                                class="shrink-0 inline-flex items-center justify-center min-h-[28px] px-2 py-0.5 rounded-[4px] bg-white border border-[#e5edf5] hover:border-[#00a6f4] ov1-num text-[11.5px] font-semibold text-[#0069a8] transition-colors"
                                title="Permalink zu Beitrag #{{ $postNumber }}"
                            >#{{ $postNumber }}</a>
                        </div>
                    </header>

                    @php
                        $pbOpts = $postbitOptions ?? \App\Models\Setting::postbitOptions();
                        $showPbAvatar = (bool) ($pbOpts['show_avatar'] ?? true);
                        $showPbRankTitle = (bool) ($pbOpts['show_rank_title'] ?? true);
                        $showPbRankStars = (bool) ($pbOpts['show_rank_stars'] ?? false);
                        $showPbOnline = $showPbAvatar && (bool) ($pbOpts['show_online_status'] ?? true);
                        $showPbAwards = (bool) ($pbOpts['show_awards'] ?? false) && $authorAwards->isNotEmpty();
                        $showPbFields = (bool) ($pbOpts['show_profile_fields'] ?? true);
                        $visibleCustomFields = $showPbFields
                            ? ($postbitCustomFields ?? collect())->filter(fn ($cf) => trim((string) ($post->user->custom_fields[$cf->slug] ?? '')) !== '')
                            : collect();
                    @endphp
                    {{-- Post 2-Column Body: Desktop calm centered profile column | Mobile compact horizontal user header --}}
                    <div class="flex flex-col md:flex-row">
                        <aside class="md:w-[224px] shrink-0 px-4 py-3.5 md:p-5 bg-[#fcfdff] border-b md:border-b-0 md:border-r border-dashed border-[#e5edf5] flex flex-row md:flex-col items-center gap-3 md:gap-0">
                            {{-- 1. Avatar (optional; ~104x104 desktop, 44x44 mobile, with integrated Online dot) --}}
                            @if ($showPbAvatar)
                                <a href="{{ route('members.show', $post->user) }}" class="shrink-0">
                                    <x-avatar
                                        :user="$post->user"
                                        size="postbit"
                                        rounded="md"
                                        :showOnline="$showPbOnline"
                                        onlineBorderClass="border-[#fcfdff] dark:border-[#0f172a]"
                                    />
                                </a>
                            @endif

                            <div class="min-w-0 flex-1 md:flex-none md:w-full md:text-center">
                                {{-- 2. Username (always visible, group color, clean wrap) --}}
                                <div class="{{ $showPbAvatar ? 'md:mt-2' : '' }} min-w-0">
                                    <a
                                        href="{{ route('members.show', $post->user) }}"
                                        class="obb-role-text text-[14.5px] md:text-[15px] font-semibold break-words leading-snug hover:underline"
                                        style="{{ $roleCss }}"
                                        title="{{ $post->user->name }} ({{ $roleTitle ?? 'Mitglied' }}) · {{ number_format($post->user->posts_count, 0, ',', '.') }} Beiträge"
                                    >{{ $post->user->name }}</a>
                                </div>

                                {{-- 3. Exactly ONE visible Rank Title (Team = colored Team-Badge; Regular = subtle text) --}}
                                @if ($showPbRankTitle)
                                    <div class="mt-1 md:mt-1.5 flex flex-wrap md:justify-center items-center gap-x-1.5 gap-y-1">
                                        @if ($showRoleBadge)
                                            <span
                                                class="obb-role-badge inline-flex items-center px-2 py-0.5 rounded-[4px] text-[11px] font-semibold leading-tight break-words"
                                                style="{{ $roleCss }}"
                                            >{{ $roleTitle }}</span>
                                        @else
                                            <span class="text-[12px] font-medium text-[#50617a] leading-snug break-words">{{ $rank['title'] }}</span>
                                        @endif

                                        @if ($showPbFields)
                                            <span class="md:hidden text-[11.5px] text-[#7d8ba4] ov1-num">
                                                · {{ trans_choice('astrabb.posts', (int) $post->user->posts_count, ['formatted' => number_format($post->user->posts_count, 0, ',', '.')]) }}
                                            </span>
                                        @endif
                                    </div>
                                @elseif ($showPbFields)
                                    <div class="md:hidden mt-0.5 text-[11.5px] text-[#7d8ba4] ov1-num">
                                        {{ trans_choice('astrabb.posts', (int) $post->user->posts_count, ['formatted' => number_format($post->user->posts_count, 0, ',', '.')]) }}
                                    </div>
                                @endif

                                {{-- Optional: Rank Stars / Custom Rank Graphic (OFF by default; separate row when enabled) --}}
                                @if ($showPbRankStars && ($rank['stars'] > 0 || $rankIconUrl))
                                    <div class="mt-1 md:mt-1.5 flex items-center md:justify-center gap-0.5 text-[12px] text-[#e8a30b] tracking-wider leading-none" aria-label="{{ $rank['stars'] }} Sterne">
                                        @if ($rankIconUrl)
                                            @for ($s = 0; $s < max(1, (int) $rank['stars']); $s++)
                                                <img src="{{ $rankIconUrl }}" alt="" class="inline h-3.5 w-auto object-contain">
                                            @endfor
                                        @else
                                            @for ($s = 0; $s < $rank['stars']; $s++)&#9733;@endfor
                                        @endif
                                    </div>
                                @endif

                                {{-- Optional: Award Icons (OFF by default; separate centered row only when visible awards exist) --}}
                                @if ($showPbAwards)
                                    <div class="hidden md:flex flex-wrap items-center justify-center gap-1.5 mt-2" aria-label="Auszeichnungen von {{ $post->user->name }}">
                                        @foreach ($authorAwards as $ua)
                                            @if ($ua->award)
                                                <a
                                                    href="{{ route('members.show', $post->user) }}#awards"
                                                    class="inline-flex items-center justify-center w-6 h-6 rounded-full hover:scale-110 transition-transform"
                                                    style="color: {{ $ua->award->color ?: '#00a6f4' }};"
                                                    title="{{ $ua->award->name }}"
                                                    aria-label="Auszeichnung: {{ $ua->award->name }}"
                                                >
                                                    {!! \App\Support\BoardIcons::svg($ua->award->icon ?: 'award', 'w-4 h-4') !!}
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif

                                {{-- 4 & 5. Subtle Divider + Compact Left/Right Profile Information (Desktop; omitted completely when disabled) --}}
                                @if ($showPbFields)
                                    <div class="hidden md:block w-full mt-3 pt-3 border-t border-dashed border-[#e5edf5] text-[12px] text-[#64748d] space-y-1 text-left">
                                        <div class="flex justify-between gap-2">
                                            <span class="shrink-0">Mitglied seit</span>
                                            <span class="ov1-num text-[#273951] font-medium">{{ $post->user->created_at->format('d.m.Y') }}</span>
                                        </div>
                                        <div class="flex justify-between gap-2">
                                            <span class="shrink-0">Beiträge</span>
                                            <span class="ov1-num text-[#061b31] font-semibold">{{ number_format($post->user->posts_count, 0, ',', '.') }}</span>
                                        </div>
                                        @if (filled($post->user->location))
                                            <div class="flex justify-between gap-2">
                                                <span class="shrink-0">Herkunft</span>
                                                <span class="text-[#273951] font-medium truncate max-w-[115px] text-right" title="{{ $post->user->location }}">{{ $post->user->location }}</span>
                                            </div>
                                        @endif
                                        @foreach ($visibleCustomFields as $cf)
                                            @php $cfVal = trim((string) ($post->user->custom_fields[$cf->slug] ?? '')); @endphp
                                            <div class="flex justify-between gap-2">
                                                <span class="truncate">{{ $cf->name }}</span>
                                                <span class="text-[#273951] font-medium truncate max-w-[115px] text-right" title="{{ $cfVal }}">{{ $cfVal }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- 2. Desktop User Actions (centered, borderless outline icons at bottom of profile column) --}}
                                @if ($hasUserActions)
                                    <div class="hidden md:flex items-center justify-center gap-1.5 mt-3 pt-2.5 border-t border-dashed border-[#e5edf5]" aria-label="Benutzeraktionen für {{ $post->user->name }}">
                                        @if ($canPmAuthor)
                                            <a
                                                href="{{ route('pm.create', ['to' => $post->user->name]) }}"
                                                class="inline-flex items-center justify-center w-8 h-8 rounded-[5px] text-[#64748d] hover:text-[#0069a8] hover:bg-[#f0f9ff] focus-visible:outline-2 focus-visible:outline-[#0069a8] transition-colors"
                                                title="Private Nachricht senden"
                                                aria-label="Private Nachricht an {{ $post->user->name }} senden"
                                            >
                                                <svg class="w-[15px] h-[15px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                                            </a>
                                        @endif
                                        @if ($safeHomepage)
                                            <a
                                                href="{{ $safeHomepage }}"
                                                target="_blank"
                                                rel="noopener noreferrer ugc"
                                                class="inline-flex items-center justify-center w-8 h-8 rounded-[5px] text-[#64748d] hover:text-[#0069a8] hover:bg-[#f0f9ff] focus-visible:outline-2 focus-visible:outline-[#0069a8] transition-colors"
                                                title="Website besuchen"
                                                aria-label="Website von {{ $post->user->name }} besuchen"
                                            >
                                                <svg class="w-[15px] h-[15px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                                            </a>
                                        @endif
                                        @if ($canSearchAuthorPosts)
                                            <a
                                                href="{{ route('search.index', ['author' => $post->user->name]) }}"
                                                class="inline-flex items-center justify-center w-8 h-8 rounded-[5px] text-[#64748d] hover:text-[#0069a8] hover:bg-[#f0f9ff] focus-visible:outline-2 focus-visible:outline-[#0069a8] transition-colors"
                                                title="Beiträge des Benutzers ansehen"
                                                aria-label="Beiträge von {{ $post->user->name }} ansehen"
                                            >
                                                <svg class="w-[15px] h-[15px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8"/><path d="M8 13h5"/></svg>
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            {{-- Mobile User Actions Menu (compact touch-friendly dropdown distinct from Post More menu) --}}
                            @if ($hasUserActions)
                                <details class="md:hidden relative shrink-0 ml-auto ov1-post-more-menu" data-user-actions-menu>
                                    <summary
                                        class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded-[5px] text-[#64748d] hover:text-[#0069a8] hover:bg-[#f0f9ff] cursor-pointer list-none select-none transition-colors"
                                        title="Benutzeraktionen"
                                        aria-label="Benutzeraktionen für {{ $post->user->name }}"
                                    >
                                        <svg class="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    </summary>
                                    <div data-ov1-menu-panel class="absolute right-0 top-full mt-1.5 z-40 w-52 max-w-[calc(100vw-24px)] rounded-[6px] bg-white border border-[#e5edf5] py-1.5 text-[13px]" style="box-shadow: var(--ov1-shadow-md);">
                                        @if ($canPmAuthor)
                                            <a href="{{ route('pm.create', ['to' => $post->user->name]) }}" class="flex items-center gap-2.5 px-3.5 py-2 text-[#061b31] hover:bg-[#f0f9ff] hover:text-[#0069a8] font-medium transition-colors">
                                                <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                                                <span>Private Nachricht</span>
                                            </a>
                                        @endif
                                        @if ($safeHomepage)
                                            <a href="{{ $safeHomepage }}" target="_blank" rel="noopener noreferrer ugc" class="flex items-center gap-2.5 px-3.5 py-2 text-[#061b31] hover:bg-[#f0f9ff] hover:text-[#0069a8] font-medium transition-colors">
                                                <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                                                <span>Website besuchen</span>
                                            </a>
                                        @endif
                                        @if ($canSearchAuthorPosts)
                                            <a href="{{ route('search.index', ['author' => $post->user->name]) }}" class="flex items-center gap-2.5 px-3.5 py-2 text-[#061b31] hover:bg-[#f0f9ff] hover:text-[#0069a8] font-medium transition-colors">
                                                <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8"/><path d="M8 13h5"/></svg>
                                                <span>Beiträge ansehen</span>
                                            </a>
                                        @endif
                                    </div>
                                </details>
                            @endif
                        </aside>

                        {{-- Right Post Content Area --}}
                        <div class="flex-1 min-w-0 p-5 sm:p-6 flex flex-col justify-between">
                            <div>
                                {{-- Inline Mod / Report / Warn Forms --}}
                                @auth
                                    @if (auth()->user()->canModerate() && $posts->total() > 1)
                                        <form id="split-form-{{ $post->id }}" method="POST" action="{{ route('mod.post.split', $post) }}" class="hidden mb-4 p-3 rounded-[5px] bg-[#f8fafd] border border-[#e5edf5] flex flex-wrap items-center gap-2">
                                            @csrf
                                            <span class="text-[12.5px] font-semibold text-[#061b31]">In neues Thema abtrennen:</span>
                                            <input type="text" name="new_title" required placeholder="Neuer Thementitel…" class="obb-input flex-1 min-w-[180px] !py-1.5">
                                            <button type="submit" class="ov1-btn-primary ov1-btn-sm">Abtrennen</button>
                                        </form>
                                    @endif

                                    <form id="report-form-{{ $post->id }}" method="POST" action="{{ route('forum.post.report', $post) }}" class="hidden mb-4 p-3 rounded-[5px] bg-[#fff5f6] border border-[#f9c2cb] space-y-2">
                                        @csrf
                                        <div class="text-[12.5px] font-semibold text-[#be123c]">Beitrag einem Moderator melden:</div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <input type="text" name="reason" required placeholder="Grund der Meldung (z. B. Spam, Regelverstoß)…" class="obb-input flex-1 min-w-[200px] !py-1.5">
                                            <button type="submit" class="px-3 py-1.5 rounded-[4px] bg-[#d8351e] hover:bg-[#b91c1c] text-white text-[12.5px] font-medium cursor-pointer">Meldung absenden</button>
                                        </div>
                                    </form>
                                    @if (auth()->user()->canModerate() && $obbFeatures['warnings'] && ! $post->user->is_admin)
                                        <form id="warn-form-{{ $post->id }}" method="POST" action="{{ route('mod.post.warn', $post) }}" class="hidden mb-4 p-3 rounded-[5px] bg-[#fffcf2] border border-[#f9b900]/45 space-y-2">
                                            @csrf
                                            <div class="text-[12.5px] font-semibold text-[#8a5200]">Mitglied {{ $post->user->name }} verwarnen:</div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <input type="text" name="reason" required placeholder="Grund der Verwarnung…" class="obb-input flex-1 min-w-[180px] !py-1.5">
                                                <select name="points" class="obb-input !py-1.5 w-28">
                                                    <option value="1">1 Punkt</option>
                                                    <option value="2">2 Punkte</option>
                                                    <option value="3">3 Punkte</option>
                                                    <option value="5">5 Punkte</option>
                                                </select>
                                                <select name="expires_days" class="obb-input !py-1.5 w-28">
                                                    <option value="14">14 Tage</option>
                                                    <option value="30" selected>30 Tage</option>
                                                    <option value="90">90 Tage</option>
                                                    <option value="0">Dauerhaft</option>
                                                </select>
                                                <button type="submit" class="px-3 py-1.5 rounded-[4px] bg-[#d97706] hover:bg-[#b45309] text-white text-[12.5px] font-medium cursor-pointer">Verwarnen</button>
                                            </div>
                                        </form>
                                    @endif
                                @endauth

                                {{-- Message Text (16px readable typography + Select-to-Quote target) --}}
                                <div class="ov1-post-body text-[15.5px] sm:text-[16px] text-[#061b31] leading-[1.68] min-h-[40px] break-words" data-author="{{ $post->user->name }}">
                                    {!! \App\Support\BbCode::render($post->body, $post->parse_bbcode, $post->parse_smilies, $post->attachments) !!}
                                </div>

                                {{-- Attached Images --}}
                                @if ($imageAttachments->isNotEmpty())
                                    <div class="mt-4 p-3.5 rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] space-y-2">
                                        <div class="ov1-mono text-[11px] font-semibold uppercase tracking-wider text-[#64748d]">Angehängte Bilder</div>
                                        <div class="flex flex-wrap gap-3">
                                            @foreach ($imageAttachments as $att)
                                                <div class="rounded-[5px] bg-white border border-[#e5edf5] p-2 max-w-full">
                                                    <a href="{{ $att->previewUrl() }}" target="_blank" rel="noopener noreferrer" title="{{ $att->original_name }} öffnen">
                                                        <img src="{{ $att->previewUrl() }}" alt="{{ $att->original_name }}" class="max-w-full max-h-[340px] block object-contain rounded-[3px]" loading="lazy">
                                                    </a>
                                                    <div class="mt-1.5 pt-1.5 border-t border-[#e5edf5] text-[12px] flex items-center justify-between gap-2">
                                                        <a href="{{ route('attachments.download', $att) }}" class="font-medium text-[#00a6f4] hover:underline truncate max-w-[200px]">{{ $att->original_name }}</a>
                                                        <span class="ov1-mono text-[11px] text-[#64748d] shrink-0">{{ $att->humanSize() }}</span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- File Attachments --}}
                                @if ($fileAttachments->isNotEmpty())
                                    <div class="mt-4 p-3.5 rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] space-y-1.5">
                                        <div class="ov1-mono text-[11px] font-semibold uppercase tracking-wider text-[#64748d]">Dateianhänge</div>
                                        @foreach ($fileAttachments as $att)
                                            <div class="text-[13px] flex items-center gap-2">
                                                <a href="{{ route('attachments.download', $att) }}" class="font-medium text-[#00a6f4] hover:underline">{{ $att->original_name }}</a>
                                                <span class="ov1-mono text-[11px] text-[#64748d]">({{ $att->humanSize() }} · {{ $att->downloads_count }} Downloads)</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Edit Note + Expandable Edit History --}}
                                @if ($post->edited_at)
                                    <div class="mt-4 text-[12px] text-[#64748d] flex flex-wrap items-center gap-2">
                                        <span class="italic">
                                            Zuletzt bearbeitet {!! \App\Support\HumanDate::html($post->edited_at) !!}@if ($post->editedBy) von <strong class="text-[#50617a]">{{ $post->editedBy->name }}</strong>@endif.@if ($post->edit_reason) Grund: {{ $post->edit_reason }}@endif
                                        </span>
                                        @if ($post->revisions->isNotEmpty() && ($canEdit || auth()->user()?->canModerate()))
                                            <button
                                                type="button"
                                                onclick="document.getElementById('rev-history-{{ $post->id }}').classList.toggle('hidden')"
                                                class="text-[#0069a8] hover:underline font-medium bg-transparent border-0 p-0 cursor-pointer"
                                            >Verlauf ({{ $post->revisions->count() }})</button>
                                            <a href="{{ route('forum.post.revisions', $post) }}" class="text-[#64748d] hover:text-[#0069a8] hover:underline">
                                                Vollansicht
                                            </a>
                                        @endif
                                    </div>

                                    @if ($post->revisions->isNotEmpty() && ($canEdit || auth()->user()?->canModerate()))
                                        <div id="rev-history-{{ $post->id }}" class="hidden mt-2.5 rounded-[6px] border border-[#e5edf5] bg-[#f8fafd] p-3.5 space-y-2.5 text-[12.5px]">
                                            <div class="ov1-mono text-[10.5px] font-semibold uppercase tracking-wider text-[#50617a]">Bearbeitungsverlauf</div>
                                            @foreach ($post->revisions as $rev)
                                                <div class="rounded-[5px] bg-white border border-[#e5edf5] p-3">
                                                    <div class="text-[11.5px] text-[#64748d] flex items-center justify-between gap-2 pb-1.5 mb-1.5 border-b border-dashed border-[#e5edf5]">
                                                        <span>Vorherige Fassung · {{ $rev->editor?->name ?? 'System' }}</span>
                                                        <span>{!! \App\Support\HumanDate::html($rev->created_at) !!}</span>
                                                    </div>
                                                    <div class="text-[13px] text-[#273951] whitespace-pre-wrap break-words">{{ $rev->old_body }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                @endif
                            </div>

                            {{-- Bottom Stack: Signature + Compact Bedankomat cleanly anchored above Post Footer --}}
                            @php
                                $hasSignature = $post->show_signature && $post->user->signature;
                                $hasThanks = $obbFeatures['thanks'] && $post->thanks->isNotEmpty();
                            @endphp
                            @if ($hasSignature || $hasThanks)
                                <div class="mt-5 space-y-3">
                                    @if ($hasSignature)
                                        <div class="pt-3 border-t border-dashed border-[#e5edf5] text-[12.5px] text-[#64748d]">
                                            {!! \App\Support\BbCode::render($post->user->signature) !!}
                                        </div>
                                    @endif

                                    @if ($hasThanks)
                                        @php $thanksCount = $post->thanks->count(); @endphp
                                        <div class="{{ $hasSignature ? 'pt-2.5 border-t border-dashed border-[#e5edf5]' : 'pt-3 border-t border-dashed border-[#e5edf5]' }}">
                                            <button
                                                type="button"
                                                onclick="document.getElementById('thanks-list-{{ $post->id }}').classList.toggle('hidden')"
                                                class="inline-flex items-center gap-2.5 px-3 py-1.5 rounded-full bg-[#f8fafd] hover:bg-[#f0f9ff] border border-[#e5edf5] hover:border-[#b8e6fe] text-[12.5px] text-[#50617a] cursor-pointer transition-colors"
                                            >
                                                <span class="flex -space-x-1.5">
                                                    @foreach ($post->thanks->take(4) as $th)
                                                        @php $thAv = $th->user?->resolvedAvatarUrl(); @endphp
                                                        @if ($thAv)
                                                            <img src="{{ $thAv }}" alt="{{ $th->user->name }}" class="w-5 h-5 rounded-full object-cover ring-2 ring-white">
                                                        @else
                                                            <span class="w-5 h-5 rounded-full bg-[#00a6f4] text-white text-[9px] font-semibold flex items-center justify-center ring-2 ring-white">
                                                                {{ strtoupper(mb_substr($th->user->name, 0, 1)) }}
                                                            </span>
                                                        @endif
                                                    @endforeach
                                                </span>
                                                <span>
                                                    👍 <strong class="font-semibold text-[#061b31]">{{ $thanksCount }} {{ $thanksCount === 1 ? 'Mitglied bedankt' : 'Mitglieder bedanken' }}</strong> sich bei {{ $post->user->name }}
                                                </span>
                                            </button>

                                            <div id="thanks-list-{{ $post->id }}" class="hidden mt-2 px-3.5 py-2 rounded-[5px] bg-[#f8fafd] border border-[#e5edf5] text-[12.5px] text-[#50617a]">
                                                @foreach ($post->thanks as $th)
                                                    <a href="{{ route('members.show', $th->user) }}" class="obb-role-text font-medium hover:underline" style="{{ $th->user?->group?->roleCssVars() ?? '' }}">{{ $th->user->name }}</a>@if (! $loop->last), @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- 3. Post Interaction Footer (ONLY post interactions: Bedanken, Zitieren, Mehrfachzitat icon) --}}
                    @php
                        $showThanksBtn = $obbFeatures['thanks'] && auth()->check() && $post->user_id !== auth()->id();
                        $showFooterInteractions = $showThanksBtn || $canReplyHere;
                    @endphp
                    @if ($showFooterInteractions)
                        <footer class="px-4 sm:px-5 py-2 bg-[#f8fafd]/80 border-t border-[#e5edf5] rounded-b-[6px] flex flex-wrap items-center justify-end gap-1.5">
                            {{-- 1. Bedanken --}}
                            @if ($showThanksBtn)
                                <form method="POST" action="{{ route('forum.post.thanks', $post) }}" class="inline m-0">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 min-h-[44px] md:min-h-[32px] px-2.5 rounded-[4px] {{ $userThanked ? 'bg-[#f0f9ff] border-[#00a6f4] text-[#0069a8]' : 'bg-white border-[#d4dee9] text-[#50617a] hover:border-[#00a6f4] hover:text-[#0069a8]' }} border text-[12px] font-medium cursor-pointer transition-colors">
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="{{ $userThanked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 10v12"/><path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/></svg>
                                        <span>{{ $userThanked ? 'Bedankt' : 'Bedanken' }}@if ($post->thanks->isNotEmpty()) ({{ $post->thanks->count() }})@endif</span>
                                    </button>
                                </form>
                            @endif

                            {{-- 2. Zitieren & 3. Mehrfachzitat (icon-only compact button) --}}
                            @if ($canReplyHere)
                                @auth
                                    <button
                                        type="button"
                                        onclick="window.ov1QuoteSingle(@js($post->user->name), @js($post->body), {{ $postNumber }})"
                                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] md:min-h-[32px] px-2.5 rounded-[4px] bg-white hover:bg-[#f0f9ff] border border-[#d4dee9] hover:border-[#00a6f4] text-[12px] font-medium text-[#061b31] hover:text-[#0069a8] cursor-pointer transition-colors"
                                    >
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V21z"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3z"/></svg>
                                        <span>Zitieren</span>
                                    </button>

                                    <button
                                        type="button"
                                        data-mq-btn="{{ $post->id }}"
                                        aria-pressed="false"
                                        onclick="window.ov1ToggleMultiQuote({{ $post->id }}, @js($post->user->name), @js($post->body), {{ $postNumber }}, this)"
                                        class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] md:min-w-[32px] md:min-h-[32px] px-2 rounded-[4px] bg-white hover:bg-[#f0f9ff] border border-[#d4dee9] hover:border-[#00a6f4] text-[#50617a] hover:text-[#0069a8] cursor-pointer transition-colors"
                                        title="Mehrfachzitat"
                                        aria-label="Mehrfachzitat"
                                    >
                                        {{-- Combined Plus + Quote icon (default state) --}}
                                        <svg data-mq-icon-add class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 7h6"/><path d="M6 4v6"/>
                                            <path d="M14 10h5v4a3 3 0 0 1-3 3h-1"/><path d="M6 14h5v4a3 3 0 0 1-3 3H7"/>
                                        </svg>
                                        {{-- Combined Check + Quote icon (selected state) --}}
                                        <svg data-mq-icon-check class="hidden w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="3 7 6 10 11 4"/>
                                            <path d="M14 10h5v4a3 3 0 0 1-3 3h-1"/><path d="M6 14h5v4a3 3 0 0 1-3 3H7"/>
                                        </svg>
                                    </button>
                                @else
                                    <a href="{{ route('login', ['redirect' => $guestReplyTarget]) }}" class="inline-flex items-center justify-center min-h-[44px] md:min-h-[32px] px-2.5 rounded-[4px] bg-white hover:bg-[#f0f9ff] border border-[#d4dee9] hover:border-[#00a6f4] text-[12px] font-medium text-[#061b31] hover:text-[#0069a8] whitespace-nowrap transition-colors">Zum Antworten anmelden</a>
                                    <a href="{{ route('login', ['redirect' => $guestQuoteTarget]) }}" class="inline-flex items-center justify-center min-h-[44px] md:min-h-[32px] px-2.5 rounded-[4px] bg-white hover:bg-[#f0f9ff] border border-[#d4dee9] hover:border-[#00a6f4] text-[12px] font-medium text-[#061b31] hover:text-[#0069a8] whitespace-nowrap transition-colors">Zum Zitieren anmelden</a>
                                @endauth
                            @endif
                        </footer>
                    @endif
                </article>
            @endforeach
        </div>

        @if ($posts->hasPages())
            <div>
                {{ $posts->links('partials.origin-pagination') }}
            </div>
        @endif

        {{-- 3. Quick Reply Card (Auto-Save Drafts + Live Preview + Drag&Drop/Paste Images) --}}
        @if ((! $thread->is_closed && ! $thread->board->is_closed) || auth()->user()?->canModerate())
            <div id="quick-reply">
                @auth
                    @if (auth()->user()->canPermission('can_reply'))
                        <form method="POST" action="{{ route('forum.post.store', $thread) }}" enctype="multipart/form-data" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                            @csrf
                            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
                                <h2 class="text-[15px] font-semibold text-[#061b31]">Schnellantwort</h2>
                                <span class="ov1-mono text-[11px] text-[#64748d]">BBCode, Smilies &amp; Drag-and-Drop-Bilder aktiv</span>
                            </div>

                            <div class="p-5 space-y-4">
                                <div id="ov1-quote-status" role="status" aria-live="polite" class="hidden rounded-[5px] bg-[#f0f9ff] border border-[#dff2fe] px-3.5 py-2 text-[12.5px] text-[#061b31] flex items-center justify-between gap-2">
                                    <span id="ov1-quote-status-text"></span>
                                    <button type="button" onclick="document.getElementById('ov1-quote-status').classList.add('hidden')" class="text-[#64748d] hover:text-[#061b31] bg-transparent border-0 p-0 cursor-pointer text-[12px]" aria-label="Hinweis schließen">✕</button>
                                </div>

                                <div>
                                    <x-astra-editor
                                        id="reply-body"
                                        name="body"
                                        :value="old('body', '')"
                                        :rows="6"
                                        :required="true"
                                        toolset="forum"
                                        :showPreview="true"
                                        :draftKey="'thread_'.$thread->id"
                                        :attachInputId="$thread->board->allow_attachments ? 'reply-attachments' : null"
                                        placeholder="Schreibe deine Antwort …"
                                    />
                                </div>

                                @if ($thread->board->allow_attachments && auth()->user()->canPermission('can_upload_attachments'))
                                    <div>
                                        <label for="reply-attachments" class="block text-[12.5px] font-medium text-[#50617a] mb-1">Weitere Dateianhänge (optional)</label>
                                        <input id="reply-attachments" type="file" name="attachments[]" multiple class="obb-input w-full">
                                    </div>
                                @endif

                                <div class="flex justify-end pt-1">
                                    <button type="submit" class="ov1-btn-primary ov1-btn-md">
                                        Antwort absenden
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endif
                @else
                    @php
                        $guestBottomRedirect = route('forum.thread', array_filter(['thread' => $thread, 'page' => $posts->currentPage() > 1 ? $posts->currentPage() : null]), false).'#quick-reply';
                    @endphp
                    <div class="rounded-[6px] bg-white border border-[#e5edf5] px-5 py-5 text-center text-[14px] text-[#50617a] flex flex-col sm:flex-row items-center justify-center gap-3">
                        <span>Du möchtest mitdiskutieren?</span>
                        <a href="{{ route('login', ['redirect' => $guestBottomRedirect]) }}" class="ov1-btn-primary ov1-btn-sm">Anmelden zum Antworten</a>
                    </div>
                @endauth
            </div>
        @endif

        {{-- 4. Bottom Jump Bar & Thread Rating (Zero overflow at 320px/360px!) --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 text-[13px] w-full lg:w-auto min-w-0">
                    <label for="obb-jump-board" class="font-medium text-[#50617a] shrink-0">Gehe zu:</label>
                    <select id="obb-jump-board" class="obb-input min-w-0 flex-1 sm:flex-initial sm:max-w-[260px] max-w-full !py-1.5 !text-[13px]">
                        @foreach ($jumpBoards as $cat)
                            @if ($cat->children->isNotEmpty())
                                <optgroup label="{{ $cat->title }}">
                                    @foreach ($cat->children as $jb)
                                        <option value="{{ route('forum.board', $jb) }}" @selected($jb->id === $thread->board_id)>— {{ $jb->title }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    <button type="button" onclick="const s = document.getElementById('obb-jump-board'); if (s && s.value) window.location.href = s.value;" class="ov1-btn-secondary ov1-btn-sm shrink-0">Los</button>
                </div>

                @if ($obbFeatures['thread_ratings'])
                    <div class="flex flex-wrap items-center gap-2 text-[13px]">
                        <span class="text-[#50617a] font-medium">Thema bewerten:</span>
                        @auth
                            <form method="POST" action="{{ route('forum.thread.rate', $thread) }}" class="inline-flex items-center rounded-[4px] border border-[#e5edf5] overflow-hidden divide-x divide-[#e5edf5]">
                                @csrf
                                @for ($r = 1; $r <= 10; $r++)
                                    <label class="px-2.5 py-1 cursor-pointer select-none text-[12px] ov1-mono font-medium transition-colors {{ (int) $userRating === $r ? 'bg-[#00a6f4] text-white' : 'bg-[#f8fafd] hover:bg-[#f0f9ff] text-[#061b31]' }}" title="Bewertung: {{ $r }} von 10">
                                        <input type="radio" name="rating" value="{{ $r }}" onchange="this.form.submit()" @checked((int) $userRating === $r) class="sr-only">
                                        {{ $r }}
                                    </label>
                                @endfor
                            </form>
                        @else
                            <span class="ov1-mono text-[12px] text-[#64748d]">
                                @if ($thread->rating_count > 0)
                                    ★ {{ number_format((float) $thread->rating_avg, 1, ',', '.') }}/10 ({{ $thread->rating_count }})
                                @else
                                    Noch keine Bewertungen
                                @endif
                            </span>
                        @endauth
                        @if ($thread->rating_count > 0 && auth()->check())
                            <span class="ov1-mono text-[12px] text-[#64748d]">Ø {{ number_format((float) $thread->rating_avg, 1, ',', '.') }}/10 ({{ $thread->rating_count }})</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Select-to-Quote Tooltip --}}
    <button
        type="button"
        id="ov1-select-quote-btn"
        class="hidden fixed z-50 px-3 py-1.5 rounded-full bg-[#061b31] hover:bg-[#00a6f4] text-white text-[12px] font-semibold cursor-pointer border border-white/15"
        style="box-shadow: 0 8px 20px rgba(6, 27, 49, 0.25);"
    >❝ Auswahl zitieren</button>

    <script>
        (function() {
            function announceQuote(message) {
                var box = document.getElementById('ov1-quote-status');
                var txt = document.getElementById('ov1-quote-status-text');
                if (box && txt) {
                    txt.textContent = message;
                    box.classList.remove('hidden');
                }
            }

            window.ov1QuoteSingle = function(author, body, postNumber) {
                var ta = document.getElementById('reply-body');
                if (!ta) return;
                var quoteText = '[quote=' + author + ']' + body + '[/quote]\n';
                var existing = ta.value;
                if (existing.trim() !== '') {
                    ta.value = existing.replace(/\s+$/, '') + '\n\n' + quoteText;
                } else {
                    ta.value = quoteText;
                }
                ta.dispatchEvent(new Event('input'));
                ta.focus();
                ta.setSelectionRange(ta.value.length, ta.value.length);
                ta.scrollIntoView({ behavior: 'smooth', block: 'center' });
                announceQuote(
                    postNumber
                        ? 'Zitat aus Beitrag #' + postNumber + ' von ' + author + ' wurde in den Editor eingefügt.'
                        : 'Zitat von ' + author + ' wurde in den Editor eingefügt.'
                );
            };

            @if (!empty($pendingQuote))
                (function() {
                    var pq = @json($pendingQuote);
                    var ta = document.getElementById('reply-body');
                    if (!ta || !pq || !pq.id) return;

                    // Clean quote_post from URL immediately so reload/back never re-applies it
                    try {
                        var url = new URL(window.location.href);
                        if (url.searchParams.has('quote_post')) {
                            url.searchParams.delete('quote_post');
                            window.history.replaceState(null, '', url.pathname + url.search + url.hash);
                        }
                    } catch (e) {}

                    var appliedKey = 'obb_applied_quote_' + @json($thread->id) + '_' + pq.id;
                    try {
                        if (sessionStorage.getItem(appliedKey) === '1') {
                            return;
                        }
                        sessionStorage.setItem(appliedKey, '1');
                    } catch (e) {}

                    var quoteText = '[quote=' + pq.author + ']' + pq.body + '[/quote]\n';
                    if (ta.value.indexOf(quoteText) === -1) {
                        var existing = ta.value;
                        if (existing.trim() !== '') {
                            ta.value = existing.replace(/\s+$/, '') + '\n\n' + quoteText;
                        } else {
                            ta.value = quoteText;
                        }
                        ta.dispatchEvent(new Event('input'));
                    }
                    announceQuote('Zitat aus Beitrag #' + pq.number + ' von ' + pq.author + ' wurde nach der Anmeldung im Editor bereitgestellt.');
                    setTimeout(function() {
                        ta.focus();
                        ta.setSelectionRange(ta.value.length, ta.value.length);
                    }, 120);
                })();
            @endif

            // Select-to-Quote tooltip inside any post body
            var sqBtn = document.getElementById('ov1-select-quote-btn');
            var pendingQuote = null;

            document.addEventListener('mouseup', function() {
                if (!sqBtn || !document.getElementById('reply-body')) return;
                var sel = window.getSelection();
                var text = sel ? sel.toString().trim() : '';
                if (!text || text.length < 3 || !sel.rangeCount) {
                    sqBtn.classList.add('hidden');
                    pendingQuote = null;
                    return;
                }
                var range = sel.getRangeAt(0);
                var container = range.commonAncestorContainer;
                var el = container.nodeType === 1 ? container : container.parentElement;
                var postBody = el ? el.closest('.ov1-post-body') : null;
                if (!postBody) {
                    sqBtn.classList.add('hidden');
                    pendingQuote = null;
                    return;
                }
                var rect = range.getBoundingClientRect();
                pendingQuote = {
                    author: postBody.getAttribute('data-author') || 'Mitglied',
                    text: text
                };
                sqBtn.style.left = Math.max(12, Math.min(window.innerWidth - 170, rect.left + rect.width / 2 - 75)) + 'px';
                sqBtn.style.top = Math.max(12, rect.top - 42) + 'px';
                sqBtn.classList.remove('hidden');
            });

            if (sqBtn) {
                sqBtn.addEventListener('mousedown', function(e) {
                    e.preventDefault();
                    if (pendingQuote) {
                        window.ov1QuoteSingle(pendingQuote.author, pendingQuote.text);
                    }
                    sqBtn.classList.add('hidden');
                    pendingQuote = null;
                    window.getSelection()?.removeAllRanges();
                });
            }

            // Independent Meta + Actions Stage Engine (Stages A / B / C; flicker-free, title-independent)
            (function() {
                var head = document.getElementById('ov1-thread-head');
                if (!head) return;
                var grid = head.querySelector('.ov1-th-grid');
                var titleGroup = head.querySelector('[data-th-title-group]');
                var prefixEl = head.querySelector('[data-th-prefix]');
                var bar = head.querySelector('[data-th-bar]');
                var metaEl = head.querySelector('[data-th-meta]');
                var actionsEl = head.querySelector('[data-th-actions]');
                if (!grid || !titleGroup || !bar || !metaEl || !actionsEl) return;

                var modBtn = actionsEl.querySelector('[data-th-action-mod]');
                var subBtn = actionsEl.querySelector('[data-th-action-sub]');
                var moreBtn = actionsEl.querySelector('[data-th-action-more]');
                var replyBtn = actionsEl.querySelector('.ov1-th-reply-btn');
                var menuLastPost = actionsEl.querySelector('[data-th-menu-last-post]');
                var menuMod = actionsEl.querySelector('[data-th-menu-mod]');
                var menuSub = actionsEl.querySelector('[data-th-menu-sub]');
                var metaLastPost = metaEl.querySelector('[data-th-meta-last-post]');
                var hasLastPost = !!(metaLastPost && menuLastPost);

                // Inert offscreen mirror to measure single-line metadata widths without duplicate IDs or focusable elements
                var metaMirror = document.createElement('div');
                metaMirror.setAttribute('aria-hidden', 'true');
                metaMirror.setAttribute('inert', '');
                metaMirror.style.cssText = 'position:fixed;top:-9999px;left:-9999px;visibility:hidden;pointer-events:none;display:inline-flex;flex-wrap:nowrap;align-items:center;gap:16px;white-space:nowrap;margin:0;padding:0;border:0;';
                document.body.appendChild(metaMirror);

                function sanitizeCloneNode(node) {
                    if (node.nodeType === 1) {
                        var tag = node.tagName.toLowerCase();
                        var clone = tag === 'a' ? document.createElement('span') : node.cloneNode(false);
                        if (tag === 'a') {
                            clone.className = node.className;
                            if (node.hasAttribute('data-th-meta-last-post')) {
                                clone.setAttribute('data-th-mirror-last-post', '1');
                            }
                        } else {
                            clone.removeAttribute('id');
                            clone.removeAttribute('href');
                            clone.removeAttribute('tabindex');
                            if (node.hasAttribute('data-th-meta-last-post')) {
                                clone.setAttribute('data-th-mirror-last-post', '1');
                            }
                        }
                        clone.style.display = 'inline-flex';
                        for (var c = 0; c < node.childNodes.length; c++) {
                            clone.appendChild(sanitizeCloneNode(node.childNodes[c]));
                        }
                        return clone;
                    }
                    return node.cloneNode(true);
                }

                function rebuildMetaMirror() {
                    metaMirror.textContent = '';
                    var items = metaEl.querySelectorAll(':scope > [data-th-meta-item]');
                    for (var i = 0; i < items.length; i++) {
                        var itemClone = sanitizeCloneNode(items[i]);
                        itemClone.style.whiteSpace = 'nowrap';
                        metaMirror.appendChild(itemClone);
                    }
                }

                function measureMetaWidths() {
                    var cs = window.getComputedStyle(metaEl);
                    metaMirror.style.fontFamily = cs.fontFamily;
                    metaMirror.style.fontSize = cs.fontSize;
                    metaMirror.style.fontWeight = cs.fontWeight;
                    metaMirror.style.letterSpacing = cs.letterSpacing;
                    metaMirror.style.lineHeight = cs.lineHeight;
                    metaMirror.style.fontVariantNumeric = cs.fontVariantNumeric;

                    var compactSum = 0;
                    var compactCount = 0;
                    var lastPostW = 0;
                    var children = metaMirror.children;
                    for (var i = 0; i < children.length; i++) {
                        var el = children[i];
                        var w = Math.ceil(el.getBoundingClientRect().width);
                        if (el.hasAttribute('data-th-mirror-last-post')) {
                            lastPostW = w;
                        } else {
                            compactSum += w;
                            compactCount++;
                        }
                    }
                    var compactW = compactSum + (compactCount > 1 ? (compactCount - 1) * 16 : 0);
                    var fullW = (hasLastPost && lastPostW > 0)
                        ? (compactW + (compactCount > 0 ? 16 : 0) + lastPostW)
                        : compactW;

                    return { fullW: fullW, compactW: compactW };
                }

                function calcActionsWidth(includeMod, includeSub) {
                    var iconCount = (moreBtn ? 1 : 0)
                        + (includeMod && modBtn ? 1 : 0)
                        + (includeSub && subBtn ? 1 : 0);
                    var iconW = iconCount > 0 ? (iconCount * 36 + (iconCount - 1) * 8) : 0;
                    var replyW = replyBtn ? Math.ceil(replyBtn.getBoundingClientRect().width) : 0;
                    if (iconW > 0 && replyW > 0) {
                        return iconW + 16 + replyW;
                    }
                    return iconW + replyW;
                }

                function setMenuVisibility(el, show, displayMode) {
                    if (!el) return;
                    el.classList.toggle('hidden', !show);
                    el.style.display = show ? (displayMode || 'block') : 'none';
                }

                var lastStateKey = null;

                function syncThreadHeaderStage() {
                    var barStyle = window.getComputedStyle(bar);
                    var padL = parseFloat(barStyle.paddingLeft) || 0;
                    var padR = parseFloat(barStyle.paddingRight) || 0;
                    var containerWidth = Math.floor(bar.getBoundingClientRect().width - padL - padR);
                    if (containerWidth <= 0) return;

                    var meta = measureMetaWidths();
                    var actionsFullW = calcActionsWidth(true, true);

                    // Stage decision depends ONLY on metadata + 16px + actions fitting in containerWidth (never on title width or line count)
                    var stage = 'c';
                    if (meta.fullW + 16 + actionsFullW <= containerWidth) {
                        stage = 'a';
                    } else if (meta.compactW + 16 + actionsFullW <= containerWidth) {
                        stage = 'b';
                    }

                    var moveLastPostToMenu = hasLastPost && (stage === 'b' || stage === 'c');

                    // Overflow actions into 3-dot menu ONLY if the action group alone exceeds containerWidth
                    var hideMod = false;
                    var hideSub = false;
                    if (stage === 'c' && actionsFullW > containerWidth) {
                        if (modBtn) {
                            hideMod = true;
                        }
                        if (calcActionsWidth(!hideMod, true) > containerWidth && subBtn) {
                            hideSub = true;
                        }
                    }

                    // Prefix stacking only if prefix leaves < 160px for the title
                    var prefixW = prefixEl ? (Math.ceil(prefixEl.getBoundingClientRect().width) + 10) : 0;
                    var stackPrefix = !!(prefixEl && (containerWidth - prefixW) < 160);

                    grid.setAttribute(
                        'data-th-metrics',
                        'container=' + containerWidth
                        + ';metaFull=' + meta.fullW
                        + ';metaCompact=' + meta.compactW
                        + ';actions=' + actionsFullW
                        + ';stage=' + stage
                    );

                    var stateKey = stage + '|' + (moveLastPostToMenu ? 1 : 0) + '|' + (hideMod ? 1 : 0) + '|' + (hideSub ? 1 : 0) + '|' + (stackPrefix ? 1 : 0);
                    if (stateKey === lastStateKey) return;
                    lastStateKey = stateKey;

                    grid.setAttribute('data-th-stage', stage);
                    if (moveLastPostToMenu) {
                        grid.setAttribute('data-th-last-post-in-menu', 'true');
                    } else {
                        grid.removeAttribute('data-th-last-post-in-menu');
                    }
                    setMenuVisibility(menuLastPost, moveLastPostToMenu, 'flex');

                    if (modBtn) modBtn.style.display = hideMod ? 'none' : '';
                    setMenuVisibility(menuMod, hideMod, 'block');
                    if (subBtn) subBtn.style.display = hideSub ? 'none' : '';
                    setMenuVisibility(menuSub, hideSub, 'block');

                    if (stackPrefix) {
                        titleGroup.setAttribute('data-th-prefix-stacked', 'true');
                    } else {
                        titleGroup.removeAttribute('data-th-prefix-stacked');
                    }
                }

                rebuildMetaMirror();
                syncThreadHeaderStage();

                var rafId = null;
                function scheduleSync(rebuild) {
                    if (rebuild) rebuildMetaMirror();
                    if (rafId !== null) cancelAnimationFrame(rafId);
                    rafId = requestAnimationFrame(function() {
                        rafId = null;
                        syncThreadHeaderStage();
                    });
                }

                if (typeof ResizeObserver !== 'undefined') {
                    new ResizeObserver(function() { scheduleSync(false); }).observe(bar);
                }
                if (typeof MutationObserver !== 'undefined') {
                    new MutationObserver(function() { scheduleSync(true); }).observe(metaEl, { childList: true, characterData: true, subtree: true });
                }
                window.addEventListener('resize', function() { scheduleSync(false); }, { passive: true });
                if (window.visualViewport) {
                    window.visualViewport.addEventListener('resize', function() { scheduleSync(false); }, { passive: true });
                }
                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(function() { scheduleSync(false); }).catch(function() {});
                }
            })();

            // Close sibling / open "Mehr ▾" & thread header menus on toggle, outside click, or Escape
            document.querySelectorAll('details.ov1-post-more-menu').forEach(function(menu) {
                menu.addEventListener('toggle', function() {
                    if (!menu.open) return;
                    document.querySelectorAll('details.ov1-post-more-menu[open]').forEach(function(other) {
                        if (other !== menu) other.removeAttribute('open');
                    });
                    // Keep thread-header dropdown panels inside the viewport on narrow screens (e.g. 320px)
                    var panel = menu.querySelector(':scope > div');
                    if (panel && menu.closest('#ov1-thread-head')) {
                        panel.style.right = '0px';
                        requestAnimationFrame(function() {
                            var pr = panel.getBoundingClientRect();
                            var pad = 12;
                            if (pr.left < pad) {
                                panel.style.right = (-Math.ceil(pad - pr.left)) + 'px';
                            } else if (pr.right > window.innerWidth - pad) {
                                panel.style.right = Math.ceil(pr.right - (window.innerWidth - pad)) + 'px';
                            }
                        });
                    }
                    // Viewport-edge-aware flip so dropdowns never clip at bottom or horizontal edges
                    var panel = menu.querySelector('[data-ov1-menu-panel]');
                    if (panel) {
                        panel.classList.remove('bottom-full', 'mb-1.5');
                        panel.classList.add('top-full', 'mt-1.5');
                        requestAnimationFrame(function() {
                            var rect = panel.getBoundingClientRect();
                            if (rect.bottom > window.innerHeight - 12 && rect.height < menu.getBoundingClientRect().top) {
                                panel.classList.remove('top-full', 'mt-1.5');
                                panel.classList.add('bottom-full', 'mb-1.5');
                            }
                        });
                    }
                });
            });
            document.addEventListener('click', function(e) {
                document.querySelectorAll('details.ov1-post-more-menu[open]').forEach(function(menu) {
                    if (!menu.contains(e.target)) menu.removeAttribute('open');
                });
            });
            document.addEventListener('keydown', function(e) {
                if (e.key !== 'Escape') return;
                document.querySelectorAll('details.ov1-post-more-menu[open]').forEach(function(menu) {
                    var summary = menu.querySelector('summary');
                    menu.removeAttribute('open');
                    if (summary) summary.focus({ preventScroll: true });
                });
            });

            // Copy Post Permalink with brief visual feedback
            window.ov1CopyPostLink = function(url, btn) {
                var fullUrl = url;
                try { fullUrl = new URL(url, window.location.origin).href; } catch (e) {}
                var done = function() {
                    if (!btn) return;
                    var orig = btn.textContent;
                    btn.textContent = 'Link kopiert ✓';
                    setTimeout(function() {
                        btn.textContent = orig;
                        var d = btn.closest('details');
                        if (d) d.removeAttribute('open');
                    }, 900);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(fullUrl).then(done).catch(done);
                } else {
                    var tmp = document.createElement('input');
                    tmp.value = fullUrl;
                    document.body.appendChild(tmp);
                    tmp.select();
                    try { document.execCommand('copy'); } catch (e) {}
                    document.body.removeChild(tmp);
                    done();
                }
            };

            // Multi-Quote Manager (deduplicated by postId, persisted across thread pages via sessionStorage)
            var mqStorageKey = 'ov1_mq_thread_{{ $thread->id }}';
            var multiQuotes = new Map();
            try {
                var savedMq = JSON.parse(sessionStorage.getItem(mqStorageKey) || '[]');
                if (Array.isArray(savedMq)) {
                    savedMq.forEach(function(q) {
                        if (q && q.postId) multiQuotes.set(String(q.postId), q);
                    });
                }
            } catch (e) {}

            function persistMultiQuotes() {
                try {
                    if (multiQuotes.size === 0) {
                        sessionStorage.removeItem(mqStorageKey);
                    } else {
                        sessionStorage.setItem(mqStorageKey, JSON.stringify(Array.from(multiQuotes.values())));
                    }
                } catch (e) {}
            }

            function syncScrollTopPosition() {
                var scrollBtn = document.getElementById('ov1-scroll-top-btn');
                var bar = document.getElementById('ov1-multiquote-bar');
                if (!scrollBtn) return;
                var barVisible = bar && !bar.classList.contains('hidden');
                scrollBtn.style.bottom = barVisible ? '76px' : '20px';
            }

            function syncMultiQuoteBar() {
                var bar = document.getElementById('ov1-multiquote-bar');
                var countEl = document.getElementById('ov1-multiquote-count');
                if (bar && countEl) {
                    if (multiQuotes.size === 0) {
                        bar.classList.add('hidden');
                    } else {
                        countEl.textContent = multiQuotes.size === 1
                            ? '1 Zitat ausgewählt'
                            : multiQuotes.size + ' Zitate ausgewählt';
                        bar.classList.remove('hidden');
                    }
                }
                syncScrollTopPosition();
            }

            function applyMultiQuoteBtnState(btn, selected) {
                if (!btn) return;
                btn.setAttribute('aria-pressed', selected ? 'true' : 'false');
                var label = selected ? 'Mehrfachzitat entfernen' : 'Mehrfachzitat';
                btn.setAttribute('title', label);
                btn.setAttribute('aria-label', label);
                var addIcon = btn.querySelector('[data-mq-icon-add]');
                var checkIcon = btn.querySelector('[data-mq-icon-check]');
                if (addIcon) addIcon.classList.toggle('hidden', selected);
                if (checkIcon) checkIcon.classList.toggle('hidden', !selected);
                btn.classList.toggle('bg-[#f0f9ff]', selected);
                btn.classList.toggle('border-[#00a6f4]', selected);
                btn.classList.toggle('text-[#0069a8]', selected);
                btn.classList.toggle('bg-white', !selected);
                btn.classList.toggle('border-[#d4dee9]', !selected);
                btn.classList.toggle('text-[#50617a]', !selected);
            }

            // Hydrate any persisted multi-quote selections on current page
            if (multiQuotes.size > 0) {
                document.querySelectorAll('[data-mq-btn]').forEach(function(btn) {
                    var key = String(btn.getAttribute('data-mq-btn') || '');
                    if (multiQuotes.has(key)) applyMultiQuoteBtnState(btn, true);
                });
                syncMultiQuoteBar();
            }

            window.ov1ToggleMultiQuote = function(postId, author, body, postNumber, btn) {
                var key = String(postId);
                var selected = !multiQuotes.has(key);
                if (selected) {
                    multiQuotes.set(key, { postId: postId, author: author, body: body, postNumber: postNumber });
                } else {
                    multiQuotes.delete(key);
                }
                document.querySelectorAll('[data-mq-btn="' + key + '"]').forEach(function(b) {
                    applyMultiQuoteBtnState(b, selected);
                });
                persistMultiQuotes();
                syncMultiQuoteBar();
            };

            window.ov1InsertMultiQuotes = function() {
                var ta = document.getElementById('reply-body');
                if (!ta || multiQuotes.size === 0) return;
                var chunks = [];
                multiQuotes.forEach(function(q) {
                    chunks.push('[quote=' + q.author + ']' + String(q.body || '').trim() + '[/quote]');
                });
                var prefix = ta.value.trim() !== '' ? ta.value.replace(/\s+$/, '') + '\n\n' : '';
                ta.value = prefix + chunks.join('\n\n') + '\n\n';
                ta.dispatchEvent(new Event('input', { bubbles: true }));
                var insertedCount = multiQuotes.size;
                window.ov1ClearMultiQuotes();
                ta.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
                ta.focus();
                ta.setSelectionRange(ta.value.length, ta.value.length);
                announceQuote(insertedCount === 1
                    ? '1 vorgemerktes Zitat wurde in den Editor eingefügt.'
                    : insertedCount + ' vorgemerkte Zitate wurden in den Editor eingefügt.');
            };

            window.ov1ClearMultiQuotes = function() {
                multiQuotes.clear();
                persistMultiQuotes();
                document.querySelectorAll('[data-mq-btn]').forEach(function(btn) {
                    applyMultiQuoteBtnState(btn, false);
                });
                syncMultiQuoteBar();
            };

            // Central Scroll-to-Top Button (appears at scrollY >= 500px, respects reduced-motion, collision-free)
            var scrollTopBtn = document.getElementById('ov1-scroll-top-btn');
            if (scrollTopBtn) {
                var updateScrollTopVisibility = function() {
                    var visible = window.scrollY >= 500;
                    scrollTopBtn.classList.toggle('hidden', !visible);
                    scrollTopBtn.classList.toggle('inline-flex', visible);
                    if (visible) syncScrollTopPosition();
                };
                window.addEventListener('scroll', updateScrollTopVisibility, { passive: true });
                scrollTopBtn.addEventListener('click', function() {
                    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
                });
                updateScrollTopVisibility();
            }
        })();
    </script>

    {{-- Central Floating Scroll-to-Top Button (hidden until scrollY >= 500px; shifts above multi-quote bar) --}}
    <button
        type="button"
        id="ov1-scroll-top-btn"
        style="bottom: 20px;"
        class="hidden fixed right-5 z-30 w-11 h-11 md:w-10 md:h-10 rounded-full bg-white dark:bg-[#0f172a] hover:bg-[#f0f9ff] dark:hover:bg-[#1e293b] border border-[#d4dee9] dark:border-[#334155] hover:border-[#00a6f4] text-[#50617a] dark:text-[#cbd5e1] hover:text-[#0069a8] items-center justify-center shadow-md cursor-pointer transition-colors focus-visible:outline-2 focus-visible:outline-[#0069a8]"
        title="Nach oben"
        aria-label="Nach oben"
    >
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
    </button>

    {{-- Floating Multi-Quote Action Bar --}}
    <div
        id="ov1-multiquote-bar"
        class="hidden fixed bottom-5 right-5 z-40 rounded-[8px] bg-[#061b31] text-white border border-white/15 px-4 py-2.5 flex flex-wrap items-center gap-3 text-[13px] shadow-xl max-w-[calc(100vw-24px)]"
        role="region"
        aria-label="Mehrfachzitat-Auswahl"
    >
        <span id="ov1-multiquote-count" class="font-medium"></span>
        <button type="button" onclick="window.ov1InsertMultiQuotes()" class="px-3 py-1 rounded-[5px] bg-[#00a6f4] hover:bg-[#0084d1] text-white font-medium cursor-pointer">
            Zitate einfügen
        </button>
        <button type="button" onclick="window.ov1ClearMultiQuotes()" class="px-2 py-1 rounded-[5px] bg-white/10 hover:bg-white/20 text-white/90 text-[12px] cursor-pointer">
            Leeren
        </button>
    </div>
@endsection
