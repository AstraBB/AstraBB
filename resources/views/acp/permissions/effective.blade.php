@extends('layouts.acp')

@section('title', 'Benutzerrechte')

@section('content')
    @php
        $totalAllowed = 0;
        $totalDenied = 0;
        $totalModuleOff = 0;
        foreach ($decisions as $secRows) {
            foreach ($secRows as $entry) {
                if ($entry['decision']->moduleDisabled) {
                    $totalModuleOff++;
                } elseif ($entry['decision']->allowed) {
                    $totalAllowed++;
                } else {
                    $totalDenied++;
                }
            }
        }
    @endphp

    <div class="space-y-5">
        {{-- Filter Card --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="acp-mono text-[10px] uppercase tracking-[0.06em] text-[#00a6f4] font-semibold">Rechte-Diagnose · Schreibgeschützt</div>
                    <h2 class="text-[15px] font-semibold text-[#061b31] mt-0.5">Benutzerrechte</h2>
                    <p class="text-[12px] text-[#64748d] mt-0.5">
                        Hier prüfst du die tatsächlich wirksamen (effektiven) Berechtigungen eines Benutzers aus Hauptgruppe, Zusatzgruppen, Foren-Vererbung, Konfliktauflösung und Modulstatus.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('acp.permissions.effective', ['simulate' => 'guest', 'board_id' => $selectedBoard?->id]) }}" class="obb-btn">Gast simulieren</a>
                    <a href="{{ route('acp.groups.compare') }}" class="obb-btn">Gruppen vergleichen</a>
                    <a href="{{ route('acp.groups.index') }}" class="obb-btn">← Benutzergruppen</a>
                </div>
            </div>

            <form method="GET" action="{{ route('acp.permissions.effective') }}" class="p-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                @if (! empty($simulateGuest))
                    <input type="hidden" name="simulate" value="guest">
                    <div class="md:col-span-6 rounded-[5px] bg-[#f0f9ff] border border-[#bae6fd] px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 text-[12.5px] text-[#0069a8]">
                        <span><strong>Aktiver Modus:</strong> Gast-Simulation (nicht angemeldet)</span>
                        <a href="{{ route('acp.permissions.effective', array_filter(['board_id' => $selectedBoard?->id, 'status' => $statusFilter !== 'all' ? $statusFilter : null])) }}" class="underline font-medium">Zur Benutzerdiagnose wechseln</a>
                    </div>
                @else
                    <div class="md:col-span-3">
                        <label for="eff-user" class="block text-[12px] font-medium text-[#51627a] mb-1">Benutzer</label>
                        <select id="eff-user" name="user_id" class="obb-input w-full" onchange="const g = document.getElementById('eff-sim-group'); if (g) g.value = '';">
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}" @selected(empty($isSimulation) && $selectedUser && $selectedUser->id === $u->id)>
                                    {{ $u->name }}@if ($u->group) ({{ $u->group->title }})@endif{{ $u->is_banned ? ' [Gesperrt]' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-3">
                        <label for="eff-sim-group" class="block text-[12px] font-medium text-[#51627a] mb-1">Oder Gruppe simulieren</label>
                        <select id="eff-sim-group" name="simulate_group_id" class="obb-input w-full">
                            <option value="">— Keine Gruppensimulation —</option>
                            @foreach (($allGroups ?? collect()) as $ag)
                                <option value="{{ $ag->id }}" @selected(isset($simulatedGroup) && $simulatedGroup && $simulatedGroup->id === $ag->id)>
                                    {{ $ag->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="md:col-span-4">
                    <label for="eff-board" class="block text-[12px] font-medium text-[#51627a] mb-1">Forum / Kategorie (optional)</label>
                    <select id="eff-board" name="board_id" class="obb-input w-full">
                        <option value="">— Global (kein spezifisches Forum) —</option>
                        @foreach ($boards as $b)
                            @php
                                $depth = (int) ($b->tree_depth ?? 0);
                                $indent = $depth > 0 ? str_repeat("\u{00A0}\u{00A0}\u{00A0}", $depth) : '';
                                $prefix = $b->is_category ? '[Kategorie] ' : ($depth > 0 ? '↳ ' : '');
                            @endphp
                            <option value="{{ $b->id }}" @selected($selectedBoard && $selectedBoard->id === $b->id)>
                                {{ $indent }}{{ $prefix }}{{ $b->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="eff-status" class="block text-[12px] font-medium text-[#51627a] mb-1">Status-Filter</label>
                    <select id="eff-status" name="status" class="obb-input w-full">
                        <option value="all" @selected($statusFilter === 'all')>Alle Rechte</option>
                        <option value="allowed" @selected($statusFilter === 'allowed')>Nur Erlaubt</option>
                        <option value="denied" @selected($statusFilter === 'denied')>Nur Verweigert</option>
                        <option value="module_off" @selected($statusFilter === 'module_off')>Modul inaktiv</option>
                    </select>
                </div>

                <div class="md:col-span-2 flex justify-end">
                    <button type="submit" class="acp-btn-primary w-full">Prüfen <span>›</span></button>
                </div>
            </form>
        </div>

        @if ($selectedUser || ! empty($simulateGuest))
            {{-- User / Simulation Context Summary --}}
            <div class="rounded-[6px] bg-white border border-[#e5edf5] px-5 py-4 flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[14px] font-semibold text-[#061b31]">
                            {{ ! empty($simulateGuest) ? 'Gast (nicht angemeldet)' : $selectedUser->name }}
                        </span>
                        @if (! empty($isSimulation))
                            <x-status-badge variant="info">Simulation (schreibgeschützt)</x-status-badge>
                        @endif
                        @if ($selectedUser && $selectedUser->is_admin && ! $selectedUser->is_banned)
                            <x-status-badge variant="danger">Owner / Root-Schutz</x-status-badge>
                        @endif
                        @if ($selectedUser && $selectedUser->is_banned)
                            <x-status-badge variant="danger">Gesperrt</x-status-badge>
                        @endif
                        @if ($selectedBoard)
                            <span class="text-[#94a3b8]">·</span>
                            <span class="text-[12.5px] text-[#51627a]">
                                Kontext: <strong class="text-[#061b31]">{{ $selectedBoard->is_category ? 'Kategorie' : 'Forum' }} „{{ $selectedBoard->title }}“</strong>
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-[12px]">
                        <span class="text-[#7d8ba4]">Aktive Gruppen:</span>
                        @forelse ($userGroups as $ug)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#dce4ef] font-medium"
                                  style="color: {{ $ug->badge_color }}">
                                {{ $ug->title }}
                                @if ($selectedUser && $selectedUser->user_group_id === $ug->id)
                                    <span class="text-[10.5px] text-[#7d8ba4]">(Hauptgruppe)</span>
                                @elseif (! empty($simulateGuest))
                                    <span class="text-[10.5px] text-[#7d8ba4]">(Gäste)</span>
                                @else
                                    <span class="text-[10.5px] text-[#7d8ba4]">(Zusatz)</span>
                                @endif
                            </span>
                        @empty
                            <span class="text-[#64748d]">Keine Gruppe zugewiesen</span>
                        @endforelse
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-[12px]">
                    <span class="px-2.5 py-1 rounded-[5px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#08734d] font-semibold acp-num">{{ $totalAllowed }} Erlaubt</span>
                    <span class="px-2.5 py-1 rounded-[5px] bg-[#fee8eb] border border-[#f9c2cb] text-[#b42331] font-semibold acp-num">{{ $totalDenied }} Verweigert</span>
                    @if ($totalModuleOff > 0)
                        <span class="px-2.5 py-1 rounded-[5px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] font-semibold acp-num">{{ $totalModuleOff }} Modul inaktiv</span>
                    @endif
                </div>
            </div>

            {{-- Live Text Search --}}
            <div class="flex items-center justify-between gap-3">
                <input type="search" id="eff-search" placeholder="Angezeigte Rechte durchsuchen…" class="obb-input w-full max-w-sm text-[12.5px]" autocomplete="off">
                <span class="text-[11.5px] text-[#64748d]">Konfliktregel: Explizites Verweigern gewinnt über Erlauben; lokal gewinnt über global.</span>
            </div>

            {{-- Permissions Breakdown --}}
            <div class="space-y-4">
                @forelse ($decisions as $secKey => $rows)
                    @php $secMeta = $sections[$secKey] ?? ['label' => $secKey, 'description' => '']; @endphp
                    <details class="eff-section rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden" open>
                        <summary class="px-5 py-3 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between gap-2 cursor-pointer select-none">
                            <div>
                                <span class="text-[13.5px] font-semibold text-[#061b31]">{{ $secMeta['label'] ?? $secMeta['title'] ?? $secKey }}</span>
                                @if (! empty($secMeta['description']))
                                    <span class="text-[11.5px] text-[#64748d] ml-2">{{ $secMeta['description'] }}</span>
                                @endif
                            </div>
                            <span class="acp-mono text-[11px] text-[#7d8ba4]">{{ count($rows) }} Einträge</span>
                        </summary>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10px] uppercase tracking-[0.05em] text-[#64748d]">
                                        <th class="px-5 py-2.5 w-[28%]">Berechtigung</th>
                                        <th class="px-4 py-2.5 w-[13%]">Ergebnis</th>
                                        <th class="px-4 py-2.5 w-[18%]">Quelle / Gruppe</th>
                                        <th class="px-4 py-2.5 w-[15%]">Ebene</th>
                                        <th class="px-5 py-2.5">Begründung</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#edf2f7]">
                                    @foreach ($rows as $pKey => $entry)
                                        @php
                                            $meta = $entry['meta'];
                                            $dec = $entry['decision'];
                                        @endphp
                                        <tr class="eff-row hover:bg-[#f8fafd]/70 transition-colors"
                                            data-search="{{ mb_strtolower($meta['label'].' '.$pKey.' '.$dec->sourceGroup.' '.$dec->sourceLevel.' '.$dec->reason) }}">
                                            <td class="px-5 py-2.5 align-top">
                                                <div class="text-[12.5px] font-medium text-[#061b31]">{{ $meta['label'] }}</div>
                                                <div class="acp-mono text-[10.5px] text-[#7d8ba4]">{{ $pKey }}</div>
                                            </td>
                                            <td class="px-4 py-2.5 align-top">
                                                @if ($dec->moduleDisabled)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] text-[11px] font-semibold">Modul inaktiv</span>
                                                @elseif ($dec->allowed)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-[4px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#08734d] text-[11px] font-semibold">Erlaubt</span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-[4px] bg-[#fee8eb] border border-[#f9c2cb] text-[#b42331] text-[11px] font-semibold">Verweigert</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2.5 align-top text-[12px] text-[#273951] font-medium">{{ $dec->sourceGroup }}</td>
                                            <td class="px-4 py-2.5 align-top text-[12px] text-[#51627a]">{{ $dec->sourceLevel }}</td>
                                            <td class="px-5 py-2.5 align-top text-[12px] text-[#51627a]">{{ $dec->reason }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @empty
                    <div class="rounded-[6px] bg-white border border-[#e5edf5] px-5 py-8 text-center text-[13px] text-[#64748d]">
                        Keine Berechtigungen entsprechen dem gewählten Filter.
                    </div>
                @endforelse
            </div>

            {{-- Effective Numeric Limits --}}
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="px-5 py-3 bg-[#f8fafd] border-b border-[#e5edf5]">
                    <h3 class="text-[13.5px] font-semibold text-[#061b31]">Effektive numerische Limits</h3>
                    <p class="text-[11.5px] text-[#64748d] mt-0.5">Bei mehreren Gruppen gilt automatisch der großzügigste Wert (harte Servergrenzen bleiben maßgeblich).</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10px] uppercase tracking-[0.05em] text-[#64748d]">
                                <th class="px-5 py-2.5">Limit</th>
                                <th class="px-4 py-2.5 w-44">Effektiver Wert</th>
                                <th class="px-5 py-2.5 w-64">Quelle</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#edf2f7]">
                            @foreach ($effectiveLimits as $lKey => $item)
                                @php
                                    $spec = $item['spec'];
                                    $res = $item['resolved'];
                                @endphp
                                <tr class="hover:bg-[#f8fafd]/70">
                                    <td class="px-5 py-2.5">
                                        <div class="text-[12.5px] font-medium text-[#061b31]">{{ $spec['label'] }}</div>
                                        <div class="text-[11px] text-[#64748d]">{{ $spec['description'] }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 acp-mono text-[12.5px] font-semibold text-[#061b31]">
                                        @if ($res['value'] === -1)
                                            <span class="text-[#08734d]">Unbegrenzt</span>
                                        @else
                                            {{ $res['value'] }} {{ $spec['unit'] }}
                                        @endif
                                    </td>
                                    <td class="px-5 py-2.5 text-[12px] text-[#51627a]">{{ $res['source'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <script>
        (function () {
            const input = document.getElementById('eff-search');
            if (!input) return;
            input.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                document.querySelectorAll('.eff-section').forEach(function (sec) {
                    let visible = 0;
                    sec.querySelectorAll('.eff-row').forEach(function (row) {
                        const hay = row.getAttribute('data-search') || '';
                        const match = q === '' || hay.indexOf(q) !== -1;
                        row.style.display = match ? '' : 'none';
                        if (match) visible++;
                    });
                    sec.style.display = visible > 0 ? '' : 'none';
                });
            });
        })();
    </script>
@endsection
