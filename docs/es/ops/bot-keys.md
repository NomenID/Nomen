<h1>Claves de bot</h1>

Claves restringidas para scripts, trabajos de CI o herramientas de IA. Las claves solo se emiten en este sitio; cuando un sitio de recursos recibe una clave, la verifica aquí. Este sitio no ejecuta las operaciones reales en nombre del sitio de recursos.

Esta es una función opcional, desactivada por defecto. Para activarla: añade `'botkeys' => true` a `features` en `config/installed.php`, o establece `FEATURE_BOTKEYS=1`. Las instalaciones nuevas pueden marcarla en el paso «Extensiones» del asistente de instalación.

## Claves

- Formato: `clbk_` más una cadena aleatoria de 43 caracteres; solo se muestra una vez al crear, y en la base de datos solo se guarda el hash SHA-256.
- Cada clave pertenece a un usuario y puede cubrir varias plataformas a la vez (este sitio / sitios del ecosistema); cada plataforma lleva su propio conjunto de scopes y una lista de recursos permitidos opcional.
- La validez se fija al emitir y después solo se puede consultar: por días (predeterminado 30, opciones 1 / 7 / 30 / 90), con una fecha de fin concreta, o sin caducidad (esa opción desaparece cuando la configuración del sitio `ttl.allow_never` está desactivada). El límite máximo predeterminado es 90 días; `ttl.max_days` se puede subir hasta 365.
- Las claves caducadas se revocan automáticamente: el programador (scheduler) marca cada hora las claves pasadas de su caducidad como `expired`; el endpoint de verificación ya rechaza las claves caducadas, así que este paso solo mantiene correcto el estado en la lista.
- Después de emitir se pueden cambiar el nombre, las plataformas, los permisos, la lista de recursos permitidos y el interruptor de «Acceso completo»; las claves ya revocadas o caducadas solo pueden cambiar de nombre.
- El acceso completo es un interruptor propio de cada clave: al activarlo, las operaciones de escritura dentro del alcance de la clave se ejecutan directamente, sin aprobación por operación (también las acciones destructivas). Tanto al emitir como al editar hay que leer un aviso de riesgo de 5 segundos; la cuenta atrás solo vive en el frontend.
- La revocación surte efecto de inmediato. Después de revocar o caducar se puede «eliminar» la clave en la página: se elimina solo la fila de la clave; el registro de actividad y los registros de aprobaciones permanecen.
- Entrada: **Ajustes → Bot keys** (`/settings/bot`). `/bot` redirige a la nueva dirección; la página de aprobaciones sigue en `/bot/approvals/{uid}`.

Las páginas web de emisión y gestión de claves requieren que `features.botkeys` esté activado; para que una aplicación OAuth emita claves a los usuarios, `bot.keys` debe estar registrado en los scopes del cliente de la aplicación y asignado al audience correspondiente en `clients` de `config/botkeys.php` (los complementos también pueden registrarse mediante el hook `bot.clients` — ver «Puntos de extensión» más abajo). Las claves emitidas por una aplicación solo pueden quedarse en la plataforma de esa aplicación, y los usuarios tampoco pueden moverlas a otra plataforma desde la página.

`bot.keys` aparece en la página de autorización como **de alto riesgo**: sin marcar por defecto, y marcarlo requiere una confirmación más antes de enviar. Los niveles de riesgo están en [OpenID Connect](oidc.nomen), en «Scopes y riesgo». En los sitios con el complemento de inicio de sesión rápido, las aplicaciones de primera parte se saltan toda la página de confirmación, así que el usuario nunca ve este aviso.

## Cómo lo usan los usuarios

Abre **Ajustes → Bot keys**, escribe un nombre, marca las plataformas, elige en cada plataforma los permisos por «recurso → nivel» (ninguno / lectura / escritura, la escritura incluye la lectura), marca la lista de sitios permitidos si hace falta y por último elige la validez. Para que las operaciones de escritura de esta clave no requieran aprobación, activa «Permitir acceso completo» y confirma tras leer el aviso de 5 segundos. La clave solo se muestra una vez.

Debajo de la tabla de permisos de cada plataforma hay una fila fija, «Contenido creado por este BotKey», siempre marcada y no desmarcable. Solo amplía los recursos que esta clave puede alcanzar, sin conceder permisos adicionales: si se elige solo lectura, incluso lo que crees tú mismo es solo de lectura; con permiso de escritura, lo que crees tú mismo no está restringido por la lista de sitios permitidos.

La lista muestra de cada clave el estado (activa / caducada / revocada), las plataformas, un resumen de permisos, la fecha de creación, la fecha de caducidad y la última fecha de uso. Las claves activas se pueden editar o revocar; las caducadas y revocadas se pueden eliminar.

Por defecto, las llamadas de escritura de un bot no se ejecutan directamente: recibe `202` y una dirección de aprobación, el usuario revisa el resumen en `/bot/approvals/{uid}` y aprueba, y entonces el servidor ejecuta la entrada guardada y el bot consulta el resultado. Con acceso completo en la clave, este paso se omite.

