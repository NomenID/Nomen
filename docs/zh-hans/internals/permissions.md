<h1>权限模型</h1>

Nomen 里「谁能做什么」是一套**组 + 能力**体系，判定只问能力，不问角色。搞混了很容易以为「登录了就能看」或者「管理员页面插件也能随便碰」。

三个参考系统各取一点：能力判定学 WordPress（`current_user_can`），组叠加学 MediaWiki（`$wgGroupPermissions`），插件声明学 Flarum（扩展自己注册 ability）。

## 三层结构

| 层 | 存在哪 | 谁改 |
| --- | --- | --- |
| 能力 ability | 代码里注册，如 `users.manage` | 核心与插件 |
| 组 group | 内置组在 `config/permissions.php` 声明，后台新建的组存 `permission_groups`；规则覆盖写 `group_rules` 表 | 站长 |
| 谁的组 | `user_groups` 表 | 后台用户详情页 / CLI |

一个用户可以同时在多个组，能力取并集。默认组见 `config/permissions.php`：

- `*`：隐式组，所有请求者（含未登录）。别往这里放敏感能力。
- `user`：隐式组，已登录且状态正常的账号自动在内。
- `administrator`：管理员，默认 `*`（全部能力，包括插件将来注册的）。

`users.role` 还在，但只作兼容快照：判定以组为准，`role = 'admin'` 在没跑迁移的旧库上视同在 `administrator` 组。`user:promote` / `user:demote`、后台「授予管理员」都会两边一起改。

## 判定

```php
Gate::can('users.manage');                  // 当前会话
Gate::can('pages.edit', $page);             // 带上下文，走插件注册的 checker
Gate::allows('logs.view');                  // 模板友好别名
Gate::userCan($userId, 'logs.view');        // 指定用户（OAuth 令牌、CLI、后台）
Gate::userCanAny($userId, ['users.view', 'users.manage']); // 任一能力通过即可
```

规则如下，按顺序：

1. 用户的所有组求并集；**任一组显式 deny 该能力就拒绝**，否则任一组 allow 就通过。
1. 没有任何组提到这个能力 → 默认拒绝。
1. 注册了 checker 的能力，组判定通过后还要过 checker（「这条记录是不是我的」）。
1. `gate.check` 过滤钩子最后再给插件一票。

判定结果按请求缓存、不进 session：**改组或改规则，当前会话立刻生效**，不用重新登录。

## 查看与隐私

查看也算权限，读和写分开：

| 能力 | 看到 / 能做什么 |
| --- | --- |
| `users.view` | 用户列表和基础资料 |
| `users.view.private` | 邮箱、生日、国家/地区、性别、登录 / 活跃 IP，以及登录方式、授权应用、恢复记录、家庭关系 |
| `users.manage` | 建号、启停、重置密码、投递开关、两步验证策略 |
| `users.groups` | 改用户的组和 administrator 身份 |
| `permissions.manage` | 看和改权限网格、自定义组 |

用户列表和详情要 `users.view`、`users.manage` 或 `users.groups` 之一；没有 `users.view.private` 时，服务端直接把隐私字段去掉，邮箱搜索也不可用。日志仍单独要 `logs.view`，概览页的日志、在线用户、站点健康、Redis 和统计卡也按各自能力显示。

