@extends('layouts.acp')

@section('title', 'Benutzerdefinierte Profilfelder')

@section('content')
    @php
        $typeLabels = [
            'text' => 'Textzeile',
            'url' => 'Web-Link (URL)',
            'textarea' => 'Mehrzeiliger Text',
            'select' => 'Auswahlmenü',
        ];
    @endphp

    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Benutzerdefinierte Profilfelder ({{ $fields->count() }})</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Mitglieder können diese Felder im Benutzerkonto ausfüllen; sie erscheinen auf dem Profil und optional neben Beiträgen.</p>
            </div>
            <a href="{{ route('acp.profile-fields.create') }}" class="acp-btn-primary !min-h-[34px] !py-1.5 !px-3.5 !text-[12.5px]">+ Neues Profilfeld</a>
        </div>

        <div class="hidden md:block">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] text-[12px] font-semibold text-[#51627A]">
                        <th class="px-5 py-2.5">Name</th>
                        <th class="px-4 py-2.5 w-36">Typ</th>
                        <th class="px-4 py-2.5 w-32">In Beiträgen</th>
                        <th class="px-4 py-2.5 w-28">Status</th>
                        <th class="px-5 py-2.5 w-36 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @forelse ($fields as $f)
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="px-5 py-3 text-[13px] font-semibold text-[#061b31]">
                                <a href="{{ route('acp.profile-fields.edit', $f) }}" class="hover:text-[#0084d1]">{{ $f->name }}</a>
                                @if ($f->placeholder)
                                    <div class="text-[11.5px] font-normal text-[#64748d]">{{ $f->placeholder }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[12.5px] text-[#50617a]">{{ $typeLabels[$f->type] ?? $f->type }}</td>
                            <td class="px-4 py-3 text-[12.5px] text-[#50617a]">{{ $f->show_in_postbit ? 'Ja' : 'Nur Profil' }}</td>
                            <td class="px-4 py-3">
                                <x-status-badge :variant="$f->is_active ? 'success' : 'neutral'" :dot="$f->is_active">
                                    {{ $f->is_active ? 'Aktiv' : 'Inaktiv' }}
                                </x-status-badge>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('acp.profile-fields.edit', $f) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                                    <x-acp-action-menu label="Weitere Aktionen für {{ $f->name }}">
                                        <form method="POST" action="{{ route('acp.profile-fields.toggle', $f) }}">
                                            @csrf
                                            <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">
                                                {{ $f->is_active ? 'Deaktivieren' : 'Aktivieren' }}
                                            </button>
                                        </form>
                                        <div class="my-1 border-t border-[#edf2f7]"></div>
                                        <form method="POST" action="{{ route('acp.profile-fields.destroy', $f) }}" onsubmit="return confirm('Profilfeld „{{ addslashes($f->name) }}“ wirklich löschen?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#b42331] hover:bg-[#fee8eb] cursor-pointer">Löschen</button>
                                        </form>
                                    </x-acp-action-menu>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-[13px] text-[#64748d]">Noch keine eigenen Profilfelder angelegt.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Responsive Mobile Cards (< md) --}}
        <div class="md:hidden divide-y divide-[#edf2f7]">
            @forelse ($fields as $f)
                <div class="p-4 flex items-start justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('acp.profile-fields.edit', $f) }}" class="text-[13.5px] font-semibold text-[#061b31] hover:text-[#0084d1] break-words">{{ $f->name }}</a>
                            <x-status-badge :variant="$f->is_active ? 'success' : 'neutral'" :dot="$f->is_active">
                                {{ $f->is_active ? 'Aktiv' : 'Inaktiv' }}
                            </x-status-badge>
                        </div>
                        <div class="text-[12px] text-[#64748d]">
                            {{ $typeLabels[$f->type] ?? $f->type }} · {{ $f->show_in_postbit ? 'Profil & Beiträge' : 'Nur Profil' }}
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <a href="{{ route('acp.profile-fields.edit', $f) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                        <x-acp-action-menu label="Weitere Aktionen für {{ $f->name }}">
                            <form method="POST" action="{{ route('acp.profile-fields.toggle', $f) }}">
                                @csrf
                                <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">
                                    {{ $f->is_active ? 'Deaktivieren' : 'Aktivieren' }}
                                </button>
                            </form>
                            <div class="my-1 border-t border-[#edf2f7]"></div>
                            <form method="POST" action="{{ route('acp.profile-fields.destroy', $f) }}" onsubmit="return confirm('Profilfeld „{{ addslashes($f->name) }}“ wirklich löschen?')">
                                @csrf @method('DELETE')
                                <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#b42331] hover:bg-[#fee8eb] cursor-pointer">Löschen</button>
                            </form>
                        </x-acp-action-menu>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-[13px] text-[#64748d]">Noch keine eigenen Profilfelder angelegt.</div>
            @endforelse
        </div>
    </div>
@endsection
