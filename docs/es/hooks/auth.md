# Hooks: Inicio de sesión y cuentas

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla después de cambiar el código: las ediciones manuales se sobrescribirán.
>
> Fuente: `docs-internal/docmeta/hooks.json` y los puntos de invocación de `Hooks::filter` / `Hooks::emit` en el código

## Hooks de este grupo

| Hook | Tipo | Argumentos | Cuándo |
|---|---|---|---|
| `auth.human_check` | filter | check, context | verificación humana al renderizar y enviar las páginas de inicio de sesión / registro; `check` es `required` (si se necesita un CAPTCHA) / `verified` (si ya se ha superado), `context` tiene page (login / register), stage (render / verify), identifier, ip, user_agent. Los plugins pueden sustituir el CAPTCHA aritmético central por esquemas como PoW: con `verified=true` ya no se requiere CAPTCHA y con `required=false` ni siquiera se muestra el campo de entrada |
| `auth.login.accounts` | filter | accounts, identifier | Después de que el inicio de sesión resuelve las cuentas candidatas y antes de comprobar contraseña / código de verificación / clave temporal; `accounts` solo lleva campos públicos (id / username / display_name / email / avatar / status / role / estado de verificación de correo y 2FA / locale / skin / as_primary, sin password_hash a propósito). Los plugins pueden eliminar o reordenar candidatos por id; los id desconocidos y duplicados se ignoran y el núcleo rellena desde las filas originales |
| `auth.login.addresses` | filter | options, userId, context | Cuando el inicio de sesión con nombre de usuario necesita que el usuario elija la dirección de entrega entre varios correos vinculados; `options` solo tiene id / dirección enmascarada / is_primary, y `context` tiene is_ajax. Devolver un array sustituye la lista de candidatos |
| `auth.login.candidates` | filter | options, accounts, context | Cuando un correo coincide con varias cuentas y se renderizan los candidatos «elige una cuenta»; `options` es lo que se envía al frontend: id / username / display_name / avatar / as_primary; `accounts` son los candidatos brutos (sin hashes), y `context` tiene identifier / is_ajax. Devolver un array sustituye la lista de candidatos |
| `auth.login.failed` | run | message, userId, context | la salida unificada de fallo de inicio de sesión (después de escribir la entrada del registro de actividad); `context` lleva method, identifier, ip, is_ajax y también decision cuando un análisis de riesgos rechaza el intento |
| `auth.login.pre` | filter | screen, context | puntos de entrada de inicio de sesión con credenciales antes de verificar las credenciales / establecer la sesión (contraseña, código de correo, inicio de sesión de terceros). `screen` es `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` tiene method, identifier, accounts (solo id / username / email), ip, user_agent, is_ajax. `challenge` hace que el siguiente intento requiera un CAPTCHA de imagen; los plugins nunca ven la contraseña y no pueden dejar pasar al usuario sin verificación |
| `auth.notice` | filter | html | debajo del encabezado de la página de inicio de sesión / registro; el valor devuelto se emite tal cual y aplica a las dos rutas de renderizado, PHP y Vue |
| `auth.page` | run | page, context | antes de que se renderice la página de inicio de sesión / registro / clave temporal; `page` es `login` / `register` / `fast-pass`, los plugins pueden establecer cookies de dispositivo o preconfigurar el estado de desafío en este paso |
| `auth.register.pre` | filter | screen, context | antes de que la página de registro principal y la creación de cuentas de terceros escriban en la base de datos; `screen` tiene la misma forma que `auth.login.pre`, `context` tiene username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | después de cambiar el avatar y escribirlo en la base de datos; ninguno de los dos nombres de archivo lleva el prefijo `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | Antes de que el borrado de cuenta escriba el registro de actividad y elimine datos (el borrado desde el panel, sudo `user delete` y la baja autoservicio de cuentas no activadas pasan por aquí); `screen` tiene la misma forma que el hook de seguridad de contraseña / recuperación (allow / block / degraded; en block, message es el motivo del fallo), y `context` tiene user_id, username, email, actor_id, actor_username, source (admin / self). block aborta el borrado |
| `user.deleted` | run | userId, username, email | antes de eliminar de la base de datos una cuenta no verificada; recibe la instantánea tomada antes de la eliminación |
| `user.email.changed` | run | userId, oldEmail, newEmail | después de que el cambio del correo principal tenga éxito |
| `user.login.succeeded` | run | userId, username | después de establecer la sesión |
| `user.logout` | run | userId, username | antes de borrar la sesión |
| `user.password.change.pre` | filter | screen, context | antes de escribir el nuevo hash de contraseña (cambio desde la página de configuración, cambio en el flujo de recuperación, restablecimiento por código de correo, restablecimiento por administrador). `screen` es `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` tiene user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (la nueva contraseña en texto plano), ip, user_agent, además de admin_id / admin_username para un restablecimiento por administrador. block aborta la escritura y devuelve una respuesta de error |
| `user.password.changed` | run | userId, source | después de escribir el nuevo hash de contraseña; `source` es `settings` (cambio desde la página de configuración) / `recovery` (flujo de recuperación) / `email_code` (restablecimiento por código de correo) |
| `user.profile.changed` | run | userId, profile, before | después de guardar el perfil (nombre visible / biografía); `profile` es el valor nuevo, `before` el antiguo |
| `user.registered` | run | userId, username, email (puede ser null) | después de un registro exitoso y de la sincronización del registro de correo |

## Puntos de invocación

### auth.human_check

- Tipo: filter
- Argumentos: check, context
- Cuándo: verificación humana al renderizar y enviar las páginas de inicio de sesión / registro; `check` es `required` (si se necesita un CAPTCHA) / `verified` (si ya se ha superado), `context` tiene page (login / register), stage (render / verify), identifier, ip, user_agent. Los plugins pueden sustituir el CAPTCHA aritmético central por esquemas como PoW: con `verified=true` ya no se requiere CAPTCHA y con `required=false` ni siquiera se muestra el campo de entrada
- Puntos de invocación:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- Tipo: filter
- Argumentos: accounts, identifier
- Cuándo: Después de que el inicio de sesión resuelve las cuentas candidatas y antes de comprobar contraseña / código de verificación / clave temporal; `accounts` solo lleva campos públicos (id / username / display_name / email / avatar / status / role / estado de verificación de correo y 2FA / locale / skin / as_primary, sin password_hash a propósito). Los plugins pueden eliminar o reordenar candidatos por id; los id desconocidos y duplicados se ignoran y el núcleo rellena desde las filas originales
- Puntos de invocación:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- Tipo: filter
- Argumentos: options, userId, context
- Cuándo: Cuando el inicio de sesión con nombre de usuario necesita que el usuario elija la dirección de entrega entre varios correos vinculados; `options` solo tiene id / dirección enmascarada / is_primary, y `context` tiene is_ajax. Devolver un array sustituye la lista de candidatos
- Puntos de invocación:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- Tipo: filter
- Argumentos: options, accounts, context
- Cuándo: Cuando un correo coincide con varias cuentas y se renderizan los candidatos «elige una cuenta»; `options` es lo que se envía al frontend: id / username / display_name / avatar / as_primary; `accounts` son los candidatos brutos (sin hashes), y `context` tiene identifier / is_ajax. Devolver un array sustituye la lista de candidatos
- Puntos de invocación:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Tipo: run
- Argumentos: message, userId, context
- Cuándo: la salida unificada de fallo de inicio de sesión (después de escribir la entrada del registro de actividad); `context` lleva method, identifier, ip, is_ajax y también decision cuando un análisis de riesgos rechaza el intento
- Puntos de invocación:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Tipo: filter
- Argumentos: screen, context
- Cuándo: puntos de entrada de inicio de sesión con credenciales antes de verificar las credenciales / establecer la sesión (contraseña, código de correo, inicio de sesión de terceros). `screen` es `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` tiene method, identifier, accounts (solo id / username / email), ip, user_agent, is_ajax. `challenge` hace que el siguiente intento requiera un CAPTCHA de imagen; los plugins nunca ven la contraseña y no pueden dejar pasar al usuario sin verificación
- Puntos de invocación:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Tipo: filter
- Argumentos: html
- Cuándo: debajo del encabezado de la página de inicio de sesión / registro; el valor devuelto se emite tal cual y aplica a las dos rutas de renderizado, PHP y Vue
- Puntos de invocación:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Tipo: run
- Argumentos: page, context
- Cuándo: antes de que se renderice la página de inicio de sesión / registro / clave temporal; `page` es `login` / `register` / `fast-pass`, los plugins pueden establecer cookies de dispositivo o preconfigurar el estado de desafío en este paso
- Puntos de invocación:
  - `controllers/AuthController.php` (run, 3 puntos)

### auth.register.pre

- Tipo: filter
- Argumentos: screen, context
- Cuándo: antes de que la página de registro principal y la creación de cuentas de terceros escriban en la base de datos; `screen` tiene la misma forma que `auth.login.pre`, `context` tiene username, email, ip, user_agent, data
- Puntos de invocación:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Tipo: run
- Argumentos: userId, oldAvatar, newAvatar
- Cuándo: después de cambiar el avatar y escribirlo en la base de datos; ninguno de los dos nombres de archivo lleva el prefijo `/assets/avatars/`
- Puntos de invocación:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- Tipo: filter
- Argumentos: screen, context
- Cuándo: Antes de que el borrado de cuenta escriba el registro de actividad y elimine datos (el borrado desde el panel, sudo `user delete` y la baja autoservicio de cuentas no activadas pasan por aquí); `screen` tiene la misma forma que el hook de seguridad de contraseña / recuperación (allow / block / degraded; en block, message es el motivo del fallo), y `context` tiene user_id, username, email, actor_id, actor_username, source (admin / self). block aborta el borrado
- Puntos de invocación:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- Tipo: run
- Argumentos: userId, username, email
- Cuándo: antes de eliminar de la base de datos una cuenta no verificada; recibe la instantánea tomada antes de la eliminación
- Puntos de invocación:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Tipo: run
- Argumentos: userId, oldEmail, newEmail
- Cuándo: después de que el cambio del correo principal tenga éxito
- Puntos de invocación:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Tipo: run
- Argumentos: userId, username
- Cuándo: después de establecer la sesión
- Puntos de invocación:
  - `controllers/AuthController.php` (run)

### user.logout

- Tipo: run
- Argumentos: userId, username
- Cuándo: antes de borrar la sesión
- Puntos de invocación:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Tipo: filter
- Argumentos: screen, context
- Cuándo: antes de escribir el nuevo hash de contraseña (cambio desde la página de configuración, cambio en el flujo de recuperación, restablecimiento por código de correo, restablecimiento por administrador). `screen` es `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` tiene user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (la nueva contraseña en texto plano), ip, user_agent, además de admin_id / admin_username para un restablecimiento por administrador. block aborta la escritura y devuelve una respuesta de error
- Puntos de invocación:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 puntos)

### user.password.changed

- Tipo: run
- Argumentos: userId, source
- Cuándo: después de escribir el nuevo hash de contraseña; `source` es `settings` (cambio desde la página de configuración) / `recovery` (flujo de recuperación) / `email_code` (restablecimiento por código de correo)
- Puntos de invocación:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 puntos)

### user.profile.changed

- Tipo: run
- Argumentos: userId, profile, before
- Cuándo: después de guardar el perfil (nombre visible / biografía); `profile` es el valor nuevo, `before` el antiguo
- Puntos de invocación:
  - `controllers/DashboardController.php` (run)

### user.registered

- Tipo: run
- Argumentos: userId, username, email (puede ser null)
- Cuándo: después de un registro exitoso y de la sincronización del registro de correo
- Puntos de invocación:
  - `controllers/AuthController.php` (run, 2 puntos)
  - `controllers/IdentityController.php` (run)
