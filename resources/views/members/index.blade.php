@extends('layouts.astra')

@section('title', 'Mitglieder – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Mitgliederverzeichnis"
        subtitle="Entdecke die Mitglieder unserer Community, sortiere nach Aktivität oder suche gezielt nach Namen."
    />

    <section class="rounded-[8px] border border-[#e5edf5] bg-white px-4 sm:px-6 py-4 space-y-3">
        {{-- Row 1: Search & Sort --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="ov1-num text-[13px] font-medium text-[#51627A]">
                {{ number_format($members->total(), 0, ',', '.') }} {{ $members->total() === 1 ? 'Mitglied' : 'Mitglieder' }}@if ($letter !== '') mit „{{ $letter }}“@endif
            </div>

            <form method="GET" action="{{ route('members.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto min-w-0">
                @if ($letter !== '')
                    <input type="hidden" name="letter" value="{{ $letter }}">
                @endif
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Mitglied suchen…"
                    class="w-full sm:w-56 h-[38px] px-3 rounded-[5px] bg-[#f8fafd] focus:bg-white border border-[#d4dee9] focus:border-[#00a6f4] text-[13.5px] text-[#061b31] focus:outline-none min-w-0"
                >
                <div class="flex items-center gap-2 min-w-0">
                    <select name="sort" onchange="this.form.submit()" aria-label="Sortierung" class="flex-1 sm:flex-none h-[38px] px-2.5 rounded-[5px] bg-[#f8fafd] border border-[#d4dee9] text-[13px] text-[#061b31] min-w-0">
                        <option value="posts" @selected($sort === 'posts')>Meiste Beiträge</option>
                        <option value="name" @selected($sort === 'name')>Name (A–Z)</option>
                        <option value="joined" @selected($sort === 'joined')>Neueste zuerst</option>
                        <option value="activity" @selected($sort === 'activity')>Zuletzt aktiv</option>
                    </select>
                    <button type="submit" class="ov1-btn-primary ov1-btn-md shrink-0">Suchen</button>
                </div>
            </form>
        </div>

        {{-- Row 2: Balanced Responsive A–Z Alphabet Filter Chips (no lonely Z wrap at ~1175px) --}}
        <nav aria-label="Alphabetfilter" class="pt-2.5 border-t border-dashed border-[#e5edf5] flex flex-wrap items-center gap-1 text-[12px] min-w-0">
            <a
                href="{{ route('members.index', array_filter(['sort' => $sort !== 'posts' ? $sort : null, 'q' => $search !== '' ? $search : null])) }}"
                @if ($letter === '') aria-current="page" @endif
                class="h-8 px-2.5 inline-flex items-center justify-center rounded-[5px] border transition-colors {{ $letter === '' ? 'bg-[#f0f9ff] border-[#00a6f4] text-[#0069a8] font-semibold' : 'bg-[#f8fafd] text-[#51627A] border-[#dce4ef] hover:border-[#00a6f4] hover:text-[#0069a8] font-medium' }}"
            >Alle</a>
            @foreach (range('A', 'Z') as $ch)
                <a
                    href="{{ route('members.index', array_filter(['letter' => $ch, 'sort' => $sort !== 'posts' ? $sort : null, 'q' => $search !== '' ? $search : null])) }}"
                    @if ($letter === $ch) aria-current="page" @endif
                    class="w-8 h-8 inline-flex items-center justify-center rounded-[5px] border transition-colors {{ $letter === $ch ? 'bg-[#f0f9ff] border-[#00a6f4] text-[#0069a8] font-semibold' : 'bg-[#f8fafd] text-[#51627A] border-[#dce4ef] hover:border-[#00a6f4] hover:text-[#0069a8] font-medium' }}"
                >{{ $ch }}</a>
            @endforeach
        </nav>
    </section>

    <div class="space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse ($members as $m)
                @php
                    $mAv = $m->resolvedAvatarUrl();
                    $mRank = $m->resolvedRank();
                    $mColor = ($m->group?->badge_color && strtolower($m->group->badge_color) !== '#000000') ? $m->group->badge_color : '#061b31';
                @endphp
                <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 hover:border-[#00a6f4]/40 transition-colors flex items-start gap-3.5">
                    <a href="{{ route('members.show', $m) }}" class="relative shrink-0">
                        <x-avatar :user="$m" size="lg" />
                        @if ($obbFeatures['online_list'] && $m->isOnline())
                            <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-[#00b261] ring-2 ring-white"></span>
                        @endif
                    </a>

                    <div class="min-w-0 flex-1">
                        <a href="{{ route('members.show', $m) }}" class="obb-role-text block text-[15.5px] font-semibold truncate hover:underline" style="{{ $m->group?->roleCssVars() ?? '' }}">{{ $m->name }}</a>
                        <div class="text-[12.5px] text-[#50617a] truncate">{{ $m->group?->resolvedSingularTitle() ?? $mRank['title'] }}</div>
                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[12px] text-[#64748d]">
                            <span class="ov1-num font-medium text-[#061b31]">{{ trans_choice('astrabb.posts', (int) $m->posts_count, ['formatted' => number_format($m->posts_count, 0, ',', '.')]) }}</span>
                            <span>Dabei seit {{ $m->created_at->format('d.m.Y') }}</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="sm:col-span-2 lg:col-span-3 rounded-[6px] bg-white border border-[#e5edf5]">
                    <x-empty-state
                        :icon="($search !== '' || $letter !== '') ? 'search' : 'users'"
                        title="Keine Mitglieder gefunden"
                        :description="($search !== '' || $letter !== '') ? 'Für deine aktuelle Filter- oder Suchauswahl wurden keine Mitglieder gefunden.' : 'Es sind noch keine Mitglieder registriert.'"
                    >
                        @if ($search !== '' || $letter !== '')
                            <x-slot:actions>
                                <a href="{{ route('members.index') }}" class="ov1-btn-secondary ov1-btn-sm">Filter zurücksetzen</a>
                            </x-slot:actions>
                        @endif
                    </x-empty-state>
                </div>
            @endforelse
        </div>

        <div>
            {{ $members->links('partials.origin-pagination') }}
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-4">
        <h1 class="text-[22px] font-semibold">Mitgliederverzeichnis</h1>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach ($members as $m)
                <a href="{{ route('members.show', $m) }}" class="p-3 bg-white border border-[#e5edf5] rounded-[6px] flex justify-between">
                    <span class="font-semibold">{{ $m->name }}</span>
                    <span class="text-[12px] text-[#64748d]">{{ trans_choice('astrabb.posts', (int) $m->posts_count, ['formatted' => number_format($m->posts_count, 0, ',', '.')]) }}</span>
                </a>
            @endforeach
        </div>
        <div>{{ $members->links('partials.origin-pagination') }}</div>
    </div>
@endsection
