<h1>Campos del manifiesto</h1>

`plugin.json` es JSON estricto (no se pueden escribir comentarios `//`: una sola línea y el plugin entero no se carga). Como mínimo necesitas `name`, `version` y al menos uno de `autoload` / `boot`; añade el resto según lo necesites.

El manifiesto del esqueleto:

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## Resumen de campos

| Campo | Tipo | Descripción |
| --- | --- | --- |
| `name` | Cadena | Nombre visible, aparece en `/special/version` |
| `version` | Cadena | La versión propia del plugin, sin relación con la versión del núcleo |
| `description` | Cadena | **Escríbelo como frase fuente en inglés**; al renderizarse pasa por `t()`; las traducciones van en `i18n/<idioma>.json` |
| `license` | Cadena | Identificador SPDX, por ejemplo `Apache-2.0`, `GPL-3.0-only` |
| `author` | Matriz | Nombre(s) del autor, uno o más |
| `homepage` | Cadena | URL de la página de presentación del plugin, enlazada desde `/special/version` |
| `requires.Nomen` | Cadena | Restricción de versión como `>=1.2.0`, `>=1.5`; si no se cumple, se omite todo el plugin |
| `requires.php` | Matriz | Extensiones PHP necesarias; si falta una, se omite, p. ej. `["curl", "fileinfo"]` |
| `autoload` | Objeto | PSR-4: prefijo de espacio de nombres → directorio, relativo a la raíz del plugin |
| `boot` | Matriz | `[clase, método]`, se llama una vez después de todos los registros |
| `hooks` | Objeto | Nombre del evento → callback, ver [Hooks](hooks.nomen) |
| `nomenCode` | Objeto | Registrar etiquetas / funciones / directivas de NomenCode en el manifiesto |
| `provides` | Objeto | Hooks que tú mismo lanzarás → descripción; deben empezar por el slug del plugin más un punto; ver [Hooks propios](hooks.md#hooks-propios) |
| `specialPages` | Objeto | Páginas `/special/<slug>` |
| `adminPages` | Objeto | Páginas `/admin/<slug>` |
| `mounts` | Objeto | Declaraciones de puntos de montaje públicos; la página «Puntos de montaje de plugins» de la administración muestra y edita las rutas |
| `requires.plugins` | Objeto | Otros plugins de los que dependes; determinan el orden de carga; si faltan, no se carga |
| `requires.message` | Cadena | Explicar los prerrequisitos en NomenCode; sin ello, la administración lista el estado automáticamente a partir de las dependencias |
| `permissions` | Objeto | Declarar habilidades (abilities) y concesiones por defecto |
| `settings` | Objeto | Declarar campos de configuración; el núcleo los valida y almacena |
| `assets` | Objeto | Declarar estilos / scripts con dependencias y condiciones de página |
| `schedule` | Objeto | Declarar tareas programadas |
| `lifecycle` | Objeto | Callbacks de habilitar / deshabilitar / actualizar / desinstalar |

## Los dos tipos de requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

La comparación de versiones usa el `version_compare` de PHP; se aceptan formas como `>=`, `<` y `^`. En los números de versión quick-build (`1.5.0+qb.20261112`) se elimina la parte posterior a `+` antes de comparar, así que desarrollar contra una versión qb no requiere cambiar restricciones.

**Un requisito no cumplido no genera una página de error**: solo una línea en `error_log`, y `php bin/nomen plugins list` muestra `no habilitado` o `habilitado pero falló la carga`. Si te preguntas por qué un plugin no reacciona, empieza aquí.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

El prefijo debe terminar en `\\` (una barra invertida escapada en JSON). La clase `Nomen\Plugin\Example\Hooks` corresponde a `src/Hooks.php`. El nombre del archivo y el de la clase deben coincidir exactamente, incluidas las mayúsculas: Linux distingue mayúsculas y minúsculas, y las pruebas en minúsculas en Windows engañan.

Un plugin puede registrar varios prefijos, o escribir uno que no necesite ningún directorio `src/` (funciones hook puras escritas dentro de `boot`).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

Orden de registro: `autoload` → `hooks` → `provides` (solo registro) → `specialPages` → `adminPages` → `mounts` → **`boot`**. Así que `boot` puede usar directamente todo lo ya registrado, pero el código dentro de los hooks no puede suponer que `boot` ya se ejecutó (se ejecuta al final).

`boot` es adecuado para: registrar rutas (`Plugins::route()`), registrar páginas de administración (`Admin::page()`), registrar comandos (`Plugins::command()`) y registrar controladores de caché (`Cache::registerDriver()`).

No es adecuado para: consultas a la base de datos, enviar correos, escribir registros. `boot` se ejecuta en cada petición.

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- La dirección es `/special/<slug>`; el slug es la clave de aquí.
- `title` se escribe como frase fuente en inglés y pasa por `t()` al renderizarse.
- `access` puede ser `public`, `auth`, `admin` o `can:bookmarks.manage` (para varios se escribe `can:a|b`). `admin` exige haber iniciado sesión y ser administrador; `can:` exige sesión y tener esa capacidad; si no, 302 a la página de inicio de sesión o 403.
- `handler` devuelve una cadena HTML; el núcleo la pone dentro de la envoltura de la página especial (`templates/special.php`).

Detalles en [Páginas y rutas](pages-and-routes.nomen).

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` como cadena es el texto del menú; como `false`, la página queda fuera del menú (solo accesible directamente en `/admin/<slug>`).
- `ability` es la capacidad para ver la página y llamar a sus API de datos; si se omite, solo se exige `admin.access`. Los menús, las API de la página y los controladores se controlan según ella.
- `group` es el nombre del grupo de la barra lateral; si no se escribe, la página queda plana junto a las páginas del núcleo.
- Cuanto menor sea `order`, más adelante aparece.

Detalles en [Páginas de administración](admin-pages.nomen).

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

Un punto de montaje es una **declaración de un punto de entrada público**, no una ruta. Su función: la página «Puntos de montaje de plugins» de la administración lista qué dirección ocupa el plugin y el propietario del sitio puede cambiar la ruta; el cambio se escribe de vuelta en `config/plugins/<slug>.json` y el plugin la relee con `Plugins::config()`.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

Las rutas reales se siguen registrando en `boot` con `Plugins::route()`, tomando la ruta de `mountUrl()`: no la fijes a mano.

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- Al arrancar se ordena según esta tabla; los plugins dependidos se cargan primero.
- Una dependencia no instalada, no habilitada o que no cumple la versión significa: **este plugin no se carga en absoluto**; el motivo aparece en `error_log` y en `plugins list`.
- Las restricciones se escriben igual que `requires.Nomen`: `>=1.4`, `^1.4`, `~1.4.2`; la cadena vacía significa cualquier versión.
- Las integraciones que «funcionan si está presente y corren bien sin él» no pertenecen aquí; decide con `class_exists` / hooks.

## requires.message

Opcional, un fragmento de NomenCode que explica por qué se necesitan estos plugins. La página `/special/plugins` de la administración lo renderiza como texto descriptivo; sin ello: con dependencias se listan etiquetas de estado (habilitado / no instalado / versión demasiado antigua / falló la carga), y sin dependencias se muestra «no hay requisitos de plugins».

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` se escribe como frase fuente en inglés y pasa por `t()` antes de renderizarse; para traducirlo, copia la frase entera (incluida la sintaxis `{}`) en el `i18n/<idioma>.json` propio del plugin. La sintaxis está en [NomenCode](../nomencode.nomen).

## nomenCode

Un plugin puede registrar su propia sintaxis NomenCode sin tocar el núcleo. Una vez instalado, habilitado y con el autoload enganchado, el núcleo lo registra desde esta tabla:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}`, callback `($inner, $context)`.
- `functions`: `{references}` / `{references:arg|arg}`, callback `($args, $context)`.
- `directives`: `@cite|...`, valores iguales a las opciones de `NomenCode::registerDirective()`; para uso desnudo escribe `"bare": true`.
- Un callback que devuelve una cadena se escapa como texto plano; devolver `['html' => ...]` lo emite tal cual.
- También puedes llamar a `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` directamente en `boot`; el efecto es el mismo. La sintaxis está en [NomenCode](../nomencode.nomen).

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- Los nombres de habilidad usan letras minúsculas, dígitos y puntos; se recomienda un prefijo de plugin (`bookmarks.`) para que no choquen con el núcleo u otros plugins.
- `label` / `description` son claves de diccionario, pasan por `t()` al renderizarse.
- `defaults` solo rellena los huecos donde nadie ha decidido: las reglas escritas en la administración y `config/permissions.php` lo superan ambas. Una actualización del plugin que cambie los valores por defecto no revertirá silenciosamente las decisiones del propietario.
- La evaluación sigue basándose solo en capacidades: en el middleware de la ruta escribe `['can:bookmarks.manage']`, o en el código `Gate::can('bookmarks.manage')`. Para cualquier capacidad usa `Gate::canAny()` / `Gate::userCanAny()` o el middleware `can:a|b`.
- La comprobación de propiedad se llama en `boot` con `Permissions::register('bookmarks.edit', [...], $checker)`, o directamente con `Permissions::owns()`.
- El hook de filtro `gate.groups` puede añadir o quitar grupos al usuario según una fuente externa; `permissions.changed` se dispara tras cambios en reglas, roles, grupos personalizados y pertenencia de usuarios, para limpiar la caché o sincronizar con sistemas externos. Ambos se usan solo en código de plugin del lado del servidor.

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| Clave | Descripción |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | Se usa cuando no se ha guardado ningún valor; un valor inválido vuelve al valor por defecto del tipo y se registra |
| `label` / `description` | Claves de diccionario |
| `required` | Rechaza el guardado cuando se envía vacío |
| `secret` | No se muestra de nuevo en las exportaciones de la administración; solo aparece una máscara |
| `min` / `max` | Rango para campos numéricos |
| `max_length` | Longitud de truncamiento para cadenas |
| `pattern` | La expresión regular que debe cumplir la cadena, p. ej. `/^[a-z0-9-]+$/` |
| `options` | Valores candidatos para `enum` |

Los valores viven en `config/plugins/<slug>.settings.json`, no en el directorio del plugin, así que actualizar el plugin no los sobrescribe. Lectura y escritura:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

También se pueden cambiar desde la línea de comandos:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- Las rutas son relativas al directorio `assets/` del plugin; `styles` solo acepta `.css` y `scripts` solo `.js`.
- `deps` garantiza el orden señalando a otro archivo del mismo tipo; un error de escritura solo se registra, el recurso no se pierde.
- `when` es un comodín de ruta, `*` coincide con cualquier carácter; sin escribir, se carga en todo el sitio. `/admin*` coincide con `/admin` y con `/admin/users`.
- Cuanto menor sea `priority`, antes se emite; solo se compara entre recursos sin relación de dependencia.
- También puedes seguir registrando dinámicamente en `boot` con `Plugins::style()` / `Plugins::script()`; ambos se fusionan y deduplican.

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- Los ids de tarea sin punto reciben automáticamente un prefijo `<slug>.`; `every` está en segundos, mínimo 30.
- `daily_at` usa el `HH:MM` de la zona horaria del sitio; elige o esto o `every`.
- Las tareas aparecen en la lista de tareas de la página de configuración de la administración y también se ejecutan con `php bin/nomen schedule run`.
- Para más control (registro dinámico, tareas con condiciones), el hook `schedule.tasks` sigue disponible.

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- Solo se ejecutan con `php bin/nomen plugins enable/disable/upgrade/uninstall`; las peticiones normales no las tocan.
- Orden: migraciones → `install` (solo la primera vez) → `enable`. `enable` recibe un argumento que indica si es la primera instalación.
- `upgrade($from, $to)` solo se llama cuando cambia la versión del manifiesto; el `$purge` de `uninstall($purge)` significa que el propietario pidió limpiar la configuración del sitio.
- Una excepción en un callback aborta la habilitación / deshabilitación; la lista `enabled` no se escribe.
- Detalles y reversión en [Ciclo de vida](lifecycle.nomen).

## Errores comunes

| Síntoma | Causa |
| --- | --- |
| La lista de plugins muestra `habilitado pero falló la carga` y el registro dice «no invocable» | Un nombre de clase o método en `hooks` está mal escrito, o el prefijo de `autoload` no coincide con el `namespace` |
| Los cambios no surten efecto | Los archivos existen pero no se añadieron a `enabled`; o opcache no se ha refrescado |
| `plugin.json` declara `specialPages` y aun así 404 | Si las mayúsculas de la clave están bien, revisa si `handler` es invocable; los slugs de páginas especiales coinciden en minúsculas |
| La descripción sigue en inglés en el sitio chino | A `i18n/zh-hans.json` le falta esta entrada; la clave de `description` es la propia frase fuente en inglés |

Al leer configuración / variables de entorno, en las claves donde 0 es un valor legítimo (como un límite superior de un interruptor) **no uses `?:` como respaldo**: en PHP `"0"` es falsy, así que un 0 puesto por el usuario vuelve silenciosamente al valor por defecto sin que se vea ningún error. Usa `??` para arrays y una comprobación explícita de vacío para las variables de entorno:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
