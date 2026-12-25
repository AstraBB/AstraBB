@php
    $paletteScope = ($cmdScope ?? 'forum') === 'acp' ? 'acp' : 'forum';
    $palettePlaceholder = $paletteScope === 'acp'
        ? 'ACP durchsuchen (Benutzer, Foren, Einstellungen, Styles, Seiten)…'
        : 'Suche nach Themen, Foren, Mitgliedern oder Seiten…';
    $paletteLabel = $paletteScope === 'acp' ? 'ACP-Schnellsuche' : 'Schnellsuche';
@endphp
{{-- Globale Schnellsuche (Strg+K / Cmd+K) mit Focus-Trap & inert-Hintergrund --}}
<div id="obb-cmd-backdrop" class="fixed inset-0 z-[100] hidden items-start justify-center pt-[10vh] px-4 bg-[#061b31]/45 backdrop-blur-[2px]" role="dialog" aria-modal="true" aria-label="{{ $paletteLabel }}">
    <div id="obb-cmd-dialog" class="w-full max-w-[600px] rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden text-[#061b31]" style="box-shadow: 0 24px 60px rgba(6, 27, 49, 0.24); font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">
        <div class="flex items-center gap-3 px-4 h-[52px] border-b border-[#e5edf5]">
            <svg class="w-4 h-4 text-[#00a6f4] shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <circle cx="9" cy="9" r="6"/>
                <path d="M13.8 13.8L17.5 17.5" stroke-linecap="round"/>
            </svg>
            <input
                id="obb-cmd-input"
                type="text"
                autocomplete="off"
                aria-label="{{ $paletteLabel }}"
                placeholder="{{ $palettePlaceholder }}"
                class="flex-1 min-w-0 bg-transparent border-0 outline-none text-[14px] text-[#061b31] placeholder:text-[#8a99ad]"
            >
            <button
                type="button"
                id="obb-cmd-close"
                aria-label="Schnellsuche schließen"
                title="Schließen (ESC)"
                class="inline-flex items-center gap-1 px-2 py-1 rounded-[4px] bg-[#f8fafd] hover:bg-[#f0f9ff] border border-[#e5edf5] hover:border-[#00a6f4] text-[11px] font-mono text-[#64748d] hover:text-[#00a6f4] cursor-pointer shrink-0 transition-colors"
            >
                <span>ESC</span>
                <span aria-hidden="true">✕</span>
            </button>
        </div>

        <div id="obb-cmd-results" class="max-h-[380px] overflow-y-auto py-2 divide-y divide-[#f1f5f9]" role="region" aria-label="Suchergebnisse" aria-live="polite">
            <div class="px-4 py-8 text-center text-[12.5px] text-[#64748d]">Lade Vorschläge…</div>
        </div>

        <div class="px-4 py-2 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-between text-[11px] text-[#64748d]">
            <div class="flex items-center gap-3">
                <span><kbd class="px-1 py-0.5 rounded bg-white border border-[#e5edf5] font-mono text-[10px]">↑↓</kbd> Navigieren</span>
                <span><kbd class="px-1 py-0.5 rounded bg-white border border-[#e5edf5] font-mono text-[10px]">↵</kbd> Öffnen</span>
                <span><kbd class="px-1 py-0.5 rounded bg-white border border-[#e5edf5] font-mono text-[10px]">Tab</kbd> Wechseln</span>
            </div>
            <span class="font-mono text-[10.5px] text-[#00a6f4]">{{ $paletteLabel }}</span>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__obbCmdPaletteInit) return;
    window.__obbCmdPaletteInit = true;

    const backdrop = document.getElementById('obb-cmd-backdrop');
    const dialog = document.getElementById('obb-cmd-dialog');
    const input = document.getElementById('obb-cmd-input');
    const closeBtn = document.getElementById('obb-cmd-close');
    const resultsEl = document.getElementById('obb-cmd-results');
    const endpoint = @json(route('command-palette.search'));
    const scope = @json($paletteScope);

    let items = [];
    let activeIdx = 0;
    let debounceTimer = null;
    let openState = false;
    let lastTriggerEl = null;
    let savedBackgroundStates = [];

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function getFocusableElements() {
        if (!dialog) return [];
        const selector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
        return Array.from(dialog.querySelectorAll(selector)).filter(function (el) {
            return el.offsetParent !== null && getComputedStyle(el).visibility !== 'hidden';
        });
    }

    function setBackgroundInert(makeInert) {
        if (makeInert) {
            savedBackgroundStates = [];
            Array.from(document.body.children).forEach(function (child) {
                if (child === backdrop || child.tagName === 'SCRIPT' || child.tagName === 'STYLE') {
                    return;
                }
                savedBackgroundStates.push({
                    el: child,
                    prevInert: Boolean(child.inert),
                    prevAriaHidden: child.getAttribute('aria-hidden'),
                });
                try { child.inert = true; } catch (e) {}
                child.setAttribute('aria-hidden', 'true');
            });
        } else {
            savedBackgroundStates.forEach(function (entry) {
                try { entry.el.inert = entry.prevInert; } catch (e) {}
                if (entry.prevAriaHidden === null) {
                    entry.el.removeAttribute('aria-hidden');
                } else {
                    entry.el.setAttribute('aria-hidden', entry.prevAriaHidden);
                }
            });
            savedBackgroundStates = [];
        }
    }

    function render() {
        if (!items.length) {
            resultsEl.innerHTML = '<div class="px-4 py-8 text-center text-[12.5px] text-[#64748d]">Keine passenden Treffer gefunden.</div>';
            return;
        }

        let html = '';
        let lastGroup = null;
        items.forEach((item, idx) => {
            if (item.group !== lastGroup) {
                lastGroup = item.group;
                html += '<div class="px-4 pt-2.5 pb-1 text-[10px] font-mono font-semibold uppercase tracking-[0.06em] text-[#7d8ba4] bg-white">' + esc(item.group) + '</div>';
            }
            const isSelected = idx === activeIdx;
            html += '<a href="' + esc(item.url) + '" data-cmd-idx="' + idx + '" class="flex items-center justify-between gap-3 px-4 py-2.5 text-left transition-colors ' + (isSelected ? 'bg-[#f0f9ff] text-[#00a6f4]' : 'bg-white text-[#061b31] hover:bg-[#f8fafd]') + '" style="text-decoration:none;">'
                + '<div class="min-w-0">'
                + '<div class="text-[13px] font-medium truncate ' + (isSelected ? 'text-[#00a6f4]' : 'text-[#061b31]') + '">' + esc(item.title) + '</div>'
                + '<div class="text-[11.5px] text-[#64748d] truncate">' + esc(item.subtitle) + '</div>'
                + '</div>'
                + '<span class="px-1.5 py-0.5 rounded-[4px] border text-[10px] font-mono shrink-0 ' + (isSelected ? 'bg-white border-[#dff2fe] text-[#00a6f4]' : 'bg-[#f8fafd] border-[#e5edf5] text-[#64748d]') + '">' + esc(item.badge) + '</span>'
                + '</a>';
        });

        resultsEl.innerHTML = html;

        const activeEl = resultsEl.querySelector('[data-cmd-idx="' + activeIdx + '"]');
        if (activeEl) {
            activeEl.scrollIntoView({ block: 'nearest' });
        }
    }

    function fetchResults(q) {
        fetch(endpoint + '?scope=' + encodeURIComponent(scope) + '&q=' + encodeURIComponent(q), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(r => r.json())
            .then(data => {
                items = Array.isArray(data.items) ? data.items : [];
                activeIdx = 0;
                render();
            })
            .catch(() => {
                resultsEl.innerHTML = '<div class="px-4 py-8 text-center text-[12.5px] text-[#d8351e]">Fehler beim Laden der Suchergebnisse.</div>';
            });
    }

    function openPalette(triggerEl) {
        if (!openState) {
            lastTriggerEl = triggerEl || (document.activeElement && document.activeElement !== document.body ? document.activeElement : null);
            setBackgroundInert(true);
        }
        openState = true;
        backdrop.classList.remove('hidden');
        backdrop.classList.add('flex');
        input.value = '';
        input.focus();
        fetchResults('');
    }

    function closePalette(restoreFocus) {
        if (!openState) return;
        const shouldRestore = restoreFocus !== false;
        openState = false;
        backdrop.classList.add('hidden');
        backdrop.classList.remove('flex');
        setBackgroundInert(false);

        if (shouldRestore && lastTriggerEl && document.contains(lastTriggerEl) && typeof lastTriggerEl.focus === 'function') {
            try { lastTriggerEl.focus(); } catch (e) {}
        }
        lastTriggerEl = null;
    }

    window.obbOpenCommandPalette = openPalette;
    window.obbCloseCommandPalette = closePalette;

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            closePalette(true);
        });
    }

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-open-command-palette]');
        if (trigger) {
            e.preventDefault();
            openPalette(trigger);
            return;
        }
        if (openState && e.target === backdrop) {
            closePalette(true);
        }
    });

    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (openState) closePalette(true);
            else openPalette(document.activeElement);
            return;
        }
        if (!openState) return;

        if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            closePalette(true);
            return;
        }

        if (e.key === 'Tab') {
            const focusables = getFocusableElements();
            if (!focusables.length) {
                e.preventDefault();
                input.focus();
                return;
            }
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            const active = document.activeElement;

            if (e.shiftKey) {
                if (active === first || !dialog.contains(active)) {
                    e.preventDefault();
                    last.focus();
                }
            } else {
                if (active === last || !dialog.contains(active)) {
                    e.preventDefault();
                    first.focus();
                }
            }
            return;
        }

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (items.length) {
                activeIdx = (activeIdx + 1) % items.length;
                render();
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (items.length) {
                activeIdx = (activeIdx - 1 + items.length) % items.length;
                render();
            }
        } else if (e.key === 'Enter' && document.activeElement === input && items[activeIdx]) {
            e.preventDefault();
            const targetUrl = items[activeIdx].url;
            closePalette(false);
            window.location.href = targetUrl;
        }
    }, true);

    input.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        const val = input.value;
        debounceTimer = setTimeout(() => fetchResults(val), 120);
    });
})();
</script>
