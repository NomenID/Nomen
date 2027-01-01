# 钩子：账号停用与申诉

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`docs-internal/docmeta/hooks.json` 和代码里的 `Hooks::filter` / `Hooks::emit` 调用点

## 本组钩子

| 钩子 | 类型 | 参数 | 时机 |
|---|---|---|---|
| `account.appeal.admin_replied` | run | appealId, adminId, messageId, message | 管理员在工单里发送回复并提交之后 |
| `account.appeal.admin_reply.pre` | filter | screen, context | 管理员在工单里发送回复之前。`context` 有 appeal、user、admin_id、admin_username、message、ip、user_agent；block 会拒绝这次回复 |
| `account.appeal.approved` | run | appealId, userId, adminId, reply | 申诉通过、账号已恢复启用并提交之后 |
| `account.appeal.block.pre` | filter | screen, context | 管理员停止接受某个账号的申诉之前。`context` 有 user、admin_id、admin_username、reason、ip、user_agent；block 会拒绝标记 |
| `account.appeal.blocked` | run | userId, adminId, reason | 管理员停止接受某个账号的申诉之后；已有工单保持现状，管理员仍可处理 |
| `account.appeal.closed` | run | appealId, userId, adminId, reply | 工单被关闭并提交之后；关闭只结束工单，不恢复账号 |
| `account.appeal.limit` | filter | limit, userId, appealId | 计算某个工单当前这一轮的用户消息上限时；返回新的非负整数，0 表示不限。管理员回复会重置轮次，内部备注不重置 |
| `account.appeal.note_added` | run | appealId, adminId, messageId, note | 管理员添加内部备注之后；备注只给后台看，不计入用户轮次 |
| `account.appeal.rejected` | run | appealId, userId, adminId, reply | 申诉被拒绝并提交之后 |
| `account.appeal.replied` | run | appealId, userId, messageId, message | 用户在工单里回复写入并提交之后 |
| `account.appeal.reply.pre` | filter | screen, context | 停用用户在工单里继续回复之前。`context` 有 user、appeal、message、limit、used、ip、user_agent；block 会拒绝这次回复 |
| `account.appeal.review.pre` | filter | screen, context | 管理员通过 / 拒绝 / 关闭申诉之前。`context` 有 action（`approve` / `reject` / `close`）、appeal、user、admin_id、admin_username、reply、ip、user_agent；block 会中止本次处理，工单保持 pending |
| `account.appeal.submit.pre` | filter | screen, context | 停用账号提交第一条申诉之前。`context` 有 user、message、ip、user_agent；block 会拒绝这次提交，不产生工单 |
| `account.appeal.submitted` | run | appealId, userId, unid | 申诉工单写入并提交之后 |
| `account.appeal.unblocked` | run | userId, adminId | 管理员重新接受某个账号的申诉之后 |
| `account.disable.pre` | filter | screen, context | 停用账号写库之前（后台停用按钮）。`screen` 是 `decision`（`allow` / `block` / `degraded`）/ `message` / `payload`；`context` 有 user（id / unid / username / email / role / status）、admin_id、admin_username、reason、note、source、ip、user_agent。block 会中止停用并返回 422 |
| `account.disabled` | run | userId, adminId, reason, note, source | 账号停用状态写入之后；`source` 目前是 `admin` |
| `account.enable.pre` | filter | screen, context | 启用账号写库之前（后台启用、申诉通过）。`context` 有 user、admin_id、admin_username、source（`admin` / `appeal`）、ip、user_agent；block 会中止启用，申诉通过时整笔事务回滚 |
| `account.enabled` | run | userId, adminId, source | 账号恢复启用之后；`source` 是 `admin` 或 `appeal`；申诉通过时等事务提交后才触发 |

## 触发点

### account.appeal.admin_replied

- 类型：run
- 参数：appealId, adminId, messageId, message
- 时机：管理员在工单里发送回复并提交之后
- 触发点：
  - `src/AccountAppeal.php`（run）

### account.appeal.admin_reply.pre

- 类型：filter
- 参数：screen, context
- 时机：管理员在工单里发送回复之前。`context` 有 appeal、user、admin_id、admin_username、message、ip、user_agent；block 会拒绝这次回复
- 触发点：
  - `src/AccountAppeal.php`（filter）

### account.appeal.approved

- 类型：run
- 参数：appealId, userId, adminId, reply
- 时机：申诉通过、账号已恢复启用并提交之后
- 触发点：
  - `src/AccountAppeal.php`（run）

