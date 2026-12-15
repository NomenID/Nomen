# Haki: E-maile i powiadomienia

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne zmiany zostaną nadpisane.
>
> Źródło: `docs-internal/docmeta/hooks.json` oraz miejsca wywołań `Hooks::filter` / `Hooks::emit` w kodzie

## Haki z tej grupy

| Hak | Typ | Argumenty | Kiedy |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` po `email.sending` i przed sprawdzeniem znacznika wstrzymania oraz dostarczeniem; `to` to bieżący adres odbiorcy, zwrócenie niepustego łańcucha pozwala zmienić adresata (np. w środowisku testowym wszystko na jedną skrzynkę) |
| `email.sending` | filter | payload (to / subject / body), embedded | przed faktycznym wysłaniem przez SMTP; zwrócona tablica zastępuje wiadomość |
| `email.sent` | run | to, subject, ok, error | po zakończeniu wysyłki SMTP (wyzwalane zarówno przy sukcesie, jak i błędzie); niekonfigurowane SMTP / brakujący vendor również liczy się jako `ok=false` |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` przed tłumaczeniem tekstów i składaniem HTML; `opts` to title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` to język odbiorcy. Zwrócenie tablicy zastępuje dane szablonu |
| `notification.created` | run | userId, category, title, body, notificationId | po zapisaniu powiadomienia w witrynie, przed wysłaniem e-maila |
| `notification.recipient` | filter | to, userId, context | Gdy powiadomienie systemowe ma wysłać e-mail, a adres odbiorcy został ustalony (w tym konta nieletnich przekierowane na e-mail opiekuna); `context` zawiera category / title / email. Zwrócenie niepustego łańcucha zastępuje adres odbiorcy |

## Miejsca wywołań

### email.recipients

- Typ: filter
- Argumenty: to, subject
- Kiedy: `Email::sendDetailed()` po `email.sending` i przed sprawdzeniem znacznika wstrzymania oraz dostarczeniem; `to` to bieżący adres odbiorcy, zwrócenie niepustego łańcucha pozwala zmienić adresata (np. w środowisku testowym wszystko na jedną skrzynkę)
- Miejsca wywołań:
  - `src/Email.php` (filter)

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

### email.template.data

- Typ: filter
- Argumenty: opts, locale
- Kiedy: `EmailTemplate::render()` przed tłumaczeniem tekstów i składaniem HTML; `opts` to title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` to język odbiorcy. Zwrócenie tablicy zastępuje dane szablonu
- Miejsca wywołań:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Typ: run
- Argumenty: userId, category, title, body, notificationId
- Kiedy: po zapisaniu powiadomienia w witrynie, przed wysłaniem e-maila
- Miejsca wywołań:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Typ: filter
- Argumenty: to, userId, context
- Kiedy: Gdy powiadomienie systemowe ma wysłać e-mail, a adres odbiorcy został ustalony (w tym konta nieletnich przekierowane na e-mail opiekuna); `context` zawiera category / title / email. Zwrócenie niepustego łańcucha zastępuje adres odbiorcy
- Miejsca wywołań:
  - `src/NotificationHelper.php` (filter)
