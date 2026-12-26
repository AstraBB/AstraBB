@props([
    'variant' => 'secondary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variantClass = match ($variant) {
        'primary' => 'ov1-btn-primary',
        'ghost' => 'ov1-btn-quiet',
        'danger' => 'ov1-btn-danger-solid',
        'danger-ghost' => 'ov1-btn-danger-quiet',
        'icon' => 'ov1-header-icon-btn',
        default => 'ov1-btn-secondary',
    };

    $sizeClass = $variant === 'icon'
        ? ''
        : match ($size) {
            'sm' => 'ov1-btn-sm',
            'lg' => 'ov1-btn-lg',
            default => 'ov1-btn-md',
        };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => trim("{$variantClass} {$sizeClass}")]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => trim("{$variantClass} {$sizeClass}")]) }}>
        {{ $slot }}
    </button>
@endif
