<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

A free galaxy of accounts.

Nomen is free software that provides the account system for your websites: registration, sign-in and authorization, it handles it all. Deploy one instance and several of your sites can share the same accounts — users keep a single identity and never have to re-register on each site.

Account data lives on your own server and never passes through a third party. The code is released under GPL-3.0-only, so you can deploy, modify and redistribute it yourself.

The tech stack is PHP + MySQL / MariaDB / SQLite.

## Other languages

- [English](docs/en/readme.md)
- [简体中文](docs/zh-hans/readme.md)
- [繁體中文](docs/zh-hant/readme.md)
- [العربية](docs/ar/readme.md)
- [বাংলা](docs/bn/readme.md)
- [Deutsch](docs/de/readme.md)
- [Ελληνικά](docs/el/readme.md)
- [Español](docs/es/readme.md)
- [فارسی](docs/fa/readme.md)
- [Français](docs/fr/readme.md)
- [עברית](docs/he/readme.md)
- [हिन्दी](docs/hi/readme.md)
- [Bahasa Indonesia](docs/id/readme.md)
- [Italiano](docs/it/readme.md)
- [日本語](docs/ja/readme.md)
- [한국어](docs/ko/readme.md)
- [Bahasa Melayu](docs/ms/readme.md)
- [Nederlands](docs/nl/readme.md)
- [Polski](docs/pl/readme.md)
- [Português](docs/pt/readme.md)
- [Русский](docs/ru/readme.md)
- [ไทย](docs/th/readme.md)
- [Türkçe](docs/tr/readme.md)
- [Українська](docs/uk/readme.md)
- [Tiếng Việt](docs/vi/readme.md)

## Official instances

