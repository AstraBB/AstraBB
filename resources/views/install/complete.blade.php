@extends('install.layout')

@section('title', 'Installation abgeschlossen')
@section('chip', 'Fertig · Version ' . config('astrabb.version'))

@section('content')
    <section class="hero" style="text-align:center;padding-top:36px">
        <div style="width:64px;height:64px;margin:0 auto 16px;border-radius:50%;background:var(--sky-400);color:var(--ink);display:flex;align-items:center;justify-content:center" aria-hidden="true">
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
        </div>
        <h1>Installation erfolgreich abgeschlossen!</h1>
        <p style="margin-left:auto;margin-right:auto">Dein Forum <strong>{{ $boardTitle }}</strong> ist startklar.</p>
    </section>

    <section class="card">
        <div class="card-body">
            <div class="check-row" style="padding-left:0;padding-right:0"><span class="ico ok" aria-hidden="true">✓</span><span>Neuer, sicherer <code>APP_KEY</code> erzeugt &amp; <code>APP_DEBUG=false</code> gesetzt</span></div>
            <div class="check-row" style="padding-left:0;padding-right:0"><span class="ico ok" aria-hidden="true">✓</span><span>Datenbank-Tabellen angelegt &amp; saubere Basisdaten (Gruppen, Ränge, Smilies, Styles) eingerichtet</span></div>
            <div class="check-row" style="padding-left:0;padding-right:0"><span class="ico ok" aria-hidden="true">✓</span><span>Administrator-Konto <strong>{{ $adminName }}</strong> erstellt</span></div>
            <div class="check-row" style="padding-left:0;padding-right:0"><span class="ico ok" aria-hidden="true">✓</span><span>Installer dauerhaft gesperrt (<code>storage/app/installed.lock</code>)</span></div>

            <div class="actions" style="justify-content:center;margin-top:24px">
                <a href="{{ $appUrl }}/" class="btn btn-primary btn-lg">Zum Forum</a>
                <a href="{{ $appUrl }}/login" class="btn btn-secondary btn-lg">Als {{ $adminName }} anmelden</a>
            </div>
        </div>
    </section>
@endsection
