# 钩子：登录与账号

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`docs-internal/docmeta/hooks.json` 和代码里的 `Hooks::filter` / `Hooks::emit` 调用点

## 本组钩子

| 钩子 | 类型 | 参数 | 时机 |
|---|---|---|---|
| `auth.2fa.factors` | filter | factors, userId, firstFactor | 两步验证页和登录判定读取可用第二因素时；`factors` 是核心方式表，`firstFactor` 是已经通过的第一因素。插件可以追加自己的方式，追加项带 `redirect` 时由该地址接手确认，完成后调用 `TwoFactorController::completeSecondFactorFromPlugin()` |
| `auth.human_check` | filter | check, context | 登录 / 注册页渲染和提交时的人机验证；`check` 是 `required`（要不要验证码）/ `verified`（是否已经通过），`context` 有 page（login / register）、stage（render / verify）、identifier、ip、user_agent。插件可以用 PoW 等方案替代核心算术验证码：`verified=true` 时不再要求验证码，`required=false` 时连输入框都不显示 |
| `auth.login.accounts` | filter | accounts, identifier | 登录解析出候选账号之后、密码 / 验证码 / 临时密钥校验之前；`accounts` 只带公开字段（id / username / display_name / email / avatar / status / role / 邮箱验证与 2FA 状态 / locale / skin / as_primary，故意不给 password_hash）。插件可按 id 删掉或重排候选，未知 id 和重复 id 会被忽略，核心按原行回填 |
| `auth.login.addresses` | filter | options, userId, context | 用户名登录需要用户从多个已绑定邮箱里选收信地址时；`options` 只有 id / 打码地址 / is_primary，`context` 有 is_ajax。返回数组替换候选列表 |
| `auth.login.candidates` | filter | options, accounts, context | 邮箱命中多个账号、渲染「请选择账号」候选时；`options` 是下发给前端的 id / username / display_name / avatar / as_primary，`accounts` 是原始候选（不含哈希），`context` 有 identifier / is_ajax。返回数组替换候选列表 |
| `auth.login.failed` | run | message, userId, context | 统一登录失败出口（活动日志写完之后）；`context` 带 method、identifier、ip、is_ajax，风险筛查拒绝时还有 decision |
| `auth.login.pre` | filter | screen, context | 带凭据的登录入口在验证凭据 / 建立会话之前（密码、邮箱验证码、第三方登录）。`screen` 是 `decision`（`allow` / `block` / `challenge` / `degraded`）/ `message` / `payload`，`context` 有 method、identifier、accounts（只有 id / username / email）、ip、user_agent、is_ajax。`challenge` 会让下一次尝试要求图片验证码；插件拿不到密码，也不能替用户免验证通过 |
| `auth.notice` | filter | html | 登录 / 注册页头部下方；返回值原样输出，PHP 与 Vue 两条渲染都生效 |
| `auth.page` | run | page, context | 登录 / 注册 / 临时密钥页渲染前；`page` 是 `login` / `register` / `fast-pass`，插件可以在这一步设置设备 cookie、预置挑战状态 |
| `auth.register.pre` | filter | screen, context | 核心注册页和第三方建号写库之前；`screen` 形状同 `auth.login.pre`，`context` 有 username、email、ip、user_agent、data |
| `registration.countries` | filter | countries | 注册页渲染、按 IP 预填国家、提交校验之前；`countries` 是 `国家码 => {zh, en, local}` 的对照表。插件可以删掉不支持的国家，或把条目的 `available` 设为 `false` 让它显示为不可选；服务端提交按同一份名单拒绝 |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | 头像更换并写入数据库之后；两个文件名都不带 `/assets/avatars/` 前缀 |
| `user.delete.pre` | filter | screen, context | 删号写活动日志和删数据之前（后台删号、sudo `user delete`、未激活账号自助注销都走这里）；`screen` 形状同密码 / 恢复安全钩子（allow / block / degraded，block 时 message 作为失败原因），`context` 有 user_id、username、email、actor_id、actor_username、source（admin / self）。block 会中止删除 |
| `user.deleted` | run | userId, username, email | 注销未验证账号、删库之前；拿到的是删前的快照 |
| `user.email.changed` | run | userId, oldEmail, newEmail | 首选邮箱切换成功之后 |
| `user.login.succeeded` | run | userId, username | 会话建立之后 |
| `user.logout` | run | userId, username | 清会话之前 |
| `user.password.change.pre` | filter | screen, context | 密码写入新哈希之前（设置页改密、恢复流程改密、邮箱验证码重置、管理员重置）。`screen` 是 `decision`（`allow` / `block` / `degraded`）/ `message` / `payload`；`context` 有 user_id、username、source（`settings` / `recovery` / `email_code` / `admin`）、new_password（明文新密码）、ip、user_agent，管理员重置时还有 admin_id / admin_username。block 会中止写入并返回失败响应 |
| `user.password.changed` | run | userId, source | 密码写入新哈希之后；`source` 是 `settings`（设置页改密）/ `recovery`（恢复流程）/ `email_code`（邮箱验证码重置） |
| `user.profile.changed` | run | userId, profile, before | 个人资料（显示名 / 简介）保存之后；`profile` 是新值，`before` 是旧值 |
| `user.registered` | run | userId, username, email（可能为 null） | 注册成功、邮箱记录同步之后 |

