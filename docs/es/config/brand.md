# config/brand.php

> Esta página la genera `code-scripts/docgen.php`; tras cambiar el código solo hay que regenerarla — los cambios manuales se sobrescriben.
>
> Fuente: `config/brand.php`

Valores de respaldo relacionados con la marca: nombre del sitio, dirección, correo de soporte, icono, copyright del pie de página, enlaces legales. El asistente de instalación y los "Ajustes" del panel de administración escriben en `installed.php` y en la base de datos; los literales de aquí solo son valores iniciales. Lo que cambie en el panel de administración no se escribe de vuelta aquí.

18 elementos en total.

## Elementos de configuración

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | Icono del sitio: se usa en la cabecera, el favicon y el pie de página. Vacío = el icono de Nomen incluido. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | Imagen de vista previa social (og:image). Muchas plataformas rechazan SVG, por lo que es independiente del icono del sitio. Por defecto usa la portada incluida de 1200x630; configura tu propia imagen o déjalo vacío para omitir og:image. |
| `loading_logo` | — | false | Usa el icono del sitio como marca de carga en el primer renderizado. Por defecto false: usar siempre la marca Nomen incluida, para que la animación de carga siga siendo reconocible tras sustituir el icono del sitio. |
| `copyright` | `BRAND_COPYRIGHT` | '' | Línea de copyright del pie de página, la rellena el propietario del sitio. Vacío = oculta. Los enlaces usan [text](https://example.com). |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | Páginas de políticas públicas y directrices para desarrolladores; los valores vacíos ocultan los enlaces correspondientes. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | array vacío | Políticas del sitio, hasta tres. role es privacy / terms / other y decide cómo se usa el elemento en la casilla de registro y en los enlaces de políticas; label puede estar vacío para privacy / terms (se usan claves de diccionario) pero es obligatorio para other; una url vacía oculta el elemento. Una vez usada la página de ajustes de administración, gana la base de datos; estos son valores predeterminados. |
| `additional_terms` | — | array vacío | Términos adicionales: cualquier número de elementos, mostrados como un grupo aparte sin usar los tres huecos de políticas. Cada elemento: ['label' => ..., 'url' => ...] |
| `legal_links` | — | array vacío | Enlaces legales en páginas de autenticación (inicio de sesión / clave temporal), cada uno ['label' => ..., 'url' => ...]. Las etiquetas se muestran tal cual; las claves de diccionario como 'Privacy Policy' se traducen. Vacío = recurrir a privacy_url / terms_url / developer_guidelines_url en ese orden. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | Nombre del equipo de soporte usado en las páginas de inicio de sesión y recuperación; vacío = "Support team". |
| `footer_links` | — | array vacío | Enlaces del pie de página, añade los que necesites: ['label' => 'Privacy', 'url' => '/privacy'] Cuando el plugin Pages está activado, Brand::footerLinks() añade también una entrada de documentación. |
| `powered_by` | — | true | Atribución en el pie de página. Opcional: desactivarlo no afecta a ninguna licencia (NOTICE es solo informativo). Cuando está activado enlaza a /special/version; sin JS el href apunta directamente a la página de versión. |
