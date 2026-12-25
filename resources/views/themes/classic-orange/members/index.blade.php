@extends('layouts.astra')

@section('title', 'Mitglieder – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    {{-- Classic Search + A-Z Filter Table --}}
    <table class="obb-table">
        <thead>
            <tr class="obb-tabletitle">
                <th class="px-2 py-1 text-left">
                    Mitgliederverzeichnis ({{ number_format($members->total(), 0, ',', '.') }}@if ($letter !== '') mit „{{ $letter }}“@endif)
                </th>
            </tr>
        </thead>
        <tbody>
            <tr class="obb-tableb">
                <td class="p-2 space-y-2">
                    <form method="GET" action="{{ route('members.index') }}" class="flex flex-wrap items-center justify-between gap-2">
                        @if ($letter !== '')
                            <input type="hidden" name="letter" value="{{ $letter }}">
                        @endif
                        <div class="flex flex-wrap items-center gap-1.5">
                            <label for="classic-member-q" class="font-bold">Suche:</label>
                            <input id="classic-member-q" type="search" name="q" value="{{ $search }}" placeholder="Benutzername..." class="obb-input w-48">
                            <select name="sort" onchange="this.form.submit()" aria-label="Sortierung" class="obb-input">
                                <option value="posts" @selected($sort === 'posts')>Meiste Beiträge</option>
                                <option value="name" @selected($sort === 'name')>Name (A–Z)</option>
                                <option value="joined" @selected($sort === 'joined')>Neueste zuerst</option>
                                <option value="activity" @selected($sort === 'activity')>Zuletzt aktiv</option>
                            </select>
                            <button type="submit" class="obb-btn">Suchen</button>
                        </div>
                    </form>

                    <div class="flex flex-wrap items-center gap-1 pt-1 border-t border-[var(--obb-border-inner)]">
                        <a href="{{ route('members.index', array_filter(['sort' => $sort !== 'posts' ? $sort : null, 'q' => $search !== '' ? $search : null])) }}" class="obb-btn" @if ($letter === '') style="background: linear-gradient(to bottom, #fde2bc, #f3b16c);" @endif>Alle</a>
                        @foreach (range('A', 'Z') as $ch)
                            <a href="{{ route('members.index', array_filter(['letter' => $ch, 'sort' => $sort !== 'posts' ? $sort : null, 'q' => $search !== '' ? $search : null])) }}" class="obb-btn !px-1.5" @if ($letter === $ch) style="background: linear-gradient(to bottom, #fde2bc, #f3b16c);" @endif>{{ $ch }}</a>
                        @endforeach
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- Classic 2005 Members Directory Table --}}
    <table class="obb-table">
        <thead>
            <tr class="obb-tabletitle">
                <th class="px-2 py-1 text-left">Benutzername</th>
                <th class="w-40 px-2 py-1 text-left">Gruppe / Rang</th>
                <th class="w-24 px-2 py-1 text-center">Beiträge</th>
                <th class="w-28 px-2 py-1 text-center">Dabei seit</th>
                <th class="w-28 px-2 py-1 text-center">Status</th>
                <th class="w-28 px-2 py-1 text-center">Kontakt</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($members as $m)
                @php
                    $mRank = $m->resolvedRank();
                    $isOnline = $obbFeatures['online_list'] && $m->isOnline();
                @endphp
                <tr class="{{ $loop->even ? 'obb-tableb' : 'obb-tablea' }}">
                    <td class="px-2 py-1.5">
                        <a href="{{ route('members.show', $m) }}" class="font-bold" style="color: {{ $m->group?->badge_color ?? 'inherit' }}">
                            {{ $m->name }}
                        </a>
                        @if ($m->location)
                            <span class="text-[10px] opacity-75 ml-1">({{ $m->location }})</span>
                        @endif
                    </td>
                    <td class="px-2 py-1.5 text-[10px]">
                        {{ $m->group?->resolvedSingularTitle() ?? $mRank['title'] }}
                    </td>
                    <td class="px-2 py-1.5 text-center font-bold">
                        {{ number_format($m->posts_count, 0, ',', '.') }}
                    </td>
                    <td class="px-2 py-1.5 text-center text-[10px]">
                        {{ $m->created_at->format('d.m.Y') }}
                    </td>
                    <td class="px-2 py-1.5 text-center text-[10px]">
                        @if ($isOnline)
                            <strong class="text-[#007700]">Online</strong>
                        @else
                            <span class="opacity-65">Offline</span>
                        @endif
                    </td>
                    <td class="px-2 py-1.5 text-center">
                        <a href="{{ route('members.show', $m) }}" class="obb-btn">Profil</a>
                        @auth
                            @if ($obbFeatures['pm'])
                                <a href="{{ route('pm.create', ['to' => $m->name]) }}" class="obb-btn">PN</a>
                            @endif
                        @endauth
                    </td>
                </tr>
            @empty
                <tr class="obb-tablea">
                    <td colspan="6" class="px-3 py-4 text-center opacity-75">Keine Mitglieder gefunden.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div>{{ $members->links('partials.origin-pagination') }}</div>
@endsection
