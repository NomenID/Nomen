<h1>nomen-ssr (skin ligero)</h1>

Sin cielo estrellado, sin tarjetas apiladas: el texto primero, lectura en columna estrecha. La página de inicio y la documentación las genera PHP directamente.

> **Desde el 2026-11-25 ya no se distribuye con el paquete de lanzamiento.** Instálalo manualmente cuando lo necesites: `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`, luego añade `nomen-ssr` a `enabled` en `config/skins.php`. Si el sitio se actualizó desde un paquete antiguo, la actualización eliminará la copia vieja que traía el paquete; si aún quieres usarlo, instálalo primero y añade `skins/nomen-ssr` a `protect` en `config/autoupdate.php`.

## Directorio

```
nomen-ssr/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：极简页头、窄栏正文、朴素页脚
│   ├── app.php            应用区（仍然要 Vue 外壳）
│   └── admin-app.php      后台
├── partials/footer.php
├── templates/home.php     覆盖核心首页，改成文字优先的版式
└── i18n/
```

## Características

- **`templates/home.php`** sobrescribe la página de inicio predeterminada del núcleo: un título, un párrafo de descripción y unos pocos enlaces, sin tarjetas de capacidades ni grupos de botones.
- **Sin cielo estrellado**: no hace `require` de `_site_sky`, así que el fondo de la página es simplemente `--color-bg`.
- **Columna estrecha**: `max-width` se reduce y el interlineado se relaja, adecuado para textos largos.
- **Sigue usando el CSS del núcleo**: no escribe una hoja de estilos aparte; cambiar a él solo altera el diseño y el aspecto de la página de inicio.

## Cuándo elegirlo

- El sitio se dedica sobre todo a escribir documentación (junto con el plugin Pages) y los visitantes vienen a leer.
- El servidor es débil y quieres cargar menos (su diseño no tiene adornos de sobra).
- No te gusta el aspecto del cielo estrellado oscuro.

## Diferencias con el skin predeterminado

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| Fondo estrellado | Sí | No |
| Página de inicio | Página predeterminada del núcleo (título + botones + secciones) | Sobrescrita con un diseño que prioriza el texto |
| Páginas de autenticación | Tarjetas centradas | Mismos estilos del núcleo, columna estrecha |
| Pie de página | Copyright + enlaces + Powered by | Las mismas tres cosas, más sobrio |
| Artefactos del front-end | Necesarios | **Necesarios** (la zona de aplicación y el panel son Vue; esa parte no se puede ahorrar) |

**No es un skin «sin JS»**: `/dashboard`, `/settings` y `/admin` siguen siendo aplicaciones Vue de una sola página. Lo que ahorra es la decoración de la primera pantalla, no el framework del front-end.

## Trampas

- **Sobrescribe `home.php`**: cuando el administrador cambia la página de inicio a «Página de Pages» o «Plantilla personalizada» desde el panel, esta sobrescritura deja de aplicarse.
- **Columna estrecha + tablas anchas**: las tablas grandes de la documentación se desbordan horizontalmente; los estilos de Pages ya lo manejan, pero ten en cuenta `overflow-x: auto` al escribir tus propias plantillas.
- **No borres `app.php`**: alguien pensó que «un skin SSR no necesita Vue» y lo eliminó, y `/dashboard` devolvió un 500 directo.

## Código fuente

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr) (Apache-2.0)
