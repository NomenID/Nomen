# Plantillas: fragmentos comunes

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código. Las ediciones manuales se sobrescriben.
>
> Fuente: los puntos de llamada a `Response::view()` en el código y `docs-internal/docmeta/templates.json`

### _email_list

Fragmento de la lista de correos de la cuenta. Se renderiza en los detalles del usuario en el panel de administración y muestra el estado de verificación de cada correo y la marca del correo principal.

- Archivo: `templates/_email_list.php`
- Variables: `emails`, `maxEmails`, `recoveryMode`
- Nota: se renderiza con `Response::viewPartial` como una cadena incrustada en JSON; no es una página independiente.

### _lang_picker

Selector de idioma. Sin JS es un conjunto de enlaces normales que apuntan a `/special/lang`; con JS el script los convierte en un menú desplegable.

- Archivo: `templates/_lang_picker.php`
- Variables: ninguna (se incluye directamente con `include`, o el renderizador lo pasa completo mediante `$props` o similar)
- Nota: lo incluye el diseño del skin con `require`; las variables provienen del ámbito del diseño.

### _mobile_menu

Menú tipo cajón para móviles. La entrada de idioma solo tiene una vía: `/special/lang`; la página de inicio no lleva el parámetro `rt`.

- Archivo: `templates/_mobile_menu.php`
- Variables: ninguna (se incluye directamente con `include`, o el renderizador lo pasa completo mediante `$props` o similar)
- Nota: lo renderiza el diseño del skin con `viewPartial`.

### _site_sky

Fondo de cielo estrellado. El skin predeterminado lo usa como capa inferior de la página; los skins sin cielo estrellado no incluyen este archivo.

- Archivo: `templates/_site_sky.php`
- Variables: ninguna (se incluye directamente con `include`, o el renderizador lo pasa completo mediante `$props` o similar)
- Nota: lo incluye el diseño del skin con `require`; él mismo no recibe variables.

