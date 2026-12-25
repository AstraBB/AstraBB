@extends('layouts.astra')

@section('title', 'Team – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $totalTeamMembers = $teamGroups->sum(fn ($g) => $g->users->count());
        $onlineTeamMembers = $teamGroups->sum(fn ($g) => $g->users->filter(fn ($u) => $u->isOnline())->count());
    @endphp

    <x-page-header
        title="Unser Team"
        subtitle="Ansprechpartner, Moderatoren und Administratoren rund um das Forum."
    >
        @if ($obbFeatures['online_list'] && $totalTeamMembers > 0)
            <x-slot:actions>
                <span class="inline-flex items-center gap-2 px-3 h-[32px] rounded-[4px] bg-white border border-[#e5edf5] ov1-mono text-[11.5px] font-medium text-[#273951]">
                    <span class="w-2 h-2 rounded-full {{ $onlineTeamMembers > 0 ? 'bg-[#00b261]' : 'bg-[#94a3b8]' }}"></span>
                    <span>{{ $onlineTeamMembers }} von {{ $totalTeamMembers }} online</span>
                </span>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="space-y-5">
        @foreach ($teamGroups as $group)
            <section class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
                {{-- Dark Logo-Navy Group Header matching Startseite & Statistiken --}}
                <div class="ov1-cat-banner relative overflow-hidden">
                    <div
                        class="absolute top-0 right-0 w-72 h-full ov1-hatched-white pointer-events-none opacity-75"
                        style="mask-image: radial-gradient(ellipse at top right, black 15%, transparent 74%); -webkit-mask-image: radial-gradient(ellipse at top right, black 15%, transparent 74%);"
                    ></div>
                    <div class="relative z-10 px-5 sm:px-6 py-4 flex items-center justify-between gap-3">
                        <h2 class="text-[19px] sm:text-[21px] font-semibold tracking-[-0.02em] leading-[1.2] text-white truncate min-w-0">
                            {{ $group->title }}
                        </h2>
                        <span class="px-2.5 py-1 rounded-[4px] bg-white/10 border border-white/15 ov1-mono text-[11px] font-medium text-white/90 shrink-0">
                            {{ $group->users->count() }} {{ $group->users->count() === 1 ? 'Mitglied' : 'Mitglieder' }}
                        </span>
                    </div>
                </div>

                @if ($group->users->isNotEmpty())
                    <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($group->users as $member)
                            @php
                                $avatar = $member->resolvedAvatarUrl();
                                $isOnline = $obbFeatures['online_list'] && $member->isOnline();
                            @endphp
                            <article class="rounded-[6px] border border-[#e5edf5] bg-white hover:border-[#00a6f4]/40 transition-colors flex flex-col justify-between overflow-hidden">
                                {{-- Top Identity --}}
                                <div class="p-4 sm:p-5 flex items-start gap-3.5">
                                    <a href="{{ route('members.show', $member) }}" class="relative shrink-0">
                                        @if ($avatar)
                                            <img src="{{ $avatar }}" alt="{{ $member->name }}" class="w-14 h-14 rounded-[10px] object-cover border border-[#e5edf5]">
                                        @else
                                            <span class="w-14 h-14 rounded-[10px] bg-[#0b1528] text-white text-[18px] font-semibold flex items-center justify-center">
                                                {{ strtoupper(mb_substr($member->name, 0, 1)) }}
                                            </span>
                                        @endif
                                        @if ($obbFeatures['online_list'])
                                            <span
                                                class="absolute -bottom-1 -right-1 w-3.5 h-3.5 rounded-full border-2 border-white {{ $isOnline ? 'bg-[#00b261]' : 'bg-[#cbd5e1]' }}"
                                                title="{{ $isOnline ? 'Gerade online' : 'Offline' }}"
                                            ></span>
                                        @endif
                                    </a>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <a href="{{ route('members.show', $member) }}" class="obb-role-text text-[16px] font-semibold truncate hover:underline" style="{{ $group->roleCssVars() }}">
                                                {{ $member->name }}
                                            </a>
                                        </div>

                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <span class="obb-role-badge px-2 py-0.5 rounded-[4px] ov1-mono text-[10px] font-semibold" style="{{ $group->roleCssVars() }}">
                                                {{ $group->resolvedSingularTitle() }}
                                            </span>
                                            @if ($member->custom_title)
                                                <span class="text-[12px] text-[#50617a] truncate">{{ $member->custom_title }}</span>
                                            @endif
                                        </div>

                                        <div class="mt-2.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[12px] text-[#64748d]">
                                            <span class="ov1-num font-medium text-[#273951]">{{ trans_choice('astrabb.posts', (int) $member->posts_count, ['formatted' => number_format($member->posts_count, 0, ',', '.')]) }}</span>
                                            @if ($member->location)
                                                <span class="text-[#cbd5e1]">·</span>
                                                <span class="truncate">{{ $member->location }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Bottom Action Footer --}}
                                <div class="px-4 sm:px-5 py-2.5 bg-[#f8fafd] border-t border-dashed border-[#e5edf5] flex items-center justify-between gap-2">
                                    <span class="text-[11.5px] text-[#64748d] truncate">
                                        @if ($isOnline)
                                            <span class="text-[#046c3a] font-medium">Gerade online</span>
                                        @elseif ($member->last_activity_at)
                                            Aktiv {!! \App\Support\HumanDate::html($member->last_activity_at) !!}
                                        @else
                                            Dabei seit {{ $member->created_at->format('d.m.Y') }}
                                        @endif
                                    </span>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <a href="{{ route('members.show', $member) }}" class="ov1-btn-secondary ov1-btn-sm !h-[28px] !px-2.5 !text-[12px]">Profil</a>
                                        @if ($obbFeatures['pm'])
                                            @auth
                                                <a href="{{ route('pm.create', ['to' => $member->name]) }}" class="ov1-btn-primary ov1-btn-sm !h-[28px] !px-2.5 !text-[12px]">PN</a>
                                            @endauth
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="p-6 text-center text-[13.5px] text-[#64748d]">Keine Benutzer in dieser Gruppe.</div>
                @endif
            </section>
        @endforeach
    </div>
@endsection

@section('content')
    <div class="space-y-4">
        <h1 class="text-[22px] font-semibold">Unser Team</h1>
        @foreach ($teamGroups as $group)
            <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 space-y-2">
                <h2 class="font-semibold">{{ $group->title }}</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach ($group->users as $member)
                        <a href="{{ route('members.show', $member) }}" class="px-3 py-1 rounded bg-[#f8fafd] border border-[#e5edf5] font-medium">{{ $member->name }}</a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endsection
