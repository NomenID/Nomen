# config/app.php

> Esta página la genera `code-scripts/docgen.php`; después de cambiar el código basta con regenerarla; los cambios manuales se sobrescribirán.
>
> Fuente: `config/app.php`

Configuración principal del framework: número de versión, parámetros de seguridad, duración de las sesiones, umbrales de limitación de peticiones, interruptores de funciones opcionales y conexiones a la base de datos y a Redis. La mayoría de las claves pueden sobrescribirse mediante `.env` o el `config/installed.php` generado por el instalador; el «valor predeterminado» de la tabla es el valor de reserva que se usa cuando ninguno de los dos está definido.

59 elementos en total.

## Basics

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `name` | — | ← brand.name | Tomado de `name` en `config/brand.php` |
| `version` | — | 1.17.3 | Número de versión; el único lugar en todo el repositorio. Cambiar aquí al publicar; el script de empaquetado toma de aquí el nombre del paquete |
| `base_url` | — | ← brand.base_url | Tomado de `base_url` en `config/brand.php` |

## Security

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | ADVERTENCIA: el pepper forma parte de cada hash de contraseña. Una vez en producción no debe cambiar nunca; cambiarlo hace que todas las contraseñas existentes dejen de ser verificables, sin posibilidad de revertir. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | Actualmente sin uso; reservada para el futuro. |
| `csrf_enabled` | — | true | Si se comprueba el token CSRF. En condiciones normales no lo desactives; si lo haces, todos los formularios quedan sin protección entre sitios |

## Session

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `session_lifetime` | — | 7200 | Duración de la cookie para visitantes sin sesión: 2 horas |
| `session_name` | — | ← brand.session_name | Tomado de `session_name` en `config/brand.php` |
| `login_ttl` | — | 2592000 | Duración predeterminada tras iniciar sesión: volver a iniciarla tras 30 días de inactividad; cada visita la amplía. |
| `login_max_ttl` | — | 7776000 | Tope máximo desde el momento del inicio de sesión: 90 días, luego se requiere un nuevo inicio de sesión. |
| `login_captcha_threshold` | — | 5 | Protección de inicio de sesión: intentos de inicio de sesión por IP por minuto por encima de los cuales se exige un captcha |
| `login_ip_hard_limit` | — | 20 | Límite duro de intentos de inicio de sesión por IP por minuto; por encima, rechazar |
| `two_factor_pending_ttl` | — | 600 | Duración de una sesión de segundo factor pendiente (segundos) |
| `login_failed_method_ttl` | — | 900 | Cuánto recuerda la página de inicio de sesión que «ya se intentó este método» (segundos); después la pista se descarta para que volver al día siguiente no resulte confuso. |
| `support_email` | — | ← brand.support_email | Dirección de contacto pública que se muestra a los usuarios; aquí no uses un buzón personal de administración. |
| `admin_notify_email` | — | ← brand.admin_notify_email | Destinatario de los avisos de administración de «nuevo ticket»: el buzón propio del administrador, separado de support_email. Los avisos se agrupan según admin_notify_window más abajo; no un correo por ticket. |
| `recovery_ctx_ttl` | — | 7200 | Duración del contexto de cuenta para la recuperación de cuenta en la página de apelación (segundos) |
| `recovery_submit_limit` | — | 5 | Apelaciones enviadas por IP |
| `recovery_submit_window` | — | 3600 | Ventana para el límite anterior (segundos) |
| `recovery_token_ttl` | — | 604800 | Duración del enlace de inicio de sesión de recuperación (segundos) |
| `recovery_attach_max_bytes` | — | 1048576 | Límite de prueba por imagen (1 MB; los archivos más grandes se rechazan) |
| `recovery_attach_max_count` | — | 5 | Máximo de imágenes por apelación |
| `recovery_attach_tmp_ttl` | — | 7200 | Cuánto se conservan las imágenes preparadas sin enviar (segundos) |
| `recovery_upload_limit` | — | 40 | Subidas por IP por hora |
| `recovery_upload_window` | — | 3600 | Ventana de estadísticas del límite de subidas anterior (segundos) |
| `admin_notify_window` | — | 86400 | Ventana de limitación para los avisos de administración de «nuevo ticket» (segundos). Una ventana se comparte en todo el sitio: el primer ticket de una ventana envía de inmediato un correo resumen; los tickets posteriores de la misma ventana se guardan sin correo y se incluyen en la ventana siguiente. 86400 = como máximo un correo al día (el predeterminado solicitado); redúcela para avisos más rápidos. |

