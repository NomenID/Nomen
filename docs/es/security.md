<h1>Política de seguridad</h1>

Esta página trata sobre qué ajustes de fábrica están relacionados con la seguridad y no deben tocarse. Los aspectos de despliegue (nginx, permisos, copias de seguridad) están en [proxy inverso](integrate/reverse-proxy.nomen) y [copia de seguridad y restauración](integrate/backup-restore.nomen).

## Hash de contraseñas

El algoritmo y los parámetros están en `config/passwords.php`; el valor por defecto es `auto`: si el host tiene Argon2id y `memory_limit` alcanza (PHP exige 64 MiB por defecto), se usa Argon2id; si no, se cambia automáticamente a bcrypt.

- Los hosts con poca memoria no necesitan pasarse directamente a bcrypt: bajar Argon2id a los parámetros mínimos de OWASP (`'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1`) sale más a cuenta. Ojo: esto solo afecta a los hash nuevos; al verificar hash Argon2id existentes se sigue asignando memoria según su propio `memory_cost`.
- Un PHP compilado sin Argon2 del todo retrocede a bcrypt y en el registro aparece `[SECURITY] 密码哈希配置已降级`; la salud del sitio lo marca como `recommended`.
- El pepper en la ruta de bcrypt pasa por un pre-hash HMAC-SHA-384, así que no choca con el truncado de 72 bytes de bcrypt.
- Cambiar de algoritmo / parámetros** no impedirá que los usuarios antiguos inicien sesión**: la verificación sigue el algoritmo propio del hash guardado en la base de datos.
- Los hash antiguos se reescriben automáticamente al iniciar sesión con éxito (`upgrade => 'on_login'`); los hash históricos sin pepper también pasan por esta vía. Si se cambia a `off`, solo queda esperar a que el usuario cambie su contraseña.
- **No llames a `password_hash` directamente en los controladores**; usa siempre `Nomen\Src\Password`, si no, habrá casos que se escapen al cambiar de algoritmo.

## pepper

El pepper se añade al texto en claro (Argon2id) o se usa como clave HMAC (bcrypt); no se guarda en la base de datos.

- Está en `APP_PEPPER` del `.env` (o `pepper` en `installed.php`).
- **Jamás se cambia una vez que hay usuarios**: cualquier cambio haría que todas las contraseñas fallaran la verificación y no hay marcha atrás.
- Si no está configurado, al arrancar el registro escribe `[SECURITY] APP_PEPPER 未配置`.

## CSRF

Todos los formularios POST llevan un token, que genera `Csrf::field()` y verifica `Csrf::verify()`.

- Los manejadores POST propios de los plugins deben llamar a `Csrf::verify()` ellos mismos; la capa de rutas no lo hace.
- Los módulos de escritura de la API del sitio también deben verificar por su cuenta (el núcleo solo gestiona permisos de lectura).
- Cuando un formulario del panel usa `data-admin-ajax`, el token lo gestiona la capa externa, pero** el formulario debe seguir conteniendo `Csrf::field()`**.

## Protección del inicio de sesión

| Configuración | Por defecto | Función |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | Solo se pide captcha cuando los intentos de inicio de sesión de una IP superan este valor por minuto |
| `login_ip_hard_limit` | 20 | Límite duro por IP y minuto; por encima, rechazo directo |
| `login_failed_method_ttl` | 900 | Cuánto se conserva el aviso de «este método acaba de fallar» |
| `two_factor_pending_ttl` | 600 | Validez de las sesiones pendientes de doble verificación |

La limitación se calcula por **IP**. Si hay un CDN delante, debe pasar la IP real; si no, toda una oficina comparte el mismo cubo de limitación.

## Limitación de puntos de conexión

