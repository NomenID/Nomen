# config/email.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles sont écrasées.
>
> Source : `config/email.php`

Configuration d'envoi SMTP. Si tout le bloc reste vide, aucun courriel n'est envoyé : l'activation d'inscription, la récupération de mot de passe et les courriels de notification sont ignorés silencieusement, et les fonctionnalités elles-mêmes ne sont pas affectées.

7 éléments au total.

## Éléments de configuration

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
