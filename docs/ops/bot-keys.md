# Bot 密钥

给脚本、CI 或 AI 工具用的受限密钥。密钥只在本站签发，资源站拿到密钥后回本站校验；本站不替资源站执行具体操作。

这是一个可选功能，默认关闭。开启方式：在 `config/installed.php` 的 `features` 里加 `'botkeys' => true`，或设 `FEATURE_BOTKEYS=1`。新装站可以在安装向导的「扩展」一步勾选。

## 密钥

- 格式 `clbk_` 加 43 位随机串；只在创建时显示一次，库里只存 SHA-256 哈希。
- 每把密钥属于一个用户、一个 audience（资源站），带一组 scope、可选的资源白名单和过期时间。
- 默认 30 天，可选 7 / 30 / 90 天，最长 90 天；不支持永不过期。
- 用户可以在 `/bot` 查看、吊销自己的密钥；吊销立即生效。

网页签到和管理需要 `features.botkeys` 打开；OAuth 应用要给用户签密钥，需要在自己的客户端 scope 里登记 `bot.keys`，并且在 `config/botkeys.php` 的 `clients` 里映射到对应 audience。

## 用户怎么用

打开 `/bot`，选一个 audience，勾选 scope 和资源（比如站点），选 7 / 30 / 90 天，创建。密钥只显示一次。

页面上分四块：创建、你的密钥、等你批准、最近活动。吊销是即时的；已经发出去的请求也会在下次校验时被拒绝。

机器人调用写操作时不会直接执行：它拿到 `202` 和审批地址，用户在 `/bot/approvals/{uid}` 看过摘要后批准，服务端才执行库里存的那份输入，机器人再轮询结果。

审批前要确认本人：开了 2FA 的，要求 10 分钟内验证过；没开的，要求 10 分钟内重新登录过。

## 本站的示范 scope

核心只内置一组「本站操作」，不包含任何第三方站点的业务：

| scope | 能做什么 |
|---|---|
| `site.authorizations.read` | 列出当前用户授权过的应用 |
| `site.authorizations.revoke` | 撤销某个应用的授权和令牌 |
| `site.apps.read` | 列出自己名下的开放平台应用 |
| `site.apps.write` | 创建 / 修改 / 删除自己名下的开放平台应用 |

写操作全部走审批：机器人调用 `POST /bot-api/v1/actions`，拿到 `202` 和审批地址；用户批准后服务端执行库里存的那份输入，机器人再轮询 `GET /bot-api/v1/operations/{uid}`。

## 给资源站的配置

站点私有文件 `config/botkeys.php`（升级不覆盖）：

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => ['label' => 'Read sites', 'risk' => 'read'],
                'space.sites.deploy' => ['label' => 'Deploy edits', 'risk' => 'write'],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => ['default_days' => 30, 'max_days' => 90],
];
```

- `scopes` 的键就是资源站认识的 scope；资源站那边也有一份同样的目录，双方以本站 `/bot-api/scopes?audience=...` 的返回为准。
- `resources` 只有需要「按站点勾选」的 audience 才写。`provider` 是资源站的只读列表接口，请求会带 `X-Bot-Key`（值取 `provider_key_env` 指向的环境变量）。
- `clients` 决定哪个 OAuth 应用能给哪个 audience 签密钥；没登记的客户端拿不到 `bot.keys`。

## 校验接口

资源站用自己的 OAuth `client_id` / `client_secret` 做 Basic 认证：

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

返回：

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {"uid": "...", "name": "...", "audience": "space", "scopes": ["space.sites.deploy"], "resources": {"sites": ["my-site"]}, "expires_at": "..."},
  "scope_ok": true,
  "resource_ok": true
}
```

密钥无效 / 过期 / 吊销返回 `200` + `{"active": false}`；客户端凭据错误返回 `401`。`sub` 和 `id` 都是按调用方客户端生成的 app-scoped 主体，和 `/api/userinfo` 的值一致。

## 资源站接入清单

1. 在 Nomen / ID 后台给资源站的 OAuth 客户端加上 `bot.keys`。
2. 在 `config/botkeys.php` 的 `audiences` 定义 scope 目录，`clients` 映射到 audience。
3. 资源站保存 `client_id` / `client_secret`，只放在服务端配置里。
4. 每次请求先调 `/bot-api/verify`，scope 和 resource 都带上。
5. `user.sub` 映射到资源站的本地账号；没有本地账号就提示用户先登录一次。
6. 写操作落队列，返回 `202` + 审批地址；执行前再校验一次 key 和 payload 哈希。
7. 审批页显示操作摘要、来源 IP、key 前缀；批准前要求近期重新登录。
8. 记录事件，但不要记录原始密钥。

## 排查

| 现象 | 先看 |
|---|---|
| `active:false` | 密钥过期、被吊销，或 audience 不是这个站 |
| `scope_ok:false` | 请求的 scope 不在密钥里 |
| `resource_ok:false` | 资源不在签发时勾选的白名单里 |
| 401 | 资源站的 `client_id` / `client_secret` 不对 |
| 503 | 资源站连不上校验接口，或自己的配置没填全 |
| 用户对不上 | 用户没在资源站登录过，或 `sub` 映射没做 |

## 插件钩子

- `bot.scopes`：追加或修改 audience / scope。
- `bot.resources`：给签发页面提供资源列表。
- `bot.key.create`：创建前校验。
- `bot.key.created` / `bot.key.revoked`：签发 / 吊销之后。
- `bot.verify`：校验响应返回前，可以改判。
- `bot.action`：注册或替换本站动作。
- `bot.approval.decide`：用户批准 / 拒绝之后。
- `bot.event`：事件写入之后。

## 安全边界

- 原始密钥只出现一次，日志和活动记录里都不落原文。
- BotKey 不是 OAuth 令牌，`/api/userinfo`、改密码、2FA、管理接口都不认它。
- 资源白名单在签发时固定；校验时由资源站再检查一次。
- 写操作全部审批，审批绑定输入内容的 SHA-256 哈希；批准后换内容无效。
- 建议每个 AI 工具一把独立密钥，按最小 scope 和最短有效期签发，用完吊销。
