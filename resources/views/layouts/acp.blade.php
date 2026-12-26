<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=astrabb">
    <title>@yield('title', 'Admin Control Panel') – {{ $obbSettings['board_title'] ?? 'AstraBB' }} ACP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Source+Code+Pro:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('acp_head')
    @php
        $acpUser = auth()->user();
        $acpAvatar = $acpUser?->resolvedAvatarUrl();
        $boardTitle = \App\Models\Setting::getValue('board_title', 'AstraBB');
        $boardOffline = \App\Models\Setting::getValue('board_offline', '0') === '1';
        $acpNavGroups = \App\Support\AcpNavigation::groupsFor($acpUser);
    @endphp
    <style>
        :root {
            /* AstraBB · UI-Styleguide 1.0 Semantic Tokens */
            --obb-canvas: #F8FAFD;
            --obb-surface: #FFFFFF;
            --obb-surface-subtle: #F8FAFD;
            --obb-text: #061B31;
            --obb-text-muted: #51627A;
            --obb-divider: #DCE4EF;
            --obb-control-edge: #7D8CA3;
            --obb-primary: #00a6f4;
            --obb-primary-hover: #0084d1;
            --obb-accent-text: #00a6f4;
            --obb-selected: #f0f9ff;
            --obb-danger-text: #B42331;
            --obb-danger-fill: #B42331;
            --obb-success-text: #08734D;
            --obb-warning-text: #805100;
            --obb-radius-control: 5px;
            --obb-radius-panel: 8px;

            /* Mapped ACP aliases */
            --acp-ink: var(--obb-text);
            --acp-text-soft: var(--obb-text-muted);
            --acp-text-subdued: var(--obb-text-muted);
            --acp-bg: var(--obb-canvas);
            --acp-white: var(--obb-surface);
            --acp-border: var(--obb-divider);
            --acp-border-strong: var(--obb-control-edge);
            --acp-brand: var(--obb-primary);
            --acp-brand-hover: var(--obb-primary-hover);
            --acp-brand-focus: var(--obb-accent-text);
            --acp-brand-soft: var(--obb-selected);
            --acp-brand-border: #dff2fe;
            --acp-danger: var(--obb-danger-fill);
            --acp-danger-soft: #fee8eb;
            --acp-danger-border: #f9c2cb;
            --acp-success: var(--obb-success-text);
            --acp-success-soft: #e6f9ef;
            --acp-success-border: #b6f2c7;
            --obb-border-outer: var(--obb-divider);
            --obb-border-inner: #edf2f7;
            --obb-tabletitle-text: var(--obb-text);
        }

        html {
            font-feature-settings: "ss01" on, "cv01" on;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body.acp-origin {
            background-color: var(--acp-bg);
            color: var(--acp-ink);
            font-family: 'Inter', 'SF Pro Display', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 13px;
            line-height: 1.5;
        }

        body.acp-origin a {
            text-decoration: none;
            transition: color 0.15s ease, background-color 0.15s ease, border-color 0.15s ease;
        }

        body.acp-origin a:hover {
            text-decoration: none;
        }

        .acp-mono {
            font-family: 'Source Code Pro', 'SFMono-Regular', Consolas, monospace;
            font-variant-numeric: tabular-nums;
        }

        .acp-num {
            font-variant-numeric: tabular-nums;
        }

        /* AstraBB V1 Sidebar Navigation Items */
        .acp-nav-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 7px 10px;
            border-radius: 5px;
            color: var(--acp-text-soft);
            font-size: 13px;
            font-weight: 450;
            position: relative;
        }

        .acp-nav-item:hover {
            background: var(--acp-bg);
            color: var(--acp-ink);
        }

        .acp-nav-item.is-active {
            background: var(--acp-brand-soft);
            color: var(--acp-brand);
            font-weight: 500;
        }

        .acp-nav-item.is-active svg {
            color: var(--acp-brand);
        }

        .acp-nav-item svg {
            width: 15px;
            height: 15px;
            color: #7d8ba4;
            flex-shrink: 0;
        }

        .acp-nav-item:hover svg {
            color: var(--acp-ink);
        }

        /* Collapsible ACP Sidebar Groups (Section 4, 8 & 9) */
        .acp-nav-group-toggle {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            padding: 4px 10px 5px;
            border: 0;
            border-radius: 4px;
            background: transparent;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--acp-text-soft);
            cursor: pointer;
            text-align: left;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .acp-nav-group-toggle:hover {
            color: var(--acp-ink);
            background: var(--acp-bg);
        }

        .acp-nav-group-toggle:focus-visible {
            outline: 2px solid var(--acp-brand);
            outline-offset: 1px;
        }

        .acp-nav-chevron {
            width: 12px;
            height: 12px;
            color: #7d8ba4;
            flex-shrink: 0;
            transition: transform 0.18s ease;
        }

        .acp-nav-group[data-collapsed="true"] .acp-nav-chevron {
            transform: rotate(-90deg);
        }

        .acp-nav-group-panel {
            display: grid;
            grid-template-rows: 1fr;
            transition: grid-template-rows 0.18s ease, opacity 0.18s ease;
            opacity: 1;
        }

        .acp-nav-group[data-collapsed="true"] .acp-nav-group-panel {
            grid-template-rows: 0fr;
            opacity: 0;
            pointer-events: none;
        }

        .acp-nav-group-inner {
            overflow: hidden;
            min-height: 0;
        }

        @media (prefers-reduced-motion: reduce) {
            .acp-nav-group-toggle,
            .acp-nav-chevron,
            .acp-nav-group-panel {
                transition: none !important;
            }
        }

        /* Unified AstraBB UI-Styleguide 1.0 ACP Button System (M = 36px default, S = 32px in table cells) */
        .acp-btn-primary,
        .acp-btn-secondary,
        body.acp-origin .obb-btn,
        body.acp-origin .obb-btn-danger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 36px;
            padding: 7px 14px;
            border-radius: var(--obb-radius-control);
            font-family: 'Inter', 'SF Pro Display', -apple-system, BlinkMacSystemFont, sans-serif;
            font-size: 13.5px;
            font-weight: 500;
            line-height: 20px;
            letter-spacing: -0.005em;
            text-transform: none;
            box-sizing: border-box;
            box-shadow: none !important;
            cursor: pointer;
            white-space: nowrap;
            vertical-align: middle;
            transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease;
        }

        .acp-btn-primary:focus-visible,
        .acp-btn-secondary:focus-visible,
        body.acp-origin .obb-btn:focus-visible,
        body.acp-origin .obb-btn-danger:focus-visible,
        body.acp-origin .obb-input:focus-visible {
            outline: 2px solid var(--obb-accent-text);
            outline-offset: 2px;
        }

        .acp-btn-primary {
            padding: 0 16px;
            background: var(--acp-brand);
            color: #ffffff !important;
            border: 1px solid var(--acp-brand);
        }

        .acp-btn-primary:hover {
            background: var(--acp-brand-hover);
            border-color: var(--acp-brand-hover);
        }

        .acp-btn-secondary {
            background: #ffffff;
            color: var(--acp-ink) !important;
            border: 1px solid var(--acp-border-strong);
        }

        .acp-btn-secondary:hover {
            background: var(--acp-brand-soft);
            border-color: var(--acp-brand);
            color: var(--acp-brand) !important;
        }

        /* Crisp AstraBB V1 Dashboard Styling for ALL ACP Tables, Forms, Inputs & Buttons (Zero resting drop-shadows!) */
        body.acp-origin .obb-table {
            width: 100%;
            background: #ffffff;
            border: 1px solid var(--acp-border);
            border-radius: 6px;
            border-collapse: separate;
            border-spacing: 0;
            box-shadow: none !important;
            overflow: hidden;
        }

        body.acp-origin .obb-table th,
        body.acp-origin .obb-table td {
            border-color: #edf2f7;
            border-left-width: 0;
            border-right-width: 0;
        }

        body.acp-origin .obb-tabletitle {
            background: #f8fafd !important;
            color: var(--acp-ink) !important;
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        body.acp-origin .obb-tabletitle th,
        body.acp-origin .obb-tabletitle td {
            padding: 11px 16px;
            border-bottom: 1px solid var(--acp-border);
        }

        body.acp-origin .obb-tablecat {
            background: var(--acp-brand-soft) !important;
            color: var(--acp-brand) !important;
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: 0.02em;
        }

        /* Sticky right action column helper for wide responsive ACP tables */
        body.acp-origin .acp-sticky-actions {
            position: sticky;
            right: 0;
            background: #ffffff;
            box-shadow: -8px 0 12px -10px rgba(6, 27, 49, 0.16);
        }
        body.acp-origin thead .acp-sticky-actions {
            background: #f8fafd;
        }
        body.acp-origin tbody tr:hover .acp-sticky-actions {
            background: #f8fafd;
        }

        body.acp-origin .obb-tablecat th,
        body.acp-origin .obb-tablecat td {
            padding: 8px 16px;
            border-bottom: 1px solid var(--acp-brand-border);
        }

        body.acp-origin .obb-tablea {
            background: #ffffff;
        }

        body.acp-origin .obb-tableb {
            background: #fcfdff;
        }

        body.acp-origin .obb-tablea td,
        body.acp-origin .obb-tableb td {
            padding: 11px 16px;
            border-bottom: 1px solid #edf2f7;
        }

        body.acp-origin tbody tr:last-child td {
            border-bottom-width: 0;
        }

        body.acp-origin tbody tr.obb-tablea:hover,
        body.acp-origin tbody tr.obb-tableb:hover {
            background: #f8fafd;
        }

        body.acp-origin .obb-surface {
            background: #ffffff;
            border: 1px solid var(--acp-border);
            border-radius: 6px;
            box-shadow: none !important;
        }

        body.acp-origin .obb-btn {
            background: #ffffff !important;
            color: var(--acp-ink) !important;
            border: 1px solid var(--acp-border-strong);
        }

        body.acp-origin .obb-btn:hover {
            background: var(--acp-brand-soft) !important;
            border-color: var(--acp-brand) !important;
            color: var(--acp-brand) !important;
        }

        /* Primary form submit buttons in form footers get AstraBB V1 Electric Blurple */
        body.acp-origin td.text-center > button[type="submit"].obb-btn,
        body.acp-origin .acp-form-actions button[type="submit"].obb-btn {
            background: var(--acp-brand) !important;
            border-color: var(--acp-brand) !important;
            color: #ffffff !important;
            padding: 0 18px;
        }

        body.acp-origin td.text-center > button[type="submit"].obb-btn:hover,
        body.acp-origin .acp-form-actions button[type="submit"].obb-btn:hover {
            background: var(--acp-brand-hover) !important;
            border-color: var(--acp-brand-hover) !important;
            color: #ffffff !important;
        }

        body.acp-origin .obb-btn-danger {
            background: var(--acp-danger-soft) !important;
            color: var(--acp-danger) !important;
            border: 1px solid var(--acp-danger-border);
        }

        body.acp-origin .obb-btn-danger:hover {
            background: var(--acp-danger) !important;
            border-color: var(--acp-danger) !important;
            color: #ffffff !important;
        }

        /* Uniform compact S (32px) height for inline action buttons inside ACP data tables */
        body.acp-origin table td .obb-btn,
        body.acp-origin table td .obb-btn-danger,
        body.acp-origin table td .acp-btn-primary,
        body.acp-origin table td .acp-btn-secondary {
            min-height: 32px;
            padding: 5px 12px;
            font-size: 13px;
            line-height: 18px;
        }

        body.acp-origin .obb-input {
            border: 1px solid var(--obb-control-edge);
            border-radius: var(--obb-radius-control);
            min-height: 36px;
            padding: 6px 12px;
            font-size: 14px;
            font-family: inherit;
            background: #ffffff;
            color: var(--acp-ink);
            box-shadow: none;
            transition: border-color 140ms ease, box-shadow 140ms ease;
        }

        body.acp-origin .obb-input:focus {
            outline: none;
            border-color: var(--acp-brand-focus);
            box-shadow: 0 0 0 3px rgba(99, 91, 255, 0.14);
        }

        body.acp-origin input[type="checkbox"],
        body.acp-origin input[type="radio"] {
            accent-color: var(--acp-brand);
        }

        body.acp-origin code {
            font-family: 'Source Code Pro', Consolas, monospace;
            font-size: 11px;
            padding: 1px 5px;
            border-radius: 3px;
            background: #f8fafd;
            border: 1px solid #e5edf5;
            color: #273951;
        }

        /* AstraBB V1 Switch Toggle for ACP Settings */
        .acp-switch {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            user-select: none;
        }

        .acp-switch input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }

        .acp-switch-track {
            width: 38px;
            height: 21px;
            border-radius: 999px;
            background: #d4dee9;
            position: relative;
            transition: background-color 0.18s ease;
            flex-shrink: 0;
        }

        .acp-switch-track::after {
            content: '';
            position: absolute;
            top: 2.5px;
            left: 2.5px;
            width: 16px;
            height: 16px;
            border-radius: 999px;
            background: #ffffff;
            transition: transform 0.18s ease;
        }

        .acp-switch input:checked + .acp-switch-track {
            background: var(--acp-brand);
        }

        .acp-switch input:checked + .acp-switch-track::after {
            transform: translateX(17px);
        }

        .acp-switch input:focus-visible + .acp-switch-track {
            box-shadow: 0 0 0 3px rgba(99, 91, 255, 0.2);
        }
    </style>
