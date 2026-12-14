<h1>Site Notice: barra de aviso de la página de inicio de sesión</h1>

Cuelga un aviso bajo la cabecera de la página de inicio de sesión y de la página de registro. El sitio de demostración oficial lo usa para explicar que «las cuentas de este sitio pertenecen solo a este sitio, no a CaelLabID».

**No se distribuye con el paquete de publicación**. El texto está escrito en el código y es para el sitio de demostración; otros sitios deben cambiar el texto o escribir uno propio.

## Instalar

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

Requiere núcleo **≥ 1.5.0**.

## Qué hace

Se engancha en `auth.notice`: emite un fragmento de HTML bajo la cabecera de las páginas de inicio de sesión / registro. Si alguien ya escribió contenido, no lo sobrescribe (devuelve el valor original).

También registra el hook `homepage.notice`, pero el **núcleo no emite ese evento por ahora**, así que está dormido: el aviso de la portada va por otro camino (la opción «Portada» del panel de administración); no esperes que este plugin muestre nada en la portada.

## Cambiar el texto

El texto está en `src/Plugin.php`, como una clave `t()`:

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

Para cambiarlo hay que cambiar también las 25 entradas bajo `i18n/` (la clave es exactamente esa frase en inglés). Tras el cambio ejecuta:

```bash
php docs-internal/i18n/extract.php --check
```

## Estilo

`assets/notice.css`: toma los colores de variables del sitio y sigue tanto los temas claros como los oscuros. Para cambiar el aspecto, edita este archivo; para que distintas páginas luzcan distinto, las clases que se pasan son `site-notice` y `site-notice--plain`.

## Trampas

- **No lo uses como un sistema real de avisos**. Solo aparece en las páginas de inicio de sesión / registro, no tiene botón de «cerrar» y no rastrea lo «leído». Para avisos, escribe tu propio hook `auth.notice` o usa la opción de la portada del panel de administración.
- **Al desactivar el plugin, el aviso desaparece de inmediato**, sin necesidad de limpiar la caché.
- **El dominio en el texto** (`id.caellab.com`) está fijo en el código; si el sitio cambia de dominio hay que cambiarlo.

## Usarlo como plantilla

Si quieres escribir tu propio plugin de avisos, este es el ejemplo completo más pequeño: un hook + un CSS + 25 entradas, sin rutas, sin tablas. Copiarlo y cambiar el texto es más rápido que empezar desde un esqueleto.
