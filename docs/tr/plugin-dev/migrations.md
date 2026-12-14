<h1>Geçişler (Migration) ve komutlar</h1>

Eklenti veri saklayacaksa **kendi tablolarını** oluştursun. Çekirdeğin tablo yapısı eklenti API'si değildir; sürümle birlikte değişir ve eklentiler ona dokunamaz.

## Geçiş dosyaları

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Adlandırma kuralı: `<tarih>_<ne yapıldığı>.sql`; veritabanlarını ayırt etmeniz gerekiyorsa `.mysql.sql` / `.sqlite.sql` soneklerini kullanın.

| Sonek | Ne zaman çalıştırılır |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb`, `mysql` gibi ele alınır) |
| `.sqlite.sql` | SQLite |
| `.sql` | İkisinde de çalıştırılır (SQL, ikisinin de tanıyacağı biçimde yazılmalı) |

Dosyalar **dosya adının sözlük sırasına göre** çalıştırılır, bu yüzden tarih öneki `YYYYMMDD` gibi sabit uzunlukta olmalı — `2026-1-3` yazmayın.

Çalıştırma:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

Çalıştırılan dosyalar `plugin_migrations` tablosuna kaydedilir (birincil anahtar `plugin` + `filename`). Yayımlanmış geçiş dosyalarını**değiştirmeyin** — bir daha çalıştırılmazlar. Değiştirmek, onları zaten çalıştırmış sitelerde hiçbir etki yaratmaz; sadece yeni sitelerin tablo yapısının eski sitelerden farklı olmasına yol açar. Değişiklik gerekiyorsa yeni bir dosya ekleyin.

## Geçiş yazarken dikkat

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

Birkaç deneyim:

- Tablo adlarında önek olmaz (çekirdek de çıplak tablo adları kullanır).
- Dışarı numara göstermeniz gerekiyorsa `unid` ekleyin ve `\Nomen\Src\Unid::generate()` ile üretin; otomatik artan id'yi kullanıcılara açmayın.
- `user_id` çekirdeğin `users.id` alanını gösterebilir (referans, değişiklik değil), ama **yabancı anahtar kısıtı eklemeyin**: çekirdek, kullanıcıları silerken eklentiler tarafından engellenmek istemez, bu yüzden eklenti, kullanıcı silindikten sonra kendisi temizlik yapsın ya da sahipsiz satırları bıraksın.
- Zaman her zaman `datetime`, `timestamp` değil (MySQL'de saat dilimi ve 2038 sorunu).
- İndeksleri sorgulara göre kurun; `user_id` gibi olanlar neredeyse her zaman gerekir.

## Komutlar

Eklentiler, veri doldurmak, indeksleri yeniden kurmak veya tek seferlik onarımlar yapmak için CLI komutları kaydedebilir:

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

Dönüş değeri sözleşmesi:

| Dönüş | Çıktı |
| --- | --- |
| Dize | Olduğu gibi yazdırılır |
| Tam sayı | `完成（N）` |
| `null` | Hiçbir şey yazdırmaz |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Komut adları geleneksel olarak `<slug>:<eylem>` biçimindedir. Parametre işleme size kalmış: `$argv` içinde komutun tamamı vardır; `php bin/nomen plugins example:sync --dry-run` gibi bir yazım, işleme fonksiyonunda `$GLOBALS['argv']` öğesini kendiniz ayrıştırmanızı gerektirir.

## Çekirdek geçişlerinden farkı

|  | Çekirdek | Eklenti |
| --- | --- | --- |
| Dizin | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Komut | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Kayıt tablosu | Sürüm `app_meta` içinde kaydedilir | `plugin_migrations` |
| Kim sorumlu | Çekirdek bakımcıları | Eklenti yazarı |

`upgrade` başka işler de yapar — sürüm numarasını kaydetmek, verileri geri doldurmak (örneğin UNID numaralarını tamamlamak) — eklentinin bunlarla işi yok.

## Yedekleme

Geçişten önce veritabanını yedekleyin; bu bilinen bir şey ama eklentinin README'sine yazmaya değer:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Yedeği web root'a koymayın**; `.sql` dosyaları doğrudan indirilebilir.

## Kontrol listesi

- [ ] Hem `.mysql.sql` hem `.sqlite.sql` yazıldı ve ikisi de yerelde çalıştırıldı
- [ ] Dosya adı `YYYYMMDD_` ile başlıyor
- [ ] Çekirdek tablolarında ALTER yok
- [ ] Çekirdek tablolarına işaret eden yabancı anahtar yok
- [ ] Komut bitince anlaşılır bir çıktı veriyor (bir sayı ya da bir cümle)
