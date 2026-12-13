<h1>Enable, disable, uninstall, upgrade</h1>

Dropping the plugin directory into `plugins/` only means "it's placed there". When install logic runs and when configuration is cleared is decided by these four commands:

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` edits the `enabled` array in `config/plugins.php`, keeping a `config/plugins.php.bak` before changing it; comments and other config in the file are preserved as-is. Editing that file by hand also enables a plugin, but migrations and lifecycle callbacks are skipped.

## What enable does

1. Checks `requires`: the Nomen version, PHP extensions, and every dependency in `requires.plugins` must already be enabled.
1. Runs `plugins/<slug>/database/migrations/*.sql`.
1. On first enable, calls the manifest's `lifecycle.install`, then `lifecycle.enable`.
1. Writes the slug into `config/plugins.php`.
1. Records the installed version and time in `config/plugins/state.json`.

Any failing step aborts the process and `enabled` isn't written. A failed migration prints the raw SQL error; fix the SQL and retry.

## What disable does

Calls `lifecycle.disable`, then removes the slug from `enabled`. **Data and settings stay**; re-enabling doesn't rerun `install` (the version is still in `state.json`).

## What uninstall does

You must `disable` the plugin first, otherwise the command refuses to run. It calls `lifecycle.uninstall($purge)`. The command **doesn't delete the plugin directory** — you remove the code yourself (or let your deploy / packaging flow clean it up):

- By default only the plugin code goes away; `config/plugins/<slug>.json` and `<slug>.settings.json` are both kept.
- Adding `--purge` also deletes those two site config files and removes the record from `state.json`.
- **Data tables are never dropped automatically.** One mistaken run shouldn't carry away years of data; write your own SQL to clear a table.

## What upgrade does

Compares the version recorded in `state.json` against `plugin.json`'s `version` one by one:

1. Only a higher version is processed; downgrades and same versions are skipped.
1. Runs newly added migrations.
1. Calls `lifecycle.upgrade($from, $to)`.
1. Updates `state.json` and fires `plugin.upgraded`.

Without a slug it upgrades every enabled plugin. The core's auto-update runs plugin migrations along the way but doesn't call the `lifecycle.upgrade` callback; when a plugin needs to move data between its own versions, run `php bin/nomen plugins upgrade` after the update.

## The state file

`config/plugins/state.json`:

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

It lives with the site, not in the plugin directory, so overwriting or reinstalling the plugin never loses it. Deleting this file is like forgetting what was installed; the next `enable` reruns `install`.

## Lifecycle hooks

Enable / disable and similar actions are events to the outside too; other plugins can act along:

| Hook | When | Arguments |
| --- | --- | --- |
| `plugin.installed` | First enable, after the `install` callback | `slug, manifest` |
| `plugin.enabled` | After enabling finishes and `enabled` has been written back | `slug, manifest, firstTime` |
| `plugin.disabled` | After disabling finishes | `slug, manifest` |
| `plugin.uninstalled` | After uninstall | `slug, purge` |
| `plugin.upgraded` | After a version upgrade completes | `slug, from, to, manifest` |

Note when writing callbacks: these hooks only fire in the CLI (or future admin operations), so don't assume a signed-in user.

## Rollback

- Enabling broke something: `php bin/nomen plugins disable <slug>`, or overwrite `plugins.php.bak` back.
- A migration broke something: the migration file is already recorded in `plugin_migrations`, so editing the SQL won't rerun it; roll back the table structure by hand, delete the corresponding row from `plugin_migrations`, then `enable` again.
- An upgrade broke something: swap back the older plugin directory, set `installed_version` in `state.json` back to the old version, and run `plugins upgrade` again (migrations with no counterpart in the old version are simply skipped).
