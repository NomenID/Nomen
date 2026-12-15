<h1>Befehlszeile</h1>

`php bin/nomen` ist der einzige Einstiegspunkt. Alle Befehle laufen im Stammverzeichnis der Site und müssen `config/installed.php` lesen können.

```bash
php bin/nomen help
```

## Alle Befehle

| Befehl | Zweck |
| --- | --- |
| `install` | Installation über die Befehlszeile (interaktiv) |
| `upgrade` | Kern-Migrationen ausführen, UNIDs auffüllen, Versionsdatensatz aktualisieren |
| `migrate` | Nur Kern-Migrationen ausführen (ohne Versionsnummer zu erhöhen) |
| `deploy <Paket.zip> [--dry-run]` | Manuelle Bereitstellung: ein lokales Paket installieren, mit denselben Regeln wie die automatische Aktualisierung |
| `deploy:exclude` | Die Ausschluss-Parameter von rsync ausgeben (Regeln aus `src/PackageRules.php`) |
| `update check\\|run\\|status\\|reset` | Automatische Aktualisierung: prüfen, installieren, Status anzeigen, fehlgeschlagene Einträge löschen |
| `doctor` | Gesundheitscheck: Datenbank, Verzeichnisberechtigungen, pepper, Erweiterungen, Skin-/Plugin-Verzeichnisse |
| `plugins list` | Die drei Zustände der Plugins und ihre registrierten Befehle auflisten |
| `plugins migrate [slug]` | Plugin-Migrationen ausführen |
| `plugins <Befehl>` | Von Plugins registrierte Befehle ausführen (z. B. `pages:import`) |
| `schedule run` | Die in dieser Minute fälligen geplanten Aufgaben ausführen (crontab ruft jede Minute auf) |
| `schedule list` | Aufgaben, letzte / nächste Zeiten und die hinzuzufügende crontab-Zeile auflisten |
| `user:passwd <Benutzer>` | Passwort ändern |
| `user:promote <Benutzer>` | Zum Administrator machen |
| `user:demote <Benutzer>` | Administratorstatus entziehen |
| `group:assign <Benutzer> <Gruppe>` | Benutzer zu Berechtigungsgruppen hinzufügen (mehrere Gruppen möglich; Fähigkeiten vereinigen sich) |
| `group:remove <Benutzer> <Gruppe>` | Aus einer Gruppe entfernen |
| `group:list` | Gruppen, Mitgliederzahlen und die aufgefächerten Fähigkeiten auflisten |
| `perms:list` | Alle registrierten Fähigkeiten auflisten (einschließlich von Plugins registrierter) |
| `auth:reset` | Alle fünf Anmeldemethoden wieder aktivieren (das Sicherheitsnetz, wenn alles abgeschaltet wurde) |
| `backup [Verzeichnis]` | Datenbank sichern |
| `restore <Datei> [--yes]` | Datenbank wiederherstellen |

## Häufige Szenarien

### Nach der Installation erst der Gesundheitscheck

```bash
php bin/nomen doctor
```

Es meldet: ob die Datenbank erreichbar ist, Verzeichnisberechtigungen, ob pepper den Standardwert hat, den Algorithmus der Passwort-Hashes (einschließlich automatischer Herabstufungen), optionale Erweiterungen, und ob die Skin- und Plugin-Verzeichnisse lesbar sind. **Vor einem Maschinenwechsel, nach Upgrades und bevor etwas Seltsames passiert, immer einmal ausführen.**

### Administrator hat sich ausgesperrt

```bash
# Passwort vergessen, aber SSH vorhanden
php bin/nomen user:passwd yunyun

# Berechtigungen verloren
php bin/nomen user:promote yunyun

# Alle fünf Anmeldewege deaktiviert
php bin/nomen auth:reset
```

`user:passwd` fragt nach dem neuen Passwort, ohne es anzuzeigen.

### Upgrade

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` ist idempotent: Bereits ausgeführte Migrationen laufen nicht erneut, UNIDs füllen nur Leerstellen auf.

### Manuelle Bereitstellung (ein lokales Paket installieren)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # Vorschau: was überschrieben, übersprungen, gelöscht wird
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # Nach Bestätigung ausführen, Migrationen laufen automatisch
```

Es läuft über dasselbe `UpdatePackage` wie die automatische Aktualisierung: dieselben Regeln „welche Dateien nicht angefasst werden dürfen" (`src/PackageRules.php`), dieselbe Vorschau, dasselbe Datei-Backup. Die „übersprungen"-Liste, die `--dry-run` ausgibt, sind genau die eigenen Dateien der Site (`config/`, `vendor/`, Upload-Verzeichnisse …).

Optionen: `--yes` überspringt die Bestätigung (für Skripte), `--sha256=<Wert>` verifiziert die Quelle, `--no-backup` / `--no-migrate` überspringen den jeweiligen Schritt (nicht empfohlen).

Wenn es unbedingt rsync sein muss, die Ausschluss-Parameter nicht abtippen:

```bash
php bin/nomen deploy:exclude
```

Er gibt eine fertige rsync-Parameterzeile aus; die Regeln stammen aus derselben Quelle wie die Paketinstallations-Logik. Die Kernregel ist eine einzige: `config/` komplett ausschließen, nur `config/app.php` durchlassen.

### Plugin-Befehle

```bash
php bin/nomen plugins list                       # Zuerst anzeigen, welche es gibt
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### Geplante Aufgaben

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

Auf dem Server ruft ein crontab jede Minute `schedule run` auf. Nach der Einrichtung mit `schedule list` die Herzschlag-Zeit prüfen; wenn es nicht läuft, nach der ausgegebenen Zeile prüfen. Details unter [Geplante Aufgaben](ops/schedule.nomen).

### Backup

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

Nur die Datenbank wird behandelt. Dateien (`config/installed.php`, `.env`, `data/`, Upload-Verzeichnis) werden separat gesichert, siehe [Backup und Wiederherstellung](integrate/backup-restore.nomen).

## Exit-Codes

| Code | Bedeutung |
| --- | --- |
| 0 | Erfolg |
| 1 | Fehler (siehe stderr) |

Bevor Befehle in Skripten mit `&&` verkettet werden, zuerst prüfen, dass der vorherige wirklich 0 zurückgibt — `doctor` endet ebenfalls mit 1, wenn er Probleme findet.

## In CI / Containern

```bash
php bin/nomen upgrade --yes     # nicht interaktiv
php bin/nomen doctor || exit 1
```

`install` ist interaktiv; in Containern ist es einfacher, Umgebungsvariablen plus die vom Installer geschriebene `installed.php` zu verwenden.

## Stolperfallen

- **Im falschen Verzeichnis ausführen**: `bin/nomen` findet die Konfiguration über `dirname(__DIR__)`; `php /path/bin/nomen` von woanders funktioniert auch, solange `config/` daneben liegt.
- **Vor `upgrade` kein Backup**: Es ändert Tabellenstrukturen; wenn etwas schiefgeht, rettet nur das Backup.
- **`restore` überschreibt ohne Bestätigung**: Standardmäßig fragt es nach, `--yes` überspringt; `--yes` in Skripten erfordert besondere Vorsicht.
- **CLI und FPM nutzen nicht dasselbe PHP**: Erweiterungen und Versionen können abweichen. `which php` mit der FPM-Version im Panel abgleichen.

## Checkliste

- [ ] Nach der Installation `doctor` ausgeführt
- [ ] Vor dem Upgrade ein Backup erstellt
- [ ] Skripte prüfen Exit-Codes
- [ ] Nach `user:passwd` kann man sich anmelden
