@extends('layouts.astra')

@section('title', 'Auszeichnungen von '.$user->name.' – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        :title="'Auszeichnungen von '.$user->name"
        :subtitle="$earnedAwards->count().' '.($earnedAwards->count() === 1 ? 'verdiente Auszeichnung' : 'verdiente Auszeichnungen')"
        :breadcrumbs="[
            ['label' => 'Mitglieder', 'url' => route('members.index')],
            ['label' => $user->name, 'url' => route('members.show', $user)],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('members.show', $user) }}" class="ov1-btn-secondary ov1-btn-sm">Zurück zum Profil</a>
        </x-slot:actions>
    </x-page-header>

    <section class="rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden">
        <x-panel-header title="Alle verdienten Auszeichnungen" />

        @if ($earnedAwards->isNotEmpty())
            <ul class="divide-y divide-[#edf2f7]">
                @foreach ($earnedAwards as $ua)
                    @if ($ua->award)
                        <li class="px-5 py-4 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <span class="w-10 h-10 rounded-full flex items-center justify-center text-white shrink-0" style="background-color: {{ $ua->award->color }};" aria-hidden="true">
                                    {!! $ua->award->renderIconSvg('w-5 h-5') !!}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-[15px] font-semibold text-[#061b31] leading-snug">{{ $ua->award->name }}</div>
                                    <div class="text-[13.5px] text-[#50617a] mt-0.5">{{ $ua->snapshot_description ?: $ua->award->description }}</div>
                                </div>
                            </div>
                            <span class="text-[12px] text-[#64748d] tabular-nums shrink-0">
                                {{ $ua->granted_at?->format('d.m.Y') }}
                            </span>
                        </li>
                    @endif
                @endforeach
            </ul>
        @else
            <div class="px-6 py-12 text-center text-[14px] text-[#64748d]">
                {{ $user->name }} hat noch keine Auszeichnungen erhalten.
            </div>
        @endif
    </section>
@endsection
