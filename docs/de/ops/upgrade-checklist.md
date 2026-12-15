<h1>Upgrade- und Release-Checkliste</h1>

Code fertig, Paket gebaut — der Schritt, an dem wirklich etwas schiefgehen kann, ist die „Bereitstellung". Diese Checkliste in Reihenfolge durchzuarbeiten verhindert die meisten Zwischenfälle.

## 1. Vor der Veröffentlichung

- [ ] `git status` ist sauber, keine unbekannten temporären Dateien (`.tmp_*`, Debug-Skripte)
- [ ] Die Versionsnummer wurde nur an einer Stelle geändert: `version` in `config/app.php`
- [ ] `php code-scripts/docgen.php --check` ist erfolgreich
- [ ] `php docs-internal/i18n/extract.php --check` ist erfolgreich
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` meldet keine Syntaxfehler
- [ ] Wenn das Frontend geändert wurde, wurde es gebaut (`npm run build`), die Ergebnisse liegen in `public/assets/dist/`
- [ ] Paketiert: `php code-scripts/build-dist.php --priority=normal --min-supported=<niedrigste unterstützte Version>` (wenn das Frontend unverändert ist, kann `--skip-frontend` ergänzt werden)
- [ ] `dist/release.json` wurde als `data/releases.json` auf die offizielle Site gelegt (die Release-Quelle der automatischen Aktualisierung liest sie)
- [ ] Das Paket enthält `vendor/` und `public/assets/dist/` (fehlen sie, ist das Paket deutlich kleiner — sofort erkennbar)
- [ ] Das Paket enthält `.nomen-package.json` (die automatische Aktualisierung prüft damit die Dateiliste)
- [ ] Die Paketgröße ähnelt der vorherigen Version (eine zu große Abweichung bedeutet, dass etwas fehlt)

## 2. Hochladen

### Bevorzugt: Das Programm installieren lassen (empfohlen)

```bash
# Paket an beliebige Stelle auf den Server übertragen, dann:
php bin/nomen deploy /tmp/nomen-<Version>.zip --dry-run   # Vorschau: was überschrieben, übersprungen, gelöscht wird
php bin/nomen deploy /tmp/nomen-<Version>.zip             # Nach Bestätigung ausführen
```

Es läuft über dieselbe `UpdatePackage`-Pipeline wie die automatische Aktualisierung: dieselben Regeln dafür, welche Dateien nicht angefasst werden dürfen, denselben Probelauf, dasselbe Backup und denselben Rollback. Die Liste der übersprungenen Dateien, die `--dry-run` ausgibt, ist genau das, was zur Site selbst gehört (`config/`, `vendor/`, Upload-Verzeichnisse …) — kein einziges Byte wird angefasst. Bei diesem Weg **müssen Sie sich keine Exklusionsliste merken**.

Mit `--sha256=<Wert>` kann zusätzlich die Herkunft des Pakets geprüft werden; ohne Angabe wird der lokal berechnete Wert verwendet, dann ist nur die Integrität des Pakets gewährleistet.

### Alternative: rsync (nur bei feiner Kontrolle)

Die einzige Falle beim manuellen rsync: `--delete` behandelt „im Paket vorhanden, aber auf der Site in anderer Version" und „auf der Site vorhanden, aber nicht im Paket" gleich. Die Exklusionsliste **nicht von Hand abtippen** — mit einem Befehl erzeugen:

```bash
php bin/nomen deploy:exclude
```

Die Ausgabe enthält eine Zeile mit direkt verwendbaren rsync-Argumenten. Die Regeln stammen aus `src/PackageRules.php` und werden mit der automatischen Aktualisierung geteilt, sie können also nicht auseinanderdriften. Im Kern gilt eine Regel: `config/` vollständig ausschließen und nur `config/app.php` durchlassen (darüber werden Versionsnummer und neue Konfigurationsschlüssel ausgeliefert).

Egal welcher Weg gewählt wird, vor dem Hochladen gilt:

- [ ] Live-Site sichern: Datenbank + Dateien, **Backup nach `/tmp`, nicht in den Web-Root**
- [ ] Wenn auf der Site die automatische Aktualisierung aktiv ist, zuerst prüfen, dass in `data/updates/` kein Update läuft (`update.lock` / `maintenance.json`), oder den Hauptschalter vorübergehend ausschalten, damit manuelle Bereitstellung und automatische Aktualisierung nicht kollidieren
- [ ] Die md5 der Live-Dateien vergleichen, um sicherzugehen, dass niemand anderes gerade Änderungen vornimmt (parallele Änderungen sind häufig)

## 3. Upload-Reihenfolge

1. **Erst Ressourcen, dann Vorlagen**. Erst alle CSS/JS hochladen, ganz zuletzt die Vorlagen, die die neue `?v=` referenzieren. Umgekehrt ergibt sich „Vorlage referenziert die neue Version, Ressourcen sind noch alt" — Besucher bekommen die alten Bytes.
1. Die aus dem Paket entpackten Dateien haben 666; nach dem Hochladen einheitlich ändern:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. Nach dem Hochladen jede Datei per md5 prüfen — nicht nur auf den Exit-Code von rsync achten.

## 4. Nach der Bereitstellung

```bash
# Migration
php bin/nomen upgrade
php bin/nomen plugins migrate

