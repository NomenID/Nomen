# Modèles : page d'accueil

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles sont écrasées.
>
> Source : points d'appel de `Response::view()` dans le code et `docs-internal/docmeta/templates.json`

### home

La page d'accueil par défaut. Sortie PHP pure ; le titre, le sous-titre et les boutons sont lus depuis les paramètres du site, et les sections du corps sont décidées par le hook `homepage.sections`.

- Fichier : `templates/home.php`
- Variables : `home`, `brand`, `urls`, `links`

### home-page

Le wrapper lorsque la page d'accueil pointe vers une page Pages. Insère le corps de la page dans la coquille du site sans mise en page supplémentaire.

- Fichier : `templates/home-page.php`
- Variables : `page`, `html`

### home-custom

Le wrapper pour les modèles de page d'accueil personnalisés. Le HTML renvoyé par `config/home-*.php` est intégré directement ; le site officiel l'utilise pour monter `home-nomenid.php`.

- Fichier : `templates/home-custom.php`
- Variables : `body`
