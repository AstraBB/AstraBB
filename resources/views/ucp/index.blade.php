@extends('layouts.astra')

@section('title', 'Mein Konto – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $activeTab = $activeTab ?? 'profil';
        $sessionDriver = $sessionDriver ?? (string) config('session.driver', 'file');
        $ucpTabs = [
            'profil' => ['label' => 'Profil', 'count' => null],
            'avatar' => ['label' => 'Avatar & Banner', 'count' => null],
            'signatur' => ['label' => 'Signatur', 'count' => null],
            'konto' => ['label' => 'Konto & Sicherheit', 'count' => null],
            'kontakte' => ['label' => 'Kontakte', 'count' => $buddies->count() + $ignored->count()],
            'abonnements' => ['label' => 'Abonnements', 'count' => $subscriptions->count()],
        ];
    @endphp

    <x-page-header
        title="Einstellungen & Profil"
        subtitle="Verwalte dein Profil, deine Signatur, Kontodaten, Kontakte und abonnierte Themen."
    >
        <x-slot:actions>
            <a href="{{ route('members.show', $user) }}" class="ov1-btn-secondary ov1-btn-sm">Mein Profil ansehen</a>
            <a href="{{ route('bookmarks.index') }}" class="ov1-btn-secondary ov1-btn-sm">Lesezeichen</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Mobile UCP Section Switcher (< lg) --}}
    <div class="lg:hidden mb-4">
        <label for="ucp-mobile-tab" class="block text-[11.5px] font-semibold uppercase tracking-wider text-[#64748d] mb-1.5">Bereich</label>
        <select
            id="ucp-mobile-tab"
            class="obb-input w-full"
            onchange="window.location.href = this.value"
        >
            @foreach ($ucpTabs as $tabKey => $tabMeta)
                <option value="{{ route('ucp.index', ['tab' => $tabKey]) }}" @selected($activeTab === $tabKey)>
                    {{ $tabMeta['label'] }}@if ($tabMeta['count'] !== null) ({{ $tabMeta['count'] }})@endif
                </option>
            @endforeach
        </select>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start min-w-0">
        {{-- Desktop Left UCP Sub-Navigation --}}
        <aside class="hidden lg:block lg:col-span-3 sticky top-24">
            <nav aria-label="Kontobereiche" class="rounded-[8px] bg-white border border-[#e5edf5] p-2 space-y-0.5">
                @foreach ($ucpTabs as $tabKey => $tabMeta)
                    @php $isAct = $activeTab === $tabKey; @endphp
                    <a
                        href="{{ route('ucp.index', ['tab' => $tabKey]) }}"
                        @if ($isAct) aria-current="page" @endif
                        class="flex items-center justify-between gap-2 px-3 py-2 rounded-[5px] text-[13.5px] transition-colors {{ $isAct ? 'bg-[#f0f9ff] text-[#0084d1] font-semibold' : 'text-[#51627A] hover:bg-[#f8fafd] hover:text-[#061b31] font-medium' }}"
                    >
                        <span class="truncate">{{ $tabMeta['label'] }}</span>
                        @if ($tabMeta['count'] !== null)
                            <span class="text-[11.5px] opacity-70 tabular-nums">{{ $tabMeta['count'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </aside>

        {{-- Right Active Content Section --}}
        <div class="lg:col-span-9 space-y-5 min-w-0">
            @if ($activeTab === 'profil')
                {{-- 1. Profile & Privacy Form (independent partial save; never touches Signature) --}}
                <form method="POST" action="{{ route('ucp.profile.update') }}" id="ucp-profil" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden min-w-0">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="ucp_section" value="profil">

                    <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                        <h2 class="text-[15px] font-semibold text-[#061b31]">Profil &amp; Darstellung</h2>
                    </div>

                    <div class="p-4 sm:p-5 space-y-4 min-w-0">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 min-w-0">
                            <div class="min-w-0">
                                <label for="ucp-custom-title" class="block text-[12.5px] font-semibold text-[#273951] mb-1">Eigener Benutzertitel</label>
                                <input id="ucp-custom-title" type="text" name="custom_title" value="{{ old('custom_title', $user->custom_title) }}" class="obb-input w-full max-w-full" placeholder="Leer lassen für automatischen Rang">
                                @error('custom_title') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                            </div>
                            <div class="min-w-0">
                                <label for="ucp-location" class="block text-[12.5px] font-semibold text-[#273951] mb-1">Herkunft</label>
                                <input id="ucp-location" type="text" name="location" value="{{ old('location', $user->location) }}" class="obb-input w-full max-w-full">
                                @error('location') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                            </div>
                            <div class="min-w-0">
                                <label for="ucp-homepage" class="block text-[12.5px] font-semibold text-[#273951] mb-1">Homepage</label>
                                <input id="ucp-homepage" type="url" name="homepage" value="{{ old('homepage', $user->homepage) }}" placeholder="https://..." class="obb-input w-full max-w-full">
                                @error('homepage') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                            </div>
                            @if ($obbFeatures['birthdays'])
                                <div class="min-w-0">
                                    <label for="ucp-birthday" class="block text-[12.5px] font-semibold text-[#273951] mb-1">Geburtstag</label>
                                    <input id="ucp-birthday" type="date" name="birthday" value="{{ old('birthday', $user->birthday?->format('Y-m-d')) }}" class="obb-input w-full max-w-full">
                                    @error('birthday') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                                </div>
                            @endif
                            <div class="min-w-0">
                                <label for="ucp-gender" class="block text-[12.5px] font-semibold text-[#273951] mb-1">Geschlecht</label>
                                <select id="ucp-gender" name="gender" class="obb-input w-full max-w-full">
                                    <option value="">Keine Angabe</option>
                                    <option value="m" @selected(old('gender', $user->gender) === 'm')>Männlich</option>
                                    <option value="f" @selected(old('gender', $user->gender) === 'f')>Weiblich</option>
                                    <option value="d" @selected(old('gender', $user->gender) === 'd')>Divers</option>
                                </select>
                            </div>
                            <div class="min-w-0">
                                <label for="ucp-style" class="block text-[12.5px] font-semibold text-[#273951] mb-1">Bevorzugter Style</label>
                                <select id="ucp-style" name="style_id" class="obb-input w-full max-w-full">
                                    <option value="">Foren-Standard</option>
                                    @foreach ($styles as $st)
                                        <option value="{{ $st->id }}" @selected((int) old('style_id', $user->style_id) === $st->id)>{{ $st->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        @if (($customFields ?? collect())->isNotEmpty())
                            <div class="pt-3 border-t border-dashed border-[#e5edf5] grid grid-cols-1 sm:grid-cols-2 gap-4 min-w-0">
                                @foreach ($customFields as $cf)
                                    @php $cfVal = old('custom_fields.'.$cf->slug, $user->custom_fields[$cf->slug] ?? ''); @endphp
                                    <div class="min-w-0 {{ $cf->type === 'textarea' ? 'sm:col-span-2' : '' }}">
                                        <label for="ucp-cf-{{ $cf->slug }}" class="block text-[12.5px] font-semibold text-[#273951] mb-1">{{ $cf->name }}</label>
                                        @if ($cf->type === 'select')
                                            <select id="ucp-cf-{{ $cf->slug }}" name="custom_fields[{{ $cf->slug }}]" class="obb-input w-full max-w-full">
                                                <option value="">– Keine Auswahl –</option>
                                                @foreach ($cf->parsedOptions() as $opt)
                                                    <option value="{{ $opt }}" @selected($cfVal === $opt)>{{ $opt }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($cf->type === 'textarea')
                                            <textarea id="ucp-cf-{{ $cf->slug }}" name="custom_fields[{{ $cf->slug }}]" rows="2" placeholder="{{ $cf->placeholder }}" class="obb-input w-full max-w-full">{{ $cfVal }}</textarea>
                                        @else
                                            <input id="ucp-cf-{{ $cf->slug }}" type="{{ $cf->type === 'url' ? 'url' : 'text' }}" name="custom_fields[{{ $cf->slug }}]" value="{{ $cfVal }}" placeholder="{{ $cf->placeholder }}" class="obb-input w-full max-w-full">
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Central AstraBB Editor (compact safe toolset) for "Über mich" --}}
                        <div class="pt-3 border-t border-dashed border-[#e5edf5] min-w-0">
                            <label for="ucp-bio" class="block text-[13px] font-semibold text-[#061b31] mb-1.5">Über mich</label>
                            <x-astra-editor
                                id="ucp-bio"
                                name="bio"
                                :value="old('bio', $user->bio ?? '')"
                                :rows="4"
                                :required="false"
                                toolset="compact"
                                :showPreview="true"
                                placeholder="Erzähle kurz etwas über dich …"
                            />
                            @error('bio') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                        </div>

                        <div class="pt-3 border-t border-dashed border-[#e5edf5] space-y-2 text-[13px] text-[#273951]">
                            <div class="text-[12.5px] font-semibold text-[#061b31]">Privatsphäre &amp; Gästebuch</div>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="show_email" value="1" @checked(old('show_email', $user->show_email))>
                                <span>E-Mail-Adresse im Profil anzeigen</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="guestbook_enabled" value="1" @checked(old('guestbook_enabled', $user->guestbook_enabled ?? true))>
                                <span>Öffentliches Profil-Gästebuch aktivieren</span>
                            </label>
                        </div>
                    </div>

                    <div class="px-4 sm:px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
                        <button type="submit" class="ov1-btn-primary ov1-btn-md">Profil speichern</button>
                    </div>
                </form>

            @elseif ($activeTab === 'avatar')
                {{-- 2. Avatar & Banner Card --}}
                <form method="POST" action="{{ route('ucp.avatar.update') }}" enctype="multipart/form-data" id="ucp-avatar" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden min-w-0">
                    @csrf
                    <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                        <h2 class="text-[15px] font-semibold text-[#061b31]">Avatar &amp; Profilbanner</h2>
                    </div>

                    <div class="p-4 sm:p-5 space-y-4 min-w-0">
                        @php $currentAvatar = $user->resolvedAvatarUrl(); @endphp
                        <div class="flex flex-col sm:flex-row items-start gap-4 min-w-0">
                            <div class="w-[84px] h-[84px] rounded-full border border-[#e5edf5] bg-[#f8fafd] flex items-center justify-center text-[11px] text-[#64748d] overflow-hidden shrink-0">
                                @if ($currentAvatar)
                                    <img src="{{ $currentAvatar }}" alt="Aktueller Avatar" class="w-full h-full object-cover">
                                @else
                                    <span>Kein Avatar</span>
                                @endif
                            </div>

                            <div class="flex-1 w-full min-w-0 space-y-3">
                                <div class="min-w-0">
                                    <label for="ucp-avatar-file" class="block text-[12.5px] font-semibold text-[#273951] mb-1">Avatar hochladen</label>
                                    <x-file-input id="ucp-avatar-file" name="avatar_file" accept="image/jpeg,image/png,image/gif,image/webp" buttonText="Bild auswählen" emptyText="Keine Datei ausgewählt" />
                                    <p class="mt-1 text-[11.5px] text-[#51627A]">Erlaubt: JPG, PNG, GIF, WebP · Max. 2 MB · Empfohlen: quadratisch (z. B. 256 × 256 px)</p>
                                    @error('avatar_file') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                                </div>
                                <div class="min-w-0">
                                    <label for="ucp-avatar-url" class="block text-[12.5px] font-semibold text-[#273951] mb-1">Oder direkte Bild-URL</label>
                                    <input id="ucp-avatar-url" type="url" name="avatar_url" value="{{ old('avatar_url', $user->externalAvatarUrl()) }}" placeholder="https://..." class="obb-input w-full max-w-full">
                                    @error('avatar_url') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-dashed border-[#e5edf5] space-y-2.5 min-w-0">
                            <div>
                                <label for="ucp-banner-file" class="block text-[12.5px] font-semibold text-[#273951] mb-1">Optionales Profilbanner hochladen</label>
                                <x-file-input id="ucp-banner-file" name="banner_file" accept="image/jpeg,image/png,image/gif,image/webp" buttonText="Banner auswählen" emptyText="Keine Datei ausgewählt" />
                                <p class="mt-1 text-[11.5px] text-[#51627A]">Erlaubt: JPG, PNG, GIF, WebP · Max. 4 MB · Empfohlen: 1200 × 300 px (4:1). Größere Bilder lassen sich direkt unten zuschneiden.</p>
                                @error('banner_file') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                            </div>

                            <div id="ucp-banner-cropper" class="hidden rounded-[8px] border border-[#dce4ef] bg-[#f8fafd] p-3.5 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-[12.5px] font-semibold text-[#061b31]">Banner-Ausschnitt wählen (1200 × 300 px)</span>
                                    <span class="text-[11.5px] text-[#51627A]">Ziehen zum Verschieben · Zoom anpassen</span>
                                </div>

                                <div id="ucp-banner-stage" class="relative w-full aspect-[4/1] rounded-[6px] overflow-hidden border border-[#00a6f4]/50 bg-[#0b1528] cursor-grab active:cursor-grabbing select-none touch-none">
                                    <canvas id="ucp-banner-canvas" width="1200" height="300" class="w-full h-full block"></canvas>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <label class="flex items-center gap-2.5 flex-1 min-w-[160px] text-[12px] font-medium text-[#273951]">
                                        <span class="shrink-0">Zoom</span>
                                        <input id="ucp-banner-zoom" type="range" min="1" max="2.5" step="0.01" value="1" class="flex-1 accent-[#00a6f4]">
                                        <span id="ucp-banner-zoom-val" class="text-[11.5px] text-[#51627A] w-10 text-right tabular-nums">100%</span>
                                    </label>
                                    <button type="button" id="ucp-banner-reset" class="ov1-btn-secondary ov1-btn-sm">Zurücksetzen</button>
                                </div>
                            </div>

                            @if ($user->resolvedBannerUrl())
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <span class="text-[12px] font-medium text-[#046c3a]">Eigenes Profilbanner aktiv</span>
                                    <button type="submit" name="remove_banner" value="1" class="ov1-btn-danger-quiet ov1-btn-sm">Banner entfernen</button>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="px-4 sm:px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex flex-wrap items-center justify-end gap-2">
                        @if ($currentAvatar)
                            <button type="submit" name="remove_avatar" value="1" class="ov1-btn-danger-quiet ov1-btn-md">Avatar entfernen</button>
                        @endif
                        <button type="submit" class="ov1-btn-primary ov1-btn-md">Speichern</button>
                    </div>
                </form>

                <script>
                (function() {
                    var form = document.getElementById('ucp-avatar');
                    var fileInput = document.getElementById('ucp-banner-file');
                    var cropper = document.getElementById('ucp-banner-cropper');
                    var stage = document.getElementById('ucp-banner-stage');
                    var canvas = document.getElementById('ucp-banner-canvas');
                    var zoomInput = document.getElementById('ucp-banner-zoom');
                    var zoomVal = document.getElementById('ucp-banner-zoom-val');
                    var resetBtn = document.getElementById('ucp-banner-reset');
                    if (!form || !fileInput || !cropper || !stage || !canvas) return;

                    var ctx = canvas.getContext('2d');
                    var img = null, zoom = 1, offsetX = 0, offsetY = 0, dragging = false, lastX = 0, lastY = 0, cropReady = false, submittingCropped = false;

                    function clampOffsets() {
                        if (!img) return;
                        var baseScale = Math.max(canvas.width / img.width, canvas.height / img.height);
                        var maxX = Math.max(0, (img.width * baseScale * zoom - canvas.width) / 2);
                        var maxY = Math.max(0, (img.height * baseScale * zoom - canvas.height) / 2);
                        offsetX = Math.max(-maxX, Math.min(maxX, offsetX));
                        offsetY = Math.max(-maxY, Math.min(maxY, offsetY));
                    }
                    function draw() {
                        if (!img || !ctx) return;
                        clampOffsets();
                        var baseScale = Math.max(canvas.width / img.width, canvas.height / img.height);
                        var drawW = img.width * baseScale * zoom, drawH = img.height * baseScale * zoom;
                        ctx.clearRect(0, 0, canvas.width, canvas.height);
                        ctx.drawImage(img, (canvas.width - drawW) / 2 + offsetX, (canvas.height - drawH) / 2 + offsetY, drawW, drawH);
                    }
                    fileInput.addEventListener('change', function() {
                        var file = fileInput.files && fileInput.files[0];
                        if (!file || !file.type.startsWith('image/')) { cropper.classList.add('hidden'); cropReady = false; return; }
                        var reader = new FileReader();
                        reader.onload = function(ev) {
                            var loaded = new Image();
                            loaded.onload = function() {
                                img = loaded; zoom = 1; offsetX = 0; offsetY = 0; zoomInput.value = '1'; zoomVal.textContent = '100%';
                                cropReady = true; cropper.classList.remove('hidden'); draw();
                            };
                            loaded.src = ev.target.result;
                        };
                        reader.readAsDataURL(file);
                    });
                    zoomInput.addEventListener('input', function() { zoom = parseFloat(zoomInput.value) || 1; zoomVal.textContent = Math.round(zoom * 100) + '%'; draw(); });
                    resetBtn.addEventListener('click', function() { zoom = 1; offsetX = 0; offsetY = 0; zoomInput.value = '1'; zoomVal.textContent = '100%'; draw(); });
                    stage.addEventListener('pointerdown', function(e) { if (!cropReady) return; dragging = true; lastX = e.clientX; lastY = e.clientY; stage.setPointerCapture(e.pointerId); });
                    stage.addEventListener('pointermove', function(e) {
                        if (!dragging || !cropReady) return;
                        var rect = stage.getBoundingClientRect();
                        offsetX += (e.clientX - lastX) * (canvas.width / Math.max(1, rect.width));
                        offsetY += (e.clientY - lastY) * (canvas.height / Math.max(1, rect.height));
                        lastX = e.clientX; lastY = e.clientY; draw();
                    });
                    stage.addEventListener('pointerup', function() { dragging = false; });
                    stage.addEventListener('pointercancel', function() { dragging = false; });
                    form.addEventListener('submit', function(e) {
                        if (submittingCropped || !cropReady || !img) return;
                        if (e.submitter && (e.submitter.name === 'remove_avatar' || e.submitter.name === 'remove_banner')) return;
                        if (typeof DataTransfer === 'undefined') return;
                        e.preventDefault();
                        canvas.toBlob(function(blob) {
                            if (blob) { var dt = new DataTransfer(); dt.items.add(new File([blob], 'banner-cropped.jpg', { type: 'image/jpeg' })); fileInput.files = dt.files; }
                            submittingCropped = true; form.submit();
                        }, 'image/jpeg', 0.90);
                    });
                })();
                </script>

            @elseif ($activeTab === 'signatur')
                {{-- 3. Dedicated Signature Form (independent partial save; never wipes Profile fields) --}}
                <form method="POST" action="{{ route('ucp.profile.update') }}" id="ucp-signatur" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden min-w-0">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="ucp_section" value="signatur">

                    <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                        <h2 class="text-[15px] font-semibold text-[#061b31]">Signatur bearbeiten</h2>
                    </div>

                    <div class="p-4 sm:p-5 space-y-3 min-w-0">
                        <x-astra-editor
                            id="ucp-signature"
                            name="signature"
                            :value="old('signature', $user->signature ?? '')"
                            :rows="5"
                            :required="false"
                            toolset="compact"
                            :showPreview="true"
                            placeholder="Optionale Signatur unter deinen Beiträgen …"
                        />
                        @error('signature') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                    </div>

                    <div class="px-4 sm:px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
                        <button type="submit" class="ov1-btn-primary ov1-btn-md">Signatur speichern</button>
                    </div>
                </form>

            @elseif ($activeTab === 'konto')
                {{-- 4. Account, Password & Sessions --}}
                <form method="POST" action="{{ route('ucp.account.update') }}" id="ucp-konto" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden min-w-0">
                    @csrf
                    @method('PUT')
                    <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                        <h2 class="text-[15px] font-semibold text-[#061b31]">E-Mail &amp; Passwort ändern</h2>
                    </div>

                    <div class="p-4 sm:p-5 space-y-3.5 min-w-0">
                        <div class="min-w-0">
                            <label for="ucp-email" class="block text-[12.5px] font-semibold text-[#273951] mb-1">E-Mail-Adresse</label>
                            <input id="ucp-email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="obb-input w-full max-w-full">
                            @error('email') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                        </div>
                        <div class="min-w-0">
                            <label for="ucp-current-password" class="block text-[12.5px] font-semibold text-[#273951] mb-1">Aktuelles Passwort</label>
                            <input id="ucp-current-password" type="password" name="current_password" class="obb-input w-full max-w-full" placeholder="Nur nötig bei Passwortänderung">
                            @error('current_password') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 min-w-0">
                            <div class="min-w-0">
                                <label for="ucp-password" class="block text-[12.5px] font-semibold text-[#273951] mb-1">Neues Passwort</label>
                                <input id="ucp-password" type="password" name="password" class="obb-input w-full max-w-full">
                                @error('password') <p class="mt-1 text-[12px] text-[#be123c]">{{ $message }}</p> @enderror
                            </div>
                            <div class="min-w-0">
                                <label for="ucp-password-confirm" class="block text-[12.5px] font-semibold text-[#273951] mb-1">Passwort bestätigen</label>
                                <input id="ucp-password-confirm" type="password" name="password_confirmation" class="obb-input w-full max-w-full">
                            </div>
                        </div>
                    </div>

                    <div class="px-4 sm:px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
                        <button type="submit" class="ov1-btn-primary ov1-btn-md">Kontodaten speichern</button>
                    </div>
                </form>

                <section id="ucp-sitzungen" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden min-w-0">
                    <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-[15px] font-semibold text-[#061b31]">Sitzungen &amp; Verifizierung</h2>
                        @if ($user->email_verified_at)
                            <x-status-badge variant="success">E-Mail bestätigt</x-status-badge>
                        @elseif (\App\Models\Setting::getValue('require_email_verification', '0') === '1')
                            <x-status-badge variant="warning">E-Mail unbestätigt</x-status-badge>
                        @endif
                    </div>

                    <div class="p-4 sm:p-5 space-y-4 min-w-0">
                        @if (! $user->email_verified_at && \App\Models\Setting::getValue('require_email_verification', '0') === '1')
                            <div class="rounded-[6px] bg-[#fff2d8] border border-[#f9b900]/45 p-3 flex flex-wrap items-center justify-between gap-2 text-[12.5px] text-[#805100]">
                                <span>Deine E-Mail-Adresse (<strong>{{ $user->email }}</strong>) ist noch nicht bestätigt.</span>
                                <form method="POST" action="{{ route('verification.resend') }}" class="inline">
                                    @csrf
                                    <button type="submit" class="ov1-btn-secondary ov1-btn-sm">Bestätigungslink erneut senden</button>
                                </form>
                            </div>
                        @endif

                        <div class="space-y-2">
                            @if ($sessionDriver === 'database')
                                <div class="text-[12.5px] font-semibold text-[#061b31]">Aktive Anmeldungen ({{ ($activeSessions ?? collect())->count() }})</div>
                                @forelse (($activeSessions ?? collect()) as $sess)
                                    <div class="px-3 py-2 rounded-[5px] bg-[#f8fafd] border border-[#e5edf5] flex flex-wrap items-center justify-between gap-2 text-[12px]">
                                        <div class="min-w-0">
                                            <div class="font-medium text-[#061b31] truncate max-w-xs">{{ \Illuminate\Support\Str::limit((string) ($sess->user_agent ?? 'Unbekanntes Gerät'), 60) }}</div>
                                            <div class="text-[#64748d]">IP: {{ $sess->ip_address ?: '–' }} · Aktiv: {{ \Carbon\Carbon::createFromTimestamp((int) $sess->last_activity)->format('d.m.Y H:i') }}</div>
                                        </div>
                                        @if (isset($currentSessionId) && $sess->id === $currentSessionId)
                                            <x-status-badge variant="info">Aktuelle Sitzung</x-status-badge>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-[12px] text-[#64748d]">Aktuelle Sitzung aktiv.</p>
                                @endforelse
                            @else
                                <div class="text-[12.5px] font-semibold text-[#061b31]">Aktuelle Sitzung</div>
                                <div class="px-3 py-2.5 rounded-[5px] bg-[#f8fafd] border border-[#e5edf5] flex flex-wrap items-center justify-between gap-2 text-[12.5px] text-[#51627A]">
                                    <span>Dateibasierte Sitzungen sind aktiv (einzelne Geräte werden bei diesem Sitzungstreiber nicht zentral gelistet).</span>
                                    <x-status-badge variant="info">Aktive Sitzung</x-status-badge>
                                </div>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('ucp.security.sessions.revoke-others') }}" class="pt-3 border-t border-dashed border-[#e5edf5] flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            @csrf
                            <input type="password" name="current_password" required placeholder="Aktuelles Passwort zur Bestätigung …" class="obb-input flex-1 min-w-0">
                            <button type="submit" class="ov1-btn-secondary ov1-btn-sm shrink-0">Andere Sitzungen abmelden</button>
                        </form>
                    </div>
                </section>

            @elseif ($activeTab === 'kontakte')
                {{-- 5. Buddy & Ignore List --}}
                <section id="ucp-beziehungen" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden min-w-0">
                    <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                        <h2 class="text-[15px] font-semibold text-[#061b31]">Kontakte (Buddy- &amp; Ignorier-Liste)</h2>
                    </div>

                    <div class="p-4 sm:p-5 space-y-4 min-w-0">
                        <form method="POST" action="{{ route('ucp.relations.store') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 min-w-0">
                            @csrf
                            <input type="text" name="username" required placeholder="Benutzername…" class="obb-input flex-1 min-w-0 max-w-full">
                            <select name="type" class="obb-input sm:w-40 max-w-full">
                                <option value="buddy">Buddy-Liste</option>
                                <option value="ignore">Ignorier-Liste</option>
                            </select>
                            <button type="submit" class="ov1-btn-primary ov1-btn-sm shrink-0">Hinzufügen</button>
                        </form>
                        @error('username') <p class="text-[12px] text-[#be123c]">{{ $message }}</p> @enderror

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-dashed border-[#e5edf5]">
                            <div class="min-w-0">
                                <div class="text-[12.5px] font-semibold text-[#061b31] mb-1.5">Buddies ({{ $buddies->count() }})</div>
                                @forelse ($buddies as $b)
                                    <div class="flex items-center justify-between gap-2 py-1 text-[13px]">
                                        <a href="{{ route('members.show', $b->targetUser) }}" class="font-medium truncate">{{ $b->targetUser->name }}</a>
                                        <form method="POST" action="{{ route('ucp.relations.destroy', $b) }}" class="inline shrink-0">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-[12px] text-[#be123c] hover:underline bg-transparent border-0 cursor-pointer">Entfernen</button>
                                        </form>
                                    </div>
                                @empty
                                    <p class="text-[12px] text-[#64748d]">Keine Buddies eingetragen.</p>
                                @endforelse
                            </div>

                            <div class="min-w-0">
                                <div class="text-[12.5px] font-semibold text-[#061b31] mb-1.5">Ignoriert ({{ $ignored->count() }})</div>
                                @forelse ($ignored as $ig)
                                    <div class="flex items-center justify-between gap-2 py-1 text-[13px]">
                                        <span class="truncate text-[#273951]">{{ $ig->targetUser->name }}</span>
                                        <form method="POST" action="{{ route('ucp.relations.destroy', $ig) }}" class="inline shrink-0">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-[12px] text-[#be123c] hover:underline bg-transparent border-0 cursor-pointer">Entfernen</button>
                                        </form>
                                    </div>
                                @empty
                                    <p class="text-[12px] text-[#64748d]">Niemand ignoriert.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </section>

            @elseif ($activeTab === 'abonnements')
                {{-- 6. Subscriptions (Abonnierte Themen) --}}
                <section id="ucp-abonnements" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden min-w-0">
                    <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between gap-2">
                        <h2 class="text-[15px] font-semibold text-[#061b31]">Abonnierte Themen</h2>
                        <span class="text-[12px] text-[#64748d] tabular-nums">{{ $subscriptions->count() }}</span>
                    </div>

                    <div class="divide-y divide-[#edf2f7]">
                        @forelse ($subscriptions as $sub)
                            <div class="px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 hover:bg-[#f8fafd] transition-colors min-w-0">
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('forum.thread', $sub->thread) }}" class="text-[14px] font-semibold text-[#061b31] hover:text-[#00a6f4] break-words">
                                        {{ $sub->thread->title }}
                                    </a>
                                    <div class="text-[12px] text-[#64748d] mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                        <span>in {{ $sub->thread->board->title }}</span>
                                        @if ($sub->thread->lastPost)
                                            <span class="text-[#cbd5e1]">·</span>
                                            <span>Letzter Beitrag: {!! \App\Support\HumanDate::html($sub->thread->lastPost->created_at) !!} von <strong class="text-[#273951]">{{ $sub->thread->lastPost->user->name }}</strong></span>
                                        @endif
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('forum.thread.subscribe', $sub->thread) }}" class="shrink-0">
                                    @csrf
                                    <button type="submit" class="obb-btn-danger">Abbestellen</button>
                                </form>
                            </div>
                        @empty
                            <div class="px-4 sm:px-5 py-8 text-center text-[13px] text-[#64748d]">
                                Du hast noch keine Themen abonniert.
                            </div>
                        @endforelse
                    </div>
                </section>
            @endif
        </div>
    </div>

    <script>
    // Backward compatibility for legacy #ucp-* anchor links
    (function () {
        var map = {
            '#ucp-profil': 'profil',
            '#ucp-avatar': 'avatar',
            '#ucp-signatur': 'signatur',
            '#ucp-konto': 'konto',
            '#ucp-sitzungen': 'konto',
            '#ucp-beziehungen': 'kontakte',
            '#ucp-favoriten': 'abonnements',
            '#ucp-abonnements': 'abonnements'
        };
        var hash = window.location.hash;
        if (hash && map[hash]) {
            var currentTab = @json($activeTab);
            if (map[hash] !== currentTab) {
                var url = new URL(window.location.href);
                url.searchParams.set('tab', map[hash]);
                url.hash = '';
                window.location.replace(url.toString());
            }
        }
    })();
    </script>
@endsection
