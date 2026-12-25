@extends('layouts.acp')

@section('title', 'Massenbenachrichtigungen')

@section('content')
    <form method="POST" action="{{ route('acp.mass-pm.send') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        @csrf
        <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Rundnachricht an die Community senden</h2>
                <p class="text-[12px] text-[#64748d] mt-0.5">Erreiche alle aktiven Mitglieder oder gezielt einzelne Benutzergruppen als Systemnachricht oder mit deinem Account.</p>
            </div>
            <span class="px-2.5 py-1 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[#00a6f4] acp-mono text-[11px] font-semibold">
                {{ $totalActiveUsers }} aktive Mitglieder
            </span>
        </div>

        <div class="p-5 space-y-5">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                {{-- 1. Recipient Scope --}}
                <div class="rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] p-4 space-y-3">
                    <div class="text-[12.5px] font-semibold text-[#061b31]">1. Empfänger wählen</div>
                    <div class="space-y-2 text-[12.5px] text-[#273951]">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="target_mode" value="all" @checked(old('target_mode', 'all') === 'all') onchange="document.getElementById('mass-pm-groups').style.display='none'">
                            <span>Alle aktiven Mitglieder ({{ $totalActiveUsers }})</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="target_mode" value="groups" @checked(old('target_mode') === 'groups') onchange="document.getElementById('mass-pm-groups').style.display='grid'">
                            <span>Bestimmte Benutzergruppen</span>
                        </label>
                    </div>

                    <div id="mass-pm-groups" class="grid grid-cols-1 gap-1.5 pt-2 border-t border-dashed border-[#d4dee9]" style="{{ old('target_mode') === 'groups' ? '' : 'display:none;' }}">
                        @foreach ($groups as $g)
                            <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-[4px] bg-white border border-[#e5edf5] cursor-pointer text-[12px]">
                                <span class="inline-flex items-center gap-1.5 min-w-0">
                                    <input type="checkbox" name="group_ids[]" value="{{ $g->id }}" @checked(in_array($g->id, (array) old('group_ids', [])))>
                                    <span class="font-medium truncate" style="color: {{ $g->badge_color }}">{{ $g->title }}</span>
                                </span>
                                <span class="acp-mono text-[10.5px] text-[#64748d]">{{ $g->users_count }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="pt-2 border-t border-dashed border-[#d4dee9]">
                        <label class="inline-flex items-center gap-2 cursor-pointer text-[12px] text-[#061b31] font-medium">
                            <input type="checkbox" name="include_self" value="1" @checked(old('include_self', true))>
                            <span>Kopie auch an mich selbst senden</span>
                        </label>
                    </div>
                </div>

                {{-- 2. Sender Mode --}}
                <div class="rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] p-4 space-y-3">
                    <div class="text-[12.5px] font-semibold text-[#061b31]">2. Absender</div>
                    <div class="space-y-2.5 text-[12.5px] text-[#273951]">
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="radio" name="sender_mode" value="system" class="mt-0.5" @checked(old('sender_mode', 'system') === 'system')>
                            <span>
                                <strong class="block text-[#061b31]">Systemnachricht (Empfohlen)</strong>
                                <span class="text-[11.5px] text-[#64748d]">Erscheint als neutrale Systemmeldung ohne deinen persönlichen Account und ohne deinen Postausgang zu füllen.</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="radio" name="sender_mode" value="self" class="mt-0.5" @checked(old('sender_mode') === 'self')>
                            <span>
                                <strong class="block text-[#061b31]">Mein Account ({{ auth()->user()->name }})</strong>
                                <span class="text-[11.5px] text-[#64748d]">Mitglieder sehen dich als Absender und können dir direkt antworten.</span>
                            </span>
                        </label>
                    </div>
                </div>

                {{-- 3. Delivery Channel --}}
                <div class="rounded-[6px] bg-[#f8fafd] border border-[#e5edf5] p-4 space-y-3">
                    <div class="text-[12.5px] font-semibold text-[#061b31]">3. Versandkanal</div>
                    <div class="space-y-2 text-[12.5px] text-[#273951]">
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="radio" name="channel" value="pm" class="mt-0.5" @checked(old('channel', 'pm') === 'pm')>
                            <span>
                                <strong class="block text-[#061b31]">Nur PN-Box (Private Nachricht)</strong>
                                <span class="text-[11.5px] text-[#64748d]">Landet direkt im Posteingang inkl. Glocken-Benachrichtigung.</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="radio" name="channel" value="email" class="mt-0.5" @checked(old('channel') === 'email')>
                            <span>
                                <strong class="block text-[#061b31]">Nur E-Mail Newsletter</strong>
                                <span class="text-[11.5px] text-[#64748d]">Versendet eine E-Mail an die hinterlegte Adresse der Mitglieder.</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="radio" name="channel" value="both" class="mt-0.5" @checked(old('channel') === 'both')>
                            <span>
                                <strong class="block text-[#061b31]">PN-Box + E-Mail kombiniert</strong>
                                <span class="text-[11.5px] text-[#64748d]">Maximale Reichweite für wichtige Ankündigungen.</span>
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Betreff</label>
                <input type="text" name="subject" value="{{ old('subject') }}" required placeholder="z. B. Wichtiges Update für unsere Community" class="obb-input w-full">
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#50617a] mb-1">Nachricht (BBCode wird in der PN-Box unterstützt)</label>
                <textarea name="body" rows="8" required placeholder="Hallo zusammen,&#10;&#10;wir haben tolle Neuigkeiten für euch…" class="obb-input w-full leading-relaxed">{{ old('body') }}</textarea>
            </div>
        </div>

        <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-between gap-3">
            <span class="text-[11.5px] text-[#64748d]">Jeder Versand wird automatisch im Audit-Log protokolliert.</span>
            <button type="submit" class="acp-btn-primary" onclick="return confirm('Rundnachricht jetzt wirklich versenden?')">Jetzt versenden <span>›</span></button>
        </div>
    </form>
@endsection
