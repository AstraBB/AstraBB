@php
    $isUnread = isset($unreadThreadIds[$thread->id]);
    $hasAttachments = isset($threadIdsWithAttachments[$thread->id]);
    $perPagePosts = max(5, (int) ($obbSettings['posts_per_page'] ?? 15));
    $totalPages = max(1, (int) ceil(($thread->replies_count + 1) / $perPagePosts));
    $authorColor = $thread->user?->group?->badge_color;
    $showBoard = $showBoard ?? false;
    $showModCheckbox = $showModCheckbox ?? false;
    $titleUrl = $isUnread && auth()->check()
        ? route('forum.thread.unread', $thread)
        : route('forum.thread', $thread);
@endphp

<div class="px-5 sm:px-6 py-3.5 transition-colors hover:bg-[#f8fafd] {{ ($thread->is_announcement || $thread->is_pinned) ? 'bg-[#fbfcff]' : 'bg-white' }} ov1-thread-row">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 lg:gap-4 items-center">
        {{-- Main Thread Info --}}
        <div class="lg:col-span-7 flex items-center gap-5 sm:gap-6 min-w-0">
            @if ($showModCheckbox)
                <input
                    type="checkbox"
                    name="thread_ids[]"
                    value="{{ $thread->id }}"
                    form="mod-bulk-form"
                    class="ov1-mod-control hidden mt-1.5 rounded border-[#d4dee9] text-[#00a6f4] focus:ring-[#00a6f4] shrink-0"
                >
            @endif

            {{-- Status / Unread Indicator --}}
            <a href="{{ $titleUrl }}" class="shrink-0" title="{{ $isUnread ? 'Zum ersten ungelesenen Beitrag springen' : 'Thema öffnen' }}">
                @if ($thread->is_announcement)
                    <span class="w-8 h-8 rounded-[6px] bg-[#fff2d8] text-[#b45309] border border-[#f9b900]/40 flex items-center justify-center" title="Ankündigung">
                        {!! \App\Support\BoardIcons::svg('megaphone', 'w-4 h-4') !!}
                    </span>
                @elseif ($thread->is_pinned)
                    <span class="w-8 h-8 rounded-[6px] bg-[#fff2d8] text-[#b45309] border border-[#f9b900]/40 flex items-center justify-center" title="Wichtiges Thema">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="14"/><circle cx="12" cy="19" r="1.35" fill="currentColor" stroke="none"/></svg>
                    </span>
                @elseif ($thread->is_closed)
                    <span class="w-8 h-8 rounded-[6px] bg-[#f1f5f9] text-[#64748d] border border-[#e5edf5] flex items-center justify-center">
                        {!! \App\Support\BoardIcons::svg('lock', 'w-4 h-4') !!}
                    </span>
                @elseif ($thread->poll)
                    <span class="w-8 h-8 rounded-[6px] bg-[#f0f9ff] text-[#00a6f4] border border-[#dff2fe] flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 16v-4"/><path d="M12 16V8"/><path d="M17 16v-7"/></svg>
                    </span>
                @else
                    <span class="relative w-8 h-8 rounded-[6px] flex items-center justify-center {{ $isUnread ? 'bg-sky-400 text-[#061B31]' : 'bg-[#f8fafd] text-[#64748d] border border-[#e5edf5]' }}">
                        {!! \App\Support\BoardIcons::svg('messages-square', 'w-4 h-4') !!}
                        @if ($isUnread)
                            <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-sky-400 ring-2 ring-white"></span>
                        @endif
                    </span>
                @endif
            </a>

            <div class="min-w-0 flex-1">
                {{-- Badges + Title: Compact badge row ABOVE title on < sm (3-line title!), inline BEFORE title on >= sm --}}
                @php
                    $prefixText = ($thread->prefix && ($obbFeatures['thread_prefixes'] ?? false)) ? trim($thread->prefix) : null;
                    $hideDuplicatePrefix = $prefixText !== null && (
                        ($thread->is_announcement && mb_strtolower($prefixText) === 'ankündigung')
                        || ($thread->is_pinned && mb_strtolower($prefixText) === 'wichtig')
                    );
                    $showPollBadge = $thread->poll && ! ($hidePollBadge ?? false);
                    $showSolvedBadge = (bool) $thread->is_solved;
                    $hasAnyBadge = $showSolvedBadge || $showPollBadge || $thread->is_closed || ($prefixText && ! $hideDuplicatePrefix);
                @endphp

                @if ($hasAnyBadge)
                    <div class="flex sm:hidden flex-wrap items-center gap-1 mb-1">
                        @if ($showSolvedBadge)
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-[4px] bg-[#e6f9ef] text-[#08734d] border border-[#b6f2c7] text-[10.5px] font-semibold leading-none">✓ Gelöst</span>
                        @endif
                        @if ($showPollBadge)
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] bg-[#fdf2f8] text-[#be185d] border border-[#fbcfe8] text-[10.5px] font-semibold leading-none">Umfrage</span>
                        @endif
                        @if ($thread->is_closed)
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] bg-[#f1f5f9] text-[#50617a] border border-[#e2e8f0] text-[10.5px] font-semibold leading-none">Geschlossen</span>
                        @endif
                        @if ($prefixText && ! $hideDuplicatePrefix)
                            <span class="obb-prefix-badge inline-flex items-center px-1.5 py-0.5 rounded-[4px] text-[10.5px] font-semibold leading-none" style="{{ \App\Support\PrefixPalette::inlineCssVars($prefixText, $thread->board) }}">{{ $prefixText }}</span>
                        @endif
                    </div>
                @endif

                <div class="text-[15.5px] leading-[1.4] line-clamp-3 sm:line-clamp-2">
                    @if ($isUnread)
                        <span class="inline-block align-middle w-2 h-2 rounded-full bg-[#00a6f4] mr-1.5" title="Ungelesene Beiträge"></span>
                    @endif

                    @if ($showSolvedBadge)
                        <span class="hidden sm:inline-flex align-middle items-center gap-1 px-1.5 py-0.5 mr-1 rounded-[4px] bg-[#e6f9ef] text-[#08734d] border border-[#b6f2c7] text-[10.5px] font-semibold leading-none">✓ Gelöst</span>
                    @endif

                    @if ($showPollBadge)
                        <span class="hidden sm:inline-flex align-middle items-center px-1.5 py-0.5 mr-1 rounded-[4px] bg-[#fdf2f8] text-[#be185d] border border-[#fbcfe8] text-[10.5px] font-semibold leading-none">Umfrage</span>
                    @endif

                    @if ($thread->is_closed)
                        <span class="hidden sm:inline-flex align-middle items-center px-1.5 py-0.5 mr-1 rounded-[4px] bg-[#f1f5f9] text-[#50617a] border border-[#e2e8f0] text-[10.5px] font-semibold leading-none">Geschlossen</span>
                    @endif

                    @if ($prefixText && ! $hideDuplicatePrefix)
                        <span class="obb-prefix-badge hidden sm:inline-flex align-middle items-center px-1.5 py-0.5 mr-1 rounded-[4px] text-[10.5px] font-semibold leading-none" style="{{ \App\Support\PrefixPalette::inlineCssVars($prefixText, $thread->board) }}">{{ $prefixText }}</span>
                    @endif

                    <a
                        href="{{ $titleUrl }}"
                        class="align-middle transition-colors hover:text-[#00a6f4] {{ $isUnread ? 'font-semibold text-[#061b31]' : 'font-normal text-[#334155]' }}"
                        data-preview-title="{{ $thread->title }}"
                        data-preview-meta="{{ number_format($thread->replies_count, 0, ',', '.') }} Antworten · {{ number_format($thread->views_count, 0, ',', '.') }} Aufrufe"
                        data-preview-sub="{{ $thread->lastPost && $thread->lastPost->user ? 'Letzter Beitrag von '.$thread->lastPost->user->name.' · '.\App\Support\HumanDate::text($thread->lastPost->created_at) : 'Erstellt von '.($thread->user?->name ?? 'Gast') }}"
                    >{{ $thread->title }}</a>
                </div>

                {{-- Desktop Metadata Line --}}
                <div class="hidden lg:flex mt-1 flex-wrap items-center gap-x-2.5 gap-y-1 text-[12.5px] text-[#64748d]">
                    @if ($thread->user)
                        <a href="{{ route('members.show', $thread->user) }}" class="obb-role-text font-medium hover:underline" style="{{ $thread->user->group?->roleCssVars() ?? '' }}" data-preview-title="{{ $thread->user->name }}" data-preview-meta="{{ $thread->user->group?->resolvedSingularTitle() ?? 'Mitglied' }} · {{ number_format($thread->user->posts_count ?? 0, 0, ',', '.') }} Beiträge">
                            {{ $thread->user->name }}
                        </a>
                    @else
                        <span>Gast</span>
                    @endif
                    <span>·</span>
                    <span>{!! \App\Support\HumanDate::html($thread->created_at) !!}</span>

                    @if ($showBoard && $thread->board)
                        <span>·</span>
                        <a href="{{ route('forum.board', $thread->board) }}" class="text-[#50617a] hover:text-[#00a6f4] font-medium">
                            {{ $thread->board->title }}
                        </a>
                    @endif

                    @if ($hasAttachments)
                        <span class="inline-flex items-center gap-0.5 text-[#64748d]" title="Enthält Dateianhänge">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                        </span>
                    @endif

                    @if ($totalPages > 1)
                        <span class="inline-flex items-center gap-1 ml-1">
                            @for ($p = 1; $p <= min($totalPages, 4); $p++)
                                <a href="{{ route('forum.thread', ['thread' => $thread, 'page' => $p]) }}" class="px-1.5 py-0.2 rounded bg-[#f8fafd] border border-[#e5edf5] hover:border-[#00a6f4] hover:text-[#00a6f4] ov1-mono text-[11px] text-[#50617a]">{{ $p }}</a>
                            @endfor
                            @if ($totalPages > 4)
                                <span class="text-[#95a4ba] text-[11px]">…</span>
                                <a href="{{ route('forum.thread', ['thread' => $thread, 'page' => $totalPages]) }}" class="px-1.5 py-0.2 rounded bg-[#f8fafd] border border-[#e5edf5] hover:border-[#00a6f4] hover:text-[#00a6f4] ov1-mono text-[11px] text-[#50617a]">{{ $totalPages }}</a>
                            @endif
                        </span>
                    @endif
                </div>

                {{-- Mobile Crisp Meta: Row 1 Author · Replies (full readable author!), optional Row 2 Board, Row 3 Last Post --}}
                <div class="mt-1.5 space-y-0.5 text-[12.5px] text-[#64748d] lg:hidden min-w-0">
                    <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 min-w-0">
                        @if ($thread->user)
                            <a href="{{ route('members.show', $thread->user) }}" class="obb-role-text font-medium break-words hover:underline" style="{{ $thread->user->group?->roleCssVars() ?? '' }}">{{ $thread->user->name }}</a>
                        @else
                            <span>Gast</span>
                        @endif
                        <span class="shrink-0" aria-hidden="true">·</span>
                        <span class="ov1-num font-medium text-[#50617a] whitespace-nowrap shrink-0">{{ number_format($thread->replies_count, 0, ',', '.') }} {{ $thread->replies_count === 1 ? 'Antwort' : 'Antworten' }}</span>
                    </div>
                    @if ($showBoard && $thread->board)
                        <div class="min-w-0 text-[12px] text-[#64748d] truncate">
                            in <a href="{{ route('forum.board', $thread->board) }}" class="text-[#50617a] hover:text-[#00a6f4] font-medium">{{ $thread->board->title }}</a>
                        </div>
                    @endif
                    @if ($thread->lastPost)
                        @php $mobileLpUser = $thread->lastPost->user; @endphp
                        <div class="flex flex-wrap items-center gap-x-1 gap-y-0.5 min-w-0 text-[12px]">
                            <span class="text-[#95a4ba] shrink-0" aria-hidden="true">↳</span>
                            @if ($mobileLpUser)
                                <a href="{{ route('members.show', $mobileLpUser) }}" class="obb-role-text font-medium break-words hover:underline" style="{{ $mobileLpUser->group?->roleCssVars() ?? '' }}">{{ $mobileLpUser->name }}</a>
                            @else
                                <span class="font-medium text-[#50617a]">Gast</span>
                            @endif
                            <span class="shrink-0" aria-hidden="true">·</span>
                            <a href="{{ $thread->lastPostUrl() }}" class="text-[#64748d] hover:text-[#00a6f4] whitespace-nowrap">
                                {!! \App\Support\HumanDate::html($thread->lastPost->created_at) !!}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Desktop Stats: Separate aligned Antworten & Aufrufe columns (no repeated labels under every number) --}}
        <div class="hidden lg:block lg:col-span-1 text-center ov1-num text-[14.5px] font-semibold text-[#061b31]">
            {{ number_format($thread->replies_count, 0, ',', '.') }}
        </div>
        <div class="hidden lg:block lg:col-span-1 text-center ov1-num text-[14.5px] text-[#50617a]">
            {{ number_format($thread->views_count, 0, ',', '.') }}
        </div>

        {{-- Desktop Last Post (Avatar on LEFT, consistent Autor · Zeit order matching Startseite) --}}
        <div class="hidden lg:flex lg:col-span-3 items-center gap-2.5 min-w-0">
            @if ($thread->lastPost)
                @php
                    $lpUser = $thread->lastPost->user;
                    $lpAvatar = $lpUser?->resolvedAvatarUrl();
                @endphp
                <a href="{{ $thread->lastPostUrl() }}" class="shrink-0" title="Zum letzten Beitrag springen">
                    @if ($lpAvatar)
                        <img src="{{ $lpAvatar }}" alt="" aria-hidden="true" class="w-8 h-8 rounded-full object-cover border border-[#e5edf5]">
                    @else
                        <span class="w-8 h-8 rounded-full bg-[#f0f9ff] text-[#00a6f4] border border-[#dff2fe] text-[11px] font-semibold flex items-center justify-center" aria-hidden="true">
                            {{ strtoupper(mb_substr($lpUser?->name ?? 'G', 0, 1)) }}
                        </span>
                    @endif
                </a>
                <div class="min-w-0 flex-1">
                    <div class="text-[12.5px] text-[#64748d] truncate">
                        @if ($lpUser)
                            <a href="{{ route('members.show', $lpUser) }}" class="obb-role-text font-medium hover:underline" style="{{ $lpUser->group?->roleCssVars() ?? '' }}">{{ $lpUser->name }}</a>
                        @else
                            <span class="font-medium text-[#50617a]">Gast</span>
                        @endif
                    </div>
                    <a href="{{ $thread->lastPostUrl() }}" class="block text-[12px] text-[#64748d] hover:text-[#00a6f4] truncate mt-0.5">
                        {!! \App\Support\HumanDate::html($thread->lastPost->created_at) !!}
                    </a>
                </div>
            @else
                <span class="text-[12px] text-[#95a4ba]">–</span>
            @endif
        </div>
    </div>
</div>
