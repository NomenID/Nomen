# config/time.php

> Diese Seite wird von `code-scripts/docgen.php` generiert; generiere sie nach Codeänderungen neu — manuelle Bearbeitungen werden überschrieben.
>
> Quelle: `config/time.php`

Zeit und Zeitzone: die Site-Zone (IANA-Name oder fester Offset), ob Benutzer ihre eigene Zeitzone wählen dürfen, die Quellzeitzone für die Umstellung alter Daten auf UTC sowie ein `resolver`-Callback für Sonderregeln. In der Datenbank wird immer UTC gespeichert.

Insgesamt 4 Einträge.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standard | Beschreibung |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | Bei einem Upgrade werden alte Daten einmalig mit dieser Zeitzone nach UTC umgestellt. Bei bestehenden Sites vor dem Upgrade auf die Zeitzone setzen, die die alten Daten tatsächlich verwendeten; frische Installationen brauchen keine Beachtung. Leer = zuerst `timezone` verwenden; ist das weiterhin die Standard-UTC, wird die Standardzeitzone vor PHP-Start als Fallback verwendet. Wenn die MySQL-Serverzeitzone und PHP abweichen, muss dies explizit angegeben werden. Vor der Umstellung wird die Datenbank automatisch gesichert und in `app_meta` eine Markierung gesetzt; sie läuft nur einmal. |
| `resolver` | — | null | Benutzerdefinierte Zeitzonenregeln: nimmt den aktuellen UTC-Zeitpunkt und gibt eine `DateTimeZone` oder einen Zonennamen / Offset-String zurück. Geeignet für Logik nach historischen Daten oder ungewöhnlicher Sommerzeit; bei Rückgabe von null / ungültigem Wert fällt sie auf `timezone` zurück. |

