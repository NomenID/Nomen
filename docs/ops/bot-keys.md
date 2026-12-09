<h1>Bot 密钥</h1>

给脚本、CI 或 AI 工具用的受限密钥。密钥只在本站签发，资源站拿到密钥后回本站校验；本站不替资源站执行具体操作。

这是一个可选功能，默认关闭。开启方式：在 `config/installed.php` 的 `features` 里加 `'botkeys' => true`，或设 `FEATURE_BOTKEYS=1`。新装站可以在安装向导的「扩展」一步勾选。

## 密钥

- 格式 `clbk_` 加 43 位随机串；只在创建时显示一次，库里只存 SHA-256 哈希。
- 每把密钥属于一个用户，可以同时勾选多个平台（本站 / 生态站点），每个平台各带一组 scope 和可选的资源白名单。
- 有效期在签发时定死，之后只能看不能改：按天数（默认 30 天，可选 1 / 7 / 30 / 90）、指定截止日期，或者无期限（站点配置 `ttl.allow_never` 关掉就没有这一项）。默认上限 90 天，`ttl.max_days` 最多能调到 365。
- 到期后自动吊销：调度器每小时把到期的密钥标成 `expired`；校验接口本来就不认过期密钥，这一步只是让列表状态显示对。
- 签发后可以改名字、平台、权限、资源白名单和「完全访问」开关；已经吊销或过期的只能改名字。
- 完全访问是密钥自己的开关：打开后，这把密钥范围内的写操作直接执行，不再逐次审批（destructive 动作也一样）。签发和编辑时都要先读完 5 秒的风险提示，倒计时只在前端。
- 吊销立即生效。吊销或过期之后可以在页面上「删除」，删掉的是密钥那一行；活动日志和审批记录留着。
- 入口在 **设置 → Bot keys**（`/settings/bot`）。`/bot` 会跳到新地址，审批页仍在 `/bot/approvals/{uid}`。

网页签到和管理需要 `features.botkeys` 打开；OAuth 应用要给用户签密钥，需要在自己的客户端 scope 里登记 `bot.keys`，并且在 `config/botkeys.php` 的 `clients` 里映射到对应 audience（插件也可以走 `bot.clients` 钩子登记，见下面「扩展点」）。应用签出来的密钥只能留在它自己那个平台，用户也没法在页面上把它改到别的平台。

`bot.keys` 在授权页按**高风险**排：默认不勾，勾了提交前还要再确认一次。档位见 \[OpenID Connect\](oidc.md) 的「scope 与风险」。装了快速登录插件的站，第一方应用整页跳过确认，用户不会看到这条提示。

## 用户怎么用

打开 **设置 → Bot keys**，填名字，勾平台，在每个平台里按「资源 → 级别」选权限（无 / 读 / 写，写包含读），需要的话再勾站点白名单，最后选有效期。要让这把密钥的写操作免审批，打开「允许完全访问」，读完 5 秒提示再确认。密钥只显示一次。

每个平台的权限表下面固定有一行「由此 BotKey 创建的内容」，永远勾选、不能取消。它只放宽这把密钥能碰到的资源，不额外给权限：只选了读，自己建的东西也只能读；有写权限时，自己建的东西不受站点白名单限制。

列表里每把密钥显示状态（生效 / 已过期 / 已吊销）、平台、权限摘要、创建时间、到期时间和最后使用时间。生效中的可以编辑或吊销；过期和已吊销的可以删除。

默认情况下，机器人调用写操作时不会直接执行：它拿到 `202` 和审批地址，用户在 `/bot/approvals/{uid}` 看过摘要后批准，服务端才执行库里存的那份输入，机器人再轮询结果。密钥开了完全访问就不再走这一步。

审批前要确认本人：开了 2FA 的，要求 10 分钟内验证过；没开的，要求 10 分钟内重新登录过。

## 本站的示范 scope

核心只内置一组「本站操作」，不包含任何第三方站点的业务：

| scope | 资源组 | 级别 | 能做什么 |
| --- | --- | --- | --- |
| `site.authorizations.read` | Authorized apps | 读 | 列出当前用户授权过的应用 |
| `site.authorizations.revoke` | Authorized apps | 写 | 撤销某个应用的授权和令牌 |
| `site.apps.read` | Developer apps | 读 | 列出自己名下的开放平台应用 |
| `site.apps.write` | Developer apps | 写 | 创建 / 修改 / 删除自己名下的开放平台应用 |

写操作全部走审批：机器人调用 `POST /bot-api/v1/actions`，拿到 `202` 和审批地址；用户批准后服务端执行库里存的那份输入，机器人再轮询 `GET /bot-api/v1/operations/{uid}`。

通过密钥创建的开放平台应用会在 `oauth_clients.created_by_bot_key` 记下密钥 uid；`apps.list` 的返回里 `owned_by_key` 标出哪几个是这把密钥自己建的。

## 扩展点

核心把「平台、权限、资源、审批」四件事都留了口子，插件不用改核心代码：

| 钩子 | 类型 | 用途 |
| --- | --- | --- |
| `bot.scopes` | filter | 追加生态平台的 audience / scope，或改 label / risk / group |
| `bot.clients` | filter | 追加「OAuth 客户端 → 可签发平台」映射，不用改站点配置 |
| `bot.resources` | filter | 接管某个平台的资源列表；返回 `null` 才走配置里的 provider |
| `bot.resource.allowed` | filter | 校验非 `sites` 的资源类型（项目 / 仓库 / 频道） |
| `bot.key.create` | filter | 创建前看 / 改 `plan`（名称、平台、有效期、`full_access`），或抛异常拒绝 |
| `bot.action` | filter | 注册、替换、移除本站动作 |
| `bot.action.approval` | filter | 决定某个动作这次要不要审批 |
| `bot.approval.ttl` | filter | 调整审批有效期（60–3600 秒） |
| `bot.verify` | filter | 资源站校验响应返回前改判 |

