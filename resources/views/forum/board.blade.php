@extends('layouts.astra')

@section('title', $board->title.' – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    {{-- Breadcrumb & Action Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-[11px]">
        <div>
            <a href="{{ route('forum.index') }}" class="font-bold">{{ $obbSettings['board_title'] ?? 'AstraBB' }}</a>
            @if ($board->parent)
                &raquo;
                @if ($board->parent->is_category)
                    <span>{{ $board->parent->title }}</span>
                @else
                    <a href="{{ route('forum.board', $board->parent) }}">{{ $board->parent->title }}</a>
                @endif
            @endif
            &raquo; <strong>{{ $board->title }}</strong>
        </div>

        @if (!$board->is_closed && !$board->is_category)
            <div>
                @auth
                    @if ($board->userCan(auth()->user(), 'can_start_thread'))
                        <a href="{{ route('forum.thread.create', $board) }}" class="obb-btn">neues Thema</a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="obb-btn">Anmelden für neues Thema</a>
                @endauth
            </div>
        @endif
    </div>

    {{-- Sub-boards --}}
    @if ($board->children->isNotEmpty())
        <table class="obb-table">
            <thead>
                <tr class="obb-tabletitle">
                    <th class="w-10 py-1">&nbsp;</th>
                    <th class="px-2 py-1 text-left">Unterforen</th>
                    <th class="hidden md:table-cell w-20 px-2 py-1 text-center">Beiträge</th>
                    <th class="hidden md:table-cell w-20 px-2 py-1 text-center">Themen</th>
                    <th class="hidden md:table-cell w-64 px-2 py-1 text-left">Letzter Beitrag</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($board->children as $index => $sub)
                    <tr class="{{ $index % 2 === 0 ? 'obb-tablea' : 'obb-tableb' }}">
                        <td class="py-1.5 text-center">
                            @include('partials.board-icon', ['board' => $sub, 'isUnread' => false])
                        </td>
                        <td class="px-2 py-1.5">
                            <a href="{{ route('forum.board', $sub) }}" class="font-bold">{{ $sub->title }}</a>
                            @if ($sub->description)
                                <div class="text-[10px] opacity-85">{{ $sub->description }}</div>
                            @endif
                        </td>
                        <td class="hidden md:table-cell px-2 py-1.5 text-center">{{ $sub->posts_count }}</td>
                        <td class="hidden md:table-cell px-2 py-1.5 text-center">{{ $sub->threads_count }}</td>
                        <td class="hidden md:table-cell px-2 py-1.5 text-[10px]">
                            @if ($sub->lastPost && $sub->lastPost->thread)
                                <a href="{{ route('forum.thread', $sub->lastPost->thread) }}">{{ $sub->lastPost->thread->title }}</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Classic AstraBB 1.0.0 Thread List (Announcements/Important separated from regular Threads) --}}
    @php
        $isMod = auth()->user()?->canModerate();
        $colCount = 6
            + ($isMod ? 1 : 0)
            + ($obbFeatures['thread_ratings'] ? 1 : 0);
    @endphp

    {{-- Top Pagination --}}
    {{ $threads->links('partials.origin-pagination') }}

    @if ($isMod)
        <form method="POST" action="{{ route('mod.board.bulk', $board) }}">
            @csrf
    @endif
    <table class="obb-table">
        <thead>
            <tr class="obb-tabletitle">
                @if ($isMod)
                    <th class="w-7 py-1 text-center">
                        <input type="checkbox" onclick="document.querySelectorAll('.bulk-thread-cb').forEach(cb => cb.checked = this.checked)">
                    </th>
                @endif
                <th class="w-8 py-1">&nbsp;</th>
                <th class="px-2 py-1 text-left">
                    Thema
                    @if ($board->is_closed)
                        <span class="ml-1 font-normal text-[10px]">(Geschlossen)</span>
                    @endif
                </th>
                <th class="hidden md:table-cell w-20 px-2 py-1 text-center">Antworten</th>
                <th class="hidden md:table-cell w-32 px-2 py-1 text-center">Autor</th>
                <th class="hidden md:table-cell w-16 px-2 py-1 text-center">Hits</th>
                @if ($obbFeatures['thread_ratings'])
                    <th class="hidden md:table-cell w-24 px-2 py-1 text-center">Bewertung</th>
                @endif
                <th class="hidden md:table-cell w-48 px-2 py-1 text-right">Letzter Beitrag</th>
            </tr>
        </thead>
        <tbody>
            {{-- Section 1: Announcements & Important Threads --}}
            @if ($pinnedThreads->isNotEmpty())
                <tr class="obb-tablecat">
                    <td colspan="{{ $colCount }}" class="px-2 py-1 font-bold">
                        Ankündigungen &amp; wichtige Themen
                    </td>
                </tr>
                @foreach ($pinnedThreads as $index => $thread)
                    @include('partials.thread-row', ['thread' => $thread, 'index' => $index])
                @endforeach
            @endif

            {{-- Section 2: Regular Threads --}}
            <tr class="obb-tablecat">
                <td colspan="{{ $colCount }}" class="px-2 py-1 font-bold">
                    Themen
                </td>
            </tr>
            @forelse ($threads as $index => $thread)
                @include('partials.thread-row', ['thread' => $thread, 'index' => $index])
            @empty
                <tr class="obb-tablea">
                    <td colspan="{{ $colCount }}" class="px-2 py-4 text-center opacity-75">
                        @if ($pinnedThreads->isEmpty())
                            In diesem Forum gibt es noch keine Themen.
                        @else
                            Keine weiteren normalen Themen vorhanden.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($isMod && ($pinnedThreads->isNotEmpty() || $threads->isNotEmpty()))
        <div class="mt-2 p-1.5 border border-[var(--obb-border-outer)] obb-tablea flex flex-wrap items-center gap-2 text-[10px]">
            <strong>Markierte Themen:</strong>
            <select name="action" class="obb-input text-[10px]">
                <option value="close">Schließen</option>
                <option value="open">Öffnen</option>
                <option value="pin">Als Wichtig anpinnen</option>
                <option value="unpin">Entpinnen</option>
                <option value="move">Verschieben nach…</option>
                <option value="delete">Löschen</option>
            </select>
            @if ($allBoards->count() > 1)
                <select name="target_board_id" class="obb-input text-[10px]">
                    @foreach ($allBoards as $tb)
                        <option value="{{ $tb->id }}">{{ $tb->title }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="obb-btn" onclick="return confirm('Massen-Aktion wirklich ausführen?')">Ausführen</button>
        </div>
        </form>
    @elseif ($isMod)
        </form>
    @endif

    <div class="pt-1">
        {{ $threads->links('partials.origin-pagination') }}
    </div>
@endsection