Las aprobaciones requieren que la persona confirme quién es: con 2FA activado, debe haberse verificado en los últimos 10 minutos; sin él, debe haber iniciado sesión de nuevo en los últimos 10 minutos.

## Scopes de ejemplo de este sitio

El núcleo solo incluye un conjunto de «operaciones de este sitio» — ningún negocio de sitios de terceros:

| Scope | Grupo de recursos | Nivel | Qué puede hacer |
| --- | --- | --- | --- |
| `site.authorizations.read` | Aplicaciones autorizadas | Lectura | Enumerar las aplicaciones que el usuario actual ha autorizado |
| `site.authorizations.revoke` | Aplicaciones autorizadas | Escritura | Revocar la autorización y los tokens de una aplicación |
| `site.apps.read` | Aplicaciones de desarrollador | Lectura | Enumerar las aplicaciones de plataforma abierta propias |
| `site.apps.write` | Aplicaciones de desarrollador | Escritura | Crear / modificar / eliminar aplicaciones de plataforma abierta propias |

Toda escritura pasa por aprobación: el bot llama a `POST /bot-api/v1/actions`, recibe `202` y una dirección de aprobación; tras la aprobación del usuario, el servidor ejecuta la entrada guardada y el bot consulta `GET /bot-api/v1/operations/{uid}`.

Las aplicaciones de plataforma abierta creadas mediante una clave registran el uid de la clave en `oauth_clients.created_by_bot_key`; en la respuesta de `apps.list`, `owned_by_key` señala cuáles creó esta misma clave.

## Puntos de extensión

El núcleo deja hooks para las cuatro cosas — plataformas, permisos, recursos, aprobaciones —, así que los complementos no tienen que tocar el código del núcleo:

| Hook | Tipo | Finalidad |
| --- | --- | --- |
| `bot.scopes` | filter | Añadir audiences / scopes para plataformas del ecosistema, o cambiar label / risk / group |
| `bot.clients` | filter | Añadir asignaciones «cliente OAuth → plataforma emisible» sin tocar la configuración del sitio |
| `bot.resources` | filter | Asumir la lista de recursos de una plataforma; solo una devolución `null` pasa al provider de la configuración |
| `bot.resource.allowed` | filter | Validar tipos de recurso distintos de `sites` (proyectos / repositorios / canales) |
| `bot.key.create` | filter | Examinar / modificar el `plan` antes de crear (nombre, plataformas, validez, `full_access`), o lanzar una excepción para rechazar |
| `bot.action` | filter | Registrar, reemplazar o eliminar operaciones de este sitio |
| `bot.action.approval` | filter | Decidir si una operación necesita aprobación esta vez |
| `bot.approval.ttl` | filter | Ajustar la validez de la aprobación (60–3600 segundos) |
| `bot.verify` | filter | Cambiar el veredicto antes de que la respuesta de verificación vuelva al sitio de recursos |

Algunas convenciones:

- **Listas de recursos**: el valor inicial de `bot.resources` es `null`. Un complemento que devuelve un array asume la lista (un array vacío significa que la plataforma no tiene recursos seleccionables y no se preguntará al provider); solo una devolución `null` pasa al `provider` de `config/botkeys.php`. Una plataforma nueva de un complemento solo necesita `resources.label` en `bot.scopes` para que la página de emisión renderice ese bloque.
- **Recursos no-sites**: `bot.resource.allowed` recibe el booleano calculado por el núcleo y puede permitir o denegar. El sitio de recursos sigue pasando solo una cadena `resource` al llamar a `/bot-api/verify`; cómo se interpreta lo acuerdan el complemento y el sitio de recursos.
- **Comprobaciones previas a la creación**: el `plan` devuelto por `bot.key.create` es revalidado por el núcleo — un complemento no puede usarlo para añadir scopes inexistentes, adjuntar otras plataformas a un cliente o alargar la validez más allá del límite del sitio.
- **Política de aprobación**: el sexto argumento de `BotActions::register()` puede ser `'always'` / `'never'` / un callback. Por defecto sigue el riesgo (las lecturas se ejecutan directamente; las escrituras y las acciones destructivas necesitan aprobación). `bot.action.approval` es la última barrera — devolver `false` permite que hasta las acciones destructivas se ejecuten directamente, así que piénsalo antes de engancharlo.
- **Acceso completo**: con `full_access` en la clave, la aprobación predeterminada se omite por completo (incluidas las destructivas); un complemento aún puede devolver `true` desde `bot.action.approval` para enviar una operación de vuelta a aprobación. Este interruptor no amplía los scopes de la clave — solo deja de preguntar a una persona cada vez.
- **Retención de eventos**: el scheduler limpia `bot_events` cada hora según `events.retention_days` (90 días por defecto; `0` significa no limpiar nunca).

## Configuración para sitios de recursos

