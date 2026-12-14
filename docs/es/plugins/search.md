<h1>Search：búsqueda en el sitio</h1>

Busca páginas de documentación publicadas por palabra clave. Por defecto consulta la base de datos y funciona desde la instalación; cuando haya muchas páginas, puedes conectar Meilisearch / OpenSearch / Elasticsearch.

**Se incluye con el paquete pero está desactivado por defecto** — no todos los sitios necesitan un buscador en la portada.

## Instalación

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Sin el plugin Pages no encuentra nada (lo que busca es la tabla `pages`).

## Configuración

`config/plugins/search.json` (si no creas este archivo, se usa el motor de base de datos):

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

La configuración completa para cambiar a un motor externo está en [backends de búsqueda](../integrate/search-backends.nomen).

## Rutas que abre

| Ruta | Función |
| --- | --- |
| `GET /search?q=<词>&page=<页>` | Página de búsqueda |
| `GET /nomen-api?action=query&list=search&srsearch=<词>` | Forma de API |

El punto de montaje es `/search` por defecto; se puede cambiar en el panel con «Puntos de acceso».

## Comandos

```bash
php bin/nomen plugins search:reindex            # 补新增的页面
php bin/nomen plugins search:reindex --fresh    # 清空后全量重建
```

Con el motor `db`, este comando no hace nada (la base de datos no necesita índice).

## Cómo busca

| Motor | Comportamiento |
| --- | --- |
| `db` | Busca en títulos y cuerpo de `pages` con `LIKE '%词%'`, con índices y paginación |
| `meilisearch` | Envía los documentos y ordena por relevancia de Meilisearch |
| `opensearch` / `elasticsearch` | Igual, mediante sus propias APIs HTTP |

**Cuando un motor externo no está disponible, se vuelve automáticamente a la base de datos**; la página de búsqueda no muestra errores, solo que los resultados y la velocidad son los de la base de datos. Así que si «configuraste Meili pero no parece que haga efecto», mira primero el registro de errores.

## Caché

Los resultados se cachean durante `cache_ttl` segundos según «motor + palabra clave + número de página + resultados por página» (por defecto 300). Después de editar el contenido de una página, la búsqueda lo refleja en un máximo de 5 minutos. Poner `0` desactiva la caché.

## Errores comunes

- **Los borradores no entran en el índice**. Solo se envían las páginas `published`, así que es normal que el contenido recién escrito no aparezca.
- **Segmentación del chino**: el motor de base de datos es `LIKE` y empareja el chino literalmente, sin necesidad de segmentación; con Meilisearch hay que elegir el tokenizador correcto para chino, o los resultados empeoran.
- **`--fresh` deja un hueco**: primero vacía y luego rellena; durante ese intervalo la búsqueda está vacía. Si un sitio grande necesita cero interrupciones, no uses `--fresh`; consulta el método de intercambio de índices en [backends de búsqueda](../integrate/search-backends.nomen).
- **La página de búsqueda hay que añadirla a la navegación uno mismo**. El plugin no pone una entrada en la navegación principal; añádela con el hook `nav.items`, o simplemente déjala fuera del menú del panel.

## Lista de verificación

- [ ] Añadido en `enabled`
- [ ] El plugin Pages también está activado
- [ ] `/search?q=测试` devuelve resultados
- [ ] El motor externo ejecutó `search:reindex` y el número coincide
- [ ] Hay una entrada en la navegación (si se desea)
