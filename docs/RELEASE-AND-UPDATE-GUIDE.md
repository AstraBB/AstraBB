# AstraBB · Sicherer Release-, TUF-Signatur- & Update-Workflow

## 1. Sicherheitsmodell, 4-Rollen-TUF-Kette & Transparenz zur Spezifikation

AstraBB verifiziert Updates über eine vollständige **4-Rollen-TUF-Vertrauenskette** auf Basis von Standard-OpenSSL ECDSA P-256 (`ecdsa-sha2-nistp256` / `OPENSSL_ALGO_SHA256`, ohne eigene Kryptografie und ohne `ext-sodium`-Pflicht auf Shared Hosting):

$$\text{Root (offline)} \longrightarrow \text{Timestamp} \longrightarrow \text{Snapshot} \longrightarrow \text{Targets} \longrightarrow \text{Update-Paket (SHA-256 + Größe)}$$

| Schlüsseldatei | Rolle | Ablageort | Gültigkeit | Verwendung |
| --- | --- | --- | --- | --- |
| `root.json` / `<N>.root.json` | Öffentlicher Vertrauensanker | Repository (`config/updater-trust/root.json`) & Branch `tuf-metadata` | **3 Jahre** (Warnung < 90 Tage) | Verifiziert `root`-Rotation, `timestamp`, `snapshot` & `targets` |
| `offline-root-key.json` | **Root (Offline-Only)** | **Ausschließlich offline** (verschlüsselter USB-Stick / Tresor) | — | **NIEMALS** in GitHub Secrets, CI, Webservern oder Archiven! Nur für Schlüsselrotation / Widerruf |
| `ci-targets-key.json` | Targets (Release-Signierung) | GitHub Environment **`release-signing`** (`ASTRABB_TUF_TARGETS_KEY`) | **90 Tage** (Warnung < 21 Tage) | Signiert `targets.json` (Release-Katalog + `targets`-Map) |
| `ci-snapshot-key.json` | Snapshot (Konsistenz) | GitHub Environment **`release-signing`** (`ASTRABB_TUF_SNAPSHOT_KEY`) | **30 Tage** (Warnung < 10 Tage) | Signiert `snapshot.json` (verbindet `targets.json`-Version & Hash konsistent) |
| `ci-timestamp-key.json` | Timestamp (Anti-Freeze) | GitHub Environments **`release-signing`** & **`tuf-timestamp-refresh`** (`ASTRABB_TUF_TIMESTAMP_KEY`) | **7 Tage** (Warnung < 3 Tage) | Täglicher Refresh von `timestamp.json` (verweist auf `snapshot.json`) |

### Bewertung etablierter TUF-Bibliotheken & genaue Konformitätsabgrenzung

- **Evaluierung von `php-tuf/php-tuf`:** `php-tuf/php-tuf` ist eine reine TUF-*Client*-Bibliothek (entwickelt für Drupal/Composer) auf Basis von Ed25519 (`paragonie/sodium_compat`) ohne PHP-Signier-/Repository-Werkzeuge und erwartet ein Composer-/Drupal-spezifisches Metadaten-Layout. Für AstraBB (eigener Shared-Hosting-Updater + PHP-Artisan-Signier-CLI + OpenSSL-P256-Kompatibilität) wurde daher eine fokussierte 4-Rollen-TUF-Implementierung in [`app/Updater/TufMetadataVerifier.php`](../app/Updater/TufMetadataVerifier.php) umgesetzt.
- **Umgesetzte TUF-1.0-Anforderungen:** Alle 4 Top-Level-Rollen (`root`, `timestamp`, `snapshot`, `targets`), Signaturschwellenwerte mit eindeutiger Key-ID-Zählung, kanonisches JSON, strikt sequenzielle Root-Rotation (`N → N+1` unter altem und neuem Root-Schwellenwert), Zurücksetzen der Online-Rollback-Zähler bei Schlüsselrotation (§5.3.11), konsistente Snapshots (`<N>.root.json`, `<N>.snapshot.json`, `<N>.targets.json` bei `consistent_snapshot: true`), monotone Metadatenversionen (Rollback-Schutz) sowie Ablaufprüfung aller 4 Rollen.
- **Bewusste Abgrenzung (keine Behauptung „vollständiger TUF-1.0-Zertifizierung“):** Derzeit nicht implementiert sind delegierte Targets-Rollen (`delegations`), Multi-Algorithmus-Ed25519-Unterstützung und eine externe TUF-Conformance-Testsuite. Zudem enthält `targets.json` neben der standardkonformen `targets`-Map das AstraBB-spezifische `releases`-Array (beide werden gegeneinander konsistenzgeprüft).

