# Modèle : pages de connexion et d'inscription

> Cette page est générée par `code-scripts/docgen.php` ; après une modification du code, il suffit de la régénérer ; toute édition manuelle sera écrasée.
>
> Source : les points d'appel de `Response::view()` dans le code et `docs-internal/docmeta/templates.json`

### login

Page de connexion. Cinq méthodes se succèdent sur une même page : mot de passe, code de vérification par e-mail, clé temporaire, authentification biométrique et connexion par un tiers ; celles qui s'affichent sont déterminées par l'interrupteur « Méthode de connexion » de l'administrateur.

- Fichier : `templates/login.php`
- Variables : `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Remarque : l'île `LoginApp` est montée et prend en charge toute la page ; sans JavaScript, seul un message en anglais s'affiche, aucun formulaire de connexion en HTML pur n'est proposé.

### register

Page d'inscription. Lorsque l'inscription par mot de passe est désactivée, il ne reste que le bouton de connexion par un tiers ; ce choix se trouve dans la propriété `passwordRegistration` de `RegisterApp`.

- Fichier : `templates/register.php`
- Variables : `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Page d'avertissement « allez dans votre boîte mail et cliquez sur le lien d'activation » après l'inscription.

- Fichier : `templates/register-verify.php`
- Variables : `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Page de destination du lien d'activation. Les trois résultats — succès, échec ou déjà activé — utilisent cette même page et sont distingués par des variables.

- Fichier : `templates/activate.php`
- Variables : `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Page d'entrée de la vérification en deux étapes. Après avoir passé le contrôle de connexion, on s'arrête ici ; ce n'est qu'avec un TOTP ou un code de récupération correct qu'une session est réellement créée.

- Fichier : `templates/2fa-verify.php`
- Variables : `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Page de confirmation de l'autorisation OAuth. Elle liste le nom de l'application, les scopes demandés et le compte actuellement connecté ; avec `prompt=none` ou si l'autorisation a déjà été accordée, cette page n'est pas rendue.

- Fichier : `templates/authorize.php`
- Variables : `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Remarque : sans JavaScript, seul un message en anglais s'affiche et le formulaire d'autorisation n'est pas rendu.

### fast-pass

Page de clé temporaire (Fast Pass). Génère des identifiants à usage unique pour les situations où la saisie du mot de passe est peu pratique.

- Fichier : `templates/fast-pass.php`
- Variables : `error`, `success`, `redirect_to`
- Remarque : l'île `FastPassApp` est montée ; sans JavaScript, seul un message en anglais s'affiche, aucun formulaire en HTML pur n'est proposé.
