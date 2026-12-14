# Modèles : Pages de récupération de compte

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles seront écrasées.
>
> Source : points d'appel `Response::view()` dans le code et `docs-internal/docmeta/templates.json`

### recovery

Le point d'entrée des demandes de récupération. Renseignez les informations du compte, les coordonnées et les preuves ; l'envoi génère un ticket.

- Fichier: `templates/recovery.php`
- Variables: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

La page de récupération liée aux groupes familiaux. Elle est utilisée pour le parcours du tuteur, séparée de la demande normale.

- Fichier: `templates/recovery-family.php`
- Variables: `username`, `maskedGuardian`, `error`

### recovery-secure

La page de configuration et d'affichage des identifiants de récupération. Les codes de récupération et les nouvelles liaisons de vérification en deux étapes se font ici ; le code QR de `TotpSection` est dessiné localement par le plugin totp-qr.

- Fichier: `templates/recovery-secure.php`
- Variables: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

La page d'information après l'envoi réussi de la demande. Elle ne révèle pas si un ticket existe, pour éviter qu'elle soit utilisée pour sonder des comptes.

- Fichier: `templates/recovery-sent.php`
- Variables: `title`, `contact`

