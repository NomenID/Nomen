<h1>Plugins</h1>

Un plugin es un directorio `plugins/<slug>/` más un `plugin.json`. Instalar un plugin no modifica el código del núcleo: el directorio se coloca en `plugins/`, y el nombre se escribe en `enabled` de `config/plugins.php`.

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## Tres estados

| Estado | Significado |
| --- | --- |
| Habilitado | Se carga con normalidad |
| No habilitado | Está en `plugins/` pero no en `enabled` |
| Habilitado pero no se carga | Está en `enabled` pero se omite; la línea de arriba indica el motivo (versión no cumplida / falta una extensión de PHP / la clase no es invocable) |

Un fallo de carga** no hace fallar el sitio**; solo registra una línea en `error_log`. Si un plugin «de repente no responde», revisa primero este estado.

## Integrados e independientes

- Hay seis integrados: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code` (`search` y `api-code` vienen deshabilitados por defecto tras la instalación).
- No integrados: `quick-central-login`, `site-notice`; clónalos tú mismo.
- Cada uno es un repositorio independiente, con licencia Apache-2.0, y no sigue el ritmo de versiones del núcleo.

La lista está en [plugins oficiales](plugins/index.nomen).

## El núcleo se mantiene genérico

El núcleo de Nomen solo contiene lo que todos los sitios van a usar. Los flujos, páginas, métodos de inicio de sesión y componentes de verificación propios de un sitio deben hacerse como plugin, no modificando el núcleo; de lo contrario, ese sitio tendrá que mantener un fork en cada actualización. Los sitios de primera parte siguen también esta regla: el núcleo es una dependencia upstream, y la personalización del sitio vive en `plugins/`. Los puntos de extensión front-end de las páginas de inicio de sesión, registro y verificación en dos pasos están en [ranuras front-end](plugin-dev/ui-slots.nomen).

## Dónde va el archivo de configuración

La configuración del plugin está en `config/plugins/<slug>.json`, no en el directorio del plugin. Actualizar un plugin no sobrescribe la configuración del administrador del sitio.

```json
{"base_path": "/w"}
```

Al leerla, se fusiona sobre los valores por defecto; si el archivo no existe, se usan los valores por defecto. Es este archivo el que escribe el ajuste «punto de acceso» del panel de administración cuando se cambia la ruta.

## Escribir el tuyo

Empieza por el esqueleto: [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| Tema | Documentación |
| --- | --- |
| Directorio, manifiesto, primer cambio | [Escribir un plugin](plugin-dev/index.nomen) |
| Cada campo del manifiesto | [Campos del manifiesto](plugin-dev/manifest.nomen) |
| Hooks | [Hooks](plugin-dev/hooks.nomen) |
| Páginas y rutas | [Páginas y rutas](plugin-dev/pages-and-routes.nomen) |
| Páginas de administración | [Páginas de administración](plugin-dev/admin-pages.nomen) |
| Plantillas y recursos | [Plantillas y recursos](plugin-dev/templates-and-assets.nomen) |
| Tablas y comandos | [Migraciones y comandos](plugin-dev/migrations.nomen) |
| API del sitio | [API del sitio](plugin-dev/api.nomen) |
| Multilingüe | [Multilingüe](plugin-dev/i18n.nomen) |
| Publicación | [Publicar un plugin](plugin-dev/release.nomen) |

La lista completa de hooks está en [la referencia de hooks](hooks/index.nomen) (esa se genera; la CI falla si se elimina un hook del código y la documentación no se actualiza).

## Lo que no hay que hacer

- **No hagas ALTER a las tablas del núcleo**. La estructura de las tablas del núcleo no es una API de plugin y cambia con las actualizaciones.
- **No metas `vendor/` en el directorio del plugin**. Las dependencias se instalan en la raíz del proyecto.
- **No escribas claves ni tokens en el registro de actividad ni en el cuerpo de las notificaciones**.
- **Los plugins se ejecutan con PHP de plenos privilegios**. Instala solo los que sean de confianza.
