@extends('layouts.acp')

@php $isEdit = $rank->exists; @endphp

@section('title', $isEdit ? 'Benutzerrang bearbeiten' : 'Neuen Benutzerrang anlegen')

@section('content')
    <form
        method="POST"
        action="{{ $isEdit ? route('acp.ranks.update', $rank) : route('acp.ranks.store') }}"
        class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden max-w-3xl"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[14.5px] font-semibold text-[#061b31]">
                    {{ $isEdit ? 'Benutzerrang bearbeiten: '.$rank->title : 'Neuen Benutzerrang anlegen' }}
                </h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Bestimme Titel, Beitragsschwelle, optionale Gruppenbindung und Sterne bzw. Ranggrafik.</p>
            </div>
            <a href="{{ route('acp.ranks.index') }}" class="obb-btn">‹ Zur Rangliste</a>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label for="rank-title" class="block text-[12px] font-medium text-[#50617a] mb-1">Rangtitel *</label>
                <input id="rank-title" type="text" name="title" value="{{ old('title', $rank->title) }}" required maxlength="64" placeholder="z. B. Stammgast / Foren-Legende" class="obb-input w-full">
                @error('title') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="rank-min-posts" class="block text-[12px] font-medium text-[#50617a] mb-1">Ab Beiträgen *</label>
                <input id="rank-min-posts" type="number" name="min_posts" value="{{ old('min_posts', $rank->min_posts ?? 0) }}" min="0" required class="obb-input w-full acp-mono">
                @error('min_posts') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="rank-stars" class="block text-[12px] font-medium text-[#50617a] mb-1">Sterne / Wiederholungen (1–10) *</label>
                <input id="rank-stars" type="number" name="stars" value="{{ old('stars', $rank->stars ?? 1) }}" min="1" max="10" required class="obb-input w-full acp-mono">
                @error('stars') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <label for="rank-group" class="block text-[12px] font-medium text-[#50617a] mb-1">Gruppenbindung (optional)</label>
                <select id="rank-group" name="user_group_id" class="obb-input w-full">
                    <option value="">— Keine (automatisch nach Beitragszahl) —</option>
                    @foreach ($groups as $g)
                        <option value="{{ $g->id }}" @selected((string) old('user_group_id', $rank->user_group_id) === (string) $g->id)>{{ $g->title }}</option>
                    @endforeach
                </select>
                @error('user_group_id') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2 pt-2 border-t border-dashed border-[#e5edf5]">
                <x-acp-media-picker
                    inputId="rank-icon-path"
                    name="icon_path"
                    :value="old('icon_path', $rank->icon_path ?? '')"
                    label="Eigene Ranggrafik (optional)"
                    placeholder="z. B. /media/... oder images/ranks/star.svg"
                    previewAlt="Ranggrafik Vorschau"
                />
                @error('icon_path') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-end gap-2">
            <a href="{{ route('acp.ranks.index') }}" class="acp-btn-secondary">Abbrechen</a>
            <button type="submit" class="acp-btn-primary">{{ $isEdit ? 'Änderungen speichern' : 'Rang anlegen' }}</button>
        </div>
    </form>
@endsection
