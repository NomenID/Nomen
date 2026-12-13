<h1>Backup and restore</h1>

Backup covers two parts: **the database** and **the files**. You can restore with only one of them, but something will be lost — without the database all accounts are gone; without the files the avatars, recovery proof and site configuration are gone.

## What is in the database

Tables that must be backed up: `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

Can be rebuilt: `cache_items` (cache) and `plugin_migrations` (migration records; if lost, migrations will rerun).

## What is in the files

| Path | What happens if lost |
| --- | --- |
| `config/installed.php` | Installation info, DB credentials and the pepper are all gone; the site becomes unusable |
| `.env` | Environment overrides are gone and values fall back to defaults (it may look like "the configuration was reset") |
| `data/` | The OIDC private key, backups and cache files; **losing the OIDC private key is the same as rotating the key** — every id\_token already issued will fail verification |
| `public/assets/avatars/` | User avatars |
| `public/assets/recovery/` | Proof files for recovery tickets |
| `public/assets/develops/` | Site icons and provider icons |
| `config/plugins/*.json` | Plugin configuration (mount point paths, etc.) |
| `config/skins.php` | Skin selection |

`vendor/` and `public/assets/dist/` do not need to be backed up — they come in the release package.

## Using the CLI

```bash
php bin/nomen backup                  # default: writes to data/backups/
php bin/nomen backup /tmp/nomen-bak    # specify a directory
```

Only the database is exported: MySQL produces a `.sql` file and SQLite a `.sqlite` file. The file will warn that "it contains all the site's accounts and password hashes — do not put it in the web directory".

Restore:

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <file> --yes      # no confirmation prompt
```

Restoring **overwrites existing data**, so stop the site first — or at least stop writes.

## Manual backup (safer)

The CLI only touches the database; this is the more common set on the host:

```bash
# 1. the database
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<user> -p<pw> <dbname> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. the files (excluding what does not need backing up)
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction` makes InnoDB export a consistent snapshot without locking tables — **do not remove it**.
- Backup files **must never be placed in the web root** — a `.sql` file can be downloaded directly.
- Check the size right after exporting: a `.sql` file of a few KB is basically empty (wrong credentials or database name).

## SQLite sites

`database/nomen.sqlite` is **a single file** — just copy it, but make sure nothing is writing:

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

Use `.backup` rather than `cp` — copying a database that is being written with `cp` can produce an inconsistent result.

## Restore drills

A backup without a drill is no backup at all. **Run through one on a test environment every quarter**:

1. Create a new empty database and import the `.sql` file.
1. Point the `db` section of `config/installed.php` at it (or copy the whole site).
1. Open the home page and confirm it works.
1. Sign in once with a known account — **this step reveals whether the pepper matches**. With the wrong pepper, every password fails verification.
1. Open `/special/version` and check that the version number matches the day of the backup.

Step 4 is the most commonly skipped one: the database was backed up but the files were not, or the pepper in `installed.php` is not the one used for the password hashes in the database — the site opens but nobody can sign in.

## The order of restore

```
1. Stop the site (or maintenance mode)
2. Restore the files (do not touch config/installed.php first, unless it is also restored from the backup)
3. Restore the database
4. Clear the cache (data/cache/ or via the admin area)
5. php bin/nomen upgrade        # the backup may be older than the code; run the migrations
6. Start the site; verify the home page / sign-in / version page
```

Step 5 is not optional: the backup is from last week, the code is from today, and there may be new migrations in between. `upgrade` fills them in.

## Offsite copies and retention

- Keep at least three copies: local, another machine and object storage.
- Set the retention policy by "how long it would take in the worst case to notice"; a common setup is 7 daily backups + 4 weekly + 12 monthly.
- **Backups must be encrypted**. They contain all the site's accounts and password hashes; even though the hashes are hashed, leaking them together with the pepper is a disaster.
- Put a date in the backup file name; do not overwrite the same copy.

## Checklist

- [ ] The database and files are both backed up
- [ ] `config/installed.php` and `.env` are in the backup
- [ ] `data/` (including the OIDC private key) is in the backup
- [ ] The upload directories are in the backup
- [ ] The backup is not in the web root
- [ ] A restore drill has been run and sign-in works
- [ ] The backup has an offsite copy
