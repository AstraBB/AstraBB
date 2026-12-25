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

    <div class="at-card overflow-hidden">
        {{-- Folder Tabs Bar --}}
        <div class="px-5 py-3 bg-[var(--at-surface-alt)] border-b border-[var(--at-rule)] flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <a href="{{ route('pm.index', ['folder' => 'inbox']) }}" @if ($folder === 'inbox') aria-current="page" @endif class="{{ $folder === 'inbox' ? 'ov1-btn-primary' : 'ov1-btn-secondary' }} ov1-btn-sm">
                    Posteingang ({{ $inboxCount }})
                </a>
                <a href="{{ route('pm.index', ['folder' => 'sent']) }}" @if ($folder === 'sent') aria-current="page" @endif class="{{ $folder === 'sent' ? 'ov1-btn-primary' : 'ov1-btn-secondary' }} ov1-btn-sm">
                    Postausgang ({{ $sentCount }})
                </a>
            </div>
        </div>

        {{-- Editorial Message List (Zero overflow on desktop & mobile!) --}}
        <div class="divide-y divide-[var(--at-rule)]">
            @forelse ($messages as $pm)
                @php
                    $peer = $folder === 'sent' ? $pm->recipient : $pm->sender;
                    $isUnread = $folder === 'inbox' && ! $pm->is_read;
                @endphp
                <div class="px-5 py-3.5 hover:bg-[var(--at-surface-hover)] transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3.5 min-w-0 flex-1">
                        <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $isUnread ? 'var(--at-accent)' : 'var(--at-rule-strong)' }};" title="{{ $isUnread ? 'Ungelesen' : 'Gelesen' }}"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('pm.show', $pm) }}" class="text-[15px] {{ $isUnread ? 'font-bold text-[var(--at-ink)]' : 'font-medium text-[var(--at-ink-soft)]' }} hover:text-[var(--at-accent)] break-words">
                                    {{ $pm->subject }}
                                </a>
                                @if ($isUnread)
                                    <span class="px-1.5 py-0.5 rounded-[4px] at-mono text-[9.5px] font-semibold uppercase" style="background: var(--at-accent-soft); color: var(--at-accent); border: 1px solid var(--at-accent-border);">Neu</span>
                                @endif
                            </div>

                            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[12.5px] text-[var(--at-muted)]">
                                <span>{{ $folder === 'sent' ? 'An:' : 'Von:' }}</span>
                                @if ($folder === 'inbox' && $pm->is_system)
                                    <span class="px-1.5 py-0.5 rounded-[4px] at-mono text-[10.5px] font-semibold" style="background: var(--at-accent-soft); color: var(--at-accent);">Systemnachricht</span>
                                @elseif ($peer)
                                    <a href="{{ route('members.show', $peer) }}" class="obb-role-text font-semibold hover:underline" style="{{ $peer->group?->roleCssVars() ?? '' }}">{{ $peer->name }}</a>
                                @else
                                    <span>System</span>
                                @endif
                                <span class="opacity-45">·</span>
                                <span class="at-mono text-[11.5px]">{!! \App\Support\HumanDate::html($pm->created_at) !!}</span>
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
                    <p class="at-serif text-[18px] font-semibold text-[var(--at-ink)]">Keine Nachrichten</p>
                    <p class="text-[13.5px] text-[var(--at-muted)]">In diesem Ordner liegen derzeit keine privaten Nachrichten.</p>
                </div>
            @endforelse
        </div>

        @if ($messages->hasPages())
            <div class="px-5 py-4 border-t border-[var(--at-rule)]">
                {{ $messages->links('partials.origin-pagination') }}
            </div>
        @endif
    </div>
@endsection
