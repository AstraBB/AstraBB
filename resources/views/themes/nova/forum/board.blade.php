@extends('layouts.astra')

@section('title', $board->title.' – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $isMod = auth()->user()?->canModerate();
        $breadcrumbs = [];
        if ($board->parent) {
            $breadcrumbs[] = [
                'label' => $board->parent->title,
                'url' => $board->parent->is_category ? null : route('forum.board', $board->parent),
            ];
        }
        $breadcrumbs[] = ['label' => $board->title];

        $metaParts = [
            number_format($totalBoardThreads ?? $board->threads_count, 0, ',', '.').' Themen',
        ];
        if (($pinnedCount ?? 0) > 0) {
            $metaParts[] = $pinnedCount.' angepinnt';
        }
        if ($threads->lastPage() > 1) {
            $metaParts[] = 'Seite '.$threads->currentPage().' von '.$threads->lastPage();
        }
        $metaHtml = implode(' <span class="opacity-45">·</span> ', $metaParts);

        $filterTabs = [
            'all' => 'Alle Themen',
            'unread' => 'Ungelesen',
            'unanswered' => 'Unbeantwortet',
            'popular' => 'Beliebt',
            'polls' => 'Umfragen',
        ];
        if (! auth()->check()) {
            unset($filterTabs['unread']);
        }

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

    <x-page-header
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
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Sub-Boards Blueprint Panel --}}
    @if ($board->children->isNotEmpty())
        <section class="nv-panel overflow-hidden">
            <div class="nv-cobalt-bar px-5 py-2.5 flex items-center justify-between gap-2">
                <span class="nv-mono text-[10.5px] font-bold uppercase tracking-[0.1em] text-white">Unterforen</span>
                <span class="nv-mono text-[10px] font-bold px-1.5 py-0.5 rounded-[3px] nv-volt-badge">{{ $board->children->count() }}</span>
            </div>
            <div class="hidden lg:grid lg:grid-cols-[minmax(0,52%)_9%_9%_minmax(0,30%)] items-center px-5 py-2 bg-[var(--nv-surface-alt)] border-b border-[var(--nv-rule)] nv-mono text-[10px] font-semibold uppercase tracking-[0.09em] text-[var(--nv-muted)]">
                <div>Forum</div>
                <div class="text-center">Themen</div>
                <div class="text-center">Beiträge</div>
                <div class="pl-5">Letzter Beitrag</div>
            </div>
            <div class="divide-y divide-[var(--nv-rule)]">
                @foreach ($board->children as $sub)
                    @php
                        $subHref = $sub->external_url ?: route('forum.board', $sub);
                        $subLastAv = $sub->lastPost?->user?->resolvedAvatarUrl();
                    @endphp
                    <div class="px-5 py-3.5 hover:bg-[var(--nv-surface-hover)] transition-colors">
                        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,52%)_9%_9%_minmax(0,30%)] gap-3 lg:gap-0 items-center">
                            <div class="flex items-start gap-4 sm:gap-5 min-w-0 lg:pr-4">
                                <span class="w-10 h-10 rounded-[7px] flex items-center justify-center shrink-0 border border-[var(--nv-rule-strong)] bg-[var(--nv-surface-alt)] text-[var(--nv-cobalt)]">
                                    {!! $sub->renderIconSvg('w-5 h-5') !!}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="nv-display text-[16px] font-bold leading-snug">
                                        <a href="{{ $subHref }}" @if ($sub->external_url) target="_blank" rel="noopener noreferrer" @endif class="text-[var(--nv-ink)] hover:text-[var(--nv-cobalt)]">{{ $sub->title }}</a>
                                    </h3>
                                    @if ($sub->description)
                                        <p class="text-[13px] text-[var(--nv-muted)] mt-0.5 leading-snug">{{ $sub->description }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="hidden lg:block text-center nv-mono text-[13.5px] font-bold text-[var(--nv-ink)]">{{ number_format($sub->threads_count, 0, ',', '.') }}</div>
                            <div class="hidden lg:block text-center nv-mono text-[13.5px] text-[var(--nv-muted)]">{{ number_format($sub->posts_count, 0, ',', '.') }}</div>
                            <div class="lg:pl-5 min-w-0">
                                @if ($sub->lastPost && $sub->lastPost->thread)
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        @if ($subLastAv)
                                            <img src="{{ $subLastAv }}" alt="" aria-hidden="true" class="w-7 h-7 rounded-[6px] object-cover border border-[var(--nv-rule-strong)] shrink-0">
                                        @else
                                            <span aria-hidden="true" class="w-7 h-7 rounded-[6px] bg-[var(--nv-cobalt)] text-white text-[10px] font-bold flex items-center justify-center shrink-0">{{ strtoupper(mb_substr($sub->lastPost->user->name, 0, 1)) }}</span>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <a href="{{ $sub->lastPost->permalinkUrl() }}" class="block text-[13px] font-semibold text-[var(--nv-ink)] hover:text-[var(--nv-cobalt)] line-clamp-2 leading-snug">{{ $sub->lastPost->thread->title }}</a>
                                            <div class="text-[11.5px] text-[var(--nv-muted)] truncate mt-0.5">{{ $sub->lastPost->user->name }} · {!! \App\Support\HumanDate::html($sub->lastPost->created_at) !!}</div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-[12px] text-[var(--nv-faint)]">Noch keine Beiträge</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- FilterBar + Thread List Panel --}}
    <div class="nv-panel overflow-hidden">
        <x-filter-bar
            :action="route('forum.board', $board)"
            :reset-url="route('forum.board', $board)"
            :filters="$filterTabs"
            :active-filter="$filter ?? 'all'"
            :sort="$sort ?? 'last_post'"
            :query="$q ?? ''"
            :filter-urls="$filterUrls"
        />

        @if ($isMod)
            <form id="mod-bulk-form" method="POST" action="{{ route('mod.board.bulk', $board) }}">@csrf</form>
        @endif

        <section>
            <div class="hidden lg:grid lg:grid-cols-12 gap-4 px-5 sm:px-6 py-2.5 bg-[var(--nv-surface-alt)] border-b border-[var(--nv-rule)] nv-mono text-[10px] font-semibold uppercase tracking-[0.09em] text-[var(--nv-muted)]">
                <div class="lg:col-span-7 flex items-center gap-3">
                    @if ($isMod)
                        <input type="checkbox" onclick="document.querySelectorAll('input[name=\'thread_ids[]\']').forEach(cb => cb.checked = this.checked)" class="ov1-mod-control hidden rounded">
                    @endif
                    <span>Thema</span>
                </div>
                <div class="lg:col-span-1 text-center">Antworten</div>
                <div class="lg:col-span-1 text-center">Aufrufe</div>
                <div class="lg:col-span-3 text-left">Letzter Beitrag</div>
            </div>

            @if ($pinnedThreads->isNotEmpty())
                <div class="ov1-pinned-band px-5 sm:px-6 py-2 border-b nv-mono text-[10.5px] font-bold uppercase tracking-[0.08em] flex items-center justify-between">
                    <span>Ankündigungen &amp; wichtige Themen</span>
                    <span>{{ $pinnedThreads->count() }}</span>
                </div>
                <div class="divide-y divide-[var(--nv-rule)] border-b border-[var(--nv-rule)]">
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

            @if ($pinnedThreads->isNotEmpty() && $threads->isNotEmpty())
                <div class="px-5 sm:px-6 py-2 bg-[var(--nv-surface-alt)] border-b border-[var(--nv-rule)] nv-mono text-[10.5px] font-bold uppercase tracking-[0.08em] text-[var(--nv-muted)] flex items-center justify-between">
                    <span>Themen</span>
                    <span>{{ number_format($threads->total(), 0, ',', '.') }}</span>
                </div>
            @endif

            <div class="divide-y divide-[var(--nv-rule)]">
                @forelse ($threads as $thread)
                    @include('partials.ov1-thread-row', [
                        'thread' => $thread,
                        'unreadThreadIds' => $unreadThreadIds,
                        'threadIdsWithAttachments' => $threadIdsWithAttachments,
                        'showModCheckbox' => $isMod,
                    ])
                @empty
                    @if ($pinnedThreads->isEmpty())
                        <div class="px-6 py-14 text-center space-y-2.5">
                            <p class="nv-display text-[20px] font-bold text-[var(--nv-ink)]">Keine passenden Themen gefunden</p>
                            <p class="text-[13.5px] text-[var(--nv-muted)]">Ändere deine Filter oder erstelle ein neues Thema.</p>
                            @if (($filter ?? 'all') !== 'all' || ($q ?? '') !== '')
                                <div class="pt-2">
                                    <a href="{{ route('forum.board', $board) }}" class="ov1-btn-secondary ov1-btn-sm">Filter zurücksetzen</a>
                                </div>
                            @endif
                        </div>
                    @endif
                @endforelse
            </div>

            @if ($isMod && ($pinnedThreads->isNotEmpty() || $threads->isNotEmpty()))
                <div class="ov1-mod-control hidden px-5 sm:px-6 py-3.5 bg-[var(--nv-cobalt-soft)] border-t border-[var(--nv-cobalt-border)] flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5 text-[13px]">
                        <span class="font-semibold text-[var(--nv-cobalt)]">Markierte Themen:</span>
                        <select name="action" form="mod-bulk-form" onchange="const tb = document.getElementById('ov1-mod-target-wrap'); if (tb) tb.classList.toggle('hidden', this.value !== 'move');" class="obb-input !min-h-[34px] !h-[34px] !py-1 !text-[13px]">
                            <option value="close">Schließen</option>
                            <option value="open">Öffnen</option>
                            <option value="pin">Als Wichtig anpinnen</option>
                            <option value="unpin">Entpinnen</option>
                            <option value="move">Verschieben nach…</option>
                            <option value="delete">In Papierkorb verschieben</option>
                        </select>
                        @if ($allBoards->count() > 1)
                            <div id="ov1-mod-target-wrap" class="hidden">
                                <select name="target_board_id" form="mod-bulk-form" class="obb-input !min-h-[34px] !h-[34px] !py-1 !text-[13px]">
                                    @foreach ($allBoards as $tb)
                                        <option value="{{ $tb->id }}">{{ $tb->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <button type="submit" form="mod-bulk-form" class="ov1-btn-primary ov1-btn-sm" onclick="return confirm('Massen-Aktion für die markierten Themen ausführen?')">Ausführen</button>
                    </div>
                    <button type="button" onclick="window.ov1ToggleModMode(false)" class="ov1-btn-quiet ov1-btn-sm">Moderation beenden</button>
                </div>

                <script>
                    window.ov1ToggleModMode = function(forceState) {
                        var controls = document.querySelectorAll('.ov1-mod-control');
                        var btn = document.getElementById('ov1-mod-mode-btn');
                        var currentlyHidden = controls.length ? controls[0].classList.contains('hidden') : true;
                        var show = typeof forceState === 'boolean' ? forceState : currentlyHidden;
                        controls.forEach(function(el) { el.classList.toggle('hidden', !show); });
                        if (!show) {
                            document.querySelectorAll('input[name="thread_ids[]"]').forEach(function(cb) { cb.checked = false; });
                        }
                        if (btn) {
                            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                            btn.classList.toggle('ov1-btn-primary', show);
                            btn.classList.toggle('ov1-btn-secondary', !show);
                        }
                    };
                </script>
            @endif
        </section>
    </div>

    {{-- Bottom Pagination + New Thread CTA --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            @if ($threads->hasPages())
                {{ $threads->links('partials.origin-pagination') }}
            @endif
        </div>
        @if (! $board->is_closed && ! $board->is_category)
            @auth
                @if (auth()->user()->canPermission('can_start_thread'))
                    <a href="{{ route('forum.thread.create', $board) }}" class="ov1-btn-primary ov1-btn-md">Neues Thema</a>
                @endif
            @else
                <a href="{{ route('login', ['redirect' => route('forum.thread.create', $board, false)]) }}" class="ov1-btn-primary ov1-btn-md">Zum Erstellen anmelden</a>
            @endauth
        @endif
    </div>
@endsection
