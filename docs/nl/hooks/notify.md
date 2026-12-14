# Hooks: E-mail en meldingen

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer hem opnieuw nadat je de code hebt gewijzigd — handmatige bewerkingen worden overschreven.
>
> Bron: `docs-internal/docmeta/hooks.json` en de `Hooks::filter` / `Hooks::emit`-aanroepplaatsen in de code

## Hooks in deze groep

| Hook | Type | Argumenten | Wanneer |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | vóór de daadwerkelijke SMTP-bezorging; de geretourneerde array vervangt deze |
| `email.sent` | run | to, subject, ok, error | nadat de SMTP-bezorging is voltooid (wordt bij succes én fout geactiveerd); niet geconfigureerde SMTP / ontbrekende vendor telt ook als `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | nadat de melding binnen de site is opgeslagen, voordat de e-mail wordt verzonden |

## Aanroepplaatsen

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

### notification.created

- Type: run
- Argumenten: userId, category, title, body, notificationId
- Wanneer: nadat de melding binnen de site is opgeslagen, voordat de e-mail wordt verzonden
- Aanroepplaatsen:
  - `src/NotificationHelper.php` (run)

