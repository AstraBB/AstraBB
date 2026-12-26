@extends('layouts.acp')

@section('title', $isNew ? 'Neue FAQ-Frage' : 'FAQ-Frage bearbeiten')

@push('acp_head')
    @vite(['resources/css/cms-editor.css', 'resources/js/cms-editor.js'])
@endpush

@section('content')
    <form method="POST" action="{{ $isNew ? route('acp.faq.store') : route('acp.faq.update', $item) }}" id="faq-editor-form" class="space-y-5">
        @csrf
        @if (! $isNew)
            @method('PUT')
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <a href="{{ route('acp.faq.index') }}" class="obb-btn !min-h-[34px] !py-1.5 !px-3 !text-[12.5px]">← FAQ-Übersicht</a>
                <span class="text-[12.5px] text-[#64748d]">{{ $isNew ? 'Neue Frage anlegen' : '#'.$item->slug }}</span>
            </div>
            <div class="flex items-center gap-2">
                @if (! $isNew && $item->is_published)
                    <a href="{{ $item->publicUrl() }}" target="_blank" class="acp-btn-secondary !min-h-[34px] !py-1.5 !px-3 !text-[12.5px]">Ansehen ↗</a>
                @endif
                <a href="{{ route('acp.faq.index') }}" class="acp-btn-secondary !min-h-[34px] !py-1.5 !px-3 !text-[12.5px]">Abbrechen</a>
                <button type="submit" class="acp-btn-primary !min-h-[34px] !py-1.5 !px-4 !text-[12.5px]">Speichern</button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Left 70%: Question + Rich Text Answer (reusing AstraBB Tiptap Editor) --}}
            <div class="lg:col-span-8 space-y-4">
                <div class="rounded-[6px] bg-white border border-[#e5edf5] p-5 space-y-4">
                    <div>
                        <label for="faq-question" class="block text-[12px] font-medium text-[#51627a] mb-1">Frage *</label>
                        <input id="faq-question" type="text" name="question" value="{{ old('question', $item->question) }}" required maxlength="255" class="obb-input w-full !text-[15px] font-medium" placeholder="z. B. Wie kann ich mein Passwort zurücksetzen?">
                    </div>

                    <div>
                        <label for="faq-slug" class="block text-[12px] font-medium text-[#51627a] mb-1">URL-Anker / Slug (optional)</label>
                        <div class="flex items-center">
                            <span class="px-2.5 py-1.5 rounded-l-[5px] bg-[#f8fafd] border border-r-0 border-[#dce4ef] text-[12px] text-[#64748d]">/faq#</span>
                            <input id="faq-slug" type="text" name="slug" value="{{ old('slug', $item->slug) }}" maxlength="140" class="obb-input w-full !rounded-l-none" placeholder="wird-automatisch-erzeugt">
                        </div>
                        <p class="text-[11px] text-[#64748d] mt-1">Bei Änderung des Slugs wird automatisch eine Weiterleitung vom bisherigen Anker eingerichtet.</p>
                    </div>
                </div>

                <div class="rounded-[6px] bg-white border border-[#e5edf5] p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-[13px] font-semibold text-[#061b31]">Antwort *</label>
                        @if (auth()->user()?->canPermission('admin.media.view'))
                            <a href="{{ route('acp.media.index') }}" target="_blank" class="text-[12px] text-[#00a6f4] hover:underline">Medienbibliothek öffnen ↗</a>
                        @endif
                    </div>

                    <div id="cms-editor-shell" class="cms-editor-shell">
                        <div class="cms-toolbar" role="toolbar" aria-label="Textformatierung">
                            <div class="cms-toolbar-group">
                                <button type="button" class="cms-tb-btn" data-cmd="undo" title="Rückgängig (Strg+Z)" aria-label="Rückgängig">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7v6h6"/><path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="redo" title="Wiederholen (Strg+Y)" aria-label="Wiederholen">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 7v6h-6"/><path d="M3 17a9 9 0 0 1 9-9 9 9 0 0 1 6 2.3l3 2.7"/></svg>
                                </button>
                            </div>
                            <div class="cms-toolbar-group">
                                <button type="button" class="cms-tb-btn" data-cmd="paragraph" title="Absatz" aria-label="Absatz">P</button>
                                <button type="button" class="cms-tb-btn" data-cmd="h2" title="Überschrift H2" aria-label="Überschrift H2">H2</button>
                                <button type="button" class="cms-tb-btn" data-cmd="h3" title="Überschrift H3" aria-label="Überschrift H3">H3</button>
                            </div>
                            <div class="cms-toolbar-group">
                                <button type="button" class="cms-tb-btn" data-cmd="bold" title="Fett (Strg+B)" aria-label="Fett">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 4h8a4 4 0 0 1 4 4 4 4 0 0 1-4 4H6z"/><path d="M6 12h9a4 4 0 0 1 4 4 4 4 0 0 1-4 4H6z"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="italic" title="Kursiv (Strg+I)" aria-label="Kursiv">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="4" x2="10" y2="4"/><line x1="14" y1="20" x2="5" y2="20"/><line x1="15" y1="4" x2="9" y2="20"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="underline" title="Unterstrichen (Strg+U)" aria-label="Unterstrichen">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 4v6a6 6 0 0 0 12 0V4"/><line x1="4" y1="20" x2="20" y2="20"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="strike" title="Durchgestrichen" aria-label="Durchgestrichen">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 4H9a3 3 0 0 0-2.83 4"/><path d="M14 12a4 4 0 0 1 0 8H6"/><line x1="4" y1="12" x2="20" y2="12"/></svg>
                                </button>
                            </div>
                            <div class="cms-toolbar-group">
                                <button type="button" class="cms-tb-btn" data-cmd="bulletList" title="Aufzählung" aria-label="Aufzählung">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="orderedList" title="Nummerierte Liste" aria-label="Nummerierte Liste">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="10" y1="6" x2="21" y2="6"/><line x1="10" y1="12" x2="21" y2="12"/><line x1="10" y1="18" x2="21" y2="18"/><path d="M4 6h1v4"/><path d="M4 10h2"/><path d="M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="blockquote" title="Zitat" aria-label="Zitat">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="code" title="Inline-Code" aria-label="Inline-Code">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="codeBlock" title="Codeblock" aria-label="Codeblock">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><polyline points="8 10 6 12 8 14"/><polyline points="16 10 18 12 16 14"/><line x1="13" y1="9" x2="11" y2="15"/></svg>
                                </button>
                            </div>
                            <div class="cms-toolbar-group">
                                <button type="button" class="cms-tb-btn" data-cmd="link" title="Link einfügen oder bearbeiten" aria-label="Link einfügen">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                </button>
                                @if ($allPages->isNotEmpty())
                                    <select id="faq-internal-page-link" class="cms-tb-btn !w-auto max-w-[165px] !px-2 text-[12px]" aria-label="Interne Seite verlinken" title="Interne Seite verlinken">
                                        <option value="">Seite verlinken …</option>
                                        @foreach ($allPages as $p)
                                            <option value="{{ $p->publicUrl() }}" data-title="{{ $p->title }}">{{ $p->title }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                @if (auth()->user()?->canPermission('admin.media.upload'))
                                    <button type="button" class="cms-tb-btn" data-cmd="imageUpload" title="Bild hochladen" aria-label="Bild hochladen">
                                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                    </button>
                                @endif
                            </div>
                            <div class="cms-toolbar-group ml-auto">
                                <button type="button" class="cms-tb-btn" data-cmd="clearFormat" title="Formatierung entfernen" aria-label="Formatierung entfernen">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 21-4.3-4.3c-1-1-1-2.5 0-3.4l9.6-9.6c1-1 2.5-1 3.4 0l5.6 5.6c1 1 1 2.5 0 3.4L13 21"/><path d="M22 21H7"/><path d="m5 11 9 9"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="fullscreen" title="Vollbild umschalten" aria-label="Vollbild umschalten">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                                </button>
                            </div>
                        </div>
                        <div id="cms-editor-mount"
                             data-initial-html="{{ old('answer_html', $item->answer_html ?: '<p></p>') }}"
                             data-media-upload-url="{{ auth()->user()?->canPermission('admin.media.upload') ? route('acp.media.upload') : '' }}"
                             class="cms-editor-body">
                        </div>
                        <div class="cms-editor-footer">
                            <span id="cms-word-count">0 Wörter · 0 Zeichen</span>
                            <span>Bilder per Drag &amp; Drop oder Strg+V anhängen</span>
                        </div>
                    </div>
                    <textarea name="answer_html" id="faq-answer-hidden" class="hidden">{{ old('answer_html', $item->answer_html ?: '<p></p>') }}</textarea>
                </div>
            </div>

            {{-- Right 30%: Category, Status, Module Dependency & Visibility --}}
            <div class="lg:col-span-4 space-y-4">
                <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 space-y-3.5">
                    <h2 class="text-[13px] font-semibold text-[#061b31]">Zuordnung &amp; Status</h2>

                    <div>
                        <label for="faq-category" class="block text-[12px] font-medium text-[#51627a] mb-1">Kategorie *</label>
                        <select id="faq-category" name="faq_category_id" required class="obb-input w-full">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected((int) old('faq_category_id', $item->faq_category_id) === $cat->id)>{{ $cat->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if (auth()->user()?->canPermission('admin.faq.publish'))
                        <label class="flex items-center gap-2 text-[12.5px] cursor-pointer pt-1">
                            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $item->is_published))>
                            <span>Veröffentlicht (im Frontend sichtbar)</span>
                        </label>
                    @endif
                </div>

                <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 space-y-3.5">
                    <h2 class="text-[13px] font-semibold text-[#061b31]">Modulbezug &amp; Sichtbarkeit</h2>

                    <div>
                        <label for="faq-module" class="block text-[12px] font-medium text-[#51627a] mb-1">Abhängig von Modul (optional)</label>
                        <select id="faq-module" name="required_module" class="obb-input w-full">
                            <option value="">Kein Modulbezug (immer sichtbar)</option>
                            @foreach ($linkableModules as $modKey => $modLabel)
                                <option value="{{ $modKey }}" @selected(old('required_module', $item->required_module) === $modKey)>{{ $modLabel }}</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-[#64748d] mt-1">Wenn das gewählte Modul deaktiviert ist, wird diese Frage automatisch ausgeblendet.</p>
                    </div>

                    <div>
                        <label for="faq-visibility" class="block text-[12px] font-medium text-[#51627a] mb-1">Wer darf diese Frage sehen?</label>
                        <select id="faq-visibility" name="visibility" class="obb-input w-full" onchange="document.getElementById('faq-groups-box').classList.toggle('hidden', this.value !== 'groups')">
                            <option value="public" @selected(old('visibility', $item->visibility) === 'public')>Öffentlich für alle</option>
                            <option value="guests" @selected(old('visibility', $item->visibility) === 'guests')>Nur Gäste</option>
                            <option value="members" @selected(old('visibility', $item->visibility) === 'members')>Nur Mitglieder</option>
                            <option value="team" @selected(old('visibility', $item->visibility) === 'team')>Nur Forenteam</option>
                            <option value="groups" @selected(old('visibility', $item->visibility) === 'groups')>Ausgewählte Benutzergruppen</option>
                        </select>
                    </div>

                    @php $selectedGroups = array_map('intval', (array) old('allowed_group_ids', $item->allowed_group_ids ?? [])); @endphp
                    <div id="faq-groups-box" class="{{ old('visibility', $item->visibility) === 'groups' ? '' : 'hidden' }} space-y-1.5 pt-1">
                        <div class="text-[11.5px] font-medium text-[#51627a]">Erlaubte Gruppen</div>
                        @foreach ($groups as $grp)
                            <label class="flex items-center gap-2 text-[12px] cursor-pointer">
                                <input type="checkbox" name="allowed_group_ids[]" value="{{ $grp->id }}" @checked(in_array($grp->id, $selectedGroups, true))>
                                <span>{{ $grp->title }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var mount = document.getElementById('cms-editor-mount');
        var hidden = document.getElementById('faq-answer-hidden');
        var form = document.getElementById('faq-editor-form');
        if (!mount || !hidden) return;

        function bootEditor() {
            if (typeof window.initAstraCmsEditor !== 'function') return false;
            var initialHtml = mount.getAttribute('data-initial-html') || '<p></p>';

            var instance = window.initAstraCmsEditor({
                mountSelector: '#cms-editor-mount',
                inputSelector: '#faq-answer-hidden',
                shellSelector: '#cms-editor-shell',
                wordCountSelector: '#cms-word-count',
                initialHtml: initialHtml,
                uploadUrl: mount.getAttribute('data-media-upload-url') || '',
                onChange: function (html) {
                    hidden.value = html;
                }
            });

            var internalLinkSelect = document.getElementById('faq-internal-page-link');
            if (internalLinkSelect && instance) {
                internalLinkSelect.addEventListener('change', function () {
                    var url = internalLinkSelect.value;
                    var opt = internalLinkSelect.options[internalLinkSelect.selectedIndex];
                    var title = opt ? opt.getAttribute('data-title') : '';
                    if (url) {
                        instance.insertLink(url, title || url);
                        internalLinkSelect.value = '';
                    }
                });
            }

            if (form && instance) {
                form.addEventListener('submit', function () {
                    hidden.value = instance.getHtml();
                });
            }
            return true;
        }

        if (!bootEditor()) {
            var retries = 0;
            var timer = setInterval(function () {
                if (bootEditor() || ++retries > 30) clearInterval(timer);
            }, 100);
        }
    });
    </script>
@endsection
