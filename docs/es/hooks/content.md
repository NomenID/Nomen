# Hooks: Contenido y API del sitio

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — las ediciones manuales se sobrescriben.
>
> Fuente: `docs-internal/docmeta/hooks.json` y los puntos de llamada `Hooks::filter` / `Hooks::emit` en el código

## Hooks de este grupo

| Hook | Tipo | Argumentos | Cuándo |
|---|---|---|---|
| `activity.levels` | filter | levels | al escribir / mostrar el registro de actividad; los plugins aportan sus propios colores con «acción => white\|blue\|amber\|red» |
| `api.request` | filter | params | después de combinar los parámetros de `/nomen-api` (`$_GET` + `$_POST`) y filtrarlos por tipo, antes de validar format / action; se pueden modificar los parámetros o enrutar según la action |
| `api.response` | filter | data | antes de codificar como JSON la respuesta normal de `/nomen-api`; las respuestas de error (`api.error`) no pasan por aquí |
| `api.siteinfo` | filter | info, siprops, params | cuando el siteinfo de `/nomen-api` está ensamblado |
| `app.shell.props` | filter | props, userId, page | Después de que el shell SPA del área de aplicación ensambla los props completos (viewer / brand / footerHtml / csrf / locales / page); lo comparten `/api/app/*` y la primera carga, y `page` es el array page / data de la página actual. Devolver algo distinto de null sustituye todos los props |
| `asset.base_url` | filter | base, kind, config | cuando `Assets::url()` determina la base de un tipo de recurso; `base` es el prefijo calculado a partir de `config/assets.php` y `asset.kinds` (cadena vacía = ruta relativa al sitio), `config` es el array de configuración cargado. Devuelve non-null para reemplazar la base |
| `asset.deleted` | run | kind, file, context | después de que se elimine realmente un archivo local antiguo; actualmente se dispara al cambiar el avatar, `context` incluye user_id |
| `asset.kinds` | filter | kinds | al leer la tabla de tipos de recursos subidos; `kinds` asigna tipo => prefijo predeterminado del sitio (avatars / develops / recovery por defecto); los plugins pueden añadir tipos o cambiar su prefijo |
| `asset.stored` | run | kind, file, context | después de escribir un archivo subido; `file` es relativo a `/assets/<kind>/` (los adjuntos de recuperación usan `id de solicitud/nombre de archivo`), `context` incluye información de origen (avatares: user_id / previous; adjuntos de recuperación: request_id / name) |
| `asset.url` | filter | url, kind, path, context | cuando se genera una URL de recurso subido (avatares, iconos de aplicación / inicio de sesión, adjuntos de recuperación de cuentas); `url` es la URL final ya compuesta, `kind` es `avatars` / `develops` / `recovery`, `path` es relativo a `/assets/<kind>/`, `context` incluye `base` (prefijo externo, cadena vacía = relativo al sitio). Devuelve non-null para reemplazar la URL final |
| `bot.action` | filter | actions | cuando la lista de acciones de BotKey de este sitio está ensamblada; los plugins pueden registrar, reemplazar o eliminar acciones |
| `bot.action.approval` | filter | needs, action, key, input | antes de decidir si una acción necesita aprobación; devolver true fuerza la aprobación, false la ejecuta directamente (las acciones destructivas también se ejecutan directamente) |
| `bot.approval.decide` | run | approval, approved | después de que el usuario apruebe o rechace una aprobación de BotKey |
| `bot.approval.ttl` | filter | seconds, key, scope, action | al generar el evento de aprobación; ajusta la validez, el núcleo la limita a 60–3600 segundos |
| `bot.clients` | filter | clients | al leer la asignación «cliente OAuth → plataforma a la que puede emitir»; los plugins pueden añadir sus propios clientes sin tocar la configuración del sitio |
| `bot.event` | run | event | después de escribir el evento de BotKey; `event` es el array original (sin la clave en bruto) |
| `bot.key.create` | filter | plan, user, clientId | antes de crear la BotKey; `plan` contiene name / platforms / expires_at / full_access; el plugin puede restringirlo o rechazarlo lanzando una excepción; tras el cambio, el núcleo lo vuelve a validar |
| `bot.key.created` | run | key, user | después de escribir la BotKey en la base de datos; `key` es la fila de la base de datos (sin la clave en bruto); el plugin puede enviar notificaciones o sincronizar en este paso |
| `bot.key.deleted` | run | key, userId | después de eliminar una BotKey revocada / caducada; el registro de actividad y los registros de aprobaciones permanecen |
| `bot.key.revoked` | run | key | después de revocar la BotKey |
| `bot.key.updated` | run | key, before, userId | después de cambiar el nombre / las plataformas / los permisos de la BotKey; `before` es el publicRow anterior al cambio |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | al comprobar si la clave puede operar sobre un recurso; los tipos de recurso que no son sites (proyectos / repositorios / canales) se amplían con esto |
| `bot.resources` | filter | items, audience, user, meta | al ensamblar la lista de recursos de una plataforma en la página de emisión; si devuelve un array (puede estar vacío), el plugin asume el control; solo devolver null pasa al provider de la configuración del sitio |
| `bot.scopes` | filter | audiences | cuando el catálogo de audience / scope de la BotKey está ensamblado; los plugins pueden añadir scopes de los sitios del ecosistema o modificar label / risk |
| `bot.verify` | filter | result, key, client | cuando la respuesta de verificación de BotKey del sitio de recursos está ensamblada, antes de devolverla; el plugin puede cambiar el veredicto (rangos de IP, nivel de riesgo) |
| `brand.data` | filter | data | Después de que `Brand::all()` cargue `config/brand.php` por primera vez; `data` es el array completo de configuración de marca; devolver un array lo sustituye; se filtra una sola vez y se guarda en caché |
| `error.page` | filter | html, code, message, id | Después de que la página de error independiente genere el HTML y antes de la salida (`ErrorPage::show()` / excepciones no capturadas / errores fatales); `id` solo existe para 5xx en modo no depuración. Devolver una cadena sustituye todo el HTML de la página |
| `gate.check` | filter | allowed, ability, userId, context | después de que `Gate::userCan()` calcule la decisión del grupo; el plugin puede cambiar el veredicto (por rangos de IP, por interruptores del sitio); devolver un booleano sobrescribe el resultado |
| `gate.groups` | filter | groups, userId | Después de que `Gate::userGroups()` lea los grupos de la base de datos y antes de evaluar el permiso; `groups` es la lista de nombres de grupo (el anónimo solo tiene `*`); los plugins pueden añadir o quitar grupos según una fuente externa (mapeo de SSO corporativo, identidad por rango de IP, etc.). Devolver un array sustituye la lista; los nombres de grupo inválidos se ignoran |
| `http.headers` | filter | headers, kind | antes de enviar la respuesta; `kind` es `view` / `json` / `redirect`. Devuelve un array `名称 => 值`; si un valor es a su vez un array, se envían varias cabeceras con el mismo nombre. Solo añade cabeceras; no cambia el código de estado |
| `login.methods` | filter | methods | al ensamblar los métodos de inicio de sesión en la página de inicio de sesión; el plugin devuelve una entrada para registrar su propio método (id / label con el texto final / url como punto de entrada / logo opcional / by con el nombre visible del plugin); la página lo renderiza como una opción independiente y se puede fijar como método predeterminado |
| `nomencode.cache.key` | filter | key, text, context | antes de analizar NomenCode; devuelve una clave de caché personalizada; por defecto se genera a partir del hash de la tabla de directivas y del cuerpo |
| `nomencode.cache.ttl` | filter | ttl, context | antes de analizar NomenCode; devuelve los segundos de caché; 0 significa que esta vez no se almacena en caché. `context` es el contexto pasado por el llamador |
| `nomencode.directives` | filter | directives | al ensamblar la tabla de directivas de NomenCode; devuelve `name => ['bare' => bool, 'strip' => bool]` o una lista de names; solo se analizan las directivas registradas |
| `nomencode.functions` | filter | functions | al ensamblar la tabla de funciones de NomenCode; devuelve `name => callable`; los plugins pueden añadir funciones nativas `{name:arg|arg}` |
| `nomencode.link` | filter | url, target, context | al analizar el enlace interno nativo `{link:目标}`; devuelve la cadena de URL; devolver null significa que no se resolvió (se renderiza como enlace rojo) |
| `nomencode.link.cache.key` | filter | key, target, context | clave de caché del análisis de enlaces internos; cuando el contexto afecta al resultado del análisis, añádela a la clave |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | caché del análisis de enlaces internos; devuelve los segundos; 0 significa que esta vez no se almacena en caché |
| `nomencode.parse` | filter | parsed, context | después de analizar NomenCode o de acertar en la caché; devuelve la estructura `text` / `directives`; se puede reescribir el resultado |
| `nomencode.render` | filter | html, context | después de renderizar NomenCode como HTML, antes de devolverlo; se puede modificar el resultado completo |
| `nomencode.render.cache.key` | filter | key, text, context | clave de caché del renderizado de NomenCode; cuando el contexto afecta a la salida, añádela a la clave |
| `nomencode.render.cache.ttl` | filter | ttl, context | caché del renderizado de NomenCode; devuelve los segundos; 0 significa que esta vez no se almacena en caché |
| `nomencode.tags` | filter | tags | al ensamblar la tabla de etiquetas de NomenCode; devuelve `name => callable`; los plugins pueden añadir etiquetas nativas `{name}...{/name}` |
| `nomencode.template` | filter | template, name, context | al expandir `{{名称|参数}}`, obtiene el cuerpo de la plantilla; los parámetros son el nombre de la plantilla y el contexto; devuelve una cadena como fuente del cuerpo; devolver null significa que la plantilla no existe (se conserva el texto original) |
| `nomencode.template.signature` | filter | signature | invalida los análisis / renderizados en caché antiguos cuando cambia el cuerpo de la plantilla; devuelve una cadena que representa la versión actual de la plantilla |
| `pages.admin.editor.extras` | filter | html, page | debajo del editor Markdown del panel del plugin Pages; el valor devuelto se emite tal cual, para añadir fragmentos de formulario extra al editor |
| `pages.content.before_save` | filter | data, existing, isNew | antes de que el plugin Pages escriba en la base de datos; se pueden modificar campos |
| `pages.content.deleted` | run | pageId, page, userId | antes de que el plugin Pages elimine |
| `pages.content.saved` | run | pageId, data, isNew, userId | después de que el plugin Pages guarde |
| `permissions.changed` | run | event, context | Después de que se guarden cambios en reglas de permisos / aplicación de roles / grupos personalizados / pertenencia de usuarios; `event` es `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, y `context` lleva los campos correspondientes group, ability, allowed, label, user_id, actor_id, etc.; los plugins pueden limpiar la caché o sincronizar con sistemas externos a partir de ello |
| `plugin.disabled` | run | slug, manifest | después de deshabilitar el plugin y de volver a escribir la lista enabled; los datos y los ajustes siguen ahí |
| `plugin.enabled` | run | slug, manifest, firstTime | después de habilitar el plugin y de volver a escribir la lista enabled; `firstTime` indica si es la primera instalación |
| `plugin.installed` | run | slug, manifest | después de la primera habilitación del plugin y de que se ejecute el callback install (`plugins enable`; no en cada petición) |
| `plugin.settings.saved` | run | slug, changed, before | después de escribir correctamente los ajustes del plugin; `changed` solo contiene las claves que realmente cambiaron; `before` es el valor completo anterior al guardado |
| `plugin.uninstalled` | run | slug, purge | después de desinstalar el plugin; `purge` = true significa que se eliminó el archivo de configuración de este sitio |
| `plugin.upgraded` | run | slug, from, to, manifest | después de que cambie el número de versión del plugin y se ejecuten la migración y el callback upgrade (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | cuando el administrador revisa un ticket de recuperación (aprobar / rechazar / reenviar enlace), antes de ejecutar la acción; `context` tiene action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | antes de escribir la apelación de recuperación en la base de datos y de enviar la notificación; `context` tiene user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block vuelve a la página de apelación y conserva el contenido ya rellenado |
| `response.html` | filter | html, layout | después de renderizar el layout de la página y de `Url::filterHtml`, antes de enviarlo; adecuado para procesamientos de toda la página como inyectar scripts de análisis o cambiar enlaces de todo el sitio |
| `response.json` | filter | data, status, context | Antes de que `Response::json()` codifique la salida; todas las API JSON que pasan por Response (incluidas /api/app/*, las API de administración, las respuestas de subida y los captcha) pasan por aquí. `context` es method / path / ajax; devolver algo distinto de null sustituye los datos de la respuesta; el código de estado no se cambia aquí |
| `response.minify` | filter | enabled, layout | antes de enviar el HTML de la página; devolver false omite la compresión de los espacios en blanco y la indentación entre etiquetas; el contenido de `pre` / `textarea` / `script` / `style` no se ve afectado |
| `response.redirect` | filter | url, status, context | Antes de que `Response::redirect()` envíe la cabecera Location; `url` ya ha pasado por `Url::to()`, y `context` es method / path / ajax. Devolver una cadena no vacía sustituye la URL final de redirección |
| `robots.txt` | filter | body | antes de enviar `/robots.txt`; devuelve el cuerpo completo |
| `schedule.budget` | filter | budget | al empezar `schedule run`; devuelve los segundos que este latido puede ocupar; mínimo 5 segundos |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | después de que `Schedule::soon()` escriba la tarea en la tabla de la cola; `rowId` es el id de la fila de la cola |
| `schedule.handlers` | filter | handlers | antes de ejecutar tareas de cola de una sola vez; devuelve `id => callable(payload)`; solo las tareas registradas pueden programarse con `Schedule::soon()` para el próximo minuto |
| `schedule.run.after` | run | lines | al terminar `schedule run`; `lines` son las líneas de registro que se imprimirán esta vez |
| `schedule.run.before` | run | budget | al empezar `schedule run`, antes de ejecutar cualquier tarea; `budget` es el presupuesto de tiempo de esta pasada |
| `schedule.task.after` | run | id, source, status, error, seconds | después de ejecutar una tarea normal o de cola; `status` es `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | antes de ejecutar una tarea normal o de cola; `source` es `task` / `queue`; devolver false omite esta tarea |
| `schedule.tasks` | filter | tasks | al ensamblar la lista de tareas programadas (`schedule run`, página de ajustes del panel); devuelve entradas para registrar las tareas del plugin; el id usa `slug.name`, el intervalo se escribe en `every` (segundos) o `daily_at` (HH:MM), y `run` es el callback |
| `site.settings.get` | filter | value, key, default | Cuando `Settings::get()` lee un ajuste del sitio; `value` es el valor de la base de datos o el valor por defecto, `key` es el nombre del ajuste y `default` es el valor por defecto recibido; devolver algo distinto de null sustituye el resultado |
| `sitemap.xml` | filter | xml | antes de enviar `/sitemap.xml`; devuelve el XML completo |
| `sudo.commands` | filter | commands, actorId | al ensamblar la tabla de comandos del terminal sudo (terminal del panel, `php bin/nomen sudo`); devuelve «nombre de comando => entrada» para añadir tus propios comandos; el `run` de la entrada es `(Commander $shell, array $args, array $flags)`; `actorId` es la cuenta actual |
| `update.completed` | run | from, to, info | la primera solicitud normal del sitio después de una actualización automática exitosa (el plugin ya se ejecuta con el código nuevo); no se dispara dentro del proceso de actualización; una actualización solo lo dispara una vez |
| `update.preflight` | filter | reason, offer, current | después de que la actualización automática descargue y verifique el paquete, antes de sobrescribir archivos; devolver una cadena no vacía aborta esta actualización (en ese momento el plugin sigue con el código antiguo; los archivos y la base de datos están intactos; abortar es seguro) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Antes de que la validación de subidas compruebe el MIME real (avatar kind=avatars, iconos de aplicación / inicio de sesión kind=develops, adjuntos de recuperación kind=recovery); devolver un array de tipos MIME permitidos; un array vacío o que no sea array se trata como el valor por defecto |
| `upload.max_bytes` | filter | bytes, kind, context | Antes de validar el límite de tamaño del archivo subido; `bytes` es el límite por defecto / configurado (2MB para avatares e iconos; los adjuntos de recuperación leen `config/recovery.php`); devolver un entero positivo lo sustituye; 0 o un valor no numérico se trata como el valor por defecto |
| `view.data` | filter | data, template, layout | Antes de que `Response::view()` renderice la plantilla; `data` es el array de variables de la plantilla y se puede añadir, quitar o modificar; si el valor devuelto no es un array, se renderiza con los datos originales |

