<h1>Búsqueda</h1>

La búsqueda es un plugin incluido en el paquete (`plugins/search/`) y **no está activada por defecto**. Busca en las páginas publicadas del plugin Pages; los borradores no aparecen.

## Activar

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

```json
// config/plugins/search.json（不写也能用，全走默认值）
{
    "base_path": "/search",
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

`base_path` es el punto de montaje; también se puede cambiar desde «Puntos de acceso» en el panel de administración.

## Motores

| `engine` | Descripción |
| --- | --- |
| `db` (predeterminado) | Hace `LIKE` sobre la tabla `pages`; los aciertos en el título van primero. No hay que instalar nada |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Igual que OpenSearch; la configuración se escribe en la sección `elasticsearch` |

Cuando el motor externo no se puede conectar, **se vuelve automáticamente a `db`**, solo se escribe una línea en el registro y el cuadro de búsqueda no da 500.

## Crear el índice

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` no necesita crear índice. `--fresh` tiene una ventana (primero borra, luego rellena); cómo logran los sitios grandes cero interrupciones, ver [Backends de búsqueda](integrate/search-backends.nomen).

## Interfaz

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Devuelve `total`, `engine`, `results` de `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## Detalles

Opciones de configuración, caché, segmentación de palabras chinas, ventana de reconstrucción: ver [Plugin oficial / Search](plugins/search.nomen) y [Backends de búsqueda](integrate/search-backends.nomen).
