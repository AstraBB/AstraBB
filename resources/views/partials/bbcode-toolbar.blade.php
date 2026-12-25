@props([
    'textareaId' => 'reply-body',
    'showPreview' => false,
])

<div class="space-y-1.5 mb-2 min-w-0 max-w-full">
    <div class="flex flex-wrap items-center gap-1" role="toolbar" aria-label="Textformatierung">
        <button type="button" onclick="obbWrapTag('{{ $textareaId }}', 'b')" class="obb-btn !px-2 !text-[12px]" title="Fett" aria-label="Fett"><strong>B</strong></button>
        <button type="button" onclick="obbWrapTag('{{ $textareaId }}', 'i')" class="obb-btn !px-2 !text-[12px] italic" title="Kursiv" aria-label="Kursiv">I</button>
        <button type="button" onclick="obbWrapTag('{{ $textareaId }}', 'u')" class="obb-btn !px-2 !text-[12px] underline" title="Unterstrichen" aria-label="Unterstrichen">U</button>
        <button type="button" onclick="obbWrapTag('{{ $textareaId }}', 's')" class="obb-btn !px-2 !text-[12px] line-through" title="Durchgestrichen" aria-label="Durchgestrichen">S</button>
        <button type="button" onclick="obbWrapTag('{{ $textareaId }}', 'center')" class="obb-btn !px-2 !text-[12px]" title="Text zentrieren" aria-label="Zentrieren">Zentrieren</button>
        <button type="button" onclick="obbWrapTag('{{ $textareaId }}', 'quote')" class="obb-btn !px-2 !text-[12px]" title="Zitat einfügen" aria-label="Zitat">Zitat</button>
        <button type="button" onclick="obbWrapTag('{{ $textareaId }}', 'code')" class="obb-btn !px-2 !text-[12px]" title="Code-Block einfügen" aria-label="Code">Code</button>
        <button type="button" onclick="obbWrapTag('{{ $textareaId }}', 'url')" class="obb-btn !px-2 !text-[12px]" title="Link einfügen" aria-label="Link">Link</button>
        <button type="button" onclick="obbWrapTag('{{ $textareaId }}', 'img')" class="obb-btn !px-2 !text-[12px]" title="Bild-URL per BBCode einfügen" aria-label="Bild einfügen">Bild einfügen</button>
        <button type="button" onclick="obbWrapTag('{{ $textareaId }}', 'color=red', 'color')" class="obb-btn !px-2 !text-[12px] text-[#990000]" title="Rote Schriftfarbe" aria-label="Farbe Rot">Rot</button>
        <button type="button" onclick="obbWrapTag('{{ $textareaId }}', 'color=green', 'color')" class="obb-btn !px-2 !text-[12px] text-[#006600]" title="Grüne Schriftfarbe" aria-label="Farbe Grün">Grün</button>
        <button type="button" onclick="obbWrapTag('{{ $textareaId }}', 'spoiler')" class="obb-btn !px-2 !text-[12px]" title="Spoiler einfügen" aria-label="Spoiler">Spoiler</button>
        @if ($showPreview)
            @auth
                <button
                    type="button"
                    id="preview-trigger-{{ $textareaId }}"
                    onclick="obbPreview('{{ $textareaId }}')"
                    class="ov1-btn-secondary ov1-btn-sm ml-auto"
                    title="Beitragsvorschau anzeigen"
                >Vorschau</button>
            @endauth
        @endif
    </div>

    @if (isset($obbSmilies) && $obbSmilies->isNotEmpty())
        <div class="flex flex-wrap items-center gap-1 pt-0.5">
            <span class="text-[11px] text-[#64748d] mr-1">Smilies:</span>
            @foreach ($obbSmilies as $sm)
                <button
                    type="button"
                    onclick="obbInsertText('{{ $textareaId }}', ' {{ $sm->code }} ')"
                    class="px-1.5 py-0.5 rounded-[4px] border border-[var(--obb-border-inner)] obb-surface hover:opacity-80 cursor-pointer text-[12px] leading-none"
                    title="{{ $sm->title }} ({{ $sm->code }})"
                    aria-label="Smilie {{ $sm->title }} einfügen"
                >
                    @if ($sm->image_path && file_exists(public_path($sm->image_path)))
                        <img src="{{ asset($sm->image_path) }}" alt="" aria-hidden="true" class="inline h-4">
                    @else
                        {{ $sm->fallback_glyph }}
                    @endif
                </button>
            @endforeach
        </div>
    @endif

    @if ($showPreview)
        <div id="preview-box-{{ $textareaId }}" class="hidden mt-2 rounded-[6px] border border-[#dff2fe] bg-[#fbfcff] p-4" role="region" aria-label="Beitragsvorschau">
            <div class="flex items-center justify-between gap-2 pb-2 mb-2.5 border-b border-dashed border-[#dff2fe]">
                <span class="ov1-mono text-[11px] font-semibold uppercase tracking-[0.06em] text-[#00a6f4]">Beitragsvorschau</span>
                <button
                    type="button"
                    onclick="obbClosePreview('{{ $textareaId }}')"
                    class="px-2 py-0.5 rounded-[4px] border border-[#e5edf5] bg-white hover:bg-[#f0f9ff] text-[12px] font-medium text-[#50617a] hover:text-[#061b31] cursor-pointer transition-colors"
                >Schließen</button>
            </div>
            <div id="preview-content-{{ $textareaId }}" class="obb-post-body text-[15.5px] leading-[1.68] text-[#061b31] break-words"></div>
        </div>
    @endif
