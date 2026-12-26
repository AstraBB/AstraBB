@extends('layouts.astra')

@section('title', 'PN-Box – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Private Nachrichten"
        subtitle="Tausche dich direkt mit anderen Mitgliedern aus oder lies Systemnachrichten."
    >
        <x-slot:actions>
            <a href="{{ route('pm.create') }}" class="ov1-btn-primary ov1-btn-sm">Neue PN schreiben</a>
        </x-slot:actions>
    </x-page-header>

    <div class="rounded-[8px] border border-[#e5edf5] bg-white p-4 sm:p-5 space-y-4">

    <div class="flex flex-wrap items-center justify-between gap-2">
        <nav aria-label="PN-Ordner" class="inline-flex items-center gap-1 p-1 rounded-[6px] bg-[#f8fafd] border border-[#e5edf5]">
            <a href="{{ route('pm.index', ['folder' => 'inbox']) }}" @if ($folder === 'inbox') aria-current="page" @endif class="px-3 py-1.5 rounded-[4px] text-[13px] transition-colors {{ $folder === 'inbox' ? 'bg-white text-[#0084d1] font-semibold shadow-xs border border-[#dff2fe]' : 'text-[#51627A] hover:text-[#061b31] font-medium' }}">Posteingang ({{ $inboxCount }})</a>
            <a href="{{ route('pm.index', ['folder' => 'sent']) }}" @if ($folder === 'sent') aria-current="page" @endif class="px-3 py-1.5 rounded-[4px] text-[13px] transition-colors {{ $folder === 'sent' ? 'bg-white text-[#0084d1] font-semibold shadow-xs border border-[#dff2fe]' : 'text-[#51627A] hover:text-[#061b31] font-medium' }}">Postausgang ({{ $sentCount }})</a>
        </nav>
    </div>

    <div class="overflow-x-auto">
    <table class="obb-table">
        <thead>
            <tr class="obb-tabletitle">
                <th class="w-12 px-2 py-2.5 text-center"><span class="sr-only">Status</span></th>
                <th class="px-3 py-2.5 text-left text-[12px] font-semibold">Betreff</th>
                <th class="w-40 px-3 py-2.5 text-center text-[12px] font-semibold">{{ $folder === 'sent' ? 'Empfänger' : 'Absender' }}</th>
                <th class="w-36 px-3 py-2.5 text-center text-[12px] font-semibold">Datum</th>
                <th class="w-24 px-3 py-2.5 text-center text-[12px] font-semibold">Aktion</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($messages as $idx => $pm)
                @php
                    $peer = $folder === 'sent' ? $pm->recipient : $pm->sender;
                    $isUnreadPm = ($folder === 'inbox' && ! $pm->is_read);
                @endphp
                <tr class="{{ $isUnreadPm ? 'bg-sky-50/50 dark:bg-sky-400/[0.06]' : ($idx % 2 === 0 ? 'obb-tablea' : 'obb-tableb') }} hover:bg-[#f8fafd] transition-colors">
                    <td class="px-2 py-2.5 text-center">
                        <span class="sr-only">{{ $isUnreadPm ? 'Ungelesen' : 'Gelesen' }}</span>
                        @if ($isUnreadPm)
                            {{-- Closed Outline Envelope (Unread) --}}
                            <svg class="w-[18px] h-[18px] mx-auto text-sky-500 dark:text-sky-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect width="20" height="16" x="2" y="4" rx="2"/>
                                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                            </svg>
                        @else
                            {{-- Open Outline Envelope (Read) --}}
                            <svg class="w-[18px] h-[18px] mx-auto text-slate-400 dark:text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21.2 8.4c.5.38.8.97.8 1.6v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V10a2 2 0 0 1 .8-1.6l8-6a2 2 0 0 1 2.4 0l8 6Z"/>
                                <path d="m22 10-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 10"/>
                            </svg>
                        @endif
                    </td>
                    <td class="px-3 py-2.5">
                        <a href="{{ route('pm.show', $pm) }}" class="text-[14px] {{ $isUnreadPm ? 'font-semibold text-[#061b31]' : 'font-normal text-[#50617a]' }} hover:text-sky-700 hover:underline transition-colors">
                            {{ $pm->subject }}
                        </a>
                    </td>
                    <td class="px-3 py-2.5 text-center text-[13px]">
                        @if ($folder === 'inbox' && $pm->is_system)
                            <span class="px-2 py-0.5 rounded-[4px] bg-sky-50 border border-sky-100 text-sky-700 font-medium text-[12px]">Systemnachricht</span>
                        @elseif ($peer)
                            <a href="{{ route('members.show', $peer) }}" class="obb-role-text font-medium hover:underline" style="{{ $peer->group?->roleCssVars() ?? '' }}">{{ $peer->name }}</a>
                        @else
                            <span class="opacity-70">System</span>
                        @endif
                    </td>
                    <td class="px-3 py-2.5 text-center text-[12px] text-[#64748d] tabular-nums">{{ $pm->created_at->format('d.m.Y, H:i') }}</td>
                    <td class="px-3 py-2.5 text-center">
                        <form method="POST" action="{{ route('pm.destroy', $pm) }}" onsubmit="return confirm('Nachricht löschen?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="obb-btn-danger">Löschen</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr class="obb-tablea">
                    <td colspan="5" class="px-3 py-6 text-center text-[13.5px] text-[#64748d]">Keine Nachrichten in diesem Ordner.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    <div class="pt-1">{{ $messages->links('partials.origin-pagination') }}</div>
    </div>
@endsection
