@extends('layouts.acp')

@php
    $isEdit = $field->exists;
    $selectedType = old('type', $field->type ?? 'text');
@endphp

@section('title', $isEdit ? 'Profilfeld bearbeiten' : 'Neues Profilfeld anlegen')

@section('content')
    <form
        method="POST"
        action="{{ $isEdit ? route('acp.profile-fields.update', $field) : route('acp.profile-fields.store') }}"
        class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden max-w-3xl"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[14.5px] font-semibold text-[#061b31]">
                    {{ $isEdit ? 'Profilfeld bearbeiten: '.$field->name : 'Neues Profilfeld anlegen' }}
                </h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Konfiguriere Name, Eingabetyp, Sichtbarkeit und optionale Auswahlwerte.</p>
            </div>
            <a href="{{ route('acp.profile-fields.index') }}" class="obb-btn">‹ Zu den Profilfeldern</a>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="pf-name" class="block text-[12px] font-medium text-[#50617a] mb-1">Feldname *</label>
                <input id="pf-name" type="text" name="name" value="{{ old('name', $field->name) }}" required maxlength="80" placeholder="z. B. Discord-Tag, GitHub, Lieblingsspiel" class="obb-input w-full">
                @error('name') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="pf-type" class="block text-[12px] font-medium text-[#50617a] mb-1">Feldtyp *</label>
                <select id="pf-type" name="type" class="obb-input w-full">
                    <option value="text" @selected($selectedType === 'text')>Textzeile</option>
                    <option value="url" @selected($selectedType === 'url')>Web-Link (URL)</option>
                    <option value="textarea" @selected($selectedType === 'textarea')>Mehrzeiliger Text</option>
                    <option value="select" @selected($selectedType === 'select')>Auswahlmenü</option>
                </select>
                @error('type') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <label for="pf-placeholder" class="block text-[12px] font-medium text-[#50617a] mb-1">Platzhalter (optional)</label>
                <input id="pf-placeholder" type="text" name="placeholder" value="{{ old('placeholder', $field->placeholder) }}" maxlength="120" placeholder="z. B. https://github.com/…" class="obb-input w-full">
                @error('placeholder') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>

            <div id="pf-options-wrap" class="md:col-span-2 {{ $selectedType === 'select' ? '' : 'hidden' }}">
                <label for="pf-options" class="block text-[12px] font-medium text-[#50617a] mb-1">Auswahloptionen (kommagetrennt)</label>
                <input id="pf-options" type="text" name="options" value="{{ old('options', $field->options) }}" maxlength="1000" placeholder="z. B. PC, PlayStation, Xbox, Nintendo" class="obb-input w-full">
                <p class="mt-1 text-[11px] text-[#64748d]">Nur für den Feldtyp „Auswahlmenü“ relevant.</p>
                @error('options') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2 pt-2 border-t border-dashed border-[#e5edf5] flex flex-wrap gap-6">
                <label class="inline-flex items-center gap-2 text-[12.5px] text-[#061b31] cursor-pointer">
                    <input type="checkbox" name="show_in_postbit" value="1" @checked(old('show_in_postbit', $field->show_in_postbit))>
                    <span>Auch neben Forenbeiträgen anzeigen</span>
                </label>

                @if ($isEdit)
                    <label class="inline-flex items-center gap-2 text-[12.5px] text-[#061b31] cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $field->is_active))>
                        <span>Profilfeld ist aktiv</span>
                    </label>
                @endif
            </div>
        </div>

        <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-end gap-2">
            <a href="{{ route('acp.profile-fields.index') }}" class="acp-btn-secondary">Abbrechen</a>
            <button type="submit" class="acp-btn-primary">{{ $isEdit ? 'Änderungen speichern' : 'Profilfeld anlegen' }}</button>
        </div>
    </form>

    <script>
    (function () {
        var typeSel = document.getElementById('pf-type');
        var optWrap = document.getElementById('pf-options-wrap');
        if (!typeSel || !optWrap) return;
        function sync() {
            optWrap.classList.toggle('hidden', typeSel.value !== 'select');
        }
        typeSel.addEventListener('change', sync);
        sync();
    })();
    </script>
@endsection
