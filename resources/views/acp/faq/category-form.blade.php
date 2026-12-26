@extends('layouts.acp')

@section('title', $isNew ? 'FAQ – Neue Kategorie' : 'FAQ – Kategorie bearbeiten')

@section('content')
    @php
        $currentIcon = (string) old('icon', $category->icon ?? '');
        $currentIconSvg = \App\Support\BoardIcons::svgOrNull($currentIcon, 'w-4 h-4');
        $currentIconLabel = \App\Support\BoardIcons::label($currentIcon);
        $currentVisibility = (string) old('visibility', $category->visibility ?: 'public');
        $selectedGroupIds = array_map('intval', (array) old('allowed_group_ids', $category->allowed_group_ids ?? []));
    @endphp

    <div class="space-y-4 max-w-3xl">
        @include('acp.faq._tabs', [
            'activeTab' => 'categories',
            'totalItemsCount' => $totalItemsCount,
            'totalCategoriesCount' => $totalCategoriesCount,
        ])

        <form
            method="POST"
            action="{{ $isNew ? route('acp.faq.categories.store') : route('acp.faq.categories.update', $category) }}"
            class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden"
        >
            @csrf
            @if (! $isNew)
                @method('PUT')
            @endif

            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between gap-2">
                <h2 class="text-[14px] font-semibold text-[#061b31]">
                    {{ $isNew ? 'Neue Kategorie erstellen' : 'Kategorie bearbeiten: '.$category->title }}
                </h2>
                <a href="{{ route('acp.faq.categories') }}" class="text-[12px] text-[#51627a] hover:text-[#061b31]">‹ Zurück zur Übersicht</a>
            </div>

            <div class="p-5 space-y-5">
                {{-- 1. Kategoriename --}}
                <div>
                    <label for="faq-cat-title" class="block text-[12.5px] font-medium text-[#273951] mb-1">Kategoriename *</label>
                    <input
                        id="faq-cat-title"
                        type="text"
                        name="title"
                        value="{{ old('title', $category->title) }}"
                        required
                        maxlength="160"
                        placeholder="z. B. Kontosicherheit"
                        class="obb-input w-full"
                    >
                    @error('title')
                        <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 2. Beschreibung --}}
                <div>
                    <label for="faq-cat-description" class="block text-[12.5px] font-medium text-[#273951] mb-1">Beschreibung (optional)</label>
                    <textarea
                        id="faq-cat-description"
                        name="description"
                        rows="2"
                        maxlength="500"
                        placeholder="Kurze Erklärung für die öffentliche FAQ-Ansicht"
                        class="obb-input w-full"
                    >{{ old('description', $category->description) }}</textarea>
                    @error('description')
                        <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 3. Visuelle Icon-Auswahl (Wiederverwendung des bestehenden Board-Icon-Pickers) --}}
                <div class="space-y-2.5">
                    <label class="block text-[12.5px] font-medium text-[#273951]">Icon (optional)</label>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            type="button"
                            id="faq-icon-picker-toggle"
                            aria-expanded="false"
                            aria-controls="faq-icon-picker-drawer"
                            class="inline-flex items-center gap-2.5 px-3 py-2 rounded-[6px] bg-white border border-[#d4dee9] hover:border-[#00a6f4] text-[13px] text-[#061b31] cursor-pointer transition-colors"
                        >
                            <span id="faq-icon-btn-preview" class="w-5 h-5 rounded flex items-center justify-center text-[#0084d1]">
                                @if ($currentIconSvg)
                                    {!! $currentIconSvg !!}
                                @else
                                    <span class="text-[11px] text-[#95a4ba]">—</span>
                                @endif
                            </span>
                            <span id="faq-icon-btn-label" class="font-medium">{{ $currentIconLabel }}</span>
                            <span class="text-[11.5px] text-[#64748d]">· Icon wählen ▾</span>
                        </button>
                    </div>

                    <div id="faq-icon-picker-drawer" class="hidden">
                        @include('acp.boards._icon-picker', [
                            'pickerId' => 'faq-cat-icon-picker',
                            'inputId' => 'faq-cat-icon-input',
                            'inputName' => 'icon',
                            'selectedIcon' => $currentIcon,
                            'showColors' => false,
                            'showUpload' => false,
                            'showPreview' => false,
                            'showAuto' => true,
                            'autoLabel' => 'Kein Icon',
                            'autoSub' => 'Kategorie ohne Symbol anzeigen',
                            'heading' => null,
                            'subheading' => null,
                            'colSpanClass' => '',
                            'onSelectCallback' => 'faqCategoryIconSelected',
                        ])
                    </div>
                    @error('icon')
                        <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 4. Sichtbarkeit --}}
                <div class="space-y-2.5">
                    <label for="faq-cat-visibility" class="block text-[12.5px] font-medium text-[#273951]">Sichtbarkeit</label>
                    <select id="faq-cat-visibility" name="visibility" class="obb-input w-full sm:w-72">
                        <option value="public" @selected($currentVisibility === 'public')>Öffentlich für alle</option>
                        <option value="guests" @selected($currentVisibility === 'guests')>Nur Gäste</option>
                        <option value="members" @selected($currentVisibility === 'members')>Nur Mitglieder</option>
                        <option value="team" @selected($currentVisibility === 'team')>Nur Forenteam</option>
                        <option value="groups" @selected($currentVisibility === 'groups')>Ausgewählte Gruppen</option>
                    </select>

                    <div id="faq-cat-groups-wrap" class="{{ $currentVisibility === 'groups' ? '' : 'hidden' }} rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] p-3.5 space-y-2">
                        <div class="text-[12px] font-medium text-[#51627a]">Berechtigte Benutzergruppen</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-[12.5px]">
                            @foreach ($groups as $g)
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="allowed_group_ids[]" value="{{ $g->id }}" @checked(in_array($g->id, $selectedGroupIds, true))>
                                    <span>{{ $g->title }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    @error('visibility')
                        <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 5. Aktiv-Status --}}
                <div class="pt-1">
                    <label class="acp-switch">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true))>
                        <span class="acp-switch-track"></span>
                        <span class="text-[13px] font-medium text-[#061b31]">Kategorie aktiv (im öffentlichen FAQ sichtbar, sofern Fragen veröffentlicht sind)</span>
                    </label>
                </div>

                {{-- Optional Explicit Slug (preserved automatically on title change!) --}}
                @if (! $isNew)
                    <details class="pt-3 border-t border-dashed border-[#e5edf5]">
                        <summary class="text-[12px] font-medium text-[#51627a] cursor-pointer select-none">Erweitert: URL-Slug ({{ $category->slug }})</summary>
                        <div class="mt-2.5 space-y-1">
                            <label for="faq-cat-slug" class="block text-[12px] text-[#51627a]">URL-Slug (bleibt bei Titeländerungen unverändert, sofern nicht explizit geändert)</label>
                            <input
                                id="faq-cat-slug"
                                type="text"
                                name="slug"
                                value="{{ old('slug', $category->slug) }}"
                                maxlength="120"
                                class="obb-input w-full sm:w-80 acp-mono text-[12.5px]"
                            >
                            @error('slug')
                                <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p>
                            @enderror
                        </div>
                    </details>
                @endif
            </div>

            <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('acp.faq.categories') }}" class="acp-btn-secondary">Abbrechen</a>
                <button type="submit" class="acp-btn-primary">
                    {{ $isNew ? 'Kategorie erstellen' : 'Änderungen speichern' }}
                </button>
            </div>
        </form>
    </div>

    <script>
    (function () {
        var visSelect = document.getElementById('faq-cat-visibility');
        var groupsWrap = document.getElementById('faq-cat-groups-wrap');
        if (visSelect && groupsWrap) {
            visSelect.addEventListener('change', function () {
                groupsWrap.classList.toggle('hidden', visSelect.value !== 'groups');
            });
        }

        var toggleBtn = document.getElementById('faq-icon-picker-toggle');
        var drawer = document.getElementById('faq-icon-picker-drawer');
        var btnPreview = document.getElementById('faq-icon-btn-preview');
        var btnLabel = document.getElementById('faq-icon-btn-label');

        if (toggleBtn && drawer) {
            toggleBtn.addEventListener('click', function () {
                var willOpen = drawer.classList.contains('hidden');
                drawer.classList.toggle('hidden', !willOpen);
                toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                if (willOpen) {
                    var searchEl = drawer.querySelector('[data-picker-search]');
                    if (searchEl) searchEl.focus();
                }
            });
        }

        window.faqCategoryIconSelected = function (iconKey, svgHtml, labelText) {
            if (btnPreview) {
                btnPreview.innerHTML = iconKey ? svgHtml : '<span class="text-[11px] text-[#95a4ba]">—</span>';
            }
            if (btnLabel) {
                btnLabel.textContent = iconKey ? (labelText || iconKey) : 'Kein Icon';
            }
        };

        // Sync button preview when user clicks an icon tile or "Kein Icon" inside the shared board icon picker
        if (drawer) {
            drawer.addEventListener('click', function (e) {
                var tile = e.target.closest('[data-icon-val]');
                if (!tile) return;
                var val = tile.getAttribute('data-icon-val') || '';
                if (!val) {
                    window.faqCategoryIconSelected('', '', 'Kein Icon');
                    return;
                }
                var svg = tile.querySelector('svg');
                var title = tile.getAttribute('title') || tile.getAttribute('aria-label') || val;
                window.faqCategoryIconSelected(val, svg ? svg.outerHTML : '', title);
            });
        }
    })();
    </script>
@endsection
