<h1>Páginas del sitio (Pages)</h1>

Escribe páginas Markdown en el sitio, sin montar un sitio de documentación aparte. Por defecto, colgadas en `/w`.

## Activación

Incluido en el paquete y activado por defecto. Punto de montaje:

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

El punto de montaje se puede cambiar en el panel de administración. `history` puede ser `public`, `editors` o `admin`; con `admin`, solo los administradores pueden ver el historial de páginas, y los visitantes normales (incluidos quienes pueden editar) obtienen un 404 al abrir la dirección del historial. `html` está activado por defecto; el HTML del cuerpo de la página pasa por un filtro de lista blanca; con `false` se escapa todo como texto. `sitemap` está activado por defecto, y `sitemap_interval` es el intervalo de regeneración (segundos, 60–86400, por defecto 3600); en cuanto cambia una página, cambia la clave de caché y la siguiente solicitud la regenera de inmediato.

## Crear páginas

Panel de administración → «Contenido» → Nuevo, o importa un directorio:

```bash
php bin/nomen plugins pages:sync                                        # 插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 导入目录
```

- Las páginas se pueden escribir en Markdown o NomenCode, y Pages detecta el formato por el contenido: `@nomencode` solo en una línea es una declaración y renderiza toda la página con NomenCode. Sin declaración decide la primera característica: de Markdown (`#` de encabezado, lista, enlace) o de NomenCode (`::` de encabezado, etiqueta en línea); si no aparece ninguna, se usa Markdown. Los encabezados y el índice lateral derecho se siguen generando igual.
- En el cuerpo se puede escribir HTML directamente: las etiquetas de bloque (`<div>`, `<table>`, `<details>`, etc.) terminan al encontrar una línea vacía, y las etiquetas en línea (`<b>`, `<span>`, `<a>`, etc.) se mezclan con el texto con normalidad. Las etiquetas y atributos pasan por una lista blanca; los scripts, los atributos de evento y las direcciones `javascript:` se descartan.
- Las páginas `@nomencode` y las plantillas de `templates/` también pueden usar HTML; después de expandir los parámetros de la plantilla, el contenido vuelve a pasar por el filtro.
- `--prefix` determina la ruta dentro del sitio (`local-docs/install`).
- `--update` sobrescribe las páginas existentes; sin él, solo se añaden las que faltan.
- El directorio se lee **recursivamente**; no pongas notas internas en el directorio importado.
- Los enlaces relativos `.md` se reescriben como direcciones internas del sitio; las referencias entre directorios deben usar direcciones absolutas.

Si añades `?view=nomenpagesraw` a la dirección de una página, puedes ver el cuerpo sin renderizar; la salida es `text/plain`. Los borradores solo están disponibles para quienes pueden editar.

## Historial

Cada guardado deja una versión; el botón «Historial» de la esquina superior derecha de la página permite comparar y restaurar. En la página de historial, los administradores pueden eliminar versiones individuales y también vaciar todo el historial de la página; el cuerpo de la página no se ve afectado. Eliminar versiones queda registrado en el registro de actividad.

## Barra lateral

`page_menus` tiene dos modos:

- `manual`: entradas escritas a mano en el panel (predeterminado en sitios antiguos).
- `auto`: se genera a partir del árbol de slugs; los subdirectorios forman un grupo, y el grupo de la página actual se expande. Las páginas nuevas aparecen automáticamente.

## Datos

Dos tablas que el plugin crea por sí mismo (`CREATE TABLE IF NOT EXISTS`, sin necesidad de ejecutar migraciones): `pages`, `page_menus`. Tras una actualización, un sitio antiguo añade automáticamente las nuevas columnas de `page_menus` en la primera visita.

## Notas detalladas

La lista de direcciones, los detalles de importación, la frontera entre plantillas y skins y las limitaciones de las capacidades de Markdown: consulta [Plugin oficial / Pages](plugins/pages.nomen).
