@extends('layouts.astra')

@section('title', $user->name.' – Profil – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $avatar = $user->resolvedAvatarUrl();
        $banner = $user->resolvedBannerUrl();
        $rank = $user->resolvedRank();
        $isTeamRole = $user->group && ($user->is_admin || $user->group->is_team || $user->group->can_access_acp || $user->group->can_moderate);
        $isAdminRole = $user->is_admin || $user->group?->can_access_acp;
        $isOnlineVisible = ($obbFeatures['online_list'] ?? true) && $user->isOnline();
        $showLastSeen = ($obbFeatures['online_list'] ?? true) && ! $isOnlineVisible && $user->last_activity_at;
        $hasSecondaryMetaLine = (bool) ($user->custom_title || ! $isTeamRole || $showLastSeen);
    @endphp

    {{-- Profile Cover Banner + Identity Hero Card --}}
    <section class="rounded-[8px] border border-[#e5edf5] bg-white overflow-visible">
        <div
            class="h-36 sm:h-48 w-full relative overflow-hidden rounded-t-[8px] {{ $banner ? '' : 'obb-empty-banner' }}"
            @if ($banner)
                style="background-image: url('{{ e($banner) }}'); background-size: cover; background-position: center;"
            @endif
        >
            @if ($banner)
                <div class="absolute inset-0 bg-gradient-to-t from-black/45 via-transparent to-transparent"></div>
            @endif
        </div>

        <div class="px-5 sm:px-8 pt-4 sm:pt-5 pb-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 min-w-0">
                    <div class="relative shrink-0 -mt-16 sm:-mt-[76px] self-start">
                        <x-avatar :user="$user" size="hero" rounded="hero" class="border-4 border-white shadow-sm" />
                        @if ($obbFeatures['online_list'])
                            <span
                                class="absolute bottom-1.5 right-1.5 w-4 h-4 rounded-full border-2 border-white {{ $isOnlineVisible ? 'bg-[#00b261]' : 'bg-[#94a3b8]' }}"
                                title="{{ $isOnlineVisible ? 'Online' : 'Offline' }}"
                                aria-hidden="true"
                            ></span>
                            <span class="sr-only">{{ $isOnlineVisible ? 'Status: Online' : 'Status: Offline' }}</span>
                        @endif
                    </div>

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1 class="text-[26px] sm:text-[30px] font-semibold tracking-[-0.025em] text-[#061b31] leading-tight break-words">
                                {{ $user->name }}
                            </h1>
                            @if ($isTeamRole)
                                <span
                                    class="obb-role-badge inline-flex items-center gap-1 px-2.5 py-0.5 rounded-[5px] text-[12px] font-medium leading-snug"
                                    style="{{ $user->group->roleCssVars() }}"
                                >
                                    @if ($isAdminRole)
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                                    @endif
                                    <span>{{ $user->group->resolvedSingularTitle() }}</span>
                                </span>
                            @endif
                        </div>

                        @if ($hasSecondaryMetaLine)
                            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[13px] text-[#50617a]">
                                @if ($user->custom_title)
                                    <span class="font-medium text-[#061b31]">{{ $user->custom_title }}</span>
                                @endif
                                @if (! $isTeamRole)
                                    @if ($user->custom_title)<span aria-hidden="true">·</span>@endif
                                    <span class="inline-flex items-center gap-1.5">
                                        <span>{{ $rank['title'] }}</span>
                                        <span class="text-[#e8a30b] tracking-wider leading-none" aria-label="{{ $rank['stars'] }} Sterne">@for ($s = 0; $s < $rank['stars']; $s++)&#9733;@endfor</span>
                                    </span>
                                @endif
                                @if ($showLastSeen)
                                    @if ($user->custom_title || ! $isTeamRole)<span aria-hidden="true">·</span>@endif
                                    <span class="text-[#64748d]">Zuletzt online {!! \App\Support\HumanDate::html($user->last_activity_at) !!}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Profile Action Group: PN senden (Primary) | Alle Beiträge (Secondary) | Weitere Aktionen (...) --}}
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @auth
                        @if (auth()->id() === $user->id)
                            <a href="{{ route('ucp.index') }}" class="ov1-btn-primary ov1-btn-sm">Profil bearbeiten</a>
                        @elseif ($obbFeatures['pm'] && auth()->user()->canPermission('pm.access'))
                            <a href="{{ route('pm.create', ['to' => $user->name]) }}" class="ov1-btn-primary ov1-btn-sm">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                                <span>PN senden</span>
                            </a>
                        @endif
                    @endauth

                    <a href="{{ route('search.index', ['author' => $user->name]) }}" class="ov1-btn-secondary ov1-btn-sm">Alle Beiträge</a>

                    <details class="relative ov1-profile-more-menu">
                        <summary
                            aria-label="Weitere Aktionen"
                            title="Weitere Aktionen"
                            class="ov1-btn-secondary ov1-btn-sm !px-2.5 list-none select-none cursor-pointer"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
                        </summary>
                        <div class="absolute right-0 top-full mt-1.5 z-30 w-52 rounded-[6px] bg-white border border-[#e5edf5] py-1.5 text-[13px]" style="box-shadow: var(--ov1-shadow-md);">
                            <button
                                type="button"
                                onclick="navigator.clipboard?.writeText(@js(route('members.show', $user))); var s = this.querySelector('[data-copy-label]'); if (s) { s.textContent = 'Link kopiert!'; setTimeout(function(){ s.textContent = 'Profillink kopieren'; }, 1800); }"
                                class="w-full text-left flex items-center gap-2.5 min-h-[38px] px-3.5 text-[#061b31] hover:bg-[#f0f9ff] hover:text-sky-700 font-medium bg-transparent border-0 cursor-pointer transition-colors"
                            >
                                <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                <span data-copy-label>Profillink kopieren</span>
                            </button>

                            @auth
                                @if (auth()->id() !== $user->id)
                                    <form method="POST" action="{{ route('members.ignore', $user) }}" class="m-0">
                                        @csrf
                                        <button type="submit" class="w-full text-left flex items-center gap-2.5 min-h-[38px] px-3.5 text-[#50617a] hover:bg-[#f8fafd] hover:text-[#061b31] font-medium bg-transparent border-0 cursor-pointer transition-colors">
                                            <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/></svg>
                                            <span>{{ $isIgnored ? 'Ignorieren aufheben' : 'Benutzer ignorieren' }}</span>
                                        </button>
                                    </form>
                                @endif

                                @if (auth()->user()->canAccessAcp())
                                    <div class="my-1 border-t border-[#e5edf5]"></div>
                                    <a href="{{ route('acp.users.edit', $user) }}" class="flex items-center gap-2.5 min-h-[38px] px-3.5 text-[#061b31] hover:bg-[#f0f9ff] hover:text-sky-700 font-medium transition-colors">
                                        <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                                        <span>Im ACP bearbeiten</span>
                                    </a>
                                @endif
                            @endauth
                        </div>
                    </details>
                </div>
            </div>

            {{-- Unified 4-Column Statistics Strip (2×2 on mobile, 4 equal columns on >= md) --}}
            <div class="mt-6 rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] grid grid-cols-2 md:grid-cols-4 overflow-hidden">
                <a href="{{ route('search.index', ['author' => $user->name]) }}" class="block px-4 py-3.5 border-r border-b md:border-b-0 border-[#e5edf5] hover:bg-white/60 transition-colors group">
                    <div class="text-[12px] text-[#64748d] font-medium">Beiträge</div>
                    <div class="text-[22px] leading-tight font-semibold text-[#061b31] group-hover:text-sky-700 tabular-nums mt-0.5 transition-colors">
                        {{ number_format($user->posts_count, 0, ',', '.') }}
                    </div>
                    <div class="text-[12px] text-[#64748d] mt-0.5 tabular-nums">Ø {{ $postsPerDay }} pro Tag</div>
                </a>

                <div class="px-4 py-3.5 border-b md:border-b-0 md:border-r border-[#e5edf5]">
                    <div class="text-[12px] text-[#64748d] font-medium">Themen</div>
                    <div class="text-[22px] leading-tight font-semibold text-[#061b31] tabular-nums mt-0.5">
                        {{ number_format($threadsCount, 0, ',', '.') }}
                    </div>
                    <div class="text-[12px] text-[#64748d] mt-0.5 tabular-nums">
                        {{ number_format($repliesReceivedCount ?? 0, 0, ',', '.') }} {{ ($repliesReceivedCount ?? 0) === 1 ? 'Antwort' : 'Antworten' }}
                    </div>
                </div>

                <div class="px-4 py-3.5 border-r border-[#e5edf5]">
                    <div class="text-[12px] text-[#64748d] font-medium">Bedankungen</div>
                    <div class="text-[22px] leading-tight font-semibold text-[#061b31] tabular-nums mt-0.5">
                        {{ number_format($thanksReceivedCount, 0, ',', '.') }}
                        <span class="sr-only">erhaltene Bedankungen</span>
                    </div>
                    <div class="text-[12px] text-[#64748d] mt-0.5 tabular-nums">{{ number_format($thanksGivenCount ?? 0, 0, ',', '.') }} vergeben</div>
                </div>

                <div class="px-4 py-3.5">
                    <div class="text-[12px] text-[#64748d] font-medium">Mitglied seit</div>
                    <div class="text-[18px] sm:text-[22px] leading-tight font-semibold text-[#061b31] tabular-nums mt-0.5 whitespace-nowrap">
                        {{ $user->created_at->format('d.m.Y') }}
                    </div>
                    <div class="text-[12px] text-[#64748d] mt-0.5">{{ $membershipDuration ?? 'Aktiv' }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- Main 2-Column Profile Body --}}
    <section>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Left Column (4 cols): About, Info, Custom Fields, Awards, Signature --}}
            <div class="lg:col-span-4 space-y-5">
                @if ($user->bio)
                    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                        <x-panel-header title="Über mich" />
                        <div class="p-5 text-[14px] text-[#273951] leading-relaxed whitespace-pre-line">{{ $user->bio }}</div>
                    </div>
                @endif

                <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                    <x-panel-header title="Profildaten" />
                    <dl class="p-5 space-y-2.5 text-[13.5px]">
                        @if ($user->location)
                            <div class="flex justify-between gap-2"><dt class="text-[#64748d]">Herkunft</dt><dd class="font-medium text-[#061b31] text-right">{{ $user->location }}</dd></div>
                        @endif
                        @if ($user->homepage)
                            <div class="flex justify-between gap-2"><dt class="text-[#64748d]">Website</dt><dd class="text-right truncate max-w-[180px]"><a href="{{ $user->homepage }}" target="_blank" rel="noopener noreferrer" class="text-[#00a6f4] hover:underline">{{ parse_url($user->homepage, PHP_URL_HOST) ?: $user->homepage }}</a></dd></div>
                        @endif
                        @if ($user->birthday && ($obbFeatures['birthdays'] ?? true))
                            <div class="flex justify-between gap-2"><dt class="text-[#64748d]">Geburtstag</dt><dd class="font-medium text-[#061b31]">{{ $user->birthday->format('d.m.Y') }} ({{ $user->birthday->age }})</dd></div>
                        @endif
                        @if ($user->show_email)
                            <div class="flex justify-between gap-2"><dt class="text-[#64748d]">E-Mail</dt><dd class="text-[#061b31]">{{ $user->email }}</dd></div>
                        @endif
                        @foreach ($customFields as $cf)
                            @php $val = $user->custom_fields[$cf->slug] ?? null; @endphp
                            @if (!empty($val))
                                <div class="flex justify-between gap-2 pt-2 border-t border-dashed border-[#e5edf5]">
                                    <dt class="text-[#64748d]">{{ $cf->name }}</dt>
                                    <dd class="font-medium text-[#061b31] text-right break-words max-w-[190px]">
                                        @if ($cf->type === 'url' && preg_match('#^https?://#i', $val))
                                            <a href="{{ $val }}" target="_blank" rel="noopener noreferrer" class="text-[#00a6f4] hover:underline">{{ parse_url($val, PHP_URL_HOST) ?: $val }}</a>
                                        @else
                                            {{ $val }}
                                        @endif
                                    </dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </div>

                @if ($obbFeatures['awards'] ?? false)
                    <section class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-[14.5px] font-semibold text-[#061b31]">
                                Auszeichnungen ({{ $totalAwardsCount }})
                            </h2>
                            <a href="{{ route('awards.index') }}" class="text-[12.5px] font-medium text-[#0069a8] hover:underline">
                                Alle verfügbaren Auszeichnungen ›
                            </a>
                        </div>
                        @if ($earnedAwards->isNotEmpty())
                            <div class="p-4 flex flex-wrap gap-2">
                                @foreach ($earnedAwards as $ua)
                                    @php $aw = $ua->award; @endphp
                                    @if ($aw)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[5px] bg-[#f8fafd] border border-[#dce4ef] text-[12.5px] font-medium text-[#061b31]" title="{{ $aw->description }}">
                                            <span style="color: {{ $aw->color ?: '#0069a8' }}" aria-hidden="true">{!! $aw->renderIconSvg('w-3.5 h-3.5') !!}</span>
                                            <span>{{ $aw->name }}</span>
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <div class="px-5 py-4 text-[13px] text-[#64748d]">
                                Noch keine Auszeichnungen erhalten.
                            </div>
                        @endif
                    </section>
                @endif

                @if (false && ($obbFeatures['awards'] ?? false) && $earnedAwards->isNotEmpty())
                    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                        <x-panel-header
                            title="Auszeichnungen"
                            :action-label="$totalAwardsCount > 4 ? 'Alle anzeigen' : null"
                            :action-url="$totalAwardsCount > 4 ? route('members.awards', $user) : null"
                        />
                        <ul class="divide-y divide-[#edf2f7]">
                            @foreach ($earnedAwards as $ua)
                                @if ($ua->award)
                                    <li class="px-5 py-3.5 flex items-center gap-3">
                                        <span class="w-8 h-8 rounded-full flex items-center justify-center text-white shrink-0" style="background-color: {{ $ua->award->color }};" aria-hidden="true">
                                            {!! $ua->award->renderIconSvg('w-4 h-4') !!}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="text-[13.5px] font-semibold text-[#061b31] leading-snug">{{ $ua->award->name }}</div>
                                            <div class="text-[12.5px] text-[#64748d] leading-snug mt-0.5">{{ $ua->snapshot_description ?: $ua->award->description }}</div>
                                        </div>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($user->signature)
                    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                        <x-panel-header title="Signatur" />
                        <div class="p-5 text-[13px] text-[#50617a] leading-relaxed">{!! \App\Support\BbCode::render($user->signature) !!}</div>
                    </div>
                @endif
            </div>

            {{-- Right Column (8 cols): Recent Posts + Optional Guestbook --}}
            <div class="lg:col-span-8 space-y-5">
                {{-- Recent Posts --}}
                <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                    <x-panel-header
                        title="Letzte Beiträge"
                        action-label="Alle anzeigen"
                        :action-url="route('search.index', ['author' => $user->name])"
                    />
                    <div class="divide-y divide-[#edf2f7]">
                        @forelse ($recentPosts as $p)
                            @if ($p->thread)
                                <article class="px-5 py-4 hover:bg-[#f8fafd] transition-colors">
                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                        <a href="{{ $p->permalinkUrl() }}" class="text-[15px] font-semibold text-[#061b31] hover:text-sky-700 hover:underline transition-colors">
                                            {{ $p->thread->title }}
                                        </a>
                                        <span class="text-[12px] text-[#64748d] tabular-nums shrink-0">{!! \App\Support\HumanDate::html($p->created_at) !!}</span>
                                    </div>
                                    <div class="text-[13.5px] text-[#50617a] mt-1.5 leading-relaxed line-clamp-3 break-words">
                                        {!! \App\Support\BbCode::profilePreviewHtml($p->body, 220) !!}
                                    </div>
                                    @if ($p->thread->board)
                                        <div class="mt-2 text-[12px] text-[#64748d]">
                                            in <a href="{{ route('forum.board', $p->thread->board) }}" class="font-medium text-sky-700 hover:text-sky-800 hover:underline transition-colors">{{ $p->thread->board->title }}</a>
                                        </div>
                                    @endif
                                </article>
                            @endif
                        @empty
                            <div class="px-5 py-8 text-center text-[13.5px] text-[#64748d]">Noch keine Beiträge verfasst.</div>
                        @endforelse
                    </div>
                </div>

                {{-- Optional Profile Guestbook --}}
                @if ($user->guestbook_enabled)
                    <div id="guestbook" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                        <x-panel-header :title="'Gästebuch ('.$guestbookEntries->count().')'">
                            <x-slot:action>
                                <span class="text-[12px] text-[#64748d]">Öffentliche Grüße &amp; Pinnwand</span>
                            </x-slot:action>
                        </x-panel-header>

                        @auth
                            <form method="POST" action="{{ route('members.guestbook.store', $user) }}" class="p-5 border-b border-dashed border-[#e5edf5] bg-[#fcfdff] space-y-3">
                                @csrf
                                <textarea
                                    name="body"
                                    rows="2"
                                    required
                                    maxlength="1000"
                                    placeholder="Hinterlasse einen netten Gästebucheintrag für {{ $user->name }}…"
                                    class="w-full px-3.5 py-2.5 rounded-[5px] border border-[#d4dee9] bg-white text-[14px] text-[#061b31] focus:outline-none focus:border-[#00a6f4]"
                                ></textarea>
                                <div class="flex justify-end">
                                    <button type="submit" class="ov1-btn-primary ov1-btn-sm">Eintrag speichern</button>
                                </div>
                            </form>
                        @endauth

                        <div class="divide-y divide-[#edf2f7]">
                            @forelse ($guestbookEntries as $entry)
                                @php $eAv = $entry->author?->resolvedAvatarUrl(); @endphp
                                <div class="px-5 py-4 flex items-start gap-3">
                                    <a href="{{ route('members.show', $entry->author) }}" class="shrink-0">
                                        @if ($eAv)
                                            <img src="{{ $eAv }}" alt="{{ $entry->author->name }}" class="w-9 h-9 rounded-full object-cover border border-[#e5edf5]">
                                        @else
                                            <span class="w-9 h-9 rounded-full bg-[#00a6f4] text-white text-[12px] font-semibold flex items-center justify-center">{{ strtoupper(mb_substr($entry->author->name, 0, 1)) }}</span>
                                        @endif
                                    </a>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <a href="{{ route('members.show', $entry->author) }}" class="obb-role-text text-[14px] font-semibold hover:underline" style="{{ $entry->author->group?->roleCssVars() }}">{{ $entry->author->name }}</a>
                                                <span class="text-[12px] text-[#64748d]">{!! \App\Support\HumanDate::html($entry->created_at) !!}</span>
                                            </div>
                                            @auth
                                                @if ($entry->author_user_id === auth()->id() || $entry->profile_user_id === auth()->id() || auth()->user()->canModerate())
                                                    <form method="POST" action="{{ route('members.guestbook.destroy', $entry) }}" class="inline">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="text-[12px] text-[#95a4ba] hover:text-[#be123c] bg-transparent border-0 cursor-pointer" title="Löschen">✕</button>
                                                    </form>
                                                @endif
                                            @endauth
                                        </div>
                                        <div class="mt-1 text-[14px] text-[#273951] leading-relaxed">{!! \App\Support\BbCode::render($entry->body) !!}</div>
                                    </div>
                                </div>
                            @empty
                                <div class="px-5 py-8 text-center text-[13.5px] text-[#64748d]">
                                    Noch keine Einträge im Gästebuch. Sei der Erste!
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <script>
        (function () {
            document.addEventListener('click', function (e) {
                document.querySelectorAll('details.ov1-profile-more-menu[open]').forEach(function (menu) {
                    if (!menu.contains(e.target)) menu.removeAttribute('open');
                });
            });
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape') return;
                document.querySelectorAll('details.ov1-profile-more-menu[open]').forEach(function (menu) {
                    var sum = menu.querySelector('summary');
                    menu.removeAttribute('open');
                    if (sum) {
                        try { sum.focus({ preventScroll: true }); } catch (err) { sum.focus(); }
                    }
                });
            });
        })();
    </script>
@endsection

@section('content')
    <div class="space-y-4">
        <h1 class="text-[22px] font-semibold">Profil von {{ $user->name }}</h1>
        <p class="text-[13.5px] text-[#50617a]">Beiträge: {{ $user->posts_count }} · Themen: {{ $threadsCount }} · Bedankungen: {{ $thanksReceivedCount }}</p>
        <div class="space-y-2">
            @foreach ($recentPosts as $p)
                @if ($p->thread)
                    <div class="p-3 bg-white border border-[#e5edf5] rounded-[6px]">
                        <a href="{{ $p->permalinkUrl() }}" class="font-semibold text-[#00a6f4]">{{ $p->thread->title }}</a>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
@endsection
