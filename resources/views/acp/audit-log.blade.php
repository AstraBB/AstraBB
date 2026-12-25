@extends('layouts.acp')

@section('title', 'Audit-Log')

@section('content')
    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('acp.audit-log') }}" class="rounded-[6px] bg-white border border-[#e5edf5] p-4 flex flex-wrap items-end gap-3">
        <div class="w-44">
            <label class="block text-[11.5px] font-medium text-[#50617a] mb-1">Kategorie</label>
            <select name="category" class="obb-input w-full">
                <option value="">Alle Bereiche</option>
                <option value="moderation" @selected($category === 'moderation')>Moderation</option>
                <option value="admin" @selected($category === 'admin')>Administration</option>
            </select>
        </div>

        <div class="w-48">
            <label class="block text-[11.5px] font-medium text-[#50617a] mb-1">Teammitglied</label>
            <select name="actor_id" class="obb-input w-full">
                <option value="">Alle Akteure</option>
                @foreach ($actors as $actor)
                    <option value="{{ $actor->id }}" @selected($actorId === $actor->id)>{{ $actor->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex-1 min-w-[200px]">
            <label class="block text-[11.5px] font-medium text-[#50617a] mb-1">Suche</label>
            <input type="text" name="q" value="{{ $search }}" placeholder="Aktion oder Beschreibung durchsuchen…" class="obb-input w-full">
        </div>

        <div class="flex items-center gap-2">
            <button type="submit" class="acp-btn-primary">Filtern</button>
            @if ($category !== '' || $actorId > 0 || $search !== '')
                <a href="{{ route('acp.audit-log') }}" class="obb-btn">Zurücksetzen</a>
            @endif
        </div>
    </form>

    {{-- Audit Log Table --}}
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Moderations- &amp; Admin-Protokoll</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Lückenlose Übersicht aller wichtigen Änderungen im Forum und im ACP.</p>
            </div>
            <span class="acp-mono text-[11px] text-[#64748d]">{{ $logs->total() }} Einträge</span>
        </div>

        @if ($logs->isEmpty())
            <div class="px-6 py-12 text-center text-[13px] text-[#64748d]">
                Noch keine Einträge für diesen Filter vorhanden.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10.5px] uppercase tracking-[0.05em] text-[#64748d]">
                            <th class="px-5 py-2.5 w-36">Zeitpunkt</th>
                            <th class="px-4 py-2.5 w-28">Bereich</th>
                            <th class="px-4 py-2.5 w-40">Akteur</th>
                            <th class="px-4 py-2.5">Beschreibung</th>
                            <th class="px-5 py-2.5 w-32 text-right">IP-Adresse</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @foreach ($logs as $log)
                            <tr class="hover:bg-[#f8fafd] transition-colors">
                                <td class="px-5 py-3 acp-mono text-[11.5px] text-[#50617a] whitespace-nowrap">
                                    {{ $log->created_at?->format('d.m.Y H:i') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($log->category === 'moderation')
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] acp-mono text-[10px] font-semibold uppercase">Mod</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] acp-mono text-[10px] font-semibold uppercase">Admin</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-[12.5px] font-semibold text-[#061b31] whitespace-nowrap">
                                    @if ($log->user)
                                        <a href="{{ route('acp.users.edit', $log->user) }}" class="text-[#061b31] hover:text-[#00a6f4]">{{ $log->user->name }}</a>
                                    @else
                                        <span class="text-[#95a4ba]">System</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-[12.5px] text-[#273951]">
                                    <div>{{ $log->summary }}</div>
                                    <div class="acp-mono text-[10.5px] text-[#95a4ba] mt-0.5">{{ $log->action }}</div>
                                </td>
                                <td class="px-5 py-3 text-right acp-mono text-[11px] text-[#64748d] whitespace-nowrap">
                                    {{ $log->ip_address ?: '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5]">
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