# Version
curl -s https://example.com/api/version

# Seiten
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# Fehlerprotokoll
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` zeigt die neue Versionsnummer
- [ ] Startseite / Login / Dokumentation / Versionsseite liefern alle 200
- [ ] Plugin-Ressourcen liefern 200 (`/plugin-assets/<slug>/...`)
- [ ] Im Fehlerlog gibt es kein neues `[nomen]` / `[Plugins]`
- [ ] Einmal anmelden (wirklich hineinkommen), nicht nur sehen, dass die Seite sich öffnet
- [ ] Der Adminbereich ist erreichbar, die Übersichtsseite zeigt normale Daten

## 5. CDN

- [ ] Das `?v=` der statischen Ressourcen wurde geändert, `cf-cache-status` ist kein altes `HIT`
- [ ] HTML-Seiten sind `DYNAMIC` (nicht gecacht)
- [ ] Nach dem Überschreiben einer gleichnamigen Datei (z. B. `nomen-x.y.z.zip`) stimmt die öffentliche sha256 mit dem Ursprung überein; wenn nicht, den Nutzer die URL im CF-Panel leeren lassen

## 6. Rollback

Vor dem Handeln gut überlegen:

```bash
# Dateien zurückrollen
tar xzf /tmp/nomen-files-<Datum>.tar.gz -C /www/wwwroot

# Datenbank zurückrollen
mysql <Datenbank> < /tmp/nomen-db-<Datum>.sql.gz     # oder gunzip -c | mysql
```

- **Migrationen sind nicht immer zurückrollbar** (eine hinzugefügte Spalte ist zu verkraften, eine gelöschte nicht). Destruktive Migrationen gehören daher in eine eigene Version — zuerst eine Runde „nur hinzufügen, nichts löschen".
- Nach dem Rollback `php bin/nomen upgrade` ausführen, um den Versionsstand wieder anzugleichen, sonst meldet `/api/version` eine falsche Nummer.

## 7. Versionshinweise

Das Änderungslog für die Nutzer ist nach „Neu / Verbessert / Behoben" gruppiert, jeder Eintrag ein Satz in einfacher Sprache über **eine spürbare Änderung** — keine Commit-Titel, keine internen Modulnamen.

Am Ende die Artefakt-Fakten: Dateiname, Größe, SHA-256, Download-Adresse.

## Häufige Vorfälle und Vermeidung

| Vorfälle | Vermeidung |
| --- | --- |
| Site-private Dateien gelöscht (`config/home-*.php`, manuell installierte Abhängigkeiten in `vendor/`) | Erst mit `php bin/nomen deploy --dry-run` ansehen; `rsync --delete` nicht mit handgeschriebener Liste kombinieren |
| Upload-Verzeichnisse durch `--delete` gelöscht | Wenn rsync unbedingt nötig ist: Argumente mit `php bin/nomen deploy:exclude` erzeugen, im `--dry-run` zuerst auf „would delete" achten |
| `config/installed.php` / `config/plugins.php` überschrieben | Diese beiden stehen in `PackageRules::PROTECTED_FILES`, das Paket fasst sie beim Installieren nie an |
| Nach der Bereitstellung sind alle Styles weg | Erst Ressourcen, dann Vorlagen; prüfen, dass `/plugin-assets/` durchgelassen wird |
| Migration bricht mittendrin ab | Vorher sichern; Migrationen wiedereintrittsfähig schreiben |
| Nur im eigenen Browser sieht es neu aus | CDN und `?v=` prüfen |
| Migration vergessen | `bin/nomen deploy` führt sie automatisch aus; bei manuellem Upload immer mit einplanen, danach die Version per curl prüfen |
