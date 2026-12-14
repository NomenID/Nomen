# Modèles : fragments communs

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code. Toute modification manuelle sera écrasée.
>
> Source : les points d'appel de `Response::view()` dans le code et `docs-internal/docmeta/templates.json`

### _email_list

Fragment de la liste des e-mails du compte. Rendu dans les détails de l'utilisateur dans le panneau d'administration, il affiche l'état de vérification de chaque e-mail et le marqueur de l'e-mail principal.

- Fichier : `templates/_email_list.php`
- Variables : `emails`, `maxEmails`, `recoveryMode`
- Note : rendu avec `Response::viewPartial` en une chaîne intégrée dans du JSON ; aucune page dédiée.

### _lang_picker

Sélecteur de langue. Sans JavaScript, il s'agit d'un ensemble de liens ordinaires pointant vers `/special/lang` ; avec JavaScript, le script les transforme en liste déroulante.

- Fichier : `templates/_lang_picker.php`
- Variables : aucune (inclus directement avec `include`, ou passé en bloc par le moteur de rendu via `$props` ou équivalent)
- Note : inclus par le layout du skin avec `require` ; les variables proviennent de la portée du layout.

### _mobile_menu

Menu tiroir pour mobile. L'entrée de langue n'a qu'un seul chemin : `/special/lang` ; la page d'accueil ne porte pas le paramètre `rt`.

- Fichier : `templates/_mobile_menu.php`
- Variables : aucune (inclus directement avec `include`, ou passé en bloc par le moteur de rendu via `$props` ou équivalent)
- Note : rendu par le layout du skin avec `viewPartial`.

### _site_sky

Fond de ciel étoilé. Le skin par défaut l'utilise comme couche inférieure de la page ; les skins sans ciel étoilé n'incluent pas ce fichier.

- Fichier : `templates/_site_sky.php`
- Variables : aucune (inclus directement avec `include`, ou passé en bloc par le moteur de rendu via `$props` ou équivalent)
- Note : inclus par le layout du skin avec `require` ; il ne reçoit lui-même aucune variable.

