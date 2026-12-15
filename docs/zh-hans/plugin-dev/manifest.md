<h1>清单字段</h1>

`plugin.json` 是一个严格 JSON（不能写 `//` 注释，写一行整个插件就加载不了）。最少要有 `name`、`version`、 `autoload` 和 `boot` 里的至少一项，其余按需要加。

骨架里的清单：

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## 字段一览

| 字段 | 类型 | 说明 |
| --- | --- | --- |
| `name` | 字符串 | 显示名，`/special/version` 里列出来 |
| `version` | 字符串 | 插件自己的版本号，跟核心版本无关 |
| `description` | 字符串 | **写成英文原句**，渲染时会过 `t()`；译文放 `i18n/<语言>.json` |
| `license` | 字符串 | SPDX 标识，比如 `Apache-2.0`、`GPL-3.0-only` |
| `author` | 数组 | 作者名，一个或多个 |
| `homepage` | 字符串 | 插件介绍页地址，`/special/version` 里链过去 |
| `requires.Nomen` | 字符串 | 版本约束，`>=1.2.0`、`>=1.5` 这类；不满足就整个插件跳过 |
| `requires.php` | 数组 | 需要的 PHP 扩展，缺一个就跳过，比如 `["curl", "fileinfo"]` |
| `autoload` | 对象 | PSR-4：命名空间前缀 → 目录，相对插件根 |
| `boot` | 数组 | `[类, 方法]`，所有注册做完之后调一次 |
| `hooks` | 对象 | 事件名 → 回调，见 [钩子](hooks.nomen) |
| `nomenCode` | 对象 | 在清单里注册 NomenCode 标签 / 函数 / 指令 |
| `provides` | 对象 | 自己会触发的钩子 → 说明，必须以插件 slug 加点开头；见 [插件自己的钩子](hooks.md#插件自己的钩子) |
| `specialPages` | 对象 | `/special/<slug>` 页面 |
| `adminPages` | 对象 | `/admin/<slug>` 页面 |
| `mounts` | 对象 | 公开挂载点声明，后台「接入点」页能看能改路径 |
| `requires.plugins` | 对象 | 依赖的其他插件，决定加载顺序；缺了就不加载 |
| `requires.message` | 字符串 | 用 NomenCode 说明前置条件；不写时后台按依赖自动列状态 |
| `permissions` | 对象 | 声明能力（ability）和默认授权 |
| `settings` | 对象 | 声明设置字段，核心负责校验和存盘 |
| `assets` | 对象 | 声明样式 / 脚本，带依赖和页面条件 |
| `schedule` | 对象 | 声明定时任务 |
| `lifecycle` | 对象 | 启用 / 停用 / 升级 / 卸载回调 |

## requires 的两种

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

版本比较用 PHP 的 `version_compare`，`>=`、`<`、`^` 这些写法都认。快速构建版本号（`1.5.0+qb.20261112`）比较时 会先去掉 `+` 后面的部分，所以对着 qb 版本开发不用改约束。

**不满足要求时插件不会报错页面**，只在 `error_log` 里写一行，`php bin/nomen plugins list` 里显示 `未启用` 或 `启用但加载失败`。排查插件「为什么没反应」先看这里。

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

前缀必须以 `\\` 结尾（JSON 里转义过的反斜杠）。类 `Nomen\Plugin\Example\Hooks` 对应 `src/Hooks.php`。 文件名和类名必须完全一致，大小写也一样——Linux 上大小写敏感，Windows 上的小写测试会骗人。

一个插件可以注册多个前缀，也可以只写一个不需要 `src/` 目录的插件（纯钩子函数写在 `boot` 里）。

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

注册顺序是：`autoload` → `hooks` → `provides`（只登记） → `specialPages` → `adminPages` → `mounts` → **`boot`**。 所以 `boot` 里能直接用已经注册好的东西，但钩子里的代码不能假设 `boot` 已经跑过（`boot` 最后才跑）。

`boot` 适合做：注册路由（`Plugins::route()`）、注册后台页面（`Admin::page()`）、注册命令（`Plugins::command()`）、 注册缓存驱动（`Cache::registerDriver()`）。

不适合做：查库、发邮件、写日志。每个请求都会执行 `boot`。

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- 地址是 `/special/<slug>`，slug 就是这里的键。
- `title` 写成英文原句，渲染时过 `t()`。
- `access` 可以是 `public`、`auth`、`admin`，或者 `can:bookmarks.manage`（任一写 `can:a|b`）。`admin` 要求已登录且是管理员；`can:` 要求已登录且持有该能力；否则 302 到登录页或 403。
- `handler` 返回 HTML 字符串，核心把它放进特殊页外壳（`templates/special.php`）。

细节见 [页面与路由](pages-and-routes.nomen)。

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` 写字符串就是菜单文字，写 `false` 就不进菜单（只能直接访问 `/admin/<slug>`）。
- `ability` 是查看页面和调数据接口要的能力；不写只要求 `admin.access`。菜单、页面接口和控制器都按它拦。
- `group` 是侧栏分组名，不写就跟核心页面平铺。
- `order` 越小越靠前。

细节见 [后台页面](admin-pages.nomen)。

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

挂载点是**公开入口的声明**，不是路由。它的作用是：后台「接入点」页能列出插件占了哪个地址、站长能改路径； 改完写回 `config/plugins/<slug>.json`，插件用 `Plugins::config()` 重新读。

```php
$base = \Nomen\Src\Plugins::mountUrl('example');   // '/example'，没装返回 null
```

真正的路由还是得在 `boot` 里用 `Plugins::route()` 注册，路径从 `mountUrl()` 取，别写死。

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- 启动时按这张表排序，被依赖的先加载。
- 依赖没装、没启用、版本不满足，**这个插件整个不加载**，`error_log` 和 `plugins list` 里能看到原因。
- 约束写法同 `requires.Nomen`：`>=1.4`、`^1.4`、`~1.4.2`，空字符串表示任意版本。
- 只是想「装了就用、没装也能跑」的集成不要写进这里，用 `class_exists` / 钩子判断。

## requires.message

可选，一段 NomenCode，用来说明为什么需要这些插件。后台 `/special/plugins` 会把它渲染成说明文字； 不写时：有依赖就列出状态标签（已启用 / 未安装 / 版本过低 / 加载失败），没有依赖就显示「没有前置插件」。

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` 按英文原句写，渲染前会过 `t()`；要翻译就把整句（包括 `{}` 语法）抄进插件自己的 `i18n/<语言>.json`。语法见 [NomenCode](../nomencode.nomen)。

## nomenCode

插件不用改核心就能注册自己的 NomenCode 语法。装了、启用了、自动加载挂上之后，核心按这张表注册：

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`：`{ref}...{/ref}`，回调 `($inner, $context)`。
- `functions`：`{references}` / `{references:参数|参数}`，回调 `($args, $context)`。
- `directives`：`@cite|...`，值和 `NomenCode::registerDirective()` 的选项一样；要裸写就写 `"bare": true`。
- 回调返回字符串按纯文本转义；返回 `['html' => ...]` 原样输出。
- 也可以在 `boot` 里直接调 `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()`， 效果一样。语法见 [NomenCode](../nomencode.nomen)。

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- 能力名用小写字母、数字和点，建议带插件前缀（`bookmarks.`），免得和核心或别的插件撞名。
- `label` / `description` 是词典键，渲染时过 `t()`。
- `defaults` 只填「谁都没规定过」的空档：后台写的规则和 `config/permissions.php` 都压得住它。 插件升级改了默认值，不会把站长改过的站悄悄改回去。
- 判定仍然只认能力：路由中间件写 `['can:bookmarks.manage']`，或者代码里 `Gate::can('bookmarks.manage')`。任一能力用 `Gate::canAny()` / `Gate::userCanAny()` 或中间件 `can:a|b`。
- 归属判定在 `boot` 里调 `Permissions::register('bookmarks.edit', [...], $checker)`，或者直接用 `Permissions::owns()`。
- `gate.groups` 过滤钩子可以按外部来源给用户加减组；`permissions.changed` 在规则、角色、自定义组和成员归属变更后触发，用来清缓存或同步外部系统。两者都只在服务端插件代码里用。

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| 键 | 说明 |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | 没存过值时用它；不合法会退回类型默认值并记日志 |
| `label` / `description` | 词典键 |
| `required` | 提交空值时拒绝保存 |
| `secret` | 后台导出时不回显，只显示掩码 |
| `min` / `max` | 数字字段的范围 |
| `max_length` | 字符串截断长度 |
| `pattern` | 字符串要匹配的正则，比如 `/^[a-z0-9-]+$/` |
| `options` | `enum` 的候选值 |

值存在 `config/plugins/<slug>.settings.json`，不在插件目录里，升级插件不会覆盖。读写：

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

// 后台表单：schema + 当前值一起拿，自己渲染
$data = PluginSettings::export('bookmarks');

// 提交：只收声明过的键，类型不对整批不写
$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

命令行也能改：

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- 路径相对插件的 `assets/` 目录；`styles` 只收 `.css`，`scripts` 只收 `.js`。
- `deps` 保证顺序，指向同类型里的另一个文件；写错只记日志，不会把资源丢掉。
- `when` 是路径通配，`*` 匹配任意字符；不写就是全站加载。`/admin*` 同时匹配 `/admin` 和 `/admin/users`。
- `priority` 数字小的先输出，只在没有依赖关系的资源之间比较。
- 也可以继续在 `boot` 里用 `Plugins::style()` / `Plugins::script()` 动态注册，两种会合并去重。

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- 任务 id 不写点号会自动加 `<slug>.` 前缀；`every` 是秒，最少 30。
- `daily_at` 用站点时区的 `HH:MM`，和 `every` 二选一。
- 任务出现在后台设置页的任务列表里，也会被 `php bin/nomen schedule run` 执行。
- 需要更多控制（动态注册、按条件加任务）时，仍然可以用 `schedule.tasks` 钩子。

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- 只在 `php bin/nomen plugins enable/disable/upgrade/uninstall` 时跑，正常请求不碰。
- 顺序：迁移 → `install`（只有第一次）→ `enable`。`enable` 拿到一个参数表示是不是第一次装。
- `upgrade($from, $to)` 只在清单版本号变了时调用；`uninstall($purge)` 的 `$purge` 表示站长要求清掉本站配置。
- 回调抛异常时启用 / 停用会中止，`enabled` 列表不会写进去。
- 细节和回滚方式见 [生命周期](lifecycle.nomen)。

## 常见错误

| 现象 | 原因 |
| --- | --- |
| 插件列表里显示 `启用但加载失败`，日志说「不可调用」 | `hooks` 里的类名或方法名拼错，或者 `autoload` 前缀和 `namespace` 不一致 |
| 改了东西没生效 | 文件在，但 `enabled` 里没加；或者 opcache 没刷新 |
| `plugin.json` 明明写了 `specialPages` 却 404 | 键名大小写没问题的话，看 `handler` 是否可调用；特殊页 slug 是小写匹配的 |
| 描述在中文站还是英文 | `i18n/zh-hans.json` 缺这一条；`description` 的键就是英文原句本身 |

读配置 / 环境变量时，0 是合法值的键（开关上限之类）**别用 `?:` 兜底**——PHP 里 `"0"` 是 falsy， 用户设了 0 会被静默跳回默认值，报错都看不到。用 `??` 读数组，环境变量用显式判空：

```php
// 错：设 0 会被吞掉，永远拿到 64
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

// 对：0 就是 0
$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
