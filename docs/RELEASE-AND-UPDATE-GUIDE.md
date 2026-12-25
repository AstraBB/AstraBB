# AstraBB · Sicherer Release-, TUF-Signatur- & Update-Workflow

## 1. Sicherheitsmodell & strikte Rollentrennung (TUF)

AstraBB nutzt ein TUF-konformes Signaturmodell auf Basis von Standard-OpenSSL ECDSA P-256 (`ecdsa-sha2-nistp256` / `OPENSSL_ALGO_SHA256`).

| Schlüsseldatei | Rolle | Ablageort | Verwendung |
| --- | --- | --- | --- |
| `root.json` | Öffentlicher Vertrauensanker | Repository (`config/updater-trust/root.json`) | Wird mit AstraBB ausgeliefert; verifiziert `timestamp.json` & `targets.json` |
| `offline-root-key.json` | **Root (Offline-Only)** | **Ausschließlich offline** (z. B. verschlüsselter USB-Stick / Passwort-Tresor) | **NIEMALS** in GitHub Secrets, CI, Webservern oder Release-Archiven! Nur für Schlüsselrotation / Widerruf |
| `ci-targets-key.json` | Targets (Online-Release) | GitHub Actions Secret **`ASTRABB_TUF_TARGETS_KEY`** | Ausschließlich im geschützten Tag-Release-Workflow (`.github/workflows/release.yml`) |
| `ci-timestamp-key.json` | Timestamp (Online-Refresh) | GitHub Actions Secret **`ASTRABB_TUF_TIMESTAMP_KEY`** | Tag-Release-Workflow **und** wöchentlicher Refresh (`.github/workflows/tuf-timestamp-refresh.yml`) |

- `astrabb:release:sign` und `astrabb:release:refresh-timestamp` **verweigern technisch** jede Schlüsseldatei mit `role=root` oder gebündelten Schlüsseln.
- Temporäre Schlüsseldateien im CI werden mit `umask 077` in `$RUNNER_TEMP` geschrieben und in einem `if: always()`-Schritt mit `shred -u` gelöscht.
- Beide Workflows setzen auf Root-Ebene `permissions: {}` (Minimalrechte).

---

## 2. Einmalige Einrichtung vor dem öffentlichen Release `v1.0.0`

### A. TUF-Schlüssel offline erzeugen
```bash
php artisan astrabb:release:keygen --out=/sicherer/offline/pfad/astrabb-keys
```
1. **Nur `root.json`** nach `config/updater-trust/root.json` kopieren, committen und auf `main` pushen.
2. **`offline-root-key.json`** sicher offline archivieren und vom Entwicklungsrechner entfernen.
3. Auf GitHub (`https://github.com/AstraBB/AstraBB/settings/secrets/actions`) **zwei getrennte Secrets** anlegen:
   - `ASTRABB_TUF_TARGETS_KEY` ← Inhalt von `ci-targets-key.json`
   - `ASTRABB_TUF_TIMESTAMP_KEY` ← Inhalt von `ci-timestamp-key.json`

### B. GitHub Branch- & Tag-Schutz (Pflicht vor v1.0.0)
Unter **Settings → Rules → Rulesets** auf `https://github.com/AstraBB/AstraBB`:
1. **Main-Branch-Schutz (`main`):**
   - *Restrict deletions*, *Block force pushes*, *Require status checks to pass* (`Test PHP Compatibility & Migrations (8.3)`, `(8.4)`).
2. **Release-Tag-Schutz (`v*.*.*`):**
   - *Restrict creations*, *Restrict updates*, *Restrict deletions* (nur Repository-Owner / Release-Maintainer dürfen `v*.*.*`-Tags erstellen; unveränderliche Release-Tags).

---

## 3. Entwickler-Workflow für ein neues Release (z. B. `1.0.1`)

1. Änderungen und neue Laravel-Migrationen entwickeln (veröffentlichte Migrationen nie rückwirkend ändern).
2. Version in `config/astrabb.php` (`'version' => '1.0.1'`) und `composer.json` aktualisieren.
3. Tests lokal ausführen: `php artisan test tests/Feature/UpdateSystemTest.php tests/Feature/GranularPermissionsTest.php`.
4. Commit auf `main` pushen, anschließend Release-Tag setzen:
   ```bash
   git tag -a v1.0.1 -m "AstraBB 1.0.1"
   git push origin v1.0.1
   ```
5. `.github/workflows/release.yml` führt automatisch aus:
   - PHP 8.3 & 8.4 Kompatibilitäts- & Sicherheitstests (`permissions: contents: read`, ohne Secrets).
   - Sauberes Produktions-Staging (`composer install --no-dev`, `npm run build`, `release-manifest.json`), Erzeugung von `astrabb-1.0.1-install.zip` & `astrabb-1.0.1-update.zip`.
   - **Automatischer Artifact-Leak-Check** (bricht bei `.env`, `.sqlite`, `.git/`, `*.pem` oder privaten Schlüsseldateien im Archiv sofort ab).
   - Signatur von `targets.json` + `timestamp.json` mit getrennten Secrets inkl. Kettenprüfung gegen `config/updater-trust/root.json`.
   - Veröffentlichung als GitHub Release unter `https://github.com/AstraBB/AstraBB/releases/latest/download/`.

---

## 4. Ablaufende TUF-Metadaten ohne neue Releases

`timestamp.json` läuft bewusst nach **14 Tagen** ab (Anti-Freeze-Schutz). Auch wenn monatelang kein neues AstraBB-Release erscheint, erneuert `.github/workflows/tuf-timestamp-refresh.yml` **jeden Montag um 04:00 UTC** automatisch `timestamp.json` am aktuellen Release — ausschließlich mit `ASTRABB_TUF_TIMESTAMP_KEY` (ohne Zugriff auf `targets`- oder `root`-Schlüssel).

---

## 5. Verzeichnis-Allowlist, manuelles Update & Notfall-Recovery

- **Allowlist & geschützte Pfade:** Definiert in [`app/Updater/ReleaseManifest.php`](../app/Updater/ReleaseManifest.php). `.env`, `storage/**`, `public/uploads/**` und `database/database.sqlite*` werden niemals überschrieben oder gelöscht.
- **Manuelles Shared-Hosting-Update (ohne Schreibrechte auf Programmdateien):** Wartungsmodus aktivieren → DB + `.env` + `storage/` + `public/uploads/` sichern → `astrabb-X.Y.Z-update.zip` gegen `SHA256SUMS.txt` prüfen → nur Programmdateien per SFTP hochladen → `php artisan migrate --force` → Caches leeren → Wartungsmodus beenden.
- **Notfall-Wiederherstellung:** Im ACP (`Zurückrollen`), per CLI (`php artisan astrabb:update:recover --action=rollback`) oder bei defektem Laravel-Code über `/update-recovery.php?token=...` (nur während aktiver Update-Läufe erreichbar, sonst HTTP 404).
- **Kompromittierter Online-Schlüssel (`targets` oder `timestamp`):** Offline mit `offline-root-key.json` eine neue `root.json` (Version +1) mit neuen Online-Schlüsseln signieren, veröffentlichen und Secrets austauschen.
