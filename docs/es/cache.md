<h1>Caché</h1>

El caché es una capa de aceleración, no un almacenamiento de datos. **Si el caché se cae, las páginas no deberían dar error — solo se vuelven más lentas.**

## Los cuatro backends

Administración "Ajustes" → "Caché":

| Valor | Descripción |
| --- | --- |
| `auto` (predeterminado) | Redis cuando esté disponible, si no, archivos |
| `redis` | fuerza Redis; pasa a archivos cuando no está disponible |
| `file` | archivos, en `data/cache/` |
| `db` | la tabla de base de datos `cache_items` |

El número de base de datos de Redis proviene de `redis.db` en `config/app.php`; `REDIS_DB` en `.env` lo sobrescribe. Cuando varios programas comparten un mismo Redis, **asigna una base de datos distinta a cada sitio**: con el mismo número de base, incluso prefijar las claves solo evita borrados accidentales — no impide que `SCAN` / `DBSIZE` vean las claves del otro.

Los plugins pueden registrar sus propios controladores:

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

Un controlador implementa `Nomen\Src\Cache\Driver` (`get` / `put` / `forget`; un fallo devuelve `null`). Para admitir el vaciado con un clic desde la administración, implementa también `flush()` de `Nomen\Src\Cache\Flushable` — **borrando solo tus propias claves**.

## Cadena de respaldo

```
backend seleccionado → file → none
```

Cada respaldo escribe una línea `[cache] ... no disponible` en el registro de errores. `none` no es un estado de error: todo funciona con normalidad, solo que hace una consulta real cada vez.

**Por qué volver a archivos en lugar de rendirse**: el caché de archivos no tiene dependencias externas y casi nunca se cae. Cuando Redis se cae, el sitio no debería caerse con él.

## Qué se almacena en caché ahora

| Contenido | Clave | TTL |
| --- | --- | --- |
| Página de versión `/special/version` | `special:version:<locale>` | 60 segundos |
| Comprobación de la "última versión estable" | `update_check.latest` | 30 minutos |
| Lista de páginas de Pages | `pages:v<generación>:all:<public\\|drafts>` | 10 minutos |
| HTML del contenido de Pages + índice | `pages:md:v<versión>:<hash del contenido>` | 7 días |
| Resultados de búsqueda (con el plugin search instalado) | `search:<sha1>` | `cache_ttl`, 300 segundos por defecto |

La página de versión tiene que leer los manifiestos de plugins / skins y los archivos de licencia; 60 segundos de caché bastan para frenar los escaneos repetidos. **La clave lleva la locale**: antes faltaba, y al cambiar de idioma toda la página se volvía inglesa (corregido en 1.3.5).

El caché del contenido de Pages se indexa por el **hash del contenido**: cambiar un carácter crea una clave nueva, y la entrada antigua expira sola.

## Invalidación al cambiar el contenido

Cada creación, edición, borrado, importación y cambio del menú de directorio de Pages llama a `Cache::bump('pages')`: el número de generación sube en uno, y todas las claves antiguas que coinciden con `pages:v<generación>:*` dejan de acertar de inmediato — no hace falta buscarlas una por una. La TTL es solo una red de seguridad.

