@props([
    'user' => null,
    'name' => null,
    'src' => null,
    'size' => 'md',
    'rounded' => 'full',
    'alt' => null,
])

@php
    $resolvedSrc = $src ?? ($user?->resolvedAvatarUrl());
    $resolvedName = (string) ($name ?? $user?->name ?? 'Gast');
    $resolvedAlt = $alt ?? $resolvedName;

    $initials = $user
        ? $user->initials()
        : mb_strtoupper(mb_substr(trim($resolvedName) !== '' ? trim($resolvedName) : 'G', 0, 1));

    $palette = $user
        ? $user->avatarPalette()
        : \App\Models\User::avatarPaletteForSeed($resolvedName);

    $sizeClasses = match ($size) {
        '2xs' => 'w-[18px] h-[18px] text-[9.5px]',
        'xs' => 'w-5 h-5 text-[9.5px]',
        'sm' => 'w-8 h-8 text-[11.5px]',
        'lg' => 'w-12 h-12 text-[16px]',
        'xl' => 'w-14 h-14 text-[18px]',
        'hero' => 'w-24 h-24 sm:w-28 sm:h-28 text-[36px]',
        default => 'w-10 h-10 text-[13.5px]',
    };

    $roundedClass = match ($rounded) {
        'panel' => 'rounded-[10px]',
        'hero' => 'rounded-[12px]',
        'sm' => 'rounded-[6px]',
        default => 'rounded-full',
    };
@endphp

@if ($resolvedSrc)
    <img
        src="{{ $resolvedSrc }}"
        alt="{{ $resolvedAlt }}"
        {{ $attributes->merge(['class' => "{$sizeClasses} {$roundedClass} object-cover border border-[#e5edf5] shrink-0"]) }}
    >
@else
    <span
        {{ $attributes->merge(['class' => "{$sizeClasses} {$roundedClass} font-semibold inline-flex items-center justify-center shrink-0 select-none leading-none"]) }}
        style="background-color: {{ $palette['bg'] }}; color: {{ $palette['fg'] }};"
        @if ($resolvedAlt === '') aria-hidden="true" @else role="img" aria-label="{{ $resolvedAlt }}" @endif
    >{{ $initials }}</span>
@endif
