@props([
    'inputId' => 'asset-path',
    'name' => 'icon_path',
    'value' => '',
    'label' => 'Grafik aus Medienbibliothek oder Pfad',
    'placeholder' => 'z. B. /media/... oder images/...',
    'previewAlt' => 'Vorschau',
])

@php
    $canBrowseMedia = (bool) auth()->user()?->canPermission('admin.media.view');
    $val = trim((string) $value);
    $previewUrl = '';
    if ($val !== '') {
        if (str_starts_with($val, '/')) {
            $previewUrl = $val;
        } elseif (str_starts_with($val, 'logos/')) {
            $previewUrl = route('logos.show', ['filename' => basename($val)]);
        } else {
            $previewUrl = asset($val);
        }
    }
@endphp

<div class="space-y-2.5" data-acp-media-field data-input-id="{{ $inputId }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label for="{{ $inputId }}" class="block text-[12px] font-medium text-[#50617a]">{{ $label }}</label>
        <div class="flex flex-wrap items-center gap-1.5">
            @if ($canBrowseMedia)
                <button type="button" data-acp-media-open="{{ $inputId }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">
                    Aus Medienbibliothek wählen
                </button>
            @endif
            <button type="button" data-acp-media-clear="{{ $inputId }}" class="obb-btn !min-h-[30px] !py-1 !px-2 !text-[12px] {{ $val === '' ? 'hidden' : '' }}">
                Zurücksetzen
            </button>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <div
            data-acp-media-preview-box="{{ $inputId }}"
            class="w-12 h-12 rounded-[6px] border border-[#e5edf5] bg-[#f8fafd] flex items-center justify-center overflow-hidden shrink-0"
        >
            <img
                data-acp-media-preview-img="{{ $inputId }}"
                src="{{ $previewUrl }}"
                alt="{{ $previewAlt }}"
                class="max-w-full max-h-full object-contain {{ $previewUrl === '' ? 'hidden' : '' }}"
                onerror="this.classList.add('hidden')"
            >
            <span data-acp-media-preview-empty="{{ $inputId }}" class="text-[10.5px] text-[#7d8ba4] {{ $previewUrl !== '' ? 'hidden' : '' }}">Leer</span>
        </div>

        <div class="flex-1 min-w-0">
            <input
                id="{{ $inputId }}"
                type="text"
                name="{{ $name }}"
                value="{{ $value }}"
                placeholder="{{ $placeholder }}"
                class="obb-input w-full acp-mono !text-[12px]"
                data-acp-media-input="{{ $inputId }}"
            >
            <p class="mt-1 text-[11px] text-[#64748d]">Expertenoption: Lokaler Medienpfad (<code>/media/…</code>) oder relativer Asset-Pfad unter <code>public/</code>.</p>
        </div>
    </div>
</div>

@once
    @if ($canBrowseMedia)
        <div id="acp-media-picker-modal" class="hidden fixed inset-0 z-50 bg-[#061b31]/55 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="acp-media-picker-title">
            <div class="w-full max-w-2xl max-h-[85vh] rounded-[8px] bg-white border border-[#e5edf5] shadow-xl overflow-hidden flex flex-col">
                <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between gap-2">
                    <h3 id="acp-media-picker-title" class="text-[14.5px] font-semibold text-[#061b31]">Grafik aus Medienbibliothek wählen</h3>
                    <button type="button" id="acp-media-picker-close" class="w-7 h-7 rounded flex items-center justify-center text-[#64748d] hover:bg-[#e5edf5] cursor-pointer" aria-label="Dialog schließen">✕</button>
                </div>

                <div class="px-5 py-3 border-b border-[#e5edf5] flex items-center gap-2">
                    <input id="acp-media-picker-search" type="search" placeholder="Medien nach Name suchen …" class="obb-input flex-1">
                    <a href="{{ route('acp.media.index') }}" target="_blank" rel="noopener" class="obb-btn shrink-0">Medienbibliothek ↗</a>
                </div>

                <div id="acp-media-picker-grid" class="p-5 overflow-y-auto grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 min-h-[200px]">
                    <div class="col-span-full text-center text-[13px] text-[#64748d] py-8">Lade Medien …</div>
                </div>
            </div>
        </div>

        <script>
        (function () {
            var modal = document.getElementById('acp-media-picker-modal');
            var grid = document.getElementById('acp-media-picker-grid');
            var searchInput = document.getElementById('acp-media-picker-search');
            var closeBtn = document.getElementById('acp-media-picker-close');
            var endpoint = @json(route('acp.media.json'));
            var activeInputId = null;
            var lastTrigger = null;
            var searchTimer = null;

            function syncPreview(inputId, val) {
                var img = document.querySelector('[data-acp-media-preview-img="' + inputId + '"]');
                var empty = document.querySelector('[data-acp-media-preview-empty="' + inputId + '"]');
                var clearBtn = document.querySelector('[data-acp-media-clear="' + inputId + '"]');
                var clean = (val || '').trim();
                if (clearBtn) clearBtn.classList.toggle('hidden', clean === '');
                if (!img || !empty) return;
                if (clean === '') {
                    img.src = '';
                    img.classList.add('hidden');
                    empty.classList.remove('hidden');
                    return;
                }
                var url = clean.startsWith('/') ? clean : ('/' + clean.replace(/^\/+/, ''));
                img.src = url;
                img.classList.remove('hidden');
                empty.classList.add('hidden');
            }

            function closeModal() {
                if (!modal) return;
                modal.classList.add('hidden');
                activeInputId = null;
                if (lastTrigger) lastTrigger.focus();
                lastTrigger = null;
            }

            function loadMedia(q) {
                if (!grid) return;
                grid.innerHTML = '<div class="col-span-full text-center text-[13px] text-[#64748d] py-8">Lade Medien …</div>';
                var url = endpoint + '?type=image' + (q ? '&q=' + encodeURIComponent(q) : '');
                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
                    .then(function (data) {
                        var items = Array.isArray(data.items) ? data.items : [];
                        if (items.length === 0) {
                            grid.innerHTML = '<div class="col-span-full text-center text-[13px] text-[#64748d] py-8">Keine passenden Bilder in der Medienbibliothek gefunden.</div>';
                            return;
                        }
                        grid.innerHTML = '';
                        items.forEach(function (item) {
                            var btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'group rounded-[6px] border border-[#e5edf5] bg-white hover:border-[#00a6f4] p-2 text-left transition-colors cursor-pointer flex flex-col gap-1.5';
                            btn.innerHTML = '<div class="aspect-square rounded bg-[#f8fafd] flex items-center justify-center overflow-hidden">'
                                + '<img src="' + String(item.url || '').replace(/"/g, '&quot;') + '" alt="" class="max-w-full max-h-full object-contain">'
                                + '</div>'
                                + '<div class="text-[11.5px] font-medium text-[#061b31] truncate">' + String(item.display_name || item.original_name || 'Bild').replace(/</g, '&lt;') + '</div>';
                            btn.addEventListener('click', function () {
                                if (!activeInputId) return;
                                var inp = document.getElementById(activeInputId);
                                if (inp) {
                                    inp.value = item.url || '';
                                    inp.dispatchEvent(new Event('input', { bubbles: true }));
                                    syncPreview(activeInputId, inp.value);
                                }
                                closeModal();
                            });
                            grid.appendChild(btn);
                        });
                    })
                    .catch(function () {
                        grid.innerHTML = '<div class="col-span-full text-center text-[13px] text-[#be123c] py-8">Medienbibliothek konnte nicht geladen werden.</div>';
                    });
            }

            document.addEventListener('click', function (e) {
                var openBtn = e.target.closest('[data-acp-media-open]');
                if (openBtn && modal) {
                    activeInputId = openBtn.getAttribute('data-acp-media-open');
                    lastTrigger = openBtn;
                    if (searchInput) searchInput.value = '';
                    modal.classList.remove('hidden');
                    loadMedia('');
                    if (searchInput) searchInput.focus();
                    return;
                }
                var clearBtn = e.target.closest('[data-acp-media-clear]');
                if (clearBtn) {
                    var id = clearBtn.getAttribute('data-acp-media-clear');
                    var inp = document.getElementById(id);
                    if (inp) {
                        inp.value = '';
                        syncPreview(id, '');
                    }
                }
            });

            document.addEventListener('input', function (e) {
                var inp = e.target.closest('[data-acp-media-input]');
                if (inp) syncPreview(inp.getAttribute('data-acp-media-input'), inp.value);
            });

            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(function () { loadMedia(searchInput.value.trim()); }, 250);
                });
            }
            if (closeBtn) closeBtn.addEventListener('click', closeModal);
            if (modal) {
                modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
                });
            }
        })();
        </script>
    @endif
@endonce
