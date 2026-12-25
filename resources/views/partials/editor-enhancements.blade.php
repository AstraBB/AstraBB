@props([
    'textareaId' => 'reply-body',
    'draftKey' => 'obb_draft_default',
    'formSelector' => null,
])

<div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[12px] text-[#64748d]">
    <div class="flex flex-wrap items-center gap-2">
        <button
            type="button"
            id="{{ $textareaId }}-preview-btn"
            class="ov1-btn-secondary ov1-btn-sm"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            <span>Vorschau</span>
        </button>

        <label class="inline-flex items-center gap-1.5 px-2.5 h-[30px] rounded-[4px] bg-[#f8fafd] hover:bg-[#f0f9ff] border border-[#e5edf5] hover:border-[#00a6f4] text-[12.5px] font-medium text-[#50617a] hover:text-[#00a6f4] cursor-pointer transition-colors" title="Bild hochladen oder direkt ins Textfeld ziehen / einfügen (Strg+V)">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
            <span>Bild hochladen</span>
            <input type="file" accept="image/*" id="{{ $textareaId }}-img-input" class="hidden">
        </label>

        <span id="{{ $textareaId }}-upload-status" class="hidden text-[12px] text-[#00a6f4] font-medium">Bild wird hochgeladen…</span>
    </div>

    <div class="flex items-center gap-2">
        <span id="{{ $textareaId }}-draft-status" class="hidden text-[12px] text-[#64748d]"></span>
        <button type="button" id="{{ $textareaId }}-draft-clear" class="hidden text-[12px] text-[#be123c] hover:underline bg-transparent border-0 p-0 cursor-pointer">Entwurf verwerfen</button>
    </div>
</div>

<div id="{{ $textareaId }}-preview-box" class="hidden mt-3 rounded-[6px] border border-[#dff2fe] bg-[#fbfcff] p-4" role="region" aria-label="Beitragsvorschau">
    <div class="flex items-center justify-between gap-2 pb-2 mb-2.5 border-b border-dashed border-[#dff2fe]">
        <span class="ov1-mono text-[11px] font-semibold uppercase tracking-[0.06em] text-[#00a6f4]">Beitragsvorschau</span>
        <button
            type="button"
            id="{{ $textareaId }}-preview-close"
            class="px-2.5 py-0.5 rounded-[4px] border border-[#e5edf5] bg-white hover:bg-[#f0f9ff] text-[12px] font-medium text-[#50617a] hover:text-[#061b31] cursor-pointer transition-colors"
            aria-label="Vorschau schließen"
        >Schließen</button>
    </div>
    <div id="{{ $textareaId }}-preview-content" class="obb-post-body text-[15.5px] leading-[1.68] text-[#061b31] break-words"></div>
</div>

<script>
(function() {
    var ta = document.getElementById(@json($textareaId));
    if (!ta) return;

    var draftKey = @json($draftKey);
    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    var draftStatus = document.getElementById(@json($textareaId.'-draft-status'));
    var draftClear = document.getElementById(@json($textareaId.'-draft-clear'));
    var previewBtn = document.getElementById(@json($textareaId.'-preview-btn'));
    var previewBox = document.getElementById(@json($textareaId.'-preview-box'));
    var previewClose = document.getElementById(@json($textareaId.'-preview-close'));
    var previewContent = document.getElementById(@json($textareaId.'-preview-content'));
    var imgInput = document.getElementById(@json($textareaId.'-img-input'));
    var uploadStatus = document.getElementById(@json($textareaId.'-upload-status'));

    // 1. Auto-save & restore drafts
    try {
        var saved = localStorage.getItem(draftKey);
        if (saved && ta.value.trim() === '') {
            ta.value = saved;
            if (draftStatus) {
                draftStatus.textContent = 'Entwurf wiederhergestellt';
                draftStatus.classList.remove('hidden');
            }
            if (draftClear) draftClear.classList.remove('hidden');
        }
    } catch (e) {}

    var saveTimer = null;
    ta.addEventListener('input', function() {
        clearTimeout(saveTimer);
        saveTimer = setTimeout(function() {
            try {
                if (ta.value.trim() === '') {
                    localStorage.removeItem(draftKey);
                    if (draftStatus) draftStatus.classList.add('hidden');
                    if (draftClear) draftClear.classList.add('hidden');
                } else {
                    localStorage.setItem(draftKey, ta.value);
                    if (draftStatus) {
                        draftStatus.textContent = 'Entwurf gespeichert';
                        draftStatus.classList.remove('hidden');
                    }
                    if (draftClear) draftClear.classList.remove('hidden');
                }
            } catch (e) {}
        }, 650);
    });

    if (draftClear) {
        draftClear.addEventListener('click', function() {
            ta.value = '';
            try { localStorage.removeItem(draftKey); } catch (e) {}
            if (draftStatus) draftStatus.classList.add('hidden');
            draftClear.classList.add('hidden');
            ta.focus();
        });
    }

    var form = ta.closest('form');
    if (form) {
        form.addEventListener('submit', function() {
            try { localStorage.removeItem(draftKey); } catch (e) {}
        });
    }

    // 2. Live BBCode Preview (single unified preview per editor, returns focus to trigger on close)
    function closePreviewBox() {
        if (!previewBox) return;
        previewBox.classList.add('hidden');
        if (previewBtn) {
            previewBtn.setAttribute('aria-expanded', 'false');
            previewBtn.focus();
        }
    }

    if (previewClose) {
        previewClose.addEventListener('click', closePreviewBox);
    }

    if (previewBox) {
        previewBox.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                closePreviewBox();
            }
        });
    }

    if (previewBtn && previewBox && previewContent) {
        previewBtn.setAttribute('aria-controls', previewBox.id);
        previewBtn.setAttribute('aria-expanded', 'false');

        previewBtn.addEventListener('click', function() {
            var body = ta.value;
            previewBox.classList.remove('hidden');
            previewBtn.setAttribute('aria-expanded', 'true');

            if (body.trim() === '') {
                previewContent.innerHTML = '<em class="text-[#64748d]">Bitte gib zuerst einen Text ein.</em>';
                return;
            }
            previewContent.innerHTML = '<span class="text-[#64748d]">Vorschau wird geladen…</span>';

            var formEl = ta.closest('form');
            var bbCheck = formEl ? formEl.querySelector('input[name="parse_bbcode"]') : null;
            var smCheck = formEl ? formEl.querySelector('input[name="parse_smilies"]') : null;

            fetch(@json(route('bbcode.preview')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({
                    body: body,
                    parse_bbcode: bbCheck ? bbCheck.checked : true,
                    parse_smilies: smCheck ? smCheck.checked : true
                })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                previewContent.innerHTML = data.html || '<em class="text-[#64748d]">(leer)</em>';
            })
            .catch(function() {
                previewContent.innerHTML = '<span class="text-[#be123c]">Vorschau konnte nicht geladen werden.</span>';
            });
        });
    }

    // 3. Drag & Drop + Clipboard Paste + File Picker Inline Image Upload
    function insertAtCursor(text) {
        var start = ta.selectionStart || ta.value.length;
        var end = ta.selectionEnd || ta.value.length;
        ta.value = ta.value.substring(0, start) + text + ta.value.substring(end);
        ta.selectionStart = ta.selectionEnd = start + text.length;
        ta.dispatchEvent(new Event('input'));
        ta.focus();
    }

    function uploadImageFile(file) {
        if (!file || !file.type.startsWith('image/')) return;
        var fd = new FormData();
        fd.append('image', file);
        if (uploadStatus) {
            uploadStatus.textContent = 'Bild wird hochgeladen…';
            uploadStatus.classList.remove('hidden');
        }
        fetch(@json(route('uploads.inline-image')), {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: fd
        })
        .then(function(r) {
            if (!r.ok) throw new Error('Upload failed');
            return r.json();
        })
        .then(function(data) {
            if (data.bbcode) {
                insertAtCursor('\n' + data.bbcode + '\n');
            }
            if (uploadStatus) uploadStatus.classList.add('hidden');
        })
        .catch(function() {
            if (uploadStatus) {
                uploadStatus.textContent = 'Upload fehlgeschlagen (max. 4 MB, JPG/PNG/GIF/WebP).';
                setTimeout(function() { uploadStatus.classList.add('hidden'); }, 3500);
            }
        });
    }

    if (imgInput) {
        imgInput.addEventListener('change', function() {
            if (imgInput.files && imgInput.files[0]) {
                uploadImageFile(imgInput.files[0]);
                imgInput.value = '';
            }
        });
    }

    ta.addEventListener('dragover', function(e) {
        e.preventDefault();
        ta.classList.add('ring-2', 'ring-[#00a6f4]/40');
    });
    ta.addEventListener('dragleave', function() {
        ta.classList.remove('ring-2', 'ring-[#00a6f4]/40');
    });
    ta.addEventListener('drop', function(e) {
        ta.classList.remove('ring-2', 'ring-[#00a6f4]/40');
        var files = e.dataTransfer && e.dataTransfer.files;
        if (!files || !files.length) return;
        for (var i = 0; i < files.length; i++) {
            if (files[i].type.startsWith('image/')) {
                e.preventDefault();
                uploadImageFile(files[i]);
            }
        }
    });
    ta.addEventListener('paste', function(e) {
        var items = e.clipboardData && e.clipboardData.items;
        if (!items) return;
        for (var i = 0; i < items.length; i++) {
            if (items[i].type && items[i].type.startsWith('image/')) {
                var file = items[i].getAsFile();
                if (file) {
                    e.preventDefault();
                    uploadImageFile(file);
                }
            }
        }
    });
})();
</script>
