<h1>Migrasi dan perintah</h1>

Jika plugin perlu menyimpan data, buatlah **tabel sendiri**. Struktur tabel inti bukan API plugin — ia berubah mengikuti versi, dan plugin tidak boleh menyentuhnya.

## File migrasi

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Aturan penamaan: `<tanggal>_<apa>.sql`; saat perlu membedakan basis data, gunakan akhiran `.mysql.sql` / `.sqlite.sql`.

| Akhiran | Kapan dijalankan |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` diperlakukan sebagai `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | Dijalankan di keduanya (SQL harus ditulis dalam bentuk yang dipahami keduanya) |

File dijalankan sesuai **urutan abjad nama file**, jadi prefiks tanggal harus berformat panjang tetap seperti `YYYYMMDD`, jangan tulis `2026-1-3`.

Menjalankan:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

File yang sudah dijalankan dicatat di tabel `plugin_migrations` (kunci utama `plugin` + `filename`). **Jangan mengubah** file migrasi yang sudah dirilis — file itu tidak akan dijalankan lagi, dan mengubahnya tidak berpengaruh apa pun pada situs yang sudah menjalankannya; hanya membuat struktur tabel situs baru berbeda dari situs lama. Kalau mau mengubah, tambahkan yang baru.

## Catatan menulis migrasi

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

- Nama tabel tanpa prefiks (inti juga memakai nama tabel polos).
- Untuk memunculkan nomor ke luar, tambahkan `unid` yang dibuat dengan `\Nomen\Src\Unid::generate()`; jangan memunculkan id auto-increment ke pengguna.
- `user_id` boleh menunjuk ke `users.id` milik inti (itu referensi, bukan perubahan), tetapi **jangan menambah constraint foreign key**: inti tidak ingin dihadang plugin saat menghapus pengguna, plugin membersihkan sendiri setelah pengguna dihapus, atau membiarkan baris yatim.
- Untuk waktu pakai `datetime` secara konsisten, jangan `timestamp` (masalah zona waktu dan 2038 di MySQL).
- Indeks dibuat sesuai kueri; yang seperti `user_id` hampir selalu diperlukan.

## Perintah

Plugin dapat mendaftarkan perintah CLI untuk mengisi data, membangun ulang indeks, atau menjalankan perbaikan sekali pakai:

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

Konvensi nilai kembali:

| Kembalian | Output |
| --- | --- |
| String | Dicetak apa adanya |
| Integer | `Selesai (N)` |
| `null` | Tidak mencetak apa pun |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Nama perintah mengikuti kebiasaan `<slug>:<aksi>`. Penanganan argumen terserah Anda: `$argv` berisi seluruh baris perintah; untuk bentuk seperti `php bin/nomen plugins example:sync --dry-run`, Anda perlu mengurai `$GLOBALS['argv']` sendiri di fungsi penanganan.

## Perbedaan dengan migrasi inti

|  | Inti | Plugin |
| --- | --- | --- |
| Direktori | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Perintah | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Tabel pencatatan | Versi dicatat di `app_meta` | `plugin_migrations` |
| Yang bertanggung jawab | Pemelihara inti | Penulis plugin |

`upgrade` juga mencatat nomor versi dan mengisi ulang data (misalnya melengkapi nomor UNID); plugin tidak perlu mengurusnya.

## Cadangan

Cadangkan basis data sebelum migrasi — ini hal mendasar, tetapi layak ditulis di README plugin:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Jangan menaruh cadangan di web root**; file `.sql` bisa langsung diunduh.

## Daftar periksa

- [ ] File `.mysql.sql` dan `.sqlite.sql` keduanya ditulis, dan keduanya sudah dijalankan di lokal
- [ ] Nama file diawali `YYYYMMDD_`
- [ ] Tidak ada ALTER pada tabel inti
- [ ] Tidak ada foreign key yang menunjuk ke tabel inti
- [ ] Perintah memberi output yang bisa dipahami saat selesai (angka atau satu kalimat)
