@extends('layouts.acp')

@section('title', 'Benutzerränge')

@section('content')
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Konfigurierte Benutzerränge</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Ränge werden automatisch anhand der Beitragszahl oder der Benutzergruppe vergeben.</p>
            </div>
            <span class="acp-mono text-[11px] text-[#64748d]">{{ $ranks->count() }} Ränge</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10.5px] uppercase tracking-[0.05em] text-[#64748d]">
                        <th class="px-5 py-2.5">Rangtitel</th>
                        <th class="px-4 py-2.5 w-32 text-center">Ab Beiträgen</th>
                        <th class="px-4 py-2.5 w-44 text-center">Sterne / Grafik</th>
                        <th class="px-4 py-2.5 w-48">Gruppenbindung</th>
                        <th class="px-5 py-2.5 w-28 text-right">Aktion</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @foreach ($ranks as $r)
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="px-5 py-3 text-[13px] font-semibold text-[#061b31]">{{ $r->title }}</td>
                            <td class="px-4 py-3 text-center acp-mono text-[12px] text-[#50617a]">{{ number_format($r->min_posts, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-center text-[#d97706]">
                                @if ($r->icon_path)
                                    <span class="acp-mono text-[11px] text-[#50617a]">{{ $r->icon_path }} (&times;{{ $r->stars }})</span>
                                @else
                                    <span class="tracking-widest">@for ($s = 0; $s < $r->stars; $s++)&#9733;@endfor</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[12.5px] text-[#50617a]">
                                @if ($r->userGroup)
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] font-medium" style="color: {{ $r->userGroup->badge_color }}">{{ $r->userGroup->title }}</span>
                                @else
                                    <span class="text-[#64748d]">Alle (nach Beiträgen)</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('acp.ranks.destroy', $r) }}" class="inline" onsubmit="return confirm('Rang „{{ $r->title }}“ löschen?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="obb-btn-danger">Löschen</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <form method="POST" action="{{ route('acp.ranks.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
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