## Puntos de llamada

### activity.levels

- Tipo: filter
- Argumentos: levels
- Cuándo: al escribir / mostrar el registro de actividad; los plugins aportan sus propios colores con «acción => white\|blue\|amber\|red»
- Puntos de llamada:
  - `src/ActivityLog.php` (filter)

### api.request

- Tipo: filter
- Argumentos: params
- Cuándo: después de combinar los parámetros de `/nomen-api` (`$_GET` + `$_POST`) y filtrarlos por tipo, antes de validar format / action; se pueden modificar los parámetros o enrutar según la action
- Puntos de llamada:
  - `src/Api.php` (filter)

### api.response

- Tipo: filter
- Argumentos: data
- Cuándo: antes de codificar como JSON la respuesta normal de `/nomen-api`; las respuestas de error (`api.error`) no pasan por aquí
- Puntos de llamada:
  - `src/Api.php` (filter)

### api.siteinfo

- Tipo: filter
- Argumentos: info, siprops, params
- Cuándo: cuando el siteinfo de `/nomen-api` está ensamblado
- Puntos de llamada:
  - `src/Api/Core.php` (filter)

### app.shell.props

- Tipo: filter
- Argumentos: props, userId, page
- Cuándo: Después de que el shell SPA del área de aplicación ensambla los props completos (viewer / brand / footerHtml / csrf / locales / page); lo comparten `/api/app/*` y la primera carga, y `page` es el array page / data de la página actual. Devolver algo distinto de null sustituye todos los props
- Puntos de llamada:
  - `src/AppData.php` (filter)

