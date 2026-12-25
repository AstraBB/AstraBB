@extends('layouts.astra')

@section('title', 'UI-Styleguide 1.0 – Musterseite')

@section('ov1_fullbleed')
    <x-page-header
        title="AstraBB · UI-Styleguide 1.0"
        subtitle="Interne Musterseite mit echten Produktkomponenten, Tokens, Größen und Zuständen (nur im Entwicklungsmodus)."
        :breadcrumbs="[['label' => 'UI-Styleguide']]"
    >
        <x-slot:actions>
            <button type="button" onclick="window.ov1ToggleDarkMode()" class="ov1-btn-secondary ov1-btn-md">
                Hell / Dunkel umschalten
            </button>
        </x-slot:actions>
    </x-page-header>

    {{-- 1. FilterBar Reference --}}
    <section class="rounded-[8px] border border-[#dce4ef] bg-white overflow-hidden">
        <div class="px-4 py-3 bg-[#f8fafd] border-b border-[#dce4ef] flex items-center justify-between gap-2">
            <h2 class="text-[16px] leading-[24px] font-semibold text-[#061b31]">Themenleiste (FilterBar)</h2>
            <span class="ov1-mono text-[11px] text-[#51627A]">Container-Query: ≥ 940 / 640–939 / 380–639 / &lt; 380 px</span>
        </div>
        <x-filter-bar
            action="#filterbar-demo"
            reset-url="#filterbar-demo"
            :filters="['all' => 'Alle Themen', 'unread' => 'Ungelesen', 'unanswered' => 'Unbeantwortet', 'popular' => 'Beliebt', 'polls' => 'Umfragen']"
            active-filter="unanswered"
            sort="created"
            query="AstraBB"
            :filter-urls="['all' => '#all', 'unread' => '#unread', 'unanswered' => '#unanswered', 'popular' => '#popular', 'polls' => '#polls']"
        />
        <div class="p-4 text-[13px] text-[#51627A]">
            Echte <code>&lt;x-filter-bar&gt;</code>-Komponente im aktiven Filter-, Such- und Sortierzustand.
        </div>
    </section>

    {{-- 2. Button Variants & Sizes --}}
    <section class="rounded-[8px] border border-[#dce4ef] bg-white overflow-hidden">
        <div class="px-4 py-3 bg-[#f8fafd] border-b border-[#dce4ef] flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-[16px] leading-[24px] font-semibold text-[#061b31]">Buttons — Varianten &amp; Größen (S = 32, M = 38, L = 44)</h2>
            <span class="ov1-mono text-[11px] text-[#51627A]">Marke: Sky 400 + Navy #061B31 · Links: Sky 700 / Dark Sky 400</span>
        </div>
        <div class="p-4 sm:p-5 space-y-5">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pb-4 border-b border-dashed border-[#dce4ef] text-[12px]">
                <div class="rounded-[6px] p-2.5 bg-sky-400 text-[#061B31] font-semibold">
                    <div>Marke &amp; Primär</div>
                    <div class="ov1-mono text-[10.5px] opacity-80">sky-400 · #061B31</div>
                </div>
                <div class="rounded-[6px] p-2.5 bg-sky-300 text-[#061B31] font-semibold">
                    <div>Primär Hover</div>
                    <div class="ov1-mono text-[10.5px] opacity-80">sky-300 · #061B31</div>
                </div>
                <div class="rounded-[6px] p-2.5 bg-sky-50 border border-sky-100 text-sky-700 font-semibold">
                    <div>Links &amp; Aktiv (Light)</div>
                    <div class="ov1-mono text-[10.5px]">sky-700 / Hover sky-800</div>
                </div>
                <div class="rounded-[6px] p-2.5 bg-[#0B1120] border border-sky-800 text-sky-400 font-semibold">
                    <div>Links &amp; Aktiv (Dark)</div>
                    <div class="ov1-mono text-[10.5px]">sky-400 / Hover sky-300</div>
                </div>
            </div>
            <div class="space-y-2">
                <div class="text-[13px] font-medium text-[#51627A]">Varianten (Größe M · 38 px)</div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" class="ov1-btn-primary ov1-btn-md">Änderungen speichern</button>
                    <button type="button" class="ov1-btn-secondary ov1-btn-md">Abbrechen</button>
                    <button type="button" class="ov1-btn-quiet ov1-btn-md">Zurück</button>
                    <button type="button" class="ov1-btn-danger-quiet ov1-btn-md">Entfernen</button>
                    <button type="button" class="ov1-btn-danger-solid ov1-btn-md">Endgültig löschen</button>
                    <button type="button" class="ov1-btn-secondary ov1-btn-md" disabled>Deaktiviert</button>
                </div>
            </div>

            <div class="space-y-2 pt-3 border-t border-dashed border-[#dce4ef]">
                <div class="text-[13px] font-medium text-[#51627A]">Größenvergleich (inkl. langer deutscher Beschriftungen)</div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button" class="ov1-btn-secondary ov1-btn-sm">Vorschau (S · 32 px)</button>
                    <button type="button" class="ov1-btn-primary ov1-btn-md">Neues Thema erstellen (M · 38 px)</button>
                    <button type="button" class="ov1-btn-primary ov1-btn-lg">Kostenloses Benutzerkonto erstellen (L · 44 px)</button>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Fields, Typography & Empty State --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <section class="rounded-[8px] border border-[#dce4ef] bg-white overflow-hidden">
            <div class="px-4 py-3 bg-[#f8fafd] border-b border-[#dce4ef]">
                <h2 class="text-[16px] leading-[24px] font-semibold text-[#061b31]">Formularfelder &amp; Fehlerzustand</h2>
            </div>
            <div class="p-4 sm:p-5 space-y-4">
                <div>
                    <label for="sg-input-ok" class="block text-[13px] font-medium text-[#061b31] mb-2">Benutzername</label>
                    <input id="sg-input-ok" type="text" value="PixelSchmied" class="w-full h-[38px] px-3 rounded-[5px] border border-[#7d8ca3] bg-white text-[14px] text-[#061b31]">
                    <p class="mt-1 text-[12px] text-[#51627A]">Hilfetext mit 4 px Abstand unter dem Eingabefeld.</p>
                </div>
                <div>
                    <label for="sg-input-err" class="block text-[13px] font-medium text-[#061b31] mb-2">E-Mail-Adresse *</label>
                    <input id="sg-input-err" type="email" value="ungueltig@" aria-invalid="true" class="w-full h-[38px] px-3 rounded-[5px] border border-[#b42331] bg-white text-[14px] text-[#061b31]">
                    <p class="mt-1 text-[12px] font-medium text-[#b42331]">Bitte gib eine gültige E-Mail-Adresse ein.</p>
                </div>
            </div>
        </section>

        <section class="rounded-[8px] border border-[#dce4ef] bg-white overflow-hidden">
            <div class="px-4 py-3 bg-[#f8fafd] border-b border-[#dce4ef]">
                <h2 class="text-[16px] leading-[24px] font-semibold text-[#061b31]">Leerzustand &amp; Semantische Farben</h2>
            </div>
            <div class="p-6 text-center space-y-3">
                <p class="text-[15px] font-semibold text-[#061b31]">Keine passenden Themen gefunden</p>
                <p class="text-[14px] text-[#51627A]">Ändere deinen Suchbegriff oder setze die aktiven Filter zurück.</p>
                <div class="pt-1">
                    <button type="button" class="ov1-btn-secondary ov1-btn-sm">Filter zurücksetzen</button>
                </div>
            </div>
        </section>
    </div>
@endsection
