@props([
    'id' => null,
    'name' => 'file',
    'accept' => null,
    'multiple' => false,
    'required' => false,
    'buttonLabel' => null,
])

@php
    $inputId = $id ?: 'obb-file-'.\Illuminate\Support\Str::random(8);
    $labelText = $buttonLabel ?: ($multiple ? __('astrabb.choose_files') : __('astrabb.choose_file'));
@endphp

<div class="obb-file-picker inline-flex flex-wrap items-center gap-2.5 w-full">
    <input
        id="{{ $inputId }}"
        type="file"
        name="{{ $name }}"
        @if ($accept) accept="{{ $accept }}" @endif
        @if ($multiple) multiple @endif
        @if ($required) required @endif
        class="sr-only"
        onchange="(function(inp){ var out = document.getElementById('{{ $inputId }}-name'); if (!out) return; if (!inp.files || inp.files.length === 0) { out.textContent = '{{ __('astrabb.no_file_selected') }}'; } else if (inp.files.length === 1) { out.textContent = inp.files[0].name; } else { out.textContent = inp.files.length + ' Dateien ausgewählt'; } })(this)"
    >
    <label
        for="{{ $inputId }}"
        class="obb-btn !min-h-[34px] !py-1.5 !px-3 !text-[12.5px] cursor-pointer shrink-0"
    >
        {{ $labelText }}
    </label>
    <span id="{{ $inputId }}-name" class="text-[12px] text-[#64748d] truncate min-w-0">{{ __('astrabb.no_file_selected') }}</span>
</div>
