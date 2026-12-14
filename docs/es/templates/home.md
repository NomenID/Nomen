# Plantillas: página de inicio

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla después de cambiar el código: las ediciones manuales se sobrescriben.
>
> Fuente: puntos de llamada a `Response::view()` en el código y `docs-internal/docmeta/templates.json`

### home

La página de inicio predeterminada. Salida PHP pura; el título, el subtítulo y los botones se leen de la configuración del sitio, y las secciones del cuerpo las decide el hook `homepage.sections`.

- Archivo: `templates/home.php`
- Variables: `home`, `brand`, `urls`, `links`

### home-page

El envoltorio cuando la página de inicio apunta a una página de Pages. Introduce el cuerpo de la página en el armazón del sitio sin maquetación adicional.

- Archivo: `templates/home-page.php`
- Variables: `page`, `html`

### home-custom

El envoltorio para plantillas de página de inicio personalizadas. El HTML devuelto por `config/home-*.php` se incrusta directamente; el sitio oficial lo usa para montar `home-nomenid.php`.

- Archivo: `templates/home-custom.php`
- Variables: `body`
