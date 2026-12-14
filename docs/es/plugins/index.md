<h1>Plugins oficiales</h1>

Seis vienen con el paquete de versión: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` y `api-code`. Los otros dos (`quick-central-login` y `site-notice`) no están en el paquete; instálalos tú mismo cuando los necesites.

Cada plugin es **su propio repositorio, Apache-2.0**, con su propio ritmo de versiones independiente del núcleo. Activarlos funciona igual para todos: pon el directorio en `plugins/` y añade el nombre a `enabled` en `config/plugins.php`.

| Plugin | Activado por defecto | Qué hace | Requisitos adicionales |
| --- | --- | --- | --- |
| [pages](pages.nomen) | Sí | Documentación en el sitio: escribir páginas Markdown dentro del sitio | Ninguno |
| [open-platform](open-platform.nomen) | Sí | Portal de desarrolladores: permitir que otros creen apps OAuth por su cuenta | Ninguno |
| [geoip](geoip.nomen) | Sí | Consultar país / ubicación por IP | **Debes instalar geoip2 y el mmdb tú mismo** |
| [totp-qr](totp-qr.nomen) | Sí | Dibujar el código QR de verificación en dos pasos en el navegador | Ninguno |
| [search](search.nomen) | **No** | Búsqueda en el sitio | Motor externo opcional |
| [api-code](../api-code.nomen) | **No** | Vinculación de identificador + inicio de sesión con código vía un endpoint HTTP | Un endpoint HTTP que pueda enviar códigos |
| [quick-central-login](quick-central-login.nomen) | No está en el paquete | Inicio de sesión sin consentimiento para apps de primera parte | Núcleo ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | No está en el paquete | Barra de aviso en la página de inicio de sesión | Núcleo ≥ 1.5.0 |

## Instalar uno que no está en el paquete

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

Luego añádelo a `enabled` y ejecuta:

```bash
php bin/nomen plugins list      # confirma que está «activado», no «activado pero falló la carga»
```

## Tres pasos generales de solución de problemas

1. `php bin/nomen plugins list` — ¿se cargó y qué condición lo saltó (versión / extensión de PHP)?
1. Mira `error_log`; una carga fallida de plugin escribe una línea con el motivo.
1. Mira las páginas del plugin: las rutas de `mounts` y los slugs de `specialPages` en su manifiesto.

El motivo de salto más común es que `requires.Nomen` no se cumple. Si un plugin de repente «deja de responder» tras una actualización del núcleo, revisa esto primero.
