<h1>Plugins veröffentlichen</h1>

Versionsnummer, README, Lizenz und Veröffentlichungsprozess eines Plugins sind vom Kern unabhängige Dinge. Ein Kern-Upgrade sollte das Plugin nicht zwingen, mitzuupgraden, und ein Plugin sollte nicht annehmen, dass es immer synchron mit dem Kern veröffentlicht wird.

## Versionsnummer

`major.minor.patch`, geschrieben in `version` der Datei `plugin.json`:

| Stelle | Wann ändern |
| --- | --- |
| `patch` | nur Bugfixes, Textänderungen, Lizenzwechsel |
| `minor` | zusätzliche Fähigkeiten (zusätzliche Hooks, Seiten und Befehle) |
| `major` | inkompatible Änderungen: Konfigurationsschlüssel entfernt, Tabellenstruktur geändert, höhere Kernversion erforderlich |

`requires.Nomen` wird mitgeändert: Wenn du eine Schnittstelle nutzt, die es erst in einem neuen Kern gibt, zieh die Untergrenze hoch. **Eine etwas niedrigere Untergrenze schadet nicht**; zu hoch angesetzt schließt alte Seiten aus, die noch funktionieren.

## Vor der Veröffentlichung

```bash
# 1. Manifest lesbar, Plugin ladbar
php bin/nomen plugins list

# 2. Alle Sprachen vollständig
php docs-internal/i18n/extract.php --check

# 3. Syntax
find plugins/example -name '*.php' -exec php -l {} \;

# 4. Migrationen mit beiden Datenbanken getestet
php bin/nomen plugins migrate example
```

Punkt 4 wird leicht übersehen: So korrekt `.mysql.sql` auch geschrieben ist, die SQLite-Variante kann einen Syntaxunterschied haben; wer nicht lokal testet, wartet auf Meldungen der Nutzer.

## Was das Paket enthalten muss

```
example/
├── plugin.json        Pflicht
├── src/
├── templates/         mitliefern, wenn es Seiten gibt
├── layouts/           vom Plugin mitgelieferte Layouts
├── assets/            CSS / JS / Bilder
├── i18n/              25 Dateien
├── database/migrations/
├── README.md          Pflicht: beschreibt, was das Plugin tut, wo es installiert wird und welche Adressen es öffnet
├── LICENSE            Pflicht: vollständiger Lizenztext
└── .git/              nicht ins Release-Paket aufnehmen
```

Der erste Abschnitt von `LICENSE` enthält die eigene Erklärung des Autors, danach eine Leerzeile und dann den vollständigen Lizenztext; `license` in `plugin.json` trägt die SPDX-Kennung, beide müssen übereinstimmen. Auch die Kopfzeilen der Quelldateien folgen demselben Schema (die Gewohnheit dieses Repos sind sieben Zeilen: Copyright, Lizenz, Verweis auf LICENSE, Source, Project).

## Was das README klarmachen muss

- Was das Plugin tut und wo es installiert wird (`enabled` in `config/plugins.php`)
- Welche Adressen es freigibt: Spezialseiten, Mount-Punkte, Admin-Seiten, Routen
- Ob es Tabellen anlegt und welche Migrationen es ausgeführt hat
- Welche Befehle es registriert
- Welche PHP-Erweiterungen es braucht, Anforderungen an die Kernversion
- Lizenz

**Lass die nächste Wartungsperson nicht raten.** Das ist der einzige Punkt im Plugin-Vertrag, der nicht automatisch geprüft werden kann, aber die langfristige Wartung am stärksten beeinflusst.

## Veröffentlichen

```bash
git tag v1.2.0
git push origin main --tags
```

Schreibe in die GitHub Release, was sich in dieser Version geändert hat (Änderungen, die Nutzer spüren, nicht Commit-Titel), und hänge die ZIP oder das Quellpaket an. Plugins brauchen im Allgemeinen keine separate Download-Seite: `git clone` ist die Installationsmethode.

## Verteilung mit dem Kernpaket

Wenn das Plugin mit dem Kern-Veröffentlichungspaket mitgeliefert wird (derzeit sechs: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`), sind drei Dinge nötig:

1. Den Slug zu `$bundledPlugins` in `code-scripts/build-dist.php` des Kern-Repos hinzufügen;
1. Ob das Plugin nach der Installation standardmäßig aktiviert ist, entscheidet die Standardliste von `enabled` in `config/plugins.php` — **Vorsicht**, Standardaktivierung bedeutet, dass jede neu hinzukommende Site eine zusätzliche Angriffsfläche und Wartungslast bekommt; `search` ist ein Beispiel für mitgeliefert, aber standardmäßig deaktiviert;
1. Eine Zeile zur offiziellen Plugin-Tabelle in `docs/plugins/index.md` hinzufügen.

Die Verpackungsmaschine klont diese Plugins vor dem Verpacken in `plugins/`; fehlt eines, bricht das Skript direkt mit einem Fehler ab.

## Nicht mit dem Paket verteilen

Plugins können weiterhin nur im eigenen Repo veröffentlicht werden; Nutzer klonen sie nach `plugins/<slug>` und aktivieren sie. So wird das Kernpaket wegen des Plugins nicht größer. Das offizielle `quick-central-login` ist so einer.

## Beim Upgrade keine Nutzerdaten verlieren

- Migrationen fügen nur vorwärts hinzu; bereits veröffentlichte Dateien werden nicht geändert.
- Bei Umbenennungen von Konfigurationsschlüsseln muss der alte Schlüssel mitgelesen werden (`Plugins::config()` mergt die Datei in die Standardwerte, der alte Schlüssel bleibt lesbar), gelöscht wird in der nächsten Hauptversion.
- Ein Plugin zu deinstallieren **ist nicht** gleichbedeutend mit dem Löschen von Tabellen. Dass die Daten nach dem Entfernen des Verzeichnisses durch den Nutzer noch in der Datenbank liegen, ist gut; wer wirklich aufräumen will, stellt einen `example:uninstall`-Befehl bereit und lässt den Nutzer entscheiden.