Un archivo privado del sitio, `config/botkeys.php` (no se sobrescribe en las actualizaciones):

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- Las claves de `scopes` son los scopes que reconoce el sitio de recursos; el sitio de recursos mantiene un catálogo equivalente, y ambas partes se rigen por la respuesta de `/bot-api/scopes?audience=...` de este sitio.
- `group` / `level` son opcionales: si se escriben, se fusionan en una fila de la tabla de permisos, con `level` siendo `read` o `write`; si no, cada scope tiene su propia fila, el diseño antiguo. `own` lo añade el núcleo automáticamente — no hace falta declararlo aquí.
- `resources` solo se escribe para audiences que necesitan «selección por sitio». `provider` es el endpoint de solo lectura de la lista del sitio de recursos; las peticiones llevan `X-Bot-Key` (el valor proviene de la variable de entorno a la que apunta `provider_key_env`).
- `clients` decide qué aplicación OAuth puede emitir claves para qué audience; los clientes no registrados nunca obtienen `bot.keys`.

## Endpoint de verificación

El sitio de recursos se autentica con su propio `client_id` / `client_secret` OAuth mediante autenticación Basic:

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

Respuesta:

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` y `key.resources` solo contienen la plataforma del llamante; `key.uid` es la base con la que el sitio de recursos registra «qué clave construyó esto», y `can_manage_own` es simplemente si `own` está en la lista. Una clave inválida / caducada / revocada devuelve `200` + `{"active": false}`; las credenciales de cliente erróneas devuelven `401`. Tanto `sub` como `id` son sujetos con alcance de aplicación generados por cada cliente que llama, coherentes con `/api/userinfo`.

## Lista de verificación de integración para sitios de recursos

1. En el panel de administración de Nomen / ID, añade `bot.keys` al cliente OAuth del sitio de recursos.
1. Define el catálogo de scopes en `audiences` de `config/botkeys.php` y asigna el cliente a un audience en `clients`.
1. El sitio de recursos guarda `client_id` / `client_secret` solo en su configuración del lado del servidor.
1. Llama primero a `/bot-api/verify` en cada petición, con scope y resource.
1. Asigna `user.sub` a la cuenta local del sitio de recursos; si no hay cuenta local, pide al usuario que inicie sesión una vez.
1. Guarda `key.uid` como creador al crear recursos; al decidir si se puede modificar / eliminar, mira «¿lo construyó esta clave?» además de `scope_ok`.
1. Pon las operaciones de escritura en cola y devuelve `202` + la dirección de aprobación; revalida la clave y el hash del payload antes de ejecutar.
1. La página de aprobación muestra el resumen de la operación, la IP de origen y el prefijo de la clave; exige un inicio de sesión reciente antes de aprobar.
1. Registra eventos, pero nunca registres la clave en bruto.

## Solución de problemas

| Síntoma | Revisa |
| --- | --- |
| `active:false` | La clave está caducada o revocada, o esta plataforma no está en la clave |
| `scope_ok:false` | El scope solicitado no está en los permisos de la clave para esa plataforma |
| `resource_ok:false` | El recurso no está en la lista permitida marcada al emitir, ni fue creado por esta clave |
| 401 | El `client_id` / `client_secret` del sitio de recursos es incorrecto |
| 503 | El sitio de recursos no alcanza el endpoint de verificación, o su propia configuración no está completa |
| El usuario no coincide | El usuario nunca inició sesión en el sitio de recursos, o falta la asignación de `sub` |
| Estado incorrecto en la lista | El scheduler no corre: crontab debería llamar a `php bin/nomen schedule run` cada minuto |

## Hooks de complementos

- `bot.scopes`: añadir o modificar audiences / scopes.
- `bot.clients`: añadir asignaciones de cliente OAuth → plataforma.
- `bot.resources`: asumir la lista de recursos de la página de emisión; una devolución `null` pasa al provider.
- `bot.resource.allowed`: validar tipos de recurso distintos de `sites`.
- `bot.key.create`: validar / restringir antes de crear; puede rechazar con una excepción.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`: después de emitir, editar, revocar o eliminar.
- `bot.verify`: puede cambiar el veredicto antes de devolver la respuesta de verificación.
- `bot.action`: registrar o reemplazar operaciones de este sitio.
- `bot.action.approval`: decidir si esta operación necesita aprobación.
- `bot.approval.ttl`: ajustar la validez de la aprobación.
- `bot.approval.decide`: después de que el usuario apruebe o rechace.
- `bot.event`: después de escribir un evento.

## Límites de seguridad

- La clave en bruto aparece exactamente una vez; nunca se registra en logs ni registros de actividad.
- Un BotKey no es un token OAuth; `/api/userinfo`, los cambios de contraseña, el 2FA y los endpoints de administración no lo aceptan.
- Las plataformas, los permisos y la lista de recursos permitidos se pueden restringir después de emitir; la validez no se puede alargar — emite una clave nueva.
- Todas las operaciones de escritura requieren aprobación, y una aprobación está ligada al hash SHA-256 de la entrada; cambiar el contenido tras la aprobación no sirve de nada.
- Da a cada herramienta de IA su propia clave, emítela con el scope más pequeño y la validez más corta, y revócala cuando termines.
