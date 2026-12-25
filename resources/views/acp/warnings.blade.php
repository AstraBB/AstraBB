@extends('layouts.acp')

@section('title', 'Verwarnungen')

@section('content')
    @if (! $warningsEnabled)
        <div class="rounded-[6px] bg-[#fff2d8] border border-[#f9b900]/45 px-4 py-3 text-[12.5px] text-[#8a5200] flex flex-wrap items-center justify-between gap-2">
            <span>Das Modul <strong>Verwarnungs-System</strong> ist aktuell deaktiviert. Aktiviere es in den Modul-Einstellungen, um Verwarnungen im Forum zu nutzen.</span>
            <a href="{{ route('acp.settings', 'features') }}" class="obb-btn">Zu Module &amp; Features</a>
        </div>
    @endif

    {{-- Escalation Rules & Thresholds (Directly configurable right here!) --}}
    <form method="POST" action="{{ route('acp.warnings.settings') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        @csrf
        @method('PUT')
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Verwarnungs-Regeln &amp; automatische Sanktionen</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Lege fest, ab wie vielen gleichzeitig aktiven Punkten automatisch Maßnahmen greifen.</p>
            </div>
            <button type="submit" class="acp-btn-primary">Regeln speichern <span>›</span></button>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
            {{-- Stage 1: Info --}}
            <div class="rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] p-4">
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <span class="text-[12.5px] font-semibold text-[#061b31]">Stufe 1: Hinweis</span>
                    <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] acp-mono text-[10px] font-semibold">
                        1{{ $muteThreshold > 1 ? '–'.($muteThreshold - 1) : '+' }} Pkt.
                    </span>
                </div>
                <p class="text-[12px] text-[#50617a] leading-relaxed">
                    Benutzer erhält eine Glocken-Benachrichtigung, die Punkte werden im Profil &amp; ACP gezählt, noch keine Einschränkung.
                </p>
            </div>

            {{-- Stage 2: Write Mute --}}
            <div class="rounded-[6px] bg-[#fffcf2] border border-[#f9b900]/45 p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[12.5px] font-semibold text-[#8a5200]">Stufe 2: Schreibsperre</span>
                    <span class="px-2 py-0.5 rounded-[4px] bg-white border border-[#f9b900]/45 text-[#8a5200] acp-mono text-[10px] font-semibold">
                        {{ $muteThreshold > 0 ? 'ab '.$muteThreshold.' Pkt.' : 'Aus' }}
                    </span>
                </div>
                <p class="text-[11.5px] text-[#64748d]">Blockiert neue Themen, Antworten &amp; Shoutbox-Posts, bis Punkte ablaufen oder gelöscht werden.</p>
                <div class="flex items-center gap-2 pt-1">
                    <label class="text-[11.5px] font-medium text-[#50617a]">Ab Punkten:</label>
                    <input type="number" name="warning_mute_points" value="{{ old('warning_mute_points', $muteThreshold) }}" min="0" max="100" class="obb-input w-20 acp-mono !py-1 bg-white">
                    <span class="text-[11px] text-[#64748d]">(0 = aus)</span>
                </div>
            </div>

            {{-- Stage 3: Auto Ban --}}
            <div class="rounded-[6px] bg-[#fff5f6] border border-[#f9c2cb] p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[12.5px] font-semibold text-[#be123c]">Stufe 3: Auto-Sperre (Ban)</span>
                    <span class="px-2 py-0.5 rounded-[4px] bg-white border border-[#f9c2cb] text-[#d8351e] acp-mono text-[10px] font-semibold">
                        {{ $banThreshold > 0 ? 'ab '.$banThreshold.' Pkt.' : 'Aus' }}
                    </span>
                </div>
                <p class="text-[11.5px] text-[#64748d]">Sperrt das Benutzerkonto automatisch, sobald diese aktive Gesamtpunktzahl erreicht wird.</p>
                <div class="flex items-center gap-2 pt-1">
                    <label class="text-[11.5px] font-medium text-[#50617a]">Ab Punkten:</label>
                    <input type="number" name="warning_ban_points" value="{{ old('warning_ban_points', $banThreshold) }}" min="0" max="100" class="obb-input w-20 acp-mono !py-1 bg-white">
                    <span class="text-[11px] text-[#64748d]">(0 = aus)</span>
                </div>
            </div>
        </div>
    </form>

    {{-- Issue New Warning --}}
    @if ($warningsEnabled)
        <form method="POST" action="{{ route('acp.warnings.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            @csrf
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                <h2 class="text-[14px] font-semibold text-[#061b31]">Neue Verwarnung aussprechen</h2>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Benutzer</label>
                    <select name="user_id" required class="obb-input w-full">
                        <option value="">— Mitglied wählen —</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected(old('user_id') == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Begründung</label>
                    <input type="text" name="reason" value="{{ old('reason') }}" required placeholder="z. B. Beleidigung, Spam, Verstoß gegen Forenregeln" class="obb-input w-full">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Punkte</label>
                        <input type="number" name="points" value="{{ old('points', 1) }}" min="1" max="10" required class="obb-input w-full acp-mono">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Ablauf (Tage)</label>
                        <input type="number" name="expires_days" value="{{ old('expires_days', 30) }}" min="0" max="365" title="0 = dauerhaft" class="obb-input w-full acp-mono">
                    </div>
                </div>
                <div class="md:col-span-4">
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Interne Notiz (optional, nur für Team sichtbar)</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Zusätzlicher Kontext für Moderatoren…" class="obb-input w-full">
                </div>
            </div>

            <div class="px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
                <button type="submit" class="acp-btn-primary">Verwarnung erteilen <span>›</span></button>
            </div>
        </form>
    @endif

    {{-- Users with Warnings (1-click Clear All per User) --}}
    @if ($warnedUsers->isNotEmpty())
        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
                <div>
                    <h2 class="text-[14px] font-semibold text-[#061b31]">Verwarnte Benutzer</h2>
                    <p class="text-[12px] text-[#64748d] mt-0.5">Alle Verwarnungen eines Mitglieds gesammelt auf einen Klick entfernen.</p>
                </div>
                <span class="acp-mono text-[11px] text-[#64748d]">{{ $warnedUsers->count() }} Benutzer</span>
            </div>
            <div class="divide-y divide-[#edf2f7]">
                @foreach ($warnedUsers as $entry)
                    @php
                        $wu = $entry['user'];
                        $wuAvatar = $wu->resolvedAvatarUrl();
                    @endphp
                    <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-3 hover:bg-[#f8fafd] transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($wuAvatar)
                                <img src="{{ $wuAvatar }}" alt="{{ $wu->name }}" class="w-8 h-8 rounded-full object-cover border border-[#e5edf5] shrink-0">
                            @else
                                <span class="w-8 h-8 rounded-full bg-[#00a6f4] text-white text-[11.5px] font-semibold flex items-center justify-center shrink-0">
                                    {{ strtoupper(mb_substr($wu->name, 0, 1)) }}
                                </span>
                            @endif
                            <div class="min-w-0">
                                <a href="{{ route('acp.users.edit', $wu) }}" class="text-[13px] font-semibold text-[#061b31] hover:text-[#00a6f4] truncate block">{{ $wu->name }}</a>
                                <div class="text-[11.5px] text-[#64748d] flex items-center gap-2">
                                    <span class="acp-mono {{ $entry['active_points'] > 0 ? 'text-[#d8351e] font-semibold' : 'text-[#50617a]' }}">{{ $entry['active_points'] }} aktive Punkte</span>
                                    <span>&middot;</span>
                                    <span>{{ $entry['total_count'] }} {{ $entry['total_count'] === 1 ? 'Verwarnung' : 'Verwarnungen' }} insgesamt</span>
                                    @if ($wu->is_banned)
                                        <span>&middot;</span>
                                        <span class="text-[#d8351e] font-semibold">Gesperrt</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('acp.users.edit', $wu) }}" class="obb-btn">Benutzer öffnen</a>
                            <form method="POST" action="{{ route('acp.warnings.clear-user', $wu) }}" class="inline" onsubmit="return confirm('Wirklich ALLE {{ $entry['total_count'] }} Verwarnungen von {{ $wu->name }} unwiderruflich löschen?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="obb-btn-danger">Alle löschen</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Warnings Table --}}
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-[14px] font-semibold text-[#061b31]">Verwarnungs-Protokoll</h2>
            <div class="inline-flex items-center gap-1.5 text-[12px]">
                <a href="{{ route('acp.warnings.index', ['status' => 'all']) }}" class="px-2.5 py-1 rounded-[4px] border {{ $filter === 'all' ? 'bg-[#f0f9ff] border-[#dff2fe] text-[#00a6f4] font-semibold' : 'bg-white border-[#e5edf5] text-[#50617a]' }}">Alle</a>
                <a href="{{ route('acp.warnings.index', ['status' => 'active']) }}" class="px-2.5 py-1 rounded-[4px] border {{ $filter === 'active' ? 'bg-[#f0f9ff] border-[#dff2fe] text-[#00a6f4] font-semibold' : 'bg-white border-[#e5edf5] text-[#50617a]' }}">Aktiv</a>
                <a href="{{ route('acp.warnings.index', ['status' => 'revoked']) }}" class="px-2.5 py-1 rounded-[4px] border {{ $filter === 'revoked' ? 'bg-[#f0f9ff] border-[#dff2fe] text-[#00a6f4] font-semibold' : 'bg-white border-[#e5edf5] text-[#50617a]' }}">Zurückgenommen</a>
            </div>
        </div>

        @if ($warnings->isEmpty())
            <div class="px-6 py-12 text-center text-[13px] text-[#64748d]">
                Keine Verwarnungen vorhanden.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10.5px] uppercase tracking-[0.05em] text-[#64748d]">
                            <th class="px-5 py-2.5">Benutzer</th>
                            <th class="px-4 py-2.5">Grund &amp; Beitrag</th>
                            <th class="px-4 py-2.5 w-24 text-center">Punkte</th>
                            <th class="px-4 py-2.5 w-32">Läuft ab</th>
                            <th class="px-4 py-2.5 w-32">Status</th>
                            <th class="px-5 py-2.5 w-36 text-right">Aktion</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @foreach ($warnings as $w)
                            @php $active = $w->isActive(); @endphp
                            <tr class="hover:bg-[#f8fafd] transition-colors">
                                <td class="px-5 py-3">
                                    <div class="text-[13px] font-semibold text-[#061b31]">
                                        @if ($w->user)
                                            <a href="{{ route('acp.users.edit', $w->user) }}" class="text-[#061b31] hover:text-[#00a6f4]">{{ $w->user->name }}</a>
                                        @else
                                            Gelöschter Benutzer
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-[#64748d]">von {{ $w->issuer?->name ?? 'System' }} &middot; {{ $w->created_at->format('d.m.Y') }}</div>
                                </td>
                                <td class="px-4 py-3 text-[12.5px] text-[#273951]">
                                    <div class="font-medium">{{ $w->reason }}</div>
                                    @if ($w->notes)
                                        <div class="text-[11.5px] text-[#64748d] mt-0.5">{{ $w->notes }}</div>
                                    @endif
                                    @if ($w->post?->thread)
                                        <a href="{{ $w->post->permalinkUrl() }}" target="_blank" class="text-[11px] text-[#00a6f4] hover:underline mt-0.5 inline-block">
                                            Beitrag in „{{ $w->post->thread->title }}“ ↗
                                        </a>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-[4px] acp-mono text-[11px] font-semibold {{ $w->points >= 3 ? 'bg-[#fee8eb] border border-[#f9c2cb] text-[#d8351e]' : 'bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200]' }}">
                                        {{ $w->points }} Pkt.
                                    </span>
                                </td>
                                <td class="px-4 py-3 acp-mono text-[11.5px] text-[#50617a]">
                                    {{ $w->expires_at ? $w->expires_at->format('d.m.Y') : 'Dauerhaft' }}
                                </td>
                                <td class="px-4 py-3 text-[12px]">
                                    @if ($active)
                                        <span class="inline-flex items-center gap-1.5 text-[#be123c] font-medium">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#d8351e]"></span> Aktiv
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#f1f5f9] border border-[#d4dee9] text-[#50617a] acp-mono text-[10px]">{{ $w->statusLabel() }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    @if ($active)
                                        <form method="POST" action="{{ route('acp.warnings.revoke', $w) }}" class="inline" onsubmit="return confirm('Diese Verwarnung zurücknehmen?')">
                                            @csrf
                                            <button type="submit" class="obb-btn">Zurücknehmen</button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-[#95a4ba]">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($warnings->hasPages())
                <div class="px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5]">
                    {{ $warnings->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
