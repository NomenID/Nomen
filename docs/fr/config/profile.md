# config/profile.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles sont écrasées.
>
> Source : `config/profile.php`

Portée d'édition des champs du profil : si les utilisateurs ordinaires peuvent modifier leur genre / date de naissance. Les administrateurs ne sont pas limités ; dans une famille, les parents gèrent ces deux champs pour les enfants.

2 éléments au total.

## editable

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|---|
| `editable.gender` | — | true | Si les utilisateurs ordinaires peuvent modifier leur propre genre. Les administrateurs y échappent ; les parents gèrent les enfants dans une famille. |
| `editable.birth_date` | — | true | Si les utilisateurs ordinaires peuvent modifier leur propre date de naissance. Les administrateurs y échappent ; les parents gèrent les enfants dans une famille. |
