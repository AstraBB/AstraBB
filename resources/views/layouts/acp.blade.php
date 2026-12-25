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
        $openReportsCount = \App\Models\PostReport::where('status', 'open')->count();
        $warningsModuleEnabled = \App\Models\Setting::featureEnabled('feature_warnings');
        $activeWarningsCount = $warningsModuleEnabled && \Illuminate\Support\Facades\Schema::hasTable('user_warnings')
            ? \App\Models\UserWarning::query()->active()->count()
            : 0;
        $currentSettingsSection = request()->routeIs('acp.settings*')
            ? (request()->route('section') ?? 'general')
            : null;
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

        /* Unified AstraBB UI-Styleguide 1.0 ACP Button System (M = 38px default, S = 32px in table cells) */
        .acp-btn-primary,
        .acp-btn-secondary,
        body.acp-origin .obb-btn,
        body.acp-origin .obb-btn-danger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 38px;
            padding: 8px 16px;
            border-radius: var(--obb-radius-control);
            font-family: 'Inter', 'SF Pro Display', -apple-system, BlinkMacSystemFont, sans-serif;
            font-size: 14px;
            font-weight: 500;
            line-height: 20px;
            letter-spacing: -0.005em;
            text-transform: none;
            box-sizing: border-box;
            box-shadow: none !important;
            cursor: pointer;
            white-space: nowrap;
            vertical-align: middle;
            transition: background-color 120ms ease, border-color 120ms ease, color 120ms ease;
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
            font-family: 'Source Code Pro', Consolas, monospace;
            font-size: 10.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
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
            min-height: 38px;
            padding: 7px 12px;
            font-size: 14px;
            font-family: inherit;
            background: #ffffff;
            color: var(--acp-ink);
            box-shadow: none;
            transition: border-color 120ms ease, box-shadow 120ms ease;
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

    {{-- Left AstraBB V1 Dashboard Sidebar --}}
    <aside id="acp-sidebar" class="hidden md:flex md:flex-col w-[256px] shrink-0 bg-white border-r border-[#e5edf5] min-h-screen sticky top-0 h-screen">
        {{-- Brand Header --}}
        <div class="h-[60px] px-4 border-b border-[#e5edf5] flex items-center justify-between gap-2 shrink-0">
            <a href="{{ route('acp.dashboard') }}" class="flex items-center gap-2.5 min-w-0 group" title="{{ $boardTitle }} ACP">
                @include('partials.astrabb-logo-svg', ['logoHeight' => 26])
            </a>
            <span class="px-1.5 py-0.5 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] acp-mono text-[9.5px] font-semibold uppercase shrink-0">
                ACP
            </span>
        </div>

        {{-- Scrollable Navigation Groups --}}
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
            {{-- Group 1: Übersicht --}}
            <div class="space-y-0.5">
                <div class="px-2.5 pb-1 acp-mono text-[10px] font-semibold uppercase tracking-[0.07em] text-[#7d8ba4]">Übersicht</div>
                <a href="{{ route('acp.dashboard') }}" class="acp-nav-item {{ request()->routeIs('acp.dashboard') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2.5 7.2L8 2.5L13.5 7.2V13.2H9.8V9.5H6.2V13.2H2.5V7.2Z" stroke-linejoin="round"/></svg>
                        <span class="truncate">Dashboard</span>
                    </span>
                </a>
                <a href="{{ route('acp.reports') }}" class="acp-nav-item {{ request()->routeIs('acp.reports*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3.5 2.5V13.5M3.5 3.5H12L10.5 6.5L12 9.5H3.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span class="truncate">Meldungen</span>
                    </span>
                    @if ($openReportsCount > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-[#fee8eb] border border-[#f9c2cb] text-[#be123c] acp-mono text-[10px] font-semibold leading-none">{{ $openReportsCount }}</span>
                    @endif
                </a>
                @if ($warningsModuleEnabled)
                    <a href="{{ route('acp.warnings.index') }}" class="acp-nav-item {{ request()->routeIs('acp.warnings.*') ? 'is-active' : '' }}">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8 2.5L13.8 12.8H2.2L8 2.5Z" stroke-linejoin="round"/><path d="M8 6.3V9.3M8 11.2H8.01" stroke-linecap="round"/></svg>
                            <span class="truncate">Verwarnungen</span>
                        </span>
                        @if ($activeWarningsCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] acp-mono text-[10px] font-semibold leading-none">{{ $activeWarningsCount }}</span>
                        @endif
                    </a>
                @endif
                <a href="{{ route('acp.audit-log') }}" class="acp-nav-item {{ request()->routeIs('acp.audit-log') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 4H13M3 8H13M3 12H9.5" stroke-linecap="round"/></svg>
                        <span class="truncate">Audit-Log</span>
                    </span>
                </a>
                <a href="{{ route('acp.trash.index') }}" class="acp-nav-item {{ request()->routeIs('acp.trash.*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 4.5H13M5.5 4.5V3H10.5V4.5M4.5 4.5L5.2 13H10.8L11.5 4.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span class="truncate">Papierkorb</span>
                    </span>
                </a>
            </div>

            {{-- Group 2: Inhalte & Navigation --}}
            @if ($acpUser?->canPermission('admin.pages.view') || $acpUser?->canPermission('admin.navigation.manage') || $acpUser?->canPermission('admin.media.view'))
                <div class="space-y-0.5 pt-4 border-t border-dashed border-[#e5edf5]">
                    <div class="px-2.5 pb-1 acp-mono text-[10px] font-semibold uppercase tracking-[0.07em] text-[#7d8ba4]">Inhalte &amp; Navigation</div>
                    @if ($acpUser?->canPermission('admin.pages.view'))
                        <a href="{{ route('acp.pages.index') }}" class="acp-nav-item {{ request()->routeIs('acp.pages.*') ? 'is-active' : '' }}">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 2.5H9.5L12.5 5.5V13.5H4V2.5Z" stroke-linejoin="round"/><path d="M9.5 2.5V5.5H12.5M6 8.2H10.5M6 10.7H9.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <span class="truncate">Seiten</span>
                            </span>
                        </a>
                    @endif
                    @if ($acpUser?->canPermission('admin.navigation.manage'))
                        <a href="{{ route('acp.navigation.index') }}" class="acp-nav-item {{ request()->routeIs('acp.navigation.*') ? 'is-active' : '' }}">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2.5 4H13.5M2.5 8H10.5M2.5 12H13.5" stroke-linecap="round"/></svg>
                                <span class="truncate">Navigation</span>
                            </span>
                        </a>
                    @endif
                    @if ($acpUser?->canPermission('admin.media.view'))
                        <a href="{{ route('acp.media.index') }}" class="acp-nav-item {{ request()->routeIs('acp.media.*') ? 'is-active' : '' }}">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2.2" y="3" width="11.6" height="10" rx="1.2"/><circle cx="5.8" cy="6.2" r="1"/><path d="M2.8 11.2L6.2 8.2L9 10.5L11.2 8.8L13.4 11" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <span class="truncate">Medienverwaltung</span>
                            </span>
                        </a>
                    @endif
                </div>
            @endif

            {{-- Group 3: Foren & Community --}}
            <div class="space-y-0.5 pt-4 border-t border-dashed border-[#e5edf5]">
                <div class="px-2.5 pb-1 acp-mono text-[10px] font-semibold uppercase tracking-[0.07em] text-[#7d8ba4]">Foren &amp; Community</div>
                <a href="{{ route('acp.boards.index') }}" class="acp-nav-item {{ request()->routeIs('acp.boards.*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2.5 4.2C2.5 3.54 3.04 3 3.7 3H6.5L8 4.5H12.3C12.96 4.5 13.5 5.04 13.5 5.7V11.8C13.5 12.46 12.96 13 12.3 13H3.7C3.04 13 2.5 12.46 2.5 11.8V4.2Z" stroke-linejoin="round"/></svg>
                        <span class="truncate">Foren verwalten</span>
                    </span>
                </a>
                <a href="{{ route('acp.portal.index') }}" class="acp-nav-item {{ request()->routeIs('acp.portal.*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2.2" y="2.8" width="11.6" height="10.4" rx="1.2"/><path d="M5.8 2.8V13.2M10.2 2.8V13.2" stroke-linecap="round"/></svg>
                        <span class="truncate">Portal-Editor</span>
                    </span>
                </a>
                <a href="{{ route('acp.profile-fields.index') }}" class="acp-nav-item {{ request()->routeIs('acp.profile-fields.*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2.5" y="3" width="11" height="10" rx="1.2"/><path d="M5 6.5H11M5 9.5H9" stroke-linecap="round"/></svg>
                        <span class="truncate">Profilfelder</span>
                    </span>
                </a>
                <a href="{{ route('acp.users.index') }}" class="acp-nav-item {{ request()->routeIs('acp.users.*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="8" cy="5.2" r="2.6"/><path d="M3.2 13.2C3.8 10.6 5.6 9.5 8 9.5C10.4 9.5 12.2 10.6 12.8 13.2" stroke-linecap="round"/></svg>
                        <span class="truncate">Benutzer</span>
                    </span>
                </a>
                <a href="{{ route('acp.groups.index') }}" class="acp-nav-item {{ request()->routeIs('acp.groups.*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8 2.2L13 4.2V7.8C13 10.9 10.9 13 8 14C5.1 13 3 10.9 3 7.8V4.2L8 2.2Z" stroke-linejoin="round"/></svg>
                        <span class="truncate">Benutzergruppen</span>
                    </span>
                </a>
                <a href="{{ route('acp.permissions.effective') }}" class="acp-nav-item {{ request()->routeIs('acp.permissions.*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="7.2" cy="7.2" r="4.5"/><path d="M10.7 10.7L13.6 13.6M5.5 7.2L6.8 8.5L9.1 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span class="truncate">Effektive Rechte</span>
                    </span>
                </a>
                <a href="{{ route('acp.ranks.index') }}" class="acp-nav-item {{ request()->routeIs('acp.ranks.*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8 2.4L9.6 5.6L13.2 6.1L10.6 8.6L11.2 12.2L8 10.5L4.8 12.2L5.4 8.6L2.8 6.1L6.4 5.6L8 2.4Z" stroke-linejoin="round"/></svg>
                        <span class="truncate">Benutzerränge</span>
                    </span>
                </a>
                @if (\App\Models\Setting::featureEnabled('feature_awards'))
                    <a href="{{ route('acp.awards.index') }}" class="acp-nav-item {{ request()->routeIs('acp.awards.*') ? 'is-active' : '' }}">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="8" cy="6.2" r="3.6"/><path d="M5.6 9.3L4.8 13.8L8 12.2L11.2 13.8L10.4 9.3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span class="truncate">Auszeichnungen</span>
                        </span>
                    </a>
                @endif
                <a href="{{ route('acp.mass-pm.index') }}" class="acp-nav-item {{ request()->routeIs('acp.mass-pm.*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2.2" y="3.5" width="11.6" height="9" rx="1.2"/><path d="M2.6 4.4L8 8.6L13.4 4.4" stroke-linejoin="round"/></svg>
                        <span class="truncate">Massen-PN &amp; Mail</span>
                    </span>
                </a>
            </div>

            {{-- Group 3: Design & Grafiken --}}
            <div class="space-y-0.5 pt-4 border-t border-dashed border-[#e5edf5]">
                <div class="px-2.5 pb-1 acp-mono text-[10px] font-semibold uppercase tracking-[0.07em] text-[#7d8ba4]">Design &amp; Grafiken</div>
                <a href="{{ route('acp.styles.index') }}" class="acp-nav-item {{ request()->routeIs('acp.styles.*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="8" cy="8" r="5.5"/><circle cx="6.2" cy="6.2" r="0.8" fill="currentColor"/><circle cx="9.8" cy="6.2" r="0.8" fill="currentColor"/><circle cx="6.2" cy="9.8" r="0.8" fill="currentColor"/></svg>
                        <span class="truncate">Styles</span>
                    </span>
                </a>
                <a href="{{ route('acp.smilies.index') }}" class="acp-nav-item {{ request()->routeIs('acp.smilies.*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="8" cy="8" r="5.5"/><path d="M5.7 9.6C6.3 10.6 7.1 11 8 11C8.9 11 9.7 10.6 10.3 9.6" stroke-linecap="round"/><circle cx="6.2" cy="6.6" r="0.7" fill="currentColor"/><circle cx="9.8" cy="6.6" r="0.7" fill="currentColor"/></svg>
                        <span class="truncate">Smilies</span>
                    </span>
                </a>
            </div>

            {{-- Group 4: Einstellungen --}}
            <div class="space-y-0.5 pt-4 border-t border-dashed border-[#e5edf5]">
                <div class="px-2.5 pb-1 acp-mono text-[10px] font-semibold uppercase tracking-[0.07em] text-[#7d8ba4]">Einstellungen</div>
                @foreach (\App\Models\Setting::acpSections() as $secKey => $secMeta)
                    <a href="{{ route('acp.settings', $secKey) }}" class="acp-nav-item {{ $currentSettingsSection === $secKey ? 'is-active' : '' }}">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2.5 4.5H13.5M2.5 8H13.5M2.5 11.5H13.5" stroke-linecap="round"/><circle cx="5.5" cy="4.5" r="1.3" fill="white"/><circle cx="10.5" cy="8" r="1.3" fill="white"/><circle cx="6.5" cy="11.5" r="1.3" fill="white"/></svg>
                            <span class="truncate">{{ $secMeta['title'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- Group 5: System --}}
            <div class="space-y-0.5 pt-4 border-t border-dashed border-[#e5edf5]">
                <div class="px-2.5 pb-1 acp-mono text-[10px] font-semibold uppercase tracking-[0.07em] text-[#7d8ba4]">System</div>
                @if ($acpUser?->canPermission('admin.updates'))
                    <a href="{{ route('acp.updates.index') }}" class="acp-nav-item {{ request()->routeIs('acp.updates.*') ? 'is-active' : '' }}">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8 2.5V9.5M5.2 6.8L8 9.6L10.8 6.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M3 12.8H13" stroke-linecap="round"/></svg>
                            <span class="truncate">Software-Updates</span>
                        </span>
                    </a>
                @endif
                <a href="{{ route('acp.maintenance') }}" class="acp-nav-item {{ request()->routeIs('acp.maintenance*') ? 'is-active' : '' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M10.5 3.2A3.2 3.2 0 0 0 7.1 7.6L3.2 11.5A1.2 1.2 0 0 0 4.9 13.2L8.8 9.3A3.2 3.2 0 0 0 12.8 5.5L10.8 7.5L8.9 5.6L10.5 3.2Z" stroke-linejoin="round"/></svg>
                        <span class="truncate">Wartung</span>
                    </span>
                </a>
            </div>
        </nav>

        {{-- Sidebar Footer: Logged-in Admin --}}
        <div class="p-3 border-t border-dashed border-[#e5edf5] bg-[#fcfdff] shrink-0">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    @if ($acpAvatar)
                        <img src="{{ $acpAvatar }}" alt="{{ $acpUser->name }}" class="w-8 h-8 rounded-full object-cover border border-[#e5edf5] shrink-0">
                    @else
                        <span class="w-8 h-8 rounded-full bg-[#00a6f4] text-white text-[11px] font-semibold flex items-center justify-center shrink-0">
                            {{ strtoupper(mb_substr($acpUser->name, 0, 1)) }}
                        </span>
                    @endif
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
        {{-- Sticky AstraBB V1 Topbar --}}
        <header class="sticky top-0 z-20 min-h-[60px] bg-white/95 backdrop-blur-md border-b border-[#e5edf5] px-4 sm:px-8 py-2.5 sm:py-0 flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center justify-between sm:justify-start gap-3 min-w-0">
                <button
                    type="button"
                    onclick="document.getElementById('acp-sidebar').classList.toggle('hidden'); document.getElementById('acp-sidebar').classList.toggle('fixed'); document.getElementById('acp-sidebar').classList.toggle('z-40'); document.getElementById('acp-sidebar').classList.toggle('left-0');"
                    class="md:hidden px-2.5 py-1.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] text-[12px] font-medium text-[#061b31] cursor-pointer shrink-0"
                >Menü</button>

                <h1 class="hidden sm:block text-[20px] lg:text-[22px] leading-[28px] font-semibold tracking-[-0.015em] text-[#061b31] truncate min-w-0">
                    @yield('title', 'Admin Control Panel')
                </h1>

                <div class="sm:hidden shrink-0">
                    <a href="{{ route('forum.index') }}" class="acp-btn-secondary !min-h-[32px] !py-1 !px-3 !text-[12.5px]">
                        Zum Forum <span>›</span>
                    </a>
                </div>
            </div>

            {{-- Mobile Page Title cleanly underneath Menu & Back link (Section 07 #5, 0px overflow at 320px) --}}
            <h1 class="sm:hidden text-[20px] leading-[26px] font-semibold tracking-[-0.015em] text-[#061b31] break-words">
                @yield('title', 'Admin Control Panel')
            </h1>

            {{-- Centered Wide ACP Search Bar --}}
            <div class="hidden sm:flex flex-1 justify-center min-w-0 px-2">
                <button
                    type="button"
                    data-open-command-palette
                    class="w-full max-w-[440px] inline-flex items-center justify-between gap-3 h-[36px] px-3.5 rounded-[6px] bg-[#f8fafd] hover:bg-[#f0f9ff] border border-[#e5edf5] hover:border-[#00a6f4]/40 text-[12.5px] text-[#64748d] hover:text-[#273951] cursor-pointer transition-colors"
                    title="Im ACP suchen (Strg + K)"
                >
                    <span class="inline-flex items-center gap-2 min-w-0">
                        <svg class="w-4 h-4 text-[#7d8ba4] shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="9" r="6"/><path d="M13.8 13.8L17.5 17.5" stroke-linecap="round"/></svg>
                        <span class="truncate">Im ACP suchen (Benutzer, Foren, Einstellungen)…</span>
                    </span>
                    <kbd class="acp-kbd-shortcut hidden lg:inline-flex items-center px-1.5 py-0.5 rounded bg-white border border-[#e5edf5] acp-mono text-[10px] text-[#7d8ba4] shrink-0">Strg+K</kbd>
                </button>
            </div>

            <div class="hidden sm:flex items-center gap-2.5 shrink-0">
                @if ($boardOffline)
                    <a href="{{ route('acp.settings', 'general') }}" class="inline-flex items-center gap-1.5 h-[34px] px-3 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] acp-mono text-[11px] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#e8a30b]"></span>
                        Wartungsmodus
                    </a>
                @else
                    <span class="inline-flex items-center gap-1.5 h-[34px] px-3 rounded-[4px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#046c3a] acp-mono text-[11px] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]"></span>
                        Forum online
                    </span>
                @endif

                <a href="{{ route('forum.index') }}" class="acp-btn-secondary !h-[34px] !px-3.5 !text-[12.5px]">
                    Zum Forum <span>›</span>
                </a>
            </div>
        </header>

        {{-- Content Area --}}
        <main class="flex-1 w-full max-w-[1440px] mx-auto px-5 sm:px-8 py-6 space-y-5">
            @if ($errors->any())
                <div class="rounded-[6px] bg-[#fee8eb] border border-[#f9c2cb] px-4 py-3 text-[12.5px] text-[#9f1239]">
                    <div class="acp-mono text-[10.5px] font-semibold uppercase tracking-wider mb-1">Bitte prüfen</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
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
        })();
    </script>
    @include('partials.command-palette', ['cmdScope' => 'acp'])
</body>
</html>
