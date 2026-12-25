<!DOCTYPE html>
<html lang="de" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', ($obbSettings['board_title'] ?? 'AstraBB Community'))</title>
    <script>
        (function() {
            try {
                var saved = localStorage.getItem('obb_theme_mode');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @php
        $boardTitle = $obbSettings['board_title'] ?? 'AstraBB Community';
        $boardSubtitle = $obbSettings['board_subtitle'] ?? 'Austausch, Hilfe und Diskussionen rund um AstraBB, Technik & Design';
        $currentUser = auth()->user();
        $currentAvatar = $currentUser?->resolvedAvatarUrl();
        $onlineCountBadge = $obbFeatures['online_list']
            ? \App\Models\User::query()->where('last_active_at', '>=', now()->subMinutes(15))->count()
            : null;
    @endphp
    <style>
        /* =====================================================================
           AstraBB Nova · Pure Aero GP Design System (Glacial Mist · Carbon · Volt)
           ===================================================================== */
        :root {
            --nv-canvas: #D8EEEF;
            --nv-dot: rgba(20, 29, 34, 0.16);
            --nv-surface: #F5FCFC;
            --nv-surface-alt: #C7E3E6;
            --nv-surface-hover: #E8F6F7;
            --nv-ink: #141D22;
            --nv-ink-soft: #2B3940;
            --nv-muted: #4E626B;
            --nv-faint: #718791;
            --nv-rule: #A9C9CE;
            --nv-rule-strong: #7EA5AC;
            --nv-edge: #5C7E85;
            --nv-cobalt: #141D22;
            --nv-cobalt-hover: #28363E;
            --nv-cobalt-deep: #141D22;
            --nv-cobalt-soft: #C6E2E5;
            --nv-cobalt-border: #8FB4BA;
            --nv-volt: #F6ED1C;
            --nv-volt-hover: #E5DC10;
            --nv-volt-ink: #141D22;
            --nv-volt-soft: #FBF9CC;
            --nv-volt-border: #D9CF45;
            --nv-teal: #1D6E6B;
            --nv-teal-soft: #D0ECEA;
            --nv-teal-border: #8DC6C2;
            --nv-danger: #C22525;
            --nv-danger-soft: #FBEAEA;
            --nv-danger-border: #EAB6B6;
            --nv-shadow-sm: 0 1px 3px rgba(20, 29, 34, 0.06);
            --nv-shadow-md: 0 18px 40px -12px rgba(20, 29, 34, 0.22);

            /* Mapped AstraBB Semantic Tokens */
            --obb-canvas: var(--nv-canvas);
            --obb-surface: var(--nv-surface);
            --obb-surface-subtle: var(--nv-surface-alt);
            --obb-text: var(--nv-ink);
            --obb-text-muted: var(--nv-muted);
            --obb-divider: var(--nv-rule);
            --obb-control-edge: var(--nv-edge);
            --obb-primary: var(--nv-cobalt);
            --obb-primary-hover: var(--nv-cobalt-hover);
            --obb-accent-text: var(--nv-ink);
            --obb-selected: var(--nv-volt-soft);
            --obb-danger-text: var(--nv-danger);
            --obb-danger-fill: var(--nv-danger);
            --obb-success-text: var(--nv-teal);
            --obb-warning-text: #8F6D00;
            --obb-radius-control: 3px;
            --obb-radius-panel: 4px;
            --obb-radius-dialog: 6px;
            --obb-link-color: var(--nv-ink);
            --obb-link-hover: var(--nv-teal);
            --obb-border-outer: var(--nv-rule);
            --obb-border-inner: var(--nv-rule);
            --ov1-brand: var(--nv-ink);
            --ov1-brand-hover: var(--nv-cobalt-hover);
            --ov1-brand-soft: var(--nv-surface-alt);
            --ov1-brand-border: var(--nv-rule-strong);
            --ov1-ink: var(--nv-ink);
            --ov1-text-soft: var(--nv-muted);
            --ov1-shadow-md: var(--nv-shadow-md);
        }

        html.dark {
            color-scheme: dark;
            --nv-canvas: #11171B;
            --nv-dot: rgba(216, 238, 239, 0.09);
            --nv-surface: #182126;
            --nv-surface-alt: #131B1F;
            --nv-surface-hover: #1E2A31;
            --nv-ink: #E7F4F5;
            --nv-ink-soft: #C2D7DA;
            --nv-muted: #88A2A8;
            --nv-faint: #5D747A;
            --nv-rule: #28363E;
            --nv-rule-strong: #3B4F5A;
            --nv-edge: #506975;
            --nv-cobalt: #F6ED1C;
            --nv-cobalt-hover: #FFF857;
            --nv-cobalt-deep: #0D1317;
            --nv-cobalt-soft: #252A14;
            --nv-cobalt-border: #555C22;
            --nv-volt: #F6ED1C;
            --nv-volt-hover: #FFF857;
            --nv-volt-ink: #11171B;
            --nv-volt-soft: #262A13;
            --nv-volt-border: #5A6021;
            --nv-teal: #5CC8C2;
            --nv-teal-soft: #132A2B;
            --nv-teal-border: #255254;
            --nv-danger: #F87171;
            --nv-danger-soft: #2C1417;
            --nv-danger-border: #5E262E;
            --nv-shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.40);
            --nv-shadow-md: 0 22px 48px -10px rgba(0, 0, 0, 0.70);
        }

        html {
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body.nv-body {
            background-color: var(--nv-canvas);
            background-image: radial-gradient(var(--nv-dot) 1px, transparent 1px);
            background-size: 18px 18px;
            color: var(--nv-ink);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 14px;
            line-height: 1.55;
        }

        .nv-display {
            font-family: 'Chakra Petch', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            letter-spacing: -0.02em;
        }

        .nv-mono,
        .ov1-mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Consolas, monospace;
            font-variant-numeric: tabular-nums;
        }

        .nv-num,
        .ov1-num {
            font-variant-numeric: tabular-nums;
        }

        body.nv-body a {
            color: inherit;
            text-decoration: none;
            transition: color 130ms ease, background-color 130ms ease, border-color 130ms ease;
        }

        /* Role Colors & Prefixes */
        .obb-role-text { color: var(--role-light, var(--nv-ink)); }
        html.dark .obb-role-text { color: var(--role-dark, var(--nv-ink)) !important; }
        .obb-role-badge {
            background-color: color-mix(in srgb, var(--role-light, var(--nv-cobalt)) 12%, transparent);
            color: var(--role-light, var(--nv-cobalt));
            border: 1px solid color-mix(in srgb, var(--role-light, var(--nv-cobalt)) 30%, transparent);
        }
        html.dark .obb-role-badge {
            background-color: color-mix(in srgb, var(--role-dark, var(--nv-cobalt)) 18%, transparent) !important;
            color: var(--role-dark, var(--nv-cobalt)) !important;
            border-color: color-mix(in srgb, var(--role-dark, var(--nv-cobalt)) 38%, transparent) !important;
        }
        .obb-prefix-badge {
            background-color: var(--nv-cobalt-soft);
            color: var(--nv-cobalt);
            border: 1px solid var(--nv-cobalt-border);
        }

        /* Modular Aero GP Spec Panels (Razor-sharp 4px architectural corners) */
        .nv-panel {
            background-color: var(--nv-surface);
            border: 1px solid var(--nv-rule);
            border-radius: 4px;
            box-shadow: var(--nv-shadow-sm);
        }

        .nv-cobalt-bar {
            background-color: var(--nv-cobalt-deep);
            color: #F5FCFC;
            border-bottom: 2px solid var(--nv-volt);
        }
        html.dark .nv-cobalt-bar {
            background-color: #0D1317;
            border-bottom: 2px solid var(--nv-volt);
        }

        .nv-top-rail {
            background-color: var(--nv-cobalt-deep);
            border-right: 6px solid var(--nv-volt);
        }
        html.dark .nv-top-rail {
            background-color: #0D1317;
            border-right: 6px solid var(--nv-volt);
        }

        .nv-unread-tile {
            background-color: #141D22;
            color: #F5FCFC;
        }
        html.dark .nv-unread-tile {
            background-color: var(--nv-volt);
            color: var(--nv-volt-ink);
        }

        .nv-volt-badge {
            background-color: var(--nv-volt);
            color: var(--nv-volt-ink);
        }

        /* Primary Deck Navigation Tabs */
        .nv-nav-tab {
            position: relative;
            display: inline-flex;
            align-items: center;
            height: 46px;
            padding: 0 12px;
            font-size: 13.5px;
            font-weight: 500;
            color: var(--nv-muted);
            white-space: nowrap;
        }
        .nv-nav-tab:hover {
            color: var(--nv-ink);
        }
        .nv-nav-tab.is-active {
            color: var(--nv-ink);
            font-weight: 700;
        }
        .nv-nav-tab.is-active::after {
            content: '';
            position: absolute;
            left: 10px;
            right: 10px;
            bottom: 0;
            height: 3px;
            background-color: var(--nv-ink);
            border-radius: 1px 1px 0 0;
        }
        html.dark .nv-nav-tab.is-active::after {
            background-color: var(--nv-volt);
        }

        /* Clean Tables (overrides retro gradients on any shared view) */
        body.nv-body .obb-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border: 1px solid var(--nv-rule) !important;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: none !important;
        }
        body.nv-body .obb-table th,
        body.nv-body .obb-table td {
            border-color: var(--nv-rule) !important;
            border-left-width: 0 !important;
            border-right-width: 0 !important;
        }
        body.nv-body .obb-tabletitle,
        body.nv-body .obb-tabletitle th,
        body.nv-body .obb-tabletitle td {
            background: var(--nv-surface-alt) !important;
            background-image: none !important;
            color: var(--nv-muted) !important;
            font-family: 'JetBrains Mono', monospace;
            font-size: 10.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            padding: 9px 14px;
            border-bottom: 1px solid var(--nv-rule) !important;
        }
        body.nv-body .obb-tablecat,
        body.nv-body .obb-tablecat th,
        body.nv-body .obb-tablecat td {
            background: var(--nv-cobalt-soft) !important;
            background-image: none !important;
            color: var(--nv-cobalt) !important;
            font-weight: 600;
            padding: 9px 14px;
            border-bottom: 1px solid var(--nv-cobalt-border) !important;
        }
        body.nv-body .obb-tablea td,
        body.nv-body .obb-tableb td {
            padding: 11px 14px;
            border-bottom: 1px solid var(--nv-rule) !important;
            color: var(--nv-ink);
        }
        body.nv-body .obb-table tbody tr:last-child td {
            border-bottom-width: 0 !important;
        }

        /* Unified Buttons (Electric Cobalt Primary + Volt Accent + Crisp Secondary) */
        .ov1-btn-primary,
        .ov1-btn-secondary,
        .ov1-btn-quiet,
        .ov1-btn-danger-quiet,
        .ov1-btn-danger-solid,
        .nv-btn-volt,
        body.nv-body .obb-btn,
        body.nv-body .obb-btn-danger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            border-radius: 6px;
            border: 1px solid transparent;
            font-weight: 600;
            letter-spacing: -0.005em;
            cursor: pointer;
            white-space: nowrap;
            text-decoration: none;
            transition: background-color 130ms ease, border-color 130ms ease, color 130ms ease, transform 120ms ease;
        }
        .ov1-btn-primary {
            background-color: #141D22;
            color: #F5FCFC !important;
            border-color: #141D22;
        }
        .ov1-btn-primary:hover {
            background-color: var(--nv-volt);
            border-color: #141D22;
            color: #141D22 !important;
        }
        html.dark .ov1-btn-primary {
            background-color: var(--nv-volt);
            border-color: var(--nv-volt);
            color: var(--nv-volt-ink) !important;
            font-weight: 700;
        }
        html.dark .ov1-btn-primary:hover {
            background-color: var(--nv-volt-hover);
            border-color: var(--nv-volt-hover);
            color: var(--nv-volt-ink) !important;
        }
        .nv-btn-volt {
            background-color: var(--nv-volt);
            color: var(--nv-volt-ink) !important;
            border-color: var(--nv-volt);
            font-weight: 700;
        }
        .nv-btn-volt:hover {
            background-color: var(--nv-volt-hover);
            border-color: var(--nv-volt-hover);
        }
        .ov1-btn-secondary,
        body.nv-body .obb-btn {
            background: var(--nv-surface) !important;
            background-image: none !important;
            color: var(--nv-ink) !important;
            border-color: var(--nv-rule-strong) !important;
            box-shadow: none !important;
        }
        .ov1-btn-secondary:hover,
        body.nv-body .obb-btn:hover {
            background: var(--nv-volt-soft) !important;
            background-image: none !important;
            border-color: var(--nv-ink) !important;
            color: var(--nv-ink) !important;
        }
        html.dark .ov1-btn-secondary:hover,
        html.dark body.nv-body .obb-btn:hover {
            background: var(--nv-surface-hover) !important;
            border-color: var(--nv-volt) !important;
            color: var(--nv-volt) !important;
        }
        .ov1-btn-quiet {
            background: transparent;
            color: var(--nv-cobalt) !important;
            border-color: transparent;
        }
        .ov1-btn-quiet:hover {
            background: var(--nv-cobalt-soft);
        }
        .ov1-btn-danger-quiet,
        body.nv-body .obb-btn-danger {
            background: transparent;
            color: var(--nv-danger) !important;
            border-color: var(--nv-danger-border);
        }
        .ov1-btn-danger-quiet:hover,
        body.nv-body .obb-btn-danger:hover {
            background: #DC2626;
            border-color: #DC2626;
            color: #FFFFFF !important;
        }
        .ov1-btn-danger-solid {
            background: #DC2626;
            border-color: #DC2626;
            color: #FFFFFF !important;
        }

        .ov1-btn-sm, body.nv-body .obb-btn, body.nv-body .obb-btn-danger { min-height: 32px; padding: 5px 12px; font-size: 13px; line-height: 18px; }
        .ov1-btn-md { min-height: 38px; padding: 8px 16px; font-size: 13.5px; line-height: 20px; }
        .ov1-btn-lg { min-height: 44px; padding: 10px 20px; font-size: 14px; line-height: 20px; }

        .ov1-btn-primary:focus-visible,
        .ov1-btn-secondary:focus-visible,
        .ov1-btn-quiet:focus-visible,
        .nv-btn-volt:focus-visible,
        .ov1-filter-tab:focus-visible,
        .nv-nav-tab:focus-visible,
        body.nv-body input:focus-visible,
        body.nv-body select:focus-visible,
        body.nv-body textarea:focus-visible {
            outline: 2px solid var(--nv-cobalt);
            outline-offset: 2px;
        }

        /* Inputs, Quotes, Code Blocks */
        body.nv-body .obb-input {
            border: 1px solid var(--nv-rule-strong);
            border-radius: 6px;
            min-height: 38px;
            padding: 7px 12px;
            font-size: 14px;
            font-family: inherit;
            background-color: var(--nv-surface);
            color: var(--nv-ink);
        }
        body.nv-body .obb-input:focus {
            border-color: var(--nv-cobalt);
            outline: none;
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--nv-cobalt) 18%, transparent);
        }
        body.nv-body .obb-quote {
            border: 1px solid var(--nv-rule);
            border-left: 3px solid var(--nv-cobalt);
            border-radius: 6px;
            background-color: var(--nv-surface-alt);
            margin: 12px 0;
            overflow: hidden;
        }
        body.nv-body .obb-quote-head {
            background-color: var(--nv-cobalt-soft);
            color: var(--nv-cobalt);
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 600;
            padding: 6px 12px;
            border-bottom: 1px solid var(--nv-cobalt-border);
        }
        body.nv-body .obb-quote-body {
            padding: 10px 14px;
            font-size: 14px;
            color: var(--nv-ink-soft);
        }
        body.nv-body .obb-code {
            border: 1px solid var(--nv-rule-strong);
            border-radius: 4px;
            background-color: #141D22;
            color: #E7F4F5;
            margin: 12px 0;
            overflow: hidden;
        }
        body.nv-body .obb-code-head {
            background-color: #1D282F;
            color: var(--nv-volt);
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            padding: 6px 12px;
            border-bottom: 1px solid #2E3E47;
        }

        /* Shared Subpage Automatic Palette Harmonization */
        body.nv-body .ov1-page-header h1 {
            font-family: 'Chakra Petch', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif !important;
            color: var(--nv-ink) !important;
            letter-spacing: -0.02em;
        }
        body.nv-body .ov1-cat-banner {
            background-color: var(--nv-cobalt-deep) !important;
            background-image: none !important;
            border-bottom: 2px solid var(--nv-volt) !important;
            color: #F5FCFC !important;
        }
        body.nv-body .ov1-hatched-white {
            background-image: repeating-linear-gradient(
                -42deg,
                rgba(246, 237, 28, 0.16) 0px,
                rgba(246, 237, 28, 0.16) 1px,
                transparent 1px,
                transparent 7px
            );
        }
        body.nv-body .ov1-dark-section {
            background-color: var(--nv-cobalt-deep) !important;
            color: #E7F4F5 !important;
        }
        body.nv-body .bg-white,
        body.nv-body .ov1-bento-card,
        body.nv-body .obb-table,
        body.nv-body .obb-tablea,
        body.nv-body .obb-surface {
            background-color: var(--nv-surface) !important;
        }
        body.nv-body .bg-\[\#f8fafd\],
        body.nv-body .bg-\[\#fcfdff\],
        body.nv-body .bg-\[\#fbfcff\],
        body.nv-body .bg-\[\#f1f5f9\],
        body.nv-body .obb-tableb,
        body.nv-body .ov1-cat-header {
            background-color: var(--nv-surface-alt) !important;
        }
        body.nv-body .ov1-thread-row,
        body.nv-body .ov1-thread-row.bg-\[\#fbfcff\] {
            background-color: var(--nv-surface) !important;
        }
        body.nv-body .bg-\[\#f5f5ff\],
        body.nv-body .bg-\[\#f1efff\],
        body.nv-body .bg-\[\#f0f9ff\],
        body.nv-body .ov1-pinned-band {
            background-color: var(--nv-cobalt-soft) !important;
            border-color: var(--nv-cobalt-border) !important;
            color: var(--nv-cobalt) !important;
        }
        body.nv-body .bg-\[\#533afd\],
        body.nv-body .bg-\[\#00a6f4\] {
            background-color: var(--nv-ink) !important;
            color: var(--nv-surface) !important;
        }
        html.dark body.nv-body .bg-\[\#533afd\],
        html.dark body.nv-body .bg-\[\#00a6f4\] {
            background-color: var(--nv-volt) !important;
            color: var(--nv-volt-ink) !important;
        }
        body.nv-body .bg-\[\#f44bcc\],
        body.nv-body .bg-\[\#00bcff\] {
            background-color: var(--nv-volt) !important;
        }
        body.nv-body .bg-\[\#fdf2f8\] {
            background-color: var(--nv-teal-soft) !important;
            border-color: var(--nv-teal-border) !important;
            color: var(--nv-teal) !important;
        }
        html.dark body.nv-body .bg-\[\#fff2d8\] {
            background-color: var(--nv-volt-soft) !important;
            border-color: var(--nv-volt-border) !important;
            color: var(--nv-volt) !important;
        }
        html.dark body.nv-body .bg-\[\#fef2f2\] {
            background-color: var(--nv-danger-soft) !important;
            border-color: var(--nv-danger-border) !important;
            color: var(--nv-danger) !important;
        }
        body.nv-body .text-\[\#533afd\],
        body.nv-body .text-\[\#00a6f4\],
        body.nv-body .text-\[\#00bcff\],
        body.nv-body .text-\[\#0084d1\],
        body.nv-body .hover\:text-\[\#533afd\]:hover,
        body.nv-body .hover\:text-\[\#00a6f4\]:hover,
        body.nv-body .hover\:text-\[\#00bcff\]:hover,
        body.nv-body .hover\:text-\[\#0084d1\]:hover {
            color: var(--nv-teal) !important;
        }
        html.dark body.nv-body .text-\[\#533afd\],
        html.dark body.nv-body .text-\[\#00a6f4\],
        html.dark body.nv-body .text-\[\#00bcff\],
        html.dark body.nv-body .text-\[\#0084d1\],
        html.dark body.nv-body .hover\:text-\[\#533afd\]:hover,
        html.dark body.nv-body .hover\:text-\[\#00a6f4\]:hover,
        html.dark body.nv-body .hover\:text-\[\#00bcff\]:hover,
        html.dark body.nv-body .hover\:text-\[\#0084d1\]:hover {
            color: var(--nv-volt) !important;
        }
        body.nv-body .text-\[\#061b31\],
        body.nv-body .text-\[\#1e293b\],
        body.nv-body .text-\[\#273951\] {
            color: var(--nv-ink) !important;
        }
        body.nv-body .text-\[\#50617a\],
        body.nv-body .text-\[\#51627A\],
        body.nv-body .text-\[\#64748d\],
        body.nv-body .text-\[\#7d8ba4\] {
            color: var(--nv-muted) !important;
        }
        body.nv-body .border-\[\#e5edf5\],
        body.nv-body .border-\[\#dce4ef\],
        body.nv-body .border-\[\#edf2f7\],
        body.nv-body .border-\[\#f1f5f9\],
        body.nv-body .border-\[\#d4dee9\],
        body.nv-body .border-\[\#e2e4ff\],
        body.nv-body .border-\[\#dff2fe\],
        body.nv-body .border-\[\#b8e6fe\] {
            border-color: var(--nv-rule) !important;
        }
        body.nv-body .divide-\[\#edf2f7\] > *,
        body.nv-body .divide-\[\#e5edf5\] > *,
        body.nv-body .divide-\[\#f1f5f9\] > * {
            border-color: var(--nv-rule) !important;
        }
        html.dark body.nv-body .border-white {
            border-color: var(--nv-surface) !important;
        }
        body.nv-body .hover\:bg-\[\#f8fafd\]:hover,
        body.nv-body .ov1-thread-row:hover {
            background-color: var(--nv-surface-hover) !important;
        }
        body.nv-body .ov1-poll-track { container-type: inline-size; }
        body.nv-body .ov1-gradient-bar {
            background: linear-gradient(90deg, #141D22 0%, #2E7D79 65%, var(--nv-volt) 100%);
            background-size: 100cqi 100%;
        }

        /* Command Palette & Notification Bell Harmonization (Light & Dark) */
        body.nv-body #obb-cmd-backdrop {
            background-color: rgba(20, 29, 34, 0.54) !important;
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
        }
        html.dark body.nv-body #obb-cmd-backdrop {
            background-color: rgba(11, 16, 19, 0.78) !important;
        }
        body.nv-body #obb-cmd-dialog {
            background-color: var(--nv-surface) !important;
            border-color: var(--nv-rule-strong) !important;
            color: var(--nv-ink) !important;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
            box-shadow: var(--nv-shadow-md) !important;
        }
        body.nv-body #obb-cmd-input {
            color: var(--nv-ink) !important;
        }
        body.nv-body #obb-cmd-input:focus-visible {
            outline: none !important;
        }
        body.nv-body #obb-cmd-results,
        body.nv-body #obb-cmd-results > * {
            border-color: var(--nv-rule) !important;
        }
        /* Keep bell button readable on the Cobalt top bar */
        body.nv-body .nv-top-rail .obb-bell-dropdown > summary {
            color: rgba(255, 255, 255, 0.88) !important;
        }
        body.nv-body .nv-top-rail .obb-bell-dropdown > summary:hover {
            background-color: rgba(255, 255, 255, 0.14) !important;
            color: #FFFFFF !important;
        }

        /* Container-Query FilterBar in Nova Palette */
        .ov1-filter-shell { container-type: inline-size; container-name: filterbar; }
        .ov1-filter-bar {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            min-height: 52px; padding: 0 18px;
            background: var(--nv-surface); border-bottom: 1px solid var(--nv-rule);
        }
        .ov1-filter-tabs { display: flex; align-items: center; gap: 18px; min-width: 0; }
        .ov1-filter-tab {
            position: relative; display: inline-flex; flex-direction: column; justify-content: center; align-items: center;
            min-height: 52px; padding: 0 2px; border: 0; background: transparent;
            color: var(--nv-muted); font-size: 13px; line-height: 18px; font-weight: 500; white-space: nowrap;
        }
        .ov1-filter-tab::after { content: attr(data-label); display: block; font-weight: 600; height: 0; overflow: hidden; visibility: hidden; pointer-events: none; }
        .ov1-filter-tab:hover { color: var(--nv-cobalt); }
        .ov1-filter-tab[aria-current="page"] { color: var(--nv-cobalt); font-weight: 700; box-shadow: inset 0 -2px 0 var(--nv-cobalt); }
        .ov1-filter-select-wrap { display: none; }
        .ov1-filter-tools { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .ov1-filter-query { position: relative; display: flex; align-items: center; min-width: 0; flex: 1 1 auto; }
        .ov1-filter-query svg { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--nv-muted); pointer-events: none; }
        .ov1-filter-input, .ov1-filter-select {
            min-height: 32px; height: 32px; border-radius: 5px; border: 1px solid var(--nv-rule-strong);
            background: var(--nv-surface-alt); color: var(--nv-ink); font-size: 13px; line-height: 18px; font-weight: 500; min-width: 0;
        }
        .ov1-filter-input { width: 200px; padding: 5px 10px 5px 32px; font-weight: 400; }
        .ov1-filter-input:focus { background: var(--nv-surface); border-color: var(--nv-cobalt); }
        .ov1-filter-sort { width: 160px; padding: 5px 28px 5px 10px; cursor: pointer; }
        .ov1-filter-mobile-select { width: 100%; padding: 5px 28px 5px 10px; cursor: pointer; }
        .ov1-filter-reset {
            display: inline-flex; align-items: center; min-height: 32px; padding: 5px 10px; border-radius: 5px;
            font-size: 13px; font-weight: 600; color: var(--nv-cobalt); white-space: nowrap;
        }
        .ov1-filter-reset:hover { background: var(--nv-cobalt-soft); }

        @container filterbar (max-width: 939px) {
            .ov1-filter-bar { display: grid; grid-template-columns: 1fr; gap: 8px; padding: 0 16px 12px; }
            .ov1-filter-tabs { flex-wrap: wrap; row-gap: 0; }
            .ov1-filter-tab { min-height: 44px; }
            .ov1-filter-tools { width: 100%; gap: 10px; }
            .ov1-filter-input { width: 100%; }
        }
        @container filterbar (max-width: 639px) {
            .ov1-filter-tabs { display: none; }
            .ov1-filter-select-wrap { display: block; min-width: 0; }
            .ov1-filter-bar { display: grid; grid-template-columns: 1fr 1fr; padding: 12px; gap: 8px; }
            .ov1-filter-tools { display: contents; }
            .ov1-filter-sort { width: 100%; }
            .ov1-filter-query { grid-column: 1 / -1; grid-row: 2; }
            .ov1-filter-reset { grid-column: 1 / -1; justify-self: start; }
            .ov1-filter-input, .ov1-filter-select { font-size: 16px; min-height: 44px; height: 44px; }
        }
        @container filterbar (max-width: 379px) {
            .ov1-filter-bar { grid-template-columns: 1fr; }
            .ov1-filter-query { grid-row: 3; }
        }

        /* Post Anchors & Reading Prose */
        [id^="post-"] { scroll-margin-top: 112px; }
        .ov1-post-body { overflow-wrap: anywhere; word-break: break-word; }
        .ov1-post-body pre, .ov1-post-body .obb-code-block { max-width: 100%; overflow-x: auto; }
        .ov1-post-body img, .ov1-post-body iframe, .ov1-post-body video { max-width: 100%; border-radius: 6px; }

        /* Dark Mode Toggle Icons */
        html.dark .nv-icon-moon { display: none; }
        html.dark .nv-icon-sun { display: block; }
        html:not(.dark) .nv-icon-moon { display: block; }
        html:not(.dark) .nv-icon-sun { display: none; }
    </style>
    @if (!empty($activeStyle?->custom_css))
        <style>{!! $activeStyle->custom_css !!}</style>
    @endif
</head>
<body class="nv-body min-h-screen flex flex-col">

    {{-- =====================================================================
         TWO-DECK FLOATING AERO COMMAND SHELL (Cobalt Telemetry Rail + White Nav Deck)
         ===================================================================== --}}
    <header class="w-full max-w-[1260px] mx-auto px-3 sm:px-5 pt-3 sm:pt-4 sticky top-0 z-30">
        <div class="rounded-[5px] border border-[var(--nv-rule-strong)] overflow-visible bg-[var(--nv-surface)]" style="box-shadow: var(--nv-shadow-sm);">

            {{-- UPPER DECK: CARBON AERO GP TELEMETRY BAR --}}
            <div class="nv-top-rail rounded-t-[4px] px-4 sm:px-5 h-[52px] flex items-center justify-between gap-3 text-white">
                {{-- Left Brand + Aero Spec Tag --}}
                <div class="flex items-center gap-3 min-w-0">
                    <a href="{{ route('forum.index') }}" class="flex items-center gap-2.5 min-w-0 group">
                        <span class="w-7 h-7 rounded-[5px] nv-volt-badge flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="square" aria-hidden="true">
                                <path d="M12 3L20 19H4L12 3Z"/>
                            </svg>
                        </span>
                        <span class="nv-display text-[20px] font-bold tracking-[-0.03em] text-white leading-none truncate">
                            AstraBB
                        </span>
                        <span class="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded-[3px] nv-volt-badge nv-mono text-[9.5px] font-bold uppercase tracking-[0.1em] shrink-0">
                            NOVA
                        </span>
                    </a>

                    <span class="hidden md:inline-block h-4 w-px bg-white/20 shrink-0"></span>
                    <span class="hidden md:inline-block text-[12px] text-white/80 truncate max-w-[200px]">{{ $boardTitle }}</span>

                    @if ($onlineCountBadge !== null)
                        <a href="{{ route('online') }}" class="hidden xl:inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[4px] bg-white/10 hover:bg-white/20 border border-white/15 nv-mono text-[10.5px] text-white/95 shrink-0 transition-colors">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#F2EA1D]"></span>
                            <span>{{ $onlineCountBadge }} online</span>
                        </a>
                    @endif
                </div>

                {{-- Right Command Controls --}}
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        data-open-command-palette
                        class="h-[32px] px-2.5 sm:px-3 rounded-[5px] bg-white/12 hover:bg-white/20 border border-white/20 text-white/90 text-[12px] inline-flex items-center gap-2 cursor-pointer transition-colors"
                        title="Schnellsuche öffnen (Strg + K)"
                        aria-label="Schnellsuche öffnen"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <span class="hidden sm:inline">Suche…</span>
                        <kbd class="hidden md:inline ov1-kbd-shortcut nv-mono text-[10px] px-1.5 py-0.5 rounded-[3px] bg-black/20 text-white/90">Strg+K</kbd>
                    </button>

                    <button
                        type="button"
                        onclick="window.ov1ToggleDarkMode()"
                        aria-label="Farbmodus umschalten"
                        title="Hell-/Dunkelmodus umschalten"
                        class="w-[32px] h-[32px] rounded-[5px] bg-white/12 hover:bg-white/20 border border-white/20 text-white inline-flex items-center justify-center cursor-pointer transition-colors"
                    >
                        <svg class="w-3.5 h-3.5 nv-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                        <svg class="w-3.5 h-3.5 nv-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2"/></svg>
                    </button>

                    @auth
                        @include('partials.notification-bell')

                        <div class="hidden sm:flex items-center gap-1.5 pl-1 border-l border-white/20">
                            <a href="{{ route('ucp.index') }}" class="inline-flex items-center gap-2 pl-1 pr-2.5 h-[32px] rounded-[5px] bg-white/12 hover:bg-white/20 border border-white/15 text-[12.5px] font-semibold text-white transition-colors">
                                @if ($currentAvatar)
                                    <img src="{{ $currentAvatar }}" alt="" aria-hidden="true" class="w-5 h-5 rounded-[4px] object-cover">
                                @else
                                    <span aria-hidden="true" class="w-5 h-5 rounded-[4px] nv-volt-badge text-[10px] font-bold flex items-center justify-center">{{ strtoupper(mb_substr($currentUser->name, 0, 1)) }}</span>
                                @endif
                                <span class="max-w-[110px] truncate">{{ $currentUser->name }}</span>
                            </a>

                            @if ($currentUser->canAccessAcp())
                                <a href="{{ route('acp.dashboard') }}" class="h-[32px] px-2.5 rounded-[5px] nv-volt-badge hover:brightness-95 nv-mono text-[10.5px] font-bold inline-flex items-center transition-all" title="Admin Control Panel">ACP</a>
                            @endif

                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" class="w-[32px] h-[32px] rounded-[5px] bg-white/10 hover:bg-[#DC2626] border border-white/15 text-white inline-flex items-center justify-center cursor-pointer transition-colors" title="Abmelden" aria-label="Abmelden">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="hidden sm:flex items-center gap-1.5 pl-1 border-l border-white/20">
                            <a href="{{ route('login') }}" class="h-[32px] px-3 rounded-[5px] bg-white/12 hover:bg-white/22 border border-white/20 text-[12.5px] font-semibold text-white inline-flex items-center transition-colors">Anmelden</a>
                            <a href="{{ route('register') }}" class="h-[32px] px-3 rounded-[5px] nv-btn-volt text-[12.5px] inline-flex items-center">Registrieren</a>
                        </div>
                    @endauth

                    {{-- Mobile Menu Toggle --}}
                    <button
                        type="button"
                        onclick="const d = document.getElementById('nv-mobile-drawer'); if (d) { const hidden = d.classList.toggle('hidden'); this.setAttribute('aria-expanded', hidden ? 'false' : 'true'); }"
                        aria-controls="nv-mobile-drawer"
                        aria-expanded="false"
                        aria-label="Menü öffnen"
                        class="lg:hidden h-[32px] px-2.5 rounded-[5px] nv-volt-badge text-[12px] font-bold inline-flex items-center gap-1 cursor-pointer"
                    >
                        <span>Menü</span>
                    </button>
                </div>
            </div>

            {{-- LOWER DECK: CRISP WHITE HORIZONTAL NAVIGATION (Desktop >= lg) --}}
            <div class="hidden lg:flex items-center justify-between gap-4 px-4 sm:px-5 border-t border-[var(--nv-rule)] rounded-b-[9px] bg-[var(--nv-surface)]">
                <nav class="flex items-center gap-1 overflow-x-auto" aria-label="Hauptnavigation">
                    <a href="{{ route('forum.index') }}" class="nv-nav-tab {{ request()->routeIs('forum.index', 'forum.board', 'forum.thread*') ? 'is-active' : '' }}" @if (request()->routeIs('forum.index', 'forum.board', 'forum.thread*')) aria-current="page" @endif>Forenübersicht</a>
                    @if ($obbFeatures['portal'])
                        <a href="{{ route('portal') }}" class="nv-nav-tab {{ request()->routeIs('portal') ? 'is-active' : '' }}" @if (request()->routeIs('portal')) aria-current="page" @endif>Portal</a>
                    @endif
                    <a href="{{ route('search.new') }}" class="nv-nav-tab {{ request()->routeIs('search.new') ? 'is-active' : '' }}" @if (request()->routeIs('search.new')) aria-current="page" @endif>Neue Beiträge</a>
                    <a href="{{ route('search.index') }}" class="nv-nav-tab {{ request()->routeIs('search.index') ? 'is-active' : '' }}" @if (request()->routeIs('search.index')) aria-current="page" @endif>Forensuche</a>
                    @if ($obbFeatures['calendar'])
                        <a href="{{ route('calendar.index') }}" class="nv-nav-tab {{ request()->routeIs('calendar.*') ? 'is-active' : '' }}" @if (request()->routeIs('calendar.*')) aria-current="page" @endif>Kalender</a>
                    @endif
                    @if ($obbFeatures['members_list'])
                        <a href="{{ route('members.index') }}" class="nv-nav-tab {{ request()->routeIs('members.index', 'members.show') ? 'is-active' : '' }}" @if (request()->routeIs('members.index', 'members.show')) aria-current="page" @endif>Mitglieder</a>
                    @endif
                    @if ($obbFeatures['team_page'])
                        <a href="{{ route('team') }}" class="nv-nav-tab {{ request()->routeIs('team') ? 'is-active' : '' }}" @if (request()->routeIs('team')) aria-current="page" @endif>Team</a>
                    @endif
                    @if ($obbFeatures['stats'])
                        <a href="{{ route('stats') }}" class="nv-nav-tab {{ request()->routeIs('stats') ? 'is-active' : '' }}" @if (request()->routeIs('stats')) aria-current="page" @endif>Statistik</a>
                    @endif
                    @foreach ($obbNavPages as $navPage)
                        @php
                            $isPageActive = ($navPage->slug === 'faq' && request()->routeIs('faq'))
                                || ($navPage->slug === 'rules' && request()->routeIs('rules'))
                                || (request()->routeIs('pages.show') && request()->route('page')?->id === $navPage->id);
                        @endphp
                        <a href="{{ $navPage->publicUrl() }}" class="nv-nav-tab {{ $isPageActive ? 'is-active' : '' }}" @if ($isPageActive) aria-current="page" @endif>
                            {{ $navPage->title === 'F.A.Q.' ? 'FAQ' : $navPage->title }}
                        </a>
                    @endforeach
                </nav>

                @auth
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($obbFeatures['pm'])
                            <a href="{{ route('pm.index') }}" class="h-[30px] px-2.5 rounded-[5px] border border-[var(--nv-rule)] bg-[var(--nv-surface-alt)] hover:border-[var(--nv-cobalt)] text-[12px] font-semibold text-[var(--nv-ink)] hover:text-[var(--nv-cobalt)] inline-flex items-center gap-1.5 transition-colors">
                                <span>PN-Box</span>
                                @if ($unreadPmCount > 0)
                                    <span class="px-1.5 py-0.5 rounded-[3px] nv-volt-badge nv-mono text-[10px] font-bold leading-none">{{ $unreadPmCount }}</span>
                                @endif
                            </a>
                        @endif
                        <a href="{{ route('bookmarks.index') }}" class="h-[30px] px-2.5 rounded-[5px] border border-[var(--nv-rule)] bg-[var(--nv-surface-alt)] hover:border-[var(--nv-cobalt)] text-[12px] font-medium text-[var(--nv-muted)] hover:text-[var(--nv-cobalt)] inline-flex items-center transition-colors">Lesezeichen</a>
                    </div>
                @endauth
            </div>

            {{-- MOBILE NAVIGATION DRAWER (< lg) --}}
            <div id="nv-mobile-drawer" class="hidden lg:hidden border-t border-[var(--nv-rule)] rounded-b-[9px] bg-[var(--nv-surface)] px-4 py-3 space-y-3 max-h-[75vh] overflow-y-auto">
                <div class="divide-y divide-[var(--nv-rule)]">
                    <a href="{{ route('forum.index') }}" class="min-h-[44px] flex items-center text-[14px] font-semibold text-[var(--nv-ink)]">Forenübersicht</a>
                    @if ($obbFeatures['portal'])<a href="{{ route('portal') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--nv-ink)]">Portal</a>@endif
                    <a href="{{ route('search.new') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--nv-ink)]">Neue Beiträge</a>
                    <a href="{{ route('search.index') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--nv-ink)]">Forensuche</a>
                    @if ($obbFeatures['calendar'])<a href="{{ route('calendar.index') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--nv-ink)]">Kalender</a>@endif
                    @if ($obbFeatures['members_list'])<a href="{{ route('members.index') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--nv-ink)]">Mitglieder</a>@endif
                    @if ($obbFeatures['team_page'])<a href="{{ route('team') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--nv-ink)]">Team</a>@endif
                    @if ($obbFeatures['stats'])<a href="{{ route('stats') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--nv-ink)]">Statistik</a>@endif
                    @foreach ($obbNavPages as $navPage)
                        <a href="{{ $navPage->publicUrl() }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--nv-ink)]">{{ $navPage->title === 'F.A.Q.' ? 'FAQ' : $navPage->title }}</a>
                    @endforeach
                </div>

                @auth
                    <div class="pt-2.5 border-t border-dashed border-[var(--nv-rule)] flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('ucp.index') }}" class="ov1-btn-secondary ov1-btn-sm">{{ $currentUser->name }}</a>
                            @if ($obbFeatures['pm'])<a href="{{ route('pm.index') }}" class="ov1-btn-secondary ov1-btn-sm">PN-Box @if ($unreadPmCount > 0)({{ $unreadPmCount }})@endif</a>@endif
                            @if ($currentUser->canAccessAcp())<a href="{{ route('acp.dashboard') }}" class="nv-btn-volt ov1-btn-sm">ACP</a>@endif
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="ov1-btn-danger-quiet ov1-btn-sm">Abmelden</button>
                        </form>
                    </div>
                @else
                    <div class="flex items-center gap-2 pt-2.5 border-t border-dashed border-[var(--nv-rule)]">
                        <a href="{{ route('login') }}" class="ov1-btn-secondary ov1-btn-md flex-1">Anmelden</a>
                        <a href="{{ route('register') }}" class="ov1-btn-primary ov1-btn-md flex-1">Registrieren</a>
                    </div>
                @endauth
            </div>
        </div>
    </header>

    {{-- =====================================================================
         MAIN WORKSPACE
         ===================================================================== --}}
    <main class="flex-1 w-full max-w-[1260px] mx-auto px-3 sm:px-5 py-5 sm:py-6 space-y-5">
        @if (($obbSettings['board_offline'] ?? '0') === '1')
            <div class="nv-panel px-4 py-3 flex flex-wrap items-center gap-3 border-l-4" style="border-left-color: var(--nv-volt);">
                <span class="nv-mono text-[10.5px] font-bold uppercase tracking-[0.08em] px-2 py-0.5 rounded-[3px] nv-volt-badge">Wartungsmodus</span>
                <span class="text-[13px] text-[var(--nv-ink-soft)]">Nur Administratoren können das Forum derzeit sehen.</span>
            </div>
        @endif

        @if (!empty($obbSettings['global_announcement']))
            <div class="nv-panel px-4 py-3 flex flex-col sm:flex-row sm:items-baseline gap-2.5 border-l-4" style="border-left-color: var(--nv-cobalt);">
                <span class="nv-mono text-[10.5px] font-bold uppercase tracking-[0.08em] text-[var(--nv-cobalt)] shrink-0">Hinweis</span>
                <div class="text-[13.5px] text-[var(--nv-ink)]">{!! \App\Support\BbCode::render($obbSettings['global_announcement']) !!}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="nv-panel px-4 py-3 border-l-4 text-[13px]" style="border-left-color: var(--nv-danger); background: var(--nv-danger-soft); color: var(--nv-danger);">
                <div class="nv-mono text-[10.5px] font-bold uppercase tracking-[0.08em] mb-1">Bitte prüfen</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @hasSection('ov1_stacked')
            @yield('ov1_stacked')
        @elseif (View::hasSection('ov1_fullbleed'))
            @yield('ov1_fullbleed')
        @else
            <div class="nv-panel p-5 sm:p-7 space-y-5">
                @yield('content')
            </div>
        @endif
    </main>

    {{-- =====================================================================
         COMPACT CONTAINED BLUEPRINT FOOTER
         ===================================================================== --}}
    <footer class="w-full max-w-[1260px] mx-auto px-3 sm:px-5 pb-5 mt-auto">
        <div class="nv-panel px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[12.5px] text-[var(--nv-muted)]">
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                <span class="nv-display font-bold text-[14.5px] text-[var(--nv-ink)]">AstraBB</span>
                <span class="nv-mono text-[10px] font-bold px-1.5 py-0.5 rounded-[3px] nv-volt-badge">NOVA</span>
                <span class="text-[var(--nv-rule-strong)]">·</span>
                <span>&copy; {{ date('Y') }} {{ $boardTitle }}</span>
                <span class="text-[var(--nv-rule-strong)]">·</span>
                <span class="nv-mono text-[11px]">Powered by AstraBB 1.0.0</span>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                @foreach ($obbFooterPages as $fPage)
                    <a href="{{ $fPage->publicUrl() }}" class="hover:text-[var(--nv-cobalt)] transition-colors">
                        {{ $fPage->title === 'F.A.Q.' ? 'FAQ' : $fPage->title }}
                    </a>
                @endforeach
            </div>
        </div>
    </footer>

    @if (session('status'))
        <div
            id="ov1-status-toast"
            role="status"
            class="fixed bottom-5 right-5 z-50 max-w-sm rounded-[5px] bg-[#141D22] text-[#F5FCFC] px-4 py-3 text-[13px] font-medium flex items-center gap-2.5 border border-[#3B4F5A] transition-opacity duration-300"
            style="box-shadow: var(--nv-shadow-md);"
        >
            <span class="w-2 h-2 rounded-full shrink-0 bg-[#F2EA1D]"></span>
            <span class="leading-snug">{{ session('status') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="ml-1 text-white/60 hover:text-white bg-transparent border-0 p-0 cursor-pointer text-[12px]" aria-label="Schließen">✕</button>
        </div>
        <script>setTimeout(function(){ var t = document.getElementById('ov1-status-toast'); if (t) { t.style.opacity = '0'; setTimeout(function(){ t.remove(); }, 300); } }, 3800);</script>
    @endif

    @include('partials.command-palette', ['cmdScope' => 'forum'])

    <script>
        (function() {
            window.ov1ToggleDarkMode = function() {
                var isDark = document.documentElement.classList.toggle('dark');
                document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
                try { localStorage.setItem('obb_theme_mode', isDark ? 'dark' : 'light'); } catch (e) {}
            };

            window.obbToggleCollapse = function(bodyId, storageKey, btnEl) {
                var body = document.getElementById(bodyId);
                if (!body) return;
                var collapsed = body.classList.toggle('hidden');
                try { localStorage.setItem(storageKey, collapsed ? '1' : '0'); } catch (e) {}
                if (btnEl) {
                    btnEl.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                    var glyph = btnEl.querySelector('[data-toggle-glyph="true"]');
                    if (glyph) glyph.textContent = collapsed ? '▸' : '▾';
                    if (btnEl.dataset && btnEl.dataset.toggleLabel === 'true') {
                        btnEl.textContent = collapsed ? 'Ausklappen ▸' : 'Einklappen ▾';
                    }
                }
            };

            document.addEventListener('DOMContentLoaded', function() {
                var isMac = /Mac|iPhone|iPad|iPod/i.test(navigator.platform || navigator.userAgent || '');
                document.querySelectorAll('.ov1-kbd-shortcut').forEach(function(el) {
                    el.textContent = isMac ? '⌘K' : 'Strg+K';
                });

                try {
                    if (localStorage.getItem('obb_shoutbox_collapsed') === '1') {
                        var sb = document.getElementById('ov1-shoutbox-body');
                        var sbCh = document.getElementById('ov1-shoutbox-chevron');
                        if (sb) sb.classList.add('hidden');
                        if (sbCh) sbCh.textContent = 'Ausklappen ▸';
                    }
                    document.querySelectorAll('[id^="ov1-cat-body-"]').forEach(function(el) {
                        var id = el.id.replace('ov1-cat-body-', '');
                        if (localStorage.getItem('obb_cat_collapsed_' + id) === '1') {
                            el.classList.add('hidden');
                            var btn = document.getElementById('ov1-cat-btn-' + id);
                            if (btn) {
                                btn.setAttribute('aria-expanded', 'false');
                                var g = btn.querySelector('[data-toggle-glyph="true"]');
                                if (g) g.textContent = '▸';
                            }
                        }
                    });
                } catch (e) {}
            });
        })();
    </script>
</body>
</html>
