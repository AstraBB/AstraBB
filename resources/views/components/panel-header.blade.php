@props([
    'title',
    'tag' => 'h2',
    'actionLabel' => null,
    'actionUrl' => null,
])

<div {{ $attributes->merge(['class' => 'ov1-panel-header min-h-[48px] px-5 py-3 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between gap-3']) }}>
    <{{ $tag }} class="text-[15px] leading-[1.35] font-semibold text-[#061b31] tracking-[-0.01em] min-w-0">
        {{ $title }}
    </{{ $tag }}>

    @if ($actionLabel && $actionUrl)
        <a href="{{ $actionUrl }}" class="text-[13px] font-medium text-sky-700 hover:text-sky-800 hover:underline shrink-0 inline-flex items-center gap-1 transition-colors">
            <span>{{ $actionLabel }}</span>
            <span aria-hidden="true">›</span>
        </a>
    @elseif (isset($action))
        <div class="shrink-0 flex items-center gap-2">
            {{ $action }}
        </div>
    @endif
</div>
