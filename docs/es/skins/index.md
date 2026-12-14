<h1>Skins oficiales</h1>

Todos son repositorios independientes con licencia Apache-2.0. `nomen-2026` se incluye con el paquete; `nomen-ssr` pasó a instalación manual a partir del 2026-11-25:

| Skin | Rol | Instalación |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | Skin predeterminado: fondo estrellado, páginas de autenticación tipo tarjeta | Incluido en el paquete |
| [nomen-ssr](nomen-ssr.nomen) | Ligero: sin cielo estrellado, salida PHP pura, lectura en columna estrecha | Instalación manual |

Instalación de `nomen-ssr`: clona en `skins/nomen-ssr/` y añade `nomen-ssr` a `enabled` en `config/skins.php`.

## Habilitación y conmutación

`config/skins.php`:

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: el skin que ven los visitantes no conectados; la variable de entorno `DEFAULT_SKIN` tiene prioridad.
- `enabled`: los que los usuarios pueden elegir en la página de configuración. Omitir toda la clave significa sin restricciones.
- Cuando `default` apunta a un skin inexistente, se vuelve automáticamente al primero disponible de la lista.

La elección del usuario prevalece sobre el valor predeterminado del sitio: configuración de la cuenta → cookie `nomen_skin` → valor predeterminado del sitio. Por eso, cambiar el skin predeterminado **no afecta a los usuarios existentes**.

## Estructura común

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

Todos los estilos reutilizan el `public/css/style.css` del núcleo; el skin no trae archivos CSS propios — los colores se cambian mediante variables CSS, no sobrescribiendo hojas de estilo.

## Crear el tuyo

Consulta [Escribir un skin](../skin-dev/index.nomen) y el repositorio esqueleto [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton).
