@extends('layouts.astra')

@section('title', 'Aktuelle Umfragen – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Aktuelle Umfragen"
        subtitle="Stimme bei laufenden Community-Umfragen ab und verfolge die Ergebnisse."
    />

    <div class="rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden">
    <div class="divide-y divide-[#edf2f7]">
        @forelse ($threads as $thread)
            @include('partials.ov1-thread-row', [
                'thread' => $thread,
                'unreadThreadIds' => $unreadThreadIds ?? [],
                'threadIdsWithAttachments' => [],
                'showBoard' => true,
                'hidePollBadge' => true,
            ])
        @empty
            <div class="px-5 sm:px-8 py-12 text-center bg-white">
                <p class="text-[15px] font-medium text-[#061b31]">Derzeit gibt es keine Umfragen.</p>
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
        <h1 class="text-[22px] font-semibold">Aktuelle Umfragen</h1>
        <div class="divide-y divide-[#edf2f7] border border-[#e5edf5] rounded-[6px] overflow-hidden bg-white">
            @forelse ($threads as $thread)
                @include('partials.ov1-thread-row', [
                    'thread' => $thread,
                    'unreadThreadIds' => $unreadThreadIds ?? [],
                    'threadIdsWithAttachments' => [],
                    'showBoard' => true,
                ])
            @empty
                <div class="px-5 py-8 text-center text-[13.5px] text-[#64748d]">Derzeit gibt es keine Umfragen.</div>
            @endforelse
        </div>
        <div>{{ $threads->links('partials.origin-pagination') }}</div>
    </div>
@endsection
