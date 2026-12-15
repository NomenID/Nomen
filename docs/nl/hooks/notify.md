# Hooks: E-mail en meldingen

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer hem opnieuw nadat je de code hebt gewijzigd — handmatige bewerkingen worden overschreven.
>
> Bron: `docs-internal/docmeta/hooks.json` en de `Hooks::filter` / `Hooks::emit`-aanroepplaatsen in de code

## Hooks in deze groep

| Hook | Type | Argumenten | Wanneer |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` na `email.sending` en vóór de controle van de onderdrukkingsmarkering en de aflevering; `to` is het huidige ontvangstadres, een niet-lege string retourneren kan de bestemming wijzigen (bijv. in een testomgeving alles naar één mailbox) |
| `email.sending` | filter | payload (to / subject / body), embedded | vóór de daadwerkelijke SMTP-bezorging; de geretourneerde array vervangt deze |
| `email.sent` | run | to, subject, ok, error | nadat de SMTP-bezorging is voltooid (wordt bij succes én fout geactiveerd); niet geconfigureerde SMTP / ontbrekende vendor telt ook als `ok=false` |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` vóór het vertalen van teksten en het samenstellen van HTML; `opts` is title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` is de ontvangsttaal. Een array retourneren vervangt de sjabloongegevens |
| `notification.created` | run | userId, category, title, body, notificationId | nadat de melding binnen de site is opgeslagen, voordat de e-mail wordt verzonden |
| `notification.recipient` | filter | to, userId, context | Nadat de systeemnotificatie een e-mail gaat versturen en het ontvangstadres is bepaald (inclusief minderjarige accounts die naar het e-mailadres van de voogd gaan); `context` bevat category / title / email. Een niet-lege string retourneren vervangt het ontvangstadres |

## Aanroepplaatsen

### email.recipients

- Type: filter
- Argumenten: to, subject
- Wanneer: `Email::sendDetailed()` na `email.sending` en vóór de controle van de onderdrukkingsmarkering en de aflevering; `to` is het huidige ontvangstadres, een niet-lege string retourneren kan de bestemming wijzigen (bijv. in een testomgeving alles naar één mailbox)
- Aanroepplaatsen:
  - `src/Email.php` (filter)

### email.sending

- Type: filter
- Argumenten: payload (to / subject / body), embedded
- Wanneer: vóór de daadwerkelijke SMTP-bezorging; de geretourneerde array vervangt deze
- Aanroepplaatsen:
  - `src/Email.php` (filter)

### email.sent

- Type: run
- Argumenten: to, subject, ok, error
- Wanneer: nadat de SMTP-bezorging is voltooid (wordt bij succes én fout geactiveerd); niet geconfigureerde SMTP / ontbrekende vendor telt ook als `ok=false`
- Aanroepplaatsen:
  - `src/Email.php` (run)

### email.template.data

- Type: filter
- Argumenten: opts, locale
- Wanneer: `EmailTemplate::render()` vóór het vertalen van teksten en het samenstellen van HTML; `opts` is title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` is de ontvangsttaal. Een array retourneren vervangt de sjabloongegevens
- Aanroepplaatsen:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Type: run
- Argumenten: userId, category, title, body, notificationId
- Wanneer: nadat de melding binnen de site is opgeslagen, voordat de e-mail wordt verzonden
- Aanroepplaatsen:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Type: filter
- Argumenten: to, userId, context
- Wanneer: Nadat de systeemnotificatie een e-mail gaat versturen en het ontvangstadres is bepaald (inclusief minderjarige accounts die naar het e-mailadres van de voogd gaan); `context` bevat category / title / email. Een niet-lege string retourneren vervangt het ontvangstadres
- Aanroepplaatsen:
  - `src/NotificationHelper.php` (filter)