### asset.base_url

- Tipo: filter
- Argumentos: base, kind, config
- Cuándo: cuando `Assets::url()` determina la base de un tipo de recurso; `base` es el prefijo calculado a partir de `config/assets.php` y `asset.kinds` (cadena vacía = ruta relativa al sitio), `config` es el array de configuración cargado. Devuelve non-null para reemplazar la base
- Puntos de llamada:
  - `src/Assets.php` (filter)

### asset.deleted

- Tipo: run
- Argumentos: kind, file, context
- Cuándo: después de que se elimine realmente un archivo local antiguo; actualmente se dispara al cambiar el avatar, `context` incluye user_id
- Puntos de llamada:
  - `src/Assets.php` (run)

### asset.kinds

- Tipo: filter
- Argumentos: kinds
- Cuándo: al leer la tabla de tipos de recursos subidos; `kinds` asigna tipo => prefijo predeterminado del sitio (avatars / develops / recovery por defecto); los plugins pueden añadir tipos o cambiar su prefijo
- Puntos de llamada:
  - `src/Assets.php` (filter)

### asset.stored

- Tipo: run
- Argumentos: kind, file, context
- Cuándo: después de escribir un archivo subido; `file` es relativo a `/assets/<kind>/` (los adjuntos de recuperación usan `id de solicitud/nombre de archivo`), `context` incluye información de origen (avatares: user_id / previous; adjuntos de recuperación: request_id / name)
- Puntos de llamada:
  - `src/Assets.php` (run)

