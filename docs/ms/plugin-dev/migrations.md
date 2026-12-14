<h1>Migrasi dan arahan</h1>

Jika pemalam perlu menyimpan data, bina **jadual sendiri**. Struktur jadual teras bukan API pemalam; ia berubah mengikut versi dan pemalam tidak boleh menyentuhnya.

## Fail migrasi

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Peraturan penamaan: `<tarikh>_<apa yang dibuat>.sql`; jika perlu membezakan pangkalan data, gunakan akhiran `.mysql.sql` / `.sqlite.sql`.

| Akhiran | Bila dijalankan |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` dilayan sebagai `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | Dijalankan pada kedua-duanya (SQL mesti ditulis dalam bentuk yang kedua-duanya faham) |

Fail dijalankan mengikut **susunan kamus nama fail**, jadi awalan tarikh mesti dalam format panjang tetap seperti `YYYYMMDD` — jangan tulis `2026-1-3`.

Jalankan:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

Fail yang sudah dijalankan direkod dalam jadual `plugin_migrations` (kunci utama `plugin` + `filename`). Fail migrasi yang sudah diterbitkan **jangan ubah** — ia tidak akan dijalankan semula. Mengubahnya tiada kesan pada tapak yang sudah menjalankannya, cuma menjadikan struktur jadual tapak baharu berbeza daripada tapak lama. Nak ubah, tambah fail baharu.

## Nota semasa menulis migrasi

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

Beberapa pengalaman:

- Nama jadual tanpa awalan (teras pun guna nama kosong).
- Nak dedah nombor kepada luar, tambah `unid` dan jana dengan `\Nomen\Src\Unid::generate()`; jangan dedah id auto-inkremen kepada pengguna.
- `user_id` boleh merujuk `users.id` teras (rujukan, bukan ubah suai), tetapi **jangan tambah kekangan kunci asing**: teras tidak mahu disekat pemalam semasa memadam pengguna, jadi pemalam bersihkan sendiri selepas pengguna dipadam, atau biarkan baris yatim.
- Masa sentiasa `datetime`, jangan `timestamp` (masalah zon waktu dan 2038 dalam MySQL).
- Indeks bina mengikut pertanyaan; yang macam `user_id` hampir selalu perlu.

## Arahan

Pemalam boleh mendaftar arahan CLI untuk mengisi data, membina semula indeks, atau menjalankan pembaikan sekali sahaja:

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

Konvensyen nilai pulangan:

| Pulangan | Output |
| --- | --- |
| Rentetan | Dicetak seadanya |
| Integer | `完成（N）` |
| `null` | Tiada apa-apa dicetak |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Nama arahan lazimnya `<slug>:<tindakan>`. Pemprosesan parameter terpulang kepada anda: `$argv` mengandungi keseluruhan arahan; bentuk seperti `php bin/nomen plugins example:sync --dry-run` memerlukan anda menghurai `$GLOBALS['argv']` sendiri dalam fungsi pemprosesan.

## Perbezaan daripada migrasi teras

|  | Teras | Pemalam |
| --- | --- | --- |
| Direktori | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Arahan | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Jadual rekod | Versi direkod dalam `app_meta` | `plugin_migrations` |
| Siapa yang bertanggungjawab | Penyelenggara teras | Pengarang pemalam |

`upgrade` juga melakukan perkara seperti merekod nombor versi dan mengisi semula data (misalnya melengkapkan nombor UNID); pemalam tidak perlu risau.

## Sandaran

Sandarkan pangkalan data sebelum migrasi — ini perkara asas tetapi wajar ditulis dalam README pemalam:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Jangan letak sandaran dalam web root**; fail `.sql` boleh dimuat turun terus.

## Senarai semak

- [ ] Kedua-dua `.mysql.sql` dan `.sqlite.sql` ditulis, dan kedua-duanya dijalankan di tempatan
- [ ] Nama fail bermula dengan `YYYYMMDD_`
- [ ] Tiada ALTER pada jadual teras
- [ ] Tiada kunci asing yang menunjuk ke jadual teras
- [ ] Arahan memberi output yang boleh difahami selepas selesai (nombor atau satu ayat)