### Bewusstes Risiko: Online-Targets-Schlüssel

Die Bereitstellung von `ASTRABB_TUF_TARGETS_KEY` im GitHub Environment `release-signing` ist ein **bewusstes Betriebsrisiko**: Ein Angreifer mit Schreibzugriff auf dieses Environment könnte gültige `targets.json`-Einträge signieren. Gegenmaßnahmen:
1. **Geschütztes GitHub Environment `release-signing`** mit Pflicht-Reviewern (*Required reviewers*) und Deployment-Policy ausschließlich für geschützte Tags (`v*.*.*`).
2. **Strikte Trennung von CI/PR-Workflows:** `.github/workflows/ci.yml` hat keinerlei Zugriff auf Environments oder Signaturschlüssel.
3. **Offline-Root-Widerruf:** Im Kompromittierungsfall kann `targets` jederzeit offline mit `offline-root-key.json` rotiert und widerrufen werden.
4. **Optionaler Ausbaupfad:** Für maximale Isolation kann das Signieren von `targets.json` vollständig offline erfolgen (oder über eine delegierte Targets-Rolle getrennt werden), sodass CI nur noch `snapshot`/`timestamp` oder reine Artefakt-Builds übernimmt.

---

## 2. Architektur: Unveränderliche Releases vs. dauerhafte Metadatenhistorie

- **Unveränderliche Release-Pakete:** `astrabb-X.Y.Z-install.zip`, `astrabb-X.Y.Z-update.zip` und `SHA256SUMS.txt` werden einmalig pro Git-Tag (`vX.Y.Z`) als GitHub Release veröffentlicht und **niemals nachträglich verändert**.
- **Dauerhafte, erneuerbare TUF-Metadaten:** `root.json`, `<N>.root.json`, `targets.json`, `<N>.targets.json`, `snapshot.json`, `<N>.snapshot.json` und `timestamp.json` liegen im dedizierten Orphan-Branch **`tuf-metadata`** (ausgeliefert über `https://raw.githubusercontent.com/AstraBB/AstraBB/tuf-metadata`, `.gitattributes` mit `*.json -text` gegen Zeilenumbruch-Verfälschung).
- **Anti-Reset- & Historien-Schutz:**
  - Vor jedem Release oder Refresh wird der Branch `tuf-metadata` ausgecheckt und die bestehende Kette kryptografisch gegen `config/updater-trust/root.json` verifiziert.
  - Bestehende gültige Release-Einträge bleiben erhalten; bereits veröffentlichte Versionsnummern werden nicht überschrieben.
  - `astrabb:release:sign` bricht ohne bestehende Historie ab, sofern nicht explizit `--initial` (nur für das allererste Release `1.0.0`) gesetzt ist — ein stiller Versionsreset auf `v1` auf frischen Runnern ist ausgeschlossen.
- **Gemeinsame Nebenläufigkeitskontrolle:** `.github/workflows/release.yml` und `.github/workflows/tuf-timestamp-refresh.yml` teilen die identische Concurrency-Gruppe `astrabb-tuf-metadata-publish` (`cancel-in-progress: false`). Zusätzlich verhindert ein Non-Force-`git push origin tuf-metadata` atomar das Überschreiben bei konkurrierenden Läufen.

---

## 3. Einmalige Einrichtung vor dem öffentlichen Release `v1.0.0`

### A. TUF-Schlüssel offline erzeugen (mit Überschreibschutz)
```bash
php artisan astrabb:release:keygen --out=/sicherer/offline/pfad/astrabb-keys
```
> `astrabb:release:keygen` verweigert das Überschreiben bestehender Schlüsseldateien (nur mit `--force` überschreibbar). Produktive Schlüssel **niemals** in Tests verwenden!

