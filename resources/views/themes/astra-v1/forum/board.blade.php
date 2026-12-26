@extends('layouts.astra')

@section('title', $board->title.' – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $isMod = auth()->user()?->canModerate();
        $breadcrumbs = \App\Support\BreadcrumbBuilder::forBoard($board, auth()->user());

        $metaParts = [
            trans_choice('astrabb.threads', (int) ($totalBoardThreads ?? $board->threads_count), [
                'formatted' => number_format($totalBoardThreads ?? $board->threads_count, 0, ',', '.'),
            ]),
        ];
        if (($pinnedCount ?? 0) > 0) {
            $metaParts[] = $pinnedCount.' angepinnt';
        }
        if ($threads->lastPage() > 1) {
            $metaParts[] = 'Seite '.$threads->currentPage().' von '.$threads->lastPage();
        }
        $metaHtml = implode(' <span class="text-[#cbd5e1]">·</span> ', $metaParts);

        $filterTabs = [
            'all' => 'Alle Themen',
            'unread' => 'Ungelesen',
            'unanswered' => 'Unbeantwortet',
            'popular' => 'Beliebt',
            'polls' => 'Umfragen',
        ];
        if ($board->allow_best_answer) {
            $filterTabs['solved'] = 'Gelöst';
            $filterTabs['unsolved'] = 'Ungelöst';
        }
        if (! auth()->check()) {
            unset($filterTabs['unread']);
        }
    @endphp

    <x-page-header
        :eyebrow="$board->parent?->title ?? 'FORUM'"
        :title="$board->title"
        :subtitle="$board->description"
        :breadcrumbs="$breadcrumbs"
        :meta="$metaHtml"
    >
        <x-slot:actions>
            @if ($isMod && ($pinnedThreads->isNotEmpty() || $threads->isNotEmpty()))
                <button
                    type="button"
                    id="ov1-mod-mode-btn"
                    onclick="window.ov1ToggleModMode()"
                    aria-pressed="false"
                    class="ov1-btn-secondary ov1-btn-md"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span id="ov1-mod-mode-label">Moderieren</span>
                </button>
            @endif
            @if (! $board->is_closed && ! $board->is_category)
                @auth
                    @if ($board->userCan(auth()->user(), 'can_start_thread'))
                        <a href="{{ route('forum.thread.create', $board) }}" class="ov1-btn-primary ov1-btn-md">
                            Neues Thema
                            <svg class="w-4 h-4 ov1-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    @endif
                @else
                    <a href="{{ route('login', ['redirect' => route('forum.thread.create', $board, false)]) }}" class="ov1-btn-primary ov1-btn-md">
                        Zum Erstellen anmelden
                    </a>
                @endauth
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Prominent Dedicated Sub-Boards Section (matches Classic or Modern index view!) --}}
    @if ($board->children->isNotEmpty())
        @php
            $subViewMode = ($obbSettings['default_board_view_mode'] ?? 'modern') === 'classic' ? 'classic' : 'modern';
            $subAccents = [
                ['color' => '#00a6f4', 'color_dark' => '#74d4ff', 'soft' => '#f0f9ff', 'border' => '#dff2fe'],
                ['color' => '#ff6118', 'color_dark' => '#FF9259', 'soft' => '#fff0e8', 'border' => '#ffd8c4'],
                ['color' => '#00b261', 'color_dark' => '#65D99A', 'soft' => '#eafaf1', 'border' => '#c1f0d3'],
                ['color' => '#00bcff', 'color_dark' => '#F48CD9', 'soft' => '#fff0fa', 'border' => '#fbd0ee'],
                ['color' => '#ea2261', 'color_dark' => '#FF859D', 'soft' => '#fff0f3', 'border' => '#fcced8'],
                ['color' => '#00bcff', 'color_dark' => '#74d4ff', 'soft' => '#f0f9ff', 'border' => '#dff2fe'],
            ];
        @endphp
        <section class="rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden">
            {{-- Dark Logo-Navy Header Banner matching Startseite --}}
            <div class="ov1-cat-banner relative overflow-hidden">
                <div
                    class="absolute top-0 right-0 w-72 h-full ov1-hatched-white pointer-events-none opacity-75"
                    style="mask-image: radial-gradient(ellipse at top right, black 15%, transparent 74%); -webkit-mask-image: radial-gradient(ellipse at top right, black 15%, transparent 74%);"
                ></div>
                <div class="relative z-10 px-5 sm:px-6 py-3.5 flex items-center justify-between gap-3">
                    <h2 class="text-[18px] sm:text-[20px] font-semibold tracking-[-0.02em] leading-[1.2] text-white">
                        Unterforen
                    </h2>
                </div>
            </div>

            @if ($subViewMode === 'classic')
                {{-- Classic Column Headings --}}
                <div class="bg-white hidden lg:grid lg:grid-cols-[minmax(0,50%)_8%_8%_minmax(0,34%)] items-center px-5 sm:px-6 py-2 border-b border-dashed border-[#e5edf5] ov1-mono text-[10.5px] font-semibold uppercase tracking-[0.06em] text-[#7d8ba4]">
                    <div>Forum</div>
                    <div class="text-center">Themen</div>
                    <div class="text-center">Beiträge</div>
                    <div class="lg:pl-7">Letzter Beitrag</div>
                </div>

                {{-- Classic Horizontal Sub-Board Rows --}}
                <div class="divide-y divide-[#edf2f7]">
                    @foreach ($board->children as $sIdx => $sub)
                        @php
                            $accent = $subAccents[$sIdx % count($subAccents)];
                            $subHref = $sub->external_url ?: route('forum.board', $sub);
                            $subCustomColor = $sub->resolvedIconColor();
                            $subLastAv = $sub->lastPost?->user?->resolvedAvatarUrl();
                            $tileVars = $subCustomColor
                                ? "--tile-light-bg: color-mix(in srgb, {$subCustomColor} 11%, #ffffff); --tile-light-bd: color-mix(in srgb, {$subCustomColor} 28%, #ffffff); --tile-accent: {$subCustomColor}; --tile-accent-dark: {$subCustomColor};"
                                : "--tile-light-bg: {$accent['soft']}; --tile-light-bd: {$accent['border']}; --tile-accent: {$accent['color']}; --tile-accent-dark: {$accent['color_dark']};";
                        @endphp
                        <div class="px-5 sm:px-6 py-4 hover:bg-[#f8fafd] transition-colors">
                            <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,50%)_8%_8%_minmax(0,34%)] gap-3 lg:gap-0 items-center">
                                <div class="flex items-start gap-5 sm:gap-6 min-w-0 lg:pr-4">
                                    @if ($sub->external_url && ! $subCustomColor)
                                        <span class="relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border bg-[#e6f9ef] border-[#b6f2c7] text-[#00b261]" title="Externer Link">
                                            {!! $sub->renderIconSvg('w-5 h-5') !!}
                                        </span>
                                    @elseif ($sub->is_closed && ! $subCustomColor)
                                        <span class="relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border bg-[#f1f5f9] border-[#e2e8f0] text-[#7d8ba4]" title="Forum geschlossen">
                                            {!! $sub->renderIconSvg('w-5 h-5') !!}
                                        </span>
                                    @else
                                        <span class="ov1-board-tile-read relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border" style="{{ $tileVars }}" title="{{ $sub->title }}">
                                            {!! $sub->renderIconSvg('w-5 h-5') !!}
                                        </span>
                                    @endif

                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-[17.5px] leading-snug font-medium">
                                            <a href="{{ $subHref }}" @if ($sub->external_url) target="_blank" rel="noopener noreferrer" @endif class="ov1-board-title-link">{{ $sub->title }}</a>
                                        </h3>
                                        @if ($sub->description)
                                            <p class="text-[14px] text-[#50617a] mt-0.5 leading-snug">{{ $sub->description }}</p>
                                        @endif
                                    </div>
                                </div>

                                @if ($sub->external_url)
                                    @php $extHost = parse_url($sub->external_url, PHP_URL_HOST) ?: $sub->external_url; @endphp
                                    <div class="hidden lg:block"></div>
                                    <div class="hidden lg:block"></div>
                                    <div class="flex items-center justify-between lg:justify-end gap-2 lg:pl-7 text-[13px]">
                                        <span class="ov1-mono text-[12px] text-[#64748d] truncate">{{ $extHost }}</span>
                                        <a href="{{ $sub->external_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-[#00a85b] hover:text-[#046c3a] whitespace-nowrap shrink-0">
                                            Externen Link öffnen
                                        </a>
                                    </div>
                                @else
                                    <div class="hidden lg:block text-center ov1-num text-[14.5px] font-semibold text-[#061b31]">
                                        {{ number_format($sub->threads_count, 0, ',', '.') }}
                                    </div>
                                    <div class="hidden lg:block text-center ov1-num text-[14.5px] text-[#50617a]">
                                        {{ number_format($sub->posts_count, 0, ',', '.') }}
                                    </div>

                                    @php $subHasLastPost = (bool) ($sub->lastPost && $sub->lastPost->thread); @endphp
                                    <div class="{{ $subHasLastPost ? 'block mt-2.5 pt-2.5 border-t border-[#edf2f7] pl-14 sm:pl-[64px] lg:mt-0 lg:pt-0 lg:border-t-0 lg:pl-7' : 'hidden md:block lg:pl-7' }} min-w-0">
                                        <div class="hidden md:flex lg:hidden items-center gap-3 text-[12px] ov1-mono text-[#64748d] mb-1.5">
                                            <span>{{ trans_choice('astrabb.threads', (int) $sub->threads_count, ['formatted' => number_format($sub->threads_count, 0, ',', '.')]) }}</span>
                                            <span>·</span>
                                            <span>{{ trans_choice('astrabb.posts', (int) $sub->posts_count, ['formatted' => number_format($sub->posts_count, 0, ',', '.')]) }}</span>
                                        </div>
                                        @if ($sub->lastPost && $sub->lastPost->thread)
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <a href="{{ route('members.show', $sub->lastPost->user) }}" class="shrink-0" title="{{ $sub->lastPost->user->name }}">
                                                    @if ($subLastAv)
                                                        <img src="{{ $subLastAv }}" alt="{{ $sub->lastPost->user->name }}" class="w-8 h-8 rounded-full object-cover border border-[#e5edf5]">
                                                    @else
                                                        <span class="w-8 h-8 rounded-full text-white text-[11px] font-semibold flex items-center justify-center" style="background-color: {{ $accent['color'] }};">
                                                            {{ strtoupper(mb_substr($sub->lastPost->user->name, 0, 1)) }}
                                                        </span>
                                                    @endif
                                                </a>
                                                <div class="min-w-0 flex-1">
                                                    <a
                                                        href="{{ $sub->lastPost->permalinkUrl() }}"
                                                        class="block text-[13.5px] font-medium text-[#061b31] hover:text-[#00a6f4] line-clamp-2 leading-snug"
                                                        title="{{ $sub->lastPost->thread->title }}"
                                                    >{{ $sub->lastPost->thread->title }}</a>
                                                    <div class="text-[12px] text-[#64748d] truncate mt-0.5">
                                                        <a href="{{ route('members.show', $sub->lastPost->user) }}" class="obb-role-text font-medium hover:underline" style="{{ $sub->lastPost->user->group?->roleCssVars() }}">{{ $sub->lastPost->user->name }}</a>
                                                        <span class="mx-1 text-[#bac8da]">·</span>
                                                        {!! \App\Support\HumanDate::html($sub->lastPost->created_at) !!}
                                                    </div>
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-[12.5px] text-[#7d8ba4]">Noch keine Beiträge</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                {{-- Modern Bento Cards --}}
                <div class="px-5 sm:px-6 py-5">
                    <div class="grid grid-cols-1 {{ $board->children->count() === 1 ? 'md:grid-cols-1' : ($board->children->count() === 2 ? 'md:grid-cols-2' : 'md:grid-cols-2 lg:grid-cols-3') }} gap-4">
                        @foreach ($board->children as $sIdx => $sub)
                            @php
                                $sColor = $sub->resolvedIconColor() ?? $subAccents[$sIdx % count($subAccents)]['color'];
                                $subHref = $sub->external_url ?: route('forum.board', $sub);
                                $subLastAv = $sub->lastPost?->user?->resolvedAvatarUrl();
                            @endphp
                            <article class="ov1-bento-card flex flex-col justify-between group">
                                <div class="relative z-10 p-4 sm:p-5 space-y-2.5">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span
                                                class="w-10 h-10 rounded-[7px] flex items-center justify-center shrink-0 border bg-white border-[#e5edf5]"
                                                style="color: {{ $sColor }};"
                                            >
                                                {!! $sub->renderIconSvg('w-5 h-5') !!}
                                            </span>
                                            <div class="min-w-0">
                                                <h3 class="text-[16.5px] font-semibold text-[#061b31] leading-snug">
                                                    <a href="{{ $subHref }}" @if ($sub->external_url) target="_blank" rel="noopener noreferrer" @endif class="hover:text-[#00a6f4]">
                                                        {{ $sub->title }}
                                                    </a>
                                                </h3>
                                                @if (! $sub->external_url)
                                                    <div class="hidden md:block ov1-mono text-[11.5px] text-[#64748d] mt-0.5">
                                                        {{ trans_choice('astrabb.threads', (int) $sub->threads_count, ['formatted' => number_format($sub->threads_count, 0, ',', '.')]) }} · {{ trans_choice('astrabb.posts', (int) $sub->posts_count, ['formatted' => number_format($sub->posts_count, 0, ',', '.')]) }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        <a href="{{ $subHref }}" @if ($sub->external_url) target="_blank" rel="noopener noreferrer" @endif class="ov1-expand-badge" aria-label="{{ $sub->title }} öffnen">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                                        </a>
                                    </div>

                                    @if ($sub->description)
                                        <p class="text-[13.5px] text-[#50617a] leading-snug">{{ $sub->description }}</p>
                                    @endif
                                </div>

                                @if (! $sub->external_url)
                                    <div class="relative z-10 border-t border-dashed border-[#e5edf5] bg-[#f8fafd]/85 px-4 sm:px-5 py-2.5">
                                        @if ($sub->lastPost && $sub->lastPost->thread)
                                            <div class="flex items-center gap-2.5">
                                                @if ($subLastAv)
                                                    <img src="{{ $subLastAv }}" alt="{{ $sub->lastPost->user?->name }}" class="w-6 h-6 rounded-full object-cover border border-[#e5edf5] shrink-0">
                                                @else
                                                    <span class="w-6 h-6 rounded-full text-white text-[10px] font-semibold flex items-center justify-center shrink-0" style="background-color: {{ $sColor }};">
                                                        {{ strtoupper(mb_substr($sub->lastPost->user?->name ?? 'G', 0, 1)) }}
                                                    </span>
                                                @endif
                                                <div class="min-w-0 flex-1">
                                                    <a href="{{ $sub->lastPost->permalinkUrl() }}" class="block text-[12.5px] font-medium text-[#061b31] hover:text-[#00a6f4] truncate">
                                                        {{ $sub->lastPost->thread->title }}
                                                    </a>
                                                    <div class="text-[11.5px] text-[#64748d] truncate">
                                                        {{ $sub->lastPost->user?->name ?? 'Gast' }} · {!! \App\Support\HumanDate::html($sub->lastPost->created_at) !!}
                                                    </div>
                                                </div>
                                            </div>
                                        @else
                                            <div class="text-[12px] text-[#7d8ba4]">Noch keine Beiträge vorhanden</div>
                                        @endif
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    @endif

    {{-- Unified Container-Query FilterBar + Thread List Card --}}
    <div class="rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden">
        @php
            $filterUrls = [];
            foreach ($filterTabs as $fKey => $fLabel) {
                $filterUrls[$fKey] = route('forum.board', array_filter([
                    'board' => $board,
                    'filter' => $fKey === 'all' ? null : $fKey,
                    'sort' => ($sort ?? 'last_post') === 'last_post' ? null : $sort,
                    'q' => ($q ?? '') !== '' ? $q : null,
                ], fn ($v) => $v !== null));
            }
        @endphp

        <x-filter-bar
            :action="route('forum.board', $board)"
            :reset-url="route('forum.board', $board)"
            :filters="$filterTabs"
            :active-filter="$filter ?? 'all'"
            :sort="$sort ?? 'last_post'"
            :query="$q ?? ''"
            :filter-urls="$filterUrls"
        />

    {{-- Thread List --}}
    @if ($isMod)
        <form id="mod-bulk-form" method="POST" action="{{ route('mod.board.bulk', $board) }}">
            @csrf
        </form>
    @endif

    <section class="flex-1 bg-white">
        {{-- Desktop Column Header --}}
        <div class="hidden lg:grid lg:grid-cols-12 gap-4 px-5 sm:px-6 py-2.5 bg-[#f8fafd] border-b border-[#e5edf5] text-[12px] font-medium text-[#64748d]">
            <div class="lg:col-span-7 flex items-center gap-3">
                @if ($isMod)
                    <input type="checkbox" onclick="document.querySelectorAll('input[name=\'thread_ids[]\']').forEach(cb => cb.checked = this.checked)" class="ov1-mod-control hidden rounded border-[#d4dee9] text-[#00a6f4]">
                @endif
                <span>Thema</span>
            </div>
            <div class="lg:col-span-1 text-center">Antworten</div>
            <div class="lg:col-span-1 text-center">Aufrufe</div>
            <div class="lg:col-span-3 text-left">Letzter Beitrag</div>
        </div>

        {{-- Pinned & Announcement Threads --}}
        @if ($pinnedThreads->isNotEmpty())
            <div class="ov1-pinned-band px-5 sm:px-6 py-2 border-b ov1-mono text-[11px] font-semibold uppercase tracking-[0.06em] flex items-center justify-between">
                <span>Ankündigungen &amp; wichtige Themen</span>
                <span>{{ $pinnedThreads->count() }}</span>
            </div>
            <div class="divide-y divide-[#edf2f7] border-b border-[#e5edf5]">
                @foreach ($pinnedThreads as $thread)
                    @include('partials.ov1-thread-row', [
                        'thread' => $thread,
                        'unreadThreadIds' => $unreadThreadIds,
                        'threadIdsWithAttachments' => $threadIdsWithAttachments,
                        'showModCheckbox' => $isMod,
                    ])
                @endforeach
            </div>
        @endif

        {{-- Regular Threads --}}
        @if ($pinnedThreads->isNotEmpty() && $threads->isNotEmpty())
            <div class="px-5 sm:px-6 py-2 bg-[#f8fafd] border-b border-[#e5edf5] ov1-mono text-[11px] font-semibold uppercase tracking-[0.06em] text-[#64748d] flex items-center justify-between">
                <span>Themen</span>
                <span>{{ number_format($threads->total(), 0, ',', '.') }}</span>
            </div>
        @endif

        <div class="divide-y divide-[#edf2f7]">
            @forelse ($threads as $thread)
                @include('partials.ov1-thread-row', [
                    'thread' => $thread,
                    'unreadThreadIds' => $unreadThreadIds,
                    'threadIdsWithAttachments' => $threadIdsWithAttachments,
                    'showModCheckbox' => $isMod,
                ])
            @empty
                @if ($pinnedThreads->isEmpty())
                    @php
                        $curFilter = $filter ?? 'all';
                        $hasQ = ($q ?? '') !== '';
                        [$emptyTitle, $emptySub] = match (true) {
                            $hasQ && $curFilter !== 'all' => ['Keine Themen passen zu deiner aktuellen Auswahl.', 'Probiere einen anderen Suchbegriff oder setze die Filter zurück.'],
                            $hasQ => ['Keine Treffer für „'.$q.'“.', 'Versuche es mit einem kürzeren oder allgemeineren Suchbegriff.'],
                            $curFilter === 'unanswered' => ['Alle Themen wurden beantwortet!', 'In diesem Forum gibt es derzeit keine unbeantworteten Themen.'],
                            $curFilter === 'unread' => ['Du bist auf dem neuesten Stand!', 'Alle Themen in diesem Forum wurden bereits gelesen.'],
                            $curFilter === 'polls' => ['Noch keine Umfragen in diesem Forum.', 'Sobald eine Umfrage gestartet wird, erscheint sie hier.'],
                            $curFilter === 'solved' => ['Noch keine gelösten Themen.', 'Sobald eine beste Antwort markiert wurde, erscheinen gelöste Themen hier.'],
                            $curFilter === 'unsolved' => ['Alle Themen sind bereits gelöst!', 'In diesem Forum gibt es derzeit keine ungelösten Themen.'],
                            $curFilter === 'popular' => ['Noch keine besonders beliebten Themen.', 'Hier erscheinen Themen mit vielen Antworten oder Aufrufen.'],
                            default => ['In diesem Forum gibt es noch keine Themen.', 'Starte jetzt die erste Diskussion in „'.$board->title.'“.'],
                        };
                    @endphp
                    <div class="px-6 py-14 text-center">
                        <p class="text-[15.5px] font-semibold text-[#061b31]">{{ $emptyTitle }}</p>
                        <p class="text-[14px] text-[#64748d] mt-1">{{ $emptySub }}</p>
                        @if ($hasQ || $curFilter !== 'all')
                            @php
                                $resetLabel = match (true) {
                                    $hasQ && $curFilter !== 'all' => 'Alle Filter zurücksetzen',
                                    $hasQ => 'Suche zurücksetzen',
                                    default => 'Filter zurücksetzen',
                                };
                            @endphp
                            <div class="mt-4">
                                <a href="{{ route('forum.board', $board) }}" class="ov1-btn-secondary ov1-btn-sm">{{ $resetLabel }}</a>
                            </div>
                        @endif
                    </div>
                @endif
            @endforelse
        </div>

        {{-- Moderation Bulk Bar (Hidden until "Moderieren" is toggled) --}}
        @if ($isMod && ($pinnedThreads->isNotEmpty() || $threads->isNotEmpty()))
            <div class="ov1-mod-control hidden px-5 sm:px-8 py-4 bg-[#f8fafd] border-t border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-[13px] font-semibold text-[#061b31]">Markierte Themen:</span>

                    <div class="relative">
                        <select
                            id="ov1-mod-action-select"
                            name="action"
                            form="mod-bulk-form"
                            onchange="const tb = document.getElementById('ov1-mod-target-wrap'); if (tb) tb.classList.toggle('hidden', this.value !== 'move');"
                            class="appearance-none h-[36px] pl-3.5 pr-9 rounded-[5px] bg-white border border-[#d4dee9] hover:border-[#00a6f4] focus:border-[#00a6f4] text-[13px] font-medium text-[#061b31] focus:outline-none focus:ring-2 focus:ring-[#00a6f4]/15 cursor-pointer"
                        >
                            <option value="close">Schließen</option>
                            <option value="open">Öffnen</option>
                            <option value="pin">Als Wichtig anpinnen</option>
                            <option value="unpin">Entpinnen</option>
                            <option value="move">Verschieben nach…</option>
                            <option value="delete">In Papierkorb verschieben</option>
                        </select>
                        <svg class="w-4 h-4 text-[#64748d] absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                    </div>

                    @if ($allBoards->count() > 1)
                        <div id="ov1-mod-target-wrap" class="relative hidden">
                            <select
                                name="target_board_id"
                                form="mod-bulk-form"
                                class="appearance-none h-[36px] pl-3.5 pr-9 rounded-[5px] bg-white border border-[#d4dee9] hover:border-[#00a6f4] focus:border-[#00a6f4] text-[13px] font-medium text-[#061b31] focus:outline-none focus:ring-2 focus:ring-[#00a6f4]/15 cursor-pointer"
                            >
                                @foreach ($allBoards as $tb)
                                    <option value="{{ $tb->id }}">{{ $tb->title }}</option>
                                @endforeach
                            </select>
                            <svg class="w-4 h-4 text-[#64748d] absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </div>
                    @endif

                    <button type="submit" form="mod-bulk-form" class="ov1-btn-primary ov1-btn-sm !h-[36px] !px-4" onclick="return confirm('Massen-Aktion für die markierten Themen ausführen?')">
                        Ausführen
                    </button>
                </div>

                <button type="button" onclick="window.ov1ToggleModMode(false)" class="text-[12.5px] font-medium text-[#64748d] hover:text-[#061b31] bg-transparent border-0 cursor-pointer">
                    Moderation beenden
                </button>
            </div>

            <script>
                window.ov1ToggleModMode = function(forceState) {
                    var controls = document.querySelectorAll('.ov1-mod-control');
                    var btn = document.getElementById('ov1-mod-mode-btn');
                    var currentlyHidden = controls.length ? controls[0].classList.contains('hidden') : true;
                    var show = typeof forceState === 'boolean' ? forceState : currentlyHidden;
                    controls.forEach(function(el) {
                        el.classList.toggle('hidden', !show);
                    });
                    if (!show) {
                        document.querySelectorAll('input[name="thread_ids[]"]').forEach(function(cb) { cb.checked = false; });
                    }
                    if (btn) {
                        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                        btn.classList.toggle('bg-[#f0f9ff]', show);
                        btn.classList.toggle('border-[#00a6f4]', show);
                        var lbl = document.getElementById('ov1-mod-mode-label');
                        if (lbl) lbl.textContent = show ? 'Moderation beenden' : 'Moderieren';
                    }
                };
            </script>
        @endif

        @if ($threads->hasPages())
            <div class="px-5 sm:px-6 py-4 border-t border-[#e5edf5] bg-white">
                {{ $threads->links('partials.origin-pagination') }}
            </div>
        @endif
    </section>
    </div>

    {{-- Bottom "Neues Thema" CTA directly underneath non-empty thread lists --}}
    @if (! $board->is_closed && ! $board->is_category && ($pinnedThreads->isNotEmpty() || $threads->isNotEmpty()))
        <div class="flex justify-end">
            @auth
                @if (auth()->user()->canPermission('can_start_thread'))
                    <a href="{{ route('forum.thread.create', $board) }}" class="ov1-btn-primary ov1-btn-md">
                        Neues Thema
                    </a>
                @endif
            @else
                <a href="{{ route('login', ['redirect' => route('forum.thread.create', $board, false)]) }}" class="ov1-btn-primary ov1-btn-md">
                    Zum Erstellen anmelden
                </a>
            @endauth
        </div>
    @endif
@endsection
