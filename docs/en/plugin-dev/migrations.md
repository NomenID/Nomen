<h1>Migrations and commands</h1>

A plugin that stores data creates **its own tables**. Core table structures aren't a plugin API — they change with versions and plugins must not touch them.

## Migration files

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Naming rule: `<date>_<what>.sql`; use `.mysql.sql` / `.sqlite.sql` suffixes when the database matters.

| Suffix | When it runs |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` is treated as `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | Runs on both (the SQL must be written in a form both accept) |

They run in **dictionary order of file names**, so the date prefix must be a fixed-width format like `YYYYMMDD` — not `2026-1-3`.

Run:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

Ran files are recorded in the `plugin_migrations` table (primary key `plugin` + `filename`). **Never edit** a published migration file — it won't rerun, so editing does nothing for sites that already ran it and only makes new sites' schema differ from old ones. Make changes in a new file.

## Writing migrations — notes

```sql
-- MySQL
CREATE TABLE `bookmarks` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `unid` char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` int unsigned NOT NULL,
  `url` varchar(2048) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_unid` (`unid`),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

```sql
-- SQLite
CREATE TABLE bookmarks (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  unid TEXT NOT NULL UNIQUE,
  user_id INTEGER NOT NULL,
  url TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX idx_bookmarks_user ON bookmarks (user_id);
```

A few lessons:

- No prefix on table names (the core uses bare names too).
- To expose an ID externally, add a `unid` generated with `\Nomen\Src\Unid::generate()`; don't expose auto-increment ids to users.
- A `user_id` pointing at the core's `users.id` is fine (a reference, not a modification), but **don't add foreign key constraints**: the core doesn't want plugin tables blocking user deletion — clean up after user deletion yourself, or leave orphan rows.
- Use `datetime` for times, not `timestamp` (MySQL timezone and 2038 problems).
- Build indexes for your queries; things like `user_id` almost always need one.

## Commands

A plugin can register CLI commands for backfilling data, rebuilding indexes or running one-off fixes:

```php
public static function boot(): void
{
    Plugins::command('example:prune', [Commands::class, 'prune'], '删掉三天前的书签');
}
```

```php
final class Commands
{
    public static function prune(): int
    {
        $db = \Nomen\Src\Database::getInstance();
        $stmt = $db->prepare('DELETE FROM bookmarks WHERE created_at < :cut');
        $stmt->execute([':cut' => gmdate('Y-m-d H:i:s', time() - 3 * 86400)]);

        return $stmt->rowCount();       // 返回整数会打印「完成（N）」
    }
}
```

Return value conventions:

| Return | Output |
| --- | --- |
| String | Printed as-is |
| Integer | `Done (N)` |
| `null` | Nothing printed |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Command names conventionally look like `<slug>:<action>`. Argument handling is yours: `$argv` carries the whole command line; something like `php bin/nomen plugins example:sync --dry-run` requires parsing `$GLOBALS['argv']` in your handler.

## Differences from core migrations

|  | Core | Plugin |
| --- | --- | --- |
| Directory | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Command | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Records table | Versions recorded in `app_meta` | `plugin_migrations` |
| Who maintains | Core maintainers | Plugin authors |

`upgrade` also handles version recording and data backfills (like filling in UNIDs) — plugins don't manage those.

## Backup

Back up the database before migrating — common sense, but worth putting in the plugin's README:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Don't keep backups in the web root** — `.sql` files get downloaded directly.

## Checklist

- [ ] Both `.mysql.sql` and `.sqlite.sql` written, both run locally
- [ ] File names start with `YYYYMMDD_`
- [ ] No ALTER on core tables
- [ ] No foreign keys pointing at core tables
- [ ] Commands end with readable output (a number or a sentence)
