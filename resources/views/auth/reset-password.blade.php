@extends('layouts.astra')

@section('title', 'Neues Passwort setzen – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Neues Passwort setzen"
        subtitle="Vergib ein neues, sicheres Passwort für dein Benutzerkonto."
    />

    <div class="py-4 sm:py-6">
        <div class="max-w-[460px] mx-auto rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
            <form method="POST" action="{{ route('password.update') }}" class="p-6 sm:p-8 space-y-5">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="reset-email" class="block text-[13px] font-medium text-[#061b31] mb-2">E-Mail-Adresse</label>
                    <input
                        id="reset-email"
                        type="email"
                        name="email"
                        value="{{ old('email', $email) }}"
                        required
                        autocomplete="email"
                        class="w-full h-[44px] px-3.5 rounded-[5px] border {{ $errors->has('email') ? 'border-[#b42331]' : 'border-[#7d8ca3]' }} bg-white text-[14px] text-[#061b31] focus:outline-none focus:border-[#00a6f4] focus:ring-2 focus:ring-[#00a6f4]/15"
                    >
                    @error('email')
                        <p class="mt-1.5 text-[12.5px] text-[#b42331] font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="reset-password" class="block text-[13px] font-medium text-[#061b31] mb-2">Neues Passwort</label>
                    <input
                        id="reset-password"
                        type="password"
                        name="password"
                        required
                        autocomplete="new-password"
                        class="w-full h-[44px] px-3.5 rounded-[5px] border {{ $errors->has('password') ? 'border-[#b42331]' : 'border-[#7d8ca3]' }} bg-white text-[14px] text-[#061b31] focus:outline-none focus:border-[#00a6f4] focus:ring-2 focus:ring-[#00a6f4]/15"
                    >
                    @error('password')
                        <p class="mt-1.5 text-[12.5px] text-[#b42331] font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="reset-password-confirm" class="block text-[13px] font-medium text-[#061b31] mb-2">Passwort bestätigen</label>
                    <input
                        id="reset-password-confirm"
                        type="password"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        class="w-full h-[44px] px-3.5 rounded-[5px] border border-[#7d8ca3] bg-white text-[14px] text-[#061b31] focus:outline-none focus:border-[#00a6f4] focus:ring-2 focus:ring-[#00a6f4]/15"
                    >
                </div>

                <div class="pt-1">
                    <button type="submit" class="ov1-btn-primary ov1-btn-lg w-full">
                        Passwort speichern
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
