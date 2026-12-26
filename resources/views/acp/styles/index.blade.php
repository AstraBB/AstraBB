@extends('layouts.acp')

@section('title', 'Styles')

@section('content')
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Installierte Styles</h2>
                <div class="text-[12px] text-[#64748d] mt-0.5">{{ trans_choice('astrabb.styles', $styles->count(), ['formatted' => number_format($styles->count(), 0, ',', '.')]) }}</div>
            </div>
            <a href="{{ route('acp.styles.create') }}" class="acp-btn-primary !min-h-[34px] !py-1.5 !px-3.5 !text-[12.5px]">+ Neuer Style / Import</a>
        </div>

        <div class="hidden lg:block">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] text-[12px] font-semibold text-[#51627A]">
                        <th class="px-5 py-2.5">Style-Name</th>
                        <th class="px-5 py-2.5">Template-Pack &amp; Ressourcen</th>
                        <th class="px-5 py-2.5 w-28">Status</th>
                        <th class="px-5 py-2.5 w-36 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @forelse ($styles as $s)
                        @php $pack = $s->templatePack(); @endphp
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="px-5 py-3.5 align-middle">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('acp.styles.edit', $s) }}" class="text-[13.5px] font-semibold text-[#061b31] hover:text-[#0084d1]">{{ $s->name }}</a>
                                    @if ($s->is_default)
                                        <x-status-badge variant="info">Standard</x-status-badge>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 align-middle text-[11.5px] text-[#50617a] space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($pack)
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[#0069a8] acp-mono text-[10.5px] font-semibold">Pack: {{ $pack }}</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] text-[#64748d] text-[11px]">Standard-Templates</span>
                                    @endif
                                    @if ($s->custom_css)
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#805100] acp-mono text-[10.5px] font-semibold">Custom CSS</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-[#64748d]">
                                    Logo: <code class="acp-mono">{{ $s->logo_path ?: 'Text-Standard' }}</code> · Icons: <code class="acp-mono">{{ $s->icon_pack_dir }}</code>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 align-middle">
                                <x-status-badge :variant="$s->is_active ? 'success' : 'neutral'" :dot="$s->is_active">
                                    {{ $s->is_active ? 'Aktiv' : 'Inaktiv' }}
                                </x-status-badge>
                            </td>
                            <td class="px-5 py-3.5 align-middle text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('acp.styles.edit', $s) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                                    <x-acp-action-menu label="Weitere Aktionen für {{ $s->name }}">
                                        <a role="menuitem" href="{{ route('acp.styles.export', $s) }}" class="block px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd]">Als JSON exportieren</a>
                                        @if (!$s->is_default)
                                            <form method="POST" action="{{ route('acp.styles.default', $s) }}">
                                                @csrf
                                                <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Als Standard festlegen</button>
                                            </form>
                                            <div class="my-1 border-t border-[#edf2f7]"></div>
                                            <form method="POST" action="{{ route('acp.styles.destroy', $s) }}" onsubmit="return confirm('Style „{{ addslashes($s->name) }}“ wirklich dauerhaft löschen?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#b42331] hover:bg-[#fee8eb] cursor-pointer">Löschen</button>
                                            </form>
                                        @endif
                                    </x-acp-action-menu>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-[13px] text-[#64748d]">Keine Styles vorhanden.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Responsive Stacked Cards (< lg) --}}
        <div class="lg:hidden divide-y divide-[#edf2f7]">
            @forelse ($styles as $s)
                @php $pack = $s->templatePack(); @endphp
                <div class="p-4 space-y-2 min-w-0">
                    <div class="flex items-start justify-between gap-2.5 min-w-0">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <a href="{{ route('acp.styles.edit', $s) }}" class="text-[14px] font-semibold text-[#061b31] hover:text-[#0084d1] break-words">{{ $s->name }}</a>
                                @if ($s->is_default)
                                    <x-status-badge variant="info">Standard</x-status-badge>
                                @endif
                                <x-status-badge :variant="$s->is_active ? 'success' : 'neutral'" :dot="$s->is_active">
                                    {{ $s->is_active ? 'Aktiv' : 'Inaktiv' }}
                                </x-status-badge>
                            </div>
                            <div class="mt-1 text-[11.5px] text-[#64748d] break-all">
                                {{ $pack ? 'Pack: '.$pack : 'Standard-Templates' }} · Logo: <code class="acp-mono">{{ $s->logo_path ?: 'Text' }}</code>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <a href="{{ route('acp.styles.edit', $s) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                            <x-acp-action-menu label="Weitere Aktionen für {{ $s->name }}">
                                <a role="menuitem" href="{{ route('acp.styles.export', $s) }}" class="block px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd]">Als JSON exportieren</a>
                                @if (!$s->is_default)
                                    <form method="POST" action="{{ route('acp.styles.default', $s) }}">
                                        @csrf
                                        <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Als Standard festlegen</button>
                                    </form>
                                    <div class="my-1 border-t border-[#edf2f7]"></div>
                                    <form method="POST" action="{{ route('acp.styles.destroy', $s) }}" onsubmit="return confirm('Style „{{ addslashes($s->name) }}“ wirklich dauerhaft löschen?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#b42331] hover:bg-[#fee8eb] cursor-pointer">Löschen</button>
                                    </form>
                                @endif
                            </x-acp-action-menu>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-[13px] text-[#64748d]">Keine Styles vorhanden.</div>
            @endforelse
        </div>
    </div>
@endsection
