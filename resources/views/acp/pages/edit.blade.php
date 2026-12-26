@extends('layouts.acp')

@section('title', $isNew ? 'Neue Seite erstellen' : 'Seite bearbeiten – '.$page->title)

@push('acp_head')
    @vite(['resources/css/cms-editor.css', 'resources/js/cms-editor.js'])
@endpush

@section('content')
    <form id="cms-page-form" method="POST" action="{{ $isNew ? route('acp.pages.store') : route('acp.pages.update', $page) }}" class="space-y-4">
        @csrf
        @if (! $isNew)
            @method('PUT')
            <input type="hidden" name="content_version" id="cms-content-version" value="{{ $page->content_version }}">
        @endif
        <input type="hidden" name="content_format" id="cms-format-input" value="{{ old('content_format', $editorFormat) }}">
        <input type="hidden" name="content" id="cms-content-input" value="{{ old('content', $editorRaw) }}">
        <input type="hidden" name="cover_image_id" id="cms-cover-id" value="{{ old('cover_image_id', $page->cover_image_id) }}">
        <input type="hidden" name="og_image_id" id="cms-og-id" value="{{ old('og_image_id', $page->og_image_id) }}">

        {{-- Top Action Header (Single Primary Action per State!) --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('acp.pages.index') }}" class="obb-btn">‹ Seiten</a>
                <div class="min-w-0">
                    <div class="text-[14px] font-semibold text-[#061b31] truncate">
                        {{ $isNew ? 'Neue Seite erstellen' : $page->title }}
                    </div>
                    <div id="cms-autosave-status" class="text-[12px] text-[#64748d]">
                        @if ($page->hasPendingDraft())
                            Ausstehender Entwurf ({{ $page->draft_updated_at?->format('d.m.Y H:i') }})
                        @elseif (! $isNew)
                            Status: {{ $page->statusLabel() }} · Version #{{ $page->content_version }}
                        @else
                            Neuer Entwurf
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if (! $isNew)
                    <a href="{{ route('acp.pages.preview', $page) }}" target="_blank" class="obb-btn">Vorschau</a>
                @endif

                @if ($isNew || ! $page->isPublishedStatus())
                    <button type="submit" name="submit_action" value="draft" class="obb-btn">Als Entwurf speichern</button>
                    @if (auth()->user()?->canPermission('admin.pages.publish'))
                        <button type="submit" name="submit_action" value="publish" class="acp-btn-primary">Veröffentlichen</button>
                    @else
                        <button type="submit" name="submit_action" value="draft" class="acp-btn-primary">Speichern</button>
                    @endif
                @else
                    <button type="submit" name="submit_action" value="save_draft" class="obb-btn">Als Entwurf speichern</button>
                    <button type="submit" name="submit_action" value="publish" class="acp-btn-primary">Änderungen veröffentlichen</button>
                @endif
            </div>
        </div>

        @if ($errors->has('conflict'))
            <div class="rounded-[6px] bg-[#fff2d8] border border-[#f9b900]/60 px-4 py-3 text-[13px] text-[#805100] flex flex-wrap items-center justify-between gap-2">
                <span>{{ $errors->first('conflict') }}</span>
                <label class="inline-flex items-center gap-2 font-medium cursor-pointer">
                    <input type="checkbox" name="force_overwrite" value="1">
                    <span>Trotzdem überschreiben</span>
                </label>
            </div>
        @endif

        {{-- Collapsible Compact Starter Template Picker (only on New Page; keeps editor in focus) --}}
        @if ($isNew && ! empty($templates))
            <details class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden" @if ($selectedTemplateKey !== 'blank') open @endif>
                <summary class="px-4 py-3 bg-[#f8fafd] text-[13px] font-semibold text-[#061b31] cursor-pointer flex items-center justify-between gap-2 select-none">
                    <span>Seitenvorlage auswählen (optional)</span>
                    <span class="text-[11.5px] font-normal text-[#64748d]">{{ count($templates) }} Vorlagen</span>
                </summary>
                <div class="p-4 border-t border-[#e5edf5] space-y-3">
                    @if (\App\Models\Setting::featureEnabled('feature_faq'))
                        <x-alert variant="info" title="Hinweis zum FAQ-Modul">
                            Das eigenständige FAQ-Modul ist aktiv. Pflege häufig gestellte Fragen bevorzugt direkt in der
                            <a href="{{ route('acp.faq.index') }}" class="underline font-semibold">FAQ-Verwaltung</a>, damit keine konkurrierende CMS-Seite entsteht.
                        </x-alert>
                    @endif
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        @foreach ($templates as $tKey => $tpl)
                            <a href="{{ route('acp.pages.create', ['template' => $tKey]) }}"
                               class="p-3 rounded-[5px] border text-left transition-colors {{ $selectedTemplateKey === $tKey ? 'bg-[#f0f9ff] border-[#00a6f4] text-[#0069a8]' : 'bg-[#f8fafd] border-[#e5edf5] text-[#061b31] hover:border-[#bae6fd]' }}">
                                <div class="text-[12.5px] font-semibold">{{ $tpl['name'] }}</div>
                                <div class="text-[11.5px] text-[#64748d] mt-0.5 leading-snug">{{ $tpl['description'] }}</div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </details>
        @endif

        {{-- 70% / 30% Desktop Split Layout (Stacked on Mobile) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Left Main Area (~70% -> 8/12 cols) --}}
            <div class="lg:col-span-8 space-y-4">
                <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 sm:p-5 space-y-4">
                    <div>
                        <label for="cms-title" class="block text-[12.5px] font-medium text-[#50617a] mb-1">Seitentitel *</label>
                        <input id="cms-title" type="text" name="title" value="{{ old('title', $editorTitle) }}" required placeholder="z. B. Über unsere Community" class="obb-input w-full text-[15px] font-medium">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="cms-subtitle" class="block text-[12.5px] font-medium text-[#50617a] mb-1">Untertitel (optional)</label>
                            <input id="cms-subtitle" type="text" name="subtitle" value="{{ old('subtitle', $editorSubtitle) }}" placeholder="Kurze Einführung unter dem Seitentitel" class="obb-input w-full">
                        </div>
                        <div>
                            <label for="cms-slug" class="block text-[12.5px] font-medium text-[#50617a] mb-1">URL-Slug</label>
                            <div class="flex items-center">
                                <span class="px-2.5 py-2 text-[12px] bg-[#f8fafd] border border-r-0 border-[#d4dee9] rounded-l-[4px] text-[#64748d]">/page/</span>
                                <input id="cms-slug" type="text" name="slug" value="{{ old('slug', $page->slug) }}" placeholder="wird-automatisch-erzeugt" class="obb-input w-full rounded-l-none">
                            </div>
                            @if (! $isNew)
                                <label class="inline-flex items-center gap-1.5 text-[11.5px] text-[#50617a] mt-1.5 cursor-pointer">
                                    <input type="checkbox" name="create_slug_redirect" value="1" checked>
                                    <span>Bei Slug-Änderung 301-Weiterleitung von alter URL einrichten</span>
                                </label>
                            @endif
                        </div>
                    </div>

                    {{-- Optional Cover Image --}}
                    <div class="pt-2 border-t border-dashed border-[#e5edf5]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[12.5px] font-medium text-[#50617a]">Titelbild (optional)</span>
                            <div class="flex items-center gap-2">
                                <button type="button" id="cms-pick-cover-btn" class="obb-btn">Aus Medienbibliothek wählen</button>
                                <button type="button" id="cms-clear-cover-btn" class="obb-btn {{ $coverMedia ? '' : 'hidden' }}">Entfernen</button>
                            </div>
                        </div>
                        <div id="cms-cover-preview" class="mt-2 {{ $coverMedia ? '' : 'hidden' }}">
                            <img id="cms-cover-img" src="{{ $coverMedia?->url() ?? '' }}" alt="{{ $coverMedia?->alt_text ?? '' }}" class="max-h-40 rounded-[5px] border border-[#e5edf5] object-cover">
                        </div>
                    </div>
                </div>

                {{-- Visual WYSIWYG Editor + Optional BBCode Mode --}}
                <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 sm:p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[13px] font-semibold text-[#061b31]">Seiteninhalt</span>
                        <div class="inline-flex rounded-[5px] border border-[#d4dee9] overflow-hidden text-[12px]">
                            <button type="button" id="cms-mode-html" class="px-3 py-1 font-medium {{ old('content_format', $editorFormat) === 'html' ? 'bg-[#f0f9ff] text-[#0069a8]' : 'bg-white text-[#50617a]' }}">Visueller Editor</button>
                            <button type="button" id="cms-mode-bbcode" class="px-3 py-1 font-medium border-l border-[#d4dee9] {{ old('content_format', $editorFormat) === 'bbcode' ? 'bg-[#f0f9ff] text-[#0069a8]' : 'bg-white text-[#50617a]' }}">BBCode-Modus</button>
                        </div>
                    </div>

                    {{-- Tiptap Visual Editor Shell --}}
                    <div id="cms-editor-shell" class="cms-editor-shell {{ old('content_format', $editorFormat) === 'bbcode' ? 'hidden' : '' }}">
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
                                <button type="button" class="cms-tb-btn" data-cmd="h4" title="Überschrift H4" aria-label="Überschrift H4">H4</button>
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
                                <label class="cms-tb-btn" title="Textfarbe" aria-label="Textfarbe">
                                    <span class="font-semibold">A</span>
                                    <input type="color" data-color-input value="#061b31" class="sr-only">
                                </label>
                                <label class="cms-tb-btn" title="Hintergrundfarbe" aria-label="Hintergrundfarbe">
                                    <span class="px-1 rounded bg-[#fef08a] text-[#061b31] text-[11px] font-semibold">H</span>
                                    <input type="color" data-bgcolor-input value="#fef08a" class="sr-only">
                                </label>
                                <button type="button" class="cms-tb-btn" data-cmd="clearFormat" title="Formatierung entfernen" aria-label="Formatierung entfernen">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 21-4.3-4.3c-1-1-1-2.5 0-3.4l9.6-9.6c1-1 2.5-1 3.4 0l5.6 5.6c1 1 1 2.5 0 3.4L13 21"/><path d="M22 21H7"/><path d="m5 11 9 9"/></svg>
                                </button>
                            </div>
                            <div class="cms-toolbar-group">
                                <button type="button" class="cms-tb-btn" data-cmd="bulletList" title="Aufzählungsliste" aria-label="Aufzählungsliste">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="orderedList" title="Nummerierte Liste" aria-label="Nummerierte Liste">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="10" y1="6" x2="21" y2="6"/><line x1="10" y1="12" x2="21" y2="12"/><line x1="10" y1="18" x2="21" y2="18"/><path d="M4 6h1v4"/><path d="M4 10h2"/><path d="M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="taskList" title="Checkliste" aria-label="Checkliste">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="6" height="6" rx="1"/><path d="m3 17 2 2 4-4"/><path d="M13 6h8"/><path d="M13 12h8"/><path d="M13 18h8"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="blockquote" title="Zitat" aria-label="Zitat">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V21z"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3z"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="code" title="Inline-Code" aria-label="Inline-Code">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="codeBlock" title="Codeblock" aria-label="Codeblock">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="m10 9-3 3 3 3"/><path d="m14 9 3 3-3 3"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="hr" title="Trennlinie" aria-label="Trennlinie">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="12" x2="21" y2="12"/></svg>
                                </button>
                            </div>
                            <div class="cms-toolbar-group">
                                <button type="button" class="cms-tb-btn" data-cmd="link" title="Link einfügen/bearbeiten" aria-label="Link einfügen">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                </button>
                                <select id="cms-internal-link-select" class="obb-input h-[30px] text-[12px] py-0 px-2" title="Interne AstraBB-Seite verlinken" aria-label="Interne Seite verlinken">
                                    <option value="">Seite verlinken …</option>
                                    @foreach ($allPages as $pLink)
                                        <option value="{{ $pLink->publicUrl() }}">{{ $pLink->title }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="cms-tb-btn" data-cmd="imageUpload" title="Bild hochladen" aria-label="Bild hochladen">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                                </button>
                                <button type="button" class="cms-tb-btn" data-cmd="mediaPicker" title="Aus Medienbibliothek einfügen" aria-label="Medienbibliothek öffnen">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z"/></svg>
                                </button>
                            </div>
                            <div class="cms-toolbar-group ml-auto">
                                <details class="relative">
                                    <summary class="cms-tb-btn list-none cursor-pointer" title="Ausrichtung und Tabellen" aria-label="Weitere Werkzeuge">Mehr ▾</summary>
                                    <div class="absolute right-0 mt-1 w-48 rounded-[6px] bg-white border border-[#d4dee9] shadow-lg p-1.5 z-30 space-y-1">
                                        <button type="button" class="w-full text-left cms-tb-btn justify-start" data-cmd="alignLeft">Linksbündig</button>
                                        <button type="button" class="w-full text-left cms-tb-btn justify-start" data-cmd="alignCenter">Zentriert</button>
                                        <button type="button" class="w-full text-left cms-tb-btn justify-start" data-cmd="alignRight">Rechtsbündig</button>
                                        <button type="button" class="w-full text-left cms-tb-btn justify-start" data-cmd="alignJustify">Blocksatz</button>
                                        <div class="border-t border-[#edf2f7] my-1"></div>
                                        <button type="button" class="w-full text-left cms-tb-btn justify-start" data-cmd="tableInsert">Tabelle einfügen (3×3)</button>
                                        <button type="button" class="w-full text-left cms-tb-btn justify-start" data-cmd="tableAddRow">Zeile hinzufügen</button>
                                        <button type="button" class="w-full text-left cms-tb-btn justify-start" data-cmd="tableDelRow">Zeile entfernen</button>
                                        <button type="button" class="w-full text-left cms-tb-btn justify-start" data-cmd="tableAddCol">Spalte hinzufügen</button>
                                        <button type="button" class="w-full text-left cms-tb-btn justify-start" data-cmd="tableDelCol">Spalte entfernen</button>
                                        <button type="button" class="w-full text-left cms-tb-btn justify-start text-[#b42331]" data-cmd="tableDelete">Tabelle löschen</button>
                                    </div>
                                </details>
                                <button type="button" class="cms-tb-btn" data-cmd="fullscreen" title="Vollbildmodus umschalten" aria-label="Vollbildmodus umschalten">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                                </button>
                            </div>
                        </div>

                        <div id="cms-editor-mount" class="cms-editor-body"></div>

                        <div class="cms-editor-footer">
                            <span id="cms-word-count">0 Wörter · 0 Zeichen</span>
                            <span>Drag-and-drop &amp; Strg+V Bildupload aktiv</span>
                        </div>
                    </div>

                    {{-- Optional BBCode Textarea --}}
                    <div id="cms-bbcode-wrap" class="{{ old('content_format', $editorFormat) === 'bbcode' ? '' : 'hidden' }}">
                        <textarea id="cms-bbcode-textarea" rows="16" class="obb-input w-full font-mono text-[13px]" placeholder="BBCode-Inhalt …">{{ old('content_format', $editorFormat) === 'bbcode' ? old('content', $editorRaw) : '' }}</textarea>
                        <p class="text-[11.5px] text-[#64748d] mt-1.5">Unbekannte BBCode-Tags bleiben unverändert erhalten. Ein Wechsel zum visuellen Editor konvertiert den Inhalt verlustfrei.</p>
                    </div>
                </div>
            </div>

            {{-- Right Settings Sidebar (~30% -> 4/12 cols) --}}
            <div class="lg:col-span-4 space-y-4">
                {{-- Sichtbarkeit & Rechte --}}
                <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 space-y-3">
                    <h3 class="text-[13px] font-semibold text-[#061b31]">Sichtbarkeit &amp; Zugriff</h3>
                    <div>
                        <label for="cms-visibility" class="block text-[12px] font-medium text-[#50617a] mb-1">Wer darf diese Seite sehen?</label>
                        <select id="cms-visibility" name="visibility" class="obb-input w-full">
                            @php $vis = old('visibility', $page->visibility ?? 'public'); @endphp
                            <option value="public" @selected($vis === 'public')>Öffentlich für alle</option>
                            <option value="guests" @selected($vis === 'guests')>Nur Gäste</option>
                            <option value="members" @selected($vis === 'members')>Nur registrierte Mitglieder</option>
                            <option value="team" @selected($vis === 'team')>Nur Forenteam</option>
                            <option value="groups" @selected($vis === 'groups')>Ausgewählte Benutzergruppen</option>
                        </select>
                    </div>
                    <div id="cms-groups-box" class="space-y-1.5 {{ $vis === 'groups' ? '' : 'hidden' }}">
                        <div class="text-[12px] font-medium text-[#50617a]">Erlaubte Benutzergruppen:</div>
                        @php $selGroups = array_map('intval', (array) old('allowed_group_ids', $page->allowed_group_ids ?? [])); @endphp
                        @foreach ($groups as $grp)
                            <label class="flex items-center gap-2 text-[12.5px] text-[#061b31]">
                                <input type="checkbox" name="allowed_group_ids[]" value="{{ $grp->id }}" @checked(in_array($grp->id, $selGroups, true))>
                                <span>{{ $grp->title }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Seitenlayout --}}
                <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 space-y-3">
                    <h3 class="text-[13px] font-semibold text-[#061b31]">Seitenlayout</h3>
                    @php $lay = old('layout', $page->layout ?? 'standard'); @endphp
                    <select name="layout" class="obb-input w-full">
                        <option value="standard" @selected($lay === 'standard')>Standardseite</option>
                        <option value="reading" @selected($lay === 'reading')>Lesemodus (optimale Textbreite)</option>
                        <option value="full" @selected($lay === 'full')>Volle Breite (Tabellen &amp; Medien)</option>
                    </select>
                    <div class="space-y-1.5 pt-1 text-[12.5px] text-[#061b31]">
                        <label class="flex items-center gap-2"><input type="checkbox" name="show_title" value="1" @checked(old('show_title', $page->show_title ?? true))><span>Seitentitel anzeigen</span></label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="show_subtitle" value="1" @checked(old('show_subtitle', $page->show_subtitle ?? true))><span>Untertitel anzeigen</span></label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="show_breadcrumbs" value="1" @checked(old('show_breadcrumbs', $page->show_breadcrumbs ?? true))><span>Breadcrumbs anzeigen</span></label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="show_cover_image" value="1" @checked(old('show_cover_image', $page->show_cover_image ?? true))><span>Titelbild anzeigen</span></label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="show_toc" value="1" @checked(old('show_toc', $page->show_toc ?? false))><span>Automatisches Inhaltsverzeichnis (H2–H4)</span></label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="show_updated_at" value="1" @checked(old('show_updated_at', $page->show_updated_at ?? true))><span>Datum der letzten Aktualisierung anzeigen</span></label>
                    </div>
                </div>

                {{-- Navigationseinbindung --}}
                <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 space-y-3">
                    <h3 class="text-[13px] font-semibold text-[#061b31]">Navigationseinbindung</h3>
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Abweichender Navigationstitel (optional)</label>
                        <input type="text" name="nav_title" value="{{ old('nav_title', $page->nav_title) }}" placeholder="Standard: Seitentitel" class="obb-input w-full">
                    </div>
                    <div class="space-y-2 text-[12.5px]">
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="show_in_nav" value="1" @checked(old('show_in_nav', $currentMainNav !== null || $page->show_in_nav))>
                            <span>In Hauptnavigation aufnehmen</span>
                        </label>
                        @if ($dropdowns->isNotEmpty())
                            <div>
                                <label class="block text-[11.5px] text-[#50617a] mb-1">Optional in Dropdown-Menü einordnen:</label>
                                <select name="nav_parent_id" class="obb-input w-full">
                                    <option value="">Direkt auf oberster Ebene</option>
                                    @foreach ($dropdowns as $dd)
                                        <option value="{{ $dd->id }}" @selected((int) old('nav_parent_id', $currentMainNav?->parent_id) === $dd->id)>{{ $dd->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $currentFooterNav !== null || $page->show_in_footer))>
                            <span>In Footer-Navigation aufnehmen</span>
                        </label>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Seitenicon (optional)</label>
                        <select name="icon" class="obb-input w-full">
                            <option value="">Kein Icon</option>
                            @foreach ($iconList as $icKey)
                                <option value="{{ $icKey }}" @selected(old('icon', $page->icon) === $icKey)>{{ $icKey }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- SEO & Metadaten --}}
                <details class="rounded-[6px] bg-white border border-[#e5edf5] p-4" {{ ($page->seo_title || $page->meta_description || $page->canonical_url || ! ($page->is_indexable ?? true)) ? 'open' : '' }}>
                    <summary class="text-[13px] font-semibold text-[#061b31] cursor-pointer">SEO &amp; Metadaten</summary>
                    <div class="space-y-3 mt-3">
                        <div>
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">SEO-Titel (optional)</label>
                            <input type="text" name="seo_title" value="{{ old('seo_title', $page->seo_title) }}" maxlength="180" class="obb-input w-full">
                        </div>
                        <div>
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">Meta-Description (optional)</label>
                            <textarea name="meta_description" rows="3" maxlength="320" class="obb-input w-full">{{ old('meta_description', $page->meta_description) }}</textarea>
                        </div>
                        <div>
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">Canonical-URL (optional)</label>
                            <input type="url" name="canonical_url" value="{{ old('canonical_url', $page->canonical_url) }}" placeholder="https://…" class="obb-input w-full">
                        </div>
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[12px] font-medium text-[#50617a]">Social-Media-Vorschaubild (OG)</span>
                                <button type="button" id="cms-pick-og-btn" class="obb-btn">Wählen</button>
                            </div>
                            <div id="cms-og-preview" class="mt-2 {{ $ogMedia ? '' : 'hidden' }}">
                                <img id="cms-og-img" src="{{ $ogMedia?->url() ?? '' }}" alt="" class="max-h-24 rounded border border-[#e5edf5]">
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-[12.5px]">
                            <input type="checkbox" name="is_indexable" value="1" @checked(old('is_indexable', $page->is_indexable ?? true))>
                            <span>Suchmaschinenindexierung &amp; Sitemap erlauben</span>
                        </label>
                    </div>
                </details>

                {{-- Versionsverlauf --}}
                @if (! $isNew && auth()->user()?->canPermission('admin.pages.revisions'))
                    <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-[13px] font-semibold text-[#061b31]">Versionsverlauf</h3>
                            <a href="{{ route('acp.pages.revisions', $page) }}" class="text-[12px] text-[#00a6f4] hover:underline">Alle ansehen &amp; vergleichen ›</a>
                        </div>
                        @forelse ($revisions->take(5) as $rev)
                            <div class="text-[12px] py-1.5 border-t border-[#edf2f7] flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-medium text-[#061b31] truncate">#{{ $rev->revision_number }} · {{ $rev->change_summary ?: 'Gespeichert' }}</div>
                                    <div class="text-[11px] text-[#64748d]">{{ $rev->created_at?->format('d.m.Y H:i') }} · {{ $rev->author?->name ?? 'System' }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-[12px] text-[#64748d]">Noch keine Revisionen.</div>
                        @endforelse
                    </div>
                @endif
            </div>
        </div>
    </form>

    {{-- Media Library Picker Modal --}}
    <div id="cms-media-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
        <div class="bg-white rounded-[8px] border border-[#e5edf5] w-full max-w-3xl max-h-[82vh] flex flex-col overflow-hidden">
            <div class="px-4 py-3 border-b border-[#e5edf5] flex items-center justify-between gap-2 bg-[#f8fafd]">
                <h3 class="text-[14px] font-semibold text-[#061b31]">Aus Medienbibliothek auswählen</h3>
                <button type="button" id="cms-media-modal-close" class="obb-btn">Schließen</button>
            </div>
            <div class="p-3 border-b border-[#e5edf5] flex items-center gap-2">
                <input type="text" id="cms-media-search" placeholder="Medien durchsuchen …" class="obb-input flex-1">
                <a href="{{ route('acp.media.index') }}" target="_blank" class="obb-btn">Medienbibliothek öffnen</a>
            </div>
            <div id="cms-media-grid" class="p-4 overflow-y-auto grid grid-cols-2 sm:grid-cols-4 gap-3"></div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('cms-page-form');
            const formatInput = document.getElementById('cms-format-input');
            const contentInput = document.getElementById('cms-content-input');
            const bbcodeTextarea = document.getElementById('cms-bbcode-textarea');
            const shellEl = document.getElementById('cms-editor-shell');
            const bbcodeWrap = document.getElementById('cms-bbcode-wrap');
            const titleInput = document.getElementById('cms-title');
            const subtitleInput = document.getElementById('cms-subtitle');
            const slugInput = document.getElementById('cms-slug');
            const statusEl = document.getElementById('cms-autosave-status');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const isNew = @json($isNew);
            const autosaveUrl = @json($isNew ? '' : route('acp.pages.autosave', $page));
            const convertUrl = @json(route('acp.pages.convert-mode'));
            const mediaJsonUrl = @json(route('acp.media.json'));
            const uploadUrl = @json(route('acp.media.upload'));

            let dirty = false;
            let submitting = false;
            let autosaveTimer = null;
            let mediaCallback = null;

            const visSelect = document.getElementById('cms-visibility');
            const groupsBox = document.getElementById('cms-groups-box');
            visSelect?.addEventListener('change', () => {
                groupsBox?.classList.toggle('hidden', visSelect.value !== 'groups');
            });

            // Auto-generate slug on new pages while slug has not been manually edited
            let slugTouched = !isNew && (slugInput?.value || '') !== '';
            slugInput?.addEventListener('input', () => { slugTouched = true; dirty = true; });
            titleInput?.addEventListener('input', () => {
                dirty = true;
                if (!slugTouched && slugInput) {
                    slugInput.value = titleInput.value.toLowerCase()
                        .replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
                        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 100);
                }
                scheduleAutosave();
            });
            subtitleInput?.addEventListener('input', () => { dirty = true; scheduleAutosave(); });

            // Media Picker Modal
            const modal = document.getElementById('cms-media-modal');
            const grid = document.getElementById('cms-media-grid');
            const searchInput = document.getElementById('cms-media-search');

            async function openMediaPicker(cb) {
                mediaCallback = cb;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                await loadMedia(searchInput.value || '');
            }

            async function loadMedia(q) {
                grid.innerHTML = '<div class="col-span-full text-center text-[12.5px] text-[#64748d] py-6">Lade Medien …</div>';
                const resp = await fetch(mediaJsonUrl + '?type=all&q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
                const data = await resp.json();
                grid.innerHTML = '';
                if (!data.items || !data.items.length) {
                    grid.innerHTML = '<div class="col-span-full text-center text-[12.5px] text-[#64748d] py-6">Keine Medien gefunden.</div>';
                    return;
                }
                data.items.forEach((item) => {
                    const card = document.createElement('button');
                    card.type = 'button';
                    card.className = 'text-left rounded-[6px] border border-[#e5edf5] hover:border-[#00a6f4] overflow-hidden bg-white p-2 space-y-1.5 transition-colors';
                    card.innerHTML = item.is_image
                        ? `<img src="${item.url}" alt="${item.alt_text || ''}" class="w-full h-24 object-cover rounded bg-[#f8fafd]"><div class="text-[11.5px] font-medium text-[#061b31] truncate">${item.display_name}</div>`
                        : `<div class="w-full h-24 flex items-center justify-center rounded bg-[#f8fafd] text-[12px] font-semibold text-[#50617a]">${item.mime_type}</div><div class="text-[11.5px] font-medium text-[#061b31] truncate">${item.display_name}</div>`;
                    card.addEventListener('click', () => {
                        if (typeof mediaCallback === 'function') mediaCallback(item);
                        modal.classList.add('hidden');
                        modal.classList.remove('flex');
                    });
                    grid.appendChild(card);
                });
            }

            document.getElementById('cms-media-modal-close')?.addEventListener('click', () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            });
            searchInput?.addEventListener('input', () => loadMedia(searchInput.value));

            document.getElementById('cms-pick-cover-btn')?.addEventListener('click', () => {
                openMediaPicker((item) => {
                    document.getElementById('cms-cover-id').value = item.id;
                    document.getElementById('cms-cover-img').src = item.url;
                    document.getElementById('cms-cover-preview').classList.remove('hidden');
                    document.getElementById('cms-clear-cover-btn').classList.remove('hidden');
                    dirty = true;
                });
            });
            document.getElementById('cms-clear-cover-btn')?.addEventListener('click', () => {
                document.getElementById('cms-cover-id').value = '';
                document.getElementById('cms-cover-preview').classList.add('hidden');
                document.getElementById('cms-clear-cover-btn').classList.add('hidden');
                dirty = true;
            });
            document.getElementById('cms-pick-og-btn')?.addEventListener('click', () => {
                openMediaPicker((item) => {
                    document.getElementById('cms-og-id').value = item.id;
                    document.getElementById('cms-og-img').src = item.url;
                    document.getElementById('cms-og-preview').classList.remove('hidden');
                    dirty = true;
                });
            });

            // Initialize Tiptap Editor
            const cmsEditor = window.initAstraCmsEditor ? window.initAstraCmsEditor({
                initialHtml: @json($editorHtml),
                uploadUrl: uploadUrl,
                onOpenMediaPicker: openMediaPicker,
                onChange: () => {
                    dirty = true;
                    scheduleAutosave();
                },
            }) : null;

            document.getElementById('cms-internal-link-select')?.addEventListener('change', (e) => {
                const url = e.target.value;
                const label = e.target.options[e.target.selectedIndex]?.text || '';
                if (url && cmsEditor) {
                    cmsEditor.insertLink(url, label);
                }
                e.target.value = '';
            });

            bbcodeTextarea?.addEventListener('input', () => {
                contentInput.value = bbcodeTextarea.value;
                dirty = true;
                scheduleAutosave();
            });

            // Mode switching (HTML <-> BBCode) with lossless-compatibility warning
            async function switchMode(targetMode) {
                const currentMode = formatInput.value;
                if (currentMode === targetMode) return;
                const currentContent = currentMode === 'html' ? (cmsEditor ? cmsEditor.getHtml() : contentInput.value) : bbcodeTextarea.value;

                const sendConvert = async (confirmLossy) => {
                    const resp = await fetch(convertUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({ content: currentContent, from: currentMode, to: targetMode, confirm_lossy: confirmLossy }),
                    });
                    return { ok: resp.ok, status: resp.status, data: await resp.json() };
                };

                let res = await sendConvert(false);
                if (res.status === 409 && res.data.requires_confirmation) {
                    if (!window.confirm(res.data.message + '\n\nTrotzdem in den BBCode-Modus wechseln?')) {
                        return;
                    }
                    res = await sendConvert(true);
                }
                if (!res.ok) {
                    alert(res.data.message || 'Moduswechsel fehlgeschlagen.');
                    return;
                }

                formatInput.value = targetMode;
                contentInput.value = res.data.content;
                if (targetMode === 'html') {
                    if (cmsEditor) cmsEditor.setHtml(res.data.content);
                    shellEl.classList.remove('hidden');
                    bbcodeWrap.classList.add('hidden');
                } else {
                    bbcodeTextarea.value = res.data.content;
                    shellEl.classList.add('hidden');
                    bbcodeWrap.classList.remove('hidden');
                }
                document.getElementById('cms-mode-html').classList.toggle('bg-[#f0f9ff]', targetMode === 'html');
                document.getElementById('cms-mode-bbcode').classList.toggle('bg-[#f0f9ff]', targetMode === 'bbcode');
                dirty = true;
            }

            document.getElementById('cms-mode-html')?.addEventListener('click', () => switchMode('html'));
            document.getElementById('cms-mode-bbcode')?.addEventListener('click', () => switchMode('bbcode'));

            // Debounced server-side autosave (only for existing pages, every 4s after edit)
            function scheduleAutosave() {
                if (isNew || !autosaveUrl) return;
                clearTimeout(autosaveTimer);
                autosaveTimer = setTimeout(runAutosave, 4000);
            }

            async function runAutosave() {
                if (isNew || !autosaveUrl || submitting) return;
                const payload = {
                    title: titleInput.value.trim() || 'Entwurf',
                    subtitle: subtitleInput?.value || '',
                    content_format: formatInput.value,
                    content: formatInput.value === 'html' ? (cmsEditor ? cmsEditor.getHtml() : contentInput.value) : bbcodeTextarea.value,
                    content_version: parseInt(document.getElementById('cms-content-version')?.value || '0', 10),
                };
                if (statusEl) statusEl.textContent = 'Entwurf wird gespeichert …';
                try {
                    const resp = await fetch(autosaveUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify(payload),
                    });
                    const data = await resp.json();
                    if (resp.status === 409 && data.conflict) {
                        if (statusEl) statusEl.textContent = 'Konflikt: Seite wurde parallel geändert!';
                    } else if (resp.ok) {
                        if (statusEl) statusEl.textContent = 'Entwurf automatisch gespeichert um ' + data.saved_at;
                    }
                } catch (e) {
                    if (statusEl) statusEl.textContent = 'Automatisches Speichern fehlgeschlagen';
                }
            }

            form.addEventListener('submit', () => {
                submitting = true;
                contentInput.value = formatInput.value === 'html'
                    ? (cmsEditor ? cmsEditor.getHtml() : contentInput.value)
                    : bbcodeTextarea.value;
            });

            window.addEventListener('beforeunload', (e) => {
                if (dirty && !submitting) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        });
    </script>
@endsection
