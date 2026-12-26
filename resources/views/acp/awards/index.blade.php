@extends('layouts.acp')

@section('title', 'Auszeichnungen')

@section('content')
    <div class="space-y-5">
        @if (! $moduleEnabled)
            <div class="rounded-[6px] border border-[#f9b900]/50 bg-[#fff2d8] px-4 py-3 text-[13px] text-[#8a5200] flex flex-wrap items-center justify-between gap-2">
                <span>Das Auszeichnungsmodul ist derzeit deaktiviert. Bestehende Definitionen, Regeln und Vergaben bleiben gespeichert.</span>
                <a href="{{ route('acp.settings', 'features') }}" class="font-semibold underline">In Module &amp; Features aktivieren ›</a>
            </div>
        @endif

        <div class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
            {{-- Header + Primary CTA + Recalculate --}}
            <div class="px-5 py-4 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-[16px] font-semibold text-[#061b31]">Auszeichnungen verwalten</h2>
                    <p class="text-[12.5px] text-[#51627A] mt-0.5">Automatische Meilensteine, modulübergreifende Regeln und manuelle Team-Auszeichnungen.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($moduleEnabled)
                        <form method="POST" action="{{ route('acp.awards.recalculate') }}" class="inline m-0" onsubmit="return confirm('Alle aktiven automatischen Auszeichnungen für Bestandsmitglieder nachberechnen? Bestehende Vergaben und manuelle Sperren bleiben erhalten (keine Einzelbenachrichtigungen).')">
                            @csrf
                            <button type="submit" class="acp-btn-secondary">Vergaben nachberechnen</button>
                        </form>
                    @endif
                    <a href="{{ route('acp.awards.create') }}" class="acp-btn-primary">Auszeichnung hinzufügen</a>
                </div>
            </div>

            {{-- Search & Filter Bar --}}
            <form method="GET" action="{{ route('acp.awards.index') }}" class="px-5 py-3.5 border-b border-[#e5edf5] bg-white flex flex-wrap items-center gap-2.5">
                <input
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    placeholder="Nach Name oder Beschreibung suchen…"
                    class="obb-input flex-1 min-w-[200px]"
                >
                <select name="status" class="obb-input w-40">
                    <option value="all" @selected($status === 'all')>Alle Status</option>
                    <option value="active" @selected($status === 'active')>Aktiv</option>
                    <option value="paused" @selected($status === 'paused')>Pausiert</option>
                </select>
                <select name="grant_mode" class="obb-input w-44">
                    <option value="all" @selected($grantMode === 'all')>Alle Vergabearten</option>
                    <option value="automatic" @selected($grantMode === 'automatic')>Automatisch</option>
                    <option value="manual" @selected($grantMode === 'manual')>Manuell</option>
                    <option value="both" @selected($grantMode === 'both')>Beides</option>
                </select>
                <button type="submit" class="acp-btn-secondary">Filtern</button>
                @if ($q !== '' || $status !== 'all' || $grantMode !== 'all')
                    <a href="{{ route('acp.awards.index') }}" class="text-[12.5px] text-[#51627A] hover:text-[#061b31] px-2">Zurücksetzen</a>
                @endif
            </form>

            {{-- Awards Table (Desktop >= xl) --}}
            <div class="hidden xl:block">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8fafd] border-b border-[#e5edf5] text-[12px] font-semibold text-[#51627A]">
                            <th class="px-5 py-2.5">Auszeichnung</th>
                            <th class="px-4 py-2.5">Regel / Vergabeart</th>
                            <th class="px-4 py-2.5 text-center">Status</th>
                            <th class="px-4 py-2.5 text-center">Empfänger</th>
                            <th class="px-4 py-2.5 text-center hidden xl:table-cell">Sort.</th>
                            <th class="px-4 py-2.5 text-right">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @forelse ($awards as $award)
                            @php
                                $missingDeps = $award->isAutomatic() ? $engine->missingDependencies($award->rules) : [];
                                $ruleSummary = $award->isAutomatic()
                                    ? $engine->describeRules($award->rules)
                                    : 'Ausschließlich manuell durch das Team';
                                $modeLabel = match ($award->grant_mode) {
                                    'manual' => 'Manuell',
                                    'both' => 'Auto & Manuell',
                                    default => 'Automatisch',
                                };
                            @endphp
                            <tr class="hover:bg-[#f8fafd] transition-colors">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-9 h-9 rounded-full flex items-center justify-center text-white shrink-0" style="background-color: {{ $award->color }};" aria-hidden="true">
                                            {!! $award->renderIconSvg('w-4 h-4') !!}
                                        </span>
                                        <div class="min-w-0">
                                            <a href="{{ route('acp.awards.edit', $award) }}" class="text-[13.5px] font-semibold text-[#061b31] hover:text-[#0069a8] hover:underline block truncate">
                                                {{ $award->name }}
                                            </a>
                                            <div class="text-[12px] text-[#64748d] truncate max-w-[260px]">{{ $award->description }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-[12.5px] text-[#273951] max-w-[300px]">
                                    <div class="text-[11.5px] font-semibold text-[#51627A] mb-0.5">{{ $modeLabel }}</div>
                                    <div class="leading-snug break-words">{{ $ruleSummary }}</div>
                                    @if ($missingDeps !== [])
                                        <div class="mt-1">
                                            <x-status-badge variant="warning">Wartend: {{ implode(', ', $missingDeps) }}</x-status-badge>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <x-status-badge :variant="$award->isActive() ? 'success' : 'neutral'">
                                        {{ $award->isActive() ? 'Aktiv' : 'Pausiert' }}
                                    </x-status-badge>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <a
                                        href="{{ route('acp.awards.recipients', $award) }}"
                                        class="inline-flex items-center justify-center min-w-[34px] px-2 py-0.5 rounded-[4px] bg-[#f0f9ff] hover:bg-[#dff2fe] border border-[#dff2fe] text-[#0069a8] font-semibold text-[12.5px] acp-num"
                                        title="Empfängerliste öffnen"
                                    >
                                        {{ number_format($award->recipients_count, 0, ',', '.') }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-center text-[12.5px] text-[#64748d] acp-num hidden xl:table-cell">
                                    {{ $award->sort_order }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('acp.awards.edit', $award) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                                        <x-acp-action-menu label="Weitere Aktionen für {{ $award->name }}">
                                            <a role="menuitem" href="{{ route('acp.awards.recipients', $award) }}" class="block px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd]">Empfänger ({{ number_format($award->recipients_count, 0, ',', '.') }})</a>
                                            <form method="POST" action="{{ route('acp.awards.toggle-status', $award) }}">
                                                @csrf
                                                <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">{{ $award->isActive() ? 'Pausieren' : 'Aktivieren' }}</button>
                                            </form>
                                            <div class="my-1 border-t border-[#edf2f7]"></div>
                                            <form method="POST" action="{{ route('acp.awards.destroy', $award) }}" onsubmit="return confirm('Auszeichnung „{{ addslashes($award->name) }}“ wirklich löschen? Dabei werden auch {{ $award->recipients_count }} aktive Vergaben entfernt.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#b42331] hover:bg-[#fee8eb] cursor-pointer">Löschen</button>
                                            </form>
                                        </x-acp-action-menu>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-[13.5px] text-[#64748d]">
                                    Keine Auszeichnungen gefunden.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Responsive Cards (< xl, zero horizontal overflow at 1000px & mobile) --}}
            <div class="xl:hidden divide-y divide-[#edf2f7]">
                @forelse ($awards as $award)
                    @php
                        $missingDeps = $award->isAutomatic() ? $engine->missingDependencies($award->rules) : [];
                        $ruleSummary = $award->isAutomatic()
                            ? $engine->describeRules($award->rules)
                            : 'Ausschließlich manuell durch das Team';
                        $modeLabel = match ($award->grant_mode) {
                            'manual' => 'Manuell',
                            'both' => 'Auto & Manuell',
                            default => 'Automatisch',
                        };
                    @endphp
                    <div class="p-4 space-y-2.5 min-w-0">
                        <div class="flex flex-wrap items-start justify-between gap-2.5 min-w-0">
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                <span class="w-9 h-9 rounded-full flex items-center justify-center text-white shrink-0" style="background-color: {{ $award->color }};" aria-hidden="true">
                                    {!! $award->renderIconSvg('w-4 h-4') !!}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('acp.awards.edit', $award) }}" class="text-[13.5px] font-semibold text-[#061b31] hover:text-[#0069a8] break-words">{{ $award->name }}</a>
                                    <div class="text-[12px] text-[#64748d] break-words mt-0.5">{{ $award->description }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <x-status-badge :variant="$award->isActive() ? 'success' : 'neutral'">{{ $award->isActive() ? 'Aktiv' : 'Pausiert' }}</x-status-badge>
                                <a href="{{ route('acp.awards.edit', $award) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten</a>
                                <x-acp-action-menu label="Weitere Aktionen für {{ $award->name }}">
                                    <a role="menuitem" href="{{ route('acp.awards.recipients', $award) }}" class="block px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd]">Empfänger ({{ number_format($award->recipients_count, 0, ',', '.') }})</a>
                                    <form method="POST" action="{{ route('acp.awards.toggle-status', $award) }}">
                                        @csrf
                                        <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">{{ $award->isActive() ? 'Pausieren' : 'Aktivieren' }}</button>
                                    </form>
                                    <div class="my-1 border-t border-[#edf2f7]"></div>
                                    <form method="POST" action="{{ route('acp.awards.destroy', $award) }}" onsubmit="return confirm('Auszeichnung „{{ addslashes($award->name) }}“ wirklich löschen? Dabei werden auch {{ $award->recipients_count }} aktive Vergaben entfernt.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#b42331] hover:bg-[#fee8eb] cursor-pointer">Löschen</button>
                                    </form>
                                </x-acp-action-menu>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[12px] text-[#51627A] pl-12">
                            <span class="break-words"><strong>{{ $modeLabel }}:</strong> {{ $ruleSummary }}</span>
                            <a href="{{ route('acp.awards.recipients', $award) }}" class="text-[#0069a8] font-medium hover:underline shrink-0">{{ number_format($award->recipients_count, 0, ',', '.') }} Empfänger ›</a>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-[13.5px] text-[#64748d]">Keine Auszeichnungen gefunden.</div>
                @endforelse
            </div>

            @if ($awards->hasPages())
                <div class="px-5 py-3.5 border-t border-[#e5edf5] bg-white">
                    {{ $awards->links('partials.origin-pagination') }}
                </div>
            @endif
        </div>
    </div>
@endsection
