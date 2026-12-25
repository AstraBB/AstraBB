@extends('layouts.acp')

@section('title', 'Forenrechte: '.$board->title)

@section('content')
    <style>
        .obb-tri-board {
            display: inline-flex;
            align-items: stretch;
            border: 1px solid #d4dee9;
            border-radius: 5px;
            overflow: hidden;
            background: #f8fafd;
        }
        .obb-tri-board label {
            position: relative;
            margin: 0;
            cursor: pointer;
        }
        .obb-tri-board input[type="radio"] {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .obb-tri-board span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 78px;
            padding: 5px 10px;
            font-size: 11.5px;
            font-weight: 500;
            color: #51627a;
            border-right: 1px solid #dce4ef;
            transition: background-color 120ms ease, color 120ms ease;
            user-select: none;
        }
        .obb-tri-board label:last-child span {
            border-right: 0;
        }
        .obb-tri-board input[value="allow"]:checked + span {
            background: #08734d;
            color: #ffffff;
            font-weight: 600;
        }
        .obb-tri-board input[value="deny"]:checked + span {
            background: #b42331;
            color: #ffffff;
            font-weight: 600;
        }
        .obb-tri-board input[value="inherit"]:checked + span {
            background: #e7eef6;
            color: #061b31;
            font-weight: 600;
        }
    </style>

    <div class="space-y-5">
        {{-- Header & Group Selector --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="acp-mono text-[10px] uppercase tracking-[0.06em] text-[#00a6f4] font-semibold">
                        {{ $board->is_category ? 'Kategorie' : 'Forum' }} #{{ $board->id }} · Vererbte &amp; lokale Rechte
                    </div>
                    <h2 class="text-[15px] font-semibold text-[#061b31] mt-0.5">{{ $board->title }}</h2>
                    <p class="text-[12px] text-[#64748d] mt-0.5">
                        Lokale Einträge überschreiben Elternforen, Kategorien und globale Gruppenrechte. „Vererben“ übernimmt den geerbten Wert.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('acp.boards.edit', $board) }}" class="obb-btn">← Forum bearbeiten</a>
                    <a href="{{ route('acp.permissions.effective', ['board_id' => $board->id]) }}" class="obb-btn">Effektive Rechte prüfen ›</a>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-white flex flex-wrap items-center justify-between gap-3">
                <form method="GET" action="{{ route('acp.boards.permissions', $board) }}" class="flex flex-wrap items-center gap-2.5">
                    <label for="board-perm-group" class="text-[12.5px] font-medium text-[#51627a]">Benutzergruppe:</label>
                    <select id="board-perm-group" name="group_id" onchange="this.form.submit()" class="obb-input min-w-[230px]">
                        @foreach ($groups as $g)
                            <option value="{{ $g->id }}" @selected($selectedGroup && $selectedGroup->id === $g->id)>
                                {{ $g->title }}
                            </option>
                        @endforeach
                    </select>
                </form>

                <div class="flex flex-wrap items-center gap-2">
                    <input type="search" id="board-perm-search" placeholder="Recht filtern…" class="obb-input w-56 text-[12.5px]" autocomplete="off">
                    @if ($selectedGroup)
                        <form method="POST" action="{{ route('acp.boards.permissions.reset', $board) }}"
                              onsubmit="return confirm('Alle lokalen Überschreibungen für „{{ $selectedGroup->title }}“ in diesem {{ $board->is_category ? 'Bereich' : 'Forum' }} wirklich auf Vererben zurücksetzen?');">
                            @csrf
                            <input type="hidden" name="user_group_id" value="{{ $selectedGroup->id }}">
                            <button type="submit" class="obb-btn-danger text-[12.5px]">Alle lokalen Rechte zurücksetzen</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        @if ($selectedGroup)
            @php
                $sections = \App\Permissions\PermissionRegistry::sections();
                $groupedBoardPerms = [];
                foreach ($boardPerms as $pKey => $pMeta) {
                    $groupedBoardPerms[$pMeta['section']][$pKey] = $pMeta;
                }
                $overrideCount = 0;
                foreach ($boardPerms as $pKey => $_) {
                    $cur = $localOverrides[$pKey] ?? 'inherit';
                    if ($cur === 'allow' || $cur === 'deny') {
                        $overrideCount++;
                    }
                }
            @endphp

            <form method="POST" action="{{ route('acp.boards.permissions.update', $board) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="user_group_id" value="{{ $selectedGroup->id }}">

                <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                    <div class="px-5 py-3 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2.5 text-[12.5px]">
                            <span class="font-semibold" style="color: {{ $selectedGroup->badge_color }}">{{ $selectedGroup->title }}</span>
                            <span class="text-[#94a3b8]">·</span>
                            <span class="text-[#51627a]">
                                <strong class="text-[#061b31]">{{ $overrideCount }}</strong> lokale Überschreibung{{ $overrideCount === 1 ? '' : 'en' }} aktiv
                            </span>
                        </div>
                        <button type="submit" class="acp-btn-primary">Forenrechte speichern <span>›</span></button>
                    </div>

                    <div class="divide-y divide-[#e5edf5]">
                        @foreach ($groupedBoardPerms as $secKey => $secPerms)
                            @php $secMeta = $sections[$secKey] ?? ['label' => $secKey, 'description' => '']; @endphp
                            <div class="board-perm-section">
                                <div class="px-5 py-2.5 bg-[#fcfdff] border-b border-[#edf2f7] flex items-center justify-between gap-2">
                                    <div>
                                        <span class="text-[12.5px] font-semibold text-[#061b31]">{{ $secMeta['label'] ?? $secMeta['title'] ?? $secKey }}</span>
                                        @if (! empty($secMeta['description']))
                                            <span class="text-[11.5px] text-[#64748d] ml-2">{{ $secMeta['description'] }}</span>
                                        @endif
                                    </div>
                                    <span class="acp-mono text-[10.5px] text-[#7d8ba4]">{{ count($secPerms) }} Rechte</span>
                                </div>

                                <div class="divide-y divide-[#edf2f7]">
                                    @foreach ($secPerms as $pKey => $pMeta)
                                        @php
                                            $currentVal = $localOverrides[$pKey] ?? 'inherit';
                                            if (! in_array($currentVal, ['allow', 'deny', 'inherit'], true)) {
                                                $currentVal = 'inherit';
                                            }
                                            $inh = $inheritedInfo[$pKey] ?? ['value' => 'unset', 'source' => 'Global nicht gesetzt'];
                                            $modFlag = $pMeta['module'] ?? null;
                                            $modDisabled = $modFlag !== null && empty($featureFlags[$modFlag]);
                                        @endphp
                                        <div class="board-perm-row px-5 py-3 flex flex-col lg:flex-row lg:items-center justify-between gap-3 hover:bg-[#f8fafd]/70 transition-colors"
                                             data-search="{{ mb_strtolower($pMeta['label'].' '.$pMeta['description'].' '.$pKey) }}">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-[13px] font-medium text-[#061b31]">{{ $pMeta['label'] }}</span>
                                                    @if ($modDisabled)
                                                        <span class="px-1.5 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] acp-mono text-[10px] font-semibold uppercase">Modul inaktiv</span>
                                                    @endif
                                                    @if ($currentVal !== 'inherit')
                                                        <span class="px-1.5 py-0.5 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[#0084d1] acp-mono text-[10px] font-semibold uppercase">Lokal überschrieben</span>
                                                    @endif
                                                </div>
                                                <p class="text-[11.5px] text-[#64748d] mt-0.5">{{ $pMeta['description'] }}</p>
                                                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                                                    <span class="text-[#7d8ba4]">Geerbter Wert:</span>
                                                    @if ($inh['value'] === 'allow')
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] bg-[#e6f9ef] text-[#08734d] font-semibold">Erlaubt</span>
                                                    @elseif ($inh['value'] === 'deny')
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] bg-[#fee8eb] text-[#b42331] font-semibold">Verweigert</span>
                                                    @else
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] bg-[#eef2f6] text-[#51627a] font-medium">Nicht gesetzt</span>
                                                    @endif
                                                    <span class="text-[#64748d]">({{ $inh['source'] }})</span>
                                                </div>
                                            </div>

                                            <div class="shrink-0">
                                                <div class="obb-tri-board" role="radiogroup" aria-label="{{ $pMeta['label'] }}">
                                                    <label>
                                                        <input type="radio" name="overrides[{{ $pKey }}]" value="allow" @checked($currentVal === 'allow')>
                                                        <span>Erlauben</span>
                                                    </label>
                                                    <label>
                                                        <input type="radio" name="overrides[{{ $pKey }}]" value="deny" @checked($currentVal === 'deny')>
                                                        <span>Verweigern</span>
                                                    </label>
                                                    <label>
                                                        <input type="radio" name="overrides[{{ $pKey }}]" value="inherit" @checked($currentVal === 'inherit')>
                                                        <span>Vererben</span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
                        <a href="{{ route('acp.boards.edit', $board) }}" class="obb-btn">← Zurück zum Forum</a>
                        <button type="submit" class="acp-btn-primary">Forenrechte speichern <span>›</span></button>
                    </div>
                </div>
            </form>
        @endif
    </div>

    <script>
        (function () {
            const input = document.getElementById('board-perm-search');
            if (!input) return;
            input.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                document.querySelectorAll('.board-perm-section').forEach(function (sec) {
                    let visible = 0;
                    sec.querySelectorAll('.board-perm-row').forEach(function (row) {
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
