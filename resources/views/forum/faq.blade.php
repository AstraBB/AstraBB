@extends('layouts.astra')

@section('title', $faqTitle.' – '.($obbSettings['board_title'] ?? 'AstraBB'))

@section('head_meta')
    @if ($faqIntro !== '')
        <meta name="description" content="{{ \Illuminate\Support\Str::limit($faqIntro, 160) }}">
        <meta property="og:description" content="{{ \Illuminate\Support\Str::limit($faqIntro, 160) }}">
    @endif
    <meta property="og:title" content="{{ $faqTitle }}">
    <meta property="og:type" content="website">
    <link rel="canonical" href="{{ route('faq') }}">
    @if ($search !== '' || $activeCategory !== '')
        <meta name="robots" content="noindex, follow">
    @endif
@endsection

@section('ov1_fullbleed')
    <x-page-header
        :title="$faqTitle"
        :subtitle="$faqIntro !== '' ? $faqIntro : null"
        :showBreadcrumb="true"
    >
        <x-slot:actions>
            @if (auth()->user()?->canPermission('admin.faq.view'))
                <a href="{{ route('acp.faq.index') }}" class="ov1-btn-secondary ov1-btn-sm">Im ACP verwalten</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5" id="astrabb-faq-root" data-single-open="{{ $singleOpen ? 'true' : 'false' }}" data-slug-redirects='@json($slugRedirects)'>
        {{-- Search Bar --}}
        @if ($showSearch)
            <form method="GET" action="{{ route('faq') }}" class="faq-search-bar flex flex-wrap sm:flex-nowrap items-center gap-2">
                @if ($activeCategory !== '')
                    <input type="hidden" name="kategorie" value="{{ $activeCategory }}">
                @endif
                <div class="relative flex-1 min-w-[200px]">
                    <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 opacity-55 pointer-events-none" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="9" cy="9" r="6"/><path d="M13.8 13.8L17.5 17.5" stroke-linecap="round"/>
                    </svg>
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="FAQ durchsuchen …"
                        aria-label="FAQ durchsuchen"
                        class="faq-search-input w-full h-[40px] pl-10 pr-3 rounded-[6px] text-[14px]"
                    >
                </div>
                <button type="submit" class="ov1-btn-primary ov1-btn-md shrink-0">Suchen</button>
                @if ($search !== '' || $activeCategory !== '')
                    <a href="{{ route('faq') }}" class="ov1-btn-secondary ov1-btn-md shrink-0">Zurücksetzen</a>
                @endif
            </form>
        @endif

        {{-- Active Filter Notice --}}
        @if ($search !== '' || $activeCategory !== '')
            <div class="faq-filter-bar px-4 py-2.5 rounded-[6px] flex flex-wrap items-center justify-between gap-2 text-[13px]">
                <div class="flex flex-wrap items-center gap-2">
                    <span>
                        <strong>{{ $totalMatchingQuestions }}</strong> {{ $totalMatchingQuestions === 1 ? 'Ergebnis' : 'Ergebnisse' }}
                    </span>
                    @if ($activeCategory !== '')
                        @php $activeCatObj = $navCategories->firstWhere(fn ($c) => $c['category']->slug === $activeCategory)['category'] ?? null; @endphp
                        @if ($activeCatObj)
                            <span>in <strong>{{ $activeCatObj->title }}</strong></span>
                        @endif
                    @endif
                    @if ($search !== '')
                        <span>für „<strong>{{ $search }}</strong>“</span>
                    @endif
                </div>
                <a href="{{ route('faq') }}" class="faq-accent-link text-[12.5px] font-medium hover:underline">Filter zurücksetzen</a>
            </div>
        @endif

        {{-- Mobile Category Selector (< lg) --}}
        @if ($showCategories && $navCategories->count() > 1)
            <div class="lg:hidden">
                <label for="faq-mobile-cat" class="block text-[11px] font-semibold uppercase tracking-wider opacity-70 mb-1.5">Kategorie</label>
                <select
                    id="faq-mobile-cat"
                    class="faq-search-input w-full h-[40px] px-3 rounded-[6px] text-[14px]"
                    onchange="window.location.href = this.value"
                >
                    <option value="{{ route('faq', array_filter(['q' => $search])) }}" @selected($activeCategory === '')>Alle Fragen ({{ $totalAllQuestions }})</option>
                    @foreach ($navCategories as $cEntry)
                        <option value="{{ route('faq', array_filter(['kategorie' => $cEntry['category']->slug, 'q' => $search])) }}" @selected($activeCategory === $cEntry['category']->slug)>
                            {{ $cEntry['category']->title }} ({{ $cEntry['count'] }})
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        {{-- Main 2-Column Layout: Category Sidebar (Desktop) + Grouped Accordion Sections --}}
        <div class="grid grid-cols-1 {{ ($showCategories && $navCategories->count() > 1) ? 'lg:grid-cols-12 gap-6 items-start' : '' }}">
            @if ($showCategories && $navCategories->count() > 1)
                <aside class="hidden lg:block lg:col-span-3 sticky top-24">
                    <nav aria-label="FAQ-Kategorien" class="faq-sidebar rounded-[8px] p-2.5 space-y-0.5">
                        <div class="px-2.5 pt-1 pb-2 text-[11px] font-semibold uppercase tracking-[0.06em] opacity-65">Kategorien</div>

                        <a
                            href="{{ route('faq', array_filter(['q' => $search])) }}"
                            class="faq-cat-link {{ $activeCategory === '' ? 'is-active' : '' }}"
                            @if ($activeCategory === '') aria-current="page" @endif
                        >
                            <span class="flex items-start gap-2.5 min-w-0">
                                <span class="w-4 h-4 shrink-0 mt-[2px] flex items-center justify-center {{ $activeCategory === '' ? 'opacity-100' : 'opacity-70' }}">
                                    {!! \App\Support\BoardIcons::svgOrNull('list', 'w-4 h-4') !!}
                                </span>
                                <span class="leading-snug break-words">Alle Fragen</span>
                            </span>
                            <span class="text-[11.5px] opacity-65 shrink-0 mt-[1px] tabular-nums">{{ $totalAllQuestions }}</span>
                        </a>

                        @foreach ($navCategories as $cEntry)
                            @php
                                $cat = $cEntry['category'];
                                $catIconSvg = \App\Support\BoardIcons::svgOrNull($cat->icon, 'w-4 h-4');
                                $isActiveCat = $activeCategory === $cat->slug;
                            @endphp
                            <a
                                href="{{ route('faq', array_filter(['kategorie' => $cat->slug, 'q' => $search])) }}"
                                class="faq-cat-link {{ $isActiveCat ? 'is-active' : '' }}"
                                @if ($isActiveCat) aria-current="page" @endif
                            >
                                <span class="flex items-start gap-2.5 min-w-0">
                                    <span class="w-4 h-4 shrink-0 mt-[2px] flex items-center justify-center {{ $isActiveCat ? 'opacity-100' : 'opacity-70' }}" aria-hidden="true">
                                        @if ($catIconSvg)
                                            {!! $catIconSvg !!}
                                        @endif
                                    </span>
                                    <span class="leading-snug break-words">{{ $cat->title }}</span>
                                </span>
                                <span class="text-[11.5px] opacity-65 shrink-0 mt-[1px] tabular-nums">{{ $cEntry['count'] }}</span>
                            </a>
                        @endforeach
                    </nav>
                </aside>
            @endif

            <div class="{{ ($showCategories && $navCategories->count() > 1) ? 'lg:col-span-9' : '' }} space-y-6 min-w-0">
                @forelse ($filteredTree as $entry)
                    @php $cat = $entry['category']; @endphp
                    <section class="faq-category-block rounded-[8px] overflow-hidden" data-faq-category="{{ $cat->slug }}">
                        <header class="faq-category-header px-5 py-3.5 flex items-center justify-between gap-3">
                            @php $headerIconSvg = \App\Support\BoardIcons::svgOrNull($cat->icon, 'w-4 h-4'); @endphp
                            <div class="min-w-0">
                                <h2 class="text-[16px] font-semibold leading-snug flex items-center gap-2">
                                    @if ($headerIconSvg)
                                        <span class="w-4 h-4 shrink-0 opacity-75">{!! $headerIconSvg !!}</span>
                                    @endif
                                    <span class="break-words">{{ $cat->title }}</span>
                                </h2>
                                @if ($cat->description)
                                    <p class="text-[13px] opacity-75 mt-0.5">{{ $cat->description }}</p>
                                @endif
                            </div>
                            <span class="text-[12px] opacity-60 shrink-0">{{ $entry['items']->count() }} {{ $entry['items']->count() === 1 ? 'Frage' : 'Fragen' }}</span>
                        </header>

                        <div class="faq-accordion-list">
                            @foreach ($entry['items'] as $faqItem)
                                <details id="{{ $faqItem->slug }}" class="faq-item" data-faq-slug="{{ $faqItem->slug }}">
                                    <summary class="faq-summary px-5 py-3.5 flex items-center justify-between gap-4 cursor-pointer select-none">
                                        <span class="text-[14.5px] font-medium leading-snug break-words min-w-0">
                                            {!! \App\Support\FaqManager::highlightPlain($faqItem->question, $search) !!}
                                        </span>
                                        <svg class="faq-chevron w-4 h-4 shrink-0 opacity-65" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path d="M5 7.5L10 12.5L15 7.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </summary>

                                    <div class="faq-answer-wrap">
                                        <div class="faq-answer px-5 pb-4 pt-1">
                                            <div class="cms-prose text-[14.5px] leading-[1.7] break-words">
                                                {!! \App\Support\FaqManager::highlightHtml($faqItem->answer_html, $search) !!}
                                            </div>
                                            <div class="mt-3 pt-2.5 faq-answer-footer flex items-center justify-end gap-2">
                                                <button
                                                    type="button"
                                                    class="faq-copy-link text-[12px] opacity-70 hover:opacity-100 inline-flex items-center gap-1.5 cursor-pointer bg-transparent border-0 p-0"
                                                    data-faq-copy="{{ $faqItem->publicUrl() }}"
                                                >
                                                    <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M6.5 9.5L9.5 6.5M7.2 4.3L8.6 2.9A2.2 2.2 0 1 1 11.7 6L10.3 7.4M8.8 11.7L7.4 13.1A2.2 2.2 0 1 1 4.3 10L5.7 8.6" stroke-linecap="round"/></svg>
                                                    <span>Direktlink kopieren</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div class="faq-category-block rounded-[8px] p-8 text-center space-y-3">
                        @if ($search !== '' || $activeCategory !== '')
                            <p class="text-[15px] font-medium">Keine passenden Fragen gefunden.</p>
                            <p class="text-[13.5px] opacity-75">
                                @if ($search !== '')
                                    Für den Suchbegriff „{{ $search }}“ gibt es aktuell keine Treffer.
                                @else
                                    In dieser Kategorie sind derzeit keine Fragen veröffentlicht.
                                @endif
                            </p>
                            <div>
                                <a href="{{ route('faq') }}" class="ov1-btn-secondary ov1-btn-sm">Filter zurücksetzen</a>
                            </div>
                        @else
                            <p class="text-[15px] font-medium">Es wurden noch keine FAQ veröffentlicht.</p>
                            <p class="text-[13.5px] opacity-75">Sobald Fragen und Antworten freigeschaltet wurden, erscheinen sie hier.</p>
                        @endif
                    </div>
                @endforelse

                {{-- Optional Support Hint (only rendered when configured in ACP, Section 3 & 9) --}}
                @if ($supportLink !== null)
                    <div class="faq-support-box rounded-[8px] px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-[13.5px]">
                            <strong>Deine Frage war nicht dabei?</strong>
                            <span class="opacity-80">Unser Team und die Community helfen dir gerne weiter.</span>
                        </div>
                        <a
                            href="{{ $supportLink['url'] }}"
                            class="ov1-btn-secondary ov1-btn-sm shrink-0"
                            @if ($supportLink['external']) target="_blank" rel="noopener noreferrer" @endif
                        >
                            {{ $supportLink['label'] }}
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
    (function () {
        var root = document.getElementById('astrabb-faq-root');
        if (!root) return;

        var singleOpen = root.getAttribute('data-single-open') === 'true';
        var redirects = {};
        try {
            redirects = JSON.parse(root.getAttribute('data-slug-redirects') || '{}') || {};
        } catch (e) {}

        var detailsList = Array.from(root.querySelectorAll('details.faq-item'));

        // Optional "only one answer open at a time" mode
        if (singleOpen) {
            detailsList.forEach(function (det) {
                det.addEventListener('toggle', function () {
                    if (!det.open) return;
                    detailsList.forEach(function (other) {
                        if (other !== det && other.open) other.open = false;
                    });
                });
            });
        }

        // Copy direct link button
        root.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-faq-copy]');
            if (!btn) return;
            var url = btn.getAttribute('data-faq-copy');
            if (!url) return;
            var label = btn.querySelector('span');
            var orig = label ? label.textContent : '';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    if (label) {
                        label.textContent = 'Link kopiert';
                        setTimeout(function () { label.textContent = orig; }, 1800);
                    }
                });
            }
        });

        // Open target question from URL hash (including old slug redirects)
        function openFromHash() {
            var rawHash = (window.location.hash || '').replace(/^#/, '').trim();
            if (!rawHash) return;
            var targetSlug = redirects[rawHash] || rawHash;
            var targetEl = document.getElementById(targetSlug);
            if (!targetEl || !targetEl.matches('details.faq-item')) return;

            targetEl.open = true;
            var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            targetEl.scrollIntoView({ behavior: prefersReduced ? 'auto' : 'smooth', block: 'center' });
        }

        openFromHash();
        window.addEventListener('hashchange', openFromHash);
    })();
    </script>
@endsection

@section('content')
    @yield('ov1_fullbleed')
@endsection