</div>

@once
<script>
    function obbWrapTag(textareaId, openTag, closeTag) {
        const ta = document.getElementById(textareaId);
        if (!ta) return;
        const close = closeTag || openTag;
        const start = ta.selectionStart;
        const end = ta.selectionEnd;
        const selected = ta.value.substring(start, end);
        const insert = `[${openTag}]${selected}[/${close}]`;
        ta.value = ta.value.substring(0, start) + insert + ta.value.substring(end);
        ta.dispatchEvent(new Event('input'));
        ta.focus();
        ta.selectionStart = start + openTag.length + 2;
        ta.selectionEnd = start + openTag.length + 2 + selected.length;
    }

    function obbInsertText(textareaId, text) {
        const ta = document.getElementById(textareaId);
        if (!ta) return;
        const start = ta.selectionStart;
        const end = ta.selectionEnd;
        ta.value = ta.value.substring(0, start) + text + ta.value.substring(end);
        ta.dispatchEvent(new Event('input'));
        ta.focus();
        ta.selectionStart = ta.selectionEnd = start + text.length;
    }

    function obbClosePreview(textareaId) {
        const box = document.getElementById('preview-box-' + textareaId);
        const trigger = document.getElementById('preview-trigger-' + textareaId);
        if (box) box.classList.add('hidden');
        if (trigger) trigger.focus();
    }

    async function obbPreview(textareaId) {
        const ta = document.getElementById(textareaId);
        const box = document.getElementById('preview-box-' + textareaId);
        const content = document.getElementById('preview-content-' + textareaId);
        if (!ta || !box || !content) return;

        box.classList.remove('hidden');
        if (ta.value.trim() === '') {
            content.innerHTML = '<em class="text-[#64748d]">Bitte gib zuerst einen Text ein.</em>';
            return;
        }
        content.innerHTML = '<span class="text-[#64748d]">Vorschau wird geladen…</span>';

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            const resp = await fetch('{{ route('bbcode.preview') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ body: ta.value }),
            });
            const data = await resp.json();
            content.innerHTML = data.html || '<em class="text-[#64748d]">(leer)</em>';
        } catch (e) {
            content.innerHTML = '<span class="text-[#be123c]">Vorschau konnte nicht geladen werden.</span>';
        }
    }
</script>
@endonce
