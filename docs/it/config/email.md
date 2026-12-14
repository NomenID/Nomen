# config/email.php

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali vengono sovrascritte.
>
> Fonte: `config/email.php`

Configurazione di invio SMTP. Se l'intero blocco resta vuoto, non viene inviata alcuna email: l'attivazione della registrazione, il recupero della password e le email di notifica vengono saltati silenziosamente, e le funzionalità stesse non vengono influenzate.

7 elementi in totale.

## Elementi di configurazione

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
