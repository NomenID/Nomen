<h1>การย้ายข้อมูล (Migration) และคำสั่ง</h1>

หากปลั๊กอินต้องเก็บข้อมูล ให้สร้าง**ตารางของตัวเอง** โครงสร้างตารางของแกนกลาง (core) ไม่ใช่ API ของปลั๊กอิน มันเปลี่ยนตามเวอร์ชัน และปลั๊กอินต้องไม่แตะต้องมัน

## ไฟล์ migration

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

กฎการตั้งชื่อ: `<วันที่>_<สิ่งที่ทำ>.sql` หากต้องแยกฐานข้อมูล ให้ใช้ส่วนต่อท้าย `.mysql.sql` / `.sqlite.sql`

| ส่วนต่อท้าย | เมื่อใดที่จะรัน |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (ถือว่า `mariadb` เป็น `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | รันทั้งสองแบบ (ต้องเขียน SQL ในรูปแบบที่ทั้งสองรู้จัก) |

รันตาม**ลำดับพจนานุกรมของชื่อไฟล์** ดังนั้นคำนำหน้าวันที่ต้องเป็นรูปแบบความยาวคงที่ เช่น `YYYYMMDD` — อย่าเขียน `2026-1-3`

รัน:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

ไฟล์ที่รันแล้วจะถูกบันทึกในตาราง `plugin_migrations` (คีย์หลัก `plugin` + `filename`) ไฟล์ migration ที่เผยแพร่ไปแล้ว**อย่าแก้** — มันจะไม่ถูกรันซ้ำ การแก้ไม่มีผลกับไซต์ที่รันไปแล้ว มีแต่จะทำให้โครงสร้างตารางของไซต์ใหม่ต่างจากไซต์เก่า อยากเปลี่ยนให้เพิ่มไฟล์ใหม่

## ข้อควรระวังตอนเขียน migration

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

ประสบการณ์สองสามข้อ:

- ชื่อตารางไม่ต้องมีคำนำหน้า (แกนกลางก็ใช้ชื่อเปล่า ๆ เหมือนกัน)
- ถ้าต้องเปิดเลขให้ภายนอก ให้เพิ่ม `unid` สร้างด้วย `\Nomen\Src\Unid::generate()` อย่าเปิด id แบบเพิ่มอัตโนมัติให้ผู้ใช้
- `user_id` อ้างถึง `users.id` ของแกนกลางได้ (เป็นการอ้างอิง ไม่ใช่การแก้ไข) แต่**อย่าเพิ่ม foreign key constraint**: แกนกลางไม่อยากถูกปลั๊กอินขวางตอนลบผู้ใช้ ปลั๊กอินต้องจัดการทำความสะอาดเองหลังผู้ใช้ถูกลบ หรือปล่อยแถวที่ไม่มีเจ้าของไว้ก็ได้
- เวลาใช้ `datetime` เสมอ อย่าใช้ `timestamp` (ปัญหา timezone และปี 2038 ใน MySQL)
- สร้าง index ตาม query `user_id` แบบนี้แทบจำเป็นเสมอ

## คำสั่ง

ปลั๊กอินลงทะเบียนคำสั่ง CLI ได้ ใช้เติมข้อมูล สร้าง index ใหม่ หรือรันการซ่อมแซมครั้งเดียว:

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

ข้อตกลงเรื่องค่าที่คืนกลับ:

| ค่าที่คืน | เอาต์พุต |
| --- | --- |
| สตริง | พิมพ์ตามนั้นเลย |
| จำนวนเต็ม | `完成（N）` |
| `null` | ไม่พิมพ์อะไรเลย |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

ชื่อคำสั่งตามธรรมเนียมคือ `<slug>:<การกระทำ>` การจัดการพารามิเตอร์ทำเอง: `$argv` มีคำสั่งทั้งคำสั่ง รูปแบบเช่น `php bin/nomen plugins example:sync --dry-run` ต้องแยกวิเคราะห์ `$GLOBALS['argv']` เองในฟังก์ชันจัดการ

## ต่างจาก migration ของแกนกลางอย่างไร

|  | แกนกลาง | ปลั๊กอิน |
| --- | --- | --- |
| ไดเรกทอรี | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| คำสั่ง | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| ตารางบันทึก | เวอร์ชันบันทึกใน `app_meta` | `plugin_migrations` |
| ใครรับผิดชอบ | ผู้ดูแลแกนกลาง | ผู้เขียนปลั๊กอิน |

`upgrade` ยังทำอย่างอื่นด้วย — บันทึกเลขเวอร์ชัน เติมข้อมูล (เช่น ไล่เลข UNID ให้ครบ) — ปลั๊กอินไม่ต้องยุ่ง

## การสำรองข้อมูล

ก่อน migration ให้สำรองฐานข้อมูลก่อน เป็นเรื่องธรรมดาแต่น่าเขียนไว้ใน README ของปลั๊กอิน:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**อย่าเก็บข้อมูลสำรองไว้ใน web root** ไฟล์ `.sql` จะถูกดาวน์โหลดตรง ๆ ได้

## รายการตรวจสอบ

- [ ] เขียนทั้ง `.mysql.sql` และ `.sqlite.sql` และรันทั้งสองแบบในเครื่องแล้ว
- [ ] ชื่อไฟล์ขึ้นต้นด้วย `YYYYMMDD_`
- [ ] ไม่ได้ ALTER ตารางของแกนกลาง
- [ ] ไม่ได้เพิ่ม foreign key ชี้ไปตารางของแกนกลาง
- [ ] คำสั่งรันเสร็จให้ผลลัพธ์ที่อ่านรู้เรื่อง (ตัวเลขหรือประโยคสั้น ๆ)
