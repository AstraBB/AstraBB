@php
    $pickerId = $pickerId ?? 'acp-board-picker';
    $inputId = $inputId ?? ($pickerId.'-icon-input');
    $inputName = $inputName ?? 'icon';
    $selectedIcon = (string) ($selectedIcon ?? '');
    $selectedColor = (string) ($selectedColor ?? '');
    $hasCustomIcon = (bool) ($hasCustomIcon ?? false);
    $showColors = (bool) ($showColors ?? true);
    $showUpload = (bool) ($showUpload ?? true);
    $showPreview = (bool) ($showPreview ?? true);
    $showAuto = (bool) ($showAuto ?? true);
    $autoLabel = $autoLabel ?? 'Automatisch';
    $autoSub = $autoSub ?? 'Standard (erkennt Icon nach Titel)';
    $heading = $heading ?? 'Foren-Icon & Farbe';
    $subheading = $subheading ?? 'Wähle ein Standard-Icon, eine eigene Farbe oder lade ein eigenes SVG-Icon hoch.';
    $onSelectCallback = $onSelectCallback ?? null;
    $colSpanClass = $colSpanClass ?? 'md:col-span-2';

    $iconCatalog = \App\Support\BoardIcons::catalog();
    $iconCategories = \App\Support\BoardIcons::categories();
    $iconColorPresets = \App\Support\BoardIcons::colorPresets();
    $previewColor = $selectedColor !== '' ? $selectedColor : '#00a6f4';
    $previewSvg = $previewSvg ?? \App\Support\BoardIcons::svg($selectedIcon !== '' ? $selectedIcon : 'messages-square', 'w-5 h-5');
    $totalIcons = count($iconCatalog);
    $recentStorageKey = 'obb_acp_recent_icons_'.(auth()->id() ?? 0);
@endphp

<div
    id="{{ $pickerId }}"
    class="{{ $colSpanClass }} rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] p-4 space-y-4"
    data-picker-total="{{ $totalIcons }}"
    data-picker-recent-key="{{ $recentStorageKey }}"
    @if ($onSelectCallback) data-picker-callback="{{ $onSelectCallback }}" @endif
