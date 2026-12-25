@extends('layouts.acp')

@section('title', $sectionTitle)

@section('content')
    @php
        $descriptions = [
            // Module & Features
            'feature_faq' => 'Häufig gestellte Fragen und Antworten übersichtlich in Kategorien und Akkordeons verwalten und darstellen.',
            'feature_thanks' => 'Erlaubt Mitgliedern, sich mit einem Klick unter Beiträgen anderer Benutzer zu bedanken.',
            'feature_awards' => 'Verwaltbares Auszeichnungs- und Meilenstein-System mit kombinierbaren automatischen Regeln, manueller Vergabe und Profilanzeige.',
            'feature_thread_prefixes' => 'Ermöglicht eigene Themen-Präfixe (z. B. [Info], [Frage], [Gelöst]). Wenn aktiv, lassen sich die Präfixe für jedes Forum einzeln unter „Foren verwalten“ festlegen.',
            'feature_warnings' => 'Aktiviert das Verwarnungs-System mit Punkten, Ablaufdatum und optionaler automatischer Schreibsperre.',
            'feature_birthdays' => 'Zeigt heutige Geburtstage von Mitgliedern auf der Startseite und im Kalender an.',
            'feature_calendar' => 'Aktiviert den Community-Kalender für Forentermine, Events und Geburtstage.',
            'feature_members_list' => 'Macht die durchsuchbare Mitgliederliste im Frontend sichtbar.',
            'feature_pm' => 'Aktiviert die Private-Nachrichten-Box (PN-Box) für direkte Gespräche zwischen Mitgliedern.',
            'feature_portal' => 'Stellt eine eigene Portal-Startseite mit News, Umfrage, Top-Postern und Terminen bereit.',
            'shoutbox_enabled' => 'Zeigt den einklappbaren Live-Chat (Shoutbox) oben auf der Foren-Startseite an.',
            'feature_stats' => 'Aktiviert die visuelle Statistik- & Analytics-Seite mit Diagrammen und Leaderboards.',
            'feature_team_page' => 'Zeigt eine dedizierte Team-Übersicht mit Administratoren, Moderatoren und PN-Direktlinks.',
            'feature_thread_ratings' => 'Erlaubt Mitgliedern, Themen auf einer Skala von 1 bis 10 zu bewerten.',
            'feature_polls' => 'Erlaubt das Anhängen von Einzel- und Mehrfachauswahl-Umfragen an Themen.',
            'feature_online_list' => 'Zeigt an, welche Mitglieder aktuell online sind, inkl. Online-Rekord und Online-Punkten.',

            // Allgemein
            'board_title' => 'Wird im Header, im Browser-Tab und im Footer als Name deines Forums angezeigt.',
            'board_subtitle' => 'Kurzer Slogan oder Beschreibungstext direkt unter dem Forentitel.',
            'board_url' => 'Optionale Basis-URL (z. B. https://deine-domain.de) für Links & E-Mails. Leer lassen für automatische Erkennung.',
            'board_offline' => 'Sperrt das Frontend für normale Besucher — nur Administratoren haben weiterhin vollen Zugriff.',
            'board_offline_message' => 'Hinweis, der Besuchern angezeigt wird, solange der Wartungsmodus aktiv ist.',
            'global_announcement' => 'Optionales globales Banner (BBCode erlaubt), das auf allen Seiten über dem Forum erscheint.',

            // Benutzer & Registrierung
            'registration_enabled' => 'Legt fest, ob sich neue Besucher selbstständig im Forum registrieren dürfen.',
            'require_admin_approval' => 'Neue Accounts müssen vor der ersten Anmeldung manuell im ACP freigeschaltet werden.',

            // Sicherheit & Moderation
            'warning_mute_points' => 'Ab dieser Summe aktiver Verwarnungspunkte werden neue Themen, Antworten und Shoutbox-Posts automatisch blockiert (0 = deaktiviert).',
            'warning_ban_points' => 'Ab dieser Summe aktiver Verwarnungspunkte wird das Benutzerkonto automatisch gesperrt (0 = deaktiviert).',
            'flood_control_seconds' => 'Mindestabstand in Sekunden zwischen zwei Beiträgen desselben Mitglieds (Spam-Schutz).',
            'badwords' => 'Wörter (kommagetrennt oder je Zeile), die in Beiträgen automatisch zensiert werden.',
            'badword_replacement' => 'Ersatztext für gefilterte Wörter (Standard: ***).',

            // Foren & Beiträge
            'threads_per_page' => 'Anzahl der Themen pro Seite innerhalb eines Forums.',
            'posts_per_page' => 'Anzahl der Beiträge pro Seite innerhalb eines Themas.',
            'portal_news_board_id' => 'Wählt das Forum aus, dessen Themen auf der Portal-Startseite als Neuigkeiten angezeigt werden.',
            'max_attachment_kb' => 'Maximale Dateigröße pro Dateianhang in Kilobyte (KB).',

            // Seiten (FAQ & Regeln)
            'faq_text' => 'Inhalt der öffentlichen F.A.Q.-Seite (BBCode wird automatisch formatiert).',
            'rules_text' => 'Inhalt der öffentlichen Forenregeln-Seite (BBCode wird automatisch formatiert).',
        ];
    @endphp

    @php
        $isFeaturesGrid = $activeSection === 'features';
        $activeFeatureCount = $isFeaturesGrid ? $items->where('value', '1')->count() : 0;
        $storedBoardUrl = $activeSection === 'general' ? trim((string) ($items->firstWhere('key', 'board_url')?->value ?? '')) : '';
        $showHttpsRecommendation = $activeSection === 'general'
            && request()->isSecure()
            && $storedBoardUrl !== ''
            && str_starts_with(strtolower($storedBoardUrl), 'http://');
    @endphp

    @if ($showHttpsRecommendation)
        <div class="mb-4 rounded-[6px] bg-[#fffbeb] border border-[#fde68a] px-4 py-3 text-[12.5px] text-[#78350f]">
            <strong>HTTPS-Empfehlung:</strong> Diese Installation wird aktuell über <code>https://</code> aufgerufen, die gespeicherte Foren-URL beginnt jedoch noch mit <code>http://</code> (<code>{{ $storedBoardUrl }}</code>). Empfohlen wird eine Umstellung auf <code>{{ preg_replace('#^http://#i', 'https://', $storedBoardUrl) }}</code>, damit auch E-Mails und absolute Links dauerhaft HTTPS verwenden.
        </div>
    @endif

    <form method="POST" action="{{ route('acp.settings.update', $activeSection) }}" class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
        @csrf
        @method('PUT')

        <div class="px-5 sm:px-6 py-4 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-[16px] font-semibold text-[#061b31]">{{ $sectionTitle }}</h2>
                @if ($isFeaturesGrid)
                    <div class="acp-mono text-[11px] text-[#51627A] mt-0.5">{{ $activeFeatureCount }} von {{ $items->count() }} Modulen aktiviert</div>
                @endif
            </div>
            <button type="submit" class="acp-btn-primary">
                Änderungen speichern
            </button>
        </div>

        @if ($isFeaturesGrid)
            <div class="p-4 sm:p-5 bg-[#f8fafd]/50 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach ($items as $item)
                    @php
                        $desc = $descriptions[$item->key] ?? null;
                        $isEnabled = $item->value === '1';
                    @endphp
                    <div
                        data-module-card
                        class="rounded-[8px] border p-4 flex flex-col justify-between gap-3.5 transition-colors {{ $isEnabled ? 'bg-white border-[#dce4ef]' : 'bg-[#f8fafd] border-[#e5edf5]' }}"
                    >
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="text-[14px] font-semibold text-[#061b31] leading-snug">
                                    {{ $item->label ?: $item->key }}
                                </h3>
                                <label class="acp-switch shrink-0 mt-0.5" title="{{ $item->label ?: $item->key }} umschalten">
                                    <input
                                        type="checkbox"
                                        name="settings[{{ $item->key }}]"
                                        value="1"
                                        @checked($isEnabled)
                                        onchange="const card = this.closest('[data-module-card]'); const state = card.querySelector('.acp-module-state'); card.classList.toggle('bg-white', this.checked); card.classList.toggle('border-[#dce4ef]', this.checked); card.classList.toggle('bg-[#f8fafd]', !this.checked); card.classList.toggle('border-[#e5edf5]', !this.checked); if (state) { state.textContent = this.checked ? 'Aktiviert' : 'Deaktiviert'; state.className = 'acp-module-state acp-mono text-[11px] font-semibold ' + (this.checked ? 'text-[#00a6f4]' : 'text-[#7d8ba4]'); }"
                                    >
                                    <span class="acp-switch-track"></span>
                                </label>
                            </div>
                            @if ($desc)
                                <p class="text-[12.5px] text-[#51627A] leading-relaxed">{{ $desc }}</p>
                            @endif
                        </div>

                        <div class="pt-2.5 border-t border-dashed border-[#e5edf5] flex items-center justify-between gap-2">
                            <span class="acp-module-state acp-mono text-[11px] font-semibold {{ $isEnabled ? 'text-[#00a6f4]' : 'text-[#7d8ba4]' }}">
                                {{ $isEnabled ? 'Aktiviert' : 'Deaktiviert' }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
        <div class="divide-y divide-[#edf2f7]">
            @foreach ($items as $item)
                @php
                    $desc = $descriptions[$item->key] ?? null;
                    $isBool = $item->type === 'boolean';
                @endphp

                @if ($isBool)
                    {{-- Boolean Toggle Row: Title + Description on the left, Toggle cleanly aligned on the far right --}}
                    <div class="px-5 sm:px-6 py-4 flex items-center justify-between gap-6 hover:bg-[#fcfdff] transition-colors">
                        <div class="min-w-0">
                            <div class="text-[13.5px] font-medium text-[#061b31]">
                                {{ $item->label ?: $item->key }}
                            </div>
                            @if ($desc)
                                <p class="text-[12px] text-[#64748d] mt-0.5 leading-relaxed">{{ $desc }}</p>
                            @endif
                        </div>

                        <label class="acp-switch shrink-0">
                            <span class="acp-switch-state text-[12px] font-medium {{ $item->value === '1' ? 'text-[#00a6f4]' : 'text-[#7d8ba4]' }} w-20 text-right">
                                {{ $item->value === '1' ? 'Aktiviert' : 'Deaktiviert' }}
                            </span>
                            <input
                                type="checkbox"
                                name="settings[{{ $item->key }}]"
                                value="1"
                                @checked($item->value === '1')
                                onchange="const s = this.parentElement.querySelector('.acp-switch-state'); s.textContent = this.checked ? 'Aktiviert' : 'Deaktiviert'; s.className = 'acp-switch-state text-[12px] font-medium w-20 text-right ' + (this.checked ? 'text-[#00a6f4]' : 'text-[#7d8ba4]');"
                            >
                            <span class="acp-switch-track"></span>
                        </label>
                    </div>
                @else
                    {{-- Input / Textarea Row: Title + Description left, Field cleanly filling the right --}}
                    <div class="px-5 sm:px-6 py-4 flex flex-col md:flex-row md:items-start gap-3 md:gap-8 hover:bg-[#fcfdff] transition-colors">
                        <div class="md:w-80 shrink-0">
                            <label class="block text-[13.5px] font-medium text-[#061b31]">
                                {{ $item->label ?: $item->key }}
                            </label>
                            @if ($desc)
                                <p class="text-[12px] text-[#64748d] mt-0.5 leading-relaxed">{{ $desc }}</p>
                            @endif
                        </div>

                        <div class="flex-1 min-w-0">
                            @if ($item->key === 'default_board_view_mode')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-w-xl">
                                    @foreach (['modern' => ['Modern (Karten)', 'Übersichtliches 3-Spalten-Kartenlayout mit Icons & Vorschau'], 'classic' => ['Klassisch (Zeilen)', 'Horizontale Forenzeilen mit Icon, Statistik & letztem Beitrag']] as $vKey => [$vTitle, $vDesc])
                                        <label class="flex items-start gap-2.5 p-3 rounded-[6px] border cursor-pointer transition-colors {{ ($item->value ?: 'modern') === $vKey ? 'bg-[#f0f9ff] border-[#00a6f4]' : 'bg-white border-[#e5edf5] hover:border-[#d4dee9]' }}">
                                            <input type="radio" name="settings[{{ $item->key }}]" value="{{ $vKey }}" @checked(($item->value ?: 'modern') === $vKey) class="mt-0.5">
                                            <div>
                                                <div class="text-[13px] font-semibold text-[#061b31]">{{ $vTitle }}</div>
                                                <div class="text-[11.5px] text-[#64748d] mt-0.5">{{ $vDesc }}</div>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            @elseif ($item->key === 'date_format_style')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-w-xl">
                                    @foreach (['human' => ['Menschlich', 'z. B. „Vor 16 Minuten“ oder „Heute, 12:35 Uhr“'], 'classic' => ['Klassisch', 'z. B. „20.12.2026, 12:35 Uhr“']] as $vKey => [$vTitle, $vDesc])
                                        <label class="flex items-start gap-2.5 p-3 rounded-[6px] border cursor-pointer transition-colors {{ ($item->value ?: 'human') === $vKey ? 'bg-[#f0f9ff] border-[#00a6f4]' : 'bg-white border-[#e5edf5] hover:border-[#d4dee9]' }}">
                                            <input type="radio" name="settings[{{ $item->key }}]" value="{{ $vKey }}" @checked(($item->value ?: 'human') === $vKey) class="mt-0.5">
                                            <div>
                                                <div class="text-[13px] font-semibold text-[#061b31]">{{ $vTitle }}</div>
                                                <div class="text-[11.5px] text-[#64748d] mt-0.5">{{ $vDesc }}</div>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            @elseif ($item->key === 'portal_news_board_id')
                                <select name="settings[{{ $item->key }}]" class="obb-input w-full max-w-xl">
                                    <option value="">— Kein News-Forum ausgewählt —</option>
                                    @foreach (($portalBoards ?? collect()) as $pb)
                                        @php
                                            $pbLabel = ($pb->parent ? $pb->parent->title.' › ' : '').$pb->title.' (ID #'.$pb->id.')';
                                        @endphp
                                        <option value="{{ $pb->id }}" @selected((string) old('settings.'.$item->key, $item->value) === (string) $pb->id)>
                                            {{ $pbLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            @elseif (in_array($item->type, ['text', 'textarea'], true))
                                <textarea name="settings[{{ $item->key }}]" rows="{{ $item->group === 'pages' ? 10 : 4 }}" class="obb-input w-full">{{ $item->value }}</textarea>
                            @elseif (in_array($item->type, ['integer', 'number'], true))
                                <input type="number" name="settings[{{ $item->key }}]" value="{{ $item->value }}" class="obb-input w-36 acp-mono">
                            @elseif ($item->type === 'url')
                                <input type="url" name="settings[{{ $item->key }}]" value="{{ old('settings.'.$item->key, $item->value) }}" placeholder="https://deine-domain.de (leer = automatisch)" class="obb-input w-full">
                            @else
                                <input type="text" name="settings[{{ $item->key }}]" value="{{ old('settings.'.$item->key, $item->value) }}" class="obb-input w-full">
                            @endif
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
        @endif

        <div class="px-5 sm:px-6 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] flex justify-end">
            <button type="submit" class="acp-btn-primary">
                Änderungen speichern
            </button>
        </div>
    </form>
@endsection
