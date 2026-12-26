@extends('layouts.acp')

@section('title', 'Neuen Style anlegen oder importieren')

@section('content')
    <div class="space-y-5">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[12.5px] text-[#64748d]">Erstelle einen neuen Style auf Basis der Standard-Variablen oder importiere eine exportierte Style-JSON-Datei.</p>
            <a href="{{ route('acp.styles.index') }}" class="obb-btn shrink-0">‹ Zur Style-Liste</a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            {{-- Create New Style --}}
            <form method="POST" action="{{ route('acp.styles.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden flex flex-col justify-between">
                @csrf
                <div>
                    <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                        <h2 class="text-[14px] font-semibold text-[#061b31]">Neuen Style anlegen</h2>
                    </div>
                    <div class="p-5 space-y-4">
                        <div>
                            <label for="style-create-name" class="block text-[12px] font-medium text-[#50617a] mb-1">Style-Name *</label>
                            <input id="style-create-name" type="text" name="name" value="{{ old('name') }}" required maxlength="80" placeholder="z. B. Mein Custom Style" class="obb-input w-full">
                            @error('name') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <x-acp-media-picker
                                inputId="style-create-logo"
                                name="logo_path"
                                :value="old('logo_path', '')"
                                label="Logo-Grafik (optional)"
                                placeholder="z. B. /media/... oder images/logo.png"
                                previewAlt="Style Logo Vorschau"
                            />
                            @error('logo_path') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="style-create-icons" class="block text-[12px] font-medium text-[#50617a] mb-1">Icon-Pack Ordner</label>
                            <input id="style-create-icons" type="text" name="icon_pack_dir" value="{{ old('icon_pack_dir', 'images/icons/default') }}" class="obb-input w-full acp-mono">
                        </div>
                    </div>
                </div>
                <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-end gap-2">
                    <a href="{{ route('acp.styles.index') }}" class="acp-btn-secondary">Abbrechen</a>
                    <button type="submit" class="acp-btn-primary">Style erstellen</button>
                </div>
            </form>

            {{-- Import Style (.json) --}}
            <form method="POST" action="{{ route('acp.styles.import') }}" enctype="multipart/form-data" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden flex flex-col justify-between">
                @csrf
                <div>
                    <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                        <h2 class="text-[14px] font-semibold text-[#061b31]">Style importieren (.json)</h2>
                    </div>
                    <div class="p-5 space-y-4">
                        <div>
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">JSON-Datei hochladen</label>
                            <x-file-input name="style_file" accept=".json,application/json" />
                            @error('style_file') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="style-import-json" class="block text-[12px] font-medium text-[#50617a] mb-1">Oder JSON direkt einfügen</label>
                            <textarea id="style-import-json" name="style_json" rows="5" placeholder='{"name": "Mein Style", "css_vars": {...}}' class="obb-input w-full acp-mono !text-[11.5px]">{{ old('style_json') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-end gap-2">
                    <a href="{{ route('acp.styles.index') }}" class="acp-btn-secondary">Abbrechen</a>
                    <button type="submit" class="acp-btn-primary">Style importieren</button>
                </div>
            </form>
        </div>
    </div>
@endsection
