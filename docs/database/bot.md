# 数据表：Bot 密钥

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`database/schema.sql` 和 `docs-internal/docmeta/tables.json`

## Bot 密钥

### bot_keys

BotKey 主表。只存原始密钥的 SHA-256 哈希；audience、scope、资源白名单和过期时间都在这里。

| 字段 | 类型 | 可空 | 默认 | 说明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主键 |
| `key_uid` | CHAR(26) | 否 | — | 对外编号（26 位 ULID），地址和日志里用它，不暴露哈希 |
| `token_hash` | VARCHAR(128) | 否 | — | 原始密钥的 SHA-256 哈希，明文只在创建时返回一次 |
| `token_prefix` | VARCHAR(16) | 否 | — | 密钥前缀，页面上用来辨认是哪一把，不参与校验 |
| `user_id` | INT | 否 | — | 所属账号（`users.id`） |
| `name` | VARCHAR(80) | 否 | — | — |
| `audience` | VARCHAR(32) | 否 | — | 这把密钥属于哪个资源站（local / 站点私有配置里的生态站点） |
| `scopes` | TEXT | 否 | — | 允许的 scope（JSON 数组） |
| `resources` | TEXT | 是 | NULL | 资源白名单（JSON，例如 `{"sites":["my-site"]}`） |
| `created_by_client_id` | VARCHAR(64) | 是 | NULL | — |
| `expires_at` | DATETIME | 否 | — | 时间 |
| `last_used_at` | DATETIME | 是 | NULL | 时间 |
| `last_ip` | VARCHAR(45) | 是 | NULL | — |
| `revoked_at` | DATETIME | 是 | NULL | 时间 |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 创建时间 |
| `updated_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 最后修改时间 |

索引：主键 `PRIMARY`（id）；唯一 `uk_bot_keys_uid`（key_uid）；唯一 `uk_bot_keys_hash`（token_hash）；普通 `idx_bot_keys_user`（user_id）；普通 `idx_bot_keys_expires`（expires_at）

### bot_approvals

本站 BotKey 的审批事件。payload 和哈希在创建时固定，批准后执行的就是这一份。

| 字段 | 类型 | 可空 | 默认 | 说明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主键 |
| `approval_uid` | CHAR(26) | 否 | — | — |
| `key_id` | INT | 否 | — | — |
| `key_uid` | CHAR(26) | 否 | — | — |
| `user_id` | INT | 否 | — | 所属账号（`users.id`） |
| `audience` | VARCHAR(32) | 否 | — | — |
| `scope` | VARCHAR(96) | 否 | — | — |
| `action` | VARCHAR(64) | 否 | — | — |
| `summary` | TEXT | 否 | — | — |
| `payload` | TEXT | 否 | — | — |
| `payload_hash` | CHAR(64) | 否 | — | 动作 + 输入内容的 SHA-256，批准和执行都以它为准 |
| `status` | VARCHAR(16) | 否 | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | 是 | NULL | — |
| `user_agent` | VARCHAR(255) | 是 | NULL | 客户端 UA |
| `expires_at` | DATETIME | 否 | — | 时间 |
| `decided_at` | DATETIME | 是 | NULL | 时间 |
| `decided_ip` | VARCHAR(45) | 是 | NULL | — |
| `executed_at` | DATETIME | 是 | NULL | 时间 |
| `result` | MEDIUMTEXT | 是 | NULL | — |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 创建时间 |

索引：主键 `PRIMARY`（id）；唯一 `uk_bot_approvals_uid`（approval_uid）；普通 `idx_bot_approvals_key`（key_id）；普通 `idx_bot_approvals_user_status`（user_id, status）；普通 `idx_bot_approvals_hash`（payload_hash）；普通 `idx_bot_approvals_expires`（expires_at）

### bot_events

BotKey 的轻量事件日志。记录密钥调用、审批、执行结果和来源 IP；原始密钥不入库。

| 字段 | 类型 | 可空 | 默认 | 说明 |
|---|---|---|---|---|
| `id` | BIGINT | 否 | — | 自增主键 |
| `key_id` | INT | 是 | NULL | — |
| `key_uid` | CHAR(26) | 是 | NULL | — |
| `user_id` | INT | 是 | NULL | 所属账号（`users.id`） |
| `audience` | VARCHAR(32) | 否 | '' | — |
| `scope` | VARCHAR(96) | 否 | '' | — |
| `action` | VARCHAR(64) | 否 | '' | — |
| `status` | VARCHAR(16) | 否 | '' | 状态标记 |
| `detail` | TEXT | 是 | NULL | — |
| `ip` | VARCHAR(45) | 是 | NULL | — |
| `user_agent` | VARCHAR(255) | 是 | NULL | 客户端 UA |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 创建时间 |

索引：主键 `PRIMARY`（id）；普通 `idx_bot_events_user`（user_id）；普通 `idx_bot_events_key`（key_id）；普通 `idx_bot_events_created`（created_at）