## 触发点

### auth.2fa.factors

- 类型：filter
- 参数：factors, userId, firstFactor
- 时机：两步验证页和登录判定读取可用第二因素时；`factors` 是核心方式表，`firstFactor` 是已经通过的第一因素。插件可以追加自己的方式，追加项带 `redirect` 时由该地址接手确认，完成后调用 `TwoFactorController::completeSecondFactorFromPlugin()`
- 触发点：
  - `controllers/TwoFactorController.php`（filter）

### auth.human_check

- 类型：filter
- 参数：check, context
- 时机：登录 / 注册页渲染和提交时的人机验证；`check` 是 `required`（要不要验证码）/ `verified`（是否已经通过），`context` 有 page（login / register）、stage（render / verify）、identifier、ip、user_agent。插件可以用 PoW 等方案替代核心算术验证码：`verified=true` 时不再要求验证码，`required=false` 时连输入框都不显示
- 触发点：
  - `controllers/AuthController.php`（filter）

### auth.login.accounts

- 类型：filter
- 参数：accounts, identifier
- 时机：登录解析出候选账号之后、密码 / 验证码 / 临时密钥校验之前；`accounts` 只带公开字段（id / username / display_name / email / avatar / status / role / 邮箱验证与 2FA 状态 / locale / skin / as_primary，故意不给 password_hash）。插件可按 id 删掉或重排候选，未知 id 和重复 id 会被忽略，核心按原行回填
- 触发点：
  - `controllers/AuthController.php`（filter）

### auth.login.addresses

- 类型：filter
- 参数：options, userId, context
- 时机：用户名登录需要用户从多个已绑定邮箱里选收信地址时；`options` 只有 id / 打码地址 / is_primary，`context` 有 is_ajax。返回数组替换候选列表
- 触发点：
  - `controllers/AuthController.php`（filter）

### auth.login.candidates

- 类型：filter
- 参数：options, accounts, context
- 时机：邮箱命中多个账号、渲染「请选择账号」候选时；`options` 是下发给前端的 id / username / display_name / avatar / as_primary，`accounts` 是原始候选（不含哈希），`context` 有 identifier / is_ajax。返回数组替换候选列表
- 触发点：
  - `controllers/AuthController.php`（filter）

### auth.login.failed

- 类型：run
- 参数：message, userId, context
- 时机：统一登录失败出口（活动日志写完之后）；`context` 带 method、identifier、ip、is_ajax，风险筛查拒绝时还有 decision
- 触发点：
  - `controllers/AuthController.php`（run）

### auth.login.pre

- 类型：filter
- 参数：screen, context
- 时机：带凭据的登录入口在验证凭据 / 建立会话之前（密码、邮箱验证码、第三方登录）。`screen` 是 `decision`（`allow` / `block` / `challenge` / `degraded`）/ `message` / `payload`，`context` 有 method、identifier、accounts（只有 id / username / email）、ip、user_agent、is_ajax。`challenge` 会让下一次尝试要求图片验证码；插件拿不到密码，也不能替用户免验证通过
- 触发点：
  - `controllers/AuthController.php`（filter）

### auth.notice

