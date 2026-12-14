<h1>Sobrescribir plantillas</h1>

La forma del skin de cambiar el aspecto es **poner un archivo con el mismo nombre**. Cuando el núcleo renderiza `login`, primero busca en el directorio del skin: si encuentra el tuyo, lo usa; si no, usa el del núcleo.

## Orden de búsqueda

`Response::view('login', $data)`:

1. del skin actual `skins/<skin>/templates/login.php`
1. del skin por defecto `skins/<default>/templates/login.php`
1. del núcleo `templates/login.php`

Las plantillas de plugins (`@<slug>/<name>`) tienen una capa más:

1. skin actual `skins/<skin>/templates/@example/list.php`
1. skin por defecto `skins/<default>/templates/@example/list.php`
1. el propio plugin `plugins/example/templates/list.php`

Por eso el skin puede **unificar también la apariencia de las plantillas de plugins** — esta es la clave para poder mantener plugins y skins por separado.

## Qué sobrescribir

| Lo que quieres cambiar | Sobrescritura | Notas |
| --- | --- | --- |
| Maquetación de la página de inicio de sesión | `templates/login.php` | Los nombres de los campos del formulario y el `action` no se pueden cambiar; si los cambias, el inicio de sesión deja de funcionar |
| Página de registro | `templates/register.php` | Igual que arriba |
| Página de inicio | `templates/home.php` | Si es solo maquetación, es más fácil cambiar el título y los botones desde «Página de inicio» en el panel de administración |
| Carcasa de las páginas especiales | `templates/special.php` | La usan la página de versiones y la página de licencia |
| Las cuatro páginas de recuperación de cuenta | `templates/recovery*.php` | Las cuatro forman un grupo; si cambias una, cambia todas |

Qué variables admite cada plantilla lo verás en la [Referencia de plantillas](../templates/index.nomen) — esa se genera desde todos los puntos donde se llama a `Response::view()`, así que es más fiable que una lista escrita a mano.

## Las variables las da quien llama

Las variables de la plantilla vienen del array de `Response::view('login', [...])`; el skin no puede pedir una variable extra de la nada. Si quieres que la plantilla tenga una variable más, solo puedes cambiando el código del núcleo — así que **al sobrescribir una plantilla, usa las variables originales tal cual**, no añadas las tuyas.

Un ejemplo real (variables de `templates/login.php`):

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

Al cambiar la maquetación, conserva todas estas variables y toca solo la estructura HTML y las clases.

## Carcasa de la página y jerarquía del contenido

El layout (`layouts/`) se encarga de la carcasa; la plantilla (`templates/`), del contenido. Son dos cosas separadas:

- Cambiar solo cabecera y pie → toca el layout
- Cambiar solo el interior de una página → toca la plantilla
- Cambiar los colores → toca las variables CSS (ver [Recursos estáticos](assets.nomen))

También puedes copiar todo el HTML de la página a la plantilla y dejar en el layout solo `$content`, y funcionará; pero entonces, cuando el núcleo actualice el layout (por ejemplo, añada un meta nuevo), te quedarás atrás. **Si puedes cambiar solo el layout, no copies la plantilla.**

## Los tres modos de la página de inicio

La página de inicio no es una plantilla fija; depende de cómo esté configurada «Página de inicio» en el panel de administración:

| Modo | Renderizado |
| --- | --- |
| Por defecto | `templates/home.php` |
| Página de Pages específica | `templates/home-page.php` (el contenido viene del contenido de la página) |
| `config/home-*.php` | `templates/home-custom.php` (carcasa; el contenido lo devuelve ese archivo) |

Sobrescribir `home.php` solo afecta al primer modo. Si el administrador cambia de modo, tu sobrescritura deja de aplicarse — es el comportamiento esperado, no un error.

## Los partials propios del skin

El skin puede tener sus propios `partials/` y usarlos en el layout directamente con `require`:

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**Los partials que no piensas sobrescribir no hay problema en escribirlos así**; pero si quieres que este partial también pueda ser reemplazado por otro skin (por ejemplo, si has hecho una familia de skins), ponlo en `templates/` y recógelo con `Skins::template()`:

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

Los dos partials públicos del núcleo (`_lang_picker`, `_mobile_menu`) usan exactamente este método; los skins pueden sobrescribirlos y los plugins pueden reutilizarlos.

## No toques los archivos del núcleo

`templates/` y `public/css/` son del núcleo; si los cambias en el skin, se sobrescribirán en la próxima actualización. Todos los cambios van en el directorio del skin:

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 发出
```

## Lista de verificación

- [ ] En las plantillas sobrescritas no falta ninguna variable
- [ ] El `method` / `action` de los formularios, los nombres de campo y el campo CSRF no se han tocado
- [ ] Has probado una vez cada uno de los tres modos de la página de inicio
- [ ] Al volver al skin por defecto, el sitio sigue funcionando con normalidad (significa que la sobrescritura no ha contaminado el núcleo)
