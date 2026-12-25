@extends('layouts.astra')

@section('title', 'Anmelden – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Anmelden"
        subtitle="Willkommen zurück! Melde dich an, um mitzudiskutieren und deine Benachrichtigungen zu sehen."
    />

    <div class="py-4 sm:py-6">
        <div class="max-w-md mx-auto rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
            <form method="POST" action="{{ route('login') }}" class="p-6 sm:p-8 space-y-5">
                @csrf

                <div>
                    <label for="login-name" class="block text-[13.5px] font-medium text-[#061b31] mb-1.5">Benutzername</label>
                    <input
                        id="login-name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        autofocus
                        autocomplete="username"
                        class="w-full h-[42px] px-3.5 rounded-[5px] border {{ $errors->has('name') ? 'border-[#d8351e]' : 'border-[#d4dee9]' }} bg-white text-[14.5px] text-[#061b31] focus:outline-none focus:border-[#00a6f4] focus:ring-2 focus:ring-[#00a6f4]/15"
                    >
                    @error('name')
                        <p class="mt-1.5 text-[12.5px] text-[#be123c] font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="login-password" class="text-[13.5px] font-medium text-[#061b31]">Passwort</label>
                        <a href="{{ route('password.request') }}" class="text-[12.5px] text-[#00a6f4] hover:underline font-medium">Passwort vergessen?</a>
                    </div>
                    <div class="relative">
                        <input
                            id="login-password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            class="w-full h-[42px] pl-3.5 pr-11 rounded-[5px] border border-[#d4dee9] bg-white text-[14.5px] text-[#061b31] focus:outline-none focus:border-[#00a6f4] focus:ring-2 focus:ring-[#00a6f4]/15"
                        >
                        <button
                            type="button"
                            onclick="const i = document.getElementById('login-password'); i.type = i.type === 'password' ? 'text' : 'password';"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-[#64748d] hover:text-[#061b31] bg-transparent border-0 cursor-pointer"
                            title="Passwort anzeigen / verbergen"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-[13.5px] text-[#50617a] cursor-pointer">
                    <input type="checkbox" name="remember" value="1" checked class="rounded border-[#d4dee9] text-[#00a6f4]">
                    <span>Angemeldet bleiben</span>
                </label>

                <button type="submit" class="ov1-btn-primary ov1-btn-lg w-full">
                    Anmelden
                </button>

                @if (($obbSettings['registration_enabled'] ?? '1') === '1')
                    <div class="pt-4 border-t border-dashed border-[#e5edf5] text-center text-[13.5px] text-[#50617a]">
                        Noch kein Benutzerkonto?
                        <a href="{{ route('register') }}" class="font-semibold text-[#00a6f4] hover:underline ml-1">Jetzt registrieren</a>
                    </div>
                @endif
            </form>
        </div>
    </div>
@endsection

@section('content')
    <div class="max-w-md mx-auto bg-white border border-[#e5edf5] rounded-[6px] p-6 space-y-4">
        <h1 class="text-[22px] font-semibold">Anmelden</h1>
        <form method="POST" action="{{ route('login') }}" class="space-y-3">
            @csrf
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Benutzername" class="obb-input w-full">
            <input type="password" name="password" required placeholder="Passwort" class="obb-input w-full">
            <button type="submit" class="obb-btn w-full">Anmelden</button>
        </form>
    </div>
@endsection
