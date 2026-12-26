@props([
    'id' => 'reply-body',
    'name' => 'body',
    'value' => '',
    'placeholder' => 'Schreibe deinen Beitrag …',
    'rows' => 7,
    'required' => true,
    'toolset' => 'forum', // full | forum | compact
    'showPreview' => true,
    'draftKey' => null,
    'attachInputId' => null,
])

@php
    $editorShellId = 'astra-editor-shell-'.$id;
    $draftBannerId = 'astra-draft-banner-'.$id;
    $smileyPanelId = 'astra-smiley-panel-'.$id;
    $resolvedDraftKey = $draftKey
        ? 'astrabb_draft_u'.(auth()->id() ?? 0).'_'.$draftKey
        : null;
@endphp

<div
    id="{{ $editorShellId }}"
    class="astra-editor-shell rounded-[6px] border border-[#dce4ef] bg-white overflow-visible transition-colors focus-within:border-[#00a6f4]"
    data-astra-editor
    data-textarea-id="{{ $id }}"
    @if ($resolvedDraftKey) data-draft-key="{{ $resolvedDraftKey }}" @endif
    @if ($attachInputId) data-attach-input-id="{{ $attachInputId }}" @endif
>
    {{-- Draft Restore Banner (hidden until a local draft is found) --}}
    @if ($resolvedDraftKey)
        <div
            id="{{ $draftBannerId }}"
            class="hidden px-3.5 py-2 bg-[#f0f9ff] border-b border-[#bae6fd] flex flex-wrap items-center justify-between gap-2 text-[12.5px] text-[#0069a8]"
            role="status"
        >
            <span>Ein automatisch gespeicherter Entwurf wurde gefunden.</span>
            <div class="flex items-center gap-2">
                <button type="button" data-draft-restore class="px-2.5 py-1 rounded-[4px] bg-[#0069a8] text-white text-[12px] font-medium cursor-pointer">Wiederherstellen</button>
                <button type="button" data-draft-discard class="px-2.5 py-1 rounded-[4px] bg-white border border-[#bae6fd] text-[#0069a8] text-[12px] font-medium cursor-pointer">Verwerfen</button>
            </div>
        </div>
    @endif

    {{-- Unified Accessible Formatting Toolbar --}}
    <div class="px-2.5 py-2 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center gap-1" role="toolbar" aria-label="Textformatierung">
        <button type="button" onclick="obbWrapTag('{{ $id }}', 'b')" class="obb-btn !min-h-[30px] !px-2 !text-[12px]" title="Fett (Strg+B)" aria-label="Fett"><strong>B</strong></button>
        <button type="button" onclick="obbWrapTag('{{ $id }}', 'i')" class="obb-btn !min-h-[30px] !px-2 !text-[12px] italic" title="Kursiv (Strg+I)" aria-label="Kursiv">I</button>
        <button type="button" onclick="obbWrapTag('{{ $id }}', 'u')" class="obb-btn !min-h-[30px] !px-2 !text-[12px] underline" title="Unterstrichen (Strg+U)" aria-label="Unterstrichen">U</button>
        <button type="button" onclick="obbWrapTag('{{ $id }}', 's')" class="obb-btn !min-h-[30px] !px-2 !text-[12px] line-through" title="Durchgestrichen" aria-label="Durchgestrichen">S</button>

        <span class="w-px h-4 bg-[#dce4ef] mx-0.5" aria-hidden="true"></span>

        <button type="button" onclick="obbWrapTag('{{ $id }}', 'url')" class="obb-btn !min-h-[30px] !px-2 !text-[12px]" title="Link einfügen" aria-label="Link">Link</button>
        @if ($toolset !== 'compact')
            <button type="button" onclick="obbWrapTag('{{ $id }}', 'center')" class="obb-btn !min-h-[30px] !px-2 !text-[12px]" title="Text zentrieren" aria-label="Zentrieren">Zentrieren</button>
            <button type="button" onclick="obbWrapTag('{{ $id }}', 'img')" class="obb-btn !min-h-[30px] !px-2 !text-[12px]" title="Bild-URL per BBCode einfügen" aria-label="Bild einfügen">Bild einfügen</button>
            <button type="button" onclick="obbWrapTag('{{ $id }}', 'quote')" class="obb-btn !min-h-[30px] !px-2 !text-[12px]" title="Zitat einfügen" aria-label="Zitat">Zitat</button>
            <button type="button" onclick="obbWrapTag('{{ $id }}', 'code')" class="obb-btn !min-h-[30px] !px-2 !text-[12px]" title="Codeblock einfügen" aria-label="Code">Code</button>
            <button type="button" onclick="obbWrapTag('{{ $id }}', 'spoiler')" class="obb-btn !min-h-[30px] !px-2 !text-[12px]" title="Spoiler einfügen" aria-label="Spoiler">Spoiler</button>
        @endif

        @if (isset($obbSmilies) && $obbSmilies->isNotEmpty())
            <div class="relative inline-block">
                <button
                    type="button"
                    data-smiley-toggle="{{ $smileyPanelId }}"
                    aria-expanded="false"
                    aria-controls="{{ $smileyPanelId }}"
                    class="obb-btn !min-h-[30px] !px-2 !text-[12px]"
                    title="Smiley-Auswahl"
                >☺ Smilies</button>
                <div
                    id="{{ $smileyPanelId }}"
                    class="hidden absolute left-0 top-full mt-1 z-30 w-64 max-w-[calc(100vw-32px)] rounded-[6px] bg-white border border-[#dce4ef] shadow-lg p-2.5 space-y-2"
                >
                    <input
                        type="search"
                        data-smiley-search
                        placeholder="Smiley suchen …"
                        aria-label="Smiley suchen"
                        class="w-full h-8 px-2.5 rounded-[4px] bg-[#f8fafd] border border-[#dce4ef] text-[12px] text-[#061b31] focus:outline-none focus:border-[#00a6f4]"
                    >
                    <div class="flex flex-wrap gap-1 max-h-40 overflow-y-auto" data-smiley-list>
                        @foreach ($obbSmilies as $sm)
                            <button
                                type="button"
                                data-smiley-item="{{ mb_strtolower($sm->title.' '.$sm->code) }}"
                                onclick="obbInsertText('{{ $id }}', ' {{ $sm->code }} '); document.getElementById('{{ $smileyPanelId }}')?.classList.add('hidden');"
                                class="px-1.5 py-1 rounded-[4px] border border-[#e5edf5] bg-[#f8fafd] hover:bg-[#f0f9ff] hover:border-[#00a6f4] cursor-pointer text-[13px] leading-none"
                                title="{{ $sm->title }} ({{ $sm->code }})"
                                aria-label="Smiley {{ $sm->title }}"
                            >
                                @if ($sm->image_path && file_exists(public_path($sm->image_path)))
                                    <img src="{{ asset($sm->image_path) }}" alt="" aria-hidden="true" class="inline h-4">
                                @else
                                    {{ $sm->fallback_glyph }}
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div class="ml-auto flex items-center gap-1.5">
            @auth
                <div class="inline-flex rounded-[5px] border border-[#dce4ef] bg-white p-0.5 text-[11.5px]" role="group" aria-label="Editor-Modus">
                    <button type="button" data-editor-mode="bbcode" aria-pressed="true" class="px-2 py-0.5 rounded-[4px] font-medium bg-[#f0f9ff] text-[#0069a8] cursor-pointer">BBCode</button>
                    <button type="button" data-editor-mode="visual" aria-pressed="false" class="px-2 py-0.5 rounded-[4px] font-medium text-[#51627A] hover:text-[#061b31] cursor-pointer">Visuell</button>
                </div>
            @endauth
            @if ($showPreview)
                @auth
                    <button
                        type="button"
                        id="{{ $id }}-preview-btn"
                        data-astra-preview-btn="{{ $id }}"
                        class="obb-btn !min-h-[30px] !px-2.5 !text-[12px]"
                    >Vorschau</button>
                @endauth
            @endif
            <button
                type="button"
                data-editor-fullscreen
                aria-pressed="false"
                class="obb-btn !min-h-[30px] !px-2 !text-[12px]"
                title="Vollbild umschalten"
                aria-label="Vollbild umschalten"
            >⛶</button>
        </div>
    </div>

    {{-- Optional Visual Mode Warning Banner (non-representable BBCode constructs) --}}
    <div data-editor-mode-warning class="hidden px-3.5 py-2 bg-[#fff2d8] border-b border-[#f9b900]/45 text-[12px] text-[#805100]" role="status"></div>

    {{-- Visual WYSIWYG Surface (Tiptap / ProseMirror — reuses cms-editor bundle, zero second library) --}}
    <div data-editor-visual-wrap class="hidden">
        <div class="px-2.5 py-1.5 bg-[#fcfdff] border-b border-[#edf2f7] flex flex-wrap items-center gap-1 text-[12px]" data-visual-toolbar>
            <button type="button" data-cmd="bold" class="obb-btn !min-h-[28px] !px-2 font-bold" title="Fett">B</button>
            <button type="button" data-cmd="italic" class="obb-btn !min-h-[28px] !px-2 italic" title="Kursiv">I</button>
            <button type="button" data-cmd="underline" class="obb-btn !min-h-[28px] !px-2 underline" title="Unterstrichen">U</button>
            <button type="button" data-cmd="strike" class="obb-btn !min-h-[28px] !px-2 line-through" title="Durchgestrichen">S</button>
            <button type="button" data-cmd="bulletList" class="obb-btn !min-h-[28px] !px-2" title="Aufzählung">• Liste</button>
            <button type="button" data-cmd="orderedList" class="obb-btn !min-h-[28px] !px-2" title="Nummerierte Liste">1. Liste</button>
            <button type="button" data-cmd="blockquote" class="obb-btn !min-h-[28px] !px-2" title="Zitat">„Zitat“</button>
            <button type="button" data-cmd="codeBlock" class="obb-btn !min-h-[28px] !px-2" title="Codeblock">&lt;/&gt;</button>
            <button type="button" data-cmd="link" class="obb-btn !min-h-[28px] !px-2" title="Link">Link</button>
        </div>
        <div id="{{ $id }}-visual-mount" class="min-h-[150px] px-3.5 py-3 prose prose-sm max-w-none focus:outline-none"></div>
        <input type="hidden" id="{{ $id }}-visual-html" value="">
        <input type="hidden" id="{{ $id }}-visual-format" value="html">
    </div>

    {{-- Textarea (Canonical BBCode submission field) --}}
    <div class="relative" data-editor-bbcode-wrap>
        <textarea
            id="{{ $id }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            @if ($required) required @endif
            placeholder="{{ $placeholder }}"
            {{ $attributes->merge(['class' => 'w-full px-3.5 py-3 bg-white text-[14.5px] leading-relaxed text-[#061b31] placeholder-[#7d8ba4] border-0 focus:outline-none focus:ring-0 resize-y min-h-[140px] block']) }}
        >{{ $value }}</textarea>
    </div>

    {{-- Status Footer (Draft status + Drag&Drop hint) --}}
    <div class="px-3.5 py-1.5 bg-[#fcfdff] border-t border-dashed border-[#e5edf5] flex flex-wrap items-center justify-between gap-2 text-[11.5px] text-[#64748d]">
        <span data-draft-status>
            @if ($attachInputId)
                BBCode aktiv · Bilder per Drag-and-drop oder Strg+V anhängen
            @else
                BBCode aktiv · Strg+B / I / U
            @endif
        </span>
        <span class="ov1-num" data-char-count></span>
    </div>

    @if ($showPreview)
        <div id="{{ $id }}-preview-box" class="hidden border-t border-[#dff2fe] bg-[#fbfcff] p-4" role="region" aria-label="Beitragsvorschau">
            <div class="flex items-center justify-between gap-2 pb-2 mb-2.5 border-b border-dashed border-[#dff2fe]">
                <span class="text-[12px] font-semibold text-[#0069a8]">Beitragsvorschau</span>
                <button
                    type="button"
                    data-astra-preview-close="{{ $id }}"
                    class="px-2 py-0.5 rounded-[4px] border border-[#e5edf5] bg-white hover:bg-[#f0f9ff] text-[12px] font-medium text-[#50617a] hover:text-[#061b31] cursor-pointer transition-colors"
                >Schließen</button>
            </div>
            <div id="{{ $id }}-preview-content" class="obb-post-body text-[15px] leading-[1.68] text-[#061b31] break-words"></div>
        </div>
    @endif
