<h1>启用、停用、卸载、升级</h1>

插件目录放进 `plugins/` 只是「装上了」。什么时候跑安装逻辑、什么时候清配置，由下面四条命令决定：

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` 会改 `config/plugins.php` 的 `enabled` 数组，改之前留一份 `config/plugins.php.bak`； 文件里的注释和别的配置原样保留。手动改那个文件也能启用，但会跳过迁移和生命周期回调。

## enable 做了什么

1. 检查 `requires`：Nomen 版本、PHP 扩展、`requires.plugins` 里的依赖必须已经启用。
1. 跑 `plugins/<slug>/database/migrations/*.sql`。
1. 第一次启用时调清单的 `lifecycle.install`，再调 `lifecycle.enable`。
1. 把 slug 写进 `config/plugins.php`。
1. 在 `config/plugins/state.json` 记下安装版本和时间。

任何一步失败都会中止，`enabled` 不会被写进去。迁移失败会原样打印 SQL 错误，先修 SQL 再重试。

## disable 做了什么

调 `lifecycle.disable`，然后把 slug 从 `enabled` 里摘掉。**数据和设置都留着**，再 `enable` 不会重跑 `install`（版本号还在 `state.json` 里）。

## uninstall 做了什么

必须先 `disable`，否则拒绝执行。调 `lifecycle.uninstall($purge)`。命令**不删插件目录**， 代码目录由你自己删（或随部署 / 打包流程清掉）：

- 默认只删插件代码，`config/plugins/<slug>.json` 和 `<slug>.settings.json` 都保留。
- 加 `--purge` 才删这两个本站配置文件，并从 `state.json` 里去掉记录。
- **数据表永远不自动删。** 误执行一次不该把几年的数据带走；要清表自己写 SQL。

## upgrade 做了什么

逐个比较 `state.json` 里记的版本和 `plugin.json` 的 `version`：

1. 版本变高才处理，降级和同版本跳过。
1. 跑新加的迁移。
1. 调 `lifecycle.upgrade($from, $to)`。
1. 更新 `state.json`，触发 `plugin.upgraded`。

不带 slug 就升级所有已启用的插件。核心自动更新会顺手跑插件迁移，但不会调 `lifecycle.upgrade` 回调； 插件需要在自己的版本之间搬数据时，更新完补一条 `php bin/nomen plugins upgrade`。

## 状态文件

`config/plugins/state.json`：

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

跟着站点走，不在插件目录里；插件被覆盖、重装都不会丢。删掉这个文件等于「忘了装过什么」， 下次 `enable` 会重新跑 `install`。

## 生命周期钩子

启用 / 停用这类动作对外也是事件，别的插件可以跟着做事：

| 钩子 | 时机 | 参数 |
| --- | --- | --- |
| `plugin.installed` | 第一次启用、`install` 回调之后 | `slug, manifest` |
| `plugin.enabled` | 启用完成、`enabled` 已写回 | `slug, manifest, firstTime` |
| `plugin.disabled` | 停用完成 | `slug, manifest` |
| `plugin.uninstalled` | 卸载之后 | `slug, purge` |
| `plugin.upgraded` | 版本升级完成 | `slug, from, to, manifest` |

写回调时注意：这些钩子只在命令行（或以后接的后台操作）里触发，不要假设有登录用户。

## 回滚

- 启用改坏了：`php bin/nomen plugins disable <slug>`，或者把 `plugins.php.bak` 覆盖回去。
- 迁移跑坏了：迁移文件已经记进 `plugin_migrations` 表，改 SQL 不会重跑；先手动回滚表结构， 再删掉 `plugin_migrations` 里对应那行，重新 `enable`。
- 升级改坏了：换回旧版插件目录，把 `state.json` 里的 `installed_version` 改回旧版本号， 再跑一次 `plugins upgrade`（旧版没有对应迁移时会直接跳过）。