1. **Nur `root.json`** nach `config/updater-trust/root.json` kopieren, committen und auf `main` pushen.
2. **`offline-root-key.json`** sicher offline archivieren (z. B. verschlüsseltes Medium) und vom Entwicklungsrechner entfernen.
3. Auf GitHub unter **Settings → Environments** drei geschützte Environments anlegen:
   - **`release-signing`** (Deployment-Policy: **nur Tags `v*.*.*`**, manuelle Freigabe durch Reviewer):
     - `ASTRABB_TUF_TARGETS_KEY` ← Inhalt von `ci-targets-key.json`
     - `ASTRABB_TUF_SNAPSHOT_KEY` ← Inhalt von `ci-snapshot-key.json`
     - `ASTRABB_TUF_TIMESTAMP_KEY` ← Inhalt von `ci-timestamp-key.json`
   - **`tuf-targets-renew`** (Deployment-Policy: **nur Branch `main`**, manuelle Freigabe durch Reviewer — für manuelle Targets-Erneuerung via `tuf-targets-renew.yml`):
     - `ASTRABB_TUF_TARGETS_KEY` ← Inhalt von `ci-targets-key.json`
     - `ASTRABB_TUF_SNAPSHOT_KEY` ← Inhalt von `ci-snapshot-key.json`
     - `ASTRABB_TUF_TIMESTAMP_KEY` ← Inhalt von `ci-timestamp-key.json`
   - **`tuf-timestamp-refresh`** (Deployment-Policy: **nur Branch `main`**, **keine** manuelle Freigabe da täglicher Cron):
     - `ASTRABB_TUF_TIMESTAMP_KEY` ← Inhalt von `ci-timestamp-key.json`
     - `ASTRABB_TUF_SNAPSHOT_KEY` ← Inhalt von `ci-snapshot-key.json` (für automatische Snapshot-Erneuerung <= 10 Tage; **niemals** `ASTRABB_TUF_TARGETS_KEY` oder Root-Schlüssel!)

### B. GitHub Branch- & Tag-Schutz (Pflicht vor v1.0.0)
Unter **Settings → Rules → Rulesets** auf `https://github.com/AstraBB/AstraBB`:
1. **Main-Branch-Schutz (`main`):**
   - *Restrict deletions*, *Block force pushes*, *Require status checks to pass*:
     - `Test PHP Compatibility & Migrations (8.3)`
     - `Test PHP Compatibility & Migrations (8.4)`
   - Diese Checks werden durch `.github/workflows/ci.yml` bei jedem Push auf `main` und jedem Pull Request (ohne Zugriff auf Release-Secrets) zuverlässig ausgelöst.
2. **Release-Tag-Schutz (`v*.*.*`):**
   - *Restrict creations*, *Restrict updates*, *Restrict deletions* (nur Repository-Owner / Release-Maintainer).
3. **Metadaten-Branch-Schutz (`tuf-metadata`):**
   - *Restrict deletions*, *Block force pushes*.

---

## 4. Entwickler-Workflow für ein neues Release (z. B. `1.0.1`)

1. Änderungen und neue Laravel-Migrationen entwickeln (veröffentlichte Migrationen nie rückwirkend ändern).
2. Version in `config/astrabb.php` (`'version' => '1.0.1'`) und `composer.json` aktualisieren.
3. Vollständige Test-Suite lokal ausführen: `php artisan test`.
4. Commit auf `main` pushen (CI auf PHP 8.3 & 8.4 muss grün sein), anschließend Release-Tag setzen:
   ```bash
   git tag -a v1.0.1 -m "AstraBB 1.0.1"
   git push origin v1.0.1
   ```
5. `.github/workflows/release.yml` (alle Drittanbieter-Actions auf vollständige 40-Zeichen-Commit-SHAs gepinnt) führt automatisch aus:
   - PHP 8.3 & 8.4 Kompatibilitäts- & Sicherheitstests (`permissions: contents: read`, ohne Secrets).
   - **Fail-Fast-Prüfung auf alle 3 Signatur-Secrets** (bei fehlenden Schlüsseln bricht der Release sofort ab — niemals unsignierte Releases!).
   - Installation der Workspace-Abhängigkeiten (`composer install --no-dev`), Build der Frontend-Assets (`npm run build`), sauberes Produktions-Staging (`/tmp/stage-update` & `/tmp/stage-install`), Erzeugung von `release-manifest.json`, `astrabb-X.Y.Z-update.zip` und `astrabb-X.Y.Z-install.zip`.
   - **Automatischer Artifact-Leak-Check** (bricht bei `.env`, `.sqlite`, `.git/`, `*.pem` oder privaten Schlüsseldateien ab).
   - **Echter Archiv-Smoke-Test vor Veröffentlichung:** Entpackt `astrabb-X.Y.Z-install.zip` in ein frisches Verzeichnis, führt `key:generate`, `migrate --force`, `CleanInstallSeeder`, `route:list` und `config:cache` aus und verifiziert alle SHA-256-Hashes in `astrabb-X.Y.Z-update.zip`.
   - Abruf & kryptografische Verifikation der bestehenden `tuf-metadata`-Historie, monotone Versionserhöhung, Signierung von `targets.json`, `snapshot.json` und `timestamp.json`, Ablaufprüfung via `astrabb:release:check-expiry --github-annotations`.
   - Veröffentlichung der unveränderlichen ZIP-Archive als GitHub Release und atomarer Non-Force-Push der Metadaten auf den Branch `tuf-metadata`.

