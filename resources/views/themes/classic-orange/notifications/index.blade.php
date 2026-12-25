@extends('layouts.astra')

@section('title', 'Benachrichtigungen – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    <table class="obb-table">
        <thead>
            <tr class="obb-tabletitle">
                <th colspan="3" class="px-2 py-1 text-left">
                    <div class="flex items-center justify-between gap-2">
                        <span>Benachrichtigungen</span>
                        @if ($unreadNotificationsCount > 0)
                            <form method="POST" action="{{ route('notifications.read-all') }}" class="inline font-normal">
                                @csrf
                                <button type="submit" class="obb-btn">Alle als gelesen markieren</button>
                            </form>
                        @endif
                    </div>
                </th>
            </tr>
            <tr class="obb-tablecat">
                <th class="w-16 px-2 py-0.5 text-center">Status</th>
                <th class="px-2 py-0.5 text-left">Hinweis</th>
                <th class="w-36 px-2 py-0.5 text-center">Zeitpunkt</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($notifications as $n)
                @php $isUnread = $n->read_at === null; @endphp
                <tr class="{{ $loop->even ? 'obb-tableb' : 'obb-tablea' }}">
                    <td class="px-2 py-1.5 text-center font-bold">
                        @if ($isUnread)
                            <span class="text-[#990000]">NEU</span>
                        @else
                            <span class="opacity-50">—</span>
                        @endif
                    </td>
                    <td class="px-2 py-1.5">
                        <a href="{{ route('notifications.visit', $n) }}" class="{{ $isUnread ? 'font-bold' : '' }}">
                            {{ $n->title }}
                        </a>
                        @if ($n->message)
                            <div class="text-[10px] opacity-80 mt-0.5">{{ $n->message }}</div>
                        @endif
                    </td>
                    <td class="px-2 py-1.5 text-center text-[10px]">
                        {{ $n->created_at->diffForHumans() }}
                    </td>
                </tr>
            @empty
                <tr class="obb-tablea">
                    <td colspan="3" class="px-3 py-4 text-center opacity-75">Noch keine Benachrichtigungen vorhanden.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($notifications->hasPages())
        <div>{{ $notifications->links('partials.origin-pagination') }}</div>
    @endif
@endsection
