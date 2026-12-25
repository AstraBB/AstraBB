@extends('layouts.acp')

@section('title', 'Seiten-CMS')

@section('content')
    {{-- Existing Pages --}}
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Seiten-Übersicht</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Jede Seite ist komplett optional — bearbeite, verstecke oder lösche Seiten nach Belieben.</p>
            </div>
            <span class="acp-mono text-[11px] text-[#64748d]">{{ $pages->count() }} Seiten</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10.5px] uppercase tracking-[0.05em] text-[#64748d]">
                        <th class="px-5 py-2.5">Titel &amp; URL</th>
                        <th class="px-4 py-2.5 w-44">Sichtbarkeit</th>
                        <th class="px-4 py-2.5 w-20 text-center">Sort.</th>
                        <th class="px-4 py-2.5 w-28">Status</th>
                        <th class="px-5 py-2.5 w-52 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @foreach ($pages as $page)
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="px-5 py-3 align-middle">
                                <div class="text-[13px] font-semibold text-[#061b31]">{{ $page->title }}</div>
                                <div class="acp-mono text-[11px] text-[#64748d] mt-0.5">
                                    {{ $page->slug === 'rules' ? '/rules' : ($page->slug === 'faq' ? '/faq' : '/page/'.$page->slug) }}
                                </div>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <div class="flex flex-wrap gap-1.5">
                                    @if ($page->show_in_nav)
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] acp-mono text-[10px] font-medium">Menü</span>
                                    @endif
                                    @if ($page->show_in_footer)
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] text-[#50617a] acp-mono text-[10px] font-medium">Footer</span>
                                    @endif
                                    @if (! $page->show_in_nav && ! $page->show_in_footer)
                                        <span class="text-[11px] text-[#95a4ba]">Nur Direktlink</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 align-middle text-center acp-mono text-[12px] text-[#50617a]">{{ $page->sort_order }}</td>
                            <td class="px-4 py-3 align-middle text-[12px]">
                                @if ($page->is_published)
                                    <span class="inline-flex items-center gap-1.5 text-[#046c3a] font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]"></span> Aktiv
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] acp-mono text-[10px] font-semibold">Entwurf</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 align-middle text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ $page->publicUrl() }}" target="_blank" class="obb-btn">Ansehen</a>
                                    <a href="{{ route('acp.pages.edit', $page) }}" class="obb-btn">Bearbeiten</a>
                                    <form method="POST" action="{{ route('acp.pages.destroy', $page) }}" class="inline" onsubmit="return confirm('Seite „{{ $page->title }}“ wirklich löschen?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="obb-btn-danger" title="Löschen">✕</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Create New Custom Page --}}
    <form method="POST" action="{{ route('acp.pages.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        @csrf
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
            <h2 class="text-[14px] font-semibold text-[#061b31]">Neue eigene Seite erstellen</h2>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Seitentitel</label>
                <input type="text" name="title" value="{{ old('title') }}" required placeholder="z. B. Über uns / Partner" class="obb-input w-full">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">URL-Slug (optional)</label>
                <input type="text" name="slug" value="{{ old('slug') }}" placeholder="z. B. ueber-uns (leer = automatisch)" class="obb-input w-full acp-mono">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Sortierung</label>
                <input type="number" name="sort_order" value="{{ old('sort_order', 50) }}" class="obb-input w-28 acp-mono">
            </div>
            <div class="md:col-span-3">
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Seiteninhalt (BBCode &amp; Rich-Embeds unterstützt)</label>
                <textarea name="content" rows="7" required placeholder="[b]Überschrift[/b]&#10;Hier steht dein Seiteninhalt..." class="obb-input w-full">{{ old('content') }}</textarea>
            </div>
            <div class="md:col-span-3 pt-2 border-t border-dashed border-[#e5edf5] flex flex-wrap gap-x-6 gap-y-2 text-[12.5px] text-[#273951]">
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="is_published" value="1" checked> Sofort veröffentlichen</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="show_in_nav" value="1"> In der Hauptnavigation anzeigen</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="show_in_footer" value="1" checked> Im Footer verlinken</label>
            </div>
        </div>

        <div class="px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
            <button type="submit" class="acp-btn-primary">Seite erstellen <span>›</span></button>
        </div>
    </form>
@endsection
