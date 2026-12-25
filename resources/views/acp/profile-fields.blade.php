@extends('layouts.acp')

@section('title', 'Benutzerdefinierte Profilfelder')

@section('content')
    <div class="space-y-6">
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                <h2 class="text-[14.5px] font-semibold text-[#061b31]">Aktive Profilfelder ({{ $fields->count() }})</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Mitglieder können diese Felder im Benutzerkonto ausfüllen; sie erscheinen auf dem Profil und optional neben Beiträgen.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10.5px] uppercase tracking-[0.05em] text-[#64748d]">
                            <th class="px-5 py-2.5">Name</th>
                            <th class="px-4 py-2.5">Typ</th>
                            <th class="px-4 py-2.5">In Beiträgen</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-5 py-2.5 text-right">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @forelse ($fields as $f)
                            <tr class="hover:bg-[#f8fafd]">
                                <td class="px-5 py-3 text-[13px] font-semibold text-[#061b31]">
                                    {{ $f->name }}
                                    @if ($f->placeholder)
                                        <div class="text-[11.5px] font-normal text-[#64748d]">{{ $f->placeholder }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 acp-mono text-[11.5px] text-[#50617a]">{{ $f->type }}</td>
                                <td class="px-4 py-3 text-[12.5px] text-[#50617a]">{{ $f->show_in_postbit ? 'Ja' : 'Nur Profil' }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-[4px] acp-mono text-[10.5px] font-semibold {{ $f->is_active ? 'bg-[#e6f9ef] text-[#046c3a]' : 'bg-[#f1f5f9] text-[#64748d]' }}">
                                        {{ $f->is_active ? 'Aktiv' : 'Inaktiv' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-1.5">
                                    <form method="POST" action="{{ route('acp.profile-fields.toggle', $f) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="obb-btn">{{ $f->is_active ? 'Deaktivieren' : 'Aktivieren' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('acp.profile-fields.destroy', $f) }}" class="inline" onsubmit="return confirm('Profilfeld wirklich löschen?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="obb-btn-danger">Löschen</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-[13px] text-[#64748d]">Noch keine eigenen Profilfelder angelegt.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <form method="POST" action="{{ route('acp.profile-fields.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            @csrf
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                <h2 class="text-[14.5px] font-semibold text-[#061b31]">Neues Profilfeld anlegen</h2>
            </div>
            <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Feldname</label>
                    <input type="text" name="name" required placeholder="z. B. Discord-Tag, GitHub, Lieblingsspiel" class="obb-input w-full">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Feldtyp</label>
                    <select name="type" class="obb-input w-full">
                        <option value="text">Textzeile</option>
                        <option value="url">Web-Link (URL)</option>
                        <option value="textarea">Mehrzeiliger Text</option>
                        <option value="select">Auswahlmenü</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Platzhalter (optional)</label>
                    <input type="text" name="placeholder" placeholder="z. B. https://github.com/…" class="obb-input w-full">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Auswahloptionen (nur bei Auswahlmenü, kommagetrennt)</label>
                    <input type="text" name="options" placeholder="z. B. PC, PlayStation, Xbox, Nintendo" class="obb-input w-full">
                </div>
                <div class="flex items-end pb-1">
                    <label class="inline-flex items-center gap-2 text-[12.5px] text-[#061b31] cursor-pointer">
                        <input type="checkbox" name="show_in_postbit" value="1">
                        <span>Auch neben Forenbeiträgen anzeigen</span>
                    </label>
                </div>
                <div class="md:col-span-3 flex justify-end">
                    <button type="submit" class="acp-btn-primary">Profilfeld anlegen ›</button>
                </div>
            </div>
        </form>
    </div>
@endsection
