# Hooks : E-mails et notifications

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles seront écrasées.
>
> Source : `docs-internal/docmeta/hooks.json` et les points d'appel `Hooks::filter` / `Hooks::emit` dans le code

## Hooks de ce groupe

| Hook | Type | Arguments | Quand |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | avant la livraison SMTP réelle ; le tableau renvoyé la remplace |
| `email.sent` | run | to, subject, ok, error | après la fin de la livraison SMTP (déclenché en cas de succès comme d'échec) ; SMTP non configuré / vendor absent compte aussi comme `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | après le stockage de la notification interne du site, avant l'envoi de l'e-mail |

## Points d'appel

### email.sending

- Type: filter
- Arguments: payload (to / subject / body), embedded
- Quand: avant la livraison SMTP réelle ; le tableau renvoyé la remplace
- Points d'appel:
  - `src/Email.php` (filter)

### email.sent

- Type: run
- Arguments: to, subject, ok, error
- Quand: après la fin de la livraison SMTP (déclenché en cas de succès comme d'échec) ; SMTP non configuré / vendor absent compte aussi comme `ok=false`
- Points d'appel:
  - `src/Email.php` (run)

### notification.created

- Type: run
- Arguments: userId, category, title, body, notificationId
- Quand: après le stockage de la notification interne du site, avant l'envoi de l'e-mail
- Points d'appel:
  - `src/NotificationHelper.php` (run)

