@auth
    @php
        $bellMode = $bellStyle ?? 'modern';
        $isClassicBell = $bellMode === 'classic';
        $isOv1HeaderBell = $bellMode === 'ov1-icon';
        $bellAriaLabel = $unreadNotificationsCount > 0
            ? 'Benachrichtigungen ('.$unreadNotificationsCount.' ungelesen)'
            : 'Benachrichtigungen';
        $bellBadgeText = $unreadNotificationsCount > 99 ? '99+' : (string) $unreadNotificationsCount;
    @endphp
    <details class="relative obb-bell-dropdown inline-flex items-center">
        @if ($isClassicBell)
            <summary
                class="obb-btn list-none cursor-pointer inline-flex items-center gap-1"
                title="{{ $bellAriaLabel }}"
                aria-label="{{ $bellAriaLabel }}"
            >
                <svg class="w-3 h-3 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M10 3.2A4.5 4.5 0 0 0 5.5 7.7V10.8L4.1 13.3C3.9 13.7 4.2 14.2 4.6 14.2H15.4C15.8 14.2 16.1 13.7 15.9 13.3L14.5 10.8V7.7A4.5 4.5 0 0 0 10 3.2Z" stroke-linejoin="round"/>
                    <path d="M8.3 15.8A1.9 1.9 0 0 0 11.7 15.8" stroke-linecap="round"/>
                </svg>
                <span>Hinweise</span>
                @if ($unreadNotificationsCount > 0)
                    <span class="px-1 bg-[#990000] text-white text-[9px] leading-tight">{{ $bellBadgeText }}</span>
                @endif
            </summary>
        @elseif ($isOv1HeaderBell)
            <summary
                class="ov1-header-icon-btn ov1-tooltip-trigger list-none relative"
                aria-label="{{ $bellAriaLabel }}"
            >
                <svg class="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                </svg>
                @if ($unreadNotificationsCount > 0)
                    <span aria-hidden="true" class="ov1-counter-badge absolute -top-1 -right-1 min-w-[17px] h-[17px] px-1 rounded-full bg-sky-400 text-[#061B31] text-[10px] font-bold flex items-center justify-center leading-none pointer-events-none ring-2 ring-white">
                        {{ $bellBadgeText }}
                    </span>
                @endif
                <span class="ov1-tooltip-bubble" role="tooltip">Benachrichtigungen</span>
            </summary>
        @else
            <summary
                class="list-none cursor-pointer relative inline-flex items-center justify-center w-7 h-7 rounded-[4px] text-[#50617a] hover:text-[#061b31] hover:bg-white transition-colors"
                title="{{ $bellAriaLabel }}"
                aria-label="{{ $bellAriaLabel }}"
            >
                <svg class="w-[15px] h-[15px]" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path d="M10 3.2A4.5 4.5 0 0 0 5.5 7.7V10.8L4.1 13.3C3.9 13.7 4.2 14.2 4.6 14.2H15.4C15.8 14.2 16.1 13.7 15.9 13.3L14.5 10.8V7.7A4.5 4.5 0 0 0 10 3.2Z" stroke-linejoin="round"/>
                    <path d="M8.3 15.8A1.9 1.9 0 0 0 11.7 15.8" stroke-linecap="round"/>
                </svg>
                @if ($unreadNotificationsCount > 0)
                    <span aria-hidden="true" class="ov1-counter-badge absolute -top-0.5 -right-0.5 min-w-[15px] h-[15px] px-1 rounded-full bg-sky-400 text-[#061B31] text-[9px] font-bold flex items-center justify-center leading-none">
                        {{ $bellBadgeText }}
                    </span>
                @endif
            </summary>
        @endif

        <div class="absolute right-0 top-full mt-2 w-[330px] max-w-[calc(100vw-20px)] rounded-[6px] bg-white border border-[#e5edf5] text-[#061b31] z-50 overflow-hidden" style="box-shadow: var(--ov1-shadow-md, 0 14px 34px rgba(6, 27, 49, 0.14)); max-height: calc(100dvh - var(--ov1-header-offset, 124px));">
            <div class="px-3.5 py-2.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between gap-2">
                <span class="text-[12.5px] font-semibold text-[#061b31]">
                    Benachrichtigungen
                    @if ($unreadNotificationsCount > 0)
                        <span class="ml-1 text-[11px] font-medium text-[#00a6f4]">({{ $unreadNotificationsCount }} neu)</span>
                    @endif
                </span>
                @if ($unreadNotificationsCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button type="submit" class="text-[11px] font-medium text-[#00a6f4] hover:underline bg-transparent border-0 p-0 cursor-pointer">Alle lesen</button>
                    </form>
                @endif
            </div>

            <div class="max-h-[340px] overflow-y-auto divide-y divide-[#edf2f7]">
                @forelse ($recentNotifications as $n)
                    @php
                        $meta = $n->badgeMeta();
                        $isUnread = $n->read_at === null;
                    @endphp
                    <a
                        href="{{ route('notifications.visit', $n) }}"
                        class="flex items-start gap-2.5 px-3.5 py-2.5 text-left transition-colors hover:bg-[#f8fafd] {{ $isUnread ? 'bg-[#f0f9ff]/55' : 'bg-white' }}"
                    >
                        <span
                            class="w-6 h-6 rounded-[4px] flex items-center justify-center shrink-0 font-bold text-[11px] mt-0.5"
                            style="background: {{ $meta['bg'] }}; border: 1px solid {{ $meta['border'] }}; color: {{ $meta['color'] }};"
                        >{{ $meta['label'] }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-[12px] leading-snug {{ $isUnread ? 'font-semibold text-[#061b31]' : 'font-normal text-[#273951]' }}">{{ $n->title }}</div>
                            @if ($n->message)
                                <div class="text-[11px] text-[#64748d] truncate mt-0.5">{{ $n->message }}</div>
                            @endif
                            <div class="text-[10px] text-[#95a4ba] mt-0.5">{{ $n->created_at->diffForHumans() }}</div>
                        </div>
                        @if ($isUnread)
                            <span class="w-1.5 h-1.5 rounded-full bg-[#00a6f4] mt-1.5 shrink-0"></span>
                        @endif
                    </a>
                @empty
                    <div class="px-4 py-7 text-center text-[12px] text-[#64748d]">
                        Alles ruhig — keine neuen Hinweise.
                    </div>
                @endforelse
            </div>

            <div class="px-3.5 py-2 bg-[#f8fafd] border-t border-[#e5edf5] text-center">
                <a href="{{ route('notifications.index') }}" class="text-[11.5px] font-semibold text-[#00a6f4] hover:underline">
                    Alle Benachrichtigungen ansehen &rsaquo;
                </a>
            </div>
        </div>
    </details>
@endauth
