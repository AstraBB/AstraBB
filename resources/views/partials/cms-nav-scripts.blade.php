<script>
(function () {
    if (window.__astrabbCmsNavInit) return;
    window.__astrabbCmsNavInit = true;

    function closeAllDropdowns(except) {
        document.querySelectorAll('[data-cms-dropdown].is-open').forEach(function (dd) {
            if (dd === except) return;
            dd.classList.remove('is-open');
            var btn = dd.querySelector('[data-cms-dropdown-btn]');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        });
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-cms-dropdown-btn]');
        if (btn) {
            var dd = btn.closest('[data-cms-dropdown]');
            if (!dd) return;
            e.preventDefault();
            e.stopPropagation();
            var willOpen = !dd.classList.contains('is-open');
            closeAllDropdowns(dd);
            dd.classList.toggle('is-open', willOpen);
            btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            return;
        }
        if (!e.target.closest('[data-cms-dropdown-panel]')) {
            closeAllDropdowns(null);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllDropdowns(null);
        }
    });

    // Responsive "Mehr" overflow menu for horizontal main navigation bars
    function layoutOverflowNav(nav) {
        var list = nav.querySelector('[data-cms-overflow-list]');
        var moreWrap = nav.querySelector('[data-cms-more-wrap]');
        var moreMenu = nav.querySelector('[data-cms-more-menu]');
        if (!list || !moreWrap || !moreMenu) return;

        // Restore all overflowed items back to primary list first
        var moved = Array.from(moreMenu.querySelectorAll('[data-cms-nav-item]'));
        moved.forEach(function (el) {
            el.classList.remove('cms-nav-overflowed-item');
            list.insertBefore(el, moreWrap);
        });
        moreWrap.classList.add('hidden');

        var available = nav.clientWidth;
        if (available <= 0) return;

        // Reserve a small buffer for sibling elements (clock/actions)
        var items = Array.from(list.querySelectorAll(':scope > [data-cms-nav-item]'));
        if (items.length <= 2) return;

        var needsOverflow = list.scrollWidth > available + 2;
        if (!needsOverflow) return;

        moreWrap.classList.remove('hidden');
        var moreWidth = moreWrap.offsetWidth + 12;

        for (var i = items.length - 1; i >= 1; i--) {
            if (list.scrollWidth <= available - 2) break;
            var item = items[i];
            item.classList.add('cms-nav-overflowed-item');
            moreMenu.insertBefore(item, moreMenu.firstChild);
            if (list.scrollWidth + moreWidth <= available + moreWidth) {
                // recheck next iteration
            }
        }

        if (moreMenu.children.length === 0) {
            moreWrap.classList.add('hidden');
        }
    }

    function initAllOverflowNavs() {
        document.querySelectorAll('[data-cms-overflow-nav]').forEach(function (nav) {
            layoutOverflowNav(nav);
            if (typeof ResizeObserver !== 'undefined') {
                var ro = new ResizeObserver(function () {
                    layoutOverflowNav(nav);
                });
                ro.observe(nav);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAllOverflowNavs);
    } else {
        initAllOverflowNavs();
    }
    window.addEventListener('resize', function () {
        document.querySelectorAll('[data-cms-overflow-nav]').forEach(layoutOverflowNav);
    });
})();
</script>
