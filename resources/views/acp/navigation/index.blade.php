@extends('layouts.acp')

@section('title', 'Navigation')

@section('content')
    <div class="space-y-4">
        {{-- Location Tabs & Actions --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['main' => 'Hauptnavigation', 'footer' => 'Footer-Navigation', 'user' => 'Benutzermenü'] as $locKey => $locLabel)
                    <a href="{{ route('acp.navigation.index', ['location' => $locKey]) }}"
                       class="px-3.5 py-1.5 rounded-[5px] text-[12.5px] font-medium border transition-colors {{ $location === $locKey ? 'bg-[#f0f9ff] border-[#bae6fd] text-[#0069a8]' : 'bg-white border-[#e5edf5] text-[#50617a] hover:bg-[#f8fafd]' }}">
                        {{ $locLabel }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="nav-save-order-btn" class="acp-btn-primary hidden">Reihenfolge speichern</button>
                <a href="{{ route('acp.navigation.index', ['location' => $location]) }}" id="nav-discard-btn" class="obb-btn hidden">Verwerfen</a>
                <form method="POST" action="{{ route('acp.navigation.reset') }}" class="inline" onsubmit="return confirm('Standardnavigation wirklich wiederherstellen? Bestehende CMS-Seiten bleiben erhalten, aber benutzerdefinierte Menüeinträge werden zurückgesetzt.')">
                    @csrf
                    <button type="submit" class="obb-btn">Standardnavigation wiederherstellen</button>
                </form>
            </div>
        </div>

        {{-- Live Navigation Preview (Uses exact same NavigationManager::resolveForFrontend() as frontend) --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden" data-nav-preview-root data-preview-url="{{ route('acp.navigation.preview') }}" data-location="{{ $location }}">
            <div class="px-4 py-2.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2 text-[12px]">
                <span class="font-semibold text-[#061b31]">Live-Vorschau ({{ match($location) { 'main' => 'Hauptnavigation', 'footer' => 'Footer-Navigation', default => 'Benutzermenü' } }}) · Schreibgeschützt</span>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="const b = document.getElementById('nav-preview-bar'); b.classList.remove('max-w-[360px]', 'flex-col', 'items-stretch'); b.classList.add('flex-wrap', 'items-center');" class="obb-btn !min-h-[26px] !py-0.5 !px-2 !text-[11.5px]">Desktop</button>
                    <button type="button" onclick="const b = document.getElementById('nav-preview-bar'); b.classList.add('max-w-[360px]', 'flex-col', 'items-stretch'); b.classList.remove('flex-wrap', 'items-center');" class="obb-btn !min-h-[26px] !py-0.5 !px-2 !text-[11.5px]">Mobil</button>
                    <select id="nav-preview-role" aria-label="Sichtbarkeits-Simulation" class="obb-input !min-h-[26px] !py-0.5 !px-2 !text-[11.5px] w-auto">
                        <option value="member">Ansicht: Mitglied</option>
                        <option value="guest">Ansicht: Gast</option>
                        @foreach ($groups as $pg)
                            <option value="group:{{ $pg->id }}">Gruppe: {{ $pg->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="p-3.5 bg-[#fcfdff]">
                <div id="nav-preview-bar" class="flex flex-wrap items-center gap-2 rounded-[5px] bg-white border border-[#e5edf5] px-3 py-2 text-[13px] transition-all">
                    <span class="text-[12px] text-[#64748d]">Vorschau wird geladen …</span>
                </div>
            </div>
        </div>
        <script>
            (function () {
                const root = document.querySelector('[data-nav-preview-root]');
                const select = document.getElementById('nav-preview-role');
                const bar = document.getElementById('nav-preview-bar');
                if (!root || !select || !bar) return;

                async function loadNavPreview() {
                    const url = new URL(root.getAttribute('data-preview-url'), window.location.origin);
                    url.searchParams.set('location', root.getAttribute('data-location') || 'main');
                    const val = select.value || 'member';
                    if (val.startsWith('group:')) {
                        url.searchParams.set('role', 'group');
                        url.searchParams.set('group_id', val.slice(6));
                    } else {
                        url.searchParams.set('role', val);
                    }
                    try {
                        const resp = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                        if (!resp.ok) throw new Error('HTTP ' + resp.status);
                        const data = await resp.json();
                        bar.innerHTML = '';
                        if (data.notice) {
                            const span = document.createElement('span');
                            span.className = 'text-[12.5px] text-[#51627A]';
                            span.textContent = data.notice;
                            bar.appendChild(span);
                            return;
                        }
                        if (!Array.isArray(data.items) || data.items.length === 0) {
                            const empty = document.createElement('span');
                            empty.className = 'text-[12.5px] text-[#64748d]';
                            empty.textContent = 'Keine sichtbaren Einträge für diese Rolle in dieser Zone.';
                            bar.appendChild(empty);
                            return;
                        }
                        data.items.forEach(function (it) {
                            const pill = document.createElement('span');
                            pill.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] text-[#061b31] font-medium';
                            pill.textContent = it.title + (it.children && it.children.length ? ' ▾' : '');
                            bar.appendChild(pill);
                        });
                    } catch (e) {
                        bar.textContent = 'Vorschau konnte nicht geladen werden.';
                    }
                }

                select.addEventListener('change', loadNavPreview);
                loadNavPreview();
            })();
        </script>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Left: Sortable Navigation List --}}
            <div class="lg:col-span-7 space-y-3">
                <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                    <div class="px-4 py-3 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
                        <span class="text-[13px] font-semibold text-[#061b31]">Menüeinträge (per Drag-and-drop oder Pfeile sortierbar)</span>
                        <span class="text-[11.5px] text-[#64748d]">{{ $items->count() }} Einträge</span>
                    </div>

                    <div id="nav-sortable-list" class="divide-y divide-[#edf2f7]">
                        @forelse ($items as $item)
                            @php
                                $st = \App\Support\NavigationManager::acpItemStatus($item, $features);
                                $typeLabel = match ($item->type) {
                                    'system' => 'Systemziel',
                                    'module' => 'Modul',
                                    'page' => 'CMS-Seite',
                                    'internal' => 'Interner Link',
                                    'external' => 'Externer Link',
                                    'dropdown' => 'Dropdown',
                                    default => $item->type,
                                };
                            @endphp
                            <div class="nav-row p-3.5 bg-white hover:bg-[#f8fafd]" draggable="true" data-id="{{ $item->id }}" data-parent-id="">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="cursor-grab text-[#94a3b8] select-none px-1" title="Verschieben">⠿</span>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-semibold text-[13.5px] text-[#061b31]">{{ $item->title }}</span>
                                                <x-status-badge variant="neutral">{{ $typeLabel }}</x-status-badge>
                                                <x-status-badge :variant="$st['ok'] ? 'success' : 'warning'">{{ $st['label'] }}</x-status-badge>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" class="obb-btn !min-h-[30px] !px-2 nav-move-up" title="Nach oben" aria-label="Nach oben">↑</button>
                                        <button type="button" class="obb-btn !min-h-[30px] !px-2 nav-move-down" title="Nach unten" aria-label="Nach unten">↓</button>
                                        <x-acp-action-menu label="Weitere Aktionen für {{ $item->title }}">
                                            <form method="POST" action="{{ route('acp.navigation.toggle', $item) }}">
                                                @csrf
                                                <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">
                                                    {{ $item->is_active ? 'Ausblenden' : 'Aktivieren' }}
                                                </button>
                                            </form>
                                            <div class="my-1 border-t border-[#edf2f7]"></div>
                                            <form method="POST" action="{{ route('acp.navigation.destroy', $item) }}" onsubmit="return confirm('Menüeintrag „{{ addslashes($item->title) }}“ entfernen?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#b42331] hover:bg-[#fee8eb] cursor-pointer">Löschen</button>
                                            </form>
                                        </x-acp-action-menu>
                                    </div>
                                </div>

                                {{-- Inline Edit Details --}}
                                <details class="mt-2.5 pt-2.5 border-t border-dashed border-[#edf2f7]">
                                    <summary class="text-[12px] text-[#00a6f4] cursor-pointer">Bearbeiten</summary>
                                    <form method="POST" action="{{ route('acp.navigation.update', $item) }}" class="mt-2.5 grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-[12.5px]">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="location" value="{{ $item->location }}">
                                        <input type="hidden" name="type" value="{{ $item->type }}">
                                        <input type="hidden" name="target_key" value="{{ $item->target_key }}">
                                        <input type="hidden" name="target_id" value="{{ $item->target_id }}">
                                        <div>
                                            <label class="block text-[11.5px] text-[#50617a] mb-0.5">Anzeigetitel</label>
                                            <input type="text" name="title" value="{{ $item->title }}" required class="obb-input w-full">
                                        </div>
                                        <div>
                                            <label class="block text-[11.5px] text-[#50617a] mb-0.5">Sichtbarkeit</label>
                                            <select name="visibility" class="obb-input w-full">
                                                @foreach (['all' => 'Alle', 'guests' => 'Nur Gäste', 'members' => 'Nur Mitglieder', 'team' => 'Nur Forenteam', 'groups' => 'Ausgewählte Gruppen'] as $vk => $vl)
                                                    <option value="{{ $vk }}" @selected($item->visibility === $vk)>{{ $vl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        @if (in_array($item->type, ['external', 'internal'], true))
                                            <div class="sm:col-span-2">
                                                <label class="block text-[11.5px] text-[#50617a] mb-0.5">URL</label>
                                                <input type="text" name="target_url" value="{{ $item->target_url }}" class="obb-input w-full">
                                            </div>
                                        @endif
                                        @if ($item->type !== 'dropdown' && $dropdowns->isNotEmpty())
                                            <div>
                                                <label class="block text-[11.5px] text-[#50617a] mb-0.5">Übergeordnetes Dropdown</label>
                                                <select name="parent_id" class="obb-input w-full">
                                                    <option value="">Oberste Ebene</option>
                                                    @foreach ($dropdowns as $dd)
                                                        <option value="{{ $dd->id }}" @selected($item->parent_id === $dd->id)>{{ $dd->title }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endif
                                        <div>
                                            <label class="block text-[11.5px] text-[#50617a] mb-0.5">Icon (optional)</label>
                                            <select name="icon" class="obb-input w-full">
                                                <option value="">Kein Icon</option>
                                                @foreach ($iconList as $ic)
                                                    <option value="{{ $ic }}" @selected($item->icon === $ic)>{{ $ic }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="sm:col-span-2 flex items-center justify-between pt-1">
                                            <label class="inline-flex items-center gap-1.5">
                                                <input type="checkbox" name="open_in_new_tab" value="1" @checked($item->open_in_new_tab)>
                                                <span>In neuem Tab öffnen (externe Links)</span>
                                            </label>
                                            <button type="submit" class="acp-btn-primary">Speichern</button>
                                        </div>
                                    </form>
                                </details>

                                {{-- Dropdown Children --}}
                                @if ($item->children->isNotEmpty())
                                    <div class="mt-3 ml-6 pl-3 border-l-2 border-[#dff2fe] space-y-2">
                                        @foreach ($item->children as $child)
                                            @php $cst = \App\Support\NavigationManager::acpItemStatus($child, $features); @endphp
                                            <div class="nav-child-row flex flex-wrap items-center justify-between gap-2 p-2 rounded bg-[#f8fafd] border border-[#e5edf5]" data-id="{{ $child->id }}" data-parent-id="{{ $item->id }}">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <span class="font-medium text-[12.5px] text-[#061b31]">{{ $child->title }}</span>
                                                    <span class="px-1.5 py-0.5 rounded bg-white border border-[#e5edf5] text-[#50617a] text-[10.5px]">{{ $child->type }}</span>
                                                    <span class="px-1.5 py-0.5 rounded border text-[10.5px] {{ $cst['ok'] ? 'bg-[#e6f9ef] border-[#b6f2c7] text-[#08734d]' : 'bg-[#fff2d8] border-[#f9b900]/45 text-[#805100]' }}">{{ $cst['label'] }}</span>
                                                </div>
                                                <div class="flex items-center gap-1">
                                                    <form method="POST" action="{{ route('acp.navigation.toggle', $child) }}" class="inline">
                                                        @csrf
                                                        <button type="submit" class="obb-btn text-[11.5px]">{{ $child->is_active ? 'Ausblenden' : 'Aktivieren' }}</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('acp.navigation.destroy', $child) }}" class="inline" onsubmit="return confirm('Untereintrag „{{ addslashes($child->title) }}“ entfernen?')">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="obb-btn-danger text-[11.5px]">Löschen</button>
                                                    </form>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="p-6 text-center text-[13px] text-[#64748d]">Keine Menüeinträge in diesem Bereich.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Right: Add New Navigation Item --}}
            <div class="lg:col-span-5">
                <form method="POST" action="{{ route('acp.navigation.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                    @csrf
                    <input type="hidden" name="location" value="{{ $location }}">
                    <div class="px-4 py-3 bg-[#f8fafd] border-b border-[#e5edf5]">
                        <h3 class="text-[13.5px] font-semibold text-[#061b31]">Menüeintrag hinzufügen</h3>
                    </div>
                    <div class="p-4 space-y-3 text-[12.5px]">
                        <div>
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">Anzeigetitel *</label>
                            <input type="text" name="title" required placeholder="z. B. Dokumentation oder Support" class="obb-input w-full">
                        </div>

                        <div>
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">Typ des Linkziels *</label>
                            <select name="type" id="nav-new-type" class="obb-input w-full">
                                <option value="system">Systemseite (Forum, Mitglieder, Team, …)</option>
                                <option value="module">Modulfunktion (Portal, Kalender, PN, …)</option>
                                <option value="page">CMS-Seite</option>
                                <option value="board">Forum</option>
                                <option value="category">Forenkategorie</option>
                                <option value="external">Externer Link</option>
                                <option value="internal">Internes Linkziel</option>
                                <option value="dropdown">Dropdown-Menü (Gruppe)</option>
                            </select>
                        </div>

                        <div data-target-box="system,module">
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">Ziel-Funktion</label>
                            <select name="target_key" class="obb-input w-full">
                                @foreach ($systemTargets as $k => $meta)
                                    <option value="{{ $k }}">{{ $meta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div data-target-box="page" class="hidden">
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">CMS-Seite auswählen</label>
                            <select name="target_id" class="obb-input w-full" disabled>
                                @foreach ($cmsPages as $p)
                                    <option value="{{ $p->id }}">{{ $p->title }} (/page/{{ $p->slug }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div data-target-box="board" class="hidden">
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">Forum auswählen</label>
                            <select name="target_id" class="obb-input w-full" disabled>
                                @foreach ($boards as $b)
                                    <option value="{{ $b->id }}">{{ $b->title }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div data-target-box="category" class="hidden">
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">Forenkategorie auswählen</label>
                            <select name="target_id" class="obb-input w-full" disabled>
                                @foreach ($categories as $c)
                                    <option value="{{ $c->id }}">{{ $c->title }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div data-target-box="external,internal" class="hidden">
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">URL</label>
                            <input type="text" name="target_url" placeholder="https://… oder /pfad" class="obb-input w-full">
                            <label class="inline-flex items-center gap-1.5 mt-1.5">
                                <input type="checkbox" name="open_in_new_tab" value="1">
                                <span>In neuem Tab öffnen</span>
                            </label>
                        </div>

                        @if ($dropdowns->isNotEmpty())
                            <div>
                                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Übergeordnetes Dropdown (optional)</label>
                                <select name="parent_id" class="obb-input w-full">
                                    <option value="">Oberste Ebene</option>
                                    @foreach ($dropdowns as $dd)
                                        <option value="{{ $dd->id }}">{{ $dd->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div>
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">Sichtbarkeit</label>
                            <select name="visibility" class="obb-input w-full">
                                <option value="all">Alle Besucher</option>
                                <option value="guests">Nur Gäste</option>
                                <option value="members">Nur registrierte Mitglieder</option>
                                <option value="team">Nur Forenteam</option>
                                <option value="groups">Ausgewählte Benutzergruppen</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">Icon (optional – Standard: ohne Icon)</label>
                            <select name="icon" class="obb-input w-full">
                                <option value="">Kein Icon</option>
                                @foreach ($iconList as $ic)
                                    <option value="{{ $ic }}">{{ $ic }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button type="submit" class="acp-btn-primary">Menüeintrag hinzufügen</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const typeSelect = document.getElementById('nav-new-type');
            function syncTypeBoxes() {
                const t = typeSelect.value;
                document.querySelectorAll('[data-target-box]').forEach((box) => {
                    const types = box.getAttribute('data-target-box').split(',');
                    const active = types.includes(t);
                    box.classList.toggle('hidden', !active);
                    box.querySelectorAll('select, input').forEach((el) => { el.disabled = !active; });
                });
            }
            typeSelect?.addEventListener('change', syncTypeBoxes);
            syncTypeBoxes();

            // Drag-and-drop & arrow reordering
            const list = document.getElementById('nav-sortable-list');
            const saveBtn = document.getElementById('nav-save-order-btn');
            const discardBtn = document.getElementById('nav-discard-btn');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            let dragged = null;

            function markOrderDirty() {
                saveBtn?.classList.remove('hidden');
                discardBtn?.classList.remove('hidden');
            }

            list?.addEventListener('dragstart', (e) => {
                const row = e.target.closest('.nav-row');
                if (!row) return;
                dragged = row;
                row.classList.add('opacity-50');
            });
            list?.addEventListener('dragend', () => {
                if (dragged) dragged.classList.remove('opacity-50');
                dragged = null;
            });
            list?.addEventListener('dragover', (e) => {
                e.preventDefault();
                const target = e.target.closest('.nav-row');
                if (!target || !dragged || target === dragged) return;
                const rect = target.getBoundingClientRect();
                const after = (e.clientY - rect.top) > rect.height / 2;
                list.insertBefore(dragged, after ? target.nextSibling : target);
                markOrderDirty();
            });

            list?.addEventListener('click', (e) => {
                const up = e.target.closest('.nav-move-up');
                const down = e.target.closest('.nav-move-down');
                if (!up && !down) return;
                const row = e.target.closest('.nav-row');
                if (!row) return;
                if (up && row.previousElementSibling) {
                    list.insertBefore(row, row.previousElementSibling);
                    markOrderDirty();
                } else if (down && row.nextElementSibling) {
                    list.insertBefore(row.nextElementSibling, row);
                    markOrderDirty();
                }
            });

            saveBtn?.addEventListener('click', async () => {
                const order = [];
                let sort = 10;
                list.querySelectorAll('.nav-row').forEach((row) => {
                    order.push({ id: parseInt(row.dataset.id, 10), parent_id: null, sort_order: sort });
                    sort += 10;
                    let cSort = 10;
                    row.querySelectorAll('.nav-child-row').forEach((cRow) => {
                        order.push({ id: parseInt(cRow.dataset.id, 10), parent_id: parseInt(row.dataset.id, 10), sort_order: cSort });
                        cSort += 10;
                    });
                });
                const resp = await fetch(@json(route('acp.navigation.reorder')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ location: @json($location), order }),
                });
                if (resp.ok) {
                    location.reload();
                } else {
                    alert('Reihenfolge konnte nicht gespeichert werden.');
                }
            });
        });
    </script>
@endsection
