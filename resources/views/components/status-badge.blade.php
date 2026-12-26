@props([
    'variant' => 'neutral',
    'dot' => false,
    'size' => 'sm',
])

@php
    $variantClasses = match ($variant) {
        'success' => 'bg-[#e6f9ef] border-[#b6f2c7] text-[#08734d] dark:bg-emerald-950/60 dark:border-emerald-800/70 dark:text-emerald-300',
        'warning' => 'bg-[#fff2d8] border-[#f9b900]/45 text-[#805100] dark:bg-amber-950/60 dark:border-amber-700/60 dark:text-amber-300',
        'danger' => 'bg-[#fee8eb] border-[#f9c2cb] text-[#b42331] dark:bg-rose-950/60 dark:border-rose-800/70 dark:text-rose-300',
        'info' => 'bg-[#f0f9ff] border-[#bae6fd] text-[#0069a8] dark:bg-sky-950/60 dark:border-sky-800/70 dark:text-sky-300',
        default => 'bg-[#f1f5f9] border-[#cbd5e1] text-[#475569] dark:bg-slate-800/80 dark:border-slate-700 dark:text-slate-300',
    };

    $dotColor = match ($variant) {
        'success' => 'bg-[#00b261]',
        'warning' => 'bg-[#e8a30b]',
        'danger' => 'bg-[#b42331]',
        'info' => 'bg-[#00a6f4]',
        default => 'bg-[#64748d]',
    };

    $sizeClasses = $size === 'md'
        ? 'px-2.5 py-1 text-[12px]'
        : 'px-2 py-0.5 text-[11.5px]';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border font-medium leading-snug whitespace-nowrap {$sizeClasses} {$variantClasses}"]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotColor }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
