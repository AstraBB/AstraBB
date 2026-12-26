@extends('layouts.astra')

@section('title', 'Bearbeitungshistorie – '.$thread->title)

@section('ov1_fullbleed')
    <x-page-header
        title="Bearbeitungshistorie"
        :subtitle="'Beitrag von '.($post->user?->name ?? 'Gelöschter Benutzer').' in „'.$thread->title.'“'"
        :breadcrumbs="\App\Support\BreadcrumbBuilder::forThreadSubpage($thread, auth()->user())"
    >
        <x-slot:actions>
            <a href="{{ $post->permalinkUrl() }}" class="ov1-btn-secondary ov1-btn-sm">← Zurück zum Beitrag</a>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-4">
        <section class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-[#061b31]">Aktuelle Version</span>
                <span class="text-[12px] text-[#64748d]">
                    @if ($post->edited_at)
                        Zuletzt bearbeitet am {{ $post->edited_at->format('d.m.Y H:i') }}
                        @if ($post->editedBy) von {{ $post->editedBy->name }} @endif
                        @if ($post->edit_reason) · Grund: {{ $post->edit_reason }} @endif
                    @else
                        Erstellt am {{ $post->created_at->format('d.m.Y H:i') }}
                    @endif
                </span>
            </div>
            <div class="p-5 text-[14px] leading-relaxed text-[#061b31] whitespace-pre-wrap break-words">{{ $post->body }}</div>
        </section>

        @forelse ($revisions as $rev)
            <section class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="px-5 py-3 bg-[#fcfdff] border-b border-dashed border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[12.5px] font-semibold text-[#50617a]">Frühere Version</span>
                    <span class="text-[12px] text-[#64748d]">
                        Gespeichert am {{ $rev->created_at->format('d.m.Y H:i') }}
                        @if ($rev->editor) · Bearbeiter: {{ $rev->editor->name }} @endif
                        @if ($rev->edit_reason) · Grund: {{ $rev->edit_reason }} @endif
                    </span>
                </div>
                <div class="p-5 text-[13.5px] leading-relaxed text-[#50617a] whitespace-pre-wrap break-words bg-[#fcfdff]">{{ $rev->old_body }}</div>
            </section>
        @empty
            <div class="rounded-[8px] bg-white border border-[#e5edf5]">
                <x-empty-state
                    icon="inbox"
                    title="Keine früheren Versionen vorhanden"
                    description="Für diesen Beitrag wurden bisher keine früheren Textversionen archiviert."
                />
            </div>
        @endforelse
    </div>
@endsection

@section('content')
    <div class="space-y-4">
        <h1 class="text-[20px] font-semibold">Bearbeitungshistorie</h1>
        <a href="{{ $post->permalinkUrl() }}" class="obb-btn">← Zurück zum Beitrag</a>
        <div class="p-4 bg-white border border-[#e5edf5] rounded-[6px] whitespace-pre-wrap">{{ $post->body }}</div>
        @foreach ($revisions as $rev)
            <div class="p-4 bg-[#f8fafd] border border-[#e5edf5] rounded-[6px]">
                <div class="text-[12px] text-[#64748d] mb-2">{{ $rev->created_at->format('d.m.Y H:i') }} @if ($rev->editor) · {{ $rev->editor->name }} @endif</div>
                <div class="whitespace-pre-wrap">{{ $rev->old_body }}</div>
            </div>
        @endforeach
    </div>
@endsection
