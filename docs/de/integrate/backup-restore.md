<h1>Sicherung und Wiederherstellung</h1>

Die Sicherung umfasst zwei Teile: **die Datenbank** und **die Dateien**. Fehlt einer davon, ist eine Wiederherstellung zwar möglich, aber es geht etwas verloren — ohne Datenbank sind alle Konten weg, ohne Dateien sind Avatare, Nachweisdokumente und die Site-Konfiguration weg.

## Was in der Datenbank steckt

Tabellen, die gesichert werden müssen: `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

Neu aufbaubar: `cache_items` (Cache), `plugin_migrations` (Migrationsprotokoll; wenn verloren, werden die Migrationen erneut ausgeführt).

## Was in den Dateien steckt

| Pfad | Was passiert, wenn er fehlt |
| --- | --- |
| `config/installed.php` | Installationsinformationen, DB-Zugangsdaten und pepper sind alle weg, die Site ist sofort unbrauchbar |
| `.env` | Die Umgebungsübersteuerungen sind weg, es fällt auf die Standardwerte zurück (sieht aus wie „Konfiguration zurückgesetzt“) |
| `data/` | OIDC-Privatschlüssel, Sicherungen, Cache-Dateien; **den OIDC-Privatschlüssel zu verlieren bedeutet einen Schlüsseltausch**, alle bereits ausgestellten id\_token lassen sich nicht mehr verifizieren |
| `public/assets/avatars/` | Benutzer-Avatare |
| `public/assets/recovery/` | Nachweisdokumente der Wiederherstellungstickets |
| `public/assets/develops/` | Site-Icon und Anbieter-Icons |
| `config/plugins/*.json` | Plugin-Konfiguration (Mount-Point-Pfade usw.) |
| `config/skins.php` | Skin-Auswahl |

`vendor/` und `public/assets/dist/` müssen nicht gesichert werden — sie sind im Release-Paket enthalten.

## Die CLI verwenden

```bash
php bin/nomen backup                  # Standardmäßig nach data/backups/
php bin/nomen backup /tmp/nomen-bak    # Zielverzeichnis angeben
```

Es wird nur die Datenbank exportiert; bei MySQL entsteht eine `.sql`-Datei, bei SQLite eine `.sqlite`-Datei. Die Dateien weisen darauf hin: „Sie enthalten alle Konten der Site und Passwort-Hashes, legen Sie sie nicht in ein Web-Verzeichnis.“

Wiederherstellung:

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <Datei> --yes      # ohne Rückfrage
```

Die Wiederherstellung **überschreibt vorhandene Daten**, also stoppen Sie zuerst die Site oder zumindest das Schreiben.

## Manuelle Sicherung (sicherer)

Die CLI verarbeitet nur die Datenbank; auf dem Host wird eher dieses Vorgehen verwendet:

```bash
# 1. Datenbank
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<Benutzer> -p<pw> <Datenbankname> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. Dateien (ohne die, die nicht gesichert werden müssen)
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction` lässt InnoDB einen konsistenten Snapshot ohne Tabellensperren exportieren, **nicht entfernen**.
- Sicherungsdateien **niemals in den web root legen**, eine `.sql`-Datei kann direkt heruntergeladen werden.
- Gleich nach dem Export die Größe prüfen: eine `.sql`-Datei von wenigen KB ist praktisch leer (falsche Zugangsdaten, falscher Datenbankname).

## SQLite-Sites

`database/nomen.sqlite` ist **eine einzelne Datei**; einfach kopieren, aber sicherstellen, dass nichts geschrieben wird:

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

`.backup` statt `cp` verwenden — eine gerade beschriebene Datenbank per `cp` zu kopieren kann inkonsistent sein.

## Wiederherstellungsübung

Eine Sicherung ohne Übung ist keine Sicherung. **Einmal pro Quartal in einer Testumgebung durchspielen**:

1. Eine neue leere Datenbank anlegen und die `.sql`-Datei importieren.
1. Den `db`-Abschnitt in `config/installed.php` dorthin verweisen (oder eine Kopie der ganzen Site anlegen).
1. Die Startseite öffnen und prüfen, dass sie auf geht.
1. Mit einem bekannten Konto einmal einloggen — **dieser Schritt zeigt, ob der pepper passt**. Wenn der pepper nicht stimmt, schlagen alle Passwortprüfungen fehl.
1. `/special/version` öffnen und prüfen, ob die Versionsnummer mit dem Tag der Sicherung übereinstimmt.

Schritt 4 wird am häufigsten übersehen: Datenbank gesichert, aber Dateien nicht, oder der pepper in `installed.php` ist nicht derselbe wie bei den Passwort-Hashes in der Datenbank, die Site geht auf, aber niemand kann sich einloggen.

## Reihenfolge der Wiederherstellung

```
1. Site stoppen (oder Wartungsmodus)
2. Dateien wiederherstellen (config/installed.php zunächst nicht anfassen, außer es wird ebenfalls aus dem Backup wiederhergestellt)
3. Datenbank wiederherstellen
4. Cache leeren (data/cache/ oder im Admin-Bereich)
5. php bin/nomen upgrade        # Das Backup kann älter als der Code sein, also Migrationen ausführen
6. Site starten, Startseite / Anmeldung / Versionsseite prüfen
```

Schritt 5 darf nicht ausgelassen werden: Die Sicherung ist von letzter Woche, der Code ist von heute, dazwischen können neue Migrationen liegen. `upgrade` holt das nach.

## Offsite-Kopien und Aufbewahrung

- Mindestens drei Kopien: lokal, auf einer anderen Maschine und im Objektstorage.
- Die Aufbewahrungsrichtlinie richtet sich danach, „wie lange es dauern würde, den schlimmsten Fall zu bemerken“; üblich sind 7 Tage tägliche Sicherung + 4 Wochen wöchentliche + 12 Monate monatliche.
- **Sicherungen müssen verschlüsselt werden**. Sie enthalten alle Konten der Site und Passwort-Hashes; Hashes sind zwar Hashes, aber zusammen mit dem pepper ist ein Leck eine Katastrophe.
- Der Sicherungsdateiname trägt ein Datum, überschreiben Sie nicht dieselbe Datei.

## Checkliste

- [ ] Datenbank und Dateien sind gesichert
- [ ] `config/installed.php` und `.env` sind in der Sicherung
- [ ] `data/` (einschließlich OIDC-Privatschlüssel) ist in der Sicherung
- [ ] Das Upload-Verzeichnis ist in der Sicherung
- [ ] Die Sicherung liegt nicht im web root
- [ ] Die Wiederherstellung wurde geübt, Login funktioniert
- [ ] Es gibt eine Offsite-Kopie der Sicherung
