# Modèle : coque de page

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code ; les modifications manuelles seront écrasées.
>
> Source : les appels à `Response::view()` dans le code et `docs-internal/docmeta/templates.json`

### app-shell

La coque de l'application Vue du frontend. Elle n'émet que le point de montage et les données initiales ; le contenu des pages est pris en charge par le routeur du frontend.

- Fichier : `templates/app-shell.php`
- Variables : `appProps`, `title`

### admin-shell

La coque de l'application Vue d'administration. Comme le frontend, c'est un point de montage + des données initiales ; la mise en page est fournie par le `admin-app.php` de l'habillage.

- Fichier : `templates/admin-shell.php`
- Variables : `appProps`

### special

La coque des pages spéciales. Pages de version, pages de licence, pages d'extensions : toutes les pages `/special/<slug>` passent par cette couche.

- Fichier : `templates/special.php`
- Variables : `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle` : passez true pour ne pas rendre le titre de la page (l'extension Pages l'utilise)
  - `pageClass` : une classe ajoutée au conteneur, par exemple `special-page--docs`
  - `extraCss` : un tableau d'URL de feuilles de style supplémentaires
