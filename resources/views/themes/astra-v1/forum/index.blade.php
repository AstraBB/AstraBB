@extends('layouts.astra')

@section('title', 'Forenübersicht – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_stacked')
    @php
        $boardTitle = $obbSettings['board_title'] ?? 'AstraBB Community';
        $boardSubtitle = $obbSettings['board_subtitle'] ?? 'Community Forum';
        $viewMode = $boardViewMode ?? 'modern';
        $productAccents = [
            ['color' => '#00a6f4', 'color_dark' => '#38bdf8', 'soft' => '#f0f9ff', 'border' => '#b8e6fe', 'glow' => 'rgba(0, 188, 255, 0.16)', 'glow2' => 'rgba(56, 189, 248, 0.14)', 'motif' => 'hatched'],
        ];
        $cardIdx = 0;
    @endphp

    {{-- 1. Standalone Shoutbox Card --}}
    @if ($shoutboxEnabled)
        <section id="shoutbox" class="rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden">
            {{-- Card Header Bar --}}
            <div class="px-5 sm:px-6 py-2.5 bg-[#fcfdff] flex items-center justify-between gap-3">
                    <button
                        type="button"
                        id="ov1-shoutbox-toggle"
                        onclick="window.obbToggleCollapse('ov1-shoutbox-body', 'obb_shoutbox_collapsed', document.getElementById('ov1-shoutbox-chevron'))"
                        aria-controls="ov1-shoutbox-body"
                        aria-expanded="true"
                        class="inline-flex items-center gap-2 text-left bg-transparent border-0 p-0 cursor-pointer group"
                    >
                        <span class="text-[13px] font-semibold text-[#061b31] group-hover:text-sky-700 transition-colors">Shoutbox</span>
                        <span class="text-[#cbd5e1]" aria-hidden="true">&middot;</span>
                        <span class="text-[12px] font-normal text-[#64748d] tabular-nums">
                            {{ $shoutboxMessages->count() }} Nachrichten
                        </span>
                    </button>

                    <button
                        type="button"
                        onclick="window.obbToggleCollapse('ov1-shoutbox-body', 'obb_shoutbox_collapsed', document.getElementById('ov1-shoutbox-chevron'))"
                        aria-controls="ov1-shoutbox-body"
                        aria-expanded="true"
                        aria-label="Shoutbox ein- oder ausklappen"
                        class="inline-flex items-center gap-1.5 px-2 py-1 rounded-[4px] hover:bg-[#f0f9ff] text-[12px] font-medium text-[#64748d] hover:text-sky-700 bg-transparent border-0 cursor-pointer transition-colors"
                        title="Shoutbox ein-/ausklappen"
                    >
                        <span id="ov1-shoutbox-chevron" data-toggle-label="true">Einklappen</span>
                        <span class="ov1-collapse-chevron" aria-hidden="true">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                        </span>
                    </button>
                </div>

                {{-- Collapsible Stream + Unified Bottom Composer --}}
                <div id="ov1-shoutbox-body" class="ov1-collapsible border-t border-[#e5edf5]">
                    <div id="obb-shoutbox-messages" class="max-h-44 overflow-y-auto bg-white divide-y divide-[#f1f5f9]">
                        @forelse ($shoutboxMessages as $msg)
                            @php $msgAvatar = $msg->user?->resolvedAvatarUrl(); @endphp
                            <div class="group px-4 py-2 text-[12.5px] flex items-center justify-between gap-2.5 hover:bg-[#f8fafd] transition-colors">
                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                    <a href="{{ route('members.show', $msg->user) }}" class="shrink-0">
                                        @if ($msgAvatar)
                                            <img src="{{ $msgAvatar }}" alt="{{ $msg->user->name }}" class="w-5 h-5 rounded-full object-cover border border-[#e5edf5]">
                                        @else
                                            <span class="w-5 h-5 rounded-full bg-[#00a6f4] text-white text-[9.5px] font-semibold flex items-center justify-center">
                                                {{ strtoupper(mb_substr($msg->user->name, 0, 1)) }}
                                            </span>
                                        @endif
                                    </a>
                                    <div class="min-w-0 break-words">
                                        <span class="ov1-mono text-[10.5px] text-[#8a99ad] mr-1.5">{{ $msg->created_at->format('H:i') }}</span>
                                        <a href="{{ route('members.show', $msg->user) }}" class="obb-role-text font-semibold hover:underline" style="{{ $msg->user->group?->roleCssVars() }}">{{ $msg->user->name }}</a>:
                                        <span class="text-[#273951]">{!! \App\Support\BbCode::render($msg->body) !!}</span>
                                    </div>
                                </div>
                                @auth
                                    @if ($msg->user_id === auth()->id() || auth()->user()->canModerate())
                                        <form method="POST" action="{{ route('shoutbox.destroy', $msg) }}" class="inline shrink-0 opacity-0 group-hover:opacity-100 focus-within:opacity-100 transition-opacity">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="ov1-mono text-[10.5px] text-[#95a4ba] hover:text-[#d8351e] bg-transparent border-0 cursor-pointer" title="Löschen">✕</button>
                                        </form>
                                    @endif
                                @endauth
                            </div>
                        @empty
                            <div class="px-4 py-4 text-[12px] text-[#64748d]">Noch keine Shoutbox-Einträge.</div>
                        @endforelse
                    </div>

                    <div class="px-3 py-2.5 bg-[#fcfdff] border-t border-dashed border-[#e5edf5]">
                        @auth
                            <form method="POST" action="{{ route('shoutbox.store') }}" class="flex items-center gap-2">
                                @csrf
                                <input
                                    type="text"
                                    name="body"
                                    required
                                    maxlength="400"
                                    placeholder="Nachricht in die Shoutbox schreiben…"
                                    class="flex-1 h-[34px] px-3 rounded-[4px] bg-white border border-[#e5edf5] hover:border-[#d4dee9] focus:border-[#00bcff] text-[#061b31] text-[12.5px] placeholder-[#8a99ad] focus:outline-none focus:ring-2 focus:ring-[#00bcff]/15 transition-colors"
                                >
                                <button type="submit" class="ov1-btn-primary !h-[34px] !px-4 !text-[12.5px]">
                                    Senden <span class="ov1-chevron">›</span>
                                </button>
                            </form>
                        @else
                            <div class="px-1 text-[12px] text-[#64748d]">
                                <a href="{{ route('login') }}" class="font-semibold text-[#00a6f4] hover:underline">Anmelden</a>, um in der Shoutbox mitzuschreiben.
                            </div>
                        @endauth
                    </div>
                </div>
        </section>
    @endif

    {{-- 1b. Forenübersicht Header Bar (boxless) --}}
    <section class="px-1 pt-2 pb-0.5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-[24px] leading-[30px] sm:text-[30px] sm:leading-[36px] font-semibold tracking-[-0.025em] text-[#061b31]">
            Forenübersicht
        </h1>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('search.new', ['hours' => 24]) }}" class="ov1-btn-secondary ov1-btn-sm">
                Aktive Themen
            </a>

            @auth
                <form method="POST" action="{{ route('forum.mark-all-read') }}" class="inline">
                    @csrf
                    <button type="submit" class="ov1-btn-secondary ov1-btn-sm">
                        Alle als gelesen markieren
                    </button>
                </form>
            @endauth
        </div>
    </section>

    {{-- 2. Standalone Category Cards (each Category + its Forums is its own floating box!) --}}
    @foreach ($categories as $catIdx => $category)
        <section class="rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden">
            {{-- Section Header Band (Vibrant Saturated AstraBB Brand Gradient + White Typography) --}}
            <div class="ov1-cat-banner relative overflow-hidden">
                <div
                    class="absolute top-0 right-0 w-72 h-full ov1-hatched-white pointer-events-none opacity-75"
                    style="mask-image: radial-gradient(ellipse at top right, black 15%, transparent 74%); -webkit-mask-image: radial-gradient(ellipse at top right, black 15%, transparent 74%);"
                ></div>
                <div class="relative z-10 px-5 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        @php
                            $catHasIcon = ! empty($category->icon) && array_key_exists($category->icon, \App\Support\BoardIcons::catalog());
                        @endphp
                        <h2 class="text-[20px] sm:text-[22px] font-semibold tracking-[-0.02em] leading-[1.2] text-white">
                            <a
                                href="{{ route('forum.category', ['slug' => $category->resolvedSlug()]) }}"
                                class="inline-flex items-center gap-2 text-white hover:text-white hover:underline underline-offset-4 decoration-white/75 rounded-[3px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300"
                            >
                                @if ($catHasIcon)
                                    <span class="inline-flex items-center justify-center shrink-0 text-sky-300" aria-hidden="true">
                                        {!! \App\Support\BoardIcons::svg($category->icon, 'w-5 h-5') !!}
                                    </span>
                                @endif
                                <span>{{ $category->title }}</span>
                            </a>
                        </h2>
                        @if ($category->description)
                            <p class="text-[13.5px] text-white/85 mt-1">{{ $category->description }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            id="ov1-cat-btn-{{ $category->id }}"
                            onclick="window.obbToggleCollapse('ov1-cat-body-{{ $category->id }}', 'obb_cat_collapsed_{{ $category->id }}', this)"
                            aria-controls="ov1-cat-body-{{ $category->id }}"
                            aria-expanded="true"
                            aria-label="Kategorie {{ $category->title }} ein- oder ausklappen"
                            class="w-8 h-8 rounded-[4px] bg-white/15 hover:bg-white/25 border border-white/25 text-white flex items-center justify-center text-[12px] cursor-pointer transition-colors backdrop-blur-[2px]"
                            title="Kategorie {{ $category->title }} ein-/ausklappen"
                            data-toggle-icon="true"
                        ><span class="ov1-collapse-chevron" aria-hidden="true"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></span></button>
                    </div>
                </div>
            </div>

            <div id="ov1-cat-body-{{ $category->id }}" class="ov1-collapsible border-t border-[#e5edf5]">
                @if ($viewMode === 'classic')
                    {{-- Integrated Classic Column Headings on clean primary surface (collapses completely with the category!) --}}
                    <div class="bg-white hidden lg:grid lg:grid-cols-[minmax(0,50%)_8%_8%_minmax(0,34%)] items-center px-5 sm:px-6 py-2.5 border-b border-dashed border-[#e5edf5] text-[12px] font-semibold text-[#64748d]">
                        <div>Forum</div>
                        <div class="text-center">Themen</div>
                        <div class="text-center">Beiträge</div>
                        <div class="lg:pl-7">Letzter Beitrag</div>
                    </div>
                    {{-- KLASSISCH: Full-width aligned horizontal forum rows --}}
                    <div class="divide-y divide-[#edf2f7]">
                        @foreach ($category->children as $board)
                            @php
                                $accent = $productAccents[$cardIdx % count($productAccents)];
                                $cardIdx++;
                                $isUnread = isset($unreadBoardIds[$board->id]);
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
                                                <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-[#00bcff] ring-2 ring-white"></span>
                                            </span>
                                        @else
                                            <span class="ov1-board-tile-read relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border" style="{{ $tileVars }}" title="Keine neuen Beiträge">
                                                {!! $board->renderIconSvg('w-5 h-5') !!}
                                            </span>
                                        @endif

                                        <div class="min-w-0 flex-1">
                                            <h3 class="text-[17.5px] leading-snug {{ $isUnread ? 'font-semibold' : 'font-medium' }}">
                                                <a href="{{ $boardHref }}" @if ($board->external_url) target="_blank" rel="noopener noreferrer" @endif class="ov1-board-title-link">{{ $board->title }}</a>
                                            </h3>
                                            @if ($board->description)
                                                <p class="text-[14px] text-[#50617a] mt-0.5 leading-snug">{{ $board->description }}</p>
                                            @endif
                                            @if (! $board->external_url)
                                                <div class="flex lg:hidden items-center gap-2 mt-1.5 ov1-mono text-[11.5px] text-[#64748d]">
                                                    <span>{{ trans_choice('astrabb.threads', (int) $board->threads_count, ['formatted' => number_format($board->threads_count, 0, ',', '.')]) }}</span>
                                                    <span>·</span>
                                                    <span>{{ trans_choice('astrabb.posts', (int) $board->posts_count, ['formatted' => number_format($board->posts_count, 0, ',', '.')]) }}</span>
                                                </div>
                                            @endif
                                            @if ($board->children->isNotEmpty())
                                                <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                                    <span class="text-[11.5px] font-medium text-[#64748d]">Unterforen:</span>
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
                                            <span class="ov1-mono text-[12px] text-[#64748d] truncate">{{ parse_url($board->external_url, PHP_URL_HOST) ?: $board->external_url }}</span>
                                            <a href="{{ $board->external_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-[#00a85b] hover:text-[#046c3a] whitespace-nowrap shrink-0">Externen Link öffnen</a>
                                        </div>
                                    @else
                                        <div class="hidden lg:block text-center">
                                            <span class="text-[14.5px] font-semibold text-[#061b31] ov1-num">{{ number_format($board->threads_count, 0, ',', '.') }}</span>
                                        </div>

                                        <div class="hidden lg:block text-center">
                                            <span class="text-[14.5px] font-medium text-[#50617a] ov1-num">{{ number_format($board->posts_count, 0, ',', '.') }}</span>
                                        </div>

                                        <div class="flex items-center gap-3 min-w-0 lg:pl-7">
                                            @if ($board->lastPost && $board->lastPost->thread)
                                                @php $lastAvatar = $board->lastPost->user?->resolvedAvatarUrl(); @endphp
                                                <a href="{{ route('members.show', $board->lastPost->user) }}" class="shrink-0">
                                                    @if ($lastAvatar)
                                                        <img src="{{ $lastAvatar }}" alt="{{ $board->lastPost->user->name }}" class="w-8 h-8 rounded-full object-cover border border-[#e5edf5]">
                                                    @else
                                                        <span class="w-8 h-8 rounded-full text-white text-[11px] font-semibold flex items-center justify-center" style="background-color: {{ $accent['color'] }};">{{ strtoupper(mb_substr($board->lastPost->user->name, 0, 1)) }}</span>
                                                    @endif
                                                </a>
                                                <div class="min-w-0 flex-1">
                                                    <a href="{{ $board->lastPost->permalinkUrl() }}" class="block text-[13.5px] font-medium text-[#061b31] hover:text-[#00a6f4] line-clamp-2 leading-snug">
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
                    {{-- MODERN: Signature Bento Board Cards Grid with Individual SVG Line Icons & 2-Line Last Post Titles --}}
                    <div class="px-5 sm:px-8 py-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($category->children as $board)
                                @php
                                    $accent = $productAccents[$cardIdx % count($productAccents)];
                                    $cardIdx++;
                                    $isUnread = isset($unreadBoardIds[$board->id]);
                                    $boardHref = $board->external_url ?: route('forum.board', $board);
                                    $iconKey = $board->resolvedIconKey();
                                    $tileVars = "--tile-light-bg: {$accent['soft']}; --tile-light-bd: {$accent['border']}; --tile-accent: {$accent['color']}; --tile-accent-dark: {$accent['color_dark']};";
                                @endphp

                                <article class="ov1-bento-card flex flex-col justify-between group">
                                    {{-- Subtle Background Motif --}}
                                    @if ($accent['motif'] === 'hatched')
                                        <div class="absolute top-0 right-0 w-36 h-24 ov1-hatched-corner pointer-events-none" style="mask-image: radial-gradient(ellipse at top right, black 20%, transparent 75%); -webkit-mask-image: radial-gradient(ellipse at top right, black 20%, transparent 75%);"></div>
                                    @elseif ($accent['motif'] === 'hatched-pink')
                                        <div class="absolute bottom-10 right-0 w-40 h-28 ov1-hatched-pink pointer-events-none" style="mask-image: radial-gradient(ellipse at bottom right, black 20%, transparent 75%); -webkit-mask-image: radial-gradient(ellipse at bottom right, black 20%, transparent 75%);"></div>
                                    @elseif ($accent['motif'] === 'lattice')
                                        <div class="absolute inset-0 ov1-lattice opacity-55 pointer-events-none" style="mask-image: linear-gradient(to bottom, transparent 10%, black 60%, transparent 100%); -webkit-mask-image: linear-gradient(to bottom, transparent 10%, black 60%, transparent 100%);"></div>
                                        <div class="absolute -bottom-8 left-4 right-4 h-16 rounded-full blur-2xl opacity-60 group-hover:opacity-90 transition-opacity pointer-events-none" style="background: linear-gradient(90deg, {{ $accent['glow'] }}, {{ $accent['glow2'] }});"></div>
                                    @else
                                        <div class="absolute -bottom-10 -right-10 w-44 h-36 rounded-full blur-2xl opacity-60 group-hover:opacity-95 transition-opacity pointer-events-none" style="background: radial-gradient(circle, {{ $accent['glow'] }} 0%, {{ $accent['glow2'] }} 55%, transparent 100%);"></div>
                                    @endif

                                    {{-- Card Body --}}
                                    <div class="relative z-10 p-5 space-y-3">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex items-center gap-3 min-w-0">
                                                {{-- Individual SVG Line Icon + Custom Color Support --}}
                                                @php
                                                    $mCustomColor = $board->resolvedIconColor();
                                                    $mIconColor = $mCustomColor ?? $accent['color'];
                                                    $mTileVars = $mCustomColor
                                                        ? "--tile-light-bg: color-mix(in srgb, {$mCustomColor} 11%, #ffffff); --tile-light-bd: color-mix(in srgb, {$mCustomColor} 28%, #ffffff); --tile-accent: {$mCustomColor}; --tile-accent-dark: {$mCustomColor};"
                                                        : $tileVars;
                                                @endphp
                                                @if ($board->external_url && ! $mCustomColor)
                                                    <span class="relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border bg-[#e6f9ef] border-[#b6f2c7] text-[#00b261]" title="Externer Link">
                                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                                    </span>
                                                @elseif ($board->is_closed && ! $mCustomColor)
                                                    <span class="relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border bg-[#f1f5f9] border-[#e2e8f0] text-[#7d8ba4]" title="Forum geschlossen (Archiv)">
                                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                                    </span>
                                                @elseif ($isUnread)
                                                    <span class="relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 text-white shadow-xs" style="background-color: {{ $mIconColor }};" title="Neue, ungelesene Beiträge vorhanden">
                                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                                        <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-[#00bcff] ring-2 ring-white"></span>
                                                    </span>
                                                @else
                                                    <span class="ov1-board-tile-read relative w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border transition-colors" style="{{ $mTileVars }}" title="Keine neuen Beiträge">
                                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                                    </span>
                                                @endif

                                                <div class="min-w-0">
                                                    <h3 class="text-[17.5px] {{ $isUnread ? 'font-semibold' : 'font-medium' }} tracking-[-0.015em] leading-snug">
                                                        <a
                                                            href="{{ $boardHref }}"
                                                            @if ($board->external_url) target="_blank" rel="noopener noreferrer" @endif
                                                            class="ov1-board-title-link"
                                                        >{{ $board->title }}</a>
                                                    </h3>
                                                </div>
                                            </div>

                                            <a
                                                href="{{ $boardHref }}"
                                                @if ($board->external_url) target="_blank" rel="noopener noreferrer" @endif
                                                class="ov1-expand-badge"
                                                title="Forum öffnen"
                                                aria-label="{{ $board->title }} öffnen"
                                            >
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                                            </a>
                                        </div>

                                        @if ($board->description)
                                            <p class="text-[14px] text-[#50617a] leading-[1.5]">
                                                {{ $board->description }}
                                            </p>
                                        @endif

                                        @if ($board->children->isNotEmpty())
                                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                                @foreach ($board->children as $sub)
                                                    <a
                                                        href="{{ route('forum.board', $sub) }}"
                                                        class="ov1-subforum-chip"
                                                    >
                                                        {!! $sub->renderIconSvg('w-3.5 h-3.5 shrink-0') !!}
                                                        <span>{{ $sub->title }}</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Card Footer: External Link Target OR Metrics + 2-Line Latest Activity Row --}}
                                    @if ($board->external_url)
                                        @php $extHost = parse_url($board->external_url, PHP_URL_HOST) ?: $board->external_url; @endphp
                                        <div class="relative z-10 border-t border-dashed border-[#e5edf5] bg-[#f8fafd]/85 px-5 py-3 flex items-center justify-between gap-2 text-[12.5px]">
                                            <span class="ov1-mono text-[#64748d] truncate">{{ $extHost }}</span>
                                            <a
                                                href="{{ $board->external_url }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="font-medium text-[#00a85b] hover:text-[#046c3a] whitespace-nowrap shrink-0 inline-flex items-center gap-1"
                                            >
                                                <span>Öffnen</span>
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h6v6"/><path d="M10 14 21 3"/></svg>
                                            </a>
                                        </div>
                                    @else
                                        <div class="relative z-10 border-t border-dashed border-[#e5edf5] bg-[#f8fafd]/85 px-5 py-3 space-y-2">
                                            <div class="flex items-center justify-between text-[12px] ov1-mono text-[#64748d]">
                                                <span>{{ trans_choice('astrabb.threads', (int) $board->threads_count, ['formatted' => number_format($board->threads_count, 0, ',', '.')]) }}</span>
                                                <span class="text-[#bac8da]">·</span>
                                                <span>{{ trans_choice('astrabb.posts', (int) $board->posts_count, ['formatted' => number_format($board->posts_count, 0, ',', '.')]) }}</span>
                                            </div>

                                            @if ($board->lastPost && $board->lastPost->thread)
                                                @php $lastAvatar = $board->lastPost->user?->resolvedAvatarUrl(); @endphp
                                                <div class="pt-2 border-t border-[#e5edf5]/80 flex items-start gap-2.5">
                                                    <a href="{{ route('members.show', $board->lastPost->user) }}" class="shrink-0 mt-0.5" title="{{ $board->lastPost->user->name }}">
                                                        @if ($lastAvatar)
                                                            <img src="{{ $lastAvatar }}" alt="{{ $board->lastPost->user->name }}" class="w-7 h-7 rounded-full object-cover border border-[#e5edf5] bg-white">
                                                        @else
                                                            <span
                                                                class="w-7 h-7 rounded-full text-white text-[11px] font-semibold flex items-center justify-center"
                                                                style="background-color: {{ $accent['color'] }};"
                                                            >
                                                                {{ strtoupper(mb_substr($board->lastPost->user->name, 0, 1)) }}
                                                            </span>
                                                        @endif
                                                    </a>
                                                    <div class="min-w-0 flex-1">
                                                        <a
                                                            href="{{ $board->lastPost->permalinkUrl() }}"
                                                            class="block text-[13px] font-medium text-[#061b31] hover:text-[#00a6f4] line-clamp-2 leading-snug"
                                                        >
                                                            {{ $board->lastPost->thread->title }}
                                                        </a>
                                                        <div class="text-[12px] text-[#64748d] mt-0.5 truncate">
                                                            <a href="{{ route('members.show', $board->lastPost->user) }}" class="obb-role-text font-medium hover:underline" style="{{ $board->lastPost->user->group?->roleCssVars() }}">{{ $board->lastPost->user->name }}</a>
                                                            <span class="mx-1 text-[#bac8da]">·</span>
                                                            {!! \App\Support\HumanDate::html($board->lastPost->created_at) !!}
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="pt-2 border-t border-[#e5edf5]/80 text-[12px] text-[#7d8ba4]">
                                                    Noch keine Beiträge vorhanden
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endforeach

    {{-- Classic AstraBB Icon Legend (boxless) --}}
    <section class="px-1 py-1.5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <span class="ov1-mono text-[10.5px] font-semibold uppercase tracking-[0.07em] text-[#64748d]">
                Icon-Legende
            </span>

            <div class="flex flex-wrap items-center gap-x-6 gap-y-2.5 text-[12px] text-[#50617a]">
                {{-- Neue Beiträge --}}
                <div class="inline-flex items-center gap-2">
                    <span class="relative w-6 h-6 rounded-[5px] bg-[#00a6f4] text-white flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path d="M3 4.2C3 3.54 3.54 3 4.2 3H11.8C12.46 3 13 3.54 13 4.2V9.8C13 10.46 12.46 11 11.8 11H6.2L3.5 13.2V11H4.2C3.54 11 3 10.46 3 9.8V4.2Z" stroke-linejoin="round"/>
                        </svg>
                        <span class="absolute -top-0.5 -right-0.5 w-2 h-2 rounded-full bg-[#00bcff] ring-2 ring-white"></span>
                    </span>
                    <span class="font-medium text-[#061b31]">Neue Beiträge</span>
                </div>

                {{-- Keine neuen Beiträge --}}
                <div class="inline-flex items-center gap-2">
                    <span class="ov1-board-tile-read w-6 h-6 rounded-[5px] border flex items-center justify-center shrink-0" style="--tile-light-bg: #f0f9ff; --tile-light-bd: #dff2fe; --tile-accent: #00a6f4; --tile-accent-dark: #74d4ff;">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6">
                            <path d="M3 4.2C3 3.54 3.54 3 4.2 3H11.8C12.46 3 13 3.54 13 4.2V9.8C13 10.46 12.46 11 11.8 11H6.2L3.5 13.2V11H4.2C3.54 11 3 10.46 3 9.8V4.2Z" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span>Keine neuen Beiträge</span>
                </div>

                {{-- Forum geschlossen --}}
                <div class="inline-flex items-center gap-2">
                    <span class="w-6 h-6 rounded-[5px] bg-white border border-[#e5edf5] text-[#95a4ba] flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6">
                            <rect x="3.5" y="7" width="9" height="6.5" rx="1.5"/>
                            <path d="M5.5 7V5.2C5.5 3.8 6.6 2.8 8 2.8C9.4 2.8 10.5 3.8 10.5 5.2V7" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <span>Forum geschlossen</span>
                </div>

                {{-- Externer Link --}}
                <div class="inline-flex items-center gap-2">
                    <span class="w-6 h-6 rounded-[5px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#00b261] flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6">
                            <path d="M6.5 3.5H3.5V12.5H12.5V9.5M9.5 3.5H12.5V6.5M12.5 3.5L7 9" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span>Externer Link</span>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Standalone Compact Dark Statistiken Card --}}
    <section class="ov1-dark-section ov1-stats-dark rounded-[8px] border border-[#1a263d] relative overflow-hidden px-5 py-4 space-y-4">
        <div
            class="absolute top-0 right-0 w-72 h-40 ov1-hatched-white pointer-events-none opacity-65"
            style="mask-image: radial-gradient(ellipse at top right, black 15%, transparent 74%); -webkit-mask-image: radial-gradient(ellipse at top right, black 15%, transparent 74%);"
        ></div>

        {{-- Section Header Row --}}
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-2.5">
            <h2 class="text-[16px] sm:text-[17px] font-semibold tracking-[-0.015em] text-white leading-tight">
                Statistiken
            </h2>

            <div class="flex flex-wrap items-center gap-2">
                @if ($obbFeatures['online_list'])
                    <a
                        href="{{ route('online') }}"
                        class="inline-flex items-center gap-1.5 h-[28px] px-2.5 rounded-[4px] bg-white/[0.08] hover:bg-[#00a6f4] border border-white/[0.14] hover:border-[#38bdf8] text-white ov1-mono text-[11px] font-medium transition-colors"
                    >
                        <span class="relative flex h-1.5 w-1.5 shrink-0">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#00b261] opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-[#00b261]"></span>
                        </span>
                        <span>{{ $onlineUsers->count() }} online</span>
                    </a>
                @endif
                @if ($obbFeatures['stats'])
                    <a href="{{ route('stats') }}" class="inline-flex items-center justify-center gap-1 h-[28px] px-2.5 rounded-[4px] bg-white/[0.05] hover:bg-white/[0.12] border border-white/[0.14] text-[#cbd5e1] hover:text-white text-[12px] font-medium transition-colors">
                        Alle Statistiken ›
                    </a>
                @endif
            </div>
        </div>

        {{-- Compact 4-Column Hairline KPI Strip --}}
        <div class="relative z-10 rounded-[6px] bg-white/[0.04] border border-white/[0.09] grid grid-cols-2 lg:grid-cols-4 overflow-hidden">
            <div class="px-3.5 py-2.5 border-r border-b lg:border-b-0 border-white/[0.08]">
                <div class="text-[11px] font-medium text-[#94a3b8]">Mitglieder</div>
                <div class="mt-0.5 flex items-baseline gap-1.5">
                    <span class="text-[18px] sm:text-[19px] font-semibold tracking-[-0.02em] text-white ov1-num leading-tight">{{ number_format($stats['users'], 0, ',', '.') }}</span>
                    <span class="text-[10.5px] text-[#64748b] truncate">Konten</span>
                </div>
            </div>

            <div class="px-3.5 py-2.5 lg:border-r border-b lg:border-b-0 border-white/[0.08]">
                <div class="text-[11px] font-medium text-[#94a3b8]">Themen insgesamt</div>
                <div class="mt-0.5 flex items-baseline gap-1.5">
                    <span class="text-[18px] sm:text-[19px] font-semibold tracking-[-0.02em] text-white ov1-num leading-tight">{{ number_format($stats['threads'], 0, ',', '.') }}</span>
                    <span class="text-[10.5px] text-[#64748b] truncate">inkl. Archiv</span>
                </div>
            </div>

            <div class="px-3.5 py-2.5 border-r border-white/[0.08]">
                <div class="text-[11px] font-medium text-[#94a3b8]">Beiträge</div>
                <div class="mt-0.5 flex items-baseline gap-1.5">
                    <span class="text-[18px] sm:text-[19px] font-semibold tracking-[-0.02em] text-white ov1-num leading-tight">{{ number_format($stats['posts'], 0, ',', '.') }}</span>
                    <span class="ov1-mono text-[10px] text-[#64748b] truncate">Ø {{ $stats['posts_per_day'] }}/Tag</span>
                </div>
            </div>

            <div class="px-3.5 py-2.5">
                <div class="text-[11px] font-medium text-[#94a3b8]">Online-Rekord</div>
                <div class="mt-0.5 flex items-baseline gap-1.5">
                    <span class="text-[18px] sm:text-[19px] font-semibold tracking-[-0.02em] text-white ov1-num leading-tight">{{ number_format($stats['online_record_count'], 0, ',', '.') }}</span>
                    <span class="ov1-mono text-[10px] text-[#64748b] truncate">{{ $stats['online_record_at'] }}</span>
                </div>
            </div>
        </div>

        {{-- Active Users with Role Colors, Mini-Avatars, Birthdays & Newest Member Bar --}}
        <div class="relative z-10 space-y-3">
            @if ($obbFeatures['online_list'])
                @php
                    $legendGroups = \App\Models\UserGroup::query()
                        ->where('is_team', true)
                        ->orderBy('sort_order')
                        ->get();
                @endphp

                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="ov1-mono text-[10px] font-semibold uppercase tracking-[0.08em] text-[#94a3b8]">
                            Gerade aktiv ({{ $onlineUsers->count() }})
                        </span>

                        @if ($legendGroups->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-x-3.5 gap-y-1 text-[11px] text-[#94a3b8]">
                                @foreach ($legendGroups as $lg)
                                    <span class="obb-role-text inline-flex items-center gap-1.5 font-medium" style="{{ $lg->roleCssVars() }}">
                                        <span class="w-1.5 h-1.5 rounded-full shrink-0 bg-current"></span>
                                        <span>{{ $lg->title }}</span>
                                    </span>
                                @endforeach
                                <span class="inline-flex items-center gap-1.5 text-[#cbd5e1]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#94a3b8] shrink-0"></span>
                                    <span>Mitglieder</span>
                                </span>
                            </div>
                        @endif
                    </div>

                    @if ($onlineUsers->isNotEmpty())
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach ($onlineUsers as $ou)
                                @php
                                    $ouAvatar = $ou->resolvedAvatarUrl();
                                    $isTeamPill = $ou->is_admin || $ou->group?->is_team || $ou->group?->can_access_acp || $ou->group?->can_moderate;
                                @endphp
                                <a
                                    href="{{ route('members.show', $ou) }}"
                                    title="{{ $ou->name }} · {{ $ou->group?->resolvedSingularTitle() ?? 'Mitglied' }}"
                                    class="inline-flex items-center gap-1.5 pl-1 pr-2.5 py-0.5 rounded-full text-[11.5px] transition-colors {{ $isTeamPill ? 'obb-role-badge font-semibold hover:brightness-95' : 'bg-white/[0.06] hover:bg-white/[0.12] border border-white/[0.12] text-[#e2e8f0] font-medium' }}"
                                    @if ($isTeamPill && $ou->group) style="{{ $ou->group->roleCssVars() }}" @endif
                                >
                                    @if ($ouAvatar)
                                        <img src="{{ $ouAvatar }}" alt="" aria-hidden="true" class="w-4 h-4 rounded-full object-cover shrink-0 border border-white/15">
                                    @else
                                        <span aria-hidden="true" class="w-4 h-4 rounded-full bg-[#00a6f4] text-white text-[9px] font-semibold flex items-center justify-center shrink-0">
                                            {{ strtoupper(mb_substr($ou->name, 0, 1)) }}
                                        </span>
                                    @endif
                                    <span>{{ $ou->name }}</span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <span class="text-[12px] text-[#94a3b8]">Keine registrierten Benutzer online.</span>
                    @endif
                </div>
            @endif

            @if ($obbFeatures['birthdays'] && $todayBirthdays->isNotEmpty())
                <div class="px-3.5 py-2 rounded-[6px] bg-[#fff2d8] border border-[#f9b900]/45 text-[12px] text-[#9a5500] flex flex-wrap items-center gap-2">
                    <span class="ov1-mono text-[10px] font-semibold uppercase tracking-wider">🎂 Geburtstage heute:</span>
                    @foreach ($todayBirthdays as $bu)
                        <a href="{{ route('members.show', $bu) }}" class="font-semibold text-white hover:text-[#fcd34d] hover:underline">{{ $bu->name }} ({{ $bu->birthday->age }})</a>@if (!$loop->last), @endif
                    @endforeach
                </div>
            @endif

            @if ($stats['newest_user'])
                @php $newestAvatar = $stats['newest_user']->resolvedAvatarUrl(); @endphp
                <div class="pt-3 border-t border-white/[0.10] flex flex-wrap items-center justify-between gap-2.5 text-[11.5px] text-[#94a3b8]">
                    <div class="inline-flex items-center gap-2">
                        <span>Neuestes Mitglied:</span>
                        <a href="{{ route('members.show', $stats['newest_user']) }}" class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-white/[0.07] hover:bg-white/[0.14] border border-white/[0.12] text-white font-medium transition-colors">
                            @if ($newestAvatar)
                                <img src="{{ $newestAvatar }}" alt="" aria-hidden="true" class="w-3.5 h-3.5 rounded-full object-cover">
                            @endif
                            <span>{{ $stats['newest_user']->name }}</span>
                            <span class="text-[#74d4ff]">›</span>
                        </a>
                    </div>
                    <span class="ov1-mono text-[10px] text-[#94a3b8]">
                        Letzte Aktualisierung: {{ now()->format('H:i') }} Uhr
                    </span>
                </div>
            @endif
        </div>
    </section>

    <script>
        (function () {
            const prefersReducedMotion = function () {
                return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            };
            const collapseState = Object.create(null);

            const syncCollapseUi = function (targetId, collapsed, btn) {
                document.querySelectorAll('[aria-controls="' + targetId + '"]').forEach(function (ctrl) {
                    ctrl.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                });
                if (!btn) return;
                if (btn.dataset.toggleLabel) {
                    btn.textContent = collapsed ? 'Ausklappen' : 'Einklappen';
                }
            };

            const applyInstantState = function (el, collapsed) {
                el.style.transition = '';
                el.style.height = '';
                el.style.opacity = '';
                el.classList.toggle('hidden', collapsed);
                if (collapsed) {
                    el.setAttribute('inert', '');
                } else {
                    el.removeAttribute('inert');
                }
            };

            window.obbToggleCollapse = function (targetId, storageKey, btn) {
                const el = document.getElementById(targetId);
                if (!el) return;

                const currentlyCollapsed = typeof collapseState[targetId] === 'boolean'
                    ? collapseState[targetId]
                    : el.classList.contains('hidden');
                const nextCollapsed = !currentlyCollapsed;
                collapseState[targetId] = nextCollapsed;

                try { localStorage.setItem(storageKey, nextCollapsed ? '1' : '0'); } catch (e) {}
                syncCollapseUi(targetId, nextCollapsed, btn);

                if (prefersReducedMotion()) {
                    applyInstantState(el, nextCollapsed);
                    return;
                }

                // Cancel any pending transitionend handler cleanly for rapid mid-flight clicks
                if (el._ov1OnEnd) {
                    el.removeEventListener('transitionend', el._ov1OnEnd);
                    el._ov1OnEnd = null;
                }

                if (nextCollapsed) {
                    // Collapse: measure current live height -> animate to 0
                    const startHeight = el.getBoundingClientRect().height;
                    el.style.height = startHeight + 'px';
                    el.style.opacity = getComputedStyle(el).opacity || '1';
                    el.setAttribute('inert', '');
                    void el.offsetHeight;
                    el.style.height = '0px';
                    el.style.opacity = '0';

                    const onEnd = function (ev) {
                        if (ev.target !== el || ev.propertyName !== 'height') return;
                        el.removeEventListener('transitionend', onEnd);
                        el._ov1OnEnd = null;
                        if (collapseState[targetId]) {
                            el.classList.add('hidden');
                            el.style.height = '';
                            el.style.opacity = '';
                        }
                    };
                    el._ov1OnEnd = onEnd;
                    el.addEventListener('transitionend', onEnd);
                } else {
                    // Expand: reveal from current height (or 0 if hidden) -> scrollHeight -> auto
                    const wasHidden = el.classList.contains('hidden');
                    const startHeight = wasHidden ? 0 : el.getBoundingClientRect().height;
                    el.classList.remove('hidden');
                    el.removeAttribute('inert');
                    el.style.height = 'auto';
                    const targetHeight = el.scrollHeight;
                    el.style.height = startHeight + 'px';
                    el.style.opacity = wasHidden ? '0' : (getComputedStyle(el).opacity || '0');
                    void el.offsetHeight;
                    el.style.height = targetHeight + 'px';
                    el.style.opacity = '1';

                    const onEnd = function (ev) {
                        if (ev.target !== el || ev.propertyName !== 'height') return;
                        el.removeEventListener('transitionend', onEnd);
                        el._ov1OnEnd = null;
                        if (!collapseState[targetId]) {
                            el.style.height = '';
                            el.style.opacity = '';
                        }
                    };
                    el._ov1OnEnd = onEnd;
                    el.addEventListener('transitionend', onEnd);
                }
            };

            // Initial load: restore saved state IMMEDIATELY without triggering animation
            const restore = function (targetId, storageKey, btnId) {
                try {
                    const collapsed = localStorage.getItem(storageKey) === '1';
                    collapseState[targetId] = collapsed;
                    const el = document.getElementById(targetId);
                    const btn = document.getElementById(btnId);
                    if (el) applyInstantState(el, collapsed);
                    syncCollapseUi(targetId, collapsed, btn);
                } catch (e) {}
            };

            restore('ov1-shoutbox-body', 'obb_shoutbox_collapsed', 'ov1-shoutbox-chevron');
            @foreach ($categories as $category)
                restore('ov1-cat-body-{{ $category->id }}', 'obb_cat_collapsed_{{ $category->id }}', 'ov1-cat-btn-{{ $category->id }}');
            @endforeach

            const box = document.getElementById('obb-shoutbox-messages');
            if (box) {
                box.scrollTop = box.scrollHeight;
            }
        })();
    </script>
@endsection