- [nomenid.org](https://nomenid.org/): the official site, with on-site documentation (`/w`), downloads and version information
- [id.caellab.com](https://id.caellab.com/)

Both instances run the same core.

## How it works

Nomen only handles accounts and identity; each connected site runs its own business. When a user signs in at site A, they are redirected to Nomen to complete authentication and return to site A with the result; when they visit site B, the identity they have already signed in with works directly.

Sites connect to Nomen over OAuth 2.0. A standard OIDC client can also connect directly by reading the discovery document (`/.well-known/openid-configuration`).

```
            Nomen
        （账号 / 身份）
             │
     ┌───────┼───────┐
   站点 A   站点 B   应用 C
```

Whether a site uses Nomen and whether it shares accounts with other sites is decided by that site's own administrator.

## Quick start

1. Download the matching version from the [release package](https://dl.caellab.com/file/nomen/) and extract it into your site directory
1. Point the Web Root at `public/`
1. Visit the site and complete the installation wizard

You can also install from the command line: `php bin/nomen install`.

Once installation completes, and again after each upgrade, the site hostname, version and event type (install / upgrade) are reported once to nomenid.org; sites installed on a local machine or a private network don't report. If you'd rather not report, set `enabled` in `config/report.php` to `false` — before installing or before upgrading, either works.

Nginx needs an added rewrite rule; see [Deployment](#deployment) below for the server environment, scheduled tasks and upgrades. The rest of the details are in [INSTALL.nomen](INSTALL.nomen).

## Features

**Accounts**

- A username can be linked to up to 5 email addresses, one of them set as the preferred address
- Six sign-in methods: password, email verification code, temporary key, Passkey (WebAuthn), third-party sign-in and QR-code sign-in
- Third-party sign-in supports GitHub, Google, Microsoft and CaelLabID, and can connect to any standard OAuth 2.0 provider
- A sign-in session stays active for 30 days by default, extended on each use, up to 90 days at most. When "This is a public device" is checked, the session only lasts for the browser session
- View active devices and sign out an individual session
- Avatar, language and skin preferences, email management, password change and account deletion

**Security**

- Passwordless sign-in with Passkey; two-factor authentication can use TOTP, an email verification code, the account password or an enabled third-party provider, with recovery codes always available
- Sign-in methods and two-factor methods can each be toggled on and off in the admin panel; you can also set a default sign-in method for the site, and plugins can register new methods
- When credentials are lost there is a recovery request flow: the user submits, an administrator reviews, and a one-time recovery link is sent on approval
- Arithmetic CAPTCHA, sign-in and API rate limiting, and security response headers such as CSP

**Identity and APIs for external parties**

- OAuth 2.0 authorization code flow, with PKCE restricted to S256
- OpenID Connect: `/oidc/jwks.json`, with a nonce in the id\_token
- `/api/userinfo` returns `sub`, username, display name, avatar and email according to the granted scope
- Developers can create their own applications on the open platform and configure callback URLs and scopes
- Read-only site API: `/nomen-api`
- Bot keys (optional): issue restricted keys to scripts, CI and connected sites, authorized by platform and scope, with optional site allowlists and expiry dates, revocable at any time

**Family and protection of minors (optional)**

- A parental-consent mechanism that requires a parent's email address
- Parents can reset a child's password and temporarily lock the account, but cannot see the child's other personal data
- Age-of-consent rules are applied according to the country or region chosen at registration

**Documentation and search**

- Built-in documentation pages: body text can be written in Markdown or NomenCode, with a table of contents, a page-tree sidebar and previous/next navigation; every change keeps a snapshot with line-by-line comparison. Documents can be imported, and a sitemap is generated automatically
- In-site search queries the database by default, and can be switched to Meilisearch, OpenSearch or Elasticsearch
- In-site notifications

**Administration and operations**

- A Vue single-page admin panel: user, application, endpoint, recovery request, permission, log, terminal, site settings and plugin pages
- Admin permissions are assigned per group: configure abilities for a group on the "Permissions" page and tick groups in the user details, and both menus and APIs take effect together
- The abilities to install updates, run scheduled tasks, clear logs, delete any account and open the terminal cannot be granted by the `*` wildcard — they must be ticked for a group individually; the `superadmin` group has them all, and the administrator created during installation is a member
- Administrators with terminal permission can type `sudo` on the "Terminal" page in the admin panel to enter Nomen Sudo Mode: open the verification link and verify with Passkey, TOTP, an email verification code or a password. `php bin/nomen sudo` on the server enters the same set of commands
- The admin panel can create accounts, reset passwords and turn off an account's two-factor authentication; accounts you created yourself within the last 3 days can be deleted, and everything else is deleted in Nomen Sudo Mode
- The activity log is divided into four severity tiers, filterable by tier, type, actor and target, with before/after field comparison and CSV export
- Site health checks: PHP and extensions, database, directory permissions, cron, email, cache, updates, disk and more, with plugins able to add their own checks
- The activity/news cards on the dashboard can be reordered up and down and saved per administrator
- Scheduled tasks only need a single cron entry. Not configuring cron doesn't affect normal use — scheduled tasks just won't run on time
- Automatic updates in the admin panel: on by default, and only patch versions install automatically; the database and files are backed up before an update, failures roll back automatically, and official release packages are signature-verified
- Caching supports Redis, files and the database, degrading automatically when Redis is unreachable
- The home page's title, buttons and templates can all be edited in the admin panel, and any in-site page can be designated as the home page

**Interface and extensions**

- 25 interface languages, with the default language and whether users may switch decided by the site owner
- Skins are replaceable — two ship with the package and you can write your own; users can pick which one to use in their settings
- Features are extended through plugins
- Site name, icon, copyright, footer and legal links are all configurable

Some features are off by default; you can select them during installation, or edit `config/installed.php` after installing.

---

## Deployment

### Environment

| Component | Requirement |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Database | MySQL 8+, MariaDB 10.6+ or SQLite 3.35+ — pick one |
| Composer | Only needed when deploying from source; the release package already includes `vendor/` |
| Redis | Optional, for rate limiting, caching and signing out sessions on other devices |
| Node.js | 20.19+ or 22.12+, only needed when working on the frontend |

### Nginx

A rewrite rule is needed:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Without it, usually only the home page opens. If the server can't do rewrites, you can turn off "short URLs" in the installation wizard and use addresses of the form `index.php?page=…` instead.

Database preparation, directory permissions, email, GeoIP and troubleshooting are covered in [INSTALL.nomen](INSTALL.nomen).

### Scheduled tasks

Nomen works without cron, but Pages' sitemap pre-generation, plugin scheduled tasks and automatic update checks all depend on it. One line is enough:

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

In the BaoTa panel, add it under "Scheduled tasks → Shell script" and choose a period of every minute.

Without cron, the sitemap is computed on request and plugin tasks can be run manually in the admin panel.

### Upgrades

Since 1.9.1 it is recommended to install a local package with `bin/nomen deploy`: it dry-runs first, then on confirmation automatically backs up, skips site-private files and runs migrations.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Manual overwriting also works — make sure you keep these:

- `config/installed.php`
- `.env`
- `data/`
- The uploads directory

With Git-based deployment, just `git pull`. After updating the code, run:

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

A source deployment additionally needs `composer install --no-dev` run once. `upgrade` executes the database migrations of the core and plugins; the backup requirements before upgrading are in the [upgrade documentation](INSTALL.nomen#upgrades).

On sites with automatic updates enabled, these steps are done by the admin panel itself.

### Version support

From 1.20, every minor version (x.y) has a fixed support period, counted from the day x.y.0 is released:

| Stage | What it receives | Duration |
| --- | --- | --- |
| Feature support | Fixes, small features, security fixes | 1 month |
| Security support | Security fixes only | Until 6 months after release |

The dates are fixed at release time and can only be pushed back, never brought forward. Minor versions come roughly once a month.

Feature support for 1.11 to 1.17 has ended; their security support lasts until 6 months after each release. Versions before 1.11 have fully reached end of life. The dates for each line are in the [version lifecycle](docs/ops/version-lifecycle.nomen).

Staying on a version that is no longer supported means you won't receive security fixes. The "Nomen support" item under "Site health" in the admin panel shows the status of your current version.

---

## Operations

`bin/nomen` is the command-line entry point and does not depend on a web environment. The full reference is in [docs/cli.nomen](docs/cli.nomen); here are the common commands:

| Command | Purpose |
| --- | --- |
| `install` | Interactive install: create the database, import tables, create the administrator, write `config/installed.php` |
| `upgrade` | Run after overwriting files with a new version: core migrations + plugin migrations |
| `plugins enable <插件>` | Enable a plugin: run migrations, run install callbacks, write `config/plugins.php` |
| `deploy <包.zip> [--dry-run]` | Install a local release package: dry-run, back up, skip site-private files, run migrations |
| `doctor` | Self-check: extensions, writable directories, configuration, database connection, pending migrations |
| `backup [目录]` | Back up the database, by default into `data/backups/` |
| `restore <文件>` | Restore from a backup; the current database is backed up once more before restoring |
| `user:passwd <账号>` | Change a password directly, and revoke that user's tokens in the process |
| `auth:reset` | When all sign-in methods are disabled and you can't reach the admin panel, use it to restore the defaults |
| `sudo [--as <账号>]` | Enter the command-line terminal of Nomen Sudo Mode, sharing one set of commands with the admin terminal |
| `schedule run` / `schedule list` | Run tasks that are due / list tasks and their next run times |
| `hooks [事件]` | See who subscribes to a hook and which hooks a plugin declares |
| `update status` / `check` / `run` / `reset` | Automatic updates: check status, check for new versions, install now, clear failure records |

There are also `migrate`, `user:grant-superadmin` / `user:revoke-superadmin`, `group:assign` / `group:remove`, `perms:list` and more; see the command-line documentation.

Export the database with `php bin/nomen backup`, back up the site directory directly for files, and cache and temporary files can be excluded; the full procedure is in [backup and restore](docs/integrate/backup-restore.nomen).

Health checks are on the "Site health" page in the admin panel, and can also be requested at `GET /api/admin/site-health`. The log locations and probe addresses are in [day-to-day operations](docs/ops/maintenance.nomen) and [logs and monitoring](docs/ops/logs.nomen).

---

## Development and extensions

Add features with plugins, restyle the interface with skins — neither requires touching the core code.

### Plugins

Plugins live in `plugins/<slug>/` and are described by `plugin.json`. After placing the directory, run `php bin/nomen plugins enable <slug>`; it runs migrations, executes install callbacks and writes to `config/plugins.php`. `plugins list`, `plugins disable` and `plugins uninstall` work the same way.

Plugins hook into the core through hooks, and the manifest can declare permissions, settings, static assets, scheduled tasks and lifecycle callbacks; `php bin/nomen hooks` shows the current subscriptions.

The release package bundles seven:

| Plugin | Selected by default at install | Purpose |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | Yes | In-site documentation |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | Yes | Developer open platform |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | Yes | QR-code sign-in: use the account already signed in on your phone to scan the QR code on your computer |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | Yes, except with command-line install | Generate two-factor authentication QR codes locally |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | No | Look up country and location by IP (requires installing geoip2 and an mmdb yourself) |
| [`search`](https://github.com/NomenID/plugin-search) | No | In-site search |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | No | Identifier binding, code-based sign-in over an HTTP API |

Three more are not distributed with the package and are installed yourself when needed: `attribution` (records the registration source), `quick-central-login` (confirmation-free sign-in for first-party applications) and `site-notice` (notice bar on the sign-in / registration pages).

Development docs: [plugin development](docs/plugin-dev/index.nomen)

### Skins

Skins live in `skins/<slug>/` and are described by `skin.json`; they can override any template, so the whole look of the account system can be changed. Official skins are released separately, and the release package includes two:

| Skin | Description |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | Default skin (bundled) |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | Bundled, selectable in settings right after install; light / dark follows the system, with a starfield background |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | Lightweight skin (requires manual install) |

Development docs: [skin development](docs/skin-dev/index.nomen)

### Frontend and testing

The frontend uses Vue 3 + Vite; the source is in `frontend/` and the build output goes to `public/assets/dist/`. Deploying from a release package means you don't need to build it yourself.

```bash
cd frontend
npm install
npm run build
```

Tests don't need Composer dependencies installed and cover core logic such as TOTP, UNID, verification codes and OIDC:

```bash
php tests/run.php
```

### Directory structure

| Path | Contents |
| --- | --- |
| `src/` | Core classes: routing, sessions, database, email, i18n, caching, activity log |
| `controllers/` `templates/` | Request handling and PHP templates |
| `frontend/` | Vue + Vite frontend source |
| `public/` | Web root directory |
| `bin/nomen` | Command-line tool |
| `database/` | Table schemas, migrations, seed data |
| `config/` | Application, branding, email, open-platform and other configuration |
| `locales/` | The core's 25 language message files (plugin and skin messages live in their own `i18n/` directories) |
| `plugins/` `skins/` | Plugins and skins |
| `docs/` | Bundled documentation |
| `tests/` | Tests |
| `code-scripts/` | Build and documentation generation scripts (not shipped in the release package) |
| `scripts/` | Background scripts: notification email queue, session index backfill |

---

## Documentation

- [In-site documentation](https://nomenid.org/w): installation, configuration, extension development and operations
- [docs/README.nomen](docs/README.nomen): index and reading order of the bundled documentation
- [INSTALL.nomen](INSTALL.nomen): installation, deployment and upgrades
- [Bot keys](docs/ops/bot-keys.nomen): issue restricted keys to scripts and external sites
- The [changelog](https://nomenid.org/w/changelog) and [GitHub Releases](https://github.com/NomenID/Nomen/releases): what changed in each version, and downloads
- [SECURITY.nomen](SECURITY.nomen): reporting security vulnerabilities

The documentation source files are written in NomenCode (`README.nomen` and `docs/**/*.nomen`); the `.md` files in the repository are generated by `php code-scripts/docs-build.php`.

## Feedback and participation

For questions, suggestions and documentation corrections, file an Issue directly or reach us through [this page](https://caellab.org/who-we-are/contact/).

If it's a security issue, read [SECURITY.nomen](SECURITY.nomen) first and don't post it publicly.

---

## License

| Scope | License |
| --- | --- |
| Code, templates, configuration and language messages (core repository and release packages) | [GPL-3.0-only](LICENSE) |
| Documentation and help text (`docs/`, `README.md`, `INSTALL.md` and so on) | [CZS v1](LICENSES/CZS-v1.txt) |
| Page content of the official site [nomenid.org](https://nomenid.org/) (unless stated otherwise) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

The software is licensed under GPL-3.0-only — version 3 only, with no "or any later version" clause. Documentation and help text are licensed under the CaelLab Zero Subject License, Version 1 (CZS v1), and the in-site documentation of the official site (`/w`) is also licensed under it.

The code, plugins, skins, documentation and language messages are the joint work of the NomenID Team and other contributors. The copyright line names the copyright holder, not the full list of authors.

### About NOTICE

[NOTICE](NOTICE) is not a license and adds no conditions — it is just a set of suggestions:

- Keep the copyright notice, license notice and author attribution. GPLv3 already requires this when distributing; it's only a suggestion when you deploy for yourself.
- Keep the `/special/version` version page, which lists the attribution of the program, PHP, database, dependency libraries, plugins and skins. Plugins' and skins' own licenses may require showing notices, so this is something you need to check yourself.
- An unmodified Nomen can keep the name Nomen; a fork that changes the code is advised to pick a different name. The name and logo are not covered by GPLv3's grant — this is a request, not a trademark license.
- Once you distribute, all GPLv3 requirements come into effect again: provide the source, keep the copyright and license notices, and mark your changes. Renaming is not distribution and cannot relieve you of these obligations.

The "Powered by Nomen" notice on pages can be turned off in `config/brand.php` — it's up to you.

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
