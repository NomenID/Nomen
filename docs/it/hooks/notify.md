# Hook: Email e notifiche

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali verranno sovrascritte.
>
> Fonte: `docs-internal/docmeta/hooks.json` e i punti di chiamata `Hooks::filter` / `Hooks::emit` nel codice

## Hook di questo gruppo

| Hook | Tipo | Argomenti | Quando |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | prima della consegna SMTP effettiva; l'array restituito la sostituisce |
| `email.sent` | run | to, subject, ok, error | dopo il completamento della consegna SMTP (scatta sia in caso di successo che di errore); SMTP non configurato / vendor mancante conta anch'esso come `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | dopo che la notifica interna al sito è stata salvata, prima dell'invio dell'email |

## Punti di chiamata

### email.sending

- Tipo: filter
- Argomenti: payload (to / subject / body), embedded
- Quando: prima della consegna SMTP effettiva; l'array restituito la sostituisce
- Punti di chiamata:
  - `src/Email.php` (filter)

### email.sent

- Tipo: run
- Argomenti: to, subject, ok, error
- Quando: dopo il completamento della consegna SMTP (scatta sia in caso di successo che di errore); SMTP non configurato / vendor mancante conta anch'esso come `ok=false`
- Punti di chiamata:
  - `src/Email.php` (run)

### notification.created

- Tipo: run
- Argomenti: userId, category, title, body, notificationId
- Quando: dopo che la notifica interna al sito è stata salvata, prima dell'invio dell'email
- Punti di chiamata:
  - `src/NotificationHelper.php` (run)

