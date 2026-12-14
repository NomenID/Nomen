<h1>Command line</h1>

`php bin/nomen` is the only entry point. All commands run from the site root and need to read `config/installed.php`.

```bash
php bin/nomen help
```

## All commands

| Command | Purpose |
| --- | --- |
| `install` | command-line installation (interactive) |
| `upgrade` | run core migrations, backfill UNIDs, update the version record |
| `migrate` | run core migrations alone (no version bump) |
| `deploy <package.zip> [--dry-run]` | manual deployment: install a local package with the same rules as auto-update |
| `deploy:exclude` | print the rsync exclude arguments (rules from `src/PackageRules.php`) |
| `update check\\|run\\|status\\|reset` | auto-update: check, install, show status, clear failed records |
| `doctor` | health check: database, directory permissions, pepper, extensions, skin/plugin directories |
| `plugins list` | list the plugin three states and the commands they register |
| `plugins migrate [slug]` | run plugin migrations |
| `plugins <command>` | run plugin-registered commands (for example `pages:import`) |
| `schedule run` | run the scheduled tasks due this minute (crontab calls it every minute) |
| `schedule list` | list tasks, last / next times and the crontab line to add |
| `user:passwd <user>` | change a password |
| `user:promote <user>` | make an administrator |
| `user:demote <user>` | remove administrator |
| `group:assign <user> <group>` | add a user to permission groups (several groups allowed; abilities union) |
| `group:remove <user> <group>` | remove from a group |
| `group:list` | list groups, member counts and the expanded abilities |
| `perms:list` | list every registered ability (including plugin-registered ones) |
| `auth:reset` | restore all five sign-in methods to enabled (the safety net when everything is switched off) |
| `backup [directory]` | back up the database |
| `restore <file> [--yes]` | restore the database |

## Common scenarios

### Health check first after install

```bash
php bin/nomen doctor
```

It reports: database connectivity, directory permissions, whether pepper is the default, the password hashing algorithm (including automatic downgrades), optional extensions, and whether the skin and plugin directories are readable. **Run it after moving machines, after upgrades, and before weird things happen.**

### An admin locked themselves out

```bash
# Password forgotten but SSH available
php bin/nomen user:passwd yunyun

# Permissions gone
php bin/nomen user:promote yunyun

# All five sign-in methods switched off
php bin/nomen auth:reset
```

`user:passwd` prompts for the new password without echoing.

### Upgrading

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` is idempotent: already-run migrations don't re-run, and UNIDs only backfill blanks.

### Manual deployment (installing a local package)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # first look: what's overwritten, skipped, deleted
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # run after confirming; migrations run automatically
```

It goes through the same `UpdatePackage` as auto-update: the same "which files must not be touched" rules (`src/PackageRules.php`), the same dry run, the same file backup. The "skipped" list `--dry-run` prints is exactly the site's own stuff (`config/`, `vendor/`, upload directories...).

Options: `--yes` skips confirmation (for scripts), `--sha256=<value>` verifies the source, `--no-backup` / `--no-migrate` skip the matching steps (not recommended).

If you insist on rsync, don't hand-copy the exclude arguments:

```bash
php bin/nomen deploy:exclude
```

It prints a ready-made rsync argument line; the rules share one source with the package-install logic. The core rule is one line: exclude `config/` entirely, only allowing `config/app.php` through.

### Plugin commands

```bash
php bin/nomen plugins list                       # see what's there first
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### Scheduled tasks

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

On the server a crontab calls `schedule run` every minute. After setting it up, use `schedule list` to check the heartbeat time; if it hasn't run, check the line it prints. Details in [scheduled tasks](ops/schedule.nomen).

### Backup

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

Only the database is handled. Files (`config/installed.php`, `.env`, `data/`, the upload directory) are backed up separately, see [backup and restore](integrate/backup-restore.nomen).

## Exit codes

| Code | Meaning |
| --- | --- |
| 0 | success |
| 1 | failure (see stderr) |

Before chaining commands with `&&` in scripts, confirm the previous one really returned 0 — `doctor` also exits 1 when it finds problems.

## In CI / containers

```bash
php bin/nomen upgrade --yes     # non-interactive
php bin/nomen doctor || exit 1
```

`install` is interactive; in containers it's easier to use environment variables plus the `installed.php` the installer wrote.

## Pitfalls

- **Running in the wrong directory**: `bin/nomen` finds the config via `dirname(__DIR__)`; `php /path/bin/nomen` from elsewhere also works, as long as `config/` sits next to it.
- **No backup before `upgrade`**: it changes table structures; if something breaks, only the backup saves you.
- **`restore` overwrites without confirming**: it asks by default, `--yes` skips; using `--yes` in scripts needs extra care.
- **CLI and FPM use different PHPs**: extensions and versions can differ. Compare `which php` with the FPM version in the panel.

## Checklist

- [ ] Ran `doctor` after install
- [ ] Backed up before upgrading
- [ ] Scripts check exit codes
- [ ] Can sign in after `user:passwd`
