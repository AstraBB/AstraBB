@extends('layouts.astra')

@section('title', $privateMessage->subject.' – PN-Box')

@section('content')
    @php
        $isSystemPm = (bool) $privateMessage->is_system;
        $senderAvatar = $isSystemPm ? null : $privateMessage->sender?->resolvedAvatarUrl();
    @endphp

    <div class="flex items-center justify-between gap-2">
        <a href="{{ route('pm.index') }}" class="obb-btn">&laquo; Zurück zur PN-Box</a>
        <div class="flex items-center gap-1.5">
            @if (! $isSystemPm)
                <a href="{{ route('pm.create', ['reply_to' => $privateMessage->id]) }}" class="obb-btn">Antworten</a>
            @endif
            <form method="POST" action="{{ route('pm.destroy', $privateMessage) }}" class="inline" onsubmit="return confirm('Nachricht löschen?')">
                @csrf @method('DELETE')
                <button type="submit" class="obb-btn-danger">Löschen</button>
            </form>
        </div>
    </div>

    <table class="obb-table">
        <thead>
            <tr class="obb-tablecat">
                <th colspan="2" class="px-2 py-1 text-left">{{ $privateMessage->subject }}</th>
            </tr>
            <tr class="obb-tabletitle">
                <th class="w-48 px-2 py-1 text-left">Absender</th>
                <th class="px-2 py-1 text-left">Nachricht (gesendet am {{ $privateMessage->created_at->format('d.m.Y H:i') }})</th>
            </tr>
        </thead>
        <tbody>
            <tr class="obb-tablea">
                <td class="obb-post-author px-4 py-4 align-top">
                    <div class="flex md:flex-col items-center md:items-start gap-3 md:gap-2.5">
                        @if ($isSystemPm)
                            <span class="w-14 h-14 md:w-[120px] md:h-[120px] rounded-[8px] flex items-center justify-center text-white font-bold text-[22px] md:text-[36px] shrink-0" style="background: linear-gradient(135deg, #0084d1 0%, #00bcff 100%);">
                                ✦
                            </span>
                            <div class="min-w-0 flex-1 md:w-full">
                                <div class="text-[15px] font-semibold text-sky-700 truncate">Systemnachricht</div>
                            </div>
                        @else
                            <a href="{{ route('members.show', $privateMessage->sender) }}" class="shrink-0">
                                @if ($senderAvatar)
                                    <img src="{{ $senderAvatar }}" alt="{{ $privateMessage->sender->name }}" class="w-14 h-14 md:w-[120px] md:h-[120px] rounded-[8px] object-cover border border-[#e5edf5]">
                                @else
                                    <span class="w-14 h-14 md:w-[120px] md:h-[120px] rounded-[8px] obb-surface border border-[var(--obb-border-inner)] flex items-center justify-center font-semibold text-[20px] md:text-[36px]">
                                        {{ strtoupper(mb_substr($privateMessage->sender->name, 0, 1)) }}
                                    </span>
                                @endif
                            </a>
                            <div class="min-w-0 flex-1 md:w-full">
                                <a href="{{ route('members.show', $privateMessage->sender) }}" class="obb-role-text text-[15px] font-semibold truncate hover:underline block" style="{{ $privateMessage->sender->group?->roleCssVars() ?? '' }}">
                                    {{ $privateMessage->sender->name }}
                                </a>
                            </div>
                        @endif
                    </div>
                </td>
                <td class="px-3 py-3 align-top min-h-[120px] leading-relaxed">
                    {!! \App\Support\BbCode::render($privateMessage->body) !!}
                </td>
            </tr>
            <tr class="obb-tableb">
                <td class="px-3 py-2 text-[10px] opacity-80 align-middle">
                    {{ $privateMessage->created_at->format('d.m.Y H:i') }}
                </td>
                <td class="px-3 py-2 align-middle">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            @if (! $isSystemPm)
                                <a href="{{ route('members.show', $privateMessage->sender) }}" class="obb-btn">Profil</a>
                            @endif
                            <a href="{{ route('pm.index') }}" class="obb-btn">&laquo; PN-Box</a>
                        </div>
                        <div class="flex items-center gap-1.5">
                            @if (! $isSystemPm)
                                <a href="{{ route('pm.create', ['reply_to' => $privateMessage->id]) }}" class="obb-btn">Antworten</a>
                            @endif
                            <form method="POST" action="{{ route('pm.destroy', $privateMessage) }}" class="inline" onsubmit="return confirm('Nachricht löschen?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="obb-btn-danger">Löschen</button>
                            </form>
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
@endsection