### asset.url

- Tipo: filter
- Argumentos: url, kind, path, context
- Cuándo: cuando se genera una URL de recurso subido (avatares, iconos de aplicación / inicio de sesión, adjuntos de recuperación de cuentas); `url` es la URL final ya compuesta, `kind` es `avatars` / `develops` / `recovery`, `path` es relativo a `/assets/<kind>/`, `context` incluye `base` (prefijo externo, cadena vacía = relativo al sitio). Devuelve non-null para reemplazar la URL final
- Puntos de llamada:
  - `src/Assets.php` (filter)

### bot.action

- Tipo: filter
- Argumentos: actions
- Cuándo: cuando la lista de acciones de BotKey de este sitio está ensamblada; los plugins pueden registrar, reemplazar o eliminar acciones
- Puntos de llamada:
  - `src/BotActions.php` (filter)

### bot.action.approval

- Tipo: filter
- Argumentos: needs, action, key, input
- Cuándo: antes de decidir si una acción necesita aprobación; devolver true fuerza la aprobación, false la ejecuta directamente (las acciones destructivas también se ejecutan directamente)
- Puntos de llamada:
  - `src/BotActions.php` (filter, 2 puntos)

### bot.approval.decide

- Tipo: run
- Argumentos: approval, approved
- Cuándo: después de que el usuario apruebe o rechace una aprobación de BotKey
- Puntos de llamada:
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- Tipo: filter
- Argumentos: seconds, key, scope, action
- Cuándo: al generar el evento de aprobación; ajusta la validez, el núcleo la limita a 60–3600 segundos
- Puntos de llamada:
  - `src/BotApprovals.php` (filter)