| Punto de conexión | Límite |
| --- | --- |
| `POST /oauth/token` | 30 veces / minuto / IP |
| `GET /api/userinfo` | 60 veces / minuto / IP |
| `GET /api/token-info` | 30 veces / minuto / IP |
| `GET /api/version` | 60 veces / minuto / IP |
| `GET /auth/<slug>/redirect` | 120 veces / minuto / IP |

Al superarlo se devuelve 429 con `Retry-After`.

## Sesiones

| Elemento | Valor |
| --- | --- |
| Visitante sin sesión | `session_lifetime` (2 horas) |
| Validez deslizante tras iniciar sesión | `login_ttl` (30 días, se renueva en cada visita) |
| Límite duro tras iniciar sesión | `login_max_ttl` (90 días desde el momento del inicio de sesión) |
| Dispositivo público | cookie de sesión del navegador, caduca al cerrar el navegador |

El `gc_maxlifetime` de PHP se sube a 90 días (PHP solo admite ajuste global), así que los datos del servidor de las sesiones anónimas también duran 90 días.

## Tokens

- Los tokens access / refresh **solo se guardan como hash**; el texto en claro solo se devuelve una vez, al emitirlos.
- Código de autorización 10 minutos, access 1 hora, refresh 180 días.
- Usar un refresh una vez invalida el anterior al instante (rotación).
- `sub` se genera por aplicación; no se pueden cruzar identidades entre aplicaciones.

## Cabeceras de respuesta

Establecidas globalmente en `public/index.php`:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

HSTS lo añade nginx de forma uniforme; el código no lo repite. **No aprietes la CSP hasta prohibir los scripts en línea** — la maquetación tiene scripts en línea anti-parpadeo; si no, pantalla en blanco.

## Subidas

- Avatares 135×135, máximo 2 MB, en `public/assets/avatars/`.
- Los documentos justificativos en `public/assets/recovery/`, 1 MB cada uno, 5 como máximo.
- Los recursos estáticos de los plugins solo se sirven para tipos de la lista blanca (css/js/imágenes/fuentes/json); las rutas no pueden salir de `assets/`.
- **Los directorios de subida no pueden ejecutar PHP**: los `.php` bajo `public/assets/*` deben ser rechazados en ejecución por nginx.

## Interruptor de depuración

`APP_DEBUG` del `.env`: si está activado, las páginas 500 llevan el tipo de excepción, la línea del archivo y la traza de llamadas.

**En producción, siempre desactivado.** Comprobación antes de entregar:

```bash
grep -i '^APP_DEBUG' .env
```

## Plugins y skins

Los plugins se ejecutan como PHP con todos los permisos; las plantillas de skins también se cargan directamente con `require`. **Instalar una extensión de terceros es darle los permisos de código del sitio**; solo instala lo que te merezca confianza. Los invariantes del núcleo (contraseñas, doble protección, revisión de recuperación) **no se exponen como hooks que puedan alterar el resultado**.

## Política de contraseñas

No hay reglas de complejidad obligatorias (longitud, tipos de caracteres) — este tipo de reglas aporta poco beneficio real y además fomenta `Password1!`. Lo que de verdad funciona:

- Argon2id (bcrypt si el host no lo soporta) + pepper;
- limitación del inicio de sesión + captcha;
- doble verificación opcional;
- el proceso de recuperación de cuenta exige revisión humana.

Para añadir tus propias reglas, añade la validación en `handleRegister`; el hash pasa siempre por `Nomen\Src\Password`, sin llamar a `password_hash` directamente en los controladores.

## Lista de autocomprobación

- [ ] `APP_PEPPER` es aleatorio, está respaldado y nunca se ha cambiado
- [ ] `APP_DEBUG` desactivado en producción
- [ ] el CDN pasa la IP real (si no, la limitación no tiene sentido)
- [ ] los directorios de subida no ejecutan PHP
- [ ] todos los plugins / skins instalados son de confianza
- [ ] doble verificación activada según necesidad y SMTP disponible
- [ ] los archivos de copia de seguridad no están en la raíz web
