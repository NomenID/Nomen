<h1>Panel de administración</h1>

`/admin` es el punto de entrada al panel de administración. La interfaz es una aplicación Vue de una sola página y los datos pasan por `/api/admin/*`, pero **las páginas de los plugins siguen siendo HTML renderizado en el servidor**, incrustadas en el panel por el shell.

## Barra lateral

| Menú | Dirección | Para qué sirve |
| --- | --- | --- |
| Resumen | `/admin` | estadísticas, versión, actividad reciente, estado de los plugins |
| Permisos | `/admin/permissions` | cuadrícula de grupos × capacidades, tres estados: permitir / denegar / predeterminado |
| Página de inicio | `/admin/homepage` | modo de página de inicio, título, botones, enlaces de pie de página |
| Usuarios | `/admin/users` | lista, búsqueda, habilitar/deshabilitar, cambiar roles, asignar grupos, ver detalles |
| Aplicaciones | `/admin/apps` | aplicaciones OAuth: crear, editar, restablecer secreto, eliminar |
| Métodos de inicio de sesión | `/admin/identities` | interruptores para los cinco métodos de inicio de sesión, método de inicio de sesión predeterminado, métodos de verificación en dos pasos, gestión de proveedores de terceros |
| Montajes | `/admin/mounts` | direcciones públicas ocupadas por los plugins; las rutas se pueden cambiar |
| Solicitudes de recuperación | `/admin/recovery` | revisión de solicitudes de recuperación |
| Registro de actividad | `/admin/logs` | registros de inicio de sesión y acciones, exportables a CSV |
| Ajustes | `/admin/settings` | política de verificación en dos pasos, backend de caché y vaciado, interruptor de la API del sitio |
| Páginas de plugins | `/admin/<slug>` | páginas registradas por los plugins, agrupadas en secciones como «Contenido» |

Las páginas de los plugins se registran mediante `adminPages` o `Admin::page()`; el texto del menú y la agrupación los aporta el plugin.

Un elemento del menú solo aparece cuando se tiene la capacidad correspondiente (por ejemplo, sin `users.manage` no hay entrada «Usuarios»), pero el control real está en los endpoints: cada `/api/admin/*` lleva su propio middleware `can:<capacidad>`. Ver [modelo de permisos](internals/permissions.nomen).

## Página de permisos

Cuadrícula de grupos y capacidades. Las filas son grupos y las columnas capacidades (las del núcleo más las registradas por los plugins, que aparecen automáticamente).

- Una celda recorre tres estados: predeterminado → permitir → denegar → predeterminado. **Denegar siempre prevalece sobre permitir**, incluso cuando se aplican varios grupos a la vez.
- «Predeterminado» viene de `config/permissions.php`; las reglas marcadas con clics se escriben en la tabla `group_rules` — una celda con punto es una regla anulada por una regla de base de datos.
- Los grupos implícitos (`*` / `user`) solo se muestran; no se pueden asignar ni cambiar sus reglas.
- Guardar con el grupo `administrator` configurado para denegarlo todo también se guarda — es prerrogativa del propietario del sitio, y después solo se puede rescatar con `php bin/nomen group:assign <cuenta> administrator`.

## Página de usuarios

