<h1>Aktivieren, Deaktivieren, Deinstallieren, Aktualisieren</h1>

Ein Plugin-Verzeichnis in `plugins/` zu legen, bedeutet nur „installiert“. Wann die Installationslogik läuft und wann die Konfiguration aufgeräumt wird, entscheiden die folgenden vier Befehle:

```bash
php bin/nomen plugins enable <slug>          # Auch bei der Erstinstallation dieser Befehl
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` ändert das `enabled`-Array in `config/plugins.php`; vor der Änderung wird eine Kopie `config/plugins.php.bak` angelegt. Kommentare und andere Konfigurationen in der Datei bleiben unverändert. Auch ein manuelles Bearbeiten der Datei kann ein Plugin aktivieren, überspringt dann aber Migrationen und Lifecycle-Rückrufe.

## Was enable macht

1. Prüft `requires`: Die Nomen-Version, PHP-Erweiterungen und die in `requires.plugins` aufgeführten Abhängigkeiten müssen bereits aktiviert sein.
1. Führt `plugins/<slug>/database/migrations/*.sql` aus.
1. Bei der ersten Aktivierung wird `lifecycle.install` des Manifests aufgerufen, danach `lifecycle.enable`.
1. Schreibt den Slug in `config/plugins.php`.
1. Hält die installierte Version und den Zeitpunkt in `config/plugins/state.json` fest.

Schlägt irgendein Schritt fehl, wird abgebrochen und `enabled` nicht geschrieben. Bei einem Migrationsfehler wird der SQL-Fehler unverändert ausgegeben; SQL zuerst korrigieren, dann erneut versuchen.

## Was disable macht

Ruft `lifecycle.disable` auf und entfernt dann den Slug aus `enabled`. **Daten und Einstellungen bleiben erhalten**; ein erneutes `enable` führt `install` nicht erneut aus (die Versionsnummer steht weiterhin in `state.json`).

## Was uninstall macht

Vorher muss `disable` ausgeführt worden sein, sonst wird abgelehnt. Ruft `lifecycle.uninstall($purge)` auf. Der Befehl **entfernt das Plugin-Verzeichnis nicht**; das Code-Verzeichnis löschst du selbst (oder es wird im Rahmen von Deployment/Packaging bereinigt):

- Standardmäßig wird nur der Plugin-Code entfernt; `config/plugins/<slug>.json` und `<slug>.settings.json` bleiben erhalten.
- Nur mit `--purge` werden diese beiden Site-Konfigurationsdateien gelöscht und die Einträge aus `state.json` entfernt.
- **Datentabellen werden niemals automatisch gelöscht.** Ein versehentlicher Aufruf soll nicht jahrelange Daten mitnehmen; zum Leeren der Tabellen schreibst du selbst SQL.

## Was upgrade macht

Vergleicht einzeln die in `state.json` notierte Version mit der `version` in `plugin.json`:

1. Verarbeitet wird nur, wenn die Version höher ist; Downgrades und gleiche Versionen werden übersprungen.
1. Führt neu hinzugekommene Migrationen aus.
1. Ruft `lifecycle.upgrade($from, $to)` auf.
1. Aktualisiert `state.json` und löst `plugin.upgraded` aus.

Ohne Slug werden alle aktivierten Plugins aktualisiert. Die automatische Kern-Aktualisierung führt Plugin-Migrationen nebenbei aus, ruft aber den `lifecycle.upgrade`-Rückruf nicht auf; wenn ein Plugin zwischen eigenen Versionen Daten umziehen muss, führe nach dem Update einmal `php bin/nomen plugins upgrade` aus.

## Statusdatei

`config/plugins/state.json`:

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

Es gehört zur Site, nicht zum Plugin-Verzeichnis; es geht auch bei einem Überschreiben oder Neuinstallieren des Plugins nicht verloren. Die Datei zu löschen bedeutet „vergessen, was installiert war“; beim nächsten `enable` wird `install` erneut ausgeführt.

## Lifecycle-Hooks

Auch Aktivieren/Deaktivieren und ähnliche Aktionen sind nach außen Ereignisse, auf die andere Plugins reagieren können:

| Hook | Zeitpunkt | Parameter |
| --- | --- | --- |
| `plugin.installed` | Bei der ersten Aktivierung, nach dem `install`-Rückruf | `slug, manifest` |
| `plugin.enabled` | Nach abgeschlossener Aktivierung, `enabled` wurde zurückgeschrieben | `slug, manifest, firstTime` |
| `plugin.disabled` | Nach abgeschlossener Deaktivierung | `slug, manifest` |
| `plugin.uninstalled` | Nach der Deinstallation | `slug, purge` |
| `plugin.upgraded` | Nach abgeschlossenem Versions-Upgrade | `slug, from, to, manifest` |

Beim Schreiben von Rückrufen beachten: Diese Hooks werden nur auf der Kommandozeile (oder in künftig angeschlossenen Hintergrundoperationen) ausgelöst; nicht annehmen, dass ein eingeloggter Benutzer existiert.

## Rollback

- Aktivierung kaputt: `php bin/nomen plugins disable <slug>` ausführen oder `plugins.php.bak` zurückkopieren.
- Migration kaputt: Die Migrationsdatei ist bereits in der Tabelle `plugin_migrations` vermerkt; geändertes SQL wird nicht erneut ausgeführt. Zuerst die Tabellenstruktur manuell zurückrollen, dann den betreffenden Eintrag aus `plugin_migrations` löschen und `enable` erneut ausführen.
- Upgrade kaputt: Zurück zum alten Plugin-Verzeichnis, `installed_version` in `state.json` wieder auf die alte Version setzen und einmal `plugins upgrade` ausführen (wenn die alte Version keine passende Migration hat, wird einfach übersprungen).
