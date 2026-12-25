@extends('layouts.astra')

@section('title', 'Registrierung – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Registrierung"
        subtitle="Erstelle dein kostenloses Benutzerkonto und werde Teil unserer Community."
    />

    <div class="py-4 sm:py-6">
        <div class="max-w-lg mx-auto rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
            @if (! ($enabled ?? true))
                <div class="p-6 sm:p-8 text-center space-y-3">
                    <h2 class="text-[18px] font-semibold text-[#061b31]">Registrierung pausiert</h2>
                    <p class="text-[14px] text-[#50617a]">Neue Registrierungen sind derzeit durch die Administration deaktiviert.</p>
                    <div class="pt-2">
                        <a href="{{ route('login') }}" class="ov1-btn-secondary ov1-btn-md">Zur Anmeldung</a>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('register') }}" class="p-6 sm:p-8 space-y-5" novalidate>
                    @csrf
                    {{-- Silent Bot Honeypot --}}
                    <div class="hidden" aria-hidden="true">
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>

                    <div>
                        <label for="reg-name" class="block text-[13.5px] font-medium text-[#061b31] mb-1.5">Benutzername</label>
                        <input
                            id="reg-name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            minlength="2"
                            maxlength="32"
                            autocomplete="username"
                            placeholder="z. B. PixelSchmied"
                            class="w-full h-[42px] px-3.5 rounded-[5px] border {{ $errors->has('name') ? 'border-[#d8351e]' : 'border-[#d4dee9]' }} bg-white text-[14.5px] text-[#061b31] focus:outline-none focus:border-[#00a6f4] focus:ring-2 focus:ring-[#00a6f4]/15"
                        >
                        <div id="reg-name-status" class="mt-1.5 text-[12.5px] hidden"></div>
                        @error('name')
                            <p class="mt-1.5 text-[12.5px] text-[#be123c] font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="reg-email" class="block text-[13.5px] font-medium text-[#061b31] mb-1.5">E-Mail-Adresse</label>
                        <input
                            id="reg-email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            placeholder="name@beispiel.de"
                            class="w-full h-[42px] px-3.5 rounded-[5px] border {{ $errors->has('email') ? 'border-[#d8351e]' : 'border-[#d4dee9]' }} bg-white text-[14.5px] text-[#061b31] focus:outline-none focus:border-[#00a6f4] focus:ring-2 focus:ring-[#00a6f4]/15"
                        >
                        @error('email')
                            <p class="mt-1.5 text-[12.5px] text-[#be123c] font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="reg-password" class="block text-[13.5px] font-medium text-[#061b31] mb-1.5">Passwort</label>
                        <div class="relative">
                            <input
                                id="reg-password"
                                type="password"
                                name="password"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Mindestens 8 Zeichen"
                                class="w-full h-[42px] pl-3.5 pr-11 rounded-[5px] border {{ $errors->has('password') ? 'border-[#d8351e]' : 'border-[#d4dee9]' }} bg-white text-[14.5px] text-[#061b31] focus:outline-none focus:border-[#00a6f4] focus:ring-2 focus:ring-[#00a6f4]/15"
                            >
                            <button
                                type="button"
                                onclick="const i = document.getElementById('reg-password'); i.type = i.type === 'password' ? 'text' : 'password';"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-[#64748d] hover:text-[#061b31] bg-transparent border-0 cursor-pointer"
                                title="Passwort anzeigen / verbergen"
                                aria-label="Passwort anzeigen oder verbergen"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <ul class="mt-2 space-y-1 text-[12px] text-[#64748d]">
                            <li id="pw-req-len" class="flex items-center gap-1.5"><span>○</span> Mindestens 8 Zeichen</li>
                            <li id="pw-req-mix" class="flex items-center gap-1.5"><span>○</span> Empfohlen: Buchstaben &amp; Zahlen kombinieren</li>
                        </ul>
                        @error('password')
                            <p class="mt-1.5 text-[12.5px] text-[#be123c] font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="reg-password-confirm" class="block text-[13.5px] font-medium text-[#061b31] mb-1.5">Passwort bestätigen</label>
                        <div class="relative">
                            <input
                                id="reg-password-confirm"
                                type="password"
                                name="password_confirmation"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Passwort wiederholen"
                                class="w-full h-[42px] pl-3.5 pr-11 rounded-[5px] border border-[#d4dee9] bg-white text-[14.5px] text-[#061b31] focus:outline-none focus:border-[#00a6f4] focus:ring-2 focus:ring-[#00a6f4]/15"
                            >
                            <button
                                type="button"
                                onclick="const i = document.getElementById('reg-password-confirm'); i.type = i.type === 'password' ? 'text' : 'password';"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-[#64748d] hover:text-[#061b31] bg-transparent border-0 cursor-pointer"
                                title="Passwort anzeigen / verbergen"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <div id="pw-match-status" class="mt-1.5 text-[12px] hidden"></div>
                    </div>

                    <p class="text-[12.5px] text-[#64748d] leading-relaxed">
                        Mit der Registrierung akzeptierst du unsere
                        <a href="{{ route('rules') }}" class="text-[#00a6f4] font-medium hover:underline">Forenregeln</a>
                        und die
                        <a href="{{ route('pages.show', 'datenschutz') }}" class="text-[#00a6f4] font-medium hover:underline">Datenschutzhinweise</a>.
                    </p>

                    <button type="submit" class="ov1-btn-primary ov1-btn-lg w-full">
                        Kostenloses Konto erstellen
                    </button>

                    <div class="pt-4 border-t border-dashed border-[#e5edf5] text-center text-[13.5px] text-[#50617a]">
                        Bereits Mitglied?
                        <a href="{{ route('login') }}" class="font-semibold text-[#00a6f4] hover:underline ml-1">Jetzt anmelden</a>
                    </div>
                </form>

                <script>
                    (function() {
                        var nameInput = document.getElementById('reg-name');
                        var nameStatus = document.getElementById('reg-name-status');
                        var checkTimer = null;
                        if (nameInput && nameStatus) {
                            nameInput.addEventListener('input', function() {
                                clearTimeout(checkTimer);
                                var val = nameInput.value.trim();
                                if (val.length < 2) {
                                    nameStatus.classList.add('hidden');
                                    return;
                                }
                                checkTimer = setTimeout(function() {
                                    fetch(@json(route('register.check-username')) + '?name=' + encodeURIComponent(val), {
                                        headers: { 'Accept': 'application/json' }
                                    })
                                    .then(function(r) { return r.json(); })
                                    .then(function(data) {
                                        nameStatus.textContent = data.message || '';
                                        nameStatus.className = 'mt-1.5 text-[12.5px] font-medium ' + (data.available ? 'text-[#046c3a]' : 'text-[#be123c]');
                                    })
                                    .catch(function() {});
                                }, 350);
                            });
                        }

                        var pw = document.getElementById('reg-password');
                        var pwc = document.getElementById('reg-password-confirm');
                        var reqLen = document.getElementById('pw-req-len');
                        var reqMix = document.getElementById('pw-req-mix');
                        var matchEl = document.getElementById('pw-match-status');

                        function updatePwChecks() {
                            var v = pw ? pw.value : '';
                            if (reqLen) {
                                var ok = v.length >= 8;
                                reqLen.className = 'flex items-center gap-1.5 ' + (ok ? 'text-[#046c3a] font-medium' : 'text-[#64748d]');
                                reqLen.innerHTML = '<span>' + (ok ? '✓' : '○') + '</span> Mindestens 8 Zeichen';
                            }
                            if (reqMix) {
                                var ok2 = /[a-zA-Z]/.test(v) && /\d/.test(v);
                                reqMix.className = 'flex items-center gap-1.5 ' + (ok2 ? 'text-[#046c3a] font-medium' : 'text-[#64748d]');
                                reqMix.innerHTML = '<span>' + (ok2 ? '✓' : '○') + '</span> Empfohlen: Buchstaben &amp; Zahlen kombinieren';
                            }
                            if (matchEl && pwc && pwc.value.length > 0) {
                                var match = v === pwc.value;
                                matchEl.textContent = match ? '✓ Passwörter stimmen überein.' : 'Passwörter stimmen noch nicht überein.';
                                matchEl.className = 'mt-1.5 text-[12px] font-medium ' + (match ? 'text-[#046c3a]' : 'text-[#be123c]');
                            } else if (matchEl) {
                                matchEl.className = 'mt-1.5 text-[12px] hidden';
                            }
                        }

                        if (pw) pw.addEventListener('input', updatePwChecks);
                        if (pwc) pwc.addEventListener('input', updatePwChecks);
                    })();
                </script>
            @endif
        </div>
    </div>
@endsection

@section('content')
    <div class="max-w-md mx-auto bg-white border border-[#e5edf5] rounded-[6px] p-6 space-y-4">
        <h1 class="text-[22px] font-semibold">Registrierung</h1>
        <form method="POST" action="{{ route('register') }}" class="space-y-3">
            @csrf
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Benutzername" class="obb-input w-full">
            <input type="email" name="email" value="{{ old('email') }}" required placeholder="E-Mail" class="obb-input w-full">
            <input type="password" name="password" required placeholder="Passwort (mind. 8 Zeichen)" class="obb-input w-full">
            <input type="password" name="password_confirmation" required placeholder="Passwort bestätigen" class="obb-input w-full">
            <button type="submit" class="obb-btn w-full">Registrieren</button>
        </form>
    </div>
@endsection
