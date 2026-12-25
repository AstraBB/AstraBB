@php
    $iconDir = $activeStyle?->icon_pack_dir ?? 'images/icons/default';
    $type = $board->external_url
        ? 'board_link'
        : ($board->is_closed ? 'board_closed' : ($isUnread ? 'board_new' : 'board_old'));
    $customPng = $iconDir.'/'.$type.'.png';
    $customGif = $iconDir.'/'.$type.'.gif';
    $titleMap = [
        'board_new' => 'Neue Beiträge',
        'board_old' => 'Keine neuen Beiträge',
        'board_closed' => 'Forum ist geschlossen',
        'board_link' => 'Forum ist ein externer Link',
    ];
@endphp

@if (file_exists(public_path($customPng)))
    <img src="{{ asset($customPng) }}" alt="{{ $titleMap[$type] }}" title="{{ $titleMap[$type] }}" class="inline-block w-5 h-5">
@elseif (file_exists(public_path($customGif)))
    <img src="{{ asset($customGif) }}" alt="{{ $titleMap[$type] }}" title="{{ $titleMap[$type] }}" class="inline-block w-5 h-5">
@elseif ($board->external_url)
    <span title="Forum ist ein externer Link" class="inline-flex items-center justify-center w-5 h-5 bg-[#fff3cd] border border-[#666] text-[10px] font-bold text-black">&rarr;</span>
@elseif ($board->is_closed)
    <span title="Forum ist geschlossen" class="inline-flex items-center justify-center w-5 h-5 bg-[#cccccc] border border-[#666] text-[10px] font-bold text-[#555]">X</span>
@elseif ($isUnread)
    <span title="Neue Beiträge" class="inline-flex items-center justify-center w-5 h-5 bg-gradient-to-b from-[#ffe0a8] to-[#e69d35] border border-[#555] text-[10px] font-bold text-black">W</span>
@else
    <span title="Keine neuen Beiträge" class="inline-flex items-center justify-center w-5 h-5 bg-gradient-to-b from-[#efefef] to-[#cccccc] border border-[#666] text-[10px] font-bold text-[#444]">W</span>
@endif