### bot.clients

- Tipo: filter
- Argumentos: clients
- Cuándo: al leer la asignación «cliente OAuth → plataforma a la que puede emitir»; los plugins pueden añadir sus propios clientes sin tocar la configuración del sitio
- Puntos de llamada:
  - `src/BotScopes.php` (filter)

### bot.event

- Tipo: run
- Argumentos: event
- Cuándo: después de escribir el evento de BotKey; `event` es el array original (sin la clave en bruto)
- Puntos de llamada:
  - `src/BotEvents.php` (run)

### bot.key.create

- Tipo: filter
- Argumentos: plan, user, clientId
- Cuándo: antes de crear la BotKey; `plan` contiene name / platforms / expires_at / full_access; el plugin puede restringirlo o rechazarlo lanzando una excepción; tras el cambio, el núcleo lo vuelve a validar
- Puntos de llamada:
  - `src/BotKeys.php` (filter)

### bot.key.created

- Tipo: run
- Argumentos: key, user
- Cuándo: después de escribir la BotKey en la base de datos; `key` es la fila de la base de datos (sin la clave en bruto); el plugin puede enviar notificaciones o sincronizar en este paso
- Puntos de llamada:
  - `src/BotKeys.php` (run)

### bot.key.deleted

- Tipo: run
- Argumentos: key, userId
- Cuándo: después de eliminar una BotKey revocada / caducada; el registro de actividad y los registros de aprobaciones permanecen
- Puntos de llamada:
  - `src/BotKeys.php` (run)

### bot.key.revoked

- Tipo: run
- Argumentos: key
- Cuándo: después de revocar la BotKey
- Puntos de llamada:
  - `src/BotKeys.php` (run)

### bot.key.updated

- Tipo: run
- Argumentos: key, before, userId
- Cuándo: después de cambiar el nombre / las plataformas / los permisos de la BotKey; `before` es el publicRow anterior al cambio
- Puntos de llamada:
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- Tipo: filter
- Argumentos: allowed, key, resource, audience
- Cuándo: al comprobar si la clave puede operar sobre un recurso; los tipos de recurso que no son sites (proyectos / repositorios / canales) se amplían con esto
- Puntos de llamada:
  - `src/BotScopes.php` (filter)

### bot.resources

- Tipo: filter
- Argumentos: items, audience, user, meta
- Cuándo: al ensamblar la lista de recursos de una plataforma en la página de emisión; si devuelve un array (puede estar vacío), el plugin asume el control; solo devolver null pasa al provider de la configuración del sitio
- Puntos de llamada:
  - `src/BotScopes.php` (filter)

### bot.scopes

- Tipo: filter
- Argumentos: audiences
- Cuándo: cuando el catálogo de audience / scope de la BotKey está ensamblado; los plugins pueden añadir scopes de los sitios del ecosistema o modificar label / risk
- Puntos de llamada:
  - `src/BotScopes.php` (filter)

### bot.verify

- Tipo: filter
- Argumentos: result, key, client
- Cuándo: cuando la respuesta de verificación de BotKey del sitio de recursos está ensamblada, antes de devolverla; el plugin puede cambiar el veredicto (rangos de IP, nivel de riesgo)
- Puntos de llamada:
  - `controllers/BotApiController.php` (filter)

### brand.data

- Tipo: filter
- Argumentos: data
- Cuándo: Después de que `Brand::all()` cargue `config/brand.php` por primera vez; `data` es el array completo de configuración de marca; devolver un array lo sustituye; se filtra una sola vez y se guarda en caché
- Puntos de llamada:
  - `src/Brand.php` (filter)

### error.page

- Tipo: filter
- Argumentos: html, code, message, id
- Cuándo: Después de que la página de error independiente genere el HTML y antes de la salida (`ErrorPage::show()` / excepciones no capturadas / errores fatales); `id` solo existe para 5xx en modo no depuración. Devolver una cadena sustituye todo el HTML de la página
- Puntos de llamada:
  - `src/ErrorPage.php` (filter)

### gate.check

