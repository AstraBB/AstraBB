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
            @php
                $moduleGroups = [
                    'Community' => [
                        'feature_awards' => ['config' => route('acp.awards.index'), 'impact' => 'Blendet Auszeichnungen im Frontend aus und pausiert automatische Regel-Vergaben; verliehene Auszeichnungen bleiben erhalten.'],
                        'feature_calendar' => ['config' => route('calendar.index'), 'impact' => 'Sperrt Kalender-Routen und blendet Kalender-Navigation aus; gespeicherte Termine bleiben erhalten.'],
                        'feature_birthdays' => ['config' => null, 'impact' => 'Blendet Geburtstagslisten auf Startseite und im Kalender aus; Profilangaben bleiben erhalten.'],
                        'feature_members_list' => ['config' => null, 'impact' => 'Sperrt das Mitgliederverzeichnis; Benutzerkonten bleiben unverändert.'],
                        'feature_team_page' => ['config' => route('acp.groups.index'), 'impact' => 'Blendet die Team-Seite aus; Gruppen und Rechte bleiben unverändert.'],
                    ],
                    'Kommunikation' => [
                        'feature_pm' => ['config' => route('acp.mass-pm.index'), 'impact' => 'Deaktiviert das PN-System und blendet PN-Links aus; bestehende Nachrichten bleiben erhalten.'],
                        'shoutbox_enabled' => ['config' => null, 'impact' => 'Blendet die Shoutbox auf der Startseite aus und sperrt neue Einträge; Verlauf bleibt erhalten.'],
                    ],
                    'Inhalte & Startseite' => [
                        'feature_faq' => ['config' => route('acp.faq.index'), 'impact' => 'Blendet die öffentliche FAQ aus; Kategorien und Fragen bleiben vollständig erhalten.'],
                        'feature_portal' => ['config' => route('acp.portal.index'), 'impact' => 'Deaktiviert das Portal; Startseite ist weiterhin die Forenübersicht.'],
                    ],
                    'Diskussionen & Moderation' => [
                        'feature_thread_prefixes' => ['config' => route('acp.boards.index'), 'impact' => 'Blendet Präfix-Auswahl aus; gespeicherte Präfixe an Themen bleiben erhalten.'],
                        'feature_polls' => ['config' => null, 'impact' => 'Verhindert neue Umfragen und Abstimmungen; bestehende Umfragen bleiben in der Datenbank.'],
                        'feature_thanks' => ['config' => null, 'impact' => 'Deaktiviert den Bedankomat und pausiert Bedankomat-Award-Regeln; Zähler bleiben erhalten.'],
                        'feature_thread_ratings' => ['config' => null, 'impact' => 'Blendet Themenbewertungen aus; gespeicherte Bewertungen bleiben erhalten.'],
                        'feature_warnings' => ['config' => route('acp.warnings.index'), 'impact' => 'Deaktiviert das Verwarnungssystem; bestehende Verwarnungshistorie bleibt erhalten.'],
                    ],
                    'Statistik & Online-Status' => [
                        'feature_stats' => ['config' => null, 'impact' => 'Blendet die Statistikseite aus; Forendaten werden weiterhin normal gezählt.'],
                        'feature_online_list' => ['config' => null, 'impact' => 'Blendet „Wer ist online“-Indikatoren und Online-Liste aus.'],
                    ],
                ];
                $itemsByKey = $items->keyBy('key');
                $renderedKeys = [];
            @endphp

            <div id="acp-modules-unsaved" class="hidden px-5 py-2.5 bg-[#fff2d8] border-b border-[#f9b900]/45 text-[12.5px] text-[#805100] font-medium">
                Du hast ungespeicherte Moduländerungen — klicke auf „Änderungen speichern“, um sie zu übernehmen.
            </div>

            <div class="p-5 bg-[#f8fafd]/50 space-y-6">
                @foreach ($moduleGroups as $groupName => $groupDefs)
                    @php
                        $groupItems = collect($groupDefs)->filter(fn ($def, $k) => $itemsByKey->has($k));
                    @endphp
                    @if ($groupItems->isNotEmpty())
                        <section class="space-y-3">
                            <h3 class="text-[13.5px] font-semibold text-[#061b31] px-1">{{ $groupName }}</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                                @foreach ($groupItems as $mKey => $mMeta)
                                    @php
                                        $item = $itemsByKey->get($mKey);
                                        $renderedKeys[$mKey] = true;
                                        $desc = $descriptions[$item->key] ?? null;
                                        $isEnabled = $item->value === '1';
                                    @endphp
                                    <div
                                        data-module-card
                                        class="rounded-[8px] border p-4 flex flex-col justify-between gap-3 transition-colors {{ $isEnabled ? 'bg-white border-[#dce4ef]' : 'bg-[#f8fafd] border-[#e5edf5]' }}"
                                    >
                                        <div class="space-y-1.5 min-w-0">
                                            <div class="flex items-start justify-between gap-3">
                                                <h4 class="text-[14px] font-semibold text-[#061b31] leading-snug">
                                                    {{ $item->label ?: $item->key }}
                                                </h4>
                                                <label class="acp-switch shrink-0 mt-0.5" title="{{ $item->label ?: $item->key }} umschalten">
                                                    <input
                                                        type="checkbox"
                                                        name="settings[{{ $item->key }}]"
                                                        value="1"
                                                        @checked($isEnabled)
                                                        onchange="document.getElementById('acp-modules-unsaved')?.classList.remove('hidden'); const card = this.closest('[data-module-card]'); const state = card.querySelector('.acp-module-state'); card.classList.toggle('bg-white', this.checked); card.classList.toggle('border-[#dce4ef]', this.checked); card.classList.toggle('bg-[#f8fafd]', !this.checked); card.classList.toggle('border-[#e5edf5]', !this.checked); if (state) { state.textContent = this.checked ? 'Aktiviert' : 'Deaktiviert'; }"
                                                    >
                                                    <span class="acp-switch-track"></span>
                                                </label>
                                            </div>
                                            @if ($desc)
                                                <p class="text-[12.5px] text-[#51627A] leading-relaxed">{{ $desc }}</p>
                                            @endif
                                            @if (! empty($mMeta['impact']))
                                                <p class="text-[11.5px] text-[#64748d] leading-snug">{{ $mMeta['impact'] }}</p>
                                            @endif
                                        </div>
                                        <div class="pt-2.5 border-t border-dashed border-[#e5edf5] flex items-center justify-between gap-2 text-[12px]">
                                            <span class="acp-module-state font-medium {{ $isEnabled ? 'text-[#08734d]' : 'text-[#64748d]' }}">
                                                {{ $isEnabled ? 'Aktiviert' : 'Deaktiviert' }}
                                            </span>
                                            @if (! empty($mMeta['config']))
                                                <a href="{{ $mMeta['config'] }}" class="text-[#0069a8] hover:underline font-medium">Konfigurieren ›</a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif
                @endforeach

                @php $remainingItems = $items->filter(fn ($it) => ! isset($renderedKeys[$it->key])); @endphp
                @if ($remainingItems->isNotEmpty())
                    <section class="space-y-3">
                        <h3 class="text-[13.5px] font-semibold text-[#061b31] px-1">Weitere Module</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                            @foreach ($remainingItems as $item)
                                @php $isEnabled = $item->value === '1'; @endphp
                                <div data-module-card class="rounded-[8px] border p-4 flex items-center justify-between gap-3 {{ $isEnabled ? 'bg-white border-[#dce4ef]' : 'bg-[#f8fafd] border-[#e5edf5]' }}">
                                    <span class="text-[14px] font-semibold text-[#061b31]">{{ $item->label ?: $item->key }}</span>
                                    <label class="acp-switch shrink-0">
                                        <input type="checkbox" name="settings[{{ $item->key }}]" value="1" @checked($isEnabled) onchange="document.getElementById('acp-modules-unsaved')?.classList.remove('hidden');">
                                        <span class="acp-switch-track"></span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        @elseif ($activeSection === 'display' && ! empty($displayGroups))
            <div class="p-4 sm:p-5 space-y-5 bg-[#f8fafd]/50">
                @foreach ($displayGroups as $dGrp)
                    <section class="rounded-[6px] border border-[#e5edf5] bg-white overflow-hidden" data-display-group="{{ $dGrp['id'] }}">
                        <div class="px-4 sm:px-5 py-3 bg-[#f8fafd] border-b border-[#e5edf5]">
                            <h3 class="text-[13.5px] font-semibold text-[#061b31]">{{ $dGrp['title'] }}</h3>
                            @if (! empty($dGrp['description']))
                                <p class="text-[12px] text-[#64748d] mt-0.5">{{ $dGrp['description'] }}</p>
                            @endif
                        </div>

                        <div class="divide-y divide-[#edf2f7]">
                            @foreach ($dGrp['items'] as $item)
                                @php
                                    $desc = $descriptions[$item->key] ?? null;
                                    $isBool = $item->type === 'boolean';
                                @endphp
                                @if ($isBool)
                                    <div class="px-4 sm:px-5 py-3.5 flex flex-wrap sm:flex-nowrap items-center justify-between gap-3 sm:gap-6 hover:bg-[#fcfdff] transition-colors">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[13.5px] font-medium text-[#061b31] break-words">{{ $item->label ?: $item->key }}</div>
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
                                    {{-- Responsive setting row: stacks cleanly below xl so 768/827/900/1000/1175px with sidebar never squeeze cards or selects --}}
                                    <div class="px-4 sm:px-5 py-4 flex flex-col xl:flex-row xl:items-start gap-3 xl:gap-8 hover:bg-[#fcfdff] transition-colors min-w-0">
                                        <div class="xl:w-72 shrink-0 min-w-0">
                                            <label class="block text-[13.5px] font-medium text-[#061b31] break-words">{{ $item->label ?: $item->key }}</label>
                                            @if ($desc)
                                                <p class="text-[12px] text-[#64748d] mt-0.5 leading-relaxed">{{ $desc }}</p>
                                            @endif
                                        </div>
                                        <div class="flex-1 min-w-0 w-full">
                                            @if ($item->key === 'default_board_view_mode')
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 w-full max-w-2xl">
                                                    @foreach (['modern' => ['Modern (Karten)', 'Übersichtliches 3-Spalten-Kartenlayout mit Icons & Vorschau'], 'classic' => ['Klassisch (Zeilen)', 'Horizontale Forenzeilen mit Icon, Statistik & letztem Beitrag']] as $vKey => [$vTitle, $vDesc])
                                                        <label class="flex items-start gap-2.5 p-3 rounded-[6px] border cursor-pointer transition-colors min-w-0 {{ ($item->value ?: 'modern') === $vKey ? 'bg-[#f0f9ff] border-[#00a6f4]' : 'bg-white border-[#e5edf5] hover:border-[#d4dee9]' }}">
                                                            <input type="radio" name="settings[{{ $item->key }}]" value="{{ $vKey }}" @checked(($item->value ?: 'modern') === $vKey) class="mt-0.5 shrink-0">
                                                            <div class="min-w-0">
                                                                <div class="text-[13px] font-semibold text-[#061b31] break-words">{{ $vTitle }}</div>
                                                                <div class="text-[11.5px] text-[#64748d] mt-0.5 leading-snug break-words">{{ $vDesc }}</div>
                                                            </div>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @elseif ($item->key === 'date_format_style')
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 w-full max-w-2xl">
                                                    @foreach (['human' => ['Menschlich', 'z. B. „Vor 16 Minuten“ oder „Heute, 12:35 Uhr“'], 'classic' => ['Klassisch', 'z. B. „20.12.2026, 12:35 Uhr“']] as $vKey => [$vTitle, $vDesc])
                                                        <label class="flex items-start gap-2.5 p-3 rounded-[6px] border cursor-pointer transition-colors min-w-0 {{ ($item->value ?: 'human') === $vKey ? 'bg-[#f0f9ff] border-[#00a6f4]' : 'bg-white border-[#e5edf5] hover:border-[#d4dee9]' }}">
                                                            <input type="radio" name="settings[{{ $item->key }}]" value="{{ $vKey }}" @checked(($item->value ?: 'human') === $vKey) class="mt-0.5 shrink-0">
                                                            <div class="min-w-0">
                                                                <div class="text-[13px] font-semibold text-[#061b31] break-words">{{ $vTitle }}</div>
                                                                <div class="text-[11.5px] text-[#64748d] mt-0.5 leading-snug break-words">{{ $vDesc }}</div>
                                                            </div>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @elseif ($item->key === 'portal_news_board_id')
                                                <select name="settings[{{ $item->key }}]" class="obb-input w-full max-w-full xl:max-w-xl">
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
                                            @elseif (in_array($item->type, ['integer', 'number'], true))
                                                <input type="number" name="settings[{{ $item->key }}]" value="{{ $item->value }}" class="obb-input w-36 max-w-full acp-mono">
                                            @else
                                                <input type="text" name="settings[{{ $item->key }}]" value="{{ $item->value }}" class="obb-input w-full max-w-full xl:max-w-xl">
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @else
        <div class="divide-y divide-[#edf2f7]">
            @foreach ($items as $item)
                @if ($activeSection === 'security' && in_array($item->key, ['warning_mute_points', 'warning_ban_points'], true))
                    @continue
                @endif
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
                    {{-- Input / Textarea Row: Title + Description above below xl so narrow content panes with sidebar never clip --}}
                    <div class="px-5 sm:px-6 py-4 flex flex-col xl:flex-row xl:items-start gap-3 xl:gap-8 hover:bg-[#fcfdff] transition-colors min-w-0">
                        <div class="xl:w-72 shrink-0 min-w-0">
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
                            @elseif ($item->key === 'global_announcement')
                                <x-astra-editor
                                    id="acp-global-announcement"
                                    name="settings[{{ $item->key }}]"
                                    :value="old('settings.'.$item->key, $item->value ?? '')"
                                    :rows="4"
                                    :required="false"
                                    toolset="compact"
                                    :showPreview="true"
                                    placeholder="Optionale globale Ankündigung für das gesamte Forum …"
                                />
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

    @if ($activeSection === 'security')
        {{-- Cross-Reference to Consolidated Warning Sanction Thresholds --}}
        <div class="rounded-[8px] bg-white border border-[#e5edf5] p-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-[14.5px] font-semibold text-[#061b31]">Verwarnungs-Sanktionsschwellen</h3>
                <p class="text-[12.5px] text-[#51627A] mt-0.5">
                    Automatische Schreibsperren- und Kontosperren-Schwellen werden zentral im Bereich „Verwarnungen“ verwaltet (keine doppelte Pflege).
                </p>
            </div>
            <a href="{{ route('acp.warnings.index') }}" class="acp-btn-secondary">Zu Verwarnungen ›</a>
        </div>

        {{-- SMTP / Mail Configuration & Email Verification --}}
        @php
            $mailMailer = \App\Models\Setting::getValue('mail_mailer', 'env');
            $mailHasPassword = trim((string) \App\Models\Setting::getValue('mail_password_encrypted', '')) !== '';
            $reqVerify = \App\Models\Setting::getValue('require_email_verification', '0') === '1';
        @endphp
        <form method="POST" action="{{ route('acp.settings.mail.update') }}" class="rounded-[8px] bg-white border border-[#e5edf5] overflow-hidden">
            @csrf
            @method('PUT')
            <div class="px-5 sm:px-6 py-4 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-[16px] font-semibold text-[#061b31]">E-Mail-Versand (SMTP) &amp; Verifizierung</h2>
                    <p class="text-[12px] text-[#64748d] mt-0.5">Bestehende <code>.env</code>-Werte bleiben unberührt, solange „Server-Standard (.env)“ aktiv ist. Gespeicherte Passwörter werden verschlüsselt abgelegt und niemals im Klartext angezeigt.</p>
                </div>
                <button type="submit" class="acp-btn-primary">E-Mail-Einstellungen speichern</button>
            </div>
            <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="mail-mailer" class="block text-[12.5px] font-medium text-[#50617a] mb-1">Transport</label>
                    <select id="mail-mailer" name="mail_mailer" class="obb-input w-full">
                        <option value="env" @selected($mailMailer === 'env')>Server-Standard (.env verwenden)</option>
                        <option value="smtp" @selected($mailMailer === 'smtp')>SMTP</option>
                        <option value="sendmail" @selected($mailMailer === 'sendmail')>Sendmail</option>
                        <option value="log" @selected($mailMailer === 'log')>Log (nur Entwicklung/Test)</option>
                    </select>
                </div>
                <div>
                    <label for="mail-encryption" class="block text-[12.5px] font-medium text-[#50617a] mb-1">Verschlüsselung</label>
                    @php $mailEnc = \App\Models\Setting::getValue('mail_encryption', 'tls'); @endphp
                    <select id="mail-encryption" name="mail_encryption" class="obb-input w-full">
                        <option value="tls" @selected($mailEnc === 'tls')>STARTTLS (TLS)</option>
                        <option value="ssl" @selected($mailEnc === 'ssl')>SSL / SMTPS</option>
                        <option value="" @selected($mailEnc === '')>Keine</option>
                    </select>
                </div>
                <div>
                    <label for="mail-host" class="block text-[12.5px] font-medium text-[#50617a] mb-1">SMTP-Host</label>
                    <input id="mail-host" type="text" name="mail_host" value="{{ \App\Models\Setting::getValue('mail_host', '') }}" placeholder="z. B. smtp.example.com" class="obb-input w-full">
                </div>
                <div>
                    <label for="mail-port" class="block text-[12.5px] font-medium text-[#50617a] mb-1">SMTP-Port</label>
                    <input id="mail-port" type="number" name="mail_port" value="{{ \App\Models\Setting::getValue('mail_port', '587') }}" class="obb-input w-full">
                </div>
                <div>
                    <label for="mail-username" class="block text-[12.5px] font-medium text-[#50617a] mb-1">SMTP-Benutzername</label>
                    <input id="mail-username" type="text" name="mail_username" value="{{ \App\Models\Setting::getValue('mail_username', '') }}" autocomplete="off" class="obb-input w-full">
                </div>
                <div>
                    <label for="mail-password" class="block text-[12.5px] font-medium text-[#50617a] mb-1">
                        SMTP-Passwort @if ($mailHasPassword) <span class="text-[#08734d] font-normal">(gespeichert)</span> @endif
                    </label>
                    <input id="mail-password" type="password" name="mail_password" value="" autocomplete="new-password" placeholder="{{ $mailHasPassword ? 'Leer lassen zum Beibehalten' : 'Neues SMTP-Passwort eingeben' }}" class="obb-input w-full">
                    @if ($mailHasPassword)
                        <label class="inline-flex items-center gap-1.5 mt-1.5 text-[12px] text-[#50617a] cursor-pointer">
                            <input type="checkbox" name="clear_mail_password" value="1">
                            <span>Gespeichertes Passwort entfernen</span>
                        </label>
                    @endif
                </div>
                <div>
                    <label for="mail-from-address" class="block text-[12.5px] font-medium text-[#50617a] mb-1">Absender-E-Mail</label>
                    <input id="mail-from-address" type="email" name="mail_from_address" value="{{ \App\Models\Setting::getValue('mail_from_address', '') }}" placeholder="noreply@example.com" class="obb-input w-full">
                </div>
                <div>
                    <label for="mail-from-name" class="block text-[12.5px] font-medium text-[#50617a] mb-1">Absendername</label>
                    <input id="mail-from-name" type="text" name="mail_from_name" value="{{ \App\Models\Setting::getValue('mail_from_name', '') }}" placeholder="{{ \App\Models\Setting::getValue('board_title', 'AstraBB') }}" class="obb-input w-full">
                </div>
                <div class="md:col-span-2 pt-3 border-t border-dashed border-[#e5edf5] flex items-center justify-between gap-4">
                    <div>
                        <div class="text-[13.5px] font-medium text-[#061b31]">E-Mail-Verifizierung bei Registrierung</div>
                        <p class="text-[12px] text-[#64748d] mt-0.5">Sendet neuen Mitgliedern einen 24h-Bestätigungslink. Bestehende Benutzerkonten werden dadurch nicht gesperrt.</p>
                    </div>
                    <label class="acp-switch shrink-0">
                        <input type="checkbox" name="require_email_verification" value="1" @checked($reqVerify)>
                        <span class="acp-switch-track"></span>
                    </label>
                </div>
            </div>
        </form>

        {{-- Test Mail Card --}}
        <form method="POST" action="{{ route('acp.settings.mail-test') }}" class="rounded-[8px] bg-white border border-[#e5edf5] p-5 flex flex-col sm:flex-row sm:items-end gap-3">
            @csrf
            <div class="flex-1 min-w-0">
                <label for="acp-test-email" class="block text-[13px] font-semibold text-[#061b31] mb-1">Test-E-Mail versenden</label>
                <input id="acp-test-email" type="email" name="test_email" required placeholder="empfaenger@example.com" class="obb-input w-full">
            </div>
            <button type="submit" class="acp-btn-secondary shrink-0">Test-E-Mail senden</button>
        </form>
    @endif
@endsection
