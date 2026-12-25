@extends('layouts.acp')

@section('title', 'Benutzergruppe bearbeiten: '.$group->title)

@section('content')
    <form method="POST" action="{{ route('acp.groups.update', $group) }}" class="space-y-5">
        @csrf
        @method('PUT')

        {{-- General Group Settings Card (including "Auf Team-Seite anzeigen") --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-3 h-3 rounded-full border border-black/10" style="background: {{ $group->badge_color }}"></span>
                    <div>
                        <div class="acp-mono text-[10px] uppercase tracking-[0.06em] text-[#00a6f4] font-semibold">Benutzergruppe #{{ $group->id }}</div>
                        <h2 class="text-[15px] font-semibold text-[#061b31]">{{ $group->title }}</h2>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('acp.groups.index') }}" class="obb-btn">← Zurück</a>
                    <button type="submit" class="acp-btn-primary">Speichern <span>›</span></button>
                </div>
            </div>

            <div class="p-5 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Gruppentitel (Plural)</label>
                        <input type="text" name="title" value="{{ old('title', $group->title) }}" required class="obb-input w-full">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Rollenname (Singular, optional)</label>
                        <input type="text" name="singular_title" value="{{ old('singular_title', $group->singular_title) }}" placeholder="z. B. {{ $group->resolvedSingularTitle() }}" class="obb-input w-full">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Farbe (Hellmodus)</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="badge_color" value="{{ old('badge_color', $group->badge_color) }}" class="h-[36px] w-12 rounded-[4px] border border-[#d4dee9] bg-white p-0.5 cursor-pointer" oninput="this.nextElementSibling.textContent = this.value">
                            <span class="acp-mono text-[11.5px] text-[#50617a]">{{ old('badge_color', $group->badge_color) }}</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Farbe (Dunkelmodus)</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="badge_color_dark" value="{{ old('badge_color_dark', $group->resolvedDarkColor()) }}" class="h-[36px] w-12 rounded-[4px] border border-[#d4dee9] bg-[#111827] p-0.5 cursor-pointer" oninput="this.nextElementSibling.textContent = this.value">
                            <span class="acp-mono text-[11.5px] text-[#50617a]">{{ old('badge_color_dark', $group->resolvedDarkColor()) }}</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Sortierung</label>
                        <input type="number" name="sort_order" value="{{ old('sort_order', $group->sort_order) }}" class="obb-input w-28 acp-mono">
                    </div>
                </div>

                <div class="pt-3 border-t border-dashed border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-[12.5px] font-medium text-[#061b31] cursor-pointer">
                        <input type="checkbox" name="is_team" value="1" @checked(old('is_team', $group->is_team))>
                        <span>Auf der Team-Seite anzeigen</span>
                    </label>
                    <p class="text-[11.5px] text-[#64748d]">
                        Konfliktregel: <strong>Verweigern</strong> schlägt <strong>Erlauben</strong> · <strong>Nicht gesetzt</strong> bleibt neutral (ideal für Basisgruppen).
                    </p>
                </div>
            </div>
        </div>

        {{-- Granular Permissions Search & Collapsible Sections --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden" id="acp-perm-editor">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-[14px] font-semibold text-[#061b31]">Globale Gruppenberechtigungen</h3>
                    <p class="text-[11.5px] text-[#64748d]">Dreistufige Steuerung pro Einzelrecht (Erlauben / Nicht gesetzt / Verweigern). Änderungen werden erst mit „Speichern“ aktiv.</p>
                </div>
                <input
                    type="search"
                    id="acp-perm-search"
                    aria-label="Berechtigungen durchsuchen"
                    placeholder="Rechte suchen (Name, Beschreibung, Key…)"
                    class="obb-input !py-1.5 !px-3 !text-[12.5px] w-full sm:w-72 bg-white"
                >
            </div>

            <div class="divide-y divide-[#e5edf5]">
                @foreach ($sections as $secKey => $secMeta)
                    @php
                        $secPerms = array_filter($allPermissions, fn ($m) => $m['section'] === $secKey);
                        $allowCount = 0; $denyCount = 0; $unsetCount = 0;
                        foreach ($secPerms as $pKey => $pMeta) {
                            $v = old('permissions.'.$pKey, $savedPermissions[$pKey] ?? 'unset');
                            if ($v === 'allow') $allowCount++;
                            elseif ($v === 'deny') $denyCount++;
                            else $unsetCount++;
                        }
                        $isAdminSection = $secKey === 'admin';
                    @endphp

                    <details class="acp-perm-section" data-section="{{ $secKey }}" @if (in_array($secKey, ['general', 'threads'], true)) open @endif>
                        <summary class="px-5 py-3.5 bg-[#fcfdff] hover:bg-[#f8fafd] cursor-pointer select-none flex flex-wrap items-center justify-between gap-3 list-none">
                            <div class="min-w-0">
                                <div class="text-[13.5px] font-semibold text-[#061b31]">{{ $secMeta['label'] }}</div>
                                <div class="text-[11.5px] text-[#64748d]">{{ $secMeta['description'] }}</div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <span class="acp-mono text-[11px] px-2 py-0.5 rounded-[4px] bg-[#e6f9ef] text-[#08734d]" data-sec-allow>{{ $allowCount }} erlaubt</span>
                                <span class="acp-mono text-[11px] px-2 py-0.5 rounded-[4px] bg-[#fee8eb] text-[#b42331]" data-sec-deny>{{ $denyCount }} verweigert</span>
                                <span class="acp-mono text-[11px] px-2 py-0.5 rounded-[4px] bg-[#f1f5f9] text-[#50617a]" data-sec-unset>{{ $unsetCount }} neutral</span>
                            </div>
                        </summary>

                        <div class="px-5 py-3 bg-white border-t border-dashed border-[#e5edf5] space-y-2.5">
                            {{-- Section Bulk Controls (never casually bulk-enables sensitive ACP permissions) --}}
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-dashed border-[#edf2f7] text-[11.5px]">
                                <span class="text-[#64748d]">
                                    Massenauswahl für sichtbare Rechte in „{{ $secMeta['label'] }}“:
                                    @if ($isAdminSection)
                                        <span class="text-[#9a5500] font-medium">(Kritische ACP-Rechte bitte einzeln prüfen)</span>
                                    @endif
                                </span>
                                <div class="inline-flex items-center gap-1.5">
                                    @if (! $isAdminSection)
                                        <button type="button" data-bulk-sec="{{ $secKey }}" data-bulk-val="allow" class="px-2 py-1 rounded-[4px] border border-[#b6f2c7] bg-[#e6f9ef] text-[#08734d] font-medium cursor-pointer hover:brightness-95">Alle erlauben</button>
                                    @endif
                                    <button type="button" data-bulk-sec="{{ $secKey }}" data-bulk-val="unset" class="px-2 py-1 rounded-[4px] border border-[#d4dee9] bg-[#f8fafd] text-[#50617a] font-medium cursor-pointer hover:bg-[#edf2f7]">Alle neutral</button>
                                    <button type="button" data-bulk-sec="{{ $secKey }}" data-bulk-val="deny" class="px-2 py-1 rounded-[4px] border border-[#fbc7cf] bg-[#fee8eb] text-[#b42331] font-medium cursor-pointer hover:brightness-95">Alle verweigern</button>
                                </div>
                            </div>

                            @foreach ($secPerms as $pKey => $pMeta)
                                @php
                                    $curVal = old('permissions.'.$pKey, $savedPermissions[$pKey] ?? 'unset');
                                    $modKey = $pMeta['module'] ?? null;
                                    $modInactive = $modKey !== null && array_key_exists($modKey, $featureFlags) && ! $featureFlags[$modKey];
                                    $isSensitive = (bool) ($pMeta['sensitive'] ?? false);
                                @endphp
                                <div
                                    class="acp-perm-row flex flex-col sm:flex-row sm:items-center justify-between gap-3 py-2.5 border-b border-[#f1f5f9] last:border-b-0 {{ $modInactive ? 'opacity-70' : '' }}"
                                    data-perm-key="{{ $pKey }}"
                                    data-perm-sensitive="{{ $isSensitive ? '1' : '0' }}"
                                    data-perm-search="{{ mb_strtolower($pKey.' '.$pMeta['label'].' '.$pMeta['description']) }}"
                                >
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="text-[13px] font-semibold text-[#061b31]">{{ $pMeta['label'] }}</span>
                                            <code class="acp-mono text-[10px] px-1.5 py-0.2 rounded bg-[#f8fafd] border border-[#e5edf5] text-[#64748d]">{{ $pKey }}</code>
                                            @if ($modInactive)
                                                <span class="acp-mono text-[10px] px-1.5 py-0.5 rounded bg-[#fff2d8] border border-[#fde0a3] text-[#9a5500] font-semibold">Modul deaktiviert (unwirksam)</span>
                                            @endif
                                        </div>
                                        <div class="text-[11.5px] text-[#64748d] mt-0.5">{{ $pMeta['description'] }}</div>
                                    </div>

                                    {{-- Clear 3-State Segmented Radio Selector --}}
                                    <div class="inline-flex rounded-[5px] border border-[#d4dee9] overflow-hidden shrink-0 text-[11.5px]" role="radiogroup" aria-label="{{ $pMeta['label'] }}">
                                        @foreach (['allow' => 'Erlauben', 'unset' => 'Nicht gesetzt', 'deny' => 'Verweigern'] as $optVal => $optLabel)
                                            <label class="cursor-pointer select-none">
                                                <input
                                                    type="radio"
                                                    name="permissions[{{ $pKey }}]"
                                                    value="{{ $optVal }}"
                                                    class="sr-only peer"
                                                    @checked($curVal === $optVal)
                                                >
                                                <span class="block px-2.5 py-1.5 border-r last:border-r-0 border-[#e5edf5] transition-colors
                                                    @if ($optVal === 'allow') peer-checked:bg-[#08734d] peer-checked:text-white bg-white text-[#50617a] hover:bg-[#f0f9ff]
                                                    @elseif ($optVal === 'deny') peer-checked:bg-[#b42331] peer-checked:text-white bg-white text-[#50617a] hover:bg-[#fff5f6]
                                                    @else peer-checked:bg-[#00bcff] peer-checked:text-[#061b31] peer-checked:font-semibold bg-white text-[#50617a] hover:bg-[#f8fafd] @endif">
                                                    {{ $optLabel }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endforeach

                {{-- Numeric Group Limits Section --}}
                <details class="acp-perm-section" data-section="limits">
                    <summary class="px-5 py-3.5 bg-[#fcfdff] hover:bg-[#f8fafd] cursor-pointer select-none flex flex-wrap items-center justify-between gap-3 list-none">
                        <div>
                            <div class="text-[13.5px] font-semibold text-[#061b31]">Grenzwerte &amp; Limits</div>
                            <div class="text-[11.5px] text-[#64748d]">Numerische Gruppenlimits (Standard/Vererben, Unbegrenzt oder eigener Wert; harte Serverlimits haben stets Vorrang).</div>
                        </div>
                        <span class="acp-mono text-[11px] px-2 py-0.5 rounded-[4px] bg-[#f0f9ff] text-[#0069a8]">{{ count($limits) }} Grenzwerte</span>
                    </summary>

                    <div class="px-5 py-4 bg-white border-t border-dashed border-[#e5edf5] space-y-3">
                        @foreach ($limits as $lKey => $lSpec)
                            @php
                                $savedVal = $savedLimits[$lKey] ?? null;
                                $curMode = $savedVal === null ? 'inherit' : ((int) $savedVal === -1 ? 'unlimited' : 'custom');
                                $curNum = $curMode === 'custom' ? (int) $savedVal : ($lSpec['default'] >= 0 ? $lSpec['default'] : 0);
                            @endphp
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 py-2.5 border-b border-[#f1f5f9] last:border-b-0">
                                <div class="min-w-0">
                                    <div class="text-[13px] font-semibold text-[#061b31]">{{ $lSpec['label'] }}</div>
                                    <div class="text-[11.5px] text-[#64748d]">
                                        {{ $lSpec['description'] }}
                                        <span class="acp-mono">(Standard: {{ $lSpec['default'] === -1 ? 'Unbegrenzt' : $lSpec['default'].' '.$lSpec['unit'] }})</span>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <select name="limits[{{ $lKey }}][mode]" class="obb-input !py-1 !text-[12px]" onchange="this.nextElementSibling.style.display = this.value === 'custom' ? 'inline-flex' : 'none'">
                                        <option value="inherit" @selected($curMode === 'inherit')>Standard / Vererben</option>
                                        @if ($lSpec['allow_unlimited'])
                                            <option value="unlimited" @selected($curMode === 'unlimited')>Unbegrenzt</option>
                                        @endif
                                        <option value="custom" @selected($curMode === 'custom')>Eigener Wert</option>
                                    </select>
                                    <div class="items-center gap-1.5" style="display: {{ $curMode === 'custom' ? 'inline-flex' : 'none' }};">
                                        <input type="number" name="limits[{{ $lKey }}][value]" value="{{ $curNum }}" min="{{ $lSpec['min'] }}" max="{{ $lSpec['max'] }}" class="obb-input w-24 !py-1 !text-[12px] acp-mono">
                                        <span class="text-[11.5px] text-[#64748d]">{{ $lSpec['unit'] }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </details>
            </div>

            <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-end gap-2">
                <a href="{{ route('acp.groups.index') }}" class="obb-btn">Zurück zur Übersicht</a>
                <button type="submit" class="acp-btn-primary">Änderungen speichern <span>›</span></button>
            </div>
        </div>
    </form>

    <script>
        (function() {
            var editor = document.getElementById('acp-perm-editor');
            if (!editor) return;

            var searchInput = document.getElementById('acp-perm-search');
            var sections = Array.prototype.slice.call(editor.querySelectorAll('.acp-perm-section'));

            function updateSectionCounts(sec) {
                var rows = sec.querySelectorAll('.acp-perm-row');
                var a = 0, d = 0, u = 0;
                rows.forEach(function(r) {
                    var checked = r.querySelector('input[type="radio"]:checked');
                    var v = checked ? checked.value : 'unset';
                    if (v === 'allow') a++;
                    else if (v === 'deny') d++;
                    else u++;
                });
                var aEl = sec.querySelector('[data-sec-allow]');
                var dEl = sec.querySelector('[data-sec-deny]');
                var uEl = sec.querySelector('[data-sec-unset]');
                if (aEl) aEl.textContent = a + ' erlaubt';
                if (dEl) dEl.textContent = d + ' verweigert';
                if (uEl) uEl.textContent = u + ' neutral';
            }

            editor.addEventListener('change', function(e) {
                if (e.target && e.target.type === 'radio') {
                    var sec = e.target.closest('.acp-perm-section');
                    if (sec) updateSectionCounts(sec);
                }
            });

            editor.querySelectorAll('[data-bulk-sec]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var secKey = btn.getAttribute('data-bulk-sec');
                    var val = btn.getAttribute('data-bulk-val');
                    var sec = editor.querySelector('.acp-perm-section[data-section="' + secKey + '"]');
                    if (!sec) return;
                    sec.querySelectorAll('.acp-perm-row').forEach(function(row) {
                        if (row.style.display === 'none') return;
                        if (val === 'allow' && row.getAttribute('data-perm-sensitive') === '1') return;
                        var radio = row.querySelector('input[type="radio"][value="' + val + '"]');
                        if (radio) radio.checked = true;
                    });
                    updateSectionCounts(sec);
                });
            });

            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    var q = searchInput.value.trim().toLowerCase();
                    sections.forEach(function(sec) {
                        var rows = sec.querySelectorAll('.acp-perm-row');
                        if (rows.length === 0) return;
                        var matches = 0;
                        rows.forEach(function(row) {
                            var hay = row.getAttribute('data-perm-search') || '';
                            var show = !q || hay.indexOf(q) !== -1;
                            row.style.display = show ? '' : 'none';
                            if (show) matches++;
                        });
                        if (q) {
                            sec.style.display = matches > 0 ? '' : 'none';
                            if (matches > 0) sec.open = true;
                        } else {
                            sec.style.display = '';
                        }
                    });
                });
            }
        })();
    </script>
@endsection
