# Hooks: E-Mail und Benachrichtigungen

> Diese Seite wird von `code-scripts/docgen.php` generiert; generiere sie nach Codeänderungen neu — manuelle Bearbeitungen werden überschrieben.
>
> Quelle: `docs-internal/docmeta/hooks.json` und die `Hooks::filter` / `Hooks::emit`-Aufrufstellen im Code

## Hooks in dieser Gruppe

| Hook | Typ | Argumente | Wann |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` nach `email.sending` und vor der Prüfung der Unterdrückungsmarkierung und der Zustellung; `to` ist die aktuelle Empfangsadresse, ein nicht leerer zurückgegebener String kann die Zustellung umleiten (z. B. in der Testumgebung alles an ein Postfach) |
| `email.sending` | filter | payload (to / subject / body), embedded | vor der tatsächlichen SMTP-Zustellung; das zurückgegebene Array ersetzt sie |
| `email.sent` | run | to, subject, ok, error | nach Abschluss der SMTP-Zustellung (wird bei Erfolg und Fehler ausgelöst); nicht konfiguriertes SMTP / fehlender vendor zählt ebenfalls als `ok=false` |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` vor dem Übersetzen der Texte und dem Zusammensetzen des HTML; `opts` sind title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` ist die Empfängersprache. Rückgabe eines Arrays ersetzt die Vorlagendaten |
| `notification.created` | run | userId, category, title, body, notificationId | nachdem die In-Site-Benachrichtigung gespeichert wurde, vor dem Senden der E-Mail |
| `notification.recipient` | filter | to, userId, context | Nachdem die Systembenachrichtigung per E-Mail versendet werden soll und die Empfangsadresse aufgelöst ist (einschließlich Weiterleitung von Minderjährigenkonten an die E-Mail des Erziehungsberechtigten); `context` enthält category / title / email. Rückgabe eines nicht leeren Strings ersetzt die Empfangsadresse |

## Aufrufstellen

### email.recipients

- Typ: filter
- Argumente: to, subject
- Wann: `Email::sendDetailed()` nach `email.sending` und vor der Prüfung der Unterdrückungsmarkierung und der Zustellung; `to` ist die aktuelle Empfangsadresse, ein nicht leerer zurückgegebener String kann die Zustellung umleiten (z. B. in der Testumgebung alles an ein Postfach)
- Aufrufstellen:
  - `src/Email.php` (filter)

### email.sending

- Typ: filter
- Argumente: payload (to / subject / body), embedded
- Wann: vor der tatsächlichen SMTP-Zustellung; das zurückgegebene Array ersetzt sie
- Aufrufstellen:
  - `src/Email.php` (filter)

### email.sent

- Typ: run
- Argumente: to, subject, ok, error
- Wann: nach Abschluss der SMTP-Zustellung (wird bei Erfolg und Fehler ausgelöst); nicht konfiguriertes SMTP / fehlender vendor zählt ebenfalls als `ok=false`
- Aufrufstellen:
  - `src/Email.php` (run)

### email.template.data

- Typ: filter
- Argumente: opts, locale
- Wann: `EmailTemplate::render()` vor dem Übersetzen der Texte und dem Zusammensetzen des HTML; `opts` sind title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` ist die Empfängersprache. Rückgabe eines Arrays ersetzt die Vorlagendaten
- Aufrufstellen:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Typ: run
- Argumente: userId, category, title, body, notificationId
- Wann: nachdem die In-Site-Benachrichtigung gespeichert wurde, vor dem Senden der E-Mail
- Aufrufstellen:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Typ: filter
- Argumente: to, userId, context
- Wann: Nachdem die Systembenachrichtigung per E-Mail versendet werden soll und die Empfangsadresse aufgelöst ist (einschließlich Weiterleitung von Minderjährigenkonten an die E-Mail des Erziehungsberechtigten); `context` enthält category / title / email. Rückgabe eines nicht leeren Strings ersetzt die Empfangsadresse
- Aufrufstellen:
  - `src/NotificationHelper.php` (filter)
