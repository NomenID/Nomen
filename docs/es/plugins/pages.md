<h1>Pages: documentación dentro del sitio</h1>

Escribe páginas Markdown dentro del sitio, sin necesidad de montar un sitio de documentación aparte. Por defecto está montada en `/w`.

## Instalación

Se incluye con el paquete y está habilitada por defecto:

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr'],
```

## Configuración

`config/plugins/pages.json`:

```json
{
    "base_path": "/w",
    "sitemap": true,
    "sitemap_interval": 3600
}
```

`base_path` es el punto de montaje. También se puede cambiar desde la página «Puntos de acceso» del panel de administración (modifica el mismo archivo). El plugin sustituye `/` y los valores vacíos por `/w` como valor por defecto, así que no esperes usarlo para colocar la documentación en la ruta raíz: chocaría con la página de inicio.

## Direcciones habilitadas

| Dirección | Quién | Función |
| --- | --- | --- |
| `GET /w` | Público | Página índice del directorio, lista las páginas agrupadas por directorio |
| `GET /w/{slug}` | Público | Página individual; el slug admite niveles (`local-docs/install`) |
| `GET /w/{slug}/edit` | Administrador | Editor de Markdown (el antiguo formulario directo; el panel ahora es una SPA) |
| `POST /w/{slug}/edit` | Administrador | Guardar |
| `POST /w/{slug}/delete` | Administrador | Eliminar |
| `POST /w/-/nav` | Administrador | Guardar la barra lateral |
| `GET /w/sitemap` | Público | El sitemap de la documentación (se genera automáticamente; `/w/sitemap.xml` es sinónimo) |
| `GET /w/assets/pages` | Público | La hoja de estilos de la documentación |

En el panel de administración, bajo «Contenido»: tres pestañas «Todo / Publicado / Borradores», más una página «Directorio» que gestiona la barra lateral y los registros de directorio.

## Sitemap

`/w/sitemap` (alias `/w/sitemap.xml`) se genera a partir de las páginas publicadas en la base de datos; no hay que actualizarlo a mano al crear, modificar o eliminar páginas. Los borradores no aparecen; la página `index` de un directorio se emite en la dirección del directorio (`/w/local-docs`), y `/w/local-docs/index` solo se conserva si el propio directorio también tiene una página con el mismo nombre. Las entradas de página llevan `lastmod`, y la respuesta lleva `ETag` y `Cache-Control: public, max-age=...` (máximo 3600 segundos).

`sitemap` está activado por defecto; `sitemap_interval` es el intervalo de regeneración (segundos, 60–86400, por defecto 3600). Tras crear, modificar, eliminar o importar páginas, la clave de caché cambia con ellas, de modo que la próxima petición la regenera y no se sigue sirviendo el sitemap antiguo.

Si el sitio tiene [tareas programadas](../ops/schedule.nomen) configuradas, `pages.sitemap` la pregenera según `sitemap_interval`; en sitios sin cron se calcula sobre la marcha en la petición y se cachea durante el mismo tiempo. Si `sitemap` se pone en `false`, `/w/sitemap` devuelve un 404, y el `/sitemap.xml` del núcleo también emite un `urlset` vacío.

El `/sitemap.xml` de la raíz del sitio lo proporciona el núcleo y es un índice que apunta al sitemap de esta documentación; `/robots.txt` también apunta a él.

## Caché

La lista de páginas se cachea 10 minutos; el HTML del cuerpo y el índice de la página se cachean 7 días según el hash del cuerpo; el sitemap se cachea `sitemap_interval` (por defecto 1 hora, lo refresca la tarea programada; si falta en una petición, se calcula sobre la marcha y se cachea el mismo tiempo). Crear, editar, eliminar, importar o cambiar el menú de directorios incrementa el número de generación en 1, así que las claves antiguas dejan de acertar de inmediato; cambiar una sola letra del cuerpo produce un hash nuevo. En el panel, «Configuración → Caché → Vaciar caché» lo limpia todo.

## Datos

Dos tablas que el propio plugin crea (`CREATE TABLE IF NOT EXISTS`, no hace falta ejecutar migraciones):

| Tabla | Qué guarda |
| --- | --- |
| `pages` | Páginas: slug, título, cuerpo (Markdown), estado, orden, resumen, fecha de actualización |
| `page_menus` | Registros de directorio: ruta, título, resumen, orden, `mode` (`auto` / `manual`) |

Las columnas de `page_menus` se **completan automáticamente**: en la primera visita tras actualizar un sitio antiguo a 1.2.0, el plugin hace `ALTER TABLE` por su cuenta para añadir `title` / `summary` / `sort_order` / `mode`; no hace falta ejecutar una migración a mano.

## Dos modos de barra lateral

- `manual`: escribes a mano una lista de entradas en el panel; es el valor por defecto en sitios antiguos y el comportamiento no cambia.
- `auto`: se genera sobre la marcha a partir del árbol de slugs. Los subdirectorios forman un grupo; **solo se expande la cadena donde está la página actual** y el resto queda contraído; Las hojas se ordenan por `sort_order` y luego por título. El título del grupo es un enlace al primer documento del grupo (preferentemente `index`): sin JS salta directamente, con JS el clic solo expande o contrae, y Ctrl / clic central abre una pestaña nueva como siempre.

Tras cambiar a auto, las páginas nuevas aparecen solas en la barra lateral; no hace falta añadir una a mano cada vez.

## Navegación de lectura

- **Índice de la página**: los h2 / h3 del cuerpo generan el índice; en pantallas anchas se coloca a la derecha y en pantallas estrechas se pliega en un bloque plegable «Índice de la página» sobre el cuerpo; no se muestra en páginas sin h2 / h3. Los títulos llevan anclas (`## Instalación` → `#Instalación`), así que se puede enlazar directamente a una sección.
- **Migas de pan**: una línea `Documentos / Directorio / Subdirectorio / Página actual` sobre el cuerpo. El nombre del directorio se toma del título en el registro del directorio; si no hay, del título de su página `index`; si tampoco, se reemplazan los guiones del slug por espacios.
- **Página anterior / siguiente**: en el orden de la barra lateral actual (igual que el menú escrito a mano); las páginas sin barra lateral se ordenan por `sort_order` dentro del mismo directorio.
- **Contraer la barra lateral**: en pantallas anchas, la barra izquierda y el índice derecho tienen cada uno un «Ocultar»; una vez ocultos, queda un botón pequeño sobre el cuerpo para expandirlos; El estado contraído se guarda en una cookie (`nomen_docs_panes`) y se mantiene al cambiar de página y al recargar. Por debajo de 1080px estos dos botones no se muestran.

