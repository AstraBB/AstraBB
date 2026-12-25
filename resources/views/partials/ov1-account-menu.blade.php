@auth
    @php
        $ov1AccountUser = auth()->user();
        $ov1AccountAvatar = $ov1AccountUser->resolvedAvatarUrl();
        $ov1AccountRole = $ov1AccountUser->group?->resolvedSingularTitle() ?? 'Mitglied';
    @endphp
    <div class="relative inline-flex items-center" id="ov1-account-menu-root">
        <button
            type="button"
            id="ov1-account-menu-btn"
            aria-haspopup="menu"
            aria-expanded="false"
            aria-controls="ov1-account-menu-panel"
            aria-label="Benutzerkonto: {{ $ov1AccountUser->name }}"
            class="ov1-account-trigger inline-flex items-center justify-center md:justify-start gap-2 h-9 w-9 md:w-auto px-0 md:px-2 rounded-[5px] bg-transparent border border-transparent text-[#061b31] cursor-pointer transition-colors"
        >
            @if ($ov1AccountAvatar)
                <img src="{{ $ov1AccountAvatar }}" alt="" aria-hidden="true" class="w-6 h-6 rounded-full object-cover shrink-0 border border-[#e5edf5]">
            @else
                <span aria-hidden="true" class="w-6 h-6 rounded-full bg-sky-400 text-[#061B31] text-[11px] font-bold flex items-center justify-center shrink-0">
                    {{ strtoupper(mb_substr($ov1AccountUser->name, 0, 1)) }}
                </span>
            @endif

            <span class="hidden md:inline text-[13.5px] font-medium leading-none max-w-[120px] lg:max-w-[170px] truncate">
                {{ $ov1AccountUser->name }}
            </span>

            <svg
                class="hidden md:block w-3.5 h-3.5 shrink-0 text-[#64748d] ov1-account-chevron transition-transform duration-150"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="m6 9 6 6 6-6"/>
            </svg>
        </button>

        <div
            id="ov1-account-menu-panel"
            role="region"
            aria-label="Kontomenü"
            class="hidden absolute right-0 top-full mt-2 w-60 max-w-[calc(100vw-20px)] rounded-[6px] bg-white border border-[#e5edf5] text-[#061b31] z-50 overflow-y-auto overscroll-contain"
            style="box-shadow: var(--ov1-shadow-md); max-height: calc(100dvh - var(--ov1-header-offset, 124px));"
        >
            {{-- Full Username Header (makes long truncated names fully accessible) --}}
            <div class="px-3.5 py-2.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                <div class="text-[13px] font-semibold text-[#061b31] break-words leading-snug">
                    {{ $ov1AccountUser->name }}
                </div>
                <div class="text-[11.5px] text-[#64748d] mt-0.5 truncate">
                    {{ $ov1AccountRole }}
                </div>
            </div>

            <div class="py-1.5 text-[13.5px]">
                <a
                    href="{{ route('members.show', $ov1AccountUser) }}"
                    class="flex items-center gap-2.5 min-h-[38px] px-3.5 text-[#061b31] hover:bg-[#f0f9ff] hover:text-[#00a6f4] font-medium transition-colors"
                >
                    <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span>Mein Profil</span>
                </a>

                <a
                    href="{{ route('ucp.index') }}"
                    class="flex items-center gap-2.5 min-h-[38px] px-3.5 text-[#061b31] hover:bg-[#f0f9ff] hover:text-[#00a6f4] font-medium transition-colors"
                >
                    <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    <span>Einstellungen</span>
                </a>

                <a
                    href="{{ route('bookmarks.index') }}"
                    class="flex items-center gap-2.5 min-h-[38px] px-3.5 text-[#061b31] hover:bg-[#f0f9ff] hover:text-[#00a6f4] font-medium transition-colors"
                >
                    <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
                    <span>Lesezeichen</span>
                </a>

                <a
                    href="{{ route('ucp.index') }}#ucp-favoriten"
                    class="flex items-center gap-2.5 min-h-[38px] px-3.5 text-[#061b31] hover:bg-[#f0f9ff] hover:text-[#00a6f4] font-medium transition-colors"
                >
                    <svg class="w-4 h-4 shrink-0 text-[#64748d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    <span>Abonnierte Themen</span>
                </a>
            </div>

            <div class="border-t border-[#e5edf5] py-1.5">
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button
                        type="submit"
                        class="w-full text-left flex items-center gap-2.5 min-h-[38px] px-3.5 text-[13.5px] font-medium text-[#b42331] hover:bg-[#fff5f6] bg-transparent border-0 cursor-pointer transition-colors"
                    >
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Abmelden</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
@endauth
