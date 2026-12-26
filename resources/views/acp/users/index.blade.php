@extends('layouts.acp')

@section('title', 'Benutzer verwalten')

@section('content')
    @php
        $manageableSet = array_flip($manageableUserIds ?? []);
        $bulkGroups = $assignableGroups ?? $groups;
        $hasFilters = $q !== '' || ! empty($groupId) || ($status ?? 'all') !== 'all' || ($sort ?? 'id') !== 'id';
    @endphp

    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        {{-- Header + Primary CTA --}}
        <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Benutzerliste</h2>
                <div class="acp-num text-[11.5px] text-[#64748d]">{{ number_format($users->total(), 0, ',', '.') }} registrierte Konten</div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('acp.users.create') }}" class="acp-btn-primary">+ Neuer Benutzer</a>
            </div>
        </div>

        {{-- Responsive Filter Bar (balanced grid, no stranded button at ~1190px) --}}
        <form method="GET" action="{{ route('acp.users.index') }}" class="px-4 sm:px-5 py-3 bg-white border-b border-[#e5edf5] grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-2.5 items-center">
            <div class="sm:col-span-2 xl:col-span-4 min-w-0">
                <input type="text" name="q" value="{{ $q }}" placeholder="Name oder E-Mail suchen …" aria-label="Benutzer suchen" class="obb-input w-full">
            </div>
            <div class="xl:col-span-3 min-w-0">
                <select name="group_id" aria-label="Gruppe filtern" class="obb-input w-full" onchange="this.form.submit()">
                    <option value="">Alle Gruppen</option>
                    @foreach ($groups as $g)
                        <option value="{{ $g->id }}" @selected(($groupId ?? null) === $g->id)>{{ $g->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="xl:col-span-2 min-w-0">
                <select name="status" aria-label="Status filtern" class="obb-input w-full" onchange="this.form.submit()">
                    <option value="all" @selected(($status ?? 'all') === 'all')>Alle Status</option>
                    <option value="active" @selected(($status ?? 'all') === 'active')>Aktiv</option>
                    <option value="unapproved" @selected(($status ?? 'all') === 'unapproved')>Wartet auf Freischaltung</option>
                    <option value="banned" @selected(($status ?? 'all') === 'banned')>Gesperrt</option>
                </select>
            </div>
            <div class="xl:col-span-2 min-w-0">
                <select name="sort" aria-label="Sortierung" class="obb-input w-full" onchange="this.form.submit()">
                    <option value="id" @selected(($sort ?? 'id') === 'id')>Sort: ID</option>
                    <option value="name" @selected(($sort ?? 'id') === 'name')>Sort: Name</option>
                    <option value="posts" @selected(($sort ?? 'id') === 'posts')>Sort: Beiträge</option>
                    <option value="created" @selected(($sort ?? 'id') === 'created')>Sort: Registriert</option>
                    <option value="activity" @selected(($sort ?? 'id') === 'activity')>Sort: Aktivität</option>
                </select>
            </div>
            <div class="sm:col-span-2 xl:col-span-1 flex items-center justify-end gap-2">
                <button type="submit" class="obb-btn w-full sm:w-auto xl:w-full justify-center">Filtern</button>
                @if ($hasFilters)
                    <a href="{{ route('acp.users.index') }}" class="obb-btn shrink-0" title="Filter zurücksetzen">Zurücksetzen</a>
                @endif
            </div>
        </form>

        {{-- Contextual Bulk Action Bar (Hidden until >= 1 user is selected) --}}
        <form id="acp-users-bulk-form" method="POST" action="{{ route('acp.users.bulk') }}" class="hidden px-4 sm:px-5 py-2.5 bg-[#f0f9ff] border-b border-[#bae6fd] flex flex-wrap items-center justify-between gap-2.5 text-[12.5px]">
            @csrf
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="font-semibold text-[#061b31]" id="acp-users-selected-count">0 ausgewählt</span>
                <button type="button" id="acp-users-clear-selection" class="text-[12px] text-[#0084d1] hover:underline cursor-pointer bg-transparent border-0 p-0">Auswahl aufheben</button>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select id="acp-users-bulk-action" name="action" aria-label="Sammelaktion wählen" required class="obb-input !min-h-[32px] !py-1 !text-[12px] bg-white w-auto" onchange="const tg = document.getElementById('acp-users-bulk-group'); if (tg) tg.classList.toggle('hidden', this.value !== 'assign_group');">
                    <option value="">Aktion wählen …</option>
                    <option value="approve">Freischalten</option>
                    <option value="ban">Sperren</option>
                    <option value="unban">Entsperren</option>
                    <option value="assign_group">Gruppe zuweisen</option>
                </select>
                <select id="acp-users-bulk-group" name="target_group_id" aria-label="Zielgruppe wählen" class="hidden obb-input !min-h-[32px] !py-1 !text-[12px] bg-white w-auto">
                    <option value="">Zielgruppe wählen …</option>
                    @foreach ($bulkGroups as $g)
                        <option value="{{ $g->id }}">{{ $g->title }}</option>
                    @endforeach
                </select>
                <button id="acp-users-bulk-submit" type="submit" disabled class="acp-btn-primary !min-h-[32px] !py-1 !px-3 !text-[12px] disabled:opacity-50 disabled:cursor-not-allowed">Ausführen</button>
            </div>
        </form>

        {{-- Wide Desktop Table (>= xl / 1280px): 6 compact columns, zero clipping --}}
        <div class="hidden xl:block">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] text-[11.5px] font-semibold text-[#64748d]">
                        <th class="pl-5 pr-2 py-2.5 w-10">
                            <input type="checkbox" id="acp-users-select-all" aria-label="Alle bearbeitbaren Benutzer auf dieser Seite auswählen">
                        </th>
                        <th class="px-3 py-2.5">Benutzer</th>
                        <th class="px-3 py-2.5 w-44">Gruppe</th>
                        <th class="px-3 py-2.5 w-24 text-right">Beiträge</th>
                        <th class="px-3 py-2.5 w-28">Status</th>
                        <th class="pl-3 pr-5 py-2.5 w-36 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @forelse ($users as $u)
                        @php
                            $uAvatar = $u->resolvedAvatarUrl();
                            $canManage = isset($manageableSet[$u->id]);
                            $canDelete = $canManage && $u->id !== auth()->id() && ! \App\Permissions\UserManagementAuthorizer::isLastActiveAdmin($u);
                        @endphp
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="pl-5 pr-2 py-3 align-middle">
                                @if ($canManage)
                                    <input type="checkbox" name="user_ids[]" value="{{ $u->id }}" form="acp-users-bulk-form" class="acp-user-cb" aria-label="{{ $u->name }} auswählen">
                                @else
                                    <span class="text-[#94a3b8] text-[11px]" title="Geschütztes Konto">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 align-middle min-w-0 max-w-[300px]">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    @if ($uAvatar)
                                        <img src="{{ $uAvatar }}" alt="{{ $u->name }}" class="w-8 h-8 rounded-full object-cover border border-[#e5edf5] shrink-0">
                                    @else
                                        <span class="w-8 h-8 rounded-full bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] text-[11px] font-semibold flex items-center justify-center shrink-0">
                                            {{ strtoupper(mb_substr($u->name, 0, 1)) }}
                                        </span>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            @if ($canManage)
                                                <a href="{{ route('acp.users.edit', $u) }}" class="text-[13px] font-semibold text-[#061b31] hover:text-[#00a6f4] truncate">{{ $u->name }}</a>
                                            @else
                                                <span class="text-[13px] font-semibold text-[#061b31] truncate">{{ $u->name }}</span>
                                            @endif
                                            @if ($u->is_admin)
                                                <x-status-badge variant="info">Super-Admin</x-status-badge>
                                            @endif
                                        </div>
                                        <div class="text-[11.5px] text-[#64748d] truncate" title="{{ $u->email }}">
                                            {{ $u->email }} <span class="acp-mono text-[10.5px] text-[#7d8ba4]">· #{{ $u->id }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3 align-middle">
                                <span class="inline-block px-2 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] text-[11.5px] font-medium max-w-[165px] truncate" style="{{ $u->group ? $u->group->roleCssVars() : '' }} color: {{ $u->group?->resolvedLightColor() ?? '#50617a' }}">
                                    {{ $u->group?->title ?? '—' }}
                                </span>
                            </td>
                            <td class="px-3 py-3 align-middle text-right acp-mono text-[12px] font-medium text-[#061b31]">{{ number_format($u->posts_count, 0, ',', '.') }}</td>
                            <td class="px-3 py-3 align-middle">
                                @if ($u->is_banned)
                                    <x-status-badge variant="danger">Gesperrt</x-status-badge>
                                @elseif (!$u->is_approved)
                                    <x-status-badge variant="warning">Wartet</x-status-badge>
                                @else
                                    <x-status-badge variant="success" :dot="true">Aktiv</x-status-badge>
                                @endif
                            </td>
                            <td class="pl-3 pr-5 py-3 align-middle text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if ($canManage)
                                        <a href="{{ route('acp.users.edit', $u) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                                        <x-acp-action-menu label="Weitere Aktionen für {{ $u->name }}">
                                            <a role="menuitem" href="{{ route('members.show', $u) }}" target="_blank" rel="noopener" class="block px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd]">Profil ansehen ↗</a>
                                            @if (!$u->is_approved)
                                                <button type="submit" role="menuitem" form="acp-user-approve-{{ $u->id }}" class="w-full text-left px-3 py-1.5 text-[#08734d] hover:bg-[#e6f9ef] cursor-pointer">Freischalten</button>
                                            @endif
                                            @if ($canDelete)
                                                <div class="my-1 border-t border-[#edf2f7]"></div>
                                                <button
                                                    type="submit"
                                                    role="menuitem"
                                                    form="acp-user-del-{{ $u->id }}"
                                                    class="w-full text-left px-3 py-1.5 text-[#be123c] hover:bg-[#fee8eb] cursor-pointer"
                                                    onclick="return confirm('Benutzer „{{ addslashes($u->name) }}“ wirklich dauerhaft löschen?')"
                                                >Löschen</button>
                                            @endif
                                        </x-acp-action-menu>
                                    @else
                                        <x-status-badge variant="neutral">Geschützt</x-status-badge>
                                        <a href="{{ route('members.show', $u) }}" target="_blank" rel="noopener" class="obb-btn !min-h-[30px] !py-1 !px-2 !text-[12px]">Profil ↗</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-[13px] text-[#64748d]">Keine Benutzer für die aktuellen Filter gefunden.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Responsive Stacked Cards (< xl: covers 1190px, 1175px, 1024px, 1000px, 768px, 390px, 360px cleanly with zero overflow) --}}
        <div class="xl:hidden divide-y divide-[#edf2f7]">
            @forelse ($users as $u)
                @php
                    $uAvatar = $u->resolvedAvatarUrl();
                    $canManage = isset($manageableSet[$u->id]);
                    $canDelete = $canManage && $u->id !== auth()->id() && ! \App\Permissions\UserManagementAuthorizer::isLastActiveAdmin($u);
                @endphp
                <div class="p-4 space-y-2.5 min-w-0 hover:bg-[#f8fafd]/70 transition-colors">
                    <div class="flex items-start justify-between gap-2.5 min-w-0">
                        <div class="flex items-start gap-2.5 min-w-0 flex-1">
                            @if ($canManage)
                                <input type="checkbox" name="user_ids[]" value="{{ $u->id }}" form="acp-users-bulk-form" class="acp-user-cb shrink-0 mt-1.5" aria-label="{{ $u->name }} für Sammelaktion auswählen">
                            @endif
                            @if ($uAvatar)
                                <img src="{{ $uAvatar }}" alt="" aria-hidden="true" class="w-8 h-8 rounded-full object-cover border border-[#e5edf5] shrink-0 mt-0.5">
                            @else
                                <span aria-hidden="true" class="w-8 h-8 rounded-full bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] text-[11px] font-semibold flex items-center justify-center shrink-0 mt-0.5">
                                    {{ strtoupper(mb_substr($u->name, 0, 1)) }}
                                </span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($canManage)
                                        <a href="{{ route('acp.users.edit', $u) }}" class="text-[13.5px] font-semibold text-[#061b31] hover:text-[#00a6f4] break-words">{{ $u->name }}</a>
                                    @else
                                        <span class="text-[13.5px] font-semibold text-[#061b31] break-words">{{ $u->name }}</span>
                                    @endif
                                    @if ($u->is_admin)
                                        <x-status-badge variant="info">Super-Admin</x-status-badge>
                                    @endif
                                    @if ($u->is_banned)
                                        <x-status-badge variant="danger">Gesperrt</x-status-badge>
                                    @elseif (!$u->is_approved)
                                        <x-status-badge variant="warning">Wartet</x-status-badge>
                                    @else
                                        <x-status-badge variant="success" :dot="true">Aktiv</x-status-badge>
                                    @endif
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[12px] text-[#50617a]">
                                    <span class="break-all">{{ $u->email }}</span>
                                    <span class="text-[#cbd5e1]">·</span>
                                    <span class="font-medium" style="color: {{ $u->group?->resolvedLightColor() ?? '#50617a' }}">{{ $u->group?->title ?? '—' }}</span>
                                    <span class="text-[#cbd5e1]">·</span>
                                    <span class="acp-mono text-[11px] text-[#64748d]">{{ number_format($u->posts_count, 0, ',', '.') }} Beiträge</span>
                                    <span class="acp-mono text-[10.5px] text-[#7d8ba4]">#{{ $u->id }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            @if ($canManage)
                                <a href="{{ route('acp.users.edit', $u) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                                <x-acp-action-menu label="Weitere Aktionen für {{ $u->name }}">
                                    <a role="menuitem" href="{{ route('members.show', $u) }}" target="_blank" rel="noopener" class="block px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd]">Profil ansehen ↗</a>
                                    @if (!$u->is_approved)
                                        <button type="submit" role="menuitem" form="acp-user-approve-{{ $u->id }}" class="w-full text-left px-3 py-1.5 text-[#08734d] hover:bg-[#e6f9ef] cursor-pointer">Freischalten</button>
                                    @endif
                                    @if ($canDelete)
                                        <div class="my-1 border-t border-[#edf2f7]"></div>
                                        <button
                                            type="submit"
                                            role="menuitem"
                                            form="acp-user-del-{{ $u->id }}"
                                            class="w-full text-left px-3 py-1.5 text-[#be123c] hover:bg-[#fee8eb] cursor-pointer"
                                            onclick="return confirm('Benutzer „{{ addslashes($u->name) }}“ wirklich dauerhaft löschen?')"
                                        >Löschen</button>
                                    @endif
                                </x-acp-action-menu>
                            @else
                                <x-status-badge variant="neutral">Geschützt</x-status-badge>
                                <a href="{{ route('members.show', $u) }}" target="_blank" rel="noopener" class="obb-btn !min-h-[30px] !py-1 !px-2 !text-[12px]">Profil ↗</a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-[13px] text-[#64748d]">Keine Benutzer für die aktuellen Filter gefunden.</div>
            @endforelse
        </div>
    </div>

    {{-- Detached Single-Row Action Forms (used cleanly by both table and responsive cards) --}}
    @foreach ($users as $u)
        @if (isset($manageableSet[$u->id]))
            @if (!$u->is_approved)
                <form id="acp-user-approve-{{ $u->id }}" method="POST" action="{{ route('acp.users.approve', $u) }}" class="hidden">@csrf</form>
            @endif
            @if ($u->id !== auth()->id() && ! \App\Permissions\UserManagementAuthorizer::isLastActiveAdmin($u))
                <form id="acp-user-del-{{ $u->id }}" method="POST" action="{{ route('acp.users.destroy', $u) }}" class="hidden">@csrf @method('DELETE')</form>
            @endif
        @endif
    @endforeach

    @if ($users->hasPages())
        <div class="mt-4">{{ $users->links() }}</div>
    @endif

    <script>
    (function () {
        const bulkForm = document.getElementById('acp-users-bulk-form');
        const countEl = document.getElementById('acp-users-selected-count');
        const submitBtn = document.getElementById('acp-users-bulk-submit');
        const actionSel = document.getElementById('acp-users-bulk-action');
        const clearBtn = document.getElementById('acp-users-clear-selection');
        const selectAll = document.getElementById('acp-users-select-all');
        const checkboxes = Array.from(document.querySelectorAll('.acp-user-cb'));
        if (!bulkForm || !countEl || !submitBtn) return;

        function getUniqueSelectedIds() {
            const ids = new Set();
            checkboxes.forEach(cb => {
                if (cb.checked) ids.add(cb.value);
            });
            return ids;
        }

        function updateBulkSelection(changedCb) {
            if (changedCb) {
                const val = changedCb.value;
                checkboxes.forEach(cb => {
                    if (cb !== changedCb && cb.value === val) {
                        cb.checked = changedCb.checked;
                    }
                });
            }
            const uniqueIds = getUniqueSelectedIds();
            const n = uniqueIds.size;
            const totalUnique = new Set(checkboxes.map(cb => cb.value)).size;

            bulkForm.classList.toggle('hidden', n === 0);
            countEl.textContent = n + (n === 1 ? ' Benutzer ausgewählt' : ' Benutzer ausgewählt');
            const hasAction = actionSel && actionSel.value !== '';
            submitBtn.disabled = n === 0 || !hasAction;

            if (selectAll) {
                selectAll.checked = totalUnique > 0 && n === totalUnique;
                selectAll.indeterminate = n > 0 && n < totalUnique;
            }
        }

        checkboxes.forEach(cb => cb.addEventListener('change', () => updateBulkSelection(cb)));

        if (selectAll) {
            selectAll.addEventListener('change', () => {
                checkboxes.forEach(cb => { cb.checked = selectAll.checked; });
                updateBulkSelection(null);
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                checkboxes.forEach(cb => { cb.checked = false; });
                if (actionSel) actionSel.value = '';
                const tg = document.getElementById('acp-users-bulk-group');
                if (tg) tg.classList.add('hidden');
                updateBulkSelection(null);
            });
        }

        if (actionSel) {
            actionSel.addEventListener('change', () => updateBulkSelection(null));
        }

        bulkForm.addEventListener('submit', function (e) {
            const n = getUniqueSelectedIds().size;
            if (n === 0 || !actionSel || !actionSel.value) {
                e.preventDefault();
                return;
            }
            if (!confirm('Sammelaktion wirklich auf ' + n + ' ausgewählte(n) Benutzer anwenden?')) {
                e.preventDefault();
            }
        });

        updateBulkSelection(null);
    })();
    </script>
@endsection
