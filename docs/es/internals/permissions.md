<h1>Modelo de permisos</h1>

En Nomen, «quién puede hacer qué» es un sistema de **grupos + capacidades**: la comprobación solo pregunta por capacidades, no por roles. Quien confunde ambas cosas fácilmente cree que «iniciar sesión basta para ver» o que «los plugins pueden tocar las páginas de administración a su antojo».

De cada uno de los tres sistemas de referencia tomamos una pieza: la comprobación de capacidades de WordPress (`current_user_can`), la acumulación de grupos de MediaWiki (`$wgGroupPermissions`) y la declaración de plugins de Flarum (la extensión registra su propio ability).

## Estructura de tres capas

| Capa | Dónde vive | Quién la cambia |
| --- | --- | --- |
| Capacidad ability | registrada en el código, p. ej. `users.manage` | el núcleo y los plugins |
| Grupo group | Los grupos integrados se declaran en `config/permissions.php` y los grupos creados desde el panel de administración se guardan en `permission_groups`; las anulaciones de reglas se escriben en la tabla `group_rules` | Propietario del sitio |
| Grupos del usuario | tabla `user_groups` | página de detalle de usuario en el panel / CLI |

Un usuario puede estar en varios grupos a la vez; las capacidades se unen. Los grupos predeterminados están en `config/permissions.php`:

- `*`: grupo implícito, todos los solicitantes (incluidos los no conectados). No pongas aquí capacidades sensibles.
- `user`: grupo implícito; cualquier cuenta conectada en estado normal está automáticamente dentro.
- `administrator`: administradores, por defecto `*` (todas las capacidades, incluidas las que registren los plugins en el futuro).

`users.role` sigue existiendo, pero solo como instantánea de compatibilidad: la comprobación se basa en grupos; `role = 'admin'` en bases antiguas sin migraciones se trata como estar en el grupo `administrator`. `user:promote` / `user:demote` y «Conceder administrador» en el panel cambian ambos lados a la vez.

## Comprobación

```php
Gate::can('users.manage');
Gate::can('pages.edit', $page);
Gate::allows('logs.view');
Gate::userCan($userId, 'logs.view');
Gate::userCanAny($userId, ['users.view', 'users.manage']); // basta con que pase una capacidad
```

Las reglas, en orden:

1. Se unen todos los grupos del usuario; **si cualquier grupo deniega explícitamente la capacidad, se rechaza**; si no, pasa si cualquier grupo la permite.
1. Ningún grupo menciona esta capacidad → rechazo por defecto.
1. Las capacidades con checker registrado, tras superar la comprobación de grupos, pasan también por el checker («¿es mío este registro?»).
1. El gancho de filtro `gate.check` da a los plugins un voto final.

El resultado de la comprobación se almacena en caché por petición, no en la sesión: **cambiar grupos o reglas surte efecto de inmediato en la sesión actual**, sin volver a iniciar sesión.

## Visualización y privacidad

Ver también es un permiso; lectura y escritura están separadas:

| Capacidad | Qué puede ver / hacer |
| --- | --- |
| `users.view` | Lista de usuarios y datos básicos |
| `users.view.private` | Correo electrónico, fecha de nacimiento, país/región, género, IP de inicio de sesión / actividad, así como métodos de inicio de sesión, aplicaciones autorizadas, registros de recuperación y relaciones familiares |
| `users.manage` | Crear cuentas, activar/desactivar, restablecer contraseñas, interruptores de entrega, política de verificación en dos pasos |
| `users.groups` | Cambiar los grupos del usuario y la condición de administrator |
| `permissions.manage` | Ver y modificar la cuadrícula de permisos y los grupos personalizados |

La lista y el detalle de usuarios requieren una de `users.view`, `users.manage` o `users.groups`; sin `users.view.private`, el servidor elimina directamente los campos privados y la búsqueda por correo tampoco está disponible. Los registros siguen requiriendo `logs.view` por separado, y las tarjetas de registros, usuarios en línea, salud del sitio, Redis y estadísticas de la página de resumen también se muestran según sus respectivas capacidades.

