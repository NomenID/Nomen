# Hooks : E-mails et notifications

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles seront écrasées.
>
> Source : `docs-internal/docmeta/hooks.json` et les points d'appel `Hooks::filter` / `Hooks::emit` dans le code

## Hooks de ce groupe

| Hook | Type | Arguments | Quand |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` après `email.sending` et avant la vérification du drapeau de suppression et l'envoi ; `to` est l'adresse du destinataire actuel ; retourner une chaîne non vide permet de rediriger l'envoi (par ex. tout envoyer vers une seule boîte en environnement de test) |
| `email.sending` | filter | payload (to / subject / body), embedded | avant la livraison SMTP réelle ; le tableau renvoyé la remplace |
| `email.sent` | run | to, subject, ok, error | après la fin de la livraison SMTP (déclenché en cas de succès comme d'échec) ; SMTP non configuré / vendor absent compte aussi comme `ok=false` |
| `email.template.data` | filter | opts, locale | Avant que `EmailTemplate::render()` ne traduise le texte et n'assemble le HTML ; `opts` est title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, et `locale` la langue du destinataire. Retourner un tableau remplace les données du modèle |
| `notification.created` | run | userId, category, title, body, notificationId | après le stockage de la notification interne du site, avant l'envoi de l'e-mail |
| `notification.recipient` | filter | to, userId, context | Après qu'une notification système doit envoyer un e-mail et que l'adresse du destinataire a été résolue (y compris le renvoi des comptes mineurs vers l'e-mail du tuteur) ; `context` contient category / title / email. Retourner une chaîne non vide remplace l'adresse du destinataire |

## Points d'appel

### email.recipients

- Type: filter
- Arguments: to, subject
- Quand: `Email::sendDetailed()` après `email.sending` et avant la vérification du drapeau de suppression et l'envoi ; `to` est l'adresse du destinataire actuel ; retourner une chaîne non vide permet de rediriger l'envoi (par ex. tout envoyer vers une seule boîte en environnement de test)
- Points d'appel:
  - `src/Email.php` (filter)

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

### email.template.data

- Type: filter
- Arguments: opts, locale
- Quand: Avant que `EmailTemplate::render()` ne traduise le texte et n'assemble le HTML ; `opts` est title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, et `locale` la langue du destinataire. Retourner un tableau remplace les données du modèle
- Points d'appel:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Type: run
- Arguments: userId, category, title, body, notificationId
- Quand: après le stockage de la notification interne du site, avant l'envoi de l'e-mail
- Points d'appel:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Type: filter
- Arguments: to, userId, context
- Quand: Après qu'une notification système doit envoyer un e-mail et que l'adresse du destinataire a été résolue (y compris le renvoi des comptes mineurs vers l'e-mail du tuteur) ; `context` contient category / title / email. Retourner une chaîne non vide remplace l'adresse du destinataire
- Points d'appel:
  - `src/NotificationHelper.php` (filter)
