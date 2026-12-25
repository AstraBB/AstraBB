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

                    <div id="cms-editor-mount"
                         data-initial-html="{{ old('answer_html', $item->answer_html ?: '<p></p>') }}"
                         data-media-json-url="{{ auth()->user()?->canPermission('admin.media.view') ? route('acp.media.json') : '' }}"
                         data-media-upload-url="{{ auth()->user()?->canPermission('admin.media.upload') ? route('acp.media.upload') : '' }}"
                         data-pages-json='@json($allPages->map(fn ($p) => ["title" => $p->title, "url" => $p->publicUrl()])->values())'
                         class="cms-editor-shell">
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
            if (!window.AstraCmsEditor) return false;
            var initialHtml = mount.getAttribute('data-initial-html') || '<p></p>';
            var pages = [];
            try { pages = JSON.parse(mount.getAttribute('data-pages-json') || '[]') || []; } catch (e) {}

            var instance = window.AstraCmsEditor.create(mount, {
                initialHtml: initialHtml,
                mediaJsonUrl: mount.getAttribute('data-media-json-url') || '',
                mediaUploadUrl: mount.getAttribute('data-media-upload-url') || '',
                internalPages: pages,
                onChange: function (html) {
                    hidden.value = html;
                }
            });

            if (form) {
                form.addEventListener('submit', function () {
                    hidden.value = instance.getHTML();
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
