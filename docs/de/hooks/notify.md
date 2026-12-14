# Hooks: E-Mail und Benachrichtigungen

> Diese Seite wird von `code-scripts/docgen.php` generiert; generiere sie nach Codeänderungen neu — manuelle Bearbeitungen werden überschrieben.
>
> Quelle: `docs-internal/docmeta/hooks.json` und die `Hooks::filter` / `Hooks::emit`-Aufrufstellen im Code

## Hooks in dieser Gruppe

| Hook | Typ | Argumente | Wann |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | vor der tatsächlichen SMTP-Zustellung; das zurückgegebene Array ersetzt sie |
| `email.sent` | run | to, subject, ok, error | nach Abschluss der SMTP-Zustellung (wird bei Erfolg und Fehler ausgelöst); nicht konfiguriertes SMTP / fehlender vendor zählt ebenfalls als `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | nachdem die In-Site-Benachrichtigung gespeichert wurde, vor dem Senden der E-Mail |

## Aufrufstellen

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

### notification.created

- Typ: run
- Argumente: userId, category, title, body, notificationId
- Wann: nachdem die In-Site-Benachrichtigung gespeichert wurde, vor dem Senden der E-Mail
- Aufrufstellen:
  - `src/NotificationHelper.php` (run)

