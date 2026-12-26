@extends('layouts.acp')

@section('title', 'Smilies verwalten')

@section('content')
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Smilies ({{ $smilies->count() }})</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Werden im Editor und beim Rendern von Beiträgen automatisch ersetzt.</p>
            </div>
            <a href="{{ route('acp.smilies.create') }}" class="acp-btn-primary !min-h-[34px] !py-1.5 !px-3.5 !text-[12.5px]">+ Neuer Smiley</a>
        </div>

        <div class="hidden md:block">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] text-[12px] font-semibold text-[#51627A]">
                        <th class="px-5 py-2.5 w-20 text-center">Vorschau</th>
                        <th class="px-4 py-2.5 w-32">Code</th>
                        <th class="px-4 py-2.5">Titel</th>
                        <th class="px-4 py-2.5 w-32">Kategorie</th>
                        <th class="px-4 py-2.5 w-24">Status</th>
                        <th class="px-5 py-2.5 w-36 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @forelse ($smilies as $s)
                        @php $isActive = $s->is_active ?? true; @endphp
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="px-5 py-3 text-center text-[18px]">
                                @if ($s->image_path && (str_starts_with($s->image_path, '/') || file_exists(public_path($s->image_path))))
                                    <img src="{{ str_starts_with($s->image_path, '/') ? $s->image_path : asset($s->image_path) }}" alt="{{ $s->title }}" class="inline h-5">
                                @else
                                    {{ $s->fallback_glyph }}
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] acp-mono text-[12px] font-semibold text-[#061b31]">{{ $s->code }}</span>
                            </td>
                            <td class="px-4 py-3 text-[13px] font-medium text-[#273951]">
                                <a href="{{ route('acp.smilies.edit', $s) }}" class="hover:text-[#0084d1]">{{ $s->title }}</a>
                            </td>
                            <td class="px-4 py-3 text-[12.5px] text-[#64748d]">{{ $s->category ?? 'Standard' }}</td>
                            <td class="px-4 py-3">
                                <x-status-badge :variant="$isActive ? 'success' : 'neutral'" :dot="$isActive">
                                    {{ $isActive ? 'Aktiv' : 'Inaktiv' }}
                                </x-status-badge>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('acp.smilies.edit', $s) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                                    <x-acp-action-menu label="Weitere Aktionen für {{ $s->title }}">
                                        <form method="POST" action="{{ route('acp.smilies.destroy', $s) }}" onsubmit="return confirm('Smiley „{{ addslashes($s->code) }}“ löschen?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#b42331] hover:bg-[#fee8eb] cursor-pointer">Löschen</button>
                                        </form>
                                    </x-acp-action-menu>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-[13px] text-[#64748d]">Noch keine Smilies angelegt.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Responsive Mobile Cards (< md) --}}
        <div class="md:hidden divide-y divide-[#edf2f7]">
            @forelse ($smilies as $s)
                @php $isActive = $s->is_active ?? true; @endphp
                <div class="p-4 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-8 h-8 rounded-[5px] bg-[#f8fafd] border border-[#e5edf5] flex items-center justify-center text-[18px] shrink-0">
                            @if ($s->image_path && (str_starts_with($s->image_path, '/') || file_exists(public_path($s->image_path))))
                                <img src="{{ str_starts_with($s->image_path, '/') ? $s->image_path : asset($s->image_path) }}" alt="{{ $s->title }}" class="h-5">
                            @else
                                {{ $s->fallback_glyph }}
                            @endif
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <a href="{{ route('acp.smilies.edit', $s) }}" class="text-[13.5px] font-semibold text-[#061b31] hover:text-[#0084d1]">{{ $s->title }}</a>
                                <span class="acp-mono text-[11px] text-[#50617a]">{{ $s->code }}</span>
                            </div>
                            <div class="mt-0.5 flex items-center gap-2 text-[11.5px] text-[#64748d]">
                                <span>{{ $s->category ?? 'Standard' }}</span>
                                <x-status-badge :variant="$isActive ? 'success' : 'neutral'">{{ $isActive ? 'Aktiv' : 'Inaktiv' }}</x-status-badge>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <a href="{{ route('acp.smilies.edit', $s) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                        <x-acp-action-menu label="Weitere Aktionen für {{ $s->title }}">
                            <form method="POST" action="{{ route('acp.smilies.destroy', $s) }}" onsubmit="return confirm('Smiley „{{ addslashes($s->code) }}“ löschen?')">
                                @csrf @method('DELETE')
                                <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#b42331] hover:bg-[#fee8eb] cursor-pointer">Löschen</button>
                            </form>
                        </x-acp-action-menu>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-[13px] text-[#64748d]">Noch keine Smilies angelegt.</div>
            @endforelse
        </div>
    </div>
@endsection
