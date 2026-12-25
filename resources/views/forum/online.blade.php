@extends('layouts.astra')

@section('title', 'Wer ist online? – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Wer ist online?"
        :subtitle="'Aktuell sind '.$onlineUsers->count().' registrierte Mitglieder in den letzten 15 Minuten aktiv.'"
    />

    <div class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden divide-y divide-[#edf2f7]">
        @forelse ($onlineUsers as $u)
            @php
                $uAv = $u->resolvedAvatarUrl();
            @endphp
            <div class="px-5 py-3.5 hover:bg-[#f8fafd] transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div class="flex items-center gap-3 min-w-0">
                    <a href="{{ route('members.show', $u) }}" class="relative shrink-0">
                        @if ($uAv)
                            <img src="{{ $uAv }}" alt="{{ $u->name }}" class="w-9 h-9 rounded-full object-cover border border-[#e5edf5]">
                        @else
                            <span class="w-9 h-9 rounded-full bg-[#00a6f4] text-white text-[12px] font-semibold flex items-center justify-center">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                        @endif
                        <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-[#00b261] ring-2 ring-white"></span>
                    </a>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('members.show', $u) }}" class="obb-role-text text-[15px] font-semibold hover:underline" style="{{ $u->group?->roleCssVars() }}">{{ $u->name }}</a>
                            <span class="text-[12px] text-[#64748d]">{{ $u->group?->resolvedSingularTitle() ?? 'Mitglied' }}</span>
                        </div>
                        <div class="text-[13px] text-[#50617a] truncate">{{ $u->last_location ?: 'Im Forum unterwegs' }}</div>
                    </div>
                </div>
                <div class="text-[12.5px] text-[#64748d] shrink-0">
                    {!! \App\Support\HumanDate::html($u->last_activity_at) !!}
                </div>
            </div>
        @empty
            <div class="px-5 py-10 text-center text-[14px] text-[#64748d]">
                Derzeit sind keine registrierten Mitglieder online.
            </div>
        @endforelse
    </div>
@endsection

@section('content')
    <div class="space-y-3">
        <h1 class="text-[22px] font-semibold">Wer ist online? ({{ $onlineUsers->count() }})</h1>
        <div class="divide-y divide-[#edf2f7] bg-white border border-[#e5edf5] rounded-[6px]">
            @foreach ($onlineUsers as $u)
                <div class="px-4 py-3 flex justify-between">
                    <a href="{{ route('members.show', $u) }}" class="font-semibold">{{ $u->name }}</a>
                    <span class="text-[12.5px] text-[#64748d]">{{ $u->last_location ?: 'Im Forum unterwegs' }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endsection
