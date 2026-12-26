@props([
    'title' => 'Keine Einträge vorhanden',
    'description' => null,
    'icon' => 'inbox',
    'compact' => false,
])

<div {{ $attributes->merge(['class' => ($compact ? 'px-4 py-7' : 'px-6 py-10').' text-center flex flex-col items-center justify-center gap-2']) }}>
    <div class="w-10 h-10 rounded-full bg-[#f0f9ff] border border-[#dff2fe] text-[#0069a8] flex items-center justify-center mb-0.5" aria-hidden="true">
        @if ($icon === 'search')
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        @elseif ($icon === 'calendar')
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
        @elseif ($icon === 'users')
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        @else
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
        @endif
    </div>

    <div class="text-[14.5px] font-semibold text-[#061b31]">{{ $title }}</div>

    @if ($description)
        <p class="text-[13px] text-[#51627A] max-w-md leading-relaxed">{{ $description }}</p>
    @endif

    @if (isset($actions) && trim((string) $actions) !== '')
        <div class="mt-2 flex flex-wrap items-center justify-center gap-2">
            {{ $actions }}
        </div>
    @endif
</div>
