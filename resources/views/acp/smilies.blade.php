@extends('layouts.acp')

@section('title', 'Smilies verwalten')

@section('content')
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Aktive Smilies</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Werden im Editor und beim Rendern von Beiträgen automatisch ersetzt.</p>
            </div>
            <span class="acp-mono text-[11px] text-[#64748d]">{{ $smilies->count() }} Smilies</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10.5px] uppercase tracking-[0.05em] text-[#64748d]">
                        <th class="px-5 py-2.5 w-20 text-center">Vorschau</th>
                        <th class="px-4 py-2.5 w-32">Code</th>
                        <th class="px-4 py-2.5">Titel</th>
                        <th class="px-4 py-2.5">Grafikpfad (in public/)</th>
                        <th class="px-5 py-2.5 w-28 text-right">Aktion</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @foreach ($smilies as $s)
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="px-5 py-3 text-center text-[18px]">
                                @if ($s->image_path && file_exists(public_path($s->image_path)))
                                    <img src="{{ asset($s->image_path) }}" alt="{{ $s->title }}" class="inline h-5">
                                @else
                                    {{ $s->fallback_glyph }}
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] acp-mono text-[12px] font-semibold text-[#061b31]">{{ $s->code }}</span>
                            </td>
                            <td class="px-4 py-3 text-[13px] font-medium text-[#273951]">{{ $s->title }}</td>
                            <td class="px-4 py-3 acp-mono text-[11.5px] text-[#64748d]">{{ $s->image_path ?: 'Fallback-Symbol' }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('acp.smilies.destroy', $s) }}" class="inline" onsubmit="return confirm('Smiley „{{ $s->code }}“ löschen?')">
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

    <form method="POST" action="{{ route('acp.smilies.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        @csrf
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
            <h2 class="text-[14px] font-semibold text-[#061b31]">Neuen Smiley hinzufügen</h2>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Smiley-Code</label>
                <input type="text" name="code" required placeholder="z. B. :wink:" class="obb-input w-full acp-mono">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Titel</label>
                <input type="text" name="title" required placeholder="z. B. Zwinkern" class="obb-input w-full">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Fallback-Symbol</label>
                <input type="text" name="fallback_glyph" value="🙂" class="obb-input w-full">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Eigene Grafik (optional)</label>
                <input type="text" name="image_path" placeholder="images/smilies/smile.gif" class="obb-input w-full acp-mono">
            </div>
        </div>

        <div class="px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
            <button type="submit" class="acp-btn-primary">Smiley speichern <span>›</span></button>
        </div>
    </form>
@endsection
