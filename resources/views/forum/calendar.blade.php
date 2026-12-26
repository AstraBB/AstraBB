@extends('layouts.astra')

@section('title', 'Kalender – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $monthNames = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
        $weekdayNames = [1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag'];
        $startDayOfWeek = (int) $current->dayOfWeekIso; // 1 = Mon .. 7 = Sun
        $daysInMonth = $current->daysInMonth;

        $agendaDays = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dayEvs = $events->get($d, collect());
            $dayBds = $birthdays->get($d, collect());
            if ($dayEvs->isNotEmpty() || $dayBds->isNotEmpty()) {
                $dateObj = $current->copy()->day($d);
                $agendaDays[] = [
                    'day' => $d,
                    'date' => $dateObj,
                    'weekday' => $weekdayNames[(int) $dateObj->dayOfWeekIso] ?? '',
                    'is_weekend' => in_array((int) $dateObj->dayOfWeekIso, [6, 7], true),
                    'is_today' => $current->year === (int) now()->year && $current->month === (int) now()->month && $d === (int) now()->day,
                    'events' => $dayEvs,
                    'birthdays' => $dayBds,
                ];
            }
        }
    @endphp

    <x-page-header
        :title="'Kalender – '.$monthNames[$current->month].' '.$current->year"
        subtitle="Community-Events, Termine und Geburtstage im Überblick."
    >
        <x-slot:actions>
            <a href="{{ route('calendar.index', ['year' => $prev->year, 'month' => $prev->month]) }}" class="ov1-btn-quiet ov1-btn-sm">‹ {{ $monthNames[$prev->month] }}</a>
            <a href="{{ route('calendar.index') }}" class="ov1-btn-secondary ov1-btn-sm">Heute</a>
            <a href="{{ route('calendar.index', ['year' => $next->year, 'month' => $next->month]) }}" class="ov1-btn-quiet ov1-btn-sm">{{ $monthNames[$next->month] }} ›</a>
        </x-slot:actions>
    </x-page-header>

    <section class="space-y-4 sm:space-y-5">
        {{-- View Toggle Bar (Mobile defaults to Chronologische Liste, Desktop defaults to Monatsraster) --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="text-[13px] text-[#50617a]">
                {{ count($agendaDays) }} {{ count($agendaDays) === 1 ? 'Tag' : 'Tage' }} mit Terminen oder Geburtstagen im {{ $monthNames[$current->month] }}
            </div>

            <div class="inline-flex items-center rounded-[5px] border border-[#e5edf5] bg-white p-0.5" role="group" aria-label="Kalenderansicht wechseln">
                <button
                    type="button"
                    id="obb-cal-btn-agenda"
                    onclick="window.obbSetCalendarView('agenda')"
                    aria-pressed="false"
                    class="px-3 h-[30px] rounded-[4px] text-[12.5px] font-medium cursor-pointer transition-colors border-0"
                >Monatsliste</button>
                <button
                    type="button"
                    id="obb-cal-btn-grid"
                    onclick="window.obbSetCalendarView('grid')"
                    aria-pressed="false"
                    class="px-3 h-[30px] rounded-[4px] text-[12.5px] font-medium cursor-pointer transition-colors border-0"
                >Monatsraster</button>
            </div>
        </div>

        {{-- 1. Chronological Monthly Agenda List (Default on < md, zero horizontal scroll, weekend & multi-entry friendly!) --}}
        <div id="obb-cal-agenda" class="md:hidden space-y-3">
            @forelse ($agendaDays as $item)
                <article class="rounded-[6px] bg-white border {{ $item['is_today'] ? 'border-[#00a6f4]' : 'border-[#e5edf5]' }} overflow-hidden">
                    <header class="ov1-cat-header px-4 py-2.5 border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 min-w-0">
                            <span class="text-[14px] font-semibold text-[#061b31]">
                                {{ $item['weekday'] }}, {{ $item['date']->format('d.m.Y') }}
                            </span>
                            @if ($item['is_today'])
                                <span class="ov1-counter-badge px-2 py-0.5 rounded-full bg-sky-400 text-[#061B31] ov1-mono text-[10px] font-bold">Heute</span>
                            @elseif ($item['is_weekend'])
                                <span class="px-2 py-0.5 rounded-full bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] ov1-mono text-[10px] font-medium">Wochenende</span>
                            @endif
                        </div>
                        <span class="ov1-mono text-[11px] text-[#64748d] shrink-0">
                            {{ $item['events']->count() + $item['birthdays']->count() }} {{ ($item['events']->count() + $item['birthdays']->count()) === 1 ? 'Eintrag' : 'Einträge' }}
                        </span>
                    </header>

                    <div class="divide-y divide-[#edf2f7]">
                        @foreach ($item['birthdays'] as $bUser)
                            <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-[13.5px]">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span role="img" aria-label="Geburtstag" title="Geburtstag" class="shrink-0">🎂</span>
                                    <span class="hidden sm:inline text-[#50617a] shrink-0">Geburtstag:</span>
                                    <a href="{{ route('members.show', $bUser) }}" class="obb-role-text font-semibold hover:underline break-words" style="{{ $bUser->group?->roleCssVars() ?? '' }}">{{ $bUser->name }}</a>
                                </div>
                                @if ($bUser->birthday)
                                    <span class="ov1-mono text-[11.5px] text-[#64748d] shrink-0">{{ $bUser->birthday->age }} Jahre</span>
                                @endif
                            </div>
                        @endforeach

                        @foreach ($item['events'] as $ev)
                            <div class="px-4 py-3 space-y-1">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="text-[14.5px] font-semibold text-[#061b31] leading-snug break-words">{{ $ev->title }}</h3>
                                    @auth
                                        @if ($ev->user_id === auth()->id() || auth()->user()->canModerate())
                                            <div class="flex items-center gap-2 shrink-0">
                                                <button type="button" onclick="document.getElementById('cal-edit-{{ $ev->id }}').classList.toggle('hidden')" class="text-[12px] text-[#0069a8] hover:underline bg-transparent border-0 p-0 cursor-pointer">Bearbeiten</button>
                                                <form method="POST" action="{{ route('calendar.destroy', $ev) }}" class="inline" onsubmit="return confirm('Termin wirklich löschen?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="text-[12px] text-[#d8351e] hover:underline bg-transparent border-0 p-0 cursor-pointer">Löschen</button>
                                                </form>
                                            </div>
                                        @endif
                                    @endauth
                                </div>
                                @auth
                                    @if ($ev->user_id === auth()->id() || auth()->user()->canModerate())
                                        <form id="cal-edit-{{ $ev->id }}" method="POST" action="{{ route('calendar.update', $ev) }}" class="hidden mt-2 p-3 rounded-[5px] bg-[#f8fafd] border border-[#e5edf5] grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-[12.5px]">
                                            @csrf @method('PUT')
                                            <div class="sm:col-span-2">
                                                <label class="block text-[11.5px] font-medium text-[#50617a] mb-0.5">Titel</label>
                                                <input type="text" name="title" value="{{ $ev->title }}" required class="obb-input w-full">
                                            </div>
                                            <div>
                                                <label class="block text-[11.5px] font-medium text-[#50617a] mb-0.5">Startdatum</label>
                                                <input type="date" name="event_date" value="{{ $ev->event_date->toDateString() }}" required class="obb-input w-full">
                                            </div>
                                            <div>
                                                <label class="block text-[11.5px] font-medium text-[#50617a] mb-0.5">Enddatum</label>
                                                <input type="date" name="end_date" value="{{ $ev->end_date?->toDateString() }}" class="obb-input w-full">
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="block text-[11.5px] font-medium text-[#50617a] mb-0.5">Beschreibung</label>
                                                <input type="text" name="description" value="{{ $ev->description }}" class="obb-input w-full">
                                            </div>
                                            <div class="sm:col-span-3 flex justify-end gap-2">
                                                <button type="button" onclick="document.getElementById('cal-edit-{{ $ev->id }}').classList.add('hidden')" class="ov1-btn-secondary ov1-btn-sm">Abbrechen</button>
                                                <button type="submit" class="ov1-btn-primary ov1-btn-sm">Änderungen speichern</button>
                                            </div>
                                        </form>
                                    @endif
                                @endauth
                                @if ($ev->description)
                                    <p class="text-[13.5px] text-[#50617a] leading-relaxed break-words">{{ $ev->description }}</p>
                                @endif
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[12px] text-[#64748d]">
                                    @if ($ev->end_date && $ev->end_date->gt($ev->event_date))
                                        <span>Bis {{ $ev->end_date->format('d.m.Y') }}</span>
                                    @endif
                                    @if (! $ev->is_all_day && $ev->start_time)
                                        <span>{{ $ev->start_time }}@if ($ev->end_time) – {{ $ev->end_time }}@endif Uhr</span>
                                    @endif
                                    @if ($ev->recurrence && $ev->recurrence !== 'none')
                                        <x-status-badge variant="info">{{ match($ev->recurrence) { 'weekly' => 'Wöchentlich', 'monthly' => 'Monatlich', default => 'Jährlich' } }}</x-status-badge>
                                    @endif
                                    @if ($ev->thread && $ev->thread->board && $ev->thread->board->userCan(auth()->user(), 'can_view'))
                                        <a href="{{ route('forum.thread', $ev->thread) }}" class="text-[#0069a8] hover:underline font-medium">Zum Diskussionsthema ›</a>
                                    @endif
                                    @if ($ev->user)
                                        <span>Eingetragen von <a href="{{ route('members.show', $ev->user) }}" class="obb-role-text font-medium hover:underline" style="{{ $ev->user->group?->roleCssVars() ?? '' }}">{{ $ev->user->name }}</a></span>
                                    @endif
                                </div>
                                @auth
                                    @php
                                        $myRsvp = $ev->rsvps->firstWhere('user_id', auth()->id())?->status;
                                        $goingCount = $ev->rsvps->where('status', 'going')->count();
                                        $maybeCount = $ev->rsvps->where('status', 'maybe')->count();
                                    @endphp
                                    <div class="pt-1.5 flex flex-wrap items-center gap-1.5 text-[11.5px]">
                                        @foreach (['going' => 'Zusagen ('.$goingCount.')', 'maybe' => 'Vielleicht ('.$maybeCount.')', 'declined' => 'Absagen'] as $rKey => $rLabel)
                                            <form method="POST" action="{{ route('calendar.rsvp', $ev) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="status" value="{{ $rKey }}">
                                                <button type="submit" class="px-2 py-0.5 rounded-[4px] border cursor-pointer transition-colors {{ $myRsvp === $rKey ? 'bg-[#f0f9ff] border-[#00a6f4] text-[#0069a8] font-semibold' : 'bg-white border-[#dce4ef] text-[#51627A] hover:border-[#00a6f4]' }}">{{ $rLabel }}</button>
                                            </form>
                                        @endforeach
                                    </div>
                                @endauth
                            </div>
                        @endforeach
                    </div>
                </article>
            @empty
                <div class="rounded-[6px] bg-white border border-[#e5edf5] px-5 py-10 text-center text-[14px] text-[#64748d]">
                    Im {{ $monthNames[$current->month] }} {{ $current->year }} sind noch keine Termine oder Geburtstage eingetragen.
                </div>
            @endforelse
        </div>

        {{-- 2. Classic 7-Column Month Grid (Default on >= md, keyboard-scrollable fallback on narrow screens) --}}
        <div id="obb-cal-grid" class="hidden md:block space-y-2">
            <p class="md:hidden text-[12px] text-[#64748d] flex items-center gap-1.5">
                <span aria-hidden="true">↔</span>
                <span>Wochenraster horizontal wischen oder mit den Pfeiltasten scrollen (Montag bis Sonntag).</span>
            </p>
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-x-auto focus:outline-none" tabindex="0" aria-label="Monatsraster {{ $monthNames[$current->month] }} {{ $current->year }}">
                <table class="w-full min-w-[720px] border-collapse">
                    <thead>
                        <tr class="ov1-cat-header border-b border-[#e5edf5] ov1-mono text-[11px] font-semibold uppercase tracking-[0.05em] text-[#50617a]">
                            @foreach (['Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'] as $dayName)
                                <th class="px-2.5 py-2.5 text-left w-1/7 border-r last:border-r-0 border-[#e5edf5]">{{ $dayName }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @php $day = 1; @endphp
                        @while ($day <= $daysInMonth)
                            <tr>
                                @for ($dow = 1; $dow <= 7; $dow++)
                                    @if (($day === 1 && $dow < $startDayOfWeek) || $day > $daysInMonth)
                                        <td class="bg-[#f8fafd] h-28 align-top p-2 border-r last:border-r-0 border-[#edf2f7] opacity-50">&nbsp;</td>
                                    @else
                                        @php
                                            $isToday = $current->year === (int) now()->year && $current->month === (int) now()->month && $day === (int) now()->day;
                                            $isWeekend = in_array($dow, [6, 7], true);
                                            $dayEvents = $events->get($day, collect());
                                            $dayBdays = $birthdays->get($day, collect());
                                        @endphp
                                        <td class="{{ $isToday ? 'bg-[#f0f9ff]/55 ring-1 ring-inset ring-[#00a6f4]' : ($isWeekend ? 'bg-[#fcfdff]' : 'bg-white') }} h-28 align-top p-2 border-r last:border-r-0 border-[#edf2f7] text-[12px]">
                                            <div class="flex items-center justify-between mb-1.5">
                                                <span class="ov1-mono text-[12px] font-semibold {{ $isToday ? 'ov1-counter-badge px-1.5 py-0.5 rounded bg-sky-400 text-[#061B31]' : 'text-[#061b31]' }}">{{ $day }}</span>
                                            </div>

                                            <div class="space-y-1">
                                                @foreach ($dayBdays as $bUser)
                                                    <div class="px-1.5 py-1 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[11.5px] text-[#9a5500] leading-snug">
                                                        🎂 <a href="{{ route('members.show', $bUser) }}" class="font-semibold text-[#9a5500] hover:underline">{{ $bUser->name }}</a>
                                                    </div>
                                                @endforeach

                                                @foreach ($dayEvents as $ev)
                                                    <div class="px-1.5 py-1 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[11.5px] leading-snug">
                                                        <div class="font-semibold text-[#061b31] break-words">{{ $ev->title }}</div>
                                                        @if ($ev->description)
                                                            <div class="text-[#50617a] mt-0.5 break-words">{{ $ev->description }}</div>
                                                        @endif
                                                        @auth
                                                            @if ($ev->user_id === auth()->id() || auth()->user()->canModerate())
                                                                <form method="POST" action="{{ route('calendar.destroy', $ev) }}" class="inline mt-0.5" onsubmit="return confirm('Termin wirklich löschen?')">
                                                                    @csrf @method('DELETE')
                                                                    <button type="submit" class="text-[11px] text-[#d8351e] hover:underline bg-transparent border-0 p-0 cursor-pointer">Löschen</button>
                                                                </form>
                                                            @endif
                                                        @endauth
                                                    </div>
                                                @endforeach
                                            </div>
                                        </td>
                                        @php $day++; @endphp
                                    @endif
                                @endfor
                            </tr>
                        @endwhile
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 3. Create New Event Card for Authenticated Users --}}
        @auth
            <form method="POST" action="{{ route('calendar.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                @csrf
                <div class="ov1-cat-header px-5 py-3 border-b border-[#e5edf5]">
                    <h2 class="text-[15px] font-semibold text-[#061b31]">Neuen Termin eintragen</h2>
                </div>
                <div class="p-5 grid grid-cols-1 md:grid-cols-12 gap-4">
                    @php
                        $isCurrentCalendarMonth = $current->year === (int) now()->year && $current->month === (int) now()->month;
                        $defaultEventDate = old('event_date', $isCurrentCalendarMonth ? now()->toDateString() : '');
                    @endphp
                    <div class="md:col-span-6">
                        <label for="cal-title" class="block text-[13px] font-medium text-[#061b31] mb-1">Titel *</label>
                        <input id="cal-title" type="text" name="title" value="{{ old('title') }}" required class="obb-input w-full" placeholder="z. B. Community-Treffen">
                    </div>
                    <div class="md:col-span-3">
                        <label for="cal-date" class="block text-[13px] font-medium text-[#061b31] mb-1">Startdatum *</label>
                        <input id="cal-date" type="date" name="event_date" value="{{ $defaultEventDate }}" required class="obb-input w-full">
                    </div>
                    <div class="md:col-span-3">
                        <label for="cal-end-date" class="block text-[13px] font-medium text-[#061b31] mb-1">Enddatum (optional)</label>
                        <input id="cal-end-date" type="date" name="end_date" value="{{ old('end_date') }}" class="obb-input w-full">
                    </div>
                    <div class="md:col-span-3">
                        <label for="cal-recurrence" class="block text-[13px] font-medium text-[#061b31] mb-1">Wiederholung</label>
                        <select id="cal-recurrence" name="recurrence" class="obb-input w-full" onchange="document.getElementById('cal-rec-until-wrap').classList.toggle('hidden', this.value === 'none');">
                            <option value="none" @selected(old('recurrence', 'none') === 'none')>Keine</option>
                            <option value="weekly" @selected(old('recurrence') === 'weekly')>Wöchentlich</option>
                            <option value="monthly" @selected(old('recurrence') === 'monthly')>Monatlich</option>
                            <option value="yearly" @selected(old('recurrence') === 'yearly')>Jährlich</option>
                        </select>
                    </div>
                    <div id="cal-rec-until-wrap" class="md:col-span-3 {{ old('recurrence', 'none') === 'none' ? 'hidden' : '' }}">
                        <label for="cal-rec-until" class="block text-[13px] font-medium text-[#061b31] mb-1">Wiederholen bis (optional)</label>
                        <input id="cal-rec-until" type="date" name="recurrence_until" value="{{ old('recurrence_until') }}" class="obb-input w-full">
                    </div>
                    <div class="md:col-span-3">
                        <label for="cal-visibility" class="block text-[13px] font-medium text-[#061b31] mb-1">Sichtbarkeit</label>
                        <select id="cal-visibility" name="visibility" class="obb-input w-full" onchange="document.getElementById('cal-group-wrap').classList.toggle('hidden', this.value !== 'group');">
                            <option value="public" @selected(old('visibility', 'public') === 'public')>Öffentlich</option>
                            <option value="private" @selected(old('visibility') === 'private')>Privat (nur ich)</option>
                            <option value="group" @selected(old('visibility') === 'group')>Nur bestimmte Gruppe</option>
                        </select>
                    </div>
                    <div id="cal-group-wrap" class="md:col-span-3 {{ old('visibility', 'public') !== 'group' ? 'hidden' : '' }}">
                        <label for="cal-group" class="block text-[13px] font-medium text-[#061b31] mb-1">Sichtbar für Gruppe</label>
                        <select id="cal-group" name="user_group_id" class="obb-input w-full">
                            <option value="">— Eigene Gruppe —</option>
                            @foreach (($calendarGroups ?? collect()) as $cg)
                                <option value="{{ $cg->id }}" @selected((string) old('user_group_id') === (string) $cg->id)>{{ $cg->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-7">
                        <label for="cal-desc" class="block text-[13px] font-medium text-[#061b31] mb-1">Beschreibung (optional)</label>
                        <input id="cal-desc" type="text" name="description" value="{{ old('description') }}" class="obb-input w-full" placeholder="Kurze Details zum Termin…">
                    </div>
                    <div class="md:col-span-5">
                        <label for="cal-thread" class="block text-[13px] font-medium text-[#061b31] mb-1">Diskussionsthema verknüpfen (optional)</label>
                        <select id="cal-thread" name="thread_id" class="obb-input w-full">
                            <option value="">— Kein Thema verknüpft —</option>
                            @foreach (($readableThreads ?? collect()) as $rt)
                                <option value="{{ $rt->id }}" @selected((string) old('thread_id') === (string) $rt->id)>
                                    {{ \Illuminate\Support\Str::limit($rt->title, 55) }}@if ($rt->board) ({{ $rt->board->title }})@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-12 flex justify-end">
                        <button type="submit" class="ov1-btn-primary ov1-btn-md">Termin speichern</button>
                    </div>
                </div>
            </form>
        @endauth
    </section>

    <script>
        (function () {
            const agendaEl = document.getElementById('obb-cal-agenda');
            const gridEl = document.getElementById('obb-cal-grid');
            const btnAgenda = document.getElementById('obb-cal-btn-agenda');
            const btnGrid = document.getElementById('obb-cal-btn-grid');

            function applyView(mode) {
                const isAgenda = mode === 'agenda';
                if (agendaEl) {
                    agendaEl.classList.remove('md:hidden', 'hidden');
                    if (!isAgenda) agendaEl.classList.add('hidden');
                }
                if (gridEl) {
                    gridEl.classList.remove('md:block', 'hidden');
                    if (isAgenda) gridEl.classList.add('hidden');
                }
                if (btnAgenda) {
                    btnAgenda.setAttribute('aria-pressed', isAgenda ? 'true' : 'false');
                    btnAgenda.className = 'px-3 h-[30px] rounded-[4px] text-[12.5px] font-semibold cursor-pointer transition-colors border-0 '
                        + (isAgenda ? 'ov1-counter-badge bg-sky-400 text-[#061B31]' : 'bg-transparent text-[#50617a] hover:text-[#061b31]');
                }
                if (btnGrid) {
                    btnGrid.setAttribute('aria-pressed', !isAgenda ? 'true' : 'false');
                    btnGrid.className = 'px-3 h-[30px] rounded-[4px] text-[12.5px] font-semibold cursor-pointer transition-colors border-0 '
                        + (!isAgenda ? 'ov1-counter-badge bg-sky-400 text-[#061B31]' : 'bg-transparent text-[#50617a] hover:text-[#061b31]');
                }
            }

            window.obbSetCalendarView = function (mode) {
                try { sessionStorage.setItem('obb_cal_view', mode); } catch (e) {}
                applyView(mode);
            };

            let initial = window.innerWidth < 768 ? 'agenda' : 'grid';
            try {
                const saved = sessionStorage.getItem('obb_cal_view');
                if (saved === 'agenda' || saved === 'grid') initial = saved;
            } catch (e) {}
            applyView(initial);
        })();
    </script>
@endsection

@section('content')
    @php
        $monthNames = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
        $startDayOfWeek = (int) $current->dayOfWeekIso;
        $daysInMonth = $current->daysInMonth;
    @endphp

    <div class="mb-4 flex items-center justify-between gap-2">
        <h1 class="text-[20px] font-semibold">Kalender – {{ $monthNames[$current->month] }} {{ $current->year }}</h1>
        <div class="flex items-center gap-2">
            <a href="{{ route('calendar.index', ['year' => $prev->year, 'month' => $prev->month]) }}" class="obb-btn">‹ {{ $monthNames[$prev->month] }}</a>
            <a href="{{ route('calendar.index') }}" class="obb-btn">Heute</a>
            <a href="{{ route('calendar.index', ['year' => $next->year, 'month' => $next->month]) }}" class="obb-btn">{{ $monthNames[$next->month] }} ›</a>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="obb-table">
            <thead>
                <tr class="obb-tabletitle">
                    @foreach (['Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'] as $dayName)
                        <th class="px-2 py-1 text-center w-1/7">{{ $dayName }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @php $day = 1; @endphp
                @while ($day <= $daysInMonth)
                    <tr>
                        @for ($dow = 1; $dow <= 7; $dow++)
                            @if (($day === 1 && $dow < $startDayOfWeek) || $day > $daysInMonth)
                                <td class="obb-tableb h-20 align-top p-1 opacity-40">&nbsp;</td>
                            @else
                                @php
                                    $isToday = $current->year === (int) now()->year && $current->month === (int) now()->month && $day === (int) now()->day;
                                    $dayEvents = $events->get($day, collect());
                                    $dayBdays = $birthdays->get($day, collect());
                                @endphp
                                <td class="{{ $isToday ? 'obb-tableb ring-1 ring-inset ring-[#d97706]' : 'obb-tablea' }} h-24 align-top p-1 text-[10px]">
                                    <div class="font-bold {{ $isToday ? 'text-[#d97706]' : '' }} mb-1">{{ $day }}</div>
                                    @foreach ($dayBdays as $bUser)
                                        <div class="px-1 py-0.5 mb-0.5 bg-[#ffe0a8] border border-[#b45309] text-black">
                                            🎂 <a href="{{ route('members.show', $bUser) }}" class="font-bold text-black">{{ $bUser->name }}</a>
                                        </div>
                                    @endforeach
                                    @foreach ($dayEvents as $ev)
                                        <div class="px-1 py-0.5 mb-0.5 obb-surface border border-[var(--obb-border-inner)]">
                                            <div class="font-bold">{{ $ev->title }}</div>
                                            @if ($ev->description)
                                                <div class="opacity-80">{{ $ev->description }}</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                                @php $day++; @endphp
                            @endif
                        @endfor
                    </tr>
                @endwhile
            </tbody>
        </table>
    </div>
@endsection
