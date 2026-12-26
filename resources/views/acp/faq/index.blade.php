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
            'activeTab' => 'questions',
            'totalItemsCount' => $totalItemsCount,
            'totalCategoriesCount' => $totalCategoriesCount,
            'createCategoryId' => $categoryId ?: null,
        ])

        {{-- Controlled Legacy CMS FAQ Migration Banner --}}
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
                        <a href="{{ route('acp.faq.create') }}" class="acp-btn-secondary !min-h-[36px] !py-1.5 !px-4 !text-[13px]">Neue Frage erstellen</a>
                        <form method="POST" action="{{ route('acp.faq.seed-defaults') }}" onsubmit="return confirm('7 Standardkategorien und 32 Standardfragen importieren? Bereits vorhandene Einträge werden nicht überschrieben.');">
                            @csrf
                            <button type="submit" class="acp-btn-primary !min-h-[36px] !py-1.5 !px-4 !text-[13px]">Standard-FAQs importieren (32 Fragen)</button>
                        </form>
                    </div>
                @endif
            </div>
        @else
            {{-- Compact Unified Filter Bar (Live Search 300ms Debounce + No-JS GET Fallback) --}}
            <form id="faq-filter-form" method="GET" action="{{ route('acp.faq.index') }}" class="rounded-[6px] bg-white border border-[#e5edf5] p-3 flex flex-wrap items-center gap-2.5">
                <div class="relative flex-1 min-w-[200px]">
                    <svg class="w-4 h-4 text-[#7d8ba4] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input
                        id="faq-filter-search"
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Fragen oder Antworten suchen …"
                        aria-label="Fragen oder Antworten suchen"
                        class="obb-input w-full !pl-9"
                    >
                </div>

                <select id="faq-filter-cat" name="category_id" aria-label="Kategorie filtern" class="obb-input w-full sm:w-auto">
                    <option value="0">Alle Kategorien</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->title }} ({{ $cat->items_count }})</option>
                    @endforeach
                </select>

                <select id="faq-filter-status" name="status" aria-label="Status filtern" class="obb-input w-full sm:w-auto">
                    <option value="all" @selected($status === 'all')>Alle Status</option>
                    <option value="published" @selected($status === 'published')>Aktiv</option>
                    <option value="draft" @selected($status === 'draft')>Inaktiv / Entwurf</option>
                </select>

                <noscript>
                    <button type="submit" class="obb-btn">Filtern</button>
                </noscript>

                @if ($hasActiveFilters)
                    <a href="{{ route('acp.faq.index') }}" class="obb-btn !min-h-[34px] text-[12px]">Filter zurücksetzen</a>
                @endif
            </form>

            {{-- Contextual Bulk Actions Bar (Hidden until >= 1 question selected) --}}
            <form method="POST" action="{{ route('acp.faq.bulk') }}" id="faq-bulk-form">
                @csrf
                <div id="faq-bulk-bar" class="hidden mb-4 rounded-[6px] bg-[#f0f9ff] border border-[#bae6fd] px-4 py-2.5 flex flex-wrap items-center justify-between gap-2.5 text-[12.5px]">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span id="faq-selected-count" class="font-semibold text-[#061b31]">0 ausgewählt</span>
                        <button type="button" id="faq-clear-selection" class="text-[12px] text-[#0084d1] hover:underline cursor-pointer bg-transparent border-0 p-0">Auswahl aufheben</button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <select name="bulk_action" id="faq-bulk-action" aria-label="Sammelaktion wählen" class="obb-input !min-h-[32px] !py-1 !text-[12px] bg-white">
                            <option value="">Aktion wählen …</option>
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
                        <select name="target_category_id" id="faq-bulk-target-cat" aria-label="Zielkategorie wählen" class="obb-input !min-h-[32px] !py-1 !text-[12px] bg-white hidden">
                            <option value="">Zielkategorie …</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->title }}</option>
                            @endforeach
                        </select>
                        <button type="submit" id="faq-bulk-submit" class="acp-btn-primary !min-h-[32px] !py-1 !px-3 !text-[12px]" disabled>Ausführen</button>
                    </div>
                </div>

                {{-- Controls Strip Above Grouped Categories --}}
                <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2 px-0.5 text-[12px] text-[#51627a]">
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($items->isNotEmpty())
                            <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                <input type="checkbox" id="faq-select-all">
                                <span>Alle sichtbaren auswählen ({{ $items->count() }})</span>
                            </label>
                        @endif
                        @if ($groupedCategories->count() > 1)
                            <button type="button" id="faq-toggle-all-groups" class="text-[#0084d1] hover:underline cursor-pointer bg-transparent border-0 p-0 font-medium">Alle aufklappen</button>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <span id="faq-sort-feedback" role="status" aria-live="polite" class="hidden px-2 py-0.5 rounded-[4px] text-[11.5px] font-medium"></span>
                        @if ($hasActiveFilters)
                            <span class="text-[#64748d]">Sortierung bei aktiven Filtern deaktiviert</span>
                        @elseif (auth()->user()?->canPermission('admin.faq.edit'))
                            <span class="hidden sm:inline text-[#64748d]">Reihenfolge innerhalb jeder Kategorie per Ziehen oder Mehr-Menü</span>
                        @endif
                    </div>
                </div>

                {{-- Grouped Questions Panel --}}
                @if ($items->isEmpty() && $hasActiveFilters)
                    <div class="rounded-[6px] bg-white border border-[#e5edf5] p-8 text-center space-y-2.5">
                        <p class="text-[14px] font-semibold text-[#061b31]">Keine passenden Fragen gefunden</p>
                        <p class="text-[12.5px] text-[#64748d]">Für die aktuelle Suche bzw. Filterkombination gibt es keine Treffer.</p>
                        <div class="pt-1">
                            <a href="{{ route('acp.faq.index') }}" class="obb-btn">Filter zurücksetzen</a>
                        </div>
                    </div>
                @else
                    <div id="faq-groups-container" class="rounded-[6px] bg-white border border-[#e5edf5] divide-y divide-[#e5edf5]" data-filtered="{{ $hasActiveFilters ? '1' : '0' }}">
                        @foreach ($groupedCategories as $gIndex => $group)
                            @php
                                $cat = $group['category'];
                                $catItems = $group['items'];
                                $catIconSvg = \App\Support\BoardIcons::svgOrNull($cat->icon, 'w-4 h-4');
                                $initiallyOpen = $hasActiveFilters || $gIndex === 0;
                            @endphp
                            <section class="faq-group-section" data-group-id="{{ $cat->id }}">
                                <div class="px-4 py-3 bg-[#f8fafd] flex items-center justify-between gap-3">
                                    <button
                                        type="button"
                                        class="faq-group-toggle flex-1 min-w-0 flex items-center gap-2.5 text-left bg-transparent border-0 p-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-[#0069a8] focus-visible:outline-offset-2 rounded"
                                        aria-expanded="{{ $initiallyOpen ? 'true' : 'false' }}"
                                        aria-controls="faq-group-panel-{{ $cat->id }}"
                                        data-group-toggle="{{ $cat->id }}"
                                    >
                                        <span class="w-4 h-4 shrink-0 flex items-center justify-center text-[#51627a]" aria-hidden="true">
                                            @if ($catIconSvg)
                                                {!! $catIconSvg !!}
                                            @endif
                                        </span>
                                        <span class="text-[13.5px] font-semibold text-[#061b31] break-words">{{ $cat->title }}</span>
                                        <span class="px-2 py-0.5 rounded-full bg-white border border-[#e5edf5] text-[11px] font-medium text-[#51627a] shrink-0 tabular-nums">{{ $catItems->count() }}</span>
                                        @if (! $cat->is_active)
                                            <span class="px-2 py-0.5 rounded-full bg-[#fff2d8] border border-[#fde68a] text-[#8a5200] text-[11px] font-medium shrink-0">Kategorie inaktiv</span>
                                        @endif
                                    </button>
                                    <button
                                        type="button"
                                        class="faq-group-chevron-btn w-7 h-7 rounded-[4px] flex items-center justify-center text-[#51627a] hover:bg-[#e5edf5]/60 cursor-pointer shrink-0 transition-transform"
                                        aria-label="Kategorie {{ $cat->title }} ein- oder ausklappen"
                                        aria-expanded="{{ $initiallyOpen ? 'true' : 'false' }}"
                                        data-group-toggle="{{ $cat->id }}"
                                    >
                                        <svg class="faq-group-chevron w-4 h-4 transition-transform {{ $initiallyOpen ? 'rotate-180' : '' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path d="M5 7.5L10 12.5L15 7.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                </div>

                                <div id="faq-group-panel-{{ $cat->id }}" class="faq-group-list divide-y divide-[#edf2f7] {{ $initiallyOpen ? '' : 'hidden' }}" data-cat-list="{{ $cat->id }}">
                                    @forelse ($catItems as $faqItem)
                                        @php
                                            $modName = ($faqItem->required_module && isset($linkableModules[$faqItem->required_module]))
                                                ? $linkableModules[$faqItem->required_module]
                                                : null;
                                            $modEnabled = $faqItem->required_module ? ($moduleEnabledMap[$faqItem->required_module] ?? true) : true;
                                            $canViewPublicly = $faqItem->is_published && $cat->is_active && $modEnabled;
                                        @endphp
                                        <div
                                            class="faq-sort-row px-4 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 hover:bg-[#f8fafd]/80 transition-colors"
                                            draggable="{{ (! $hasActiveFilters && auth()->user()?->canPermission('admin.faq.edit')) ? 'true' : 'false' }}"
                                            data-id="{{ $faqItem->id }}"
                                            data-cat="{{ $cat->id }}"
                                        >
                                            <div class="flex items-start sm:items-center gap-2.5 min-w-0 flex-1">
                                                <input
                                                    type="checkbox"
                                                    name="ids[]"
                                                    value="{{ $faqItem->id }}"
                                                    class="faq-row-check mt-1 sm:mt-0 shrink-0"
                                                    aria-label="Frage „{{ $faqItem->question }}“ auswählen"
                                                >

                                                @if (! $hasActiveFilters && auth()->user()?->canPermission('admin.faq.edit'))
                                                    <span class="faq-drag-handle cursor-grab active:cursor-grabbing text-[#95a4ba] hover:text-[#00a6f4] select-none shrink-0 mt-0.5 sm:mt-0" title="Innerhalb der Kategorie ziehen">⋮⋮</span>
                                                @endif

                                                <div class="min-w-0 flex-1">
                                                    @if (auth()->user()?->canPermission('admin.faq.edit'))
                                                        <a href="{{ route('acp.faq.edit', $faqItem) }}" class="text-[13px] font-medium text-[#061b31] hover:text-[#0084d1] break-words leading-snug block">
                                                            {{ $faqItem->question }}
                                                        </a>
                                                    @else
                                                        <span class="text-[13px] font-medium text-[#061b31] break-words leading-snug block">
                                                            {{ $faqItem->question }}
                                                        </span>
                                                    @endif

                                                    @if ($modName || $faqItem->visibility !== 'public')
                                                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11.5px] text-[#64748d]">
                                                            @if ($modName)
                                                                <span>Modul: {{ $modName }}@if (! $modEnabled) (derzeit deaktiviert)@endif</span>
                                                            @endif
                                                            @if ($faqItem->visibility !== 'public')
                                                                <span>· Sichtbarkeit: {{ $visibilityLabels[$faqItem->visibility] ?? $faqItem->visibility }}</span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="flex items-center justify-end gap-2 shrink-0 pl-6 sm:pl-0">
                                                @if ($faqItem->is_published)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] text-[11px] font-medium">Aktiv</span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-[#f1f5f9] border border-[#cbd5e1] text-[#475569] text-[11px] font-medium">Entwurf</span>
                                                @endif

                                                @if (auth()->user()?->canPermission('admin.faq.edit'))
                                                    <a href="{{ route('acp.faq.edit', $faqItem) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                                                @endif

                                                <div class="relative faq-action-menu-wrap">
                                                    <button
                                                        type="button"
                                                        class="faq-menu-trigger obb-btn !min-h-[30px] !w-[30px] !p-0 inline-flex items-center justify-center"
                                                        aria-label="Weitere Aktionen für „{{ $faqItem->question }}“"
                                                        aria-haspopup="menu"
                                                        aria-expanded="false"
                                                    >⋯</button>

                                                    <div role="menu" class="faq-menu-panel hidden fixed w-48 rounded-[6px] bg-white border border-[#e5edf5] shadow-lg py-1 z-50 text-left text-[12.5px]">
                                                        @if ($canViewPublicly)
                                                            <a role="menuitem" href="{{ $faqItem->publicUrl() }}" target="_blank" rel="noopener" class="block px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd]">Ansehen ↗</a>
                                                        @else
                                                            <span role="menuitem" aria-disabled="true" class="block px-3 py-1.5 text-[#95a4ba] cursor-not-allowed">
                                                                @if (! $faqItem->is_published)
                                                                    Ansehen (Entwurf)
                                                                @elseif (! $cat->is_active)
                                                                    Ansehen (Kategorie inaktiv)
                                                                @else
                                                                    Ansehen (Modul aus)
                                                                @endif
                                                            </span>
                                                        @endif

                                                        @if (auth()->user()?->canPermission('admin.faq.edit'))
                                                            <button type="submit" role="menuitem" form="faq-dup-{{ $faqItem->id }}" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Duplizieren</button>
                                                        @endif

                                                        @if (auth()->user()?->canPermission('admin.faq.publish'))
                                                            <button type="submit" role="menuitem" form="faq-toggle-{{ $faqItem->id }}" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">
                                                                {{ $faqItem->is_published ? 'Deaktivieren' : 'Aktivieren' }}
                                                            </button>
                                                        @endif

                                                        @if (! $hasActiveFilters && auth()->user()?->canPermission('admin.faq.edit'))
                                                            <div class="my-1 border-t border-[#edf2f7]"></div>
                                                            <button type="button" role="menuitem" data-move-dir="-1" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Nach oben</button>
                                                            <button type="button" role="menuitem" data-move-dir="1" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Nach unten</button>
                                                        @endif

                                                        @if (auth()->user()?->canPermission('admin.faq.delete'))
                                                            <div class="my-1 border-t border-[#edf2f7]"></div>
                                                            <button
                                                                type="submit"
                                                                role="menuitem"
                                                                form="faq-del-{{ $faqItem->id }}"
                                                                class="w-full text-left px-3 py-1.5 text-[#be123c] hover:bg-[#fee8eb] cursor-pointer"
                                                                onclick="return confirm('Frage „{{ addslashes($faqItem->question) }}“ wirklich dauerhaft löschen? Diese Aktion kann nicht rückgängig gemacht werden.')"
                                                            >Löschen</button>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="px-4 py-4 text-[12.5px] text-[#64748d]">Keine Fragen in dieser Kategorie.</div>
                                    @endforelse
                                </div>
                            </section>
                        @endforeach
                    </div>
                @endif
            </form>

            {{-- Detached Single-Row Action Forms --}}
            @foreach ($items as $faqItem)
                <form id="faq-dup-{{ $faqItem->id }}" method="POST" action="{{ route('acp.faq.duplicate', $faqItem) }}" class="hidden">@csrf</form>
                <form id="faq-toggle-{{ $faqItem->id }}" method="POST" action="{{ route('acp.faq.toggle', $faqItem) }}" class="hidden">@csrf</form>
                <form id="faq-del-{{ $faqItem->id }}" method="POST" action="{{ route('acp.faq.destroy', $faqItem) }}" class="hidden">@csrf @method('DELETE')</form>
            @endforeach
        @endif
    </div>

    <script>
    (function () {
        // 1. Live Search (300ms debounce) & Instant Select Filters (URL preserved)
        var filterForm = document.getElementById('faq-filter-form');
        var searchInput = document.getElementById('faq-filter-search');
        var catSelect = document.getElementById('faq-filter-cat');
        var statusSelect = document.getElementById('faq-filter-status');
        var debounceTimer = null;

        if (filterForm && searchInput) {
            searchInput.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    filterForm.submit();
                }, 300);
            });
        }
        [catSelect, statusSelect].forEach(function (sel) {
            if (sel && filterForm) {
                sel.addEventListener('change', function () { filterForm.submit(); });
            }
        });

        // 2. Group Collapse / Expand (Session-only persistence, never DB)
        var container = document.getElementById('faq-groups-container');
        var isFiltered = container && container.getAttribute('data-filtered') === '1';
        var storageKey = 'astrabb_acp_faq_open_groups_v1';

        function setGroupOpen(catId, open) {
            var panel = document.getElementById('faq-group-panel-' + catId);
            if (!panel) return;
            panel.classList.toggle('hidden', !open);
            document.querySelectorAll('[data-group-toggle="' + catId + '"]').forEach(function (el) {
                el.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            var sec = panel.closest('.faq-group-section');
            var chev = sec ? sec.querySelector('.faq-group-chevron') : null;
            if (chev) chev.classList.toggle('rotate-180', open);
        }

        function saveGroupState() {
            if (isFiltered || !container) return;
            var openIds = [];
            container.querySelectorAll('.faq-group-section').forEach(function (sec) {
                var id = sec.getAttribute('data-group-id');
                var panel = document.getElementById('faq-group-panel-' + id);
                if (panel && !panel.classList.contains('hidden')) openIds.push(id);
            });
            try { sessionStorage.setItem(storageKey, JSON.stringify(openIds)); } catch (e) {}
            updateToggleAllLabel();
        }

        function updateToggleAllLabel() {
            var btn = document.getElementById('faq-toggle-all-groups');
            if (!btn || !container) return;
            var panels = Array.from(container.querySelectorAll('.faq-group-list'));
            var allOpen = panels.length > 0 && panels.every(function (p) { return !p.classList.contains('hidden'); });
            btn.textContent = allOpen ? 'Alle zuklappen' : 'Alle aufklappen';
        }

        if (container && !isFiltered) {
            try {
                var saved = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
                if (Array.isArray(saved)) {
                    container.querySelectorAll('.faq-group-section').forEach(function (sec) {
                        var id = sec.getAttribute('data-group-id');
                        setGroupOpen(id, saved.indexOf(id) !== -1);
                    });
                }
            } catch (e) {}
            updateToggleAllLabel();
        } else {
            updateToggleAllLabel();
        }

        document.querySelectorAll('[data-group-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = btn.getAttribute('data-group-toggle');
                var panel = document.getElementById('faq-group-panel-' + id);
                if (!panel) return;
                setGroupOpen(id, panel.classList.contains('hidden'));
                saveGroupState();
            });
        });

        var toggleAllBtn = document.getElementById('faq-toggle-all-groups');
        if (toggleAllBtn && container) {
            toggleAllBtn.addEventListener('click', function () {
                var panels = Array.from(container.querySelectorAll('.faq-group-list'));
                var allOpen = panels.every(function (p) { return !p.classList.contains('hidden'); });
                container.querySelectorAll('.faq-group-section').forEach(function (sec) {
                    setGroupOpen(sec.getAttribute('data-group-id'), !allOpen);
                });
                saveGroupState();
            });
        }

        // 3. Contextual Bulk Selection Bar (only visible when >= 1 selected)
        var bulkBar = document.getElementById('faq-bulk-bar');
        var countEl = document.getElementById('faq-selected-count');
        var selectAll = document.getElementById('faq-select-all');
        var clearBtn = document.getElementById('faq-clear-selection');
        var bulkAction = document.getElementById('faq-bulk-action');
        var targetCat = document.getElementById('faq-bulk-target-cat');
        var bulkSubmit = document.getElementById('faq-bulk-submit');
        var bulkForm = document.getElementById('faq-bulk-form');

        function getChecks() {
            return Array.from(document.querySelectorAll('.faq-row-check'));
        }

        function updateBulkUi() {
            var checks = getChecks();
            var checked = checks.filter(function (c) { return c.checked; });
            var n = checked.length;
            if (bulkBar) bulkBar.classList.toggle('hidden', n === 0);
            if (countEl) countEl.textContent = n + (n === 1 ? ' Frage ausgewählt' : ' Fragen ausgewählt');
            if (selectAll) {
                selectAll.checked = checks.length > 0 && n === checks.length;
                selectAll.indeterminate = n > 0 && n < checks.length;
            }
            if (bulkSubmit) {
                var hasAct = bulkAction && bulkAction.value !== '';
                bulkSubmit.disabled = n === 0 || !hasAct;
            }
        }

        getChecks().forEach(function (cb) { cb.addEventListener('change', updateBulkUi); });
        if (selectAll) {
            selectAll.addEventListener('change', function () {
                getChecks().forEach(function (cb) { cb.checked = selectAll.checked; });
                updateBulkUi();
            });
        }
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                getChecks().forEach(function (cb) { cb.checked = false; });
                updateBulkUi();
            });
        }
        if (bulkAction) {
            bulkAction.addEventListener('change', function () {
                if (targetCat) targetCat.classList.toggle('hidden', bulkAction.value !== 'move');
                updateBulkUi();
            });
        }
        if (bulkForm) {
            bulkForm.addEventListener('submit', function (e) {
                var n = getChecks().filter(function (c) { return c.checked; }).length;
                if (n === 0 || !bulkAction || !bulkAction.value) {
                    e.preventDefault();
                    return;
                }
                if (bulkAction.value === 'delete' && !confirm(n + ' ausgewählte FAQ-Frage(n) wirklich dauerhaft löschen?')) {
                    e.preventDefault();
                }
            });
        }

        // 4. Accessible Floating More Menus (fixed positioning prevents panel overflow clipping)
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

        document.querySelectorAll('.faq-menu-trigger').forEach(function (trigger) {
            trigger.addEventListener('click', function (e) {
                e.stopPropagation();
                var panel = trigger.parentElement.querySelector('.faq-menu-panel');
                if (!panel) return;
                if (activeMenu === panel) {
                    closeMenu(false);
                    return;
                }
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
            if (activeMenu && !activeMenu.contains(e.target) && e.target !== activeTrigger) {
                closeMenu(false);
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && activeMenu) closeMenu(true);
        });
        window.addEventListener('scroll', function () { if (activeMenu) closeMenu(false); }, true);

        // 5. Intra-Category Drag-and-Drop + Keyboard Sort with Error Rollback
        if (!container || isFiltered) return;
        var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        var feedbackEl = document.getElementById('faq-sort-feedback');
        var feedbackTimer = null;

        function showSortFeedback(msg, ok) {
            if (!feedbackEl) return;
            feedbackEl.textContent = msg;
            feedbackEl.className = 'px-2 py-0.5 rounded-[4px] text-[11.5px] font-medium ' + (ok ? 'bg-[#e6f9ef] text-[#046c3a]' : 'bg-[#fee8eb] text-[#be123c]');
            clearTimeout(feedbackTimer);
            feedbackTimer = setTimeout(function () { feedbackEl.classList.add('hidden'); }, 2600);
        }

        function persistCategoryOrder(listEl, prevOrderNodes) {
            var catId = parseInt(listEl.getAttribute('data-cat-list'), 10);
            var rows = Array.from(listEl.querySelectorAll('.faq-sort-row'));
            var order = rows.map(function (r, idx) {
                return {
                    id: parseInt(r.getAttribute('data-id'), 10),
                    faq_category_id: catId,
                    sort_order: (idx + 1) * 10
                };
            });
            fetch('{{ route('acp.faq.reorder') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ order: order })
            }).then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                showSortFeedback('Reihenfolge gespeichert', true);
            }).catch(function () {
                if (Array.isArray(prevOrderNodes)) {
                    prevOrderNodes.forEach(function (n) { listEl.appendChild(n); });
                }
                showSortFeedback('Sortierung konnte nicht gespeichert werden', false);
            });
        }

        var dragged = null;
        var dragSnapshot = null;

        container.addEventListener('dragstart', function (e) {
            var row = e.target.closest('.faq-sort-row[draggable="true"]');
            if (!row) return;
            dragged = row;
            dragSnapshot = Array.from(row.parentElement.querySelectorAll('.faq-sort-row'));
            row.style.opacity = '0.45';
        });
        container.addEventListener('dragend', function () {
            if (dragged) dragged.style.opacity = '';
            dragged = null;
            dragSnapshot = null;
        });
        container.addEventListener('dragover', function (e) {
            if (!dragged) return;
            var target = e.target.closest('.faq-sort-row');
            // Strictly allow reordering ONLY within the SAME category!
            if (!target || target === dragged || target.getAttribute('data-cat') !== dragged.getAttribute('data-cat')) return;
            e.preventDefault();
            var rect = target.getBoundingClientRect();
            var after = (e.clientY - rect.top) > (rect.height / 2);
            target.parentElement.insertBefore(dragged, after ? target.nextSibling : target);
        });
        container.addEventListener('drop', function (e) {
            if (!dragged) return;
            var target = e.target.closest('.faq-sort-row');
            if (!target || target.getAttribute('data-cat') !== dragged.getAttribute('data-cat')) return;
            e.preventDefault();
            persistCategoryOrder(dragged.parentElement, dragSnapshot);
        });

        container.addEventListener('click', function (e) {
            var moveBtn = e.target.closest('[data-move-dir]');
            if (!moveBtn) return;
            var row = moveBtn.closest('.faq-sort-row');
            if (!row) return;
            var listEl = row.parentElement;
            var dir = parseInt(moveBtn.getAttribute('data-move-dir'), 10);
            var snapshot = Array.from(listEl.querySelectorAll('.faq-sort-row'));
            if (dir < 0 && row.previousElementSibling) {
                listEl.insertBefore(row, row.previousElementSibling);
                closeMenu(true);
                persistCategoryOrder(listEl, snapshot);
            } else if (dir > 0 && row.nextElementSibling) {
                listEl.insertBefore(row.nextElementSibling, row);
                closeMenu(true);
                persistCategoryOrder(listEl, snapshot);
            }
        });
    })();
    </script>
@endsection
