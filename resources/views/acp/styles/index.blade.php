@extends('layouts.acp')

@section('title', 'Styles')

@section('content')
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
            <h2 class="text-[14px] font-semibold text-[#061b31]">Installierte Styles</h2>
            <span class="acp-mono text-[11px] text-[#64748d]">{{ trans_choice('astrabb.styles', $styles->count(), ['formatted' => number_format($styles->count(), 0, ',', '.')]) }}</span>
        </div>

        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10.5px] uppercase tracking-[0.05em] text-[#64748d]">
                        <th class="px-5 py-2.5">Style-Name</th>
                        <th class="px-5 py-2.5">Template-Pack &amp; Ressourcen</th>
                        <th class="px-5 py-2.5 w-28">Status</th>
                        <th class="px-5 py-2.5 w-px whitespace-nowrap text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @foreach ($styles as $s)
                        @php $pack = $s->templatePack(); @endphp
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="px-5 py-3.5 align-middle">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[13.5px] font-semibold text-[#061b31]">{{ $s->name }}</span>
                                    @if ($s->is_default)
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] acp-mono text-[9.5px] font-semibold uppercase">Standard</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 align-middle text-[11.5px] text-[#50617a] space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($pack)
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] acp-mono text-[10px] font-semibold">Pack: {{ $pack }}</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] text-[#64748d] acp-mono text-[10px]">Standard-Templates</span>
                                    @endif
                                    @if ($s->custom_css)
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#925800] acp-mono text-[10px] font-semibold">Custom CSS</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-[#7d8ba4]">
                                    Logo: <code>{{ $s->logo_path ?: 'Standard' }}</code> · Icons: <code>{{ $s->icon_pack_dir }}</code>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 align-middle">
                                @if ($s->is_active)
                                    <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#046c3a]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]"></span> Aktiv
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[12px] text-[#7d8ba4]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#bac8da]"></span> Inaktiv
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 align-middle text-right whitespace-nowrap">
                                <div class="inline-flex flex-nowrap items-center justify-end gap-1.5">
                                    <a href="{{ route('acp.styles.edit', $s) }}" class="obb-btn">Bearbeiten</a>
                                    <a href="{{ route('acp.styles.export', $s) }}" class="obb-btn">JSON</a>
                                    @if (!$s->is_default)
                                        <form method="POST" action="{{ route('acp.styles.default', $s) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="obb-btn">Als Standard</button>
                                        </form>
                                        <form method="POST" action="{{ route('acp.styles.destroy', $s) }}" class="inline" onsubmit="return confirm('Style „{{ addslashes($s->name) }}“ wirklich dauerhaft löschen?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="obb-btn-danger">Löschen</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Compact Narrow / Mobile List (< lg): Style name, status & primary action immediately visible --}}
        <div class="lg:hidden divide-y divide-[#edf2f7]">
            @foreach ($styles as $s)
                @php $pack = $s->templatePack(); @endphp
                <div class="p-4 space-y-2.5 min-w-0">
                    <div class="flex flex-wrap items-start justify-between gap-2.5 min-w-0">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[14px] font-semibold text-[#061b31] break-words">{{ $s->name }}</span>
                                @if ($s->is_default)
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] acp-mono text-[9.5px] font-semibold uppercase">Standard</span>
                                @endif
                            </div>
                            <div class="mt-1 text-[12px]">
                                @if ($s->is_active)
                                    <span class="inline-flex items-center gap-1.5 font-medium text-[#046c3a]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]"></span> Aktiv
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[#7d8ba4]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#bac8da]"></span> Inaktiv
                                    </span>
                                @endif
                            </div>
                        </div>

                        <a href="{{ route('acp.styles.edit', $s) }}" class="obb-btn shrink-0">Bearbeiten</a>
                    </div>

                    <details class="rounded-[5px] border border-[#e5edf5] bg-[#f8fafd] px-3 py-2 text-[12px]">
                        <summary class="cursor-pointer font-medium text-[#273951] select-none">Details &amp; weitere Aktionen</summary>
                        <div class="mt-2.5 pt-2.5 border-t border-dashed border-[#e5edf5] space-y-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($pack)
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] acp-mono text-[10px] font-semibold">Pack: {{ $pack }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-[4px] bg-white border border-[#e5edf5] text-[#64748d] acp-mono text-[10px]">Standard-Templates</span>
                                @endif
                                @if ($s->custom_css)
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#925800] acp-mono text-[10px] font-semibold">Custom CSS</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-[#64748d] break-all">
                                Logo: <code>{{ $s->logo_path ?: 'Standard' }}</code> · Icons: <code>{{ $s->icon_pack_dir }}</code>
                            </div>
                            <div class="pt-2 border-t border-dashed border-[#e5edf5] flex flex-wrap items-center gap-2">
                                <a href="{{ route('acp.styles.export', $s) }}" class="obb-btn">JSON exportieren</a>
                                @if (!$s->is_default)
                                    <form method="POST" action="{{ route('acp.styles.default', $s) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="obb-btn">Als Standard</button>
                                    </form>
                                    <form method="POST" action="{{ route('acp.styles.destroy', $s) }}" class="inline" onsubmit="return confirm('Style „{{ addslashes($s->name) }}“ wirklich dauerhaft löschen?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="obb-btn-danger">Style löschen</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </details>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Create New Style --}}
        <form method="POST" action="{{ route('acp.styles.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden flex flex-col justify-between">
            @csrf
            <div>
                <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                    <h2 class="text-[14px] font-semibold text-[#061b31]">Neuen Style anlegen</h2>
                </div>
                <div class="p-5 space-y-3.5">
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Style-Name</label>
                        <input type="text" name="name" required placeholder="z. B. Mein Custom Style" class="obb-input w-full">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Logo-Pfad (in public/)</label>
                        <input type="text" name="logo_path" placeholder="images/logo.png" class="obb-input w-full">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Icon-Pack Ordner</label>
                        <input type="text" name="icon_pack_dir" value="images/icons/default" class="obb-input w-full">
                    </div>
                </div>
            </div>
            <div class="px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
                <button type="submit" class="acp-btn-primary">Style erstellen <span>›</span></button>
            </div>
        </form>

        {{-- Import Style (.json) --}}
        <form method="POST" action="{{ route('acp.styles.import') }}" enctype="multipart/form-data" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden flex flex-col justify-between">
            @csrf
            <div>
                <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                    <h2 class="text-[14px] font-semibold text-[#061b31]">Style importieren (.json)</h2>
                </div>
                <div class="p-5 space-y-3.5">
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">JSON-Datei hochladen</label>
                        <x-file-input name="style_file" accept=".json,application/json" :required="true" />
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Oder JSON direkt einfügen</label>
                        <textarea name="style_json" rows="4" placeholder='{"name": "Mein Style", "css_vars": {...}}' class="obb-input w-full acp-mono !text-[11.5px]"></textarea>
                    </div>
                </div>
            </div>
            <div class="px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
                <button type="submit" class="acp-btn-primary">Style importieren <span>›</span></button>
            </div>
        </form>
    </div>
@endsection
