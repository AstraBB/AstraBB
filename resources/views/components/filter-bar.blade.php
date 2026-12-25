@props([
    'action',
    'resetUrl',
    'filters' => [],
    'activeFilter' => 'all',
    'sort' => 'last_post',
    'sortOptions' => [
        'last_post' => 'Letzter Beitrag',
        'created' => 'Erstellungsdatum',
        'replies' => 'Antworten',
        'views' => 'Aufrufe',
        'rating' => 'Bewertung',
    ],
    'query' => '',
    'queryPlaceholder' => 'Im Forum suchen',
    'queryAriaLabel' => 'In diesem Forum suchen',
    'filterParam' => 'filter',
    'sortParam' => 'sort',
    'queryParam' => 'q',
    'filterUrls' => [],
])

@php
    $hasCustomState = ($activeFilter !== 'all') || ($query !== '') || ($sort !== 'last_post');
@endphp

<div class="ov1-filter-shell">
    <form method="GET" action="{{ $action }}" class="ov1-filter-bar" role="search" aria-label="Themen filtern und suchen">
        @if ($activeFilter !== 'all')
            <input type="hidden" name="{{ $filterParam }}" value="{{ $activeFilter }}">
        @endif

        {{-- Calm Text Filter Links (>= 640px container width) --}}
        <nav class="ov1-filter-tabs" aria-label="Themenfilter">
            @foreach ($filters as $fKey => $fLabel)
                @php
                    $isActive = $activeFilter === $fKey;
                    $href = $filterUrls[$fKey] ?? $action;
                @endphp
                <a
                    href="{{ $href }}"
                    class="ov1-filter-tab"
                    data-label="{{ $fLabel }}"
                    @if ($isActive) aria-current="page" @endif
                ><span>{{ $fLabel }}</span></a>
            @endforeach
        </nav>

        {{-- Compact Filter Select (< 640px container width, navigates directly via URL without duplicating form inputs) --}}
        <div class="ov1-filter-select-wrap">
            <select
                aria-label="Themenfilter"
                onchange="const opt = this.options[this.selectedIndex]; if (opt && opt.dataset.url) window.location.href = opt.dataset.url;"
                class="ov1-filter-select ov1-filter-mobile-select"
            >
                @foreach ($filters as $fKey => $fLabel)
                    <option
                        value="{{ $fKey }}"
                        data-url="{{ $filterUrls[$fKey] ?? $action }}"
                        @selected($activeFilter === $fKey)
                    >{{ $fLabel }}</option>
                @endforeach
            </select>
        </div>

        {{-- Local Search + Sort Tools --}}
        <div class="ov1-filter-tools">
            <label class="ov1-filter-query">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <circle cx="8.5" cy="8.5" r="5.5"/>
                    <path d="M13 13l4.5 4.5" stroke-linecap="round"/>
                </svg>
                <input
                    type="search"
                    name="{{ $queryParam }}"
                    value="{{ $query }}"
                    placeholder="{{ $queryPlaceholder }}"
                    aria-label="{{ $queryAriaLabel }}"
                    class="ov1-filter-input"
                >
            </label>

            <select
                name="{{ $sortParam }}"
                onchange="this.form.submit()"
                aria-label="Sortierung"
                class="ov1-filter-select ov1-filter-sort"
            >
                @foreach ($sortOptions as $sKey => $sLabel)
                    <option value="{{ $sKey }}" @selected($sort === $sKey)>{{ $sLabel }}</option>
                @endforeach
            </select>

            @if ($hasCustomState)
                <a href="{{ $resetUrl }}" class="ov1-filter-reset">Zurücksetzen</a>
            @endif
        </div>
    </form>
</div>