>
    @if ($showPreview || $heading)
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <label class="text-[12.5px] font-semibold text-[#061b31]">{{ $heading }}</label>
                @if ($subheading)
                    <p class="text-[11.5px] text-[#64748d]">{{ $subheading }}</p>
                @endif
            </div>
            @if ($showPreview)
                <div class="flex items-center gap-2.5">
                    <span class="text-[11px] text-[#64748d]">Vorschau:</span>
                    <span
                        data-picker-preview
                        class="w-10 h-10 rounded-[8px] border flex items-center justify-center shrink-0 transition-colors"
                        style="background-color: color-mix(in srgb, {{ $previewColor }} 12%, #ffffff); border-color: color-mix(in srgb, {{ $previewColor }} 30%, #ffffff); color: {{ $previewColor }};"
                    >
                        {!! $previewSvg !!}
                    </span>
                </div>
            @endif
        </div>
    @endif

    @if ($showColors)
        {{-- Icon Color Swatches + Custom Color Picker --}}
        <div class="pt-3 border-t border-dashed border-[#e5edf5] flex flex-wrap items-center gap-2">
            <span class="text-[11.5px] font-semibold text-[#50617a] mr-1">Icon-Farbe:</span>
            <input type="hidden" name="icon_color" data-picker-color-input value="{{ $selectedColor }}">
            <button
                type="button"
                data-color-swatch=""
                aria-pressed="{{ $selectedColor === '' ? 'true' : 'false' }}"
                class="acp-color-swatch px-2.5 h-7 rounded-[4px] border text-[11px] font-semibold cursor-pointer transition-colors focus-visible:outline-2 focus-visible:outline-[#0069a8] focus-visible:outline-offset-2 {{ $selectedColor === '' ? 'bg-[#00bcff] text-[#061b31] border-[#00bcff]' : 'bg-white text-[#50617a] border-[#d4dee9] hover:bg-[#f0f9ff] hover:border-[#74d4ff]' }}"
            >Standard</button>
            @foreach ($iconColorPresets as $hex => $label)
                <button
                    type="button"
                    data-color-swatch="{{ strtolower($hex) }}"
                    aria-pressed="{{ strtolower($selectedColor) === strtolower($hex) ? 'true' : 'false' }}"
                    title="{{ $label }} ({{ $hex }})"
                    class="acp-color-swatch w-7 h-7 rounded-[4px] border-2 cursor-pointer transition-transform hover:scale-105 focus-visible:outline-2 focus-visible:outline-[#0069a8] focus-visible:outline-offset-2 {{ strtolower($selectedColor) === strtolower($hex) ? 'ring-2 ring-offset-1 ring-[#061b31] border-white' : 'border-white shadow-xs' }}"
                    style="background-color: {{ $hex }};"
                    aria-label="{{ $label }}"
                ></button>
            @endforeach
            <label class="inline-flex items-center gap-1.5 ml-1 px-2 h-7 rounded-[4px] bg-white border border-[#d4dee9] text-[11px] text-[#50617a] cursor-pointer">
                <span>Eigene:</span>
                <input
                    type="color"
                    data-picker-color-native
                    value="{{ $previewColor }}"
                    class="w-4 h-4 border-0 p-0 bg-transparent cursor-pointer"
                >
            </label>
        </div>
    @endif

    @if ($showUpload)
        {{-- Custom SVG Upload (max 256 KB, currentColor supported) --}}
        <div class="pt-3 border-t border-dashed border-[#e5edf5] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="min-w-0">
                <label for="{{ $pickerId }}-svg" class="block text-[11.5px] font-semibold text-[#50617a] mb-1">Eigenes SVG-Icon hochladen (optional, max. 256 KB)</label>
                <input id="{{ $pickerId }}-svg" type="file" name="custom_icon_svg" accept=".svg,image/svg+xml" class="text-[12px] text-[#50617a] file:mr-2.5 file:py-1 file:px-2.5 file:rounded-[4px] file:border file:border-[#d4dee9] file:bg-white file:text-[11.5px] file:font-medium file:text-[#061b31] hover:file:border-[#00bcff] cursor-pointer">
                <p class="text-[11px] text-[#64748d] mt-1">Tipp: Einfarbige SVGs mit <code class="acp-mono">currentColor</code> übernehmen automatisch deine gewählte Icon-Farbe.</p>
            </div>
            @if ($hasCustomIcon)
                <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-[5px] bg-[#fee8eb] border border-[#f9c2cb] text-[#be123c] text-[12px] font-medium cursor-pointer shrink-0">
                    <input type="checkbox" name="remove_custom_icon" value="1">
                    <span>Eigenes SVG entfernen</span>
                </label>
            @endif
        </div>
    @endif

    {{-- Built-in SVG Picker Library --}}
    <div class="{{ ($showColors || $showUpload) ? 'pt-3 border-t border-dashed border-[#e5edf5]' : '' }} space-y-3">
        {{-- Header + Dynamic Count + Existing Search --}}
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="text-[11.5px] font-semibold text-[#50617a]">
                Standard-Icon-Bibliothek (<span data-picker-count>{{ $totalIcons }} Icons</span>){{ $hasCustomIcon ? ' – aktiv, sobald eigenes SVG entfernt wird' : '' }}
            </div>
            <input
                type="search"
                data-picker-search
                aria-label="Standard-Icons durchsuchen"
                placeholder="Icon suchen (z. B. Film, Markt, Bug, FAQ…)"
                class="obb-input !py-1 !px-2.5 !text-[12px] w-full sm:w-64 bg-white"
            >
        </div>

        {{-- Compact Category Filter Bar (Secondary ACP pills, wraps on narrow viewports) --}}
        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Icon-Kategorien" data-picker-cats>
            @foreach ($iconCategories as $catKey => $catLabel)
                <button
                    type="button"
                    data-cat-filter="{{ $catKey }}"
                    aria-pressed="{{ $catKey === 'all' ? 'true' : 'false' }}"
                    class="acp-icon-cat-btn px-2.5 py-1 rounded-[5px] border text-[11.5px] cursor-pointer transition-colors focus-visible:outline-2 focus-visible:outline-[#0069a8] focus-visible:outline-offset-2 {{ $catKey === 'all' ? 'bg-[#00bcff] text-[#061b31] border-[#00bcff] font-semibold' : 'bg-white text-[#50617a] border-[#d4dee9] hover:bg-[#f0f9ff] hover:border-[#74d4ff] font-medium' }}"
                >{{ $catLabel }}</button>
            @endforeach
        </div>

        {{-- Separate "Automatisch" / "Kein Icon" option (always accessible even with active filter/search) --}}
        @if ($showAuto)
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    data-picker-auto-btn
                    data-icon-val=""
                    aria-pressed="{{ $selectedIcon === '' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-[5px] border text-[12px] cursor-pointer transition-colors focus-visible:outline-2 focus-visible:outline-[#0069a8] focus-visible:outline-offset-2 {{ $selectedIcon === '' ? 'bg-[#00bcff] text-[#061b31] border-[#00bcff] font-semibold' : 'bg-white text-[#061b31] border-[#d4dee9] hover:bg-[#f0f9ff] hover:border-[#74d4ff] font-medium' }}"
                >
                    <span>{{ $autoLabel }}</span>
                    <span class="text-[11px] opacity-80 font-normal">· {{ $autoSub }}</span>
                </button>
            </div>
        @endif

        {{-- Optional "Zuletzt verwendet" row (max 6 icons, hidden when empty) --}}
        <div class="hidden items-center flex-wrap gap-1.5 pt-1" data-picker-recent-wrap>
            <span class="text-[11px] font-medium text-[#64748d] mr-1">Zuletzt verwendet:</span>
            <div class="inline-flex flex-wrap items-center gap-1.5" data-picker-recent-list></div>
        </div>

        <input type="hidden" id="{{ $inputId }}" name="{{ $inputName }}" data-picker-icon-input value="{{ $selectedIcon }}">

        {{-- Main Responsive Icon Grid --}}
        <div class="grid grid-cols-3 sm:grid-cols-6 lg:grid-cols-8 gap-2 max-h-[320px] overflow-y-auto pr-1" data-picker-grid role="group" aria-label="Verfügbare Standard-Icons">
            @foreach ($iconCatalog as $iconKey => $iconMeta)
                <button
                    type="button"
                    data-icon-val="{{ $iconKey }}"
                    data-icon-label="{{ $iconMeta['label'] }}"
                    data-icon-cats="{{ implode(',', $iconMeta['categories']) }}"
                    data-icon-search="{{ \App\Support\BoardIcons::searchHaystack($iconKey, $iconMeta) }}"
                    aria-pressed="{{ $selectedIcon === $iconKey ? 'true' : 'false' }}"
                    class="acp-icon-opt min-h-[68px] flex flex-col items-center justify-center gap-1.5 p-2 rounded-[5px] border text-[10.5px] cursor-pointer transition-colors focus-visible:outline-2 focus-visible:outline-[#0069a8] focus-visible:outline-offset-2 {{ $selectedIcon === $iconKey ? 'bg-[#00bcff] text-[#061b31] border-[#00bcff] font-semibold' : 'bg-white text-[#50617a] border-[#e5edf5] hover:bg-[#f0f9ff] hover:border-[#74d4ff] hover:text-[#061b31]' }}"
                    title="{{ $iconMeta['label'] }}"
                >
                    {!! \App\Support\BoardIcons::svg($iconKey, 'w-5 h-5 shrink-0') !!}
                    <span class="text-[10px] leading-[1.2] text-center break-words line-clamp-2 max-w-full">{{ $iconMeta['label'] }}</span>
                </button>
            @endforeach
        </div>

        {{-- Empty State when 0 matches --}}
        <div class="hidden rounded-[5px] border border-dashed border-[#d4dee9] bg-white px-4 py-6 text-center space-y-2" data-picker-empty>
            <p class="text-[12.5px] font-medium text-[#50617a]">Keine passenden Icons für diese Suche oder Kategorie gefunden.</p>
            <button
                type="button"
                data-picker-reset
                class="obb-btn !py-1 !px-3 !text-[12px] focus-visible:outline-2 focus-visible:outline-[#0069a8] focus-visible:outline-offset-2"
            >Suche &amp; Filter zurücksetzen</button>
        </div>
    </div>
</div>

<script>
    (function() {
        var root = document.getElementById(@json($pickerId));
        if (!root || root.dataset.pickerBound === '1') return;
        root.dataset.pickerBound = '1';

        var totalIcons = parseInt(root.getAttribute('data-picker-total') || '0', 10);
        var recentKey = root.getAttribute('data-picker-recent-key') || 'obb_acp_recent_icons';
        var callbackName = root.getAttribute('data-picker-callback') || '';

        var previewTile = root.querySelector('[data-picker-preview]');
        var iconInput = root.querySelector('[data-picker-icon-input]');
        var colorInput = root.querySelector('[data-picker-color-input]');
        var nativeColor = root.querySelector('[data-picker-color-native]');
        var searchInput = root.querySelector('[data-picker-search]');
        var countEl = root.querySelector('[data-picker-count]');
        var emptyEl = root.querySelector('[data-picker-empty]');
        var resetBtn = root.querySelector('[data-picker-reset]');
        var autoBtn = root.querySelector('[data-picker-auto-btn]');
        var recentWrap = root.querySelector('[data-picker-recent-wrap]');
        var recentList = root.querySelector('[data-picker-recent-list]');
        var iconButtons = Array.prototype.slice.call(root.querySelectorAll('[data-picker-grid] .acp-icon-opt'));
        var catButtons = Array.prototype.slice.call(root.querySelectorAll('[data-picker-cats] .acp-icon-cat-btn'));
        var colorButtons = Array.prototype.slice.call(root.querySelectorAll('.acp-color-swatch'));

        var activeCategory = 'all';

        function foldUmlauts(str) {
            return (str || '').toLowerCase().trim()
                .replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss');
        }

        function setTileActive(btn, active) {
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.classList.toggle('bg-[#00bcff]', active);
            btn.classList.toggle('border-[#00bcff]', active);
            btn.classList.toggle('text-[#061b31]', active);
            btn.classList.toggle('font-semibold', active);
            btn.classList.toggle('bg-white', !active);
            btn.classList.toggle('border-[#e5edf5]', !active);
            btn.classList.toggle('text-[#50617a]', !active);
            btn.classList.toggle('hover:bg-[#f0f9ff]', !active);
            btn.classList.toggle('hover:border-[#74d4ff]', !active);
            btn.classList.toggle('hover:text-[#061b31]', !active);
        }

        function setPillActive(btn, active) {
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.classList.toggle('bg-[#00bcff]', active);
            btn.classList.toggle('border-[#00bcff]', active);
            btn.classList.toggle('text-[#061b31]', active);
            btn.classList.toggle('font-semibold', active);
            btn.classList.toggle('bg-white', !active);
            btn.classList.toggle('border-[#d4dee9]', !active);
            btn.classList.toggle('text-[#50617a]', !active);
            btn.classList.toggle('font-medium', !active);
            btn.classList.toggle('hover:bg-[#f0f9ff]', !active);
            btn.classList.toggle('hover:border-[#74d4ff]', !active);
        }

        function loadRecent() {
            try {
                var raw = localStorage.getItem(recentKey);
                var arr = raw ? JSON.parse(raw) : [];
                return Array.isArray(arr) ? arr : [];
            } catch (e) {
                return [];
            }
        }

        function saveRecent(iconVal) {
            if (!iconVal) return;
            try {
                var list = loadRecent().filter(function(k) { return k !== iconVal; });
                list.unshift(iconVal);
                localStorage.setItem(recentKey, JSON.stringify(list.slice(0, 6)));
            } catch (e) {}
        }

        function renderRecent() {
            if (!recentWrap || !recentList) return;
            var recent = loadRecent();
            var currentVal = iconInput ? iconInput.value : '';
            var valid = [];
            recent.forEach(function(key) {
                var match = iconButtons.find(function(b) { return b.getAttribute('data-icon-val') === key; });
                if (match) valid.push(match);
            });
            recentList.innerHTML = '';
            if (valid.length === 0) {
                recentWrap.classList.add('hidden');
                recentWrap.classList.remove('flex');
                return;
            }
            recentWrap.classList.remove('hidden');
            recentWrap.classList.add('flex');
            valid.forEach(function(srcBtn) {
                var key = srcBtn.getAttribute('data-icon-val');
                var label = srcBtn.getAttribute('data-icon-label') || key;
                var svg = srcBtn.querySelector('svg');
                var chip = document.createElement('button');
                chip.type = 'button';
                chip.title = label;
                chip.setAttribute('aria-label', 'Zuletzt verwendet: ' + label);
                chip.className = 'inline-flex items-center gap-1.5 px-2 py-1 rounded-[4px] border text-[11px] cursor-pointer transition-colors focus-visible:outline-2 focus-visible:outline-[#0069a8] focus-visible:outline-offset-2';
                setPillActive(chip, key === currentVal);
                if (svg) {
                    var clone = svg.cloneNode(true);
                    clone.setAttribute('class', 'w-3.5 h-3.5 shrink-0');
                    chip.appendChild(clone);
                }
                var txt = document.createElement('span');
                txt.textContent = label;
                chip.appendChild(txt);
                chip.addEventListener('click', function() {
                    selectIcon(key, true);
                });
                recentList.appendChild(chip);
            });
        }

        function selectIcon(val, recordRecent) {
            if (iconInput) iconInput.value = val;
            if (autoBtn) {
                setPillActive(autoBtn, val === '');
            }
            var matchedSvgHtml = '';
            iconButtons.forEach(function(btn) {
                var active = btn.getAttribute('data-icon-val') === val;
                setTileActive(btn, active);
                if (active) {
                    var svg = btn.querySelector('svg');
                    if (svg) matchedSvgHtml = svg.outerHTML;
                }
            });
            if (previewTile && matchedSvgHtml) {
                previewTile.innerHTML = matchedSvgHtml;
            }
            if (recordRecent && val) {
                saveRecent(val);
            }
            renderRecent();
            if (callbackName && typeof window[callbackName] === 'function') {
                window[callbackName](val, matchedSvgHtml);
            }
        }

        function setColor(hex) {
            var clean = (hex || '').toLowerCase();
            if (colorInput) colorInput.value = clean;
            if (nativeColor && /^#[0-9a-f]{6}$/.test(clean)) nativeColor.value = clean;
            var previewColor = clean || '#00a6f4';
            if (previewTile) {
                previewTile.style.backgroundColor = 'color-mix(in srgb, ' + previewColor + ' 12%, #ffffff)';
                previewTile.style.borderColor = 'color-mix(in srgb, ' + previewColor + ' 30%, #ffffff)';
                previewTile.style.color = previewColor;
            }
            colorButtons.forEach(function(btn) {
                var val = btn.getAttribute('data-color-swatch');
                var isAct = val === clean;
                btn.setAttribute('aria-pressed', isAct ? 'true' : 'false');
                if (val === '') {
                    setPillActive(btn, isAct);
                } else {
                    btn.classList.toggle('ring-2', isAct);
                    btn.classList.toggle('ring-offset-1', isAct);
                    btn.classList.toggle('ring-[#061b31]', isAct);
                }
            });
        }

        function applyFilters() {
            var rawQ = searchInput ? searchInput.value.trim().toLowerCase() : '';
            var foldedQ = foldUmlauts(rawQ);
            var visibleCount = 0;

            iconButtons.forEach(function(btn) {
                var cats = (btn.getAttribute('data-icon-cats') || '').split(',');
                var hay = btn.getAttribute('data-icon-search') || '';
                var matchesCat = activeCategory === 'all' || cats.indexOf(activeCategory) !== -1;
                var matchesSearch = !rawQ || hay.indexOf(rawQ) !== -1 || hay.indexOf(foldedQ) !== -1;
                var show = matchesCat && matchesSearch;
                btn.style.display = show ? '' : 'none';
                if (show) visibleCount++;
            });

            if (countEl) {
                var isFiltered = activeCategory !== 'all' || rawQ !== '';
                countEl.textContent = isFiltered
                    ? (visibleCount + ' von ' + totalIcons + ' Icons')
                    : (totalIcons + ' Icons');
            }
            if (emptyEl) {
                emptyEl.classList.toggle('hidden', visibleCount > 0);
            }
        }

        iconButtons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                selectIcon(btn.getAttribute('data-icon-val') || '', true);
            });
        });

        if (autoBtn) {
            autoBtn.addEventListener('click', function() {
                selectIcon('', false);
            });
        }

        catButtons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                activeCategory = btn.getAttribute('data-cat-filter') || 'all';
                catButtons.forEach(function(b) {
                    setPillActive(b, b === btn);
                });
                applyFilters();
            });
        });

        colorButtons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                setColor(btn.getAttribute('data-color-swatch') || '');
            });
        });

        if (nativeColor) {
            nativeColor.addEventListener('input', function() {
                setColor(nativeColor.value);
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function() {
                if (searchInput) searchInput.value = '';
                activeCategory = 'all';
                catButtons.forEach(function(b) {
                    setPillActive(b, b.getAttribute('data-cat-filter') === 'all');
                });
                applyFilters();
                if (searchInput) searchInput.focus();
            });
        }

        renderRecent();
    })();
</script>
