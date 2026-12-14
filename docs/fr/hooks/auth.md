# Hooks : connexion et comptes

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après une modification du code — les modifications manuelles seront écrasées.
>
> Source : `docs-internal/docmeta/hooks.json` et les points d'appel de `Hooks::filter` / `Hooks::emit` dans le code

## Hooks de ce groupe

| Hook | Type | Arguments | Moment |
|---|---|---|---|
| `auth.human_check` | filter | check, context | vérification humaine lors du rendu et de l'envoi des pages de connexion / d'inscription ; `check` est `required` (si un CAPTCHA est nécessaire) / `verified` (s'il a déjà été réussi), `context` contient page (login / register), stage (render / verify), identifier, ip, user_agent. Les plugins peuvent remplacer le CAPTCHA arithmétique central par des mécanismes comme PoW : quand `verified=true`, le CAPTCHA n'est plus requis, et quand `required=false`, même le champ de saisie n'est pas affiché |
| `auth.login.failed` | run | message, userId, context | la sortie unifiée d'échec de connexion (après l'écriture de l'entrée du journal d'activité) ; `context` porte method, identifier, ip, is_ajax, ainsi que decision lorsqu'un contrôle des risques rejette la tentative |
| `auth.login.pre` | filter | screen, context | points d'entrée de connexion par identifiants avant la vérification des identifiants / l'établissement de la session (mot de passe, code e-mail, connexion tierce). `screen` est `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` contient method, identifier, accounts (uniquement id / username / email), ip, user_agent, is_ajax. `challenge` fait que la tentative suivante exige un CAPTCHA image ; les plugins ne voient jamais le mot de passe et ne peuvent pas faire passer l'utilisateur sans vérification |
| `auth.notice` | filter | html | sous l'en-tête de la page de connexion / d'inscription ; la valeur de retour est affichée telle quelle et s'applique aux deux chemins de rendu, PHP et Vue |
| `auth.page` | run | page, context | avant le rendu de la page de connexion / d'inscription / de clé temporaire ; `page` est `login` / `register` / `fast-pass`, les plugins peuvent à cette étape définir des cookies d'appareil ou préconfigurer l'état du défi |
| `auth.register.pre` | filter | screen, context | avant que la page d'inscription principale et la création de compte tierce n'écrivent dans la base de données ; `screen` a la même forme que `auth.login.pre`, `context` contient username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | après le changement de l'avatar et son écriture dans la base de données ; aucun des deux noms de fichier ne porte le préfixe `/assets/avatars/` |
| `user.deleted` | run | userId, username, email | avant la suppression d'un compte non vérifié de la base de données ; reçoit l'instantané pris avant la suppression |
| `user.email.changed` | run | userId, oldEmail, newEmail | après la réussite du changement de l'e-mail principal |
| `user.login.succeeded` | run | userId, username | après l'établissement de la session |
| `user.logout` | run | userId, username | avant l'effacement de la session |
| `user.password.change.pre` | filter | screen, context | avant l'écriture du nouveau hash de mot de passe (changement depuis la page de réglages, changement dans le flux de récupération, réinitialisation par code e-mail, réinitialisation par l'administrateur). `screen` est `decision` (`allow` / `block` / `degraded`) / `message` / `payload` ; `context` contient user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (le nouveau mot de passe en clair), ip, user_agent, plus admin_id / admin_username pour une réinitialisation par l'administrateur. block interrompt l'écriture et renvoie une réponse d'échec |
| `user.password.changed` | run | userId, source | après l'écriture du nouveau hash de mot de passe ; `source` est `settings` (changement depuis la page de réglages) / `recovery` (flux de récupération) / `email_code` (réinitialisation par code e-mail) |
| `user.profile.changed` | run | userId, profile, before | après l'enregistrement du profil (nom affiché / bio) ; `profile` est la nouvelle valeur, `before` l'ancienne |
| `user.registered` | run | userId, username, email (peut être null) | après une inscription réussie et la synchronisation de l'enregistrement e-mail |

## Points d'appel

### auth.human_check

