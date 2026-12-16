# 钩子：内容与站点 API

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`docs-internal/docmeta/hooks.json` 和代码里的 `Hooks::filter` / `Hooks::emit` 调用点

## 本组钩子

| 钩子 | 类型 | 参数 | 时机 |
|---|---|---|---|
| `activity.levels` | filter | levels | 活动日志写入 / 展示前；插件用「动作名 => white\|blue\|amber\|red」补自己的颜色 |
| `api.request` | filter | params | `/nomen-api` 的参数（`$_GET` + `$_POST`）合并、类型过滤之后，format / action 校验之前；可以改参数或按 action 分流 |
| `api.response` | filter | data | `/nomen-api` 正常响应编码成 JSON 之前；错误响应（`api.error`）不走这里 |
| `api.siteinfo` | filter | info, siprops, params | `/nomen-api` 的 siteinfo 组装完 |
| `app.shell.props` | filter | props, userId, page | 应用区 SPA 外壳组装完整 props（viewer / brand / footerHtml / csrf / locales / page）之后；`/api/app/*` 和首屏共用，`page` 是当前页的 page / data 数组。返回非 null 替换整份 props |
| `asset.base_url` | filter | base, kind, config | `Assets::url()` 决定某种上传资源的基址时；`base` 是按 `config/assets.php` 和 `asset.kinds` 算出的前缀（空串 = 本站相对路径），`config` 是已读取的配置数组。返回非 null 覆盖基址 |
| `asset.deleted` | run | kind, file, context | 本地旧文件实际删除后；目前头像更换会触发，`context` 有 user_id |
| `asset.kinds` | filter | kinds | 读取上传资源类型表时；`kinds` 是「类型 => 站内默认前缀」（默认 avatars / develops / recovery），插件可新增或改类型前缀 |
| `asset.stored` | run | kind, file, context | 上传文件写入后；`file` 相对 `/assets/<kind>/`（恢复附件是「工单 id/文件名」），`context` 带来源信息（头像有 user_id / previous；恢复附件有 request_id / name） |
| `asset.url` | filter | url, kind, path, context | 上传资源 URL 生成时（头像、应用图标 / 登录图标、账号恢复附件）；`url` 是拼好的最终地址，`kind` 是 `avatars` / `develops` / `recovery`，`path` 是相对 `/assets/<kind>/` 的路径，`context` 有 `base`（外域前缀，空串表示本站相对路径）。返回非 null 替换最终 URL |
| `bot.action` | filter | actions | 本站 BotKey 的动作清单组装完；插件可以注册、替换或移除动作 |
| `bot.action.approval` | filter | needs, action, key, input | 决定一次动作要不要走审批之前；返回 true 强制审批，false 直接执行（destructive 动作也会直接执行） |
| `bot.approval.decide` | run | approval, approved | 用户批准或拒绝一条 BotKey 审批之后 |
| `bot.approval.ttl` | filter | seconds, key, scope, action | 生成审批事件时；调整有效期，核心限制在 60–3600 秒 |
| `bot.clients` | filter | clients | 读取「OAuth 客户端 → 可签发平台」映射时；插件可以追加自己的客户端，不用改站点配置 |
| `bot.event` | run | event | BotKey 事件写入之后；`event` 是原始数组（不含原始密钥） |
| `bot.key.create` | filter | plan, user, clientId | 创建 BotKey 之前；`plan` 含 name / platforms / expires_at / full_access，插件可收紧或抛异常拒绝，改完仍会被核心重新校验 |
| `bot.key.created` | run | key, user | BotKey 写入数据库之后；`key` 是数据库行（不含原始密钥），插件可以在这一步做通知或同步 |
| `bot.key.deleted` | run | key, userId | 已吊销 / 已过期的 BotKey 被删除之后；活动日志和审批记录仍然保留 |
| `bot.key.revoked` | run | key | BotKey 被吊销之后 |
| `bot.key.updated` | run | key, before, userId | BotKey 的名字 / 平台 / 权限改完之后；`before` 是改之前的 publicRow |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | 校验密钥能不能操作某个资源时；非 sites 的资源类型（项目 / 仓库 / 频道）用这个扩展 |
| `bot.resources` | filter | items, audience, user, meta | 签发页组装某个平台的资源列表时；返回数组（可为空）就由插件接管，返回 null 才走站点配置的 provider |
| `bot.scopes` | filter | audiences | BotKey 的 audience / scope 目录组装完；插件可以追加生态站点的 scope，或修改 label / risk |
| `bot.verify` | filter | result, key, client | 资源站校验 BotKey 的响应组装完、返回之前；插件可以改判（IP 段、风险级别） |
| `brand.data` | filter | data | `Brand::all()` 首次加载 `config/brand.php` 之后；`data` 是完整品牌配置数组，返回数组替换；只过滤一次并缓存 |
| `error.page` | filter | html, code, message, id | 独立报错页生成 HTML 之后、输出之前（`ErrorPage::show()` / 未捕获异常 / 致命错误）；`id` 只有 5xx 非调试模式才有。返回字符串替换整页 HTML |
| `gate.check` | filter | allowed, ability, userId, context | `Gate::userCan()` 算完组判定之后；插件可以改判（按 IP 段、按站点开关），返回布尔值覆盖结果 |
| `gate.groups` | filter | groups, userId | `Gate::userGroups()` 读完数据库组之后、判定权限之前；`groups` 是组名列表（匿名只有 `*`），插件可以按外部来源加减组（企业 SSO 映射、IP 段身份等），返回数组替换；非法组名会被忽略 |
| `http.headers` | filter | headers, kind | 响应输出前；`kind` 是 `view` / `json` / `redirect`。返回 `名称 => 值` 数组，值再给数组就发多条同名头。只加头，不改状态码 |
| `login.methods` | filter | methods | 登录页组装登录方式时；插件返回条目注册自己的登录方式（id / label 成品文案 / url 入口 / logo 可选 / by 插件显示名），登录页渲染成独立选项，可被设为默认方式 |
| `mobile.status` | filter | sections, context（user_id / scopes / via / client_id / user_agent / ip） | `GET /api/mobile/status` 汇总移动端状态时；插件返回以自己 slug 为 key 的 section（可带 poll_after）。每个回调单独 try/catch，某个插件报错只少它自己的 section；没有插件挂这个钩子也返回 ok + 空 sections |
| `nomencode.cache.key` | filter | key, text, context | NomenCode 解析前；返回自定义缓存键，默认按指令表和正文哈希生成 |
| `nomencode.cache.ttl` | filter | ttl, context | NomenCode 解析前；返回缓存秒数，0 表示这次不缓存。`context` 是调用方传进来的上下文 |
| `nomencode.directives` | filter | directives | NomenCode 指令表组装时；返回 `name => ['bare' => bool, 'strip' => bool]` 或 name 列表，登记过的指令才会被解析 |
| `nomencode.functions` | filter | functions | NomenCode 函数表组装时；返回 `name => callable`，插件可以补原生 `{name:arg\|arg}` 函数 |
| `nomencode.link` | filter | url, target, context | 原生内部链接 `{link:目标}` 解析时；返回 URL 字符串，返回 null 表示没解析到（渲染成红链） |
| `nomencode.link.cache.key` | filter | key, target, context | 内部链接解析缓存键；上下文会影响解析结果时把它加进键里 |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | 内部链接解析缓存；返回秒数，0 表示这次不缓存 |
| `nomencode.parse` | filter | parsed, context | NomenCode 解析完成或命中缓存后；返回 `text` / `directives` 结构，可以改写结果 |
| `nomencode.render` | filter | html, context | NomenCode 渲染成 HTML 之后、返回之前；可以改整段结果 |
| `nomencode.render.cache.key` | filter | key, text, context | NomenCode 渲染缓存键；上下文会影响输出时把它加进键里 |
| `nomencode.render.cache.ttl` | filter | ttl, context | NomenCode 渲染缓存；返回秒数，0 表示这次不缓存 |
| `nomencode.tags` | filter | tags | NomenCode 标签表组装时；返回 `name => callable`，插件可以补原生 `{name}...{/name}` 标签 |
| `nomencode.template` | filter | template, name, context | 展开 `{{名称\|参数}}` 时取模板正文；参数是模板名和上下文，返回字符串作为正文源，返回 null 表示没有这个模板（保留原文） |
| `nomencode.template.signature` | filter | signature | 模板正文变化后让旧解析 / 渲染缓存失效；返回能代表当前模板版本的字符串 |
| `pages.admin.editor.extras` | filter | html, page | Pages 插件后台的 Markdown 编辑器下方，返回值原样输出，用来给编辑器加额外表单片段 |
| `pages.content.before_save` | filter | data, existing, isNew | Pages 插件写库前，可改字段 |
| `pages.content.deleted` | run | pageId, page, userId | Pages 插件删除前 |
| `pages.content.saved` | run | pageId, data, isNew, userId | Pages 插件保存后 |
| `permissions.changed` | run | event, context | 权限规则 / 角色套用 / 自定义组 / 用户组归属变更落库之后；`event` 是 `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`，`context` 带 group、ability、allowed、label、user_id、actor_id 等对应字段；插件可据此清缓存或同步外部系统 |
| `plugin.disabled` | run | slug, manifest | 插件停用完成、enabled 列表已写回之后；数据与设置都还在 |
| `plugin.enabled` | run | slug, manifest, firstTime | 插件启用完成、enabled 列表已写回之后；`firstTime` 表示是不是第一次装 |
| `plugin.installed` | run | slug, manifest | 插件第一次启用、install 回调跑完之后（`plugins enable`；不是每次请求） |
| `plugin.settings.saved` | run | slug, changed, before | 插件设置写入成功之后；`changed` 只含真正变了的键，`before` 是保存前的完整值 |
| `plugin.uninstalled` | run | slug, purge | 插件卸载之后；`purge` 为 true 表示本站配置文件已被删除 |
| `plugin.upgraded` | run | slug, from, to, manifest | 插件版本号变化、迁移和 upgrade 回调跑完之后（`plugins upgrade`） |
| `recovery.review.pre` | filter | screen, context | 管理员审核恢复工单时（通过 / 拒绝 / 重发链接）执行动作之前；`context` 有 action（`approve` / `reject` / `resend`）、request、user、admin_id、admin_username、note、ip、user_agent |
| `recovery.submit.pre` | filter | screen, context | 恢复申诉写库、发通知之前；`context` 有 user_id、username、account_email、contact_email、description、birth_match / gender_match、attachments、ip、user_agent。block 会回到申诉页并保留已填内容 |
| `response.html` | filter | html, layout | 页面布局渲染完、`Url::filterHtml` 之后、输出之前；适合注入分析脚本、改全站链接这类整页处理 |
| `response.json` | filter | data, status, context | `Response::json()` 编码输出前；所有走 Response 的 JSON 接口（含 /api/app/*、后台接口、上传响应、验证码）都会经过这里。`context` 是 method / path / ajax；返回非 null 替换响应数据，状态码不在这里改 |
| `response.minify` | filter | enabled, layout | 页面 HTML 输出前；返回 false 跳过标签之间空白和缩进的压缩，`pre` / `textarea` / `script` / `style` 里的内容不受影响 |
| `response.redirect` | filter | url, status, context | `Response::redirect()` 发送 Location 头之前；`url` 已经过 `Url::to()`，`context` 是 method / path / ajax。返回非空字符串替换最终跳转地址 |
| `robots.txt` | filter | body | `/robots.txt` 输出前；返回完整正文 |
| `schedule.budget` | filter | budget | `schedule run` 开始时；返回这次心跳允许占用的秒数，下限 5 秒 |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | `Schedule::soon()` 把任务写进队列表之后；`rowId` 是队列行 id |
| `schedule.handlers` | filter | handlers | 执行一次性队列任务前；返回 `id => callable(payload)`，只有登记过的任务才能用 `Schedule::soon()` 排进下一分钟 |
| `schedule.run.after` | run | lines | `schedule run` 结束时；`lines` 是这次要打印的日志行 |
| `schedule.run.before` | run | budget | `schedule run` 开始、执行任何任务之前；`budget` 是这次的时间预算 |
| `schedule.task.after` | run | id, source, status, error, seconds | 普通任务或队列任务执行后；`status` 是 `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | 普通任务或队列任务执行前；`source` 是 `task` / `queue`，返回 false 跳过这次任务 |
| `schedule.tasks` | filter | tasks | 定时任务清单组装时（`schedule run`、后台设置页）；返回条目注册插件自己的任务，id 用 `slug.name`，间隔写 `every`（秒）或 `daily_at`（HH:MM），`run` 是回调 |
| `site.settings.get` | filter | value, key, default | `Settings::get()` 读取单个站点设置时；`value` 是数据库值或默认值，`key` 是设置名，`default` 是传入的默认值；返回非 null 替换结果 |
| `sitemap.xml` | filter | xml | `/sitemap.xml` 输出前；返回完整 XML |
| `sudo.commands` | filter | commands, actorId | sudo 终端命令表组装时（后台终端、`php bin/nomen sudo`）；返回「命令名 => 表项」补自己的命令，表项的 `run` 是 `(Commander $shell, array $args, array $flags)`，`actorId` 是当前账号 |
| `update.completed` | run | from, to, info | 自动更新成功后的第一次正常站点请求（插件已按新代码启动）；更新进程内不会触发，一次更新只触发一次 |
| `update.preflight` | filter | reason, offer, current | 自动更新下载并校验完包、覆盖文件之前；返回非空字符串就中止这次更新（此时插件仍是旧代码，文件与数据库都完整，中止是安全的） |
| `upload.allowed_mimes` | filter | mimes, kind, context | 上传校验真实 MIME 之前（头像 kind=avatars、应用 / 登录图标 kind=develops、恢复附件 kind=recovery）；返回允许的 MIME 数组，空数组或非数组按默认处理 |
| `upload.max_bytes` | filter | bytes, kind, context | 上传文件大小上限校验之前；`bytes` 是默认 / 配置上限（头像与图标 2MB、恢复附件读 `config/recovery.php`），返回正整数覆盖；0 或非数字按默认处理 |
| `view.data` | filter | data, template, layout | `Response::view()` 渲染模板之前；`data` 是模板变量数组，可增删改；返回值不是数组时按原始数据渲染 |

## 触发点

### activity.levels

- 类型：filter
- 参数：levels
- 时机：活动日志写入 / 展示前；插件用「动作名 => white|blue|amber|red」补自己的颜色
- 触发点：
  - `src/ActivityLog.php`（filter）

### api.request

- 类型：filter
- 参数：params
- 时机：`/nomen-api` 的参数（`$_GET` + `$_POST`）合并、类型过滤之后，format / action 校验之前；可以改参数或按 action 分流
- 触发点：
  - `src/Api.php`（filter）

### api.response

- 类型：filter
- 参数：data
- 时机：`/nomen-api` 正常响应编码成 JSON 之前；错误响应（`api.error`）不走这里
- 触发点：
  - `src/Api.php`（filter）

### api.siteinfo

- 类型：filter
- 参数：info, siprops, params
- 时机：`/nomen-api` 的 siteinfo 组装完
- 触发点：
  - `src/Api/Core.php`（filter）

### app.shell.props

- 类型：filter
- 参数：props, userId, page
- 时机：应用区 SPA 外壳组装完整 props（viewer / brand / footerHtml / csrf / locales / page）之后；`/api/app/*` 和首屏共用，`page` 是当前页的 page / data 数组。返回非 null 替换整份 props
- 触发点：
  - `src/AppData.php`（filter）

### asset.base_url

- 类型：filter
- 参数：base, kind, config
- 时机：`Assets::url()` 决定某种上传资源的基址时；`base` 是按 `config/assets.php` 和 `asset.kinds` 算出的前缀（空串 = 本站相对路径），`config` 是已读取的配置数组。返回非 null 覆盖基址
- 触发点：
  - `src/Assets.php`（filter）

### asset.deleted

- 类型：run
- 参数：kind, file, context
- 时机：本地旧文件实际删除后；目前头像更换会触发，`context` 有 user_id
- 触发点：
  - `src/Assets.php`（run）

### asset.kinds

- 类型：filter
- 参数：kinds
- 时机：读取上传资源类型表时；`kinds` 是「类型 => 站内默认前缀」（默认 avatars / develops / recovery），插件可新增或改类型前缀
- 触发点：
  - `src/Assets.php`（filter）

### asset.stored

- 类型：run
- 参数：kind, file, context
- 时机：上传文件写入后；`file` 相对 `/assets/<kind>/`（恢复附件是「工单 id/文件名」），`context` 带来源信息（头像有 user_id / previous；恢复附件有 request_id / name）
- 触发点：
  - `src/Assets.php`（run）

### asset.url

- 类型：filter
- 参数：url, kind, path, context
- 时机：上传资源 URL 生成时（头像、应用图标 / 登录图标、账号恢复附件）；`url` 是拼好的最终地址，`kind` 是 `avatars` / `develops` / `recovery`，`path` 是相对 `/assets/<kind>/` 的路径，`context` 有 `base`（外域前缀，空串表示本站相对路径）。返回非 null 替换最终 URL
- 触发点：
  - `src/Assets.php`（filter）

### bot.action

- 类型：filter
- 参数：actions
- 时机：本站 BotKey 的动作清单组装完；插件可以注册、替换或移除动作
- 触发点：
  - `src/BotActions.php`（filter）

### bot.action.approval

- 类型：filter
- 参数：needs, action, key, input
- 时机：决定一次动作要不要走审批之前；返回 true 强制审批，false 直接执行（destructive 动作也会直接执行）
- 触发点：
  - `src/BotActions.php`（filter，2 处）

### bot.approval.decide

- 类型：run
- 参数：approval, approved
- 时机：用户批准或拒绝一条 BotKey 审批之后
- 触发点：
  - `src/BotApprovals.php`（run）

### bot.approval.ttl

- 类型：filter
- 参数：seconds, key, scope, action
- 时机：生成审批事件时；调整有效期，核心限制在 60–3600 秒
- 触发点：
  - `src/BotApprovals.php`（filter）

### bot.clients

- 类型：filter
- 参数：clients
- 时机：读取「OAuth 客户端 → 可签发平台」映射时；插件可以追加自己的客户端，不用改站点配置
- 触发点：
  - `src/BotScopes.php`（filter）

### bot.event

- 类型：run
- 参数：event
- 时机：BotKey 事件写入之后；`event` 是原始数组（不含原始密钥）
- 触发点：
  - `src/BotEvents.php`（run）

### bot.key.create

- 类型：filter
- 参数：plan, user, clientId
- 时机：创建 BotKey 之前；`plan` 含 name / platforms / expires_at / full_access，插件可收紧或抛异常拒绝，改完仍会被核心重新校验
- 触发点：
  - `src/BotKeys.php`（filter）

### bot.key.created

- 类型：run
- 参数：key, user
- 时机：BotKey 写入数据库之后；`key` 是数据库行（不含原始密钥），插件可以在这一步做通知或同步
- 触发点：
  - `src/BotKeys.php`（run）

### bot.key.deleted

- 类型：run
- 参数：key, userId
- 时机：已吊销 / 已过期的 BotKey 被删除之后；活动日志和审批记录仍然保留
- 触发点：
  - `src/BotKeys.php`（run）

### bot.key.revoked

- 类型：run
- 参数：key
- 时机：BotKey 被吊销之后
- 触发点：
  - `src/BotKeys.php`（run）

### bot.key.updated

- 类型：run
- 参数：key, before, userId
- 时机：BotKey 的名字 / 平台 / 权限改完之后；`before` 是改之前的 publicRow
- 触发点：
  - `src/BotKeys.php`（run）

### bot.resource.allowed

- 类型：filter
- 参数：allowed, key, resource, audience
- 时机：校验密钥能不能操作某个资源时；非 sites 的资源类型（项目 / 仓库 / 频道）用这个扩展
- 触发点：
  - `src/BotScopes.php`（filter）

### bot.resources

- 类型：filter
- 参数：items, audience, user, meta
- 时机：签发页组装某个平台的资源列表时；返回数组（可为空）就由插件接管，返回 null 才走站点配置的 provider
- 触发点：
  - `src/BotScopes.php`（filter）

### bot.scopes

- 类型：filter
- 参数：audiences
- 时机：BotKey 的 audience / scope 目录组装完；插件可以追加生态站点的 scope，或修改 label / risk
- 触发点：
  - `src/BotScopes.php`（filter）

### bot.verify

- 类型：filter
- 参数：result, key, client
- 时机：资源站校验 BotKey 的响应组装完、返回之前；插件可以改判（IP 段、风险级别）
- 触发点：
  - `controllers/BotApiController.php`（filter）

### brand.data

- 类型：filter
- 参数：data
- 时机：`Brand::all()` 首次加载 `config/brand.php` 之后；`data` 是完整品牌配置数组，返回数组替换；只过滤一次并缓存
- 触发点：
  - `src/Brand.php`（filter）

### error.page

- 类型：filter
- 参数：html, code, message, id
- 时机：独立报错页生成 HTML 之后、输出之前（`ErrorPage::show()` / 未捕获异常 / 致命错误）；`id` 只有 5xx 非调试模式才有。返回字符串替换整页 HTML
- 触发点：
  - `src/ErrorPage.php`（filter）

### gate.check

- 类型：filter
- 参数：allowed, ability, userId, context
- 时机：`Gate::userCan()` 算完组判定之后；插件可以改判（按 IP 段、按站点开关），返回布尔值覆盖结果
- 触发点：
  - `src/Gate.php`（filter）

### gate.groups

- 类型：filter
- 参数：groups, userId
- 时机：`Gate::userGroups()` 读完数据库组之后、判定权限之前；`groups` 是组名列表（匿名只有 `*`），插件可以按外部来源加减组（企业 SSO 映射、IP 段身份等），返回数组替换；非法组名会被忽略
- 触发点：
  - `src/Gate.php`（filter）

### http.headers

- 类型：filter
- 参数：headers, kind
- 时机：响应输出前；`kind` 是 `view` / `json` / `redirect`。返回 `名称 => 值` 数组，值再给数组就发多条同名头。只加头，不改状态码
- 触发点：
  - `src/Response.php`（filter）

### login.methods

- 类型：filter
- 参数：methods
- 时机：登录页组装登录方式时；插件返回条目注册自己的登录方式（id / label 成品文案 / url 入口 / logo 可选 / by 插件显示名），登录页渲染成独立选项，可被设为默认方式
- 触发点：
  - `src/LoginMethods.php`（filter）

### mobile.status

- 类型：filter
- 参数：sections, context（user_id / scopes / via / client_id / user_agent / ip）
- 时机：`GET /api/mobile/status` 汇总移动端状态时；插件返回以自己 slug 为 key 的 section（可带 poll_after）。每个回调单独 try/catch，某个插件报错只少它自己的 section；没有插件挂这个钩子也返回 ok + 空 sections
- 注意：只读、无副作用、JSON 可序列化。敏感 section 要用插件自己的 scope 判断 context.scopes（不能只靠基础 mobile.status）；总响应超过 64 KB 时从后往前丢 section 并带 truncated: true
- 触发点：
  - `src/MobileStatus.php`（filter）

### nomencode.cache.key

- 类型：filter
- 参数：key, text, context
- 时机：NomenCode 解析前；返回自定义缓存键，默认按指令表和正文哈希生成
- 触发点：
  - `src/NomenCode.php`（filter）

### nomencode.cache.ttl

- 类型：filter
- 参数：ttl, context
- 时机：NomenCode 解析前；返回缓存秒数，0 表示这次不缓存。`context` 是调用方传进来的上下文
- 触发点：
  - `src/NomenCode.php`（filter）

### nomencode.directives

- 类型：filter
- 参数：directives
- 时机：NomenCode 指令表组装时；返回 `name => ['bare' => bool, 'strip' => bool]` 或 name 列表，登记过的指令才会被解析
- 触发点：
  - `src/NomenCode.php`（filter）

### nomencode.functions

- 类型：filter
- 参数：functions
- 时机：NomenCode 函数表组装时；返回 `name => callable`，插件可以补原生 `{name:arg|arg}` 函数
- 触发点：
  - `src/NomenCode.php`（filter）

### nomencode.link

- 类型：filter
- 参数：url, target, context
- 时机：原生内部链接 `{link:目标}` 解析时；返回 URL 字符串，返回 null 表示没解析到（渲染成红链）
- 触发点：
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.key

- 类型：filter
- 参数：key, target, context
- 时机：内部链接解析缓存键；上下文会影响解析结果时把它加进键里
- 触发点：
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.ttl

- 类型：filter
- 参数：ttl, target, context
- 时机：内部链接解析缓存；返回秒数，0 表示这次不缓存
- 触发点：
  - `src/NomenCode.php`（filter）

### nomencode.parse

- 类型：filter
- 参数：parsed, context
- 时机：NomenCode 解析完成或命中缓存后；返回 `text` / `directives` 结构，可以改写结果
- 触发点：
  - `src/NomenCode.php`（filter）

### nomencode.render

- 类型：filter
- 参数：html, context
- 时机：NomenCode 渲染成 HTML 之后、返回之前；可以改整段结果
- 触发点：
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.key

- 类型：filter
- 参数：key, text, context
- 时机：NomenCode 渲染缓存键；上下文会影响输出时把它加进键里
- 触发点：
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.ttl

- 类型：filter
- 参数：ttl, context
- 时机：NomenCode 渲染缓存；返回秒数，0 表示这次不缓存
- 触发点：
  - `src/NomenCode.php`（filter）

### nomencode.tags

- 类型：filter
- 参数：tags
- 时机：NomenCode 标签表组装时；返回 `name => callable`，插件可以补原生 `{name}...{/name}` 标签
- 触发点：
  - `src/NomenCode.php`（filter）

### nomencode.template

- 类型：filter
- 参数：template, name, context
- 时机：展开 `{{名称|参数}}` 时取模板正文；参数是模板名和上下文，返回字符串作为正文源，返回 null 表示没有这个模板（保留原文）
- 触发点：
  - `src/NomenCode/Templates.php`（filter）

### nomencode.template.signature

- 类型：filter
- 参数：signature
- 时机：模板正文变化后让旧解析 / 渲染缓存失效；返回能代表当前模板版本的字符串
- 触发点：
  - `src/NomenCode.php`（filter）

### pages.admin.editor.extras

- 类型：filter
- 参数：html, page
- 时机：Pages 插件后台的 Markdown 编辑器下方，返回值原样输出，用来给编辑器加额外表单片段
- 注意：Pages 插件自己的钩子，核心不触发；没启用 Pages 就没有这个钩子。
- 触发点：Pages 插件 那边触发，源码在它自己的仓库里

### pages.content.before_save

- 类型：filter
- 参数：data, existing, isNew
- 时机：Pages 插件写库前，可改字段
- 触发点：Pages 插件 那边触发，源码在它自己的仓库里

### pages.content.deleted

- 类型：run
- 参数：pageId, page, userId
- 时机：Pages 插件删除前
- 触发点：Pages 插件 那边触发，源码在它自己的仓库里

### pages.content.saved

- 类型：run
- 参数：pageId, data, isNew, userId
- 时机：Pages 插件保存后
- 触发点：Pages 插件 那边触发，源码在它自己的仓库里

### permissions.changed

- 类型：run
- 参数：event, context
- 时机：权限规则 / 角色套用 / 自定义组 / 用户组归属变更落库之后；`event` 是 `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`，`context` 带 group、ability、allowed、label、user_id、actor_id 等对应字段；插件可据此清缓存或同步外部系统
- 触发点：
  - `src/Permissions.php`（run，8 处）

### plugin.disabled

- 类型：run
- 参数：slug, manifest
- 时机：插件停用完成、enabled 列表已写回之后；数据与设置都还在
- 触发点：
  - `src/PluginLifecycle.php`（run）

### plugin.enabled

- 类型：run
- 参数：slug, manifest, firstTime
- 时机：插件启用完成、enabled 列表已写回之后；`firstTime` 表示是不是第一次装
- 触发点：
  - `src/PluginLifecycle.php`（run）

### plugin.installed

- 类型：run
- 参数：slug, manifest
- 时机：插件第一次启用、install 回调跑完之后（`plugins enable`；不是每次请求）
- 触发点：
  - `src/PluginLifecycle.php`（run）

### plugin.settings.saved

- 类型：run
- 参数：slug, changed, before
- 时机：插件设置写入成功之后；`changed` 只含真正变了的键，`before` 是保存前的完整值
- 触发点：
  - `src/PluginSettings.php`（run）

### plugin.uninstalled

- 类型：run
- 参数：slug, purge
- 时机：插件卸载之后；`purge` 为 true 表示本站配置文件已被删除
- 触发点：
  - `src/PluginLifecycle.php`（run）

### plugin.upgraded

- 类型：run
- 参数：slug, from, to, manifest
- 时机：插件版本号变化、迁移和 upgrade 回调跑完之后（`plugins upgrade`）
- 触发点：
  - `src/PluginLifecycle.php`（run）

### recovery.review.pre

- 类型：filter
- 参数：screen, context
- 时机：管理员审核恢复工单时（通过 / 拒绝 / 重发链接）执行动作之前；`context` 有 action（`approve` / `reject` / `resend`）、request、user、admin_id、admin_username、note、ip、user_agent
- 触发点：
  - `controllers/AdminController.php`（filter）

### recovery.submit.pre

- 类型：filter
- 参数：screen, context
- 时机：恢复申诉写库、发通知之前；`context` 有 user_id、username、account_email、contact_email、description、birth_match / gender_match、attachments、ip、user_agent。block 会回到申诉页并保留已填内容
- 触发点：
  - `controllers/RecoveryController.php`（filter）

### response.html

- 类型：filter
- 参数：html, layout
- 时机：页面布局渲染完、`Url::filterHtml` 之后、输出之前；适合注入分析脚本、改全站链接这类整页处理
- 触发点：
  - `src/Response.php`（filter）

### response.json

- 类型：filter
- 参数：data, status, context
- 时机：`Response::json()` 编码输出前；所有走 Response 的 JSON 接口（含 /api/app/*、后台接口、上传响应、验证码）都会经过这里。`context` 是 method / path / ajax；返回非 null 替换响应数据，状态码不在这里改
- 触发点：
  - `src/Response.php`（filter）

### response.minify

- 类型：filter
- 参数：enabled, layout
- 时机：页面 HTML 输出前；返回 false 跳过标签之间空白和缩进的压缩，`pre` / `textarea` / `script` / `style` 里的内容不受影响
- 触发点：
  - `src/Response.php`（filter）

### response.redirect

- 类型：filter
- 参数：url, status, context
- 时机：`Response::redirect()` 发送 Location 头之前；`url` 已经过 `Url::to()`，`context` 是 method / path / ajax。返回非空字符串替换最终跳转地址
- 触发点：
  - `src/Response.php`（filter）

### robots.txt

- 类型：filter
- 参数：body
- 时机：`/robots.txt` 输出前；返回完整正文
- 触发点：
  - `public/index.php`（filter）

### schedule.budget

- 类型：filter
- 参数：budget
- 时机：`schedule run` 开始时；返回这次心跳允许占用的秒数，下限 5 秒
- 触发点：
  - `src/Schedule.php`（filter）

### schedule.enqueued

- 类型：run
- 参数：id, payload, dueAt, rowId
- 时机：`Schedule::soon()` 把任务写进队列表之后；`rowId` 是队列行 id
- 触发点：
  - `src/Schedule.php`（run）

### schedule.handlers

- 类型：filter
- 参数：handlers
- 时机：执行一次性队列任务前；返回 `id => callable(payload)`，只有登记过的任务才能用 `Schedule::soon()` 排进下一分钟
- 触发点：
  - `src/Schedule.php`（filter）

### schedule.run.after

- 类型：run
- 参数：lines
- 时机：`schedule run` 结束时；`lines` 是这次要打印的日志行
- 触发点：
  - `src/Schedule.php`（run）

### schedule.run.before

- 类型：run
- 参数：budget
- 时机：`schedule run` 开始、执行任何任务之前；`budget` 是这次的时间预算
- 触发点：
  - `src/Schedule.php`（run）

### schedule.task.after

- 类型：run
- 参数：id, source, status, error, seconds
- 时机：普通任务或队列任务执行后；`status` 是 `ok` / `skipped` / `error`
- 触发点：
  - `src/Schedule.php`（run，2 处）

### schedule.task.before

- 类型：run
- 参数：id, source, payload
- 时机：普通任务或队列任务执行前；`source` 是 `task` / `queue`，返回 false 跳过这次任务
- 触发点：
  - `src/Schedule.php`（run，2 处）

### schedule.tasks

- 类型：filter
- 参数：tasks
- 时机：定时任务清单组装时（`schedule run`、后台设置页）；返回条目注册插件自己的任务，id 用 `slug.name`，间隔写 `every`（秒）或 `daily_at`（HH:MM），`run` 是回调
- 触发点：
  - `src/Schedule.php`（filter）

### site.settings.get

- 类型：filter
- 参数：value, key, default
- 时机：`Settings::get()` 读取单个站点设置时；`value` 是数据库值或默认值，`key` 是设置名，`default` 是传入的默认值；返回非 null 替换结果
- 触发点：
  - `src/Settings.php`（filter）

### sitemap.xml

- 类型：filter
- 参数：xml
- 时机：`/sitemap.xml` 输出前；返回完整 XML
- 触发点：
  - `public/index.php`（filter）

### sudo.commands

- 类型：filter
- 参数：commands, actorId
- 时机：sudo 终端命令表组装时（后台终端、`php bin/nomen sudo`）；返回「命令名 => 表项」补自己的命令，表项的 `run` 是 `(Commander $shell, array $args, array $flags)`，`actorId` 是当前账号
- 触发点：
  - `src/Sudo/Commands.php`（filter）

### update.completed

- 类型：run
- 参数：from, to, info
- 时机：自动更新成功后的第一次正常站点请求（插件已按新代码启动）；更新进程内不会触发，一次更新只触发一次
- 触发点：
  - `src/AutoUpdate.php`（run）

### update.preflight

- 类型：filter
- 参数：reason, offer, current
- 时机：自动更新下载并校验完包、覆盖文件之前；返回非空字符串就中止这次更新（此时插件仍是旧代码，文件与数据库都完整，中止是安全的）
- 触发点：
  - `src/AutoUpdate.php`（filter）

### upload.allowed_mimes

- 类型：filter
- 参数：mimes, kind, context
- 时机：上传校验真实 MIME 之前（头像 kind=avatars、应用 / 登录图标 kind=develops、恢复附件 kind=recovery）；返回允许的 MIME 数组，空数组或非数组按默认处理
- 触发点：
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### upload.max_bytes

- 类型：filter
- 参数：bytes, kind, context
- 时机：上传文件大小上限校验之前；`bytes` 是默认 / 配置上限（头像与图标 2MB、恢复附件读 `config/recovery.php`），返回正整数覆盖；0 或非数字按默认处理
- 触发点：
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### view.data

- 类型：filter
- 参数：data, template, layout
- 时机：`Response::view()` 渲染模板之前；`data` 是模板变量数组，可增删改；返回值不是数组时按原始数据渲染
- 触发点：
  - `src/Response.php`（filter）