几个约定：

- **资源列表**：`bot.resources` 的初始值是 `null`。插件返回数组就由它接管（空数组表示这个平台没有可选资源，也不会再去请求 provider）；返回 `null` 才走 `config/botkeys.php` 里的 `provider`。插件新加的平台只要在 `bot.scopes` 里带上 `resources.label`，签发页就会渲染这一块。
- **非 sites 资源**：`bot.resource.allowed` 拿到核心算出的布尔值，可以放行也可以拒绝。资源站调 `/bot-api/verify` 时仍然只需要传一个 `resource` 字符串，怎么解释由插件和资源站约定。
- **创建前检查**：`bot.key.create` 返回的 `plan` 会被核心重新校验——插件不能借它加不存在的 scope、给客户端加别的平台，或把有效期拉到站点上限之外。
- **审批策略**：`BotActions::register()` 的第 6 个参数可以写 `'always'` / `'never'` / 回调。默认按风险走（读直接执行，写和 destructive 要审批）。`bot.action.approval` 是最后一道，返回 `false` 会让 destructive 动作也直接执行，接之前先想清楚。
- **完全访问**：密钥开了 `full_access` 后，默认审批直接跳过（包括 destructive）；插件仍可以用 `bot.action.approval` 返回 `true` 把某个动作拦回审批。这个开关不会扩大密钥的 scope，只是不再逐次问人。
- **事件保留**：调度器每小时按 `events.retention_days` 清 `bot_events`（默认 90 天，`0` 表示不清理）。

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
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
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
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- `scopes` 的键就是资源站认识的 scope；资源站那边也有一份同样的目录，双方以本站 `/bot-api/scopes?audience=...` 的返回为准。
- `group` / `level` 是可选的：写了就并进权限表的一行，`level` 取 `read` 或 `write`；不写就每个 scope 单独一行，是老配置的排法。`own` 由核心自动加，不用在这里声明。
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
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` 和 `key.resources` 只含调用方那个平台的；`key.uid` 是资源站记录「这东西是哪把密钥建的」的依据，`can_manage_own` 就是 `own` 在不在里面。密钥无效 / 过期 / 吊销返回 `200` + `{"active": false}`；客户端凭据错误返回 `401`。`sub` 和 `id` 都是按调用方客户端生成的 app-scoped 主体，和 `/api/userinfo` 的值一致。

## 资源站接入清单

1. 在 Nomen / ID 后台给资源站的 OAuth 客户端加上 `bot.keys`。
1. 在 `config/botkeys.php` 的 `audiences` 定义 scope 目录，`clients` 映射到 audience。
1. 资源站保存 `client_id` / `client_secret`，只放在服务端配置里。
1. 每次请求先调 `/bot-api/verify`，scope 和 resource 都带上。
1. `user.sub` 映射到资源站的本地账号；没有本地账号就提示用户先登录一次。
1. 建资源时把 `key.uid` 存成创建者；判断能不能改 / 删时，`scope_ok` 之外再看一眼「是不是这把密钥建的」。
1. 写操作落队列，返回 `202` + 审批地址；执行前再校验一次 key 和 payload 哈希。
1. 审批页显示操作摘要、来源 IP、key 前缀；批准前要求近期重新登录。
1. 记录事件，但不要记录原始密钥。

## 排查

| 现象 | 先看 |
| --- | --- |
| `active:false` | 密钥过期、被吊销，或者这个平台不在密钥里 |
| `scope_ok:false` | 请求的 scope 不在密钥的该平台权限里 |
| `resource_ok:false` | 资源不在签发时勾选的白名单里，也不是这把密钥自己建的 |
| 401 | 资源站的 `client_id` / `client_secret` 不对 |
| 503 | 资源站连不上校验接口，或自己的配置没填全 |
| 用户对不上 | 用户没在资源站登录过，或 `sub` 映射没做 |
| 列表里状态不对 | 调度器没跑：`php bin/nomen schedule run` 由 crontab 每分钟调一次 |

## 插件钩子

- `bot.scopes`：追加或修改 audience / scope。
- `bot.clients`：追加 OAuth 客户端 → 平台的映射。
- `bot.resources`：接管签发页的资源列表；返回 `null` 走 provider。
- `bot.resource.allowed`：校验非 `sites` 的资源类型。
- `bot.key.create`：创建前校验 / 收紧，可抛异常拒绝。
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`：签发、编辑、吊销、删除之后。
- `bot.verify`：校验响应返回前，可以改判。
- `bot.action`：注册或替换本站动作。
- `bot.action.approval`：决定这次动作要不要审批。
- `bot.approval.ttl`：调整审批有效期。
- `bot.approval.decide`：用户批准 / 拒绝之后。
- `bot.event`：事件写入之后。

## 安全边界

- 原始密钥只出现一次，日志和活动记录里都不落原文。
- BotKey 不是 OAuth 令牌，`/api/userinfo`、改密码、2FA、管理接口都不认它。
- 平台、权限和资源白名单在签发后可以收紧；有效期不能延长，只能重新签一把。
- 写操作全部审批，审批绑定输入内容的 SHA-256 哈希；批准后换内容无效。
- 建议每个 AI 工具一把独立密钥，按最小 scope 和最短有效期签发，用完吊销。
