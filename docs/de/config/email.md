# config/email.php

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach einer Codeänderung einfach neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/email.php`

SMTP-Ausgangskonfiguration. Wenn der gesamte Block leer bleibt, wird keine E-Mail gesendet: Registrierungsaktivierung, Passwort-Wiederherstellung und Benachrichtigungs-E-Mails werden still übersprungen, die Funktionen selbst sind davon nicht betroffen.

Insgesamt 7 Einträge.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
