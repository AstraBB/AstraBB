<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=astrabb">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <title>@yield('title', ($obbSettings['board_title'] ?? 'AstraBB Community'))</title>
    @yield('head_meta')
    <script>
        (function(){
            try {
                var t = localStorage.getItem('obb_theme');
                if (t === 'dark') {
                    document.documentElement.classList.add('dark');
                    document.documentElement.setAttribute('data-theme', 'dark');
                } else {
                    document.documentElement.setAttribute('data-theme', 'light');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Source+Code+Pro:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @php
        $bgImages = $activeStyle ? $activeStyle->resolvedBgImages() : [];
        $boardTitle = $obbSettings['board_title'] ?? 'AstraBB';
        $boardSubtitle = $obbSettings['board_subtitle'] ?? 'Community Forum';
        $currentUser = auth()->user();
        $currentAvatar = $currentUser?->resolvedAvatarUrl();
    @endphp
    <style>
        :root {
            --obb-shell-max-width: {{ $styleVars['shell_max_width'] ?? '1266px' }};
            --obb-content-max-width: {{ $styleVars['content_max_width'] ?? '100%' }};
            --obb-page-bg: {{ $styleVars['page_bg'] ?? '#f8fafd' }};
            --obb-content-bg: {{ $styleVars['content_bg'] ?? '#ffffff' }};
            --obb-surface-bg: {{ $styleVars['surface_bg'] ?? '#f8fafd' }};
            --obb-text-color: {{ $styleVars['text_color'] ?? '#061b31' }};
            --obb-link-color: {{ $styleVars['link_color'] ?? '#00a6f4' }};
            --obb-link-hover: {{ $styleVars['link_hover'] ?? '#0084d1' }};
            --obb-border-outer: {{ $styleVars['border_outer'] ?? '#e5edf5' }};
            --obb-border-inner: {{ $styleVars['border_inner'] ?? '#edf2f7' }};
            --obb-tabletitle-from: {{ $styleVars['tabletitle_from'] ?? '#f8fafd' }};
            --obb-tabletitle-mid: {{ $styleVars['tabletitle_mid'] ?? '#f8fafd' }};
            --obb-tabletitle-to: {{ $styleVars['tabletitle_to'] ?? '#f8fafd' }};
            --obb-tabletitle-text: {{ $styleVars['tabletitle_text'] ?? '#061b31' }};
            --obb-tablecat-from: {{ $styleVars['tablecat_from'] ?? '#f0f9ff' }};
            --obb-tablecat-to: {{ $styleVars['tablecat_to'] ?? '#f0f9ff' }};
            --obb-tablecat-text: {{ $styleVars['tablecat_text'] ?? '#00a6f4' }};
            --obb-tablea-bg: {{ $styleVars['tablea_bg'] ?? '#ffffff' }};
            --obb-tableb-bg: {{ $styleVars['tableb_bg'] ?? '#f8fafd' }};
            --obb-header-from: {{ $styleVars['header_from'] ?? '#ffffff' }};
            --obb-header-to: {{ $styleVars['header_to'] ?? '#ffffff' }};
            --obb-btn-from: {{ $styleVars['btn_from'] ?? '#00a6f4' }};
            --obb-btn-mid: {{ $styleVars['btn_mid'] ?? '#00a6f4' }};
            --obb-btn-to: {{ $styleVars['btn_to'] ?? '#00a6f4' }};
            --obb-btn-text: {{ $styleVars['btn_text'] ?? '#ffffff' }};
            --obb-btn-border: {{ $styleVars['btn_border'] ?? '#00a6f4' }};
            --obb-btn-highlight: transparent;
            --obb-input-bg: {{ $styleVars['input_bg'] ?? '#ffffff' }};
            --obb-input-text: {{ $styleVars['input_text'] ?? '#061b31' }};

            /* AstraBB V1 Design Tokens (Tailwind v4 Sky Palette) */
            --ov1-ink: #061b31;
            --ov1-text-soft: #50617a;
            --ov1-text-subdued: #64748d;
            --ov1-surface-white: #ffffff;
            --ov1-surface-subdued: #f8fafd;
            --ov1-border-solid: #e5edf5;
            --ov1-border-strong: #d4dee9;
            --ov1-brand-mark: var(--color-sky-400, #00bcff);
            --ov1-brand-decor: var(--color-sky-400, #00bcff);
            --ov1-brand: var(--color-sky-700, #0069a8);
            --ov1-brand-hover: var(--color-sky-800, #00598a);
            --ov1-brand-focus: var(--color-sky-700, #0069a8);
            --ov1-brand-soft: var(--color-sky-50, #f0f9ff);
            --ov1-brand-border: var(--color-sky-100, #dff2fe);
            --ov1-brand-glow: var(--color-sky-300, #74d4ff);
            --ov1-magenta: var(--color-sky-400, #00bcff);
            --ov1-orange: #ff6118;
            --ov1-lemon: #f9b900;
            --ov1-ruby: #ea2261;
            --ov1-success: #00b261;
            --ov1-dark-bg: #0d1738;
            --ov1-dark-surface: #122054;
            --ov1-dark-border: #182659;
            --ov1-dark-text: #f2f7fe;
            --ov1-dark-subdued: #839bc8;
            --ov1-shadow-xs: 0 2px 10px 0 rgba(0, 55, 112, 0.06), 0 1px 4px 0 rgba(0, 59, 137, 0.04);
            --ov1-shadow-sm: 0 5px 14px 0 rgba(0, 55, 112, 0.08), 0 2px 8px 0 rgba(0, 59, 137, 0.05);
            --ov1-shadow-md: 0 6px 22px 0 rgba(0, 55, 112, 0.10), 0 4px 8px 0 rgba(0, 59, 137, 0.02);
            --ov1-shadow-ui: 0 16px 32px rgba(50, 50, 93, 0.12);
            /* Semantic Theme Tokens */
            --color-background: #f8fafd;
            --color-surface: #ffffff;
            --color-raised: #f8fafd;
            --color-border: #e5edf5;
            --color-text: #061b31;
            --color-text-muted: #50617a;
            --color-link: var(--color-sky-700, #0069a8);
            --ov1-logo-ink: #0b1528;
            --ov1-logo-accent: var(--color-sky-400, #00bcff);
            --ov1-logo-dot: var(--color-sky-400, #00bcff);
        }

        html {
            font-feature-settings: "ss01" on, "cv01" on;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            scroll-padding-top: var(--ov1-header-offset, 128px);
        }

        ::selection {
            background: rgba(0, 188, 255, 0.16);
            color: #061b31;
        }

        html.dark ::selection,
        [data-theme="dark"] ::selection {
            background: rgba(0, 188, 255, 0.30);
            color: #F1F5F9;
        }

        body.ov1-body {
            background-color: var(--obb-page-bg);
            color: var(--ov1-ink);
            font-family: 'Inter', 'SF Pro Display', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 14px;
            font-weight: 400;
            line-height: 1.55;
            overflow-x: clip;
        }

        /* Darkmode-friendly scrollbar for Shoutbox stream (height unchanged) */
        html.dark #obb-shoutbox-messages,
        [data-theme="dark"] #obb-shoutbox-messages {
            scrollbar-color: #334155 #0f172a;
            scrollbar-width: thin;
        }
        html.dark #obb-shoutbox-messages::-webkit-scrollbar,
        [data-theme="dark"] #obb-shoutbox-messages::-webkit-scrollbar {
            width: 8px;
        }
        html.dark #obb-shoutbox-messages::-webkit-scrollbar-track,
        [data-theme="dark"] #obb-shoutbox-messages::-webkit-scrollbar-track {
            background: #0f172a;
        }
        html.dark #obb-shoutbox-messages::-webkit-scrollbar-thumb,
        [data-theme="dark"] #obb-shoutbox-messages::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 4px;
        }
        html.dark #obb-shoutbox-messages::-webkit-scrollbar-thumb:hover,
        [data-theme="dark"] #obb-shoutbox-messages::-webkit-scrollbar-thumb:hover {
            background: #475569;
        }

        /* Subtle brand-consistent starry default profile cover banner (Light & Dark) */
        .obb-empty-banner {
            background-color: #0b1528;
            background-image:
                radial-gradient(1.5px 1.5px at 14% 28%, rgba(255, 255, 255, 0.55) 50%, transparent 100%),
                radial-gradient(1px 1px at 29% 68%, rgba(116, 212, 255, 0.65) 50%, transparent 100%),
                radial-gradient(1.5px 1.5px at 46% 24%, rgba(255, 255, 255, 0.45) 50%, transparent 100%),
                radial-gradient(1px 1px at 63% 74%, rgba(116, 212, 255, 0.55) 50%, transparent 100%),
                radial-gradient(1.5px 1.5px at 78% 32%, rgba(255, 255, 255, 0.55) 50%, transparent 100%),
                radial-gradient(1px 1px at 89% 62%, rgba(0, 188, 255, 0.65) 50%, transparent 100%),
                radial-gradient(ellipse 70% 90% at 85% 15%, rgba(0, 166, 244, 0.28) 0%, transparent 65%),
                linear-gradient(135deg, #0b1528 0%, #0f2344 55%, #0c2b4e 100%);
        }
        html.dark .obb-empty-banner,
        [data-theme="dark"] .obb-empty-banner {
            background-color: #080f1e;
            background-image:
                radial-gradient(1.5px 1.5px at 14% 28%, rgba(255, 255, 255, 0.45) 50%, transparent 100%),
                radial-gradient(1px 1px at 29% 68%, rgba(56, 189, 248, 0.55) 50%, transparent 100%),
                radial-gradient(1.5px 1.5px at 46% 24%, rgba(255, 255, 255, 0.35) 50%, transparent 100%),
                radial-gradient(1px 1px at 63% 74%, rgba(56, 189, 248, 0.45) 50%, transparent 100%),
                radial-gradient(1.5px 1.5px at 78% 32%, rgba(255, 255, 255, 0.45) 50%, transparent 100%),
                radial-gradient(1px 1px at 89% 62%, rgba(0, 188, 255, 0.55) 50%, transparent 100%),
                radial-gradient(ellipse 70% 90% at 85% 15%, rgba(0, 166, 244, 0.22) 0%, transparent 65%),
                linear-gradient(135deg, #080f1e 0%, #0d1c36 55%, #0b223d 100%);
        }

        /* Visible keyboard focus across interactive elements (2px contour + 2px offset) */
        body.ov1-body a:focus-visible,
        body.ov1-body button:focus-visible,
        body.ov1-body input:focus-visible,
        body.ov1-body select:focus-visible,
        body.ov1-body textarea:focus-visible,
        body.ov1-body summary:focus-visible {
            outline: 2px solid var(--obb-focus-ring);
            outline-offset: 2px;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }

        /* Semantic role & prefix color helpers (WCAG AA light & dark) */
        .obb-role-text {
            color: var(--role-light, #061b31);
        }

        .obb-role-badge {
            background-color: color-mix(in srgb, var(--role-light, #00a6f4) 10%, transparent);
            color: var(--role-light, #00a6f4);
            border: 1px solid color-mix(in srgb, var(--role-light, #00a6f4) 30%, transparent);
        }

        .obb-mention {
            background-color: color-mix(in srgb, var(--mention-light, #0069a8) 10%, transparent);
            color: var(--mention-light, #0069a8) !important;
            border: 1px solid color-mix(in srgb, var(--mention-light, #0069a8) 28%, transparent);
            text-decoration: none !important;
        }
        .obb-mention:hover {
            background-color: var(--mention-light, #0069a8);
            border-color: var(--mention-light, #0069a8);
            color: #ffffff !important;
        }
        html.dark .obb-mention,
        [data-theme="dark"] .obb-mention {
            background-color: color-mix(in srgb, var(--mention-dark, #38bdf8) 16%, transparent) !important;
            color: var(--mention-dark, #38bdf8) !important;
            border-color: color-mix(in srgb, var(--mention-dark, #38bdf8) 38%, transparent) !important;
        }
        html.dark .obb-mention:hover,
        [data-theme="dark"] .obb-mention:hover {
            background-color: var(--mention-dark, #38bdf8) !important;
            border-color: var(--mention-dark, #38bdf8) !important;
            color: #061b31 !important;
        }

        .obb-prefix-badge {
            background-color: var(--pfx-l-bg, #f0f9ff);
            color: var(--pfx-l-fg, #0084d1);
            border: 1px solid var(--pfx-l-bd, #dff2fe);
        }

        .ov1-pinned-band {
            background-color: #f0f9ff;
            border-color: #dff2fe;
            color: #00a6f4;
        }

        .ov1-cat-header {
            background-color: #F7F9FC;
        }

        /* Ensure media, URLs, and code blocks never cause page-wide overflow */
        .ov1-post-body {
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .ov1-post-body pre,
        .ov1-post-body .obb-code-block {
            max-width: 100%;
            overflow-x: auto;
        }
        .ov1-post-body img,
        .ov1-post-body iframe,
        .ov1-post-body video {
            max-width: 100%;
        }

        /* Dynamic scroll margin for post anchors + 2-second highlight animation */
        [id^="post-"] {
            scroll-margin-top: var(--ov1-header-offset, 128px);
        }

        @keyframes ov1-post-highlight {
            0% { background-color: rgba(0, 188, 255, 0.18); box-shadow: inset 3px 0 0 #00bcff; }
            70% { background-color: rgba(0, 188, 255, 0.09); box-shadow: inset 3px 0 0 #00bcff; }
            100% { background-color: transparent; box-shadow: inset 3px 0 0 transparent; }
        }

        .ov1-post-flash {
            animation: ov1-post-highlight 2.2s ease-out forwards;
        }

        /* =====================================================================
           AstraBB V1 · Sky 400 Semantic Design Tokens & Primitives
           ===================================================================== */
        :root {
            --obb-canvas: #F8FAFD;
            --obb-surface: #FFFFFF;
            --obb-surface-subtle: #F8FAFD;
            --obb-text: #061B31;
            --obb-text-muted: #51627A;
            --obb-divider: #DCE4EF;
            --obb-control-edge: #7D8CA3;
            --obb-brand: var(--color-sky-400, #00bcff);
            --obb-primary: var(--color-sky-400, #00bcff);
            --obb-primary-hover: var(--color-sky-300, #74d4ff);
            --obb-primary-ink: #061B31;
            --obb-active-indicator: var(--color-sky-400, #00bcff);
            --obb-accent-text: var(--color-sky-700, #0069a8);
            --obb-accent-text-hover: var(--color-sky-800, #00598a);
            --obb-focus-ring: var(--color-sky-700, #0069a8);
            --obb-selected: var(--color-sky-50, #f0f9ff);
            --obb-accent-border: var(--color-sky-100, #dff2fe);
            --obb-danger-text: #B42331;
            --obb-danger-fill: #B42331;
            --obb-success-text: #08734D;
            --obb-warning-text: #805100;
            --obb-radius-control: 5px;
            --obb-radius-panel: 8px;
            --obb-radius-dialog: 12px;
            /* Shared Motion System (cubic-bezier(0.2, 0, 0, 1)) */
            --ov1-ease: cubic-bezier(0.2, 0, 0, 1);
            --ov1-dur-link: 120ms;
            --ov1-dur-control: 150ms;
            --ov1-dur-dialog: 180ms;
            --ov1-dur-chevron: 200ms;
            --ov1-dur-collapse: 220ms;
        }

        html.dark {
            --obb-canvas: #0B1120;
            --obb-surface: #152033;
            --obb-surface-subtle: #0F172A;
            --obb-text: #F1F5F9;
            --obb-text-muted: #B4C2D7;
            --obb-divider: #32415A;
            --obb-control-edge: #7084A2;
            --obb-brand: var(--color-sky-400, #00bcff);
            --obb-primary: var(--color-sky-400, #00bcff);
            --obb-primary-hover: var(--color-sky-300, #74d4ff);
            --obb-primary-ink: #061B31;
            --obb-active-indicator: var(--color-sky-400, #00bcff);
            --obb-accent-text: var(--color-sky-400, #00bcff);
            --obb-accent-text-hover: var(--color-sky-300, #74d4ff);
            --obb-focus-ring: var(--color-sky-300, #74d4ff);
            --obb-selected: var(--color-sky-950, #052f4a);
            --obb-accent-border: var(--color-sky-800, #00598a);
            --obb-danger-text: #FF9DA8;
            --obb-danger-fill: #B42331;
            --obb-success-text: #6EE7B7;
            --obb-warning-text: #FFD984;
        }

        /* Consistent 3-size button scale (S=32, M=38, L=44, radius=5px) */
        .ov1-btn-primary,
        .ov1-btn-secondary,
        .ov1-btn-quiet,
        .ov1-btn-danger-quiet,
        .ov1-btn-danger-solid {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: var(--obb-radius-control);
            border: 1px solid transparent;
            font-weight: 500;
            line-height: 1.25;
            cursor: pointer;
            white-space: nowrap;
            text-decoration: none;
            transition: background-color 120ms ease, border-color 120ms ease, color 120ms ease, filter 120ms ease;
        }
        .ov1-btn-primary:focus-visible,
        .ov1-btn-secondary:focus-visible,
        .ov1-btn-quiet:focus-visible,
        .ov1-btn-danger-quiet:focus-visible,
        .ov1-btn-danger-solid:focus-visible,
        .ov1-filter-tab:focus-visible,
        .ov1-filter-bar input:focus-visible,
        .ov1-filter-bar select:focus-visible {
            outline: 2px solid var(--obb-focus-ring) !important;
            outline-offset: 2px !important;
        }
        .ov1-btn-quiet {
            background: transparent;
            color: var(--obb-accent-text);
            border-color: transparent;
        }
        .ov1-btn-quiet:hover {
            background: var(--obb-selected);
            color: var(--obb-accent-text);
        }
        .ov1-btn-danger-quiet {
            background: transparent;
            color: var(--obb-danger-text);
            border-color: transparent;
        }
        .ov1-btn-danger-quiet:hover {
            background: var(--obb-danger-fill);
            color: #ffffff !important;
            border-color: var(--obb-danger-fill);
        }
        .ov1-btn-danger-solid {
            background: var(--obb-danger-fill);
            color: #ffffff !important;
            border-color: var(--obb-danger-fill);
        }
        .ov1-btn-danger-solid:hover {
            filter: brightness(0.92);
            color: #ffffff !important;
        }
        .ov1-btn-primary:disabled,
        .ov1-btn-secondary:disabled,
        .ov1-btn-quiet:disabled,
        .ov1-btn-danger-quiet:disabled,
        .ov1-btn-danger-solid:disabled {
            opacity: 0.55;
            cursor: default;
            pointer-events: none;
        }

        .ov1-btn-sm { min-height: 32px !important; height: auto !important; padding: 5px 12px !important; font-size: 13px !important; line-height: 18px !important; border-radius: 5px !important; }
        .ov1-btn-md { min-height: 38px !important; height: auto !important; padding: 8px 16px !important; font-size: 14px !important; line-height: 20px !important; border-radius: 5px !important; }
        .ov1-btn-lg { min-height: 44px !important; height: auto !important; padding: 10px 20px !important; font-size: 14px !important; line-height: 20px !important; border-radius: 5px !important; }

        /* =====================================================================
           Section 02 · Container-Query Board FilterBar (AstraBB UI-Labor Ref)
           ===================================================================== */
        .ov1-filter-shell {
            container-type: inline-size;
            container-name: filterbar;
        }
        .ov1-filter-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-height: 52px;
            padding: 0 16px;
            background: var(--obb-surface);
            border-bottom: 1px solid var(--obb-divider);
        }
        .ov1-filter-tabs {
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
            flex-wrap: nowrap;
        }
        .ov1-filter-tab {
            position: relative;
            display: inline-flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 52px;
            padding: 0 2px;
            border: 0;
            border-radius: 0;
            background: transparent;
            color: var(--obb-text-muted);
            font-size: 13px;
            line-height: 18px;
            font-weight: 500;
            white-space: nowrap;
            text-decoration: none;
            transition: color 120ms ease;
        }
        /* Prevent horizontal layout shift when switching between 500 and 600 weight */
        .ov1-filter-tab::after {
            content: attr(data-label);
            display: block;
            font-weight: 600;
            height: 0;
            overflow: hidden;
            visibility: hidden;
            pointer-events: none;
            user-select: none;
        }
        .ov1-filter-tab > span {
            position: relative;
        }
        .ov1-filter-tab:hover {
            color: var(--obb-accent-text);
            text-decoration: none;
        }
        .ov1-filter-tab[aria-current="page"],
        .ov1-filter-tab[aria-pressed="true"] {
            color: var(--obb-accent-text);
            font-weight: 600;
            box-shadow: inset 0 -2px 0 var(--obb-active-indicator);
        }
        .ov1-filter-select-wrap {
            display: none;
        }
        .ov1-filter-tools {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: nowrap;
            flex-shrink: 0;
        }
        .ov1-filter-query {
            position: relative;
            display: flex;
            align-items: center;
            min-width: 0;
            flex: 1 1 auto;
        }
        .ov1-filter-query svg {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            color: var(--obb-text-muted);
            pointer-events: none;
        }
        .ov1-filter-input,
        .ov1-filter-select {
            min-height: 32px;
            height: 32px;
            border-radius: var(--obb-radius-control);
            border: 1px solid var(--obb-control-edge);
            background: var(--obb-surface-subtle);
            color: var(--obb-text);
            font-size: 13px;
            line-height: 18px;
            font-weight: 500;
            min-width: 0;
            transition: border-color 120ms ease, background-color 120ms ease;
        }
        .ov1-filter-input {
            width: 200px;
            padding: 5px 10px 5px 32px;
            font-weight: 400;
        }
        .ov1-filter-input::placeholder {
            color: var(--obb-text-muted);
        }
        .ov1-filter-input:focus {
            background: var(--obb-surface);
            border-color: var(--obb-accent-text);
        }
        .ov1-filter-sort {
            width: 160px;
            padding: 5px 28px 5px 10px;
            cursor: pointer;
        }
        .ov1-filter-mobile-select {
            width: 100%;
            padding: 5px 28px 5px 10px;
            cursor: pointer;
        }
        .ov1-filter-reset {
            display: inline-flex;
            align-items: center;
            min-height: 32px;
            padding: 5px 10px;
            border-radius: var(--obb-radius-control);
            font-size: 13px;
            line-height: 18px;
            font-weight: 500;
            color: var(--obb-accent-text);
            background: transparent;
            border: 1px solid transparent;
            white-space: nowrap;
            text-decoration: none;
        }
        .ov1-filter-reset:hover {
            background: var(--obb-selected);
            text-decoration: none;
        }

        /* 640–939 px: Row 1 text filters, Row 2 full-width flexible search + sort right */
        @container filterbar (max-width: 939px) {
            .ov1-filter-bar {
                display: grid;
                grid-template-columns: 1fr;
                gap: 8px;
                padding: 0 16px 12px;
            }
            .ov1-filter-tabs {
                gap: 16px;
                flex-wrap: wrap;
                row-gap: 0;
            }
            .ov1-filter-tab {
                min-height: 44px;
            }
            .ov1-filter-tools {
                width: 100%;
                gap: 12px;
            }
            .ov1-filter-input {
                width: 100%;
            }
        }

        /* 380–639 px: Two equal selects on Row 1, full-width search on Row 2 */
        @container filterbar (max-width: 639px) {
            .ov1-filter-tabs {
                display: none;
            }
            .ov1-filter-select-wrap {
                display: block;
                min-width: 0;
            }
            .ov1-filter-bar {
                display: grid;
                grid-template-columns: 1fr 1fr;
                padding: 12px;
                gap: 8px;
            }
            .ov1-filter-tools {
                display: contents;
            }
            .ov1-filter-sort {
                width: 100%;
            }
            .ov1-filter-query {
                grid-column: 1 / -1;
                grid-row: 2;
            }
            .ov1-filter-reset {
                grid-column: 1 / -1;
                justify-self: start;
            }
            .ov1-filter-input,
            .ov1-filter-select {
                font-size: 16px;
                min-height: 44px;
                height: 44px;
                padding-top: 8px;
                padding-bottom: 8px;
            }
        }

        /* < 380 px: Full-width stacked Filter, Sort, and Search */
        @container filterbar (max-width: 379px) {
            .ov1-filter-bar {
                grid-template-columns: 1fr;
            }
            .ov1-filter-query {
                grid-row: 3;
            }
        }

        @media (pointer: coarse) {
            .ov1-btn-sm,
            .ov1-btn-md,
            .ov1-filter-input,
            .ov1-filter-select {
                min-height: 44px !important;
            }
        }

        /* Classic & Modern Category Headers, Board Tiles & Primary Board Links */
        .ov1-cat-header {
            background-color: #f7f9fc;
        }
        .ov1-cat-banner {
            background-color: #0b1528;
            background-image: none;
            color: #ffffff;
        }
        .ov1-hatched-white {
            background-image: repeating-linear-gradient(
                -42deg,
                rgba(255, 255, 255, 0.12) 0px,
                rgba(255, 255, 255, 0.12) 1px,
                transparent 1px,
                transparent 6px
            );
        }
        .ov1-board-tile-read {
            background-color: var(--tile-light-bg, #f0f9ff);
            border-color: var(--tile-light-bd, #dff2fe);
            color: var(--tile-accent, #00a6f4);
        }
        .ov1-board-title-link {
            color: #00a6f4;
            transition: color 150ms ease;
        }
        .ov1-board-title-link:hover {
            color: #0069a8;
            text-decoration: underline;
            text-underline-offset: 2px;
        }
        .obb-bb-color {
            color: var(--bb-c-light, inherit);
        }

        /* Full WCAG AA Dark Mode Theme for AstraBB V1 (Tailwind v4 Sky Roles) */
        html.dark,
        [data-theme="dark"] {
            --color-background: #111827;
            --color-surface: #162033;
            --color-raised: #1D293D;
            --color-border: #29364A;
            --color-text: #F1F5F9;
            --color-text-muted: #A7B4CA;
            --color-link: var(--color-sky-400, #00bcff);
            --obb-link-color: var(--color-sky-400, #00bcff);
            --obb-link-hover: var(--color-sky-300, #74d4ff);
            --ov1-logo-ink: #F1F5F9;
            --ov1-logo-accent: var(--color-sky-400, #00bcff);
            --ov1-logo-dot: var(--color-sky-400, #00bcff);
        }

        html.dark body.ov1-body,
        [data-theme="dark"] body.ov1-body {
            --obb-page-bg: #0b1120;
            --obb-content-bg: #162033;
            --obb-surface-bg: #0f172a;
            --obb-link-color: var(--color-sky-400, #00bcff);
            --obb-link-hover: var(--color-sky-300, #74d4ff);
            --ov1-ink: #F1F5F9;
            --ov1-text-soft: #CBD5E1;
            --ov1-text-subdued: #A7B4CA;
            --ov1-surface-white: #162033;
            --ov1-surface-subdued: #0f172a;
            --ov1-border-solid: #263449;
            --ov1-border-strong: #37465E;
            --ov1-brand: var(--color-sky-400, #00bcff);
            --ov1-brand-hover: var(--color-sky-300, #74d4ff);
            --ov1-brand-soft: var(--color-sky-950, #052f4a);
            --ov1-brand-border: var(--color-sky-800, #00598a);
            background-color: #0b1120 !important;
            color: #F1F5F9 !important;
        }

        /* Primary button uses Sky 400 + fixed Navy #061B31 in both Light & Dark Mode */
        html.dark body.ov1-body .ov1-btn-primary {
            background: var(--obb-primary) !important;
            border-color: var(--obb-primary) !important;
            color: var(--obb-primary-ink) !important;
            font-weight: 600;
        }
        html.dark body.ov1-body .ov1-btn-primary:hover {
            background: var(--obb-primary-hover) !important;
            border-color: var(--obb-primary-hover) !important;
            color: var(--obb-primary-ink) !important;
        }
        html.dark body.ov1-body .ov1-btn-primary:active {
            background: var(--obb-primary) !important;
            border-color: var(--color-sky-700, #0069a8) !important;
            color: var(--obb-primary-ink) !important;
            box-shadow: inset 0 0 0 1.5px var(--color-sky-700, #0069a8) !important;
        }

        /* Guarantee WCAG AA contrast for generic, visited & BBCode-colored links/text in Dark Mode */
        html.dark body.ov1-body a:not([class*="text-"]):not(.ov1-btn-primary):not(.ov1-btn-secondary):not(.obb-role-text):not(.ov1-board-title-link):not(.ov1-nav-link) {
            color: var(--color-link, var(--color-sky-400, #00bcff));
        }
        html.dark body.ov1-body a:not([class*="text-"]):not(.ov1-btn-primary):not(.ov1-btn-secondary):not(.obb-role-text):not(.ov1-board-title-link):not(.ov1-nav-link):visited {
            color: var(--color-sky-400, #00bcff);
        }
        html.dark body.ov1-body a:not(.ov1-btn-primary):not(.ov1-btn-secondary):not(.obb-role-text):hover {
            color: var(--color-sky-300, #74d4ff);
        }
        html.dark body.ov1-body .obb-bb-color {
            color: var(--bb-c-dark, #E2E8F0) !important;
        }

        html.dark body.ov1-body .obb-role-text {
            color: var(--role-dark, #F1F5F9) !important;
        }

        html.dark body.ov1-body .obb-role-badge {
            background-color: color-mix(in srgb, var(--role-dark, #74d4ff) 16%, transparent) !important;
            color: var(--role-dark, #74d4ff) !important;
            border-color: color-mix(in srgb, var(--role-dark, #74d4ff) 38%, transparent) !important;
        }

        html.dark body.ov1-body .obb-prefix-badge {
            background-color: var(--pfx-d-bg, rgba(0, 188, 255, 0.18)) !important;
            color: var(--pfx-d-fg, #74d4ff) !important;
            border-color: var(--pfx-d-bd, rgba(0, 188, 255, 0.40)) !important;
        }

        html.dark body.ov1-body .ov1-pinned-band {
            background-color: #1e2b42 !important;
            border-color: #2c3c55 !important;
            color: #74d4ff !important;
        }

        html.dark body.ov1-body .ov1-cat-header {
            background-color: #0f172a !important;
        }
        html.dark body.ov1-body .ov1-cat-banner {
            background-color: #070d19 !important;
            background-image: none !important;
            color: #ffffff !important;
        }
        html.dark body.ov1-body .ov1-board-tile-read {
            background-color: #1e2b42 !important;
            border-color: #2c3c55 !important;
            color: var(--tile-accent-dark, var(--tile-accent, #74d4ff)) !important;
        }
        html.dark body.ov1-body .ov1-board-title-link {
            color: var(--color-sky-400, #00bcff) !important;
        }
        html.dark body.ov1-body .ov1-board-title-link:hover {
            color: var(--color-sky-300, #74d4ff) !important;
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        /* Consistent Elevation Hierarchy mirroring Light Mode:
           Outer backdrop (#0b1120) < Subdued canvas/bars/sidebars (#0f172a) < Primary cards/content (#162033) < Hover/raised (#1e2b42) */
        html.dark body.ov1-body .bg-white,
        html.dark body.ov1-body .ov1-bento-card,
        html.dark body.ov1-body .ov1-thread-row,
        html.dark body.ov1-body .obb-table,
        html.dark body.ov1-body .obb-tablea,
        html.dark body.ov1-body .obb-surface {
            background-color: #162033 !important;
            color: #F1F5F9 !important;
        }
        html.dark body.ov1-body .bg-\[\#f8fafd\],
        html.dark body.ov1-body .bg-\[\#f8fafd\]\/85,
        html.dark body.ov1-body .bg-\[\#f8fafd\]\/80,
        html.dark body.ov1-body .bg-\[\#fcfdff\],
        html.dark body.ov1-body .bg-\[\#fbfcff\],
        html.dark body.ov1-body .bg-\[\#F7F9FC\],
        html.dark body.ov1-body .bg-\[\#f1f5f9\],
        html.dark body.ov1-body .bg-\[\#edf2f7\],
        html.dark body.ov1-body .obb-tableb,
        html.dark body.ov1-body .obb-tabletitle {
            background-color: #0f172a !important;
            color: #F1F5F9 !important;
        }
        /* Keep outer header & footer gutters seamless with the #0b1120 page backdrop in Dark Mode */
        html.dark body.ov1-body > header {
            background-color: rgba(11, 17, 32, 0.96) !important;
        }
        html.dark body.ov1-body > footer,
        html.dark body.ov1-body footer.bg-\[\#f8fafd\] {
            background-color: #0b1120 !important;
        }
        /* Dark-mode subtle accent surfaces & borders (bg-sky-950 / border-sky-800) */
        html.dark body.ov1-body .bg-\[\#f0f9ff\],
        html.dark body.ov1-body .bg-\[\#f0f9ff\]\/55,
        html.dark body.ov1-body .bg-sky-50 {
            background-color: var(--color-sky-950, #052f4a) !important;
            color: var(--color-sky-400, #00bcff) !important;
        }
        html.dark body.ov1-body .border-sky-100 {
            border-color: var(--color-sky-800, #00598a) !important;
        }
        html.dark body.ov1-body .text-sky-700 {
            color: var(--color-sky-400, #00bcff) !important;
        }
        html.dark body.ov1-body .bg-\[\#fff2d8\],
        html.dark body.ov1-body .bg-\[\#fffcf2\] {
            background-color: rgba(249, 185, 0, 0.16) !important;
            color: #FCD34D !important;
        }
        html.dark body.ov1-body .bg-\[\#e6f9ef\] {
            background-color: rgba(101, 217, 154, 0.16) !important;
            color: #65D99A !important;
        }
        html.dark body.ov1-body .bg-\[\#fdf2f8\] {
            background-color: rgba(244, 114, 182, 0.18) !important;
            color: #F9A8D4 !important;
        }
        html.dark body.ov1-body .bg-\[\#fee8eb\],
        html.dark body.ov1-body .bg-\[\#fef2f2\],
        html.dark body.ov1-body .bg-\[\#fff5f6\] {
            background-color: rgba(248, 113, 113, 0.16) !important;
            border-color: rgba(248, 113, 113, 0.38) !important;
            color: #f87171 !important;
        }
        html.dark body.ov1-body .hover\:bg-\[\#f8fafd\]:hover,
        html.dark body.ov1-body .hover\:bg-\[\#f0f9ff\]:hover,
        html.dark body.ov1-body .hover\:bg-white:hover {
            background-color: #1e2b42 !important;
        }
        html.dark body.ov1-body .border-\[\#e5edf5\],
        html.dark body.ov1-body .border-\[\#e5edf5\]\/80,
        html.dark body.ov1-body .border-\[\#edf2f7\],
        html.dark body.ov1-body .border-\[\#d4dee9\],
        html.dark body.ov1-body .border-\[\#dff2fe\],
        html.dark body.ov1-body .border-\[\#b8e6fe\],
        html.dark body.ov1-body .border-\[\#e2e8f0\],
        html.dark body.ov1-body .divide-\[\#e5edf5\] > *,
        html.dark body.ov1-body .divide-\[\#edf2f7\] > *,
        html.dark body.ov1-body .divide-\[\#f1f5f9\] > *,
        html.dark body.ov1-body .divide-\[\#e5edf5\] > :not([hidden]) ~ :not([hidden]),
        html.dark body.ov1-body .divide-\[\#edf2f7\] > :not([hidden]) ~ :not([hidden]),
        html.dark body.ov1-body .divide-\[\#f1f5f9\] > :not([hidden]) ~ :not([hidden]) {
            border-color: #29364A !important;
        }
        html.dark body.ov1-body .text-\[\#061b31\],
        html.dark body.ov1-body .text-\[\#1e293b\],
        html.dark body.ov1-body .text-\[\#273951\],
        html.dark body.ov1-body .text-\[\#334155\] {
            color: #F1F5F9 !important;
        }
        /* Light Mode WCAG AA (>= 4.5:1) interactive Sky-700 link & Sky-800 hover contrast */
        html:not(.dark) body.ov1-body .text-\[\#00a6f4\],
        html:not(.dark) body.ov1-body .hover\:text-\[\#00a6f4\]:hover,
        html:not(.dark) body.ov1-body .ov1-board-title-link {
            color: var(--color-sky-700, #0069a8) !important;
        }
        html:not(.dark) body.ov1-body .ov1-board-title-link:hover,
        html:not(.dark) body.ov1-body .hover\:text-\[\#0084d1\]:hover {
            color: var(--color-sky-800, #00598a) !important;
            text-decoration: underline;
            text-underline-offset: 2px;
        }
        html:not(.dark) body.ov1-body .bg-\[\#00a6f4\]:not(.rounded-full) {
            background-color: var(--color-sky-400, #00bcff) !important;
            color: #061B31 !important;
        }
        html:not(.dark) body.ov1-body .hover\:bg-\[\#0084d1\]:hover {
            background-color: var(--color-sky-300, #74d4ff) !important;
            color: #061B31 !important;
        }

        /* Semantic Sky 400 Counter Badge & Active Pagination (fixed #061B31 navy ink in Light & Dark) */
        body.ov1-body .ov1-counter-badge,
        body.ov1-body .ov1-page-active {
            background-color: var(--color-sky-400, #00bcff) !important;
            border-color: var(--color-sky-400, #00bcff) !important;
            color: #061B31 !important;
            font-weight: 700;
        }

        /* Scrollable Mobile "Mehr" Drawer (fits below sticky header rows at 320x568 & landscape) */
        #ov1-mobile-drawer {
            max-height: calc(100dvh - var(--ov1-mobile-header-h, 108px));
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            padding-bottom: calc(16px + env(safe-area-inset-bottom, 0px));
        }

        /* Shared 36×36px Header Icon Button (Theme Toggle, Notifications Bell, ACP Shield, Mobile Search) */
        body.ov1-body .ov1-header-icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            box-sizing: border-box;
            border-radius: 5px;
            border: 1px solid #e5edf5;
            background-color: #f8fafd;
            color: #50617a;
            cursor: pointer;
            position: relative;
            flex-shrink: 0;
            transition: background-color var(--ov1-dur-control) var(--ov1-ease), border-color var(--ov1-dur-control) var(--ov1-ease), color var(--ov1-dur-control) var(--ov1-ease);
        }
        body.ov1-body .ov1-header-icon-btn:hover,
        body.ov1-body details.obb-bell-dropdown[open] > summary.ov1-header-icon-btn {
            background-color: var(--color-sky-50, #f0f9ff);
            border-color: var(--color-sky-200, #b8e6fe);
            color: var(--color-sky-700, #0069a8);
        }
        body.ov1-body .ov1-header-icon-btn:focus-visible {
            outline: 2px solid var(--obb-focus-ring) !important;
            outline-offset: 2px !important;
        }
        html.dark body.ov1-body .ov1-header-icon-btn {
            background-color: #0f172a !important;
            border-color: #29364A !important;
            color: #B4C2D7 !important;
        }
        html.dark body.ov1-body .ov1-header-icon-btn:hover,
        html.dark body.ov1-body details.obb-bell-dropdown[open] > summary.ov1-header-icon-btn,
        html.dark body.ov1-body details.ov1-post-more-menu[open] > summary.ov1-header-icon-btn {
            background-color: var(--color-sky-950, #052f4a) !important;
            border-color: var(--color-sky-800, #00598a) !important;
            color: var(--color-sky-300, #74d4ff) !important;
        }

        /* Thread Head 3-Row Layout: Breadcrumb -> Full-Width Title -> Independent Meta/Actions Bar (Stages A / B / C) */
        body.ov1-body .ov1-th-grid {
            display: flex;
            flex-direction: column;
        }
        body.ov1-body .ov1-th-bc {
            width: 100%;
        }
        body.ov1-body .ov1-th-title-group {
            margin-top: 16px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            min-width: 0;
            width: 100%;
        }
        body.ov1-body .ov1-th-title-group[data-th-prefix-stacked="true"] {
            flex-direction: column;
            gap: 6px;
        }
        body.ov1-body .ov1-th-title-group[data-th-prefix-stacked="true"] .ov1-th-prefix {
            margin-top: 0 !important;
        }
        body.ov1-body .ov1-th-prefix {
            display: inline-flex;
            align-items: center;
            height: 24px;
            padding: 0 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            line-height: 18px;
            flex-shrink: 0;
            margin-top: 3px;
            white-space: nowrap;
        }
        @media (min-width: 640px) {
            body.ov1-body .ov1-th-prefix {
                margin-top: 6px;
            }
        }
        body.ov1-body .ov1-th-bar {
            margin-top: 8px;
            display: flex;
            flex-direction: column;
            align-items: stretch;
            min-width: 0;
            width: 100%;
        }
        body.ov1-body .ov1-th-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            column-gap: 16px;
            row-gap: 6px;
            min-width: 0;
        }
        body.ov1-body .ov1-th-actions {
            margin-top: 12px;
            display: inline-flex;
            align-items: center;
            gap: 16px;
            height: 36px;
            align-self: flex-end;
            flex-shrink: 0;
        }
        body.ov1-body .ov1-th-icon-group {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 36px;
        }
        body.ov1-body .ov1-th-grid[data-th-stage="a"] .ov1-th-bar,
        body.ov1-body .ov1-th-grid[data-th-stage="b"] .ov1-th-bar {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            column-gap: 16px;
            min-height: 36px;
        }
        body.ov1-body .ov1-th-grid[data-th-stage="a"] .ov1-th-meta,
        body.ov1-body .ov1-th-grid[data-th-stage="b"] .ov1-th-meta {
            flex-wrap: nowrap;
        }
        body.ov1-body .ov1-th-grid[data-th-stage="a"] .ov1-th-actions,
        body.ov1-body .ov1-th-grid[data-th-stage="b"] .ov1-th-actions {
            margin-top: 0;
            align-self: center;
        }
        body.ov1-body .ov1-th-grid[data-th-last-post-in-menu="true"] [data-th-meta-last-post] {
            display: none !important;
        }
        body.ov1-body .ov1-th-reply-btn {
            height: 36px !important;
            min-height: 36px !important;
            padding: 0 14px !important;
            gap: 6px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            line-height: 18px !important;
        }
        body.ov1-body .ov1-header-icon-btn.is-subscribed {
            background-color: var(--color-sky-50, #f0f9ff);
            border-color: var(--color-sky-200, #b8e6fe);
            color: var(--color-sky-700, #0069a8);
        }
        html.dark body.ov1-body .ov1-header-icon-btn.is-subscribed {
            background-color: var(--color-sky-950, #052f4a) !important;
            border-color: var(--color-sky-800, #00598a) !important;
            color: var(--color-sky-400, #00bcff) !important;
        }
        html.dark body.ov1-body .ov1-bc-link {
            color: var(--color-sky-400, #00bcff) !important;
        }
        html.dark body.ov1-body .ov1-bc-link:hover {
            color: var(--color-sky-300, #74d4ff) !important;
        }

        /* Accessible Tooltip Bubble (visible on :hover AND :focus-visible, hidden while dropdown open) */
        body.ov1-body .ov1-tooltip-trigger {
            position: relative;
        }
        body.ov1-body .ov1-tooltip-bubble {
            position: absolute;
            top: calc(100% + 7px);
            left: 50%;
            transform: translateX(-50%);
            padding: 4px 8px;
            border-radius: 4px;
            background-color: #061b31;
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 500;
            line-height: 1.25;
            white-space: nowrap;
            pointer-events: none;
            opacity: 0;
            visibility: hidden;
            z-index: 60;
            box-shadow: 0 6px 16px rgba(6, 27, 49, 0.18);
            transition: opacity var(--ov1-dur-link) var(--ov1-ease), visibility var(--ov1-dur-link) var(--ov1-ease);
        }
        body.ov1-body .ov1-tooltip-trigger:hover .ov1-tooltip-bubble,
        body.ov1-body .ov1-tooltip-trigger:focus-visible .ov1-tooltip-bubble {
            opacity: 1;
            visibility: visible;
        }
        body.ov1-body details[open] > summary.ov1-tooltip-trigger .ov1-tooltip-bubble {
            opacity: 0 !important;
            visibility: hidden !important;
        }
        html.dark body.ov1-body .ov1-tooltip-bubble {
            background-color: #F1F5F9;
            color: #061B31;
        }

        /* Subtle Subforum & Secondary Navigation Chips (Light: Sky-50 -> Sky-100; Dark: Sky-400/5 -> Sky-400/10) */
        body.ov1-body .ov1-subforum-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            border-radius: 5px;
            border: 1px solid var(--color-sky-100, #dff2fe);
            background-color: var(--color-sky-50, #f0f9ff);
            color: var(--color-sky-700, #0069a8) !important;
            font-size: 12px;
            font-weight: 500;
            line-height: 1.35;
            text-decoration: none;
            transition: background-color var(--ov1-dur-control) var(--ov1-ease), border-color var(--ov1-dur-control) var(--ov1-ease), color var(--ov1-dur-control) var(--ov1-ease);
        }
        body.ov1-body .ov1-subforum-chip svg {
            color: var(--color-sky-600, #0084d1);
            transition: color var(--ov1-dur-control) var(--ov1-ease);
        }
        body.ov1-body .ov1-subforum-chip:hover {
            background-color: var(--color-sky-100, #dff2fe);
            border-color: var(--color-sky-200, #b8e6fe);
            color: var(--color-sky-800, #00598a) !important;
            text-decoration: none;
        }
        body.ov1-body .ov1-subforum-chip:hover svg {
            color: var(--color-sky-700, #0069a8);
        }
        html.dark body.ov1-body .ov1-subforum-chip {
            background-color: rgba(0, 188, 255, 0.05) !important;
            border-color: rgba(0, 188, 255, 0.20) !important;
            color: var(--color-sky-400, #00bcff) !important;
        }
        html.dark body.ov1-body .ov1-subforum-chip svg {
            color: var(--color-sky-400, #00bcff) !important;
        }
        html.dark body.ov1-body .ov1-subforum-chip:hover {
            background-color: rgba(0, 188, 255, 0.10) !important;
            border-color: rgba(0, 188, 255, 0.35) !important;
            color: var(--color-sky-300, #74d4ff) !important;
        }
        html.dark body.ov1-body .ov1-subforum-chip:hover svg {
            color: var(--color-sky-300, #74d4ff) !important;
        }

        /* Smooth Collapsible Categories & Shoutbox + Rotating Chevron */
        body.ov1-body .ov1-collapsible {
            overflow: hidden;
            transition: height var(--ov1-dur-collapse) var(--ov1-ease), opacity var(--ov1-dur-collapse) var(--ov1-ease);
        }
        body.ov1-body .ov1-collapse-chevron {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: transform var(--ov1-dur-chevron) var(--ov1-ease);
        }
        body.ov1-body [aria-expanded="false"] .ov1-collapse-chevron {
            transform: rotate(-90deg);
        }

        /* Dropdown Entrance Animation (150ms opacity + 4px vertical offset) */
        @keyframes ov1-dropdown-in {
            from { opacity: 0; transform: translateY(-4px); }
            to { opacity: 1; transform: translateY(0); }
        }
        body.ov1-body #ov1-account-menu-panel:not(.hidden),
        body.ov1-body details.obb-bell-dropdown[open] > div,
        body.ov1-body details.ov1-post-more-menu[open] > div {
            animation: ov1-dropdown-in var(--ov1-dur-control) var(--ov1-ease) forwards;
        }

        /* Account Trigger Button (36px tall, borderless at rest, subtle tint on hover/open) */
        body.ov1-body .ov1-account-trigger:hover,
        body.ov1-body .ov1-account-trigger[aria-expanded="true"] {
            background-color: #f1f5f9;
            color: #061b31;
        }
        body.ov1-body .ov1-account-trigger[aria-expanded="true"] .ov1-account-chevron {
            transform: rotate(180deg);
        }
        html.dark body.ov1-body .ov1-account-trigger {
            color: #F1F5F9 !important;
        }
        html.dark body.ov1-body .ov1-account-trigger:hover,
        html.dark body.ov1-body .ov1-account-trigger[aria-expanded="true"] {
            background-color: #1e2b42 !important;
            color: #FFFFFF !important;
        }

        html.dark body.ov1-body .text-\[\#50617a\],
        html.dark body.ov1-body .text-\[\#51627A\],
        html.dark body.ov1-body .text-\[\#51627a\],
        html.dark body.ov1-body .text-\[\#64748d\],
        html.dark body.ov1-body .text-\[\#7d8ba4\],
        html.dark body.ov1-body .text-\[\#8a99ad\],
        html.dark body.ov1-body .text-\[\#95a4ba\],
        html.dark body.ov1-body .ov1-page-header p,
        html.dark body.ov1-body .ov1-page-header nav,
        html.dark body.ov1-body .ov1-page-header nav a {
            color: #B4C2D7 !important;
        }
        html.dark body.ov1-body .text-\[\#00a6f4\],
        html.dark body.ov1-body .hover\:text-\[\#00a6f4\]:hover {
            color: var(--color-sky-400, #00bcff) !important;
        }
        html.dark body.ov1-body .text-\[\#9a5500\] { color: #FCD34D !important; }
        html.dark body.ov1-body .text-\[\#be185d\] { color: #F9A8D4 !important; }
        html.dark body.ov1-body .text-\[\#046c3a\],
        html.dark body.ov1-body .text-\[\#00a85b\] { color: #65D99A !important; }
        html.dark body.ov1-body .text-\[\#be123c\],
        html.dark body.ov1-body .text-\[\#9f1239\],
        html.dark body.ov1-body .text-\[\#d8351e\] { color: #FF8585 !important; }

        /* Preserve individual board icon colors & dark icon tile surfaces */
        html.dark body.ov1-body .ov1-board-icon-read {
            background-color: #1e2b42 !important;
            border-color: #2c3c55 !important;
        }
        html.dark body.ov1-body .ring-white {
            --tw-ring-color: #162033 !important;
        }

        /* Dark Mode Quotes, Code Blocks, Spoilers & Editor */
        html.dark body.ov1-body blockquote,
        html.dark body.ov1-body .obb-quote {
            background-color: #111a2e !important;
            border-color: #29364A !important;
            border-left-color: #00bcff !important;
            color: #E2E8F0 !important;
        }
        html.dark body.ov1-body .obb-quote-head {
            color: #74d4ff !important;
            border-color: #29364A !important;
        }
        html.dark body.ov1-body .obb-quote-body,
        html.dark body.ov1-body .obb-quote-body * {
            color: #E2E8F0 !important;
        }
        html.dark body.ov1-body .obb-code,
        html.dark body.ov1-body .obb-code-head {
            background-color: #111a2e !important;
            border-color: #29364A !important;
            color: #A7B4CA !important;
        }
        html.dark body.ov1-body .obb-code-body,
        html.dark body.ov1-body pre,
        html.dark body.ov1-body code {
            background-color: #0b1120 !important;
            border-color: #29364A !important;
            color: #E2E8F0 !important;
        }
        html.dark body.ov1-body details.obb-spoiler {
            background-color: #111a2e !important;
            border-color: #29364A !important;
            color: #F1F5F9 !important;
        }
        html.dark body.ov1-body input:not([type="checkbox"]):not([type="radio"]),
        html.dark body.ov1-body textarea,
        html.dark body.ov1-body select {
            background-color: #0f172a !important;
            border-color: #37465E !important;
            color: #F1F5F9 !important;
        }
        html.dark body.ov1-body input::placeholder,
        html.dark body.ov1-body textarea::placeholder {
            color: #8B9BB4 !important;
        }
        html.dark body.ov1-body .ov1-btn-secondary,
        html.dark body.ov1-body .obb-btn:not([type="submit"]) {
            background-color: #1D293D !important;
            border-color: #37465E !important;
            color: var(--color-sky-400, #00bcff) !important;
        }
        html.dark body.ov1-body .ov1-btn-secondary:hover,
        html.dark body.ov1-body .obb-btn:not([type="submit"]):hover {
            background-color: var(--color-sky-950, #052f4a) !important;
            border-color: var(--color-sky-800, #00598a) !important;
            color: var(--color-sky-300, #74d4ff) !important;
        }
        html.dark body.ov1-body .ov1-btn-primary,
        html.dark body.ov1-body button[type="submit"].obb-btn {
            background-color: var(--obb-primary) !important;
            border-color: var(--obb-primary) !important;
            color: var(--obb-primary-ink) !important;
            font-weight: 600;
        }
        html.dark body.ov1-body .ov1-btn-primary:hover,
        html.dark body.ov1-body button[type="submit"].obb-btn:hover {
            background-color: var(--obb-primary-hover) !important;
            border-color: var(--obb-primary-hover) !important;
            color: var(--obb-primary-ink) !important;
        }
        html.dark body.ov1-body .ov1-btn-primary:active,
        html.dark body.ov1-body button[type="submit"].obb-btn:active {
            background-color: var(--obb-primary) !important;
            border-color: var(--color-sky-700, #0069a8) !important;
            color: var(--obb-primary-ink) !important;
            box-shadow: inset 0 0 0 1.5px var(--color-sky-700, #0069a8) !important;
        }
        html.dark body.ov1-body .ov1-nav-link {
            color: #A7B4CA !important;
        }
        html.dark body.ov1-body .ov1-nav-link:hover {
            color: #F1F5F9 !important;
        }
        html.dark body.ov1-body .ov1-nav-link.is-active {
            color: var(--color-sky-400, #00bcff) !important;
            font-weight: 600;
        }
        html.dark body.ov1-body .ov1-nav-link.is-active::after {
            background: var(--obb-active-indicator) !important;
        }
        html.dark body.ov1-body .ov1-expand-badge {
            background-color: var(--color-sky-950, #052f4a) !important;
            color: var(--color-sky-400, #00bcff) !important;
        }
        html.dark body.ov1-body .ov1-bento-card:hover .ov1-expand-badge {
            background-color: var(--color-sky-400, #00bcff) !important;
            color: #061B31 !important;
        }
        html.dark body.ov1-body .ov1-hatched-corner {
            opacity: 0.35;
        }
        html.dark body.ov1-body .ov1-lattice {
            opacity: 0.14;
        }

        body.ov1-body a {
            text-decoration: none;
            transition: color var(--ov1-dur-link) var(--ov1-ease), background-color var(--ov1-dur-control) var(--ov1-ease), border-color var(--ov1-dur-control) var(--ov1-ease);
        }

        body.ov1-body a:hover {
            text-decoration: none;
        }

        /* Proportional UI font with tabular-nums for UI labels/counters; true Monospace reserved for code & keyboard shortcuts */
        .ov1-mono {
            font-family: inherit;
            font-variant-numeric: tabular-nums;
            text-transform: none !important;
            letter-spacing: normal !important;
        }

        .ov1-kbd-shortcut,
        .ov1-code-mono {
            font-family: 'Source Code Pro', 'SFMono-Regular', Consolas, monospace !important;
            font-variant-numeric: tabular-nums;
        }

        .ov1-num {
            font-variant-numeric: tabular-nums;
        }

        /* Signature 1266px AstraBB V1 Container Shell & Modular Floating Boxes */
        .ov1-shell {
            width: 100%;
            max-width: var(--obb-shell-max-width);
            margin-inline: auto;
            position: relative;
        }
        .ov1-rails {
            width: 100%;
            max-width: var(--obb-shell-max-width);
            margin-inline: auto;
            border-inline: 1px solid var(--ov1-border-solid);
            position: relative;
        }

        /* Faint inner vertical 4-column dashed guide overlay (desktop only) */
        .ov1-rail-guides {
            background-image: linear-gradient(
                to right,
                transparent calc(25% - 0.5px),
                rgba(229, 237, 245, 0.55) 25%,
                transparent calc(25% + 0.5px),
                transparent calc(50% - 0.5px),
                rgba(229, 237, 245, 0.55) 50%,
                transparent calc(50% + 0.5px),
                transparent calc(75% - 0.5px),
                rgba(229, 237, 245, 0.55) 75%,
                transparent calc(75% + 0.5px)
            );
        }

        /* AstraBB V1 Primary (Sky 400 + Navy #061B31) & Secondary Buttons */
        .ov1-btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 38px;
            padding: 0 18px;
            background: var(--obb-primary);
            color: var(--obb-primary-ink) !important;
            border: 1px solid var(--obb-primary);
            border-radius: 5px;
            font-size: 13.5px;
            font-weight: 600;
            letter-spacing: -0.005em;
            cursor: pointer;
            white-space: nowrap;
        }

        .ov1-btn-primary:hover {
            background: var(--obb-primary-hover);
            border-color: var(--obb-primary-hover);
            color: var(--obb-primary-ink) !important;
        }

        .ov1-btn-primary:active {
            background: var(--obb-primary);
            border-color: var(--color-sky-700, #0069a8);
            color: var(--obb-primary-ink) !important;
            box-shadow: inset 0 0 0 1.5px var(--color-sky-700, #0069a8);
        }

        .ov1-btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 38px;
            padding: 0 16px;
            background: #ffffff;
            color: var(--obb-accent-text) !important;
            border: 1px solid var(--ov1-border-strong);
            border-radius: 5px;
            font-size: 13.5px;
            font-weight: 500;
            letter-spacing: -0.005em;
            cursor: pointer;
            white-space: nowrap;
        }

        .ov1-btn-secondary:hover {
            background: var(--obb-selected);
            border-color: var(--ov1-border-strong);
            color: var(--obb-accent-text-hover) !important;
        }

        .ov1-chevron {
            display: inline-block;
            transition: transform 0.16s ease;
        }

        .ov1-btn-primary:hover .ov1-chevron,
        .ov1-btn-secondary:hover .ov1-chevron,
        .ov1-link-chevron:hover .ov1-chevron {
            transform: translateX(3px);
        }

        /* Top Navigation Links */
        .ov1-nav-link {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            height: 44px;
            padding: 0 11px;
            color: var(--ov1-text-soft);
            font-size: 14px;
            font-weight: 500;
            letter-spacing: -0.005em;
            white-space: nowrap;
        }

        .ov1-nav-link:hover {
            color: var(--ov1-ink);
        }

        .ov1-nav-link.is-active {
            color: var(--obb-accent-text);
            font-weight: 600;
        }

        .ov1-nav-link.is-active::after {
            content: '';
            position: absolute;
            left: 10px;
            right: 10px;
            bottom: 0;
            height: 2px;
            background: var(--obb-active-indicator);
            border-radius: 2px 2px 0 0;
        }

        /* AstraBB V1 Bento Card + Unbroken 360° Gradient Border Halo + Expand Corner Icon */
        .ov1-bento-card {
            position: relative;
            background: #ffffff;
            border: 0;
            border-radius: 6px;
            overflow: hidden;
            transition: box-shadow 0.22s ease, transform 0.22s ease;
        }

        /* Resting 1px architectural border layered ABOVE card body & tinted footer */
        .ov1-bento-card::after {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 25;
            border-radius: 6px;
            border: 1px solid var(--ov1-border-solid);
            pointer-events: none;
            transition: opacity 0.22s ease;
        }

        /* Hover 1px unbroken AstraBB V1 gradient perimeter layered ABOVE all card sections */
        .ov1-bento-card::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 30;
            border-radius: 6px;
            padding: 1px;
            background: linear-gradient(135deg, #00a6f4 0%, #38bdf8 35%, #00bcff 75%, #ff8a5b 100%);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.22s ease;
        }

        .ov1-bento-card:hover {
            box-shadow: var(--ov1-shadow-md);
            transform: translateY(-1px);
        }

        .ov1-bento-card:hover::after {
            opacity: 0;
        }

        .ov1-bento-card:hover::before {
            opacity: 1;
        }

        /* Top-right signature lavender expand button (.modular-solutions-bento-card__dialog-entry) */
        .ov1-expand-badge {
            width: 34px;
            height: 34px;
            border-radius: 4px;
            background: var(--ov1-brand-soft);
            color: var(--ov1-brand);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: background-color 0.18s ease, color 0.18s ease;
        }

        .ov1-bento-card:hover .ov1-expand-badge {
            background: var(--obb-primary);
            color: var(--obb-primary-ink);
        }

        /* Subtle Diagonal Hatched Rays */
        .ov1-hatched-corner {
            background-image: repeating-linear-gradient(
                -42deg,
                rgba(0, 188, 255, 0.11) 0px,
                rgba(0, 188, 255, 0.11) 1px,
                transparent 1px,
                transparent 6px
            );
        }

        .ov1-hatched-pink {
            background-image: repeating-linear-gradient(
                -42deg,
                rgba(56, 189, 248, 0.13) 0px,
                rgba(56, 189, 248, 0.13) 1px,
                transparent 1px,
                transparent 6px
            );
        }

        /* Subtle 28px Graph-Grid Lattice */
        .ov1-lattice {
            background-image:
                linear-gradient(to right, rgba(229, 237, 245, 0.65) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(229, 237, 245, 0.65) 1px, transparent 1px);
            background-size: 28px 28px;
        }

        /* AstraBB V1 Dark Logo-Navy Section (#0b1528) */
        .ov1-dark-section {
            background-color: #0b1528;
            background-image: none;
            color: var(--ov1-dark-text);
        }

        /* In Dark Mode, keep Statistiken deeper/darker than the main container */
        html.dark body.ov1-body .ov1-dark-section {
            background-color: #070d19 !important;
            background-image: none !important;
            color: #F1F5F9 !important;
        }
        html.dark body.ov1-body .ov1-dark-section .border-white\/\[0\.08\],
        html.dark body.ov1-body .ov1-dark-section .border-white\/\[0\.07\],
        html.dark body.ov1-body .ov1-dark-section .divide-white\/\[0\.07\] > * {
            border-color: #1f2b3f !important;
        }

        .ov1-stats-dark .obb-role-text {
            color: var(--role-dark, #F1F5F9) !important;
        }
        .ov1-stats-dark .obb-role-badge {
            background-color: color-mix(in srgb, var(--role-dark, #74d4ff) 18%, transparent) !important;
            color: var(--role-dark, #74d4ff) !important;
            border: 1px solid color-mix(in srgb, var(--role-dark, #74d4ff) 42%, transparent) !important;
        }
        .ov1-poll-track {
            container-type: inline-size;
        }

        .ov1-gradient-bar {
            background: linear-gradient(90deg, var(--color-sky-600, #0084d1) 0%, var(--color-sky-400, #00bcff) 55%, var(--color-sky-300, #74d4ff) 100%);
            background-size: 100cqi 100%;
            background-position: left center;
        }

        /* Transform all standard/fallback AstraBB views (portal, search, members, team, ucp, pm, faq, rules, calendar, stats) into crisp, flat AstraBB V1 UI (zero resting drop-shadows!) */
        body.ov1-body .obb-table {
            background: #ffffff;
            border: 1px solid var(--ov1-border-solid);
            border-radius: 6px;
            box-shadow: none !important;
            border-collapse: separate;
            border-spacing: 0;
            overflow: hidden;
        }

        body.ov1-body .obb-table th,
        body.ov1-body .obb-table td {
            border-color: #edf2f7;
            border-left-width: 0;
            border-right-width: 0;
        }

        body.ov1-body .obb-tabletitle {
            background: #f8fafd !important;
            color: var(--ov1-ink) !important;
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        /* Keep poll progress bars vibrant AstraBB V1 gradient pinned to full track width (100cqi) so 20% only reveals the first 20% of the gradient! */
        body.ov1-body div.obb-tabletitle {
            background: linear-gradient(90deg, var(--color-sky-600, #0084d1) 0%, var(--color-sky-400, #00bcff) 55%, var(--color-sky-300, #74d4ff) 100%) !important;
            background-size: 100cqi 100% !important;
            background-position: left center !important;
            border-radius: 999px;
        }

        body.ov1-body .obb-tabletitle th,
        body.ov1-body .obb-tabletitle td {
            padding: 10px 16px;
            border-bottom: 1px solid var(--ov1-border-solid);
        }

        body.ov1-body .obb-tabletitle a:not(.obb-btn):not(.obb-btn-danger) {
            color: var(--ov1-brand) !important;
        }

        body.ov1-body .obb-tablecat {
            background: var(--ov1-brand-soft) !important;
            color: var(--ov1-brand) !important;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            text-transform: none;
            letter-spacing: normal;
        }

        body.ov1-body .obb-tablecat th,
        body.ov1-body .obb-tablecat td {
            padding: 8px 16px;
            border-bottom: 1px solid var(--ov1-brand-border);
        }

        body.ov1-body .obb-tablea {
            background: #ffffff;
        }

        body.ov1-body .obb-tableb {
            background: #fcfdff;
        }

        body.ov1-body .obb-tablea td,
        body.ov1-body .obb-tableb td {
            padding: 11px 16px;
        }

        body.ov1-body tbody tr.obb-tablea:hover,
        body.ov1-body tbody tr.obb-tableb:hover {
            background: #f8fafd;
        }

        body.ov1-body .obb-surface,
        body.ov1-body div.obb-tablea,
        body.ov1-body div.obb-tableb {
            background: #ffffff;
            border: 1px solid var(--ov1-border-solid);
            border-radius: 6px;
            box-shadow: none !important;
        }

        /* Poll bar track containers inside Portal / Threads */
        body.ov1-body div.obb-surface.h-2,
        body.ov1-body div.obb-surface.h-2\.5,
        body.ov1-body div.obb-surface.h-3,
        body.ov1-body div.obb-surface.h-3\.5 {
            container-type: inline-size;
            background: #edf2f7;
            border: 0;
            border-radius: 999px;
            overflow: hidden;
        }

        body.ov1-body .obb-btn,
        body.ov1-body .obb-btn-danger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 38px;
            padding: 0 16px;
            border-radius: 5px;
            box-shadow: none !important;
            box-sizing: border-box;
            font-size: 13.5px;
            font-weight: 500;
            line-height: 1;
            letter-spacing: -0.005em;
            white-space: nowrap;
            vertical-align: middle;
            cursor: pointer;
        }

        body.ov1-body .obb-btn {
            background: #ffffff !important;
            color: var(--ov1-ink) !important;
            border: 1px solid var(--ov1-border-strong);
        }

        body.ov1-body .obb-btn:hover {
            background: var(--ov1-brand-soft) !important;
            border-color: var(--ov1-brand) !important;
            color: var(--ov1-brand) !important;
        }

        body.ov1-body button[type="submit"].obb-btn {
            background: var(--obb-primary) !important;
            color: var(--obb-primary-ink) !important;
            border-color: var(--obb-primary) !important;
            font-weight: 600;
        }

        body.ov1-body button[type="submit"].obb-btn:hover {
            background: var(--obb-primary-hover) !important;
            border-color: var(--obb-primary-hover) !important;
            color: var(--obb-primary-ink) !important;
        }

        body.ov1-body button[type="submit"].obb-btn:active {
            background: var(--obb-primary) !important;
            border-color: var(--color-sky-700, #0069a8) !important;
            color: var(--obb-primary-ink) !important;
            box-shadow: inset 0 0 0 1.5px var(--color-sky-700, #0069a8) !important;
        }

        body.ov1-body .obb-btn-danger {
            background: #fee8eb !important;
            color: #d8351e !important;
            border: 1px solid #f9c2cb;
        }

        body.ov1-body .obb-btn-danger:hover {
            background: #d8351e !important;
            border-color: #d8351e !important;
            color: #ffffff !important;
        }

        /* Compact 32px uniform height for buttons inside table rows */
        body.ov1-body table td .obb-btn,
        body.ov1-body table td .obb-btn-danger {
            height: 32px;
            padding: 0 12px;
            font-size: 12.5px;
        }

        body.ov1-body .obb-input {
            border: 1px solid var(--ov1-border-strong);
            border-radius: 4px;
            padding: 7px 11px;
            font-size: 13px;
            font-family: inherit;
            background: #ffffff;
            color: var(--ov1-ink);
            box-shadow: none;
        }

        body.ov1-body .obb-input:focus {
            outline: none;
            border-color: var(--ov1-brand-focus);
            box-shadow: 0 0 0 3px rgba(99, 91, 255, 0.14);
        }

        body.ov1-body .obb-quote {
            border: 1px solid var(--ov1-border-solid);
            border-left: 3px solid var(--ov1-brand);
            border-radius: 6px;
            background: var(--ov1-surface-subdued);
            margin: 10px 0;
            overflow: hidden;
        }

        body.ov1-body .obb-quote-head {
            background: var(--ov1-brand-soft);
            color: var(--ov1-brand);
            font-family: 'Source Code Pro', Consolas, monospace;
            font-size: 11px;
            font-weight: 600;
            padding: 6px 12px;
            border-bottom: 1px solid var(--ov1-brand-border);
        }

        body.ov1-body .obb-quote-body {
            padding: 10px 12px;
            font-size: 13px;
            color: #273951;
        }

        body.ov1-body .obb-code {
            border: 1px solid var(--ov1-dark-border);
            border-radius: 6px;
            background: var(--ov1-dark-bg);
            color: var(--ov1-dark-text);
            margin: 10px 0;
            overflow: hidden;
        }

        body.ov1-body .obb-code-head {
            background: var(--ov1-dark-surface);
            color: #b8e6fe;
            font-family: 'Source Code Pro', Consolas, monospace;
            border-bottom: 1px solid var(--ov1-dark-border);
            padding: 6px 12px;
            font-size: 11px;
        }

        body.ov1-body .obb-code-body {
            padding: 10px 12px;
            background: var(--ov1-dark-bg);
            color: var(--ov1-dark-text);
            font-family: 'Source Code Pro', Consolas, monospace;
            font-size: 12px;
        }

        body.ov1-body .obb-post-author {
            background: #f8fafd;
            border-right: 1px dashed var(--ov1-border-solid) !important;
        }

        body.ov1-body tr.obb-post-footer td {
            border-bottom: 2px solid var(--ov1-border-strong) !important;
            background: #f8fafd !important;
        }

        @if (!empty($bgImages['page_bg']))
            body.ov1-body { background-image: url('{{ asset($bgImages['page_bg']) }}'); background-size: cover; }
        @endif
        @if ($activeStyle?->custom_css)
            {!! $activeStyle->custom_css !!}
        @endif
    </style>
</head>
<body class="ov1-body min-h-screen flex flex-col">

    {{-- Top Sticky Navigation Box (Standalone Rounded Card) --}}
    <header id="ov1-sticky-header" class="sticky top-0 z-30 pt-2.5 sm:pt-3.5 pb-1 px-2.5 sm:px-4 bg-[#f8fafd]/95 backdrop-blur-md">
        <div class="ov1-shell bg-white border border-[#e5edf5] rounded-[8px]">
            {{-- Row 1: Brand + Global Search + Dark Mode + Crisp Auth/User Controls --}}
            <div class="px-2.5 min-[360px]:px-3.5 sm:px-6 h-[60px] sm:h-[64px] flex items-center justify-between gap-2 sm:gap-4">
                {{-- Brand Mark / CSS-Variable SVG Logo (Default) or Custom Uploaded Logo --}}
                @php
                    $styleLogoUrl = $activeStyle?->resolvedLogoUrl();
                    $isDefaultBrandLogo = empty($styleLogoUrl) || in_array($activeStyle?->logo_path, ['images/astrabb-logo.svg', 'images/astrabb-logo.png'], true);
                @endphp
                <a href="{{ route('forum.index') }}" class="inline-flex items-center gap-2.5 min-w-0 shrink group">
                    @if ($isDefaultBrandLogo)
                        @include('partials.astrabb-logo-svg', ['class' => 'h-[24px] min-[360px]:h-[28px] sm:h-[34px] w-auto'])
                    @else
                        <img src="{{ $styleLogoUrl }}" alt="{{ $boardTitle }}" class="ov1-logo-img h-[28px] sm:h-[36px] w-auto max-w-[140px] sm:max-w-[200px] object-contain block">
                    @endif
                </a>

                {{-- Right: Search + Unified 36×36px Global Actions (8px gap) + Borderless Account Trigger --}}
                <div class="flex items-center gap-2 shrink-0">
                    {{-- Desktop Search Input --}}
                    <form method="GET" action="{{ route('search.index') }}" class="hidden md:flex items-center relative">
                        <svg class="w-3.5 h-3.5 text-[#64748d] absolute left-3 pointer-events-none" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <circle cx="7" cy="7" r="4.8"/>
                            <path d="M10.8 10.8L14 14" stroke-linecap="round"/>
                        </svg>
                        <input
                            id="ov1-global-search"
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Forum durchsuchen…"
                            aria-label="Forum durchsuchen (Strg+K)"
                            class="md:w-48 lg:w-[270px] xl:w-[310px] h-[36px] pl-8 pr-3 lg:pr-16 bg-[#f8fafd] hover:bg-white focus:bg-white border border-[#e5edf5] focus:border-[#00bcff] rounded-[5px] text-[13.5px] text-[#061b31] placeholder-[#7d8ba4] focus:outline-none focus:ring-2 focus:ring-[#00bcff]/15 transition-all"
                        >
                        <button
                            type="button"
                            data-open-command-palette
                            title="Schnellsuche öffnen"
                            class="ov1-kbd-shortcut hidden lg:inline-flex items-center absolute right-2 px-1.5 py-0.5 rounded-[3px] bg-white border border-[#e5edf5] hover:border-[#00a6f4] text-[10.5px] font-medium text-[#64748d] hover:text-[#0069a8] cursor-pointer"
                        >Strg+K</button>
                    </form>

                    {{-- Mobile Search Icon (36×36px, 18px icon) --}}
                    <div class="flex md:hidden items-center">
                        <button
                            type="button"
                            data-open-command-palette
                            aria-label="Schnellsuche öffnen"
                            class="ov1-header-icon-btn ov1-tooltip-trigger"
                        >
                            <svg class="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            <span class="ov1-tooltip-bubble" role="tooltip">Suche</span>
                        </button>
                    </div>

                    {{-- Dark Mode Toggle (36×36px, 18px icon) --}}
                    <button
                        type="button"
                        onclick="window.ov1ToggleDarkMode()"
                        aria-label="Farbmodus umschalten"
                        class="ov1-header-icon-btn ov1-tooltip-trigger"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0 ov1-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                        <svg class="w-[18px] h-[18px] shrink-0 ov1-icon-sun hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
                        <span class="ov1-tooltip-bubble" role="tooltip">Farbmodus</span>
                    </button>

                    @auth
                        {{-- Notifications Bell (36×36px, 18px icon, outside account menu) --}}
                        @include('partials.notification-bell', ['bellStyle' => 'ov1-icon'])

                        {{-- Desktop ACP Shield (36×36px, 18px icon, only rendered for permitted users, hidden on mobile where ACP stays in "Mehr") --}}
                        @if ($currentUser->canAccessAcp())
                            <div class="hidden md:flex items-center">
                                <a
                                    href="{{ route('acp.dashboard') }}"
                                    aria-label="Administration"
                                    class="ov1-header-icon-btn ov1-tooltip-trigger"
                                >
                                    <svg class="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                                    <span class="ov1-tooltip-bubble" role="tooltip">Administration</span>
                                </a>
                            </div>
                        @endif

                        {{-- Unified Account Trigger & Dropdown (Desktop: 24px Avatar + Name + Chevron; Mobile: Avatar only) --}}
                        @include('partials.ov1-account-menu')
                    @else
                        {{-- Desktop Guest Actions: ONLY Anmelden + Registrieren --}}
                        <div class="hidden md:flex items-center gap-2">
                            <a href="{{ route('login') }}" class="ov1-btn-secondary !h-9 !min-h-[36px] !px-3.5 !text-[13.5px]">
                                Anmelden
                            </a>
                            <a href="{{ route('register') }}" class="ov1-btn-primary !h-9 !min-h-[36px] !px-3.5 !text-[13.5px]">
                                Registrieren
                                <svg class="w-3.5 h-3.5 ov1-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                            </a>
                        </div>
                        {{-- Compact Mobile Guest Login Icon (wrapped in md:hidden so it NEVER appears on desktop!) --}}
                        <div class="flex md:hidden items-center">
                            <a href="{{ route('login') }}" class="ov1-btn-primary ov1-tooltip-trigger !w-9 !h-9 !min-h-[36px] !p-0" aria-label="Anmelden">
                                <svg class="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                <span class="ov1-tooltip-bubble" role="tooltip">Anmelden</span>
                            </a>
                        </div>
                    @endauth
                </div>
            </div>

            {{-- Row 2 (Desktop): Full Crisp Hairline Sub-Navigation Bar (Central Navigation Manager) --}}
            <div class="hidden md:flex border-t border-[#e5edf5] px-5 items-center justify-between gap-2 relative" data-cms-overflow-nav>
                <nav class="flex items-center gap-0.5 min-w-0 flex-1" aria-label="Hauptnavigation" data-cms-overflow-list>
                    @foreach (($obbNavigation['main'] ?? []) as $navItem)
                        @if ($navItem['type'] === 'dropdown')
                            <div class="cms-nav-dropdown shrink-0" data-cms-dropdown data-cms-nav-item>
                                <button type="button" class="ov1-nav-link bg-transparent border-0 cursor-pointer {{ $navItem['active'] ? 'is-active' : '' }}" data-cms-dropdown-btn aria-expanded="false">
                                    <span>{{ $navItem['title'] }}</span>
                                    <svg class="w-3.5 h-3.5 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div class="cms-nav-dropdown-panel" data-cms-dropdown-panel>
                                    @foreach ($navItem['children'] as $child)
                                        <a href="{{ $child['url'] }}"
                                           class="cms-nav-dropdown-item {{ $child['active'] ? 'is-active' : '' }}"
                                           @if ($child['active']) aria-current="page" @endif
                                           @if ($child['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif>
                                            <span>{{ $child['title'] }}</span>
                                            @if (($child['target_key'] ?? null) === 'pm.index' && $unreadPmCount > 0)
                                                <span class="ov1-counter-badge px-1.5 py-0.5 rounded-full bg-sky-400 text-[#061B31] ov1-mono text-[10px] font-bold leading-none">{{ $unreadPmCount }}</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="shrink-0 inline-flex items-center" data-cms-nav-item>
                                <a href="{{ $navItem['url'] }}"
                                   class="ov1-nav-link {{ $navItem['active'] ? 'is-active' : '' }}"
                                   @if ($navItem['active']) aria-current="page" @endif
                                   @if ($navItem['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif>
                                    <span>{{ $navItem['title'] }}</span>
                                    @if (($navItem['target_key'] ?? null) === 'pm.index' && $unreadPmCount > 0)
                                        <span class="ov1-counter-badge px-1.5 py-0.5 rounded-full bg-sky-400 text-[#061B31] ov1-mono text-[10px] font-bold leading-none">{{ $unreadPmCount }}</span>
                                    @endif
                                </a>
                            </div>
                        @endif
                    @endforeach

                    {{-- Responsive Overflow "Mehr" Dropdown --}}
                    <div class="cms-nav-dropdown shrink-0 hidden" hidden data-cms-dropdown data-cms-more-wrap>
                        <button type="button" class="ov1-nav-link bg-transparent border-0 cursor-pointer" data-cms-dropdown-btn aria-expanded="false">
                            <span>Mehr</span>
                            <svg class="w-3.5 h-3.5 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div class="cms-nav-dropdown-panel is-right" data-cms-dropdown-panel data-cms-more-menu></div>
                    </div>
                </nav>

                <div class="hidden xl:flex items-center text-[11.5px] text-[#64748d] ov1-mono shrink-0 pl-3 border-l border-dashed border-[#e5edf5]">
                    <span>{{ now()->format('d.m.Y, H:i') }} Uhr</span>
                </div>
            </div>

            {{-- Row 2 (Mobile): Clean Primary Navigation ("Mehr" opens secondary menu) --}}
            @php
                $mobilePrimary = collect($obbNavigation['main'] ?? [])->where('type', '!=', 'dropdown')->take(3)->values();
                $mobilePrimaryIds = $mobilePrimary->pluck('id')->all();
            @endphp
            <nav aria-label="Mobile Navigation" class="flex md:hidden border-t border-[#e5edf5] px-0.5 sm:px-1 items-center justify-around">
                @foreach ($mobilePrimary as $mItem)
                    <a href="{{ $mItem['url'] }}" class="ov1-nav-link !h-[44px] !px-1.5 sm:!px-2.5 !text-[12.5px] sm:!text-[13.5px] {{ $mItem['active'] ? 'is-active' : '' }}" @if ($mItem['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif>
                        {{ $mItem['title'] }}
                    </a>
                @endforeach
                <button
                    type="button"
                    id="ov1-mobile-menu-btn"
                    onclick="window.ov1ToggleMobileMenu()"
                    aria-controls="ov1-mobile-drawer"
                    aria-expanded="false"
                    class="ov1-nav-link !h-[44px] !px-1.5 sm:!px-2.5 !text-[12.5px] sm:!text-[13.5px] bg-transparent border-0 cursor-pointer"
                >
                    <span>Mehr</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                </button>
            </nav>

            {{-- Mobile Grouped "Mehr" Menu (Central Navigation Manager) --}}
            <div id="ov1-mobile-drawer" class="hidden md:hidden border-t border-[#e5edf5] bg-white px-3 py-3 space-y-3" role="navigation" aria-label="Weitere Bereiche">
                {{-- Section 1: Community & Navigation --}}
                <div>
                    <div class="px-2.5 pb-1 ov1-mono text-[10.5px] font-semibold uppercase tracking-[0.06em] text-[#51627A]">Navigation</div>
                    <div class="divide-y divide-[#edf2f7]">
                        @foreach (($obbNavigation['main'] ?? []) as $mNav)
                            @if ($mNav['type'] === 'dropdown')
                                <div class="py-1.5">
                                    <div class="px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-[#64748d]">{{ $mNav['title'] }}</div>
                                    @foreach ($mNav['children'] as $mChild)
                                        <a href="{{ $mChild['url'] }}" @if ($mChild['active']) aria-current="page" @endif @if ($mChild['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif class="min-h-[42px] pl-5 pr-2.5 flex items-center justify-between text-[14px] rounded-[5px] {{ $mChild['active'] ? 'bg-[#f0f9ff] text-[#00a6f4] font-semibold' : 'text-[#061b31] hover:bg-[#f8fafd] font-medium' }}">{{ $mChild['title'] }}</a>
                                    @endforeach
                                </div>
                            @elseif (! in_array($mNav['id'], $mobilePrimaryIds, true))
                                <a href="{{ $mNav['url'] }}" @if ($mNav['active']) aria-current="page" @endif @if ($mNav['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif class="min-h-[44px] px-2.5 flex items-center justify-between text-[14px] rounded-[5px] {{ $mNav['active'] ? 'bg-[#f0f9ff] text-[#00a6f4] font-semibold' : 'text-[#061b31] hover:bg-[#f8fafd] font-medium' }}">{{ $mNav['title'] }}</a>
                            @endif
                        @endforeach
                        <a href="{{ route('search.index') }}" @if (request()->routeIs('search.index')) aria-current="page" @endif class="min-h-[44px] px-2.5 flex items-center justify-between text-[14px] rounded-[5px] {{ request()->routeIs('search.index') ? 'bg-[#f0f9ff] text-[#00a6f4] font-semibold' : 'text-[#061b31] hover:bg-[#f8fafd] font-medium' }}">Forensuche</a>
                        @if ($obbFeatures['online_list'])
                            <a href="{{ route('online') }}" @if (request()->routeIs('online')) aria-current="page" @endif class="min-h-[44px] px-2.5 flex items-center justify-between text-[14px] rounded-[5px] {{ request()->routeIs('online') ? 'bg-[#f0f9ff] text-[#00a6f4] font-semibold' : 'text-[#061b31] hover:bg-[#f8fafd] font-medium' }}">Wer ist online?</a>
                        @endif
                    </div>
                </div>

                @auth
                    {{-- Section 2: Persönlich --}}
                    <div class="pt-2 border-t border-dashed border-[#dce4ef]">
                        <div class="px-2.5 pb-1 ov1-mono text-[10.5px] font-semibold uppercase tracking-[0.06em] text-[#51627A]">Persönlich</div>
                        <div class="divide-y divide-[#edf2f7]">
                            @foreach (($obbNavigation['user'] ?? []) as $uItem)
                                @if ($uItem['type'] !== 'dropdown')
                                    <a href="{{ $uItem['url'] }}" @if ($uItem['active']) aria-current="page" @endif @if ($uItem['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif class="min-h-[44px] px-2.5 flex items-center justify-between text-[14px] rounded-[5px] {{ $uItem['active'] ? 'bg-[#f0f9ff] text-[#00a6f4] font-semibold' : 'text-[#061b31] hover:bg-[#f8fafd] font-medium' }}">
                                        <span>{{ $uItem['title'] }}</span>
                                        @if (($uItem['target_key'] ?? null) === 'pm.index' && $unreadPmCount > 0)
                                            <span class="ov1-counter-badge px-2 py-0.5 rounded-full bg-sky-400 text-[#061B31] ov1-mono text-[11px] font-bold leading-none">{{ $unreadPmCount }}</span>
                                        @endif
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    @if ($currentUser->canAccessAcp())
                        {{-- Section 3: Verwaltung (neutral styling, not pretending to be active) --}}
                        <div class="pt-2 border-t border-dashed border-[#dce4ef]">
                            <div class="px-2.5 pb-1 ov1-mono text-[10.5px] font-semibold uppercase tracking-[0.06em] text-[#51627A]">Verwaltung</div>
                            <a href="{{ route('acp.dashboard') }}" class="min-h-[44px] px-2.5 flex items-center justify-between text-[14px] font-medium text-[#061b31] hover:bg-[#f8fafd] rounded-[5px]">
                                <span>Admin-Bereich (ACP)</span>
                                <span class="text-[#51627A]" aria-hidden="true">›</span>
                            </a>
                        </div>
                    @endif

                    {{-- Abmelden separated at the end --}}
                    <div class="pt-2 border-t border-[#dce4ef]">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full min-h-[44px] px-2.5 flex items-center text-[14px] font-medium text-[#b42331] hover:bg-[#fff5f6] rounded-[5px] bg-transparent border-0 cursor-pointer text-left">
                                Abmelden
                            </button>
                        </form>
                    </div>
                @else
                    <div class="flex items-center gap-2 pt-3 border-t border-dashed border-[#dce4ef]">
                        <a href="{{ route('login') }}" class="ov1-btn-secondary ov1-btn-md flex-1">Anmelden</a>
                        <a href="{{ route('register') }}" class="ov1-btn-primary ov1-btn-md flex-1">Registrieren</a>
                    </div>
                @endauth
            </div>
        </div>
    </header>

    {{-- Main Workspace: Modular Floating Boxes inside 1266px Shell --}}
    <main class="flex-1 flex flex-col px-2.5 sm:px-4 py-3.5 sm:py-4">
        <div class="ov1-shell space-y-4 sm:space-y-5 flex-1 flex flex-col">
            @php
                $hasSystemBanners = (($obbSettings['board_offline'] ?? '0') === '1')
                    || !empty($obbSettings['global_announcement'])
                    || $errors->any();
            @endphp

            @if ($hasSystemBanners)
                <div class="rounded-[8px] border border-[#e5edf5] overflow-hidden divide-y divide-[#e5edf5]">
                    @if (($obbSettings['board_offline'] ?? '0') === '1')
                        <div class="bg-[#fffcf2] px-5 sm:px-6 py-2.5 text-[12.5px] text-[#50617a] flex flex-wrap items-center gap-2.5">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] ov1-mono text-[10px] font-semibold uppercase tracking-[0.04em]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#e8a30b]"></span>
                                Wartungsmodus
                            </span>
                            <span>Nur Administratoren können das Forum derzeit sehen.</span>
                        </div>
                    @endif

                    @if (!empty($obbSettings['global_announcement']))
                        <div class="bg-[#f0f9ff] px-5 sm:px-6 py-3 text-[#061b31] flex flex-col sm:flex-row sm:items-baseline gap-1.5 sm:gap-3">
                            <span class="ov1-mono text-[10px] font-semibold uppercase tracking-[0.06em] text-[#00a6f4] shrink-0">Ankündigung</span>
                            <div class="text-[13px] text-[#273951]">{!! \App\Support\BbCode::render($obbSettings['global_announcement']) !!}</div>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="bg-[#fff5f6] px-5 sm:px-6 py-3 text-[12.5px] text-[#9f1239]">
                            <div class="ov1-mono text-[10px] font-semibold uppercase tracking-[0.06em] mb-1">Bitte prüfen</div>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            @hasSection('ov1_stacked')
                @yield('ov1_stacked')
            @elseif (View::hasSection('ov1_fullbleed'))
                @yield('ov1_fullbleed')
            @else
                <div class="rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden flex-1 px-4 sm:px-6 py-6 space-y-5">
                    @yield('content')
                </div>
            @endif
        </div>
    </main>

    {{-- Standalone Rounded Footer Box --}}
    <footer class="px-2.5 sm:px-4 pb-5 sm:pb-6 pt-1 bg-[#f8fafd]">
        <div class="ov1-shell rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden">
            {{-- Main Structured Footer Columns --}}
            <div class="grid grid-cols-1 md:grid-cols-12 divide-y md:divide-y-0 md:divide-x divide-dashed divide-[#e5edf5] border-b border-dashed border-[#e5edf5]">
                {{-- Brand Column --}}
                <div class="md:col-span-5 px-5 sm:px-7 py-7">
                    <a href="{{ route('forum.index') }}" class="inline-flex items-center gap-2.5 group">
                        @if ($isDefaultBrandLogo)
                            @include('partials.astrabb-logo-svg', ['class' => 'h-[26px] w-auto'])
                        @else
                            <img src="{{ $styleLogoUrl }}" alt="{{ $boardTitle }}" class="h-[26px] w-auto max-w-[160px] object-contain block">
                        @endif
                    </a>
                    <p class="text-[12.5px] text-[#64748d] mt-2.5 leading-relaxed max-w-sm">
                        {{ $boardSubtitle }}
                    </p>
                </div>

                {{-- Community Navigation Column --}}
                <div class="md:col-span-4 px-5 sm:px-7 py-7">
                    <div class="ov1-mono text-[11px] font-semibold uppercase tracking-[0.07em] text-[#7d8ba4] mb-3.5">Community</div>
                    <ul class="grid grid-cols-2 gap-x-4 gap-y-2 text-[13.5px]">
                        <li><a href="{{ route('forum.index') }}" class="text-[#50617a] hover:text-[#00a6f4]">Forenübersicht</a></li>
                        <li><a href="{{ route('search.new') }}" class="text-[#50617a] hover:text-[#00a6f4]">Neue Beiträge</a></li>
                        <li><a href="{{ route('search.index') }}" class="text-[#50617a] hover:text-[#00a6f4]">Forensuche</a></li>
                        @if ($obbFeatures['members_list'])
                            <li><a href="{{ route('members.index') }}" class="text-[#50617a] hover:text-[#00a6f4]">Mitglieder</a></li>
                        @endif
                        @if ($obbFeatures['team_page'])
                            <li><a href="{{ route('team') }}" class="text-[#50617a] hover:text-[#00a6f4]">Team</a></li>
                        @endif
                        @if ($obbFeatures['stats'])
                            <li><a href="{{ route('stats') }}" class="text-[#50617a] hover:text-[#00a6f4]">Statistik</a></li>
                        @endif
                        @if ($obbFeatures['calendar'])
                            <li><a href="{{ route('calendar.index') }}" class="text-[#50617a] hover:text-[#00a6f4]">Kalender</a></li>
                        @endif
                        @if ($obbFeatures['online_list'])
                            <li><a href="{{ route('online') }}" class="text-[#50617a] hover:text-[#00a6f4]">Wer ist online?</a></li>
                        @endif
                    </ul>
                </div>

                {{-- Information & Footer Navigation Column (Central Navigation Manager) --}}
                <div class="md:col-span-3 px-5 sm:px-7 py-7">
                    <div class="ov1-mono text-[11px] font-semibold uppercase tracking-[0.07em] text-[#7d8ba4] mb-3.5">Informationen</div>
                    <ul class="space-y-2 text-[13.5px]">
                        @forelse (($obbNavigation['footer'] ?? []) as $footerItem)
                            @if ($footerItem['type'] === 'dropdown')
                                @foreach ($footerItem['children'] as $fChild)
                                    <li><a href="{{ $fChild['url'] }}" @if ($fChild['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif class="text-[#50617a] hover:text-[#00a6f4]">{{ $fChild['title'] }}</a></li>
                                @endforeach
                            @else
                                <li><a href="{{ $footerItem['url'] }}" @if ($footerItem['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif class="text-[#50617a] hover:text-[#00a6f4]">{{ $footerItem['title'] }}</a></li>
                            @endif
                        @empty
                            <li class="text-[12.5px] text-[#95a4ba]">Keine Seiten verlinkt</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            {{-- Subtle Bottom Copyright & Software Credit Bar --}}
            <div class="px-5 sm:px-7 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[12px] text-[#7d8ba4]">
                <div>
                    &copy; {{ date('Y') }} {{ $boardTitle }}. Alle Rechte vorbehalten.
                </div>
                <div class="text-[#8a99ad]">
                    Powered by <span class="text-[#64748d] font-medium">AstraBB {{ config('astrabb.version') }}</span>
                </div>
            </div>
        </div>
    </footer>
    @if (session('status'))
        <div
            id="obb-status-toast"
            class="fixed bottom-5 right-5 z-50 max-w-sm rounded-[6px] bg-[#061b31] text-white px-4 py-2.5 text-[13px] font-medium flex items-center gap-2.5 border border-white/10 transition-opacity duration-300"
            style="box-shadow: 0 12px 30px rgba(6, 27, 49, 0.22);"
        >
            <svg class="w-4 h-4 text-[#00d68f] shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><path d="M3.2 8.4L6.4 11.4L12.8 4.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span class="leading-snug">{{ session('status') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="ml-1 text-white/55 hover:text-white bg-transparent border-0 p-0 cursor-pointer text-[12px]" aria-label="Schließen">✕</button>
        </div>
        <script>setTimeout(function(){ var t = document.getElementById('obb-status-toast'); if (t) { t.style.opacity = '0'; setTimeout(function(){ t.remove(); }, 320); } }, 3500);</script>
    @endif
    <script>
        (function() {
            // 1. OS-aware shortcut label (Strg+K on Windows/Linux, ⌘K on macOS)
            var isMac = /Mac|iPhone|iPad|iPod/i.test(navigator.platform || navigator.userAgent || '');
            document.querySelectorAll('.ov1-kbd-shortcut').forEach(function(el) {
                el.textContent = isMac ? '⌘K' : 'Strg+K';
            });

            // 2. Dark Mode toggle & icon sync
            function syncDarkIcons() {
                var isDark = document.documentElement.classList.contains('dark');
                document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
                document.querySelectorAll('.ov1-icon-moon').forEach(function(el){ el.classList.toggle('hidden', isDark); });
                document.querySelectorAll('.ov1-icon-sun').forEach(function(el){ el.classList.toggle('hidden', !isDark); });
            }
            window.ov1ToggleDarkMode = function() {
                var isDark = document.documentElement.classList.toggle('dark');
                document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
                try { localStorage.setItem('obb_theme', isDark ? 'dark' : 'light'); } catch (e) {}
                syncDarkIcons();
            };
            syncDarkIcons();

            // 3. Mobile Drawer toggle + dynamic height constraint + Escape key focus return
            function syncMobileDrawerHeight() {
                var drawer = document.getElementById('ov1-mobile-drawer');
                var hdr = document.getElementById('ov1-sticky-header');
                if (!drawer || !hdr) return;
                var drawerH = drawer.classList.contains('hidden') ? 0 : drawer.getBoundingClientRect().height;
                var chromeH = Math.max(56, Math.ceil(hdr.getBoundingClientRect().height - drawerH));
                drawer.style.setProperty('--ov1-mobile-header-h', chromeH + 'px');
            }
            window.ov1ToggleMobileMenu = function(force, restoreFocus) {
                var drawer = document.getElementById('ov1-mobile-drawer');
                var btn = document.getElementById('ov1-mobile-menu-btn');
                if (!drawer) return;
                var wasOpen = !drawer.classList.contains('hidden');
                var open = typeof force === 'boolean' ? force : !wasOpen;
                if (open) {
                    syncMobileDrawerHeight();
                }
                drawer.classList.toggle('hidden', !open);
                if (open) {
                    drawer.scrollTop = 0;
                    syncMobileDrawerHeight();
                }
                if (btn) {
                    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                    if (!open && wasOpen && restoreFocus) {
                        try { btn.focus({ preventScroll: true }); } catch (e) { btn.focus(); }
                    }
                }
            };
            // 3b. Account Menu & Notifications Bell Mutual Exclusion, Outside-Click & Escape Handling
            var accountBtn = document.getElementById('ov1-account-menu-btn');
            var accountPanel = document.getElementById('ov1-account-menu-panel');
            var accountRoot = document.getElementById('ov1-account-menu-root');

            function closeAllBells() {
                document.querySelectorAll('details.obb-bell-dropdown[open]').forEach(function(d) {
                    d.removeAttribute('open');
                });
            }

            window.ov1ToggleAccountMenu = function(force, restoreFocus) {
                if (!accountBtn || !accountPanel) return;
                var wasOpen = !accountPanel.classList.contains('hidden');
                var open = typeof force === 'boolean' ? force : !wasOpen;
                if (open) {
                    closeAllBells();
                }
                accountPanel.classList.toggle('hidden', !open);
                accountBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (!open && wasOpen && restoreFocus) {
                    try { accountBtn.focus({ preventScroll: true }); } catch (e) { accountBtn.focus(); }
                }
            };

            if (accountBtn) {
                accountBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    window.ov1ToggleAccountMenu();
                });
            }

            document.querySelectorAll('details.obb-bell-dropdown').forEach(function(bell) {
                bell.addEventListener('toggle', function() {
                    if (bell.open) {
                        window.ov1ToggleAccountMenu(false, false);
                    }
                });
            });

            document.addEventListener('click', function(e) {
                if (accountPanel && !accountPanel.classList.contains('hidden') && accountRoot && !accountRoot.contains(e.target)) {
                    window.ov1ToggleAccountMenu(false, false);
                }
                document.querySelectorAll('details.obb-bell-dropdown[open]').forEach(function(bell) {
                    if (!bell.contains(e.target)) {
                        bell.removeAttribute('open');
                    }
                });
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    if (accountPanel && !accountPanel.classList.contains('hidden')) {
                        e.preventDefault();
                        window.ov1ToggleAccountMenu(false, true);
                        return;
                    }
                    var openBell = document.querySelector('details.obb-bell-dropdown[open]');
                    if (openBell) {
                        e.preventDefault();
                        var sum = openBell.querySelector('summary');
                        openBell.removeAttribute('open');
                        if (sum) {
                            try { sum.focus({ preventScroll: true }); } catch (err) { sum.focus(); }
                        }
                        return;
                    }
                    var drawer = document.getElementById('ov1-mobile-drawer');
                    if (drawer && !drawer.classList.contains('hidden')) {
                        window.ov1ToggleMobileMenu(false, true);
                    }
                }
            });
            window.addEventListener('resize', syncMobileDrawerHeight);
            window.addEventListener('orientationchange', syncMobileDrawerHeight);

            // 4. Dynamic header height -> --ov1-header-offset for crisp post anchor scrolling
            function syncHeaderOffset() {
                var hdr = document.getElementById('ov1-sticky-header');
                if (hdr) {
                    var h = Math.ceil(hdr.getBoundingClientRect().height) + 18;
                    document.documentElement.style.setProperty('--ov1-header-offset', h + 'px');
                }
            }
            syncHeaderOffset();
            window.addEventListener('resize', syncHeaderOffset);

            // 5. Highlight target #post-XX for 2 seconds when jumping to a post anchor
            function flashTargetPost() {
                var hash = window.location.hash || '';
                if (!/^#post-\d+$/.test(hash)) return;
                var el = document.querySelector(hash);
                if (!el) return;
                el.classList.remove('ov1-post-flash');
                void el.offsetWidth;
                el.classList.add('ov1-post-flash');
            }
            window.addEventListener('DOMContentLoaded', flashTargetPost);
            window.addEventListener('hashchange', flashTargetPost);
            setTimeout(flashTargetPost, 80);

            // 6. Subtle hover & keyboard-focus preview card for topics & users
            var pop = null;
            var popTimer = null;
            function ensurePop() {
                if (pop) return pop;
                pop = document.createElement('div');
                pop.id = 'obb-hover-preview';
                pop.setAttribute('role', 'tooltip');
                pop.className = 'fixed z-50 pointer-events-none hidden max-w-[300px] rounded-[6px] bg-white border border-[#e5edf5] px-3 py-2 text-[12px] leading-snug transition-opacity duration-150';
                pop.style.boxShadow = '0 10px 26px rgba(6, 27, 49, 0.14)';
                document.body.appendChild(pop);
                return pop;
            }
            function hidePop() {
                clearTimeout(popTimer);
                if (pop) { pop.classList.add('hidden'); }
            }
            function showPop(target) {
                if (!target || window.innerWidth < 768) return;
                var title = target.getAttribute('data-preview-title');
                var meta = target.getAttribute('data-preview-meta');
                if (!title && !meta) return;
                var sub = target.getAttribute('data-preview-sub') || '';
                clearTimeout(popTimer);
                popTimer = setTimeout(function() {
                    var box = ensurePop();
                    box.textContent = '';
                    if (title) {
                        var t = document.createElement('div');
                        t.className = 'font-semibold text-[#061b31] line-clamp-2';
                        t.textContent = title;
                        box.appendChild(t);
                    }
                    if (meta) {
                        var m = document.createElement('div');
                        m.className = 'mt-1 text-[#50617a]';
                        m.textContent = meta;
                        box.appendChild(m);
                    }
                    if (sub) {
                        var s = document.createElement('div');
                        s.className = 'mt-0.5 text-[11px] text-[#64748d]';
                        s.textContent = sub;
                        box.appendChild(s);
                    }
                    box.classList.remove('hidden');
                    var rect = target.getBoundingClientRect();
                    var bw = box.offsetWidth || 260;
                    var bh = box.offsetHeight || 64;
                    var left = Math.min(Math.max(12, rect.left), window.innerWidth - bw - 12);
                    var top = rect.bottom + 8;
                    if (top + bh > window.innerHeight - 12) {
                        top = Math.max(12, rect.top - bh - 8);
                    }
                    box.style.left = left + 'px';
                    box.style.top = top + 'px';
                }, 220);
            }
            document.addEventListener('mouseover', function(e) {
                var el = e.target && e.target.closest ? e.target.closest('[data-preview-title]') : null;
                if (el) showPop(el);
            });
            document.addEventListener('mouseout', function(e) {
                var el = e.target && e.target.closest ? e.target.closest('[data-preview-title]') : null;
                if (el) hidePop();
            });
            document.addEventListener('focusin', function(e) {
                var el = e.target && e.target.closest ? e.target.closest('[data-preview-title]') : null;
                if (el) showPop(el);
            });
            document.addEventListener('focusout', function(e) {
                var el = e.target && e.target.closest ? e.target.closest('[data-preview-title]') : null;
                if (el) hidePop();
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') hidePop();
            });
            window.addEventListener('scroll', hidePop, { passive: true });
        })();
    </script>
    @include('partials.command-palette')
    @include('partials.cms-nav-scripts')
</body>
</html>
