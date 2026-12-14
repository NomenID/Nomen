<h1>遷移與命令</h1>

外掛要存資料就建**自己的資料表**。核心的資料表結構不是外掛 API，會跟著版本改，外掛不能碰。

## 遷移檔案

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

命名規則：`<日期>_<做了什麼>.sql`，需要區分資料庫時用 `.mysql.sql` / `.sqlite.sql` 後綴。

| 後綴 | 什麼時候跑 |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB（`mariadb` 當成 `mysql` 處理） |
| `.sqlite.sql` | SQLite |
| `.sql` | 兩種都跑（SQL 得寫成兩邊都認得的形式） |

按**檔名辭典序**執行，所以日期前綴必須是 `YYYYMMDD` 這種定長格式，別寫 `2026-1-3`。

跑：

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

跑過的檔案記在 `plugin_migrations` 資料表（`plugin` + `filename` 主鍵）。已經發布的遷移檔案**不要改**——它不會重跑， 改了對已經跑過的站台沒有任何效果，只會讓新站台和舊站台的資料表結構不一樣。要改就加一條新的。

## 寫遷移的注意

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

幾條經驗：

- 資料表名稱不加前綴（核心也是裸表名）。
- 要對外露編號就加 `unid`，用 `\Nomen\Src\Unid::generate()` 產生，別把自增 id 露給使用者。
- `user_id` 指核心的 `users.id` 是可以的（引用，不是修改），但**別加外鍵約束**：核心刪使用者時不希望被外掛攔住， 外掛自己在使用者刪除後清理，或者留著孤兒列。
- 時間統一 `datetime`，別用 `timestamp`（MySQL 的時區和 2038 問題）。
- 索引按查詢建，`user_id` 這類基本都要。

## 命令

外掛可以註冊 CLI 命令，用來補資料、重建索引、跑一次性修復：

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

回傳值約定：

| 回傳 | 輸出 |
| --- | --- |
| 字串 | 原樣印出 |
| 整數 | `完成（N）` |
| `null` | 什麼都不印 |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

命令名習慣 `<slug>:<動作>`。參數處理自己來：`$argv` 裡能拿到整條命令，`php bin/nomen plugins example:sync --dry-run` 這種寫法需要自己在處理函式裡解析 `$GLOBALS['argv']`。

## 和核心遷移的區別

|  | 核心 | 外掛 |
| --- | --- | --- |
| 目錄 | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| 命令 | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| 記錄表 | 版本記錄在 `app_meta` | `plugin_migrations` |
| 誰負責 | 核心維護者 | 外掛作者 |

`upgrade` 還會做版本號記錄、資料回填（比如 UNID 補號）這些事，外掛不用管。

## 備份

遷移前先備份資料庫，這是常識但值得寫在外掛的 README 裡：

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**備份別放在 web root 裡**，`.sql` 檔案會被直接下載。

## 檢查清單

- [ ] `.mysql.sql` 和 `.sqlite.sql` 兩份都寫了，本機兩種都跑過
- [ ] 檔名是 `YYYYMMDD_` 開頭
- [ ] 沒 ALTER 核心資料表
- [ ] 沒加指向核心資料表的外鍵
- [ ] 命令跑完給出能看懂的輸出（數字或一句話）
