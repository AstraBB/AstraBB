@extends('layouts.astra')

@php
    $seoTitle = ($page?->seo_title ?: $pageTitle).' – '.($obbSettings['board_title'] ?? 'AstraBB Community');
    $layoutMode = $page?->layout ?? 'standard';
    $widthClass = match ($layoutMode) {
        'reading' => 'max-w-[75ch] mx-auto',
        'full' => 'max-w-none',
        default => 'max-w-4xl',
    };
    $showTitle = $page ? (bool) ($page->show_title ?? true) : true;
    $showSubtitle = $page ? (bool) ($page->show_subtitle ?? true) : true;
    $showBreadcrumbs = $page ? (bool) ($page->show_breadcrumbs ?? true) : true;
    $showCover = $page && ($page->show_cover_image ?? true) && $page->coverImage;
    $showToc = $page && ($page->show_toc ?? false) && ! empty($tocItems ?? []);
    $showUpdatedAt = $page ? (bool) ($page->show_updated_at ?? true) : true;
    $finalHtml = $renderedHtml ?? \App\Support\BbCode::render((string) $content);
    $effectiveSubtitle = trim((string) ($pageSubtitle ?? '')) !== '' ? trim((string) $pageSubtitle) : null;
@endphp

@section('title', $seoTitle)

@section('head_meta')
    @if ($page?->meta_description)
        <meta name="description" content="{{ $page->meta_description }}">
        <meta property="og:description" content="{{ $page->meta_description }}">
    @endif
    <meta property="og:title" content="{{ $page?->seo_title ?: $pageTitle }}">
    <meta property="og:type" content="article">
    @if ($page?->ogImage)
        <meta property="og:image" content="{{ $page->ogImage->absoluteUrl() }}">
    @elseif ($page?->coverImage)
        <meta property="og:image" content="{{ $page->coverImage->absoluteUrl() }}">
    @endif
    @if ($page)
        <link rel="canonical" href="{{ $page->canonical_url ?: $page->publicUrl() }}">
    @endif
    @if ($page && ! ($page->is_indexable ?? true))
        <meta name="robots" content="noindex, nofollow">
    @endif
@endsection

@section('ov1_fullbleed')
    {{-- Authenticated Preview Banner (Desktop/Mobile + Style Switcher) --}}
    @if (! empty($isPreview))
        <div class="mb-4 rounded-[8px] bg-[#061b31] text-white px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-[12.5px]">
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-[#00bcff] text-[#061b31] font-semibold text-[11px] uppercase">Vorschau</span>
                <span>{{ ! empty($isDraftPreview) ? 'Aktueller Entwurf (nicht öffentlich)' : 'Seitenansicht' }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="document.getElementById('cms-preview-frame').style.maxWidth='100%'" class="px-2.5 py-1 rounded bg-white/10 hover:bg-white/20">Desktop</button>
                <button type="button" onclick="document.getElementById('cms-preview-frame').style.maxWidth='390px'" class="px-2.5 py-1 rounded bg-white/10 hover:bg-white/20">Mobil (390px)</button>
                @if (isset($page) && $page)
                    <a href="{{ route('acp.pages.edit', $page) }}" class="px-2.5 py-1 rounded bg-[#00a6f4] text-white font-medium">Zurück zum Editor</a>
                @endif
            </div>
        </div>
    @endif

    <div id="cms-preview-frame" class="mx-auto transition-all">
        @if ($showTitle)
            <x-page-header
                :title="$pageTitle"
                :subtitle="$showSubtitle ? $effectiveSubtitle : null"
                :showBreadcrumb="$showBreadcrumbs"
            >
                <x-slot:actions>
                    @if (isset($page) && $page !== null && auth()->user()?->canPermission('admin.pages.edit'))
                        <a href="{{ route('acp.pages.edit', $page) }}" class="ov1-btn-secondary ov1-btn-sm">Im ACP bearbeiten</a>
                    @endif
                </x-slot:actions>
            </x-page-header>
        @elseif ($showBreadcrumbs)
            <div class="px-1 pt-2 pb-3">
                <x-breadcrumb />
            </div>
        @endif

        <article class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
            @if ($showCover)
                <div class="w-full max-h-[340px] overflow-hidden border-b border-[#e5edf5]">
                    <img src="{{ $page->coverImage->url() }}" alt="{{ $page->coverImage->alt_text ?: $pageTitle }}" class="w-full h-full object-cover">
                </div>
            @endif

            <div class="p-6 sm:p-8">
                @if (isset($page) && $page !== null && ($showUpdatedAt || ! $page->isPublishedStatus()))
                    <div class="pb-4 mb-5 border-b border-dashed border-[#e5edf5] flex flex-wrap items-center justify-between gap-2 text-[12.5px] text-[#64748d]">
                        @if ($showUpdatedAt)
                            <span>Zuletzt aktualisiert: {!! \App\Support\HumanDate::html($page->updated_at, false) !!}</span>
                        @endif
                        @if (! $page->isPublishedStatus())
                            <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] text-[#8a5200] text-[11px] font-semibold">{{ $page->statusLabel() }} (nur für Berechtigte sichtbar)</span>
                        @endif
                    </div>
                @endif

                <div class="grid grid-cols-1 {{ $showToc ? 'lg:grid-cols-12 gap-8' : '' }}">
                    @if ($showToc)
                        <aside class="lg:col-span-3 lg:order-2">
                            <div class="sticky top-[var(--ov1-header-offset,96px)] rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] p-4">
                                <div class="text-[12px] font-semibold uppercase tracking-wide text-[#50617a] mb-2">Inhaltsverzeichnis</div>
                                <nav class="space-y-1.5 text-[12.5px]">
                                    @foreach ($tocItems as $tItem)
                                        <a href="#{{ $tItem['id'] }}" class="block text-[#0069a8] hover:underline {{ $tItem['level'] === 3 ? 'pl-3' : ($tItem['level'] === 4 ? 'pl-6' : '') }}">
                                            {{ $tItem['text'] }}
                                        </a>
                                    @endforeach
                                </nav>
                            </div>
                        </aside>
                    @endif

                    <div class="{{ $showToc ? 'lg:col-span-9 lg:order-1' : '' }} {{ $widthClass }} cms-prose text-[15.5px] text-[#1e293b] leading-[1.72] break-words">
                        {!! $finalHtml !!}
                    </div>
                </div>
            </div>
        </article>
    </div>
@endsection

@section('content')
    <div class="rounded-[6px] bg-white border border-[#e5edf5] p-6 {{ $widthClass }}">
        @if ($showBreadcrumbs)
            <div class="mb-3">
                <x-breadcrumb />
            </div>
        @endif
        @if ($showTitle)
            <h1 class="text-[22px] font-semibold mb-2">{{ $pageTitle }}</h1>
        @endif
        @if ($showSubtitle && $effectiveSubtitle)
            <p class="text-[14px] text-[#50617a] mb-4">{{ $effectiveSubtitle }}</p>
        @endif
        <div class="cms-prose text-[15px] leading-relaxed">{!! $finalHtml !!}</div>
    </div>
@endsection
