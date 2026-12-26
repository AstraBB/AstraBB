@extends('layouts.acp')

@section('title', 'Benutzer verwalten')

@section('content')
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        {{-- Header + Filter Bar + Create User CTA --}}
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Benutzerliste</h2>
                <div class="acp-num text-[11.5px] text-[#64748d]">{{ number_format($users->total(), 0, ',', '.') }} registrierte Konten</div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('acp.users.create') }}" class="acp-btn-primary">+ Neuer Benutzer</a>
            </div>
        </div>

        <form method="GET" action="{{ route('acp.users.index') }}" class="px-5 py-3 bg-white border-b border-[#e5edf5] flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $q }}" placeholder="Name oder E-Mail suchen …" class="obb-input flex-1 min-w-[180px]">
            <select name="group_id" class="obb-input w-auto" onchange="this.form.submit()">
                <option value="">Alle Gruppen</option>
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}" @selected(($groupId ?? null) === $g->id)>{{ $g->title }}</option>
                @endforeach
            </select>
            <select name="status" class="obb-input w-auto" onchange="this.form.submit()">
                <option value="all" @selected(($status ?? 'all') === 'all')>Alle Status</option>
                <option value="active" @selected(($status ?? 'all') === 'active')>Aktiv</option>
                <option value="unapproved" @selected(($status ?? 'all') === 'unapproved')>Wartet auf Freischaltung</option>
                <option value="banned" @selected(($status ?? 'all') === 'banned')>Gesperrt</option>
            </select>
            <select name="sort" class="obb-input w-auto" onchange="this.form.submit()">
                <option value="id" @selected(($sort ?? 'id') === 'id')>ID</option>
                <option value="name" @selected(($sort ?? 'id') === 'name')>Name</option>
                <option value="posts" @selected(($sort ?? 'id') === 'posts')>Beiträge</option>
                <option value="created" @selected(($sort ?? 'id') === 'created')>Registriert</option>
                <option value="activity" @selected(($sort ?? 'id') === 'activity')>Letzte Aktivität</option>
            </select>
            <button type="submit" class="obb-btn">Filtern</button>
            @if ($q !== '' || ! empty($groupId) || ($status ?? 'all') !== 'all')
                <a href="{{ route('acp.users.index') }}" class="obb-btn">Zurücksetzen</a>
            @endif
        </form>

        {{-- Explicit-Selection Bulk Action Bar (Desktop & Mobile Cards) --}}
        <form id="acp-users-bulk-form" method="POST" action="{{ route('acp.users.bulk') }}" class="px-5 py-2.5 bg-[#fcfdff] border-b border-[#e5edf5] flex flex-wrap items-center gap-2 text-[12.5px]" onsubmit="return confirm('Sammelaktion wirklich auf die ausgewählten Benutzer anwenden?')">
            @csrf
            <span class="font-medium text-[#50617a]" id="acp-users-selected-count">0 ausgewählt</span>
            <select id="acp-users-bulk-action" name="action" required class="obb-input !min-h-[32px] !py-1 w-auto" onchange="const tg = document.getElementById('acp-users-bulk-group'); if (tg) tg.classList.toggle('hidden', this.value !== 'assign_group');">
                <option value="">Aktion wählen …</option>
                <option value="approve">Freischalten</option>
                <option value="ban">Sperren</option>
                <option value="unban">Entsperren</option>
                <option value="assign_group">Gruppe zuweisen</option>
            </select>
            <select id="acp-users-bulk-group" name="target_group_id" class="hidden obb-input !min-h-[32px] !py-1 w-auto">
                <option value="">Zielgruppe wählen …</option>
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}">{{ $g->title }}</option>
                @endforeach
            </select>
            <button id="acp-users-bulk-submit" type="submit" disabled class="obb-btn disabled:opacity-50 disabled:cursor-not-allowed">Ausführen</button>
        </form>

        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] text-[12px] font-semibold text-[#50617a]">
                        <th class="pl-5 pr-2 py-2.5 w-8"><input type="checkbox" aria-label="Alle auf dieser Seite auswählen" onchange="document.querySelectorAll('.acp-user-cb').forEach(cb => cb.checked = this.checked)"></th>
                        <th class="px-4 py-2.5">Benutzer</th>
                        <th class="px-5 py-2.5">E-Mail</th>
                        <th class="px-5 py-2.5">Gruppe</th>
                        <th class="px-5 py-2.5 w-24 text-right">Beiträge</th>
                        <th class="px-5 py-2.5 w-28">Status</th>
                        <th class="px-5 py-2.5 w-44 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @foreach ($users as $u)
                        @php $uAvatar = $u->resolvedAvatarUrl(); @endphp
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="pl-5 pr-2 py-3 align-middle">
                                <input type="checkbox" name="user_ids[]" value="{{ $u->id }}" form="acp-users-bulk-form" class="acp-user-cb" aria-label="{{ $u->name }} auswählen">
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <div class="flex items-center gap-2.5">
                                    @if ($uAvatar)
                                        <img src="{{ $uAvatar }}" alt="{{ $u->name }}" class="w-7 h-7 rounded-full object-cover border border-[#e5edf5] shrink-0">
                                    @else
                                        <span class="w-7 h-7 rounded-full bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] text-[10.5px] font-semibold flex items-center justify-center shrink-0">
                                            {{ strtoupper(mb_substr($u->name, 0, 1)) }}
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('acp.users.edit', $u) }}" class="text-[13px] font-semibold text-[#061b31] hover:text-[#00a6f4] truncate">{{ $u->name }}</a>
                                            @if ($u->is_admin)
                                                <span class="px-1.5 py-0.5 rounded-[3px] bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] acp-mono text-[9px] font-semibold uppercase">Admin</span>
                                            @endif
                                        </div>
                                        <div class="acp-mono text-[10px] text-[#7d8ba4]">ID #{{ $u->id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3 align-middle text-[12.5px] text-[#50617a]">{{ $u->email }}</td>
                            <td class="px-5 py-3 align-middle">
                                <span class="px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] text-[11.5px] font-medium" style="color: {{ $u->group?->badge_color ?? '#50617a' }}">
                                    {{ $u->group?->title ?? '—' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 align-middle text-right acp-mono text-[12px] font-medium text-[#061b31]">{{ number_format($u->posts_count, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 align-middle">
                                @if ($u->is_banned)
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#fee8eb] border border-[#f9c2cb] text-[#be123c] acp-mono text-[10px] font-semibold uppercase">Gesperrt</span>
                                @elseif (!$u->is_approved)
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#925800] acp-mono text-[10px] font-semibold uppercase">Wartet</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#046c3a]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]"></span> Aktiv
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3 align-middle text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if (!$u->is_approved)
                                        <form method="POST" action="{{ route('acp.users.approve', $u) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="obb-btn">Freischalten</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('acp.users.edit', $u) }}" class="obb-btn">Bearbeiten</a>
                                    @if ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('acp.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Benutzer „{{ addslashes($u->name) }}“ wirklich dauerhaft löschen?')">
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

        {{-- Compact Narrow / Mobile List (< lg): Name, Status & Bearbeiten immediately visible without horizontal scroll --}}
        <div class="lg:hidden divide-y divide-[#edf2f7]">
            @foreach ($users as $u)
                @php $uAvatar = $u->resolvedAvatarUrl(); @endphp
                <div class="p-4 space-y-2.5 min-w-0">
                    <div class="flex items-start justify-between gap-2.5 min-w-0">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                <input type="checkbox" name="user_ids[]" value="{{ $u->id }}" form="acp-users-bulk-form" class="acp-user-cb shrink-0 mt-1" aria-label="{{ $u->name }} für Sammelaktion auswählen">
                                @if ($uAvatar)
                                    <img src="{{ $uAvatar }}" alt="" aria-hidden="true" class="w-8 h-8 rounded-full object-cover border border-[#e5edf5] shrink-0">
                                @else
                                    <span aria-hidden="true" class="w-8 h-8 rounded-full bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] text-[11px] font-semibold flex items-center justify-center shrink-0">
                                        {{ strtoupper(mb_substr($u->name, 0, 1)) }}
                                    </span>
                                @endif
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <a href="{{ route('acp.users.edit', $u) }}" class="text-[13.5px] font-semibold text-[#061b31] hover:text-[#00a6f4] break-words">{{ $u->name }}</a>
                                    @if ($u->is_admin)
                                        <span class="px-1.5 py-0.5 rounded-[3px] bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] acp-mono text-[9px] font-semibold uppercase">Admin</span>
                                    @endif
                                </div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-2 text-[11.5px]">
                                    @if ($u->is_banned)
                                        <span class="px-1.5 py-0.5 rounded-[4px] bg-[#fee8eb] border border-[#f9c2cb] text-[#be123c] acp-mono text-[9.5px] font-semibold uppercase">Gesperrt</span>
                                    @elseif (!$u->is_approved)
                                        <span class="px-1.5 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#925800] acp-mono text-[9.5px] font-semibold uppercase">Wartet</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 font-medium text-[#046c3a]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]"></span> Aktiv
                                        </span>
                                    @endif
                                    <span class="acp-mono text-[10.5px] text-[#7d8ba4]">ID #{{ $u->id }}</span>
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('acp.users.edit', $u) }}" class="obb-btn shrink-0">Bearbeiten</a>
                    </div>

                    <details class="rounded-[5px] border border-[#e5edf5] bg-[#f8fafd] px-3 py-2 text-[12px]">
                        <summary class="cursor-pointer font-medium text-[#273951] select-none">Details &amp; weitere Aktionen</summary>
                        <div class="mt-2.5 pt-2.5 border-t border-dashed border-[#e5edf5] space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[#64748d]">E-Mail</span>
                                <span class="text-[#061b31] break-all text-right">{{ $u->email }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[#64748d]">Gruppe</span>
                                <span class="font-medium" style="color: {{ $u->group?->badge_color ?? '#50617a' }}">{{ $u->group?->title ?? '—' }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[#64748d]">Beiträge</span>
                                <span class="acp-mono text-[#061b31]">{{ number_format($u->posts_count, 0, ',', '.') }}</span>
                            </div>
                            @if (!$u->is_approved || $u->id !== auth()->id())
                                <div class="pt-2 border-t border-dashed border-[#e5edf5] flex flex-wrap items-center gap-2">
                                    @if (!$u->is_approved)
                                        <form method="POST" action="{{ route('acp.users.approve', $u) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="obb-btn">Freischalten</button>
                                        </form>
                                    @endif
                                    @if ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('acp.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Benutzer „{{ addslashes($u->name) }}“ wirklich dauerhaft löschen?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="obb-btn-danger">Benutzer löschen</button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </details>
                </div>
            @endforeach
        </div>
    </div>

    @if ($users->hasPages())
        <div>{{ $users->links() }}</div>
    @endif

    {{-- Create User Card --}}
    <form method="POST" action="{{ route('acp.users.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        @csrf
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
            <h2 class="text-[14px] font-semibold text-[#061b31]">Neuen Benutzer anlegen</h2>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Benutzername</label>
                <input type="text" name="name" required class="obb-input w-full">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">E-Mail</label>
                <input type="email" name="email" required class="obb-input w-full">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Passwort</label>
                <input type="password" name="password" required class="obb-input w-full">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Benutzergruppe</label>
                <div class="flex flex-wrap items-center gap-3">
                    <select name="user_group_id" class="obb-input flex-1 min-w-[160px]">
                        @foreach ($groups as $g)
                            <option value="{{ $g->id }}">{{ $g->title }}</option>
                        @endforeach
                    </select>
                    <label class="acp-switch">
                        <input type="checkbox" name="is_admin" value="1">
                        <span class="acp-switch-track"></span>
                        <span class="text-[12px] font-medium text-[#50617a]">Super-Admin (ACP)</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
            <button type="submit" class="acp-btn-primary">Benutzer anlegen <span>›</span></button>
        </div>
    </form>

    <script>
    (function () {
        const countEl = document.getElementById('acp-users-selected-count');
        const submitBtn = document.getElementById('acp-users-bulk-submit');
        const checkboxes = Array.from(document.querySelectorAll('.acp-user-cb'));
        if (!countEl || !submitBtn || checkboxes.length === 0) return;

        function updateBulkSelection(changedCb) {
            if (changedCb) {
                const val = changedCb.value;
                checkboxes.forEach(cb => {
                    if (cb !== changedCb && cb.value === val) {
                        cb.checked = changedCb.checked;
                    }
                });
            }
            const uniqueIds = new Set();
            checkboxes.forEach(cb => {
                if (cb.checked) uniqueIds.add(cb.value);
            });
            const n = uniqueIds.size;
            countEl.textContent = n + ' ausgewählt';
            submitBtn.disabled = n === 0;
        }

        checkboxes.forEach(cb => cb.addEventListener('change', () => updateBulkSelection(cb)));

        const selectAll = document.querySelector('input[aria-label="Alle auf dieser Seite auswählen"]');
        if (selectAll) {
            selectAll.addEventListener('change', () => updateBulkSelection(null));
        }

        updateBulkSelection(null);
    })();
    </script>
@endsection
