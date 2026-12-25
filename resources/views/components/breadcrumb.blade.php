@props([
    'items' => [],
    'includeHome' => true,
])

@php
    // Only clickable parent levels (never duplicate the current page H1 title!)
    $parentItems = [];
    if ($includeHome) {
        $parentItems[] = [
            'label' => 'Forenübersicht',
            'url' => route('forum.index'),
            'is_home' => true,
        ];
    }
    foreach ((array) $items as $crumb) {
        if (! empty($crumb['url']) && ! empty($crumb['label'])) {
            $parentItems[] = [
                'label' => (string) $crumb['label'],
                'url' => (string) $crumb['url'],
                'is_home' => false,
            ];
        }
    }
    $bcId = 'ov1-bc-'.\Illuminate\Support\Str::random(6);
@endphp

@if ($parentItems !== [])
    <nav
        id="{{ $bcId }}"
        aria-label="Breadcrumb"
        data-ov1-breadcrumb
        class="relative w-full min-w-0 text-[13px] leading-[20px] font-medium text-[#64748d]"
    >
        <ol class="ov1-bc-list flex flex-wrap items-center gap-y-1 min-w-0 m-0 p-0 list-none">
            @foreach ($parentItems as $idx => $item)
                @if ($idx === 1 && count($parentItems) > 2)
                    {{-- Dynamic Overflow Ellipsis Menu (hidden until needed by ResizeObserver) --}}
                    <li class="ov1-bc-ellipsis hidden items-center shrink-0">
                        <svg class="ov1-bc-sep w-3.5 h-3.5 mx-1 text-[#95a4ba] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                        <div class="relative inline-flex items-center">
                            <button
                                type="button"
                                class="ov1-bc-more-btn inline-flex items-center justify-center min-w-[28px] h-[24px] px-1.5 rounded-[4px] bg-[#f8fafd] hover:bg-[#f0f9ff] border border-[#dce4ef] hover:border-[#b8e6fe] text-[#51627A] hover:text-sky-700 font-semibold leading-none cursor-pointer transition-colors"
                                aria-label="Weitere Navigationsebenen"
                                aria-expanded="false"
                                aria-controls="{{ $bcId }}-menu"
                                aria-haspopup="menu"
                            >…</button>
                            <div
                                id="{{ $bcId }}-menu"
                                role="region"
                                aria-label="Ausgeblendete Navigationsebenen"
                                class="ov1-bc-more-menu hidden absolute left-1/2 -translate-x-1/2 sm:left-0 sm:translate-x-0 top-full mt-1.5 z-40 w-56 sm:w-64 max-w-[calc(100vw-24px)] rounded-[6px] bg-white border border-[#e5edf5] py-1.5 text-[13px]"
                                style="box-shadow: var(--ov1-shadow-md);"
                            ></div>
                        </div>
                    </li>
                @endif

                <li
                    class="ov1-bc-item inline-flex items-center shrink-0 whitespace-nowrap {{ $loop->last ? 'ov1-bc-parent' : '' }} {{ $item['is_home'] ? 'ov1-bc-home' : '' }}"
                    data-bc-index="{{ $idx }}"
                    data-bc-label="{{ $item['label'] }}"
                    data-bc-url="{{ $item['url'] }}"
                >
                    @if ($idx > 0)
                        <svg class="ov1-bc-sep w-3.5 h-3.5 mx-1 text-[#95a4ba] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    @endif
                    <a
                        href="{{ $item['url'] }}"
                        title="{{ $item['label'] }}"
                        class="ov1-bc-link inline-flex items-center gap-1 text-sky-700 hover:text-sky-800 hover:underline underline-offset-2 font-medium transition-colors"
                    >
                        @if ($item['is_home'])
                            <svg class="ov1-bc-home-icon hidden w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            <span class="ov1-bc-home-text">{{ $item['label'] }}</span>
                        @else
                            <span class="ov1-bc-text">{{ $item['label'] }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ol>
    </nav>

    @once
        <script>
            (function () {
                function initBreadcrumb(nav) {
                    if (!nav || nav.dataset.ov1BcBound === '1') return;
                    nav.dataset.ov1BcBound = '1';

                    const list = nav.querySelector('.ov1-bc-list');
                    const items = Array.from(nav.querySelectorAll('.ov1-bc-item'));
                    const ellipsisLi = nav.querySelector('.ov1-bc-ellipsis');
                    const moreBtn = nav.querySelector('.ov1-bc-more-btn');
                    const moreMenu = nav.querySelector('.ov1-bc-more-menu');
                    const homeItem = nav.querySelector('.ov1-bc-home');
                    const parentItem = items[items.length - 1];

                    if (!list || items.length === 0) return;

                    function closeMenu(restoreFocus) {
                        if (!moreMenu || !moreBtn) return;
                        const wasOpen = !moreMenu.classList.contains('hidden');
                        moreMenu.classList.add('hidden');
                        moreBtn.setAttribute('aria-expanded', 'false');
                        if (wasOpen && restoreFocus) {
                            try { moreBtn.focus({ preventScroll: true }); } catch (e) { moreBtn.focus(); }
                        }
                    }

                    if (moreBtn && moreMenu) {
                        moreBtn.addEventListener('click', function (e) {
                            e.stopPropagation();
                            const open = moreMenu.classList.contains('hidden');
                            moreMenu.classList.toggle('hidden', !open);
                            moreBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                        });
                        document.addEventListener('click', function (e) {
                            if (!nav.contains(e.target)) closeMenu(false);
                        });
                        document.addEventListener('keydown', function (e) {
                            if (e.key === 'Escape' && !moreMenu.classList.contains('hidden')) {
                                e.preventDefault();
                                closeMenu(true);
                            }
                        });
                    }

                    function fits() {
                        return list.scrollWidth <= nav.clientWidth + 1;
                    }

                    function renderHiddenMenu(hiddenNodes) {
                        if (!moreMenu) return;
                        moreMenu.innerHTML = hiddenNodes.map(function (node) {
                            const url = node.dataset.bcUrl || '#';
                            const label = node.dataset.bcLabel || '';
                            const esc = label.replace(/[&<>"']/g, function (c) {
                                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
                            });
                            return '<a href="' + url + '" class="block px-3.5 py-2 text-[#061b31] hover:bg-[#f0f9ff] hover:text-sky-700 font-medium break-words transition-colors">' + esc + '</a>';
                        }).join('');
                    }

                    function layout() {
                        if (nav.clientWidth <= 0) return;

                        // Reset to full single-line state (shrink-0 + whitespace-nowrap so items never silently squash before measuring!)
                        list.classList.remove('flex-wrap');
                        list.classList.add('flex-nowrap');
                        items.forEach(function (li) {
                            li.style.display = '';
                            li.classList.remove('hidden', 'min-w-0');
                            li.classList.add('shrink-0', 'whitespace-nowrap');
                            const sep = li.querySelector('.ov1-bc-sep');
                            if (sep) sep.style.display = '';
                            const link = li.querySelector('.ov1-bc-link');
                            if (link) link.classList.remove('min-w-0', 'max-w-full');
                            const txt = li.querySelector('.ov1-bc-text');
                            if (txt) txt.classList.remove('truncate', 'block');
                        });
                        if (homeItem) {
                            const icon = homeItem.querySelector('.ov1-bc-home-icon');
                            const text = homeItem.querySelector('.ov1-bc-home-text');
                            if (icon) icon.style.display = 'none';
                            if (text) text.classList.remove('sr-only');
                        }
                        if (ellipsisLi) {
                            ellipsisLi.style.display = 'none';
                            const sep = ellipsisLi.querySelector('.ov1-bc-sep');
                            if (sep) sep.style.display = '';
                        }

                        // Step 1: Everything fits on one line
                        if (fits()) {
                            return;
                        }

                        // Special case: only 1 item total -> allow clean 2-line wrap without ellipsis
                        if (items.length === 1) {
                            list.classList.remove('flex-nowrap');
                            list.classList.add('flex-wrap');
                            items[0].classList.remove('shrink-0', 'whitespace-nowrap');
                            items[0].classList.add('min-w-0');
                            return;
                        }

                        const hiddenNodes = [];

                        // Step 2: Collapse middle levels (indices 1 .. n-2) into the single "…" button
                        if (ellipsisLi && items.length > 2) {
                            ellipsisLi.style.display = 'inline-flex';
                            for (let i = 1; i < items.length - 1; i++) {
                                items[i].style.display = 'none';
                                hiddenNodes.push(items[i]);
                                if (fits()) {
                                    renderHiddenMenu(hiddenNodes);
                                    return;
                                }
                            }
                        }

                        // Step 3a: Compact "Forenübersicht" to Home icon (keeping accessible text via sr-only)
                        if (homeItem) {
                            const icon = homeItem.querySelector('.ov1-bc-home-icon');
                            const text = homeItem.querySelector('.ov1-bc-home-text');
                            if (icon) icon.style.display = 'inline-block';
                            if (text) text.classList.add('sr-only');
                            if (fits()) {
                                if (hiddenNodes.length) renderHiddenMenu(hiddenNodes);
                                return;
                            }
                        }

                        // Step 3b: On ultra-narrow widths, move Home into the "…" menu too
                        if (homeItem && ellipsisLi && items.length > 2) {
                            homeItem.style.display = 'none';
                            hiddenNodes.unshift(homeItem);
                            const ellSep = ellipsisLi.querySelector('.ov1-bc-sep');
                            if (ellSep) ellSep.style.display = 'none';
                            renderHiddenMenu(hiddenNodes);
                            if (fits()) {
                                return;
                            }
                        }

                        // Step 4: Last resort — allow direct parent to shrink & truncate with ellipsis (full title preserved)
                        if (parentItem) {
                            parentItem.classList.remove('shrink-0');
                            parentItem.classList.add('min-w-0');
                            const link = parentItem.querySelector('.ov1-bc-link');
                            if (link) link.classList.add('min-w-0', 'max-w-full');
                            const txt = parentItem.querySelector('.ov1-bc-text');
                            if (txt) txt.classList.add('truncate', 'block');
                        }
                        if (hiddenNodes.length) {
                            renderHiddenMenu(hiddenNodes);
                        }
                    }

                    layout();
                    if (typeof ResizeObserver !== 'undefined') {
                        new ResizeObserver(layout).observe(nav);
                    }
                    window.addEventListener('resize', layout);
                    if (document.fonts && document.fonts.ready) {
                        document.fonts.ready.then(layout);
                    }
                }

                function bootAll() {
                    document.querySelectorAll('[data-ov1-breadcrumb]').forEach(initBreadcrumb);
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', bootAll);
                } else {
                    bootAll();
                }
            })();
        </script>
    @endonce
@endif
