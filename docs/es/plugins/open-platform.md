<h1>Open Platform: portal para desarrolladores</h1>

Un punto de entrada de autoservicio para aplicaciones de terceros: registrarse como desarrollador, crear aplicaciones OAuth, ver tus aplicaciones y cambiar la URL de redirección y los scopes. Aunque no actives este plugin, los administradores pueden seguir creando aplicaciones en la página «Aplicaciones» del panel de administración: el núcleo `OAuthClients` no depende del plugin.

## Instalación

Se incluye con el paquete y está activado por defecto. Si no lo quieres, elimínalo de `enabled` y `/open` desaparecerá de inmediato; las aplicaciones existentes seguirán pudiendo autorizar con normalidad.

## Configuración

`config/plugins/open-platform.json`:

```json
{
    "base_path": "/open"
}
```

Se puede cambiar desde la página «Puntos de acceso» del panel de administración.

## Qué direcciones abre

| Dirección | Para quién | Qué hace |
| --- | --- | --- |
| `GET /open` | Público | Página de inicio del portal, presenta lo que se puede hacer |
| `GET /open/dashboard` | Con sesión | Lista de mis aplicaciones |
| `GET /open/settings` | Con sesión | Perfil de desarrollador |
| `POST /open/register` | Con sesión | Registrarse como desarrollador |
| `POST /open/profile` | Con sesión | Cambiar el perfil de desarrollador |
| `GET/POST /open/apps/create` | Con sesión | Crear una aplicación nueva |
| `GET /open/apps/{clientId}` | Con sesión | Detalles de la aplicación |
| `POST /open/apps/{clientId}/update` | Con sesión | Cambiar URL de redirección, scopes y nombre |
| `POST /open/apps/{clientId}/reset-secret` | Con sesión | Restablecer el secret (el anterior queda invalidado al instante) |
| `POST /open/apps/{clientId}/delete` | Con sesión | Eliminar la aplicación |

En el panel de administración también está la página «Desarrolladores» (`/admin/developers`), donde el administrador puede ver a todos los desarrolladores y activar o desactivar cualquier cuenta.

## Datos

| Tabla | Qué guarda |
| --- | --- |
| `developers` | Perfiles de desarrollador: cuenta propietaria, nombre, icono, hash del token de API, estado |
| `oauth_clients` | La propia aplicación (tabla del núcleo); `developer_id` apunta al desarrollador |

Los desarrolladores solo ven las aplicaciones cuyo `developer_id` les pertenece. **Esa comprobación de propiedad vive en el plugin**; el núcleo no interviene.

## Reparto de trabajo con el núcleo

| Tarea | Quién la hace |
| --- | --- |
| Crear / modificar / eliminar aplicaciones | El plugin (también desde el panel de administración) |
| Página de autorización, emitir códigos, canjear por token | Núcleo `OAuthController` |
| Registros de autorización del usuario | Núcleo `user_authorizations` |
| Columna «Desarrollador» en la lista de aplicaciones | La añade el plugin mediante el hook `admin.apps.list` |

Así que, al desactivar el plugin, las aplicaciones siguen existiendo y pueden autorizar; solo que los desarrolladores ya no ven la interfaz de gestión.

## Errores comunes

- **El secret solo se muestra una vez**. Tras restablecerlo, el secret anterior queda invalidado al instante y la parte conectada perderá la conexión: avisa al usuario antes de restablecerlo.
- **La URL de redirección debe coincidir byte a byte**. Tras cambiarla en el portal, notifica a la parte conectada para que la cambie también; de lo contrario, `invalid_grant`.
- **Desarrollador ≠ administrador**. Los desarrolladores pueden crear aplicaciones, pero no entran en el panel de administración; el administrador puede cambiar la configuración de cualquier aplicación.
- **Eliminar una aplicación no revoca los tokens ya emitidos**. Aunque borres la aplicación, los access\_token que los usuarios ya han obtenido siguen siendo válidos hasta que caduquen.

## Lista de verificación

- [ ] `base_path` no choca con otras rutas
- [ ] La página de inicio del portal se abre
- [ ] Con una cuenta normal, completar el flujo «Registrarse como desarrollador → Crear aplicación → Obtener el secret»
- [ ] La página de autorización de la aplicación nueva confirma con normalidad