## Importar Markdown

```bash
php bin/nomen plugins pages:sync                                # 导入插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs     # 导入某个目录
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix` es el prefijo de ruta dentro del sitio para la importación y determina el slug (`local-docs/install`).
- Para el título se mira primero `title` en el frontmatter; si no, el primer H1 del cuerpo (y se elimina esa línea del cuerpo); si no hay ninguno, se usa el nombre del archivo.
- `--update` sobrescribe las páginas existentes; sin él solo se rellenan los huecos y las páginas modificadas en el sitio no se sobrescriben. Cuando el archivo no escribe `sort:`, se conserva el orden ya establecido en el sitio.
- Los directorios se procesan de forma **recursiva**: no metas dentro del directorio a importar directorios que no quieras importar (por ejemplo, no pongas notas internas bajo `docs/`).
- Los enlaces relativos `.md` se reescriben automáticamente a `/w/<prefijo>/xxx`; las referencias que salen del directorio deben escribirse como direcciones absolutas, si no son enlaces rotos.

## Plantillas y skins

Las plantillas del cuerpo (`templates/page.php`, `templates/index.php`) están en el propio directorio del plugin y se cargan **directamente con `require`; un skin no puede sobrescribirlas**. La capa exterior usa el `templates/special.php` del núcleo, que un skin sí puede sobrescribir, así que la cabecera y el pie coinciden con el resto del sitio.

Para cambiar el diseño de las páginas de documentación:

- Cambiar la hoja de estilos: el CSS de `GET /w/assets/pages` (incluido en el plugin) o añadir reglas de anulación en tu propio skin.
- Cambiar la carcasa: sobrescribe la plantilla `special` del núcleo; ten en cuenta que trae las tres variables `hideTitle` / `pageClass` / `extraCss`.

## Trampas

- **`README` en el slug**: `/w/*` de Pages tiene una lista blanca de nginx (`pages-mount.conf`), así que palabras delicadas como slug no dan 404; pero no intentes recorridos de ruta con cosas como `..`.
- **Al cambiar `base_path`, las direcciones antiguas no redirigen**: los enlaces antiguos dan 404 directo, los enlaces internos se reescriben y los externos los gestionas tú.
- **El cuerpo solo existe en la base de datos**: páginas como `/w/readme` o `/w/download` se editan en el panel y no están en el repositorio; el `docs/` del repositorio es solo la fuente de importación.
- **Markdown no admite HTML en crudo**: primero `htmlspecialchars` y luego se renderiza; escribir `<div>` se mostrará literalmente como texto.

## Lista de comprobación

- [ ] `base_path` no choca con otras rutas
- [ ] La importación usó el `--prefix` correcto
- [ ] El modo de barra lateral es el adecuado (en sitios nuevos se recomienda auto)
- [ ] Los enlaces internos se repasaron; no hay ningún `/w/../`
