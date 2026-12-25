@extends('layouts.astra')

@section('title', $pageTitle.' – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $eyebrow = in_array($page?->slug ?? '', ['faq', 'rules'], true) ? 'HILFE & SUPPORT' : 'INFORMATIONEN';
        $subtitle = match ($page?->slug ?? '') {
            'faq' => 'Antworten auf die wichtigsten Fragen rund um unser Forum.',
            'rules' => 'Gemeinsame Regeln für ein respektvolles Miteinander in der Community.',
            'impressum' => 'Rechtliche Angaben zum Betreiber dieser Community.',
            'datenschutz' => 'Informationen zur Verarbeitung deiner Daten im Forum.',
            default => null,
        };
    @endphp

    <x-page-header
        :title="$pageTitle"
        :subtitle="$subtitle"
    >
        <x-slot:actions>
            @if (isset($page) && $page !== null && auth()->user()?->canAccessAcp())
                <a href="{{ route('acp.pages.edit', $page) }}" class="ov1-btn-secondary ov1-btn-sm">Im ACP bearbeiten</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <article class="rounded-[8px] bg-white border border-[#e5edf5] p-6 sm:p-8">
        @if (isset($page) && $page !== null)
            <div class="pb-4 mb-5 border-b border-dashed border-[#e5edf5] flex flex-wrap items-center justify-between gap-2 text-[12.5px] text-[#64748d]">
                <span>Zuletzt aktualisiert: {!! \App\Support\HumanDate::html($page->updated_at, false) !!}</span>
                @if (! $page->is_published)
                    <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] text-[#8a5200] ov1-mono text-[11px] font-semibold">Entwurf (nur für Admins sichtbar)</span>
                @endif
            </div>
        @endif

        <div class="text-[15.5px] text-[#1e293b] leading-[1.72] max-w-4xl break-words">
            {!! \App\Support\BbCode::render($content) !!}
        </div>
    </article>
@endsection

@section('content')
    <div class="rounded-[6px] bg-white border border-[#e5edf5] p-6">
        <h1 class="text-[22px] font-semibold mb-4">{{ $pageTitle }}</h1>
        <div class="text-[15px] leading-relaxed">{!! \App\Support\BbCode::render($content) !!}</div>
    </div>
@endsection
