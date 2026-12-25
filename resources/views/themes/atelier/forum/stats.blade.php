@extends('layouts.astra')

@section('title', 'Statistik – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $circumference = 2 * pi() * 40;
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
            $y = $padTop + $plotH - ($day['count'] / max(1, $maxDaily)) * $plotH;
            $points[] = ['x' => round($x, 1), 'y' => round($y, 1), 'day' => $day];
        }
        $linePath = collect($points)->map(fn ($p, $i) => ($i === 0 ? 'M' : 'L').$p['x'].','.$p['y'])->implode(' ');
        $areaPath = $linePath.' L'.$points[count($points) - 1]['x'].','.($padTop + $plotH).' L'.$points[0]['x'].','.($padTop + $plotH).' Z';

        $atelierPalette = ['#C84B31', '#1F5C47', '#B6831B', '#6E5A4F', '#8E3B46', '#466365'];
    @endphp


    <section class="px-1 pt-1 pb-2 flex flex-wrap items-end justify-between gap-4 ov1-page-header">
        <div>
            <div class="at-mono text-[10.5px] uppercase tracking-[0.14em] text-[var(--at-accent)] font-semibold">Auswertung</div>
            <h1 class="at-serif text-[28px] sm:text-[34px] font-semibold tracking-[-0.025em] leading-[1.12] text-[var(--at-ink)] mt-0.5">
                Das Forum in Zahlen
            </h1>
            <p class="text-[14px] text-[var(--at-muted)] mt-1">
                Einblicke in Aktivität, beliebte Themen und die engagiertesten Mitglieder.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-[6px] at-mono text-[11.5px] font-semibold" style="background: var(--at-pine-soft); border: 1px solid var(--at-pine-border); color: var(--at-pine);">
            <span class="w-2 h-2 rounded-full" style="background: var(--at-pine);"></span>
            <span>{{ $totals['online'] }} Mitglieder gerade aktiv</span>
        </div>
    </section>

    {{-- 6-Column Editorial KPI Strip --}}
    <section class="at-card overflow-hidden">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 divide-y sm:divide-y-0 divide-dashed divide-[var(--at-rule)]">
            <div class="px-5 py-4 border-r border-dashed border-[var(--at-rule)]">
                <div class="text-[12px] text-[var(--at-muted)]">Beiträge gesamt</div>
                <div class="at-serif text-[28px] font-semibold tracking-[-0.03em] text-[var(--at-ink)] mt-0.5">{{ number_format($totals['posts'], 0, ',', '.') }}</div>
                <div class="at-mono text-[11px] mt-0.5" style="color: var(--at-pine);">+{{ number_format($totals['posts_7d'], 0, ',', '.') }} (7 Tage)</div>
            </div>
            <div class="px-5 py-4 sm:border-r border-dashed border-[var(--at-rule)]">
                <div class="text-[12px] text-[var(--at-muted)]">Themen</div>
                <div class="at-serif text-[28px] font-semibold tracking-[-0.03em] text-[var(--at-ink)] mt-0.5">{{ number_format($totals['threads'], 0, ',', '.') }}</div>
                <div class="at-mono text-[11px] text-[var(--at-muted)] mt-0.5">{{ $totals['boards'] }} aktive Foren</div>
            </div>
            <div class="px-5 py-4 border-r border-dashed border-[var(--at-rule)]">
                <div class="text-[12px] text-[var(--at-muted)]">Mitglieder</div>
                <div class="at-serif text-[28px] font-semibold tracking-[-0.03em] text-[var(--at-ink)] mt-0.5">{{ number_format($totals['users'], 0, ',', '.') }}</div>
                <div class="at-mono text-[11px] text-[var(--at-accent)] mt-0.5">Ø {{ number_format($totals['avg_posts_per_user'], 1, ',', '.') }} / Mitglied</div>
            </div>
            <div class="px-5 py-4 lg:border-r border-dashed border-[var(--at-rule)]">
                <div class="text-[12px] text-[var(--at-muted)]">Themenaufrufe</div>
                <div class="at-serif text-[28px] font-semibold tracking-[-0.03em] text-[var(--at-ink)] mt-0.5">{{ number_format($totals['views'], 0, ',', '.') }}</div>
                <div class="at-mono text-[11px] text-[var(--at-muted)] mt-0.5">Gesamte Aufrufe</div>
            </div>
            <div class="px-5 py-4 border-r border-dashed border-[var(--at-rule)]">
                <div class="text-[12px] text-[var(--at-muted)]">Ø Antworten / Thema</div>
                <div class="at-serif text-[28px] font-semibold tracking-[-0.03em] text-[var(--at-ink)] mt-0.5">{{ number_format($totals['avg_replies_per_thread'], 1, ',', '.') }}</div>
                <div class="at-mono text-[11px] text-[var(--at-muted)] mt-0.5">Ø {{ number_format($totals['avg_posts_per_thread'], 1, ',', '.') }} Beiträge</div>
            </div>
            <div class="px-5 py-4">
                <div class="text-[12px] text-[var(--at-muted)]">Aktivste Uhrzeit</div>
                <div class="at-serif text-[28px] font-semibold tracking-[-0.03em] text-[var(--at-accent)] mt-0.5">{{ str_pad((string) $peakHour, 2, '0', STR_PAD_LEFT) }}:00</div>
                <div class="at-mono text-[11px] text-[var(--at-muted)] mt-0.5">Meiste Aktivität</div>
            </div>
        </div>
    </section>

    {{-- Row 1: 30-Day Activity SVG Area Chart + Board Donut Ring --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 at-card p-5 flex flex-col justify-between">
            <div class="flex flex-wrap items-start justify-between gap-2 pb-4 border-b border-dashed border-[var(--at-rule)]">
                <div>
                    <div class="text-[12px] text-[var(--at-muted)]">Beitrags-Verlauf der letzten 30 Tage</div>
                    <div class="at-serif text-[28px] font-semibold tracking-[-0.03em] text-[var(--at-ink)] leading-tight mt-0.5">
                        {{ number_format($totals['posts_30d'], 0, ',', '.') }} <span class="text-[13px] font-sans font-normal text-[var(--at-muted)]">Beiträge</span>
                    </div>
                </div>
                <div id="at-chart-readout" class="px-2.5 py-1 rounded-[5px] at-mono text-[11px] font-medium" style="background: var(--at-accent-soft); border: 1px solid var(--at-accent-border); color: var(--at-accent);">
                    Tageswerte anzeigen
                </div>
            </div>

            <div class="pt-4">
                <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" class="w-full h-44 overflow-visible" role="img" aria-label="30-Tage Aktivitätsverlauf">
                    <defs>
                        <linearGradient id="atAreaGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#C84B31" stop-opacity="0.24"/>
                            <stop offset="100%" stop-color="#C84B31" stop-opacity="0.01"/>
                        </linearGradient>
                    </defs>
                    @for ($g = 0; $g <= 3; $g++)
                        @php $gy = round($padTop + ($g / 3) * $plotH, 1); @endphp
                        <line x1="{{ $padX }}" y1="{{ $gy }}" x2="{{ $svgW - $padX }}" y2="{{ $gy }}" stroke="var(--at-rule)" stroke-width="1" stroke-dasharray="3 3"/>
                    @endfor
                    <path d="{{ $areaPath }}" fill="url(#atAreaGrad)"/>
                    <path d="{{ $linePath }}" fill="none" stroke="var(--at-accent)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    @foreach ($points as $pt)
                        <circle
                            cx="{{ $pt['x'] }}"
                            cy="{{ $pt['y'] }}"
                            r="{{ $pt['day']['count'] > 0 ? 3.5 : 2 }}"
                            fill="{{ $pt['day']['count'] > 0 ? 'var(--at-accent)' : 'var(--at-rule-strong)' }}"
                            class="cursor-pointer"
                            onmouseenter="const el = document.getElementById('at-chart-readout'); if (el) el.textContent = '{{ $pt['day']['full'] }}: {{ $pt['day']['count'] }} Beiträge';"
                        />
                    @endforeach
                </svg>

                <div class="flex items-center justify-between at-mono text-[10.5px] text-[var(--at-muted)] pt-2 border-t border-[var(--at-rule)]">
                    <span>{{ $dailyActivity[0]['date'] }}</span>
                    <span>{{ $dailyActivity[14]['date'] }}</span>
                    <span class="font-semibold text-[var(--at-ink)]">{{ $dailyActivity[29]['date'] }} (Heute)</span>
                </div>
            </div>
        </div>

        {{-- Board Distribution Donut --}}
        <div class="at-card p-5 flex flex-col justify-between">
            <div class="pb-3 border-b border-dashed border-[var(--at-rule)]">
                <div class="text-[12px] text-[var(--at-muted)]">Verteilung</div>
                <h2 class="at-serif text-[18px] font-semibold text-[var(--at-ink)]">Beiträge nach Foren</h2>
            </div>

            <div class="py-4 flex flex-col items-center gap-4">
                <div class="relative w-36 h-36">
                    <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90">
                        <circle cx="50" cy="50" r="40" fill="none" stroke="var(--at-surface-alt)" stroke-width="11"/>
                        @php $offset = 0; @endphp
                        @foreach ($boardDistribution as $sIdx => $slice)
                            @php
                                $dash = ($slice['pct'] / 100) * $circumference;
                                $sliceColor = $atelierPalette[$sIdx % count($atelierPalette)];
                            @endphp
                            <circle
                                cx="50" cy="50" r="40"
                                fill="none"
                                stroke="{{ $sliceColor }}"
                                stroke-width="11"
                                stroke-dasharray="{{ number_format($dash, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                stroke-dashoffset="{{ number_format(-$offset, 2, '.', '') }}"
                            >
                                <title>{{ $slice['label'] }}: {{ $slice['count'] }} Beiträge ({{ $slice['pct'] }}%)</title>
                            </circle>
                            @php $offset += $dash; @endphp
                        @endforeach
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="at-serif text-[22px] font-semibold text-[var(--at-ink)] leading-none">{{ number_format($totals['posts'], 0, ',', '.') }}</span>
                        <span class="at-mono text-[9.5px] uppercase tracking-wider text-[var(--at-muted)] mt-1">Beiträge</span>
                    </div>
                </div>

                <div class="w-full space-y-1.5 text-[12.5px]">
                    @foreach (array_slice($boardDistribution, 0, 6) as $sIdx => $slice)
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ $slice['url'] ?? '#' }}" class="inline-flex items-center gap-2 min-w-0 text-[var(--at-ink-soft)] hover:text-[var(--at-accent)]">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $atelierPalette[$sIdx % count($atelierPalette)] }};"></span>
                                <span class="truncate">{{ $slice['label'] }}</span>
                            </a>
                            <span class="at-mono text-[11.5px] text-[var(--at-muted)] shrink-0">{{ $slice['pct'] }} %</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Row 2: Top Topics (Left) + Top Members (Right) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
        <div class="at-card overflow-hidden">
            <div class="px-5 py-3.5 bg-[var(--at-surface-alt)] border-b border-[var(--at-rule)]">
                <h2 class="at-serif text-[18px] font-semibold text-[var(--at-ink)]">Meistdiskutierte Themen</h2>
            </div>
            <div class="divide-y divide-[var(--at-rule)]">
                @foreach ($mostRepliedThreads->take(8) as $idx => $t)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-[var(--at-surface-hover)] transition-colors">
                        <div class="flex items-baseline gap-3 min-w-0">
                            <span class="at-mono text-[11px] font-semibold text-[var(--at-accent)] shrink-0">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="min-w-0">
                                <a href="{{ route('forum.thread', $t) }}" class="block text-[14px] font-semibold text-[var(--at-ink)] hover:text-[var(--at-accent)] truncate">{{ $t->title }}</a>
                                <div class="text-[11.5px] text-[var(--at-muted)] truncate">{{ $t->board?->title }} · {{ number_format($t->views_count, 0, ',', '.') }} Aufrufe</div>
                            </div>
                        </div>
                        <span class="at-mono text-[12px] font-semibold px-2 py-0.5 rounded-[5px] bg-[var(--at-surface-alt)] border border-[var(--at-rule)] text-[var(--at-ink)] shrink-0">
                            {{ number_format($t->replies_count, 0, ',', '.') }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="at-card overflow-hidden">
            <div class="px-5 py-3.5 bg-[var(--at-surface-alt)] border-b border-[var(--at-rule)]">
                <h2 class="at-serif text-[18px] font-semibold text-[var(--at-ink)]">Top-Mitglieder</h2>
            </div>
            <div class="divide-y divide-[var(--at-rule)]">
                @foreach ($topPosters->take(8) as $idx => $u)
                    @php $uAv = $u->resolvedAvatarUrl(); @endphp
                    <div class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-[var(--at-surface-hover)] transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="at-mono text-[11px] font-semibold text-[var(--at-accent)] w-5 shrink-0">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            @if ($uAv)
                                <img src="{{ $uAv }}" alt="" aria-hidden="true" class="w-8 h-8 rounded-full object-cover border border-[var(--at-rule-strong)] shrink-0">
                            @else
                                <span aria-hidden="true" class="w-8 h-8 rounded-full bg-[var(--at-colophon-bg)] text-[#FCFBF8] text-[11px] font-semibold flex items-center justify-center shrink-0">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                            @endif
                            <div class="min-w-0">
                                <a href="{{ route('members.show', $u) }}" class="obb-role-text block text-[14px] font-semibold truncate hover:underline" style="{{ $u->group?->roleCssVars() ?? '' }}">{{ $u->name }}</a>
                                <div class="text-[11.5px] text-[var(--at-muted)] truncate">{{ $u->group?->resolvedSingularTitle() ?? 'Mitglied' }}</div>
                            </div>
                        </div>
                        <span class="at-mono text-[12px] font-semibold px-2.5 py-0.5 rounded-[5px] bg-[var(--at-surface-alt)] border border-[var(--at-rule)] text-[var(--at-ink)] shrink-0">
                            {{ number_format($u->posts_count, 0, ',', '.') }} Beiträge
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
