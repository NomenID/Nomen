# Hook: Email e notifiche

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali verranno sovrascritte.
>
> Fonte: `docs-internal/docmeta/hooks.json` e i punti di chiamata `Hooks::filter` / `Hooks::emit` nel codice

## Hook di questo gruppo

| Hook | Tipo | Argomenti | Quando |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` dopo `email.sending` e prima del controllo del flag di soppressione e della consegna; `to` è l'indirizzo destinatario corrente, restituire una stringa non vuota consente di cambiare destinazione (ad esempio in ambiente di test tutto verso una sola casella) |
| `email.sending` | filter | payload (to / subject / body), embedded | prima della consegna SMTP effettiva; l'array restituito la sostituisce |
| `email.sent` | run | to, subject, ok, error | dopo il completamento della consegna SMTP (scatta sia in caso di successo che di errore); SMTP non configurato / vendor mancante conta anch'esso come `ok=false` |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` prima di tradurre i testi e comporre l'HTML; `opts` contiene title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` è la lingua del destinatario. Restituire un array sostituisce i dati del template |
| `notification.created` | run | userId, category, title, body, notificationId | dopo che la notifica interna al sito è stata salvata, prima dell'invio dell'email |
| `notification.recipient` | filter | to, userId, context | Dopo che la notifica di sistema sta per inviare un'email e l'indirizzo destinatario è stato risolto (inclusi gli account minorenni reindirizzati all'email del tutore); `context` contiene category / title / email. Restituire una stringa non vuota sostituisce l'indirizzo destinatario |

## Punti di chiamata

### email.recipients

- Tipo: filter
- Argomenti: to, subject
- Quando: `Email::sendDetailed()` dopo `email.sending` e prima del controllo del flag di soppressione e della consegna; `to` è l'indirizzo destinatario corrente, restituire una stringa non vuota consente di cambiare destinazione (ad esempio in ambiente di test tutto verso una sola casella)
- Punti di chiamata:
  - `src/Email.php` (filter)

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

### email.template.data

- Tipo: filter
- Argomenti: opts, locale
- Quando: `EmailTemplate::render()` prima di tradurre i testi e comporre l'HTML; `opts` contiene title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` è la lingua del destinatario. Restituire un array sostituisce i dati del template
- Punti di chiamata:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Tipo: run
- Argomenti: userId, category, title, body, notificationId
- Quando: dopo che la notifica interna al sito è stata salvata, prima dell'invio dell'email
- Punti di chiamata:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Tipo: filter
- Argomenti: to, userId, context
- Quando: Dopo che la notifica di sistema sta per inviare un'email e l'indirizzo destinatario è stato risolto (inclusi gli account minorenni reindirizzati all'email del tutore); `context` contiene category / title / email. Restituire una stringa non vuota sostituisce l'indirizzo destinatario
- Punti di chiamata:
  - `src/NotificationHelper.php` (filter)
