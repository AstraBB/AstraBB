@extends('layouts.acp')

@section('title', 'Dashboard')

@section('content')
    @php
        $defaultStyleName = \App\Models\Style::where('is_default', true)->value('name') ?? 'Standard';
        $cachedUpdate = app(\App\Updater\UpdateService::class)->cachedCheckResult();
        $hasCachedUpdate = is_array($cachedUpdate)
            && in_array($cachedUpdate['status'] ?? '', ['update_available', 'intermediate_required'], true)
            && ! empty($cachedUpdate['recommended_release']['version']);
    @endphp

    @if ($hasCachedUpdate && auth()->user()?->canPermission('admin.updates'))
        <div class="rounded-[6px] bg-[#f0f9ff] border border-[#bae6fd] px-5 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-[13px] text-[#061b31]">
                <span class="px-2 py-0.5 rounded-[4px] bg-[#00a6f4] text-white acp-mono text-[10px] font-semibold uppercase">Update</span>
                <span>
                    <strong>AstraBB {{ $cachedUpdate['recommended_release']['version'] }}</strong> ist verfügbar
                    (installiert: <span class="acp-mono">{{ $cachedUpdate['installed_version'] ?? config('astrabb.version') }}</span>).
                </span>
            </div>
            <a href="{{ route('acp.updates.index') }}" class="text-[12.5px] font-semibold text-[#0084d1] hover:underline">
                Release Notes &amp; Installation ›
            </a>
        </div>
    @endif

    {{-- 1. Top 4-Column Architectural KPI Strip --}}
    <section class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 divide-dashed divide-[#e5edf5]">
            <div class="p-5 border-r border-dashed border-[#e5edf5]">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[12px] text-[#64748d]">Mitglieder</span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] acp-mono text-[10px] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]"></span>
                        {{ $stats['online_users'] }} online
                    </span>
                </div>
                <div class="text-[28px] font-normal tracking-[-0.03em] text-[#061b31] acp-num mt-1.5">
                    {{ number_format($stats['users'], 0, ',', '.') }}
                </div>
                <a href="{{ route('acp.users.index') }}" class="inline-flex items-center gap-1 text-[11.5px] font-medium text-[#00a6f4] hover:text-[#0084d1] mt-1">
                    Benutzer verwalten <span>›</span>
                </a>
            </div>

            <div class="p-5 lg:border-r border-dashed border-[#e5edf5]">
                <div class="text-[12px] text-[#64748d]">Beiträge</div>
                <div class="text-[28px] font-normal tracking-[-0.03em] text-[#061b31] acp-num mt-1.5">
                    {{ number_format($stats['posts'], 0, ',', '.') }}
                </div>
                <div class="acp-mono text-[11px] text-[#64748d] mt-1">
                    {{ trans_choice('astrabb.in_threads', (int) $stats['threads'], ['formatted' => number_format($stats['threads'], 0, ',', '.')]) }}
                </div>
            </div>

            <div class="p-5 border-r border-dashed border-[#e5edf5]">
                <div class="text-[12px] text-[#64748d]">Foren &amp; Kategorien</div>
                <div class="text-[28px] font-normal tracking-[-0.03em] text-[#061b31] acp-num mt-1.5">
                    {{ $stats['boards'] }} <span class="text-[14px] font-normal text-[#64748d]">{{ $stats['boards'] === 1 ? 'Forum' : 'Foren' }}</span>
                </div>
                <div class="acp-mono text-[11px] text-[#64748d] mt-0.5">
                    in {{ $stats['categories'] }} {{ $stats['categories'] === 1 ? 'Kategorie' : 'Kategorien' }}
                </div>
                <a href="{{ route('acp.boards.index') }}" class="inline-flex items-center gap-1 text-[11.5px] font-medium text-[#00a6f4] hover:text-[#0084d1] mt-1">
                    Foren verwalten <span>›</span>
                </a>
            </div>

            <div class="p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[12px] text-[#64748d]">Offene Meldungen</span>
                    @if ($stats['open_reports'] > 0)
                        <span class="px-2 py-0.5 rounded-full bg-[#fee8eb] border border-[#f9c2cb] text-[#be123c] acp-mono text-[10px] font-semibold">Handlungsbedarf</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] acp-mono text-[10px] font-semibold">Alles sauber</span>
                    @endif
                </div>
                <div class="text-[28px] font-normal tracking-[-0.03em] {{ $stats['open_reports'] > 0 ? 'text-[#d8351e]' : 'text-[#061b31]' }} acp-num mt-1.5">
                    {{ $stats['open_reports'] }}
                </div>
                <a href="{{ route('acp.reports') }}" class="inline-flex items-center gap-1 text-[11.5px] font-medium text-[#00a6f4] hover:text-[#0084d1] mt-1">
                    Meldungen ansehen <span>›</span>
                </a>
            </div>
        </div>
    </section>

    {{-- 2. Main 2:1 Dashboard Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
        {{-- Left (2/3): Recent Users + Open Reports --}}
        <div class="lg:col-span-2 space-y-5">
            {{-- Recent Users Card --}}
            <section class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between gap-2">
                    <h2 class="text-[14px] font-semibold text-[#061b31]">Neueste Benutzer</h2>
                    <a href="{{ route('acp.users.index') }}" class="text-[12px] font-medium text-[#00a6f4] hover:text-[#0084d1]">Alle anzeigen ›</a>
                </div>
                <div class="divide-y divide-[#edf2f7]">
                    @foreach ($recentUsers as $u)
                        @php $uAvatar = $u->resolvedAvatarUrl(); @endphp
                        <div class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-[#f8fafd] transition-colors">
                            <div class="flex items-center gap-3 min-w-0">
                                <a href="{{ route('acp.users.edit', $u) }}" class="shrink-0">
                                    @if ($uAvatar)
                                        <img src="{{ $uAvatar }}" alt="{{ $u->name }}" class="w-8 h-8 rounded-full object-cover border border-[#e5edf5]">
                                    @else
                                        <span class="w-8 h-8 rounded-full bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] text-[11px] font-semibold flex items-center justify-center">
                                            {{ strtoupper(mb_substr($u->name, 0, 1)) }}
                                        </span>
                                    @endif
                                </a>
                                <div class="min-w-0">
                                    <a href="{{ route('acp.users.edit', $u) }}" class="block text-[13px] font-semibold text-[#061b31] hover:text-[#00a6f4] truncate">{{ $u->name }}</a>
                                    <div class="text-[11px] text-[#7d8ba4] truncate">{{ $u->email }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <span class="hidden sm:inline-block px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] text-[11px] font-medium text-[#50617a]">
                                    {{ $u->group?->title ?? '—' }}
                                </span>
                                <span class="acp-mono text-[11px] text-[#7d8ba4]">{{ $u->created_at->format('d.m.Y') }}</span>
                                <a href="{{ route('acp.users.edit', $u) }}" class="text-[12px] font-medium text-[#00a6f4] hover:text-[#0084d1]">Bearbeiten ›</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Open Reports Card --}}
            <section class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between gap-2">
                    <h2 class="text-[14px] font-semibold text-[#061b31]">Offene Beitragsmeldungen</h2>
                    <a href="{{ route('acp.reports') }}" class="text-[12px] font-medium text-[#00a6f4] hover:text-[#0084d1]">Alle Meldungen ›</a>
                </div>
                <div class="divide-y divide-[#edf2f7]">
                    @forelse ($openReports as $r)
                        <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 hover:bg-[#f8fafd]">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="px-1.5 py-0.5 rounded-[3px] bg-[#fee8eb] border border-[#f9c2cb] text-[#be123c] acp-mono text-[9.5px] font-semibold uppercase">Offen</span>
                                    @if ($r->post && $r->post->thread)
                                        <a href="{{ $r->post->permalinkUrl() }}" target="_blank" class="text-[13px] font-semibold text-[#061b31] hover:text-[#00a6f4] truncate">
                                            {{ $r->post->thread->title }}
                                        </a>
                                    @endif
                                </div>
                                <div class="text-[12px] text-[#50617a] mt-1">
                                    Grund: <strong class="text-[#061b31]">{{ $r->reason }}</strong>
                                    <span class="text-[#bac8da] mx-1">·</span>
                                    <span class="text-[#7d8ba4]">gemeldet von {{ $r->reporter->name }}</span>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('acp.reports.resolve', $r) }}" class="shrink-0">
                                @csrf
                                <button type="submit" class="acp-btn-secondary !h-[32px] !px-3 !text-[11.5px]">Als erledigt markieren</button>
                            </form>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-[12.5px] text-[#64748d]">
                            Aktuell liegen keine offenen Beitragsmeldungen vor.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Right (1/3): System Overview + Quick Actions --}}
        <div class="space-y-5">
            <section class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                    <h2 class="text-[14px] font-semibold text-[#061b31]">System-Informationen</h2>
                </div>
                <div class="divide-y divide-dashed divide-[#e5edf5] text-[12.5px]">
                    <div class="px-5 py-2.5 flex items-center justify-between gap-2">
                        <span class="text-[#64748d]">Forensoftware</span>
                        <span class="font-medium text-[#061b31]">AstraBB {{ config('astrabb.version') }}</span>
                    </div>
                    @if (auth()->user()?->canPermission('admin.updates'))
                        <div class="px-5 py-2.5 flex items-center justify-between gap-2">
                            <span class="text-[#64748d]">Update-Status</span>
                            <a href="{{ route('acp.updates.index') }}" class="font-medium {{ $hasCachedUpdate ? 'text-[#0084d1]' : 'text-[#046c3a]' }} hover:underline">
                                @if ($hasCachedUpdate)
                                    v{{ $cachedUpdate['recommended_release']['version'] }} verfügbar ›
                                @elseif (is_array($cachedUpdate) && ($cachedUpdate['status'] ?? '') === 'up_to_date')
                                    Aktuell · Prüfen ›
                                @else
                                    Updates prüfen ›
                                @endif
                            </a>
                        </div>
                    @endif
                    <div class="px-5 py-2.5 flex items-center justify-between gap-2">
                        <span class="text-[#64748d]">Laravel</span>
                        <span class="acp-mono text-[11.5px] text-[#061b31]">v{{ app()->version() }}</span>
                    </div>
                    <div class="px-5 py-2.5 flex items-center justify-between gap-2">
                        <span class="text-[#64748d]">PHP-Version</span>
                        <span class="acp-mono text-[11.5px] text-[#061b31]">{{ PHP_VERSION }}</span>
                    </div>
                    <div class="px-5 py-2.5 flex items-center justify-between gap-2">
                        <span class="text-[#64748d]">Standard-Style</span>
                        <a href="{{ route('acp.styles.index') }}" class="font-medium text-[#00a6f4] hover:underline truncate max-w-[155px]">{{ $defaultStyleName }}</a>
                    </div>
                    <div class="px-5 py-2.5 flex items-center justify-between gap-2">
                        <span class="text-[#64748d]">Private Nachrichten</span>
                        <span class="acp-mono text-[12px] text-[#061b31]">{{ number_format($stats['pms'], 0, ',', '.') }}</span>
                    </div>
                    <div class="px-5 py-2.5 flex items-center justify-between gap-2">
                        <span class="text-[#64748d]">Dateianhänge</span>
                        <span class="acp-mono text-[12px] text-[#061b31]">{{ number_format($stats['attachments'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </section>

            <section class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                    <h2 class="text-[14px] font-semibold text-[#061b31]">Schnellaktionen</h2>
                </div>
                <div class="p-4 space-y-2">
                    @if ($stats['open_reports'] > 0)
                        <a href="{{ route('acp.reports') }}" class="acp-btn-primary w-full justify-between">
                            <span>Offene Meldungen prüfen ({{ $stats['open_reports'] }})</span>
                            <span>›</span>
                        </a>
                        <a href="{{ route('acp.boards.index') }}" class="acp-btn-secondary w-full justify-between">
                            <span>Foren verwalten</span>
                            <span>›</span>
                        </a>
                    @else
                        <a href="{{ route('acp.boards.index') }}" class="acp-btn-primary w-full justify-between">
                            <span>Foren verwalten</span>
                            <span>›</span>
                        </a>
                    @endif
                    <a href="{{ route('acp.styles.index') }}" class="acp-btn-secondary w-full justify-between">
                        <span>Styles verwalten</span>
                        <span>›</span>
                    </a>
                    <a href="{{ route('acp.settings', 'general') }}" class="acp-btn-secondary w-full justify-between">
                        <span>Allgemeine Einstellungen</span>
                        <span>›</span>
                    </a>

                    <div class="pt-3 mt-2 border-t border-dashed border-[#e5edf5] space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="acp-mono text-[10px] font-semibold uppercase tracking-[0.06em] text-[#7d8ba4]">Wartung</span>
                            <a href="{{ route('acp.maintenance') }}" class="text-[11px] font-medium text-[#00a6f4] hover:underline">Zur Wartung ›</a>
                        </div>
                        <form method="POST" action="{{ route('acp.maintenance.recalculate') }}">
                            @csrf
                            <button type="submit" class="acp-btn-secondary w-full justify-between !h-[34px] !text-[12px]">
                                <span>Zähler neu berechnen</span>
                                <span>›</span>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('acp.maintenance.cache') }}">
                            @csrf
                            <button type="submit" class="acp-btn-secondary w-full justify-between !h-[34px] !text-[12px]">
                                <span>Anwendungs-Cache leeren</span>
                                <span>›</span>
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
