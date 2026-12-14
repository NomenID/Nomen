# config/nomencode.php

> Diese Seite wird von `code-scripts/docgen.php` erzeugt; nach Codeänderungen einfach neu erzeugen – manuelle Änderungen werden überschrieben.
>
> Quelle: `config/nomencode.php`

Einstellungen des NomenCode-Parsers: ob PHP oder ein residenter Daemon / ein lokal installiertes C-Programm verwendet wird, ob Dateivorlagen expandiert werden sollen, der Schalter für die HTML-Whitelist sowie der Standardwert, der verwendet wird, wenn `@redirect` keinen Statuscode angibt.

Insgesamt 9 Einträge.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `engine` | — | php | Parser: `php` verwendet die in der Kernsoftware enthaltene Implementierung (Standard), `c` verwendet den residenten Daemon oder die von `binary` angegebene NomenCode-Datei, `auto` verwendet C, wenn eine der beiden verfügbar ist. |
| `socket` | — | '' | Unix-Socket-Pfad von `nomencode daemon --socket`, z. B. `/run/nomencode/render.sock`. Ist er gesetzt, wird zuerst der residente Prozess verwendet; eine einzelne Darstellung kostet nur eine lokale Hin- und Rückfahrt; bei Verbindungsfehlern wird automatisch auf `binary` und PHP zurückgefallen. |
| `endpoint` | — | '' | `host:port` des Daemons, für Windows oder einen anderen Rechner; `socket` hat Vorrang. |
| `binary` | — | '' | Absoluter Pfad des C-Parsers; wird verwendet, um einen Unterprozess zu starten, wenn kein Daemon vorhanden ist. Leer lassen bedeutet, C nicht zu verwenden. Auf BaoTa-Hosts muss dieses Verzeichnis zu `open_basedir` hinzugefügt werden. |
| `templates` | — | true | Ob `{{Name\|arg}}` über den Hook `nomencode.template` expandiert wird. Die Kernsoftware liest keine Dateien selbst; die Vorlagen werden von Pages bereitgestellt. |
| `template_depth` | — | 16 | Maximale Verschachtelungstiefe der Vorlagen; wird sie überschritten, bleibt der Originaltext erhalten und es wird protokolliert. |
| `html` | — | true | Ob rohes HTML und `::html`-Blöcke erlaubt sind. Ist dies deaktiviert, werden beide Schreibweisen als Code angezeigt und alle Inhalte werden maskiert. |
| `timeout` | — | 1 | Wie viele Sekunden eine einzelne C-Darstellung (Daemon oder Unterprozess) höchstens wartet; danach fällt die betreffende Darstellung auf PHP zurück. |
| `redirect_status` | — | 301 | Statuscode, der verwendet wird, wenn `@redirect` kein `code=` / `status=` / `permanent` / `temporary` angibt; nur 301 oder 302 sind möglich. Pages verwendet standardmäßig 301; für Übereinstimmung mit der C-Befehlszeilenversion 302 angeben. |
