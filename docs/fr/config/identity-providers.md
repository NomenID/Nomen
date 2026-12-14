# config/identity-providers.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles seront écrasées.
>
> Source : `config/identity-providers.php`

Paramètres prédéfinis pour la connexion via des tiers. Chaque champ peut être remplacé dans le panneau d'administration, dans la section « Méthodes de connexion » ; ce tableau ne contient que les valeurs initiales lors de la création d'un nouveau fournisseur. Les noms de champs correspondent aux clés JSON renvoyées par le userinfo de chaque fournisseur.

56 entrées au total.

## github

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | URL de l'icône sur le bouton ; si vide, on utilise la première lettre |
| `github.name` | — | GitHub | Nom affiché |
| `github.type` | — | oauth2 | Type de protocole ; actuellement uniquement `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | URL de la page d'autorisation ; là où le navigateur est redirigé |
| `github.token_url` | — | https://github.com/login/oauth/access_token | URL pour échanger le token |
| `github.userinfo_url` | — | https://api.github.com/user | URL pour récupérer les données de l'utilisateur |
| `github.emails_url` | — | https://api.github.com/user/emails | URL pour récupérer la liste des e-mails ; non consultée si vide |
| `github.scopes` | — | read:user user:email | Scopes demandés, séparés par des espaces |
| `github.subject_field` | — | id | Champ des données utilisateur utilisé comme identifiant unique |
| `github.email_field` | — | email | Champ e-mail |
| `github.name_field` | — | name | Champ du nom affiché |
| `github.avatar_field` | — | avatar_url | Champ avatar |
| `github.email_verified_field` | — | '' | Le champ « l'e-mail est-il vérifié » ; si vide, on se fie à l'e-mail renvoyé par le fournisseur |
| `github.token_auth` | — | post | Où placer les identifiants lors de l'échange du token : `post` dans le formulaire, `basic` dans l'en-tête Authorization |

## google

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | URL de l'icône sur le bouton ; si vide, on utilise la première lettre |
| `google.name` | — | Google | Nom affiché |
| `google.type` | — | oidc | Type de protocole ; actuellement uniquement `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | URL de la page d'autorisation ; là où le navigateur est redirigé |
| `google.token_url` | — | https://oauth2.googleapis.com/token | URL pour échanger le token |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | URL pour récupérer les données de l'utilisateur |
| `google.emails_url` | — | '' | URL pour récupérer la liste des e-mails ; non consultée si vide |
| `google.scopes` | — | openid profile email | Scopes demandés, séparés par des espaces |
| `google.subject_field` | — | sub | Champ des données utilisateur utilisé comme identifiant unique |
| `google.email_field` | — | email | Champ e-mail |
| `google.name_field` | — | name | Champ du nom affiché |
| `google.avatar_field` | — | picture | Champ avatar |
| `google.email_verified_field` | — | email_verified | Le champ « l'e-mail est-il vérifié » ; si vide, on se fie à l'e-mail renvoyé par le fournisseur |
| `google.token_auth` | — | post | Où placer les identifiants lors de l'échange du token : `post` dans le formulaire, `basic` dans l'en-tête Authorization |

## microsoft

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | URL de l'icône sur le bouton ; si vide, on utilise la première lettre |
| `microsoft.name` | — | Microsoft | Nom affiché |
| `microsoft.type` | — | oidc | Type de protocole ; actuellement uniquement `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | URL de la page d'autorisation ; là où le navigateur est redirigé |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | URL pour échanger le token |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | URL pour récupérer les données de l'utilisateur |
| `microsoft.emails_url` | — | '' | URL pour récupérer la liste des e-mails ; non consultée si vide |
| `microsoft.scopes` | — | openid profile email | Scopes demandés, séparés par des espaces |
| `microsoft.subject_field` | — | sub | Champ des données utilisateur utilisé comme identifiant unique |
| `microsoft.email_field` | — | email | Champ e-mail |
| `microsoft.name_field` | — | name | Champ du nom affiché |
| `microsoft.avatar_field` | — | picture | Champ avatar |
| `microsoft.email_verified_field` | — | '' | Le champ « l'e-mail est-il vérifié » ; si vide, on se fie à l'e-mail renvoyé par le fournisseur |
| `microsoft.token_auth` | — | post | Où placer les identifiants lors de l'échange du token : `post` dans le formulaire, `basic` dans l'en-tête Authorization |

## caellabid

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | URL de l'icône sur le bouton ; si vide, on utilise la première lettre |
| `caellabid.name` | — | CaelLabID | Nom affiché |
| `caellabid.type` | — | oidc | Type de protocole ; actuellement uniquement `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | URL de la page d'autorisation ; là où le navigateur est redirigé |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | URL pour échanger le token |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | URL pour récupérer les données de l'utilisateur |
| `caellabid.emails_url` | — | '' | URL pour récupérer la liste des e-mails ; non consultée si vide |
| `caellabid.scopes` | — | openid profile | Scopes demandés, séparés par des espaces |
| `caellabid.subject_field` | — | sub | Champ des données utilisateur utilisé comme identifiant unique |
| `caellabid.email_field` | — | email | Champ e-mail |
| `caellabid.name_field` | — | display_name | Champ du nom affiché |
| `caellabid.avatar_field` | — | avatar | Champ avatar |
| `caellabid.email_verified_field` | — | '' | Le champ « l'e-mail est-il vérifié » ; si vide, on se fie à l'e-mail renvoyé par le fournisseur |
| `caellabid.token_auth` | — | post | Où placer les identifiants lors de l'échange du token : `post` dans le formulaire, `basic` dans l'en-tête Authorization |
