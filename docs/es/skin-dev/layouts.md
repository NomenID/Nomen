<h1>Diseño</h1>

El diseño es la carcasa de la página: `<html>`, head, cabecera, pie de página y scripts. La plantilla del núcleo solo se encarga del contenido; `Response::view()` renderiza el contenido como cadena y lo coloca en `$content`, y luego hace `require` del diseño.

Los tres diseños tienen responsabilidades distintas y también se escriben de forma distinta:

| Diseño | Características |
| --- | --- |
| `default` | Salida PHP completa: la navegación de la cabecera, el pie de página, el cajón móvil y los scripts están todos aquí |
| `app` | Solo el punto de montaje y los recursos; la carcasa de la interfaz la renderizan los componentes del frontend |
| `admin-app` | Igual que el anterior, para el área de administración |

## El diseño predeterminado

La estructura de la versión esqueleto (`layouts/default.php`):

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

### Las cuatro líneas que no deben faltar

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` se encarga de emitir los metadatos del núcleo (generator / versión / skin / idioma), además del contenido head de los plugins. Si faltan, esas etiquetas desaparecen.
- `body.start` / `body.end` son los lugares donde los plugins añaden scripts y superposiciones.
- El tercer parámetro es el nombre del diseño (`default` / `app` / `admin`); los plugins lo usan para distinguir: «esto solo lo añado en el diseño app».

`Csrf::field()` emite un campo CSRF oculto global; los scripts del frontend obtienen el token de él. **No lo omitas.**

### Qué variables hay

| Variable | Descripción |
| --- | --- |
| `$content` | El contenido de la página; debe emitirse |
| `$title` | El título de la página; puede no estar definido |
| `$extraCss` | Un array con direcciones de estilos adicionales; puede no existir |
| `$extraJs` | Direcciones de scripts adicionales; puede no existir |

La composición de `$title` es igual que en el núcleo:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Navegación

Los elementos de navegación los proporciona `Nav::items($userId)`; tanto el núcleo como los plugins añaden elementos, así que no los fijes en el diseño:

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

Cada elemento tiene `key` / `href` / `label` / `icon`. `key` sirve para el tratamiento especial (por ejemplo, `notifications` recibe un contador de no leídos).

### Pie de página

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Primero busca `config/footer.php` (el que modifica el propio propietario del sitio); si no existe, usa el `partials/footer.php` del skin actual. Así que **el skin debe traer un `partials/footer.php`**; de lo contrario, el pie de página quedará vacío cuando el propietario no lo haya configurado.

Variables disponibles dentro del parcial: `$brand`, `$links`, `$layout`.

### Idioma y RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

Los idiomas RTL deben cargar los estilos en espejo:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

El selector de idioma solo aparece cuando está permitido cambiar:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### El cajón móvil

`_mobile_menu` es un parcial del núcleo; el skin puede sobrescribirlo. Uso:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Si no quieres cajón, no lo emitas en absoluto; ninguna otra parte del núcleo depende de él.

### Cambio de tema

En el `app.js` del núcleo está `toggleTheme()`; basta con añadir un botón en el diseño para usarlo:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Evita el parpadeo en la primera pantalla: define `data-theme` con un script en línea antes del CSS (el esqueleto y el skin oficial incluyen este fragmento; cópialo tal cual).

## El diseño app / admin-app

Estos dos solo emiten el esqueleto del documento y los recursos; la interfaz la renderiza el frontend:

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

- `ViteAssets::entry()` se encarga de encontrar el nombre de archivo correcto con hash en los artefactos de compilación; no escribas `/assets/dist/app-xxxx.js` a mano.
- La versión de administración cambia a `src/entries/admin.js` y añade `admin.css` al head.
- Estas dos páginas **no** deben emitir cabecera y pie de página PHP; los componentes Vue se dibujan solos; la navegación duplicada se apila en dos capas.
- Añade `<meta name="robots" content="noindex">`; las páginas tras iniciar sesión no deberían indexarse.

## Lista de verificación

- [ ] Los tres diseños están presentes
- [ ] Se han llamado los tres hooks `layout.*` y el tercer parámetro está bien escrito
- [ ] `$content` se emite
- [ ] `Csrf::field()` está antes de `</body>`
- [ ] `Footer::render()` se ha llamado y `partials/footer.php` existe
- [ ] Tanto `Plugins::styles()` / `scripts()` se recorren y se emiten (así se cargan los recursos de los plugins)
- [ ] Los estilos RTL están conectados
- [ ] En el móvil la navegación no se amontona
