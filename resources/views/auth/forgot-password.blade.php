@extends('layouts.astra')

@section('title', 'Passwort vergessen – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Passwort vergessen"
        subtitle="Gib deine E-Mail-Adresse ein, um einen Link zum Zurücksetzen deines Passworts zu erhalten."
    />

    <div class="py-4 sm:py-6">
        <div class="max-w-[460px] mx-auto rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
            <form method="POST" action="{{ route('password.email') }}" class="p-6 sm:p-8 space-y-5">
                @csrf

                <div>
                    <label for="forgot-email" class="block text-[13px] font-medium text-[#061b31] mb-2">E-Mail-Adresse</label>
                    <input
                        id="forgot-email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="name@beispiel.de"
                        class="w-full h-[44px] px-3.5 rounded-[5px] border {{ $errors->has('email') ? 'border-[#b42331]' : 'border-[#7d8ca3]' }} bg-white text-[14px] text-[#061b31] focus:outline-none focus:border-[#00a6f4] focus:ring-2 focus:ring-[#00a6f4]/15"
                    >
                    @error('email')
                        <p class="mt-1.5 text-[12.5px] text-[#b42331] font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-2.5 pt-1">
                    <button type="submit" class="ov1-btn-primary ov1-btn-lg w-full">
                        Link anfordern
                    </button>
                    <div class="text-center">
                        <a href="{{ route('login') }}" class="ov1-btn-quiet ov1-btn-sm">
                            Zurück zur Anmeldung
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