- Type : filter
- Arguments : check, context
- Moment : vérification humaine lors du rendu et de l'envoi des pages de connexion / d'inscription ; `check` est `required` (si un CAPTCHA est nécessaire) / `verified` (s'il a déjà été réussi), `context` contient page (login / register), stage (render / verify), identifier, ip, user_agent. Les plugins peuvent remplacer le CAPTCHA arithmétique central par des mécanismes comme PoW : quand `verified=true`, le CAPTCHA n'est plus requis, et quand `required=false`, même le champ de saisie n'est pas affiché
- Points d'appel :
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Type : run
- Arguments : message, userId, context
- Moment : la sortie unifiée d'échec de connexion (après l'écriture de l'entrée du journal d'activité) ; `context` porte method, identifier, ip, is_ajax, ainsi que decision lorsqu'un contrôle des risques rejette la tentative
- Points d'appel :
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Type : filter
- Arguments : screen, context
- Moment : points d'entrée de connexion par identifiants avant la vérification des identifiants / l'établissement de la session (mot de passe, code e-mail, connexion tierce). `screen` est `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` contient method, identifier, accounts (uniquement id / username / email), ip, user_agent, is_ajax. `challenge` fait que la tentative suivante exige un CAPTCHA image ; les plugins ne voient jamais le mot de passe et ne peuvent pas faire passer l'utilisateur sans vérification
- Points d'appel :
  - `controllers/AuthController.php` (filter)

### auth.notice

- Type : filter
- Arguments : html
- Moment : sous l'en-tête de la page de connexion / d'inscription ; la valeur de retour est affichée telle quelle et s'applique aux deux chemins de rendu, PHP et Vue
- Points d'appel :
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Type : run
- Arguments : page, context
- Moment : avant le rendu de la page de connexion / d'inscription / de clé temporaire ; `page` est `login` / `register` / `fast-pass`, les plugins peuvent à cette étape définir des cookies d'appareil ou préconfigurer l'état du défi
- Points d'appel :
  - `controllers/AuthController.php` (run, 3 points)

### auth.register.pre

- Type : filter
- Arguments : screen, context
- Moment : avant que la page d'inscription principale et la création de compte tierce n'écrivent dans la base de données ; `screen` a la même forme que `auth.login.pre`, `context` contient username, email, ip, user_agent, data
- Points d'appel :
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Type : run
- Arguments : userId, oldAvatar, newAvatar
- Moment : après le changement de l'avatar et son écriture dans la base de données ; aucun des deux noms de fichier ne porte le préfixe `/assets/avatars/`
- Points d'appel :
  - `controllers/DashboardController.php` (run)

### user.deleted

- Type : run
- Arguments : userId, username, email
- Moment : avant la suppression d'un compte non vérifié de la base de données ; reçoit l'instantané pris avant la suppression
- Points d'appel :
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Type : run
- Arguments : userId, oldEmail, newEmail
- Moment : après la réussite du changement de l'e-mail principal
- Points d'appel :
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Type : run
- Arguments : userId, username
- Moment : après l'établissement de la session
- Points d'appel :
  - `controllers/AuthController.php` (run)

### user.logout

- Type : run
- Arguments : userId, username
- Moment : avant l'effacement de la session
- Points d'appel :
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Type : filter
- Arguments : screen, context
- Moment : avant l'écriture du nouveau hash de mot de passe (changement depuis la page de réglages, changement dans le flux de récupération, réinitialisation par code e-mail, réinitialisation par l'administrateur). `screen` est `decision` (`allow` / `block` / `degraded`) / `message` / `payload` ; `context` contient user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (le nouveau mot de passe en clair), ip, user_agent, plus admin_id / admin_username pour une réinitialisation par l'administrateur. block interrompt l'écriture et renvoie une réponse d'échec
- Points d'appel :
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 points)

### user.password.changed

- Type : run
- Arguments : userId, source
- Moment : après l'écriture du nouveau hash de mot de passe ; `source` est `settings` (changement depuis la page de réglages) / `recovery` (flux de récupération) / `email_code` (réinitialisation par code e-mail)
- Points d'appel :
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 points)

### user.profile.changed

- Type : run
- Arguments : userId, profile, before
- Moment : après l'enregistrement du profil (nom affiché / bio) ; `profile` est la nouvelle valeur, `before` l'ancienne
- Points d'appel :
  - `controllers/DashboardController.php` (run)

### user.registered

- Type : run
- Arguments : userId, username, email (peut être null)
- Moment : après une inscription réussie et la synchronisation de l'enregistrement e-mail
- Points d'appel :
  - `controllers/AuthController.php` (run, 2 points)
  - `controllers/IdentityController.php` (run)
