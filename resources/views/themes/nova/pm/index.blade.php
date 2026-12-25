@extends('layouts.astra')

@section('title', 'PN-Box – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Private Nachrichten"
        subtitle="Tausche dich direkt mit anderen Mitgliedern aus oder lies Systemnachrichten."
    >
        <x-slot:actions>
            <a href="{{ route('pm.create') }}" class="ov1-btn-primary ov1-btn-md">Neue PN schreiben</a>
        </x-slot:actions>
    </x-page-header>

    <div class="nv-panel overflow-hidden">
        <div class="nv-cobalt-bar px-5 py-3 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <a href="{{ route('pm.index', ['folder' => 'inbox']) }}" @if ($folder === 'inbox') aria-current="page" @endif class="{{ $folder === 'inbox' ? 'nv-btn-volt' : 'bg-white/12 hover:bg-white/20 text-white border border-white/20 inline-flex items-center justify-center rounded-[6px] font-semibold' }} ov1-btn-sm">
                    Posteingang ({{ $inboxCount }})
                </a>
                <a href="{{ route('pm.index', ['folder' => 'sent']) }}" @if ($folder === 'sent') aria-current="page" @endif class="{{ $folder === 'sent' ? 'nv-btn-volt' : 'bg-white/12 hover:bg-white/20 text-white border border-white/20 inline-flex items-center justify-center rounded-[6px] font-semibold' }} ov1-btn-sm">
                    Postausgang ({{ $sentCount }})
                </a>
            </div>
        </div>

        <div class="divide-y divide-[var(--nv-rule)]">
            @forelse ($messages as $pm)
                @php
                    $peer = $folder === 'sent' ? $pm->recipient : $pm->sender;
                    $isUnread = $folder === 'inbox' && ! $pm->is_read;
                @endphp
                <div class="px-5 py-3.5 hover:bg-[var(--nv-surface-hover)] transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3.5 min-w-0 flex-1">
                        <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $isUnread ? 'var(--nv-cobalt)' : 'var(--nv-rule-strong)' }};" title="{{ $isUnread ? 'Ungelesen' : 'Gelesen' }}"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('pm.show', $pm) }}" class="text-[15px] {{ $isUnread ? 'font-bold text-[var(--nv-ink)]' : 'font-medium text-[var(--nv-ink-soft)]' }} hover:text-[var(--nv-cobalt)] break-words">
                                    {{ $pm->subject }}
                                </a>
                                @if ($isUnread)
                                    <span class="px-1.5 py-0.5 rounded-[3px] nv-mono text-[9.5px] font-bold uppercase nv-volt-badge">Neu</span>
                                @endif
                            </div>

                            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[12.5px] text-[var(--nv-muted)]">
                                <span>{{ $folder === 'sent' ? 'An:' : 'Von:' }}</span>
                                @if ($folder === 'inbox' && $pm->is_system)
                                    <span class="px-1.5 py-0.5 rounded-[4px] nv-mono text-[10.5px] font-semibold" style="background: var(--nv-cobalt-soft); color: var(--nv-cobalt);">Systemnachricht</span>
                                @elseif ($peer)
                                    <a href="{{ route('members.show', $peer) }}" class="obb-role-text font-semibold hover:underline" style="{{ $peer->group?->roleCssVars() ?? '' }}">{{ $peer->name }}</a>
                                @else
                                    <span>System</span>
                                @endif
                                <span class="opacity-45">·</span>
                                <span class="nv-mono text-[11.5px]">{!! \App\Support\HumanDate::html($pm->created_at) !!}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0 pl-6 sm:pl-0">
                        <a href="{{ route('pm.show', $pm) }}" class="ov1-btn-secondary ov1-btn-sm">Lesen</a>
                        <form method="POST" action="{{ route('pm.destroy', $pm) }}" onsubmit="return confirm('Nachricht „{{ addslashes($pm->subject) }}“ wirklich löschen?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="ov1-btn-danger-quiet ov1-btn-sm">Löschen</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="px-6 py-12 text-center space-y-1.5">
                    <p class="nv-display text-[18px] font-bold text-[var(--nv-ink)]">Keine Nachrichten</p>
                    <p class="text-[13.5px] text-[var(--nv-muted)]">In diesem Ordner liegen derzeit keine privaten Nachrichten.</p>
                </div>
            @endforelse
        </div>

        @if ($messages->hasPages())
            <div class="px-5 py-4 border-t border-[var(--nv-rule)]">
                {{ $messages->links('partials.origin-pagination') }}
            </div>
        @endif
    </div>
@endsection
