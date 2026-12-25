@extends('layouts.astra')

@section('title', ($heading ?? 'Neue Beiträge').' – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        :title="$heading ?? 'Neue Beiträge'"
        :subtitle="$subtitle ?? 'Alle Themen mit aktuellen Beiträgen in unserer Community.'"
    >
        <x-slot:actions>
            <a href="{{ route('search.new', ['hours' => 24]) }}" class="{{ ($mode ?? '') === '24h' ? 'ov1-btn-primary' : 'ov1-btn-secondary' }} ov1-btn-sm">Letzte 24h</a>
            <a href="{{ route('search.new', ['hours' => 168]) }}" class="{{ ($mode ?? '') === '7d' ? 'ov1-btn-primary' : 'ov1-btn-secondary' }} ov1-btn-sm">7 Tage</a>
            @if ($hasLastVisit ?? false)
                <a href="{{ route('search.new', ['mode' => 'since_visit']) }}" class="{{ ($mode ?? '') === 'since_visit' ? 'ov1-btn-primary' : 'ov1-btn-secondary' }} ov1-btn-sm">Seit Besuch</a>
            @endif
            @auth
                <form method="POST" action="{{ route('forum.mark-all-read') }}" class="inline">
                    @csrf
                    <button type="submit" class="ov1-btn-secondary ov1-btn-sm">Alle gelesen</button>
                </form>
            @endauth
        </x-slot:actions>
    </x-page-header>

    <div class="rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden">
    <div class="divide-y divide-[#edf2f7]">
        @forelse ($threads as $thread)
            @include('partials.ov1-thread-row', [
                'thread' => $thread,
                'unreadThreadIds' => $unreadThreadIds ?? [],
                'threadIdsWithAttachments' => [],
                'showBoard' => true,
            ])
        @empty
            <div class="px-5 sm:px-8 py-12 text-center bg-white">
                <p class="text-[15px] font-medium text-[#061b31]">Alles auf dem neuesten Stand!</p>
                <p class="text-[13.5px] text-[#64748d] mt-1">In diesem Zeitraum wurden keine neuen Beiträge gefunden.</p>
                <div class="mt-4">
                    <a href="{{ route('search.new', ['hours' => 168]) }}" class="ov1-btn-secondary ov1-btn-md">Themen der letzten 7 Tage anzeigen</a>
                </div>
            </div>
        @endforelse
    </div>

    @if ($threads->hasPages())
        <div class="px-5 sm:px-6 py-4 border-t border-[#e5edf5] bg-white">
            {{ $threads->links('partials.origin-pagination') }}
        </div>
    @endif
    </div>
@endsection

@section('content')
    <div class="space-y-3">
        <h1 class="text-[22px] font-semibold">{{ $heading ?? 'Neue Beiträge' }}</h1>
        <div class="divide-y divide-[#edf2f7] border border-[#e5edf5] rounded-[6px] overflow-hidden bg-white">
            @forelse ($threads as $thread)
                @include('partials.ov1-thread-row', [
                    'thread' => $thread,
                    'unreadThreadIds' => $unreadThreadIds ?? [],
                    'threadIdsWithAttachments' => [],
                    'showBoard' => true,
                ])
            @empty
                <div class="px-5 py-8 text-center text-[13.5px] text-[#64748d]">Keine neuen Beiträge seit deinem letzten Besuch.</div>
            @endforelse
        </div>
        <div>{{ $threads->links('partials.origin-pagination') }}</div>
    </div>
@endsection
