# AstraBB auf All-Inkl (oder anderem PHP-Webspace) installieren

Das Paket enthält bereits alle PHP-Bibliotheken (`vendor/`) und fertige Frontend-Assets. Auf dem Webspace werden **weder Composer noch Node.js noch SSH** benötigt.

---

## Schnellweg: 3 Schritte (empfohlen)

Du lädst nur **2 Dateien** hoch – das Entpacken übernimmt der Server selbst (um ein Vielfaches schneller als der Web-Dateimanager oder FTP-Upload tausender Einzeldateien).

1. **Hochladen:** Lade `astrabb-setup.php` **und** `astrabb-X.Y.Z-install.zip` (beide direkt von [GitHub Releases](https://github.com/AstraBB/AstraBB/releases)) per FTP in das Verzeichnis deiner Domain (z. B. `/forum`).
2. **Entpacken:** Rufe `https://deine-domain.de/astrabb-setup.php` auf und klicke auf **„Entpacken & starten“**. Danach löschen sich Setup-Datei und ZIP automatisch.
3. **Installieren:** Du landest direkt im AstraBB-Installations-Assistenten. Datenbank-Daten eintragen (mit „Verbindung testen“), Forentitel und Admin-Konto festlegen, auf **„Forum jetzt sauber installieren“** klicken – fertig (dauert nur wenige Sekunden).

> **Wichtig:** Im KAS vorher die **PHP-Version auf 8.3 oder 8.4** stellen und eine **MySQL-Datenbank anlegen** (Name, Benutzer, Passwort notieren; Host `localhost`, Port `3306`). Aktiviere außerdem SSL (Let's Encrypt) und „HTTPS erzwingen“.

**Empfohlen nach der Installation:** Domain → Bearbeiten → Unterordner auf **`/<dein-ordner>/public`** stellen. Dadurch sind `.env`, `storage/`, `vendor/` und der Quellcode niemals direkt im Browser erreichbar. Bis dahin schützt die mitgelieferte `.htaccess` im Hauptordner diese Bereiche bereits (Weiterleitung nach `public/`).

---

## Alternative: Manuell entpacken

Falls dein Hoster die PHP-Erweiterung `zip` nicht anbietet: ZIP im Dateimanager entpacken (oder lokal entpacken und per FTP hochladen – inkl. versteckter Dateien wie `.env` und `.htaccess`) und anschließend `https://deine-domain.de/install` aufrufen.

---

## Release-Paket selbst erstellen

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\build-release.ps1
```

Ergebnis in `dist/`: `astrabb-1.0.0-release.zip` (ohne Demo-Daten, ohne lokale Datenbank, ohne Dev-Pakete, bereinigtes `vendor/`) und `astrabb-setup.php`.

---

## Was der Installer macht

- testet die Datenbankverbindung (auf Wunsch schon vorab per Button),
- erzeugt einen neuen, kryptografisch sicheren `APP_KEY` und schreibt die Produktions-`.env` (`APP_ENV=production`, `APP_DEBUG=false`),
- legt alle Tabellen an und richtet Gruppen, Ränge, Smilies, Styles sowie dein Admin-Konto ein,
- sperrt `/install` anschließend dauerhaft über `storage/app/installed.lock` (alle späteren Aufrufe liefern `404`).

E-Mail/SMTP kannst du direkt eintragen oder später in der `.env` nachholen.

---

## Hinweise zur Sicherheit im Live-Betrieb

- **Dateianhänge & Avatare:** Werden sicher über Laravel ausgeliefert (kein `storage:link`-Symlink nötig; Zugriffsrechte pro Forum werden geprüft; SVG-Uploads sind blockiert).
- **Brute-Force & Spam:** Login, Registrierung, Passwort-Reset und Shoutbox sind per Rate-Limiting geschützt; die Registrierung enthält zusätzlich einen Honeypot-Schutz.
- **Passwort-Reset:** Links werden ausschließlich per E-Mail versendet und laufen nach 60 Minuten ab.
- **Updates:** Niemals `storage/` oder `.env` überschreiben – dort liegen deine Konfiguration, Uploads und `storage/app/installed.lock`.
