<h1>Releasing a plugin</h1>

A plugin's version number, README, license and release flow are independent from the core's. A core upgrade shouldn't force the plugin to bump along, and a plugin shouldn't assume it always releases in sync with the core.

## Version numbers

`major.minor.patch`, written in `plugin.json`'s `version`:

| Digit | When it changes |
| --- | --- |
| `patch` | Bug fixes, copy changes, license swaps |
| `minor` | New capabilities (new hooks, pages, commands) |
| `major` | Breaking changes: removed config keys, changed table structures, requiring a newer core |

`requires.Nomen` follows: raise the floor when you use interfaces only the newer core has. **A lower floor does no harm**; setting it too high locks out older sites that still work.

## Before releasing

```bash
# 1. 清单能读、插件能加载
php bin/nomen plugins list

# 2. 多语言齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find plugins/example -name '*.php' -exec php -l {} \;

# 4. 两种数据库都试过迁移
php bin/nomen plugins migrate example
```

Item 4 is easy to miss: however correct `.mysql.sql` is, the SQLite copy may have a syntax difference — if you don't try it locally, users will report it.

## What the package must carry

```
example/
├── plugin.json        必须
├── src/
├── templates/         有页面就带
├── layouts/           插件自带布局
├── assets/            CSS / JS / 图片
├── i18n/              25 份
├── database/migrations/
├── README.md          必须：写清这个插件干什么、装在哪、开了哪些地址
├── LICENSE            必须：协议全文
└── .git/              不要带进发布包
```

The `LICENSE` file starts with the author's own statement, then a blank line and the full license text; `plugin.json`'s `license` holds the SPDX identifier, and the two agree. Source file headers follow the same set (this repo's habit is seven lines: copyright, license, pointer to LICENSE, Source, Project).

## What the README must make clear

- What the plugin does, where it's installed (the `enabled` of `config/plugins.php`)
- Which addresses it opens: special pages, mount points, admin pages, routes
- Whether it creates tables and what migrations it ran
- Which commands it registers
- Which PHP extensions it needs, its core version requirement
- The license

**Don't make the next maintainer guess.** This is the one thing in the plugin contract that can't be checked automatically yet matters most for long-term maintenance.

## Releasing

```bash
git tag v1.2.0
git push origin main --tags
```

In the GitHub Release, describe what changed in this version (changes users can feel, not commit titles) and attach the zip or source package. Plugins usually don't need a separate download site: `git clone` is the install method.

## Shipping with the core package

If a plugin is to ship with the core release package (currently six: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`), three things are needed:

1. Add the slug to `$bundledPlugins` in the core repo's `code-scripts/build-dist.php`;
1. The `enabled` default list in `config/plugins.php` decides whether it's enabled by default after install — **be careful**: enabled-by-default means every new site gains an extra attack surface and maintenance burden; `search` is an example that ships but is off by default;
1. Add a row to the official plugin table in `docs/plugins/index.md`.

The packaging script clones these plugins into `plugins/` before packaging; a missing one makes the script error out.

## Not shipping with the core

A plugin can still release only in its own repository; users clone it to `plugins/<slug>` and enable it. That way the core package doesn't grow with the plugin. The official `quick-central-login` is one such plugin.

## Upgrades must not lose user data

- Migrations only move forward; published files are never edited.
- When renaming a config key, keep reading the old key too (`Plugins::config()` merges the file over the defaults, so the old key is still readable); delete it in the next major version.
- Uninstalling a plugin is **not** dropping tables. Data staying in the database after a user removes the directory is a good thing; if cleanup is really needed, provide an `example:uninstall` command and let users decide.
