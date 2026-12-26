@extends('layouts.acp')

@php $isEdit = $smiley->exists; @endphp

@section('title', $isEdit ? 'Smiley bearbeiten' : 'Neuen Smiley anlegen')

@section('content')
    <form
        method="POST"
        action="{{ $isEdit ? route('acp.smilies.update', $smiley) : route('acp.smilies.store') }}"
        class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden max-w-3xl"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[14.5px] font-semibold text-[#061b31]">
                    {{ $isEdit ? 'Smiley bearbeiten: '.$smiley->title : 'Neuen Smiley anlegen' }}
                </h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Code, Titel, Kategorie, Fallback-Symbol oder eigene Grafik festlegen.</p>
            </div>
            <a href="{{ route('acp.smilies.index') }}" class="obb-btn">‹ Zur Smiley-Liste</a>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="smiley-code" class="block text-[12px] font-medium text-[#50617a] mb-1">Smiley-Code *</label>
                <input id="smiley-code" type="text" name="code" value="{{ old('code', $smiley->code) }}" required maxlength="32" placeholder="z. B. :wink:" class="obb-input w-full acp-mono">
                @error('code') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="smiley-title" class="block text-[12px] font-medium text-[#50617a] mb-1">Titel *</label>
                <input id="smiley-title" type="text" name="title" value="{{ old('title', $smiley->title) }}" required maxlength="64" placeholder="z. B. Zwinkern" class="obb-input w-full">
                @error('title') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="smiley-category" class="block text-[12px] font-medium text-[#50617a] mb-1">Kategorie</label>
                <input id="smiley-category" type="text" name="category" value="{{ old('category', $smiley->category ?? 'Standard') }}" maxlength="40" class="obb-input w-full">
            </div>

            <div>
                <label for="smiley-glyph" class="block text-[12px] font-medium text-[#50617a] mb-1">Fallback-Symbol</label>
                <input id="smiley-glyph" type="text" name="fallback_glyph" value="{{ old('fallback_glyph', $smiley->fallback_glyph ?? '🙂') }}" maxlength="16" class="obb-input w-full">
            </div>

            <div class="md:col-span-2 pt-2 border-t border-dashed border-[#e5edf5]">
                <x-acp-media-picker
                    inputId="smiley-image-path"
                    name="image_path"
                    :value="old('image_path', $smiley->image_path ?? '')"
                    label="Eigene Smiley-Grafik (optional)"
                    placeholder="z. B. /media/... oder images/smilies/smile.gif"
                    previewAlt="Smiley Vorschau"
                />
                @error('image_path') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2 pt-2 border-t border-dashed border-[#e5edf5]">
                <label class="inline-flex items-center gap-2 text-[12.5px] text-[#061b31] cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $smiley->is_active ?? true))>
                    <span>Smiley ist aktiv (im Editor &amp; beim Rendern verfügbar)</span>
                </label>
            </div>
        </div>

        <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-end gap-2">
            <a href="{{ route('acp.smilies.index') }}" class="acp-btn-secondary">Abbrechen</a>
            <button type="submit" class="acp-btn-primary">{{ $isEdit ? 'Änderungen speichern' : 'Smiley speichern' }}</button>
        </div>
    </form>
@endsection
