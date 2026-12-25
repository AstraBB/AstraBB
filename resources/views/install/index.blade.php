@extends('install.layout')

@section('title', 'Installation')

@section('content')
    @php
        $failedChecks = collect($checks)->reject(fn ($c) => $c['ok'])->count();
        $dbType = old('db_connection', 'mysql');
        $mailer = old('mail_mailer', 'log');
    @endphp

    <section class="hero">
        <h1>Willkommen bei AstraBB</h1>
        <p>In drei kurzen Schritten ist dein Forum startklar – ohne Demo-Daten, mit eigenem Administrator-Konto und frisch erzeugtem Sicherheitsschlüssel.</p>
    </section>

    @if ($errors->any())
        <div class="alert" role="alert">
            <b>Bitte prüfe folgende Eingaben:</b>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Systemprüfung --}}
    <details class="card checks" @if ($failedChecks > 0) open @endif>
        <summary>
            <span class="num">✓</span>
            <span class="title">Systemprüfung
                <small>{{ $failedChecks === 0 ? 'Dein Server erfüllt alle Voraussetzungen.' : 'Bitte behebe die markierten Punkte, bevor du installierst.' }}</small>
            </span>
            @if ($failedChecks === 0)
                <span class="badge ok">Alles bereit</span>
            @else
                <span class="badge bad">{{ $failedChecks }} {{ $failedChecks === 1 ? 'Problem' : 'Probleme' }}</span>
            @endif
        </summary>
        <div>
            @foreach ($checks as $check)
                <div class="check-row">
                    <span class="ico {{ $check['ok'] ? 'ok' : 'bad' }}" aria-hidden="true">{{ $check['ok'] ? '✓' : '!' }}</span>
                    <span>{{ $check['label'] }}</span>
                    <span class="detail">{{ $check['detail'] }}</span>
                </div>
            @endforeach
        </div>
    </details>

    <form method="POST" action="{{ route('install.store') }}" id="install-form" novalidate>
        @csrf

        {{-- 1. Datenbank --}}
        <section class="card">
            <div class="card-head">
                <span class="num">1</span>
                <h2>Datenbank<small>Wo soll dein Forum seine Daten speichern?</small></h2>
            </div>
            <div class="card-body">
                <div class="choice">
                    <label>
                        <input type="radio" name="db_connection" value="mysql" @checked($dbType === 'mysql')>
                        <span class="dot"></span>
                        <b>MySQL / MariaDB</b>
                        <span class="sub">Empfohlen für Webspace &amp; Produktivbetrieb</span>
                    </label>
                    <label>
                        <input type="radio" name="db_connection" value="sqlite" @checked($dbType === 'sqlite')>
                        <span class="dot"></span>
                        <b>SQLite</b>
                        <span class="sub">Einzeldatei – ideal zum Testen &amp; für kleine Foren</span>
                    </label>
                </div>

                <div class="grid two mysql-only" style="margin-top:16px">
                    <div>
                        <label class="lbl" for="db_host">Datenbank-Host</label>
                        <input class="input" id="db_host" type="text" name="db_host" value="{{ old('db_host', 'localhost') }}" autocomplete="off">
                        <div class="hint">Bei All-Inkl meist <code>localhost</code></div>
                    </div>
                    <div>
                        <label class="lbl" for="db_port">Port</label>
                        <input class="input" id="db_port" type="number" name="db_port" value="{{ old('db_port', 3306) }}">
                    </div>
                    <div>
                        <label class="lbl" for="db_database">Datenbankname</label>
                        <input class="input" id="db_database" type="text" name="db_database" value="{{ old('db_database') }}" placeholder="d0123456" autocomplete="off">
                    </div>
                    <div>
                        <label class="lbl" for="db_username">Benutzer</label>
                        <input class="input" id="db_username" type="text" name="db_username" value="{{ old('db_username') }}" placeholder="d0123456" autocomplete="off">
                    </div>
                    <div class="span2">
                        <label class="lbl" for="db_password">Passwort</label>
                        <input class="input" id="db_password" type="password" name="db_password" value="{{ old('db_password') }}" autocomplete="new-password">
                    </div>
                </div>

                <div class="actions">
                    <button type="button" class="btn btn-secondary" id="test-db" data-url="{{ route('install.test-db') }}">Verbindung testen</button>
                    <span class="test-result" id="test-db-result" role="status" aria-live="polite"></span>
                </div>
            </div>
        </section>

        {{-- 2. Forum & Admin --}}
        <section class="card">
            <div class="card-head">
                <span class="num">2</span>
                <h2>Forum &amp; Administrator<small>Name deines Forums und dein erstes Konto</small></h2>
            </div>
            <div class="card-body">
                <div class="grid two">
                    <div class="span2">
                        <label class="lbl" for="app_url">Website-URL</label>
                        <input class="input" id="app_url" type="url" name="app_url" value="{{ old('app_url', $detectedUrl) }}" required>
                        <div class="hint">Automatisch erkannt – inklusive <code>https://</code></div>
                    </div>
                    <div>
                        <label class="lbl" for="board_title">Forentitel</label>
                        <input class="input" id="board_title" type="text" name="board_title" value="{{ old('board_title', 'Mein AstraBB') }}" required>
                    </div>
                    <div>
                        <label class="lbl" for="board_subtitle">Untertitel <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
                        <input class="input" id="board_subtitle" type="text" name="board_subtitle" value="{{ old('board_subtitle', 'Community Forum') }}">
                    </div>
                    <div>
                        <label class="lbl" for="admin_name">Admin-Benutzername</label>
                        <input class="input" id="admin_name" type="text" name="admin_name" value="{{ old('admin_name', 'Admin') }}" required autocomplete="username">
                    </div>
                    <div>
                        <label class="lbl" for="admin_email">Admin-E-Mail</label>
                        <input class="input" id="admin_email" type="email" name="admin_email" value="{{ old('admin_email') }}" required placeholder="admin@deine-domain.de" autocomplete="email">
                    </div>
                    <div>
                        <label class="lbl" for="admin_password">Passwort</label>
                        <input class="input" id="admin_password" type="password" name="admin_password" required minlength="8" autocomplete="new-password">
                        <div class="hint">Mindestens 8 Zeichen</div>
                    </div>
                    <div>
                        <label class="lbl" for="admin_password_confirmation">Passwort bestätigen</label>
                        <input class="input" id="admin_password_confirmation" type="password" name="admin_password_confirmation" required minlength="8" autocomplete="new-password">
                        <div class="hint" id="pw-hint" aria-live="polite">&nbsp;</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3. E-Mail --}}
        <section class="card">
            <div class="card-head">
                <span class="num">3</span>
                <h2>E-Mail-Versand<small>Für „Passwort vergessen“ &amp; Benachrichtigungen – jederzeit nachholbar</small></h2>
            </div>
            <div class="card-body">
                <div class="choice">
                    <label>
                        <input type="radio" name="mail_mailer" value="log" @checked($mailer === 'log')>
                        <span class="dot"></span>
                        <b>Später einrichten</b>
                        <span class="sub">Schnellstart – SMTP kannst du später in der <code>.env</code> eintragen</span>
                    </label>
                    <label>
                        <input type="radio" name="mail_mailer" value="smtp" @checked($mailer === 'smtp')>
                        <span class="dot"></span>
                        <b>SMTP jetzt eintragen</b>
                        <span class="sub">z. B. dein All-Inkl-Postfach</span>
                    </label>
                </div>

                <div class="grid two smtp-only" style="margin-top:16px">
                    <div>
                        <label class="lbl" for="mail_host">SMTP-Host</label>
                        <input class="input" id="mail_host" type="text" name="mail_host" value="{{ old('mail_host') }}" placeholder="w0123456.kasserver.com" autocomplete="off">
                    </div>
                    <div>
                        <label class="lbl" for="mail_port">Port &amp; Verschlüsselung</label>
                        <div style="display:flex;gap:8px">
                            <input class="input" id="mail_port" type="number" name="mail_port" value="{{ old('mail_port', 465) }}" style="width:110px">
                            <select class="input" name="mail_scheme" aria-label="Verschlüsselung">
                                <option value="ssl" @selected(old('mail_scheme', 'ssl') === 'ssl')>SSL (465)</option>
                                <option value="tls" @selected(old('mail_scheme') === 'tls')>TLS (587)</option>
                                <option value="" @selected(old('mail_scheme') === '')>Keine</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="lbl" for="mail_username">SMTP-Benutzer</label>
                        <input class="input" id="mail_username" type="text" name="mail_username" value="{{ old('mail_username') }}" placeholder="noreply@deine-domain.de" autocomplete="off">
                    </div>
                    <div>
                        <label class="lbl" for="mail_password">SMTP-Passwort</label>
                        <input class="input" id="mail_password" type="password" name="mail_password" value="{{ old('mail_password') }}" autocomplete="new-password">
                    </div>
                    <div class="span2">
                        <label class="lbl" for="mail_from_address">Absender-E-Mail</label>
                        <input class="input" id="mail_from_address" type="email" name="mail_from_address" value="{{ old('mail_from_address') }}" placeholder="noreply@deine-domain.de">
                    </div>
                </div>
            </div>
        </section>

        <div class="actions" style="justify-content:flex-end;margin-top:20px">
            <button type="submit" class="btn btn-primary btn-lg" @disabled(! $allPassed)>Forum jetzt sauber installieren</button>
        </div>
    </form>

    <div class="overlay" id="install-overlay" role="alertdialog" aria-live="assertive" aria-labelledby="ov-title">
        <div class="box">
            <div class="spinner" aria-hidden="true"></div>
            <b id="ov-title" style="font-size:16px">Dein Forum wird installiert …</b>
            <div id="ov-step" style="color:var(--muted);margin-top:4px;font-size:13.5px">Konfiguration wird geschrieben</div>
            <div class="bar" aria-hidden="true"><i id="ov-bar"></i></div>
            <div style="color:var(--muted);margin-top:14px;font-size:12.5px">Das dauert nur wenige Sekunden – bitte dieses Fenster geöffnet lassen.</div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var form = document.getElementById('install-form');
            var $ = function (s, r) { return (r || document).querySelector(s); };
            var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

            function sync() {
                var db = $('input[name="db_connection"]:checked').value;
                var mail = $('input[name="mail_mailer"]:checked').value;
                $$('.mysql-only').forEach(function (el) { el.classList.toggle('hidden', db !== 'mysql'); });
                $$('.smtp-only').forEach(function (el) { el.classList.toggle('hidden', mail !== 'smtp'); });
                $('#test-db').classList.toggle('hidden', db !== 'mysql');
                $('#test-db-result').textContent = '';
            }
            $$('input[name="db_connection"], input[name="mail_mailer"]').forEach(function (el) { el.addEventListener('change', sync); });
            sync();

            // Passwort-Abgleich & Mindestlänge
            var pw = $('#admin_password'), pw2 = $('#admin_password_confirmation'), hint = $('#pw-hint');
            function checkPw() {
                if (pw.value && pw.value.length < 8) {
                    hint.textContent = 'Das Passwort muss mindestens 8 Zeichen lang sein (aktuell ' + pw.value.length + ').';
                    hint.style.color = 'var(--danger)';
                    return;
                }
                if (!pw2.value) { hint.textContent = '\u00a0'; hint.style.color = ''; return; }
                var same = pw.value === pw2.value;
                hint.textContent = same ? '✓ Passwörter stimmen überein' : 'Passwörter stimmen nicht überein';
                hint.style.color = same ? 'var(--ok)' : 'var(--danger)';
            }
            pw.addEventListener('input', checkPw); pw2.addEventListener('input', checkPw);

            // Datenbank-Verbindung testen (AJAX)
            var testBtn = $('#test-db'), result = $('#test-db-result');
            testBtn.addEventListener('click', function () {
                result.className = 'test-result';
                result.textContent = 'Teste Verbindung …';
                testBtn.disabled = true;
                var data = new FormData(form);
                fetch(testBtn.dataset.url, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content },
                    body: data
                }).then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Unerwartete Server-Antwort.' }; }); })
                  .then(function (j) {
                      result.className = 'test-result ' + (j.ok ? 'ok' : 'bad');
                      result.textContent = (j.ok ? '✓ ' : '✕ ') + j.message;
                  }).catch(function () {
                      result.className = 'test-result bad';
                      result.textContent = '✕ Server nicht erreichbar.';
                  }).finally(function () { testBtn.disabled = false; });
            });

            // Smooth-Submit mit Fortschrittsanzeige
            form.addEventListener('submit', function (e) {
                if (pw.value !== pw2.value) {
                    e.preventDefault();
                    pw2.focus();
                    checkPw();
                    return;
                }
                if (!form.checkValidity()) { return; }
                var steps = ['Konfiguration wird geschrieben', 'Datenbank-Tabellen werden angelegt', 'Gruppen, Ränge & Styles werden eingerichtet', 'Administrator-Konto wird erstellt', 'Fast fertig …'];
                var i = 0, bar = $('#ov-bar'), label = $('#ov-step');
                $('#install-overlay').classList.add('show');
                bar.style.width = '12%';
                setInterval(function () {
                    i = Math.min(i + 1, steps.length - 1);
                    label.textContent = steps[i];
                    bar.style.width = Math.min(12 + i * 22, 92) + '%';
                }, 1600);
                $$('button[type="submit"]', form).forEach(function (b) { b.disabled = true; });
            });
        })();
    </script>
@endpush
