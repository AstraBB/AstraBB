@extends('layouts.astra')

@section('title', 'Statistiken – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    @php
        $maxPosterPosts = max(1, (int) ($topPosters->max('posts_count') ?? 1));
        $maxViews = max(1, (int) ($mostViewedThreads->max('views_count') ?? 1));
        $maxReplies = max(1, (int) ($mostRepliedThreads->max('replies_count') ?? 1));
        $circumference = 2 * pi() * 42;
    @endphp

    {{-- Top KPI Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
        <div class="obb-surface border border-[var(--obb-border-outer)] p-3">
            <div class="text-[10px] uppercase tracking-wider opacity-70 font-bold">Mitglieder</div>
            <div class="text-[22px] font-bold mt-0.5">{{ number_format($totals['users'], 0, ',', '.') }}</div>
            <div class="text-[10px] opacity-75">{{ $totals['online'] }} gerade online</div>
        </div>
        <div class="obb-surface border border-[var(--obb-border-outer)] p-3">
            <div class="text-[10px] uppercase tracking-wider opacity-70 font-bold">Beiträge</div>
            <div class="text-[22px] font-bold mt-0.5">{{ number_format($totals['posts'], 0, ',', '.') }}</div>
            <div class="text-[10px] opacity-75">+{{ number_format($totals['posts_7d'], 0, ',', '.') }} letzte 7 Tage</div>
        </div>
        <div class="obb-surface border border-[var(--obb-border-outer)] p-3">
            <div class="text-[10px] uppercase tracking-wider opacity-70 font-bold">Themen</div>
            <div class="text-[22px] font-bold mt-0.5">{{ number_format($totals['threads'], 0, ',', '.') }}</div>
            <div class="text-[10px] opacity-75">in {{ $totals['boards'] }} Foren</div>
        </div>
        <div class="obb-surface border border-[var(--obb-border-outer)] p-3">
            <div class="text-[10px] uppercase tracking-wider opacity-70 font-bold">Aufrufe</div>
            <div class="text-[22px] font-bold mt-0.5">{{ number_format($totals['views'], 0, ',', '.') }}</div>
            <div class="text-[10px] opacity-75">Gesamt-Hits</div>
        </div>
        <div class="obb-surface border border-[var(--obb-border-outer)] p-3">
            <div class="text-[10px] uppercase tracking-wider opacity-70 font-bold">Ø / Mitglied</div>
            <div class="text-[22px] font-bold mt-0.5">{{ number_format($totals['avg_posts_per_user'], 1, ',', '.') }}</div>
            <div class="text-[10px] opacity-75">Beiträge</div>
        </div>
        <div class="obb-surface border border-[var(--obb-border-outer)] p-3">
            <div class="text-[10px] uppercase tracking-wider opacity-70 font-bold">Peak-Uhrzeit</div>
            <div class="text-[22px] font-bold mt-0.5">{{ (! empty($hasEnoughPeakData) && $peakHour !== null) ? str_pad((string) $peakHour, 2, '0', STR_PAD_LEFT).':00' : '–' }}</div>
            <div class="text-[10px] opacity-75">{{ (! empty($hasEnoughPeakData) && $peakHour !== null) ? 'Aktivste Stunde' : 'Mind. '.($minPeakHourPosts ?? 10).' Beiträge nötig' }}</div>
        </div>
    </div>

    {{-- Row 1: 30-Day Activity Bar Chart + Donut Board Distribution --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        {{-- 30-Day Activity Graph --}}
        <div class="lg:col-span-2 obb-surface border border-[var(--obb-border-outer)] overflow-hidden">
            <div class="obb-tabletitle px-3 py-2 flex items-center justify-between">
                <span>Aktivität der letzten 30 Tage</span>
                <span class="text-[10px] font-normal opacity-85">{{ number_format($totals['posts_30d'], 0, ',', '.') }} Beiträge</span>
            </div>
            <div class="p-4">
                <div class="h-44 flex items-end gap-1 pt-2 border-b border-[var(--obb-border-inner)]">
                    @foreach ($dailyActivity as $day)
                        @php $hPct = $day['count'] > 0 ? max(8, round(($day['count'] / $maxDaily) * 100)) : 3; @endphp
                        <div class="flex-1 h-full flex flex-col justify-end group relative" title="{{ $day['full'] }}: {{ $day['count'] }} Beiträge">
                            <div
                                class="w-full rounded-t-[2px] transition-all {{ $day['count'] > 0 ? 'bg-[#00a6f4] group-hover:bg-[#00bcff]' : 'bg-[var(--obb-border-inner)] opacity-50' }}"
                                style="height: {{ $hPct }}%;"
                            ></div>
                        </div>
                    @endforeach
                </div>
                <div class="flex items-center justify-between text-[10px] opacity-70 mt-1.5">
                    @php $fLast = max(0, count($dailyActivity) - 1); @endphp
                    <span>{{ $dailyActivity[0]['date'] ?? '' }}</span>
                    <span>{{ $dailyActivity[(int) floor($fLast / 2)]['date'] ?? '' }}</span>
                    <span>{{ $dailyActivity[$fLast]['date'] ?? '' }} (Heute)</span>
                </div>
            </div>
        </div>

        {{-- Board Distribution Donut --}}
        <div class="obb-surface border border-[var(--obb-border-outer)] overflow-hidden">
            <div class="obb-tabletitle px-3 py-2">Beiträge nach Foren</div>
            <div class="p-4 flex flex-col items-center gap-3">
                <div class="relative w-32 h-32">
                    <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90">
                        <circle cx="50" cy="50" r="42" fill="none" stroke="var(--obb-border-inner)" stroke-width="12"/>
                        @php $offset = 0; @endphp
                        @foreach ($boardDistribution as $slice)
                            @php
                                $dash = ($slice['pct'] / 100) * $circumference;
                            @endphp
                            <circle
                                cx="50"
                                cy="50"
                                r="42"
                                fill="none"
                                stroke="{{ $slice['color'] }}"
                                stroke-width="12"
                                stroke-dasharray="{{ $dash }} {{ $circumference }}"
                                stroke-dashoffset="-{{ $offset }}"
                            >
                                <title>{{ $slice['label'] }}: {{ $slice['count'] }} ({{ $slice['pct'] }}%)</title>
                            </circle>
                            @php $offset += $dash; @endphp
                        @endforeach
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-[16px] font-bold leading-none">{{ number_format($totals['posts'], 0, ',', '.') }}</span>
                        <span class="text-[9px] uppercase opacity-70 mt-0.5">Beiträge</span>
                    </div>
                </div>

                <div class="w-full space-y-1.5 text-[11px]">
                    @foreach ($boardDistribution as $slice)
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ $slice['url'] }}" class="flex items-center gap-2 min-w-0 truncate hover:underline">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $slice['color'] }}"></span>
                                <span class="truncate">{{ $slice['label'] }}</span>
                            </a>
                            <span class="font-mono text-[10.5px] opacity-80 shrink-0">{{ $slice['pct'] }}%</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Row 2: Hourly Rhythm (24h) + Weekday Distribution --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        <div class="lg:col-span-2 obb-surface border border-[var(--obb-border-outer)] overflow-hidden">
            <div class="obb-tabletitle px-3 py-2 flex items-center justify-between">
                <span>Uhrzeit-Rhythmus (0–23 Uhr)</span>
                <span class="text-[10px] font-normal opacity-85">{{ (! empty($hasEnoughPeakData) && $peakHour !== null) ? 'Peak um '.str_pad((string) $peakHour, 2, '0', STR_PAD_LEFT).':00 Uhr' : 'Mind. '.($minPeakHourPosts ?? 10).' Beiträge nötig' }}</span>
            </div>
            <div class="p-4">
                <div class="h-32 flex items-end gap-1 border-b border-[var(--obb-border-inner)]">
                    @foreach ($hourlyCounts as $hour => $cnt)
                        @php $hPct = $cnt > 0 ? max(8, round(($cnt / $maxHourly) * 100)) : 3; @endphp
                        <div class="flex-1 h-full flex flex-col justify-end" title="{{ str_pad((string) $hour, 2, '0', STR_PAD_LEFT) }}:00 Uhr: {{ $cnt }} Beiträge">
                            <div
                                class="w-full rounded-t-[2px] {{ $hour === $peakHour ? 'bg-[#00bcff]' : ($cnt > 0 ? 'bg-[#38bdf8]' : 'bg-[var(--obb-border-inner)] opacity-50') }}"
                                style="height: {{ $hPct }}%;"
                            ></div>
                        </div>
                    @endforeach
                </div>
                <div class="flex items-center justify-between text-[10px] opacity-70 mt-1.5 font-mono">
                    <span>00:00</span>
                    <span>06:00</span>
                    <span>12:00</span>
                    <span>18:00</span>
                    <span>23:00</span>
                </div>
            </div>
        </div>

        <div class="obb-surface border border-[var(--obb-border-outer)] overflow-hidden">
            <div class="obb-tabletitle px-3 py-2">Wochentage</div>
            <div class="p-4 space-y-2">
                @foreach ($weekdayActivity as $wd)
                    <div class="flex items-center gap-2 text-[11px]">
                        <span class="w-6 font-mono font-bold opacity-80">{{ $wd['label'] }}</span>
                        <div class="flex-1 h-2.5 rounded-full bg-[var(--obb-border-inner)]/50 overflow-hidden">
                            <div class="h-full rounded-full bg-[#00a6f4]" style="width: {{ max(3, $wd['pct']) }}%"></div>
                        </div>
                        <span class="w-10 text-right font-mono text-[10.5px] opacity-80">{{ $wd['count'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Row 3: Visual Top Posters + Hot Threads --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        {{-- Top Posters with Avatars & Proportional Bars --}}
        <div class="obb-surface border border-[var(--obb-border-outer)] overflow-hidden">
            <div class="obb-tabletitle px-3 py-2">Top-Poster</div>
            <div class="p-4 space-y-2.5">
                @foreach ($topPosters as $idx => $u)
                    @php
                        $pct = round(($u->posts_count / $maxPosterPosts) * 100, 1);
                        $uAvatar = $u->resolvedAvatarUrl();
                    @endphp
                    <div class="flex items-center gap-2.5">
                        <span class="w-5 text-center font-mono text-[11px] font-bold opacity-70">#{{ $idx + 1 }}</span>
                        @if ($uAvatar)
                            <img src="{{ $uAvatar }}" alt="{{ $u->name }}" class="w-7 h-7 rounded-full object-cover border border-[var(--obb-border-inner)] shrink-0">
                        @else
                            <span class="w-7 h-7 rounded-full obb-tabletitle flex items-center justify-center text-[10px] font-bold shrink-0">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                        @endif
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between text-[12px] gap-2">
                                <a href="{{ route('members.show', $u) }}" class="font-bold truncate hover:underline" style="color: {{ $u->group?->badge_color ?? 'inherit' }}">{{ $u->name }}</a>
                                <span class="font-mono text-[11px] opacity-80 shrink-0">{{ number_format($u->posts_count, 0, ',', '.') }}</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-[var(--obb-border-inner)]/50 overflow-hidden mt-1">
                                <div class="h-full rounded-full bg-[#00a6f4]" style="width: {{ max(4, $pct) }}%"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Most Viewed & Replied Threads --}}
        <div class="space-y-3">
            <div class="obb-surface border border-[var(--obb-border-outer)] overflow-hidden">
                <div class="obb-tabletitle px-3 py-2">Meistgelesene Themen</div>
                <div class="p-4 space-y-2.5">
                    @foreach ($mostViewedThreads as $t)
                        @php $pct = round(($t->views_count / $maxViews) * 100, 1); @endphp
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[12px]">
                                <a href="{{ route('forum.thread', $t) }}" class="font-bold truncate hover:underline">{{ $t->title }}</a>
                                <span class="font-mono text-[11px] opacity-80 shrink-0">{{ number_format($t->views_count, 0, ',', '.') }} Hits</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-[var(--obb-border-inner)]/50 overflow-hidden mt-1">
                                <div class="h-full rounded-full bg-[#0ea5e9]" style="width: {{ max(4, $pct) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="obb-surface border border-[var(--obb-border-outer)] overflow-hidden">
                <div class="obb-tabletitle px-3 py-2">Heißeste Diskussionen (Antworten)</div>
                <div class="p-4 space-y-2.5">
                    @foreach ($mostRepliedThreads as $t)
                        @php $pct = round(($t->replies_count / $maxReplies) * 100, 1); @endphp
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[12px]">
                                <a href="{{ route('forum.thread', $t) }}" class="font-bold truncate hover:underline">{{ $t->title }}</a>
                                <span class="font-mono text-[11px] opacity-80 shrink-0">{{ number_format($t->replies_count, 0, ',', '.') }} Antw.</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-[var(--obb-border-inner)]/50 overflow-hidden mt-1">
                                <div class="h-full rounded-full bg-[#00bcff]" style="width: {{ max(4, $pct) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
