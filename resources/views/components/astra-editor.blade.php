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
    {{-- Draft Restore Banner (hidden until a real non-empty local draft is found) --}}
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

    {{-- Flat, Modern Unified Formatting Toolbar (32x32 desktop, 44x44 mobile touch targets, 16px outline SVG icons) --}}
    <div class="px-2 py-1.5 bg-[#f8fafd] border-b border-[#e5edf5] rounded-t-[5px] flex flex-wrap items-center gap-0.5" role="toolbar" aria-label="Textformatierung">
        {{-- Group 1: Textformatierung --}}
        <div class="inline-flex items-center gap-0.5" role="group" aria-label="Textformatierung">
            <button type="button" data-editor-action="bold" class="astra-tb-btn" title="Fett (Strg+B)" aria-label="Fett">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 4h8a4 4 0 0 1 4 4 4 4 0 0 1-4 4H6z"/><path d="M6 12h9a4 4 0 0 1 4 4 4 4 0 0 1-4 4H6z"/></svg>
            </button>
            <button type="button" data-editor-action="italic" class="astra-tb-btn" title="Kursiv (Strg+I)" aria-label="Kursiv">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="4" x2="10" y2="4"/><line x1="14" y1="20" x2="5" y2="20"/><line x1="15" y1="4" x2="9" y2="20"/></svg>
            </button>
            <button type="button" data-editor-action="underline" class="astra-tb-btn" title="Unterstrichen (Strg+U)" aria-label="Unterstrichen">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 4v6a6 6 0 0 0 12 0V4"/><line x1="4" y1="20" x2="20" y2="20"/></svg>
            </button>
            <button type="button" data-editor-action="strike" class="astra-tb-btn" title="Durchgestrichen" aria-label="Durchgestrichen">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 4H9a3 3 0 0 0-2.83 4"/><path d="M14 12a4 4 0 0 1 0 8H6"/><line x1="4" y1="12" x2="20" y2="12"/></svg>
            </button>
        </div>

        @if ($toolset !== 'compact')
            <span class="astra-tb-sep" aria-hidden="true"></span>

            {{-- Group 2: Absatzformatierung --}}
            <div class="inline-flex items-center gap-0.5" role="group" aria-label="Absatzformatierung">
                <button type="button" data-editor-action="center" class="astra-tb-btn" title="Zentrieren" aria-label="Text zentrieren">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="21" y1="6" x2="3" y2="6"/><line x1="17" y1="12" x2="7" y2="12"/><line x1="19" y1="18" x2="5" y2="18"/></svg>
                </button>
                <button type="button" data-editor-action="bulletList" class="astra-tb-btn" title="Aufzählung" aria-label="Aufzählung">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                </button>
                <button type="button" data-editor-action="orderedList" class="astra-tb-btn" title="Nummerierte Liste" aria-label="Nummerierte Liste">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="10" y1="6" x2="21" y2="6"/><line x1="10" y1="12" x2="21" y2="12"/><line x1="10" y1="18" x2="21" y2="18"/><path d="M4 6h1v4"/><path d="M4 10h2"/><path d="M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/></svg>
                </button>
            </div>
        @endif

        <span class="astra-tb-sep" aria-hidden="true"></span>

        {{-- Group 3: Inhalte --}}
        <div class="inline-flex flex-wrap items-center gap-0.5" role="group" aria-label="Inhalte einfügen">
            <button type="button" data-editor-action="link" class="astra-tb-btn" title="Link einfügen" aria-label="Link einfügen">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
            </button>
            @if ($toolset !== 'compact')
                <button type="button" data-editor-action="image" class="astra-tb-btn" title="Bild einfügen" aria-label="Bild einfügen">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                </button>
                <button type="button" data-editor-action="quote" class="astra-tb-btn" title="Zitat einfügen" aria-label="Zitat einfügen">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V21z"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3z"/></svg>
                </button>
                <button type="button" data-editor-action="code" class="astra-tb-btn" title="Codeblock einfügen" aria-label="Codeblock einfügen">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                </button>
                <button type="button" data-editor-action="spoiler" class="astra-tb-btn" title="Spoiler einfügen" aria-label="Spoiler einfügen">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                </button>
            @endif

            @if (isset($obbSmilies) && $obbSmilies->isNotEmpty())
                <div class="relative inline-block">
                    <button
                        type="button"
                        data-smiley-toggle="{{ $smileyPanelId }}"
                        aria-expanded="false"
                        aria-controls="{{ $smileyPanelId }}"
                        class="astra-tb-btn"
                        title="Smilies einfügen"
                        aria-label="Smilies einfügen"
                    >
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>
                    </button>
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
                                    data-smiley-code="{{ $sm->code }}"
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
        </div>

        {{-- Group 4: Editorsteuerung (rechtsbündig) --}}
        <div class="ml-auto inline-flex items-center gap-1" role="group" aria-label="Editorsteuerung">
            @auth
                <div class="inline-flex rounded-[5px] border border-[#dce4ef] bg-white p-0.5 text-[11.5px]" role="group" aria-label="Editor-Modus">
                    <button type="button" data-editor-mode="bbcode" aria-pressed="true" class="min-h-[34px] md:min-h-[24px] px-2.5 md:px-2 py-0.5 rounded-[4px] font-medium bg-[#f0f9ff] text-[#0069a8] cursor-pointer focus-visible:outline-2 focus-visible:outline-[#0069a8]">BBCode</button>
                    <button type="button" data-editor-mode="visual" aria-pressed="false" class="min-h-[34px] md:min-h-[24px] px-2.5 md:px-2 py-0.5 rounded-[4px] font-medium text-[#51627A] hover:text-[#061b31] cursor-pointer focus-visible:outline-2 focus-visible:outline-[#0069a8]">Visuell</button>
                </div>
            @endauth
            @if ($showPreview)
                @auth
                    <button
                        type="button"
                        id="{{ $id }}-preview-btn"
                        data-astra-preview-btn="{{ $id }}"
                        class="astra-tb-btn"
                        title="Vorschau ein- oder ausblenden"
                        aria-label="Beitragsvorschau ein- oder ausblenden"
                    >
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                @endauth
            @endif
            <button
                type="button"
                data-editor-fullscreen
                aria-pressed="false"
                class="astra-tb-btn"
                title="Vollbild umschalten"
                aria-label="Vollbild umschalten"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
            </button>
        </div>
    </div>

    {{-- Status / Error / Conversion Notice Banner --}}
    <div data-editor-mode-warning class="hidden px-3.5 py-2 bg-[#fff2d8] border-b border-[#f9b900]/45 text-[12px] text-[#805100]" role="status"></div>

    {{-- Visual WYSIWYG Surface (Tiptap / ProseMirror — single shared toolbar above!) --}}
    <div data-editor-visual-wrap class="hidden">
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

    {{-- Subtle Upload Hint / Status Footer (omitted completely when neither attachments nor drafts apply) --}}
    @if ($attachInputId || $resolvedDraftKey)
        <div class="px-3.5 py-1.5 bg-[#fcfdff] border-t border-dashed border-[#e5edf5] rounded-b-[5px] flex flex-wrap items-center justify-between gap-2 text-[11.5px] text-[#64748d]">
            <span data-draft-status class="inline-flex items-center gap-1.5">
                @if ($attachInputId)
                    <svg class="w-3.5 h-3.5 shrink-0 text-[#7d8ba4]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                    <span>Bilder per Drag &amp; Drop oder Strg+V anhängen</span>
                @endif
            </span>
            <span class="ov1-num" data-char-count></span>
        </div>
    @endif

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
            window.obbPreview = async function (textareaId, overrideBody) {
                var ta = document.getElementById(textareaId);
                var box = document.getElementById(textareaId + '-preview-box') || document.getElementById('preview-box-' + textareaId);
                var content = document.getElementById(textareaId + '-preview-content') || document.getElementById('preview-content-' + textareaId);
                if (!ta || !box || !content) return;
                var bodyText = typeof overrideBody === 'string' ? overrideBody : ta.value;
                box.classList.remove('hidden');
                if (bodyText.trim() === '') {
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
                        body: JSON.stringify({ body: bodyText, parse_bbcode: true, parse_smilies: true }),
                    });
                    if (!resp.ok) throw new Error('HTTP ' + resp.status);
                    var data = await resp.json();
                    content.innerHTML = data.html || '';
                } catch (e) {
                    content.innerHTML = '<span class="text-[#b42331]">Vorschau konnte nicht geladen werden.</span>';
                }
            };
        }

        function initAllAstraEditors() {
            document.querySelectorAll('[data-astra-editor]').forEach(function (shell) {
                if (shell.dataset.astraBound === '1') return;
                shell.dataset.astraBound = '1';

                var taId = shell.getAttribute('data-textarea-id');
                var ta = document.getElementById(taId);
                if (!ta) return;

                var draftKey = shell.getAttribute('data-draft-key');
                var draftBanner = shell.querySelector('#astra-draft-banner-' + taId);
                var draftStatus = shell.querySelector('[data-draft-status]');
                var charCount = shell.querySelector('[data-char-count]');
                var modeBtns = shell.querySelectorAll('[data-editor-mode]');
                var visualWrap = shell.querySelector('[data-editor-visual-wrap]');
                var bbcodeWrap = shell.querySelector('[data-editor-bbcode-wrap]');
                var warnBanner = shell.querySelector('[data-editor-mode-warning]');
                var form = ta.closest('form');

                var currentMode = 'bbcode';
                var isConverting = false;
                var tiptapApi = null;
                var dirty = false;
                var saveTimer = null;

                function getVisibleTextLength() {
                    if (currentMode === 'visual' && tiptapApi && tiptapApi.editor) {
                        return tiptapApi.editor.getText().trim().length;
                    }
                    return ta.value.length;
                }

                function updateCharCount() {
                    if (!charCount) return;
                    var len = getVisibleTextLength();
                    charCount.textContent = len > 0 ? len + ' Zeichen' : '';
                }
                updateCharCount();

                function showNotice(msg, isError) {
                    if (!warnBanner) return;
                    if (!msg) {
                        warnBanner.classList.add('hidden');
                        warnBanner.textContent = '';
                        return;
                    }
                    warnBanner.textContent = msg;
                    warnBanner.classList.remove('hidden');
                    warnBanner.classList.toggle('bg-[#fee8eb]', !!isError);
                    warnBanner.classList.toggle('border-[#f9c2cb]', !!isError);
                    warnBanner.classList.toggle('text-[#9f1239]', !!isError);
                    warnBanner.classList.toggle('bg-[#fff2d8]', !isError);
                    warnBanner.classList.toggle('border-[#f9b900]/45', !isError);
                    warnBanner.classList.toggle('text-[#805100]', !isError);
                }

                function persistDraft(text) {
                    if (!draftKey) return;
                    try {
                        if (!text || text.trim() === '') {
                            localStorage.removeItem(draftKey);
                        } else {
                            localStorage.setItem(draftKey, text);
                            if (draftStatus && !isConverting) {
                                draftStatus.textContent = (currentMode === 'visual' ? 'Visueller Modus' : 'BBCode-Modus') + ' · Entwurf gespeichert';
                            }
                        }
                    } catch (e) {}
                }

                function scheduleDraftSave(text) {
                    dirty = Boolean(text && text.trim() !== '');
                    updateCharCount();
                    if (!draftKey) return;
                    clearTimeout(saveTimer);
                    saveTimer = setTimeout(function () { persistDraft(text); }, 500);
                }

                // Draft restore prompt (never silently overwrites existing value)
                if (draftKey && draftBanner) {
                    try {
                        var savedDraft = localStorage.getItem(draftKey);
                        if (savedDraft && savedDraft.trim() !== '' && savedDraft !== ta.value) {
                            draftBanner.classList.remove('hidden');
                            draftBanner.querySelector('[data-draft-restore]')?.addEventListener('click', function () {
                                ta.value = savedDraft;
                                if (currentMode === 'visual') {
                                    setModeUi('bbcode');
                                }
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

                ta.addEventListener('input', function () {
                    scheduleDraftSave(ta.value);
                });

                // Keyboard shortcuts in BBCode mode
                ta.addEventListener('keydown', function (e) {
                    if ((e.ctrlKey || e.metaKey) && !e.altKey) {
                        var k = e.key.toLowerCase();
                        if (k === 'b' || k === 'i' || k === 'u') {
                            e.preventDefault();
                            window.obbWrapTag(taId, k);
                        }
                    }
                });

                function insertBbList(ordered) {
                    var start = ta.selectionStart;
                    var end = ta.selectionEnd;
                    var selected = ta.value.substring(start, end).trim();
                    var openTag = ordered ? '[list=1]' : '[list]';
                    var body;
                    if (selected !== '') {
                        body = selected.split(/\r?\n/).map(function (line) {
                            return '[*]' + line.replace(/^\[\*\]\s*/, '').trim();
                        }).join('\n');
                    } else {
                        body = '[*]Punkt 1\n[*]Punkt 2';
                    }
                    var insert = openTag + '\n' + body + '\n[/list]';
                    ta.value = ta.value.substring(0, start) + insert + ta.value.substring(end);
                    ta.dispatchEvent(new Event('input', { bubbles: true }));
                    ta.focus();
                    ta.selectionStart = start + openTag.length + 1;
                    ta.selectionEnd = start + insert.length - 8;
                }

                // Single unified toolbar action dispatcher (BBCode OR Visual Tiptap)
                shell.querySelectorAll('[data-editor-action]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var action = btn.getAttribute('data-editor-action');
                        if (currentMode === 'visual' && tiptapApi && tiptapApi.editor) {
                            var c = tiptapApi.editor.chain().focus();
                            if (action === 'bold') c.toggleBold().run();
                            else if (action === 'italic') c.toggleItalic().run();
                            else if (action === 'underline') c.toggleUnderline().run();
                            else if (action === 'strike') c.toggleStrike().run();
                            else if (action === 'center') c.setTextAlign('center').run();
                            else if (action === 'bulletList') c.toggleBulletList().run();
                            else if (action === 'orderedList') c.toggleOrderedList().run();
                            else if (action === 'quote') c.toggleBlockquote().run();
                            else if (action === 'code') c.toggleCodeBlock().run();
                            else if (action === 'spoiler') c.toggleSpoiler().run();
                            else if (action === 'link') {
                                var prevHref = tiptapApi.editor.getAttributes('link').href || '';
                                var href = window.prompt('Link-URL eingeben (leer lassen zum Entfernen):', prevHref);
                                if (href === null) return;
                                if (href.trim() === '') c.extendMarkRange('link').unsetLink().run();
                                else c.extendMarkRange('link').setLink({ href: href.trim() }).run();
                            } else if (action === 'image') {
                                var imgUrl = window.prompt('Bild-URL eingeben:');
                                if (imgUrl && imgUrl.trim() !== '') c.setImage({ src: imgUrl.trim() }).run();
                            }
                            return;
                        }
                        // BBCode mode
                        if (action === 'bold') window.obbWrapTag(taId, 'b');
                        else if (action === 'italic') window.obbWrapTag(taId, 'i');
                        else if (action === 'underline') window.obbWrapTag(taId, 'u');
                        else if (action === 'strike') window.obbWrapTag(taId, 's');
                        else if (action === 'link') window.obbWrapTag(taId, 'url');
                        else if (action === 'center') window.obbWrapTag(taId, 'center');
                        else if (action === 'bulletList') insertBbList(false);
                        else if (action === 'orderedList') insertBbList(true);
                        else if (action === 'image') window.obbWrapTag(taId, 'img');
                        else if (action === 'quote') window.obbWrapTag(taId, 'quote');
                        else if (action === 'code') window.obbWrapTag(taId, 'code');
                        else if (action === 'spoiler') window.obbWrapTag(taId, 'spoiler');
                    });
                });

                // Smiley picker (works in BOTH BBCode and Visual modes)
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
                    panel?.querySelectorAll('[data-smiley-code]').forEach(function (smBtn) {
                        smBtn.addEventListener('click', function () {
                            var code = smBtn.getAttribute('data-smiley-code') || '';
                            if (currentMode === 'visual' && tiptapApi && tiptapApi.editor) {
                                tiptapApi.editor.chain().focus().insertContent(' ' + code + ' ').run();
                            } else {
                                window.obbInsertText(taId, ' ' + code + ' ');
                            }
                            panel.classList.add('hidden');
                            smileyToggle.setAttribute('aria-expanded', 'false');
                        });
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

                // Drag & drop / clipboard images into attachment input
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

                // Fullscreen toggle
                var fsBtn = shell.querySelector('[data-editor-fullscreen]');
                if (fsBtn) {
                    fsBtn.addEventListener('click', function () {
                        var active = shell.classList.toggle('fixed');
                        shell.classList.toggle('inset-4', active);
                        shell.classList.toggle('z-50', active);
                        shell.classList.toggle('shadow-2xl', active);
                        fsBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
                        ta.style.minHeight = active ? '65vh' : '140px';
                    });
                }

                async function convertMode(from, to, content) {
                    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                    var resp = await fetch('{{ route('editor.convert-mode') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({ from: from, to: to, content: content }),
                    });
                    if (!resp.ok) {
                        throw new Error('HTTP ' + resp.status);
                    }
                    var payload = await resp.json();
                    if (!payload || typeof payload.content !== 'string') {
                        throw new Error('Ungültige Serverantwort');
                    }
                    return payload;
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
                    if (mode !== 'visual') {
                        shell.querySelectorAll('[data-editor-action]').forEach(function (b) {
                            b.classList.remove('is-active');
                            b.setAttribute('aria-pressed', 'false');
                        });
                    } else if (typeof syncActiveFormatting === 'function') {
                        syncActiveFormatting();
                    }
                    updateCharCount();
                }

                function syncActiveFormatting() {
                    if (currentMode !== 'visual' || !tiptapApi || !tiptapApi.editor) return;
                    var ed = tiptapApi.editor;
                    shell.querySelectorAll('[data-editor-action]').forEach(function (b) {
                        var act = b.getAttribute('data-editor-action');
                        var active = false;
                        if (act === 'bold') active = ed.isActive('bold');
                        else if (act === 'italic') active = ed.isActive('italic');
                        else if (act === 'underline') active = ed.isActive('underline');
                        else if (act === 'strike') active = ed.isActive('strike');
                        else if (act === 'center') active = ed.isActive({ textAlign: 'center' });
                        else if (act === 'bulletList') active = ed.isActive('bulletList');
                        else if (act === 'orderedList') active = ed.isActive('orderedList');
                        else if (act === 'link') active = ed.isActive('link');
                        else if (act === 'quote') active = ed.isActive('blockquote');
                        else if (act === 'code') active = ed.isActive('codeBlock');
                        else if (act === 'spoiler') active = ed.isActive('spoiler');
                        b.classList.toggle('is-active', active);
                        b.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });
                }

                function setBusy(busy) {
                    isConverting = busy;
                    modeBtns.forEach(function (b) { b.disabled = busy; });
                    if (draftStatus && busy) {
                        draftStatus.textContent = 'Modus wird gewechselt …';
                    }
                }

                // Preview works cleanly in BOTH modes (converts current visual HTML on demand)
                var prevBtn = shell.querySelector('[data-astra-preview-btn]');
                if (prevBtn) {
                    prevBtn.addEventListener('click', async function () {
                        if (currentMode === 'visual' && tiptapApi) {
                            try {
                                var htmlNow = tiptapApi.getHtml();
                                var converted = htmlNow.replace(/<[^>]+>/g, '').trim() === ''
                                    ? { content: '' }
                                    : await convertMode('html', 'bbcode', htmlNow);
                                ta.value = converted.content;
                                window.obbPreview(taId, converted.content);
                            } catch (e) {
                                showNotice('Vorschau konnte im visuellen Modus nicht geladen werden.', true);
                            }
                        } else {
                            window.obbPreview(taId);
                        }
                    });
                }
                var prevClose = shell.querySelector('[data-astra-preview-close]');
                if (prevClose) {
                    prevClose.addEventListener('click', function () {
                        window.obbClosePreview(prevClose.getAttribute('data-astra-preview-close'));
                    });
                }

                // Bulletproof State Machine: BBCode <-> Visual Tiptap Editor
                modeBtns.forEach(function (btn) {
                    btn.addEventListener('click', async function () {
                        var targetMode = btn.getAttribute('data-editor-mode');
                        if (isConverting || targetMode === currentMode) return;

                        setBusy(true);
                        showNotice('', false);

                        try {
                            if (targetMode === 'visual') {
                                var rawBb = ta.value || '';
                                var htmlContent = '';
                                var warnings = [];
                                if (rawBb.trim() !== '') {
                                    var res = await convertMode('bbcode', 'html', rawBb);
                                    htmlContent = res.content;
                                    warnings = Array.isArray(res.warnings) ? res.warnings : [];
                                }

                                if (!tiptapApi) {
                                    if (typeof window.initAstraCmsEditor !== 'function') {
                                        throw new Error('Visueller Editor nicht geladen');
                                    }
                                    tiptapApi = window.initAstraCmsEditor({
                                        mountSelector: '#' + taId + '-visual-mount',
                                        inputSelector: '#' + taId + '-visual-html',
                                        formatSelector: '#' + taId + '-visual-format',
                                        shellSelector: '#' + shell.id,
                                        initialHtml: htmlContent || '<p></p>',
                                        onChange: function () {
                                            updateCharCount();
                                            dirty = getVisibleTextLength() > 0;
                                        },
                                    });
                                    if (!tiptapApi) {
                                        throw new Error('Visueller Editor konnte nicht initialisiert werden');
                                    }
                                    if (tiptapApi.editor && typeof tiptapApi.editor.on === 'function') {
                                        tiptapApi.editor.on('selectionUpdate', syncActiveFormatting);
                                        tiptapApi.editor.on('transaction', syncActiveFormatting);
                                    }
                                } else {
                                    tiptapApi.setHtml(htmlContent || '<p></p>');
                                }

                                setModeUi('visual');
                                if (warnings.length) {
                                    showNotice(warnings.join(' '), false);
                                }
                            } else {
                                var htmlVal = tiptapApi ? tiptapApi.getHtml() : (document.getElementById(taId + '-visual-html')?.value || '');
                                var plainCheck = tiptapApi && tiptapApi.editor ? tiptapApi.editor.getText().trim() : htmlVal.replace(/<[^>]+>/g, '').trim();
                                var bbContent = '';
                                if (plainCheck !== '' || /<(img|hr|div|blockquote)/i.test(htmlVal)) {
                                    var resBack = await convertMode('html', 'bbcode', htmlVal);
                                    bbContent = resBack.content;
                                }
                                ta.value = bbContent;
                                if (bbContent.trim() !== '') {
                                    persistDraft(bbContent);
                                } else if (draftKey) {
                                    try { localStorage.removeItem(draftKey); } catch (e) {}
                                }
                                setModeUi('bbcode');
                            }
                        } catch (e) {
                            // Keep ACTUAL currentMode and visible content completely intact!
                            var modeLabel = currentMode === 'visual' ? 'visuellen Modus' : 'BBCode-Modus';
                            showNotice('Moduswechsel fehlgeschlagen — dein Text bleibt unverändert im ' + modeLabel + '.', true);
                            if (draftStatus) {
                                draftStatus.textContent = currentMode === 'visual' ? 'Visueller Modus aktiv' : 'BBCode-Modus · Strg+B / I / U';
                            }
                        } finally {
                            setBusy(false);
                        }
                    });
                });

                // Submit handler: block while converting, sync Visual -> BBCode before submit, clear draft on submit
                if (form) {
                    form.addEventListener('submit', async function (e) {
                        if (isConverting) {
                            e.preventDefault();
                            showNotice('Bitte warte kurz, bis der Moduswechsel abgeschlossen ist.', false);
                            return;
                        }
                        if (currentMode === 'visual' && tiptapApi && form.dataset.astraVisualSynced !== '1') {
                            e.preventDefault();
                            setBusy(true);
                            try {
                                var htmlVal = tiptapApi.getHtml();
                                var plainCheck = tiptapApi.editor ? tiptapApi.editor.getText().trim() : '';
                                if (plainCheck === '' && !/<(img|hr|div|blockquote)/i.test(htmlVal)) {
                                    ta.value = '';
                                } else {
                                    var resSync = await convertMode('html', 'bbcode', htmlVal);
                                    ta.value = resSync.content;
                                }
                                dirty = false;
                                if (draftKey) {
                                    try { localStorage.removeItem(draftKey); } catch (ex) {}
                                }
                                form.dataset.astraVisualSynced = '1';
                                form.submit();
                            } catch (err) {
                                showNotice('Konvertierung vor dem Absenden fehlgeschlagen — dein Text bleibt im visuellen Modus erhalten.', true);
                                setBusy(false);
                            }
                            return;
                        }
                        dirty = false;
                        if (draftKey) {
                            try { localStorage.removeItem(draftKey); } catch (ex) {}
                        }
                    });
                }

                window.addEventListener('beforeunload', function (e) {
                    if (dirty) {
                        e.preventDefault();
                        e.returnValue = '';
                    }
                });
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAllAstraEditors);
        } else {
            initAllAstraEditors();
        }
    })();
</script>
@endonce
