# config/report.php

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach einer Codeänderung einfach neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/report.php`

Ausgehende Meldung. Einmal nach Abschluss der Installation und einmal nach jedem Upgrade werden Hostname der Site, Nomen-Version und Ereignistyp (`install` / `upgrade`) gemeldet; Localhost-, private und reservierte Adressen werden nicht gesendet. `enabled` ist eingeschaltet, wenn es weggelassen wird, und ausgeschaltet, wenn es `false` ist; ein leeres `endpoint` deaktiviert es ebenfalls.

Insgesamt 1 Eintrag.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | Die Adresse, die die Meldungen empfängt. Leer oder ungültige Adresse = nicht gesendet; der Standard ist `/official-api/install` der offiziellen Site. |
