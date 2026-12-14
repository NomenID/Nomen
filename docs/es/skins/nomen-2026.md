<h1>nomen-2026 (tema predeterminado)</h1>

Fondo de cielo estrellado + páginas de autenticación en estilo tarjeta. Es el tema predeterminado; un sitio recién instalado ya viene con este.

## Índice

```
nomen-2026/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：页头导航、星野背景、页脚、移动端抽屉
│   ├── app.php            应用区：只出挂载点 + Vite 入口
│   └── admin-app.php      后台：同上，换 admin 入口
├── partials/footer.php
├── templates/landing.php  落地页模板（覆盖核心同名模板）
└── i18n/
```

## Características

- **Fondo de cielo estrellado**: `require Skins::template('_site_sky')` incluye la plantilla parcial del núcleo y la coloca en la capa inferior de la página. Si no lo quieres, sobrescribe `_site_sky` con un archivo vacío; este es también el ejemplo de que «un tema puede sobrescribir parciales compartidos».
- **Claro/oscuro**: `data-theme` va en la etiqueta `<html>`, con dos conjuntos de variables en `style.css`. Un script en línea en la primera pantalla evita el parpadeo.
- **Páginas de autenticación en estilo tarjeta**: inicio de sesión / registro / verificación en dos pasos son tarjetas centradas; los estilos vienen del CSS del núcleo y el tema solo se encarga del diseño.
- **Menú deslizante móvil**: el parcial `_mobile_menu`, con insignia de notificaciones tras iniciar sesión.

## Qué ve el usuario

- Inicio: título + subtítulo + dos botones + bloques de contenido (los bloques provienen del hook `homepage.sections`).
- Cabecera: logotipo, navegación (`Nav::items()`), selector de idioma (cuando se permite cambiar), conmutador de tema, icono de notificaciones.
- Pie de página: línea de derechos de autor (admite `[texto](enlace)`), enlaces de políticas, `Powered by Nomen`.

## Sugerencias de personalización

| Qué quieres cambiar | Dónde |
| --- | --- |
| Colores | Sobrescribe las variables CSS en los dos sitios `:root` y `[data-theme="light"]` |
| Textos / botones del inicio | Administración «Inicio», sin tocar el tema |
| Quitar el cielo estrellado | Sobrescribe la plantilla `_site_sky` |
| Pie de página | Copia `config/footer.example.php` como `config/footer.php` |
| Elementos de navegación de la cabecera | El hook `nav.items`, no cambies el diseño |

## Trampas

- **No confundas `landing.php` con `home.php`**: el primero es la plantilla de página de aterrizaje propia de este tema; el segundo, la página de inicio predeterminada del núcleo. Cuando la administración pone el inicio en «modo predeterminado», usa `home.php`.
- **No añadas cabecera PHP a `app.php` / `admin-app.php`**: los componentes Vue dibujan su propia navegación; si añades una, se apilan dos capas.
- **Al cambiar CSS, recuerda cambiar `?v=`**: el número de versión de `style.css` está fijo en el diseño; si cambias el archivo sin cambiar la versión, el navegador y la CDN seguirán sirviendo la antigua.

## Código fuente

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026)（Apache-2.0）
