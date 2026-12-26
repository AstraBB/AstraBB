@extends('layouts.acp')

@section('title', 'Benutzerränge')

@section('content')
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Konfigurierte Benutzerränge</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Ränge werden automatisch anhand der Beitragszahl oder der Benutzergruppe vergeben.</p>
            </div>
            <div class="flex items-center gap-2.5">
                <span class="text-[12px] text-[#64748d]">{{ $ranks->count() }} Ränge</span>
                <a href="#acp-rank-create-form" class="acp-btn-primary !min-h-[34px] !py-1.5 !px-3.5 !text-[12.5px]">+ Neuer Rang</a>
            </div>
        </div>

        <div class="hidden md:block">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] text-[12px] font-semibold text-[#51627A]">
                        <th class="px-4 py-2.5">Rangtitel</th>
                        <th class="px-3 py-2.5 w-28 text-center">Ab Beiträgen</th>
                        <th class="px-3 py-2.5 w-36 text-center">Sterne / Grafik</th>
                        <th class="px-3 py-2.5 w-40">Gruppenbindung</th>
                        <th class="px-4 py-2.5 w-36 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @foreach ($ranks as $r)
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="px-4 py-3 text-[13px] font-semibold text-[#061b31]">{{ $r->title }}</td>
                            <td class="px-3 py-3 text-center acp-num text-[12.5px] text-[#50617a]">{{ number_format($r->min_posts, 0, ',', '.') }}</td>
                            <td class="px-3 py-3 text-center text-[#d97706]">
                                @if ($r->icon_path)
                                    <span class="inline-flex items-center gap-1.5 text-[11.5px] text-[#50617a]">
                                        <img src="{{ str_starts_with($r->icon_path, 'http') || str_starts_with($r->icon_path, '/') ? $r->icon_path : asset($r->icon_path) }}" alt="" class="h-4 w-auto object-contain" onerror="this.style.display='none'">
                                        <span>(&times;{{ $r->stars }})</span>
                                    </span>
                                @else
                                    <span class="tracking-widest">@for ($s = 0; $s < $r->stars; $s++)&#9733;@endfor</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-[12.5px] text-[#50617a]">
                                @if ($r->userGroup)
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] font-medium" style="color: {{ $r->userGroup->badge_color }}">{{ $r->userGroup->title }}</span>
                                @else
                                    <span class="text-[#64748d]">Alle</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button" onclick="document.getElementById('rank-edit-{{ $r->id }}').classList.toggle('hidden')" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</button>
                                    <x-acp-action-menu label="Weitere Aktionen für {{ $r->title }}">
                                        <form method="POST" action="{{ route('acp.ranks.duplicate', $r) }}">
                                            @csrf
                                            <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Duplizieren</button>
                                        </form>
                                        <div class="my-1 border-t border-[#edf2f7]"></div>
                                        <form method="POST" action="{{ route('acp.ranks.destroy', $r) }}" onsubmit="return confirm('Rang „{{ addslashes($r->title) }}“ löschen?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#b42331] hover:bg-[#fee8eb] cursor-pointer">Löschen</button>
                                        </form>
                                    </x-acp-action-menu>
                                </div>
                            </td>
                        </tr>
                        <tr id="rank-edit-{{ $r->id }}" class="hidden bg-[#f8fafd]">
                            <td colspan="5" class="px-5 py-3.5">
                                <form method="POST" action="{{ route('acp.ranks.update', $r) }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                                    @csrf @method('PUT')
                                    <div class="md:col-span-2">
                                        <label class="block text-[11.5px] font-medium text-[#50617a] mb-1">Rangtitel</label>
                                        <input type="text" name="title" value="{{ $r->title }}" required class="obb-input w-full">
                                    </div>
                                    <div>
                                        <label class="block text-[11.5px] font-medium text-[#50617a] mb-1">Ab Beiträgen</label>
                                        <input type="number" name="min_posts" value="{{ $r->min_posts }}" min="0" required class="obb-input w-full">
                                    </div>
                                    <div>
                                        <label class="block text-[11.5px] font-medium text-[#50617a] mb-1">Sterne</label>
                                        <input type="number" name="stars" value="{{ $r->stars }}" min="1" max="10" required class="obb-input w-full">
                                    </div>
                                    <div>
                                        <label class="block text-[11.5px] font-medium text-[#50617a] mb-1">Gruppe</label>
                                        <select name="user_group_id" class="obb-input w-full">
                                            <option value="">Alle</option>
                                            @foreach ($groups as $g)
                                                <option value="{{ $g->id }}" @selected($r->user_group_id === $g->id)>{{ $g->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="submit" class="acp-btn-primary w-full">Speichern</button>
                                    </div>
                                    <div class="md:col-span-6">
                                        <label class="block text-[11.5px] font-medium text-[#50617a] mb-1">Grafikpfad / Medien-URL (optional)</label>
                                        <input type="text" name="icon_path" value="{{ $r->icon_path }}" placeholder="z. B. images/ranks/star.svg oder /media/..." class="obb-input w-full">
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <form id="acp-rank-create-form" method="POST" action="{{ route('acp.ranks.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        @csrf
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
            <h2 class="text-[14px] font-semibold text-[#061b31]">Neuen Benutzerrang hinzufügen</h2>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Rangtitel</label>
                <input type="text" name="title" required placeholder="z. B. Stammgast / Foren-Legende" class="obb-input w-full">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Ab Beiträgen</label>
                <input type="number" name="min_posts" value="0" min="0" required class="obb-input w-full acp-mono">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Sterne (1–10)</label>
                <input type="number" name="stars" value="1" min="1" max="10" required class="obb-input w-full acp-mono">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Gruppenbindung (optional)</label>
                <select name="user_group_id" class="obb-input w-full">
                    <option value="">— Keine (nach Beitragszahl) —</option>
                    @foreach ($groups as $g)
                        <option value="{{ $g->id }}">{{ $g->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Eigene Ranggrafik (optional, Pfad in public/)</label>
                <input type="text" name="icon_path" placeholder="z. B. images/ranks/star_blue.gif" class="obb-input w-full acp-mono">
            </div>
        </div>

        <div class="px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
            <button type="submit" class="acp-btn-primary">Rang anlegen <span>›</span></button>
        </div>
    </form>
@endsection
