# config/recovery.php

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/recovery.php`

Insgesamt 3 Einträge.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standard | Beschreibung |
|---|---|---|---|
| `require_reset` | — | true | Verlangt nach der Wiederherstellung eine Passwortänderung oder eine neu hinzugefügte und verifizierte E-Mail-Adresse. false deaktiviert dies. |
| `extra_methods` | — | off | Anforderung für zusätzliche Anmeldeverfahren; siehe oben. |
| `min_methods` | — | 3 | Mindestanzahl von Anmeldeverfahren unter require (Passwort / E-Mail / Wiederherstellungscodes / Authenticator). |
