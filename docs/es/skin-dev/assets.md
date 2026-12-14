<h1>Recursos estáticos</h1>

El CSS/JS del skin vive en el directorio `assets/` propio del skin y se sirve a través de la ruta `/skin-assets/<slug>/` del núcleo, con hash de contenido y caché de 7 días. No copies más archivos a `public/assets/skins/`.

El CSS del núcleo está en `public/css/` y lo comparten todos los skins. **No modifiques los archivos del núcleo desde el skin**: se sobrescribirán al actualizar.

## Como archivos

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

En el layout, genera las direcciones con `Skins::assetUrl()`:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` son los primeros 8 caracteres del md5 del contenido del archivo; cambia automáticamente al modificar el archivo, no hay que escribirlo a mano. Los recursos solo se sirven si el skin está instalado (existe `skins/<slug>/skin.json`); el path traversal y las extensiones fuera de la lista blanca se rechazan. Esta función requiere Nomen 1.14.3+.

Ajustes de unas pocas docenas de líneas también pueden ir directamente en línea en el layout, pero no se pueden cachear y cada cambio engorda toda la página; un skin serio usa el `assets/` de arriba.

## Variables CSS

Para cambiar los colores del skin, sobrescribe estas variables; no toques los colores dentro de los selectores. El núcleo define un conjunto en `public/css/style.css` (oscuro es el predeterminado; el claro está bajo `[data-theme="light"]`). Basta con sobrescribir `:root` y `[data-theme="light"]`:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

Para el tema claro, escribe `[data-theme="light"] { --color-bg: #ffffff; ... }`. **Debes dar ambos conjuntos**; si no, al cambiar de tema el usuario verá la mitad de los colores sin seguir.

Uso en componentes:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

Añadir un valor de respaldo `var(--color-bg-secondary, #161b22)` es más seguro: si el skin se olvida de definir una variable, no se vuelve transparente.

## Oscuro / Claro

- Escribir un solo conjunto de colores significa soportar un solo tema. O escribes ambos conjuntos, o usas variables en todo.
- El valor final del tema lo escribe el layout en `<html data-theme>`: sin preferencia del usuario sigue al sistema, y el usuario también puede fijar claro/oscuro. El CSS de los componentes solo reconoce `[data-theme="light"]`; no escuches `prefers-color-scheme` por tu cuenta, o chocará con la preferencia local del sitio.
- Evita el parpadeo en la primera pantalla: en el layout, antes del CSS, fija `data-theme` con un script en línea (el esqueleto ya trae ese fragmento).

## RTL

El árabe, el hebreo y el persa necesitan espejarse. El núcleo tiene `public/css/rtl.css`, que se carga para idiomas RTL:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

No escribas en el CSS del skin propiedades direccionales como `margin-left` / `padding-right`; usa `margin-inline-start`, `padding-inline-end` y `text-align: start`. Si escribes propiedades direccionales, tendrás que espejarlas otra vez en `rtl.css`, y es fácil que se te olvide.

`<html dir="...">` lo emite el layout (`I18n::dir()`); no lo fijes a `ltr`.

## Fuentes

`--font` ya incluye un respaldo chino (`Noto Sans SC`). Si el skin quiere cambiar la fuente:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

Los archivos de fuente propios van en `assets/fonts/` y se referencian en el CSS con rutas relativas como `url("fonts/foo.woff2")` — el CSS se sirve desde `/skin-assets/<slug>/skin.css`, así que las rutas relativas caen dentro del `assets/` del skin. Prioriza `.woff2`; `.woff` como respaldo. **No enlaces CDN de fuentes externos**: en algunas regiones no cargan en absoluto y la página parpadea.

## Imágenes

- Para los iconos del skin, prioriza SVG; van en `assets/`.
- En el CSS usa la ruta relativa `url("images/foo.svg")`, o en PHP genera la dirección absoluta con `Skins::assetUrl($self, 'images/foo.svg')`.
- A las imágenes decorativas añade `alt=""`; a las informativas, escríbeles un `alt` claro.

## Lista de verificación

- [ ] Los recursos se generan con `Skins::assetUrl()`; no hay rutas `/assets/skins/` escritas a mano
- [ ] Revisado en el tema claro (no solo el oscuro)
- [ ] Revisado en un idioma RTL
- [ ] Abierto en el móvil; no hay barra de desplazamiento horizontal
- [ ] No se modificó ningún archivo de `public/css/`
