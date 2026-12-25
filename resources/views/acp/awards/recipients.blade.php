@extends('layouts.acp')

@section('title', 'Empfänger: '.$award->name)

@section('content')
    <div class="space-y-5">
        <div class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-4 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-full flex items-center justify-center text-white shrink-0" style="background-color: {{ $award->color }};">
                        {!! $award->renderIconSvg('w-4 h-4') !!}
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-[16px] font-semibold text-[#061b31] truncate">{{ $award->name }} – Empfänger</h2>
                        <p class="text-[12px] text-[#51627A]">{{ $award->description }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('acp.awards.edit', $award) }}" class="acp-btn-secondary">Bearbeiten</a>
                    <a href="{{ route('acp.awards.index') }}" class="acp-btn-secondary">← Zurück zur Liste</a>
                </div>
            </div>

            {{-- Manual Grant Section (only if grant_mode allows manual) --}}
            @if ($award->isManualAllowed())
                <div class="p-5 border-b border-[#e5edf5] bg-[#fcfdff] space-y-3">
                    <div class="text-[13.5px] font-semibold text-[#061b31]">Manuell vergeben</div>
                    <form method="GET" action="{{ route('acp.awards.recipients', $award) }}" class="flex flex-wrap items-center gap-2">
                        <input type="search" name="member_q" value="{{ $memberSearch }}" placeholder="Mitglied suchen…" class="obb-input w-60">
                        <button type="submit" class="obb-btn">Mitglied suchen</button>
                    </form>
                    <form method="POST" action="{{ route('acp.awards.recipients.grant', $award) }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                        @csrf
                        <div class="md:col-span-4">
                            <label for="grant-user" class="block text-[12px] font-medium text-[#51627A] mb-1">Mitglied</label>
                            <select id="grant-user" name="user_id" required class="obb-input w-full">
                                @foreach ($candidateUsers as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} (#{{ $u->id }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-5">
                            <label for="grant-reason" class="block text-[12px] font-medium text-[#51627A] mb-1">Interne Begründung (nur im ACP sichtbar)</label>
                            <input id="grant-reason" type="text" name="reason" maxlength="255" placeholder="z. B. Besonderes Engagement im Community-Event" class="obb-input w-full">
                        </div>
                        <div class="md:col-span-3">
                            <button type="submit" class="acp-btn-primary w-full">Auszeichnung vergeben</button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Active Recipients Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8fafd] border-b border-[#e5edf5] text-[12px] font-semibold text-[#51627A]">
                            <th class="px-5 py-2.5">Mitglied</th>
                            <th class="px-4 py-2.5">Quelle</th>
                            <th class="px-4 py-2.5">Vergeben am</th>
                            <th class="px-4 py-2.5">Interne Notiz</th>
                            <th class="px-5 py-2.5 text-right">Aktion</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @forelse ($activeGrants as $grant)
                            <tr class="hover:bg-[#f8fafd]">
                                <td class="px-5 py-3 text-[13.5px] font-medium text-[#061b31]">
                                    @if ($grant->user)
                                        <a href="{{ route('members.show', $grant->user) }}" class="hover:underline">{{ $grant->user->name }}</a>
                                    @else
                                        <span class="text-[#64748d]">Gelöschter Benutzer</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-[12.5px] text-[#51627A]">
                                    {{ match ($grant->source) { 'manual' => 'Manuell'.($grant->grantedBy ? ' ('.$grant->grantedBy->name.')' : ''), 'backfill' => 'Nachberechnung', default => 'Automatisch' } }}
                                </td>
                                <td class="px-4 py-3 text-[12.5px] text-[#64748d] acp-num">
                                    {{ $grant->granted_at?->format('d.m.Y, H:i') }}
                                </td>
                                <td class="px-4 py-3 text-[12px] text-[#64748d]">
                                    {{ $grant->reason ?: '–' }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    @if ($grant->user)
                                        <form method="POST" action="{{ route('acp.awards.recipients.revoke', [$award, $grant->user]) }}" class="inline-flex items-center gap-1.5 m-0" onsubmit="return confirm('Auszeichnung bei {{ addslashes($grant->user->name) }} wirklich entziehen? Automatische Wiedervergabe wird dadurch gesperrt.')">
                                            @csrf
                                            <input type="text" name="reason" maxlength="255" placeholder="Begründung (optional)" class="obb-input !h-[30px] !py-1 !text-[12px] w-40">
                                            <button type="submit" class="obb-btn-danger">Entziehen</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-[13.5px] text-[#64748d]">
                                    Noch keine aktiven Empfänger für diese Auszeichnung.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($activeGrants->hasPages())
                <div class="px-5 py-3.5 border-t border-[#e5edf5]">
                    {{ $activeGrants->links('partials.origin-pagination') }}
                </div>
            @endif
        </div>

        {{-- Revoked / Blocked Auto-Regrant Table --}}
        @if ($revokedGrants->isNotEmpty())
            <div class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                    <h3 class="text-[14px] font-semibold text-[#061b31]">Entzogene Vergaben (automatische Wiedervergabe gesperrt)</h3>
                </div>
                <div class="divide-y divide-[#edf2f7]">
                    @foreach ($revokedGrants as $rev)
                        <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-3 text-[13px]">
                            <div>
                                <strong class="text-[#061b31]">{{ $rev->user?->name ?? 'Gelöscht' }}</strong>
                                <span class="text-[#64748d] ml-2">Entzogen am {{ $rev->revoked_at?->format('d.m.Y, H:i') }}@if ($rev->revokedBy) von {{ $rev->revokedBy->name }}@endif</span>
                                @if ($rev->revoke_reason)
                                    <span class="text-[#51627A] ml-2">· Grund: {{ $rev->revoke_reason }}</span>
                                @endif
                            </div>
                            @if ($rev->user)
                                <form method="POST" action="{{ route('acp.awards.recipients.unblock', [$award, $rev->user]) }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="obb-btn">Sperre aufheben</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection
