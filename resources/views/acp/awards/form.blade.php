@extends('layouts.acp')

@section('title', $isEdit ? 'Auszeichnung bearbeiten: '.$award->name : 'Auszeichnung hinzufügen')

@section('content')
    @php
        $initialRules = old('rules_json')
            ? json_decode((string) old('rules_json'), true)
            : ($award->rules ?: ['match' => 'all', 'conditions' => [['type' => 'metric', 'source' => 'core', 'metric' => 'posts_count', 'operator' => 'gte', 'value' => 10]]]);
        $selectedIcon = old('icon', $award->icon ?: 'star');
        $selectedColor = old('color', $award->color ?: '#00a6f4');
        $selectedMode = old('grant_mode', $award->grant_mode ?: 'automatic');
    @endphp

    <form
        id="acp-award-form"
        method="POST"
        action="{{ $isEdit ? route('acp.awards.update', $award) : route('acp.awards.store') }}"
        class="space-y-5"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-4 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-[16px] font-semibold text-[#061b31]">
                        {{ $isEdit ? 'Auszeichnung bearbeiten' : 'Neue Auszeichnung anlegen' }}
                    </h2>
                    <p class="text-[12px] text-[#51627A] mt-0.5">Name, Profiltext, Icon, Farbe und Vergaberegeln festlegen.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('acp.awards.index') }}" class="acp-btn-secondary">Abbrechen</a>
                    <button type="submit" class="acp-btn-primary">Speichern</button>
                </div>
            </div>

            <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
                {{-- Left: Core Fields --}}
                <div class="lg:col-span-8 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="award-name" class="block text-[12.5px] font-semibold text-[#061b31] mb-1">Name *</label>
                            <input id="award-name" type="text" name="name" value="{{ old('name', $award->name) }}" required maxlength="120" class="obb-input w-full" oninput="window.acpAwardSyncPreview()">
                            @error('name')<p class="text-[11.5px] text-[#b42331] mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="award-sort" class="block text-[12.5px] font-semibold text-[#061b31] mb-1">Reihenfolge</label>
                            <input id="award-sort" type="number" name="sort_order" value="{{ old('sort_order', $award->sort_order ?? 10) }}" min="0" max="99999" class="obb-input w-full acp-num">
                        </div>
                    </div>

                    <div>
                        <label for="award-desc" class="block text-[12.5px] font-semibold text-[#061b31] mb-1">Kurzbeschreibung im Profil *</label>
                        <input id="award-desc" type="text" name="description" value="{{ old('description', $award->description) }}" required maxlength="255" class="obb-input w-full" oninput="window.acpAwardSyncPreview(); window.acpAwardCheckThresholdHint();">
                        <p id="award-threshold-hint" class="hidden mt-1.5 text-[12px] text-[#8a5200] bg-[#fff2d8] border border-[#f9b900]/45 rounded-[4px] px-2.5 py-1.5">
                            Hinweis: Die Kurzbeschreibung enthält noch eine abweichende Zahl gegenüber dem geänderten Schwellenwert – bitte bei Bedarf anpassen.
                        </p>
                        @error('description')<p class="text-[11.5px] text-[#b42331] mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="award-color" class="block text-[12.5px] font-semibold text-[#061b31] mb-1">Farbe</label>
                            <div class="flex items-center gap-2">
                                <input id="award-color" type="color" name="color" value="{{ $selectedColor }}" class="w-10 h-[36px] rounded-[4px] border border-[#d4dee9] bg-white p-0.5 cursor-pointer" oninput="window.acpAwardSyncPreview()">
                                <select onchange="if (this.value) { document.getElementById('award-color').value = this.value; window.acpAwardSyncPreview(); }" class="obb-input flex-1">
                                    <option value="">Farbton wählen…</option>
                                    @foreach ($colorPresets as $hex => $label)
                                        <option value="{{ $hex }}" @selected(strtolower($selectedColor) === strtolower($hex))>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="award-status" class="block text-[12.5px] font-semibold text-[#061b31] mb-1">Status</label>
                            <select id="award-status" name="status" class="obb-input w-full">
                                <option value="active" @selected(old('status', $award->status) === 'active')>Aktiv</option>
                                <option value="paused" @selected(old('status', $award->status) === 'paused')>Pausiert</option>
                            </select>
                        </div>
                    </div>

                    @include('acp.boards._icon-picker', [
                        'pickerId' => 'acp-award-icon-picker',
                        'inputId' => 'award-icon',
                        'inputName' => 'icon',
                        'selectedIcon' => $selectedIcon,
                        'showColors' => false,
                        'showUpload' => false,
                        'showPreview' => false,
                        'showAuto' => false,
                        'heading' => 'Auszeichnungs-Icon',
                        'subheading' => 'Wähle ein passendes Symbol aus der gemeinsamen Standard-Icon-Bibliothek.',
                        'onSelectCallback' => 'acpAwardSyncPreview',
                        'colSpanClass' => '',
                    ])

                    <div>
                        <label for="award-grant-mode" class="block text-[12.5px] font-semibold text-[#061b31] mb-1">Vergabeart</label>
                        <select id="award-grant-mode" name="grant_mode" class="obb-input w-full sm:w-72" onchange="window.acpAwardToggleRuleEditor()">
                            <option value="automatic" @selected($selectedMode === 'automatic')>Automatisch (nach Regeln)</option>
                            <option value="manual" @selected($selectedMode === 'manual')>Ausschließlich manuell (Team)</option>
                            <option value="both" @selected($selectedMode === 'both')>Beides (Automatisch &amp; Manuell)</option>
                        </select>
                    </div>
                </div>

                {{-- Right: Live Light & Dark Profile Row Preview --}}
                <div class="lg:col-span-4 space-y-3">
                    <div class="text-[12.5px] font-semibold text-[#061b31]">Vorschau im Profil (Hell &amp; Dunkel)</div>

                    <div class="rounded-[6px] border border-[#e5edf5] bg-white p-4 flex items-center gap-3">
                        <span id="award-prev-circle-light" class="w-9 h-9 rounded-full flex items-center justify-center text-white shrink-0" style="background-color: {{ $selectedColor }};">{!! \App\Support\BoardIcons::svg($selectedIcon, 'w-4 h-4', 2) !!}</span>
                        <div class="min-w-0">
                            <div id="award-prev-name-light" class="text-[13.5px] font-semibold text-[#061b31] truncate">{{ old('name', $award->name ?: 'Auszeichnungsname') }}</div>
                            <div id="award-prev-desc-light" class="text-[12px] text-[#64748d] truncate">{{ old('description', $award->description ?: 'Kurztext im Profil') }}</div>
                        </div>
                    </div>

                    <div class="rounded-[6px] border border-[#29364A] bg-[#162033] p-4 flex items-center gap-3">
                        <span id="award-prev-circle-dark" class="w-9 h-9 rounded-full flex items-center justify-center text-white shrink-0" style="background-color: {{ $selectedColor }};">{!! \App\Support\BoardIcons::svg($selectedIcon, 'w-4 h-4', 2) !!}</span>
                        <div class="min-w-0">
                            <div id="award-prev-name-dark" class="text-[13.5px] font-semibold text-[#F1F5F9] truncate">{{ old('name', $award->name ?: 'Auszeichnungsname') }}</div>
                            <div id="award-prev-desc-dark" class="text-[12px] text-[#B4C2D7] truncate">{{ old('description', $award->description ?: 'Kurztext im Profil') }}</div>
                        </div>
                    </div>

                    @if ($isEdit)
                        <div class="rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] p-3.5 text-[12px] text-[#51627A] space-y-1.5">
                            <div class="font-semibold text-[#061b31]">Hinweis zu Regeländerungen</div>
                            <p>Bereits erreichte Auszeichnungen bleiben als Meilenstein erhalten, auch wenn Schwellenwerte erhöht werden. Neue oder gesenkte Regeln greifen nach dem Speichern über „Vergaben nachberechnen“.</p>
                            <a href="{{ route('acp.awards.recipients', $award) }}" class="inline-block font-semibold text-[#0069a8] hover:underline pt-1">Empfängerliste öffnen ›</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Visual Rule Editor (AND / OR + 1-level Subgroups) --}}
        <div id="acp-award-rules-card" class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden {{ $selectedMode === 'manual' ? 'hidden' : '' }}">
            <div class="px-5 py-4 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-[15px] font-semibold text-[#061b31]">Vergabebedingungen</h3>
                    <p class="text-[12px] text-[#51627A] mt-0.5">Kombiniere Kennzahlen aus Kern und aktiven Modulen mit UND / ODER (inkl. Untergruppen).</p>
                </div>
                <div class="flex items-center gap-2">
                    <label for="award-root-match" class="text-[12px] font-medium text-[#51627A]">Verknüpfung:</label>
                    <select id="award-root-match" class="obb-input !h-[34px] !py-1" onchange="window.acpAwardRenderSummary()">
                        <option value="all" @selected(($initialRules['match'] ?? 'all') === 'all')>Alle Bedingungen erfüllen (UND)</option>
                        <option value="any" @selected(($initialRules['match'] ?? 'all') === 'any')>Mindestens eine Bedingung erfüllen (ODER)</option>
                    </select>
                </div>
            </div>

            <div class="p-5 space-y-4">
                @if ($missingDeps !== [])
                    <div class="rounded-[6px] bg-[#fff2d8] border border-[#f9b900]/45 px-4 py-2.5 text-[12.5px] text-[#8a5200]">
                        <strong>Abhängigkeit pausiert:</strong> {{ implode(', ', $missingDeps) }}. Gespeicherte Bedingungen bleiben erhalten; UND-Regeln warten bis zur Reaktivierung, gültige ODER-Zweige bleiben aktiv.
                    </div>
                @endif

                <div id="award-rules-container" class="space-y-3"></div>

                <div class="flex flex-wrap items-center gap-2 pt-2">
                    <button type="button" onclick="window.acpAwardAddCondition()" class="acp-btn-secondary">+ Bedingung hinzufügen</button>
                    <button type="button" onclick="window.acpAwardAddGroup()" class="acp-btn-secondary">+ Untergruppe (UND / ODER)</button>
                </div>

                <div class="rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] px-4 py-3">
                    <div class="text-[11.5px] font-semibold text-[#51627A] mb-1">Zusammengefasste Regel</div>
                    <div id="award-rule-summary-text" class="text-[13px] font-medium text-[#061b31]">{{ $ruleSummary }}</div>
                </div>

                @error('rules_json')
                    <p class="text-[12px] font-medium text-[#b42331]">{{ $message }}</p>
                @enderror

                <input type="hidden" name="rules_json" id="award-rules-json" value="{{ e(json_encode($initialRules)) }}">
            </div>
        </div>
    </form>

    <script>
        (function () {
            const catalog = @json($catalog);
            const initialRules = @json($initialRules);
            const initialNumbers = (document.getElementById('award-desc')?.value || '').match(/\d+/g) || [];
            let state = (initialRules && Array.isArray(initialRules.conditions))
                ? JSON.parse(JSON.stringify(initialRules))
                : { match: 'all', conditions: [{ type: 'metric', source: 'core', metric: 'posts_count', operator: 'gte', value: 10 }] };

            function buildMetricOptions(selectedSource, selectedMetric) {
                let html = '';
                Object.keys(catalog).forEach(function (srcKey) {
                    const src = catalog[srcKey];
                    const isSelectedSrc = srcKey === selectedSource;
                    if (!src.available && !isSelectedSrc) return;
                    const labelSuffix = src.available ? '' : ' (' + (src.unavailable_reason || 'deaktiviert') + ')';
                    html += '<optgroup label="' + src.source_label + labelSuffix + '">';
                    Object.keys(src.metrics).forEach(function (mKey) {
                        const m = src.metrics[mKey];
                        const val = srcKey + ':' + mKey;
                        const sel = (srcKey === selectedSource && mKey === selectedMetric) ? ' selected' : '';
                        html += '<option value="' + val + '"' + sel + '>' + m.label + '</option>';
                    });
                    html += '</optgroup>';
                });
                return html;
            }

            function renderRowHtml(cond, pathStr) {
                const src = cond.source || 'core';
                const metric = cond.metric || 'posts_count';
                const val = cond.value || 1;
                const unit = catalog[src]?.metrics?.[metric]?.unit || '';
                return '<div class="flex flex-wrap items-center gap-2 p-2.5 rounded-[5px] bg-[#f8fafd] border border-[#e5edf5]">'
                    + '<select class="obb-input flex-1 min-w-[220px]" onchange="window.acpAwardUpdateMetric(\'' + pathStr + '\', this.value)">'
                    + buildMetricOptions(src, metric)
                    + '</select>'
                    + '<span class="text-[12px] font-medium text-[#51627A] px-1">mindestens</span>'
                    + '<input type="number" min="1" max="1000000" value="' + val + '" class="obb-input w-24 acp-num" oninput="window.acpAwardUpdateValue(\'' + pathStr + '\', this.value)">'
                    + '<span class="text-[12px] text-[#64748d] min-w-[60px]">' + unit + '</span>'
                    + '<button type="button" onclick="window.acpAwardRemove(\'' + pathStr + '\')" class="obb-btn-danger !h-[32px] !px-2.5" title="Entfernen">✕</button>'
                    + '</div>';
            }

            function renderAll() {
                const container = document.getElementById('award-rules-container');
                const rootMatchEl = document.getElementById('award-root-match');
                if (rootMatchEl) state.match = rootMatchEl.value;
                if (!container) return;

                let html = '';
                state.conditions.forEach(function (item, idx) {
                    if (item.type === 'group') {
                        html += '<div class="rounded-[6px] border border-[#b8e6fe] bg-[#f0f9ff]/40 p-3.5 space-y-2.5">';
                        html += '<div class="flex flex-wrap items-center justify-between gap-2">';
                        html += '<select class="obb-input !h-[32px] !py-1 !text-[12px]" onchange="window.acpAwardUpdateGroupMatch(' + idx + ', this.value)">'
                            + '<option value="all"' + (item.match === 'all' ? ' selected' : '') + '>Untergruppe: Alle erfüllen (UND)</option>'
                            + '<option value="any"' + (item.match === 'any' ? ' selected' : '') + '>Untergruppe: Mindestens eine erfüllen (ODER)</option>'
                            + '</select>';
                        html += '<div class="flex items-center gap-1.5">'
                            + '<button type="button" onclick="window.acpAwardAddCondition(' + idx + ')" class="obb-btn !h-[30px] !px-2.5 !text-[12px]">+ Zeile</button>'
                            + '<button type="button" onclick="window.acpAwardRemove(\'' + idx + '\')" class="obb-btn-danger !h-[30px] !px-2.5 !text-[12px]">Gruppe entfernen</button>'
                            + '</div></div>';
                        html += '<div class="space-y-2">';
                        (item.conditions || []).forEach(function (sub, sIdx) {
                            html += renderRowHtml(sub, idx + '.' + sIdx);
                        });
                        html += '</div></div>';
                    } else {
                        html += renderRowHtml(item, String(idx));
                    }
                });

                container.innerHTML = html;
                syncHiddenAndSummary();
            }

            function describeNode(node) {
                const joiner = node.match === 'any' ? ' ODER ' : ' UND ';
                return (node.conditions || []).map(function (item) {
                    if (item.type === 'group') return '(' + describeNode(item) + ')';
                    const src = catalog[item.source];
                    const m = src?.metrics?.[item.metric];
                    if (!m) return item.source + '.' + item.metric + ' >= ' + item.value;
                    let t = m.summary_template.replace(':value', String(item.value));
                    if (item.source !== 'core' && src) t = src.source_label + ': ' + t;
                    return t;
                }).join(joiner);
            }

            function syncHiddenAndSummary() {
                const input = document.getElementById('award-rules-json');
                if (input) input.value = JSON.stringify(state);
                const sum = document.getElementById('award-rule-summary-text');
                if (sum) sum.textContent = describeNode(state) || 'Keine Bedingungen definiert';
                window.acpAwardCheckThresholdHint();
            }

            function getByPath(pathStr) {
                const parts = pathStr.split('.').map(Number);
                return parts.length === 2 ? state.conditions[parts[0]].conditions[parts[1]] : state.conditions[parts[0]];
            }

            window.acpAwardAddCondition = function (groupIdx) {
                const row = { type: 'metric', source: 'core', metric: 'posts_count', operator: 'gte', value: 5 };
                if (typeof groupIdx === 'number') {
                    state.conditions[groupIdx].conditions.push(row);
                } else {
                    state.conditions.push(row);
                }
                renderAll();
            };

            window.acpAwardAddGroup = function () {
                state.conditions.push({
                    type: 'group',
                    match: 'any',
                    conditions: [
                        { type: 'metric', source: 'core', metric: 'threads_with_other_replies', operator: 'gte', value: 5 },
                    ],
                });
                renderAll();
            };

            window.acpAwardUpdateGroupMatch = function (idx, val) {
                state.conditions[idx].match = val === 'any' ? 'any' : 'all';
                syncHiddenAndSummary();
            };

            window.acpAwardUpdateMetric = function (pathStr, combined) {
                const [src, metric] = combined.split(':');
                const target = getByPath(pathStr);
                if (target) {
                    target.source = src;
                    target.metric = metric;
                    renderAll();
                }
            };

            window.acpAwardUpdateValue = function (pathStr, val) {
                const target = getByPath(pathStr);
                if (target) {
                    target.value = Math.max(1, parseInt(val || '1', 10) || 1);
                    syncHiddenAndSummary();
                }
            };

            window.acpAwardRemove = function (pathStr) {
                const parts = pathStr.split('.').map(Number);
                if (parts.length === 2) {
                    state.conditions[parts[0]].conditions.splice(parts[1], 1);
                    if (state.conditions[parts[0]].conditions.length === 0) {
                        state.conditions.splice(parts[0], 1);
                    }
                } else {
                    state.conditions.splice(parts[0], 1);
                }
                renderAll();
            };

            window.acpAwardRenderSummary = function () {
                const rootMatchEl = document.getElementById('award-root-match');
                if (rootMatchEl) state.match = rootMatchEl.value;
                syncHiddenAndSummary();
            };

            window.acpAwardToggleRuleEditor = function () {
                const mode = document.getElementById('award-grant-mode')?.value || 'automatic';
                const card = document.getElementById('acp-award-rules-card');
                if (card) card.classList.toggle('hidden', mode === 'manual');
            };

            window.acpAwardSyncPreview = function (iconVal, iconSvgHtml) {
                const name = document.getElementById('award-name')?.value || 'Auszeichnungsname';
                const desc = document.getElementById('award-desc')?.value || 'Kurztext im Profil';
                const color = document.getElementById('award-color')?.value || '#00a6f4';
                ['light', 'dark'].forEach(function (m) {
                    const nEl = document.getElementById('award-prev-name-' + m);
                    const dEl = document.getElementById('award-prev-desc-' + m);
                    const cEl = document.getElementById('award-prev-circle-' + m);
                    if (nEl) nEl.textContent = name;
                    if (dEl) dEl.textContent = desc;
                    if (cEl) {
                        cEl.style.backgroundColor = color;
                        if (iconSvgHtml) {
                            cEl.innerHTML = iconSvgHtml;
                            const svg = cEl.querySelector('svg');
                            if (svg) svg.setAttribute('class', 'w-4 h-4');
                        }
                    }
                });
            };

            window.acpAwardCheckThresholdHint = function () {
                const hint = document.getElementById('award-threshold-hint');
                const desc = document.getElementById('award-desc')?.value || '';
                if (!hint || initialNumbers.length === 0) return;
                const currentValues = [];
                (state.conditions || []).forEach(function (item) {
                    if (item.type === 'group') {
                        (item.conditions || []).forEach(function (s) { currentValues.push(String(s.value)); });
                    } else {
                        currentValues.push(String(item.value));
                    }
                });
                const descNums = desc.match(/\d+/g) || [];
                const mismatch = descNums.length > 0 && currentValues.length > 0 && !descNums.some(function (n) { return currentValues.includes(n); });
                hint.classList.toggle('hidden', !mismatch);
            };

            renderAll();
        })();
    </script>
@endsection