Los plugins que cacheen "un conjunto de datos que caduca entero con un cambio" deberían hacer lo mismo:

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// Después del cambio de datos
Cache::bump('bookmarks');
```

## Vaciar el caché

Administración "Ajustes" → "Caché" → "Vaciar caché". Solo se borran las claves bajo **el prefijo de este sitio**:

- Archivos: borrar `data/cache/*.cache`
- Base de datos: vaciar `cache_items`
- Redis: sacar con `SCAN` los `nomen:cache:<hash del sitio>:*` y borrarlos — **no `FLUSHDB`**, otros programas pueden compartir la misma base de datos

Si el backend de un controlador de plugin no implementa `Flushable`, la administración avisa de que no se admite, en lugar de fingir que se vació.

Operaciones equivalentes desde la línea de comandos:

```bash
# Caché de archivos
rm -rf data/cache/*

# Redis: solo el prefijo de este sitio (el número de base está en REDIS_DB en .env)
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<hash del sitio>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

¿Cuándo hay que vaciar:

- Tras una actualización, la página de versión sigue mostrando el número antiguo (esperar 60 segundos también vale).
- Cambiaron los manifiestos de plugins / skins pero la página de versión no cambió.
- Se cambió el backend de caché; el caché de archivos antiguo ya no se lee (puedes borrar `data/cache/` manualmente).

## Tamaño y reclamación

El caché no debería tumbar el sitio por "llenarse". Cada capa tiene su propio límite:

| Backend | Reclamación |
| --- | --- |
| `file` | cada escritura tiene 1/50 de probabilidad de hacer limpieza: primero se borran los caducados; si supera `file_max_mb`, se borran los más antiguos primero hasta el 80 % |
| `db` | las filas caducadas se limpian al escribir; las entradas de más de 8 MB directamente no se cachean |
| `redis` | cada entrada tiene TTL y Redis la caduca; las de más de 8 MB directamente no se cachean |

**La `maxmemory-policy` de Redis es un parámetro a nivel de instancia: no mira prefijos ni bases de datos.** Si la instancia está en `noeviction`, todas las escrituras fallan cuando la memoria se llena (una escritura de caché que falla es un miss; una escritura de sesión que falla es desloguearte). El prefijo garantiza "al vaciar solo borramos lo nuestro", pero no "al llenarse solo expulsa lo nuestro". En una instancia compartida, pon la política en `volatile-lru` (expulsar solo claves con TTL), o levanta una instancia de Redis aparte para este sitio.

## Configuración

| Elemento | Ubicación |
| --- | --- |
| Elección del backend | `site_settings.cache.backend`, administración "Ajustes" |
| Límite del caché de archivos | `cache.file_max_mb` en `config/app.php` (predeterminado 64), o la variable de entorno `CACHE_FILE_MAX_MB` |
| Conexión Redis | la sección `redis` de `config/app.php`, `REDIS_*` en `.env` |
| Directorio del caché de archivos | `data/cache/` |

Cuando falla la conexión a Redis, las sesiones también hacen respaldo (`[Session] Redis no disponible, respaldo a almacenamiento de archivos`); ambas cosas se juzgan de forma independiente.

## Usarlo en plugins

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

Cuatro reglas:

- **Dale a las claves suficiente prefijo y dimensión** (`bookmarks:top`, no `top`). Varios plugins comparten un mismo espacio de caché.
- **Fija la TTL según "cuánto tiempo se aceptan datos viejos"**, no "cuanto más largo, mejor".
- **No metas en caché lo que debe estar en vivo**: saldos, comprobaciones de permisos y contadores de límite de peticiones no deberían pasar por el caché.
- **Cuando un conjunto caduca junto, usa `generation` / `bump`**; no llames `forget` uno a uno al guardar — olvidar uno es basura persistente.

## Trampas

- **Locale ausente en la clave**: los sitios multilingües sufren errores del tipo "página entera en inglés", y son difíciles de reproducir (hay que cambiar de idioma para verlos).
- **Mezclar Redis y archivos**: tras cambiar de backend las claves antiguas no se leen; no cuentes con que "volver atrás todavía acierta".
- **Tratar el caché como almacenamiento**: lo que un vaciado elimina no debe usarse como fuente de datos.
- **Dos cachés escribiendo cada una una copia**: no cachees los mismos datos una vez en el núcleo y otra en el plugin — la lógica de invalidación acabará descuadrándose.

## Lista de comprobación

- [ ] Producción usa Redis o `auto`
- [ ] Cada programa en un mismo Redis usa una base de datos distinta
- [ ] La política de una instancia Redis compartida no es `noeviction`
- [ ] Al vaciar solo se borra el prefijo de este sitio
- [ ] Todas las claves escritas por plugins tienen prefijo y TTL
- [ ] El directorio de caché está monitorizado (el caché de archivos tiene límite, pero el disco en sí también hay que vigilarlo)
