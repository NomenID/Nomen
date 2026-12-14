<h1>Recuperación de cuenta</h1>

La última salida cuando se pierden la contraseña, el correo y la verificación en dos pasos. **Es un proceso de revisión manual, no un restablecimiento automático** — es un diseño deliberado: un restablecimiento automático dejaría la puerta abierta a la ingeniería social.

## Flujo

```
用户填申诉  →  工单 pending  →  管理员审核
                                 ├─ 驳回 → rejected（用户看到统一回复，不透露原因）
                                 └─ 通过 → approved，发一次性恢复链接（7 天）
                                            ↓
                                     用户点链接 → 强制安全修复
                                            ↓
                                     completed（新密码 + 新二验）
```

## Lado del usuario

Entrada: `/recovery`.

1. Rellena la información de la cuenta (nombre de usuario, posible correo, fecha de nacimiento/género indicados al registrarse, etc.).
1. Deja un medio de contacto.
1. Sube material de prueba (opcional, hasta 5 imágenes, 1 MB cada una).
1. Envía.

Tras enviar, vas a `/recovery/sent`; **se muestra el mismo mensaje exista o no el ticket realmente** — para evitar sondear cuentas.

Interfaces relacionadas:

| Ruta | Función |
| --- | --- |
| `POST /recovery` | Enviar una solicitud de apelación |
| `POST /recovery/upload` | Subir material de prueba (almacenado temporalmente) |
| `GET /recovery/ticket` | Consultar el estado de tu propio ticket |
| `GET /recovery/secure` | La página de reparación segura a la que se entra con el enlace de un solo uso |
| `POST /recovery/secure/finish` | Enviar la nueva contraseña / nueva verificación en dos pasos y terminar el modo de recuperación |

## Lado del administrador

La página «Recuperación» del panel de administración lista los tickets y permite ver:

- Los datos que rellenó el usuario, junto con **el resultado de la comparación con la base de datos** (si coinciden fecha de nacimiento/género: `birth_date_match` / `gender_match`).
- El material de prueba subido.
- Qué factores utilizables le quedan a la cuenta (¿tiene contraseña? ¿correo verificado? ¿TOTP?) — la base para juzgar su fiabilidad.

Las acciones de revisión se hacen mediante algo como `POST /admin/recovery/{unid}/{approve,reject}`; los tickets se localizan por UNID y nunca se expone el id autoincremental.

Tras la aprobación, el sistema envía un correo con un enlace de un solo uso; el enlace contiene el hash del token y **se invalida tras un único uso**.

## Modo de recuperación

Cuando el usuario abre el enlace, la cuenta entra en «modo de recuperación»:

- Todas las **páginas GET** salvo las necesarias para la reparación reciben un 302 a `/recovery/secure`.
- POST / AJAX no se bloquea (las propias acciones de reparación son POST).
- Lista de permitidos: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`.

Detectar este estado en un plugin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在强制修复，插件自己的接口要不要拒？
}
```

Cuando la reparación termina, pasa a `completed` y el modo de recuperación se levanta.

## Datos

`account_recovery_requests`:

| Campo | Descripción |
| --- | --- |
| `unid` | Número externo, lo usan las URLs del panel |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | El resultado de comparar lo que rellenó el usuario con la base de datos |
| `recovery_token_hash` | El hash del token del enlace de un solo uso |
| `recovery_token_expires_at` | 7 días |
| `recovery_token_used_at` | El momento en que se usó |
| `admin_note` / `reviewed_by` / `reviewed_at` | Registro de la revisión |

Los archivos de material de prueba caen en `public/assets/recovery/`; **solo accesibles para los administradores**, no los pongas en un directorio público.

## Límites de frecuencia

| Ítem | Predeterminado |
| --- | --- |
| Envíos de apelación por IP | 5 por hora |
| Subidas por IP | 40 por hora |
| Limpieza de imágenes temporales | Se borran si no se envían en 2 horas |
| Enlace de un solo uso | 7 días |

Todo está en `recovery_*` dentro de `config/app.php`.

## Trampas

- **El directorio de material de prueba debe ser escribible pero no ejecutable**: `public/assets/recovery/` no acepta `.php`.
- **No pongas detalles del ticket en el correo**: los correos se reenvían. Envía solo el enlace.
- **Los clientes de correo precargan el enlace de un solo uso**: algunos correos corporativos precargan enlaces y consumen el token. Mitigación: que el enlace llegue primero a una página de confirmación, y el token solo se consuma al hacer clic en el botón.
- **La revisión deberían hacerla dos personas**: el riesgo de ingeniería social con un único revisor es alto; en sitios pequeños quizá se acepte, pero hay que conocer esa disyuntiva.
- **Las sesiones antiguas no se limpian tras la recuperación**: el usuario puede seguir con la sesión abierta en otros navegadores; limpia las demás sesiones al terminar el flujo de recuperación.

## Lista de verificación

- [ ] La página de apelación se puede enviar y el material de prueba se puede subir
- [ ] El ticket se ve en el panel y los resultados de la comparación son correctos
- [ ] Tras la aprobación llega el correo y el enlace funciona una sola vez
- [ ] En el modo de recuperación las páginas normales sí quedan bloqueadas
- [ ] Tras completar la reparación se levanta el modo de recuperación
- [ ] El directorio de material de prueba no es público
