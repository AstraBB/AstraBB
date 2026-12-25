@extends('layouts.astra')

@section('title', 'PN-Box – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1">
            <a href="{{ route('pm.index', ['folder' => 'inbox']) }}" class="obb-btn" @if ($folder === 'inbox') style="background: linear-gradient(to bottom, #fde2bc, #f3b16c);" @endif>
                Posteingang ({{ $inboxCount }})
            </a>
            <a href="{{ route('pm.index', ['folder' => 'sent']) }}" class="obb-btn" @if ($folder === 'sent') style="background: linear-gradient(to bottom, #fde2bc, #f3b16c);" @endif>
                Postausgang ({{ $sentCount }})
            </a>
        </div>
        <a href="{{ route('pm.create') }}" class="obb-btn" style="background: linear-gradient(to bottom, #fde2bc, #f3b16c);">Neue PN schreiben</a>
    </div>

    <table class="obb-table">
        <thead>
            <tr class="obb-tabletitle">
                <th class="w-12 px-2 py-1 text-center">Status</th>
                <th class="px-2 py-1 text-left">Betreff</th>
                <th class="w-40 px-2 py-1 text-left">{{ $folder === 'sent' ? 'Empfänger' : 'Absender' }}</th>
                <th class="w-36 px-2 py-1 text-center">Datum</th>
                <th class="w-28 px-2 py-1 text-center">Aktion</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($messages as $pm)
                @php
                    $peer = $folder === 'sent' ? $pm->recipient : $pm->sender;
                    $isUnread = $folder === 'inbox' && ! $pm->is_read;
                @endphp
                <tr class="{{ $loop->even ? 'obb-tableb' : 'obb-tablea' }}">
                    <td class="px-2 py-1.5 text-center font-bold">
                        @if ($isUnread)
                            <span class="text-[#990000]">NEU</span>
                        @else
                            <span class="opacity-50">—</span>
                        @endif
                    </td>
                    <td class="px-2 py-1.5">
                        <a href="{{ route('pm.show', $pm) }}" class="{{ $isUnread ? 'font-bold' : '' }}">
                            {{ $pm->subject }}
                        </a>
                    </td>
                    <td class="px-2 py-1.5">
                        @if ($folder === 'inbox' && $pm->is_system)
                            <strong class="text-[#9a4a00]">Systemnachricht</strong>
                        @elseif ($peer)
                            <a href="{{ route('members.show', $peer) }}" class="font-bold" style="color: {{ $peer->group?->badge_color ?? 'inherit' }}">{{ $peer->name }}</a>
                        @else
                            System
                        @endif
                    </td>
                    <td class="px-2 py-1.5 text-center text-[10px]">
                        {!! \App\Support\HumanDate::html($pm->created_at) !!}
                    </td>
                    <td class="px-2 py-1.5 text-center">
                        <form method="POST" action="{{ route('pm.destroy', $pm) }}" class="inline" onsubmit="return confirm('Nachricht wirklich löschen?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="obb-btn-danger">Löschen</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr class="obb-tablea">
                    <td colspan="5" class="px-3 py-4 text-center opacity-75">Keine Nachrichten in diesem Ordner vorhanden.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($messages->hasPages())
        <div>{{ $messages->links('partials.origin-pagination') }}</div>
    @endif
@endsection
