@extends('layouts.astra')

@section('title', 'Forenteam – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    <table class="obb-table">
        <thead>
            <tr class="obb-tabletitle">
                <th class="px-2 py-1 text-left">Benutzername</th>
                <th class="w-40 px-2 py-1 text-left">Position</th>
                <th class="w-24 px-2 py-1 text-center">Beiträge</th>
                <th class="w-36 px-2 py-1 text-center">Status</th>
                <th class="w-32 px-2 py-1 text-center">Kontakt</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($teamGroups as $group)
                <tr class="obb-tablecat">
                    <td colspan="5" class="px-2 py-1">
                        {{ $group->title }} ({{ $group->users->count() }})
                    </td>
                </tr>
                @forelse ($group->users as $member)
                    @php $isOnline = $obbFeatures['online_list'] && $member->isOnline(); @endphp
                    <tr class="{{ $loop->even ? 'obb-tableb' : 'obb-tablea' }}">
                        <td class="px-2 py-1.5">
                            <a href="{{ route('members.show', $member) }}" class="font-bold" style="color: {{ $group->badge_color ?? 'inherit' }}">
                                {{ $member->name }}
                            </a>
                            @if ($member->location)
                                <span class="text-[10px] opacity-75 ml-1">({{ $member->location }})</span>
                            @endif
                        </td>
                        <td class="px-2 py-1.5">{{ $group->resolvedSingularTitle() }}</td>
                        <td class="px-2 py-1.5 text-center">{{ number_format($member->posts_count, 0, ',', '.') }}</td>
                        <td class="px-2 py-1.5 text-center text-[10px]">
                            @if ($isOnline)
                                <strong class="text-[#007700]">Online</strong>
                            @elseif ($member->last_activity_at)
                                {!! \App\Support\HumanDate::html($member->last_activity_at) !!}
                            @else
                                Offline
                            @endif
                        </td>
                        <td class="px-2 py-1.5 text-center">
                            <a href="{{ route('members.show', $member) }}" class="obb-btn">Profil</a>
                            @auth
                                @if ($obbFeatures['pm'])
                                    <a href="{{ route('pm.create', ['to' => $member->name]) }}" class="obb-btn">PN</a>
                                @endif
                            @endauth
                        </td>
                    </tr>
                @empty
                    <tr class="obb-tablea">
                        <td colspan="5" class="px-2 py-2 text-center opacity-75">Keine Benutzer in dieser Gruppe.</td>
                    </tr>
                @endforelse
            @endforeach
        </tbody>
    </table>
@endsection
