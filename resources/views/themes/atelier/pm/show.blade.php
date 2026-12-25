@extends('layouts.astra')

@section('title', $privateMessage->subject.' – PN-Box')

@section('ov1_fullbleed')
    @php
        $isSystemPm = (bool) $privateMessage->is_system;
        $senderAvatar = $isSystemPm ? null : $privateMessage->sender?->resolvedAvatarUrl();
    @endphp


    <x-page-header
        :title="$privateMessage->subject"
        :subtitle="($isSystemPm ? 'Systemnachricht' : 'Von '.$privateMessage->sender->name).' an '.$privateMessage->recipient->name.' · '.$privateMessage->created_at->format('d.m.Y, H:i').' Uhr'"
    >
        <x-slot:actions>
            <a href="{{ route('pm.index') }}" class="ov1-btn-secondary ov1-btn-md">← Zurück zur PN-Box</a>
            @if (! $isSystemPm)
                <a href="{{ route('pm.create', ['reply_to' => $privateMessage->id]) }}" class="ov1-btn-primary ov1-btn-md">Antworten</a>
            @endif
            <form method="POST" action="{{ route('pm.destroy', $privateMessage) }}" class="inline" onsubmit="return confirm('Nachricht wirklich löschen?')">
                @csrf @method('DELETE')
                <button type="submit" class="ov1-btn-danger-quiet ov1-btn-md">Löschen</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <article class="at-card overflow-hidden">
        <div class="px-5 py-4 bg-[var(--at-surface-alt)] border-b border-[var(--at-rule)] flex items-center gap-3">
            @if ($isSystemPm)
                <span class="w-10 h-10 rounded-[10px] bg-[var(--at-accent)] text-[#FCFBF8] flex items-center justify-center font-bold shrink-0">✦</span>
                <div>
                    <div class="font-semibold text-[var(--at-accent)]">Systemnachricht</div>
                    <div class="text-[12px] text-[var(--at-muted)]">An: {{ $privateMessage->recipient->name }}</div>
                </div>
            @else
                @if ($senderAvatar)
                    <img src="{{ $senderAvatar }}" alt="" aria-hidden="true" class="w-10 h-10 rounded-full object-cover border border-[var(--at-rule-strong)] shrink-0">
                @else
                    <span aria-hidden="true" class="w-10 h-10 rounded-full bg-[var(--at-colophon-bg)] text-[#FCFBF8] text-[14px] font-semibold flex items-center justify-center shrink-0">{{ strtoupper(mb_substr($privateMessage->sender->name, 0, 1)) }}</span>
                @endif
                <div>
                    <a href="{{ route('members.show', $privateMessage->sender) }}" class="obb-role-text font-semibold text-[15px] hover:underline" style="{{ $privateMessage->sender->group?->roleCssVars() ?? '' }}">{{ $privateMessage->sender->name }}</a>
                    <div class="text-[12px] text-[var(--at-muted)]">An: {{ $privateMessage->recipient->name }} · {{ $privateMessage->created_at->format('d.m.Y, H:i') }} Uhr</div>
                </div>
            @endif
        </div>

        <div class="p-6 sm:p-8 ov1-post-body text-[15.5px] leading-[1.75] text-[var(--at-ink)]">
            {!! \App\Support\BbCode::render($privateMessage->body) !!}
        </div>
    </article>
@endsection