## 路由中间件

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);                 // 登录就行
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);       // 旧写法，等价 can:admin.access
```

没有中间件的路由是公开的，匿名可访问。中间件名写错会 500，不会默认放行。`can:pages.view|pages.manage` 表示任一能力通过即可。

后台自己的接口按能力拆开了：用户列表和详情要 `users.view`、`users.manage` 或 `users.groups`，日志页要 `logs.view`，设置页要 `settings.manage`，权限页要 `permissions.manage`……外壳 `/admin` 只需要 `admin.access`。`administrator` 组是 `*`，所以管理员看到的东西和以前一样。

## 站点 API

`Api::action/list/meta/prop` 的第三个参数：

| access | 谁 |
| --- | --- |
| `public` | 匿名可读 |
| `admin` | `admin.access`：管理员会话，或**管理员**的 OAuth Bearer 令牌 |
| 能力名，如 `users.manage` | 会话或令牌对应用户拥有该能力 |

写错 access 名会 500，不会默认放行。

## OAuth / OIDC 的 scope

| scope | 给什么 |
| --- | --- |
| `openid` | `sub`（应用级编号） |
| `profile` | 昵称、头像 |
| `email` | 已验证的邮箱 |

**scope 是给应用看的，不是给用户看的权限**，和这套能力体系是两个正交维度。用户确认页上看到的就是这几项；「用户能不能改密码」这类不归 scope 管。

`sub` 按应用生成（`user_app_subjects`），所以同一个用户在不同应用里是不同的身份——应用之间无法用它串号。

## 插件：声明能力，别自己判管理员

插件注册自己的能力（`boot()` 里调）：

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',            // 词典键，后台网格里显示
    'description' => 'Create and edit documentation pages',
]);

// 带归属判定的能力：组授权通过后，还要过这个闭包
Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

「只能操作自己的内容」用现成的 `Permissions::owns()`，不用自己写闭包。它按字段比对资源作者，也能给有管理权的人放行：

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

第二个参数填了管理权能力名后，持有它的人编辑别人的内容也放行；不填就只认作者本人。`owns()` 既接受数组也接受对象。

然后：

```php
Gate::can('pages.edit', $page)   // false：不是作者
```

后台「权限」页会自动出现这一列，站长勾给哪个组就哪个组能用——**插件不用改核心，也不用在后台加开关**。

插件自己的资源仍然要自己校验归属。`Gate` 给的是「能不能碰这类东西」，不是「这条是不是你的」——后者要么用 checker，要么在查询里 `WHERE user_id = :me`：

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    // 不是自己的：给 404 而不是 403，别让人试探出「这条存在」
    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**越权最常见的写法**是先取 id 再删，不校验归属。上面这段的重点是 `$row['user_id'] !== $userId` 那一句。

插件接权限体系的入口：

- 后台页写 `ability`（清单 `adminPages.<slug>.ability` 或 `Admin::page()['ability']`）；菜单、接口路由和控制器都按它拦。
- 特殊页的 `access` 可以写 `can:bookmarks.manage`（或 `can:a|b`），不用自己写登录和管理员判断。
- 代码里用 `Gate::canAny()` / `Gate::userCanAny()` 判「任一能力」，用 `Permissions::canManageTarget()` / `canGrantGroup()` 判操作边界。
- `gate.groups` 过滤钩子在判定前给用户加减组（SSO 映射、外部目录）；`permissions.changed` 在规则、角色、自定义组和成员归属变更后触发，用来清缓存或同步外部系统。
- 自定义组和规则可以用后台接口，也可以调 `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()`（传当前操作者 id，校验和后台一致）。

## 预设角色

站长不用一格格勾能力。`config/permissions.php` 的 `roles` 段把常用组合起个名（如 `moderator` = 管用户 + 审恢复 + 看日志），后台「权限」页选组 + 选角色一键套用。

套用就是把角色的能力逐条写成该组的 allow 规则，**只加不删**——套完还能单独改某条。它走和网格同一套校验：隐式组和 superadmin 组不适用，受保护能力仍要 sudo 权限才能给。改角色定义只影响下次套用，不会回头改已经套过的组。

## 自定义组

后台「权限」页可以新建、改名、删除自定义组（存在 `permission_groups`）；内置组仍写在配置里。只有空组能删，内置组和 `superadmin` 不能删；规则照常写 `group_rules`。

## 委托边界

管理员不是天然的权限管理员；每个动作都要能力和范围同时满足：

- 改权限网格要 `permissions.manage`。授权只能授自己已有的能力（通配会展开到当前已注册能力逐一检查），也不能改能力超出自己的组的规则；受保护能力仍只认 `sudo.access`。
- 改组要 `users.groups`。只能加自己能覆盖的组，不能改能力比自己高的账号（超级管理员除外），不能改自己的组；最后一名 root 不能被撤。
- 修改账号（重置密码、两步验证策略、停用等）的目标账号不能比操作者权限高；删管理员仍要 `users.delete.any`。

## 用户能看到什么

用户在「设置 → 我能做什么」看到自己按组拿到的能力清单，知道账号在这站上能做什么。带归属判定的能力标成「仅限你自己的内容」，不展开判定细节；受保护能力不展示。

## 命令行

```bash
php bin/nomen group:list                       # 组、成员数、各组生效能力
php bin/nomen group:list alice                 # 某人在哪些组
php bin/nomen group:assign alice support       # 加进组
php bin/nomen group:remove alice support       # 移出组
php bin/nomen perms:list                       # 全部已注册能力
php bin/nomen group:assign alice administrator # 把自己锁在门外时的救命命令
```

后台网格允许把 `administrator` 组改成什么都不许——那是站长的自由。真锁死了用最后一条命令救。

## 家庭与未成年

开启 `guardians` 功能后多一层**关系**，它不是能力：

- 未成年账号属于一个家庭组，监护人能看孩子的部分信息、能替孩子同意。
- 孩子账号没有自己的验证邮箱时，家长确认（`consent_at`）也算通过验证闸。
- 这层关系存在 `family_members`，`FamilyHelper` 里有现成的判断函数。

插件要做「只有监护人能看」的东西，用 `FamilyHelper`，别自己写 SQL 判断关系。

## 不是什么

- **钩子不是权限**。`run` 钩子返回 `false` 能中断后续回调，但不能用来做「这个人能不能登录」的判定。
- **皮肤不是权限**。皮肤只决定长什么样，模板里拿到的数据是控制器给的；皮肤能藏起一个按钮，但藏不住接口。
- **隐藏菜单不是权限**。`menu => false` 只是不进侧栏，地址照样能访问；要拦就得加中间件或 `access`。
- **`users.role` 不是权限来源**。它是兼容快照，判定看组；两边不一致时以组和 `role` 的并集为准。

## 检查清单

- [ ] 每个改数据的路由都有 `auth`（或更严）
- [ ] 每个 POST 都 `Csrf::verify()`
- [ ] 每次按 id 取数据都校验了归属
- [ ] 管理接口用中间件（`can:xxx` / `admin`），不在函数里手写 `if (!isAdmin()) return 404;`
- [ ] 查看隐私字段的接口单独要 `users.view.private`，不是「能进后台就能看」
- [ ] 授权类操作检查操作者有没有这个能力、目标账号是不是比自己高，不只看菜单或角色名
- [ ] 插件的新功能注册了能力，而不是让站长自己去配
- [ ] 私有资源越权时返回 404，不是 403
