@extends('layouts.astra')

@section('title', 'Forenübersicht – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $forumViewMode = ($boardViewMode ?? 'classic') === 'modern' ? 'modern' : 'classic';
        $boardTitle = $obbSettings['board_title'] ?? 'AstraBB Community';
        $boardSubtitle = $obbSettings['board_subtitle'] ?? 'Austausch, Hilfe und Diskussionen rund um AstraBB, Technik & Design';
        $legendGroups = \App\Models\UserGroup::query()
            ->where('is_team', true)
            ->orderBy('sort_order')
            ->get();
    @endphp

    {{-- 1. Clean Boxless Aero Page Header --}}
    <section class="px-1 pt-1 flex flex-col sm:flex-row sm:items-end justify-between gap-3 ov1-page-header">
        <div class="min-w-0">
            <h1 class="nv-display text-[26px] sm:text-[32px] font-bold tracking-[-0.03em] leading-[1.1] text-[var(--nv-ink)]">
                Forenübersicht
            </h1>
            <p class="mt-1 text-[13.5px] text-[var(--nv-muted)]">
                {{ $boardSubtitle }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('search.new') }}" class="ov1-btn-secondary ov1-btn-sm">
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

    {{-- 2. ASYMMETRIC TWO-COLUMN WORKSPACE: Main Categories Deck (Left) + Live Telemetry Sidebar (Right) --}}
    <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_320px] gap-5 items-start">

        {{-- LEFT MAIN DECK: CATEGORIES & BOARDS --}}
        <div class="min-w-0 space-y-5">
            @foreach ($categories as $catIndex => $category)
                @php
                    $catNum = str_pad((string) ($catIndex + 1), 2, '0', STR_PAD_LEFT);
                @endphp

                <section class="nv-panel overflow-hidden">
                    {{-- Cobalt Blueprint Category Header --}}
                    <div class="nv-cobalt-bar px-4 sm:px-5 py-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="nv-mono text-[10.5px] font-bold px-2 py-0.5 rounded-[4px] nv-volt-badge shrink-0">
                                {{ $catNum }}
                            </span>
                            <div class="min-w-0">
                                <h2 class="nv-display text-[17px] sm:text-[18px] font-bold tracking-[-0.015em] text-white leading-tight truncate">
                                    {{ $category->title }}
                                </h2>
                                @if ($category->description)
                                    <p class="text-[12px] text-white/70 truncate mt-0.5">{{ $category->description }}</p>
                                @endif
                            </div>
                        </div>

                        <button
                            type="button"
                            id="ov1-cat-btn-{{ $category->id }}"
                            data-toggle-icon="true"
                            aria-controls="ov1-cat-body-{{ $category->id }}"
                            aria-expanded="true"
                            onclick="window.obbToggleCollapse('ov1-cat-body-{{ $category->id }}', 'obb_cat_collapsed_{{ $category->id }}', this)"
                            title="Kategorie ein-/ausklappen"
                            aria-label="Kategorie {{ $category->title }} ein- oder ausklappen"
                            class="w-7 h-7 rounded-[5px] bg-white/10 hover:bg-white/20 border border-white/15 text-white flex items-center justify-center cursor-pointer transition-colors shrink-0"
                        >
                            <span data-toggle-glyph="true" class="text-[11px] leading-none">▾</span>
                        </button>
                    </div>

                    <div id="ov1-cat-body-{{ $category->id }}">
                        @if ($forumViewMode === 'classic')
                            {{-- CLASSIC TELEMETRY LEDGER --}}
                            <div class="hidden lg:grid lg:grid-cols-[minmax(0,50%)_10%_10%_minmax(0,30%)] items-center px-5 py-2 bg-[var(--nv-surface-alt)] border-b border-[var(--nv-rule)] nv-mono text-[10px] font-semibold uppercase tracking-[0.09em] text-[var(--nv-muted)]">
                                <div>Forum</div>
                                <div class="text-center">Themen</div>
                                <div class="text-center">Beiträge</div>
                                <div class="pl-5">Letzter Beitrag</div>
                            </div>

                            <div class="divide-y divide-[var(--nv-rule)]">
                                @foreach ($category->children as $board)
                                    @php
                                        $isUnread = isset($unreadBoardIds[$board->id]);
                                        $boardHref = $board->external_url ?: route('forum.board', $board);
                                        $iconKey = $board->resolvedIconKey();
                                    @endphp

                                    <div class="relative px-4 sm:px-5 py-3.5 hover:bg-[var(--nv-surface-hover)] transition-colors">
                                        @if ($isUnread && ! $board->external_url)
                                            <span class="absolute left-0 top-0 bottom-0 w-[3px] bg-[var(--nv-cobalt)]" aria-hidden="true"></span>
                                        @endif

                                        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,50%)_10%_10%_minmax(0,30%)] gap-3 lg:gap-0 items-center">
                                            {{-- Icon + Title + Description + Sub-Boards --}}
                                            <div class="flex items-start gap-4 sm:gap-5 min-w-0 lg:pr-4">
                                                <a
                                                    href="{{ $boardHref }}"
                                                    @if ($board->external_url) target="_blank" rel="noopener noreferrer" @endif
                                                    class="shrink-0 mt-0.5"
                                                    aria-label="{{ $board->title }}"
                                                >
                                                    @if ($board->external_url)
                                                        <span class="w-10 h-10 rounded-[7px] flex items-center justify-center border" style="background: var(--nv-teal-soft); border-color: var(--nv-teal-border); color: var(--nv-teal);">
                                                            {!! $board->renderIconSvg('w-5 h-5') !!}
                                                        </span>
                                                    @elseif ($isUnread)
                                                        <span class="nv-unread-tile relative w-10 h-10 rounded-[4px] flex items-center justify-center">
                                                            {!! $board->renderIconSvg('w-5 h-5') !!}
                                                            <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-[var(--nv-volt)] ring-2 ring-[var(--nv-surface)]"></span>
                                                        </span>
                                                    @else
                                                        <span class="w-10 h-10 rounded-[4px] flex items-center justify-center border border-[var(--nv-rule-strong)] bg-[var(--nv-surface-alt)] text-[var(--nv-ink)]">
                                                            {!! $board->renderIconSvg('w-5 h-5') !!}
                                                        </span>
                                                    @endif
                                                </a>

                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <h3 class="nv-display text-[16px] font-bold tracking-[-0.015em] leading-snug">
                                                            <a
                                                                href="{{ $boardHref }}"
                                                                @if ($board->external_url) target="_blank" rel="noopener noreferrer" @endif
                                                                class="text-[var(--nv-ink)] hover:text-[var(--nv-cobalt)]"
                                                            >
                                                                {{ $board->title }}
                                                            </a>
                                                        </h3>
                                                        @if ($board->external_url)
                                                            <span class="nv-mono text-[9.5px] font-semibold uppercase px-1.5 py-0.5 rounded-[3px]" style="background: var(--nv-teal-soft); color: var(--nv-teal);">Link ↗</span>
                                                        @elseif ($board->is_closed)
                                                            <span class="nv-mono text-[9.5px] uppercase px-1.5 py-0.5 rounded-[3px] bg-[var(--nv-surface-alt)] border border-[var(--nv-rule)] text-[var(--nv-muted)]">Archiv</span>
                                                        @endif
                                                    </div>

                                                    @if ($board->description)
                                                        <p class="text-[13px] text-[var(--nv-muted)] leading-snug mt-0.5">
                                                            {{ $board->description }}
                                                        </p>
                                                    @endif

                                                    @if ($board->children->isNotEmpty())
                                                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                                            <span class="nv-mono text-[9.5px] uppercase tracking-[0.07em] text-[var(--nv-faint)] mr-0.5">Unterforen:</span>
                                                            @foreach ($board->children as $sub)
                                                                <a
                                                                    href="{{ $sub->external_url ?: route('forum.board', $sub) }}"
                                                                    @if ($sub->external_url) target="_blank" rel="noopener noreferrer" @endif
                                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[4px] bg-[var(--nv-surface-alt)] hover:bg-[var(--nv-cobalt-soft)] border border-[var(--nv-rule)] hover:border-[var(--nv-cobalt-border)] text-[11.5px] font-medium text-[var(--nv-ink-soft)] hover:text-[var(--nv-cobalt)] transition-colors"
                                                                >
                                                                    <span>{{ $sub->title }}</span>
                                                                </a>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>

                                            @if ($board->external_url)
                                                <div class="hidden lg:block"></div>
                                                <div class="hidden lg:block"></div>
                                                <div class="lg:pl-5 flex lg:justify-end">
                                                    <a href="{{ $board->external_url }}" target="_blank" rel="noopener noreferrer" class="ov1-btn-secondary ov1-btn-sm">
                                                        Extern öffnen ↗
                                                    </a>
                                                </div>
                                            @else
                                                <div class="hidden lg:block text-center">
                                                    <div class="nv-mono text-[13.5px] font-bold text-[var(--nv-ink)]">{{ number_format($board->threads_count, 0, ',', '.') }}</div>
                                                </div>
                                                <div class="hidden lg:block text-center">
                                                    <div class="nv-mono text-[13.5px] font-medium text-[var(--nv-muted)]">{{ number_format($board->posts_count, 0, ',', '.') }}</div>
                                                </div>

                                                <div class="lg:pl-5 min-w-0">
                                                    <div class="lg:hidden flex items-center gap-2 mb-1.5 nv-mono text-[11px] text-[var(--nv-muted)]">
                                                        <span>{{ number_format($board->threads_count, 0, ',', '.') }} Themen</span>
                                                        <span>·</span>
                                                        <span>{{ number_format($board->posts_count, 0, ',', '.') }} Beiträge</span>
                                                    </div>

                                                    @if ($board->lastPost && $board->lastPost->thread)
                                                        @php $lastAv = $board->lastPost->user?->resolvedAvatarUrl(); @endphp
                                                        <div class="flex items-center gap-2.5 min-w-0">
                                                            <a href="{{ route('members.show', $board->lastPost->user) }}" class="shrink-0">
                                                                @if ($lastAv)
                                                                    <img src="{{ $lastAv }}" alt="" aria-hidden="true" class="w-7 h-7 rounded-[6px] object-cover border border-[var(--nv-rule-strong)]">
                                                                @else
                                                                    <span aria-hidden="true" class="w-7 h-7 rounded-[4px] bg-[#141D22] text-[#F6ED1C] text-[10.5px] font-bold flex items-center justify-center">
                                                                        {{ strtoupper(mb_substr($board->lastPost->user->name, 0, 1)) }}
                                                                    </span>
                                                                @endif
                                                            </a>
                                                            <div class="min-w-0 flex-1">
                                                                <a href="{{ $board->lastPost->permalinkUrl() }}" class="block text-[13px] font-semibold text-[var(--nv-ink)] hover:text-[var(--nv-cobalt)] line-clamp-2 leading-snug" title="{{ $board->lastPost->thread->title }}">
                                                                    {{ $board->lastPost->thread->title }}
                                                                </a>
                                                                <div class="text-[11.5px] text-[var(--nv-muted)] truncate mt-0.5">
                                                                    <a href="{{ route('members.show', $board->lastPost->user) }}" class="obb-role-text font-medium hover:underline" style="{{ $board->lastPost->user->group?->roleCssVars() }}">{{ $board->lastPost->user->name }}</a>
                                                                    <span class="mx-1 text-[var(--nv-rule-strong)]">·</span>
                                                                    {!! \App\Support\HumanDate::html($board->lastPost->created_at) !!}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <span class="text-[12px] text-[var(--nv-faint)]">Noch keine Beiträge</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            {{-- MODERN AERO SPEC CARDS (2-Column Grid) --}}
                            <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-3.5 bg-[var(--nv-surface-alt)]/55">
                                @foreach ($category->children as $board)
                                    @php
                                        $isUnread = isset($unreadBoardIds[$board->id]);
                                        $boardHref = $board->external_url ?: route('forum.board', $board);
                                        $iconKey = $board->resolvedIconKey();
                                    @endphp
                                    <article class="rounded-[7px] border border-[var(--nv-rule)] bg-[var(--nv-surface)] hover:border-[var(--nv-cobalt)] flex flex-col justify-between overflow-hidden transition-colors">
                                        <div class="p-4 space-y-2.5">
                                            <div class="flex items-start justify-between gap-2.5">
                                                <div class="flex items-center gap-3 min-w-0">
                                                    @if ($isUnread && ! $board->external_url)
                                                        <span class="nv-unread-tile relative w-9 h-9 rounded-[4px] flex items-center justify-center shrink-0">
                                                            {!! $board->renderIconSvg('w-4 h-4') !!}
                                                            <span class="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-[var(--nv-volt)] ring-2 ring-[var(--nv-surface)]"></span>
                                                        </span>
                                                    @else
                                                        <span class="w-9 h-9 rounded-[4px] flex items-center justify-center shrink-0 border border-[var(--nv-rule-strong)] bg-[var(--nv-surface-alt)] text-[var(--nv-ink)]">
                                                            {!! $board->renderIconSvg('w-4 h-4') !!}
                                                        </span>
                                                    @endif
                                                    <h3 class="nv-display text-[16px] font-bold tracking-[-0.015em] leading-snug min-w-0">
                                                        <a href="{{ $boardHref }}" @if ($board->external_url) target="_blank" rel="noopener noreferrer" @endif class="text-[var(--nv-ink)] hover:text-[var(--nv-cobalt)]">{{ $board->title }}</a>
                                                    </h3>
                                                </div>
                                                @if (! $board->external_url)
                                                    <span class="nv-mono text-[10.5px] font-semibold px-1.5 py-0.5 rounded-[4px] bg-[var(--nv-surface-alt)] border border-[var(--nv-rule)] text-[var(--nv-muted)] shrink-0">{{ $board->posts_count }}</span>
                                                @endif
                                            </div>

                                            @if ($board->description)
                                                <p class="text-[13px] text-[var(--nv-muted)] leading-snug">{{ $board->description }}</p>
                                            @endif

                                            @if ($board->children->isNotEmpty())
                                                <div class="flex flex-wrap gap-1.5 pt-1">
                                                    @foreach ($board->children as $sub)
                                                        <a href="{{ route('forum.board', $sub) }}" class="px-2 py-0.5 rounded-[4px] bg-[var(--nv-surface-alt)] border border-[var(--nv-rule)] text-[11px] font-medium text-[var(--nv-ink-soft)] hover:text-[var(--nv-cobalt)]">{{ $sub->title }}</a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>

                                        @if (! $board->external_url && $board->lastPost && $board->lastPost->thread)
                                            <div class="px-4 py-2.5 bg-[var(--nv-surface-alt)] border-t border-[var(--nv-rule)] flex items-center justify-between gap-2 text-[12px]">
                                                <a href="{{ $board->lastPost->permalinkUrl() }}" class="font-semibold text-[var(--nv-ink)] hover:text-[var(--nv-cobalt)] truncate">{{ $board->lastPost->thread->title }}</a>
                                                <span class="text-[var(--nv-muted)] shrink-0">{!! \App\Support\HumanDate::html($board->lastPost->created_at) !!}</span>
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

        {{-- RIGHT STICKY TELEMETRY SIDEBAR: Shoutbox + Compact Stats + Legend --}}
        <aside class="space-y-4 xl:sticky xl:top-[118px] min-w-0">

            {{-- A. Compact Live Shoutbox Module --}}
            @if ($shoutboxEnabled)
                <section id="shoutbox" class="nv-panel overflow-hidden">
                    <div class="px-4 py-2.5 bg-[var(--nv-surface-alt)] border-b border-[var(--nv-rule)] flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2 h-2 rounded-full bg-[var(--nv-cobalt)] shrink-0"></span>
                            <h2 class="nv-mono text-[10.5px] font-bold uppercase tracking-[0.1em] text-[var(--nv-ink)] truncate">Shoutbox</h2>
                        </div>
                        <button
                            type="button"
                            id="ov1-shoutbox-chevron"
                            data-toggle-label="true"
                            aria-controls="ov1-shoutbox-body"
                            aria-expanded="true"
                            onclick="window.obbToggleCollapse('ov1-shoutbox-body', 'obb_shoutbox_collapsed', this)"
                            class="nv-mono text-[10.5px] text-[var(--nv-muted)] hover:text-[var(--nv-cobalt)] bg-transparent border-0 p-0 cursor-pointer shrink-0 whitespace-nowrap"
                        >Einklappen ▾</button>
                    </div>

                    <div id="ov1-shoutbox-body">
                        <div id="obb-shoutbox-messages" class="px-3.5 py-2.5 h-[220px] overflow-y-auto divide-y divide-dashed divide-[var(--nv-rule)] text-[12.5px]">
                            @forelse ($shoutboxMessages as $msg)
                                @php $sbAvatar = $msg->user?->resolvedAvatarUrl(); @endphp
                                <div class="py-2 first:pt-0.5 last:pb-0.5 flex items-start gap-2 group">
                                    <a href="{{ route('members.show', $msg->user) }}" class="shrink-0 mt-0.5">
                                        @if ($sbAvatar)
                                            <img src="{{ $sbAvatar }}" alt="" aria-hidden="true" class="w-5 h-5 rounded-[4px] object-cover border border-[var(--nv-rule-strong)]">
                                        @else
                                            <span aria-hidden="true" class="w-5 h-5 rounded-[3px] bg-[#141D22] text-[#F6ED1C] text-[9.5px] font-bold flex items-center justify-center">{{ strtoupper(mb_substr($msg->user->name, 0, 1)) }}</span>
                                        @endif
                                    </a>
                                    <div class="min-w-0 flex-1 leading-snug">
                                        <div class="flex items-baseline justify-between gap-1.5">
                                            <a href="{{ route('members.show', $msg->user) }}" class="obb-role-text font-semibold text-[12px] hover:underline truncate" style="{{ $msg->user->group?->roleCssVars() ?? '' }}">{{ $msg->user->name }}</a>
                                            <span class="nv-mono text-[10px] text-[var(--nv-faint)] shrink-0">{{ $msg->created_at->format('H:i') }}</span>
                                        </div>
                                        <div class="text-[var(--nv-ink-soft)] break-words mt-0.5">{!! \App\Support\BbCode::render($msg->body) !!}</div>
                                    </div>
                                    @if (auth()->check() && (auth()->user()->canModerate() || auth()->id() === $msg->user_id))
                                        <form method="POST" action="{{ route('shoutbox.destroy', $msg) }}" class="shrink-0 opacity-0 group-hover:opacity-100 focus-within:opacity-100 transition-opacity">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-[10px] text-[var(--nv-muted)] hover:text-[var(--nv-danger)] bg-transparent border-0 p-0 cursor-pointer" title="Löschen" aria-label="Nachricht löschen">✕</button>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <div class="py-8 text-center text-[12px] text-[var(--nv-muted)]">Noch keine Nachrichten.</div>
                            @endforelse
                        </div>

                        @auth
                            <form method="POST" action="{{ route('shoutbox.store') }}" class="p-2.5 bg-[var(--nv-surface-alt)] border-t border-[var(--nv-rule)] flex items-center gap-1.5">
                                @csrf
                                <input
                                    type="text"
                                    name="body"
                                    maxlength="400"
                                    required
                                    placeholder="Nachricht schreiben…"
                                    aria-label="Shoutbox-Nachricht"
                                    class="obb-input flex-1 min-w-0 !min-h-[32px] !h-[32px] !text-[12.5px] !px-2.5"
                                >
                                <button type="submit" class="ov1-btn-primary ov1-btn-sm !px-3 shrink-0">Senden</button>
                            </form>
                        @else
                            <div class="px-3.5 py-2 bg-[var(--nv-surface-alt)] border-t border-[var(--nv-rule)] text-[11.5px] text-[var(--nv-muted)]">
                                <a href="{{ route('login') }}" class="font-semibold text-[var(--nv-cobalt)] hover:underline">Anmelden</a> zum Mitschreiben.
                            </div>
                        @endauth
                    </div>
                </section>
            @endif

            {{-- B. Compact Blueprint Statistiken & Online Module --}}
            <section class="nv-panel overflow-hidden">
                <div class="nv-cobalt-bar px-4 py-2.5 flex items-center justify-between gap-2">
                    <h2 class="nv-mono text-[10.5px] font-bold uppercase tracking-[0.1em] text-white">Statistiken</h2>
                    @if ($obbFeatures['stats'])
                        <a href="{{ route('stats') }}" class="nv-mono text-[10.5px] font-semibold text-[#F2EA1D] hover:underline">Alle ›</a>
                    @endif
                </div>

                {{-- Compact 2x2 Hairline Metric Grid --}}
                <div class="grid grid-cols-2 border-b border-[var(--nv-rule)] bg-[var(--nv-surface)]">
                    <div class="px-3.5 py-2.5 border-r border-b border-[var(--nv-rule)]">
                        <div class="text-[10.5px] text-[var(--nv-muted)]">Mitglieder</div>
                        <div class="nv-display text-[17px] font-bold text-[var(--nv-ink)] leading-tight mt-0.5">{{ number_format($stats['users'], 0, ',', '.') }}</div>
                    </div>
                    <div class="px-3.5 py-2.5 border-b border-[var(--nv-rule)]">
                        <div class="text-[10.5px] text-[var(--nv-muted)]">Themen insgesamt</div>
                        <div class="nv-display text-[17px] font-bold text-[var(--nv-ink)] leading-tight mt-0.5">{{ number_format($stats['threads'], 0, ',', '.') }}</div>
                    </div>
                    <div class="px-3.5 py-2.5 border-r border-[var(--nv-rule)]">
                        <div class="text-[10.5px] text-[var(--nv-muted)]">Beiträge</div>
                        <div class="flex items-baseline gap-1.5 mt-0.5">
                            <span class="nv-display text-[17px] font-bold text-[var(--nv-ink)] leading-tight">{{ number_format($stats['posts'], 0, ',', '.') }}</span>
                            <span class="nv-mono text-[9.5px] text-[var(--nv-faint)]">Ø {{ $stats['posts_per_day'] }}/d</span>
                        </div>
                    </div>
                    <div class="px-3.5 py-2.5">
                        <div class="text-[10.5px] text-[var(--nv-muted)]">Online-Rekord</div>
                        <div class="nv-display text-[17px] font-bold text-[var(--nv-ink)] leading-tight mt-0.5">{{ number_format($stats['online_record_count'], 0, ',', '.') }}</div>
                    </div>
                </div>

                {{-- Active Users & Newest Member --}}
                @if ($obbFeatures['online_list'])
                    <div class="p-3.5 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('online') }}" class="nv-mono text-[10px] font-bold uppercase tracking-[0.08em] text-[var(--nv-muted)] hover:text-[var(--nv-cobalt)]">
                                Gerade aktiv ({{ $onlineUsers->count() }})
                            </a>
                            <span class="w-2 h-2 rounded-full bg-[var(--nv-teal)]"></span>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            @forelse ($onlineUsers as $ou)
                                @php $ouAv = $ou->resolvedAvatarUrl(); @endphp
                                <a href="{{ route('members.show', $ou) }}" class="inline-flex items-center gap-1.5 pl-1 pr-2 py-0.5 rounded-[5px] bg-[var(--nv-surface-alt)] hover:bg-[var(--nv-cobalt-soft)] border border-[var(--nv-rule)] text-[11.5px] font-medium transition-colors obb-role-text" style="{{ $ou->group?->roleCssVars() ?? '' }}">
                                    @if ($ouAv)
                                        <img src="{{ $ouAv }}" alt="" aria-hidden="true" class="w-4 h-4 rounded-[3px] object-cover">
                                    @else
                                        <span aria-hidden="true" class="w-4 h-4 rounded-[2px] bg-[#141D22] text-[#F6ED1C] text-[9px] font-bold flex items-center justify-center">{{ strtoupper(mb_substr($ou->name, 0, 1)) }}</span>
                                    @endif
                                    <span>{{ $ou->name }}</span>
                                </a>
                            @empty
                                <span class="text-[12px] text-[var(--nv-faint)]">Keine Mitglieder online.</span>
                            @endforelse
                        </div>

                        @if ($legendGroups->isNotEmpty())
                            <div class="pt-2 border-t border-dashed border-[var(--nv-rule)] flex flex-wrap gap-x-3 gap-y-1 text-[10.5px]">
                                @foreach ($legendGroups as $lg)
                                    <span class="obb-role-text inline-flex items-center gap-1 font-medium" style="{{ $lg->roleCssVars() }}">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                        <span>{{ $lg->title }}</span>
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        @if ($stats['newest_user'])
                            <div class="pt-2 border-t border-[var(--nv-rule)] flex items-center justify-between gap-2 text-[11.5px] text-[var(--nv-muted)]">
                                <span>Neuestes Mitglied:</span>
                                <a href="{{ route('members.show', $stats['newest_user']) }}" class="font-semibold text-[var(--nv-ink)] hover:text-[var(--nv-cobalt)] truncate">
                                    {{ $stats['newest_user']->name }} ›
                                </a>
                            </div>
                        @endif

                        @if ($obbFeatures['birthdays'] && $todayBirthdays->isNotEmpty())
                            <div class="pt-2 border-t border-dashed border-[var(--nv-rule)] text-[11.5px] text-[var(--nv-ink-soft)]">
                                🎂 Heute:
                                @foreach ($todayBirthdays as $bd)
                                    <a href="{{ route('members.show', $bd) }}" class="font-semibold text-[var(--nv-cobalt)] hover:underline">{{ $bd->name }}</a>@if (! $loop->last), @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </section>

            {{-- C. Compact Icon Legend --}}
            <section class="nv-panel px-4 py-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11.5px] text-[var(--nv-muted)]">
                <span class="inline-flex items-center gap-1.5">
                    <span class="relative w-3.5 h-3.5 rounded-[2px] bg-[#141D22] inline-block">
                        <span class="absolute -top-0.5 -right-0.5 w-1.5 h-1.5 rounded-full bg-[var(--nv-volt)]"></span>
                    </span>
                    <span class="font-medium text-[var(--nv-ink)]">Neu</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3.5 h-3.5 rounded-[3px] bg-[var(--nv-surface-alt)] border border-[var(--nv-rule-strong)] inline-block"></span>
                    <span>Gelesen</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3.5 h-3.5 rounded-[3px] border inline-block" style="background: var(--nv-teal-soft); border-color: var(--nv-teal-border);"></span>
                    <span>Extern</span>
                </span>
            </section>
        </aside>
    </div>

    <script>
        (function() {
            var box = document.getElementById('obb-shoutbox-messages');
            if (box) box.scrollTop = box.scrollHeight;
        })();
    </script>
@endsection
