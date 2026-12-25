@extends('layouts.acp')

@section('title', 'Seiten')

@section('content')
    <div class="space-y-4">
        {{-- Top Action & Filter Bar (NO inline creation form!) --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @php
                    $tabs = [
                        'all' => ['label' => 'Alle', 'count' => $counts['all']],
                        'published' => ['label' => 'Veröffentlicht', 'count' => $counts['published']],
                        'draft' => ['label' => 'Entwürfe', 'count' => $counts['draft']],
                        'unpublished' => ['label' => 'Nicht veröffentlicht', 'count' => $counts['unpublished']],
                        'trash' => ['label' => 'Papierkorb', 'count' => $counts['trash']],
                    ];
                @endphp
                @foreach ($tabs as $key => $tab)
                    <a href="{{ route('acp.pages.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search ?: null, 'sort' => $sort !== 'updated_desc' ? $sort : null])) }}"
                       class="px-3 py-1.5 rounded-[5px] text-[12.5px] font-medium border transition-colors {{ $status === $key ? 'bg-[#f0f9ff] border-[#bae6fd] text-[#0069a8]' : 'bg-white border-[#e5edf5] text-[#50617a] hover:bg-[#f8fafd]' }}">
                        {{ $tab['label'] }} <span class="ml-1 text-[11px] opacity-75">({{ $tab['count'] }})</span>
                    </a>
                @endforeach
            </div>

            @if (auth()->user()?->canPermission('admin.pages.create'))
                <a href="{{ route('acp.pages.create') }}" class="acp-btn-primary">Neue Seite</a>
            @endif
        </div>

        {{-- Search & Sort Bar --}}
        <form method="GET" action="{{ route('acp.pages.index') }}" class="rounded-[6px] bg-white border border-[#e5edf5] p-3.5 flex flex-wrap items-center gap-2.5">
            @if ($status !== 'all')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <input type="text" name="q" value="{{ $search }}" placeholder="Seiten nach Titel, Untertitel oder URL durchsuchen …" class="obb-input flex-1 min-w-[220px]">
            <select name="sort" class="obb-input w-auto" onchange="this.form.submit()">
                <option value="updated_desc" @selected($sort === 'updated_desc')>Zuletzt geändert (neueste)</option>
                <option value="updated_asc" @selected($sort === 'updated_asc')>Zuletzt geändert (älteste)</option>
                <option value="title_asc" @selected($sort === 'title_asc')>Titel (A–Z)</option>
                <option value="title_desc" @selected($sort === 'title_desc')>Titel (Z–A)</option>
            </select>
            <button type="submit" class="obb-btn">Filtern</button>
            @if ($search !== '')
                <a href="{{ route('acp.pages.index', ['status' => $status !== 'all' ? $status : null]) }}" class="obb-btn">Zurücksetzen</a>
            @endif
        </form>

        {{-- Pages Table --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-visible">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8fafd] border-b border-[#e5edf5] text-[12px] font-semibold text-[#50617a]">
                            <th class="px-4 py-3">Seitentitel &amp; URL</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3">Sichtbarkeit</th>
                            <th class="px-3 py-3">Navigation</th>
                            <th class="px-3 py-3">Letzte Änderung</th>
                            <th class="px-4 py-3 text-right">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @forelse ($pages as $page)
                            @php
                                $placements = $navByPage->get($page->id, collect());
                                $statusBadge = match (true) {
                                    $page->trashed() => 'bg-[#fee8eb] border-[#f9c2cb] text-[#b42331]',
                                    $page->status === \App\Models\CustomPage::STATUS_PUBLISHED => 'bg-[#e6f9ef] border-[#b6f2c7] text-[#08734d]',
                                    $page->status === \App\Models\CustomPage::STATUS_UNPUBLISHED => 'bg-[#f1f5f9] border-[#cbd5e1] text-[#475569]',
                                    default => 'bg-[#fff2d8] border-[#f9b900]/45 text-[#805100]',
                                };
                            @endphp
                            <tr class="hover:bg-[#f8fafd] transition-colors">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[13.5px] text-[#061b31]">{{ $page->title }}</div>
                                    <div class="text-[12px] text-[#64748d] mt-0.5">
                                        <code>{{ parse_url($page->publicUrl(), PHP_URL_PATH) }}</code>
                                        @if ($page->hasPendingDraft())
                                            <span class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded bg-[#fff2d8] text-[#805100] text-[11px] font-medium">Entwurf ausstehend</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[11.5px] font-medium {{ $statusBadge }}">
                                        {{ $page->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-[12.5px] text-[#50617a] whitespace-nowrap">
                                    {{ $page->visibilityLabel() }}
                                </td>
                                <td class="px-3 py-3 text-[12px] text-[#50617a]">
                                    @if ($placements->isEmpty())
                                        <span class="text-[#94a3b8]">Nicht verknüpft</span>
                                    @else
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($placements as $pl)
                                                <span class="px-1.5 py-0.5 rounded bg-[#f0f9ff] border border-[#dff2fe] text-[#0069a8] text-[11px]">
                                                    {{ match($pl->location) { 'main' => 'Hauptmenü', 'footer' => 'Footer', default => 'Benutzermenü' } }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-[12px] text-[#50617a] whitespace-nowrap">
                                    <div>{{ $page->updated_at?->format('d.m.Y H:i') }}</div>
                                    @if ($page->editor)
                                        <div class="text-[11px] text-[#7d8ba4]">{{ $page->editor->name }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if ($page->trashed())
                                        <div class="inline-flex items-center gap-1.5">
                                            @if (auth()->user()?->canPermission('admin.pages.restore'))
                                                <form method="POST" action="{{ route('acp.pages.restore', $page->id) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" class="obb-btn">Wiederherstellen</button>
                                                </form>
                                            @endif
                                            @if (auth()->user()?->canPermission('admin.pages.delete'))
                                                <form method="POST" action="{{ route('acp.pages.force-destroy', $page->id) }}" class="inline" onsubmit="return confirm('Seite „{{ addslashes($page->title) }}“ endgültig löschen? Dies kann nicht rückgängig gemacht werden.')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="obb-btn-danger">Endgültig löschen</button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                        <div class="inline-flex items-center gap-1.5">
                                            @if (auth()->user()?->canPermission('admin.pages.edit'))
                                                <a href="{{ route('acp.pages.edit', $page) }}" class="obb-btn">Bearbeiten</a>
                                            @endif
                                            <a href="{{ $page->isPublishedStatus() ? $page->publicUrl() : route('acp.pages.preview', $page) }}" target="_blank" class="obb-btn">Ansehen</a>

                                            <details class="relative inline-block text-left">
                                                <summary class="obb-btn list-none cursor-pointer select-none px-2.5" aria-label="Weitere Aktionen">⋯</summary>
                                                <div class="absolute right-0 mt-1 w-52 rounded-[6px] bg-white border border-[#d4dee9] shadow-lg py-1 z-30">
                                                    @if (auth()->user()?->canPermission('admin.pages.create'))
                                                        <form method="POST" action="{{ route('acp.pages.duplicate', $page) }}">
                                                            @csrf
                                                            <button type="submit" class="w-full text-left px-3.5 py-2 text-[12.5px] text-[#061b31] hover:bg-[#f8fafd]">Duplizieren</button>
                                                        </form>
                                                    @endif
                                                    @if (auth()->user()?->canPermission('admin.pages.publish'))
                                                        @if ($page->isPublishedStatus())
                                                            <form method="POST" action="{{ route('acp.pages.unpublish', $page) }}">
                                                                @csrf
                                                                <button type="submit" class="w-full text-left px-3.5 py-2 text-[12.5px] text-[#061b31] hover:bg-[#f8fafd]">Veröffentlichung zurücknehmen</button>
                                                            </form>
                                                        @else
                                                            <form method="POST" action="{{ route('acp.pages.publish', $page) }}">
                                                                @csrf
                                                                <button type="submit" class="w-full text-left px-3.5 py-2 text-[12.5px] text-[#08734d] font-medium hover:bg-[#f8fafd]">Veröffentlichen</button>
                                                            </form>
                                                        @endif
                                                    @endif
                                                    @if (auth()->user()?->canPermission('admin.pages.revisions'))
                                                        <a href="{{ route('acp.pages.revisions', $page) }}" class="block px-3.5 py-2 text-[12.5px] text-[#061b31] hover:bg-[#f8fafd]">Versionsverlauf</a>
                                                    @endif
                                                    @if (auth()->user()?->canPermission('admin.pages.delete'))
                                                        <div class="my-1 border-t border-[#edf2f7]"></div>
                                                        <form method="POST" action="{{ route('acp.pages.destroy', $page) }}" onsubmit="return confirm('Seite „{{ addslashes($page->title) }}“ in den Papierkorb verschieben?')">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="w-full text-left px-3.5 py-2 text-[12.5px] text-[#b42331] hover:bg-[#fee8eb]">In den Papierkorb</button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </details>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-[13px] text-[#64748d]">
                                    Keine Seiten gefunden.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($pages->hasPages())
                <div class="px-4 py-3 border-t border-[#e5edf5] bg-[#f8fafd]">
                    {{ $pages->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