- 类型：filter
- 参数：html
- 时机：登录 / 注册页头部下方；返回值原样输出，PHP 与 Vue 两条渲染都生效
- 触发点：
  - `templates/login.php`（filter）
  - `templates/register.php`（filter）

### auth.page

- 类型：run
- 参数：page, context
- 时机：登录 / 注册 / 临时密钥页渲染前；`page` 是 `login` / `register` / `fast-pass`，插件可以在这一步设置设备 cookie、预置挑战状态
- 触发点：
  - `controllers/AuthController.php`（run，3 处）

### auth.register.pre

- 类型：filter
- 参数：screen, context
- 时机：核心注册页和第三方建号写库之前；`screen` 形状同 `auth.login.pre`，`context` 有 username、email、ip、user_agent、data
- 触发点：
  - `controllers/AuthController.php`（filter）

### registration.countries

- 类型：filter
- 参数：countries
- 时机：注册页渲染、按 IP 预填国家、提交校验之前；`countries` 是 `国家码 => {zh, en, local}` 的对照表。插件可以删掉不支持的国家，或把条目的 `available` 设为 `false` 让它显示为不可选；服务端提交按同一份名单拒绝
- 触发点：
  - `src/FamilyHelper.php`（filter）

### user.avatar.changed

- 类型：run
- 参数：userId, oldAvatar, newAvatar
- 时机：头像更换并写入数据库之后；两个文件名都不带 `/assets/avatars/` 前缀
- 触发点：
  - `controllers/DashboardController.php`（run）

### user.delete.pre

- 类型：filter
- 参数：screen, context
- 时机：删号写活动日志和删数据之前（后台删号、sudo `user delete`、未激活账号自助注销都走这里）；`screen` 形状同密码 / 恢复安全钩子（allow / block / degraded，block 时 message 作为失败原因），`context` 有 user_id、username、email、actor_id、actor_username、source（admin / self）。block 会中止删除
- 触发点：
  - `src/UserDeletion.php`（filter）
  - `controllers/ActivationController.php`（filter）

### user.deleted

- 类型：run
- 参数：userId, username, email
- 时机：注销未验证账号、删库之前；拿到的是删前的快照
- 触发点：
  - `src/UserDeletion.php`（run）
  - `controllers/ActivationController.php`（run）

### user.email.changed

- 类型：run
- 参数：userId, oldEmail, newEmail
- 时机：首选邮箱切换成功之后
- 触发点：
  - `controllers/DashboardController.php`（run）

### user.login.succeeded

- 类型：run
- 参数：userId, username
- 时机：会话建立之后
- 触发点：
  - `controllers/AuthController.php`（run）

### user.logout

- 类型：run
- 参数：userId, username
- 时机：清会话之前
- 触发点：
  - `controllers/AuthController.php`（run）

### user.password.change.pre

- 类型：filter
- 参数：screen, context
- 时机：密码写入新哈希之前（设置页改密、恢复流程改密、邮箱验证码重置、管理员重置）。`screen` 是 `decision`（`allow` / `block` / `degraded`）/ `message` / `payload`；`context` 有 user_id、username、source（`settings` / `recovery` / `email_code` / `admin`）、new_password（明文新密码）、ip、user_agent，管理员重置时还有 admin_id / admin_username。block 会中止写入并返回失败响应
- 触发点：
  - `controllers/AdminController.php`（filter）
  - `controllers/DashboardController.php`（filter，2 处）

### user.password.changed

- 类型：run
- 参数：userId, source
- 时机：密码写入新哈希之后；`source` 是 `settings`（设置页改密）/ `recovery`（恢复流程）/ `email_code`（邮箱验证码重置）
- 触发点：
  - `controllers/AdminController.php`（run）
  - `controllers/DashboardController.php`（run，2 处）

### user.profile.changed

- 类型：run
- 参数：userId, profile, before
- 时机：个人资料（显示名 / 简介）保存之后；`profile` 是新值，`before` 是旧值
- 触发点：
  - `controllers/DashboardController.php`（run）

### user.registered

- 类型：run
- 参数：userId, username, email（可能为 null）
- 时机：注册成功、邮箱记录同步之后
- 触发点：
  - `controllers/AuthController.php`（run，2 处）
  - `controllers/IdentityController.php`（run）

