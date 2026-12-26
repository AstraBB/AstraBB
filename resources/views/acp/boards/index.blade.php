@extends('layouts.acp')

@section('title', 'Foren verwalten')

@section('content')
    {{-- Existing Board Tree with Drag & Drop --}}
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Forenstruktur</h2>
                <p class="hidden lg:block text-[12px] text-[#64748d] mt-0.5">Kategorien und Foren lassen sich per Drag &amp; Drop am Griff (<span class="acp-mono">⠿</span>) direkt neu sortieren.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <input type="search" id="acp-boards-search" placeholder="Foren filtern …" aria-label="Foren filtern" class="obb-input !min-h-[32px] !py-1 !text-[12.5px] w-44 sm:w-56">
                <button type="button" id="acp-boards-toggle-all" class="obb-btn !min-h-[32px] !py-1 !text-[12px]" data-collapsed="0">Alle zuklappen</button>
                <span id="board-reorder-toast" class="hidden px-2.5 py-1 rounded-[4px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] text-[11px] font-semibold">Reihenfolge gespeichert</span>
                <span class="text-[12px] text-[#64748d]">{{ $categories->count() }} Kategorien</span>
            </div>
        </div>

        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10.5px] uppercase tracking-[0.05em] text-[#64748d]">
                        <th class="px-3 py-2.5 w-10 text-center" title="Ziehen zum Sortieren">⠿</th>
                        <th class="px-4 py-2.5">Name &amp; Beschreibung</th>
                        <th class="px-4 py-2.5 w-28">Typ</th>
                        <th class="px-4 py-2.5 w-20 text-center">Sort.</th>
                        <th class="px-4 py-2.5 w-36">Status</th>
                        <th class="px-5 py-2.5 w-44 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody id="acp-boards-tbody" class="divide-y divide-[#edf2f7]">
                    @foreach ($categories as $cat)
                        <tr
                            draggable="true"
                            data-board-id="{{ $cat->id }}"
                            data-parent-id="root"
                            data-cat-group="{{ $cat->id }}"
                            data-search-text="{{ mb_strtolower($cat->title . ' ' . ($cat->description ?? '')) }}"
                            class="acp-drag-row bg-[#f0f9ff]/70"
                        >
                            <td class="px-3 py-3 text-center align-middle select-none">
                                <span class="acp-drag-handle cursor-grab active:cursor-grabbing text-[#7d8ba4] hover:text-[#00a6f4] text-[15px] leading-none" title="Kategorie verschieben">⠿</span>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <div class="flex items-center gap-2">
                                    <button type="button" class="acp-cat-collapse inline-flex items-center justify-center w-5 h-5 rounded text-[#50617a] hover:bg-[#dff2fe] hover:text-[#061b31] transition-colors cursor-pointer" data-cat-toggle="{{ $cat->id }}" aria-expanded="true" title="Kategorie ein-/ausklappen">▾</button>
                                    <span class="text-[13px] font-semibold text-[#061b31]">{{ $cat->title }}</span>
                                    <span class="text-[11px] text-[#64748d]">({{ $cat->children->count() }})</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <span class="px-2 py-0.5 rounded-[4px] bg-white border border-[#dff2fe] text-[#0084d1] text-[11px] font-medium">
                                    {{ $cat->is_category ? 'Kategorie' : 'Forum' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 align-middle text-center acp-mono text-[11.5px] text-[#50617a]" data-sort-cell>{{ $cat->sort_order }}</td>
                            <td class="px-4 py-3 align-middle text-[12px]">
                                @if ($cat->is_hidden)
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#f1f5f9] border border-[#d4dee9] text-[#50617a] text-[11px] font-medium">Versteckt</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[#046c3a] font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]"></span> Sichtbar
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3 align-middle text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('acp.boards.edit', $cat) }}" class="obb-btn">Bearbeiten</a>
                                    <details class="relative inline-block text-left">
                                        <summary class="obb-btn list-none cursor-pointer select-none px-2.5" aria-label="Weitere Aktionen für {{ $cat->title }}">⋯</summary>
                                        <div class="absolute right-0 mt-1 w-44 rounded-[6px] bg-white border border-[#e5edf5] shadow-md py-1 z-30">
                                            <form method="POST" action="{{ route('acp.boards.duplicate', $cat) }}">
                                                @csrf
                                                <button type="submit" class="w-full text-left px-3 py-1.5 text-[12.5px] text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Duplizieren</button>
                                            </form>
                                            <form method="POST" action="{{ route('acp.boards.destroy', $cat) }}" onsubmit="return confirm('Kategorie „{{ addslashes($cat->title) }}“ wirklich löschen? Alle enthaltenen Foren, Unterforen, Themen und Beiträge werden dauerhaft entfernt.')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="w-full text-left px-3 py-1.5 text-[12.5px] text-[#be123c] hover:bg-[#fee8eb] cursor-pointer border-t border-[#edf2f7] mt-1 pt-1.5">Löschen</button>
                                            </form>
                                        </div>
                                    </details>
                                </div>
                            </td>
                        </tr>

                        @foreach ($cat->children as $board)
                            <tr
                                draggable="true"
                                data-board-id="{{ $board->id }}"
                                data-parent-id="{{ $cat->id }}"
                                data-cat-group="{{ $cat->id }}"
                                data-cat-child="{{ $cat->id }}"
                                data-board-group="{{ $board->id }}"
                                data-search-text="{{ mb_strtolower($board->title . ' ' . ($board->description ?? '') . ' ' . $cat->title) }}"
                                class="acp-drag-row hover:bg-[#f8fafd] transition-colors"
                            >
                                <td class="px-3 py-3 text-center align-middle select-none">
                                    <span class="acp-drag-handle cursor-grab active:cursor-grabbing text-[#95a4ba] hover:text-[#00a6f4] text-[15px] leading-none" title="Forum verschieben">⠿</span>
                                </td>
                                <td class="px-4 py-3 pl-7 align-middle">
                                    <div class="text-[13px] font-semibold text-[#061b31]">{{ $board->title }}</div>
                                    @if ($board->description)
                                        <div class="text-[11.5px] text-[#64748d] mt-0.5">{{ $board->description }}</div>
                                    @endif
                                    @if ($prefixesEnabled && ! $board->external_url)
                                        @php $bPrefixes = $board->availablePrefixes(); @endphp
                                        @if ($bPrefixes !== [])
                                            <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                                @foreach ($bPrefixes as $pref)
                                                    <span class="px-1.5 py-0.2 rounded-[3px] bg-[#f0f9ff] border border-[#dff2fe] text-[#0084d1] text-[10.5px] font-medium">[{{ $pref }}]</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    @if ($board->external_url)
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] text-[11px] font-medium">Link</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] text-[#50617a] text-[11px] font-medium">Forum</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-middle text-center acp-mono text-[12px] text-[#50617a]" data-sort-cell>{{ $board->sort_order }}</td>
                                <td class="px-4 py-3 align-middle text-[12px]">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($board->is_closed)
                                            <span class="px-2 py-0.5 rounded-[4px] bg-[#fee8eb] border border-[#f9c2cb] text-[#be123c] text-[11px] font-medium">Geschlossen</span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 text-[#046c3a] font-medium">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]"></span> Offen
                                            </span>
                                        @endif
                                        @if ($board->is_hidden)
                                            <span class="px-2 py-0.5 rounded-[4px] bg-[#f1f5f9] border border-[#d4dee9] text-[#50617a] text-[11px] font-medium">Versteckt</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3 align-middle text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('acp.boards.edit', $board) }}" class="obb-btn">Bearbeiten</a>
                                        <details class="relative inline-block text-left">
                                            <summary class="obb-btn list-none cursor-pointer select-none px-2.5" aria-label="Weitere Aktionen für {{ $board->title }}">⋯</summary>
                                            <div class="absolute right-0 mt-1 w-44 rounded-[6px] bg-white border border-[#e5edf5] shadow-md py-1 z-30">
                                                @if (! $board->external_url)
                                                    <a href="{{ route('forum.board', $board) }}" target="_blank" class="block px-3 py-1.5 text-[12.5px] text-[#273951] hover:bg-[#f8fafd]">Im Forum ansehen ↗</a>
                                                @endif
                                                <a href="{{ route('acp.permissions.effective', ['board_id' => $board->id]) }}" class="block px-3 py-1.5 text-[12.5px] text-[#273951] hover:bg-[#f8fafd]">Effektive Rechte</a>
                                                <form method="POST" action="{{ route('acp.boards.toggle-closed', $board) }}">
                                                    @csrf
                                                    <button type="submit" class="w-full text-left px-3 py-1.5 text-[12.5px] text-[#273951] hover:bg-[#f8fafd] cursor-pointer">{{ $board->is_closed ? 'Öffnen' : 'Schließen' }}</button>
                                                </form>
                                                <form method="POST" action="{{ route('acp.boards.duplicate', $board) }}">
                                                    @csrf
                                                    <button type="submit" class="w-full text-left px-3 py-1.5 text-[12.5px] text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Duplizieren</button>
                                                </form>
                                                <form method="POST" action="{{ route('acp.boards.destroy', $board) }}" onsubmit="return confirm('Forum „{{ addslashes($board->title) }}“ wirklich löschen? Alle enthaltenen Unterforen, Themen und Beiträge werden dauerhaft entfernt.')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="w-full text-left px-3 py-1.5 text-[12.5px] text-[#be123c] hover:bg-[#fee8eb] cursor-pointer border-t border-[#edf2f7] mt-1 pt-1.5">Löschen</button>
                                                </form>
                                            </div>
                                        </details>
                                    </div>
                                </td>
                            </tr>

                            @foreach ($board->children as $sub)
                                <tr
                                    draggable="true"
                                    data-board-id="{{ $sub->id }}"
                                    data-parent-id="{{ $board->id }}"
                                    data-cat-group="{{ $cat->id }}"
                                    data-cat-child="{{ $cat->id }}"
                                    data-board-group="{{ $board->id }}"
                                    data-search-text="{{ mb_strtolower($sub->title . ' ' . ($sub->description ?? '') . ' ' . $board->title . ' ' . $cat->title) }}"
                                    class="acp-drag-row bg-[#fcfdff] hover:bg-[#f8fafd] transition-colors"
                                >
                                    <td class="px-3 py-2.5 text-center align-middle select-none">
                                        <span class="acp-drag-handle cursor-grab active:cursor-grabbing text-[#b0bdce] hover:text-[#00a6f4] text-[14px] leading-none" title="Unterforum verschieben">⠿</span>
                                    </td>
                                    <td class="px-4 py-2.5 pl-12 align-middle text-[12.5px]">
                                        <span class="text-[#95a4ba] mr-1">↳</span>
                                        <span class="font-medium text-[#061b31]">{{ $sub->title }}</span>
                                        @if ($prefixesEnabled && ! $sub->external_url)
                                            @php $subPrefixes = $sub->availablePrefixes(); @endphp
                                            @if ($subPrefixes !== [])
                                                <div class="mt-1 ml-4 flex flex-wrap items-center gap-1">
                                                    @foreach ($subPrefixes as $pref)
                                                        <span class="px-1.5 py-0.2 rounded-[3px] bg-[#f0f9ff] border border-[#dff2fe] text-[#0084d1] text-[10.5px] font-medium">[{{ $pref }}]</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 align-middle">
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] text-[#64748d] text-[11px] font-medium">Unterforum</span>
                                    </td>
                                    <td class="px-4 py-2.5 align-middle text-center acp-mono text-[11.5px] text-[#64748d]" data-sort-cell>{{ $sub->sort_order }}</td>
                                    <td class="px-4 py-2.5 align-middle text-[12px]">
                                        @if ($sub->is_closed)
                                            <span class="px-2 py-0.5 rounded-[4px] bg-[#fee8eb] border border-[#f9c2cb] text-[#be123c] text-[11px] font-medium">Geschlossen</span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 text-[#046c3a] font-medium">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]"></span> Offen
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-2.5 align-middle text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a href="{{ route('acp.boards.edit', $sub) }}" class="obb-btn">Bearbeiten</a>
                                            <details class="relative inline-block text-left">
                                                <summary class="obb-btn list-none cursor-pointer select-none px-2.5" aria-label="Weitere Aktionen für {{ $sub->title }}">⋯</summary>
                                                <div class="absolute right-0 mt-1 w-44 rounded-[6px] bg-white border border-[#e5edf5] shadow-md py-1 z-30">
                                                    @if (! $sub->external_url)
                                                        <a href="{{ route('forum.board', $sub) }}" target="_blank" class="block px-3 py-1.5 text-[12.5px] text-[#273951] hover:bg-[#f8fafd]">Im Forum ansehen ↗</a>
                                                    @endif
                                                    <a href="{{ route('acp.permissions.effective', ['board_id' => $sub->id]) }}" class="block px-3 py-1.5 text-[12.5px] text-[#273951] hover:bg-[#f8fafd]">Effektive Rechte</a>
                                                    <form method="POST" action="{{ route('acp.boards.toggle-closed', $sub) }}">
                                                        @csrf
                                                        <button type="submit" class="w-full text-left px-3 py-1.5 text-[12.5px] text-[#273951] hover:bg-[#f8fafd] cursor-pointer">{{ $sub->is_closed ? 'Öffnen' : 'Schließen' }}</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('acp.boards.duplicate', $sub) }}">
                                                        @csrf
                                                        <button type="submit" class="w-full text-left px-3 py-1.5 text-[12.5px] text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Duplizieren</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('acp.boards.destroy', $sub) }}" onsubmit="return confirm('Unterforum „{{ addslashes($sub->title) }}“ wirklich löschen? Alle enthaltenen Themen und Beiträge werden dauerhaft entfernt.')">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="w-full text-left px-3 py-1.5 text-[12.5px] text-[#be123c] hover:bg-[#fee8eb] cursor-pointer border-t border-[#edf2f7] mt-1 pt-1.5">Löschen</button>
                                                    </form>
                                                </div>
                                            </details>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Compact Narrow / Mobile Hierarchy List (< lg): Name, Hierarchy & Bearbeiten immediately visible --}}
        <div class="lg:hidden divide-y divide-[#edf2f7]">
            @foreach ($categories as $cat)
                {{-- Category Row --}}
                <div class="p-3.5 bg-[#f0f9ff]/70 space-y-2 min-w-0">
                    <div class="flex flex-wrap items-start justify-between gap-2 min-w-0">
                        <div class="min-w-0 flex-1">
                            <span class="px-1.5 py-0.5 rounded-[3px] bg-white border border-[#dff2fe] text-[#00a6f4] acp-mono text-[9.5px] font-semibold uppercase">Kategorie</span>
                            <div class="text-[14px] font-semibold text-[#061b31] mt-1 break-words">{{ $cat->title }}</div>
                        </div>
                        <a href="{{ route('acp.boards.edit', $cat) }}" class="obb-btn shrink-0">Bearbeiten</a>
                    </div>
                    <details class="rounded-[5px] border border-[#dff2fe] bg-white px-3 py-1.5 text-[12px]">
                        <summary class="cursor-pointer font-medium text-[#273951] select-none">Details &amp; Löschen</summary>
                        <div class="mt-2 pt-2 border-t border-dashed border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[#64748d]">Sortierung: <strong class="acp-mono text-[#061b31]">{{ $cat->sort_order }}</strong> · {{ $cat->is_hidden ? 'Versteckt' : 'Sichtbar' }}</span>
                            <form method="POST" action="{{ route('acp.boards.destroy', $cat) }}" class="inline" onsubmit="return confirm('Kategorie „{{ addslashes($cat->title) }}“ wirklich löschen? Alle enthaltenen Foren, Unterforen, Themen und Beiträge werden dauerhaft entfernt.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="obb-btn-danger">Kategorie löschen</button>
                            </form>
                        </div>
                    </details>
                </div>

                @foreach ($cat->children as $board)
                    {{-- Board Row --}}
                    <div class="p-3.5 pl-6 bg-white space-y-2 min-w-0">
                        <div class="flex flex-wrap items-start justify-between gap-2 min-w-0">
                            <div class="min-w-0 flex-1">
                                <div class="text-[13.5px] font-semibold text-[#061b31] break-words">{{ $board->title }}</div>
                                <div class="text-[11px] text-[#64748d] mt-0.5">
                                    {{ $board->external_url ? 'Externer Link' : 'Forum' }} · {{ $board->is_closed ? 'Geschlossen' : 'Offen' }}@if ($board->is_hidden) · Versteckt @endif
                                </div>
                            </div>
                            <a href="{{ route('acp.boards.edit', $board) }}" class="obb-btn shrink-0">Bearbeiten</a>
                        </div>
                        <details class="rounded-[5px] border border-[#e5edf5] bg-[#f8fafd] px-3 py-1.5 text-[12px]">
                            <summary class="cursor-pointer font-medium text-[#273951] select-none">Details &amp; Löschen</summary>
                            <div class="mt-2 pt-2 border-t border-dashed border-[#e5edf5] space-y-2">
                                @if ($board->description)
                                    <p class="text-[11.5px] text-[#50617a]">{{ $board->description }}</p>
                                @endif
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-[#64748d]">Sortierung: <strong class="acp-mono text-[#061b31]">{{ $board->sort_order }}</strong></span>
                                    <form method="POST" action="{{ route('acp.boards.destroy', $board) }}" class="inline" onsubmit="return confirm('Forum „{{ addslashes($board->title) }}“ wirklich löschen? Alle enthaltenen Unterforen, Themen und Beiträge werden dauerhaft entfernt.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="obb-btn-danger">Forum löschen</button>
                                    </form>
                                </div>
                            </div>
                        </details>
                    </div>

                    @foreach ($board->children as $sub)
                        {{-- Sub-Board Row --}}
                        <div class="p-3 pl-10 bg-[#fcfdff] space-y-2 min-w-0">
                            <div class="flex flex-wrap items-start justify-between gap-2 min-w-0">
                                <div class="min-w-0 flex-1">
                                    <div class="text-[13px] font-medium text-[#061b31] break-words">
                                        <span class="text-[#95a4ba] mr-1">↳</span>{{ $sub->title }}
                                    </div>
                                    <div class="text-[11px] text-[#64748d] mt-0.5 pl-4">
                                        Unterforum · {{ $sub->is_closed ? 'Geschlossen' : 'Offen' }}
                                    </div>
                                </div>
                                <a href="{{ route('acp.boards.edit', $sub) }}" class="obb-btn shrink-0">Bearbeiten</a>
                            </div>
                            <details class="rounded-[5px] border border-[#e5edf5] bg-white px-3 py-1.5 text-[12px]">
                                <summary class="cursor-pointer font-medium text-[#273951] select-none">Details &amp; Löschen</summary>
                                <div class="mt-2 pt-2 border-t border-dashed border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-[#64748d]">Sortierung: <strong class="acp-mono text-[#061b31]">{{ $sub->sort_order }}</strong></span>
                                    <form method="POST" action="{{ route('acp.boards.destroy', $sub) }}" class="inline" onsubmit="return confirm('Unterforum „{{ addslashes($sub->title) }}“ wirklich löschen? Alle enthaltenen Themen und Beiträge werden dauerhaft entfernt.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="obb-btn-danger">Unterforum löschen</button>
                                    </form>
                                </div>
                            </details>
                        </div>
                    @endforeach
                @endforeach
            @endforeach
        </div>
    </div>

    {{-- Create New Category / Board --}}
    <form method="POST" action="{{ route('acp.boards.store') }}" enctype="multipart/form-data" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        @csrf
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
            <h2 class="text-[14px] font-semibold text-[#061b31]">Neue Kategorie / Neues Forum erstellen</h2>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Übergeordnetes Element</label>
                <select name="parent_id" class="obb-input w-full">
                    <option value="">— Oberste Ebene (Kategorie) —</option>
                    @foreach ($boards as $b)
                        <option value="{{ $b->id }}">{{ $b->is_category ? '[Kategorie] ' : '' }}{{ $b->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Titel</label>
                <input type="text" name="title" required placeholder="z. B. Ankündigungen" class="obb-input w-full">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Beschreibung</label>
                <textarea name="description" rows="2" placeholder="Kurze Beschreibung des Forums…" class="obb-input w-full"></textarea>
            </div>
            @include('acp.boards._icon-picker', [
                'pickerId' => 'create-board-icon-wrap',
                'selectedIcon' => old('icon', ''),
                'selectedColor' => old('icon_color', ''),
                'hasCustomIcon' => false,
            ])
            @if ($prefixesEnabled)
                <div id="create-board-prefixes-wrap" class="md:col-span-2">
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Themen-Präfixe für dieses Forum (optional)</label>
                    <input type="text" name="thread_prefixes" value="{{ old('thread_prefixes') }}" placeholder="z. B. Info, Frage, Suche, Biete, Gelöst" class="obb-input w-full">
                    <p class="mt-1 text-[11.5px] text-[#64748d]">Kommagetrennt eingeben (ohne eckige Klammern). Leer lassen, wenn in diesem Forum keine Präfixe ausgewählt werden sollen.</p>
                </div>
            @endif
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Externer Link (optional)</label>
                <input type="url" name="external_url" placeholder="https://…" class="obb-input w-full">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Sortierung</label>
                <input type="number" name="sort_order" value="0" class="obb-input w-28 acp-mono">
            </div>
            <div class="md:col-span-2 pt-2 border-t border-dashed border-[#e5edf5] flex flex-wrap gap-x-5 gap-y-2.5 text-[12.5px] text-[#273951]">
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="is_category" value="1" onchange="const w = document.getElementById('create-board-prefixes-wrap'); if (w) w.style.display = this.checked ? 'none' : ''; const iw = document.getElementById('create-board-icon-wrap'); if (iw) iw.style.display = this.checked ? 'none' : '';"> Ist eine Kategorie</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="is_closed" value="1"> Geschlossen</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="is_hidden" value="1"> Versteckt</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="count_user_posts" value="1" checked> Beiträge zählen</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="allow_bbcode" value="1" checked> BBCode</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="allow_smilies" value="1" checked> Smilies</label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="allow_attachments" value="1" checked> Anhänge</label>
            </div>
        </div>

        <div class="px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
            <button type="submit" class="acp-btn-primary">Anlegen <span>›</span></button>
        </div>
    </form>

    <script>
    (function () {
        const tbody = document.getElementById('acp-boards-tbody');
        const toast = document.getElementById('board-reorder-toast');
        if (!tbody) return;

        let draggedRow = null;
        let draggedGroup = [];
        let toastTimer = null;

        function getGroupRows(row) {
            const parent = row.dataset.parentId;
            const id = row.dataset.boardId;
            if (parent === 'root') {
                return Array.from(tbody.querySelectorAll('tr[data-cat-group="' + id + '"]'));
            }
            if (row.dataset.boardGroup === id) {
                return Array.from(tbody.querySelectorAll('tr[data-board-group="' + id + '"]'));
            }
            return [row];
        }

        function persistOrder(parentId) {
            const siblings = Array.from(tbody.querySelectorAll('tr[data-parent-id="' + parentId + '"]'));
            const items = siblings.map((tr, idx) => {
                const order = (idx + 1) * 10;
                const cell = tr.querySelector('[data-sort-cell]');
                if (cell) cell.textContent = String(order);
                return { id: parseInt(tr.dataset.boardId, 10), sort_order: order };
            });

            fetch(@json(route('acp.boards.reorder')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                },
                body: JSON.stringify({ items }),
            }).then(res => {
                if (res.ok && toast) {
                    toast.classList.remove('hidden');
                    clearTimeout(toastTimer);
                    toastTimer = setTimeout(() => toast.classList.add('hidden'), 2400);
                }
            });
        }

        tbody.addEventListener('dragstart', function (e) {
            const row = e.target.closest('tr.acp-drag-row');
            if (!row) return;
            draggedRow = row;
            draggedGroup = getGroupRows(row);
            draggedGroup.forEach(r => r.style.opacity = '0.45');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', row.dataset.boardId);
        });

        tbody.addEventListener('dragover', function (e) {
            if (!draggedRow) return;
            const target = e.target.closest('tr.acp-drag-row');
            if (!target || draggedGroup.includes(target)) return;
            if (target.dataset.parentId !== draggedRow.dataset.parentId) return;

            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';

            const rect = target.getBoundingClientRect();
            const insertAfter = (e.clientY - rect.top) > (rect.height / 2);
            const targetGroup = getGroupRows(target);
            const anchor = insertAfter ? targetGroup[targetGroup.length - 1].nextSibling : target;

            draggedGroup.forEach(r => tbody.insertBefore(r, anchor));
        });

        tbody.addEventListener('dragend', function () {
            if (!draggedRow) return;
            const parentId = draggedRow.dataset.parentId;
            draggedGroup.forEach(r => r.style.opacity = '');
            draggedRow = null;
            draggedGroup = [];
            persistOrder(parentId);
        });

        // Category collapse/expand
        function setCatCollapsed(catId, collapsed) {
            const btn = tbody.querySelector('[data-cat-toggle="' + catId + '"]');
            if (btn) {
                btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                btn.textContent = collapsed ? '▸' : '▾';
            }
            tbody.querySelectorAll('tr[data-cat-child="' + catId + '"]').forEach(r => {
                r.classList.toggle('hidden', collapsed);
            });
        }

        tbody.querySelectorAll('[data-cat-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const catId = btn.dataset.catToggle;
                const isExpanded = btn.getAttribute('aria-expanded') !== 'false';
                setCatCollapsed(catId, isExpanded);
            });
        });

        const toggleAllBtn = document.getElementById('acp-boards-toggle-all');
        if (toggleAllBtn) {
            toggleAllBtn.addEventListener('click', () => {
                const collapseNow = toggleAllBtn.dataset.collapsed !== '1';
                tbody.querySelectorAll('[data-cat-toggle]').forEach(btn => setCatCollapsed(btn.dataset.catToggle, collapseNow));
                toggleAllBtn.dataset.collapsed = collapseNow ? '1' : '0';
                toggleAllBtn.textContent = collapseNow ? 'Alle aufklappen' : 'Alle zuklappen';
            });
        }

        // Live board search filter
        const searchInput = document.getElementById('acp-boards-search');
        if (searchInput) {
            searchInput.addEventListener('input', () => {
                const q = searchInput.value.trim().toLowerCase();
                const allRows = Array.from(tbody.querySelectorAll('tr[data-board-id]'));
                if (!q) {
                    allRows.forEach(r => r.classList.remove('hidden'));
                    tbody.querySelectorAll('[data-cat-toggle]').forEach(btn => {
                        btn.setAttribute('aria-expanded', 'true');
                        btn.textContent = '▾';
                    });
                    return;
                }
                const matchedCats = new Set();
                allRows.forEach(r => {
                    const hay = r.dataset.searchText || '';
                    const match = hay.includes(q);
                    r.classList.toggle('hidden', !match);
                    if (match && r.dataset.catGroup) matchedCats.add(r.dataset.catGroup);
                });
                matchedCats.forEach(catId => {
                    const catRow = tbody.querySelector('tr[data-board-id="' + catId + '"][data-parent-id="root"]');
                    if (catRow) catRow.classList.remove('hidden');
                });
            });
        }
    })();
    </script>
@endsection
