@props([
    'label' => 'Weitere Aktionen',
    'width' => 'w-48',
])

<div class="relative inline-block text-left" data-acp-menu-wrap>
    <button
        type="button"
        data-acp-menu-trigger
        class="obb-btn !min-h-[30px] !w-[30px] !p-0 inline-flex items-center justify-center"
        aria-label="{{ $label }}"
        title="{{ $label }}"
        aria-haspopup="menu"
        aria-expanded="false"
    >⋯</button>

    <div
        role="menu"
        data-acp-menu-panel
        class="hidden fixed {{ $width }} rounded-[6px] bg-white border border-[#e5edf5] shadow-lg py-1 z-50 text-left text-[12.5px]"
    >
        {{ $slot }}
    </div>
</div>
