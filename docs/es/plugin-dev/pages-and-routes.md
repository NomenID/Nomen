<h1>Páginas y rutas</h1>

Un plugin puede exponer direcciones de tres maneras, cada una con un propósito distinto:

| Forma | Dirección | Adecuado para |
| --- | --- | --- |
| Página especial | `/special/<slug>` | Páginas de estado, páginas informativas, páginas de verificación para administradores |
| Punto de montaje + ruta | La defines tú; por defecto `/example` | La entrada principal del plugin; el administrador del sitio puede cambiar la ruta |
| Solo registrar una ruta | Ruta fija | Interfaces internas, salidas de recursos, direcciones de callback |

## Página especial

Basta con registrarla en el manifiesto; no hace falta escribir una ruta:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

El slug puede incluir barras: `"pages/allpages"` corresponde a `/special/pages/allpages`; no se exige usar un prefijo propio del plugin.

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- El manejador devuelve una **cadena HTML**; el núcleo la coloca en la plantilla `templates/special.php` (el título y las migas de pan los gestiona esa plantilla).
- `access` es `public`, `auth`, `admin` o `can:bookmarks.manage` (para varios se escribe `can:a|b`). `auth` redirige con 302 a la página de inicio de sesión con la URL de retorno si no hay sesión; `admin` además bloquea a los no administradores; `can:` exige sesión y la capacidad correspondiente.
- `styles` es una lista de direcciones de hojas de estilo adicionales que aparecen en el \<head\> de la página; los archivos de estilo los sirves tú mediante una ruta o un punto de montaje.
- `title` se escribe como frase original en inglés y se pasa por `t()` al renderizar.

La ventaja de las páginas especiales es que no tienes que ocuparte de nada: la dirección es fija, no ocupan sitio en la navegación y la plantilla es coherente con la skin del sitio. **Si puedes usar una página especial, no inventes tu propia ruta.**

## Punto de montaje + ruta

El punto de montaje declara «qué dirección pública ocupa este plugin»; el administrador del sitio puede verla y cambiarla en la página «Puntos de acceso» del panel de administración:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` se refiere al nombre de la clave en `config/plugins/<slug>.json`. Cuando el administrador cambia la ruta, la escribe en ese archivo y el plugin la vuelve a leer:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` devuelve `null` cuando el plugin no está instalado; dentro de tu propio sitio puedes limitarte a usar el valor por defecto.

Las rutas deben registrarse en `boot`, tomando la ruta de `basePath()`:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### Parámetros de ruta

`{name}` coincide con un segmento (sin `/`); `{path:.*}` coincide con varios segmentos. Los parámetros se pasan al manejador por su **nombre**:

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

El nombre debe coincidir exactamente con el que aparece dentro de `{}`. Si escribes `$name` cuando en la ruta está `{slug}`, se producirá un error de parámetros.

Hay dos formas de escribirlo:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Middleware

El tercer argumento es un array de middleware:

| Nombre | Efecto |
| --- | --- |
| `auth` | Sin sesión iniciada, 302 a `/login`, con dirección de vuelta |
| `admin` | Además de `auth`, exige ser administrador; si no, 403 |
| `can:<capacidad>` | Exige que el usuario actual tenga esa capacidad; si no, 403. Para varios se escribe `can:a\|b`; basta con que pase uno |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

En los manejadores POST debes validar el CSRF tú mismo (`Csrf::verify()`); la capa de rutas no lo hace.

## Dos guardas globales

Las dos guardas, correo sin verificar y «modo de recuperación», se ejecutan antes de las rutas:

- Las cuentas con correo sin verificar reciben un 302 a `/activate`. Las páginas del plugin no están en la lista blanca, **así que no cuentes con ofrecer páginas a los usuarios sin verificar**.
- Cuando el modo de recuperación está activo, las páginas normales quedan bloqueadas, pero las interfaces POST del plugin siguen siendo accesibles. Si de verdad hay que bloquear algo, decide tú mismo:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Orden de las rutas

Las rutas del plugin se registran **antes** que las del núcleo; una ruta exacta con el mismo nombre será sobrescrita por el núcleo. Por tanto:

- un plugin no puede sobrescribir una dirección (es intencional);
- una ruta comodín demasiado amplia (por ejemplo `/{path:.*}`) interceptará todas las direcciones del núcleo; no lo hagas.

## Recursos estáticos

Hay dos formas:

1. El directorio `assets/` + `/plugin-assets/<slug>/<path>`; el núcleo ya lo tiene registrado, solo tienes que declarar los estilos:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Registrar tu propia ruta para servir archivos (cuando se necesita comprobar permisos, o cuando el archivo no está en `assets/`). El `/plugin-assets/` del núcleo solo sirve tipos de la lista blanca (css, js, imágenes, fuentes, json), y la ruta no puede salir de `assets/`.

Los detalles están en [Plantillas y recursos](templates-and-assets.nomen).

## Un ejemplo completo

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $数据, 'default')` usa el diseño por defecto del sitio; si quieres que el plugin lleve su propio diseño, escribe `'@<slug>/<布局名>'`; la skin aún puede sobrescribirlo.
