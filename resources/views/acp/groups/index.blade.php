@extends('layouts.acp')

@section('title', 'Benutzergruppen')

@section('content')
    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-[14px] font-semibold text-[#061b31]">Vorhandene Benutzergruppen</h2>
                <div class="text-[12px] text-[#64748d]">{{ $groups->count() }} Gruppen konfiguriert · Klicke auf „Bearbeiten &amp; Rechte“, um Rollenname, Farben, Einzelrechte und Grenzwerte anzupassen.</div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('acp.groups.compare') }}" class="obb-btn">Gruppen vergleichen</a>
                <a href="{{ route('acp.permissions.effective') }}" class="obb-btn">Benutzerrechte prüfen ›</a>
                <a href="#acp-group-create-form" class="acp-btn-primary !min-h-[34px] !py-1.5 !px-3.5 !text-[12.5px]">+ Neue Gruppe</a>
            </div>
        </div>

        {{-- Desktop Table --}}
        <div class="hidden xl:block">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#fcfdff] border-b border-[#e5edf5] text-[12px] font-semibold text-[#51627A]">
                        <th class="px-5 py-2.5">Gruppe &amp; Rollenname</th>
                        <th class="w-24 px-4 py-2.5 text-center">Mitglieder</th>
                        <th class="w-20 px-3 py-2.5 text-center">Team</th>
                        <th class="w-20 px-3 py-2.5 text-center">Mod</th>
                        <th class="w-20 px-3 py-2.5 text-center">ACP</th>
                        <th class="w-52 px-5 py-2.5 text-right">Aktionen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @foreach ($groups as $g)
                        <tr class="hover:bg-[#f8fafd] transition-colors">
                            <td class="px-5 py-3">
                                <a href="{{ route('acp.groups.edit', $g) }}" class="font-semibold break-words hover:underline" style="color: {{ $g->badge_color }}">{{ $g->title }}</a>
                                <div class="text-[11.5px] text-[#64748d] mt-0.5">Rolle: {{ $g->resolvedSingularTitle() }}</div>
                            </td>
                            <td class="px-4 py-3 text-center acp-num text-[12.5px] text-[#061b31]">{{ $g->users_count }}</td>
                            <td class="px-3 py-3 text-center text-[12.5px] text-[#50617a]">{{ $g->is_team ? 'Ja' : '–' }}</td>
                            <td class="px-3 py-3 text-center text-[12.5px] text-[#50617a]">{{ $g->can_moderate ? 'Ja' : '–' }}</td>
                            <td class="px-3 py-3 text-center text-[12.5px] text-[#50617a]">{{ $g->can_access_acp ? 'Ja' : '–' }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('acp.groups.edit', $g) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten &amp; Rechte</a>
                                    <x-acp-action-menu label="Weitere Aktionen für {{ $g->title }}">
                                        <form method="POST" action="{{ route('acp.groups.duplicate', $g) }}">
                                            @csrf
                                            <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Duplizieren</button>
                                        </form>
                                        <div class="my-1 border-t border-[#edf2f7]"></div>
                                        <form method="POST" action="{{ route('acp.groups.destroy', $g) }}" onsubmit="return confirm('Benutzergruppe „{{ addslashes($g->title) }}“ wirklich löschen?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#b42331] hover:bg-[#fee8eb] cursor-pointer">Löschen</button>
                                        </form>
                                    </x-acp-action-menu>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Responsive Stacked Cards (< 1280px) --}}
        <div class="xl:hidden divide-y divide-[#edf2f7]">
            @foreach ($groups as $g)
                <div class="p-4 space-y-2.5 min-w-0">
                    <div class="flex flex-wrap items-start justify-between gap-2 min-w-0">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('acp.groups.edit', $g) }}" class="text-[14px] font-semibold break-words hover:underline" style="color: {{ $g->badge_color }}">{{ $g->title }}</a>
                            <div class="text-[12px] text-[#64748d] mt-0.5">
                                Rolle: {{ $g->resolvedSingularTitle() }} · <span class="acp-num">{{ $g->users_count }} {{ $g->users_count === 1 ? 'Mitglied' : 'Mitglieder' }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <a href="{{ route('acp.groups.edit', $g) }}" class="obb-btn !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Bearbeiten &amp; Rechte</a>
                            <x-acp-action-menu label="Weitere Aktionen für {{ $g->title }}">
                                <form method="POST" action="{{ route('acp.groups.duplicate', $g) }}">
                                    @csrf
                                    <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#273951] hover:bg-[#f8fafd] cursor-pointer">Duplizieren</button>
                                </form>
                                <div class="my-1 border-t border-[#edf2f7]"></div>
                                <form method="POST" action="{{ route('acp.groups.destroy', $g) }}" onsubmit="return confirm('Benutzergruppe „{{ addslashes($g->title) }}“ wirklich löschen?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" role="menuitem" class="w-full text-left px-3 py-1.5 text-[#b42331] hover:bg-[#fee8eb] cursor-pointer">Löschen</button>
                                </form>
                            </x-acp-action-menu>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Create Group Card (now with Light + Dark Colors, Singular Role Title & Permission Preset) --}}
    <form id="acp-group-create-form" method="POST" action="{{ route('acp.groups.store') }}" class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        @csrf
        <div class="px-4 sm:px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
            <h2 class="text-[14px] font-semibold text-[#061b31]">Neue Benutzergruppe anlegen</h2>
            <p class="text-[11.5px] text-[#64748d] mt-0.5">Nach dem Anlegen öffnet sich direkt die Detailseite für alle granularen Einzelrechte und Grenzwerte.</p>
        </div>

        <div class="p-4 sm:p-5 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="min-w-0">
                    <label for="new-group-title" class="block text-[12px] font-medium text-[#50617a] mb-1">Gruppentitel (Plural) *</label>
                    <input id="new-group-title" type="text" name="title" value="{{ old('title') }}" placeholder="z. B. Entwickler" required class="obb-input w-full">
                </div>
                <div class="min-w-0">
                    <label for="new-group-singular" class="block text-[12px] font-medium text-[#50617a] mb-1">Rollenname (Singular, optional)</label>
                    <input id="new-group-singular" type="text" name="singular_title" value="{{ old('singular_title') }}" placeholder="z. B. Entwickler" class="obb-input w-full">
                </div>
                <div class="min-w-0">
                    <label for="new-group-color" class="block text-[12px] font-medium text-[#50617a] mb-1">Farbe (Hellmodus)</label>
                    <div class="flex items-center gap-2">
                        <input id="new-group-color" type="color" name="badge_color" value="{{ old('badge_color', '#0069a8') }}" class="h-[36px] w-12 rounded-[4px] border border-[#d4dee9] bg-white p-0.5 cursor-pointer" oninput="this.nextElementSibling.textContent = this.value">
                        <span class="acp-mono text-[11.5px] text-[#50617a]">{{ old('badge_color', '#0069a8') }}</span>
                    </div>
                </div>
                <div class="min-w-0">
                    <label for="new-group-color-dark" class="block text-[12px] font-medium text-[#50617a] mb-1">Farbe (Dunkelmodus)</label>
                    <div class="flex items-center gap-2">
                        <input id="new-group-color-dark" type="color" name="badge_color_dark" value="{{ old('badge_color_dark', '#38bdf8') }}" class="h-[36px] w-12 rounded-[4px] border border-[#d4dee9] bg-[#111827] p-0.5 cursor-pointer" oninput="this.nextElementSibling.textContent = this.value">
                        <span class="acp-mono text-[11.5px] text-[#50617a]">{{ old('badge_color_dark', '#38bdf8') }}</span>
                    </div>
                </div>
                <div class="min-w-0">
                    <label for="new-group-sort" class="block text-[12px] font-medium text-[#50617a] mb-1">Sortierung</label>
                    <input id="new-group-sort" type="number" name="sort_order" value="{{ old('sort_order', 10) }}" class="obb-input w-full sm:w-28 acp-mono">
                </div>
            </div>

            <div class="pt-3 border-t border-dashed border-[#e5edf5] grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                <div>
                    <label for="new-group-preset" class="block text-[12px] font-medium text-[#50617a] mb-1">Start-Rechtevorlage</label>
                    <select id="new-group-preset" name="preset" class="obb-input w-full">
                        <option value="neutral" @selected(old('preset', 'neutral') === 'neutral')>Neutral / Leer (ideal für Zusatzrollen wie Supporter, Entwickler)</option>
                        <option value="member" @selected(old('preset') === 'member')>Standard-Mitglied (reguläre Community-Rechte)</option>
                        <option value="moderator" @selected(old('preset') === 'moderator')>Moderator (inkl. Themen-/Beitragsmoderation)</option>
                        <option value="guest" @selected(old('preset') === 'guest')>Gast (nur öffentliches Lesen)</option>
                    </select>
                </div>
                <div class="pt-4 md:pt-5">
                    <label class="inline-flex items-center gap-2 text-[12.5px] font-medium text-[#061b31] cursor-pointer">
                        <input type="checkbox" name="is_team" value="1" @checked(old('is_team'))>
                        <span>Auf der Team-Seite anzeigen</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="px-4 sm:px-5 py-3 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
            <button type="submit" class="acp-btn-primary">Gruppe anlegen &amp; Rechte einstellen <span>›</span></button>
        </div>
    </form>
@endsection
