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
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,500&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @php
        $boardTitle = $obbSettings['board_title'] ?? 'AstraBB Community';
        $boardSubtitle = $obbSettings['board_subtitle'] ?? 'Austausch, Hilfe und Diskussionen rund um AstraBB, Technik & Design';
        $styleLogoUrl = $activeStyle?->resolvedLogoUrl();
        $isDefaultOriginLogo = ! $activeStyle?->logo_path || $activeStyle->logo_path === 'images/astrabb-logo.png';
        $currentUser = auth()->user();
        $currentAvatar = $currentUser?->resolvedAvatarUrl();
    @endphp
    <style>
        /* =====================================================================
           AstraBB Atelier · Warm Swiss Editorial Design System (Light & Dark)
           ===================================================================== */
        :root {
            --at-canvas: #F4F1EA;
            --at-surface: #FCFBF8;
            --at-surface-alt: #EFECE3;
            --at-surface-hover: #F7F4ED;
            --at-ink: #171614;
            --at-ink-soft: #3D3A34;
            --at-muted: #666159;
            --at-faint: #8F897E;
            --at-rule: #E2DDD3;
            --at-rule-strong: #C9C2B5;
            --at-edge: #9A9387;
            --at-accent: #C84B31;
            --at-accent-hover: #A83B24;
            --at-accent-soft: #FBF0EC;
            --at-accent-border: #EAC4B8;
            --at-pine: #1F5C47;
            --at-pine-soft: #EAF4EF;
            --at-pine-border: #BBDAC9;
            --at-ochre: #B6831B;
            --at-ochre-soft: #FBF4E4;
            --at-ochre-border: #E8D5A7;
            --at-danger: #B42331;
            --at-danger-soft: #FDEEEF;
            --at-danger-border: #F4C3C8;
            --at-colophon-bg: #1B1A17;
            --at-colophon-card: rgba(252, 251, 248, 0.05);
            --at-colophon-border: rgba(252, 251, 248, 0.12);
            --at-shadow-sm: 0 1px 2px rgba(23, 22, 20, 0.04);
            --at-shadow-md: 0 14px 36px -10px rgba(23, 22, 20, 0.12);

            /* Mapped AstraBB Semantic Tokens */
            --obb-canvas: var(--at-canvas);
            --obb-surface: var(--at-surface);
            --obb-surface-subtle: var(--at-surface-alt);
            --obb-text: var(--at-ink);
            --obb-text-muted: var(--at-muted);
            --obb-divider: var(--at-rule);
            --obb-control-edge: var(--at-edge);
            --obb-primary: var(--at-accent);
            --obb-primary-hover: var(--at-accent-hover);
            --obb-accent-text: var(--at-accent);
            --obb-selected: var(--at-accent-soft);
            --obb-danger-text: var(--at-danger);
            --obb-danger-fill: var(--at-danger);
            --obb-success-text: var(--at-pine);
            --obb-warning-text: var(--at-ochre);
            --obb-radius-control: 6px;
            --obb-radius-panel: 12px;
            --obb-radius-dialog: 14px;
            --obb-link-color: var(--at-accent);
            --obb-link-hover: var(--at-accent-hover);
            --obb-border-outer: var(--at-rule);
            --obb-border-inner: var(--at-rule);
            --ov1-brand: var(--at-accent);
            --ov1-brand-hover: var(--at-accent-hover);
            --ov1-brand-soft: var(--at-accent-soft);
            --ov1-brand-border: var(--at-accent-border);
            --ov1-ink: var(--at-ink);
            --ov1-text-soft: var(--at-muted);
            --ov1-shadow-md: var(--at-shadow-md);
        }

        html.dark {
            color-scheme: dark;
            --at-canvas: #11100E;
            --at-surface: #1A1916;
            --at-surface-alt: #151412;
            --at-surface-hover: #22201C;
            --at-ink: #F3EFE6;
            --at-ink-soft: #D6D0C4;
            --at-muted: #A69F93;
            --at-faint: #7E786E;
            --at-rule: #2D2A25;
            --at-rule-strong: #413D35;
            --at-edge: #6E685D;
            --at-accent: #E86A4D;
            --at-accent-hover: #F27D62;
            --at-accent-soft: #2B1D19;
            --at-accent-border: #5C3328;
            --at-pine: #5EC29D;
            --at-pine-soft: #152822;
            --at-pine-border: #254B3E;
            --at-ochre: #E6B85C;
            --at-ochre-soft: #2A2315;
            --at-ochre-border: #514120;
            --at-danger: #FF8C97;
            --at-danger-soft: #2F181B;
            --at-danger-border: #5E2830;
            --at-colophon-bg: #0B0A09;
            --at-colophon-card: rgba(243, 239, 230, 0.04);
            --at-colophon-border: rgba(243, 239, 230, 0.10);
            --at-shadow-md: 0 18px 42px -10px rgba(0, 0, 0, 0.55);
        }

        html {
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body.at-body {
            background-color: var(--at-canvas);
            color: var(--at-ink);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 14px;
            line-height: 1.55;
        }

        .at-serif {
            font-family: 'Fraunces', Georgia, 'Times New Roman', serif;
            font-optical-sizing: auto;
        }

        .at-mono,
        .ov1-mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Consolas, monospace;
            font-variant-numeric: tabular-nums;
        }

        .at-num,
        .ov1-num {
            font-variant-numeric: tabular-nums;
        }

        body.at-body a {
            color: inherit;
            text-decoration: none;
            transition: color 130ms ease, background-color 130ms ease, border-color 130ms ease;
        }

        /* Role Colors & Prefixes */
        .obb-role-text { color: var(--role-light, var(--at-ink)); }
        html.dark .obb-role-text { color: var(--role-dark, var(--at-ink)) !important; }
        .obb-role-badge {
            background-color: color-mix(in srgb, var(--role-light, var(--at-accent)) 11%, transparent);
            color: var(--role-light, var(--at-accent));
            border: 1px solid color-mix(in srgb, var(--role-light, var(--at-accent)) 28%, transparent);
        }
        html.dark .obb-role-badge {
            background-color: color-mix(in srgb, var(--role-dark, var(--at-accent)) 18%, transparent) !important;
            color: var(--role-dark, var(--at-accent)) !important;
            border-color: color-mix(in srgb, var(--role-dark, var(--at-accent)) 38%, transparent) !important;
        }
        .obb-prefix-badge {
            background-color: var(--at-accent-soft);
            color: var(--at-accent);
            border: 1px solid var(--at-accent-border);
        }

        /* Editorial Rail Navigation */
        .at-rail-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 500;
            color: var(--at-muted);
            transition: background-color 130ms ease, color 130ms ease;
        }
        .at-rail-link:hover {
            background-color: var(--at-surface-alt);
            color: var(--at-ink);
        }
        .at-rail-link.is-active {
            background-color: var(--at-accent-soft);
            color: var(--at-accent);
            font-weight: 600;
        }
        .at-rail-link.is-active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 8px;
            bottom: 8px;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background-color: var(--at-accent);
        }

        /* Atelier Paper Card */
        .at-card {
            background-color: var(--at-surface);
            border: 1px solid var(--at-rule);
            border-radius: 12px;
            box-shadow: var(--at-shadow-sm);
        }

        /* Clean Editorial Tables (prevents legacy retro gradients on shared views) */
        body.at-body .obb-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border: 1px solid var(--at-rule) !important;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: none !important;
        }
        body.at-body .obb-table th,
        body.at-body .obb-table td {
            border-color: var(--at-rule) !important;
            border-left-width: 0 !important;
            border-right-width: 0 !important;
        }
        body.at-body .obb-tabletitle,
        body.at-body .obb-tabletitle th,
        body.at-body .obb-tabletitle td {
            background: var(--at-surface-alt) !important;
            background-image: none !important;
            color: var(--at-muted) !important;
            font-family: 'JetBrains Mono', monospace;
            font-size: 10.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            padding: 10px 14px;
            border-bottom: 1px solid var(--at-rule) !important;
        }
        body.at-body .obb-tablecat,
        body.at-body .obb-tablecat th,
        body.at-body .obb-tablecat td {
            background: var(--at-accent-soft) !important;
            background-image: none !important;
            color: var(--at-accent) !important;
            font-weight: 600;
            padding: 9px 14px;
            border-bottom: 1px solid var(--at-accent-border) !important;
        }
        body.at-body .obb-tablea td,
        body.at-body .obb-tableb td {
            padding: 11px 14px;
            border-bottom: 1px solid var(--at-rule) !important;
            color: var(--at-ink);
        }
        body.at-body .obb-table tbody tr:last-child td {
            border-bottom-width: 0 !important;
        }

        /* Unified Buttons (Atelier Vermilion + Warm Paper Secondary) */
        .ov1-btn-primary,
        .ov1-btn-secondary,
        .ov1-btn-quiet,
        .ov1-btn-danger-quiet,
        .ov1-btn-danger-solid,
        body.at-body .obb-btn,
        body.at-body .obb-btn-danger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            border-radius: 7px;
            border: 1px solid transparent;
            font-weight: 600;
            letter-spacing: -0.005em;
            cursor: pointer;
            white-space: nowrap;
            text-decoration: none;
            transition: background-color 130ms ease, border-color 130ms ease, color 130ms ease, transform 120ms ease;
        }
        .ov1-btn-primary {
            background-color: var(--at-accent);
            color: #FCFBF8 !important;
            border-color: var(--at-accent);
        }
        .ov1-btn-primary:hover {
            background-color: var(--at-accent-hover);
            border-color: var(--at-accent-hover);
            color: #FCFBF8 !important;
        }
        .ov1-btn-secondary,
        body.at-body .obb-btn {
            background: var(--at-surface) !important;
            background-image: none !important;
            color: var(--at-ink) !important;
            border-color: var(--at-rule-strong) !important;
            box-shadow: none !important;
        }
        .ov1-btn-secondary:hover,
        body.at-body .obb-btn:hover {
            background: var(--at-accent-soft) !important;
            background-image: none !important;
            border-color: var(--at-accent) !important;
            color: var(--at-accent) !important;
        }
        .ov1-btn-quiet {
            background: transparent;
            color: var(--at-accent) !important;
            border-color: transparent;
        }
        .ov1-btn-quiet:hover {
            background: var(--at-accent-soft);
        }
        .ov1-btn-danger-quiet,
        body.at-body .obb-btn-danger {
            background: transparent;
            color: var(--at-danger) !important;
            border-color: var(--at-danger-border);
        }
        .ov1-btn-danger-quiet:hover,
        body.at-body .obb-btn-danger:hover {
            background: #B42331;
            border-color: #B42331;
            color: #ffffff !important;
        }
        .ov1-btn-danger-solid {
            background: #B42331;
            border-color: #B42331;
            color: #ffffff !important;
        }

        .ov1-btn-sm, body.at-body .obb-btn, body.at-body .obb-btn-danger { min-height: 32px; padding: 5px 12px; font-size: 13px; line-height: 18px; }
        .ov1-btn-md { min-height: 38px; padding: 8px 16px; font-size: 13.5px; line-height: 20px; }
        .ov1-btn-lg { min-height: 44px; padding: 10px 20px; font-size: 14px; line-height: 20px; }

        .ov1-btn-primary:focus-visible,
        .ov1-btn-secondary:focus-visible,
        .ov1-btn-quiet:focus-visible,
        .ov1-filter-tab:focus-visible,
        .at-rail-link:focus-visible,
        body.at-body input:focus-visible,
        body.at-body select:focus-visible,
        body.at-body textarea:focus-visible {
            outline: 2px solid var(--at-accent);
            outline-offset: 2px;
        }

        /* Editorial Inputs, Quotes, Code Blocks */
        body.at-body .obb-input {
            border: 1px solid var(--at-rule-strong);
            border-radius: 7px;
            min-height: 38px;
            padding: 7px 12px;
            font-size: 14px;
            font-family: inherit;
            background-color: var(--at-surface);
            color: var(--at-ink);
        }
        body.at-body .obb-input:focus {
            border-color: var(--at-accent);
            outline: none;
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--at-accent) 16%, transparent);
        }
        body.at-body .obb-quote {
            border: 1px solid var(--at-rule);
            border-left: 3px solid var(--at-accent);
            border-radius: 8px;
            background-color: var(--at-surface-alt);
            margin: 12px 0;
            overflow: hidden;
        }
        body.at-body .obb-quote-head {
            background-color: var(--at-accent-soft);
            color: var(--at-accent);
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 600;
            padding: 6px 12px;
            border-bottom: 1px solid var(--at-accent-border);
        }
        body.at-body .obb-quote-body {
            padding: 10px 14px;
            font-size: 14px;
            color: var(--at-ink-soft);
        }
        body.at-body .obb-code {
            border: 1px solid var(--at-rule-strong);
            border-radius: 8px;
            background-color: #1B1A17;
            color: #F3EFE6;
            margin: 12px 0;
            overflow: hidden;
        }
        body.at-body .obb-code-head {
            background-color: #25231F;
            color: #E6B85C;
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            padding: 6px 12px;
            border-bottom: 1px solid #35322C;
        }

        /* Shared Subpage Automatic Palette Harmonization (Portal, Calendar, Members, Team, Stats, UCP, Search, Auth, CMS) */
        body.at-body .ov1-page-header h1 {
            font-family: 'Fraunces', Georgia, serif !important;
            color: var(--at-ink) !important;
            letter-spacing: -0.025em;
        }
        body.at-body .ov1-cat-banner {
            background-color: var(--at-colophon-bg) !important;
            background-image: none !important;
            color: #FCFBF8 !important;
        }
        body.at-body .ov1-hatched-white {
            background-image: repeating-linear-gradient(
                -42deg,
                rgba(252, 251, 248, 0.08) 0px,
                rgba(252, 251, 248, 0.08) 1px,
                transparent 1px,
                transparent 7px
            );
        }
        body.at-body .ov1-dark-section {
            background-color: var(--at-colophon-bg) !important;
            color: #F3EFE6 !important;
        }
        body.at-body .bg-white,
        body.at-body .ov1-bento-card,
        body.at-body .ov1-thread-row,
        body.at-body .obb-table,
        body.at-body .obb-tablea,
        body.at-body .obb-surface {
            background-color: var(--at-surface) !important;
        }
        body.at-body .bg-\[\#f8fafd\],
        body.at-body .bg-\[\#fcfdff\],
        body.at-body .bg-\[\#fbfcff\],
        body.at-body .bg-\[\#f1f5f9\],
        body.at-body .obb-tableb,
        body.at-body .ov1-cat-header {
            background-color: var(--at-surface-alt) !important;
        }
        body.at-body .ov1-thread-row,
        body.at-body .ov1-thread-row.bg-\[\#fbfcff\] {
            background-color: var(--at-surface) !important;
        }
        body.at-body .bg-\[\#f5f5ff\],
        body.at-body .bg-\[\#f1efff\],
        body.at-body .bg-\[\#f0f9ff\],
        body.at-body .ov1-pinned-band {
            background-color: var(--at-accent-soft) !important;
            border-color: var(--at-accent-border) !important;
            color: var(--at-accent) !important;
        }
        body.at-body .bg-\[\#533afd\],
        body.at-body .bg-\[\#00a6f4\],
        body.at-body .bg-\[\#00bcff\] {
            background-color: var(--at-accent) !important;
            color: #FCFBF8 !important;
        }
        body.at-body .text-\[\#533afd\],
        body.at-body .text-\[\#00a6f4\],
        body.at-body .text-\[\#00bcff\],
        body.at-body .text-\[\#0084d1\],
        body.at-body .hover\:text-\[\#533afd\]:hover,
        body.at-body .hover\:text-\[\#00a6f4\]:hover,
        body.at-body .hover\:text-\[\#00bcff\]:hover,
        body.at-body .hover\:text-\[\#0084d1\]:hover {
            color: var(--at-accent) !important;
        }
        body.at-body .text-\[\#061b31\],
        body.at-body .text-\[\#1e293b\],
        body.at-body .text-\[\#273951\] {
            color: var(--at-ink) !important;
        }
        body.at-body .text-\[\#50617a\],
        body.at-body .text-\[\#51627A\],
        body.at-body .text-\[\#64748d\],
        body.at-body .text-\[\#7d8ba4\] {
            color: var(--at-muted) !important;
        }
        body.at-body .border-\[\#e5edf5\],
        body.at-body .border-\[\#dce4ef\],
        body.at-body .border-\[\#edf2f7\],
        body.at-body .border-\[\#f1f5f9\],
        body.at-body .border-\[\#d4dee9\],
        body.at-body .border-\[\#e2e4ff\],
        body.at-body .border-\[\#dff2fe\],
        body.at-body .border-\[\#b8e6fe\] {
            border-color: var(--at-rule) !important;
        }
        body.at-body .divide-\[\#edf2f7\] > *,
        body.at-body .divide-\[\#e5edf5\] > *,
        body.at-body .divide-\[\#f1f5f9\] > * {
            border-color: var(--at-rule) !important;
        }
        html.dark body.at-body .border-white {
            border-color: var(--at-surface) !important;
        }
        html.dark body.at-body .bg-\[\#fef2f2\] {
            background-color: var(--at-danger-soft) !important;
            border-color: var(--at-danger-border) !important;
            color: var(--at-danger) !important;
        }

        /* Command Palette & Notification Bell Harmonization for Atelier (Light & Dark) */
        body.at-body #obb-cmd-backdrop {
            background-color: rgba(23, 21, 18, 0.48) !important;
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
        }
        html.dark body.at-body #obb-cmd-backdrop {
            background-color: rgba(12, 11, 9, 0.72) !important;
        }
        body.at-body #obb-cmd-dialog {
            background-color: var(--at-surface) !important;
            border-color: var(--at-rule-strong) !important;
            color: var(--at-ink) !important;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
            box-shadow: var(--at-shadow-md) !important;
        }
        body.at-body #obb-cmd-input {
            color: var(--at-ink) !important;
        }
        body.at-body #obb-cmd-input:focus-visible {
            outline: none !important;
        }
        body.at-body #obb-cmd-results,
        body.at-body #obb-cmd-results > * {
            border-color: var(--at-rule) !important;
        }
        body.at-body aside .obb-bell-dropdown > div {
            left: 0 !important;
            right: auto !important;
            bottom: calc(100% + 8px) !important;
            top: auto !important;
            margin-top: 0 !important;
        }
        body.at-body .hover\:bg-\[\#f8fafd\]:hover,
        body.at-body .ov1-thread-row:hover {
            background-color: var(--at-surface-hover) !important;
        }
        body.at-body .ov1-poll-track { container-type: inline-size; }
        body.at-body .ov1-gradient-bar {
            background: linear-gradient(90deg, var(--at-accent) 0%, #D97736 55%, var(--at-ochre) 100%);
            background-size: 100cqi 100%;
        }

        /* Container-Query FilterBar in Atelier Palette */
        .ov1-filter-shell { container-type: inline-size; container-name: filterbar; }
        .ov1-filter-bar {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            min-height: 52px; padding: 0 18px;
            background: var(--at-surface); border-bottom: 1px solid var(--at-rule);
        }
        .ov1-filter-tabs { display: flex; align-items: center; gap: 18px; min-width: 0; }
        .ov1-filter-tab {
            position: relative; display: inline-flex; flex-direction: column; justify-content: center; align-items: center;
            min-height: 52px; padding: 0 2px; border: 0; background: transparent;
            color: var(--at-muted); font-size: 13px; line-height: 18px; font-weight: 500; white-space: nowrap;
        }
        .ov1-filter-tab::after { content: attr(data-label); display: block; font-weight: 600; height: 0; overflow: hidden; visibility: hidden; pointer-events: none; }
        .ov1-filter-tab:hover { color: var(--at-accent); }
        .ov1-filter-tab[aria-current="page"] { color: var(--at-accent); font-weight: 600; box-shadow: inset 0 -2px 0 var(--at-accent); }
        .ov1-filter-select-wrap { display: none; }
        .ov1-filter-tools { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .ov1-filter-query { position: relative; display: flex; align-items: center; min-width: 0; flex: 1 1 auto; }
        .ov1-filter-query svg { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--at-muted); pointer-events: none; }
        .ov1-filter-input, .ov1-filter-select {
            min-height: 32px; height: 32px; border-radius: 6px; border: 1px solid var(--at-rule-strong);
            background: var(--at-surface-alt); color: var(--at-ink); font-size: 13px; line-height: 18px; font-weight: 500; min-width: 0;
        }
        .ov1-filter-input { width: 200px; padding: 5px 10px 5px 32px; font-weight: 400; }
        .ov1-filter-input:focus { background: var(--at-surface); border-color: var(--at-accent); }
        .ov1-filter-sort { width: 160px; padding: 5px 28px 5px 10px; cursor: pointer; }
        .ov1-filter-mobile-select { width: 100%; padding: 5px 28px 5px 10px; cursor: pointer; }
        .ov1-filter-reset {
            display: inline-flex; align-items: center; min-height: 32px; padding: 5px 10px; border-radius: 6px;
            font-size: 13px; font-weight: 600; color: var(--at-accent); white-space: nowrap;
        }
        .ov1-filter-reset:hover { background: var(--at-accent-soft); }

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
        [id^="post-"] { scroll-margin-top: 96px; }
        .ov1-post-body { overflow-wrap: anywhere; word-break: break-word; }
        .ov1-post-body pre, .ov1-post-body .obb-code-block { max-width: 100%; overflow-x: auto; }
        .ov1-post-body img, .ov1-post-body iframe, .ov1-post-body video { max-width: 100%; border-radius: 6px; }

        /* Dark Mode Icon Toggle Visibility */
        html.dark .at-icon-moon { display: none; }
        html.dark .at-icon-sun { display: block; }
        html:not(.dark) .at-icon-moon { display: block; }
        html:not(.dark) .at-icon-sun { display: none; }
    </style>
    @if (!empty($activeStyle?->custom_css))
        <style>{!! $activeStyle->custom_css !!}</style>
    @endif
</head>
<body class="at-body min-h-screen flex flex-col lg:flex-row">

    {{-- =====================================================================
         DESKTOP ARCHITECTURAL LEFT EDITORIAL RAIL (248px sticky)
         ===================================================================== --}}
    <aside class="hidden lg:flex lg:flex-col w-[248px] shrink-0 sticky top-0 h-screen border-r border-[var(--at-rule)] bg-[var(--at-surface)] z-30">
        {{-- Brand Masthead --}}
        <div class="px-5 pt-6 pb-5 border-b border-[var(--at-rule)]">
            <a href="{{ route('forum.index') }}" class="block group">
                <div class="flex items-center justify-between gap-2">
                    <span class="at-serif text-[23px] font-bold tracking-[-0.03em] leading-none text-[var(--at-ink)] group-hover:text-[var(--at-accent)] transition-colors">
                        Origin<span class="italic font-semibold text-[var(--at-accent)]">BB</span>
                    </span>
                    <span class="at-mono text-[9.5px] uppercase tracking-[0.12em] px-1.5 py-0.5 rounded-[4px] border border-[var(--at-rule-strong)] text-[var(--at-muted)]">
                        Atelier
                    </span>
                </div>
                <div class="mt-1.5 text-[11.5px] text-[var(--at-muted)] truncate">
                    {{ $boardTitle }}
                </div>
            </a>

            {{-- Quick Search Bar inside Rail --}}
            <button
                type="button"
                data-open-command-palette
                class="mt-4 w-full h-[36px] px-3 rounded-[8px] border border-[var(--at-rule-strong)] bg-[var(--at-surface-alt)] hover:border-[var(--at-accent)] text-[12.5px] text-[var(--at-muted)] hover:text-[var(--at-ink)] flex items-center justify-between gap-2 cursor-pointer transition-colors"
                title="Schnellsuche öffnen (Strg + K)"
            >
                <span class="inline-flex items-center gap-2 min-w-0">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <span class="truncate">Schnellsuche…</span>
                </span>
                <kbd class="ov1-kbd-shortcut at-mono text-[10px] px-1.5 py-0.5 rounded-[4px] bg-[var(--at-surface)] border border-[var(--at-rule)] text-[var(--at-muted)] shrink-0">Strg+K</kbd>
            </button>
        </div>

        {{-- Primary Editorial Navigation --}}
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5" aria-label="Hauptnavigation">
            <div class="space-y-0.5">
                <div class="px-3 pb-1.5 at-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[var(--at-faint)]">Redaktion &amp; Foren</div>

                <a href="{{ route('forum.index') }}" class="at-rail-link relative {{ request()->routeIs('forum.index', 'forum.board', 'forum.thread*') ? 'is-active' : '' }}" @if (request()->routeIs('forum.index', 'forum.board', 'forum.thread*')) aria-current="page" @endif>
                    <span>Forenübersicht</span>
                </a>

                @if ($obbFeatures['portal'])
                    <a href="{{ route('portal') }}" class="at-rail-link relative {{ request()->routeIs('portal') ? 'is-active' : '' }}" @if (request()->routeIs('portal')) aria-current="page" @endif>
                        <span>Portal</span>
                    </a>
                @endif

                <a href="{{ route('search.new') }}" class="at-rail-link relative {{ request()->routeIs('search.new') ? 'is-active' : '' }}" @if (request()->routeIs('search.new')) aria-current="page" @endif>
                    <span>Neue Beiträge</span>
                </a>

                <a href="{{ route('search.index') }}" class="at-rail-link relative {{ request()->routeIs('search.index') ? 'is-active' : '' }}" @if (request()->routeIs('search.index')) aria-current="page" @endif>
                    <span>Forensuche</span>
                </a>
            </div>

            <div class="space-y-0.5 pt-3 border-t border-dashed border-[var(--at-rule)]">
                <div class="px-3 pb-1.5 at-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[var(--at-faint)]">Community</div>

                @if ($obbFeatures['calendar'])
                    <a href="{{ route('calendar.index') }}" class="at-rail-link relative {{ request()->routeIs('calendar.*') ? 'is-active' : '' }}" @if (request()->routeIs('calendar.*')) aria-current="page" @endif>
                        <span>Kalender</span>
                    </a>
                @endif
                @if ($obbFeatures['members_list'])
                    <a href="{{ route('members.index') }}" class="at-rail-link relative {{ request()->routeIs('members.index', 'members.show') ? 'is-active' : '' }}" @if (request()->routeIs('members.index', 'members.show')) aria-current="page" @endif>
                        <span>Mitglieder</span>
                    </a>
                @endif
                @if ($obbFeatures['team_page'])
                    <a href="{{ route('team') }}" class="at-rail-link relative {{ request()->routeIs('team') ? 'is-active' : '' }}" @if (request()->routeIs('team')) aria-current="page" @endif>
                        <span>Team</span>
                    </a>
                @endif
                @if ($obbFeatures['stats'])
                    <a href="{{ route('stats') }}" class="at-rail-link relative {{ request()->routeIs('stats') ? 'is-active' : '' }}" @if (request()->routeIs('stats')) aria-current="page" @endif>
                        <span>Statistik</span>
                    </a>
                @endif
                @foreach ($obbNavPages as $navPage)
                    @php
                        $isPageActive = ($navPage->slug === 'faq' && request()->routeIs('faq'))
                            || ($navPage->slug === 'rules' && request()->routeIs('rules'))
                            || (request()->routeIs('pages.show') && request()->route('page')?->id === $navPage->id);
                    @endphp
                    <a href="{{ $navPage->publicUrl() }}" class="at-rail-link relative {{ $isPageActive ? 'is-active' : '' }}" @if ($isPageActive) aria-current="page" @endif>
                        <span>{{ $navPage->title === 'F.A.Q.' ? 'FAQ' : $navPage->title }}</span>
                    </a>
                @endforeach
            </div>

            @auth
                <div class="space-y-0.5 pt-3 border-t border-dashed border-[var(--at-rule)]">
                    <div class="px-3 pb-1.5 at-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[var(--at-faint)]">Persönlich</div>
                    @if ($obbFeatures['pm'])
                        <a href="{{ route('pm.index') }}" class="at-rail-link relative {{ request()->routeIs('pm.*') ? 'is-active' : '' }}">
                            <span>PN-Box</span>
                            @if ($unreadPmCount > 0)
                                <span class="px-1.5 py-0.5 rounded-full bg-[var(--at-accent)] text-[#FCFBF8] at-mono text-[10px] font-semibold leading-none">{{ $unreadPmCount }}</span>
                            @endif
                        </a>
                    @endif
                    <a href="{{ route('bookmarks.index') }}" class="at-rail-link relative {{ request()->routeIs('bookmarks.*') ? 'is-active' : '' }}">
                        <span>Lesezeichen</span>
                    </a>
                    <a href="{{ route('ucp.index') }}" class="at-rail-link relative {{ request()->routeIs('ucp.*') ? 'is-active' : '' }}">
                        <span>Einstellungen</span>
                    </a>
                </div>
            @endauth
        </nav>

        {{-- Bottom Account & Theme Footer inside Rail --}}
        <div class="p-3.5 border-t border-[var(--at-rule)] bg-[var(--at-surface-alt)]/60 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <button
                    type="button"
                    onclick="window.ov1ToggleDarkMode()"
                    class="flex-1 h-[34px] px-2.5 rounded-[7px] border border-[var(--at-rule-strong)] bg-[var(--at-surface)] hover:border-[var(--at-accent)] text-[12px] font-medium text-[var(--at-ink-soft)] hover:text-[var(--at-accent)] inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors"
                    title="Hell-/Dunkelmodus umschalten"
                >
                    <svg class="w-3.5 h-3.5 at-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                    <svg class="w-3.5 h-3.5 at-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                    <span>Farbmodus</span>
                </button>
                @auth
                    @include('partials.notification-bell')
                @endauth
            </div>

            @auth
                <div class="flex items-center justify-between gap-2 pt-1">
                    <a href="{{ route('ucp.index') }}" class="flex items-center gap-2.5 min-w-0 group">
                        @if ($currentAvatar)
                            <img src="{{ $currentAvatar }}" alt="" aria-hidden="true" class="w-8 h-8 rounded-full object-cover border border-[var(--at-rule-strong)] shrink-0">
                        @else
                            <span aria-hidden="true" class="w-8 h-8 rounded-full bg-[var(--at-accent)] text-[#FCFBF8] text-[12px] font-semibold flex items-center justify-center shrink-0">
                                {{ strtoupper(mb_substr($currentUser->name, 0, 1)) }}
                            </span>
                        @endif
                        <div class="min-w-0">
                            <div class="text-[13px] font-semibold text-[var(--at-ink)] group-hover:text-[var(--at-accent)] truncate">{{ $currentUser->name }}</div>
                            <div class="text-[11px] text-[var(--at-muted)] truncate">{{ $currentUser->group?->resolvedSingularTitle() ?? 'Mitglied' }}</div>
                        </div>
                    </a>

                    <div class="flex items-center gap-1 shrink-0">
                        @if ($currentUser->canAccessAcp())
                            <a href="{{ route('acp.dashboard') }}" class="px-2 py-1 rounded-[5px] border border-[var(--at-accent-border)] bg-[var(--at-accent-soft)] text-[var(--at-accent)] hover:bg-[var(--at-accent)] hover:text-[#FCFBF8] at-mono text-[10px] font-semibold transition-colors" title="Admin Control Panel">ACP</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" class="p-1.5 rounded-[5px] text-[var(--at-muted)] hover:text-[var(--at-danger)] hover:bg-[var(--at-danger-soft)] bg-transparent border-0 cursor-pointer transition-colors" title="Abmelden" aria-label="Abmelden">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <a href="{{ route('login') }}" class="ov1-btn-secondary ov1-btn-sm">Anmelden</a>
                    <a href="{{ route('register') }}" class="ov1-btn-primary ov1-btn-sm">Beitreten</a>
                </div>
            @endauth
        </div>
    </aside>

    {{-- =====================================================================
         MOBILE / TABLET TOP BAR (< lg)
         ===================================================================== --}}
    <header class="lg:hidden sticky top-0 z-30 border-b border-[var(--at-rule)] bg-[var(--at-surface)]/95 backdrop-blur-md">
        <div class="px-4 h-[58px] flex items-center justify-between gap-2">
            <a href="{{ route('forum.index') }}" class="flex items-center gap-2 min-w-0">
                <span class="at-serif text-[21px] font-bold tracking-[-0.03em] leading-none text-[var(--at-ink)]">
                    Origin<span class="italic font-semibold text-[var(--at-accent)]">BB</span>
                </span>
                <span class="at-mono text-[9px] uppercase tracking-[0.1em] px-1.5 py-0.5 rounded-[4px] border border-[var(--at-rule-strong)] text-[var(--at-muted)]">Atelier</span>
            </a>

            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" data-open-command-palette aria-label="Schnellsuche öffnen" class="w-9 h-9 rounded-[7px] border border-[var(--at-rule-strong)] bg-[var(--at-surface-alt)] text-[var(--at-ink-soft)] inline-flex items-center justify-center cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </button>
                <button type="button" onclick="window.ov1ToggleDarkMode()" aria-label="Farbmodus umschalten" class="w-9 h-9 rounded-[7px] border border-[var(--at-rule-strong)] bg-[var(--at-surface-alt)] text-[var(--at-ink-soft)] inline-flex items-center justify-center cursor-pointer">
                    <svg class="w-4 h-4 at-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                    <svg class="w-4 h-4 at-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2"/></svg>
                </button>
                @auth
                    @include('partials.notification-bell')
                @endauth
                <button
                    type="button"
                    onclick="const d = document.getElementById('at-mobile-drawer'); if (d) { const open = d.classList.toggle('hidden'); this.setAttribute('aria-expanded', open ? 'false' : 'true'); }"
                    aria-controls="at-mobile-drawer"
                    aria-expanded="false"
                    aria-label="Menü öffnen"
                    class="px-3 h-9 rounded-[7px] border border-[var(--at-rule-strong)] bg-[var(--at-surface)] text-[13px] font-semibold text-[var(--at-ink)] inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <span>Menü</span>
                </button>
            </div>
        </div>

        {{-- Mobile Drawer --}}
        <div id="at-mobile-drawer" class="hidden border-t border-[var(--at-rule)] bg-[var(--at-surface)] px-4 py-3 space-y-3 max-h-[75vh] overflow-y-auto">
            <div class="divide-y divide-[var(--at-rule)]">
                <a href="{{ route('forum.index') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--at-ink)]">Forenübersicht</a>
                @if ($obbFeatures['portal'])<a href="{{ route('portal') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--at-ink)]">Portal</a>@endif
                <a href="{{ route('search.new') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--at-ink)]">Neue Beiträge</a>
                <a href="{{ route('search.index') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--at-ink)]">Forensuche</a>
                @if ($obbFeatures['calendar'])<a href="{{ route('calendar.index') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--at-ink)]">Kalender</a>@endif
                @if ($obbFeatures['members_list'])<a href="{{ route('members.index') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--at-ink)]">Mitglieder</a>@endif
                @if ($obbFeatures['team_page'])<a href="{{ route('team') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--at-ink)]">Team</a>@endif
                @if ($obbFeatures['stats'])<a href="{{ route('stats') }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--at-ink)]">Statistik</a>@endif
                @foreach ($obbNavPages as $navPage)
                    <a href="{{ $navPage->publicUrl() }}" class="min-h-[44px] flex items-center text-[14px] font-medium text-[var(--at-ink)]">{{ $navPage->title === 'F.A.Q.' ? 'FAQ' : $navPage->title }}</a>
                @endforeach
            </div>

            @auth
                <div class="pt-2 border-t border-dashed border-[var(--at-rule)] flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('ucp.index') }}" class="ov1-btn-secondary ov1-btn-sm">{{ $currentUser->name }}</a>
                        @if ($obbFeatures['pm'])<a href="{{ route('pm.index') }}" class="ov1-btn-secondary ov1-btn-sm">PN-Box @if ($unreadPmCount > 0)({{ $unreadPmCount }})@endif</a>@endif
                        @if ($currentUser->canAccessAcp())<a href="{{ route('acp.dashboard') }}" class="ov1-btn-secondary ov1-btn-sm">ACP</a>@endif
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="ov1-btn-danger-quiet ov1-btn-sm">Abmelden</button>
                    </form>
                </div>
            @else
                <div class="flex items-center gap-2 pt-2 border-t border-dashed border-[var(--at-rule)]">
                    <a href="{{ route('login') }}" class="ov1-btn-secondary ov1-btn-md flex-1">Anmelden</a>
                    <a href="{{ route('register') }}" class="ov1-btn-primary ov1-btn-md flex-1">Registrieren</a>
                </div>
            @endauth
        </div>
    </header>

    {{-- =====================================================================
         MAIN EDITORIAL WORKSPACE + COLOPHON FOOTER
         ===================================================================== --}}
    <div class="flex-1 min-w-0 flex flex-col">
        <main class="flex-1 w-full max-w-[1140px] mx-auto px-4 sm:px-7 lg:px-10 py-6 sm:py-8 space-y-6">
            {{-- System Banners --}}
            @if (($obbSettings['board_offline'] ?? '0') === '1')
                <div class="at-card px-5 py-3 flex flex-wrap items-center gap-3 border-l-4" style="border-left-color: var(--at-ochre);">
                    <span class="at-mono text-[10.5px] font-semibold uppercase tracking-[0.08em] px-2 py-0.5 rounded-[4px]" style="background: var(--at-ochre-soft); color: var(--at-ochre);">Wartungsmodus</span>
                    <span class="text-[13px] text-[var(--at-ink-soft)]">Nur Administratoren können das Forum derzeit sehen.</span>
                </div>
            @endif

            @if (!empty($obbSettings['global_announcement']))
                <div class="at-card px-5 py-3.5 flex flex-col sm:flex-row sm:items-baseline gap-2 border-l-4" style="border-left-color: var(--at-accent);">
                    <span class="at-mono text-[10.5px] font-semibold uppercase tracking-[0.08em] text-[var(--at-accent)] shrink-0">Hinweis</span>
                    <div class="text-[13.5px] text-[var(--at-ink)]">{!! \App\Support\BbCode::render($obbSettings['global_announcement']) !!}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="at-card px-5 py-3.5 border-l-4 text-[13px]" style="border-left-color: var(--at-danger); background: var(--at-danger-soft); color: var(--at-danger);">
                    <div class="at-mono text-[10.5px] font-semibold uppercase tracking-[0.08em] mb-1">Bitte prüfen</div>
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
                <div class="at-card p-5 sm:p-7 space-y-5">
                    @yield('content')
                </div>
            @endif
        </main>

        {{-- Minimalist Editorial Colophon Footer --}}
        <footer class="mt-auto border-t border-[var(--at-rule)] bg-[var(--at-surface)]/70">
            <div class="w-full max-w-[1140px] mx-auto px-4 sm:px-7 lg:px-10 py-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-[12.5px] text-[var(--at-muted)]">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="at-serif font-semibold text-[15px] text-[var(--at-ink)]">Origin<span class="italic text-[var(--at-accent)]">BB</span></span>
                    <span class="text-[var(--at-rule-strong)]">·</span>
                    <span>&copy; {{ date('Y') }} {{ $boardTitle }}</span>
                    <span class="text-[var(--at-rule-strong)]">·</span>
                    <span class="at-mono text-[11px]">Powered by AstraBB 1.0.0</span>
                </div>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    @foreach ($obbFooterPages as $fPage)
                        <a href="{{ $fPage->publicUrl() }}" class="hover:text-[var(--at-accent)] transition-colors">
                            {{ $fPage->title === 'F.A.Q.' ? 'FAQ' : $fPage->title }}
                        </a>
                    @endforeach
                </div>
            </div>
        </footer>
    </div>

    {{-- Toast Status Notification --}}
    @if (session('status'))
        <div
            id="ov1-status-toast"
            role="status"
            class="fixed bottom-5 right-5 z-50 max-w-sm rounded-[10px] bg-[var(--at-colophon-bg)] text-[#FCFBF8] px-4 py-3 text-[13px] font-medium flex items-center gap-2.5 border border-white/15 transition-opacity duration-300"
            style="box-shadow: var(--at-shadow-md);"
        >
            <span class="w-2 h-2 rounded-full shrink-0" style="background: #5EC29D;"></span>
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

            // Restore persisted collapse state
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