### account.appeal.block.pre

- 类型：filter
- 参数：screen, context
- 时机：管理员停止接受某个账号的申诉之前。`context` 有 user、admin_id、admin_username、reason、ip、user_agent；block 会拒绝标记
- 触发点：
  - `src/AccountAppeal.php`（filter）

### account.appeal.blocked

- 类型：run
- 参数：userId, adminId, reason
- 时机：管理员停止接受某个账号的申诉之后；已有工单保持现状，管理员仍可处理
- 触发点：
  - `src/AccountAppeal.php`（run）

### account.appeal.closed

- 类型：run
- 参数：appealId, userId, adminId, reply
- 时机：工单被关闭并提交之后；关闭只结束工单，不恢复账号
- 触发点：
  - `src/AccountAppeal.php`（run）

### account.appeal.limit

- 类型：filter
- 参数：limit, userId, appealId
- 时机：计算某个工单当前这一轮的用户消息上限时；返回新的非负整数，0 表示不限。管理员回复会重置轮次，内部备注不重置
- 触发点：
  - `src/AccountAppeal.php`（filter）

### account.appeal.note_added

- 类型：run
- 参数：appealId, adminId, messageId, note
- 时机：管理员添加内部备注之后；备注只给后台看，不计入用户轮次
- 触发点：
  - `src/AccountAppeal.php`（run）

### account.appeal.rejected

- 类型：run
- 参数：appealId, userId, adminId, reply
- 时机：申诉被拒绝并提交之后
- 触发点：
  - `src/AccountAppeal.php`（run）

### account.appeal.replied

- 类型：run
- 参数：appealId, userId, messageId, message
- 时机：用户在工单里回复写入并提交之后
- 触发点：
  - `src/AccountAppeal.php`（run）

### account.appeal.reply.pre

- 类型：filter
- 参数：screen, context
- 时机：停用用户在工单里继续回复之前。`context` 有 user、appeal、message、limit、used、ip、user_agent；block 会拒绝这次回复
- 触发点：
  - `src/AccountAppeal.php`（filter）

### account.appeal.review.pre

- 类型：filter
- 参数：screen, context
- 时机：管理员通过 / 拒绝 / 关闭申诉之前。`context` 有 action（`approve` / `reject` / `close`）、appeal、user、admin_id、admin_username、reply、ip、user_agent；block 会中止本次处理，工单保持 pending
- 触发点：
  - `src/AccountAppeal.php`（filter，2 处）

### account.appeal.submit.pre

- 类型：filter
- 参数：screen, context
- 时机：停用账号提交第一条申诉之前。`context` 有 user、message、ip、user_agent；block 会拒绝这次提交，不产生工单
- 触发点：
  - `src/AccountAppeal.php`（filter）

### account.appeal.submitted

- 类型：run
- 参数：appealId, userId, unid
- 时机：申诉工单写入并提交之后
- 触发点：
  - `src/AccountAppeal.php`（run）

### account.appeal.unblocked

- 类型：run
- 参数：userId, adminId
- 时机：管理员重新接受某个账号的申诉之后
- 触发点：
  - `src/AccountAppeal.php`（run）

### account.disable.pre

- 类型：filter
- 参数：screen, context
- 时机：停用账号写库之前（后台停用按钮）。`screen` 是 `decision`（`allow` / `block` / `degraded`）/ `message` / `payload`；`context` 有 user（id / unid / username / email / role / status）、admin_id、admin_username、reason、note、source、ip、user_agent。block 会中止停用并返回 422
- 触发点：
  - `src/AccountStatus.php`（filter）

### account.disabled

- 类型：run
- 参数：userId, adminId, reason, note, source
- 时机：账号停用状态写入之后；`source` 目前是 `admin`
- 触发点：
  - `src/AccountStatus.php`（run）

### account.enable.pre

- 类型：filter
- 参数：screen, context
- 时机：启用账号写库之前（后台启用、申诉通过）。`context` 有 user、admin_id、admin_username、source（`admin` / `appeal`）、ip、user_agent；block 会中止启用，申诉通过时整笔事务回滚
- 触发点：
  - `src/AccountStatus.php`（filter）

### account.enabled

- 类型：run
- 参数：userId, adminId, source
- 时机：账号恢复启用之后；`source` 是 `admin` 或 `appeal`；申诉通过时等事务提交后才触发
- 触发点：
  - `src/AccountAppeal.php`（run）
  - `src/AccountStatus.php`（run）

