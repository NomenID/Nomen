<h1>Skins</h1>

Un skin decide el aspecto del sitio; no toca el enrutamiento ni los datos. Un skin es un directorio `skins/<slug>/` más un `skin.json`.

## Activar y elegir

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: lo que ven los visitantes sin sesión; la variable de entorno `DEFAULT_SKIN` tiene prioridad.
- `enabled`: lo que los usuarios pueden elegir en la página de ajustes. Omitir la clave entera significa sin restricción.
- Cuando `default` apunta a un skin inexistente, cae automáticamente al primer skin utilizable de la lista.
- Gana la elección del usuario: ajustes de la cuenta → cookie `nomen_skin` → predeterminado del sitio.

## Los tres layouts deben existir

| Layout | Se usa para |
| --- | --- |
| `default` | Todas las páginas renderizadas directamente |
| `app` | La zona de aplicación tras iniciar sesión (cáscara Vue) |
| `admin-app` | El área de administración (cáscara Vue) |

**El núcleo no tiene layout de respaldo**: un layout ausente solo cae al layout homónimo del skin predeterminado; si este skin es el propio predeterminado, esa página da 500 directamente.

## Skins oficiales

| Skin | Posicionamiento | Instalación |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | Predeterminado: fondo de cielo estrellado, páginas de autenticación estilo tarjeta | Incluido |
| [nomen-ssr](skins/nomen-ssr.nomen) | Ligero: sin cielo estrellado, texto primero, columna estrecha | Instalación manual |

Desde 2026-11-25, `nomen-ssr` ya no se distribuye con el paquete de versión; si lo necesitas, clónalo manualmente en `skins/nomen-ssr/`.

Ambos usan el `public/css/style.css` del núcleo; los skins no traen hoja de estilos propia — los colores se cambian mediante variables CSS.

## Escribir el tuyo

Empieza por el esqueleto: [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| Tema | Documentación |
| --- | --- |
| Directorio, instalación, primeros cambios | [Escribir un skin](skin-dev/index.nomen) |
| Responsabilidades de los layouts y llamadas necesarias | [Layouts](skin-dev/layouts.nomen) |
| Orden de búsqueda al sobrescribir plantillas | [Sobrescrituras de plantillas](skin-dev/templates.nomen) |
| Variables CSS, claro/oscuro, RTL, `?v=` | [Recursos estáticos](skin-dev/assets.nomen) |
| Reglas de publicación y activación | [Publicar un skin](skin-dev/release.nomen) |
