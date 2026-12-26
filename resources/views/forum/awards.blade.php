@extends('layouts.astra')

@section('title', 'Auszeichnungen – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Auszeichnungen"
        subtitle="Übersicht aller verfügbaren Community-Auszeichnungen, Fortschritte und Seltenheit."
    />

    @if ($awardItems->isEmpty())
        <div class="rounded-[8px] bg-white border border-[#e5edf5]">
            <x-empty-state
                icon="inbox"
                title="Noch keine Auszeichnungen verfügbar"
                description="Derzeit sind keine aktiven Auszeichnungen eingerichtet."
            />
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($awardItems as $item)
                @php
                    /** @var \App\Models\Award $award */
                    $award = $item['award'];
                    $earned = $item['earned'];
                    $isEarned = $item['is_earned'];
                    $hideDetails = $item['hide_details'];
                    $progress = $item['progress'];
                @endphp
                <article class="rounded-[8px] bg-white border {{ $isEarned ? 'border-[#b6f2c7]' : 'border-[#e5edf5]' }} p-5 flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-start gap-3">
                            <span
                                class="w-10 h-10 rounded-[8px] flex items-center justify-center shrink-0 border"
                                style="background-color: color-mix(in srgb, {{ $award->color ?: '#00a6f4' }} 12%, #ffffff); border-color: color-mix(in srgb, {{ $award->color ?: '#00a6f4' }} 30%, #ffffff); color: {{ $award->color ?: '#0069a8' }};"
                                aria-hidden="true"
                            >
                                {!! $award->renderIconSvg('w-5 h-5') !!}
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-[15.5px] font-semibold text-[#061b31] leading-snug">
                                        {{ $hideDetails ? 'Geheime Auszeichnung' : $award->name }}
                                    </h2>
                                    @if ($isEarned)
                                        <x-status-badge variant="success">Erhalten</x-status-badge>
                                    @elseif ($award->is_secret)
                                        <x-status-badge variant="neutral">Geheim</x-status-badge>
                                    @endif
                                </div>
                                <p class="text-[13px] text-[#51627A] mt-1 leading-relaxed">
                                    @if ($hideDetails)
                                        Die Bedingung dieser geheimen Auszeichnung wird erst nach dem Freischalten sichtbar.
                                    @else
                                        {{ $award->description }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        @if (! $isEarned && ! $hideDetails && $progress['measurable'])
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-[12px] text-[#51627A]">
                                    <span>Fortschritt</span>
                                    <span class="ov1-num font-medium text-[#061b31]">{{ $progress['label'] }}</span>
                                </div>
                                <div class="h-2 rounded-full bg-[#edf2f7] overflow-hidden" role="progressbar" aria-valuenow="{{ $progress['pct'] }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="h-full rounded-full bg-[#00a6f4]" style="width: {{ $progress['pct'] }}%;"></div>
                                </div>
                            </div>
                        @elseif (! $isEarned && ! $hideDetails && ! $award->isAutomatic())
                            <div class="text-[12px] text-[#64748d]">Manuelle Vergabe durch das Team</div>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-dashed border-[#e5edf5] flex items-center justify-between gap-2 text-[12px] text-[#64748d]">
                        <span class="ov1-num">
                            {{ number_format($award->active_user_awards_count, 0, ',', '.') }}× vergeben ({{ number_format($item['rarity_pct'], 1, ',', '.') }} %)
                        </span>
                        @if ($isEarned && auth()->check())
                            <form method="POST" action="{{ route('ucp.awards.pin', $award) }}" class="inline">
                                @csrf
                                <button type="submit" class="text-[12px] font-medium text-[#0069a8] hover:underline bg-transparent border-0 p-0 cursor-pointer">
                                    {{ $earned->is_pinned_profile ? 'Im Profil angepinnt ✓' : 'Im Profil anzeigen' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection

@section('content')
    <div class="space-y-4">
        <h1 class="text-[22px] font-semibold">Auszeichnungen</h1>
        @foreach ($awardItems as $item)
            <div class="p-4 bg-white border border-[#e5edf5] rounded-[6px]">
                <strong>{{ $item['hide_details'] ? 'Geheime Auszeichnung' : $item['award']->name }}</strong>
            </div>
        @endforeach
    </div>
@endsection
