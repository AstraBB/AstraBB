@extends('layouts.astra')

@section('title', 'Forenübersicht – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_stacked')
    @php
        $boardTitle = $obbSettings['board_title'] ?? 'AstraBB Community';
        $boardSubtitle = $obbSettings['board_subtitle'] ?? 'Austausch, Hilfe und Diskussionen rund um AstraBB, Technik & Design';
        $viewMode = $boardViewMode ?? 'classic';
        $monthsDe = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
        $editionDate = now()->format('d. ').$monthsDe[(int) now()->format('n')].now()->format(' Y');
    @endphp

    {{-- 1. Swiss Editorial Masthead --}}
    <section class="pt-1 pb-2 space-y-4">

        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="min-w-0 space-y-1">
                <div class="at-mono text-[10.5px] uppercase tracking-[0.14em] text-[var(--at-accent)] font-semibold">
                    Ausgabe · {{ $editionDate }}
                </div>
                <h1 class="at-serif text-[30px] sm:text-[38px] font-semibold tracking-[-0.03em] leading-[1.08] text-[var(--at-ink)]">
                    Forenübersicht
                </h1>
                @if ($boardSubtitle)
                    <p class="text-[14px] text-[var(--at-muted)] max-w-xl leading-relaxed pt-0.5">
                        {{ $boardSubtitle }}
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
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
        </div>
    </section>

    {{-- 2. Collapsible Editorial Studio Shoutbox --}}
    @if ($shoutboxEnabled)
        <section id="shoutbox" class="at-card overflow-hidden">
            <div class="px-4 sm:px-5 py-2.5 bg-[var(--at-surface-alt)] flex items-center justify-between gap-2">
                <button
                    type="button"
                    id="ov1-shoutbox-toggle"
                    onclick="window.obbToggleCollapse('ov1-shoutbox-body', 'obb_shoutbox_collapsed', document.getElementById('ov1-shoutbox-chevron'))"
                    aria-controls="ov1-shoutbox-body"
                    aria-expanded="true"
                    class="inline-flex items-center gap-2 text-left bg-transparent border-0 p-0 cursor-pointer whitespace-nowrap min-w-0"
                >
                    <span class="w-1.5 h-1.5 rounded-full bg-[var(--at-accent)] shrink-0"></span>
                    <span class="at-mono text-[10.5px] font-semibold uppercase tracking-[0.1em] text-[var(--at-ink)]">Studio-Shoutbox</span>
                    <span class="hidden sm:inline text-[var(--at-rule-strong)]">·</span>
                    <span class="hidden sm:inline at-mono text-[10.5px] text-[var(--at-muted)]">{{ $shoutboxMessages->count() }} Einträge</span>
                </button>

                <button
                    type="button"
                    onclick="window.obbToggleCollapse('ov1-shoutbox-body', 'obb_shoutbox_collapsed', document.getElementById('ov1-shoutbox-chevron'))"
                    aria-controls="ov1-shoutbox-body"
                    aria-expanded="true"
                    class="px-2 py-0.5 rounded-[5px] text-[11.5px] font-medium text-[var(--at-muted)] hover:text-[var(--at-accent)] bg-transparent border-0 cursor-pointer transition-colors whitespace-nowrap shrink-0"
                >
                    <span id="ov1-shoutbox-chevron" data-toggle-label="true">Einklappen ▾</span>
                </button>
            </div>

            <div id="ov1-shoutbox-body" class="border-t border-[var(--at-rule)]">
                <div id="obb-shoutbox-messages" class="max-h-44 overflow-y-auto divide-y divide-[var(--at-rule)]">
                    @forelse ($shoutboxMessages as $msg)
                        @php $msgAvatar = $msg->user?->resolvedAvatarUrl(); @endphp
                        <div class="group px-5 py-2 text-[13px] flex items-center justify-between gap-2.5 hover:bg-[var(--at-surface-hover)] transition-colors">
                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                <a href="{{ route('members.show', $msg->user) }}" class="shrink-0">
                                    @if ($msgAvatar)
                                        <img src="{{ $msgAvatar }}" alt="" aria-hidden="true" class="w-5 h-5 rounded-full object-cover border border-[var(--at-rule-strong)]">
                                    @else
                                        <span aria-hidden="true" class="w-5 h-5 rounded-full bg-[var(--at-accent)] text-[#FCFBF8] text-[9.5px] font-semibold flex items-center justify-center">
                                            {{ strtoupper(mb_substr($msg->user->name, 0, 1)) }}
                                        </span>
                                    @endif
                                </a>
                                <div class="min-w-0 break-words">
                                    <span class="at-mono text-[10.5px] text-[var(--at-faint)] mr-1.5">{{ $msg->created_at->format('H:i') }}</span>
                                    <a href="{{ route('members.show', $msg->user) }}" class="obb-role-text font-semibold hover:underline" style="{{ $msg->user->group?->roleCssVars() }}">{{ $msg->user->name }}</a>:
                                    <span class="text-[var(--at-ink-soft)]">{!! \App\Support\BbCode::render($msg->body) !!}</span>
                                </div>
                            </div>
                            @auth
                                @if ($msg->user_id === auth()->id() || auth()->user()->canModerate())
                                    <form method="POST" action="{{ route('shoutbox.destroy', $msg) }}" class="inline shrink-0 opacity-0 group-hover:opacity-100 focus-within:opacity-100 transition-opacity">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="at-mono text-[11px] text-[var(--at-faint)] hover:text-[var(--at-danger)] bg-transparent border-0 cursor-pointer" title="Löschen">✕</button>
                                    </form>
                                @endif
                            @endauth
                        </div>
                    @empty
                        <div class="px-5 py-4 text-[12.5px] text-[var(--at-muted)]">Noch keine Shoutbox-Einträge.</div>
                    @endforelse
                </div>

                <div class="px-4 py-2.5 bg-[var(--at-surface-alt)] border-t border-dashed border-[var(--at-rule)]">
                    @auth
                        <form method="POST" action="{{ route('shoutbox.store') }}" class="flex items-center gap-2">
                            @csrf
                            <input
                                type="text"
                                name="body"
                                required
                                maxlength="400"
                                placeholder="Kurze Nachricht in die Runde schreiben…"
                                class="obb-input flex-1 !min-h-[34px] !h-[34px] !text-[13px]"
                            >
                            <button type="submit" class="ov1-btn-primary ov1-btn-sm">Senden</button>
                        </form>
                    @else
                        <div class="px-1 text-[12.5px] text-[var(--at-muted)]">
                            <a href="{{ route('login') }}" class="font-semibold text-[var(--at-accent)] hover:underline">Anmelden</a>, um in der Shoutbox mitzuschreiben.
                        </div>
                    @endauth
                </div>
            </div>
        </section>
    @endif

    {{-- 3. Editorial Category Sections (Clean Architectural Rules + Paper Ledger / Cards) --}}
    <div class="space-y-8">
        @foreach ($categories as $catIdx => $category)
            @php $catNum = str_pad((string) ($catIdx + 1), 2, '0', STR_PAD_LEFT); @endphp
            <section class="space-y-3">
                {{-- Editorial Category Masthead (Boxless, Double-Hairline Architectural Feel) --}}
                <div class="px-1 pt-2 border-t border-[var(--at-rule-strong)] flex items-end justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-baseline gap-3">
                            <span class="at-mono text-[11px] font-semibold tracking-[0.08em] text-[var(--at-accent)]">{{ $catNum }}</span>
                            <h2 class="at-serif text-[22px] sm:text-[25px] font-semibold tracking-[-0.02em] leading-tight text-[var(--at-ink)]">
                                {{ $category->title }}
                            </h2>
                        </div>
                        @if ($category->description)
                            <p class="text-[13.5px] text-[var(--at-muted)] mt-1 pl-7">{{ $category->description }}</p>
                        @endif
                    </div>

                    <button
                        type="button"
                        id="ov1-cat-btn-{{ $category->id }}"
                        onclick="window.obbToggleCollapse('ov1-cat-body-{{ $category->id }}', 'obb_cat_collapsed_{{ $category->id }}', this)"
                        aria-controls="ov1-cat-body-{{ $category->id }}"
                        aria-expanded="true"
                        aria-label="Kategorie {{ $category->title }} ein- oder ausklappen"
                        class="w-8 h-8 rounded-[6px] border border-[var(--at-rule-strong)] bg-[var(--at-surface)] hover:border-[var(--at-accent)] text-[var(--at-muted)] hover:text-[var(--at-accent)] flex items-center justify-center text-[12px] cursor-pointer shrink-0 transition-colors"
                    ><span aria-hidden="true" data-toggle-glyph="true">▾</span></button>
                </div>

                <div id="ov1-cat-body-{{ $category->id }}">
                    @if ($viewMode === 'classic')
                        {{-- EDITORIAL LEDGER (Classic Rows) --}}
                        <div class="at-card overflow-hidden">
                            <div class="hidden lg:grid lg:grid-cols-[minmax(0,52%)_9%_9%_minmax(0,30%)] items-center px-6 py-2.5 bg-[var(--at-surface-alt)] border-b border-[var(--at-rule)] at-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[var(--at-muted)]">
                                <div>Forum</div>
                                <div class="text-center">Themen</div>
                                <div class="text-center">Beiträge</div>
                                <div class="pl-6">Letzter Beitrag</div>
                            </div>

                            <div class="divide-y divide-[var(--at-rule)]">
                                @foreach ($category->children as $board)
                                    @php
                                        $isUnread = isset($unreadBoardIds[$board->id]);
                                        $boardHref = $board->external_url ?: route('forum.board', $board);
                                        $iconKey = $board->resolvedIconKey();
                                    @endphp
                                    <div class="px-5 sm:px-6 py-4.5 hover:bg-[var(--at-surface-hover)] transition-colors">
                                        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,52%)_9%_9%_minmax(0,30%)] gap-3 lg:gap-0 items-center">
                                            {{-- Icon + Title + Description + Sub-boards --}}
                                            <div class="flex items-start gap-5 sm:gap-6 min-w-0 lg:pr-4">
                                                @if ($board->external_url)
                                                    <span class="w-10 h-10 rounded-[10px] flex items-center justify-center shrink-0 border" style="background: var(--at-pine-soft); border-color: var(--at-pine-border); color: var(--at-pine);" title="Externer Link">
                                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                                    </span>
                                                @elseif ($board->is_closed)
                                                    <span class="w-10 h-10 rounded-[10px] flex items-center justify-center shrink-0 border border-[var(--at-rule)] bg-[var(--at-surface-alt)] text-[var(--at-faint)]" title="Forum geschlossen">
                                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                                    </span>
                                                @elseif ($isUnread)
                                                    <span class="relative w-10 h-10 rounded-[10px] flex items-center justify-center shrink-0 bg-[var(--at-accent)] text-[#FCFBF8]" title="Neue Beiträge">
                                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                                        <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full ring-2 ring-[var(--at-surface)]" style="background: var(--at-ochre);"></span>
                                                    </span>
                                                @else
                                                    <span class="w-10 h-10 rounded-[10px] flex items-center justify-center shrink-0 border border-[var(--at-rule-strong)] bg-[var(--at-surface-alt)] text-[var(--at-ink-soft)]" title="Keine neuen Beiträge">
                                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                                    </span>
                                                @endif

                                                <div class="min-w-0 flex-1">
                                                    <h3 class="text-[16.5px] leading-snug {{ $isUnread ? 'font-bold' : 'font-semibold' }}">
                                                        <a href="{{ $boardHref }}" @if ($board->external_url) target="_blank" rel="noopener noreferrer" @endif class="text-[var(--at-ink)] hover:text-[var(--at-accent)] transition-colors">
                                                            {{ $board->title }}
                                                        </a>
                                                    </h3>
                                                    @if ($board->description)
                                                        <p class="text-[13.5px] text-[var(--at-muted)] mt-0.5 leading-snug">{{ $board->description }}</p>
                                                    @endif
                                                    @if ($board->children->isNotEmpty())
                                                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                                            <span class="at-mono text-[10px] uppercase tracking-[0.06em] text-[var(--at-faint)] mr-0.5">Unterforen:</span>
                                                            @foreach ($board->children as $sub)
                                                                <a href="{{ route('forum.board', $sub) }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[5px] bg-[var(--at-surface-alt)] hover:bg-[var(--at-accent-soft)] border border-[var(--at-rule)] hover:border-[var(--at-accent-border)] text-[11.5px] font-medium text-[var(--at-ink-soft)] hover:text-[var(--at-accent)] transition-colors">
                                                                    {!! $sub->renderIconSvg('w-3 h-3') !!}
                                                                    <span>{{ $sub->title }}</span>
                                                                </a>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>

                                            @if ($board->external_url)
                                                @php $extHost = parse_url($board->external_url, PHP_URL_HOST) ?: $board->external_url; @endphp
                                                <div class="hidden lg:block"></div>
                                                <div class="hidden lg:block"></div>
                                                <div class="flex items-center justify-between lg:justify-end gap-2 lg:pl-6 text-[13px]">
                                                    <span class="at-mono text-[11.5px] text-[var(--at-muted)] truncate">{{ $extHost }}</span>
                                                    <a href="{{ $board->external_url }}" target="_blank" rel="noopener noreferrer" class="font-semibold hover:underline whitespace-nowrap shrink-0" style="color: var(--at-pine);">Öffnen ↗</a>
                                                </div>
                                            @else
                                                <div class="hidden lg:block text-center at-mono text-[14px] font-semibold text-[var(--at-ink)]">
                                                    {{ number_format($board->threads_count, 0, ',', '.') }}
                                                </div>
                                                <div class="hidden lg:block text-center at-mono text-[14px] text-[var(--at-muted)]">
                                                    {{ number_format($board->posts_count, 0, ',', '.') }}
                                                </div>

                                                <div class="lg:pl-6 min-w-0">
                                                    <div class="flex lg:hidden items-center gap-3 text-[12px] at-mono text-[var(--at-muted)] mb-1.5">
                                                        <span>{{ number_format($board->threads_count, 0, ',', '.') }} Themen</span>
                                                        <span>·</span>
                                                        <span>{{ number_format($board->posts_count, 0, ',', '.') }} Beiträge</span>
                                                    </div>
                                                    @if ($board->lastPost && $board->lastPost->thread)
                                                        @php $lastAv = $board->lastPost->user?->resolvedAvatarUrl(); @endphp
                                                        <div class="flex items-center gap-2.5 min-w-0">
                                                            <a href="{{ route('members.show', $board->lastPost->user) }}" class="shrink-0">
                                                                @if ($lastAv)
                                                                    <img src="{{ $lastAv }}" alt="" aria-hidden="true" class="w-8 h-8 rounded-full object-cover border border-[var(--at-rule-strong)]">
                                                                @else
                                                                    <span aria-hidden="true" class="w-8 h-8 rounded-full bg-[var(--at-colophon-bg)] text-[#FCFBF8] text-[11px] font-semibold flex items-center justify-center">
                                                                        {{ strtoupper(mb_substr($board->lastPost->user->name, 0, 1)) }}
                                                                    </span>
                                                                @endif
                                                            </a>
                                                            <div class="min-w-0 flex-1">
                                                                <a href="{{ $board->lastPost->permalinkUrl() }}" class="block text-[13.5px] font-medium text-[var(--at-ink)] hover:text-[var(--at-accent)] line-clamp-2 leading-snug" title="{{ $board->lastPost->thread->title }}">
                                                                    {{ $board->lastPost->thread->title }}
                                                                </a>
                                                                <div class="text-[12px] text-[var(--at-muted)] truncate mt-0.5">
                                                                    <a href="{{ route('members.show', $board->lastPost->user) }}" class="obb-role-text font-medium hover:underline" style="{{ $board->lastPost->user->group?->roleCssVars() }}">{{ $board->lastPost->user->name }}</a>
                                                                    <span class="mx-1 text-[var(--at-rule-strong)]">·</span>
                                                                    {!! \App\Support\HumanDate::html($board->lastPost->created_at) !!}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <span class="text-[12.5px] text-[var(--at-faint)]">Noch keine Beiträge</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        {{-- EDITORIAL FEATURE CARDS (Modern Grid) --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($category->children as $board)
                                @php
                                    $isUnread = isset($unreadBoardIds[$board->id]);
                                    $boardHref = $board->external_url ?: route('forum.board', $board);
                                    $iconKey = $board->resolvedIconKey();
                                @endphp
                                <article class="at-card flex flex-col justify-between overflow-hidden hover:border-[var(--at-accent)] transition-colors">
                                    <div class="p-5 space-y-3">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex items-center gap-3.5 min-w-0">
                                                @if ($isUnread)
                                                    <span class="relative w-10 h-10 rounded-[10px] flex items-center justify-center shrink-0 bg-[var(--at-accent)] text-[#FCFBF8]">
                                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                                    </span>
                                                @else
                                                    <span class="w-10 h-10 rounded-[10px] flex items-center justify-center shrink-0 border border-[var(--at-rule-strong)] bg-[var(--at-surface-alt)] text-[var(--at-ink-soft)]">
                                                        {!! $board->renderIconSvg('w-5 h-5') !!}
                                                    </span>
                                                @endif
                                                <h3 class="at-serif text-[19px] font-semibold tracking-[-0.015em] leading-snug min-w-0">
                                                    <a href="{{ $boardHref }}" @if ($board->external_url) target="_blank" rel="noopener noreferrer" @endif class="text-[var(--at-ink)] hover:text-[var(--at-accent)]">{{ $board->title }}</a>
                                                </h3>
                                            </div>
                                            @if (! $board->external_url)
                                                <span class="at-mono text-[11px] text-[var(--at-muted)] shrink-0">{{ $board->posts_count }} Beitr.</span>
                                            @endif
                                        </div>

                                        @if ($board->description)
                                            <p class="text-[13.5px] text-[var(--at-muted)] leading-relaxed">{{ $board->description }}</p>
                                        @endif

                                        @if ($board->children->isNotEmpty())
                                            <div class="flex flex-wrap gap-1.5 pt-1">
                                                @foreach ($board->children as $sub)
                                                    <a href="{{ route('forum.board', $sub) }}" class="px-2 py-0.5 rounded-[5px] bg-[var(--at-surface-alt)] border border-[var(--at-rule)] text-[11.5px] font-medium text-[var(--at-ink-soft)] hover:text-[var(--at-accent)]">{{ $sub->title }}</a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    @if (! $board->external_url && $board->lastPost && $board->lastPost->thread)
                                        <div class="px-5 py-3 bg-[var(--at-surface-alt)] border-t border-[var(--at-rule)] flex items-center justify-between gap-3 text-[12.5px]">
                                            <a href="{{ $board->lastPost->permalinkUrl() }}" class="font-medium text-[var(--at-ink)] hover:text-[var(--at-accent)] truncate">{{ $board->lastPost->thread->title }}</a>
                                            <span class="text-[var(--at-muted)] shrink-0">{!! \App\Support\HumanDate::html($board->lastPost->created_at) !!}</span>
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        @endforeach
    </div>

    {{-- 4. Minimalist Boxless Icon Legend --}}
    <section class="px-1 py-1 flex flex-wrap items-center justify-between gap-4 text-[12px] text-[var(--at-muted)]">
        <span class="at-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[var(--at-faint)]">Legende</span>
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
            <span class="inline-flex items-center gap-2">
                <span class="w-5 h-5 rounded-[5px] bg-[var(--at-accent)] inline-block"></span>
                <span class="font-medium text-[var(--at-ink)]">Neue Beiträge</span>
            </span>
            <span class="inline-flex items-center gap-2">
                <span class="w-5 h-5 rounded-[5px] bg-[var(--at-surface-alt)] border border-[var(--at-rule-strong)] inline-block"></span>
                <span>Keine neuen Beiträge</span>
            </span>
            <span class="inline-flex items-center gap-2">
                <span class="w-5 h-5 rounded-[5px] border inline-block" style="background: var(--at-pine-soft); border-color: var(--at-pine-border);"></span>
                <span>Externer Link</span>
            </span>
        </div>
    </section>

    {{-- 5. Compact Espresso Editorial Colophon (Statistiken & Wer ist online) --}}
    <section class="rounded-[12px] overflow-hidden px-5 py-4 space-y-3.5" style="background: var(--at-colophon-bg); color: #F3EFE6; border: 1px solid var(--at-colophon-border);">
        <div class="flex flex-wrap items-center justify-between gap-2.5 pb-3" style="border-bottom: 1px solid var(--at-colophon-border);">
            <h2 class="at-serif text-[17px] font-semibold tracking-[-0.015em] text-[#FCFBF8] leading-tight">
                Statistiken
            </h2>

            <div class="flex flex-wrap items-center gap-2">
                @if ($obbFeatures['online_list'])
                    <a href="{{ route('online') }}" class="inline-flex items-center gap-1.5 h-[28px] px-2.5 rounded-[5px] at-mono text-[11px] font-medium text-[#FCFBF8] transition-colors" style="background: var(--at-colophon-card); border: 1px solid var(--at-colophon-border);">
                        <span class="w-1.5 h-1.5 rounded-full" style="background: #5EC29D;"></span>
                        <span>{{ $onlineUsers->count() }} online</span>
                    </a>
                @endif
                @if ($obbFeatures['stats'])
                    <a href="{{ route('stats') }}" class="inline-flex items-center h-[28px] px-2.5 rounded-[5px] text-[11.5px] font-medium text-[#D6D0C4] hover:text-white transition-colors" style="background: var(--at-colophon-card); border: 1px solid var(--at-colophon-border);">
                        Alle Statistiken ›
                    </a>
                @endif
            </div>
        </div>

        {{-- Compact Hairline 4-Column Metric Strip --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 rounded-[8px] overflow-hidden border border-[var(--at-colophon-border)]" style="background: var(--at-colophon-card);">
            <div class="px-3.5 py-2.5 border-r border-b sm:border-b-0 border-[var(--at-colophon-border)]">
                <div class="text-[11px] text-[#A69F93]">Mitglieder</div>
                <div class="mt-0.5 flex items-baseline gap-1.5">
                    <span class="at-serif text-[19px] font-semibold tracking-[-0.02em] text-[#FCFBF8] leading-tight">{{ number_format($stats['users'], 0, ',', '.') }}</span>
                    <span class="text-[10.5px] text-[#7E786E] truncate">Konten</span>
                </div>
            </div>
            <div class="px-3.5 py-2.5 sm:border-r border-b sm:border-b-0 border-[var(--at-colophon-border)]">
                <div class="text-[11px] text-[#A69F93]">Themen insgesamt</div>
                <div class="mt-0.5 flex items-baseline gap-1.5">
                    <span class="at-serif text-[19px] font-semibold tracking-[-0.02em] text-[#FCFBF8] leading-tight">{{ number_format($stats['threads'], 0, ',', '.') }}</span>
                    <span class="text-[10.5px] text-[#7E786E] truncate">inkl. Archiv</span>
                </div>
            </div>
            <div class="px-3.5 py-2.5 border-r border-[var(--at-colophon-border)]">
                <div class="text-[11px] text-[#A69F93]">Beiträge</div>
                <div class="mt-0.5 flex items-baseline gap-1.5">
                    <span class="at-serif text-[19px] font-semibold tracking-[-0.02em] text-[#FCFBF8] leading-tight">{{ number_format($stats['posts'], 0, ',', '.') }}</span>
                    <span class="at-mono text-[10px] text-[#7E786E] truncate">Ø {{ $stats['posts_per_day'] }}/Tag</span>
                </div>
            </div>
            <div class="px-3.5 py-2.5">
                <div class="text-[11px] text-[#A69F93]">Online-Rekord</div>
                <div class="mt-0.5 flex items-baseline gap-1.5">
                    <span class="at-serif text-[19px] font-semibold tracking-[-0.02em] text-[#FCFBF8] leading-tight">{{ number_format($stats['online_record_count'], 0, ',', '.') }}</span>
                    <span class="at-mono text-[10px] text-[#7E786E] truncate">{{ $stats['online_record_at'] }}</span>
                </div>
            </div>
        </div>

        {{-- Active Users List --}}
        @if ($obbFeatures['online_list'])
            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="at-mono text-[10px] uppercase tracking-[0.1em] text-[#A69F93]">Gerade aktiv ({{ $onlineUsers->count() }})</span>
                    @php
                        $legendGroups = \App\Models\UserGroup::query()->whereIn('title', ['Administratoren', 'Super-Moderatoren', 'Moderatoren', 'Mitglieder'])->orderBy('sort_order')->get();
                    @endphp
                    <div class="flex flex-wrap items-center gap-3 text-[11px]">
                        @foreach ($legendGroups as $lg)
                            <span class="inline-flex items-center gap-1.5" style="color: {{ $lg->resolvedDarkColor() }};">
                                <span class="w-1.5 h-1.5 rounded-full" style="background: {{ $lg->resolvedDarkColor() }};"></span>
                                <span>{{ $lg->title }}</span>
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    @forelse ($onlineUsers as $ou)
                        @php $ouAv = $ou->resolvedAvatarUrl(); @endphp
                        <a href="{{ route('members.show', $ou) }}" class="inline-flex items-center gap-1.5 pl-1 pr-2.5 py-0.5 rounded-full text-[11.5px] font-medium transition-colors" style="background: var(--at-colophon-card); border: 1px solid var(--at-colophon-border); color: {{ $ou->group?->resolvedDarkColor() ?? '#F3EFE6' }};">
                            @if ($ouAv)
                                <img src="{{ $ouAv }}" alt="" aria-hidden="true" class="w-4 h-4 rounded-full object-cover">
                            @else
                                <span aria-hidden="true" class="w-4 h-4 rounded-full bg-[#E86A4D] text-white text-[9px] font-semibold flex items-center justify-center">{{ strtoupper(mb_substr($ou->name, 0, 1)) }}</span>
                            @endif
                            <span>{{ $ou->name }}</span>
                        </a>
                    @empty
                        <span class="text-[12px] text-[#8F897E]">Aktuell sind keine registrierten Mitglieder online.</span>
                    @endforelse
                </div>

                @if ($stats['newest_user'])
                    <div class="pt-2.5 flex flex-wrap items-center justify-between gap-2 text-[11.5px] text-[#A69F93]" style="border-top: 1px solid var(--at-colophon-border);">
                        <div>
                            Neuestes Mitglied:
                            <a href="{{ route('members.show', $stats['newest_user']) }}" class="ml-1 font-semibold text-[#FCFBF8] hover:text-[#E86A4D] transition-colors">
                                {{ $stats['newest_user']->name }} ›
                            </a>
                        </div>
                        @if ($obbFeatures['birthdays'] && $todayBirthdays->isNotEmpty())
                            <div>
                                🎂 Geburtstage heute:
                                @foreach ($todayBirthdays as $bd)
                                    <a href="{{ route('members.show', $bd) }}" class="font-semibold text-[#E6B85C] hover:underline">{{ $bd->name }}</a>@if (! $loop->last), @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </section>
@endsection