- Tipo: filter
- Argumentos: allowed, ability, userId, context
- Cuándo: después de que `Gate::userCan()` calcule la decisión del grupo; el plugin puede cambiar el veredicto (por rangos de IP, por interruptores del sitio); devolver un booleano sobrescribe el resultado
- Puntos de llamada:
  - `src/Gate.php` (filter)

### gate.groups

- Tipo: filter
- Argumentos: groups, userId
- Cuándo: Después de que `Gate::userGroups()` lea los grupos de la base de datos y antes de evaluar el permiso; `groups` es la lista de nombres de grupo (el anónimo solo tiene `*`); los plugins pueden añadir o quitar grupos según una fuente externa (mapeo de SSO corporativo, identidad por rango de IP, etc.). Devolver un array sustituye la lista; los nombres de grupo inválidos se ignoran
- Puntos de llamada:
  - `src/Gate.php` (filter)

### http.headers

- Tipo: filter
- Argumentos: headers, kind
- Cuándo: antes de enviar la respuesta; `kind` es `view` / `json` / `redirect`. Devuelve un array `名称 => 值`; si un valor es a su vez un array, se envían varias cabeceras con el mismo nombre. Solo añade cabeceras; no cambia el código de estado
- Puntos de llamada:
  - `src/Response.php` (filter)

### login.methods

- Tipo: filter
- Argumentos: methods
- Cuándo: al ensamblar los métodos de inicio de sesión en la página de inicio de sesión; el plugin devuelve una entrada para registrar su propio método (id / label con el texto final / url como punto de entrada / logo opcional / by con el nombre visible del plugin); la página lo renderiza como una opción independiente y se puede fijar como método predeterminado
- Puntos de llamada:
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- Tipo: filter
- Argumentos: key, text, context
- Cuándo: antes de analizar NomenCode; devuelve una clave de caché personalizada; por defecto se genera a partir del hash de la tabla de directivas y del cuerpo
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- Tipo: filter
- Argumentos: ttl, context
- Cuándo: antes de analizar NomenCode; devuelve los segundos de caché; 0 significa que esta vez no se almacena en caché. `context` es el contexto pasado por el llamador
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### nomencode.directives

- Tipo: filter
- Argumentos: directives
- Cuándo: al ensamblar la tabla de directivas de NomenCode; devuelve `name => ['bare' => bool, 'strip' => bool]` o una lista de names; solo se analizan las directivas registradas
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### nomencode.functions

- Tipo: filter
- Argumentos: functions
- Cuándo: al ensamblar la tabla de funciones de NomenCode; devuelve `name => callable`; los plugins pueden añadir funciones nativas `{name:arg|arg}`
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### nomencode.link

- Tipo: filter
- Argumentos: url, target, context
- Cuándo: al analizar el enlace interno nativo `{link:目标}`; devuelve la cadena de URL; devolver null significa que no se resolvió (se renderiza como enlace rojo)
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- Tipo: filter
- Argumentos: key, target, context
- Cuándo: clave de caché del análisis de enlaces internos; cuando el contexto afecta al resultado del análisis, añádela a la clave
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- Tipo: filter
- Argumentos: ttl, target, context
- Cuándo: caché del análisis de enlaces internos; devuelve los segundos; 0 significa que esta vez no se almacena en caché
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### nomencode.parse

- Tipo: filter
- Argumentos: parsed, context
- Cuándo: después de analizar NomenCode o de acertar en la caché; devuelve la estructura `text` / `directives`; se puede reescribir el resultado
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### nomencode.render

- Tipo: filter
- Argumentos: html, context
- Cuándo: después de renderizar NomenCode como HTML, antes de devolverlo; se puede modificar el resultado completo
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- Tipo: filter
- Argumentos: key, text, context
- Cuándo: clave de caché del renderizado de NomenCode; cuando el contexto afecta a la salida, añádela a la clave
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- Tipo: filter
- Argumentos: ttl, context
- Cuándo: caché del renderizado de NomenCode; devuelve los segundos; 0 significa que esta vez no se almacena en caché
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### nomencode.tags

- Tipo: filter
- Argumentos: tags
- Cuándo: al ensamblar la tabla de etiquetas de NomenCode; devuelve `name => callable`; los plugins pueden añadir etiquetas nativas `{name}...{/name}`
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### nomencode.template

- Tipo: filter
- Argumentos: template, name, context
- Cuándo: al expandir `{{名称|参数}}`, obtiene el cuerpo de la plantilla; los parámetros son el nombre de la plantilla y el contexto; devuelve una cadena como fuente del cuerpo; devolver null significa que la plantilla no existe (se conserva el texto original)
- Puntos de llamada:
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- Tipo: filter
- Argumentos: signature
- Cuándo: invalida los análisis / renderizados en caché antiguos cuando cambia el cuerpo de la plantilla; devuelve una cadena que representa la versión actual de la plantilla
- Puntos de llamada:
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- Tipo: filter
- Argumentos: html, page
- Cuándo: debajo del editor Markdown del panel del plugin Pages; el valor devuelto se emite tal cual, para añadir fragmentos de formulario extra al editor
- Nota: son hooks propios del plugin Pages; el núcleo no los dispara; sin Pages habilitado, este hook no existe.
- Puntos de llamada: los dispara el plugin Pages; el código fuente está en su propio repositorio

