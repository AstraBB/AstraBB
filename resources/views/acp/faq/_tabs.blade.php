@php
    $activeTab = $activeTab ?? 'questions';
    $totalItemsCount = (int) ($totalItemsCount ?? 0);
    $totalCategoriesCount = (int) ($totalCategoriesCount ?? 0);
    $createCategoryId = $createCategoryId ?? null;
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
    <nav aria-label="FAQ-Bereiche" class="inline-flex flex-wrap items-center gap-1 p-1 rounded-[6px] bg-white border border-[#e5edf5]">
        <a
            href="{{ route('acp.faq.index') }}"
            class="px-3 py-1.5 rounded-[4px] text-[12.5px] transition-colors {{ $activeTab === 'questions' ? 'font-semibold bg-[#f0f9ff] text-[#0084d1]' : 'font-medium text-[#51627a] hover:text-[#061b31]' }}"
            @if ($activeTab === 'questions') aria-current="page" @endif
        >Fragen ({{ $totalItemsCount }})</a>

        @if (auth()->user()?->canPermission('admin.faq.categories'))
            <a
                href="{{ route('acp.faq.categories') }}"
                class="px-3 py-1.5 rounded-[4px] text-[12.5px] transition-colors {{ $activeTab === 'categories' ? 'font-semibold bg-[#f0f9ff] text-[#0084d1]' : 'font-medium text-[#51627a] hover:text-[#061b31]' }}"
                @if ($activeTab === 'categories') aria-current="page" @endif
            >Kategorien ({{ $totalCategoriesCount }})</a>
        @endif

        @if (auth()->user()?->canPermission('admin.faq.settings'))
            <a
                href="{{ route('acp.faq.settings') }}"
                class="px-3 py-1.5 rounded-[4px] text-[12.5px] transition-colors {{ $activeTab === 'settings' ? 'font-semibold bg-[#f0f9ff] text-[#0084d1]' : 'font-medium text-[#51627a] hover:text-[#061b31]' }}"
                @if ($activeTab === 'settings') aria-current="page" @endif
            >Einstellungen</a>
        @endif
    </nav>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('faq') }}" target="_blank" rel="noopener" class="acp-btn-secondary !min-h-[34px] !py-1.5 !px-3 !text-[12.5px] inline-flex items-center gap-1.5">
            <span>Öffentliche FAQ ansehen</span>
            <svg class="w-3.5 h-3.5 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
            </svg>
        </a>

        @if ($activeTab === 'categories')
            @if (auth()->user()?->canPermission('admin.faq.categories'))
                <a href="{{ route('acp.faq.categories.create') }}" class="acp-btn-primary !min-h-[34px] !py-1.5 !px-3.5 !text-[12.5px] inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Neue Kategorie</span>
                </a>
            @endif
        @elseif (auth()->user()?->canPermission('admin.faq.edit'))
            <a href="{{ route('acp.faq.create', $createCategoryId ? ['category_id' => $createCategoryId] : []) }}" class="acp-btn-primary !min-h-[34px] !py-1.5 !px-3.5 !text-[12.5px] inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                <span>Neue Frage</span>
            </a>
        @endif
    </div>
</div>
