@extends('layouts.astra')

@section('title', 'Foren-Übersicht – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    {{-- Classic Shoutbox --}}
    @if ($shoutboxEnabled)
        <table class="obb-table">
            <thead>
                <tr class="obb-tabletitle">
                    <th class="px-2 py-1 text-left">
                        <div class="flex items-center justify-between">
                            <span>Shoutbox</span>
                            <button type="button" onclick="document.getElementById('obb-shoutbox-body').classList.toggle('hidden')" class="bg-transparent border-0 cursor-pointer font-mono text-[10px]">[-/+]</button>
                        </div>
                    </th>
                </tr>
            </thead>
            <tbody id="obb-shoutbox-body">
                <tr class="obb-tablea">
                    <td class="p-2">
                        <div id="obb-shoutbox-messages" class="max-h-36 overflow-y-auto space-y-1 pr-1 mb-2">
                            @forelse ($shoutboxMessages as $msg)
                                <div class="text-[11px] flex items-baseline justify-between gap-2 border-b border-[var(--obb-border-inner)]/50 pb-0.5">
                                    <div class="min-w-0 break-words">
                                        <span class="text-[10px] opacity-70">[{{ $msg->created_at->format('H:i') }}]</span>
                                        <a href="{{ route('members.show', $msg->user) }}" class="font-bold" style="color: {{ $msg->user->group?->badge_color ?? 'inherit' }}">{{ $msg->user->name }}</a>:
                                        {!! \App\Support\BbCode::render($msg->body) !!}
                                    </div>
                                    @auth
                                        @if ($msg->user_id === auth()->id() || auth()->user()->canModerate())
                                            <form method="POST" action="{{ route('shoutbox.destroy', $msg) }}" class="inline shrink-0">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-[9px] text-[#990000] bg-transparent border-0 cursor-pointer p-0" title="Löschen">[x]</button>
                                            </form>
                                        @endif
                                    @endauth
                                </div>
                            @empty
                                <div class="text-[10px] opacity-70">Noch keine Shoutbox-Einträge.</div>
                            @endforelse
                        </div>
                        <script>
                            (function () {
                                const box = document.getElementById('obb-shoutbox-messages');
                                if (box) {
                                    box.scrollTop = box.scrollHeight;
                                    window.addEventListener('load', function () {
                                        box.scrollTop = box.scrollHeight;
                                    });
                                }
                            })();
                        </script>
                        @auth
                            <form method="POST" action="{{ route('shoutbox.store') }}" class="flex items-center gap-1">
                                @csrf
                                <input type="text" name="body" required maxlength="400" placeholder="Nachricht in die Shoutbox schreiben..." class="obb-input flex-1">
                                <button type="submit" class="obb-btn">Senden</button>
                            </form>
                        @else
                            <div class="text-[10px] opacity-75"><a href="{{ route('login') }}">Anmelden</a>, um in der Shoutbox zu schreiben.</div>
                        @endauth
                    </td>
                </tr>
            </tbody>
        </table>
    @endif

    <table class="obb-table">
        <thead>
            <tr class="obb-tabletitle">
                <th class="w-12 py-1 text-center">&nbsp;</th>
                <th class="px-2.5 py-1 text-left">Foren</th>
                <th class="hidden md:table-cell w-20 px-2 py-1 text-center">Beiträge</th>
                <th class="hidden md:table-cell w-20 px-2 py-1 text-center">Themen</th>
                <th class="hidden md:table-cell w-72 px-2.5 py-1 text-center">Letzter Beitrag</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($categories as $category)
                <tr class="obb-tablecat">
                    <td colspan="5" class="px-2 py-1">
                        <button
                            type="button"
                            onclick="document.querySelectorAll('.cat-{{ $category->id }}').forEach(el => el.classList.toggle('hidden')); this.textContent = this.textContent.trim() === '-' ? '+' : '-';"
                            class="obb-cat-toggle"
                            title="Kategorie ein-/ausklappen"
                        >-</button>
                        <span>{{ $category->title }}</span>
                        @if ($category->description)
                            <div class="text-[10px] font-normal opacity-90 pl-5">{{ $category->description }}</div>
                        @endif
                    </td>
                </tr>

                @foreach ($category->children as $index => $board)
                    @php
                        $isUnread = isset($unreadBoardIds[$board->id]);
                    @endphp
                    <tr class="cat-{{ $category->id }}">
                        <td class="obb-tableb py-2.5 text-center align-middle">
                            @include('partials.board-icon', ['board' => $board, 'isUnread' => $isUnread])
                        </td>
                        <td class="obb-tablea px-2.5 py-2 align-middle">
                            <div class="font-bold text-[13px] leading-snug">
                                @if ($board->external_url)
                                    <a href="{{ $board->external_url }}" target="_blank" rel="noopener noreferrer">{{ $board->title }}</a>
                                @else
                                    <a href="{{ route('forum.board', $board) }}">{{ $board->title }}</a>
                                @endif
                            </div>
                            @if ($board->description)
                                <div class="text-[11px] opacity-90 mt-0.5">{{ $board->description }}</div>
                            @endif
                            @if ($board->children->isNotEmpty())
                                <div class="text-[10px] mt-1">
                                    <strong>Inklusive:</strong>
                                    @foreach ($board->children as $sub)
                                        <a href="{{ route('forum.board', $sub) }}">{{ $sub->title }}</a>@if (!$loop->last), @endif
                                    @endforeach
                                </div>
                            @endif
                            {{-- Compact Mobile Stats & Last Post --}}
                            <div class="md:hidden mt-1.5 pt-1 border-t border-[var(--obb-border-inner)] text-[10px] opacity-85 space-y-0.5">
                                <div>{{ trans_choice('astrabb.threads', (int) $board->threads_count, ['formatted' => number_format($board->threads_count, 0, ',', '.')]) }} &bull; {{ trans_choice('astrabb.posts', (int) $board->posts_count, ['formatted' => number_format($board->posts_count, 0, ',', '.')]) }}</div>
                                @if ($board->lastPost && $board->lastPost->thread)
                                    <div class="truncate">
                                        Letzter: <a href="{{ $board->lastPost->permalinkUrl() }}" class="font-bold">{{ $board->lastPost->thread->title }}</a>
                                        ({{ $board->lastPost->user->name }})
                                    </div>
                                @endif
                            </div>
                        </td>
                        <td class="hidden md:table-cell obb-tableb px-2 py-2 text-center align-middle">
                            {{ number_format($board->posts_count, 0, ',', '.') }}
                        </td>
                        <td class="hidden md:table-cell obb-tableb px-2 py-2 text-center align-middle">
                            {{ number_format($board->threads_count, 0, ',', '.') }}
                        </td>
                        <td class="hidden md:table-cell obb-tablea px-2.5 py-2 align-middle text-[11px]">
                            @if ($board->lastPost && $board->lastPost->thread)
                                <div class="flex items-start gap-1.5">
                                    <span class="inline-block text-[11px] leading-tight mt-0.5 text-[#1d4ed8]" title="Zum letzten Beitrag">📄</span>
                                    <div class="min-w-0">
                                        <div class="truncate max-w-[235px] font-bold">
                                            <a href="{{ $board->lastPost->permalinkUrl() }}">
                                                {{ $board->lastPost->thread->title }}
                                            </a>
                                        </div>
                                        <div class="text-[10px] opacity-90">
                                            <a href="{{ route('members.show', $board->lastPost->user) }}" class="font-bold" style="color: {{ $board->lastPost->user->group?->badge_color ?? 'inherit' }}">{{ $board->lastPost->user->name }}</a>
                                            - {{ $board->lastPost->created_at->format('d.m.Y, H:i') }}
                                        </div>
                                    </div>
                                </div>
                            @else
                                <span class="opacity-60">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    {{-- Classic AstraBB 1.0.0 Information & Statistics Table --}}
    <table class="obb-table">
        <tbody>
            @if ($obbFeatures['online_list'])
                <tr class="obb-tabletitle">
                    <th colspan="2" class="px-2 py-1 text-left">
                        <a href="{{ route('online') }}">Zur Zeit sind {{ $onlineUsers->count() }} Benutzer online.</a>
                    </th>
                </tr>
                <tr class="obb-tablea">
                    <td rowspan="2" class="w-10 py-2 text-center align-middle">
                        @php $onlineIcon = ($activeStyle?->icon_pack_dir ?? 'images/icons/default').'/online.png'; @endphp
                        @if (file_exists(public_path($onlineIcon)))
                            <img src="{{ asset($onlineIcon) }}" alt="Online" class="inline-block w-6 h-6">
                        @else
                            <span class="text-[16px]" title="Wer ist online">🌐</span>
                        @endif
                    </td>
                    <td class="px-2 py-1 text-[10px]">
                        Zur Zeit {{ $onlineUsers->count() === 1 ? 'ist 1 Mitglied' : 'sind '.$onlineUsers->count().' Mitglieder' }} im Forum unterwegs.
                        <strong>Rekord:</strong> {{ number_format($stats['online_record_count'], 0, ',', '.') }} Benutzer am {{ $stats['online_record_at'] }}.
                    </td>
                </tr>
                <tr class="obb-tableb">
                    <td class="px-2 py-1 text-[11px]">
                        @if ($onlineUsers->isNotEmpty())
                            @foreach ($onlineUsers as $ou)
                                <a href="{{ route('members.show', $ou) }}" class="font-bold" style="color: {{ $ou->group?->badge_color ?? 'inherit' }}">{{ $ou->name }}</a>@if (!$loop->last), @endif
                            @endforeach
                        @else
                            <span class="opacity-70">Derzeit keine registrierten Benutzer online.</span>
                        @endif
                    </td>
                </tr>
            @endif

            @if ($obbFeatures['birthdays'] && $todayBirthdays->isNotEmpty())
                <tr class="obb-tabletitle">
                    <th colspan="2" class="px-2 py-1 text-left">Heutige Geburtstage</th>
                </tr>
                <tr class="obb-tablea">
                    <td class="w-10 py-1.5 text-center align-middle text-[15px]">🎂</td>
                    <td class="px-2 py-1.5 text-[11px]">
                        Wir gratulieren:
                        @foreach ($todayBirthdays as $bu)
                            <a href="{{ route('members.show', $bu) }}" class="font-bold">{{ $bu->name }}</a> ({{ $bu->birthday->age }})@if (!$loop->last), @endif
                        @endforeach
                    </td>
                </tr>
            @endif

            <tr class="obb-tabletitle">
                <th colspan="2" class="px-2 py-1 text-left">Statistik</th>
            </tr>
            <tr class="obb-tablea">
                <td class="w-10 py-2 text-center align-middle">
                    @php $statsIcon = ($activeStyle?->icon_pack_dir ?? 'images/icons/default').'/stats.png'; @endphp
                    @if (file_exists(public_path($statsIcon)))
                        <img src="{{ asset($statsIcon) }}" alt="Statistik" class="inline-block w-6 h-6">
                    @else
                        <span class="text-[16px]" title="Statistik">📈</span>
                    @endif
                </td>
                <td class="px-2 py-1.5 text-[11px] leading-snug">
                    <div>
                        Mitglieder: <strong>{{ number_format($stats['users'], 0, ',', '.') }}</strong> |
                        Themen: <strong>{{ number_format($stats['threads'], 0, ',', '.') }}</strong> |
                        Beiträge: <strong>{{ number_format($stats['posts'], 0, ',', '.') }}</strong>
                        (durchschnittlich {{ $stats['posts_per_day'] }} Beiträge/Tag)
                    </div>
                    @if ($stats['newest_user'])
                        <div>
                            Unser neuestes Mitglied heißt: <a href="{{ route('members.show', $stats['newest_user']) }}" class="font-bold">{{ $stats['newest_user']->name }}</a>.
                        </div>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    {{-- Classic AstraBB 1.0.0 Bordered Legend & Quick Links Box --}}
    @php $iconDir = $activeStyle?->icon_pack_dir ?? 'images/icons/default'; @endphp
    <div class="border border-[var(--obb-border-outer)] obb-surface px-3 py-2 flex flex-col md:flex-row md:items-center md:justify-between gap-2 text-[10px]">
        <div class="flex flex-wrap items-center gap-4">
            <span class="inline-flex items-center gap-1.5">
                @if (file_exists(public_path($iconDir.'/board_new.png')))
                    <img src="{{ asset($iconDir.'/board_new.png') }}" alt="neue Beiträge" class="w-5 h-5">
                @else
                    <span class="inline-flex items-center justify-center w-5 h-5 bg-gradient-to-b from-[#ffe0a8] to-[#e69d35] border border-[#555] text-[10px] font-bold text-black">W</span>
                @endif
                neue Beiträge
            </span>
            <span class="inline-flex items-center gap-1.5">
                @if (file_exists(public_path($iconDir.'/board_old.png')))
                    <img src="{{ asset($iconDir.'/board_old.png') }}" alt="keine neuen Beiträge" class="w-5 h-5">
                @else
                    <span class="inline-flex items-center justify-center w-5 h-5 bg-gradient-to-b from-[#efefef] to-[#cccccc] border border-[#555] text-[10px] font-bold text-[#444]">W</span>
                @endif
                keine neuen Beiträge
            </span>
            <span class="inline-flex items-center gap-1.5">
                @if (file_exists(public_path($iconDir.'/board_closed.png')))
                    <img src="{{ asset($iconDir.'/board_closed.png') }}" alt="Forum ist geschlossen" class="w-5 h-5">
                @else
                    <span class="inline-flex items-center justify-center w-5 h-5 bg-[#cccccc] border border-[#555] text-[10px] font-bold text-[#555]">X</span>
                @endif
                Forum ist geschlossen
            </span>
            <span class="inline-flex items-center gap-1.5">
                @if (file_exists(public_path($iconDir.'/board_link.png')))
                    <img src="{{ asset($iconDir.'/board_link.png') }}" alt="Forum ist ein externer Link" class="w-5 h-5">
                @else
                    <span class="inline-flex items-center justify-center w-5 h-5 bg-[#fff3cd] border border-[#555] text-[10px] font-bold text-black">&rarr;</span>
                @endif
                Forum ist ein externer Link
            </span>
        </div>

        <div class="flex flex-col md:items-end leading-relaxed">
            <a href="{{ route('search.new', ['hours' => 24]) }}">aktive Themen der letzten 24h</a>
            @if ($obbFeatures['polls'])
                <a href="{{ route('search.polls') }}">aktuelle Umfragen</a>
            @endif
            @auth
                <form method="POST" action="{{ route('forum.mark-all-read') }}" class="inline">
                    @csrf
                    <button type="submit" class="underline bg-transparent border-0 p-0 cursor-pointer text-[10px]">
                        alle Foren als gelesen markieren
                    </button>
                </form>
            @endauth
        </div>
    </div>
@endsection
