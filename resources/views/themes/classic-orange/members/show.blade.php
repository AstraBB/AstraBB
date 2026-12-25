@extends('layouts.astra')

@section('title', 'Profil von '.$user->name.' – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    @php
        $avatar = $user->resolvedAvatarUrl();
        $banner = $user->resolvedBannerUrl();
        $rank = $user->resolvedRank();
        $isTeamRole = $user->group && ($user->is_admin || $user->group->is_team || $user->group->can_access_acp || $user->group->can_moderate);
    @endphp

    {{-- Top Classic Header Bar with Actions --}}
    <table class="obb-table">
        <thead>
            <tr class="obb-tabletitle">
                <th class="px-2 py-1 text-left">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span>Profil von {{ $user->name }}</span>
                        <div class="flex flex-wrap items-center gap-1 font-normal">
                            @auth
                                @if (auth()->id() === $user->id)
                                    <a href="{{ route('ucp.index') }}" class="obb-btn">Profil bearbeiten</a>
                                @else
                                    @if ($obbFeatures['pm'])
                                        <a href="{{ route('pm.create', ['to' => $user->name]) }}" class="obb-btn">PN senden</a>
                                    @endif
                                    <form method="POST" action="{{ route('members.ignore', $user) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="obb-btn">{{ $isIgnored ? 'Nicht mehr ignorieren' : 'Ignorieren' }}</button>
                                    </form>
                                @endif
                            @endauth
                            <a href="{{ route('search.index', ['author' => $user->name]) }}" class="obb-btn">Alle Beiträge</a>
                        </div>
                    </div>
                </th>
            </tr>
        </thead>
        @if ($banner)
            <tbody>
                <tr class="obb-tableb">
                    <td class="p-1.5">
                        <div class="h-28 sm:h-36 w-full border border-[var(--obb-border-inner)] bg-cover bg-center" style="background-image: url('{{ e($banner) }}');"></div>
                    </td>
                </tr>
            </tbody>
        @endif
    </table>

    {{-- Classic 2-Column 2005 Profile Split --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-start">
        {{-- Left Column: Avatar, Group/Rank, Stats, Profildaten & Awards --}}
        <div class="lg:col-span-4 space-y-2.5">
            <table class="obb-table">
                <thead>
                    <tr class="obb-tabletitle">
                        <th colspan="2" class="px-2 py-1 text-left">Benutzerinformationen</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="obb-tablea">
                        <td colspan="2" class="p-3 text-center">
                            <div class="flex flex-col items-center gap-1.5">
                                @if ($avatar)
                                    <img src="{{ $avatar }}" alt="{{ $user->name }}" class="w-24 h-24 object-cover border border-[var(--obb-border-outer)] bg-white p-0.5">
                                @else
                                    <span class="w-24 h-24 border border-[var(--obb-border-outer)] obb-tableb text-[28px] font-bold flex items-center justify-center">
                                        {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                                    </span>
                                @endif

                                <div class="text-[13px] font-bold" style="color: {{ $user->group?->badge_color ?? 'inherit' }}">
                                    {{ $user->name }}
                                </div>

                                @if ($isTeamRole)
                                    <span class="obb-role-badge font-bold" style="{{ $user->group->roleCssVars() }}">
                                        {{ $user->group->resolvedSingularTitle() }}
                                    </span>
                                @elseif ($rank)
                                    <div class="text-[11px]">
                                        <span>{{ $user->custom_title ?: $rank['title'] }}</span>
                                        <span class="text-[#c97a00] ml-1" aria-label="{{ $rank['stars'] }} Sterne">@for ($s = 0; $s < $rank['stars']; $s++)&#9733;@endfor</span>
                                    </div>
                                @endif

                                @if ($isTeamRole && $user->custom_title)
                                    <div class="text-[10px] opacity-80">{{ $user->custom_title }}</div>
                                @endif

                                <div class="text-[10px]">
                                    Status:
                                    @if ($user->isOnline())
                                        <strong class="text-[#007700]">Gerade online</strong>
                                    @elseif ($user->last_activity_at)
                                        <span>Zuletzt aktiv {!! \App\Support\HumanDate::html($user->last_activity_at) !!}</span>
                                    @else
                                        <span>Offline</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr class="obb-tablecat">
                        <td colspan="2" class="px-2 py-0.5 text-[10px]">Statistik</td>
                    </tr>
                    <tr class="obb-tablea">
                        <td class="px-2 py-1 font-bold w-1/2">Mitglied seit:</td>
                        <td class="px-2 py-1">{{ $user->created_at->format('d.m.Y') }}</td>
                    </tr>
                    <tr class="obb-tableb">
                        <td class="px-2 py-1 font-bold">Beiträge:</td>
                        <td class="px-2 py-1"><strong>{{ number_format($user->posts_count, 0, ',', '.') }}</strong> <span class="text-[10px] opacity-75">(Ø {{ $postsPerDay }}/Tag)</span></td>
                    </tr>
                    <tr class="obb-tablea">
                        <td class="px-2 py-1 font-bold">Themen gestartet:</td>
                        <td class="px-2 py-1">{{ number_format($threadsCount, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="obb-tableb">
                        <td class="px-2 py-1 font-bold">Bedankungen:</td>
                        <td class="px-2 py-1">{{ number_format($thanksReceivedCount, 0, ',', '.') }} erhalten ({{ number_format($thanksGivenCount ?? 0, 0, ',', '.') }}× vergeben)</td>
                    </tr>

                    @php
                        $hasProfileMeta = $user->location || $user->homepage || ($user->birthday && ($obbFeatures['birthdays'] ?? true)) || $user->show_email || collect($customFields)->contains(fn ($cf) => !empty($user->custom_fields[$cf->slug] ?? null));
                    @endphp
                    @if ($hasProfileMeta)
                        <tr class="obb-tablecat">
                            <td colspan="2" class="px-2 py-0.5 text-[10px]">Profildaten</td>
                        </tr>
                        @if ($user->location)
                            <tr class="obb-tablea">
                                <td class="px-2 py-1 font-bold">Herkunft:</td>
                                <td class="px-2 py-1">{{ $user->location }}</td>
                            </tr>
                        @endif
                        @if ($user->homepage)
                            <tr class="obb-tableb">
                                <td class="px-2 py-1 font-bold">Website:</td>
                                <td class="px-2 py-1 truncate"><a href="{{ $user->homepage }}" target="_blank" rel="noopener noreferrer" class="underline">{{ parse_url($user->homepage, PHP_URL_HOST) ?: $user->homepage }}</a></td>
                            </tr>
                        @endif
                        @if ($user->birthday && ($obbFeatures['birthdays'] ?? true))
                            <tr class="obb-tablea">
                                <td class="px-2 py-1 font-bold">Geburtstag:</td>
                                <td class="px-2 py-1">{{ $user->birthday->format('d.m.Y') }} ({{ $user->birthday->age }})</td>
                            </tr>
                        @endif
                        @if ($user->show_email)
                            <tr class="obb-tableb">
                                <td class="px-2 py-1 font-bold">E-Mail:</td>
                                <td class="px-2 py-1">{{ $user->email }}</td>
                            </tr>
                        @endif
                        @foreach ($customFields as $cf)
                            @php $val = $user->custom_fields[$cf->slug] ?? null; @endphp
                            @if (!empty($val))
                                <tr class="{{ $loop->even ? 'obb-tableb' : 'obb-tablea' }}">
                                    <td class="px-2 py-1 font-bold">{{ $cf->name }}:</td>
                                    <td class="px-2 py-1 break-words">
                                        @if ($cf->type === 'url' && preg_match('#^https?://#i', $val))
                                            <a href="{{ $val }}" target="_blank" rel="noopener noreferrer" class="underline">{{ parse_url($val, PHP_URL_HOST) ?: $val }}</a>
                                        @else
                                            {{ $val }}
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    @endif
                </tbody>
            </table>

            @if (!empty($awards))
                <table class="obb-table">
                    <thead>
                        <tr class="obb-tabletitle">
                            <th class="px-2 py-1 text-left">Auszeichnungen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($awards as $aw)
                            <tr class="{{ $loop->even ? 'obb-tableb' : 'obb-tablea' }}">
                                <td class="px-2 py-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="w-5 h-5 flex items-center justify-center text-white text-[10px] font-bold border border-[#333] shrink-0" style="background-color: {{ $aw['color'] }};">★</span>
                                        <div>
                                            <div class="font-bold">{{ $aw['label'] }}</div>
                                            <div class="text-[10px] opacity-80">{{ $aw['desc'] }}</div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        {{-- Right Column: Über mich, Signatur, Letzte Beiträge, Gästebuch --}}
        <div class="lg:col-span-8 space-y-2.5">
            @if ($user->bio)
                <table class="obb-table">
                    <thead>
                        <tr class="obb-tabletitle">
                            <th class="px-2 py-1 text-left">Über {{ $user->name }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="obb-tablea">
                            <td class="px-2.5 py-2 whitespace-pre-line leading-relaxed">{{ $user->bio }}</td>
                        </tr>
                    </tbody>
                </table>
            @endif

            @if ($user->signature)
                <table class="obb-table">
                    <thead>
                        <tr class="obb-tabletitle">
                            <th class="px-2 py-1 text-left">Signatur</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="obb-tablea">
                            <td class="px-2.5 py-2 leading-relaxed">{!! \App\Support\BbCode::render($user->signature) !!}</td>
                        </tr>
                    </tbody>
                </table>
            @endif

            {{-- Letzte Beiträge --}}
            <table class="obb-table">
                <thead>
                    <tr class="obb-tabletitle">
                        <th class="px-2 py-1 text-left">
                            <div class="flex items-center justify-between gap-2">
                                <span>Letzte Beiträge</span>
                                <a href="{{ route('search.index', ['author' => $user->name]) }}" class="font-normal text-[10px] underline">Alle anzeigen &raquo;</a>
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentPosts as $p)
                        @if ($p->thread)
                            <tr class="{{ $loop->even ? 'obb-tableb' : 'obb-tablea' }}">
                                <td class="px-2.5 py-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <a href="{{ $p->permalinkUrl() }}" class="font-bold">{{ $p->thread->title }}</a>
                                        <span class="text-[10px] opacity-80">{!! \App\Support\HumanDate::html($p->created_at) !!}</span>
                                    </div>
                                    <div class="text-[10px] opacity-85 mt-0.5">{{ \App\Support\BbCode::plainExcerpt($p->body, 170) }}</div>
                                    @if ($p->thread->board)
                                        <div class="text-[10px] opacity-70 mt-0.5">Forum: {{ $p->thread->board->title }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr class="obb-tablea">
                            <td class="px-2.5 py-3 text-center opacity-75">Noch keine Beiträge verfasst.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Classic 2005 Gästebuch --}}
            @if ($user->guestbook_enabled)
                <table id="guestbook" class="obb-table">
                    <thead>
                        <tr class="obb-tabletitle">
                            <th colspan="2" class="px-2 py-1 text-left">
                                Gästebuch von {{ $user->name }} ({{ $guestbookEntries->count() }} Einträge)
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @auth
                            <tr class="obb-tableb">
                                <td colspan="2" class="p-2">
                                    <form method="POST" action="{{ route('members.guestbook.store', $user) }}" class="space-y-1.5">
                                        @csrf
                                        <textarea name="body" rows="2" required maxlength="1000" placeholder="Gästebucheintrag für {{ $user->name }} schreiben..." class="obb-input w-full"></textarea>
                                        <div class="text-right">
                                            <button type="submit" class="obb-btn">Eintrag speichern</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endauth

                        @forelse ($guestbookEntries as $entry)
                            <tr class="{{ $loop->even ? 'obb-tableb' : 'obb-tablea' }}">
                                <td class="w-36 px-2 py-2 align-top">
                                    <a href="{{ route('members.show', $entry->author) }}" class="font-bold" style="color: {{ $entry->author->group?->badge_color ?? 'inherit' }}">
                                        {{ $entry->author->name }}
                                    </a>
                                    <div class="text-[10px] opacity-75 mt-0.5">{!! \App\Support\HumanDate::html($entry->created_at) !!}</div>
                                </td>
                                <td class="px-2.5 py-2 align-top">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="leading-relaxed min-w-0 flex-1">{!! \App\Support\BbCode::render($entry->body) !!}</div>
                                        @auth
                                            @if ($entry->author_user_id === auth()->id() || $entry->profile_user_id === auth()->id() || auth()->user()->canModerate())
                                                <form method="POST" action="{{ route('members.guestbook.destroy', $entry) }}" class="inline shrink-0">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="text-[10px] text-[#990000] bg-transparent border-0 cursor-pointer p-0" title="Löschen">[x]</button>
                                                </form>
                                            @endif
                                        @endauth
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="obb-tablea">
                                <td colspan="2" class="px-2.5 py-3 text-center opacity-75">Noch keine Einträge im Gästebuch vorhanden.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>
    </div>
@endsection
