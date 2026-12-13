<h1>Data model</h1>

30 tables, centered on `users`. There are **no foreign-key constraints** between tables; reference relationships are maintained at the application layer — so deleting users, moving databases and seeding test data are never blocked by constraints, at the cost of having to clean up orphan rows yourself.

## Accounts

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

Permissions also have a `group_rules` table: the override grants written on the admin "Permissions" page (group × ability = allow / deny), keyed by group name against `user_groups`, not attached to a specific user.

A few easy traps:

- `users.email` is the **legacy field**; the real data for multiple emails lives in `user_emails`. To tell "is there a verified email", look at both sides.
- `users.unid` is a 26-character ULID and **is the only identifier exposed externally**; `users.id` is still the auto-increment primary key, and plugins and hooks always see an int.
- `email_verified` only covers the primary email. When a child account has no email of its own, it goes through parent confirmation (`FamilyHelper::guardianConfirmed()`).
- Devices are "remembered once seen", not an allow-list: `trusted_at` only affects the two-factor policy decision.

## Third-party identities and sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` is the key to OIDC: **`sub` is generated per application** — the same user gets a different sub in different applications, so applications cannot correlate accounts across each other via sub. Do not hand `users.id` to integrating parties.

A third-party identity with a verified email is automatically merged into the account with the same email; unverified identities or ones without an email create a new account.

## Open platform

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

**No plaintext** is stored in the token tables. The plaintext is returned to the application only once, at issuance; if it is lost afterwards, the only option is to re-authorize.

## Family and recovery

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

`account_recovery_requests` holds a one-time recovery token (hashed) and the paths to proof documents. After a request is approved, a one-time link valid for 7 days is sent; using it invalidates it.

## Site operation

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` and `plugin_migrations` are **safe to lose**: clearing the cache does not affect business, and if migration records are lost the next `plugins migrate` re-runs them (so migration scripts must be re-runnable, or verify they have not run).

## What must be backed up

| Table | What happens if lost |
| --- | --- |
| `users` / `user_emails` / `user_identities` | All accounts gone |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | Users' two-factor and biometrics all stop working; only the recovery flow remains |
| `oauth_clients` | Every integrating app stops working immediately |
| `site_settings` | Admin settings fall back to `config/` defaults |
| `activity_logs` / `notifications` | History is lost; business is unaffected |

Losing `cache_items` / `plugin_migrations` is basically unnoticeable.

## The UNID trade-off

The primary key is still an auto-increment int: changing it would touch every related table, the plugin contract and hook arguments — far too breaking. So a `unid` column is added alongside:

- On fresh installs, `schema.sql` has it `NOT NULL`, generated explicitly by the insert code (`Unid::generate()`).
- Old sites upgrading get the column via a migration as **nullable**; `Unid::backfill()` in `php bin/nomen upgrade` fills it in batches (500 rows per batch).
- Admin URLs, logs and CSV use the UNID; plugins still receive an int.

Which tables have `unid`: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. The others do not expose an external number, so they do not get one.

## The two databases

`database/schema.sql` (MySQL/MariaDB) and `database/schema.sqlite.sql` (SQLite) are **maintained in parallel**; migration scripts come in pairs too (`*.mysql.sql` / `*.sqlite.sql`).

Watch the differences between the two when writing SQL:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | none |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + application-level validation |

When changing table structure, **both must be changed**; run through both locally before delivering. CI only runs SQLite (`tests/run.php`), so MySQL syntax errors must be verified locally yourself.

## Querying

To query its own tables, a plugin gets a PDO from `Database::getInstance()`, following the site's driver:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

Three rules:

- **Always prepare statements**; do not splice user input into SQL.
- Do not query inside loops (the "before finishing one query, run another" kind); either fetch everything in one `IN (...)` or cache.
- For paginating large tables use `WHERE id < :last ORDER BY id DESC LIMIT n`, not `LIMIT offset, n` — the later pages get slower and slower.
