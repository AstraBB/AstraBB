@extends('layouts.astra')

@section('title', 'Benachrichtigungen – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Benachrichtigungen"
        subtitle="@Mentions, Antworten auf deine Themen, Bedankungen, Gästebucheinträge und Systemhinweise."
    >
        <x-slot:actions>
            @if ($unreadNotificationsCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="ov1-btn-secondary ov1-btn-sm">Alle als gelesen markieren</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">

        @if ($notifications->isEmpty())
            <div class="px-6 py-12 text-center text-[13px] text-[#64748d]">
                Noch keine Benachrichtigungen vorhanden.
            </div>
        @else
            <div class="divide-y divide-[#edf2f7]">
                @foreach ($notifications as $n)
                    @php
                        $meta = $n->badgeMeta();
                        $isUnread = $n->read_at === null;
                    @endphp
                    <a
                        href="{{ route('notifications.visit', $n) }}"
                        class="flex items-start gap-3.5 px-5 py-3.5 transition-colors hover:bg-[#f8fafd] {{ $isUnread ? 'bg-[#f0f9ff]/55' : 'bg-white' }}"
                    >
                        <span
                            class="w-8 h-8 rounded-[6px] flex items-center justify-center shrink-0 font-bold text-[13px]"
                            style="background: {{ $meta['bg'] }}; border: 1px solid {{ $meta['border'] }}; color: {{ $meta['color'] }};"
                        >{{ $meta['label'] }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[13px] {{ $isUnread ? 'font-semibold text-[#061b31]' : 'font-normal text-[#273951]' }}">
                                    {{ $n->title }}
                                </span>
                                <span class="text-[11px] text-[#64748d] shrink-0">{{ $n->created_at->diffForHumans() }}</span>
                            </div>
                            @if ($n->message)
                                <div class="text-[12px] text-[#50617a] mt-0.5 truncate">{{ $n->message }}</div>
                            @endif
                        </div>
                        @if ($isUnread)
                            <span class="w-2 h-2 rounded-full bg-[#00a6f4] mt-2 shrink-0" title="Ungelesen"></span>
                        @endif
                    </a>
                @endforeach
            </div>

            @if ($notifications->hasPages())
                <div class="px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5]">
                    {{ $notifications->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
