@extends('layouts.astra')

@section('title', 'Statistik – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $circumference = 2 * pi() * 40;

        // Build SVG Area/Line Chart coordinates for 30-day activity (viewBox 600 x 170)
        $svgW = 600;
        $svgH = 160;
        $padX = 8;
        $padTop = 14;
        $padBottom = 10;
        $plotW = $svgW - $padX * 2;
        $plotH = $svgH - $padTop - $padBottom;
        $countDays = max(2, count($dailyActivity));
        $points = [];
        foreach ($dailyActivity as $i => $day) {
            $x = $padX + ($i / ($countDays - 1)) * $plotW;
            $y = $padTop + $plotH - ($day['count'] / $maxDaily) * $plotH;
            $points[] = [
                'x' => round($x, 1),
                'y' => round($y, 1),
                'day' => $day,
            ];
        }
        $linePath = collect($points)->map(fn ($p, $i) => ($i === 0 ? 'M' : 'L').$p['x'].','.$p['y'])->implode(' ');
        $areaPath = $linePath.' L'.$points[count($points) - 1]['x'].','.($padTop + $plotH).' L'.$points[0]['x'].','.($padTop + $plotH).' Z';

        // Top 3 Podium + Rest
        $podiumFirst = $topPosters->get(0);
        $podiumSecond = $topPosters->get(1);
        $podiumThird = $topPosters->get(2);
        $otherPosters = $topPosters->slice(3)->values();
        $podiumOrder = collect([
            ['rank' => 2, 'user' => $podiumSecond, 'ring' => '#cbd5e1', 'badgeBg' => '#f1f5f9', 'badgeText' => '#475569', 'elevated' => false],
            ['rank' => 1, 'user' => $podiumFirst, 'ring' => '#f9b900', 'badgeBg' => '#fff2d8', 'badgeText' => '#925800', 'elevated' => true],
            ['rank' => 3, 'user' => $podiumThird, 'ring' => '#fdba74', 'badgeBg' => '#ffe5da', 'badgeText' => '#c2410c', 'elevated' => false],
        ])->filter(fn ($slot) => $slot['user'] !== null);
    @endphp

    {{-- 1. Boxless Analytics Header --}}
    <section class="px-1 pt-2 pb-1 flex flex-wrap items-end justify-between gap-4 ov1-page-header">
        <div>
            <h1 class="text-[26px] sm:text-[30px] font-semibold tracking-[-0.025em] leading-[1.12] text-[#061b31]">
                Das Forum in Zahlen
            </h1>
            <p class="text-[14px] text-[#50617a] mt-1.5">
                Einblicke in Aktivität, beliebte Themen, Top-Mitglieder und die Entwicklung unserer Community.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-[5px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#08734d] ov1-num text-[12px] font-medium">
            <span class="w-2 h-2 rounded-full bg-[#00b261]" aria-hidden="true"></span>
            <span>{{ $totals['online'] }} {{ $totals['online'] === 1 ? 'Mitglied' : 'Mitglieder' }} gerade aktiv</span>
        </div>
    </section>

    {{-- 6-Column Architectural KPI Strip Card --}}
    <section class="rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 divide-y sm:divide-y-0 divide-dashed divide-[#e5edf5]">
            <div class="px-5 py-4 border-r border-dashed border-[#e5edf5]">
                <div class="text-[12px] text-[#64748d]">Beiträge gesamt</div>
                <div class="text-[26px] font-medium tracking-[-0.03em] text-[#061b31] ov1-num mt-0.5">{{ number_format($totals['posts'], 0, ',', '.') }}</div>
                <div class="ov1-num text-[12px] text-[#08734d] mt-0.5">+{{ number_format($totals['posts_7d'], 0, ',', '.') }} (7 Tage)</div>
            </div>
            <div class="px-5 py-4 sm:border-r border-dashed border-[#e5edf5]">
                <div class="text-[12px] text-[#64748d]">Themen</div>
                <div class="text-[26px] font-medium tracking-[-0.03em] text-[#061b31] ov1-num mt-0.5">{{ number_format($totals['threads'], 0, ',', '.') }}</div>
                <div class="ov1-num text-[12px] text-[#64748d] mt-0.5">{{ $totals['boards'] }} {{ $totals['boards'] === 1 ? 'Forum' : 'Foren' }} insgesamt</div>
            </div>
            <div class="px-5 py-4 border-r border-dashed border-[#e5edf5]">
                <div class="text-[12px] text-[#64748d]">Mitglieder</div>
                <div class="text-[26px] font-medium tracking-[-0.03em] text-[#061b31] ov1-num mt-0.5">{{ number_format($totals['users'], 0, ',', '.') }}</div>
                <div class="ov1-num text-[12px] text-[#0069a8] mt-0.5">Ø {{ number_format($totals['avg_posts_per_user'], 1, ',', '.') }} Beitr./Mitglied</div>
            </div>
            <div class="px-5 py-4 lg:border-r border-dashed border-[#e5edf5]">
                <div class="text-[12px] text-[#64748d]">Themenaufrufe</div>
                <div class="text-[26px] font-medium tracking-[-0.03em] text-[#061b31] ov1-num mt-0.5">{{ number_format($totals['views'], 0, ',', '.') }}</div>
                <div class="text-[12px] text-[#64748d] mt-0.5">Gesamte Aufrufe</div>
            </div>
            <div class="px-5 py-4 border-r border-dashed border-[#e5edf5]">
                <div class="text-[12px] text-[#64748d]">Ø Antworten / Thema</div>
                <div class="text-[26px] font-medium tracking-[-0.03em] text-[#061b31] ov1-num mt-0.5">{{ number_format($totals['avg_replies_per_thread'], 1, ',', '.') }}</div>
                <div class="ov1-num text-[12px] text-[#64748d] mt-0.5">Ø {{ number_format($totals['avg_posts_per_thread'], 1, ',', '.') }} Beiträge</div>
            </div>
            <div class="px-5 py-4">
                <div class="text-[12px] text-[#64748d]">Aktivste Uhrzeit</div>
                @if (! empty($hasEnoughPeakData) && $peakHour !== null)
                    <div class="text-[26px] font-medium tracking-[-0.03em] text-[#0069a8] ov1-num mt-0.5">{{ str_pad((string) $peakHour, 2, '0', STR_PAD_LEFT) }}:00</div>
                    <div class="text-[12px] text-[#64748d] mt-0.5">Meiste Aktivität</div>
                @else
                    <div class="text-[26px] font-medium tracking-[-0.03em] text-[#64748d] ov1-num mt-0.5">–</div>
                    <div class="text-[11.5px] text-[#64748d] mt-0.5">Mind. {{ $minPeakHourPosts ?? 10 }} Beiträge nötig</div>
                @endif
            </div>
        </div>
    </section>

    {{-- 2. Main Visual Dashboard Grid (full-width standalone cards) --}}
    <section class="space-y-5">
        {{-- Row 1: SVG Area/Line Trend Graph (7/30/90d) + SVG Donut Ring (Boards) --}}
        @php
            $activePeriod = $periodDays ?? 30;
            $activePeriodPosts = $periodPosts ?? $totals['posts_30d'];
            $lastIdx = max(0, count($dailyActivity) - 1);
            $tickIndices = array_values(array_unique([
                0,
                (int) floor($lastIdx / 3),
                (int) floor(($lastIdx * 2) / 3),
                $lastIdx,
            ]));
        @endphp
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- Interactive SVG Area/Line Graph with Period Selector --}}
            <div class="lg:col-span-2 rounded-[6px] bg-white border border-[#e5edf5] p-5 flex flex-col justify-between">
                <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-dashed border-[#e5edf5]">
                    <div>
                        <div class="text-[12px] text-[#64748d]">Beitrags-Verlauf der letzten {{ $activePeriod }} Tage</div>
                        <div class="text-[28px] font-medium tracking-[-0.03em] text-[#061b31] ov1-num leading-tight mt-0.5">
                            {{ number_format($activePeriodPosts, 0, ',', '.') }} <span class="text-[13px] font-normal text-[#64748d]">{{ $activePeriodPosts === 1 ? 'Beitrag' : 'Beiträge' }}</span>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex items-center rounded-[5px] bg-[#f8fafd] border border-[#dce4ef] p-0.5 text-[12px]" role="group" aria-label="Zeitraum wählen">
                            @foreach ([7 => '7 T', 30 => '30 T', 90 => '90 T'] as $pDays => $pLabel)
                                <a
                                    href="{{ route('stats', ['period' => $pDays]) }}"
                                    @if ($activePeriod === $pDays) aria-current="page" @endif
                                    class="px-2.5 py-1 rounded-[4px] font-medium transition-colors {{ $activePeriod === $pDays ? 'bg-white text-[#0069a8] shadow-2xs' : 'text-[#51627A] hover:text-[#061b31]' }}"
                                >{{ $pLabel }}</a>
                            @endforeach
                        </div>
                        <div id="ov1-chart-readout" class="px-2.5 py-1 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] ov1-num text-[11.5px] font-medium text-[#0069a8]">
                            Tageswerte anzeigen
                        </div>
                    </div>
                </div>

                <div class="pt-4">
                    <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" class="w-full h-44 overflow-visible" role="img" aria-label="{{ $activePeriod }}-Tage Aktivitätsverlauf">
                        <defs>
                            <linearGradient id="ov1AreaGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#00a6f4" stop-opacity="0.22"/>
                                <stop offset="100%" stop-color="#00a6f4" stop-opacity="0.01"/>
                            </linearGradient>
                        </defs>

                        {{-- Subtle dashed horizontal guide lines --}}
                        @for ($g = 0; $g <= 3; $g++)
                            @php $gy = round($padTop + ($g / 3) * $plotH, 1); @endphp
                            <line x1="{{ $padX }}" y1="{{ $gy }}" x2="{{ $svgW - $padX }}" y2="{{ $gy }}" stroke="#e5edf5" stroke-width="1" stroke-dasharray="3 3"/>
                        @endfor

                        {{-- Area fill + Crisp Line --}}
                        <path d="{{ $areaPath }}" fill="url(#ov1AreaGrad)"/>
                        <path d="{{ $linePath }}" fill="none" stroke="#00a6f4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>

                        {{-- Interactive hover nodes --}}
                        @foreach ($points as $p)
                            <g
                                class="cursor-pointer group"
                                onmouseenter="document.getElementById('ov1-chart-readout').textContent='{{ $p['day']['full'] }} · {{ $p['day']['count'] }} {{ $p['day']['count'] === 1 ? 'Beitrag' : 'Beiträge' }}'"
                            >
                                <rect x="{{ $p['x'] - 8 }}" y="0" width="16" height="{{ $svgH }}" fill="transparent"/>
                                @if ($p['day']['count'] > 0)
                                    <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="3.2" fill="#ffffff" stroke="#00a6f4" stroke-width="2"/>
                                @else
                                    <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="2" fill="#cbd5e1" class="opacity-0 group-hover:opacity-100"/>
                                @endif
                                <title>{{ $p['day']['full'] }}: {{ $p['day']['count'] }} Beiträge</title>
                            </g>
                        @endforeach
                    </svg>

                    <div class="flex items-center justify-between px-2 ov1-num text-[11px] text-[#64748d] mt-1.5">
                        @foreach ($tickIndices as $tIdx)
                            <span>{{ $dailyActivity[$tIdx]['date'] ?? '' }}{{ $tIdx === $lastIdx ? ' (Heute)' : '' }}</span>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Board Share SVG Donut Card --}}
            <div class="rounded-[6px] bg-white border border-[#e5edf5] p-5 flex flex-col justify-between gap-4">
                <div class="pb-3 border-b border-dashed border-[#e5edf5]">
                    <div class="ov1-mono text-[10px] font-semibold uppercase tracking-[0.06em] text-[#00a6f4]">Verteilung</div>
                    <h2 class="text-[16px] font-medium text-[#061b31] mt-0.5">Aktivste Foren</h2>
                </div>

                <div class="flex items-center justify-center py-1">
                    <div class="relative w-36 h-36">
                        <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90">
                            <circle cx="50" cy="50" r="40" fill="none" stroke="#edf2f7" stroke-width="11"/>
                            @php $offset = 0; @endphp
                            @foreach ($boardDistribution as $slice)
                                @php $dash = ($slice['pct'] / 100) * $circumference; @endphp
                                <circle
                                    cx="50"
                                    cy="50"
                                    r="40"
                                    fill="none"
                                    stroke="{{ $slice['color'] }}"
                                    stroke-width="11"
                                    stroke-dasharray="{{ max(0, $dash - 1.2) }} {{ $circumference }}"
                                    stroke-dashoffset="-{{ $offset }}"
                                    class="transition-opacity hover:opacity-80"
                                >
                                    <title>{{ $slice['label'] }}: {{ $slice['count'] }} Beiträge ({{ $slice['pct'] }}%)</title>
                                </circle>
                                @php $offset += $dash; @endphp
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-[20px] font-semibold tracking-[-0.02em] text-[#061b31] ov1-num leading-none">{{ $totals['boards'] }}</span>
                            <span class="ov1-mono text-[9.5px] uppercase text-[#64748d] mt-1">Foren</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-2 text-[12px]">
                    @foreach ($boardDistribution as $slice)
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ $slice['url'] }}" class="flex items-center gap-2 min-w-0 truncate text-[#273951] hover:text-[#00a6f4]">
                                <span class="w-2.5 h-2.5 rounded-[3px] shrink-0" style="background-color: {{ $slice['color'] }};"></span>
                                <span class="truncate">{{ $slice['label'] }}</span>
                            </a>
                            <span class="ov1-mono text-[11px] text-[#64748d] shrink-0">{{ $slice['pct'] }}%</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Row 2: 24-Hour Vertical Bar Profile (only vertical bar chart on page!) + 7-Day Activity Heatmap Tiles --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 rounded-[6px] bg-white border border-[#e5edf5] p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-dashed border-[#e5edf5]">
                    <div>
                        <div class="ov1-mono text-[10px] font-semibold uppercase tracking-[0.06em] text-[#00a6f4]">Tageszeit-Profil</div>
                        <h2 class="text-[16px] font-medium text-[#061b31] mt-0.5">Wann wird am meisten geschrieben?</h2>
                    </div>
                    <span id="ov1-hour-readout" class="px-2.5 py-1 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[#0069a8] ov1-num text-[11.5px] font-medium">
                        @if (! empty($hasEnoughPeakData) && $peakHour !== null)
                            Peak: {{ str_pad((string) $peakHour, 2, '0', STR_PAD_LEFT) }}:00 Uhr ({{ $hourlyCounts[$peakHour] ?? 0 }})
                        @else
                            Noch zu wenige Daten (mind. {{ $minPeakHourPosts ?? 10 }} Beiträge)
                        @endif
                    </span>
                </div>

                <div class="pt-5">
                    <div class="h-32 flex items-end gap-1.5 border-b border-[#edf2f7] pb-0.5">
                        @foreach ($hourlyCounts as $hour => $cnt)
                            @php $hPct = $cnt > 0 ? max(8, round(($cnt / $maxHourly) * 100)) : 4; @endphp
                            <div
                                class="flex-1 h-full flex flex-col justify-end group cursor-pointer"
                                onmouseenter="document.getElementById('ov1-hour-readout').textContent='{{ str_pad((string) $hour, 2, '0', STR_PAD_LEFT) }}:00 Uhr · {{ $cnt }} Beiträge'"
                                title="{{ str_pad((string) $hour, 2, '0', STR_PAD_LEFT) }}:00 Uhr: {{ $cnt }} Beiträge"
                            >
                                <div
                                    class="w-full rounded-t-[3px] transition-colors {{ $hour === $peakHour ? 'bg-[#00a6f4]' : ($cnt > 0 ? 'bg-[#74d4ff] group-hover:bg-[#00a6f4]' : 'bg-[#edf2f7]') }}"
                                    style="height: {{ $hPct }}%;"
                                ></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-between ov1-mono text-[10px] text-[#7d8ba4] mt-2">
                        <span>00:00</span>
                        <span>06:00</span>
                        <span>12:00</span>
                        <span>18:00</span>
                        <span>23:00</span>
                    </div>
                </div>
            </div>

            {{-- 7-Day Activity Intensity Heatmap Tiles (NO bars!) --}}
            <div class="rounded-[6px] bg-white border border-[#e5edf5] p-5 flex flex-col justify-between">
                <div class="pb-3.5 border-b border-dashed border-[#e5edf5]">
                    <div class="ov1-mono text-[10px] font-semibold uppercase tracking-[0.06em] text-[#00a6f4]">Wochen-Heatmap</div>
                    <h2 class="text-[16px] font-medium text-[#061b31] mt-0.5">Aktivste Wochentage</h2>
                </div>

                <div class="grid grid-cols-7 gap-1.5 py-4">
                    @foreach ($weekdayActivity as $wd)
                        @php
                            $heatStyle = match (true) {
                                $wd['pct'] >= 80 => 'background:#00a6f4; color:#ffffff; border-color:#00a6f4;',
                                $wd['pct'] >= 55 => 'background:#38bdf8; color:#ffffff; border-color:#38bdf8;',
                                $wd['pct'] >= 30 => 'background:#b8e6fe; color:#052f4a; border-color:#b8e6fe;',
                                $wd['pct'] > 0   => 'background:#f0f9ff; color:#00a6f4; border-color:#dff2fe;',
                                default          => 'background:#f8fafd; color:#95a4ba; border-color:#e5edf5;',
                            };
                        @endphp
                        <div
                            class="rounded-[5px] border py-3 px-1 flex flex-col items-center justify-center text-center transition-transform hover:-translate-y-0.5"
                            style="{{ $heatStyle }}"
                            title="{{ $wd['label'] }}: {{ $wd['count'] }} Beiträge"
                        >
                            <span class="ov1-mono text-[10px] font-semibold opacity-85">{{ $wd['label'] }}</span>
                            <span class="ov1-mono text-[13px] font-bold mt-1 leading-none">{{ $wd['count'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-between text-[10px] ov1-mono text-[#7d8ba4] pt-2 border-t border-dashed border-[#e5edf5]">
                    <span>Weniger</span>
                    <div class="flex items-center gap-1">
                        <span class="w-3 h-3 rounded-[2px] bg-[#f8fafd] border border-[#e5edf5]"></span>
                        <span class="w-3 h-3 rounded-[2px] bg-[#f0f9ff] border border-[#dff2fe]"></span>
                        <span class="w-3 h-3 rounded-[2px] bg-[#b8e6fe]"></span>
                        <span class="w-3 h-3 rounded-[2px] bg-[#38bdf8]"></span>
                        <span class="w-3 h-3 rounded-[2px] bg-[#00a6f4]"></span>
                    </div>
                    <span>Mehr</span>
                </div>
            </div>
        </div>

        {{-- Row 3: Aligned to the exact same 2:1 grid as Rows 1 & 2 (Topics left 2 cols, Top Members right 1 col) --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
            {{-- Left Column (2/3): Clean Metric Tables for Most Viewed & Most Active Threads --}}
            <div class="lg:col-span-2 space-y-5">
                {{-- Most Viewed Threads (Clean AstraBB V1 Data Table) --}}
                <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                    <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
                        <h2 class="text-[14px] font-semibold text-[#061b31]">Meistgelesene Themen</h2>
                        <span class="ov1-mono text-[10.5px] text-[#64748d]">Aufrufe</span>
                    </div>
                    <div class="divide-y divide-[#edf2f7]">
                        @foreach ($mostViewedThreads as $idx => $t)
                            @php $tAvatar = $t->user?->resolvedAvatarUrl(); @endphp
                            <div class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-[#f8fafd] transition-colors">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-5 ov1-mono text-[11px] font-medium text-[#7d8ba4] shrink-0">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    @if ($tAvatar)
                                        <img src="{{ $tAvatar }}" alt="{{ $t->user->name }}" class="w-6 h-6 rounded-full object-cover border border-[#e5edf5] shrink-0">
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('forum.thread', $t) }}" class="block text-[13px] font-medium text-[#061b31] hover:text-[#00a6f4] truncate">{{ $t->title }}</a>
                                        <div class="text-[11px] text-[#7d8ba4] truncate">{{ $t->board?->title }} · {{ $t->user?->name }}</div>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] ov1-mono text-[11.5px] font-semibold text-[#061b31] shrink-0">
                                    {{ number_format($t->views_count, 0, ',', '.') }} Aufrufe
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Most Replied Discussions (Clean Pill-Badge List) --}}
                <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                    <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
                        <h2 class="text-[14px] font-semibold text-[#061b31]">Aktivste Diskussionen</h2>
                        <span class="ov1-mono text-[10.5px] text-[#64748d]">Antworten</span>
                    </div>
                    <div class="divide-y divide-[#edf2f7]">
                        @foreach ($mostRepliedThreads as $t)
                            @php $tAvatar = $t->user?->resolvedAvatarUrl(); @endphp
                            <div class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-[#f8fafd] transition-colors">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if ($tAvatar)
                                        <img src="{{ $tAvatar }}" alt="{{ $t->user->name }}" class="w-6 h-6 rounded-full object-cover border border-[#e5edf5] shrink-0">
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('forum.thread', $t) }}" class="block text-[13px] font-medium text-[#061b31] hover:text-[#00a6f4] truncate">{{ $t->title }}</a>
                                        <div class="text-[11px] text-[#7d8ba4] truncate">{{ $t->board?->title }} · {{ number_format($t->views_count, 0, ',', '.') }} Aufrufe</div>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#f0f9ff] border border-[#dff2fe] ov1-mono text-[11px] font-semibold text-[#00a6f4] shrink-0">
                                    <span>💬</span>
                                    <span>{{ number_format($t->replies_count, 0, ',', '.') }}</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Right Column (1/3): Top Members Podium + Clean List --}}
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden flex flex-col">
                <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
                    <h2 class="text-[14px] font-semibold text-[#061b31]">Top-Mitglieder</h2>
                    <span class="ov1-mono text-[10.5px] text-[#64748d]">Beiträge</span>
                </div>

                {{-- Top-3 Visual Podium --}}
                @if ($podiumOrder->isNotEmpty())
                    <div class="p-4 grid grid-cols-3 gap-2 items-end bg-[#fcfdff] border-b border-dashed border-[#e5edf5]">
                        @foreach ($podiumOrder as $slot)
                            @php
                                $u = $slot['user'];
                                $uAvatar = $u->resolvedAvatarUrl();
                                $share = $totals['posts'] > 0 ? round(($u->posts_count / $totals['posts']) * 100, 1) : 0;
                            @endphp
                            <a
                                href="{{ route('members.show', $u) }}"
                                class="rounded-[6px] bg-white border border-[#e5edf5] hover:border-[#00a6f4] p-2.5 flex flex-col items-center text-center transition-colors {{ $slot['elevated'] ? 'pb-3.5 ring-1 ring-[#f9b900]/30' : '' }}"
                            >
                                <span
                                    class="px-1.5 py-0.5 rounded-full ov1-mono text-[9.5px] font-semibold mb-1.5"
                                    style="background: {{ $slot['badgeBg'] }}; color: {{ $slot['badgeText'] }};"
                                >#{{ $slot['rank'] }}</span>

                                @if ($uAvatar)
                                    <img
                                        src="{{ $uAvatar }}"
                                        alt="{{ $u->name }}"
                                        class="{{ $slot['elevated'] ? 'w-12 h-12' : 'w-10 h-10' }} rounded-full object-cover border-2"
                                        style="border-color: {{ $slot['ring'] }};"
                                    >
                                @else
                                    <span
                                        class="{{ $slot['elevated'] ? 'w-12 h-12 text-[14px]' : 'w-10 h-10 text-[12px]' }} rounded-full bg-[#00a6f4] text-white font-semibold flex items-center justify-center border-2"
                                        style="border-color: {{ $slot['ring'] }};"
                                    >{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                                @endif

                                <div class="text-[11.5px] font-semibold text-[#061b31] truncate max-w-full mt-1.5">{{ $u->name }}</div>
                                <div class="ov1-mono text-[12px] font-semibold text-[#00a6f4] mt-0.5">{{ number_format($u->posts_count, 0, ',', '.') }}</div>
                                <div class="ov1-mono text-[9.5px] text-[#7d8ba4]">{{ $share }}%</div>
                            </a>
                        @endforeach
                    </div>
                @endif

                {{-- Ranks 4–8 as Clean AstraBB V1 Table Rows --}}
                <div class="divide-y divide-[#edf2f7]">
                    @foreach ($otherPosters as $idx => $u)
                        @php
                            $uAvatar = $u->resolvedAvatarUrl();
                            $share = $totals['posts'] > 0 ? round(($u->posts_count / $totals['posts']) * 100, 1) : 0;
                        @endphp
                        <div class="px-4 py-2.5 flex items-center justify-between gap-2.5 hover:bg-[#f8fafd] transition-colors">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-5 ov1-mono text-[10.5px] text-[#7d8ba4] font-medium">#{{ $idx + 4 }}</span>
                                <a href="{{ route('members.show', $u) }}" class="shrink-0">
                                    @if ($uAvatar)
                                        <img src="{{ $uAvatar }}" alt="{{ $u->name }}" class="w-7 h-7 rounded-full object-cover border border-[#e5edf5]">
                                    @else
                                        <span class="w-7 h-7 rounded-full bg-[#f0f9ff] text-[#00a6f4] text-[10.5px] font-semibold flex items-center justify-center">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                                    @endif
                                </a>
                                <a href="{{ route('members.show', $u) }}" class="text-[12.5px] font-medium text-[#061b31] hover:text-[#00a6f4] truncate">{{ $u->name }}</a>
                            </div>
                            <div class="flex items-center gap-2 shrink-0 ov1-mono text-[11px]">
                                <span class="text-[#95a4ba]">{{ $share }}%</span>
                                <span class="px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] font-semibold text-[#061b31]">{{ number_format($u->posts_count, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endsection
