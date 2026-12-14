<h1>Plugins</h1>

A plugin is a `plugins/<slug>/` directory plus a `plugin.json`. Installing a plugin does not change core code: put the directory in `plugins/`, and write the name into `enabled` in `config/plugins.php`.

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## The three states

| State | Meaning |
| --- | --- |
| Enabled | Loads normally |
| Not enabled | In `plugins/` but not in `enabled` |
| Enabled but failed to load | In `enabled` but skipped, with the reason on the previous line (version not satisfied / missing PHP extension / class not callable) |

A load failure**does not make the site error**; it only writes one line to `error_log`. When a plugin "suddenly stops responding", check this state first.

## Bundled and standalone

- Six are bundled: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` and `api-code` (`search` and `api-code` are off by default after installation).
- Not bundled: `quick-central-login` and `site-notice`; clone them yourself.
- Each is an independent repository, Apache-2.0, and not tied to the core's version cadence.

The list is in [Official plugins](plugins/index.nomen).

## The core stays generic

The Nomen core only contains what every site needs. Site-specific flows, pages, sign-in methods and verification components should be plugins, not core changes — otherwise that site maintains a fork on every upgrade. First-party sites follow the same rule: the core is an upstream dependency, and site customization lives in `plugins/`. The front-end extension points of the sign-in / registration / two-step verification pages are in [Front-end slots](plugin-dev/ui-slots.nomen).

## Where configuration files live

Plugin configuration lives in `config/plugins/<slug>.json`, not inside the plugin directory. Upgrading a plugin never overwrites the site owner's settings.

```json
{"base_path": "/w"}
```

When read, it is merged onto the defaults; if the file does not exist, the defaults are used. This is the file the admin "Mount points" page writes when changing a path.

## Writing your own

Start from the skeleton: [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| Topic | Documentation |
| --- | --- |
| Directory, manifest, first changes | [Writing a plugin](plugin-dev/index.nomen) |
| Every manifest field | [Manifest fields](plugin-dev/manifest.nomen) |
| Hooks | [Hooks](plugin-dev/hooks.nomen) |
| Pages and routes | [Pages and routes](plugin-dev/pages-and-routes.nomen) |
| Admin pages | [Admin pages](plugin-dev/admin-pages.nomen) |
| Templates and assets | [Templates and assets](plugin-dev/templates-and-assets.nomen) |
| Migrations and commands | [Migrations and commands](plugin-dev/migrations.nomen) |
| Site API | [Site API](plugin-dev/api.nomen) |
| Localization | [Localization](plugin-dev/i18n.nomen) |
| Releasing | [Releasing a plugin](plugin-dev/release.nomen) |

The full hook list is in [the hooks reference](hooks/index.nomen) (generated; CI fails when a hook is removed from the code but the documentation does not follow).

## Things not to do

- **Do not ALTER core tables**. Core table structure is not a plugin API and changes on upgrades.
- **Do not stuff `vendor/` into the plugin directory**. Dependencies go into the project root.
- **Do not write secrets or tokens into the activity log or notification bodies**.
- **Plugins run with full-privilege PHP**. Only install ones you trust.
