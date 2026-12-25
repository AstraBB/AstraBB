@extends('layouts.astra')

@section('title', 'Neue PN schreiben – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Neue Private Nachricht"
        subtitle="Sende eine direkte Nachricht an ein anderes Community-Mitglied."
    >
        <x-slot:actions>
            <a href="{{ route('pm.index') }}" class="ov1-btn-secondary ov1-btn-md">← Zurück zur PN-Box</a>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('pm.store') }}" class="nv-panel overflow-hidden">
        @csrf
        <div class="p-5 sm:p-6 space-y-4">
            <div>
                <label for="pm-recipient" class="block text-[13px] font-semibold text-[var(--nv-ink)] mb-1.5">Empfänger</label>
                <input id="pm-recipient" type="text" name="recipient" value="{{ old('recipient', $to) }}" required placeholder="Benutzername…" class="obb-input w-full">
            </div>
            <div>
                <label for="pm-subject" class="block text-[13px] font-semibold text-[var(--nv-ink)] mb-1.5">Betreff</label>
                <input id="pm-subject" type="text" name="subject" value="{{ old('subject', $subject) }}" required class="obb-input w-full">
            </div>
            <div>
                <label for="pm-body" class="block text-[13px] font-semibold text-[var(--nv-ink)] mb-1.5">Nachricht</label>
                @include('partials.bbcode-toolbar', ['textareaId' => 'pm-body', 'showPreview' => true])
                <textarea id="pm-body" name="body" rows="8" required class="obb-input w-full leading-relaxed">{{ old('body', $body) }}</textarea>
            </div>
        </div>
        <div class="px-5 sm:px-6 py-3.5 bg-[var(--nv-surface-alt)] border-t border-[var(--nv-rule)] flex items-center justify-end gap-2.5">
            <a href="{{ route('pm.index') }}" class="ov1-btn-secondary ov1-btn-md">Abbrechen</a>
            <button type="submit" class="ov1-btn-primary ov1-btn-md">Nachricht senden</button>
        </div>
    </form>
@endsection
