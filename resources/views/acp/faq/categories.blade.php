@extends('layouts.acp')

@section('title', 'FAQ')

@section('content')
    @php
        $visibilityLabels = [
            'public' => 'Öffentlich',
            'guests' => 'Nur Gäste',
            'members' => 'Nur Mitglieder',
            'team' => 'Nur Team',
            'groups' => 'Ausgewählte Gruppen',
        ];
    @endphp

    <div class="space-y-4">
        @include('acp.faq._tabs', [
            'activeTab' => 'categories',
            'totalItemsCount' => $totalItemsCount,
            'totalCategoriesCount' => $totalCategoriesCount,
        ])

        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-4 py-3 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
                <span class="font-semibold text-[13.5px] text-[#061b31]">FAQ-Kategorien</span>
                <div class="flex items-center gap-2">
                    <span id="faq-cat-sort-feedback" role="status" aria-live="polite" class="hidden px-2 py-0.5 rounded-[4px] text-[11.5px] font-medium"></span>
                    <span class="hidden sm:inline text-[12px] text-[#64748d]">Reihenfolge per Ziehen oder Mehr-Menü</span>
                </div>
            </div>

            {{-- Desktop Table (>= md) --}}
            <div class="hidden md:block">
                <table class="w-full text-left border-collapse text-[13px]">
                    <thead>
                        <tr class="border-b border-[#e5edf5] bg-[#fcfdff] text-[11.5px] font-semibold text-[#64748d]">
                            <th class="py-2.5 pl-4 pr-2 w-10 text-center" title="Sortierung">Sort.</th>
                            <th class="py-2.5 px-3">Kategorie</th>
                            <th class="py-2.5 px-3 w-24 text-right">Fragen</th>
                            <th class="py-2.5 px-3 w-40">Sichtbarkeit</th>
                            <th class="py-2.5 px-3 w-24">Status</th>
                            <th class="py-2.5 pl-3 pr-4 w-40 text-right">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody id="faq-cat-tbody" class="divide-y divide-[#edf2f7]">
                        @forelse ($categories as $cat)
                            @php $catIconSvg = \App\Support\BoardIcons::svgOrNull($cat->icon, 'w-4 h-4'); @endphp
                            <tr class="faq-cat-row hover:bg-[#f8fafd] transition-colors" draggable="true" data-id="{{ $cat->id }}">
                                <td class="py-3 pl-4 pr-2 text-center align-middle">
                                    <span class="cursor-grab active:cursor-grabbing text-[#95a4ba] hover:text-[#00a6f4] select-none" title="Ziehen zum Sortieren">⋮⋮</span>
                                </td>
                                <td class="py-3 px-3 align-middle min-w-0">
                                    <div class="flex items-start gap-2.5 min-w-0">
                                        <span class="w-4 h-4 shrink-0 mt-0.5 flex items-center justify-center text-[#51627a]" aria-hidden="true">
                                            @if ($catIconSvg)
                                                {!! $catIconSvg !!}
                                            @endif
                                        </span>
                                        <div class="min-w-0">
                                            <a href="{{ route('acp.faq.categories.edit', $cat) }}" class="font-semibold text-[#061b31] hover:text-[#0084d1] break-words">
                                                {{ $cat->title }}
                                            </a>
                                            @if ($cat->description)
                                                <div class="text-[12px] text-[#64748d] mt-0.5 line-clamp-1">{{ $cat->description }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 align-middle text-right tabular-nums">
                                    <a href="{{ route('acp.faq.index', ['category_id' => $cat->id]) }}" class="font-medium text-[#0084d1] hover:underline">
                                        {{ $cat->items_count }}
                                    </a>
                                </td>
                                <td class="py-3 px-3 align-middle text-[12.5px] text-[#51627a]">
                                    {{ $visibilityLabels[$cat->visibility] ?? $cat->visibility }}
                                </td>
                                <td class="py-3 px-3 align-middle">
                                    @if ($cat->is_active)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] text-[11px] font-medium">Aktiv</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-[#f1f5f9] border border-[#cbd5e1] text-[#475569] text-[11px] font-medium">Inaktiv</span>
                                    @endif
                                </td>
                                <td class="py-3 pl-3 pr-4 align-middle text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('acp.faq.categories.edit', $cat) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                                        <div class="relative">
                                            <button
                                                type="button"
                                                class="faq-cat-menu-trigger obb-btn !min-h-[30px] !w-[30px] !p-0 inline-flex items-center justify-center"
                                                aria-label="Weitere Aktionen für Kategorie {{ $cat->title }}"
                                                aria-haspopup="menu"
                                                aria-expanded="false"
                                            >⋯</button>
                                            <div role="menu" class="faq-cat-menu-panel hidden fixed w-48 rounded-[6px] bg-white border border-[#e5edf5] shadow-lg py-1 z-50 text-left text-[12.5px]">
                                                <a role="menuitem" href="{{ route('acp.faq.index', ['category_id' => $cat->id]) }}" class="block px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd]">Fragen verwalten ({{ $cat->items_count }})</a>
                                                <form method="POST" action="{{ route('acp.faq.categories.toggle', $cat) }}">
                                                    @csrf
                                                    <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">
                                                        {{ $cat->is_active ? 'Deaktivieren' : 'Aktivieren' }}
                                                    </button>
                                                </form>
                                                <div class="my-1 border-t border-[#edf2f7]"></div>
                                                <button type="button" role="menuitem" data-cat-move="-1" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Nach oben</button>
                                                <button type="button" role="menuitem" data-cat-move="1" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Nach unten</button>
                                                <div class="my-1 border-t border-[#edf2f7]"></div>
                                                <button
                                                    type="button"
                                                    role="menuitem"
                                                    class="faq-cat-delete-trigger w-full text-left px-3 py-1.5 text-[#be123c] hover:bg-[#fee8eb] cursor-pointer"
                                                    data-cat-id="{{ $cat->id }}"
                                                    data-cat-title="{{ $cat->title }}"
                                                    data-cat-count="{{ $cat->items_count }}"
                                                    data-delete-url="{{ route('acp.faq.categories.destroy', $cat) }}"
                                                >Löschen</button>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-[#64748d]">Noch keine Kategorien vorhanden.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards (< md) --}}
            <div class="md:hidden divide-y divide-[#edf2f7]">
                @forelse ($categories as $cat)
                    @php $catIconSvg = \App\Support\BoardIcons::svgOrNull($cat->icon, 'w-4 h-4'); @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-start gap-2 min-w-0">
                                <span class="w-4 h-4 shrink-0 mt-0.5 flex items-center justify-center text-[#51627a]" aria-hidden="true">
                                    @if ($catIconSvg)
                                        {!! $catIconSvg !!}
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <a href="{{ route('acp.faq.categories.edit', $cat) }}" class="font-semibold text-[13.5px] text-[#061b31] break-words">{{ $cat->title }}</a>
                                    @if ($cat->description)
                                        <p class="text-[12px] text-[#64748d] mt-0.5">{{ $cat->description }}</p>
                                    @endif
                                </div>
                            </div>
                            @if ($cat->is_active)
                                <span class="px-2 py-0.5 rounded-full bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] text-[11px] font-medium shrink-0">Aktiv</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-[#f1f5f9] border border-[#cbd5e1] text-[#475569] text-[11px] font-medium shrink-0">Inaktiv</span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-[12px] text-[#51627a]">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('acp.faq.index', ['category_id' => $cat->id]) }}" class="text-[#0084d1] font-medium hover:underline">{{ $cat->items_count }} {{ $cat->items_count === 1 ? 'Frage' : 'Fragen' }}</a>
                                <span>· {{ $visibilityLabels[$cat->visibility] ?? $cat->visibility }}</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('acp.faq.categories.edit', $cat) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                                <button
                                    type="button"
                                    class="faq-cat-delete-trigger obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px] !text-[#be123c]"
                                    data-cat-id="{{ $cat->id }}"
                                    data-cat-title="{{ $cat->title }}"
                                    data-cat-count="{{ $cat->items_count }}"
                                    data-delete-url="{{ route('acp.faq.categories.destroy', $cat) }}"
                                >Löschen</button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-[#64748d] text-[13px]">Noch keine Kategorien vorhanden.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Unified Safe Category Delete Modal (No preselected destructive option!) --}}
    <div id="faq-cat-delete-modal" class="hidden fixed inset-0 z-50 bg-[#061b31]/50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="faq-cat-del-heading">
        <div class="w-full max-w-md rounded-[8px] bg-white border border-[#e5edf5] shadow-xl overflow-hidden">
            <form id="faq-cat-delete-form" method="POST" action="">
                @csrf @method('DELETE')
                <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
                    <h2 id="faq-cat-del-heading" class="text-[14.5px] font-semibold text-[#061b31]">Kategorie löschen</h2>
                    <button type="button" id="faq-cat-del-close" class="w-7 h-7 rounded flex items-center justify-center text-[#64748d] hover:bg-[#e5edf5] cursor-pointer" aria-label="Dialog schließen">✕</button>
                </div>

                <div class="p-5 space-y-4 text-[13px] text-[#273951]">
                    <p id="faq-cat-del-summary"></p>

                    <div id="faq-cat-del-options" class="hidden space-y-3">
                        <div class="space-y-2">
                            <label id="faq-cat-del-move-opt" class="flex items-start gap-2.5 p-3 rounded-[6px] border border-[#e5edf5] hover:bg-[#f8fafd] cursor-pointer">
                                <input type="radio" name="delete_mode" value="move" class="mt-0.5">
                                <div class="flex-1 min-w-0 space-y-2">
                                    <div class="font-medium text-[#061b31]">Enthaltene Fragen in andere Kategorie verschieben</div>
                                    <select id="faq-cat-del-target" name="move_to_category_id" class="obb-input w-full !text-[12.5px]" disabled>
                                        <option value="">Zielkategorie auswählen …</option>
                                        @foreach ($categories as $other)
                                            <option value="{{ $other->id }}">{{ $other->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </label>

                            <label class="flex items-start gap-2.5 p-3 rounded-[6px] border border-[#f9c2cb] bg-[#fff5f6] cursor-pointer">
                                <input type="radio" name="delete_mode" value="delete_with_items" class="mt-0.5">
                                <div>
                                    <div class="font-medium text-[#be123c]">Kategorie samt aller enthaltenen Fragen löschen</div>
                                    <div class="text-[12px] text-[#9f1239] mt-0.5">Achtung: Alle Fragen dieser Kategorie werden unwiderruflich entfernt.</div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-end gap-2">
                    <button type="button" id="faq-cat-del-cancel" class="acp-btn-secondary !min-h-[34px] !py-1.5 !px-3.5 !text-[12.5px]">Abbrechen</button>
                    <button type="submit" id="faq-cat-del-submit" class="obb-btn-danger !min-h-[34px] !py-1.5 !px-3.5 !text-[12.5px] disabled:opacity-50 disabled:cursor-not-allowed">Endgültig löschen</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    (function () {
        // 1. Floating Action Menus
        var activeMenu = null;
        var activeTrigger = null;

        function closeMenu(restoreFocus) {
            if (activeMenu) activeMenu.classList.add('hidden');
            if (activeTrigger) {
                activeTrigger.setAttribute('aria-expanded', 'false');
                if (restoreFocus) activeTrigger.focus();
            }
            activeMenu = null;
            activeTrigger = null;
        }

        document.querySelectorAll('.faq-cat-menu-trigger').forEach(function (trigger) {
            trigger.addEventListener('click', function (e) {
                e.stopPropagation();
                var panel = trigger.parentElement.querySelector('.faq-cat-menu-panel');
                if (!panel) return;
                if (activeMenu === panel) { closeMenu(false); return; }
                closeMenu(false);
                panel.classList.remove('hidden');
                var rect = trigger.getBoundingClientRect();
                var menuW = panel.offsetWidth || 192;
                var menuH = panel.offsetHeight || 160;
                var left = Math.max(8, Math.min(rect.right - menuW, window.innerWidth - menuW - 8));
                var top = (rect.bottom + menuH + 8 > window.innerHeight) ? Math.max(8, rect.top - menuH - 4) : (rect.bottom + 4);
                panel.style.left = left + 'px';
                panel.style.top = top + 'px';
                trigger.setAttribute('aria-expanded', 'true');
                activeMenu = panel;
                activeTrigger = trigger;
            });
        });

        document.addEventListener('click', function (e) {
            if (activeMenu && !activeMenu.contains(e.target) && e.target !== activeTrigger) closeMenu(false);
        });
        window.addEventListener('scroll', function () { if (activeMenu) closeMenu(false); }, true);

        // 2. Category Drag-and-Drop + Keyboard Reorder with Error Rollback
        var tbody = document.getElementById('faq-cat-tbody');
        var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        var feedbackEl = document.getElementById('faq-cat-sort-feedback');
        var fbTimer = null;

        function showFeedback(msg, ok) {
            if (!feedbackEl) return;
            feedbackEl.textContent = msg;
            feedbackEl.className = 'px-2 py-0.5 rounded-[4px] text-[11.5px] font-medium ' + (ok ? 'bg-[#e6f9ef] text-[#046c3a]' : 'bg-[#fee8eb] text-[#be123c]');
            clearTimeout(fbTimer);
            fbTimer = setTimeout(function () { feedbackEl.classList.add('hidden'); }, 2600);
        }

        function persistCatOrder(snapshot) {
            if (!tbody) return;
            var order = Array.from(tbody.querySelectorAll('.faq-cat-row')).map(function (el, idx) {
                return { id: parseInt(el.getAttribute('data-id'), 10), sort_order: (idx + 1) * 10 };
            });
            fetch('{{ route('acp.faq.categories.reorder') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ order: order })
            }).then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                showFeedback('Reihenfolge gespeichert', true);
            }).catch(function () {
                if (Array.isArray(snapshot)) snapshot.forEach(function (r) { tbody.appendChild(r); });
                showFeedback('Sortierung konnte nicht gespeichert werden', false);
            });
        }

        if (tbody) {
            var dragged = null;
            var snapshot = null;
            tbody.addEventListener('dragstart', function (e) {
                dragged = e.target.closest('.faq-cat-row');
                if (!dragged) return;
                snapshot = Array.from(tbody.querySelectorAll('.faq-cat-row'));
                dragged.style.opacity = '0.45';
            });
            tbody.addEventListener('dragend', function () {
                if (dragged) dragged.style.opacity = '';
                dragged = null;
                snapshot = null;
            });
            tbody.addEventListener('dragover', function (e) {
                if (!dragged) return;
                var target = e.target.closest('.faq-cat-row');
                if (!target || target === dragged) return;
                e.preventDefault();
                var rect = target.getBoundingClientRect();
                var after = (e.clientY - rect.top) > (rect.height / 2);
                tbody.insertBefore(dragged, after ? target.nextSibling : target);
            });
            tbody.addEventListener('drop', function (e) {
                if (!dragged) return;
                e.preventDefault();
                persistCatOrder(snapshot);
            });
            tbody.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-cat-move]');
                if (!btn) return;
                var row = btn.closest('.faq-cat-row');
                if (!row) return;
                var snap = Array.from(tbody.querySelectorAll('.faq-cat-row'));
                var dir = parseInt(btn.getAttribute('data-cat-move'), 10);
                if (dir < 0 && row.previousElementSibling) {
                    tbody.insertBefore(row, row.previousElementSibling);
                    closeMenu(true);
                    persistCatOrder(snap);
                } else if (dir > 0 && row.nextElementSibling) {
                    tbody.insertBefore(row.nextElementSibling, row);
                    closeMenu(true);
                    persistCatOrder(snap);
                }
            });
        }

        // 3. Safe Delete Modal
        var modal = document.getElementById('faq-cat-delete-modal');
        var delForm = document.getElementById('faq-cat-delete-form');
        var delSummary = document.getElementById('faq-cat-del-summary');
        var delOptions = document.getElementById('faq-cat-del-options');
        var moveOptWrap = document.getElementById('faq-cat-del-move-opt');
        var targetSelect = document.getElementById('faq-cat-del-target');
        var delSubmit = document.getElementById('faq-cat-del-submit');
        var delCancel = document.getElementById('faq-cat-del-cancel');
        var delClose = document.getElementById('faq-cat-del-close');
        var lastOpener = null;
        var currentCount = 0;

        function updateDeleteSubmitState() {
            if (currentCount === 0) {
                delSubmit.disabled = false;
                return;
            }
            var chosen = delForm.querySelector('input[name="delete_mode"]:checked');
            if (!chosen) {
                delSubmit.disabled = true;
                targetSelect.disabled = true;
                return;
            }
            if (chosen.value === 'move') {
                targetSelect.disabled = false;
                delSubmit.disabled = !targetSelect.value;
            } else {
                targetSelect.disabled = true;
                delSubmit.disabled = false;
            }
        }

        function closeDeleteModal() {
            modal.classList.add('hidden');
            if (lastOpener) lastOpener.focus();
            lastOpener = null;
        }

        document.querySelectorAll('.faq-cat-delete-trigger').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeMenu(false);
                lastOpener = btn;
                var catId = btn.getAttribute('data-cat-id');
                var catTitle = btn.getAttribute('data-cat-title');
                currentCount = parseInt(btn.getAttribute('data-cat-count') || '0', 10);
                delForm.action = btn.getAttribute('data-delete-url');

                // Reset radios & filter out self from move target dropdown
                delForm.querySelectorAll('input[name="delete_mode"]').forEach(function (r) { r.checked = false; });
                var validTargets = 0;
                Array.from(targetSelect.options).forEach(function (opt) {
                    if (!opt.value) { opt.hidden = false; return; }
                    var isSelf = opt.value === catId;
                    opt.hidden = isSelf;
                    opt.disabled = isSelf;
                    if (!isSelf) validTargets++;
                });
                targetSelect.value = '';

                if (currentCount > 0) {
                    delSummary.innerHTML = 'Die Kategorie <strong>' + catTitle.replace(/</g, '&lt;') + '</strong> enthält noch <strong>' + currentCount + ' ' + (currentCount === 1 ? 'Frage' : 'Fragen') + '</strong>. Bitte wähle aus, wie verfahren werden soll:';
                    delOptions.classList.remove('hidden');
                    moveOptWrap.classList.toggle('hidden', validTargets === 0);
                } else {
                    delSummary.innerHTML = 'Möchtest du die leere Kategorie <strong>' + catTitle.replace(/</g, '&lt;') + '</strong> wirklich löschen?';
                    delOptions.classList.add('hidden');
                }

                updateDeleteSubmitState();
                modal.classList.remove('hidden');
                delCancel.focus();
            });
        });

        delForm.querySelectorAll('input[name="delete_mode"]').forEach(function (r) {
            r.addEventListener('change', updateDeleteSubmitState);
        });
        targetSelect.addEventListener('change', updateDeleteSubmitState);
        delCancel.addEventListener('click', closeDeleteModal);
        delClose.addEventListener('click', closeDeleteModal);
        modal.addEventListener('click', function (e) { if (e.target === modal) closeDeleteModal(); });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                if (!modal.classList.contains('hidden')) closeDeleteModal();
                else if (activeMenu) closeMenu(true);
            }
        });
    })();
    </script>
@endsection
