@extends('layouts.acp')

@section('title', 'Software-Updates')

@section('content')
    @php
        $statusKey = $checkResult['status'] ?? 'unchecked';
        $latestVersion = $checkResult['latest_version'] ?? null;
        $incompatibleReasons = (array) ($checkResult['incompatible_reasons'] ?? []);
        $compatWarnings = (array) ($checkResult['warnings'] ?? []);
        $modifiedCore = (array) ($preflight['modified_core_files'] ?? []);
        $hasVersionDrift = version_compare($codeVersion, $installedVersion, '!=');
    @endphp

    <div class="space-y-5">
        {{-- 1. Version & Status Overview --}}
        <section class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-4 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="acp-mono text-[10px] uppercase tracking-[0.06em] text-[#00a6f4] font-semibold">
                        System · Kanal: {{ strtoupper($channel) }}
                    </div>
                    <h2 class="text-[15px] font-semibold text-[#061b31] mt-0.5">AstraBB Software-Updates</h2>
                    <p class="text-[12px] text-[#64748d] mt-0.5">
                        Signierte Releases mit TUF-Verifikation, konsistenter Sicherung vor dem Dateiwechsel und wiederaufnehmbarem 10-Phasen-Ablauf.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('acp.updates.diagnostics') }}" class="obb-btn">Support-Diagnose exportieren</a>
                    <form method="POST" action="{{ route('acp.updates.check') }}">
                        @csrf
                        <button type="submit" class="obb-btn">Nach Updates suchen</button>
                    </form>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-dashed divide-[#e5edf5]">
                <div class="p-5">
                    <div class="text-[11.5px] text-[#64748d]">Installierte Version</div>
                    <div class="mt-1 flex items-center gap-2">
                        <span class="text-[22px] font-semibold text-[#061b31] acp-mono">{{ $installedVersion }}</span>
                        @if ($hasVersionDrift)
                            <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] acp-mono text-[10px] font-semibold">Code: {{ $codeVersion }}</span>
                        @endif
                    </div>
                    <div class="text-[11px] text-[#7d8ba4] mt-1">
                        @if ($installedAt)
                            Stand seit {{ \Carbon\Carbon::parse($installedAt)->format('d.m.Y H:i') }} Uhr
                        @else
                            Bereitgestellte Codeversion: {{ $codeVersion }}
                        @endif
                    </div>
                </div>

                <div class="p-5">
                    <div class="text-[11.5px] text-[#64748d]">Neueste kompatible Version</div>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        @if ($recommended)
                            <span class="text-[22px] font-semibold text-[#0084d1] acp-mono">{{ $recommended['version'] }}</span>
                            <span class="px-2 py-0.5 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[#0084d1] text-[10.5px] font-semibold uppercase">Verfügbar</span>
                        @elseif ($statusKey === 'up_to_date')
                            <span class="text-[22px] font-semibold text-[#08734d] acp-mono">{{ $installedVersion }}</span>
                            <span class="px-2 py-0.5 rounded-[4px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#08734d] text-[10.5px] font-semibold uppercase">Aktuell</span>
                        @elseif ($statusKey === 'incompatible' && $latestVersion)
                            <span class="text-[22px] font-semibold text-[#8a5200] acp-mono">{{ $latestVersion }}</span>
                            <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] text-[10.5px] font-semibold uppercase">Inkompatibel</span>
                        @elseif ($statusKey === 'check_failed')
                            <span class="text-[16px] font-semibold text-[#b42331]">Prüfung fehlgeschlagen</span>
                            <span class="px-2 py-0.5 rounded-[4px] bg-[#fee8eb] border border-[#f9c2cb] text-[#b42331] text-[10.5px] font-semibold uppercase">Fehler</span>
                        @else
                            <span class="text-[17px] font-medium text-[#64748d]">Nie geprüft</span>
                        @endif
                    </div>
                    <div class="text-[11px] text-[#7d8ba4] mt-1.5 space-y-0.5">
                        @if ($lastCheckedAt)
                            <div>Letzter Prüfversuch: {{ \Carbon\Carbon::parse($lastCheckedAt)->format('d.m.Y H:i') }} Uhr</div>
                        @else
                            <div>Noch keine Prüfung im Cache – klicke auf „Nach Updates suchen“.</div>
                        @endif
                        @if (! empty($lastSuccessfulCheckAt))
                            <div>Letzte verifizierte Prüfung: {{ \Carbon\Carbon::parse($lastSuccessfulCheckAt)->format('d.m.Y H:i') }} Uhr</div>
                        @elseif ($statusKey === 'check_failed')
                            <div class="text-[#b42331]">Noch keine erfolgreiche verifizierte Prüfung gespeichert.</div>
                        @endif
                    </div>
                </div>

                <div class="p-5">
                    <div class="text-[11.5px] text-[#64748d]">Systemstatus &amp; Vorabprüfung</div>
                    <div class="mt-1.5 flex items-center gap-2">
                        @if ($preflight['ok'])
                            <span class="px-2.5 py-1 rounded-[5px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#08734d] text-[12px] font-semibold">Alle Systemanforderungen erfüllt</span>
                        @else
                            <span class="px-2.5 py-1 rounded-[5px] bg-[#fee8eb] border border-[#f9c2cb] text-[#b42331] text-[12px] font-semibold">Vorabprüfung blockiert</span>
                        @endif
                    </div>
                    <div class="text-[11px] text-[#7d8ba4] mt-1.5">
                        PHP {{ PHP_VERSION }} · DB: {{ strtoupper((string) config('database.default')) }}
                        @if (! empty($tufVersions))
                            <span class="block mt-0.5 acp-mono text-[10.5px]">TUF (schreibgeschützt): R{{ $tufVersions['root'] }} · TS{{ $tufVersions['timestamp'] }} · SN{{ $tufVersions['snapshot'] }} · TG{{ $tufVersions['targets'] }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. Active Update State Machine Progress (Running or Failed) --}}
        @if ($activeRun)
            @php
                $progress = is_array($activeRun->step_progress) ? $activeRun->step_progress : [];
                $completedSteps = (array) ($progress['completed_steps'] ?? []);
                $recoveryToken = (string) ($progress['recovery_token'] ?? '');
            @endphp
            <section id="obb-active-update-card"
                     data-run-id="{{ $activeRun->id }}"
                     data-run-status="{{ $activeRun->status }}"
                     data-step-url="{{ route('acp.updates.step', $activeRun) }}"
                     class="rounded-[6px] bg-white border {{ $activeRun->status === 'failed' ? 'border-[#f9c2cb]' : 'border-[#7dd3fc]' }} overflow-hidden">
                <div class="px-5 py-3.5 {{ $activeRun->status === 'failed' ? 'bg-[#fee8eb]/60' : 'bg-[#f0f9ff]' }} border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="acp-mono text-[10px] uppercase tracking-[0.06em] {{ $activeRun->status === 'failed' ? 'text-[#b42331]' : 'text-[#0084d1]' }} font-semibold">
                            Update-Lauf #{{ $activeRun->id }} · {{ $activeRun->from_version }} → {{ $activeRun->to_version }}
                        </div>
                        <h3 class="text-[14.5px] font-semibold text-[#061b31] mt-0.5" id="obb-update-headline">
                            @if ($activeRun->status === 'failed')
                                Update unterbrochen in Schritt „{{ $steps[$activeRun->current_step] ?? $activeRun->current_step }}“
                            @else
                                Update wird ausgeführt… ({{ $steps[$activeRun->current_step] ?? $activeRun->current_step }})
                            @endif
                        </h3>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($activeRun->status === 'failed')
                            <form method="POST" action="{{ route('acp.updates.resume', $activeRun) }}">
                                @csrf
                                <button type="submit" class="acp-btn-primary">Update fortsetzen ›</button>
                            </form>
                            @if ($activeRun->backup_path && is_dir($activeRun->backup_path))
                                <form method="POST" action="{{ route('acp.updates.rollback', $activeRun) }}"
                                      onsubmit="return confirm('Sicherung (Dateien + Datenbank) wirklich auf Version {{ $activeRun->from_version }} zurückrollen?');">
                                    @csrf
                                    <button type="submit" class="obb-btn-danger">Auf {{ $activeRun->from_version }} zurückrollen</button>
                                </form>
                            @endif
                        @else
                            <span class="px-2.5 py-1 rounded-[5px] bg-white border border-[#bae6fd] text-[#0084d1] acp-mono text-[11px] font-semibold" id="obb-update-spinner">
                                Schrittweise Ausführung aktiv…
                            </span>
                        @endif
                    </div>
                </div>

                @if ($activeRun->error_message)
                    <div class="px-5 py-3 bg-[#fff5f6] border-b border-[#f9c2cb] text-[12.5px] text-[#b42331]">
                        <strong>Fehlerursache:</strong> {{ $activeRun->error_message }}
                    </div>
                @endif

                <div class="p-5 grid grid-cols-1 lg:grid-cols-2 gap-5">
                    {{-- 10-Phase Step Checklist --}}
                    <div class="space-y-1.5" id="obb-step-list">
                        @foreach ($steps as $sKey => $sLabel)
                            @php
                                $isDone = in_array($sKey, $completedSteps, true);
                                $isCurrent = $activeRun->current_step === $sKey && ! $isDone;
                                $isFailed = $isCurrent && $activeRun->status === 'failed';
                            @endphp
                            <div data-step-row="{{ $sKey }}"
                                 class="flex items-center justify-between gap-2 px-3 py-2 rounded-[5px] border text-[12.5px]
                                    {{ $isDone ? 'bg-[#e6f9ef]/60 border-[#b6f2c7] text-[#08734d]' : ($isFailed ? 'bg-[#fee8eb]/70 border-[#f9c2cb] text-[#b42331]' : ($isCurrent ? 'bg-[#f0f9ff] border-[#7dd3fc] text-[#061b31] font-medium' : 'bg-[#f8fafd] border-[#edf2f7] text-[#64748d]')) }}">
                                <span>{{ $sLabel }}</span>
                                <span data-step-badge="{{ $sKey }}" class="acp-mono text-[10.5px] font-semibold uppercase">
                                    {{ $isDone ? 'Fertig' : ($isFailed ? 'Fehler' : ($isCurrent ? 'Aktiv' : 'Wartend')) }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    {{-- Live Sanitized Step Log --}}
                    <div class="flex flex-col">
                        <div class="text-[12px] font-semibold text-[#061b31] mb-2">Update-Protokoll (bereinigt)</div>
                        <div id="obb-update-log" class="flex-1 max-h-[360px] overflow-y-auto rounded-[5px] bg-[#0b1528] text-[#dbeafe] p-3.5 acp-mono text-[11px] space-y-1.5">
                            @forelse ((array) $activeRun->log as $entry)
                                <div class="{{ ($entry['level'] ?? 'info') === 'error' ? 'text-[#fca5a5]' : 'text-[#dbeafe]' }}">
                                    <span class="text-[#7dd3fc]">[{{ $entry['step'] ?? 'info' }}]</span>
                                    {{ $entry['message'] ?? '' }}
                                </div>
                            @empty
                                <div class="text-[#94a3b8]">Warte auf ersten Schritt…</div>
                            @endforelse
                        </div>

                        @if ($recoveryToken !== '')
                            <div class="mt-3 p-2.5 rounded-[5px] bg-[#f8fafd] border border-[#dce4ef] text-[11px] text-[#51627a]">
                                <strong>Notfall-Wiederherstellung:</strong> Falls das ACP während des Dateiwechsels nicht erreichbar ist, steht die isolierte Recovery-Seite (<code>/update-recovery.php</code>) nur während dieses Laufs mit dem zeitlich begrenzten Recovery-Token bereit. Alternativ per CLI: <code>php artisan astrabb:update:recover</code>.
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- 3. Available Release Card --}}
        @if ($recommended && (! $activeRun || $activeRun->status !== 'running'))
            <section class="rounded-[6px] bg-white border border-[#bae6fd] overflow-hidden">
                <div class="px-5 py-4 bg-[#f0f9ff]/70 border-b border-[#dff2fe] flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-[15px] font-semibold text-[#061b31]">
                                AstraBB {{ $recommended['version'] }} verfügbar
                            </h3>
                            @if ($statusKey === 'intermediate_required')
                                <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] acp-mono text-[10px] font-semibold uppercase">
                                    Zwischenupdate (für {{ $latestVersion }})
                                </span>
                            @endif
                        </div>
                        <div class="text-[12px] text-[#51627a] mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1">
                            @if (! empty($recommended['released_at']))
                                <span>Veröffentlicht: {{ \Carbon\Carbon::parse($recommended['released_at'])->format('d.m.Y') }}</span>
                            @endif
                            @if (! empty($recommended['size']))
                                <span>Paketgröße: {{ number_format(((int) $recommended['size']) / 1048576, 2, ',', '.') }} MB</span>
                            @endif
                            <span>Mindestanforderung: PHP {{ $recommended['min_php'] ?? '8.3.0' }}</span>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('acp.updates.start') }}">
                        @csrf
                        <input type="hidden" name="target_version" value="{{ $recommended['version'] }}">
                        <button type="submit"
                                @disabled(! $preflight['ok'])
                                class="acp-btn-primary {{ ! $preflight['ok'] ? 'opacity-50 cursor-not-allowed' : '' }}">
                            Update auf {{ $recommended['version'] }} installieren <span>›</span>
                        </button>
                    </form>
                </div>

                <div class="p-5 space-y-4">
                    @if (! empty($recommended['release_notes']))
                        <div>
                            <div class="text-[12px] font-semibold text-[#061b31] mb-1.5">Release Notes</div>
                            <div class="rounded-[5px] bg-[#f8fafd] border border-[#e5edf5] p-3.5 text-[12.5px] text-[#273951] whitespace-pre-line leading-relaxed">{{ $recommended['release_notes'] }}</div>
                        </div>
                    @endif

                    @if ($compatWarnings !== [])
                        <div class="rounded-[5px] bg-[#fff8e6] border border-[#f9b900]/45 p-3.5 text-[12px] text-[#8a5200] space-y-1">
                            <div class="font-semibold">Kompatibilitätshinweise zu Modulen &amp; Styles:</div>
                            <ul class="list-disc pl-5 space-y-0.5">
                                @foreach ($compatWarnings as $warn)
                                    <li>{{ $warn }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($modifiedCore !== [])
                        <div class="rounded-[5px] bg-[#fff8e6] border border-[#f9b900]/45 p-3.5 text-[12px] text-[#8a5200]">
                            <div class="font-semibold">Hinweis: {{ count($modifiedCore) }} Kern-Datei(en) wurden lokal verändert</div>
                            <p class="mt-0.5">Diese Dateien werden vor dem Update gesichert, aber durch die neue Release-Version ersetzt: <span class="acp-mono">{{ implode(', ', array_slice($modifiedCore, 0, 6)) }}</span></p>
                        </div>
                    @endif
                </div>
            </section>
        @elseif ($statusKey === 'incompatible' && $incompatibleReasons !== [])
            <section class="rounded-[6px] bg-white border border-[#f9b900]/50 p-5 space-y-2">
                <h3 class="text-[14px] font-semibold text-[#8a5200]">AstraBB {{ $latestVersion }} ist mit dieser Umgebung noch nicht kompatibel</h3>
                <ul class="list-disc pl-5 text-[12.5px] text-[#51627a] space-y-1">
                    @foreach ($incompatibleReasons as $reason)
                        <li>{{ $reason }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- 4. Preflight Checks --}}
        <section class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-[14px] font-semibold text-[#061b31]">System- &amp; Vorabprüfung</h3>
                    <p class="text-[12px] text-[#64748d] mt-0.5">Alle Prüfungen müssen bestanden sein, bevor ein automatisches Ein-Klick-Update freigegeben wird.</p>
                </div>
            </div>

            <div class="divide-y divide-[#edf2f7]">
                @foreach ($preflight['checks'] as $chk)
                    <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="text-[13px] font-medium text-[#061b31]">{{ $chk['label'] }}</div>
                            <div class="text-[12px] text-[#64748d]">{{ $chk['detail'] }}</div>
                            @if (! empty($chk['hint']))
                                <div class="text-[11.5px] text-[#b42331] mt-0.5">Behebung: {{ $chk['hint'] }}</div>
                            @endif
                        </div>
                        <span class="shrink-0 px-2.5 py-0.5 rounded-[4px] acp-mono text-[10.5px] font-semibold uppercase
                            {{ $chk['ok'] ? 'bg-[#e6f9ef] border border-[#b6f2c7] text-[#08734d]' : 'bg-[#fee8eb] border border-[#f9c2cb] text-[#b42331]' }}">
                            {{ $chk['ok'] ? 'OK' : 'Fehlgeschlagen' }}
                        </span>
                    </div>
                @endforeach
            </div>

            @if (! $preflight['ok'])
                <div class="px-5 py-3.5 bg-[#f8fafd] border-t border-[#e5edf5] text-[12px] text-[#51627a]">
                    <strong>Manuelle Alternative:</strong> Lade das verifizierte Update-Paket (<code>astrabb-X.Y.Z-update.zip</code>) herunter, sichere Datenbank + Dateien, lade nur die aktualisierbaren Programmdateien per SFTP hoch (niemals <code>.env</code>, <code>storage/</code> oder <code>public/uploads/</code> überschreiben) und führe anschließend <code>php artisan migrate --force</code> aus.
                </div>
            @endif
        </section>

        {{-- 5. Stored Backups --}}
        @if ($backups !== [])
            <section class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5] flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-[14px] font-semibold text-[#061b31]">Gespeicherte Update-Sicherungen</h3>
                        <p class="text-[12px] text-[#64748d] mt-0.5">Werden außerhalb des öffentlichen Webroots (<code>storage/app/private/updater/backups</code>) aufbewahrt. Sicherungen laufender oder fehlgeschlagener Updates sind geschützt.</p>
                    </div>
                    <form method="POST" action="{{ route('acp.updates.backups.prune') }}" class="flex items-center gap-2" onsubmit="return confirm('Alte Sicherungen oberhalb der gewählten Aufbewahrungszahl entfernen?')">
                        @csrf
                        <label for="backup-keep" class="text-[12px] text-[#50617a] whitespace-nowrap">Behalten (mind. 2):</label>
                        <input id="backup-keep" type="number" name="keep" value="5" min="2" max="50" class="obb-input !min-h-[32px] !py-1 w-20">
                        <button type="submit" class="obb-btn">Bereinigen</button>
                    </form>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10px] uppercase tracking-[0.05em] text-[#64748d]">
                                <th class="px-5 py-2.5">Sicherung</th>
                                <th class="px-4 py-2.5">Ausgangsversion</th>
                                <th class="px-4 py-2.5">Erstellt am</th>
                                <th class="px-4 py-2.5">Umfang</th>
                                <th class="px-5 py-2.5 text-right">Aktion</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#edf2f7]">
                            @foreach ($backups as $bk)
                                <tr class="hover:bg-[#f8fafd]/70">
                                    <td class="px-5 py-2.5 acp-mono text-[12px] text-[#061b31]">{{ $bk['name'] }}</td>
                                    <td class="px-4 py-2.5 acp-mono text-[12px] text-[#51627a]">{{ $bk['from_version'] }}</td>
                                    <td class="px-4 py-2.5 text-[12px] text-[#51627a]">
                                        {{ $bk['created_at'] ? \Carbon\Carbon::parse($bk['created_at'])->format('d.m.Y H:i') : '–' }}
                                    </td>
                                    <td class="px-4 py-2.5 text-[12px] text-[#51627a]">
                                        {{ $bk['file_count'] }} Dateien · {{ number_format($bk['size_bytes'] / 1048576, 2, ',', '.') }} MB
                                    </td>
                                    <td class="px-5 py-2.5 text-right">
                                        <form method="POST" action="{{ route('acp.updates.backups.delete', $bk['name']) }}"
                                              onsubmit="return confirm('Sicherung „{{ $bk['name'] }}“ wirklich dauerhaft löschen?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="obb-btn-danger !min-h-[30px] !py-1 !px-2.5 !text-[12px]">Löschen</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        {{-- 6. Update History --}}
        <section class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f8fafd] border-b border-[#e5edf5]">
                <h3 class="text-[14px] font-semibold text-[#061b31]">Update-Historie</h3>
                <p class="text-[12px] text-[#64748d] mt-0.5">Protokollierte Software-Updates mit ausführendem Administrator und bereinigten Ablaufdetails.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#fcfdff] border-b border-[#e5edf5] acp-mono text-[10px] uppercase tracking-[0.05em] text-[#64748d]">
                            <th class="px-5 py-2.5">Version</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Zeitpunkt</th>
                            <th class="px-4 py-2.5">Administrator</th>
                            <th class="px-5 py-2.5">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @forelse ($history as $run)
                            <tr class="hover:bg-[#f8fafd]/70 align-top">
                                <td class="px-5 py-2.5 acp-mono text-[12px] font-semibold text-[#061b31]">
                                    {{ $run->from_version }} → {{ $run->to_version }}
                                </td>
                                <td class="px-4 py-2.5">
                                    @if ($run->status === 'completed')
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#e6f9ef] border border-[#b6f2c7] text-[#08734d] text-[11px] font-semibold">Erfolgreich</span>
                                    @elseif ($run->status === 'rolled_back')
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#fff2d8] border border-[#f9b900]/45 text-[#8a5200] text-[11px] font-semibold">Zurückgerollt</span>
                                    @elseif ($run->status === 'failed')
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#fee8eb] border border-[#f9c2cb] text-[#b42331] text-[11px] font-semibold">Fehlgeschlagen</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] text-[#0084d1] text-[11px] font-semibold">Läuft</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-[12px] text-[#51627a]">
                                    {{ $run->started_at?->format('d.m.Y H:i') ?? $run->created_at?->format('d.m.Y H:i') }} Uhr
                                </td>
                                <td class="px-4 py-2.5 text-[12px] text-[#273951] font-medium">
                                    {{ $run->startedBy?->name ?? 'System / CLI' }}
                                </td>
                                <td class="px-5 py-2.5 text-[12px] text-[#51627a]">
                                    <details>
                                        <summary class="cursor-pointer text-[#0084d1] hover:underline select-none">Protokoll anzeigen ({{ count((array) $run->log) }})</summary>
                                        <div class="mt-2 p-2.5 rounded-[5px] bg-[#f8fafd] border border-[#e5edf5] acp-mono text-[11px] space-y-1 max-w-lg">
                                            @if ($run->error_message)
                                                <div class="text-[#b42331] font-semibold">Fehler: {{ $run->error_message }}</div>
                                            @endif
                                            @foreach ((array) $run->log as $entry)
                                                <div>[{{ $entry['step'] ?? '' }}] {{ $entry['message'] ?? '' }}</div>
                                            @endforeach
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-6 text-center text-[12.5px] text-[#64748d]">
                                    Bisher wurden keine Software-Updates über das ACP ausgeführt.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Short-Request Resumable Step Runner --}}
    @if ($activeRun && $activeRun->status === 'running')
        <script>
            (function () {
                const card = document.getElementById('obb-active-update-card');
                if (!card) return;
                const stepUrl = card.getAttribute('data-step-url');
                const csrf = '{{ csrf_token() }}';
                const logBox = document.getElementById('obb-update-log');
                const headline = document.getElementById('obb-update-headline');
                const spinner = document.getElementById('obb-update-spinner');

                async function runNextStep() {
                    try {
                        const res = await fetch(stepUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        if (!res.ok) {
                            throw new Error('HTTP ' + res.status);
                        }
                        const data = await res.json();

                        // Update step badges
                        const doneSet = new Set(data.completed_steps || []);
                        document.querySelectorAll('[data-step-row]').forEach(function (row) {
                            const key = row.getAttribute('data-step-row');
                            const badge = row.querySelector('[data-step-badge]');
                            if (doneSet.has(key)) {
                                row.className = 'flex items-center justify-between gap-2 px-3 py-2 rounded-[5px] border text-[12.5px] bg-[#e6f9ef]/60 border-[#b6f2c7] text-[#08734d]';
                                if (badge) badge.textContent = 'Fertig';
                            } else if (data.current_step === key && data.status === 'failed') {
                                row.className = 'flex items-center justify-between gap-2 px-3 py-2 rounded-[5px] border text-[12.5px] bg-[#fee8eb]/70 border-[#f9c2cb] text-[#b42331]';
                                if (badge) badge.textContent = 'Fehler';
                            } else if (data.current_step === key) {
                                row.className = 'flex items-center justify-between gap-2 px-3 py-2 rounded-[5px] border text-[12.5px] bg-[#f0f9ff] border-[#7dd3fc] text-[#061b31] font-medium';
                                if (badge) badge.textContent = 'Aktiv';
                            }
                        });

                        // Update log box
                        if (logBox && Array.isArray(data.log)) {
                            logBox.innerHTML = '';
                            data.log.forEach(function (entry) {
                                const div = document.createElement('div');
                                div.className = entry.level === 'error' ? 'text-[#fca5a5]' : 'text-[#dbeafe]';
                                const tag = document.createElement('span');
                                tag.className = 'text-[#7dd3fc]';
                                tag.textContent = '[' + (entry.step || 'info') + '] ';
                                div.appendChild(tag);
                                div.appendChild(document.createTextNode(entry.message || ''));
                                logBox.appendChild(div);
                            });
                            logBox.scrollTop = logBox.scrollHeight;
                        }

                        if (data.finished) {
                            if (spinner) spinner.textContent = data.status === 'completed' ? 'Abgeschlossen' : 'Gestoppt';
                            if (headline) {
                                headline.textContent = data.status === 'completed'
                                    ? 'Update erfolgreich abgeschlossen – Seite wird aktualisiert…'
                                    : 'Update unterbrochen – lade Details…';
                            }
                            setTimeout(function () { window.location.reload(); }, 900);
                            return;
                        }

                        setTimeout(runNextStep, 350);
                    } catch (err) {
                        if (headline) headline.textContent = 'Verbindungsunterbrechung – Seite wird zur Wiederaufnahme neu geladen…';
                        setTimeout(function () { window.location.reload(); }, 1800);
                    }
                }

                setTimeout(runNextStep, 350);
            })();
        </script>
    @endif
@endsection
