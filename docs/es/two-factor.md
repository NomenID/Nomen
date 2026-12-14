<h1>Verificación en dos pasos</h1>

Dos niveles: la política del sitio (panel de administración) y la política del usuario (página de configuración). **Ambas aplican a la vez, y gana la más estricta**.

## Política del sitio

Panel de administración → «Configuración» → «Verificación en dos pasos al iniciar sesión», guardada en `security.login_2fa` dentro de `site_settings`:

| Valor | Comportamiento |
| --- | --- |
| `off` (predeterminado) | Sin segundo paso de verificación |
| `new_device` | El segundo factor solo se pide cuando el dispositivo actual no es un dispositivo de confianza |
| `every_login` | Se exige en cada inicio de sesión |

**Comprueba antes de activarlo**: el sitio tiene SMTP configurado, los usuarios ya tienen TOTP configurado o han vinculado cuentas de terceros. De lo contrario, los usuarios pueden no tener ningún segundo factor útil — en ese caso el sistema los deja pasar (ver «Degradación» abajo), así que activarlo no sirve de nada.

## Política del usuario

La página de configuración permite elegir «Verificar solo en dispositivos nuevos» o «Verificar en cada inicio de sesión» (`POST /settings/two-factor/policy`).

Al elegir «Verificar en cada inicio de sesión», la cuenta debe tener al menos un segundo factor útil; de lo contrario,**el backend se niega a guardarlo** — para no quedarte encerrado fuera.

Cuando la política del sitio es `off`, la política del usuario no tiene efecto.

## Segundo factor

En el panel de administración, «Métodos de inicio de sesión» → «Métodos de verificación en dos pasos» permite desactivar una categoría en todo el sitio; por defecto todo está activado. Un factor solo aparece cuando la cuenta realmente lo tiene. Los códigos de recuperación no se ven afectados por los interruptores y siempre siguen siendo el respaldo.

Un tipo ya usado como primer factor no vuelve a aparecer (quien inicia sesión con contraseña no volverá a recibir una petición de contraseña en el segundo paso; quien inicia sesión con GitHub no volverá a ver GitHub en el segundo paso).

| Factor | Condición | Dónde vive |
| --- | --- | --- |
| Código por correo | SMTP disponible + la cuenta tiene un correo verificado | Ninguno (los códigos temporales pasan por la sesión) |
| App de autenticación (TOTP) | Activada por el usuario en la página de configuración | `user_totp_secrets` |
| Códigos de recuperación | Generados y aún quedan sin usar | `user_recovery_codes` |
| Contraseña | Disponible solo cuando el primer factor no es una contraseña | `users.password_hash` |
| Cuenta de terceros | Proveedor activado + cuenta vinculada + no desactivada en el panel de administración | `user_identities` |

### Cuenta de terceros como segundo factor

Al elegir esta opción, el usuario salta a la autorización del proveedor; al volver, solo se aceptan identidades**ya vinculadas a la cuenta actual**; no se crea ninguna cuenta ni se vincula nada automáticamente. La solidez de seguridad del propio proveedor decide la solidez de este paso.

### Degradación: dejar pasar cuando no hay ningún factor útil

Esto es**diseño intencional**, no un fallo: si el sitio tiene `every_login` activado pero el usuario no tiene TOTP, ni correo, ni códigos de recuperación ni cuenta de terceros vinculada, bloquearlo a la fuerza lo dejaría encerrado fuera. Así que en ese caso simplemente se le deja pasar.

El coste: **activar la verificación en dos pasos a nivel de sitio no significa que todo el mundo esté protegido**. Para protección real, usa TOTP o fuerza la verificación por correo.

## Configurar TOTP

Página de configuración → «Verificación en dos pasos» → «App de autenticación»:

1. El servidor genera un secreto y un enlace `otpauth://` (`/2fa/totp/setup`).
1. La página muestra un código QR (dibujado en el navegador si el plugin `totp-qr` está instalado) y el secreto para introducirlo manualmente.
1. El usuario introduce un código dinámico de 6 dígitos; después de que `/2fa/totp/verify` lo valide y ponga `verified = 1`, TOTP queda activado oficialmente.
1. Desactivarlo (`/2fa/totp/disable`) también exige confirmar tu identidad.

Solo se guarda un registro por cuenta. El secreto vive en `user_totp_secrets`;**borrar esa fila equivale a desactivar la verificación en dos pasos**.

## Códigos de recuperación

```bash
# 生成（需要密码确认）
curl -X POST https://你的站点/2fa/recovery-codes/generate -b cookie.txt -d "_csrf=<token>"
```

- 8 a la vez, 12 dígitos cada uno,**se muestran solo una vez**.
- Generar un lote nuevo borra el anterior.
- Cada código sirve una sola vez; al usarlo se escribe `used_at`.
- Tanto generar como borrar exigen introducir la contraseña; en el modo de recuperación de cuenta se omite (la contraseña antigua es precisamente el problema).

Los códigos de recuperación son**solo un segundo factor para iniciar sesión**, no una recuperación de cuenta. Cuando una cuenta es totalmente inaccesible, usa [Recuperación de cuenta](recovery.nomen).

## Sesiones pendientes de verificación

Cuando el primer factor pasa pero se exige un segundo factor, se escribe una sesión `2fa_pending`, válida durante `two_factor_pending_ttl` (600 segundos por defecto). Si se agota el tiempo o cambias de navegador, hay que iniciar sesión de nuevo.

Esta sesión también lleva una instantánea de la cuenta: pulsar «No se puede verificar» en la página de verificación en dos pasos la lleva al proceso de apelación, así el usuario no tiene que volver a escribir el nombre de usuario y el correo.

## La cadena completa al iniciar sesión

```
POST /login
  ├─ 密码正确、站点策略 off        → 建会话，完成
  ├─ 需要第二因素
  │    ├─ 有 TOTP        → /2fa/verify（输码）
  │    ├─ 有邮箱         → /2fa/verify（发码）
  │    ├─ 有第三方账号   → 跳提供方确认后回来完成
  │    ├─ 有恢复码       → /2fa/verify（输恢复码）
  │    └─ 一个都没有     → 放行
  └─ 密码错误            → 记一次失败，超阈值要验证码
```

## Trampas

- **El sitio tiene `every_login` activado pero nadie ha configurado TOTP**: como si estuviera desactivado.
- **Se desactivó una categoría en el panel de administración y la cuenta no tiene otro factor útil**: se aplica la degradación de arriba y se deja pasar.
- **SMTP está caído y la vía del código por correo se corta**: al usuario solo le quedan TOTP, códigos de recuperación o una cuenta de terceros vinculada.
- **Los códigos de recuperación se muestran una sola vez**: si el usuario no los guardó, solo puede regenerarlos, y regenerarlos exige iniciar sesión — encerrado fuera.
- **`two_factor_pending_ttl` demasiado corto**: si el usuario tarda un poco en escribir el código, se agota el tiempo; se manifiesta como «el código era correcto pero te devuelve a la página de inicio de sesión».

## Lista de verificación

- [ ] Antes de activar la política del sitio, confirma que SMTP está disponible o que algún usuario tiene TOTP configurado
- [ ] Al menos una cuenta de administrador tiene TOTP configurado y sus códigos de recuperación guardados
- [ ] La página `/2fa/verify` muestra el código QR correctamente
- [ ] Guarda los códigos de recuperación justo después de generarlos (se muestran solo una vez)
- [ ] Desactivar la verificación en dos pasos exige confirmar tu identidad
