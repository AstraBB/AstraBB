# AstraBB · Release-, Update- & Recovery-Handbuch

## 1. Verzeichnis-Allowlist & geschützte Installationsdaten

Die verbindliche Definition liegt im Code in [`app/Updater/ReleaseManifest.php`](../app/Updater/ReleaseManifest.php).

| Bereich | Pfade | Verhalten beim Update |
| --- | --- | --- |
| **Aktualisierbarer Kern** | `app/`, `bootstrap/` (ohne `bootstrap/cache/*.php`), `config/`, `database/migrations/`, `database/seeders/CleanInstallSeeder.php`, `lang/`, `public/build/`, `public/index.php`, `public/.htaccess`, `public/update-recovery.php`, `resources/`, `routes/`, `vendor/`, `artisan`, `composer.json`, `composer.lock`, `release-manifest.json` | Aus verifiziertem Update-Paket ersetzen; veraltete Kern-Dateien nur per Manifest-Differenz entfernen |
| **Geschützte Konfiguration** | `.env`, `.htaccess` (Root), `config/updater-trust/local-*` | **Niemals** überschreiben oder löschen (`APP_KEY`, DB-Zugangsdaten bleiben unangetastet) |
| **Geschützte Benutzerdaten & Uploads** | `storage/**`, `database/database.sqlite*`, `public/uploads/**`, `public/storage/**`, `public/custom/**` | **Niemals** überschreiben oder löschen (Beiträge, Anhänge, Avatare, Titelbilder, eigene SVGs, Backups, Locks bleiben erhalten) |
| **Datenbank** | Alle Benutzer-, Foren-, Themen-, PN-, Gruppen-, Rechte-, Style- und Modul-Tabellen | Ausschließlich ausstehende Migrationen (`migrate --force`) und idempotente Upgrade-Schritte; niemals `migrate:fresh` oder `migrate:reset` |

---

## 2. Einmalige Einrichtung vor dem öffentlichen Release 1.0.0

1. **Offizielle Update-URL festlegen:** In `config/astrabb.php` (`update_base_url` und `allowed_hosts`) die endgültige HTTPS-Adresse (z. B. `https://updates.astrabb.com/stable` oder GitHub-Release-Mirror) eintragen.
2. **TUF-Signierschlüssel erzeugen (Offline / geschützte Umgebung):**
   ```bash
   php artisan astrabb:release:keygen --out=/sicherer/pfad/keys
   ```
3. **Nur den öffentlichen Vertrauensanker committen:**
   - Kopiere `root.json` nach `config/updater-trust/root.json`.
   - Lege `private-keys.json` ausschließlich als geschütztes GitHub Actions Secret (`ASTRABB_TUF_PRIVATE_KEYS_JSON`) ab — **niemals** ins Repository committen!
4. **Schlüsselrotation & Ablauf-Erneuerung:**
   - `timestamp.json` läuft nach 14 Tagen ab (Anti-Freeze-Schutz) und muss per CI-Cron oder Release-Lauf rechtzeitig neu signiert werden.
   - Bei Schlüsselrotation wird eine neue `root.json` (mit erhöhter `version`) sowohl mit dem alten als auch dem neuen Root-Schlüssel signiert; `TufMetadataVerifier::verifyRoot()` validiert diese Kette automatisch.

---

## 3. Entwickler-Workflow für ein neues Release (z. B. 1.0.1)

1. Codeänderungen und neue Laravel-Migrationen erstellen (bereits veröffentlichte Migrationen nie rückwirkend ändern).
2. `config/astrabb.php` (`'version' => '1.0.1'`) und `composer.json` aktualisieren.
3. Lokale Tests ausführen: `php artisan test`.
4. Git-Tag erstellen und pushen:
   ```bash
   git tag -a v1.0.1 -m "AstraBB 1.0.1"
   git push origin v1.0.1
   ```
5. `.github/workflows/release.yml` prüft PHP 8.3 & 8.4 + Migrationen + Tests, baut `astrabb-1.0.1-install.zip` und `astrabb-1.0.1-update.zip` inkl. `release-manifest.json`, signiert `targets.json` + `timestamp.json` und veröffentlicht das GitHub Release.

---

## 4. Manuelles Update (Shared Hosting ohne Schreibrechte auf Programmdateien)

Falls die Vorabprüfung im ACP fehlende Schreibrechte auf Programmdateien meldet (keine unsicheren `chmod 777`-Rechte vergeben!):
1. Forum im ACP in den Wartungsmodus setzen.
2. Datenbank sichern (z. B. phpMyAdmin / SQLite-Kopie) sowie `.env`, `storage/` und `public/uploads/` sichern.
3. Offizielles `astrabb-X.Y.Z-update.zip` laden und SHA-256 gegen `SHA256SUMS.txt` prüfen.
4. Entpackte Programmdateien per SFTP hochladen — **niemals** `.env`, `storage/`, `database/database.sqlite` oder `public/uploads/` überschreiben.
5. Ausstehende Migrationen ausführen (`php artisan migrate --force`), Caches leeren (`php artisan view:clear && php artisan cache:clear`) und Wartungsmodus beenden.

---

## 5. Notfall-Wiederherstellung (Recovery)

- **Im ACP:** Bei Abbruch nach Schritt 5 steht auf `ACP → Software-Updates` direkt **„Update fortsetzen“** sowie **„Auf X.Y.Z zurückrollen“** (stellt Originaldateien + Datenbank-Backup konsistent wieder her) bereit.
- **Per CLI:** `php artisan astrabb:update:recover --action=status|resume|rollback`.
- **Ohne Laravel (falls Code mid-swap nicht bootet):** Nur während einer aktiven Update-Operation mit gültigem, zeitlich begrenztem Token ist `/update-recovery.php?token=...` erreichbar (sonst HTTP 404).
- **Bootstrap für frühe 1.0.0-Installationen ohne Updater:** Einmaliges manuelles Update nach Abschnitt 4 auf die erste Version mit Updater; ab dann laufen alle Folge-Updates per One-Click im ACP.
