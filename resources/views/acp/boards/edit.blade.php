@extends('layouts.acp')

@section('title', 'Forum bearbeiten: '.$board->title)

@section('content')
    <form method="POST" action="{{ route('acp.boards.update', $board) }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        {{-- Board Details Card --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="acp-mono text-[10px] uppercase tracking-[0.06em] text-[#00a6f4] font-semibold">
                        {{ $board->is_category ? 'Kategorie' : 'Forum' }} #{{ $board->id }}
                    </div>
                    <h2 class="text-[15px] font-semibold text-[#061b31] mt-0.5">{{ $board->title }}</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('acp.boards.index') }}" class="obb-btn">← Zurück</a>
                    <a href="{{ route('acp.boards.permissions', $board) }}" class="obb-btn">Erweiterte Forenrechte ›</a>
                    <button type="submit" class="acp-btn-primary">Speichern <span>›</span></button>
                </div>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Übergeordnetes Element</label>
                    <select name="parent_id" class="obb-input w-full">
                        <option value="">— Oberste Ebene —</option>
                        @foreach ($possibleParents as $p)
                            <option value="{{ $p->id }}" @selected(old('parent_id', $board->parent_id) == $p->id)>{{ $p->is_category ? '[Kategorie] ' : '' }}{{ $p->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Titel</label>
                    <input type="text" name="title" value="{{ old('title', $board->title) }}" required class="obb-input w-full">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Beschreibung</label>
                    <textarea name="description" rows="3" class="obb-input w-full">{{ old('description', $board->description) }}</textarea>
                </div>

                @if ($board->is_category)
                    <div class="md:col-span-2 rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] p-4 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="acp-cat-slug" class="block text-[12px] font-semibold text-[#061b31] mb-1">URL-Slug</label>
                                <div class="flex items-center">
                                    <span class="px-2.5 h-[36px] inline-flex items-center rounded-l-[4px] bg-[#edf2f7] border border-r-0 border-[#d4dee9] text-[12px] text-[#64748d] acp-mono">/categories/</span>
                                    <input id="acp-cat-slug" type="text" name="slug" value="{{ old('slug', $board->resolvedSlug()) }}" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" class="obb-input flex-1 !rounded-l-none acp-mono" placeholder="z. B. allgemeines">
                                </div>
                                <p class="text-[11px] text-[#64748d] mt-1">Bleibt bei einer Umbenennung stabil. Nur Kleinbuchstaben, Ziffern und Bindestriche.</p>
                                @error('slug')
                                    <p class="text-[11.5px] font-medium text-[#b42331] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex items-end pb-1">
                                <label class="inline-flex items-center gap-2 cursor-pointer text-[12.5px] font-medium text-[#061b31]">
                                    <input type="checkbox" name="show_active_threads" value="1" @checked(old('show_active_threads', $board->show_active_threads))>
                                    <span>Aktive Themen dieser Kategorie unterhalb der Forenliste anzeigen</span>
                                </label>
                            </div>
                        </div>

                        @include('acp.boards._icon-picker', [
                            'pickerId' => 'edit-category-icon-picker',
                            'selectedIcon' => old('icon', $board->icon ?? ''),
                            'showColors' => false,
                            'showUpload' => false,
                            'showPreview' => true,
                            'showAuto' => true,
                            'autoLabel' => 'Kein Icon',
                            'autoSub' => 'Kein Platz im Kategoriekopf reserviert',
                            'heading' => 'Kategorie-Icon (optional)',
                            'subheading' => 'Wähle ein optionales Icon für die Kategorie-Kopfzeile.',
                            'colSpanClass' => '',
                        ])
                    </div>
                @endif

                @if (! $board->is_category)
                    @include('acp.boards._icon-picker', [
                        'pickerId' => 'edit-board-icon-picker',
                        'selectedIcon' => old('icon', $board->icon ?? ''),
                        'selectedColor' => old('icon_color', $board->icon_color ?? ''),
                        'hasCustomIcon' => $board->hasCustomIcon(),
                        'previewSvg' => $board->renderIconSvg('w-5 h-5'),
                    ])
                @endif

                @if ($prefixesEnabled)
                    <div id="edit-board-prefixes-wrap" class="md:col-span-2 rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] p-4" style="{{ old('is_category', $board->is_category) ? 'display:none;' : '' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <label class="text-[12.5px] font-semibold text-[#061b31]">Themen-Präfixe für dieses Forum</label>
                            <span class="px-2 py-0.5 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] acp-mono text-[10px] font-semibold uppercase">Modul aktiv</span>
                        </div>
                        <textarea name="thread_prefixes" rows="2" placeholder="z. B. Info, Frage, Suche, Biete, Gelöst" class="obb-input w-full bg-white">{{ old('thread_prefixes', $board->thread_prefixes) }}</textarea>
                        <p class="mt-1.5 text-[11.5px] text-[#64748d]">
                            Kommagetrennt oder ein Präfix pro Zeile eingeben (ohne eckige Klammern). Bleibt das Feld leer, wird in diesem Forum keine Präfix-Auswahl angezeigt.
                        </p>
                        @php
                            $previewPrefixes = $board->availablePrefixes();
                            $colorPresets = \App\Support\PrefixPalette::presets();
                        @endphp
                        @if ($previewPrefixes !== [])
                            <div class="mt-3 pt-3 border-t border-dashed border-[#e5edf5] space-y-2">
                                <div class="text-[11.5px] font-semibold text-[#50617a]">Farben der aktiven Präfixe:</div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                    @foreach ($previewPrefixes as $pref)
                                        @php $activeColorKey = \App\Support\PrefixPalette::resolveColorKey($pref, $board); @endphp
                                        <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-[5px] bg-white border border-[#e5edf5]">
                                            <span class="text-[12px] font-medium text-[#061b31] truncate">{{ $pref }}</span>
                                            <select name="prefix_colors[{{ $pref }}]" class="obb-input !py-1 !px-2 !text-[11.5px] w-28">
                                                @foreach ($colorPresets as $cKey => $cMeta)
                                                    <option value="{{ $cKey }}" @selected($activeColorKey === $cKey)>{{ $cMeta['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Externer Link (optional)</label>
                    <input type="url" name="external_url" value="{{ old('external_url', $board->external_url) }}" placeholder="https://…" class="obb-input w-full">
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Sortierung</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $board->sort_order) }}" class="obb-input w-28 acp-mono">
                </div>

                <div class="md:col-span-2 pt-3 border-t border-dashed border-[#e5edf5] flex flex-wrap gap-x-5 gap-y-2.5 text-[12.5px] text-[#273951]">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="is_category" value="1" @checked(old('is_category', $board->is_category)) onchange="const w = document.getElementById('edit-board-prefixes-wrap'); if (w) w.style.display = this.checked ? 'none' : '';">
                        <span>Kategorie</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="is_closed" value="1" @checked($board->is_closed)> Geschlossen</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="is_hidden" value="1" @checked($board->is_hidden)> Versteckt</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="count_user_posts" value="1" @checked($board->count_user_posts)> Beiträge zählen</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="allow_best_answer" value="1" @checked(old('allow_best_answer', $board->allow_best_answer))> Gelöste Themen / Beste Antwort</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="allow_bbcode" value="1" @checked($board->allow_bbcode)> BBCode</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="allow_smilies" value="1" @checked($board->allow_smilies)> Smilies</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="allow_attachments" value="1" @checked($board->allow_attachments)> Anhänge</label>
                </div>

                @if (! $board->is_category)
                    <div class="md:col-span-2 pt-3 border-t border-dashed border-[#e5edf5]">
                        <label for="board-thread-template" class="block text-[12.5px] font-semibold text-[#061b31] mb-1">
                            Themenvorlage für neue Themen <span class="font-normal text-[#64748d]">(optional)</span>
                        </label>
                        <textarea
                            id="board-thread-template"
                            name="thread_template"
                            rows="5"
                            placeholder="Beispiel:&#10;[b]Fehlerbeschreibung:[/b]&#10;&#10;[b]Version / Umgebung:[/b]&#10;&#10;[b]Schritte zur Reproduktion:[/b]&#10;&#10;[b]Erwartetes Verhalten:[/b]"
                            class="obb-input w-full bg-white text-[13px] leading-relaxed"
                        >{{ old('thread_template', $board->thread_template) }}</textarea>
                        <p class="mt-1 text-[11.5px] text-[#64748d]">
                            Wird beim Erstellen eines neuen Themas in diesem Forum einmalig als Starttext vorausgefüllt (überschreibt niemals vorhandene Entwürfe).
                        </p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Board-specific Group Permissions Card --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-[14px] font-semibold text-[#061b31]">Forenspezifische Gruppenrechte (Schnellauswahl)</h3>
                    <p class="text-[12px] text-[#64748d] mt-0.5">Überschreibt bei Bedarf die Standard-Rechte der jeweiligen Benutzergruppe. Für alle granularen Rechte inkl. Vererbungsanzeige nutze die erweiterten Forenrechte.</p>
                </div>
                <a href="{{ route('acp.boards.permissions', $board) }}" class="obb-btn">Erweiterte Forenrechte ›</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10.5px] uppercase tracking-[0.05em] text-[#64748d]">
                            <th class="px-5 py-2.5">Benutzergruppe</th>
                            <th class="px-4 py-2.5 text-center w-44">Forum sehen</th>
                            <th class="px-4 py-2.5 text-center w-44">Themen starten</th>
                            <th class="px-5 py-2.5 text-center w-44">Antworten</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @foreach ($groups as $g)
                            @php $perm = $permissions->get($g->id); @endphp
                            <tr class="hover:bg-[#f8fafd] transition-colors">
                                <td class="px-5 py-2.5 text-[13px] font-semibold" style="color: {{ $g->badge_color }}">{{ $g->title }}</td>
                                @foreach (['can_view', 'can_start_thread', 'can_reply'] as $col)
                                    @php
                                        $val = $perm?->{$col};
                                        $sel = $val === null ? '' : ($val ? '1' : '0');
                                    @endphp
                                    <td class="px-4 py-2.5 text-center">
                                        <select name="group_permissions[{{ $g->id }}][{{ $col }}]" class="obb-input text-[12px] w-36">
                                            <option value="" @selected($sel === '')>Standard</option>
                                            <option value="1" @selected($sel === '1')>Erlaubt</option>
                                            <option value="0" @selected($sel === '0')>Verweigert</option>
                                        </select>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-end gap-2">
                <a href="{{ route('acp.boards.index') }}" class="obb-btn">Abbrechen</a>
                <button type="submit" class="acp-btn-primary">Änderungen speichern <span>›</span></button>
            </div>
        </div>
    </form>

    {{-- Copy Permissions from another Board + Duplicate Configuration --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <form method="POST" action="{{ route('acp.boards.copy-permissions', $board) }}" class="rounded-[6px] bg-white border border-[#e5edf5] p-5 space-y-3" onsubmit="return confirm('Rechte aus dem gewählten Forum wirklich übernehmen?')">
            @csrf
            <div>
                <h3 class="text-[14px] font-semibold text-[#061b31]">Rechte von anderem Forum übernehmen</h3>
                <p class="text-[12px] text-[#64748d] mt-0.5">Kopiert forenspezifische Gruppenrechte &amp; granulare Überschreibungen aus einem anderen Forum.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <select name="source_board_id" required class="obb-input w-full">
                    <option value="">— Quell-Forum wählen —</option>
                    @foreach ($possibleParents as $pb)
                        <option value="{{ $pb->id }}">{{ $pb->title }}</option>
                    @endforeach
                </select>
                <select name="mode" class="obb-input w-full">
                    <option value="replace">Vorhandene Rechte ersetzen</option>
                    <option value="merge">Nur fehlende Rechte ergänzen (Merge)</option>
                </select>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="acp-btn-secondary">Rechte übernehmen</button>
            </div>
        </form>

        <div class="rounded-[6px] bg-white border border-[#e5edf5] p-5 flex flex-col justify-between gap-3">
            <div>
                <h3 class="text-[14px] font-semibold text-[#061b31]">Schnellaktionen</h3>
                <p class="text-[12px] text-[#64748d] mt-0.5">Duplizieren kopiert ausschließlich die Forum-Konfiguration und Rechte — niemals Themen, Beiträge oder Anhänge.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('acp.boards.toggle-closed', $board) }}" class="inline">
                    @csrf
                    <button type="submit" class="acp-btn-secondary">{{ $board->is_closed ? 'Forum öffnen' : 'Forum schließen' }}</button>
                </form>
                <form method="POST" action="{{ route('acp.boards.duplicate', $board) }}" class="inline">
                    @csrf
                    <button type="submit" class="acp-btn-secondary">Konfiguration duplizieren</button>
                </form>
            </div>
        </div>
    </div>
@endsection
