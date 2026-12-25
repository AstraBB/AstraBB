@extends('layouts.astra')

@section('title', 'Portal – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Community-Portal"
        subtitle="Aktuelle Neuigkeiten, Diskussionen, Umfragen und die aktivsten Mitglieder auf einen Blick."
    >
        <x-slot:actions>
            <a href="{{ route('forum.index') }}" class="ov1-btn-secondary ov1-btn-sm">Zur Forenübersicht</a>
            @if (auth()->user()?->canAccessAcp())
                <a href="{{ route('acp.portal.index') }}" class="ov1-btn-primary ov1-btn-sm">Portal anpassen</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @php
        $renderModule = function ($mod) use ($newsThreads, $latestThreads, $activePoll, $upcomingEvents, $topPosters, $onlineUsers, $todayBirthdays, $stats, $obbFeatures, $portalPersonal) {
            return view('partials.portal-module', compact(
                'mod', 'newsThreads', 'latestThreads', 'activePoll', 'upcomingEvents', 'topPosters', 'onlineUsers', 'todayBirthdays', 'stats', 'obbFeatures', 'portalPersonal'
            ))->render();
        };
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Center Column FIRST in single-column/tablet DOM & tab order; Center (cols 4-9) on Desktop --}}
        <div class="lg:col-span-6 lg:col-start-4 lg:row-start-1 space-y-5 min-w-0">
            @foreach (($portalColumns['center'] ?? collect()) as $mod)
                {!! $renderModule($mod) !!}
            @endforeach
        </div>

        {{-- Left Column (cols 1-3 on Desktop, below news on single-column/tablet) --}}
        <aside class="lg:col-span-3 lg:col-start-1 lg:row-start-1 space-y-5 min-w-0">
            @foreach (($portalColumns['left'] ?? collect()) as $mod)
                {!! $renderModule($mod) !!}
            @endforeach
        </aside>

        {{-- Right Column (cols 10-12 on Desktop) --}}
        <aside class="lg:col-span-3 lg:col-start-10 lg:row-start-1 space-y-5 min-w-0">
            @foreach (($portalColumns['right'] ?? collect()) as $mod)
                {!! $renderModule($mod) !!}
            @endforeach
        </aside>
    </div>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <aside class="lg:col-span-3 space-y-4">
            @foreach (($portalColumns['left'] ?? collect()) as $mod)
                @include('partials.portal-module', ['mod' => $mod])
            @endforeach
        </aside>
        <div class="lg:col-span-6 space-y-4">
            @foreach (($portalColumns['center'] ?? collect()) as $mod)
                @include('partials.portal-module', ['mod' => $mod])
            @endforeach
        </div>
        <aside class="lg:col-span-3 space-y-4">
            @foreach (($portalColumns['right'] ?? collect()) as $mod)
                @include('partials.portal-module', ['mod' => $mod])
            @endforeach
        </aside>
    </div>
@endsection
