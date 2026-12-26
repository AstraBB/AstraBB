@extends('layouts.acp')

@section('title', 'FAQ – Einstellungen')

@section('content')
    <div class="space-y-5">
        {{-- Sub-Navigation Tabs --}}
        <div class="inline-flex items-center gap-1 p-1 rounded-[6px] bg-white border border-[#e5edf5]">
            <a href="{{ route('acp.faq.index') }}" class="px-3 py-1.5 rounded-[4px] text-[12.5px] font-medium text-[#51627a] hover:text-[#061b31]">Fragen</a>
            @if (auth()->user()?->canPermission('admin.faq.categories'))
                <a href="{{ route('acp.faq.categories') }}" class="px-3 py-1.5 rounded-[4px] text-[12.5px] font-medium text-[#51627a] hover:text-[#061b31]">Kategorien</a>
            @endif
            <a href="{{ route('acp.faq.settings') }}" class="px-3 py-1.5 rounded-[4px] text-[12.5px] font-semibold bg-[#f0f9ff] text-[#00a6f4]">Einstellungen</a>
        </div>

        <form method="POST" action="{{ route('acp.faq.settings.update') }}" class="rounded-[6px] bg-white border border-[#e5edf5] p-5 space-y-5 max-w-3xl">
            @csrf @method('PUT')

            <div class="space-y-4">
                <h2 class="text-[14px] font-semibold text-[#061b31]">Darstellung &amp; Verhalten</h2>

                <div>
                    <label for="faq_title" class="block text-[12px] font-medium text-[#51627a] mb-1">Seitentitel *</label>
                    <input id="faq_title" type="text" name="faq_title" value="{{ old('faq_title', $settings['faq_title']) }}" required maxlength="160" class="obb-input w-full">
                </div>

                <div>
                    <label for="faq_intro" class="block text-[12px] font-medium text-[#51627a] mb-1">Einleitungstext (optional)</label>
                    <textarea id="faq_intro" name="faq_intro" rows="2" maxlength="500" class="obb-input w-full">{{ old('faq_intro', $settings['faq_intro']) }}</textarea>
                </div>

                <div class="space-y-2.5 pt-1">
                    <label class="flex items-center gap-2.5 text-[13px] cursor-pointer">
                        <input type="checkbox" name="faq_show_search" value="1" @checked(old('faq_show_search', $settings['faq_show_search']))>
                        <span>Suchfeld „FAQ durchsuchen …“ anzeigen</span>
                    </label>

                    <label class="flex items-center gap-2.5 text-[13px] cursor-pointer">
                        <input type="checkbox" name="faq_show_categories" value="1" @checked(old('faq_show_categories', $settings['faq_show_categories']))>
                        <span>Kategorienavigation anzeigen</span>
                    </label>

                    <label class="flex items-center gap-2.5 text-[13px] cursor-pointer">
                        <input type="checkbox" name="faq_single_open" value="1" @checked(old('faq_single_open', $settings['faq_single_open']))>
                        <span>Nur eine Antwort gleichzeitig öffnen</span>
                    </label>

                    <label class="flex items-center gap-2.5 text-[13px] cursor-pointer">
                        <input type="checkbox" name="faq_hide_nav_when_empty" value="1" @checked(old('faq_hide_nav_when_empty', $settings['faq_hide_nav_when_empty']))>
                        <span>FAQ-Navigationslink im Forum ausblenden, wenn keine sichtbaren Fragen veröffentlicht sind</span>
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-dashed border-[#e5edf5] space-y-4">
                <div>
                    <h2 class="text-[14px] font-semibold text-[#061b31]">Optionaler Support-Hinweis unterhalb der FAQ</h2>
                    <p class="text-[12px] text-[#64748d] mt-0.5">Wird nur angezeigt, wenn ein gültiges Ziel gewählt ist.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="faq_support_type" class="block text-[12px] font-medium text-[#51627a] mb-1">Linkziel-Typ</label>
                        <select id="faq_support_type" name="faq_support_type" class="obb-input w-full" onchange="window.faqToggleSupportFields()">
                            <option value="none" @selected(old('faq_support_type', $settings['faq_support_type']) === 'none')>Kein Support-Hinweis</option>
                            <option value="board" @selected(old('faq_support_type', $settings['faq_support_type']) === 'board')>Forum / Kategorie</option>
                            <option value="page" @selected(old('faq_support_type', $settings['faq_support_type']) === 'page')>CMS-Seite</option>
                            <option value="url" @selected(old('faq_support_type', $settings['faq_support_type']) === 'url')>Eigene URL</option>
                        </select>
                    </div>

                    <div>
                        <label for="faq_support_label" class="block text-[12px] font-medium text-[#51627a] mb-1">Button-Beschriftung</label>
                        <input id="faq_support_label" type="text" name="faq_support_label" value="{{ old('faq_support_label', $settings['faq_support_label']) }}" maxlength="80" class="obb-input w-full" placeholder="Zum Support">
                    </div>
                </div>

                <div id="faq-support-board-wrap" class="{{ old('faq_support_type', $settings['faq_support_type']) === 'board' ? '' : 'hidden' }}">
                    <label class="block text-[12px] font-medium text-[#51627a] mb-1">Ziel-Forum / Kategorie</label>
                    <select name="faq_support_target_id" id="faq-support-board-select" class="obb-input w-full">
                        @foreach ($boards as $b)
                            <option value="{{ $b->id }}" @selected((int) old('faq_support_target_id', $settings['faq_support_target_id']) === $b->id)>{{ $b->is_category ? '[Kategorie] ' : '' }}{{ $b->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="faq-support-page-wrap" class="{{ old('faq_support_type', $settings['faq_support_type']) === 'page' ? '' : 'hidden' }}">
                    <label class="block text-[12px] font-medium text-[#51627a] mb-1">Ziel-CMS-Seite</label>
                    <select name="faq_support_target_id" id="faq-support-page-select" class="obb-input w-full">
                        @foreach ($pages as $p)
                            <option value="{{ $p->id }}" @selected((int) old('faq_support_target_id', $settings['faq_support_target_id']) === $p->id)>{{ $p->title }} (/page/{{ $p->slug }})</option>
                        @endforeach
                    </select>
                </div>

                <div id="faq-support-url-wrap" class="{{ old('faq_support_type', $settings['faq_support_type']) === 'url' ? '' : 'hidden' }}">
                    <label class="block text-[12px] font-medium text-[#51627a] mb-1">Support-URL</label>
                    <input type="text" name="faq_support_url" value="{{ old('faq_support_url', $settings['faq_support_url']) }}" maxlength="500" class="obb-input w-full" placeholder="https://… oder mailto:…">
                </div>
            </div>

            <div class="pt-2 flex justify-end">
                <button type="submit" class="acp-btn-primary">Einstellungen speichern</button>
            </div>
        </form>
    </div>

    <script>
    window.faqToggleSupportFields = function () {
        var type = document.getElementById('faq_support_type')?.value || 'none';
        var bWrap = document.getElementById('faq-support-board-wrap');
        var pWrap = document.getElementById('faq-support-page-wrap');
        var uWrap = document.getElementById('faq-support-url-wrap');
        var bSel = document.getElementById('faq-support-board-select');
        var pSel = document.getElementById('faq-support-page-select');

        if (bWrap) bWrap.classList.toggle('hidden', type !== 'board');
        if (pWrap) pWrap.classList.toggle('hidden', type !== 'page');
        if (uWrap) uWrap.classList.toggle('hidden', type !== 'url');
        if (bSel) bSel.disabled = type !== 'board';
        if (pSel) pSel.disabled = type !== 'page';
    };
    window.faqToggleSupportFields();
    </script>
@endsection