---

## 5. Ablaufende Metadaten, Überwachung, Targets-Erneuerung & Projektinhaber-Alarme

- **Täglicher Timestamp-Refresh:** `.github/workflows/tuf-timestamp-refresh.yml` läuft **täglich um 04:00 UTC** (`0 4 * * *`) und erneuert `timestamp.json` (Gültigkeit: 7 Tage). Optional wird `snapshot.json` (Gültigkeit: 30 Tage) automatisch erneuert, sobald <= 10 Tage verbleiben. Dieser Workflow hat **niemals** Zugriff auf `ASTRABB_TUF_TARGETS_KEY` oder den Root-Schlüssel.
- **Kontrollierte Targets-Erneuerung (> 90 Tage ohne Code-Release):** Wenn mehr als 90 Tage kein neues AstraBB-Release erscheint, wird `targets.json` gezielt über den separaten, **ausschließlich manuell auslösbaren** Workflow `.github/workflows/tuf-targets-renew.yml` (CLI: `php artisan astrabb:release:renew-targets`) im geschützten Environment **`tuf-targets-renew`** (Branch `main`, manuelle Freigabe durch Reviewer) erneuert. Dabei bleiben alle bestehenden Releases unverändert erhalten und `targets` (+90d), `snapshot` (+30d) sowie `timestamp` (+7d) werden monoton hochgezählt.
- **Aktive Benachrichtigung des Projektinhabers (statt reiner Log-Warnungen):** Jeder tägliche Refresh-Lauf prüft via `astrabb:release:check-expiry --json-out=...` alle 4 Rollen (`root` < 90 Tage, `targets` < 21 Tage, `snapshot` < 10 Tage, `timestamp` < 3 Tage). Sobald eine Rolle die Warnfrist unterschreitet, abgelaufen ist oder die Kette fehlerhaft ist, erstellt oder aktualisiert der Workflow automatisch ein **GitHub Issue** mit Label `tuf-expiry-alert` (löst sofortige GitHub-/E-Mail-Benachrichtigungen an Repository-Owner/Maintainer aus) und schließt es erst wieder automatisch, wenn alle Metadaten erneut gültig sind.
- **Überwachung deaktivierter Workflows:** GitHub deaktiviert geplante `schedule`-Workflows automatisch nach **60 Tagen ohne Repository-Aktivität**. Empfohlene Gegenmaßnahmen:
  - Externes Monitoring (z. B. täglicher HTTP-Check auf `https://raw.githubusercontent.com/AstraBB/AstraBB/tuf-metadata/timestamp.json` mit Prüfung des `expires`-Felds).
  - **Manuelle Wiederherstellung:** Workflow `AstraBB TUF Timestamp Refresh` (oder `AstraBB TUF Targets Renewal (Manual)`) unter **Actions → Run workflow** manuell starten (bei bereits abgelaufenen Metadaten `allow_expired_previous = true` aktivieren).

---

## 6. Schlüsselrotation & Notfall-Wiederherstellung

### Offline-Schlüsselrotation (z. B. nach Ablauf oder Kompromittierung eines Online-Schlüssels)
```bash
php artisan astrabb:release:rotate-root \
  --current-root=config/updater-trust/root.json \
  --old-root-key=/sicherer/offline/pfad/offline-root-key.json \
  --out=/sicherer/offline/pfad/rotation-v2 \
  --rotate-targets --rotate-snapshot --rotate-timestamp
```
*(Optional zusätzlich `--rotate-root`, um auch den Offline-Root-Schlüssel zu rotieren.)*

1. Der Befehl erzeugt `<N+1>.root.json` (signiert mit altem **und** neuem Root-Schlüssel) sowie die neuen getrennten Rollenschlüssel-Dateien und verifiziert die Rotation `N → N+1` sofort.
2. Neue Online-Schlüssel in den jeweiligen GitHub Environments aktualisieren.
3. `<N+1>.root.json` und `root.json` in den Branch `tuf-metadata` (und `root.json` nach `config/updater-trust/root.json` auf `main`) übernehmen. Bestehende Installationen verifizieren `N → N+1` automatisch und setzen ihre Online-Rollback-Zähler gemäß TUF 1.0 §5.3.11 zurück.

