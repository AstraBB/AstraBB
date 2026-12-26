@extends('layouts.acp')

@section('title', 'Benutzerränge')

@section('content')
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Konfigurierte Benutzerränge</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Ränge werden automatisch anhand der Beitragszahl oder der Benutzergruppe vergeben.</p>
            </div>
            <div class="flex items-center gap-2.5">
                <span class="text-[12px] text-[#64748d]">{{ $ranks->count() }} Ränge</span>
                <a href="{{ route('acp.ranks.create') }}" class="acp-btn-primary !min-h-[34px] !py-1.5 !px-3.5 !text-[12.5px]">+ Neuer Rang</a>
            </div>
        </div>

        <div class="hidden md:block">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] text-[12px] font-semibold text-[#51627A]">
                        <th class="px-4 py-2.5">Rangtitel</th>
                        <th class="px-3 py-2.5 w-28 text-center">Ab Beiträgen</th>
                        <th class="px-3 py-2.5 w-36 text-center">Sterne / Grafik</th>
                        <th class="px-3 py-2.5 w-44">Gruppenbindung</th>
                        <th class="px-4 py-2.5 w-36 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @forelse ($ranks as $r)
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="px-4 py-3 text-[13px] font-semibold text-[#061b31]">
                                <a href="{{ route('acp.ranks.edit', $r) }}" class="hover:text-[#0084d1]">{{ $r->title }}</a>
                            </td>
                            <td class="px-3 py-3 text-center acp-num text-[12.5px] text-[#50617a]">{{ number_format($r->min_posts, 0, ',', '.') }}</td>
                            <td class="px-3 py-3 text-center text-[#d97706]">
                                @if ($r->icon_path)
                                    <span class="inline-flex items-center gap-1.5 text-[11.5px] text-[#50617a]">
                                        <img src="{{ str_starts_with($r->icon_path, '/') ? $r->icon_path : asset($r->icon_path) }}" alt="" class="h-4 w-auto object-contain" onerror="this.style.display='none'">
                                        <span>(&times;{{ $r->stars }})</span>
                                    </span>
                                @else
                                    <span class="tracking-widest">@for ($s = 0; $s < $r->stars; $s++)&#9733;@endfor</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-[12.5px] text-[#50617a]">
                                @if ($r->userGroup)
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] font-medium" style="color: {{ $r->userGroup->resolvedLightColor() }}">{{ $r->userGroup->title }}</span>
                                @else
                                    <span class="text-[#64748d]">Alle</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('acp.ranks.edit', $r) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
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
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-[13px] text-[#64748d]">Noch keine Benutzerränge angelegt.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Responsive Mobile Cards (< md) --}}
        <div class="md:hidden divide-y divide-[#edf2f7]">
            @forelse ($ranks as $r)
                <div class="p-4 flex items-start justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <a href="{{ route('acp.ranks.edit', $r) }}" class="text-[13.5px] font-semibold text-[#061b31] hover:text-[#0084d1] block break-words">{{ $r->title }}</a>
                        <div class="flex flex-wrap items-center gap-2 text-[12px] text-[#64748d]">
                            <span>Ab {{ number_format($r->min_posts, 0, ',', '.') }} Beiträgen</span>
                            <span>·</span>
                            <span>{{ $r->userGroup?->title ?? 'Alle Gruppen' }}</span>
                        </div>
                        <div class="text-[#d97706] text-[12px]">
                            @if ($r->icon_path)
                                <span class="inline-flex items-center gap-1.5 text-[#50617a]">
                                    <img src="{{ str_starts_with($r->icon_path, '/') ? $r->icon_path : asset($r->icon_path) }}" alt="" class="h-4 w-auto object-contain" onerror="this.style.display='none'">
                                    <span>(&times;{{ $r->stars }})</span>
                                </span>
                            @else
                                @for ($s = 0; $s < $r->stars; $s++)&#9733;@endfor
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <a href="{{ route('acp.ranks.edit', $r) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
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
                </div>
            @empty
                <div class="p-8 text-center text-[13px] text-[#64748d]">Noch keine Benutzerränge angelegt.</div>
            @endforelse
        </div>
    </div>
@endsection
