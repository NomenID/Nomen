# 钩子：后台

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`docs-internal/docmeta/hooks.json` 和代码里的 `Hooks::filter` / `Hooks::emit` 调用点

## 本组钩子

| 钩子 | 类型 | 参数 | 时机 |
|---|---|---|---|
| `admin.appeals.data` | filter | data, admin | 申诉列表整包数据返回前 |
| `admin.appeals.rows` | filter | rows | 申诉列表返回前；每条工单带 messages（含内部备注）和 message_limit / user_message_count |
| `admin.apps.detail` | filter | app, clientId | 应用详情返回前 |
| `admin.apps.list` | filter | apps | 应用列表返回前 |
| `admin.dashboard.cards` | filter | cards, stats | 概览页统计卡 |
| `admin.dashboard.data` | filter | data, admin | 概览页整包数据返回前 |
| `admin.dashboard.news` | filter | items, context | 概览页新闻卡 |
| `admin.dashboard.online` | filter | online | 概览页在线用户 |
| `admin.dashboard.recent_logs` | filter | rows | 概览页最近活动 |
| `admin.dashboard.site` | filter | site | 概览页站点信息块 |
| `admin.dashboard.stats` | filter | stats, context | 概览页统计数字组装完（context.today 是站点时区的今天 00:00 UTC） |
| `admin.logs.rows` | filter | rows | 活动日志列表返回前 |
| `admin.menu.items` | filter | items | 后台侧栏菜单组装完 |
| `admin.mounts.list` | filter | mounts | 挂载点列表返回前 |
| `admin.permissions.grid` | filter | grid | 后台「权限」页的矩阵数据组装完；返回的数组直接作为接口响应 |
| `admin.plugin.page.body` | filter | html, slug, page, tab | 插件后台页面输出前 |
| `admin.recovery.detail` | filter | payload, request, user | 恢复工单详情返回前 |
| `admin.settings.data` | filter | payload | 站点设置页数据 |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | 站点设置保存后 |
| `admin.shell.props` | filter | props, adminId | 后台 SPA 首屏数据 |
| `admin.site_health.tests` | filter | tests, context | 站点健康测试列表 |
| `admin.user.created` | run | userId, adminId | 管理员在后台直接创建账户之后 |
| `admin.user.detail` | filter | payload, userId, user, admin | 用户详情返回前 |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | 后台改完某用户的组之后；`groups` 是新的组名列表，`oldGroups` 是改之前的 |
| `admin.user.role_changed` | run | userId, role, adminId | 管理员授予/撤销管理员之后 |
| `admin.user.status_changed` | run | userId, status, adminId | 管理员启用/禁用账户之后 |
| `admin.users.data` | filter | data, admin | 用户列表整包数据返回前 |
| `admin.users.filters` | filter | filters, context | 用户列表筛选器选项 |
| `admin.users.query` | filter | query, admin | 用户列表查询前（select / from / where / params / order / limit / offset） |
| `admin.users.rows` | filter | rows | 用户列表返回前 |
| `admin.users.sorts` | filter | sorts, context | 用户列表排序项 |

## 触发点

### admin.appeals.data

- 类型：filter
- 参数：data, admin
- 时机：申诉列表整包数据返回前
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.appeals.rows

- 类型：filter
- 参数：rows
- 时机：申诉列表返回前；每条工单带 messages（含内部备注）和 message_limit / user_message_count
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.apps.detail

- 类型：filter
- 参数：app, clientId
- 时机：应用详情返回前
- 触发点：
  - `controllers/AdminAppsController.php`（filter）

### admin.apps.list

- 类型：filter
- 参数：apps
- 时机：应用列表返回前
- 触发点：
  - `controllers/AdminAppsController.php`（filter）

### admin.dashboard.cards

- 类型：filter
- 参数：cards, stats
- 时机：概览页统计卡
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.dashboard.data

- 类型：filter
- 参数：data, admin
- 时机：概览页整包数据返回前
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.dashboard.news

