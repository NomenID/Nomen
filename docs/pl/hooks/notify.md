# Haki: E-maile i powiadomienia

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne zmiany zostaną nadpisane.
>
> Źródło: `docs-internal/docmeta/hooks.json` oraz miejsca wywołań `Hooks::filter` / `Hooks::emit` w kodzie

## Haki z tej grupy

| Hak | Typ | Argumenty | Kiedy |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | przed faktycznym wysłaniem przez SMTP; zwrócona tablica zastępuje wiadomość |
| `email.sent` | run | to, subject, ok, error | po zakończeniu wysyłki SMTP (wyzwalane zarówno przy sukcesie, jak i błędzie); niekonfigurowane SMTP / brakujący vendor również liczy się jako `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | po zapisaniu powiadomienia w witrynie, przed wysłaniem e-maila |

## Miejsca wywołań

### email.sending

- Typ: filter
- Argumenty: payload (to / subject / body), embedded
- Kiedy: przed faktycznym wysłaniem przez SMTP; zwrócona tablica zastępuje wiadomość
- Miejsca wywołań:
  - `src/Email.php` (filter)

### email.sent

- Typ: run
- Argumenty: to, subject, ok, error
- Kiedy: po zakończeniu wysyłki SMTP (wyzwalane zarówno przy sukcesie, jak i błędzie); niekonfigurowane SMTP / brakujący vendor również liczy się jako `ok=false`
- Miejsca wywołań:
  - `src/Email.php` (run)

### notification.created

- Typ: run
- Argumenty: userId, category, title, body, notificationId
- Kiedy: po zapisaniu powiadomienia w witrynie, przed wysłaniem e-maila
- Miejsca wywołań:
  - `src/NotificationHelper.php` (run)