## Middleware de rutas

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);
```

Las rutas sin middleware son públicas y accesibles de forma anónima. Un nombre de middleware mal escrito provoca un 500 y no se permite el paso por defecto. `can:pages.view|pages.manage` significa que basta con que pase cualquier capacidad.

Las propias API del panel de administración están divididas por capacidad: la lista y el detalle de usuarios requieren `users.view`, `users.manage` o `users.groups`; la página de registros requiere `logs.view`; la de ajustes, `settings.manage`; la de permisos, `permissions.manage`…… El shell `/admin` solo necesita `admin.access`. El grupo `administrator` es `*`, así que el administrador ve lo mismo que antes.

## API del sitio

El tercer parámetro de `Api::action/list/meta/prop`:

| access | quién |
| --- | --- |
| `public` | legible de forma anónima |
| `admin` | `admin.access`: sesión de administrador, o token OAuth Bearer de un **administrador** |
| nombre de capacidad, p. ej. `users.manage` | el usuario de la sesión o del token tiene esa capacidad |

Un nombre de access mal escrito da 500, nunca un paso por defecto.

## Scopes de OAuth / OIDC

| scope | qué otorga |
| --- | --- |
| `openid` | `sub` (identificador a nivel de aplicación) |
| `profile` | apodo, avatar |
| `email` | correo electrónico verificado |

**El scope es para que lo vea la aplicación, no un permiso visible para el usuario**; es una dimensión ortogonal a este sistema de capacidades. En la página de confirmación el usuario ve exactamente estos elementos; cosas como «si el usuario puede cambiar la contraseña» no son asunto del scope.

El `sub` se genera por aplicación (`user_app_subjects`), así que el mismo usuario es una identidad distinta en cada aplicación: las aplicaciones no pueden usarlo para vincular cuentas entre sí.

## Plugins: declara capacidades, no juzgues tú mismo a los administradores

Los plugins registran sus propias capacidades (se llama en `boot()`):

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',
    'description' => 'Create and edit documentation pages',
]);

Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

Para «operar solo sobre tu propio contenido» usa el `Permissions::owns()` ya hecho, no escribas un cierre tú mismo. Compara el autor del recurso por campo y también puede dejar pasar a quien tiene derecho de gestión:

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

Si el segundo parámetro lleva un nombre de capacidad de gestión, quien la tenga también puede editar contenido ajeno; si no, solo se reconoce al propio autor. `owns()` acepta tanto arrays como objetos.

Entonces:

```php
Gate::can('pages.edit', $page)
```

Esta columna aparece automáticamente en la página «Permisos» del panel; el administrador del sitio la concede al grupo que quiera y ese grupo la usa — **el plugin no necesita tocar el núcleo ni añadir un interruptor en el panel**.

Los plugins aún deben verificar la pertenencia de sus propios recursos. `Gate` responde «¿puedo tocar este tipo de cosas?», no «¿es tuyo este registro?» — esto último o bien con un checker, o bien con `WHERE user_id = :me` en la consulta:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**El patrón más común para sobrepasar los permisos** es tomar el id y borrar sin comprobar la pertenencia. Lo importante del código anterior es la línea `$row['user_id'] !== $userId`.

Puntos de entrada de los plugins al sistema de permisos:

- Las páginas de administración escriben `ability` (en el manifiesto `adminPages.<slug>.ability` o `Admin::page()['ability']`); los menús, las rutas de API y los controladores se controlan según ella.
- En páginas especiales, `access` puede ser `can:bookmarks.manage` (o `can:a|b`), sin escribir a mano las comprobaciones de sesión y administrador.
- En el código usa `Gate::canAny()` / `Gate::userCanAny()` para «cualquier capacidad» y `Permissions::canManageTarget()` / `canGrantGroup()` para los límites de la operación.
- El hook de filtro `gate.groups` añade o quita grupos al usuario antes de la evaluación (mapeo SSO, directorio externo); `permissions.changed` se dispara tras cambios en reglas, roles, grupos personalizados y pertenencia de usuarios, para limpiar la caché o sincronizar con sistemas externos.
- Los grupos personalizados y las reglas se pueden gestionar mediante la API del panel o llamando a `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()` (pasa el id del operador actual; la validación es la misma que la del panel).

## Roles predefinidos

El administrador del sitio no tiene que marcar capacidades una a una. La sección `roles` de `config/permissions.php` da nombre a combinaciones habituales (p. ej. `moderator` = gestionar usuarios + revisar recuperaciones + ver registros); en la página «Permisos» del panel eliges grupo + rol y los aplicas de un clic.

Aplicar escribe las capacidades del rol una a una como reglas allow del grupo, **solo añade, nunca elimina** — luego aún puedes cambiar un elemento concreto. Pasa por la misma comprobación que la tabla: no aplica a los grupos implícitos ni al grupo superadmin, y las capacidades protegidas siguen requiriendo sudo para concederse. Cambiar la definición de un rol solo afecta a las próximas aplicaciones, no modifica grupos ya aplicados.

## Grupos personalizados

En la página «Permisos» del panel de administración se pueden crear, renombrar y eliminar grupos personalizados (se guardan en `permission_groups`); los grupos integrados siguen definidos en la configuración. Solo se pueden borrar grupos vacíos, y no se pueden borrar los integrados ni `superadmin`; las reglas se escriben como siempre en `group_rules`.

## Límites de delegación

Un administrador no es por naturaleza administrador de permisos; cada acción requiere que se cumplan a la vez la capacidad y el alcance:

- Modificar la cuadrícula de permisos requiere `permissions.manage`. Solo se pueden conceder capacidades que uno ya tiene (los comodines se expanden a las capacidades registradas actualmente y se comprueban una a una), y no se pueden cambiar reglas de capacidades que superen las de tu grupo; las capacidades protegidas siguen reconociendo solo `sudo.access`.
- Cambiar grupos requiere `users.groups`. Solo se pueden añadir grupos que uno pueda cubrir, no se pueden modificar cuentas con más capacidades que el operador (excepto el superadministrador) ni el propio grupo, y no se puede retirar el último root.
- La cuenta objetivo de una modificación (restablecer contraseña, política de 2FA, desactivar, etc.) no puede tener más permisos que el operador; eliminar administradores sigue requiriendo `users.delete.any`.

## Qué ve el usuario

En «Configuración → Qué puedo hacer», el usuario ve la lista de capacidades que obtiene según sus grupos y sabe qué puede hacer su cuenta en este sitio. Las capacidades con comprobación de pertenencia se marcan como «solo tu propio contenido» sin desplegar detalles; las protegidas no se muestran.

## Línea de comandos

```bash
php bin/nomen group:list
php bin/nomen group:list alice
php bin/nomen group:assign alice support
php bin/nomen group:remove alice support
php bin/nomen perms:list
php bin/nomen group:assign alice administrator
```

La tabla del panel permite dejar al grupo `administrator` sin ningún permiso: es la libertad del administrador del sitio. Si de verdad te quedas fuera, sálvate con el último comando.

## Familias y menores

Al activar la función `guardians` aparece una capa más de **relaciones**, que no es una capacidad:

- Las cuentas de menores pertenecen a un grupo familiar; los tutores pueden ver parte de la información del niño y consentir en su nombre.
- Cuando la cuenta del niño no tiene correo de verificación propio, la confirmación del padre (`consent_at`) también cuenta como pasar la puerta de verificación.
- Estas relaciones viven en `family_members`; `FamilyHelper` tiene funciones de comprobación ya hechas.

Para lo que en un plugin sea «solo los tutores pueden ver», usa `FamilyHelper`; no escribas SQL propio para determinar relaciones.

## Qué no es

- **Los ganchos no son permisos**. Un gancho `run` que devuelve `false` puede interrumpir callbacks posteriores, pero no sirve para decidir «si esta persona puede iniciar sesión».
- **Los skins no son permisos**. El skin solo decide el aspecto; los datos del template los da el controlador; un skin puede ocultar un botón, pero no el endpoint.
- **Ocultar un menú no es un permiso**. `menu => false` solo lo saca de la barra lateral; la dirección sigue siendo accesible; para bloquearla hace falta middleware o `access`.
- **`users.role` no es una fuente de permisos**. Es una instantánea de compatibilidad; la comprobación mira los grupos; cuando ambos no coinciden, manda la unión de grupos y `role`.

## Lista de verificación

- [ ] Toda ruta que modifica datos tiene `auth` (o algo más estricto)
- [ ] Todo POST llama a `Csrf::verify()`
- [ ] Toda obtención de datos por id verifica la pertenencia
- [ ] Los endpoints de gestión usan middleware (`can:xxx` / `admin`), no `if (!isAdmin()) return 404;` escrito a mano dentro de funciones
- [ ] Las API que muestran campos privados requieren `users.view.private` por separado, no vale «quien entra al panel lo ve todo»
- [ ] Las operaciones de delegación comprueban si el operador tiene esa capacidad y si la cuenta objetivo tiene más permisos, no solo el menú o el nombre del rol
- [ ] Las nuevas funciones de plugins registran capacidades, en vez de dejar que el administrador del sitio las configure
- [ ] El acceso no autorizado a recursos privados devuelve 404, no 403
