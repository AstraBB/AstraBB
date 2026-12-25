@extends('layouts.acp')

@section('title', 'Seite bearbeiten: '.$page->title)

@section('content')
    <form method="POST" action="{{ route('acp.pages.update', $page) }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        @csrf
        @method('PUT')

        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="acp-mono text-[10px] uppercase tracking-[0.06em] text-[#00a6f4] font-semibold">
                    Seite &middot; {{ $page->slug === 'rules' ? '/rules' : ($page->slug === 'faq' ? '/faq' : '/page/'.$page->slug) }}
                </div>
                <h2 class="text-[15px] font-semibold text-[#061b31] mt-0.5">{{ $page->title }}</h2>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ $page->publicUrl() }}" target="_blank" class="obb-btn">Vorschau ↗</a>
                <a href="{{ route('acp.pages.index') }}" class="obb-btn">← Zurück</a>
                <button type="submit" class="acp-btn-primary">Speichern <span>›</span></button>
            </div>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Seitentitel</label>
                <input type="text" name="title" value="{{ old('title', $page->title) }}" required class="obb-input w-full">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">URL-Slug</label>
                <input type="text" name="slug" value="{{ old('slug', $page->slug) }}" required class="obb-input w-full acp-mono">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Sortierung</label>
                <input type="number" name="sort_order" value="{{ old('sort_order', $page->sort_order) }}" class="obb-input w-28 acp-mono">
            </div>
            <div class="md:col-span-3">
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Seiteninhalt (BBCode unterstützt)</label>
                <textarea name="content" rows="14" required class="obb-input w-full leading-relaxed">{{ old('content', $page->content) }}</textarea>
            </div>
            <div class="md:col-span-3 pt-2 border-t border-dashed border-[#e5edf5] flex flex-wrap gap-x-6 gap-y-2 text-[12.5px] text-[#273951]">
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->is_published))> Veröffentlicht</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="show_in_nav" value="1" @checked(old('show_in_nav', $page->show_in_nav))> In der Hauptnavigation anzeigen</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $page->show_in_footer))> Im Footer verlinken</label>
            </div>
        </div>

        <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-end gap-2">
            <a href="{{ route('acp.pages.index') }}" class="obb-btn">Abbrechen</a>
            <button type="submit" class="acp-btn-primary">Änderungen speichern <span>›</span></button>
        </div>
    </form>
@endsection