- La lista se muestra por UNID — **los ids autoincrementales nunca aparecen en la interfaz**.
- La búsqueda cubre nombre de usuario / correo electrónico / UNID.
- «Nuevo usuario» crea la cuenta directamente: nombre de usuario, correo electrónico, nombre para mostrar, contraseña (se genera automáticamente si se deja vacía); país / región, fecha de nacimiento y sexo son opcionales. Las cuentas creadas por un administrador se consideran ya activadas y no necesitan un correo de verificación.
- Cuando el correo se deja vacío, se usa `nombre-de-usuario@0user.nomenid.org` como dirección provisional (el campo email de OAuth no puede estar vacío), y esa dirección se trata automáticamente como «no enviar correo nunca».
- Al crear puedes marcar «Considerar este correo como verificado, pero no enviarle correo nunca». Eso establece `users.email_send_disabled = 1`, **y ningún correo del sitio se entrega jamás a esa dirección** (`Email::sendDetailed()` lo intercepta en todas partes) — útil para direcciones de prueba que no existen. La marca se limpia automáticamente cuando el usuario la reemplaza por un correo real y lo verifica; un administrador también puede activarla o desactivarla manualmente en la página de detalles.
- Acciones por fila: deshabilitar / habilitar, convertir en administrador / quitar administrador. Estas dos acciones disparan los hooks `admin.user.status_changed` y `admin.user.role_changed`.
- Página de detalles: perfil, lista de correos, dispositivos, estado de verificación en dos pasos, vinculaciones de terceros, **grupos de permisos** (guardar con casillas dispara `admin.user.groups_changed`), actividad reciente.
- La página de detalles puede **restablecer la contraseña**: escribe una nueva o déjala vacía para generarla automáticamente, y opcionalmente marca «enviar la nueva contraseña a su correo». Si el correo está marcado como nunca-enviar, o la cuenta no tiene una dirección utilizable, no se envía y la interfaz explica el motivo. El restablecimiento revoca todos los tokens OAuth de la cuenta y las demás sesiones.
- El desplegable de **verificación en dos pasos** de la página de detalles puede elegir «No habilitar nunca» (`users.two_factor_disabled = 1`). Esto anula la política del sitio — adecuado para cuentas cuyo correo es provisional y no pueden recibir códigos; la anulación se levanta cuando el usuario cambia la política en sus propios ajustes.
- **Eliminar cuenta** aparece solo en la página de detalles y solo para cuentas normales creadas en los últimos 7 días (no puedes eliminarte a ti mismo ni eliminar a otros administradores). Antes de eliminar, el nombre de usuario, el correo, el país, la fecha de nacimiento y el sexo se escriben en el registro de actividad (`admin.user_delete`); luego las tablas de ejecución sin claves foráneas se vacían mediante el flujo de eliminación de cuenta, y el hook `user.deleted` se dispara como siempre.
- Los nombres de columna de la exportación CSV son «ID / ID del operador / ID de destino» y los valores son todos UNID.

## Página de aplicaciones

Crear una aplicación requiere: nombre, URLs de devolución de llamada (una por línea), scopes y si se exige PKCE.

- `client_secret` se muestra **solo una vez**; después solo se puede restablecer.
- Restablecer el secreto invalida el anterior de inmediato.
- Eliminar una aplicación **no revoca los tokens ya emitidos** (expiran de forma natural).

## Registro de actividad

Registra inicios de sesión, cambios de contraseña, acciones de administración y cambios de verificación en dos pasos. Se puede filtrar por acción, categoría y tiempo.

**No escribas valores sensibles en él**: contraseñas, tokens y secretos están totalmente prohibidos — el registro se exporta y se hace copia de seguridad. `ActivityLog` tiene una lista negra de campos, y los plugins que escriban entradas de registro también deben evitarlos.

## Página de ajustes

| Sección | Qué se puede cambiar |
| --- | --- |
| Verificación en dos pasos al iniciar sesión | `off` / `new_device` / `every_login` |
| Caché | `auto` / `redis` / `file` / `db`, más «vaciar caché» (solo el prefijo de este sitio) |
| API del sitio | interruptor principal |
| Página de inicio | modo, título, subtítulo, botones, enlaces |
| Métodos de inicio de sesión | interruptores de los cinco métodos, método de inicio de sesión predeterminado, métodos de verificación en dos pasos |

Los cambios surten efecto de inmediato (se guardan en `site_settings`; la siguiente petición lee la base de datos).

## Solicitudes de recuperación

La página de revisión muestra la información enviada por el usuario, los documentos de respaldo, el resultado de la comparación con la base de datos y los factores disponibles actualmente en la cuenta. Al aprobarse se emite un enlace de un solo uso.

Detalles en [recuperación de cuentas](recovery.nomen).

## Puntos ciegos

- **Sin ids autoincrementales en el panel**: usa UNID al solucionar problemas, no compares con ids en la base de datos.
- **Estilo de las páginas de plugins**: usa las clases `a-*`, no inventes las tuyas (chocan con el tema del panel).
- **Sin adaptación móvil en el panel**: apenas usable en el móvil; las operaciones serias se hacen en escritorio.
- **Idiomas del panel**: la interfaz está fija en chino (`tIn('zh-hans', ...)`). Es intencional, no una traducción faltante.
- **Caché del panel**: `/api/admin/*` no se almacena en caché; cada petición son datos en vivo.

## Lista de comprobación

- [ ] Al menos dos cuentas de administrador (si una se bloquea, queda otra)
- [ ] Las solicitudes de recuperación tienen un flujo de revisión claro (quién revisa, con qué rapidez)
- [ ] El registro de actividad tiene una política de retención (que no crezca sin límite)
- [ ] Las páginas de plugins se renderizan correctamente en el panel
