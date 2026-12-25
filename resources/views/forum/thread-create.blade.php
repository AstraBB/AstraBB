@extends('layouts.astra')

@section('title', 'Neues Thema – '.$board->title)

@section('ov1_fullbleed')
    @php
        $breadcrumbs = [];
        if ($board->parent) {
            $breadcrumbs[] = [
                'label' => $board->parent->title,
                'url' => $board->parent->is_category ? null : route('forum.board', $board->parent),
            ];
        }
        $breadcrumbs[] = [
            'label' => $board->title,
            'url' => route('forum.board', $board),
        ];
        $breadcrumbs[] = ['label' => 'Neues Thema'];

        $boardPrefixes = $obbFeatures['thread_prefixes'] ? $board->availablePrefixes() : [];
        $selectedType = old('thread_type', 'normal');
        $typeLabels = [
            'normal' => 'Normales Thema',
            'pinned' => 'Wichtig (angepinnt)',
            'announcement' => 'Ankündigung',
        ];
    @endphp

    <x-page-header
        title="Neues Thema"
        :subtitle="'Zielforum: '.$board->title"
        :breadcrumbs="$breadcrumbs"
    >
        <x-slot:actions>
            <a href="{{ route('forum.board', $board) }}" class="ov1-btn-secondary ov1-btn-sm">
                ← Zurück zum Forum
            </a>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('forum.thread.store', $board) }}" enctype="multipart/form-data" class="space-y-5 min-w-0">
            @csrf

            {{-- Visible badge if a special thread type is already selected --}}
            @if (auth()->user()->canModerate() && $selectedType !== 'normal')
                <div class="px-3.5 py-2 rounded-[6px] border {{ $selectedType === 'announcement' ? 'bg-[#fff0f3] border-[#fcced8] text-[#be123c]' : 'bg-[#f0f9ff] border-[#dff2fe] text-[#00a6f4]' }} text-[13px] flex flex-wrap items-center justify-between gap-2">
                    <span>Gewählter Thementyp: <strong>{{ $typeLabels[$selectedType] ?? $selectedType }}</strong></span>
                    <a href="#new-thread-options" class="text-[12px] font-medium underline">In den Themenoptionen ändern</a>
                </div>
            @endif

            {{-- Primary Composer Card --}}
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="p-4 sm:p-5 space-y-4 min-w-0">
                    {{-- 1. Title is the FIRST regular input field --}}
                    <div class="min-w-0">
                        <label for="new-thread-title" class="block text-[13px] font-semibold text-[#061b31] mb-1.5">
                            Titel <span class="text-[#be123c]" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="new-thread-title"
                            type="text"
                            name="title"
                            value="{{ old('title') }}"
                            required
                            placeholder="Aussagekräftigen Titel für dein Thema eingeben…"
                            class="obb-input w-full max-w-full text-[15px]"
                        >
                        @error('title')
                            <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Optional Prefix --}}
                    @if (count($boardPrefixes) > 0)
                        <div class="min-w-0">
                            <label for="new-thread-prefix" class="block text-[13px] font-semibold text-[#061b31] mb-1.5">
                                Themen-Präfix <span class="font-normal text-[#64748d]">(optional)</span>
                            </label>
                            <select id="new-thread-prefix" name="prefix" class="obb-input w-full sm:w-64 max-w-full">
                                <option value="">— kein Präfix —</option>
                                @foreach ($boardPrefixes as $pref)
                                    <option value="{{ $pref }}" @selected(old('prefix') === $pref)>[{{ $pref }}]</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    {{-- 2. Message Editor --}}
                    <div class="min-w-0">
                        <label for="new-thread-body" class="block text-[13px] font-semibold text-[#061b31] mb-1.5">
                            Nachricht <span class="text-[#be123c]" aria-hidden="true">*</span>
                        </label>
                        @include('partials.bbcode-toolbar', ['textareaId' => 'new-thread-body'])
                        <textarea
                            id="new-thread-body"
                            name="body"
                            rows="10"
                            required
                            placeholder="Schreibe deinen Beitrag… (Bilder einfach per Drag & Drop oder Strg+V einfügen)"
                            class="obb-input w-full max-w-full text-[14.5px] leading-relaxed"
                        >{{ old('body') }}</textarea>
                        @error('body')
                            <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p>
                        @enderror
                        @include('partials.editor-enhancements', [
                            'textareaId' => 'new-thread-body',
                            'draftKey' => 'obb_draft_new_thread_board_'.$board->id,
                        ])
                    </div>
                </div>
            </div>

            {{-- Themenoptionen (inkl. Mod/Admin Thementyp) --}}
            <section id="new-thread-options" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden scroll-mt-[125px]">
                <div class="px-4 sm:px-5 py-3 bg-[#f8fafd] border-b border-[#e5edf5]">
                    <h2 class="text-[14px] font-semibold text-[#061b31]">Themenoptionen</h2>
                </div>
                <div class="p-4 sm:p-5 space-y-4 min-w-0">
                    @if (auth()->user()->canModerate())
                        <fieldset class="pb-4 border-b border-dashed border-[#e5edf5] min-w-0">
                            <legend class="text-[13px] font-semibold text-[#061b31] mb-2">Thementyp (Moderation &amp; Administration)</legend>
                            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-[13.5px]">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer text-[#273951]">
                                    <input type="radio" name="thread_type" value="normal" @checked($selectedType === 'normal')>
                                    <span>Normales Thema</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium text-[#00a6f4]">
                                    <input type="radio" name="thread_type" value="pinned" @checked($selectedType === 'pinned')>
                                    <span>Wichtig (angepinnt)</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium text-[#be123c]">
                                    <input type="radio" name="thread_type" value="announcement" @checked($selectedType === 'announcement')>
                                    <span>Ankündigung</span>
                                </label>
                            </div>
                        </fieldset>
                    @endif

                    <div class="space-y-2 text-[13.5px] text-[#273951]">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="show_signature" value="1" @checked(old('show_signature', '1') == '1')>
                            <span>Signatur anzeigen</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="parse_bbcode" value="1" @checked(old('parse_bbcode', $board->allow_bbcode ? '1' : '0') == '1')>
                            <span>BBCode in diesem Beitrag aktivieren</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="parse_smilies" value="1" @checked(old('parse_smilies', $board->allow_smilies ? '1' : '0') == '1')>
                            <span>Smilies in diesem Beitrag aktivieren</span>
                        </label>
                    </div>

                    @if ($board->allow_attachments && auth()->user()->canPermission('can_upload_attachments'))
                        <div class="pt-4 border-t border-dashed border-[#e5edf5] min-w-0">
                            <label for="new-thread-attachments" class="block text-[13px] font-semibold text-[#061b31] mb-1.5">
                                Dateianhänge <span class="font-normal text-[#64748d]">(optional)</span>
                            </label>
                            <input id="new-thread-attachments" type="file" name="attachments[]" multiple class="obb-input w-full max-w-full text-[12.5px]">
                            <p class="text-[12px] text-[#64748d] mt-1.5 leading-relaxed break-words">
                                Bilder werden automatisch im Beitrag als Vorschau angezeigt. Erlaubt: {{ $obbSettings['allowed_attachment_exts'] ?? 'jpg,png,gif,zip,pdf,txt' }} (max. {{ $obbSettings['max_attachment_kb'] ?? 4096 }} KB pro Datei)
                            </p>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Optional Poll --}}
            @if ($obbFeatures['polls'])
                <section class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                    <div class="px-4 sm:px-5 py-3 bg-[#f8fafd] border-b border-[#e5edf5]">
                        <h2 class="text-[14px] font-semibold text-[#061b31]">Umfrage hinzufügen <span class="font-normal text-[#64748d]">(optional)</span></h2>
                    </div>
                    <div class="p-4 sm:p-5 space-y-4 min-w-0">
                        <div class="min-w-0">
                            <label for="new-thread-poll-question" class="block text-[13px] font-semibold text-[#061b31] mb-1.5">Umfrage-Frage</label>
                            <input id="new-thread-poll-question" type="text" name="poll_question" value="{{ old('poll_question') }}" placeholder="Leer lassen, wenn keine Umfrage gewünscht ist" class="obb-input w-full max-w-full">
                        </div>
                        <div class="min-w-0">
                            <label for="new-thread-poll-options" class="block text-[13px] font-semibold text-[#061b31] mb-1">Antwortmöglichkeiten</label>
                            <p class="text-[12px] text-[#64748d] mb-1.5">Eine Option pro Zeile (mind. 2)</p>
                            <textarea id="new-thread-poll-options" name="poll_options" rows="4" placeholder="Option 1&#10;Option 2&#10;Option 3" class="obb-input w-full max-w-full">{{ old('poll_options') }}</textarea>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer text-[13.5px] text-[#273951]">
                            <input type="checkbox" name="poll_multiple" value="1" @checked(old('poll_multiple'))>
                            <span>Mehrfachauswahl erlauben</span>
                        </label>
                    </div>
                </section>
            @endif

            {{-- Form Actions --}}
            <div class="flex flex-wrap items-center justify-end gap-2.5 pt-1">
                <a href="{{ route('forum.board', $board) }}" class="ov1-btn-secondary ov1-btn-md">Abbrechen</a>
                <button type="submit" class="ov1-btn-primary ov1-btn-md">Thema erstellen</button>
            </div>
        </form>
@endsection
