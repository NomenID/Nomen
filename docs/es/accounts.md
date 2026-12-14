<h1>Cuentas e inicio de sesión</h1>

Desde el registro hasta el borrado, una cuenta pasa por todas las entradas y estructuras de datos descritas aquí. Todo lo que la administración necesita saber está en esta página.

## Proceso de registro

```
填表 → 存 pending_registrations → 发激活邮件 → 点链接 → 建 users 行 → 自动登录
```

- El formulario pasa primero por la política de correo (`config/email-policy.php`); los dominios y TLD reservados se rechazan directamente.
- El consentimiento de edad se determina según `config/consent-age.php`; las cuentas por debajo del umbral necesitan un tutor.
- Una cuenta permanece en `pending_registrations` como máximo el tiempo de expiración de `pending_registrations`; al expirar se elimina automáticamente.
- **El enlace de activación contiene un token de un solo uso**; la cuenta solo se crea tras la verificación.

La página de activación es `/activate`; el reenvío se hace con `POST /activate/send`.

## Métodos de inicio de sesión

Hay cinco métodos principales; la página «Métodos de inicio de sesión» del panel permite activarlos o desactivarlos uno a uno. Se guardan en `site_settings` como `login.method_*`:

| Método | Entrada | Dependencia |
| --- | --- | --- |
| Contraseña | `POST /login` | Ninguna |
| Código por correo | `POST /login/send-code` → `/login/code` | SMTP + correo verificado |
| Clave temporal | `GET /fast-pass`, `POST /login/temp-key` | El usuario la genera primero en su página de ajustes |
| Biometría | `/biometric/auth/options` → `verify` | Navegador compatible con WebAuthn y credencial registrada por el usuario |
| Terceros | `/auth/<slug>/redirect` | Proveedor creado en el panel |

Los plugins también pueden registrar métodos nuevos de inicio de sesión (hook `login.methods`, por ejemplo el inicio por código enviado por la API de api-code). Los métodos de plugins aparecen en «Más opciones de inicio de sesión» en la página de inicio; como los métodos principales, pueden fijarse por defecto; si la entrada de un plugin no está configurada, no se registra — no queda una opción inservible.

**Método de inicio de sesión por defecto**: puede fijarse en la página «Métodos de inicio de sesión» del panel (`login.default` en `site_settings`); la página de inicio lo recomienda en primer lugar. Si el valor deja de ser válido (método desactivado, proveedor desactivado, plugin desactivado), se aplica automáticamente el orden «métodos principales activos → métodos de plugins».

**Dejar al menos un método utilizable**: si se desactivan todos, el guardado devuelve 422. El inicio por terceros solo cuenta como «utilizable» si hay al menos un proveedor habilitado.

Los métodos desactivados no se muestran en la página; la interfaz los rechaza directamente, sin rodeos.

## Sesiones

| Escenario | Validez |
| --- | --- |
| Visitante sin sesión | 2 horas (`session_lifetime`) |
| Inicio normal | 30 días deslizantes, se renueva en cada visita (`login_ttl`) |
| Desde el inicio de sesión | 90 días como máximo (`login_max_ttl`) |
| Marcada «Esto es un dispositivo público» | Cookie de sesión del navegador; caduca al cerrar el navegador |

**No existe la opción «Recordarme»** (desde 1.4.1). Por defecto la sesión es de larga duración; solo se degrada en dispositivos públicos — así todos los métodos se comportan igual.

`last_login_at` solo se escribe en las entradas donde el inicio es exitoso (`AuthController::touchLogin()`); «Nunca inició sesión» en el panel significa que nunca se escribió.

## Páginas de ajustes

`/settings` redirige a `/settings/profile`; en total hay cuatro subpáginas, accesibles tras iniciar sesión:

| Subpágina | Contenido |
| --- | --- |
| `/settings/profile` | Perfil, avatar, información de la cuenta, familia |
| `/settings/security` | Correo, contraseña, restablecimiento por código, verificación en dos pasos, TOTP, códigos de recuperación, biometría |
| `/settings/access` | Vinculaciones de inicio por terceros, dispositivos activos, claves temporales, todos los dispositivos |
| `/settings/prefs` | Idioma, apariencia, notificaciones |

