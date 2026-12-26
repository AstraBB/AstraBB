@props([
    'variant' => 'info',
    'title' => null,
])

@php
    $styles = match ($variant) {
        'success' => 'bg-[#e6f9ef] border-[#b6f2c7] text-[#08734d]',
        'warning' => 'bg-[#fff2d8] border-[#f9b900]/45 text-[#805100]',
        'danger' => 'bg-[#fee8eb] border-[#f9c2cb] text-[#9f1239]',
        default => 'bg-[#f0f9ff] border-[#bae6fd] text-[#0069a8]',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-[6px] border px-4 py-3 text-[13px] flex items-start gap-2.5 {$styles}"]) }} role="{{ $variant === 'danger' ? 'alert' : 'status' }}">
    <span class="mt-0.5 shrink-0" aria-hidden="true">
        @if ($variant === 'success')
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        @elseif ($variant === 'warning')
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        @elseif ($variant === 'danger')
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        @else
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
        @endif
    </span>
    <div class="min-w-0 flex-1 leading-relaxed">
        @if ($title)
            <div class="font-semibold mb-0.5">{{ $title }}</div>
        @endif
        <div>{{ $slot }}</div>
    </div>
</div>