- 类型：filter
- 参数：items, context
- 时机：概览页新闻卡
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.dashboard.online

- 类型：filter
- 参数：online
- 时机：概览页在线用户
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.dashboard.recent_logs

- 类型：filter
- 参数：rows
- 时机：概览页最近活动
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.dashboard.site

- 类型：filter
- 参数：site
- 时机：概览页站点信息块
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.dashboard.stats

- 类型：filter
- 参数：stats, context
- 时机：概览页统计数字组装完（context.today 是站点时区的今天 00:00 UTC）
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.logs.rows

- 类型：filter
- 参数：rows
- 时机：活动日志列表返回前
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.menu.items

- 类型：filter
- 参数：items
- 时机：后台侧栏菜单组装完
- 触发点：
  - `src/Admin.php`（filter）

### admin.mounts.list

- 类型：filter
- 参数：mounts
- 时机：挂载点列表返回前
- 触发点：
  - `controllers/AdminMountsController.php`（filter）

### admin.permissions.grid

- 类型：filter
- 参数：grid
- 时机：后台「权限」页的矩阵数据组装完；返回的数组直接作为接口响应
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.plugin.page.body

- 类型：filter
- 参数：html, slug, page, tab
- 时机：插件后台页面输出前
- 触发点：
  - `src/Admin.php`（filter）

### admin.recovery.detail

- 类型：filter
- 参数：payload, request, user
- 时机：恢复工单详情返回前
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.settings.data

- 类型：filter
- 参数：payload
- 时机：站点设置页数据
- 触发点：
  - `controllers/AdminSettingsController.php`（filter）

### admin.settings.saved

- 类型：run
- 参数：policy, backend, adminId, apiEnabled
- 时机：站点设置保存后
- 触发点：
  - `controllers/AdminSettingsController.php`（run）

### admin.shell.props

- 类型：filter
- 参数：props, adminId
- 时机：后台 SPA 首屏数据
- 触发点：
  - `src/AdminShell.php`（filter）

### admin.site_health.tests

- 类型：filter
- 参数：tests, context
- 时机：站点健康测试列表
- 触发点：
  - `src/SiteHealth.php`（filter）

### admin.user.created

- 类型：run
- 参数：userId, adminId
- 时机：管理员在后台直接创建账户之后
- 触发点：
  - `controllers/AdminController.php`（run）

### admin.user.detail

- 类型：filter
- 参数：payload, userId, user, admin
- 时机：用户详情返回前
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.user.groups_changed

- 类型：run
- 参数：userId, groups, oldGroups, actorId
- 时机：后台改完某用户的组之后；`groups` 是新的组名列表，`oldGroups` 是改之前的
- 触发点：
  - `controllers/AdminController.php`（run）

### admin.user.role_changed

- 类型：run
- 参数：userId, role, adminId
- 时机：管理员授予/撤销管理员之后
- 触发点：
  - `src/Sudo/Commands.php`（run）
  - `controllers/AdminController.php`（run）

### admin.user.status_changed

- 类型：run
- 参数：userId, status, adminId
- 时机：管理员启用/禁用账户之后
- 触发点：
  - `src/Sudo/Commands.php`（run）
  - `controllers/AdminController.php`（run，2 处）

### admin.users.data

- 类型：filter
- 参数：data, admin
- 时机：用户列表整包数据返回前
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.users.filters

- 类型：filter
- 参数：filters, context
- 时机：用户列表筛选器选项
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.users.query

- 类型：filter
- 参数：query, admin
- 时机：用户列表查询前（select / from / where / params / order / limit / offset）
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.users.rows

- 类型：filter
- 参数：rows
- 时机：用户列表返回前
- 触发点：
  - `controllers/AdminController.php`（filter）

### admin.users.sorts

- 类型：filter
- 参数：sorts, context
- 时机：用户列表排序项
- 触发点：
  - `controllers/AdminController.php`（filter）

