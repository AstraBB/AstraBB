@extends('layouts.acp')

@section('title', 'FAQ – Kategorien')

@section('content')
    <div class="space-y-5">
        {{-- Sub-Navigation Tabs --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex items-center gap-1 p-1 rounded-[6px] bg-white border border-[#e5edf5]">
                <a href="{{ route('acp.faq.index') }}" class="px-3 py-1.5 rounded-[4px] text-[12.5px] font-medium text-[#51627a] hover:text-[#061b31]">Fragen</a>
                <a href="{{ route('acp.faq.categories') }}" class="px-3 py-1.5 rounded-[4px] text-[12.5px] font-semibold bg-[#f0f9ff] text-[#00a6f4]">Kategorien ({{ $categories->count() }})</a>
                @if (auth()->user()?->canPermission('admin.faq.settings'))
                    <a href="{{ route('acp.faq.settings') }}" class="px-3 py-1.5 rounded-[4px] text-[12.5px] font-medium text-[#51627a] hover:text-[#061b31]">Einstellungen</a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Existing Categories --}}
            <div class="lg:col-span-8 rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="px-4 py-3 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between">
                    <span class="font-semibold text-[13.5px] text-[#061b31]">FAQ-Kategorien</span>
                    <span class="text-[12px] text-[#64748d]">Reihenfolge per Drag &amp; Drop oder ↑/↓</span>
                </div>

                <div id="faq-cat-list" class="divide-y divide-[#edf2f7]">
                    @forelse ($categories as $cat)
                        <div class="p-4 space-y-3 faq-cat-row" draggable="true" data-id="{{ $cat->id }}">
                            <form method="POST" action="{{ route('acp.faq.categories.update', $cat) }}" class="space-y-3">
                                @csrf @method('PUT')
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="cursor-grab text-[#95a4ba] select-none">⋮⋮</span>
                                        <button type="button" class="px-1.5 py-0.5 rounded border border-[#e5edf5] hover:bg-[#f0f9ff] text-[11px] cursor-pointer" data-cat-move="-1" aria-label="Nach oben">↑</button>
                                        <button type="button" class="px-1.5 py-0.5 rounded border border-[#e5edf5] hover:bg-[#f0f9ff] text-[11px] cursor-pointer" data-cat-move="1" aria-label="Nach unten">↓</button>
                                        <span class="font-semibold text-[#061b31]">{{ $cat->title }}</span>
                                        <span class="px-2 py-0.5 rounded-full bg-[#f1f5f9] text-[#475569] text-[11px]">{{ $cat->items_count }} {{ $cat->items_count === 1 ? 'Frage' : 'Fragen' }}</span>
                                    </div>
                                    <label class="inline-flex items-center gap-1.5 text-[12px] text-[#51627a] cursor-pointer">
                                        <input type="checkbox" name="is_active" value="1" @checked($cat->is_active)>
                                        <span>Aktiv</span>
                                    </label>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                                    <input type="text" name="title" value="{{ $cat->title }}" required class="obb-input" placeholder="Kategorietitel">
                                    <select name="icon" class="obb-input">
                                        <option value="">Kein Icon</option>
                                        @foreach ($iconList as $ic)
                                            <option value="{{ $ic }}" @selected($cat->icon === $ic)>{{ $ic }}</option>
                                        @endforeach
                                    </select>
                                    <select name="visibility" class="obb-input">
                                        <option value="public" @selected($cat->visibility === 'public')>Öffentlich</option>
                                        <option value="guests" @selected($cat->visibility === 'guests')>Nur Gäste</option>
                                        <option value="members" @selected($cat->visibility === 'members')>Nur Mitglieder</option>
                                        <option value="team" @selected($cat->visibility === 'team')>Nur Team</option>
                                        <option value="groups" @selected($cat->visibility === 'groups')>Ausgewählte Gruppen</option>
                                    </select>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <input type="text" name="description" value="{{ $cat->description }}" class="obb-input flex-1" placeholder="Optionale Kurzbeschreibung">
                                    <button type="submit" class="obb-btn !min-h-[32px] !py-1 !px-3 !text-[12px]">Speichern</button>
                                </div>
                            </form>

                            {{-- Safe Delete Section (explicit choice when category contains questions, Section 8) --}}
                            <form method="POST" action="{{ route('acp.faq.categories.destroy', $cat) }}" class="pt-2 border-t border-dashed border-[#edf2f7] flex flex-wrap items-center justify-end gap-2 text-[12px]">
                                @csrf @method('DELETE')
                                @if ($cat->items_count > 0)
                                    <select name="delete_mode" class="obb-input !py-1 !text-[12px]" required onchange="this.nextElementSibling.classList.toggle('hidden', this.value !== 'move')">
                                        <option value="">Löschoption wählen ({{ $cat->items_count }} Fragen) …</option>
                                        @if ($categories->count() > 1)
                                            <option value="move">Fragen in andere Kategorie verschieben</option>
                                        @endif
                                        <option value="delete_with_items">Kategorie inkl. aller {{ $cat->items_count }} Fragen löschen</option>
                                    </select>
                                    <select name="move_to_category_id" class="obb-input !py-1 !text-[12px] hidden">
                                        @foreach ($categories->where('id', '!=', $cat->id) as $other)
                                            <option value="{{ $other->id }}">→ {{ $other->title }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                <button type="submit" class="obb-btn-danger !min-h-[30px] !py-1 !px-2.5 !text-[11.5px]" onclick="return confirm('Kategorie „{{ e($cat->title) }}“ wirklich löschen?')">Kategorie löschen</button>
                            </form>
                        </div>
                    @empty
                        <div class="p-6 text-center text-[#64748d]">Noch keine Kategorien vorhanden.</div>
                    @endforelse
                </div>
            </div>

            {{-- Create New Category --}}
            <form method="POST" action="{{ route('acp.faq.categories.store') }}" class="lg:col-span-4 rounded-[6px] bg-white border border-[#e5edf5] p-4 space-y-3">
                @csrf
                <h2 class="font-semibold text-[14px] text-[#061b31]">Neue Kategorie anlegen</h2>

                <div>
                    <label class="block text-[12px] font-medium text-[#51627a] mb-1">Titel *</label>
                    <input type="text" name="title" required class="obb-input w-full" placeholder="z. B. Kontosicherheit">
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#51627a] mb-1">Beschreibung (optional)</label>
                    <textarea name="description" rows="2" class="obb-input w-full" placeholder="Kurze Erklärung zur Kategorie"></textarea>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#51627a] mb-1">Icon (optional)</label>
                    <select name="icon" class="obb-input w-full">
                        <option value="">Kein Icon</option>
                        @foreach ($iconList as $ic)
                            <option value="{{ $ic }}">{{ $ic }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#51627a] mb-1">Sichtbarkeit</label>
                    <select name="visibility" class="obb-input w-full">
                        <option value="public">Öffentlich für alle</option>
                        <option value="guests">Nur Gäste</option>
                        <option value="members">Nur Mitglieder</option>
                        <option value="team">Nur Forenteam</option>
                        <option value="groups">Ausgewählte Gruppen</option>
                    </select>
                </div>

                <label class="inline-flex items-center gap-2 text-[12.5px] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked>
                    <span>Kategorie sofort aktivieren</span>
                </label>

                <button type="submit" class="acp-btn-primary w-full">Kategorie erstellen</button>
            </form>
        </div>
    </div>

    <script>
    (function () {
        var list = document.getElementById('faq-cat-list');
        if (!list) return;
        var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        function persistCatOrder() {
            var order = Array.from(list.querySelectorAll('.faq-cat-row')).map(function (el, idx) {
                return { id: parseInt(el.getAttribute('data-id'), 10), sort_order: (idx + 1) * 10 };
            });
            fetch('{{ route('acp.faq.categories.reorder') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ order: order })
            });
        }

        list.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-cat-move]');
            if (!btn) return;
            var row = btn.closest('.faq-cat-row');
            var dir = parseInt(btn.getAttribute('data-cat-move'), 10);
            if (!row) return;
            if (dir < 0 && row.previousElementSibling) {
                list.insertBefore(row, row.previousElementSibling);
                persistCatOrder();
            } else if (dir > 0 && row.nextElementSibling) {
                list.insertBefore(row.nextElementSibling, row);
                persistCatOrder();
            }
        });
    })();
    </script>
@endsection
