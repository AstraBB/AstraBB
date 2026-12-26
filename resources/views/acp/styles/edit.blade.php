@extends('layouts.acp')

@section('title', 'Style bearbeiten: '.$style->name)

@section('content')
    @php
        $vars = $style->resolvedVars();
        $bgs = $style->resolvedBgImages();
        $templatePacks = \App\Models\Style::availableTemplatePacks();
        $currentPack = $vars['template_pack'] ?? '';
        $widthOptions = [
            '100%' => '100% (Fluid / volle Bildschirmbreite)',
            '95%' => '95% (Fluid mit Rand)',
            '1400px' => '1400px (Fixed – sehr breit)',
            '1350px' => '1350px (Fixed – optimal für große Monitore)',
            '1260px' => '1260px (Fixed – breit)',
            '1160px' => '1160px (Fixed – ausgewogen)',
            '1060px' => '1060px (Fixed – klassisch kompakt)',
            '960px' => '960px (Fixed – Retro-Schmal)',
        ];
        $bgLabels = [
            'page_bg' => 'Seiten-Hintergrundbild (body)',
            'header_bg' => 'Header-Hintergrundbild (.obb-header-bg)',
            'tabletitle_bg' => 'tabletitle Balken-Grafik (.obb-tabletitle)',
            'tablecat_bg' => 'tablecat Kategorie-Grafik (.obb-tablecat)',
        ];
        $colorLabels = [
            'page_bg' => 'Äußerer Seitenhintergrund',
            'content_bg' => 'Innerer Foren-Hintergrund',
            'surface_bg' => 'Boxen- & Zitat-Hintergrund',
            'text_color' => 'Standard-Textfarbe',
            'link_color' => 'Link-Farbe',
            'link_hover' => 'Link-Hover-Farbe',
            'border_outer' => 'Tabellen-Außenrahmen',
            'border_inner' => 'Tabellen-Zellenrahmen',
            'tabletitle_from' => 'tabletitle Verlauf oben',
            'tabletitle_mid' => 'tabletitle Verlauf Mitte',
            'tabletitle_to' => 'tabletitle Verlauf unten',
            'tabletitle_text' => 'tabletitle Textfarbe',
            'tablecat_from' => 'tablecat Verlauf oben',
            'tablecat_to' => 'tablecat Verlauf unten',
            'tablecat_text' => 'tablecat Textfarbe',
            'tablea_bg' => 'Zeile A (tablea)',
            'tableb_bg' => 'Zeile B (tableb)',
            'header_from' => 'Header-Hintergrundfarbe',
            'btn_from' => 'Button Verlauf oben',
            'btn_mid' => 'Button Verlauf Mitte',
            'btn_to' => 'Button Verlauf unten',
            'btn_text' => 'Button Textfarbe',
            'btn_border' => 'Button Rahmenfarbe',
            'input_bg' => 'Eingabefeld Hintergrund',
            'input_text' => 'Eingabefeld Textfarbe',
        ];
    @endphp

    <form method="POST" action="{{ route('acp.styles.update', $style) }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        {{-- Basic Settings & Template Pack --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="acp-mono text-[10px] uppercase tracking-[0.06em] text-[#00a6f4] font-semibold">
                        Style #{{ $style->id }} {{ $style->is_default ? '· Standard-Design' : '' }}
                    </div>
                    <h2 class="text-[15px] font-semibold text-[#061b31] mt-0.5">{{ $style->name }}</h2>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('acp.styles.export', $style) }}" class="obb-btn">JSON exportieren</a>
                    <a href="{{ route('acp.styles.index') }}" class="obb-btn">← Zurück</a>
                    <button type="submit" class="acp-btn-primary">Style speichern <span>›</span></button>
                </div>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Style-Name</label>
                    <input type="text" name="name" value="{{ old('name', $style->name) }}" required class="obb-input w-full">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Template-Pack (Überschreibungen)</label>
                    <select name="css_vars[template_pack]" class="obb-input w-full">
                        <option value="" @selected($currentPack === '')>Standard-Templates (keine Überschreibung)</option>
                        @foreach ($templatePacks as $packKey => $packInfo)
                            <option value="{{ $packKey }}" @selected($currentPack === $packKey)>
                                {{ $packInfo['name'] }} ({{ $packInfo['count'] }} {{ $packInfo['count'] === 1 ? 'Template' : 'Templates' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                @php $currentLogoUrl = $style->resolvedLogoUrl(); @endphp
                <div class="md:col-span-2 rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] p-4 space-y-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-[12.5px] font-semibold text-[#061b31]">Logo-Grafik (Medienbibliothek, Upload oder Text-Fallback)</div>
                            <div class="text-[11.5px] text-[#64748d]">Wähle ein Bild aus der Medienbibliothek, lade eine neue Grafik hoch (PNG, SVG, WebP, JPG, max. 2 MB) oder lasse das Feld leer für den Forennamen als Text.</div>
                        </div>
                        @if ($currentLogoUrl)
                            <div class="px-3 py-1.5 rounded-[5px] bg-white border border-[#e5edf5]">
                                <img src="{{ $currentLogoUrl }}" alt="{{ $style->name }} Logo" class="h-8 w-auto max-w-[180px] object-contain block">
                            </div>
                        @else
                            <span class="px-2.5 py-1 rounded-[4px] bg-white border border-[#e5edf5] text-[11.5px] text-[#64748d]">Aktuell: Forenname als Text</span>
                        @endif
                    </div>

                    <x-acp-media-picker
                        inputId="style-edit-logo-path"
                        name="logo_path"
                        :value="old('logo_path', $style->logo_path ?? '')"
                        label="Logo aus Medienbibliothek oder sicherem lokalem Pfad"
                        placeholder="z. B. /media/... oder images/astrabb-logo.png"
                        previewAlt="{{ $style->name }} Logo Vorschau"
                    />
                    @error('logo_path') <p class="text-[12px] text-[#be123c]">{{ $message }}</p> @enderror

                    <div class="pt-2 border-t border-dashed border-[#e5edf5]">
                        <label class="block text-[11.5px] font-medium text-[#50617a] mb-1">Alternativ neue Logo-Grafik direkt hochladen</label>
                        <x-file-input name="logo_file" accept=".png,.jpg,.jpeg,.gif,.webp,.svg,image/*" />
                        @error('logo_file') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                    </div>

                    @if ($style->logo_path)
                        <label class="inline-flex items-center gap-2 text-[12px] text-[#be123c] font-medium cursor-pointer">
                            <input type="checkbox" name="remove_logo" value="1">
                            <span>Logo-Grafik entfernen (stattdessen Forennamen als Text anzeigen)</span>
                        </label>
                    @endif
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Icon-Pack Ordner (in public/)</label>
                    <input type="text" name="icon_pack_dir" value="{{ old('icon_pack_dir', $style->icon_pack_dir) }}" class="obb-input w-full acp-mono">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Äußere Foren-Box Breite</label>
                    <select name="css_vars[shell_max_width]" class="obb-input w-full">
                        @foreach ($widthOptions as $wVal => $wLabel)
                            <option value="{{ $wVal }}" @selected(($vars['shell_max_width'] ?? '100%') === $wVal)>{{ $wLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Innere Foren-/Tabellenbreite</label>
                    <select name="css_vars[content_max_width]" class="obb-input w-full">
                        @foreach ($widthOptions as $wVal => $wLabel)
                            <option value="{{ $wVal }}" @selected(($vars['content_max_width'] ?? '1160px') === $wVal)>{{ $wLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2 pt-2 border-t border-dashed border-[#e5edf5]">
                    <label class="inline-flex items-center gap-2 text-[12.5px] text-[#273951] cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked($style->is_active) @disabled($style->is_default)>
                        <span>Für Benutzer im Style-Switcher wählbar {{ $style->is_default ? '(Standard-Style ist immer aktiv)' : '' }}</span>
                    </label>
                </div>
            </div>
        </div>

        {{-- Color Palette Grid --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                <h3 class="text-[14px] font-semibold text-[#061b31]">Farbschema (AstraBB CSS-Variablen)</h3>
            </div>
            <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($colorLabels as $key => $label)
                    <div class="flex items-center justify-between gap-3 rounded-[6px] border border-[#e5edf5] bg-[#fcfdff] px-3 py-2">
                        <span class="text-[12px] font-medium text-[#273951] truncate">{{ $label }}</span>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="acp-mono text-[10.5px] text-[#64748d]">{{ $vars[$key] ?? '' }}</span>
                            <input type="color" name="css_vars[{{ $key }}]" value="{{ $vars[$key] ?? '#ffffff' }}" class="w-7 h-7 rounded-[4px] border border-[#d4dee9] bg-white p-0.5 cursor-pointer">
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Background Images & Custom CSS --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                <h3 class="text-[14px] font-semibold text-[#061b31]">Hintergrundgrafiken &amp; Custom CSS</h3>
            </div>
            <div class="p-5 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($bgLabels as $bgKey => $bgLabel)
                        <div>
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">{{ $bgLabel }}</label>
                            <input type="text" name="bg_images[{{ $bgKey }}]" value="{{ old('bg_images.'.$bgKey, $bgs[$bgKey] ?? '') }}" placeholder="Leer lassen für CSS-Farbverlauf" class="obb-input w-full acp-mono">
                        </div>
                    @endforeach
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Custom CSS (optional)</label>
                    <textarea name="custom_css" rows="8" placeholder="/* Eigene CSS-Regeln für diesen Style */" class="obb-input w-full acp-mono text-[12px]">{{ old('custom_css', $style->custom_css) }}</textarea>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-end gap-2">
                <a href="{{ route('acp.styles.index') }}" class="obb-btn">Abbrechen</a>
                <button type="submit" class="acp-btn-primary">Style speichern <span>›</span></button>
            </div>
        </div>
    </form>
@endsection
