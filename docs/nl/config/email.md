# config/email.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer opnieuw na een codewijziging — handmatige wijzigingen worden overschreven.
>
> Bron: `config/email.php`

SMTP-uitgangsconfiguratie. Als het hele blok leeg blijft, wordt er geen e-mail verzonden: registratie-activering, wachtwoordherstel en meldings-e-mails worden stil overgeslagen en de functies zelf worden niet beïnvloed.

In totaal 7 items.

## Configuratie-items

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
