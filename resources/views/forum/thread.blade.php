@extends('layouts.astra')

@section('title', $thread->title.' – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    {{-- Top Breadcrumb & Classic Thread Utility Strip --}}
    <table class="obb-table">
        <tbody>
            <tr class="obb-tablea">
                <td class="px-2 py-1 text-[11px]">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                        <div>
                            <a href="{{ route('forum.index') }}" class="font-bold">{{ $obbSettings['board_title'] ?? 'AstraBB' }}</a>
                            @if ($thread->board->parent)
                                &raquo;
                                @if ($thread->board->parent->is_category)
                                    <span>{{ $thread->board->parent->title }}</span>
                                @else
                                    <a href="{{ route('forum.board', $thread->board->parent) }}">{{ $thread->board->parent->title }}</a>
                                @endif
                            @endif
                            &raquo; <a href="{{ route('forum.board', $thread->board) }}">{{ $thread->board->title }}</a>
                            &raquo; <strong>{{ $thread->title }}</strong>
                        </div>
                        <div class="text-[10px]">
                            @auth
                                &raquo; Hallo <strong>{{ auth()->user()->name }}</strong>
                            @endauth
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="obb-tabletitle">
                <td class="px-2 py-1 text-[10px] font-normal">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            @if ($posts->isNotEmpty())
                                <a href="{{ $thread->lastPostUrl() }}">Letzter Beitrag</a>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('forum.thread.print', $thread) }}" target="_blank">Druckvorschau</a>
                            @auth
                                |
                                <form method="POST" action="{{ route('forum.thread.subscribe', $thread) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="underline bg-transparent border-0 p-0 cursor-pointer text-[10px]" style="color: var(--obb-tabletitle-text)">
                                        {{ $isSubscribed ? 'Aus Favoriten entfernen' : 'Thema zu Favoriten hinzufügen' }}
                                    </button>
                                </form>
                            @endauth
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- Top Action Buttons --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            @auth
                @if (auth()->user()->canModerate())
                    <details class="relative inline-block obb-mod-menu">
                        <summary class="obb-btn list-none cursor-pointer select-none inline-flex items-center gap-1.5">
                            <span>Moderation</span>
                            <span class="text-[9px] opacity-75">▾</span>
                        </summary>
                        <div class="absolute left-0 mt-1.5 z-30 w-72 border border-[var(--obb-border-outer)] obb-surface shadow-lg p-3 space-y-2.5 text-[11px]">
                            <div class="flex items-center justify-between gap-2 pb-2 border-b border-[var(--obb-border-inner)]">
                                <span class="font-bold">Themen-Moderation</span>
                                <form method="POST" action="{{ route('mod.thread.close', $thread) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="obb-btn">{{ $thread->is_closed ? 'Thema öffnen' : 'Schließen' }}</button>
                                </form>
                            </div>

                            @if ($allBoards->count() > 1)
                                <form method="POST" action="{{ route('mod.thread.move', $thread) }}" class="space-y-1">
                                    @csrf
                                    <label class="block text-[10px] font-bold opacity-80">In anderes Forum verschieben:</label>
                                    <div class="flex items-center gap-1.5">
                                        <select name="target_board_id" class="obb-input flex-1 min-w-0 text-[11px]">
                                            @foreach ($allBoards as $b)
                                                <option value="{{ $b->id }}" @selected($b->id === $thread->board_id)>{{ $b->title }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="obb-btn shrink-0">Verschieben</button>
                                    </div>
                                </form>
                            @endif

                            @if ($mergeTargets->isNotEmpty())
                                <form method="POST" action="{{ route('mod.thread.merge', $thread) }}" class="space-y-1" onsubmit="return confirm('Dieses Thema in das gewählte Thema zusammenführen?')">
                                    @csrf
                                    <label class="block text-[10px] font-bold opacity-80">Mit Thema zusammenführen:</label>
                                    <div class="flex items-center gap-1.5">
                                        <select name="target_thread_id" class="obb-input flex-1 min-w-0 text-[11px]">
                                            @foreach ($mergeTargets as $mt)
                                                <option value="{{ $mt->id }}">#{{ $mt->id }} {{ \Illuminate\Support\Str::limit($mt->title, 28) }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="obb-btn shrink-0">Vereinen</button>
                                    </div>
                                </form>
                            @endif

                            <div class="pt-2 border-t border-[var(--obb-border-inner)] flex items-center justify-between gap-2">
                                <span class="text-[10px] opacity-70">Wichtig/Ank.: 1. Beitrag bearbeiten</span>
                                <form method="POST" action="{{ route('mod.thread.destroy', $thread) }}" class="inline shrink-0" onsubmit="return confirm('Komplettes Thema wirklich löschen?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="obb-btn-danger">Löschen</button>
                                </form>
                            </div>
                        </div>
                    </details>
                @endif
            @endauth
        </div>

        <div class="flex items-center gap-1.5">
            @auth
                @if (!$thread->board->is_closed && auth()->user()->canPermission('can_start_thread'))
                    <a href="{{ route('forum.thread.create', $thread->board) }}" class="obb-btn">neues Thema</a>
                @endif
            @endauth
            @if ((!$thread->is_closed && !$thread->board->is_closed) || auth()->user()?->canModerate())
                <a href="#quick-reply" class="obb-btn">antworten</a>
            @endif
        </div>
    </div>

    {{-- Optional Poll Box --}}
    @if ($obbFeatures['polls'] && $thread->poll)
        @php
            $poll = $thread->poll;
            $totalVotes = $poll->totalVotes();
            $canVote = auth()->check() && auth()->user()->canPermission('can_vote_polls') && !$userHasVoted && !$poll->isClosed();
        @endphp
        <table class="obb-table">
            <thead>
                <tr class="obb-tablecat">
                    <th colspan="3" class="px-2 py-1 text-left">Umfrage: {{ $poll->question }}</th>
                </tr>
            </thead>
            <tbody>
                @if ($canVote)
                    <tr class="obb-tablea">
                        <td colspan="3" class="px-3 py-2">
                            <form method="POST" action="{{ route('forum.poll.vote', $poll) }}" class="space-y-1.5">
                                @csrf
                                @foreach ($poll->options as $opt)
                                    <div>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            @if ($poll->is_multiple)
                                                <input type="checkbox" name="options[]" value="{{ $opt->id }}">
                                            @else
                                                <input type="radio" name="option" value="{{ $opt->id }}" required>
                                            @endif
                                            <span>{{ $opt->label }}</span>
                                        </label>
                                    </div>
                                @endforeach
                                <div class="pt-1">
                                    <button type="submit" class="obb-btn">Abstimmen</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                @else
                    @foreach ($poll->options as $idx => $opt)
                        @php
                            $pct = $totalVotes > 0 ? round(($opt->votes_count / $totalVotes) * 100, 1) : 0;
                        @endphp
                        <tr class="{{ $idx % 2 === 0 ? 'obb-tablea' : 'obb-tableb' }}">
                            <td class="px-2 py-1.5 w-64 font-bold">{{ $opt->label }}</td>
                            <td class="px-2 py-1.5">
                                <div class="w-full h-3.5 obb-surface border border-[var(--obb-border-outer)]">
                                    <div class="h-full obb-tabletitle" style="width: {{ $pct }}%"></div>
                                </div>
                            </td>
                            <td class="px-2 py-1.5 w-32 text-right text-[10px]">
                                <strong>{{ $opt->votes_count }}</strong> ({{ $pct }}%)
                            </td>
                        </tr>
                    @endforeach
                    <tr class="obb-tabletitle">
                        <td colspan="3" class="px-2 py-1 text-right text-[10px]">
                            Insgesamt abgegebene Stimmen: <strong>{{ $totalVotes }}</strong>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    @endif

    {{-- Top Pagination --}}
    {{ $posts->links('partials.origin-pagination') }}

    {{-- Classic AstraBB 1.0.0 Thread Posts Table --}}
    <table class="obb-table obb-thread-table">
        <thead>
            <tr class="obb-tablecat">
                <th colspan="2" class="px-2 py-1 text-left">
                    @if ($obbFeatures['thread_prefixes'] && $thread->prefix)[{{ $thread->prefix }}] @endif{{ $thread->title }}
                    @if ($thread->is_closed)
                        <span class="ml-2 text-[10px] font-normal">(Geschlossen)</span>
                    @endif
                </th>
            </tr>
            <tr class="obb-tabletitle obb-thread-colhead">
                <th class="w-[185px] px-2 py-1 text-left">Autor</th>
                <th class="px-2 py-1 text-left">Beitrag</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($posts as $index => $post)
                @php
                    $rowClass = $index % 2 === 0 ? 'obb-tablea' : 'obb-tableb';
                    $rank = $post->user->resolvedRank();
                    $isIgnored = in_array($post->user_id, $ignoredUserIds, true);
                    $canEdit = auth()->check() && (auth()->user()->canModerate() || ($post->user_id === auth()->id() && auth()->user()->canPermission('can_edit_own_posts')));
                    $canDelete = auth()->check() && (auth()->user()->canModerate() || ($post->user_id === auth()->id() && auth()->user()->canPermission('can_delete_own_posts')));
                    $userThanked = auth()->check() && $post->thanks->contains('user_id', auth()->id());
                @endphp
                @if ($isIgnored)
                    <tr class="{{ $rowClass }}">
                        <td colspan="2" class="px-2 py-1.5 text-[10px] italic opacity-80">
                            <div class="flex items-center justify-between gap-2">
                                <span>Dieser Beitrag von <strong>{{ $post->user->name }}</strong> wird ausgeblendet (Ignorier-Liste).</span>
                                <button type="button" onclick="document.getElementById('post-{{ $post->id }}').classList.toggle('hidden'); document.getElementById('post-footer-{{ $post->id }}').classList.toggle('hidden');" class="obb-btn">Anzeigen / Ausblenden</button>
                            </div>
                        </td>
                    </tr>
                @endif
                <tr id="post-{{ $post->id }}" class="{{ $rowClass }} obb-post-row {{ $isIgnored ? 'hidden' : '' }}">
                    {{-- Left Author Sidebar (Desktop) / Compact Author Header (Mobile) --}}
                    <td class="obb-post-author w-[185px] px-2 py-2 align-top">
                        @php $authorAvatar = $post->user->resolvedAvatarUrl(); @endphp
                        {{-- Avatar (visible first on mobile flex row, middle on desktop via order) --}}
                        <div class="obb-author-avatar md:hidden w-[44px] h-[44px] border border-[var(--obb-border-outer)] obb-surface flex items-center justify-center text-[9px] overflow-hidden shrink-0">
                            @if ($authorAvatar)
                                <img src="{{ $authorAvatar }}" alt="{{ $post->user->name }}" class="w-full h-full object-cover">
                            @else
                                <span class="opacity-75">Avatar</span>
                            @endif
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1">
                                @if ($obbFeatures['online_list'])
                                    <span class="inline-block w-2 h-2 rounded-full {{ $post->user->isOnline() ? 'bg-[#16a34a]' : 'bg-[#999999]' }}" title="{{ $post->user->isOnline() ? 'Online' : 'Offline' }}"></span>
                                @endif
                                <a href="{{ route('members.show', $post->user) }}" class="font-bold text-[12px]" style="color: {{ $post->user->group?->badge_color ?? 'inherit' }}">{{ $post->user->name }}</a>
                            </div>
                            <div class="text-[10px] opacity-85">{{ $rank['title'] }}</div>
                            <div class="text-[11px] text-[#d97706] tracking-wider my-0.5">
                                @if ($rank['icon_path'] && file_exists(public_path($rank['icon_path'])))
                                    @for ($s = 0; $s < $rank['stars']; $s++)
                                        <img src="{{ asset($rank['icon_path']) }}" alt="*" class="inline h-3">
                                    @endfor
                                @else
                                    @for ($s = 0; $s < $rank['stars']; $s++)&#9733;@endfor
                                @endif
                            </div>

                            {{-- Desktop Avatar --}}
                            <div class="hidden md:flex my-2 w-[120px] h-[120px] border border-[var(--obb-border-outer)] obb-surface items-center justify-center text-[10px] overflow-hidden">
                                @if ($authorAvatar)
                                    <img src="{{ $authorAvatar }}" alt="{{ $post->user->name }}" class="w-full h-full object-cover">
                                @else
                                    <span class="opacity-75">Avatar</span>
                                @endif
                            </div>

                            <div class="obb-author-meta text-[10px] leading-snug space-y-0.5 opacity-90">
                                <div>Dabei seit: {{ $post->user->created_at->format('d.m.Y') }}</div>
                                <div>Beiträge: {{ number_format($post->user->posts_count, 0, ',', '.') }}</div>
                                @if ($post->user->location)
                                    <div>Herkunft: {{ $post->user->location }}</div>
                                @endif
                                @if ($post->user->icq)
                                    <div class="hidden md:block">ICQ: {{ $post->user->icq }}</div>
                                @endif
                            </div>
                        </div>
                    </td>

                    {{-- Right Post Body --}}
                    <td class="obb-post-content px-3 py-2 align-top">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-1.5 mb-2 border-b border-[var(--obb-border-inner)]">
                            <div class="font-bold text-[11px]">{{ $post->title ?: $thread->title }}</div>
                            <div class="flex flex-wrap items-center gap-1">
                                @if ((!$thread->is_closed && !$thread->board->is_closed) || auth()->user()?->canModerate())
                                    <a href="#quick-reply" class="obb-btn">antworten</a>
                                    <button
                                        type="button"
                                        onclick="const ta = document.getElementById('reply-body'); if (ta) { ta.value += '[quote={{ e($post->user->name) }}]' + @js($post->body) + '[/quote]\n'; ta.focus(); ta.scrollIntoView({behavior:'smooth'}); }"
                                        class="obb-btn"
                                    >Zitat</button>
                                @endif
                                @if ($canEdit)
                                    <a href="{{ route('forum.post.edit', $post) }}" class="obb-btn">ändern</a>
                                @endif
                                @if ($canDelete)
                                    <form method="POST" action="{{ route('forum.post.destroy', $post) }}" class="inline" onsubmit="return confirm('Beitrag wirklich löschen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="obb-btn-danger">löschen</button>
                                    </form>
                                @endif
                                @auth
                                    @if (auth()->user()->canModerate() && $posts->total() > 1)
                                        <button type="button" onclick="document.getElementById('split-form-{{ $post->id }}').classList.toggle('hidden')" class="obb-btn">abtrennen</button>
                                    @endif
                                    <button type="button" onclick="document.getElementById('report-form-{{ $post->id }}').classList.toggle('hidden')" class="obb-btn">melden</button>
                                @endauth
                            </div>
                        </div>

                        {{-- Inline Split Post Form (Moderators) --}}
                        @auth
                            @if (auth()->user()->canModerate() && $posts->total() > 1)
                                <form id="split-form-{{ $post->id }}" method="POST" action="{{ route('mod.post.split', $post) }}" class="hidden mb-2 p-2 border border-[var(--obb-border-outer)] obb-surface flex flex-wrap items-center gap-1">
                                    @csrf
                                    <span class="font-bold text-[10px]">In neues Thema abtrennen:</span>
                                    <input type="text" name="new_title" required placeholder="Neuer Thementitel..." class="obb-input flex-1 min-w-[180px]">
                                    <button type="submit" class="obb-btn">Abtrennen</button>
                                </form>
                            @endif
                        @endauth

                        {{-- Inline Report Form --}}
                        @auth
                            <form id="report-form-{{ $post->id }}" method="POST" action="{{ route('forum.post.report', $post) }}" class="hidden mb-2 p-2 border border-[#cc3333] obb-surface space-y-1">
                                @csrf
                                <div class="font-bold text-[10px] text-[#dc2626]">Beitrag einem Moderator melden:</div>
                                <input type="text" name="reason" required placeholder="Grund der Meldung (z. B. Spam, Regelverstoß)..." class="obb-input w-full">
                                <button type="submit" class="obb-btn">Meldung absenden</button>
                            </form>
                        @endauth

                        @php
                            $embeddedIds = \App\Support\BbCode::embeddedAttachmentIds($post->body);
                            $remainingAttachments = $post->attachments->reject(fn ($a) => in_array($a->id, $embeddedIds, true));
                            $imageAttachments = $remainingAttachments->filter(fn ($a) => $a->isImage());
                            $fileAttachments = $remainingAttachments->reject(fn ($a) => $a->isImage());
                        @endphp

                        <div class="text-[11px] leading-relaxed min-h-[110px] break-words">
                            {!! \App\Support\BbCode::render($post->body, $post->parse_bbcode, $post->parse_smilies, $post->attachments) !!}
                        </div>

                        {{-- Attached Images (classic AstraBB "Angehängte Bilder" preview box) --}}
                        @if ($imageAttachments->isNotEmpty())
                            <div class="mt-3 p-2 border border-[var(--obb-border-inner)] obb-surface space-y-2">
                                <div class="font-bold text-[10px]">Angehängte Bilder:</div>
                                <div class="flex flex-wrap gap-3">
                                    @foreach ($imageAttachments as $att)
                                        <div class="border border-[var(--obb-border-inner)] obb-tableb p-1.5 max-w-full">
                                            <a href="{{ $att->previewUrl() }}" target="_blank" rel="noopener noreferrer" title="{{ $att->original_name }} in voller Größe öffnen">
                                                <img
                                                    src="{{ $att->previewUrl() }}"
                                                    alt="{{ $att->original_name }}"
                                                    class="max-w-full max-h-[340px] block object-contain"
                                                    loading="lazy"
                                                >
                                            </a>
                                            <div class="mt-1 pt-1 border-t border-[var(--obb-border-inner)] text-[10px] flex items-center justify-between gap-2">
                                                <a href="{{ route('attachments.download', $att) }}" class="font-bold truncate max-w-[200px]">{{ $att->original_name }}</a>
                                                <span class="opacity-75 shrink-0">{{ $att->humanSize() }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Non-Image File Attachments --}}
                        @if ($fileAttachments->isNotEmpty())
                            <div class="mt-3 p-2 border border-[var(--obb-border-inner)] obb-surface space-y-1">
                                <div class="font-bold text-[10px]">Dateianhänge:</div>
                                @foreach ($fileAttachments as $att)
                                    <div class="text-[10px] flex items-center gap-2">
                                        <a href="{{ route('attachments.download', $att) }}" class="font-bold">{{ $att->original_name }}</a>
                                        <span class="opacity-75">({{ $att->humanSize() }} &bull; {{ $att->downloads_count }} Downloads)</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Edit Note --}}
                        @if ($post->edited_at)
                            <div class="mt-2 text-[10px] italic opacity-75">
                                Dieser Beitrag wurde am {{ $post->edited_at->format('d.m.Y H:i') }}
                                @if ($post->editedBy) von <strong>{{ $post->editedBy->name }}</strong> @endif
                                editiert.@if ($post->edit_reason) Grund: {{ $post->edit_reason }}@endif
                            </div>
                        @endif

                        {{-- Bedankomat List --}}
                        @if ($obbFeatures['thanks'] && $post->thanks->isNotEmpty())
                            <div class="mt-2 px-2 py-1 border border-[var(--obb-border-inner)] obb-surface text-[10px]">
                                <strong>Folgende {{ $post->thanks->count() }} Benutzer bedanken sich für diesen Beitrag:</strong>
                                @foreach ($post->thanks as $th)
                                    <a href="{{ route('members.show', $th->user) }}" class="font-bold">{{ $th->user->name }}</a>@if (!$loop->last), @endif
                                @endforeach
                            </div>
                        @endif

                        {{-- Signature --}}
                        @if ($post->show_signature && $post->user->signature)
                            <div class="mt-4 pt-2 border-t border-[var(--obb-border-inner)] text-[10px] opacity-90">
                                {!! \App\Support\BbCode::render($post->user->signature) !!}
                            </div>
                        @endif
                    </td>
                </tr>

                {{-- Classic Post Footer Row --}}
                <tr id="post-footer-{{ $post->id }}" class="{{ $rowClass }} obb-post-footer {{ $isIgnored ? 'hidden' : '' }}">
                    <td class="px-2 py-1 text-[10px] opacity-85">
                        {{ $post->created_at->format('d.m.Y H:i') }}
                    </td>
                    <td class="px-2 py-1">
                        <div class="flex flex-wrap items-center justify-between gap-1">
                            <div class="flex flex-wrap items-center gap-1">
                                <a href="{{ route('members.show', $post->user) }}" class="obb-btn">Profil</a>
                                @auth
                                    @if ($obbFeatures['pm'])
                                        <a href="{{ route('pm.create', ['to' => $post->user->name]) }}" class="obb-btn">PN</a>
                                    @endif
                                @endauth
                                @if ($post->user->homepage)
                                    <a href="{{ $post->user->homepage }}" target="_blank" rel="noopener noreferrer" class="obb-btn">WWW</a>
                                @endif
                                <a href="{{ route('search.index', ['author' => $post->user->name]) }}" class="obb-btn">suchen</a>
                                @auth
                                    @if ($post->user_id !== auth()->id())
                                        <form method="POST" action="{{ route('ucp.relations.store') }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="username" value="{{ $post->user->name }}">
                                            <input type="hidden" name="type" value="buddy">
                                            <button type="submit" class="obb-btn">Buddy</button>
                                        </form>
                                    @endif
                                @endauth
                            </div>

                            <div class="flex items-center gap-1">
                                @if ($obbFeatures['thanks'])
                                    @auth
                                        @if ($post->user_id !== auth()->id())
                                            <form method="POST" action="{{ route('forum.post.thanks', $post) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="obb-btn">
                                                    👍 {{ $userThanked ? 'Danke entfernen' : 'Bedanken' }}
                                                    @if ($post->thanks->isNotEmpty())
                                                        ({{ $post->thanks->count() }})
                                                    @endif
                                                </button>
                                            </form>
                                        @elseif ($post->thanks->isNotEmpty())
                                            <span class="text-[10px] opacity-75">👍 {{ $post->thanks->count() }}× bedankt</span>
                                        @endif
                                    @endauth
                                @endif

                                <button
                                    type="button"
                                    onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                                    class="obb-btn"
                                    title="Nach oben"
                                    aria-label="Nach oben"
                                >↑</button>
                            </div>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="pt-1">
        {{ $posts->links('partials.origin-pagination') }}
    </div>

    {{-- Quick Reply --}}
    @if ((!$thread->is_closed && !$thread->board->is_closed) || auth()->user()?->canModerate())
        <div id="quick-reply" class="pt-2">
            @auth
                @if (auth()->user()->canPermission('can_reply'))
                    <form method="POST" action="{{ route('forum.post.store', $thread) }}" enctype="multipart/form-data">
                        @csrf
                        <table class="obb-table obb-form-table">
                            <thead>
                                <tr class="obb-tabletitle">
                                    <th colspan="2" class="px-2 py-1 text-left">Schnellantwort</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="obb-tablea">
                                    <td class="px-2 py-1.5 w-40 font-bold">Betreff (optional):</td>
                                    <td class="px-2 py-1.5">
                                        <input type="text" name="title" value="{{ old('title') }}" placeholder="RE: {{ $thread->title }}" class="obb-input w-full">
                                    </td>
                                </tr>
                                <tr class="obb-tableb">
                                    <td class="px-2 py-1.5 align-top font-bold">Nachricht:</td>
                                    <td class="px-2 py-1.5">
                                        @include('partials.bbcode-toolbar', ['textareaId' => 'reply-body'])
                                        <textarea id="reply-body" name="body" rows="6" required class="obb-input w-full">{{ old('body') }}</textarea>
                                    </td>
                                </tr>
                                @if ($thread->board->allow_attachments && auth()->user()->canPermission('can_upload_attachments'))
                                    <tr class="obb-tablea">
                                        <td class="px-2 py-1.5 font-bold">Dateianhänge (optional):</td>
                                        <td class="px-2 py-1.5">
                                            <input type="file" name="attachments[]" multiple class="obb-input">
                                            <div class="text-[10px] opacity-75 mt-0.5">Bilder werden automatisch im Beitrag als Vorschau angezeigt (oder via <code>[attach]ID[/attach]</code> beim Bearbeiten frei platzierbar).</div>
                                        </td>
                                    </tr>
                                @endif
                                <tr class="obb-tableb">
                                    <td colspan="2" class="px-2 py-1.5 text-center">
                                        <button type="submit" class="obb-btn">Antwort erstellen</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </form>
                @endif
            @else
                <div class="border border-[var(--obb-border-outer)] obb-tablea px-3 py-2 text-center">
                    <a href="{{ route('login') }}" class="font-bold">Melde dich an</a>, um auf dieses Thema zu antworten.
                </div>
            @endauth
        </div>
    @endif

    {{-- Classic AstraBB 1.0.0 Bottom Jump Bar, 1-10 Thread Rating & Bottom Breadcrumb --}}
    <div class="pt-2 space-y-2">
        {{-- Gehe zu + Bottom Action Buttons --}}
        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
            <div class="flex items-center gap-1">
                <label for="obb-jump-board" class="font-bold">Gehe zu:</label>
                <select id="obb-jump-board" class="obb-input">
                    @foreach ($jumpBoards as $cat)
                        @if ($cat->children->isNotEmpty())
                            <optgroup label="{{ $cat->title }}">
                                @foreach ($cat->children as $jb)
                                    <option value="{{ route('forum.board', $jb) }}" @selected($jb->id === $thread->board_id)>-- {{ $jb->title }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
                <button type="button" onclick="const s = document.getElementById('obb-jump-board'); if (s && s.value) window.location.href = s.value;" class="obb-btn">GO</button>
            </div>

            <div class="flex items-center gap-1">
                @auth
                    @if (!$thread->board->is_closed && $thread->board->userCan(auth()->user(), 'can_start_thread'))
                        <a href="{{ route('forum.thread.create', $thread->board) }}" class="obb-btn">Neues Thema</a>
                    @endif
                @endauth
                @if ($thread->is_closed || $thread->board->is_closed)
                    <span class="obb-btn opacity-75 cursor-default text-[#990000]">Geschlossen</span>
                @else
                    <a href="#quick-reply" class="obb-btn">Antworten</a>
                @endif
            </div>
        </div>

        {{-- Classic 1-10 "Thema bewerten" Box --}}
        @if ($obbFeatures['thread_ratings'])
            @php
                $ratingShades = [
                    1 => '#fff9db',
                    2 => '#fff3bf',
                    3 => '#ffec99',
                    4 => '#ffe066',
                    5 => '#ffd43b',
                    6 => '#fcc419',
                    7 => '#fab005',
                    8 => '#f59f00',
                    9 => '#f08c00',
                    10 => '#e67700',
                ];
            @endphp
            <div class="border border-[var(--obb-border-inner)] obb-surface px-3 py-2.5">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <div class="text-right leading-tight">
                        <div class="font-bold text-[12px]">Thema bewerten:</div>
                        <div class="text-[10px] opacity-80">nicht lesenswert 👎</div>
                    </div>

                    @auth
                        <form method="POST" action="{{ route('forum.thread.rate', $thread) }}" class="inline-flex border border-[#999999]">
                            @csrf
                            @for ($r = 1; $r <= 10; $r++)
                                <label
                                    class="flex flex-col items-center justify-center px-1.5 py-1 cursor-pointer select-none text-black"
                                    style="background-color: {{ $ratingShades[$r] }};"
                                    title="Bewertung: {{ $r }} von 10"
                                >
                                    <input
                                        type="radio"
                                        name="rating"
                                        value="{{ $r }}"
                                        onchange="this.form.submit()"
                                        @checked((int) $userRating === $r)
                                        class="cursor-pointer"
                                    >
                                    <span class="text-[10px] font-bold leading-tight mt-0.5">{{ $r }}</span>
                                </label>
                            @endfor
                        </form>
                    @else
                        <div class="inline-flex border border-[#999999] opacity-75">
                            @for ($r = 1; $r <= 10; $r++)
                                <div class="flex flex-col items-center justify-center px-1.5 py-1 text-black" style="background-color: {{ $ratingShades[$r] }};">
                                    <input type="radio" disabled>
                                    <span class="text-[10px] font-bold leading-tight mt-0.5">{{ $r }}</span>
                                </div>
                            @endfor
                        </div>
                    @endauth

                    <div class="text-left leading-tight self-end pb-0.5">
                        <div class="text-[10px] opacity-80">👍 lesenswert</div>
                    </div>
                </div>

                @if ($thread->rating_count > 0)
                    <div class="text-center text-[10px] opacity-80 mt-1.5">
                        Aktuelle Bewertung: <strong>{{ number_format((float) $thread->rating_avg, 2, ',', '.') }} / 10</strong>
                        ({{ $thread->rating_count }} {{ $thread->rating_count === 1 ? 'Stimme' : 'Stimmen' }})
                    </div>
                @endif
            </div>
        @endif

        {{-- Bottom Breadcrumb --}}
        <div class="border border-[var(--obb-border-inner)] obb-tablea px-2 py-1 text-[11px]">
            <a href="{{ route('forum.index') }}" class="font-bold">{{ $obbSettings['board_title'] ?? 'AstraBB' }}</a>
            @if ($thread->board->parent)
                &raquo;
                @if ($thread->board->parent->is_category)
                    <span>{{ $thread->board->parent->title }}</span>
                @else
                    <a href="{{ route('forum.board', $thread->board->parent) }}">{{ $thread->board->parent->title }}</a>
                @endif
            @endif
            &raquo; <a href="{{ route('forum.board', $thread->board) }}" class="font-bold">{{ $thread->board->title }}</a>
            &raquo; <span>{{ $thread->title }}</span>
        </div>
    </div>
@endsection
