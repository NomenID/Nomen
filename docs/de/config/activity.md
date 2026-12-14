# config/activity.php

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/activity.php`

Letzte-Aktivität-Erfassung und Online-Liste: Drosselung der Schreibvorgänge, der Schalter für die Karte „Online-Benutzer“ im Adminbereich und das Fenster zur Online-Bestimmung (Sekunden). Die Tabelle `user_activity` speichert nur die letzte Aktivitätszeit und die IP und ändert den Zeitstempel im Benutzerprofil nicht.

Insgesamt 3 Einträge.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | Sekunden zwischen den Schreibvorgängen der letzten Aktivität für angemeldete Benutzer. 0 = jede Anfrage; Standard 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | Die Karte „Online-Benutzer“ im Admin-Dashboard anzeigen. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | Sekunden, in denen ein Heartbeat als online zählt; Standard 900 = 15 Minuten. |