### pages.content.before_save

- Tipo: filter
- Argumentos: data, existing, isNew
- Cuándo: antes de que el plugin Pages escriba en la base de datos; se pueden modificar campos
- Puntos de llamada: los dispara el plugin Pages; el código fuente está en su propio repositorio

### pages.content.deleted

- Tipo: run
- Argumentos: pageId, page, userId
- Cuándo: antes de que el plugin Pages elimine
- Puntos de llamada: los dispara el plugin Pages; el código fuente está en su propio repositorio

### pages.content.saved

- Tipo: run
- Argumentos: pageId, data, isNew, userId
- Cuándo: después de que el plugin Pages guarde
- Puntos de llamada: los dispara el plugin Pages; el código fuente está en su propio repositorio

### permissions.changed

- Tipo: run
- Argumentos: event, context
- Cuándo: Después de que se guarden cambios en reglas de permisos / aplicación de roles / grupos personalizados / pertenencia de usuarios; `event` es `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, y `context` lleva los campos correspondientes group, ability, allowed, label, user_id, actor_id, etc.; los plugins pueden limpiar la caché o sincronizar con sistemas externos a partir de ello
- Puntos de llamada:
  - `src/Permissions.php` (run, 8 puntos)

### plugin.disabled

- Tipo: run
- Argumentos: slug, manifest
- Cuándo: después de deshabilitar el plugin y de volver a escribir la lista enabled; los datos y los ajustes siguen ahí
- Puntos de llamada:
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- Tipo: run
- Argumentos: slug, manifest, firstTime
- Cuándo: después de habilitar el plugin y de volver a escribir la lista enabled; `firstTime` indica si es la primera instalación
- Puntos de llamada:
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- Tipo: run
- Argumentos: slug, manifest
- Cuándo: después de la primera habilitación del plugin y de que se ejecute el callback install (`plugins enable`; no en cada petición)
- Puntos de llamada:
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- Tipo: run
- Argumentos: slug, changed, before
- Cuándo: después de escribir correctamente los ajustes del plugin; `changed` solo contiene las claves que realmente cambiaron; `before` es el valor completo anterior al guardado
- Puntos de llamada:
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- Tipo: run
- Argumentos: slug, purge
- Cuándo: después de desinstalar el plugin; `purge` = true significa que se eliminó el archivo de configuración de este sitio
- Puntos de llamada:
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- Tipo: run
- Argumentos: slug, from, to, manifest
- Cuándo: después de que cambie el número de versión del plugin y se ejecuten la migración y el callback upgrade (`plugins upgrade`)
- Puntos de llamada:
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- Tipo: filter
- Argumentos: screen, context
- Cuándo: cuando el administrador revisa un ticket de recuperación (aprobar / rechazar / reenviar enlace), antes de ejecutar la acción; `context` tiene action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- Tipo: filter
- Argumentos: screen, context
- Cuándo: antes de escribir la apelación de recuperación en la base de datos y de enviar la notificación; `context` tiene user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block vuelve a la página de apelación y conserva el contenido ya rellenado
- Puntos de llamada:
  - `controllers/RecoveryController.php` (filter)

### response.html

- Tipo: filter
- Argumentos: html, layout
- Cuándo: después de renderizar el layout de la página y de `Url::filterHtml`, antes de enviarlo; adecuado para procesamientos de toda la página como inyectar scripts de análisis o cambiar enlaces de todo el sitio
- Puntos de llamada:
  - `src/Response.php` (filter)

### response.json

- Tipo: filter
- Argumentos: data, status, context
- Cuándo: Antes de que `Response::json()` codifique la salida; todas las API JSON que pasan por Response (incluidas /api/app/*, las API de administración, las respuestas de subida y los captcha) pasan por aquí. `context` es method / path / ajax; devolver algo distinto de null sustituye los datos de la respuesta; el código de estado no se cambia aquí
- Puntos de llamada:
  - `src/Response.php` (filter)

### response.minify

- Tipo: filter
- Argumentos: enabled, layout
- Cuándo: antes de enviar el HTML de la página; devolver false omite la compresión de los espacios en blanco y la indentación entre etiquetas; el contenido de `pre` / `textarea` / `script` / `style` no se ve afectado
- Puntos de llamada:
  - `src/Response.php` (filter)

### response.redirect

- Tipo: filter
- Argumentos: url, status, context
- Cuándo: Antes de que `Response::redirect()` envíe la cabecera Location; `url` ya ha pasado por `Url::to()`, y `context` es method / path / ajax. Devolver una cadena no vacía sustituye la URL final de redirección
- Puntos de llamada:
  - `src/Response.php` (filter)

### robots.txt

- Tipo: filter
- Argumentos: body
- Cuándo: antes de enviar `/robots.txt`; devuelve el cuerpo completo
- Puntos de llamada:
  - `public/index.php` (filter)

### schedule.budget

- Tipo: filter
- Argumentos: budget
- Cuándo: al empezar `schedule run`; devuelve los segundos que este latido puede ocupar; mínimo 5 segundos
- Puntos de llamada:
  - `src/Schedule.php` (filter)

### schedule.enqueued

- Tipo: run
- Argumentos: id, payload, dueAt, rowId
- Cuándo: después de que `Schedule::soon()` escriba la tarea en la tabla de la cola; `rowId` es el id de la fila de la cola
- Puntos de llamada:
  - `src/Schedule.php` (run)

### schedule.handlers

- Tipo: filter
- Argumentos: handlers
- Cuándo: antes de ejecutar tareas de cola de una sola vez; devuelve `id => callable(payload)`; solo las tareas registradas pueden programarse con `Schedule::soon()` para el próximo minuto
- Puntos de llamada:
  - `src/Schedule.php` (filter)

### schedule.run.after

- Tipo: run
- Argumentos: lines
- Cuándo: al terminar `schedule run`; `lines` son las líneas de registro que se imprimirán esta vez
- Puntos de llamada:
  - `src/Schedule.php` (run)

### schedule.run.before

- Tipo: run
- Argumentos: budget
- Cuándo: al empezar `schedule run`, antes de ejecutar cualquier tarea; `budget` es el presupuesto de tiempo de esta pasada
- Puntos de llamada:
  - `src/Schedule.php` (run)

### schedule.task.after

- Tipo: run
- Argumentos: id, source, status, error, seconds
- Cuándo: después de ejecutar una tarea normal o de cola; `status` es `ok` / `skipped` / `error`
- Puntos de llamada:
  - `src/Schedule.php` (run, 2 puntos)

### schedule.task.before

- Tipo: run
- Argumentos: id, source, payload
- Cuándo: antes de ejecutar una tarea normal o de cola; `source` es `task` / `queue`; devolver false omite esta tarea
- Puntos de llamada:
  - `src/Schedule.php` (run, 2 puntos)

### schedule.tasks

- Tipo: filter
- Argumentos: tasks
- Cuándo: al ensamblar la lista de tareas programadas (`schedule run`, página de ajustes del panel); devuelve entradas para registrar las tareas del plugin; el id usa `slug.name`, el intervalo se escribe en `every` (segundos) o `daily_at` (HH:MM), y `run` es el callback
- Puntos de llamada:
  - `src/Schedule.php` (filter)

### site.settings.get

- Tipo: filter
- Argumentos: value, key, default
- Cuándo: Cuando `Settings::get()` lee un ajuste del sitio; `value` es el valor de la base de datos o el valor por defecto, `key` es el nombre del ajuste y `default` es el valor por defecto recibido; devolver algo distinto de null sustituye el resultado
- Puntos de llamada:
  - `src/Settings.php` (filter)

### sitemap.xml

- Tipo: filter
- Argumentos: xml
- Cuándo: antes de enviar `/sitemap.xml`; devuelve el XML completo
- Puntos de llamada:
  - `public/index.php` (filter)

### sudo.commands

- Tipo: filter
- Argumentos: commands, actorId
- Cuándo: al ensamblar la tabla de comandos del terminal sudo (terminal del panel, `php bin/nomen sudo`); devuelve «nombre de comando => entrada» para añadir tus propios comandos; el `run` de la entrada es `(Commander $shell, array $args, array $flags)`; `actorId` es la cuenta actual
- Puntos de llamada:
  - `src/Sudo/Commands.php` (filter)

### update.completed

- Tipo: run
- Argumentos: from, to, info
- Cuándo: la primera solicitud normal del sitio después de una actualización automática exitosa (el plugin ya se ejecuta con el código nuevo); no se dispara dentro del proceso de actualización; una actualización solo lo dispara una vez
- Puntos de llamada:
  - `src/AutoUpdate.php` (run)

### update.preflight

- Tipo: filter
- Argumentos: reason, offer, current
- Cuándo: después de que la actualización automática descargue y verifique el paquete, antes de sobrescribir archivos; devolver una cadena no vacía aborta esta actualización (en ese momento el plugin sigue con el código antiguo; los archivos y la base de datos están intactos; abortar es seguro)
- Puntos de llamada:
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- Tipo: filter
- Argumentos: mimes, kind, context
- Cuándo: Antes de que la validación de subidas compruebe el MIME real (avatar kind=avatars, iconos de aplicación / inicio de sesión kind=develops, adjuntos de recuperación kind=recovery); devolver un array de tipos MIME permitidos; un array vacío o que no sea array se trata como el valor por defecto
- Puntos de llamada:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- Tipo: filter
- Argumentos: bytes, kind, context
- Cuándo: Antes de validar el límite de tamaño del archivo subido; `bytes` es el límite por defecto / configurado (2MB para avatares e iconos; los adjuntos de recuperación leen `config/recovery.php`); devolver un entero positivo lo sustituye; 0 o un valor no numérico se trata como el valor por defecto
- Puntos de llamada:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- Tipo: filter
- Argumentos: data, template, layout
- Cuándo: Antes de que `Response::view()` renderice la plantilla; `data` es el array de variables de la plantilla y se puede añadir, quitar o modificar; si el valor devuelto no es un array, se renderiza con los datos originales
- Puntos de llamada:
  - `src/Response.php` (filter)
