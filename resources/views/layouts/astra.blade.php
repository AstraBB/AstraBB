<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=astrabb">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <title>@yield('title', ($obbSettings['board_title'] ?? 'AstraBB'))</title>
    @yield('head_meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @php
        $bgImages = $activeStyle ? $activeStyle->resolvedBgImages() : [];
    @endphp
    <style>
        :root {
            --obb-shell-max-width: {{ $styleVars['shell_max_width'] ?? '100%' }};
            --obb-content-max-width: {{ $styleVars['content_max_width'] ?? '1160px' }};
            --obb-page-bg: {{ $styleVars['page_bg'] }};
            --obb-content-bg: {{ $styleVars['content_bg'] ?? '#ffffff' }};
            --obb-surface-bg: {{ $styleVars['surface_bg'] ?? '#f8f8f8' }};
            --obb-text-color: {{ $styleVars['text_color'] }};
            --obb-link-color: {{ $styleVars['link_color'] }};
            --obb-link-hover: {{ $styleVars['link_hover'] }};
            --obb-border-outer: {{ $styleVars['border_outer'] }};
            --obb-border-inner: {{ $styleVars['border_inner'] }};
            --obb-tabletitle-from: {{ $styleVars['tabletitle_from'] }};
            --obb-tabletitle-mid: {{ $styleVars['tabletitle_mid'] }};
            --obb-tabletitle-to: {{ $styleVars['tabletitle_to'] }};
            --obb-tabletitle-text: {{ $styleVars['tabletitle_text'] }};
            --obb-tablecat-from: {{ $styleVars['tablecat_from'] }};
            --obb-tablecat-to: {{ $styleVars['tablecat_to'] }};
            --obb-tablecat-text: {{ $styleVars['tablecat_text'] }};
            --obb-tablea-bg: {{ $styleVars['tablea_bg'] }};
            --obb-tableb-bg: {{ $styleVars['tableb_bg'] }};
            --obb-header-from: {{ $styleVars['header_from'] }};
            --obb-header-to: {{ $styleVars['header_to'] }};
            --obb-btn-from: {{ $styleVars['btn_from'] ?? '#ffffff' }};
            --obb-btn-mid: {{ $styleVars['btn_mid'] ?? '#e4e4e4' }};
            --obb-btn-to: {{ $styleVars['btn_to'] ?? '#cfcfcf' }};
            --obb-btn-text: {{ $styleVars['btn_text'] ?? '#000000' }};
            --obb-btn-border: {{ $styleVars['btn_border'] ?? '#666666' }};
            --obb-btn-highlight: {{ $styleVars['btn_highlight'] ?? '#ffffff' }};
            --obb-input-bg: {{ $styleVars['input_bg'] ?? '#ffffff' }};
            --obb-input-text: {{ $styleVars['input_text'] ?? '#000000' }};
        }
        @if (!empty($bgImages['page_bg']))
            body { background-image: url('{{ asset($bgImages['page_bg']) }}'); }
        @endif
        @if (!empty($bgImages['header_bg']))
            .obb-header-bg { background-image: url('{{ asset($bgImages['header_bg']) }}'); background-size: cover; }
        @endif
        @if (!empty($bgImages['tabletitle_bg']))
            .obb-tabletitle { background-image: url('{{ asset($bgImages['tabletitle_bg']) }}'); background-repeat: repeat-x; background-size: auto 100%; }
        @endif
        @if (!empty($bgImages['tablecat_bg']))
            .obb-tablecat { background-image: url('{{ asset($bgImages['tablecat_bg']) }}'); background-repeat: repeat-x; background-size: auto 100%; }
        @endif
        @if ($activeStyle?->custom_css)
            {!! $activeStyle->custom_css !!}
        @endif

        /* =====================================================================
           AstraBB Classic Orange · Complete 2005 Retro Harmonization Engine
           Transforms all modern/shared views & widgets into authentic 2005 UI
           ===================================================================== */
        body.obb-classic {
            font-family: Tahoma, Verdana, Arial, Helvetica, sans-serif;
            font-size: 11px;
            line-height: 1.45;
            color: var(--obb-text-color, #000000);
        }

        /* Sharp 2005 corners & zero modern glass shadows */
        body.obb-classic .rounded,
        body.obb-classic .rounded-sm,
        body.obb-classic .rounded-md,
        body.obb-classic .rounded-lg,
        body.obb-classic .rounded-xl,
        body.obb-classic .rounded-full:not(.w-2):not(.w-1\.5),
        body.obb-classic [class*="rounded-["] {
            border-radius: 0 !important;
        }
        body.obb-classic .shadow,
        body.obb-classic .shadow-sm,
        body.obb-classic .shadow-md,
        body.obb-classic .shadow-lg {
            box-shadow: none !important;
        }

        /* Classic Page Header (replaces giant 32px SaaS headers) */
        body.obb-classic .ov1-page-header {
            background-color: var(--obb-tablea-bg, #f3f3f3) !important;
            border: 1px solid var(--obb-border-outer, #333333) !important;
            border-top: 3px solid var(--obb-tabletitle-to, #f3b16c) !important;
            padding: 6px 10px !important;
            margin-bottom: 6px !important;
        }
        body.obb-classic .ov1-page-header h1 {
            font-family: Tahoma, Verdana, Arial, sans-serif !important;
            font-size: 14px !important;
            line-height: 1.3 !important;
            font-weight: 700 !important;
            letter-spacing: 0 !important;
            color: #000000 !important;
            margin: 0 !important;
        }
        body.obb-classic .ov1-page-header p {
            font-size: 11px !important;
            color: #444444 !important;
            margin-top: 2px !important;
        }

        /* Dark Modern Banners / Category Banners -> Classic Glossy Orange Tabletitle */
        body.obb-classic .ov1-cat-banner,
        body.obb-classic .ov1-dark-section {
            background: linear-gradient(to bottom, var(--obb-tabletitle-from, #fbd098) 0%, var(--obb-tabletitle-mid, #fabf79) 50%, var(--obb-tabletitle-to, #f3b16c) 100%) !important;
            color: var(--obb-tabletitle-text, #000000) !important;
            border-bottom: 1px solid var(--obb-border-inner, #666666) !important;
        }
        body.obb-classic .ov1-cat-banner *,
        body.obb-classic .ov1-dark-section * {
            color: var(--obb-tabletitle-text, #000000) !important;
        }
        body.obb-classic .ov1-hatched-white {
            display: none !important;
        }

        /* Modern Buttons -> Authentic 2005 Bevelled Classic Orange & Silver Buttons */
        body.obb-classic .ov1-btn-primary,
        body.obb-classic .ov1-btn-secondary,
        body.obb-classic .ov1-btn-quiet,
        body.obb-classic .ov1-btn-danger-quiet,
        body.obb-classic .ov1-btn-danger-solid {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 4px !important;
            min-height: 22px !important;
            height: auto !important;
            padding: 2px 8px !important;
            font-family: Tahoma, Verdana, Arial, sans-serif !important;
            font-size: 11px !important;
            line-height: 1.3 !important;
            font-weight: 700 !important;
            border-radius: 0 !important;
            text-decoration: none !important;
            cursor: pointer !important;
            white-space: nowrap !important;
        }
        body.obb-classic .ov1-btn-primary {
            background: linear-gradient(to bottom, #fde2bc 0%, var(--obb-tabletitle-mid, #fabf79) 50%, var(--obb-tabletitle-to, #f3b16c) 100%) !important;
            color: #000000 !important;
            border: 1px solid var(--obb-btn-border, #666666) !important;
            box-shadow: inset 0 1px 0 #ffffff !important;
        }
        body.obb-classic .ov1-btn-primary:hover {
            background: linear-gradient(to bottom, #ffecd0 0%, #fcc98a 50%, #f5b978 100%) !important;
            color: #000000 !important;
        }
        body.obb-classic .ov1-btn-secondary,
        body.obb-classic .ov1-btn-quiet {
            background: linear-gradient(to bottom, var(--obb-btn-from, #ffffff) 0%, var(--obb-btn-mid, #e4e4e4) 55%, var(--obb-btn-to, #cfcfcf) 100%) !important;
            color: var(--obb-btn-text, #000000) !important;
            border: 1px solid var(--obb-btn-border, #666666) !important;
            box-shadow: inset 0 1px 0 var(--obb-btn-highlight, #ffffff) !important;
        }
        body.obb-classic .ov1-btn-secondary:hover,
        body.obb-classic .ov1-btn-quiet:hover {
            color: var(--obb-link-hover, #b45309) !important;
            background: linear-gradient(to bottom, #ffffff 0%, #eeeeee 55%, #dddddd 100%) !important;
        }
        body.obb-classic .ov1-btn-danger-quiet,
        body.obb-classic .ov1-btn-danger-solid {
            background: linear-gradient(to bottom, #fff5f5 0%, #f3d6d6 55%, #e5b8b8 100%) !important;
            color: #990000 !important;
            border: 1px solid #990000 !important;
            box-shadow: inset 0 1px 0 #ffffff !important;
        }
        body.obb-classic .ov1-btn-danger-quiet:hover,
        body.obb-classic .ov1-btn-danger-solid:hover {
            background: #990000 !important;
            color: #ffffff !important;
        }

        /* Modern Violet/Slate Tailwind Palette -> Classic Orange Grey/Black/Amber */
        body.obb-classic .bg-white,
        body.obb-classic .ov1-bento-card,
        body.obb-classic .ov1-thread-row {
            background-color: var(--obb-tablea-bg, #f3f3f3) !important;
        }
        body.obb-classic .bg-\[\#f8fafd\],
        body.obb-classic .bg-\[\#fcfdff\],
        body.obb-classic .bg-\[\#fbfcff\],
        body.obb-classic .bg-\[\#f1f5f9\] {
            background-color: var(--obb-tableb-bg, #e8e8e8) !important;
        }
        /* Card header strips on Portal, UCP, Search, Calendar -> Glossy Orange .obb-tabletitle */
        body.obb-classic div.border-b.bg-\[\#f8fafd\]:first-child,
        body.obb-classic header.border-b.bg-\[\#f8fafd\]:first-child {
            background: linear-gradient(to bottom, var(--obb-tabletitle-from, #fbd098) 0%, var(--obb-tabletitle-mid, #fabf79) 50%, var(--obb-tabletitle-to, #f3b16c) 100%) !important;
            color: var(--obb-tabletitle-text, #000000) !important;
            border-bottom: 1px solid var(--obb-border-inner, #666666) !important;
            padding-top: 4px !important;
            padding-bottom: 4px !important;
        }
        body.obb-classic .hover\:bg-\[\#f8fafd\]:hover,
        body.obb-classic .ov1-thread-row:hover {
            background-color: #ece6dc !important;
        }
        body.obb-classic .bg-\[\#f5f5ff\],
        body.obb-classic .bg-\[\#f1efff\],
        body.obb-classic .bg-\[\#f0f9ff\],
        body.obb-classic .ov1-pinned-band {
            background: linear-gradient(to bottom, var(--obb-tablecat-from, #b4b4b4), var(--obb-tablecat-to, #ababab)) !important;
            color: var(--obb-tablecat-text, #000000) !important;
            border-color: var(--obb-border-inner, #666666) !important;
        }
        body.obb-classic .bg-\[\#533afd\],
        body.obb-classic .bg-\[\#00a6f4\],
        body.obb-classic .bg-\[\#00bcff\] {
            background: linear-gradient(to bottom, var(--obb-tabletitle-from, #fbd098), var(--obb-tabletitle-to, #f3b16c)) !important;
            color: #000000 !important;
            border: 1px solid var(--obb-border-inner, #666666) !important;
        }
        body.obb-classic .bg-\[\#f44bcc\] {
            background-color: #cc5500 !important;
        }
        body.obb-classic .text-\[\#533afd\],
        body.obb-classic .text-\[\#00a6f4\],
        body.obb-classic .text-\[\#00bcff\],
        body.obb-classic .text-\[\#0084d1\],
        body.obb-classic .hover\:text-\[\#533afd\]:hover,
        body.obb-classic .hover\:text-\[\#00a6f4\]:hover,
        body.obb-classic .hover\:text-\[\#00bcff\]:hover,
        body.obb-classic .hover\:text-\[\#0084d1\]:hover {
            color: #9a4a00 !important;
        }
        body.obb-classic .text-\[\#061b31\],
        body.obb-classic .text-\[\#1e293b\],
        body.obb-classic .text-\[\#273951\] {
            color: #000000 !important;
        }
        body.obb-classic .text-\[\#50617a\],
        body.obb-classic .text-\[\#51627A\],
        body.obb-classic .text-\[\#64748d\],
        body.obb-classic .text-\[\#7d8ba4\] {
            color: #444444 !important;
        }
        body.obb-classic .border-\[\#e5edf5\],
        body.obb-classic .border-\[\#dce4ef\],
        body.obb-classic .border-\[\#edf2f7\],
        body.obb-classic .border-\[\#f1f5f9\],
        body.obb-classic .border-\[\#d4dee9\],
        body.obb-classic .border-\[\#e2e4ff\],
        body.obb-classic .border-\[\#dff2fe\],
        body.obb-classic .border-\[\#b8e6fe\] {
            border-color: var(--obb-border-inner, #666666) !important;
        }
        body.obb-classic .divide-\[\#edf2f7\] > *,
        body.obb-classic .divide-\[\#e5edf5\] > *,
        body.obb-classic .divide-\[\#f1f5f9\] > * {
            border-color: var(--obb-border-inner, #666666) !important;
        }

        /* Compact 2005 Typography Scale inside modernized shared views */
        body.obb-classic .text-\[30px\],
        body.obb-classic .text-\[28px\],
        body.obb-classic .text-\[26px\],
        body.obb-classic .text-\[24px\],
        body.obb-classic .text-\[22px\] {
            font-size: 14px !important;
            line-height: 1.3 !important;
        }
        body.obb-classic .text-\[20px\],
        body.obb-classic .text-\[19px\],
        body.obb-classic .text-\[18px\],
        body.obb-classic .text-\[16px\] {
            font-size: 12px !important;
            line-height: 1.35 !important;
        }
        body.obb-classic .text-\[15px\],
        body.obb-classic .text-\[14\.5px\],
        body.obb-classic .text-\[14px\],
        body.obb-classic .text-\[13\.5px\] {
            font-size: 11px !important;
            line-height: 1.45 !important;
        }
        body.obb-classic .ov1-mono {
            font-family: Tahoma, Verdana, Arial, sans-serif !important;
        }

        /* Classic Role Colors & Prefixes */
        body.obb-classic .obb-role-text {
            color: var(--role-light, #000000);
        }
        body.obb-classic .obb-role-badge {
            background-color: var(--obb-tableb-bg, #e8e8e8);
            color: var(--role-light, #000000);
            border: 1px solid var(--obb-border-inner, #666666);
            font-size: 10px;
            padding: 1px 4px;
        }
        body.obb-classic .obb-prefix-badge {
            background-color: #ffe8c7;
            color: #7c3a00;
            border: 1px solid #d4944c;
            font-size: 10px;
            padding: 0 4px;
        }

        /* Classic FilterBar */
        body.obb-classic .ov1-filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 5px 8px;
            background: var(--obb-tableb-bg, #e8e8e8);
            border-bottom: 1px solid var(--obb-border-inner, #666666);
        }
        body.obb-classic .ov1-filter-tabs { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
        body.obb-classic .ov1-filter-tab {
            display: inline-block;
            padding: 2px 6px;
            font-size: 11px;
            color: #333333;
            border: 1px solid transparent;
        }
        body.obb-classic .ov1-filter-tab[aria-current="page"] {
            background: linear-gradient(to bottom, var(--obb-tabletitle-from, #fbd098), var(--obb-tabletitle-to, #f3b16c));
            border-color: var(--obb-border-inner, #666666);
            color: #000000;
            font-weight: 700;
        }
        body.obb-classic .ov1-filter-select-wrap { display: none; }
        body.obb-classic .ov1-filter-tools { display: flex; align-items: center; gap: 6px; }
        body.obb-classic .ov1-filter-query { position: relative; display: flex; align-items: center; }
        body.obb-classic .ov1-filter-query svg { position: absolute; left: 6px; width: 12px; height: 12px; color: #555555; pointer-events: none; }
        body.obb-classic .ov1-filter-input,
        body.obb-classic .ov1-filter-select {
            border: 1px solid var(--obb-border-inner, #666666);
            background: #ffffff;
            color: #000000;
            font-size: 11px;
            padding: 2px 6px;
            height: 24px;
        }
        body.obb-classic .ov1-filter-input { padding-left: 22px; width: 170px; }

        /* Classic Command Palette (2005 Sharp Orange/Grey Modal) */
        body.obb-classic #obb-cmd-backdrop {
            background-color: rgba(0, 0, 0, 0.45) !important;
            backdrop-filter: none !important;
        }
        body.obb-classic #obb-cmd-dialog {
            background-color: var(--obb-tablea-bg, #f3f3f3) !important;
            border: 2px solid var(--obb-border-outer, #333333) !important;
            border-radius: 0 !important;
            box-shadow: 4px 4px 0 rgba(0, 0, 0, 0.25) !important;
            font-family: Tahoma, Verdana, Arial, sans-serif !important;
            color: #000000 !important;
        }
        body.obb-classic #obb-cmd-dialog > div:first-child {
            background: linear-gradient(to bottom, var(--obb-tabletitle-from, #fbd098) 0%, var(--obb-tabletitle-mid, #fabf79) 50%, var(--obb-tabletitle-to, #f3b16c) 100%) !important;
            border-bottom: 1px solid var(--obb-border-outer, #333333) !important;
            height: 38px !important;
        }
        body.obb-classic #obb-cmd-input {
            font-size: 12px !important;
            color: #000000 !important;
        }
        body.obb-classic #obb-cmd-input::placeholder {
            color: #444444 !important;
        }
        body.obb-classic #obb-cmd-results a[data-cmd-idx] {
            padding: 5px 10px !important;
        }
        body.obb-classic #obb-cmd-results a.bg-\[\#f5f5ff\],
        body.obb-classic #obb-cmd-results a.bg-\[\#f0f9ff\] {
            background: #ffe8c7 !important;
            color: #000000 !important;
        }
        body.obb-classic .obb-bell-dropdown > div {
            border: 1px solid var(--obb-border-outer, #333333) !important;
            border-radius: 0 !important;
            box-shadow: 3px 3px 0 rgba(0, 0, 0, 0.2) !important;
        }
        body.obb-classic .obb-bell-dropdown > div > div:first-child {
            background: linear-gradient(to bottom, var(--obb-tabletitle-from, #fbd098), var(--obb-tabletitle-to, #f3b16c)) !important;
            border-bottom: 1px solid var(--obb-border-inner, #666666) !important;
        }
        body.obb-classic .ov1-poll-track {
            background: #dcdcdc !important;
            border: 1px solid #666666 !important;
            height: 10px !important;
        }
        body.obb-classic .ov1-gradient-bar {
            background: linear-gradient(to bottom, var(--obb-tabletitle-from, #fbd098), var(--obb-tabletitle-to, #f3b16c)) !important;
        }
    </style>
</head>
<body class="obb-classic min-h-screen p-0 sm:p-2.5">
    <div class="obb-page-shell mx-auto">
        {{-- 1:1 AstraBB 1.0.0 Full-Width Seamless Logo Header Band --}}
        <header class="obb-header-bg w-full flex items-center justify-center overflow-hidden">
            <a href="{{ route('forum.index') }}" class="no-underline hover:no-underline block">
                @php $classicLogoUrl = $activeStyle?->resolvedLogoUrl(); @endphp
                @if ($classicLogoUrl)
                    <img
                        src="{{ $classicLogoUrl }}"
                        alt="{{ $obbSettings['board_title'] ?? 'AstraBB' }}"
                        class="block h-[54px] max-h-[75px] w-auto max-w-full object-contain py-1"
                    >
                @else
                    <span class="inline-flex items-center gap-2 px-3">
                        <span class="inline-flex items-center justify-center w-8 h-8 bg-gradient-to-b from-[#ffdc9f] to-[#d9821e] border border-[#555] font-bold text-base text-black shadow-inner shrink-0">
                            O
                        </span>
                        <span class="flex flex-col leading-tight">
                            <span class="text-[15px] font-bold tracking-wider uppercase text-black">{{ $obbSettings['board_title'] ?? 'AstraBB' }}</span>
                            <span class="text-[10px] text-[#333]">{{ $obbSettings['board_subtitle'] ?? 'The full power of PHP & Laravel' }}</span>
                        </span>
                    </span>
                @endif
            </a>
        </header>

        {{-- Navigation Button Strip directly below Header Band, above Forums --}}
        <div class="obb-content-container px-2 pt-1.5 pb-1">
            <div class="flex items-center justify-center sm:hidden mb-1">
                <button
                    type="button"
                    onclick="document.getElementById('obb-main-nav').classList.toggle('hidden')"
                    class="obb-btn sm:hidden"
                    aria-label="Menü öffnen"
                >
                    Menü
                    @if ($obbFeatures['pm'] && $unreadPmCount > 0)
                        <span class="px-1 bg-[#990000] text-white text-[9px] leading-tight">{{ $unreadPmCount }}</span>
                    @endif
                </button>
            </div>

            <nav id="obb-main-nav" class="hidden sm:flex flex-wrap items-center justify-center gap-1" aria-label="Hauptnavigation">
                @foreach (($obbNavigation['main'] ?? []) as $navItem)
                    @if ($navItem['type'] === 'dropdown')
                        <span class="cms-nav-dropdown" data-cms-dropdown>
                            <button type="button" class="obb-btn" data-cms-dropdown-btn aria-expanded="false">{{ $navItem['title'] }} ▾</button>
                            <span class="cms-nav-dropdown-panel text-left" data-cms-dropdown-panel>
                                @foreach ($navItem['children'] as $child)
                                    <a href="{{ $child['url'] }}" class="cms-nav-dropdown-item {{ $child['active'] ? 'is-active' : '' }}" @if ($child['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif>{{ $child['title'] }}</a>
                                @endforeach
                            </span>
                        </span>
                    @else
                        <a href="{{ $navItem['url'] }}" class="obb-btn" @if ($navItem['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif>{{ $navItem['title'] }}</a>
                    @endif
                @endforeach
                @auth
                    @foreach (($obbNavigation['user'] ?? []) as $uItem)
                        @if ($uItem['type'] !== 'dropdown')
                            <a href="{{ $uItem['url'] }}" class="obb-btn" @if ($uItem['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif>
                                {{ $uItem['title'] }}
                                @if (($uItem['target_key'] ?? null) === 'pm.index' && $unreadPmCount > 0)
                                    <span class="px-1 bg-[#990000] text-white text-[9px] leading-tight">{{ $unreadPmCount }}</span>
                                @endif
                            </a>
                        @endif
                    @endforeach
                @endauth
                <a href="{{ route('search.index') }}" class="obb-btn">Suchen</a>
                <button type="button" data-open-command-palette class="obb-btn" title="Schnellsuche (Strg + K)"><span class="ov1-kbd-shortcut">Strg+K</span></button>
                @include('partials.notification-bell', ['bellStyle' => 'classic'])
                @auth
                    @if (auth()->user()->canAccessAcp())
                        <a href="{{ route('acp.dashboard') }}" class="obb-btn" style="border-color:#dc2626;color:#dc2626;">ACP</a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="obb-btn">Anmelden</a>
                    <a href="{{ route('register') }}" class="obb-btn">Registrieren</a>
                @endauth
            </nav>
        </div>

        <main class="obb-content-container px-2 py-2 space-y-2.5">
            {{-- Maintenance Banner for Admins --}}
            @if (($obbSettings['board_offline'] ?? '0') === '1')
                <div class="border border-[#990000] bg-[#ffeaea] text-[#990000] px-2 py-1 text-[11px] font-bold">
                    Hinweis: Der Wartungsmodus ist aktiv! Nur Administratoren können das Forum derzeit sehen.
                </div>
            @endif

            {{-- Classic Welcome Bar --}}
            <div class="border border-[var(--obb-border-outer)] obb-tablea px-2 py-1.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-[11px]">
                <div class="space-y-0.5">
                    <div>
                        @auth
                            Willkommen zurück, <strong style="color: {{ auth()->user()->group?->badge_color ?? 'inherit' }}">{{ auth()->user()->name }}</strong>
                            [<form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button type="submit" class="underline cursor-pointer bg-transparent border-0 p-0 text-[11px]">abmelden</button></form>]
                        @else
                            Willkommen, <strong>Gast</strong>!
                            [<a href="{{ route('login') }}">Anmelden</a> | <a href="{{ route('register') }}">Registrieren</a>]
                        @endauth
                    </div>
                    <div class="text-[10px]">
                        <a href="{{ route('search.new') }}" class="font-bold">Neue Beiträge</a>@auth, seit deinem letzten Besuch
                            ({{ auth()->user()->last_visit_at ? auth()->user()->last_visit_at->format('d.m.Y H:i') : 'Heute' }}).
                            @if ($obbFeatures['pm'] && $unreadPmCount > 0)
                                | <a href="{{ route('pm.index') }}" class="font-bold text-[#990000]">{{ $unreadPmCount }} ungelesene PN</a>
                            @endif
                        @endauth
                    </div>
                </div>
                <div class="text-left sm:text-right text-[10px] opacity-85">
                    <div>Es ist jetzt {{ now()->format('H:i') }} Uhr.</div>
                    <div class="hidden sm:block">Alle Zeiten in diesem Forum sind {{ config('app.timezone') }}.</div>
                </div>
            </div>

            @if (!empty($obbSettings['global_announcement']))
                <table class="obb-table">
                    <thead>
                        <tr class="obb-tabletitle">
                            <th class="px-2 py-0.5 text-left text-[10px]">Globale Ankündigung</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="obb-tablea">
                            <td class="px-2 py-1.5 text-[11px]">{!! \App\Support\BbCode::render($obbSettings['global_announcement']) !!}</td>
                        </tr>
                    </tbody>
                </table>
            @endif

            @if (session('status'))
                <div class="border border-[#854d0e] bg-[#fef9c3] text-black px-2 py-1.5 text-[11px] font-bold">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="border border-[#990000] bg-[#ffeaea] px-2 py-1.5 text-[11px] text-[#990000]">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @hasSection('ov1_fullbleed')
                @yield('ov1_fullbleed')
            @else
                @yield('content')
            @endif

            {{-- Classic Centered AstraBB 1.0.0 Footer --}}
            <footer class="pt-3 pb-6 text-center space-y-2 text-[10px]">
                @if ($availableStyles->count() > 1)
                    <div class="flex flex-wrap items-center justify-center gap-2 opacity-85">
                        <form method="POST" action="{{ route('style.switch') }}" class="inline-flex items-center gap-1">
                            @csrf
                            <label for="footer-style-select">Style:</label>
                            <select id="footer-style-select" name="style_id" onchange="this.form.submit()" class="obb-input text-[10px] py-0">
                                @foreach ($availableStyles as $st)
                                    <option value="{{ $st->id }}" @selected($activeStyle?->id === $st->id)>{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                @endif

                @if (! empty($obbNavigation['footer']))
                    <div class="flex flex-wrap items-center justify-center gap-3 text-[10px] opacity-85">
                        @foreach ($obbNavigation['footer'] as $footerItem)
                            @if ($footerItem['type'] === 'dropdown')
                                @foreach ($footerItem['children'] as $fChild)
                                    <a href="{{ $fChild['url'] }}" @if ($fChild['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif>{{ $fChild['title'] }}</a>
                                @endforeach
                            @else
                                <a href="{{ $footerItem['url'] }}" @if ($footerItem['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif>{{ $footerItem['title'] }}</a>
                            @endif
                        @endforeach
                    </div>
                @endif

                <div>
                    <span class="inline-block border border-[var(--obb-border-outer)] obb-surface px-3 py-1 text-[10px]">
                        &copy; {{ date('Y') }} <strong>{{ $obbSettings['board_title'] ?? 'AstraBB' }}</strong> &middot; Powered by <strong>AstraBB {{ config('astrabb.version') }}</strong>
                    </span>
                </div>
            </footer>
        </main>
    </div>
    @include('partials.command-palette')
    @include('partials.cms-nav-scripts')
    <script>
        (function() {
            var isMac = /Mac|iPhone|iPad|iPod/i.test(navigator.platform || navigator.userAgent || '');
            document.querySelectorAll('.ov1-kbd-shortcut').forEach(function(el) {
                el.textContent = isMac ? '⌘K' : 'Strg+K';
            });
        })();
    </script>
</body>
</html>
