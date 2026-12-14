<h1>Surcharge des modèles</h1>

La façon qu'a le skin de changer l'apparence est de **placer un fichier du même nom**. Quand le noyau rend `login`, il cherche d'abord dans le dossier du skin : s'il trouve le vôtre, il l'utilise ; sinon, il utilise celui du noyau.

## Ordre de recherche

`Response::view('login', $data)` :

1. du skin actuel `skins/<skin>/templates/login.php`
1. du skin par défaut `skins/<default>/templates/login.php`
1. du noyau `templates/login.php`

Les modèles de plugins (`@<slug>/<name>`) ont un niveau de plus :

1. skin actuel `skins/<skin>/templates/@example/list.php`
1. skin par défaut `skins/<default>/templates/@example/list.php`
1. le plugin lui-même `plugins/example/templates/list.php`

Ainsi le skin peut **uniformiser aussi l'apparence des modèles de plugins** — c'est la clé qui permet de maintenir séparément plugins et skins.

## Que surcharger

| Ce que vous voulez changer | Surcharge | Remarques |
| --- | --- | --- |
| Disposition de la page de connexion | `templates/login.php` | Les noms des champs du formulaire et `action` ne doivent pas changer, sinon la connexion casse |
| Page d'inscription | `templates/register.php` | Idem |
| Page d'accueil | `templates/home.php` | S'il s'agit seulement de la disposition, il est plus simple de changer le titre et les boutons depuis « Page d'accueil » dans le panneau d'administration |
| Enveloppe des pages spéciales | `templates/special.php` | Utilisée par la page de version et la page de licence |
| Les quatre pages de récupération de compte | `templates/recovery*.php` | Les quatre forment un groupe ; si vous en changez une, changez-les toutes |

Les variables disponibles dans chaque modèle sont décrites dans la [Référence des modèles](../templates/index.nomen) — celle-ci est générée depuis tous les points d'appel de `Response::view()`, donc plus fiable qu'une liste écrite à la main.

## Les variables sont fournies par l'appelant

Les variables du modèle proviennent du tableau de `Response::view('login', [...])` ; le skin ne peut pas réclamer une variable supplémentaire de nulle part. Pour donner une variable de plus au modèle, il faut modifier le code du noyau — donc **quand vous surchargez un modèle, utilisez les variables d'origine telles quelles**, n'en ajoutez pas vous-même.

Un exemple concret (variables de `templates/login.php`) :

```php
/**
 * @var string $error
 * @var bool $success
 * @var string $redirect_to
 * @var bool $requireCaptcha
 * @var array $failedMethods
 * @var array $methods
 */
```

Quand vous changez la disposition, conservez toutes ces variables et ne touchez qu'à la structure HTML et aux classes.

## Enveloppe de la page et hiérarchie du contenu

Le layout (`layouts/`) s'occupe de l'enveloppe, le modèle (`templates/`) du contenu. Ce sont deux choses distinctes :

- Changer seulement l'en-tête et le pied de page → toucher au layout
- Changer seulement l'intérieur d'une page → toucher au modèle
- Changer les couleurs → toucher aux variables CSS (voir [Ressources statiques](assets.nomen))

Vous pouvez aussi copier tout le HTML de la page dans le modèle et laisser dans le layout seulement `$content`, cela fonctionne ; mais alors, quand le noyau met à jour le layout (par exemple en ajoutant un nouveau meta), vous restez en arrière. **S'il suffit de modifier le layout, ne copiez pas le modèle.**

## Les trois modes de la page d'accueil

La page d'accueil n'est pas un modèle fixe ; cela dépend de la configuration de « Page d'accueil » dans le panneau d'administration :

| Mode | Rendu |
| --- | --- |
| Par défaut | `templates/home.php` |
| Page Pages spécifiée | `templates/home-page.php` (le contenu vient du contenu de la page) |
| `config/home-*.php` | `templates/home-custom.php` (enveloppe ; le contenu est renvoyé par ce fichier) |

Surcharger `home.php` n'affecte que le premier mode. Si l'administrateur du site change de mode, votre surcharge ne s'applique plus — c'est un comportement attendu, pas un bug.

## Les partials propres au skin

Le skin peut avoir ses propres `partials/` et les utiliser dans le layout directement avec `require` :

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**Les partials que vous n'avez pas l'intention de surcharger peuvent être écrits ainsi sans problème** ; mais si vous voulez que ce partial puisse lui aussi être remplacé par un autre skin (par exemple si vous faites une famille de skins), placez-le dans `templates/` et récupérez-le avec `Skins::template()` :

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

Les deux partials publics du noyau (`_lang_picker`, `_mobile_menu`) utilisent exactement cette méthode ; les skins peuvent les surcharger et les plugins peuvent les réutiliser.

## Ne modifiez pas les fichiers du noyau

`templates/` et `public/css/` appartiennent au noyau ; si vous les modifiez dans le skin, ils seront écrasés à la prochaine mise à jour. Toutes les modifications vont dans le dossier du skin :

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 发出
```

## Liste de contrôle

- [ ] Aucune variable ne manque dans les modèles surchargés
- [ ] `method` / `action` des formulaires, noms des champs et champ CSRF sont intacts
- [ ] Les trois modes de la page d'accueil ont chacun été testés une fois
- [ ] En revenant au skin par défaut, le site fonctionne toujours normalement (la surcharge n'a donc pas pollué le noyau)
