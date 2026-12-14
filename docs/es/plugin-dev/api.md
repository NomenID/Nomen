<h1>API del sitio</h1>

`/nomen-api` es una interfaz de solo lectura para que programas externos obtengan datos; los parámetros siguen la convención de MediaWiki: `action=query` más `meta` / `list` / `titles`. El núcleo solo proporciona información del sitio; los módulos relacionados con páginas los registra el propio plugin Pages — otros plugins también pueden colgar sus propios módulos en `boot`.

## Registro

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

Los cuatro métodos de registro tienen la misma firma: `(nombre, callback, permiso, descripción)`. El permiso admite tres valores:

| Valor | Quién puede leer |
| --- | --- |
| `public` | Cualquiera puede leer, incluso sin iniciar sesión |
| `admin` | Sesión de administrador, o `Authorization: Bearer` con un token OAuth de administrador |
| Nombre de una capacidad, p. ej. `users.manage` | La cuenta correspondiente a la sesión o al token posee esa capacidad (regístrala antes con `Permissions::register()`) |

**Un nombre de permiso mal escrito provoca directamente un 500**, no se trata como public. Es intencionado: los errores de verificación de permisos deben ser ruidosos.

Los nombres de capacidades se registran en el `boot()` del plugin; entonces aparece una columna más en la página de «Permisos» del panel de administración, y el administrador del sitio decide a qué grupo asignarla:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## Los cuatro tipos de módulo

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

El array devuelto se usa directamente como cuerpo de la respuesta.

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

El array devuelto se incorpora a `query`. Una clave `continue` se eleva al nivel superior (igual que en MediaWiki); el cliente la usa para paginar.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);   // slug => 字段
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

El núcleo compone `query.pages` en el orden de `titles`; los que no aparezcan en la respuesta se marcan como `missing`. **El orden lo garantiza el núcleo**, tú solo tienes que devolver el array.

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

Se fusiona en el mismo nivel de `query`; es adecuado para «pequeñas estadísticas a nivel de sitio».

## Parámetros

`$params` son los parámetros de consulta ya analizados: además de `action` / `format`, `limit`, `offset`, `titles`, etc., se pasan ya desglosados; `titles` es un array (separado por `|`). **No des por sentado que las claves no pasadas existen**; ponles a todas un valor predeterminado.

Pon tú mismo un tope a `limit`. No dejes que una sola petición extraiga la tabla entera — la API es pública y la rastrearán.

## Errores

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

La salida es uniforme:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` llama directamente a `exit`, así que no hace falta un `return` posterior.

## Operaciones de escritura

El núcleo solo se encarga de la**lectura**. Para ofrecer una interfaz de escritura, valida tú mismo:

- Sesión + CSRF: `Api::requireAdmin()` gestiona el permiso; el CSRF lo verificas tú con `Csrf::verify()`
- Token Bearer: diseña el tuyo; no reutilices los tokens de otros en `oauth_access_tokens`

Colocar una interfaz de escritura en `/nomen-api` exige cuidado: su interruptor general está pensado para «datos de solo lectura»; si el administrador del sitio lo apaga, tus interfaces de escritura desaparecen con él. Si necesitas operaciones de escritura, normalmente es más claro abrir una ruta normal aparte.

## Interruptor general

En «Ajustes» del panel de administración está `api.nomen_api`, activado por defecto. Si lo apagas, todo `/nomen-api` responde 404, incluidos los módulos que hayas registrado.

`action=help` lista todos los módulos instalados — **escribe bien el texto de descripción (el cuarto argumento)**, es la única vía por la que otros descubrirán tu módulo.

## Pruébalo

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Sin URLs limpias en local, la ruta es `/index.php?page=nomen-api&action=...` (ver [modo sin URLs limpias](../config.nomen)).

## Lista de comprobación

- [ ] Cada módulo tiene una descripción comprensible en `action=help`
- [ ] `limit` tiene un tope
- [ ] `titles` no rompe con 200 valores de una vez (consultar por lotes)
- [ ] Los módulos públicos no exponen privacidad del usuario (nada de correos, IPs ni ids internos)
