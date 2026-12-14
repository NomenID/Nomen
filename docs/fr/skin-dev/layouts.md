<h1>Gabarit</h1>

Le gabarit est l'enveloppe de la page : `<html>`, head, en-tête, pied de page, scripts. Le template du noyau ne s'occupe que du contenu ; `Response::view()` rend le contenu en chaîne de caractères, le place dans `$content`, puis fait un `require` du gabarit.

Les trois gabarits n'ont pas les mêmes responsabilités, et ne s'écrivent pas de la même façon :

| Gabarit | Caractéristiques |
| --- | --- |
| `default` | Sortie PHP complète : la navigation de l'en-tête, le pied de page, le tiroir mobile et les scripts sont tous ici |
| `app` | Seulement le point de montage et les ressources ; l'enveloppe de l'interface est rendue par les composants frontend |
| `admin-app` | Idem, pour la zone d'administration |

## Le gabarit par défaut

La structure de la version squelette (`layouts/default.php`) :

```php
<?php $brand = \Nomen\Src\Brand::all(); ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="...">
    <title>...</title>
    <link rel="stylesheet" href="/css/style.css?v=k2f9xw6t">
    <?php foreach (\Nomen\Src\Plugins::styles() as $href): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($href) ?>">
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
</head>
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>

    <header>... 导航 ...</header>

    <main><?= $content ?></main>

    <?php \Nomen\Src\Footer::render('default'); ?>

    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <script src="/js/app.js?v=kbjnj594"></script>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
    <?= \Nomen\Src\Csrf::field() ?>
</body>
</html>
```

### Les quatre lignes à ne pas omettre

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` est chargé de sortir les meta generator / version / habillage / langue du noyau, ainsi que le contenu head des plugins. Si on les omet, ces balises disparaissent.
- `body.start` / `body.end` sont les endroits où les plugins ajoutent des scripts et des superpositions.
- Le troisième paramètre est le nom du gabarit (`default` / `app` / `admin`) ; les plugins s'en servent pour distinguer : « je n'ajoute cet élément que dans le gabarit app ».

`Csrf::field()` sort un champ CSRF caché global ; les scripts frontend en tirent le token. **Ne l'omettez pas.**

### Les variables disponibles

| Variable | Description |
| --- | --- |
| `$content` | Le contenu de la page, à sortir obligatoirement |
| `$title` | Le titre de la page, peut ne pas être défini |
| `$extraCss` | Un tableau d'URLs de styles supplémentaires, peut ne pas exister |
| `$extraJs` | Des URLs de scripts supplémentaires, peut ne pas exister |

L'assemblage de `$title` est identique à celui du noyau :

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Navigation

Les éléments de navigation sont fournis par `Nav::items($userId)` ; le noyau comme les plugins y ajoutent des entrées, donc ne les écrivez pas en dur dans le gabarit :

```php
<?php
$navUserId = \Nomen\Src\Session::get('user_id');
$navUserId = $navUserId ? (int)$navUserId : null;
$navItems = \Nomen\Src\Nav::items($navUserId);
?>
<?php foreach ($navItems as $item): ?>
    <a href="<?= htmlspecialchars($item['href']) ?>"><?= htmlspecialchars($item['label']) ?></a>
<?php endforeach; ?>
```

Chaque élément possède `key` / `href` / `label` / `icon`. `key` sert au traitement spécial (par exemple `notifications` reçoit un compteur de non-lus).

### Pied de page

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Il cherche d'abord `config/footer.php` (celui que le propriétaire du site modifie lui-même) ; s'il n'existe pas, il utilise le `partials/footer.php` de l'habillage actuel. Donc **l'habillage doit fournir un `partials/footer.php`** ; sinon, le pied de page restera vide tant que le propriétaire n'a rien configuré.

Variables utilisables dans le partiel : `$brand`, `$links`, `$layout`.

### Langue et RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

Les langues RTL doivent charger les styles en miroir :

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Le sélecteur de langue n'apparaît que lorsque le changement de langue est autorisé :

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Le tiroir mobile

`_mobile_menu` est un partiel du noyau ; l'habillage peut le remplacer. Utilisation :

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Si vous ne voulez pas de tiroir, ne le sortez tout simplement pas ; rien d'autre dans le noyau n'en dépend.

### Changement de thème

Dans le `app.js` du noyau se trouve `toggleTheme()` ; il suffit d'ajouter un bouton dans le gabarit pour l'utiliser :

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Évitez le flash au premier affichage : définissez `data-theme` avec un script inline avant le CSS (le squelette comme l'habillage officiel contiennent ce passage ; copiez-le tel quel).

## Les gabarits app / admin-app

Ces deux-là ne sortent que le squelette du document et les ressources ; l'interface est rendue par le frontend :

```php
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'app') ?>
    <?= $content ?>
    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <?= \Nomen\Src\ViteAssets::entry('src/entries/app.js') ?>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'app') ?>
</body>
```

- `ViteAssets::entry()` se charge de trouver le bon nom de fichier haché dans les artefacts de build ; n'écrivez pas `/assets/dist/app-xxxx.js` à la main.
- La version d'administration passe à `src/entries/admin.js` et ajoute `admin.css` dans le head.
- Ces deux pages **ne doivent pas** sortir d'en-tête ni de pied de page PHP ; les composants Vue se dessinent eux-mêmes ; une navigation en double se superpose sur deux couches.
- Ajoutez `<meta name="robots" content="noindex">` ; les pages après connexion ne devraient pas être indexées.

## Liste de contrôle

- [ ] Les trois gabarits sont présents
- [ ] Les trois hooks `layout.*` sont appelés, le troisième paramètre est correct
- [ ] `$content` est sorti
- [ ] `Csrf::field()` se trouve avant `</body>`
- [ ] `Footer::render()` est appelé et `partials/footer.php` existe
- [ ] `Plugins::styles()` / `scripts()` sont tous deux parcourus et sortis (c'est ainsi que se chargent les ressources des plugins)
- [ ] Les styles RTL sont branchés
- [ ] Sur mobile, la navigation ne s'écrase pas en un tas
