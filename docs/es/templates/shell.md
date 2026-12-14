# Plantilla: envoltorio de la página

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla al cambiar código; las ediciones manuales se sobrescribirán.
>
> Fuente: los puntos de llamada a `Response::view()` en el código y `docs-internal/docmeta/templates.json`

### app-shell

El envoltorio de la aplicación Vue del frontend. Solo genera el punto de montaje y los datos iniciales; el contenido de la página lo gestiona el enrutador del frontend.

- Archivo: `templates/app-shell.php`
- Variables: `appProps`, `title`

### admin-shell

El envoltorio de la aplicación Vue de administración. Como en el frontend, es un punto de montaje + datos iniciales; el diseño lo aporta el `admin-app.php` del skin.

- Archivo: `templates/admin-shell.php`
- Variables: `appProps`

### special

El envoltorio de las páginas especiales. Páginas de versión, de licencia, de plugins: todas las páginas `/special/<slug>` usan esta capa.

- Archivo: `templates/special.php`
- Variables: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: pasa true para no renderizar el título de la página (lo usa el plugin Pages)
  - `pageClass`: una clase añadida al contenedor, por ejemplo `special-page--docs`
  - `extraCss`: un array de direcciones de hojas de estilo extra
