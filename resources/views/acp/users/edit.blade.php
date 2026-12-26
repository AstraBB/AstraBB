@extends('layouts.acp')

@section('title', 'Benutzer bearbeiten: '.$user->name)

@section('content')
    @php
        $avatar = $user->resolvedAvatarUrl();
        $activeWarnPts = $user->activeWarningPoints();
        $totalWarnCount = \Illuminate\Support\Facades\Schema::hasTable('user_warnings') ? $user->warnings()->count() : 0;
        $warningsOn = \App\Models\Setting::featureEnabled('feature_warnings');
    @endphp

    <form method="POST" action="{{ route('acp.users.update', $user) }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-4 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    @if ($avatar)
                        <img src="{{ $avatar }}" alt="{{ $user->name }}" class="w-10 h-10 rounded-full object-cover border border-[#e5edf5] shrink-0">
                    @else
                        <span class="w-10 h-10 rounded-full bg-[#00a6f4] text-white text-[14px] font-semibold flex items-center justify-center shrink-0">
                            {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                        </span>
                    @endif
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h2 class="text-[15px] font-semibold text-[#061b31] truncate">{{ $user->name }}</h2>
                            <span class="acp-mono text-[11px] text-[#64748d]">#{{ $user->id }}</span>
                            @if ($warningsOn && $activeWarnPts > 0)
                                <a href="{{ route('acp.warnings.index') }}" class="px-2 py-0.5 rounded-[4px] bg-[#fee8eb] border border-[#f9c2cb] text-[#d8351e] acp-mono text-[10.5px] font-semibold">
                                    {{ $activeWarnPts }} Verwarnungspkt.
                                </a>
                            @endif
                        </div>
                        <div class="text-[12px] text-[#64748d]">Registriert am {{ $user->created_at->format('d.m.Y') }} &middot; {{ trans_choice('astrabb.posts', (int) $user->posts_count, ['formatted' => number_format($user->posts_count, 0, ',', '.')]) }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('members.show', $user) }}" target="_blank" class="obb-btn">Profil ↗</a>
                    <a href="{{ route('acp.users.index') }}" class="obb-btn">← Zurück</a>
                    <button type="submit" class="acp-btn-primary">Speichern <span>›</span></button>
                </div>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Benutzername</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="obb-input w-full">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">E-Mail-Adresse</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="obb-input w-full">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Benutzergruppe</label>
                    @php
                        $canChangeOwnGroup = $canAssignPrivileged || $user->id !== auth()->id();
                        $selectableGroups = $assignableGroups ?? $groups;
                    @endphp
                    @if ($canChangeOwnGroup)
                        <select name="user_group_id" class="obb-input w-full">
                            <option value="">— Keine Gruppe —</option>
                            @foreach ($selectableGroups as $g)
                                <option value="{{ $g->id }}" @selected(old('user_group_id', $user->user_group_id) == $g->id)>{{ $g->title }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="hidden" name="user_group_id" value="{{ $user->user_group_id }}">
                        <input type="text" value="{{ $user->group?->title ?? '— Keine Gruppe —' }}" disabled class="obb-input w-full opacity-75 cursor-not-allowed">
                    @endif
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Herkunft</label>
                    <input type="text" name="location" value="{{ old('location', $user->location) }}" class="obb-input w-full">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Eigener Benutzertitel</label>
                    <input type="text" name="custom_title" value="{{ old('custom_title', $user->custom_title) }}" placeholder="Leer = automatisch über Rang" class="obb-input w-full">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Rang-Sterne (1–10)</label>
                        <input type="number" name="rank_stars" value="{{ old('rank_stars', $user->rank_stars) }}" min="1" max="10" class="obb-input w-full acp-mono">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#50617a] mb-1">Neues Passwort</label>
                        <input type="password" name="new_password" placeholder="Leer = unverändert" class="obb-input w-full">
                    </div>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Signatur (BBCode)</label>
                    <textarea name="signature" rows="4" class="obb-input w-full">{{ old('signature', $user->signature) }}</textarea>
                </div>

                {{-- Permissions & Account Status --}}
                <div class="md:col-span-2 pt-3 border-t border-dashed border-[#e5edf5] space-y-3">
                    <div class="text-[12px] font-semibold text-[#061b31]">Rolle &amp; Kontostatus</div>
                    <div class="flex flex-wrap gap-x-6 gap-y-2.5 text-[12.5px] text-[#273951]">
                        @if ($canAssignPrivileged ?? auth()->user()?->is_admin)
                            <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium">
                                <input type="checkbox" name="is_admin" value="1" @checked($user->is_admin)>
                                <span>Super-Administrator (Vollzugriff)</span>
                            </label>
                        @elseif ($user->is_admin)
                            <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#50617a]">
                                Super-Administrator (nur durch Super-Admin änderbar)
                            </span>
                        @endif
                        @if ($user->id !== auth()->id())
                            <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium text-[#046c3a]">
                                <input type="checkbox" name="is_approved" value="1" @checked($user->is_approved)>
                                <span>Konto ist freigeschaltet</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer font-semibold text-[#d8351e]">
                                <input type="checkbox" name="is_banned" value="1" @checked($user->is_banned)>
                                <span>Benutzer sperren</span>
                            </label>
                        @endif
                    </div>

                    @if ($user->id !== auth()->id())
                        <div>
                            <label class="block text-[12px] font-medium text-[#50617a] mb-1">Grund der Sperrung (optional)</label>
                            <input type="text" name="ban_reason" value="{{ old('ban_reason', $user->ban_reason) }}" placeholder="Wird dem gesperrten Mitglied beim Login angezeigt…" class="obb-input w-full">
                        </div>
                    @endif
                </div>
            </div>

            <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-end gap-2">
                <a href="{{ route('acp.users.index') }}" class="obb-btn">Abbrechen</a>
                <button type="submit" class="acp-btn-primary">Änderungen speichern <span>›</span></button>
            </div>
        </div>
    </form>

    @if ($warningsOn && $totalWarnCount > 0)
        <div class="rounded-[6px] bg-white border border-[#f9c2cb] px-5 py-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-[13px] font-semibold text-[#061b31]">Verwarnungen dieses Benutzers</div>
                <div class="text-[12px] text-[#64748d] mt-0.5">
                    {{ $user->name }} hat aktuell <strong class="text-[#d8351e]">{{ $activeWarnPts }} aktive Punkte</strong> ({{ $totalWarnCount }} Einträge insgesamt).
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('acp.warnings.index') }}" class="obb-btn">Übersicht öffnen</a>
                <form method="POST" action="{{ route('acp.warnings.clear-user', $user) }}" onsubmit="return confirm('Wirklich alle {{ $totalWarnCount }} Verwarnungen von {{ $user->name }} löschen?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="obb-btn-danger">Alle Verwarnungen löschen</button>
                </form>
            </div>
        </div>
    @endif

    {{-- Active Sessions Management (no raw session tokens/payload exposed) --}}
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-[14px] font-semibold text-[#061b31]">Aktive Sitzungen ({{ ($activeSessions ?? collect())->count() }})</h3>
                <p class="text-[12px] text-[#64748d] mt-0.5">Anmeldungen dieses Kontos können einzeln oder gesammelt widerrufen werden.</p>
            </div>
            @if (($activeSessions ?? collect())->isNotEmpty())
                <form method="POST" action="{{ route('acp.users.sessions.revoke-all', $user) }}" onsubmit="return confirm('Alle aktiven Sitzungen für {{ addslashes($user->name) }} widerrufen?')">
                    @csrf
                    <button type="submit" class="obb-btn-danger">Alle Sitzungen widerrufen</button>
                </form>
            @endif
        </div>
        <div class="divide-y divide-[#edf2f7]">
            @forelse (($activeSessions ?? collect()) as $sess)
                <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-2 text-[12.5px]">
                    <div class="min-w-0">
                        <div class="font-medium text-[#061b31] truncate max-w-lg">{{ \Illuminate\Support\Str::limit((string) ($sess->user_agent ?? 'Unbekanntes Gerät'), 80) }}</div>
                        <div class="text-[11.5px] text-[#64748d]">IP: {{ $sess->ip_address ?: '–' }} · Letzte Aktivität: {{ \Carbon\Carbon::createFromTimestamp((int) $sess->last_activity)->format('d.m.Y H:i') }}</div>
                    </div>
                    <form method="POST" action="{{ route('acp.users.sessions.revoke', [$user, $sess->id]) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="obb-btn-danger">Widerrufen</button>
                    </form>
                </div>
            @empty
                <div class="px-5 py-4 text-[12.5px] text-[#64748d]">Keine gespeicherten Datenbanksitzungen für dieses Konto.</div>
            @endforelse
        </div>
    </div>
@endsection
