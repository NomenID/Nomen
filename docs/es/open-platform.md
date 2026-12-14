<h1>Plataforma abierta</h1>

Una entrada de autoservicio para aplicaciones de terceros: los desarrolladores se registran, crean aplicaciones OAuth, cambian la dirección de callback y los scopes. **Las aplicaciones pueden crearse en el panel incluso sin instalarlo**;  el `OAuthClients` del núcleo no depende de plugins.

## Dónde se activa

`config/plugins/open-platform.json`:

```json
{"base_path": "/open"}
```

Se puede cambiar desde la página «Punto de acceso» del panel. Dirección predeterminada `/open`.

## Qué pueden hacer los desarrolladores

| Dirección | Qué hace |
| --- | --- |
| `/open` | Página principal del portal |
| `/open/dashboard` | Mis aplicaciones |
| `/open/apps/create` | Crear aplicación |
| `/open/apps/{clientId}` | Detalles, cambiar configuración, restablecer secret, eliminar |
| `/open/settings` | Perfil de desarrollador |

Los administradores ven todas las aplicaciones en la página «Aplicaciones» del panel y pueden activar o desactivar cuentas de desarrollador en la página «Desarrolladores».

## Tras la desactivación

Las aplicaciones siguen existiendo y pueden seguir autorizando; solo que los desarrolladores ya no ven la interfaz de gestión. Los flujos de autorización y token del núcleo no se ven afectados en absoluto.

## Detalles

Tablas de datos, lista de rutas, trampas: ver [Plugin oficial / Open Platform](plugins/open-platform.nomen). Cómo usan estas aplicaciones los integradores para obtener la identidad: ver [OpenID Connect](oidc.nomen).
