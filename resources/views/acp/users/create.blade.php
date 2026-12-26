@extends('layouts.acp')

@section('title', 'Neuen Benutzer anlegen')

@section('content')
    @php
        $selectedGroupId = old('user_group_id', $defaultSafeGroup?->id ?? '');
    @endphp

    <form method="POST" action="{{ route('acp.users.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden max-w-3xl">
        @csrf
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[14.5px] font-semibold text-[#061b31]">Neues Benutzerkonto erstellen</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Standardmäßig wird eine normale, unprivilegierte Benutzergruppe vorausgewählt.</p>
            </div>
            <a href="{{ route('acp.users.index') }}" class="obb-btn">‹ Zur Benutzerliste</a>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="new-user-name" class="block text-[12px] font-medium text-[#50617a] mb-1">Benutzername *</label>
                <input id="new-user-name" type="text" name="name" value="{{ old('name') }}" required minlength="2" maxlength="32" class="obb-input w-full">
                @error('name') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="new-user-email" class="block text-[12px] font-medium text-[#50617a] mb-1">E-Mail-Adresse *</label>
                <input id="new-user-email" type="email" name="email" value="{{ old('email') }}" required class="obb-input w-full">
                @error('email') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="new-user-password" class="block text-[12px] font-medium text-[#50617a] mb-1">Passwort *</label>
                <input id="new-user-password" type="password" name="password" required minlength="6" autocomplete="new-password" class="obb-input w-full">
                @error('password') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="new-user-group" class="block text-[12px] font-medium text-[#50617a] mb-1">Benutzergruppe *</label>
                <select id="new-user-group" name="user_group_id" required class="obb-input w-full">
                    @if (! $defaultSafeGroup)
                        <option value="">— Bitte Benutzergruppe wählen —</option>
                    @endif
                    @foreach ($assignableGroups ?? $groups as $g)
                        @php
                            $isAcp = \App\Permissions\UserManagementAuthorizer::groupGrantsAcpAccess($g);
                            $isMod = \App\Permissions\UserManagementAuthorizer::groupGrantsModeration($g);
                            $isRestricted = \App\Permissions\UserManagementAuthorizer::groupIsGuestOrRestricted($g);
                            $suffix = $isAcp
                                ? ' (Privilegiert: ACP-Zugriff)'
                                : ($isMod ? ' (Moderation / Team)' : ($isRestricted ? ' (Gast / Eingeschränkt)' : ''));
                        @endphp
                        <option value="{{ $g->id }}" @selected((string) $selectedGroupId === (string) $g->id)>
                            {{ $g->title }}{{ $suffix }}
                        </option>
                    @endforeach
                </select>
                @error('user_group_id') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
            </div>

            @if ($canAssignPrivileged)
                <div class="md:col-span-2 pt-2 border-t border-dashed border-[#e5edf5]">
                    <label class="acp-switch">
                        <input type="checkbox" name="is_admin" value="1" @checked(old('is_admin'))>
                        <span class="acp-switch-track"></span>
                        <span class="text-[13px] font-medium text-[#061b31]">Super-Admin (voller ACP- &amp; Owner-Schutz)</span>
                    </label>
                    <p class="mt-1 text-[11.5px] text-[#64748d]">Unabhängig von der Benutzergruppe gewährt dieses Flag uneingeschränkten ACP-Zugriff. Nur bei ausdrücklichem Bedarf aktivieren.</p>
                </div>
            @endif
        </div>

        <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-end gap-2">
            <a href="{{ route('acp.users.index') }}" class="acp-btn-secondary">Abbrechen</a>
            <button type="submit" class="acp-btn-primary">Benutzer anlegen</button>
        </div>
    </form>
@endsection
