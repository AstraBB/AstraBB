@extends('layouts.astra')

@section('title', $category->title.' – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $viewMode = $boardViewMode ?? 'modern';
        $productAccents = [
            ['color' => '#00a6f4', 'color_dark' => '#38bdf8', 'soft' => '#f0f9ff', 'border' => '#b8e6fe'],
        ];
        $cardIdx = 0;
        $hasVisibleBoards = $category->children->isNotEmpty();
        $hasCategoryIcon = ! empty($category->icon) && array_key_exists($category->icon, \App\Support\BoardIcons::catalog());
    @endphp

    {{-- 1 & 2. Breadcrumb (Parent levels only) + PageHeader (Single H1, optional description, optional icon, secondary mark-read action) --}}
    <x-page-header
        :title="$category->title"
        :subtitle="$category->description"
        :breadcrumbs="array_values(array_filter($breadcrumbs, fn ($c) => !empty($c['url'])))"
        :show-breadcrumb="true"
    >
        @if ($hasCategoryIcon)
            <x-slot:prefix>
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-[8px] bg-sky-50 border border-sky-100 text-sky-700 shrink-0 mr-2.5 align-middle" aria-hidden="true">
                    {!! \App\Support\BoardIcons::svg($category->icon, 'w-5 h-5') !!}
                </span>
            </x-slot:prefix>
        @endif

        @if ($hasVisibleBoards)
            @auth
                <x-slot:actions>
                    <form method="POST" action="{{ route('forum.category.mark-read', ['slug' => $category->resolvedSlug()]) }}" class="inline m-0">
                        @csrf
                        <button type="submit" class="ov1-btn-secondary ov1-btn-sm">
                            Kategorie als gelesen markieren
                        </button>
                    </form>
                </x-slot:actions>
            @endauth
        @endif
    </x-page-header>

    {{-- 3. Visible Forums List (NO repeated dark category bar; inherits Classic or Modern view mode) --}}
    <section class="rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden">
        @if (! $hasVisibleBoards)
            <div class="px-6 py-12 text-center">
                <p class="text-[14.5px] font-medium text-[#50617a]">Hier sind noch keine Foren verfügbar.</p>
            </div>
        @elseif ($viewMode === 'classic')
            <div class="bg-[#f8fafd] hidden lg:grid lg:grid-cols-[minmax(0,50%)_8%_8%_minmax(0,34%)] items-center px-5 sm:px-6 py-2.5 border-b border-[#e5edf5] text-[12px] font-semibold text-[#64748d]">
                <div>Forum</div>
                <div class="text-center">Themen</div>
                <div class="text-center">Beiträge</div>
                <div class="lg:pl-7">Letzter Beitrag</div>
            </div>

            <div class="divide-y divide-[#edf2f7]">
                @foreach ($category->children as $board)
                    @php
                        $accent = $productAccents[$cardIdx % count($productAccents)];
                        $cardIdx++;
                        $isUnread = isset($unreadBoardIds[$board->id]);
                        if (! $isUnread) {
                            foreach ($board->children as $subCheck) {
                                if (isset($unreadBoardIds[$subCheck->id])) {
                                    $isUnread = true;
                                    break;
                                }
                            }
                        }
                        $boardHref = $board->external_url ?: route('forum.board', $board);
                        $customColor = $board->resolvedIconColor();
                        $iconColor = $customColor ?? $accent['color'];
                        $tileVars = $customColor
                            ? "--tile-light-bg: color-mix(in srgb, {$customColor} 11%, #ffffff); --tile-light-bd: color-mix(in srgb, {$customColor} 28%, #ffffff); --tile-accent: {$customColor}; --tile-accent-dark: {$customColor};"
                            : "--tile-light-bg: {$accent['soft']}; --tile-light-bd: {$accent['border']}; --tile-accent: {$accent['color']}; --tile-accent-dark: {$accent['color_dark']};";
                    @endphp
                    <div class="px-5 sm:px-6 py-4 hover:bg-[#f8fafd] transition-colors">
                        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,50%)_8%_8%_minmax(0,34%)] gap-3 lg:gap-0 items-center">
                            <div class="flex items-start gap-5 sm:gap-6 min-w-0 lg:pr-4">
                                @if ($board->external_url && ! $customColor)
                                    <span class="relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border bg-[#e6f9ef] border-[#b6f2c7] text-[#00b261]" title="Externer Link">
                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                    </span>
                                @elseif ($board->is_closed && ! $customColor)
                                    <span class="relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border bg-[#f1f5f9] border-[#e2e8f0] text-[#7d8ba4]" title="Forum geschlossen">
                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                    </span>
                                @elseif ($isUnread)
                                    <span class="relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 text-white shadow-xs" style="background-color: {{ $iconColor }};" title="Neue Beiträge">
                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                        <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-sky-400 ring-2 ring-white"></span>
                                    </span>
                                @else
                                    <span class="ov1-board-tile-read relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border" style="{{ $tileVars }}" title="Keine neuen Beiträge">
                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                    </span>
                                @endif

                                <div class="min-w-0 flex-1">
                                    <h2 class="text-[17px] leading-snug {{ $isUnread ? 'font-semibold' : 'font-medium' }}">
                                        <a href="{{ $boardHref }}" @if ($board->external_url) target="_blank" rel="noopener noreferrer" @endif class="ov1-board-title-link">{{ $board->title }}</a>
                                    </h2>
                                    @if ($board->description)
                                        <p class="text-[14px] text-[#50617a] mt-0.5 leading-snug">{{ $board->description }}</p>
                                    @endif
                                    @if (! $board->external_url)
                                        <div class="hidden md:flex lg:hidden items-center gap-2 mt-1.5 text-[12px] text-[#64748d] tabular-nums">
                                            <span>{{ trans_choice('astrabb.threads', (int) $board->threads_count, ['formatted' => number_format($board->threads_count, 0, ',', '.')]) }}</span>
                                            <span>·</span>
                                            <span>{{ trans_choice('astrabb.posts', (int) $board->posts_count, ['formatted' => number_format($board->posts_count, 0, ',', '.')]) }}</span>
                                        </div>
                                    @endif
                                    @if ($board->children->isNotEmpty())
                                        <div class="flex flex-wrap items-center gap-1.5 mt-2" role="group" aria-label="Unterforen von {{ $board->title }}">
                                            @foreach ($board->children as $sub)
                                                <a href="{{ route('forum.board', $sub) }}" class="ov1-subforum-chip">
                                                    {!! $sub->renderIconSvg('w-3.5 h-3.5 shrink-0') !!}
                                                    <span>{{ $sub->title }}</span>
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @if ($board->external_url)
                                <div class="lg:col-span-3 flex items-center justify-between lg:justify-end gap-3 text-[13px] lg:pl-7">
                                    <span class="text-[12px] text-[#64748d] truncate">{{ parse_url($board->external_url, PHP_URL_HOST) ?: $board->external_url }}</span>
                                    <a href="{{ $board->external_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-[#00a85b] hover:text-[#046c3a] whitespace-nowrap shrink-0">Externen Link öffnen</a>
                                </div>
                            @else
                                <div class="hidden lg:block text-center">
                                    <span class="text-[14px] font-semibold text-[#061b31] tabular-nums">{{ number_format($board->threads_count, 0, ',', '.') }}</span>
                                </div>

                                <div class="hidden lg:block text-center">
                                    <span class="text-[14px] font-medium text-[#50617a] tabular-nums">{{ number_format($board->posts_count, 0, ',', '.') }}</span>
                                </div>

                                @php $catHasLastPost = (bool) ($board->lastPost && $board->lastPost->thread); @endphp
                                <div class="{{ $catHasLastPost ? 'flex mt-2.5 pt-2.5 border-t border-[#edf2f7] pl-14 sm:pl-[64px] lg:mt-0 lg:pt-0 lg:border-t-0 lg:pl-7' : 'hidden lg:flex lg:pl-7' }} items-center gap-2.5 sm:gap-3 min-w-0">
                                    @if ($board->lastPost && $board->lastPost->thread)
                                        @php $lastAvatar = $board->lastPost->user?->resolvedAvatarUrl(); @endphp
                                        <a href="{{ route('members.show', $board->lastPost->user) }}" class="shrink-0">
                                            @if ($lastAvatar)
                                                <img src="{{ $lastAvatar }}" alt="" aria-hidden="true" class="w-8 h-8 rounded-full object-cover border border-[#e5edf5]">
                                            @else
                                                <span aria-hidden="true" class="w-8 h-8 rounded-full text-white text-[11px] font-semibold flex items-center justify-center" style="background-color: {{ $accent['color'] }};">{{ strtoupper(mb_substr($board->lastPost->user->name, 0, 1)) }}</span>
                                            @endif
                                        </a>
                                        <div class="min-w-0 flex-1">
                                            <a href="{{ $board->lastPost->permalinkUrl() }}" class="block text-[13.5px] font-medium text-[#061b31] hover:text-sky-700 line-clamp-2 leading-snug">
                                                {{ $board->lastPost->thread->title }}
                                            </a>
                                            <div class="text-[12px] text-[#64748d] mt-0.5 truncate">
                                                <a href="{{ route('members.show', $board->lastPost->user) }}" class="obb-role-text font-medium hover:underline" style="{{ $board->lastPost->user->group?->roleCssVars() }}">{{ $board->lastPost->user->name }}</a>
                                                <span class="mx-1">·</span>
                                                {!! \App\Support\HumanDate::html($board->lastPost->created_at) !!}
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
            {{-- MODERN: Bento Board Cards Grid --}}
            <div class="px-5 sm:px-6 py-5 sm:py-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($category->children as $board)
                        @php
                            $accent = $productAccents[$cardIdx % count($productAccents)];
                            $cardIdx++;
                            $isUnread = isset($unreadBoardIds[$board->id]);
                            if (! $isUnread) {
                                foreach ($board->children as $subCheck) {
                                    if (isset($unreadBoardIds[$subCheck->id])) {
                                        $isUnread = true;
                                        break;
                                    }
                                }
                            }
                            $boardHref = $board->external_url ?: route('forum.board', $board);
                            $mCustomColor = $board->resolvedIconColor();
                            $mIconColor = $mCustomColor ?? $accent['color'];
                            $mTileVars = $mCustomColor
                                ? "--tile-light-bg: color-mix(in srgb, {$mCustomColor} 11%, #ffffff); --tile-light-bd: color-mix(in srgb, {$mCustomColor} 28%, #ffffff); --tile-accent: {$mCustomColor}; --tile-accent-dark: {$mCustomColor};"
                                : "--tile-light-bg: {$accent['soft']}; --tile-light-bd: {$accent['border']}; --tile-accent: {$accent['color']}; --tile-accent-dark: {$accent['color_dark']};";
                            $mLastAvatar = $board->lastPost?->user?->resolvedAvatarUrl();
                        @endphp
                        <article class="ov1-bento-card flex flex-col justify-between group">
                            <div class="relative z-10 p-5 space-y-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if ($board->external_url && ! $mCustomColor)
                                            <span class="relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border bg-[#e6f9ef] border-[#b6f2c7] text-[#00b261]" title="Externer Link">
                                                {!! $board->renderIconSvg('w-5 h-5') !!}
                                            </span>
                                        @elseif ($board->is_closed && ! $mCustomColor)
                                            <span class="relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border bg-[#f1f5f9] border-[#e2e8f0] text-[#7d8ba4]" title="Forum geschlossen">
                                                {!! $board->renderIconSvg('w-5 h-5') !!}
                                            </span>
                                        @elseif ($isUnread)
                                            <span class="relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 text-white shadow-xs" style="background-color: {{ $mIconColor }};" title="Neue Beiträge">
                                                {!! $board->renderIconSvg('w-5 h-5') !!}
                                                <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-sky-400 ring-2 ring-white"></span>
                                            </span>
                                        @else
                                            <span class="ov1-board-tile-read relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border transition-colors" style="{{ $mTileVars }}" title="Keine neuen Beiträge">
                                                {!! $board->renderIconSvg('w-5 h-5') !!}
                                            </span>
                                        @endif

                                        <div class="min-w-0">
                                            <h2 class="text-[17px] {{ $isUnread ? 'font-semibold' : 'font-medium' }} tracking-[-0.015em] leading-snug">
                                                <a href="{{ $boardHref }}" @if ($board->external_url) target="_blank" rel="noopener noreferrer" @endif class="ov1-board-title-link">{{ $board->title }}</a>
                                            </h2>
                                        </div>
                                    </div>

                                    <a href="{{ $boardHref }}" @if ($board->external_url) target="_blank" rel="noopener noreferrer" @endif class="ov1-expand-badge" aria-label="{{ $board->title }} öffnen">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                                    </a>
                                </div>

                                @if ($board->description)
                                    <p class="text-[14px] text-[#50617a] leading-[1.5]">{{ $board->description }}</p>
                                @endif

                                @if ($board->children->isNotEmpty())
                                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                        @foreach ($board->children as $sub)
                                            <a href="{{ route('forum.board', $sub) }}" class="ov1-subforum-chip">
                                                {!! $sub->renderIconSvg('w-3.5 h-3.5 shrink-0') !!}
                                                <span>{{ $sub->title }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            @if (! $board->external_url)
                                <div class="relative z-10 border-t border-dashed border-[#e5edf5] bg-[#f8fafd]/85 px-5 py-3 space-y-2">
                                    <div class="flex items-center gap-3 text-[12px] text-[#64748d] tabular-nums">
                                        <span><strong class="font-semibold text-[#061b31]">{{ number_format($board->threads_count, 0, ',', '.') }}</strong> Themen</span>
                                        <span>·</span>
                                        <span><strong class="font-semibold text-[#061b31]">{{ number_format($board->posts_count, 0, ',', '.') }}</strong> Beiträge</span>
                                    </div>
                                    @if ($board->lastPost && $board->lastPost->thread)
                                        <div class="flex items-center gap-2.5">
                                            @if ($mLastAvatar)
                                                <img src="{{ $mLastAvatar }}" alt="" aria-hidden="true" class="w-6 h-6 rounded-full object-cover border border-[#e5edf5] shrink-0">
                                            @else
                                                <span aria-hidden="true" class="w-6 h-6 rounded-full text-white text-[10px] font-semibold flex items-center justify-center shrink-0" style="background-color: {{ $mIconColor }};">
                                                    {{ strtoupper(mb_substr($board->lastPost->user?->name ?? 'G', 0, 1)) }}
                                                </span>
                                            @endif
                                            <div class="min-w-0 flex-1">
                                                <a href="{{ $board->lastPost->permalinkUrl() }}" class="block text-[13px] font-medium text-[#061b31] hover:text-sky-700 line-clamp-2 leading-snug">
                                                    {{ $board->lastPost->thread->title }}
                                                </a>
                                                <div class="text-[12px] text-[#64748d] truncate mt-0.5">
                                                    {{ $board->lastPost->user?->name ?? 'Gast' }} · {!! \App\Support\HumanDate::html($board->lastPost->created_at) !!}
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

    {{-- 4. Optional "Aktive Themen dieser Kategorie" Block --}}
    @if ($category->show_active_threads && $activeThreads !== null)
        <section class="rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden">
            <x-panel-header title="Aktive Themen dieser Kategorie" />

            @if ($activeThreads->isNotEmpty())
                <div class="hidden lg:grid lg:grid-cols-12 gap-4 px-5 sm:px-6 py-2.5 bg-[#f8fafd] border-b border-[#e5edf5] text-[12px] font-semibold text-[#64748d]">
                    <div class="lg:col-span-7">Thema</div>
                    <div class="lg:col-span-1 text-center">Antworten</div>
                    <div class="lg:col-span-1 text-center">Aufrufe</div>
                    <div class="lg:col-span-3 text-left">Letzter Beitrag</div>
                </div>

                <div class="divide-y divide-[#edf2f7]">
                    @foreach ($activeThreads as $thread)
                        @include('partials.ov1-thread-row', [
                            'thread' => $thread,
                            'unreadThreadIds' => $unreadThreadIds ?? [],
                            'threadIdsWithAttachments' => $threadIdsWithAttachments ?? [],
                            'showBoard' => true,
                        ])
                    @endforeach
                </div>

                @if ($activeThreads->hasPages())
                    <div class="px-5 sm:px-6 py-4 border-t border-[#e5edf5] bg-white">
                        {{ $activeThreads->links('partials.origin-pagination') }}
                    </div>
                @endif
            @else
                <div class="px-6 py-10 text-center text-[14px] text-[#64748d]">
                    Keine aktiven Themen in dieser Kategorie.
                </div>
            @endif
        </section>
    @endif
@endsection
