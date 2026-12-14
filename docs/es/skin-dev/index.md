<h1>Escribir un skin</h1>

El skin decide el aspecto del sitio; no toca el enrutado ni los datos. Un skin es un directorio `skins/<slug>/` que contiene un `skin.json`.

Este artículo empieza por el esqueleto. Los siguientes artículos cubren los layouts, la sobrescritura de plantillas, los recursos estáticos y el lanzamiento.

## 1. Obtener el esqueleto

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

El esqueleto incluye los tres layouts, el fragmento de pie de página y dos entradas:

```
example/
├── skin.json
├── layouts/
│   ├── default.php     普通页面（首页、登录、文档、特殊页）
│   ├── app.php         登录后的应用区（Vue 单页外壳）
│   └── admin-app.php   后台（Vue 单页外壳）
├── partials/footer.php
├── i18n/               25 份词条
└── LICENSE
```

Activación:

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

Para que sea el aspecto predeterminado de un sitio nuevo, cambia también `default` a `example`. La elección personal de cada usuario se guarda en `users.skin`; los visitantes no conectados usan `default`.

## 2. Los tres layouts son obligatorios

| Layout | Quién lo usa |
| --- | --- |
| `default` | Todas las páginas "renderizadas directamente": inicio, login, registro, documentación, páginas especiales, páginas de plugins |
| `app` | El área de aplicación tras el login (panel, ajustes, mensajes); el contenido es el punto de montaje de la SPA de Vue |
| `admin-app` | El panel de administración, también una SPA de Vue |

**Si falta uno, no hay fallback al núcleo** (el núcleo no tiene layouts); solo se cae al layout homónimo del **skin predeterminado**. Si este skin es a su vez el predeterminado, esa página devuelve 500 directo. Así que escribe los tres, aunque `app` / `admin-app` sean solo una copia del esqueleto.

## 3. Con qué puede meterse un skin

| Puede | No puede |
| --- | --- |
| Cambiar layouts, colores y tipografía | Cambiar el enrutado o la lógica de procesado de POST |
| Sobrescribir cualquier plantilla del núcleo | Eludir CSRF |
| Sobrescribir plantillas de plugins para que sigan el aspecto del sitio | Asumir que un plugin está instalado seguro |
| Añadir su propio CSS / JS | Contar datos de negocio escritos en plantillas |

Las plantillas de skin son PHP que se `require` directamente; **equivalen a permisos de código del sitio**. Instalar skins de terceros requiere la misma cautela que los plugins de terceros.

## 4. El primer cambio

Cambia el bloque `<header>` de `layouts/default.php` y verás el efecto: basta guardar y refrescar, sin limpiar caché.

Los colores se ajustan desde las variables CSS, no color a color:

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

Los nombres de variables siguen los del núcleo en `public/css/style.css` (`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary`, etc.; la lista completa está en [Recursos estáticos](assets.nomen)). **No modifiques los archivos CSS del núcleo**; los comparten todos los skins.

## 5. Verificación

- Abrir una vez cada una: inicio, `/login`, `/register`, `/w/*` (solo si Pages está instalado), `/special/version`.
- Tras el login, entrar en `/dashboard` y `/settings` — usan el layout `app`.
- Entrar en `/admin` — usa el layout `admin-app`.
- Abrirlo una vez en el móvil; la navegación y las tablas son lo que más se rompe.
- Cambiar una vez al árabe y comprobar si el RTL se refleja mal.

## 6. Antes de empezar, lee estos tres artículos

| Qué quieres ver | Dónde |
| --- | --- |
| Qué hooks ajustar en los layouts, qué variables existen | [Layouts](layouts.nomen) |
| El orden de búsqueda al sobrescribir plantillas | [Sobrescritura de plantillas](templates.nomen) |
| Dónde van CSS / JS, cómo se generan las URLs de recursos | [Recursos estáticos](assets.nomen) |
| Las reglas de lanzamiento y activación | [Lanzamiento](release.nomen) |
