<h1>Backends de búsqueda</h1>

El plugin de búsqueda (`search`) consulta la base de datos directamente por defecto y funciona en cuanto se instala. Cuando hay muchas páginas, puedes pasar a Meilisearch, OpenSearch o Elasticsearch.

**Confirma que de verdad lo necesitas antes de cambiar de backend**: el backend de base de datos sigue funcionando a escala de decenas de miles de páginas (consultas `LIKE` + índice); pasar a un backend externo significa un servicio más que mantener, respaldar y que puede caerse.

## Configuración

`config/plugins/search.json`:

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<clave-de-búsqueda>",
        "index": "nomen_pages"
    }
}
```

| Clave | Descripción |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | Resultados por página, 1–50, por defecto 10 |
| `cache_ttl` | Caché de resultados en segundos, por defecto 300; `0` desactiva la caché |
| `<engine>` | Parámetros de conexión del backend correspondiente |

Parámetros de cada backend:

| Backend | Claves |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` puede ir sin la barra final; el código lo gestiona. `index` es `nomen_pages` por defecto.

**Si el backend está mal configurado o no se puede alcanzar, se vuelve automáticamente a la base de datos**; la página de búsqueda no muestra error, solo es más lenta. Así que si "Meili está configurado pero parece no tener efecto", mira primero el registro de errores.

## Construir el índice

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- Sin `--fresh`: solo se añaden documentos nuevos (se escriben sobrescribiendo por slug).
- Con `--fresh`: **primero se vacían todos los documentos del índice homónimo** y luego se envía el conjunto completo.

Cuando `engine` es `db`, este comando no hace nada y te dice directamente que no hace falta construir un índice.

## La ventana de una reconstrucción completa

`--fresh` significa "vaciar en el sitio y volver a llenar": entre el vaciado y el fin, la búsqueda no devuelve nada. Con solo unos cientos de páginas son segundos; con decenas de miles pueden ser decenas de segundos.

**Si el sitio es grande y no quieres interrupciones**, no uses `--fresh`; hazlo en dos pasos:

1. Crea a mano un nombre de índice nuevo en Meilisearch (p. ej. `nomen_pages_new`), apunta el `index` de `config/plugins/search.json` a él y ejecuta una vez `search:reindex` sin `--fresh` (el índice nuevo ya está vacío de entrada).
1. Cuando termine, cambia `index` de vuelta al nombre real, intercambia atómicamente con `POST /swap-indexes` de Meilisearch y borra el índice antiguo.

**Los sitios cuyo disco no cabe con las dos copias "vieja + nueva" tienen que decidirlo por sí mismos**: `--fresh` deja un hueco, y el swap necesita espacio extra.

## Dónde vive Meilisearch

En una máquina con discos mecánicos, **el índice debe ir en un disco rápido**. Medido: poner el índice LMDB de Meilisearch en un disco lento llevó la latencia de búsqueda de 60 ms a 9,6 segundos. Los registros y respaldos con acceso secuencial van bien en un disco lento; los datos con mucha lectura aleatoria, no.

```bash
# confirma el directorio de datos
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

En producción, dale a Meilisearch al menos su propio proceso y un `master_key`; para `api_key` usa una clave de búsqueda de solo lectura y nunca pongas la admin key en la configuración del plugin — el plugin solo necesita escribir documentos y buscar.

## Qué entra en el índice

El plugin envía **páginas publicadas de Pages**: título, resumen, cuerpo en texto plano, slug y hora de actualización. Si no se encuentra nada en la página de búsqueda después de `--fresh`, revisa en este orden:

1. Si la página es `published` (los borradores nunca entran en el índice).
1. Si el número de filas de la salida de `search:reindex` coincide con el número de páginas del área de administración.
1. Si el nombre de `index` en el backend coincide con la configuración (mayúsculas/minúsculas y si se ha colado un espacio de más).

## La página de búsqueda

El punto de montaje es `/search` por defecto y se puede cambiar en "Puntos de conexión" del área de administración. La cadena de consulta es `?q=` y el número de página `?page=`.

También puedes usar la API del sitio:

```
GET /nomen-api?action=query&list=search&srsearch=<palabra-clave>
```

Los resultados llevan un campo `engine` que muestra qué backend respondió esta vez — útil al solucionar problemas.

## Caché

`cache_ttl` es 300 segundos por defecto. Los resultados de búsqueda se guardan en caché por "backend + palabra clave + número de página + cantidad por página", así que:

- Tras editar el contenido de una página, la búsqueda solo lo refleja como mucho en 5 minutos; limpia la caché para verlo al instante.
- El backend de caché es el común del sitio (Redis / archivos / base de datos); sin Redis, termina en archivos.

## Lista de verificación

- [ ] `engine` está bien escrito
- [ ] `host` es alcanzable desde este sitio (`curl http://127.0.0.1:7700/health`)
- [ ] `api_key` es una clave de búsqueda, no la master key
- [ ] `search:reindex` se ejecutó y los números coinciden
- [ ] En un sitio grande, se confirmó antes de reconstruir que el margen de disco y la ventana vacía eran aceptables
- [ ] El tiempo de caché se ajustó a la frecuencia de actualización del contenido
