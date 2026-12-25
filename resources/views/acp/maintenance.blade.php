@extends('layouts.acp')

@section('title', 'Wartung & Cache')

@section('content')
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <section class="rounded-[6px] bg-white border border-[#e5edf5] p-5 flex flex-col justify-between gap-4">
            <div class="space-y-2">
                <div class="w-9 h-9 rounded-[6px] bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] flex items-center justify-center">
                    <svg class="w-4 h-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M13 8A5 5 0 1 1 11.4 4.3M13 3V5.8H10.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h2 class="text-[15px] font-semibold text-[#061b31]">Zähler &amp; Statistiken neu berechnen</h2>
                <p class="text-[12.5px] text-[#50617a] leading-relaxed">
                    Aktualisiert Beitragszahlen, Themenzahlen und „Letzter Beitrag“-Referenzen in allen Foren und Benutzerprofilen.
                </p>
            </div>
            <div>
                <form method="POST" action="{{ route('acp.maintenance.recalculate') }}">
                    @csrf
                    <button type="submit" class="acp-btn-primary">Jetzt neu berechnen <span>›</span></button>
                </form>
            </div>
        </section>

        <section class="rounded-[6px] bg-white border border-[#e5edf5] p-5 flex flex-col justify-between gap-4">
            <div class="space-y-2">
                <div class="w-9 h-9 rounded-[6px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#00b261] flex items-center justify-center">
                    <svg class="w-4 h-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4.5H13M5.5 4.5V3H10.5V4.5M4.2 4.5L5 13H11L11.8 4.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h2 class="text-[15px] font-semibold text-[#061b31]">Anwendungs-Cache leeren</h2>
                <p class="text-[12.5px] text-[#50617a] leading-relaxed">
                    Leert zwischengespeicherte Einstellungen, Smilies, Views und sonstige temporäre Caches der Anwendung.
                </p>
            </div>
            <div>
                <form method="POST" action="{{ route('acp.maintenance.cache') }}">
                    @csrf
                    <button type="submit" class="acp-btn-secondary">Cache leeren <span>›</span></button>
                </form>
            </div>
        </section>
    </div>
@endsection
