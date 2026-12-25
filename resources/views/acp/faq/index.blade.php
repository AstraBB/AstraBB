@extends('layouts.acp')

@section('title', 'FAQ')

@section('content')
    <div class="space-y-5">
        {{-- Sub-Navigation Tabs + Primary Action --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex items-center gap-1 p-1 rounded-[6px] bg-white border border-[#e5edf5]">
                <a href="{{ route('acp.faq.index') }}" class="px-3 py-1.5 rounded-[4px] text-[12.5px] font-semibold bg-[#f0f9ff] text-[#00a6f4]">Fragen ({{ $items->count() }})</a>
                @if (auth()->user()?->canPermission('admin.faq.categories'))
                    <a href="{{ route('acp.faq.categories') }}" class="px-3 py-1.5 rounded-[4px] text-[12.5px] font-medium text-[#51627a] hover:text-[#061b31]">Kategorien ({{ $categories->count() }})</a>
                @endif
                @if (auth()->user()?->canPermission('admin.faq.settings'))
                    <a href="{{ route('acp.faq.settings') }}" class="px-3 py-1.5 rounded-[4px] text-[12.5px] font-medium text-[#51627a] hover:text-[#061b31]">Einstellungen</a>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('faq') }}" target="_blank" class="acp-btn-secondary !min-h-[34px] !py-1.5 !px-3 !text-[12.5px]">Öffentliche FAQ ansehen ↗</a>
                @if (auth()->user()?->canPermission('admin.faq.edit'))
                    <a href="{{ route('acp.faq.create', $categoryId ? ['category_id' => $categoryId] : []) }}" class="acp-btn-primary !min-h-[34px] !py-1.5 !px-3.5 !text-[12.5px]">+ Neue Frage</a>
                @endif
            </div>
        </div>

        {{-- Controlled Legacy CMS FAQ Migration Banner (Section 12) --}}
        @if ($hasPendingLegacyImport)
            <div class="rounded-[6px] bg-[#fffbeb] border border-[#fde68a] p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="text-[12.5px] text-[#78350f]">
                    <div class="font-semibold text-[13.5px]">Individuelle bisherige CMS-FAQ erkannt</div>
                    <p class="mt-0.5">Bis zu deiner Entscheidung wird unter <code>/faq</code> weiterhin deine bisherige CMS-Seite ausgeliefert. Du kannst die vorhandenen Inhalte jetzt kontrolliert als Entwürfe übernehmen oder direkt auf das neue FAQ-Modul umschalten.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if (auth()->user()?->canPermission('admin.faq.edit'))
                        <form method="POST" action="{{ route('acp.faq.import-legacy') }}">
                            @csrf
                            <button type="submit" class="acp-btn-primary !min-h-[32px] !py-1 !px-3 !text-[12px]">Als Entwürfe importieren</button>
                        </form>
                    @endif
                    @if (auth()->user()?->canPermission('admin.faq.settings'))
                        <form method="POST" action="{{ route('acp.faq.dismiss-legacy') }}">
                            @csrf
                            <button type="submit" class="acp-btn-secondary !min-h-[32px] !py-1 !px-3 !text-[12px]">Direkt umschalten</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        {{-- Empty Catalog State (Phase 1.5: helpful empty state instead of empty bulk toolbar & empty table) --}}
        @if (! empty($isCatalogEmpty))
            <div class="rounded-[8px] bg-white border border-[#e5edf5] p-8 text-center space-y-4">
                <div class="max-w-lg mx-auto space-y-1.5">
                    <h2 class="text-[16px] font-semibold text-[#061b31]">Noch keine FAQ-Einträge vorhanden</h2>
                    <p class="text-[13px] text-[#51627a]">
                        Erstelle deine erste eigene Frage oder importiere die 7 vorbereiteten Standardkategorien mit 32 produktneutralen Community-Fragen. Bestehende Einträge werden dabei niemals überschrieben.
                    </p>
                </div>
                @if (auth()->user()?->canPermission('admin.faq.edit'))
                    <div class="flex flex-wrap items-center justify-center gap-2.5 pt-1">
                        <a href="{{ route('acp.faq.create') }}" class="acp-btn-secondary !min-h-[36px] !py-1.5 !px-4 !text-[13px]">+ Erste Frage erstellen</a>
                        <form method="POST" action="{{ route('acp.faq.seed-defaults') }}" onsubmit="return confirm('7 Standardkategorien und 32 Standardfragen importieren? Bereits vorhandene Einträge werden nicht überschrieben.');">
                            @csrf
                            <button type="submit" class="acp-btn-primary !min-h-[36px] !py-1.5 !px-4 !text-[13px]">Standard-FAQs importieren (32 Fragen)</button>
                        </form>
                    </div>
                @endif
            </div>
        @else
        {{-- Filter & Search Bar --}}
        <form method="GET" action="{{ route('acp.faq.index') }}" class="rounded-[6px] bg-white border border-[#e5edf5] p-3.5 flex flex-wrap items-center gap-2.5">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Frage, Antwort oder Slug suchen …"
                class="obb-input flex-1 min-w-[200px]"
            >
            <select name="category_id" class="obb-input">
                <option value="0">Alle Kategorien</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->title }} ({{ $cat->items_count }})</option>
                @endforeach
            </select>
            <select name="status" class="obb-input">
                <option value="all" @selected($status === 'all')>Alle Status</option>
                <option value="published" @selected($status === 'published')>Veröffentlicht</option>
                <option value="draft" @selected($status === 'draft')>Inaktiv / Entwurf</option>
            </select>
            <button type="submit" class="obb-btn">Filtern</button>
            @if ($search !== '' || $categoryId > 0 || $status !== 'all')
                <a href="{{ route('acp.faq.index') }}" class="text-[12px] text-[#64748d] hover:text-[#061b31] px-2">Zurücksetzen</a>
            @endif
        </form>

        {{-- Questions List with Bulk Actions & Drag/Keyboard Sorting --}}
        <form method="POST" action="{{ route('acp.faq.bulk') }}" id="faq-bulk-form" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            @csrf
            <div class="px-4 py-2.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2 text-[12px]">
                <div class="flex flex-wrap items-center gap-2">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer text-[#51627a]">
                        <input type="checkbox" id="faq-select-all">
                        <span>Alle auswählen</span>
                    </label>
                    <select name="bulk_action" id="faq-bulk-action" class="obb-input !py-1 !text-[12px]">
                        <option value="">Sammelaktion wählen …</option>
                        @if (auth()->user()?->canPermission('admin.faq.publish'))
                            <option value="publish">Veröffentlichen</option>
                            <option value="unpublish">Deaktivieren</option>
                        @endif
                        @if (auth()->user()?->canPermission('admin.faq.edit'))
                            <option value="move">In Kategorie verschieben</option>
                        @endif
                        @if (auth()->user()?->canPermission('admin.faq.delete'))
                            <option value="delete">Löschen</option>
                        @endif
                    </select>
                    <select name="target_category_id" id="faq-bulk-target-cat" class="obb-input !py-1 !text-[12px] hidden">
                        <option value="">Zielkategorie …</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->title }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="obb-btn !min-h-[30px] !py-1 !px-3 !text-[12px]">Ausführen</button>
                </div>
                <span class="text-[#64748d]">Reihenfolge per Drag &amp; Drop oder ↑/↓ anpassen</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-[12.5px]">
                    <thead>
                        <tr class="border-b border-[#e5edf5] bg-[#fcfdff] text-[11px] uppercase tracking-wider text-[#64748d]">
                            <th class="py-2.5 pl-4 pr-2 w-8"></th>
                            <th class="py-2.5 px-2 w-16">Sort.</th>
                            <th class="py-2.5 px-3">Frage</th>
                            <th class="py-2.5 px-3">Kategorie</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Geändert</th>
                            <th class="py-2.5 pl-3 pr-4 text-right">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody id="faq-sortable-body" class="divide-y divide-[#edf2f7]">
                        @forelse ($items as $faqItem)
                            <tr class="hover:bg-[#f8fafd] faq-sort-row" draggable="true" data-id="{{ $faqItem->id }}" data-cat="{{ $faqItem->faq_category_id }}">
                                <td class="py-2.5 pl-4 pr-2">
                                    <input type="checkbox" name="ids[]" value="{{ $faqItem->id }}" class="faq-row-check">
                                </td>
                                <td class="py-2.5 px-2 whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <span class="cursor-grab text-[#95a4ba] select-none" title="Ziehen zum Sortieren">⋮⋮</span>
                                        <button type="button" class="px-1 py-0.5 rounded border border-[#e5edf5] hover:bg-[#f0f9ff] text-[11px] cursor-pointer" data-move-dir="-1" aria-label="Nach oben">↑</button>
                                        <button type="button" class="px-1 py-0.5 rounded border border-[#e5edf5] hover:bg-[#f0f9ff] text-[11px] cursor-pointer" data-move-dir="1" aria-label="Nach unten">↓</button>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-medium text-[#061b31]">{{ $faqItem->question }}</div>
                                    <div class="text-[11px] text-[#64748d] mt-0.5 flex flex-wrap items-center gap-2">
                                        <code>#{{ $faqItem->slug }}</code>
                                        @if ($faqItem->required_module && isset($linkableModules[$faqItem->required_module]))
                                            <span class="px-1.5 py-0.5 rounded bg-[#f1f5f9] text-[#475569]">Modul: {{ $linkableModules[$faqItem->required_module] }}</span>
                                        @endif
                                        @if ($faqItem->visibility !== 'public')
                                            <span class="px-1.5 py-0.5 rounded bg-[#fff2d8] text-[#8a5200]">Sichtbarkeit: {{ $faqItem->visibility }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-[#51627a]">{{ $faqItem->category?->title ?? '–' }}</td>
                                <td class="py-2.5 px-3">
                                    @if ($faqItem->is_published)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] text-[11px] font-semibold">Aktiv</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-[#f1f5f9] border border-[#cbd5e1] text-[#475569] text-[11px] font-semibold">Inaktiv</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-[#64748d] whitespace-nowrap">{{ $faqItem->updated_at?->format('d.m.Y H:i') }}</td>
                                <td class="py-2.5 pl-3 pr-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($faqItem->is_published)
                                            <a href="{{ $faqItem->publicUrl() }}" target="_blank" class="obb-btn !min-h-[28px] !py-1 !px-2 !text-[11.5px]">Ansehen</a>
                                        @endif
                                        @if (auth()->user()?->canPermission('admin.faq.edit'))
                                            <a href="{{ route('acp.faq.edit', $faqItem) }}" class="obb-btn !min-h-[28px] !py-1 !px-2 !text-[11.5px]">Bearbeiten</a>
                                            <button type="submit" form="faq-dup-{{ $faqItem->id }}" class="obb-btn !min-h-[28px] !py-1 !px-2 !text-[11.5px]">Duplizieren</button>
                                        @endif
                                        @if (auth()->user()?->canPermission('admin.faq.publish'))
                                            <button type="submit" form="faq-toggle-{{ $faqItem->id }}" class="obb-btn !min-h-[28px] !py-1 !px-2 !text-[11.5px]">
                                                {{ $faqItem->is_published ? 'Deaktivieren' : 'Aktivieren' }}
                                            </button>
                                        @endif
                                        @if (auth()->user()?->canPermission('admin.faq.delete'))
                                            <button type="submit" form="faq-del-{{ $faqItem->id }}" class="obb-btn-danger !min-h-[28px] !py-1 !px-2 !text-[11.5px]" onclick="return confirm('Diese FAQ-Frage wirklich dauerhaft löschen?')">Löschen</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-[#64748d]">Keine FAQ-Fragen gefunden.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        {{-- Detached Single-Row Action Forms (keeps valid HTML without nested forms) --}}
        @foreach ($items as $faqItem)
            <form id="faq-dup-{{ $faqItem->id }}" method="POST" action="{{ route('acp.faq.duplicate', $faqItem) }}" class="hidden">@csrf</form>
            <form id="faq-toggle-{{ $faqItem->id }}" method="POST" action="{{ route('acp.faq.toggle', $faqItem) }}" class="hidden">@csrf</form>
            <form id="faq-del-{{ $faqItem->id }}" method="POST" action="{{ route('acp.faq.destroy', $faqItem) }}" class="hidden">@csrf @method('DELETE')</form>
        @endforeach
        @endif
    </div>

    <script>
    (function () {
        var selectAll = document.getElementById('faq-select-all');
        if (selectAll) {
            selectAll.addEventListener('change', function () {
                document.querySelectorAll('.faq-row-check').forEach(function (cb) { cb.checked = selectAll.checked; });
            });
        }

        var bulkAction = document.getElementById('faq-bulk-action');
        var targetCat = document.getElementById('faq-bulk-target-cat');
        if (bulkAction && targetCat) {
            bulkAction.addEventListener('change', function () {
                targetCat.classList.toggle('hidden', bulkAction.value !== 'move');
            });
        }

        var bulkForm = document.getElementById('faq-bulk-form');
        if (bulkForm) {
            bulkForm.addEventListener('submit', function (e) {
                if (bulkAction && bulkAction.value === 'delete' && !confirm('Ausgewählte FAQ-Fragen wirklich dauerhaft löschen?')) {
                    e.preventDefault();
                }
            });
        }

        var tbody = document.getElementById('faq-sortable-body');
        if (!tbody) return;
        var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        function persistOrder() {
            var rows = Array.from(tbody.querySelectorAll('tr.faq-sort-row'));
            var order = rows.map(function (tr, idx) {
                return {
                    id: parseInt(tr.getAttribute('data-id'), 10),
                    faq_category_id: parseInt(tr.getAttribute('data-cat'), 10),
                    sort_order: (idx + 1) * 10
                };
            });
            fetch('{{ route('acp.faq.reorder') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ order: order })
            });
        }

        var dragged = null;
        tbody.addEventListener('dragstart', function (e) {
            dragged = e.target.closest('tr.faq-sort-row');
            if (dragged) dragged.style.opacity = '0.5';
        });
        tbody.addEventListener('dragend', function () {
            if (dragged) dragged.style.opacity = '';
            dragged = null;
        });
        tbody.addEventListener('dragover', function (e) {
            e.preventDefault();
            var target = e.target.closest('tr.faq-sort-row');
            if (!dragged || !target || target === dragged) return;
            var rect = target.getBoundingClientRect();
            var after = (e.clientY - rect.top) > (rect.height / 2);
            tbody.insertBefore(dragged, after ? target.nextSibling : target);
        });
        tbody.addEventListener('drop', function (e) {
            e.preventDefault();
            persistOrder();
        });

        tbody.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-move-dir]');
            if (!btn) return;
            var row = btn.closest('tr.faq-sort-row');
            var dir = parseInt(btn.getAttribute('data-move-dir'), 10);
            if (!row) return;
            if (dir < 0 && row.previousElementSibling) {
                tbody.insertBefore(row, row.previousElementSibling);
                persistOrder();
            } else if (dir > 0 && row.nextElementSibling) {
                tbody.insertBefore(row.nextElementSibling, row);
                persistOrder();
            }
        });
    })();
    </script>
@endsection
