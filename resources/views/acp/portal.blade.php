@extends('layouts.acp')

@section('title', 'Portal-Editor')

@section('content')
    <div class="space-y-6">
        {{-- Existing Modules Table --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-[14.5px] font-semibold text-[#061b31]">Portal-Spalten &amp; Module konfigurieren</h2>
                    <p class="text-[12px] text-[#64748d] mt-0.5">Lege fest, welche Boxen in welcher Spalte (Links, Mitte, Rechts) und Reihenfolge im Portal erscheinen.</p>
                </div>
                <a href="{{ route('portal') }}" target="_blank" class="acp-btn-secondary !h-[32px] !text-[12px]">Portal ansehen ›</a>
            </div>

            <div class="divide-y divide-[#edf2f7]">
                @foreach ($modules as $mod)
                    <form method="POST" action="{{ route('acp.portal.update', $mod) }}" class="p-4 sm:px-5 hover:bg-[#fcfdff] space-y-3">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                            <div class="md:col-span-4">
                                <label class="block text-[11px] font-medium text-[#64748d] mb-0.5">
                                    Titel
                                    <span class="ml-1 px-1.5 py-0.2 rounded bg-[#f0f9ff] text-[#00a6f4] acp-mono text-[9.5px] uppercase">{{ $mod->type }}</span>
                                </label>
                                <input type="text" name="title" value="{{ $mod->title }}" required class="obb-input w-full">
                            </div>

                            <div class="md:col-span-3">
                                <label class="block text-[11px] font-medium text-[#64748d] mb-0.5">Spalte</label>
                                <select name="column" class="obb-input w-full">
                                    <option value="left" @selected($mod->column === 'left')>Links (Sidebar)</option>
                                    <option value="center" @selected($mod->column === 'center')>Mitte (Hauptspalte)</option>
                                    <option value="right" @selected($mod->column === 'right')>Rechts (Sidebar)</option>
                                </select>
                            </div>

                            <div class="md:col-span-1">
                                <label class="block text-[11px] font-medium text-[#64748d] mb-0.5">Position</label>
                                <input type="number" name="sort_order" value="{{ $mod->sort_order }}" class="obb-input w-full acp-mono">
                            </div>

                            <div class="md:col-span-2 flex items-center pt-4">
                                <label class="acp-switch">
                                    <input type="checkbox" name="is_active" value="1" @checked($mod->is_active)>
                                    <span class="acp-switch-track"></span>
                                    <span class="text-[12.5px] font-medium text-[#061b31]">Aktiv</span>
                                </label>
                            </div>

                            <div class="md:col-span-2 flex items-center justify-end gap-1.5 pt-4">
                                <button type="submit" class="acp-btn-primary !h-[34px] !px-3.5 !text-[12.5px]">Speichern</button>
                                @if ($mod->type !== 'builtin')
                                    <button type="submit" form="delete-portal-mod-{{ $mod->id }}" class="obb-btn-danger !h-[34px] !px-3" onclick="return confirm('Dieses Portal-Modul wirklich löschen?')">✕</button>
                                @endif
                            </div>
                        </div>

                        @if ($mod->type !== 'builtin')
                            <div>
                                <label class="block text-[11px] font-medium text-[#64748d] mb-1">Inhalt ({{ strtoupper($mod->type) }})</label>
                                <textarea name="content" rows="3" class="obb-input w-full font-mono text-[12px]">{{ $mod->content }}</textarea>
                            </div>
                        @endif
                    </form>
                    @if ($mod->type !== 'builtin')
                        <form id="delete-portal-mod-{{ $mod->id }}" method="POST" action="{{ route('acp.portal.destroy', $mod) }}" class="hidden">
                            @csrf @method('DELETE')
                        </form>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- Create Custom HTML / BBCode Module --}}
        <form method="POST" action="{{ route('acp.portal.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            @csrf
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                <h2 class="text-[14.5px] font-semibold text-[#061b31]">Neues HTML- oder BBCode-Modul hinzufügen</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Erstelle eigene Boxen für Partner-Banner, Discord-Widgets, Hinweise oder Team-News.</p>
            </div>
            <div class="p-5 grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Modultitel</label>
                    <input type="text" name="title" required placeholder="z. B. Discord-Community" class="obb-input w-full">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Format</label>
                    <select name="type" class="obb-input w-full">
                        <option value="bbcode">BBCode</option>
                        <option value="html">HTML</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Spalte</label>
                    <select name="column" class="obb-input w-full">
                        <option value="left">Links</option>
                        <option value="center">Mitte</option>
                        <option value="right" selected>Rechts</option>
                    </select>
                </div>
                <div class="md:col-span-4">
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Inhalt</label>
                    <textarea name="content" rows="4" required placeholder="Dein BBCode- oder HTML-Inhalt…" class="obb-input w-full"></textarea>
                </div>
                <div class="md:col-span-4 flex justify-end">
                    <button type="submit" class="acp-btn-primary">Modul hinzufügen ›</button>
                </div>
            </div>
        </form>
    </div>
@endsection
