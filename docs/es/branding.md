<h1>Marca y apariencia</h1>

El nombre del sitio, el logotipo, el copyright, los enlaces legales, el pie de página y la página de inicio provienen todos de dos lugares: los valores predeterminados en `config/brand.php` y los valores reales en «Ajustes» de la administración. **No incrustes estas cosas en los diseños y las plantillas** — de lo contrario, cambiar el nombre del sitio exige editar un montón de archivos.

## Todas las claves de brand.php

| Clave | Variable de entorno | Descripción |
| --- | --- | --- |
| `name` | `BRAND_NAME` | nombre del sitio; se usa para títulos, encabezado, pie de página y el prefijo del asunto de los correos |
| `base_url` | `APP_URL` | dirección absoluta (`https://example.com`, sin barra final) |
| `support_email` | `SUPPORT_EMAIL` | correo de soporte público, se muestra en las páginas |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | destinatario de las notificaciones de tickets de administración, separado del anterior |
| `session_name` | `SESSION_NAME` | el nombre de la cookie de sesión |
| `logo` | `BRAND_LOGO` | logotipo del sitio; lo usan el encabezado / el favicon / el pie de página; vacío → icono incluido |
| `copyright` | `BRAND_COPYRIGHT` | línea de copyright del pie de página; vacía → no se muestra |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | su propia variable de entorno | páginas de políticas; vacías → no se muestran |
| `policies` | — | como máximo tres políticas; `role` toma `privacy` / `terms` / `other` |
| `additional_terms` | — | condiciones adicionales, sin límite, mostradas como un grupo propio |
| `legal_links` | — | la lista de enlaces a las declaraciones legales en las páginas de autenticación |
| `support_name` | `BRAND_SUPPORT_NAME` | nombre del equipo de soporte; vacío → escribe «equipo de soporte» |
| `footer_links` | — | array de enlaces del pie de página |
| `powered_by` | — | en el pie de página `Powered by Nomen`; `false` lo desactiva |

## La línea de copyright puede llevar un enlace

```php
'copyright' => '© 2026 [虚舟实验室](https://www.caellab.com)',
```

`[文字](链接)` se convierte en un `<a>`; el resto se escapa. Solo se admite esta sintaxis — no metas HTML.

## Los tres tipos de enlaces legales

| Clave | Dónde aparece | Cantidad |
| --- | --- | --- |
| `policies` | la casilla de verificación del registro, el pie de página | como máximo 3, `role` decide el propósito |
| `additional_terms` | su propio grupo | sin límite |
| `legal_links` | al pie de las páginas de inicio de sesión / claves temporales | sin límite; vacío → recurre al trío de `privacy_url` |

Cuando el `label` de una entrada de `policies` está vacío, `privacy` / `terms` usan claves del diccionario (que se traducen), y `other` debe escribir su propio label.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**Lo que se cambió en la administración tiene prioridad**; `brand.php` solo contiene valores predeterminados.

## Logotipo

Dos formas:

1. Subirlo en «Ajustes» de la administración (135×135, límite de 2 MB, queda en `public/assets/develops/`).
1. Dar una dirección directamente: `BRAND_LOGO=/assets/brand/icon.svg`.

Cuando al servidor le falta GD o el directorio no es escribible, la subida se degrada a «introducir un enlace». **El favicon usa este mismo archivo**, así que lo mejor es un SVG o PNG cuadrado.

## Los tres modos de página de inicio

Se elige en «Página de inicio» de la administración:

| Modo | Renderiza | Cuándo usarlo |
| --- | --- | --- |
| Predeterminado | `templates/home.php` | la mayoría de los sitios |
| Una página de Pages | `templates/home-page.php` | cuando la página de inicio es un documento |
| Plantilla personalizada | `templates/home-custom.php` + `config/home-*.php` | para un diseño totalmente personalizado |

Ejemplo de plantilla personalizada (`config/home-example.php`):

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => '一段话说明这是干什么的',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

En el array que devuelve el archivo de plantilla, `sections` es un array de fragmentos HTML. **Este HTML no se escapa**, así que solo escribe cadenas que controles tú.

## Título / subtítulo / botones de la página de inicio

Estos elementos de la página de inicio predeterminada se leen desde la administración; si están vacíos, recurren a los valores predeterminados del diccionario:

| Elemento de configuración | Cuando está vacío |
| --- | --- |
| Título | el nombre del sitio |
| Subtítulo | «Una galaxia de cuentas gratuitas» (traducido según el idioma) |
| Botón principal | «Descargar», apuntando a `/w/download` |
| Botón secundario | «Demostración», apuntando a `/login` |

La fila de enlaces inferior (documentación / información de versión / GitHub) se puede ocultar individualmente, y se pueden añadir enlaces personalizados.

## Pie de página

Todo pasa por `Footer::render()`: primero busca `config/footer.php`; si no existe, usa el `partials/footer.php` del skin actual.

```bash
cp config/footer.example.php config/footer.php
```

El fragmento puede usar `$brand` / `$links` / `$layout`. Los plugins añaden enlaces con `footer.links` y cambian el HTML final con `footer.html`.

`config/footer.php` **no está en git** (contiene cosas propias del sitio) y no se sobrescribe al actualizar.

## Otros lugares que usan la marca

Los valores de `Brand` también los utilizan:

- el prefijo del asunto de los correos (`EmailTemplate::subjectPrefix()`)
- el emisor de TOTP (el nombre que se muestra en las aplicaciones de autenticación)
- el nombre RP de WebAuthn (el nombre que aparece en el aviso biométrico)
- el prefijo del título de las notificaciones internas del sitio

Después de cambiar el nombre del sitio, todo esto cambia solo; no hace falta editar cada uno.

## Trampas

- **`base_url` con barra final**: los enlaces ensamblados se convierten en `//login`, y las devoluciones de llamada de OAuth también dejan de coincidir.
- **Nombre del sitio cambiado en la administración pero los correos aún muestran el nombre antiguo**: el prefijo del asunto lee la misma configuración de marca — comprueba `app.name` en `installed.php`.
- **HTML en la línea de copyright**: solo se admite `[文字](链接)`; elementos como `<br>` se muestran literalmente como texto.
- **Después de desactivar `powered_by`**: el pie de página ya no tiene la entrada de la página de versión, así que el HTML puro no contiene ningún enlace a `/special/version`.

## Lista de comprobación

- [ ] Nombre del sitio, `base_url` y correo de soporte están todos rellenados
- [ ] El logotipo es cuadrado y el favicon se muestra correctamente
- [ ] Todos los enlaces legales abren páginas reales
- [ ] Se ha probado una vez cada uno de los tres modos de página de inicio
- [ ] La línea de copyright y los enlaces del pie de página son correctos
- [ ] Se ha abierto en un teléfono
