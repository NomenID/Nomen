# config/email.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/email.php`

Konfiguracja wysyłki SMTP. Jeśli cały blok pozostanie pusty, żadna wiadomość nie zostanie wysłana: aktywacja rejestracji, odzyskiwanie hasła i wiadomości powiadomień są po cichu pomijane, a same funkcje nie są naruszane.

Łącznie 7 elementów.

## Elementy konfiguracji

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
