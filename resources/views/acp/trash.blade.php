@extends('layouts.acp')

@section('title', 'Papierkorb')

@section('content')
    <div class="space-y-6">
        {{-- Deleted Threads --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
                <div>
                    <h2 class="text-[14.5px] font-semibold text-[#061b31]">Gelöschte Themen ({{ $trashedThreads->count() }})</h2>
                    <p class="text-[12px] text-[#64748d] mt-0.5">Wiederherstellbare Themen aus dem Papierkorb.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10.5px] uppercase tracking-[0.05em] text-[#64748d]">
                            <th class="px-5 py-2.5">Thema</th>
                            <th class="px-4 py-2.5">Forum</th>
                            <th class="px-4 py-2.5">Autor</th>
                            <th class="px-4 py-2.5">Gelöscht am / von</th>
                            <th class="px-5 py-2.5 text-right">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @forelse ($trashedThreads as $t)
                            <tr class="hover:bg-[#f8fafd]">
                                <td class="px-5 py-3 text-[13px] font-semibold text-[#061b31]">{{ $t->title }}</td>
                                <td class="px-4 py-3 text-[12.5px] text-[#50617a]">{{ $t->board?->title ?? '–' }}</td>
                                <td class="px-4 py-3 text-[12.5px] text-[#50617a]">{{ $t->user?->name ?? 'Gast' }}</td>
                                <td class="px-4 py-3 text-[12px] text-[#64748d]">
                                    {{ $t->deleted_at?->format('d.m.Y, H:i') }}
                                    @if ($t->deletedBy)
                                        · von {{ $t->deletedBy->name }}
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-1.5">
                                    <form method="POST" action="{{ route('acp.trash.threads.restore', $t->id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="obb-btn">Wiederherstellen</button>
                                    </form>
                                    <form method="POST" action="{{ route('acp.trash.threads.force-delete', $t->id) }}" class="inline" onsubmit="return confirm('Thema unwiderruflich löschen?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="obb-btn-danger">Endgültig löschen</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-[13px] text-[#64748d]">Keine gelöschten Themen im Papierkorb.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Deleted Posts --}}
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
                <div>
                    <h2 class="text-[14.5px] font-semibold text-[#061b31]">Gelöschte Einzelbeiträge ({{ $trashedPosts->count() }})</h2>
                    <p class="text-[12px] text-[#64748d] mt-0.5">Einzeln gelöschte Beiträge können direkt in ihr ursprüngliches Thema zurückgeholt werden.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10.5px] uppercase tracking-[0.05em] text-[#64748d]">
                            <th class="px-5 py-2.5">Beitrag / Vorschau</th>
                            <th class="px-4 py-2.5">Thema</th>
                            <th class="px-4 py-2.5">Autor</th>
                            <th class="px-4 py-2.5">Gelöscht am / von</th>
                            <th class="px-5 py-2.5 text-right">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @forelse ($trashedPosts as $p)
                            <tr class="hover:bg-[#f8fafd]">
                                <td class="px-5 py-3 text-[12.5px] text-[#061b31] max-w-md truncate">
                                    <span class="acp-mono text-[11px] text-[#64748d] mr-1">#{{ $p->id }}</span>
                                    {{ \Illuminate\Support\Str::limit(strip_tags($p->body), 110) }}
                                </td>
                                <td class="px-4 py-3 text-[12.5px] text-[#50617a]">{{ $p->thread?->title ?? '(Thema gelöscht)' }}</td>
                                <td class="px-4 py-3 text-[12.5px] text-[#50617a]">{{ $p->user?->name ?? 'Gast' }}</td>
                                <td class="px-4 py-3 text-[12px] text-[#64748d]">
                                    {{ $p->deleted_at?->format('d.m.Y, H:i') }}
                                    @if ($p->deletedBy)
                                        · von {{ $p->deletedBy->name }}
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-1.5">
                                    @if ($p->thread)
                                        <form method="POST" action="{{ route('acp.trash.posts.restore', $p->id) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="obb-btn">Wiederherstellen</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('acp.trash.posts.force-delete', $p->id) }}" class="inline" onsubmit="return confirm('Beitrag unwiderruflich löschen?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="obb-btn-danger">Endgültig löschen</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-[13px] text-[#64748d]">Keine gelöschten Einzelbeiträge im Papierkorb.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