</div>

@once
@vite(['resources/css/cms-editor.css', 'resources/js/cms-editor.js'])
<script>
    (function () {
        if (window.__astraEditorHelpersInit) return;
        window.__astraEditorHelpersInit = true;

        if (typeof window.obbWrapTag !== 'function') {
            window.obbWrapTag = function (textareaId, openTag, closeTag) {
                var ta = document.getElementById(textareaId);
                if (!ta) return;
                var close = closeTag || openTag;
                var start = ta.selectionStart;
                var end = ta.selectionEnd;
                var selected = ta.value.substring(start, end);
                var insert = '[' + openTag + ']' + selected + '[/' + close + ']';
                ta.value = ta.value.substring(0, start) + insert + ta.value.substring(end);
                ta.dispatchEvent(new Event('input', { bubbles: true }));
                ta.focus();
                ta.selectionStart = start + openTag.length + 2;
                ta.selectionEnd = start + openTag.length + 2 + selected.length;
            };
        }

        if (typeof window.obbInsertText !== 'function') {
            window.obbInsertText = function (textareaId, text) {
                var ta = document.getElementById(textareaId);
                if (!ta) return;
                var start = ta.selectionStart;
                var end = ta.selectionEnd;
                ta.value = ta.value.substring(0, start) + text + ta.value.substring(end);
                ta.dispatchEvent(new Event('input', { bubbles: true }));
                ta.focus();
                ta.selectionStart = ta.selectionEnd = start + text.length;
            };
        }

        if (typeof window.obbClosePreview !== 'function') {
            window.obbClosePreview = function (textareaId) {
                var box = document.getElementById(textareaId + '-preview-box') || document.getElementById('preview-box-' + textareaId);
                var trigger = document.getElementById(textareaId + '-preview-btn') || document.getElementById('preview-trigger-' + textareaId);
                if (box) box.classList.add('hidden');
                if (trigger) trigger.focus();
            };
        }

        if (typeof window.obbPreview !== 'function') {
            window.obbPreview = async function (textareaId) {
                var ta = document.getElementById(textareaId);
                var box = document.getElementById(textareaId + '-preview-box') || document.getElementById('preview-box-' + textareaId);
                var content = document.getElementById(textareaId + '-preview-content') || document.getElementById('preview-content-' + textareaId);
                if (!ta || !box || !content) return;
                box.classList.remove('hidden');
                if (ta.value.trim() === '') {
                    content.innerHTML = '<em class="text-[#64748d]">Bitte gib zuerst einen Text ein.</em>';
                    return;
                }
                content.innerHTML = '<span class="text-[#64748d]">Vorschau wird geladen…</span>';
                try {
                    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                    var resp = await fetch('{{ route('bbcode.preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ body: ta.value, parse_bbcode: true, parse_smilies: true }),
                    });
                    if (!resp.ok) throw new Error('HTTP ' + resp.status);
                    var data = await resp.json();
                    content.innerHTML = data.html || '';
                } catch (e) {
                    content.innerHTML = '<span class="text-[#b42331]">Vorschau konnte nicht geladen werden.</span>';
                }
            };
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-astra-editor]').forEach(function (shell) {
                var taId = shell.getAttribute('data-textarea-id');
                var ta = document.getElementById(taId);
                if (!ta) return;

                var draftKey = shell.getAttribute('data-draft-key');
                var draftBanner = shell.querySelector('#astra-draft-banner-' + taId);
                var draftStatus = shell.querySelector('[data-draft-status]');
                var charCount = shell.querySelector('[data-char-count]');
                var form = ta.closest('form');
                var dirty = false;

                function updateCharCount() {
                    if (charCount) {
                        var len = ta.value.length;
                        charCount.textContent = len > 0 ? len + ' Zeichen' : '';
                    }
                }
                updateCharCount();

                // Draft restore prompt (never overwrite existing pre-filled/old value silently)
                if (draftKey && draftBanner) {
                    try {
                        var savedDraft = localStorage.getItem(draftKey);
                        if (savedDraft && savedDraft.trim() !== '' && savedDraft !== ta.value) {
                            draftBanner.classList.remove('hidden');
                            draftBanner.querySelector('[data-draft-restore]')?.addEventListener('click', function () {
                                ta.value = savedDraft;
                                updateCharCount();
                                draftBanner.classList.add('hidden');
                                ta.focus();
                            });
                            draftBanner.querySelector('[data-draft-discard]')?.addEventListener('click', function () {
                                try { localStorage.removeItem(draftKey); } catch (e) {}
                                draftBanner.classList.add('hidden');
                            });
                        }
                    } catch (e) {}
                }

                var saveTimer = null;
                ta.addEventListener('input', function () {
                    dirty = ta.value.trim() !== '';
                    updateCharCount();
                    if (!draftKey) return;
                    clearTimeout(saveTimer);
                    saveTimer = setTimeout(function () {
                        try {
                            if (ta.value.trim() === '') {
                                localStorage.removeItem(draftKey);
                            } else {
                                localStorage.setItem(draftKey, ta.value);
                                if (draftStatus) draftStatus.textContent = 'Entwurf lokal gespeichert';
                            }
                        } catch (e) {}
                    }, 500);
                });

                // Keyboard shortcuts: Ctrl+B, Ctrl+I, Ctrl+U
                ta.addEventListener('keydown', function (e) {
                    if ((e.ctrlKey || e.metaKey) && !e.altKey) {
                        var k = e.key.toLowerCase();
                        if (k === 'b' || k === 'i' || k === 'u') {
                            e.preventDefault();
                            window.obbWrapTag(taId, k);
                        }
                    }
                });

                // Drag & drop / clipboard images into associated attachment input
                var attachInputId = shell.getAttribute('data-attach-input-id');
                if (attachInputId) {
                    var attachInput = document.getElementById(attachInputId);
                    function appendFilesToInput(files) {
                        if (!attachInput || !files.length || typeof DataTransfer === 'undefined') return;
                        var dt = new DataTransfer();
                        Array.from(attachInput.files || []).forEach(function (f) { dt.items.add(f); });
                        files.forEach(function (f) { dt.items.add(f); });
                        attachInput.files = dt.files;
                        attachInput.dispatchEvent(new Event('change', { bubbles: true }));
                        if (draftStatus) draftStatus.textContent = files.length + ' Datei(en) als Anhang übernommen';
                    }
                    ta.addEventListener('paste', function (e) {
                        var files = Array.from(e.clipboardData?.files || []).filter(function (f) { return f.type.startsWith('image/'); });
                        if (files.length) appendFilesToInput(files);
                    });
                    ta.addEventListener('drop', function (e) {
                        var files = Array.from(e.dataTransfer?.files || []);
                        if (files.length) {
                            e.preventDefault();
                            appendFilesToInput(files);
                        }
                    });
                }

                // Clear draft on submit
                if (form) {
                    form.addEventListener('submit', function () {
                        dirty = false;
                        if (draftKey) {
                            try { localStorage.removeItem(draftKey); } catch (e) {}
                        }
                    });
                }

                window.addEventListener('beforeunload', function (e) {
                    if (dirty) {
                        e.preventDefault();
                        e.returnValue = '';
                    }
                });

                // Smiley picker toggle & search
                var smileyToggle = shell.querySelector('[data-smiley-toggle]');
                if (smileyToggle) {
                    var panel = document.getElementById(smileyToggle.getAttribute('data-smiley-toggle'));
                    smileyToggle.addEventListener('click', function (e) {
                        e.stopPropagation();
                        if (!panel) return;
                        var open = panel.classList.contains('hidden');
                        panel.classList.toggle('hidden', !open);
                        smileyToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                        if (open) panel.querySelector('[data-smiley-search]')?.focus();
                    });
                    var searchInput = panel?.querySelector('[data-smiley-search]');
                    searchInput?.addEventListener('input', function () {
                        var q = searchInput.value.trim().toLowerCase();
                        panel.querySelectorAll('[data-smiley-item]').forEach(function (item) {
                            var match = q === '' || (item.getAttribute('data-smiley-item') || '').includes(q);
                            item.style.display = match ? '' : 'none';
                        });
                    });
                    document.addEventListener('click', function (e) {
                        if (panel && !panel.contains(e.target) && e.target !== smileyToggle) {
                            panel.classList.add('hidden');
                            smileyToggle.setAttribute('aria-expanded', 'false');
                        }
                    });
                }

                // Fullscreen toggle
                var fsBtn = shell.querySelector('[data-editor-fullscreen]');
                if (fsBtn) {
                    fsBtn.addEventListener('click', function () {
                        var active = shell.classList.toggle('fixed');
                        shell.classList.toggle('inset-4', active);
                        shell.classList.toggle('z-50', active);
                        shell.classList.toggle('shadow-2xl', active);
                        fsBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
                        if (active) ta.style.minHeight = '65vh';
                        else ta.style.minHeight = '140px';
                    });
                }

                // Preview button & close binding
                var prevBtn = shell.querySelector('[data-astra-preview-btn]');
                if (prevBtn) {
                    prevBtn.addEventListener('click', function () {
                        window.obbPreview(prevBtn.getAttribute('data-astra-preview-btn'));
                    });
                }
                var prevClose = shell.querySelector('[data-astra-preview-close]');
                if (prevClose) {
                    prevClose.addEventListener('click', function () {
                        window.obbClosePreview(prevClose.getAttribute('data-astra-preview-close'));
                    });
                }

                // Dual Mode: BBCode <-> Visual Tiptap Editor (reuses existing cms-editor.js + CmsContentConverter)
                var modeBtns = shell.querySelectorAll('[data-editor-mode]');
                var visualWrap = shell.querySelector('[data-editor-visual-wrap]');
                var bbcodeWrap = shell.querySelector('[data-editor-bbcode-wrap]');
                var warnBanner = shell.querySelector('[data-editor-mode-warning]');
                var currentMode = 'bbcode';
                var tiptapInstance = null;

                async function convertMode(from, to, content) {
                    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                    var resp = await fetch('{{ route('editor.convert-mode') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({ from: from, to: to, content: content }),
                    });
                    if (!resp.ok) throw new Error('HTTP ' + resp.status);
                    return await resp.json();
                }

                function setModeUi(mode) {
                    currentMode = mode;
                    modeBtns.forEach(function (b) {
                        var active = b.getAttribute('data-editor-mode') === mode;
                        b.setAttribute('aria-pressed', active ? 'true' : 'false');
                        b.classList.toggle('bg-[#f0f9ff]', active);
                        b.classList.toggle('text-[#0069a8]', active);
                        b.classList.toggle('text-[#51627A]', !active);
                    });
                    if (visualWrap) visualWrap.classList.toggle('hidden', mode !== 'visual');
                    if (bbcodeWrap) bbcodeWrap.classList.toggle('hidden', mode === 'visual');
                    if (draftStatus) draftStatus.textContent = mode === 'visual' ? 'Visueller Editor aktiv' : 'BBCode aktiv · Strg+B / I / U';
                }

                modeBtns.forEach(function (btn) {
                    btn.addEventListener('click', async function () {
                        var targetMode = btn.getAttribute('data-editor-mode');
                        if (targetMode === currentMode) return;
                        try {
                            if (targetMode === 'visual') {
                                var res = await convertMode('bbcode', 'html', ta.value);
                                if (warnBanner) {
                                    if (res.warnings && res.warnings.length) {
                                        warnBanner.textContent = res.warnings.join(' ');
                                        warnBanner.classList.remove('hidden');
                                    } else {
                                        warnBanner.classList.add('hidden');
                                    }
                                }
                                setModeUi('visual');
                                if (!tiptapInstance && typeof window.initAstraCmsEditor === 'function') {
                                    tiptapInstance = window.initAstraCmsEditor({
                                        mountSelector: '#' + taId + '-visual-mount',
                                        inputSelector: '#' + taId + '-visual-html',
                                        formatSelector: '#' + taId + '-visual-format',
                                        shellSelector: '#' + shell.id,
                                        initialHtml: res.content || '<p></p>',
                                    });
                                } else if (tiptapInstance && tiptapInstance.commands) {
                                    tiptapInstance.commands.setContent(res.content || '<p></p>', false);
                                }
                            } else {
                                var htmlVal = tiptapInstance ? tiptapInstance.getHTML() : (document.getElementById(taId + '-visual-html')?.value || '');
                                var resBack = await convertMode('html', 'bbcode', htmlVal);
                                ta.value = resBack.content || '';
                                updateCharCount();
                                if (warnBanner) warnBanner.classList.add('hidden');
                                setModeUi('bbcode');
                            }
                        } catch (e) {
                            if (warnBanner) {
                                warnBanner.textContent = 'Moduswechsel fehlgeschlagen — bestehender Text bleibt unverändert im BBCode-Modus.';
                                warnBanner.classList.remove('hidden');
                            }
                        }
                    });
                });

                // Before form submit in Visual mode, sync HTML -> BBCode seamlessly
                if (form) {
                    form.addEventListener('submit', async function (e) {
                        if (currentMode === 'visual' && tiptapInstance && form.dataset.astraVisualSynced !== '1') {
                            e.preventDefault();
                            try {
                                var resSync = await convertMode('html', 'bbcode', tiptapInstance.getHTML());
                                ta.value = resSync.content || '';
                                form.dataset.astraVisualSynced = '1';
                                form.submit();
                            } catch (err) {
                                if (warnBanner) {
                                    warnBanner.textContent = 'Konvertierung vor dem Speichern fehlgeschlagen — bitte prüfe deinen Text im BBCode-Modus.';
                                    warnBanner.classList.remove('hidden');
                                }
                            }
                        }
                    });
                }
            });
        });
    })();
</script>
@endonce
