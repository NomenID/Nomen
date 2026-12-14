# Référence des modèles

Les modèles principaux sont dans `templates/` ; les skins peuvent écraser les fichiers du même nom (`skins/<slug>/templates/`). La colonne des variables ne compte que les points d'appel de `Response::view('<modèle>', [...])` dans le **code principal** : quand un plugin appelle le même modèle, il passe ses propres variables, qui ne sont pas comptées. S'il manque une clé dans la liste, la page la rend comme undefined.

| Groupe | Modèle |
|---|---|
| Connexion et inscription | [login](auth.md) |
| Connexion et inscription | [register](auth.md) |
| Connexion et inscription | [register-verify](auth.md) |
| Connexion et inscription | [activate](auth.md) |
| Connexion et inscription | [2fa-verify](auth.md) |
| Connexion et inscription | [authorize](auth.md) |
| Connexion et inscription | [fast-pass](auth.md) |
| Récupération de compte | [recovery](recovery.md) |
| Récupération de compte | [recovery-family](recovery.md) |
| Récupération de compte | [recovery-secure](recovery.md) |
| Récupération de compte | [recovery-sent](recovery.md) |
| Coques de page | [app-shell](shell.md) |
| Coques de page | [admin-shell](shell.md) |
| Coques de page | [special](shell.md) |
| Page d'accueil | [home](home.md) |
| Page d'accueil | [home-page](home.md) |
| Page d'accueil | [home-custom](home.md) |
| Fragments partagés | [_email_list](partial.md) |
| Fragments partagés | [_lang_picker](partial.md) |
| Fragments partagés | [_mobile_menu](partial.md) |
| Fragments partagés | [_site_sky](partial.md) |