Los enlaces antiguos `/settings#sec-xxx` se asignan al ancla de la subpágina correspondiente; tras una vinculación OAuth se aterriza en `/settings/access#sec-identities`.

Las interfaces siguen siendo las mismas, agrupadas por función:

| Función | Dirección |
| --- | --- |
| Perfil (nombre visible, bio) | `POST /settings/profile` |
| Avatar | `POST /settings/avatar` |
| Contraseña | `POST /settings/password` (se puede enviar un código en lugar de la contraseña anterior) |
| Gestión de correos | `/settings/emails/{add,primary,remove,resend,verify}` |
| Dispositivos | `POST /settings/devices/revoke`, `revoke-all` |
| Biometría | `/settings/biometrics`, `/delete` |
| Claves temporales | `/settings/temp-keys`, `/generate`, `/delete` |
| Verificación en dos pasos | `/settings/two-factor/policy`, `/2fa/*` |
| Interruptor de notificaciones | `POST /settings/notifications` |
| Idioma | `POST /settings/locale` |
| Skin | `POST /settings/skin` |
| Vinculación de terceros | `POST /settings/identities/unlink` |

## Varios correos

Una cuenta puede tener varios correos; uno de ellos es el principal:

- El correo principal determina la dirección por defecto para iniciar sesión y recibir notificaciones.
- `users.email` es un **campo antiguo**; los datos reales están en `user_emails`.
- Cambiar el correo principal requiere verificar la nueva dirección; solo se cambia tras la verificación.
- El cambio de correo va en dos pasos: `pending_email` guarda la nueva dirección; tras verificar, se escribe en `user_emails`.

**Para saber si hay un correo verificado hay que mirar en ambos sitios**: `users.email_verified` solo cubre el correo principal; las cuentas de menores pueden no tener ninguno.

## Dispositivos

Los dispositivos con los que se inició sesión quedan en `user_devices`: `device_id`, nombre, IP, UA, primera/última aparición y si es de confianza.

- El usuario puede revocar un dispositivo o todos desde la página de ajustes.
- Un `trusted_at` no vacío indica que fue marcado como de confianza — cuando la estrategia de dos pasos es `new_device`, los dispositivos de confianza no piden el segundo factor.

## Borrado de la cuenta

`POST /activate/delete-account`: elimina la cuenta y las sesiones. **Los datos asociados se tratan tabla por tabla**:

- Correos, dispositivos, verificación en dos pasos, códigos de recuperación, claves temporales: se eliminan juntos.
- Registro de actividad y notificaciones: se conservan (por auditoría), pero ya no se asocian a una persona concreta.
- Vinculaciones de terceros: se eliminan.
- Las tablas propias de plugins: las gestiona el plugin (el núcleo no lo sabe).

Para un borrado «total», hay que limpiar también las referencias `user_id` en las tablas de plugins.

## Diagnóstico

| Síntoma | Causa |
| --- | --- |
| Redirigido a `/activate` justo tras iniciar sesión | No hay ningún correo verificado |
| Contraseña correcta pero el inicio falla | Cambió el pepper (la base de datos y `installed.php` no coinciden) |
| No llega el código | SMTP sin configurar, o el correo fue bloqueado por la política |
| El mismo navegador aparece varias veces en la lista de dispositivos | `device_id` está en una cookie; al limpiar las cookies es un dispositivo nuevo |
| «Nunca inició sesión» en el panel | La cuenta nunca pasó por `touchLogin()` (el inicio directo tras registrarse y el camino del enlace de activación también escriben el campo) |

## Lista de verificación

- [ ] Al menos un método de inicio de sesión activado
- [ ] SMTP disponible (de él dependen los códigos por correo y la activación)
- [ ] Las cuentas sin correo verificado quedan en la página de activación (no son directamente utilizables)
- [ ] Las sesiones de dispositivos públicos no se mantienen por mucho tiempo
- [ ] El borrado elimina la verificación en dos pasos y los códigos de recuperación
