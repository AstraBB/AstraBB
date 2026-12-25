@extends('layouts.acp')

@section('title', 'Gemeldete Beiträge')

@section('content')
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
            <h2 class="text-[14px] font-semibold text-[#061b31]">Beitragsmeldungen</h2>
            <span class="acp-mono text-[11px] text-[#64748d]">{{ $reports->total() }} Einträge</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10.5px] uppercase tracking-[0.05em] text-[#64748d]">
                        <th class="px-5 py-2.5 w-24">Status</th>
                        <th class="px-5 py-2.5">Beitrag &amp; Grund</th>
                        <th class="px-5 py-2.5 w-36">Gemeldet von</th>
                        <th class="px-5 py-2.5 w-36">Datum</th>
                        <th class="px-5 py-2.5 w-32 text-right">Aktion</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @forelse ($reports as $r)
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="px-5 py-3.5 align-top">
                                @if ($r->status === 'open')
                                    <span class="inline-block px-2 py-0.5 rounded-[4px] bg-[#fee8eb] border border-[#f9c2cb] text-[#be123c] acp-mono text-[10px] font-semibold uppercase">Offen</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded-[4px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] acp-mono text-[10px] font-semibold uppercase">Erledigt</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 align-top">
                                @if ($r->post && $r->post->thread)
                                    <div class="flex flex-wrap items-baseline gap-1.5">
                                        <a href="{{ $r->post->permalinkUrl() }}" target="_blank" class="text-[13px] font-semibold text-[#061b31] hover:text-[#00a6f4]">
                                            {{ $r->post->thread->title }}
                                        </a>
                                        <span class="text-[11px] text-[#7d8ba4]">(Autor: {{ $r->post->user->name }})</span>
                                    </div>
                                @endif
                                <div class="text-[12.5px] text-[#50617a] mt-0.5">Grund: <strong class="text-[#061b31]">{{ $r->reason }}</strong></div>
                                @if ($r->resolvedBy)
                                    <div class="text-[11px] text-[#7d8ba4] mt-1">Bearbeitet von {{ $r->resolvedBy->name }} am {{ $r->resolved_at?->format('d.m.Y H:i') }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 align-top text-[12.5px] font-medium text-[#061b31]">{{ $r->reporter->name }}</td>
                            <td class="px-5 py-3.5 align-top acp-mono text-[11px] text-[#64748d]">{{ $r->created_at->format('d.m.Y H:i') }}</td>
                            <td class="px-5 py-3.5 align-top text-right">
                                @if ($r->status === 'open')
                                    <form method="POST" action="{{ route('acp.reports.resolve', $r) }}">
                                        @csrf
                                        <button type="submit" class="acp-btn-secondary !h-[30px] !px-2.5 !text-[11.5px]">Erledigen</button>
                                    </form>
                                @else
                                    <span class="text-[#bac8da]">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-[13px] text-[#64748d]">Keine Meldungen vorhanden.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($reports->hasPages())
        <div>{{ $reports->links() }}</div>
    @endif
@endsection