## OAuth

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | Duración del código de autorización: 10 minutos |
| `access_token_ttl` | — | 3600 | Duración del token de acceso: 1 hora |
| `refresh_token_ttl` | — | 15552000 | Duración del token de refresco: 180 días |
| `token_hash_algorithm` | — | sha512 | Algoritmo de hash de tokens (mantiene verificables las filas antiguas de SHA-256) |

## features

Funciones opcionales: todas desactivadas por defecto, de modo que los sitios solo activan lo que necesitan. guardians — supervisión familiar y de menores (consentimiento parental, correo del padre/madre, página familiar); country — pedir país / región al registrarse (con relleno previo según IP). El paso «Extensiones» del instalador puede activarlas; después edita la sección features en config/installed.php o usa las variables de entorno.

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `features.guardians` | — | apagado (actívalo con FEATURE_* o `installed.php`) | Supervisión familiar y de menores: consentimiento parental, correo del padre/madre, página familiar |
| `features.country` | — | apagado (actívalo con FEATURE_* o `installed.php`) | Rellenar país / región al registrarse (con relleno previo según IP) |
| `features.botkeys` | — | apagado (actívalo con FEATURE_* o `installed.php`) | — |

## Otros

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | Idioma de reserva cuando el usuario no ha iniciado sesión y el idioma del navegador no coincide con nada; el paso «Sitio» del instalador lo define. |
| `language_allow_switch` | — | true | Al estar apagado, el sitio usa siempre el idioma predeterminado: el selector de idioma, ?lang= y la preferencia por cuenta dejan de funcionar. |

## Database

El controlador es mysql / mariadb / sqlite; SQLite usa path, relativo a la raíz del proyecto; los demás campos se ignoran.

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`; al escribir `sqlite` solo se tiene en cuenta `path` |
| `db.host` | `DB_HOST` | 127.0.0.1 | Nombre de host de MySQL o IP |
| `db.port` | `DB_PORT` | 3306 | Puerto de MySQL |
| `db.name` | `DB_NAME` | nomen | Nombre de la base de datos |
| `db.user` | `DB_USER` | nomen | Cuenta de la base de datos. Cada base de datos con su propia cuenta dedicada; no uses root |
| `db.pass` | `DB_PASS` | '' | Contraseña de la base de datos |
| `db.path` | `DB_PATH` | database/nomen.sqlite | Ruta del archivo SQLite; las rutas relativas se calculan desde la raíz del proyecto |

## Redis

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Nombre de host de Redis o IP |
| `redis.port` | `REDIS_PORT` | 6379 | Puerto de Redis |
| `redis.db` | `REDIS_DB` | 0 | Número de base de datos de Redis; sepáralo al compartir la instancia con otros programas |
| `redis.password` | `REDIS_PASSWORD` | '' | Contraseña de Redis; déjala vacía si no hay contraseña |

## Cache

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | Límite del directorio de caché de archivos; las entradas más antiguas se eliminan primero. 0 = ilimitado. |

## OAuth scopes

Scopes de OAuth disponibles

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `scopes.openid` | — | Perfil básico | Solo da `sub`, el identificador de identidad |
| `scopes.profile` | — | nombre de usuario, nombre visible, avatar | Nombre visible y avatar |
| `scopes.email` | — | Correo verificado | Correo verificado |
| `scopes.gender` | — | Género | — |
| `scopes.birthdate` | — | Fecha de nacimiento | — |
| `scopes.bot.keys` | — | Crear y gestionar claves de bot por ti | — |

## scope_risks

Niveles de riesgo de la página de autorización (low / medium / high). Lo no escrito usa los valores por defecto del núcleo (ver OAuthClients): identidad bajo, contacto y perfil medio, lo que puede actuar en nombre del usuario alto. Los scopes añadidos por plugins son high por defecto.

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## Otros

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | El RP ID de WebAuthn; debe coincidir con el sitio en la barra de direcciones del navegador |
| `webauthn_rp_name` | — | ← brand.name | Nombre del sitio mostrado en la ventana de WebAuthn |
