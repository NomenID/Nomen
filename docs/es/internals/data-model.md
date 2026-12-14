<h1>Modelo de datos</h1>

30 tablas, centradas en `users`. Entre las tablas **no hay restricciones de clave externa**; las relaciones de referencia se mantienen a nivel de aplicación — así, eliminar usuarios, mover la base o sembrar datos de prueba nunca queda bloqueado por restricciones. El precio es que las filas huérfanas hay que limpiarlas uno mismo.

## Cuentas

```
users ─┬─ user_emails            一个账号多个邮箱，主邮箱标在这里
       ├─ user_devices           登录过的设备（IP / UA / 是否信任）
       ├─ user_biometrics        WebAuthn 凭据（公钥在库，私钥在用户设备）
       ├─ user_totp_secrets      两步验证密钥
       ├─ user_recovery_codes    一次性恢复码
       ├─ user_temp_keys         临时密钥
       ├─ user_groups            权限组归属（组定义在 config/permissions.php）
       ├─ pending_registrations  没点激活链接的注册（临时数据）
       └─ user_identities ─────── identity_providers   第三方身份绑定
```

Los permisos también tienen una tabla `group_rules`: las autorizaciones de sobreescritura escritas en la página «Permisos» del panel (grupo × capacidad = permitir / denegar) se asocian con `user_groups` por el nombre de grupo y no cuelgan de un usuario concreto.

Unas cuantas trampas fáciles:

- `users.email` es el **campo antiguo**; los datos reales de las múltiples direcciones están en `user_emails`. Para saber «si hay una dirección verificada» hay que mirar los dos lados.
- `users.unid` es un ULID de 26 caracteres y **es lo único que se expone hacia fuera**; `users.id` sigue siendo la clave primaria autoincremental, y tanto los plugins como los hooks siempre ven un int.
- `email_verified` solo cubre la dirección principal. Cuando una cuenta infantil no tiene dirección propia, la confirmación pasa por los padres (`FamilyHelper::guardianConfirmed()`).
- Los dispositivos se «recuerdan al verlos», no es una lista blanca: `trusted_at` solo influye en la decisión de política de la verificación en dos pasos.

## Identidades de terceros y sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` es la clave de OIDC: **`sub` se genera por aplicación** — el mismo usuario obtiene un sub distinto en cada aplicación, así que las aplicaciones no pueden correlacionar cuentas entre sí mediante sub. No le entregues `users.id` a las partes integradoras.

Una identidad de terceros con dirección verificada se fusiona automáticamente con la cuenta de la misma dirección; las identidades sin verificar o sin dirección crean una cuenta nueva.

## Plataforma abierta

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

En las tablas de tokens **no hay texto en claro**. El texto en claro solo se devuelve a la aplicación una vez, en la emisión; si se pierde después, la única salida es volver a autorizar.

## Familia y recuperación

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

`account_recovery_requests` contiene un token de recuperación de un solo uso (con hash) y las rutas de los documentos probatorios. Tras aprobar una solicitud se envía un enlace de un solo uso válido por 7 días; usarlo lo invalida.

## Operación del sitio

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` y `plugin_migrations` son **prescindibles**: limpiar la caché no afecta al negocio, y si se pierden los registros de migración, el siguiente `plugins migrate` los vuelve a ejecutar (así que los scripts de migración deben poder repetirse, o comprobar ellos mismos que no han corrido).

## Qué hay que respaldar sí o sí

| Tabla | Qué pasa si se pierde |
| --- | --- |
| `users` / `user_emails` / `user_identities` | Se van todas las cuentas |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | La verificación en dos pasos y la biometría de los usuarios fallan por completo; solo queda el flujo de recuperación |
| `oauth_clients` | Todas las integraciones fallan al instante |
| `site_settings` | Los ajustes del panel vuelven a los valores por defecto de `config/` |
| `activity_logs` / `notifications` | Se pierde el historial; el negocio no se ve afectado |

Perder `cache_items` / `plugin_migrations` pasa prácticamente desapercibido.

## El compromiso del UNID

La clave primaria sigue siendo un int autoincremental: cambiarla movería todas las tablas relacionadas, el contrato de plugins y los parámetros de hooks — demasiado destructivo. Por eso se añade una columna `unid` aparte:

- En instalaciones nuevas, `schema.sql` la define `NOT NULL`, generada explícitamente por el código de inserción (`Unid::generate()`).
- Los sitios antiguos la añaden por migración como columna **nullable**; `Unid::backfill()` en `php bin/nomen upgrade` la rellena por lotes (500 filas por lote).
- Las URL, los registros y el CSV del panel usan el UNID; los plugins siguen recibiendo un int.

Qué tablas tienen `unid`: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. Las demás no exponen un número hacia fuera, así que no lo reciben.

## Las dos bases de datos

`database/schema.sql` (MySQL/MariaDB) y `database/schema.sqlite.sql` (SQLite) se **mantienen en paralelo**; los scripts de migración también van por parejas (`*.mysql.sql` / `*.sqlite.sql`).

Al escribir SQL, ojo con las diferencias entre ambos:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | no hay |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + validación a nivel de aplicación |

Al cambiar la estructura de las tablas, **hay que cambiar ambas**; pásalas las dos en local antes de entregar. La CI solo ejecuta SQLite (`tests/run.php`); los errores de sintaxis de MySQL hay que verificarlos uno mismo en local.

## Consultas

Para consultar sus propias tablas, un plugin obtiene un PDO con `Database::getInstance()`, siguiendo el driver del sitio:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

Tres reglas:

- **Siempre sentencias preparadas**; no empalmes la entrada del usuario dentro del SQL.
- Nada de consultar en bucles (de ese tipo «una consulta sin terminar y ya va otra»); o tráelo todo de una vez con un `IN (...)`, o usa caché.
- Para paginar tablas grandes usa `WHERE id < :last ORDER BY id DESC LIMIT n`, no `LIMIT offset, n` — hacia el final se vuelve cada vez más lento.