</head>
<body class="acp-origin min-h-screen flex">

    {{-- Mobile Drawer Backdrop --}}
    <div
        id="acp-drawer-backdrop"
        class="fixed inset-0 z-30 bg-[#061b31]/40 backdrop-blur-[1px] hidden md:hidden transition-opacity duration-150"
        aria-hidden="true"
    ></div>

    {{-- Left AstraBB V1 Dashboard Sidebar (Desktop sticky, Mobile accessible drawer) --}}
    <aside id="acp-sidebar" class="hidden md:flex md:flex-col w-[256px] max-w-[85vw] shrink-0 bg-white border-r border-[#e5edf5] min-h-screen sticky top-0 h-screen" aria-label="ACP-Seitenleiste">
        {{-- Brand Header --}}
        <div class="h-[60px] px-4 border-b border-[#e5edf5] flex items-center justify-between gap-2 shrink-0">
            <a href="{{ route('acp.dashboard') }}" class="flex items-center gap-2.5 min-w-0 group" title="{{ $boardTitle }} ACP">
                @include('partials.astrabb-logo-svg', ['logoHeight' => 26])
            </a>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="px-1.5 py-0.5 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[#0069a8] text-[10px] font-semibold uppercase tracking-wide shrink-0">
                    ACP
                </span>
                <button
                    type="button"
                    id="acp-drawer-close"
                    class="md:hidden w-8 h-8 rounded-[5px] bg-[#f8fafd] hover:bg-[#f0f9ff] border border-[#e5edf5] text-[#50617a] hover:text-[#061b31] flex items-center justify-center cursor-pointer"
                    aria-label="Menü schließen"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Scrollable Collapsible Navigation Groups (Central AcpNavigation Registry) --}}
        <nav id="acp-sidebar-nav" class="flex-1 overflow-y-auto px-3 py-3 space-y-3.5" aria-label="ACP-Navigation" data-acp-user-id="{{ $acpUser?->id ?? 0 }}">
            @foreach ($acpNavGroups as $groupIndex => $group)
                @php
                    $panelId = 'acp-nav-group-'.$group['key'];
                @endphp
                <div
                    class="acp-nav-group {{ $groupIndex > 0 ? 'pt-3 border-t border-dashed border-[#e5edf5]' : '' }}"
                    data-acp-nav-group="{{ $group['key'] }}"
                    data-has-active="{{ $group['has_active'] ? 'true' : 'false' }}"
                    data-collapsed="false"
                >
                    <button
                        type="button"
                        class="acp-nav-group-toggle"
                        aria-expanded="true"
                        aria-controls="{{ $panelId }}"
                        data-acp-group-toggle
                    >
                        <span class="truncate">{{ $group['label'] }}</span>
                        <svg class="acp-nav-chevron" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4.2 6.2L8 10L11.8 6.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>

                    <div id="{{ $panelId }}" class="acp-nav-group-panel">
                        <div class="acp-nav-group-inner space-y-0.5 pt-0.5">
                            @foreach ($group['items'] as $item)
                                <a
                                    href="{{ $item['url'] }}"
                                    class="acp-nav-item {{ $item['active'] ? 'is-active' : '' }}"
                                    @if ($item['active']) aria-current="page" @endif
                                    title="{{ $item['label'] }}"
                                >
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        {!! \App\Support\AcpNavigation::iconSvg($item['icon']) !!}
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                    @if ($item['counter'] !== null)
                                        @if ($item['counter_variant'] === 'danger')
                                            <span class="px-1.5 py-0.5 rounded-full bg-[#fee8eb] border border-[#f9c2cb] text-[#be123c] acp-num text-[10.5px] font-semibold leading-none shrink-0">{{ $item['counter'] }}</span>
                                        @else
                                            <span class="px-1.5 py-0.5 rounded-full bg-[#f0f9ff] border border-[#bae6fd] text-[#0069a8] acp-num text-[10.5px] font-semibold leading-none shrink-0">{{ $item['counter'] }}</span>
                                        @endif
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </nav>

        {{-- Sidebar Footer: Logged-in Admin --}}
        <div class="p-3 border-t border-dashed border-[#e5edf5] bg-[#fcfdff] shrink-0">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <x-avatar :user="$acpUser" size="sm" />
                    <div class="min-w-0">
                        <div class="text-[12.5px] font-semibold text-[#061b31] truncate leading-tight">{{ $acpUser->name }}</div>
                        <div class="text-[10.5px] text-[#64748d] truncate">{{ $acpUser->group?->title ?? 'Administrator' }}</div>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="w-7 h-7 rounded-[4px] bg-white hover:bg-[#fee8eb] border border-[#e5edf5] hover:border-[#f9c2cb] text-[#64748d] hover:text-[#d8351e] flex items-center justify-center cursor-pointer" title="Abmelden" aria-label="Abmelden">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 3H3.5V13H6M10 5L13 8L10 11M13 8H6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Right Main Workspace --}}
    <div class="flex-1 min-w-0 flex flex-col">
        {{-- Sticky AstraBB V1 Topbar (Single H1 per page, zero truncation at 390px, accessible mobile drawer trigger) --}}
        <header class="sticky top-0 z-20 min-h-[60px] bg-white/95 backdrop-blur-md border-b border-[#e5edf5] px-4 sm:px-8 py-2.5 sm:py-0 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center justify-between sm:justify-start gap-2.5 w-full sm:w-auto sm:min-w-0">
                <button
                    type="button"
                    id="acp-drawer-toggle"
                    aria-controls="acp-sidebar"
                    aria-expanded="false"
                    class="md:hidden inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 rounded-[5px] bg-[#f8fafd] hover:bg-[#f0f9ff] border border-[#dce4ef] text-[13px] font-medium text-[#061b31] cursor-pointer shrink-0"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
                    <span>Menü</span>
                </button>

                <div class="sm:hidden flex items-center gap-1.5 shrink-0">
                    <button
                        type="button"
                        data-open-command-palette
                        aria-label="ACP durchsuchen"
                        title="ACP durchsuchen"
                        class="inline-flex items-center justify-center w-9 h-9 rounded-[5px] bg-[#f8fafd] border border-[#dce4ef] text-[#51627A] cursor-pointer"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="9" r="6"/><path d="M13.8 13.8L17.5 17.5" stroke-linecap="round"/></svg>
                    </button>
                    <a href="{{ route('forum.index') }}" class="acp-btn-secondary !min-h-[36px] !py-1 !px-2.5 !text-[12.5px]" title="Zum Forum wechseln" aria-label="Zum Forum">
                        <span>Forum</span> <span aria-hidden="true">›</span>
                    </a>
                </div>
            </div>

            <h1 class="w-full sm:w-auto sm:flex-1 xl:flex-none text-[19px] sm:text-[20px] xl:text-[22px] leading-[26px] font-semibold tracking-[-0.015em] text-[#061b31] min-w-0 break-words">
                @yield('title', 'Admin Control Panel')
            </h1>

            {{-- Centered ACP Search Bar (full bar >= xl; compact icon button on sm..xl so long titles never crush search) --}}
            <div class="hidden xl:flex flex-1 justify-center min-w-[220px] px-2">
                <button
                    type="button"
                    data-open-command-palette
                    class="w-full max-w-[340px] inline-flex items-center justify-between gap-3 h-[36px] px-3.5 rounded-[5px] bg-[#f8fafd] hover:bg-[#f0f9ff] border border-[#e5edf5] hover:border-[#00a6f4]/40 text-[13px] text-[#51627A] hover:text-[#061b31] cursor-pointer transition-colors"
                    title="ACP durchsuchen (Strg+K)"
                >
                    <span class="inline-flex items-center gap-2 min-w-0">
                        <svg class="w-4 h-4 text-[#7d8ba4] shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="9" r="6"/><path d="M13.8 13.8L17.5 17.5" stroke-linecap="round"/></svg>
                        <span class="truncate">ACP durchsuchen …</span>
                    </span>
                    <kbd class="acp-kbd-shortcut inline-flex items-center px-1.5 py-0.5 rounded bg-white border border-[#e5edf5] text-[11px] font-medium text-[#64748d] shrink-0">Strg+K</kbd>
                </button>
            </div>

            <div class="hidden sm:flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    data-open-command-palette
                    aria-label="ACP durchsuchen (Strg+K)"
                    title="ACP durchsuchen (Strg+K)"
                    class="xl:hidden inline-flex items-center justify-center w-[34px] h-[34px] rounded-[5px] bg-[#f8fafd] hover:bg-[#f0f9ff] border border-[#e5edf5] text-[#51627A] hover:text-[#061b31] cursor-pointer shrink-0"
                >
                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="9" r="6"/><path d="M13.8 13.8L17.5 17.5" stroke-linecap="round"/></svg>
                </button>
                @if ($boardOffline)
                    <a href="{{ route('acp.settings', 'general') }}" class="inline-flex items-center gap-1.5 h-[34px] px-2.5 lg:px-3 rounded-[5px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#805100] text-[12px] font-medium whitespace-nowrap">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#e8a30b]" aria-hidden="true"></span>
                        Wartungsmodus
                    </a>
                @else
                    <span class="inline-flex items-center gap-1.5 h-[34px] px-2.5 lg:px-3 rounded-[5px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#08734d] text-[12px] font-medium whitespace-nowrap">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]" aria-hidden="true"></span>
                        <span class="hidden lg:inline">Forum online</span>
                        <span class="lg:hidden">Online</span>
                    </span>
                @endif

                <a href="{{ route('forum.index') }}" class="acp-btn-secondary !min-h-[34px] !h-[34px] !px-3 !text-[12.5px] whitespace-nowrap">
                    Zum Forum <span>›</span>
                </a>
            </div>
        </header>

        {{-- Content Area --}}
        <main class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-8 py-6 space-y-5">
            @if ($errors->any())
                <x-alert variant="danger" title="Bitte prüfen">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            @yield('content')
        </main>
    </div>
    @if (session('status'))
        <div
            id="acp-status-toast"
            class="fixed bottom-5 right-5 z-50 max-w-sm rounded-[6px] bg-[#061b31] text-white px-4 py-2.5 text-[12.5px] font-medium flex items-center gap-2.5 border border-white/10 transition-opacity duration-300"
            style="box-shadow: 0 12px 30px rgba(6, 27, 49, 0.22);"
        >
            <svg class="w-4 h-4 text-[#00d68f] shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><path d="M3.2 8.4L6.4 11.4L12.8 4.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span class="leading-snug">{{ session('status') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="ml-1 text-white/55 hover:text-white bg-transparent border-0 p-0 cursor-pointer text-[12px]" aria-label="Schließen">✕</button>
        </div>
        <script>setTimeout(function(){ var t = document.getElementById('acp-status-toast'); if (t) { t.style.opacity = '0'; setTimeout(function(){ t.remove(); }, 320); } }, 3500);</script>
    @endif
    <script>
        (function(){
            var isMac = /Mac|iPhone|iPad|iPod/i.test(navigator.platform || navigator.userAgent || '');
            document.querySelectorAll('.acp-kbd-shortcut').forEach(function(el){ el.textContent = isMac ? '⌘K' : 'Strg+K'; });

            // Collapsible ACP Sidebar Groups with per-admin persistence (Section 4)
            var nav = document.getElementById('acp-sidebar-nav');
            if (!nav) return;
            var storageKey = 'astrabb_acp_nav_collapsed_u' + (nav.getAttribute('data-acp-user-id') || '0');
            var saved = {};
            try {
                saved = JSON.parse(localStorage.getItem(storageKey) || '{}') || {};
            } catch (e) {
                saved = {};
            }

            function setGroupState(groupEl, collapsed, persist) {
                var key = groupEl.getAttribute('data-acp-nav-group');
                var btn = groupEl.querySelector('[data-acp-group-toggle]');
                groupEl.setAttribute('data-collapsed', collapsed ? 'true' : 'false');
                if (btn) btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                if (persist && key) {
                    saved[key] = !!collapsed;
                    try { localStorage.setItem(storageKey, JSON.stringify(saved)); } catch (e) {}
                }
            }

            nav.querySelectorAll('[data-acp-nav-group]').forEach(function(groupEl) {
                var key = groupEl.getAttribute('data-acp-nav-group');
                var hasActive = groupEl.getAttribute('data-has-active') === 'true';
                // Active group is always expanded so the active page is never hidden
                var shouldCollapse = hasActive ? false : Boolean(saved[key]);
                setGroupState(groupEl, shouldCollapse, false);

                var btn = groupEl.querySelector('[data-acp-group-toggle]');
                if (btn) {
                    btn.addEventListener('click', function() {
                        var isNowCollapsed = groupEl.getAttribute('data-collapsed') === 'true';
                        setGroupState(groupEl, !isNowCollapsed, true);
                    });
                }
            });

            // Accessible Mobile Sidebar Drawer (backdrop, Escape, focus management)
            var sidebar = document.getElementById('acp-sidebar');
            var backdrop = document.getElementById('acp-drawer-backdrop');
            var toggleBtn = document.getElementById('acp-drawer-toggle');
            var closeBtn = document.getElementById('acp-drawer-close');

            function setDrawerOpen(open) {
                if (!sidebar || !backdrop || !toggleBtn) return;
                if (open) {
                    sidebar.classList.remove('hidden');
                    sidebar.classList.add('flex', 'flex-col', 'fixed', 'inset-y-0', 'left-0', 'z-40', 'shadow-xl');
                    backdrop.classList.remove('hidden');
                    toggleBtn.setAttribute('aria-expanded', 'true');
                    if (closeBtn) {
                        setTimeout(function() { closeBtn.focus(); }, 20);
                    }
                } else {
                    sidebar.classList.add('hidden');
                    sidebar.classList.remove('flex', 'flex-col', 'fixed', 'inset-y-0', 'left-0', 'z-40', 'shadow-xl');
                    backdrop.classList.add('hidden');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                }
            }

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function() {
                    var isOpen = toggleBtn.getAttribute('aria-expanded') === 'true';
                    setDrawerOpen(!isOpen);
                });
            }
            if (closeBtn) {
                closeBtn.addEventListener('click', function() {
                    setDrawerOpen(false);
                    if (toggleBtn) toggleBtn.focus();
                });
            }
            if (backdrop) {
                backdrop.addEventListener('click', function() {
                    setDrawerOpen(false);
                    if (toggleBtn) toggleBtn.focus();
                });
            }
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && toggleBtn && toggleBtn.getAttribute('aria-expanded') === 'true') {
                    e.preventDefault();
                    setDrawerOpen(false);
                    toggleBtn.focus();
                }
            });

            // Double-submit guard & opt-in unsaved-changes guard for complex ACP forms
            var dirtyForms = new Set();
            document.querySelectorAll('form[method="POST"], form[method="post"]').forEach(function(form) {
                if (form.hasAttribute('data-unsaved-guard')) {
                    form.addEventListener('input', function() { dirtyForms.add(form); }, { passive: true });
                    form.addEventListener('change', function() { dirtyForms.add(form); }, { passive: true });
                }
                form.addEventListener('submit', function() {
                    dirtyForms.delete(form);
                    if (form.dataset.acpSubmitting === '1') {
                        return false;
                    }
                    form.dataset.acpSubmitting = '1';
                    setTimeout(function() { delete form.dataset.acpSubmitting; }, 4000);
                });
            });
            window.addEventListener('beforeunload', function(e) {
                if (dirtyForms.size > 0) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        })();
    </script>
    @include('partials.command-palette', ['cmdScope' => 'acp'])
    <script>
    (function () {
        var activePanel = null;
        var activeTrigger = null;

        function closeAcpMenu(restoreFocus) {
            if (activePanel) activePanel.classList.add('hidden');
            if (activeTrigger) {
                activeTrigger.setAttribute('aria-expanded', 'false');
                if (restoreFocus) activeTrigger.focus();
            }
            activePanel = null;
            activeTrigger = null;
        }
        window.acpCloseActionMenu = closeAcpMenu;

        document.addEventListener('click', function (e) {
            var trigger = e.target.closest('[data-acp-menu-trigger]');
            if (trigger) {
                e.stopPropagation();
                var wrap = trigger.closest('[data-acp-menu-wrap]');
                var panel = wrap ? wrap.querySelector('[data-acp-menu-panel]') : null;
                if (!panel) return;
                if (activePanel === panel) {
                    closeAcpMenu(false);
                    return;
                }
                closeAcpMenu(false);
                panel.classList.remove('hidden');
                var rect = trigger.getBoundingClientRect();
                var mw = panel.offsetWidth || 192;
                var mh = panel.offsetHeight || 160;
                var left = Math.max(8, Math.min(rect.right - mw, window.innerWidth - mw - 8));
                var top = (rect.bottom + mh + 8 > window.innerHeight) ? Math.max(8, rect.top - mh - 4) : (rect.bottom + 4);
                panel.style.left = left + 'px';
                panel.style.top = top + 'px';
                trigger.setAttribute('aria-expanded', 'true');
                activePanel = panel;
                activeTrigger = trigger;
                return;
            }
            if (activePanel && !activePanel.contains(e.target)) {
                closeAcpMenu(false);
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && activePanel) closeAcpMenu(true);
        });
        window.addEventListener('scroll', function () {
            if (activePanel) closeAcpMenu(false);
        }, true);
    })();
    </script>
</body>
</html>