### Update-Notfall-Recovery auf Zielservern
- **Allowlist & geschützte Pfade:** Definiert in [`app/Updater/ReleaseManifest.php`](../app/Updater/ReleaseManifest.php). `.env`, `storage/**`, `public/uploads/**` und `database/database.sqlite*` werden niemals überschrieben oder gelöscht.
- **Notfall-Wiederherstellung:** Im ACP (`Zurückrollen`), per CLI (`php artisan astrabb:update:recover --action=rollback`) oder bei defektem Laravel-Code über `/update-recovery.php?token=...` (nur während aktiver Update-Läufe erreichbar, sonst HTTP 404).

---

## 7. Verifizierte Abnahmetests & verbleibende Einschränkungen

Alle verpflichtenden Abnahmeszenarien wurden mit separaten, ephemeren Testschlüsseln (ohne produktive Schlüssel) automatisiert verifiziert ([`tests/Feature/TufReleaseAcceptanceTest.php`](../tests/Feature/TufReleaseAcceptanceTest.php) & [`tests/Feature/UpdateSystemTest.php`](../tests/Feature/UpdateSystemTest.php)), ergänzt durch die vollständige PHPUnit-Testsuite (`php artisan test`), `composer validate --strict`, `composer audit`, einen realen Fresh-Install-Archivtest sowie `actionlint` (v1.7.12, 0 Fehler auf `ci.yml`, `release.yml`, `tuf-timestamp-refresh.yml`, `tuf-targets-renew.yml`):

1. Erstes Release `1.0.0` (`--initial` + Anti-Reset-Sperre ohne `--initial`)
2. Update `1.0.0 → 1.0.1` (Historie erhalten, monotone Versionen, echte Migration)
3. Weiteres Update `1.0.1 → 1.0.2` (alle 3 Releases erhalten)
4. Überspringen einer Version (`1.0.0 → 1.0.2` direkt)
5. Mehrfache Timestamp-Erneuerung zwischen Releases (`v1 → v2 → v3`, anschließend Release `v4`)
6. Gleichzeitiger Release und Timestamp-Refresh (gemeinsame Concurrency-Gruppe + Non-Force-Push-Konfliktablehnung gegen lokales Bare-Git-Remote)
7. Fehlende oder ungültige Signaturschlüssel (fehlende Datei, falsche Rolle, Root-Schlüssel abgelehnt, fremder Schlüssel abgelehnt, Keygen-Überschreibschutz)
8. Abgelaufene Metadaten (Root, Timestamp, Snapshot, Targets einzeln geprüft + `check-expiry --json-out`)
9. Versuchte Metadaten-Manipulation (manipulierte `snapshot.json`/`targets.json`/`timestamp.json`, manipuliertes ZIP, Rollback-Angriff, doppelte Release-Version)
10. Schlüsselrotation (`v1 → v2` End-to-End im Updater-Client + Ablehnung übersprungener `v1 → v3` und fehlender Alt-Root-Signatur)
11. Fresh Install aus dem fertigen `astrabb-1.0.0-install.zip`-Archiv inkl. Leak-Audit, Migration, `CleanInstallSeeder`, Routing & Manifest-Hash-Prüfung
12. Kontrollierte Targets-Erneuerung ohne neuen Software-Release (`astrabb:release:renew-targets`) + JSON-Ablaufbericht für GitHub-Issue-Alarmierung
13. Isolierter Staging-Release-Test inkl. abgebrochenem Publish, sicherer Wiederaufnahme und anschließendem One-Click-Update (`1.0.0 → 1.0.1`) über die veröffentlichten Staging-Artefakte

### Verbleibende Einschränkungen vor dem öffentlichen Tag `v1.0.0`
- `config/updater-trust/root.json` im Repository ist bewusst noch der Platzhalter-Anker ohne Schlüssel; vor dem Tag `v1.0.0` müssen die finalen Produktionsschlüssel offline per `astrabb:release:keygen` erzeugt, `root.json` committet und die GitHub Environments (`release-signing`, `tuf-timestamp-refresh`) sowie Branch-/Tag-Rulesets eingerichtet werden.
- Die Live-Ausführung von `release.yml`, `tuf-timestamp-refresh.yml` und `tuf-targets-renew.yml` auf GitHub-gehosteten Ubuntu-Runnern (inkl. GitHub-Environments, Issue-Benachrichtigung und Branch-Push auf `origin/tuf-metadata`) kann erst nach Einrichtung der Secrets und Rulesets im GitHub-Repository endgültig bestätigt werden.
- Der öffentliche Tag `v1.0.0` wurde noch nicht erstellt.
