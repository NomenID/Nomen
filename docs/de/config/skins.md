# config/skins.php

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach einer Codeänderung einfach neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/skins.php`

Skins: welche Skin die Site standardmäßig verwendet und welche die Benutzer auswählen dürfen. Die eigene Wahl eines Benutzers wird in `users.skin` gespeichert; Geräte ohne Anmeldung verwenden `default`.

Insgesamt 2 Einträge.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `default` | `DEFAULT_SKIN` | nomen-2026 | Standard-Skin der Site (die Umgebungsvariable DEFAULT_SKIN hat Vorrang). |
| `enabled` | — | nomen-2027 | Aktivierte Skins. Einen Eintrag entfernen, um diese Skin zu deaktivieren; den Schlüssel weglassen, um alle zuzulassen. |
