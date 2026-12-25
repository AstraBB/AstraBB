@extends('layouts.astra')

@section('title', ($heading ?? 'Neue Beiträge').' – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1">
            <a href="{{ route('search.new', ['hours' => 24]) }}" class="obb-btn" @if (($mode ?? '') === '24h') style="background: linear-gradient(to bottom, #fde2bc, #f3b16c);" @endif>Letzte 24h</a>
            <a href="{{ route('search.new', ['hours' => 168]) }}" class="obb-btn" @if (($mode ?? '') === '7d') style="background: linear-gradient(to bottom, #fde2bc, #f3b16c);" @endif>7 Tage</a>
            @if ($hasLastVisit ?? false)
                <a href="{{ route('search.new', ['mode' => 'since_visit']) }}" class="obb-btn" @if (($mode ?? '') === 'since_visit') style="background: linear-gradient(to bottom, #fde2bc, #f3b16c);" @endif>Seit letztem Besuch</a>
            @endif
        </div>
        @auth
            <form method="POST" action="{{ route('forum.mark-all-read') }}" class="inline">
                @csrf
                <button type="submit" class="obb-btn">Alle Foren als gelesen markieren</button>
            </form>
        @endauth
    </div>

    <table class="obb-table">
        <thead>
            <tr class="obb-tabletitle">
                <th class="px-2 py-1 text-left">{{ $heading ?? 'Neue Beiträge' }}</th>
                <th class="hidden md:table-cell w-40 px-2 py-1 text-left">Forum</th>
                <th class="hidden sm:table-cell w-20 px-2 py-1 text-center">Antworten</th>
                <th class="hidden sm:table-cell w-20 px-2 py-1 text-center">Aufrufe</th>
                <th class="w-48 px-2 py-1 text-left">Letzter Beitrag</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($threads as $thread)
                @php
                    $isUnread = isset(($unreadThreadIds ?? [])[$thread->id]);
                    $threadUrl = $isUnread && auth()->check() ? route('forum.thread.unread', $thread) : route('forum.thread', $thread);
                @endphp
                <tr class="{{ $loop->even ? 'obb-tableb' : 'obb-tablea' }}">
                    <td class="px-2 py-1.5">
                        @if ($isUnread)
                            <strong class="text-[#990000] mr-1">[NEU]</strong>
                        @endif
                        @if ($thread->is_announcement)
                            <strong class="text-[#9a4a00] mr-1">[Ankündigung]</strong>
                        @elseif ($thread->is_pinned)
                            <strong class="mr-1">[Wichtig]</strong>
                        @endif
                        @if ($obbFeatures['thread_prefixes'] && $thread->prefix)
                            <span class="obb-prefix-badge mr-1">{{ $thread->prefix }}</span>
                        @endif
                        <a href="{{ $threadUrl }}" class="{{ $isUnread ? 'font-bold' : '' }}">{{ $thread->title }}</a>
                        <div class="text-[10px] opacity-75">
                            von <a href="{{ route('members.show', $thread->user) }}">{{ $thread->user->name }}</a>
                            &middot; {!! \App\Support\HumanDate::html($thread->created_at) !!}
                        </div>
                    </td>
                    <td class="hidden md:table-cell px-2 py-1.5 text-[10px]">
                        @if ($thread->board)
                            <a href="{{ route('forum.board', $thread->board) }}">{{ $thread->board->title }}</a>
                        @endif
                    </td>
                    <td class="hidden sm:table-cell px-2 py-1.5 text-center font-bold">{{ number_format($thread->replies_count, 0, ',', '.') }}</td>
                    <td class="hidden sm:table-cell px-2 py-1.5 text-center">{{ number_format($thread->views_count, 0, ',', '.') }}</td>
                    <td class="px-2 py-1.5 text-[10px]">
                        @if ($thread->lastPost)
                            <div>{!! \App\Support\HumanDate::html($thread->lastPost->created_at) !!}</div>
                            <div>
                                von <a href="{{ route('members.show', $thread->lastPost->user) }}" class="font-bold">{{ $thread->lastPost->user->name }}</a>
                                <a href="{{ $thread->lastPost->permalinkUrl() }}" title="Zum letzten Beitrag">&raquo;</a>
                            </div>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr class="obb-tablea">
                    <td colspan="5" class="px-3 py-4 text-center opacity-75">Keine neuen Beiträge in diesem Zeitraum gefunden.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($threads->hasPages())
        <div>{{ $threads->links('partials.origin-pagination') }}</div>
    @endif
@endsection
