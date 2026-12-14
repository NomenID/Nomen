<h1>Di trú và lệnh</h1>

Plugin cần lưu dữ liệu thì hãy tạo **bảng riêng của plugin**. Cấu trúc bảng của lõi không phải API dành cho plugin, nó thay đổi theo từng phiên bản và plugin không được đụng vào.

## Tệp migration

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Quy tắc đặt tên: `<ngày>_<nội dung>.sql`; khi cần phân biệt cơ sở dữ liệu thì dùng hậu tố `.mysql.sql` / `.sqlite.sql`.

| Hậu tố | Chạy khi nào |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` được xử lý như `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | Chạy cho cả hai (SQL phải viết dạng cả hai đều nhận) |

Các tệp chạy theo **thứ tự từ điển của tên tệp**, nên tiền tố ngày phải là định dạng độ dài cố định như `YYYYMMDD` — đừng viết `2026-1-3`.

Chạy:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

Các tệp đã chạy được ghi vào bảng `plugin_migrations` (khóa chính `plugin` + `filename`). Tệp migration đã phát hành **đừng sửa** — nó sẽ không chạy lại, sửa sẽ không có tác dụng gì với site đã chạy, chỉ khiến cấu trúc bảng của site mới khác site cũ. Muốn đổi thì thêm một tệp mới.

## Lưu ý khi viết migration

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

Vài kinh nghiệm:

- Tên bảng không thêm tiền tố (lõi cũng dùng tên trần).
- Cần lộ mã số ra ngoài thì thêm `unid`, dùng `\Nomen\Src\Unid::generate()` để sinh, đừng để lộ id tự tăng cho người dùng.
- `user_id` trỏ tới `users.id` của lõi thì được (là tham chiếu, không phải sửa đổi), nhưng **đừng thêm ràng buộc khóa ngoài**: lõi không muốn bị plugin chặn khi xóa người dùng, plugin tự dọn dẹp sau khi người dùng bị xóa, hoặc cứ để lại các dòng mồ côi.
- Thời gian thống nhất dùng `datetime`, đừng dùng `timestamp` (vấn đề múi giờ và năm 2038 của MySQL).
- Chỉ mục dựng theo truy vấn, mấy cái như `user_id` hầu như lúc nào cũng cần.

## Lệnh

Plugin có thể đăng ký lệnh CLI để bổ sung dữ liệu, dựng lại chỉ mục, chạy sửa chữa một lần:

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

Quy ước giá trị trả về:

| Giá trị trả về | Đầu ra |
| --- | --- |
| Chuỗi | In nguyên văn |
| Số nguyên | `Xong (N)` |
| `null` | Không in gì |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Tên lệnh theo thói quen là `<slug>:<hành động>`. Xử lý tham số tự lo: `$argv` chứa cả dòng lệnh, còn cách viết như `php bin/nomen plugins example:sync --dry-run` thì cần tự phân tích `$GLOBALS['argv']` trong hàm xử lý.

## Khác biệt với migration của lõi

|  | Lõi | Plugin |
| --- | --- | --- |
| Thư mục | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Lệnh | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Bảng ghi chép | phiên bản ghi trong `app_meta` | `plugin_migrations` |
| Ai chịu trách nhiệm | người bảo trì lõi | tác giả plugin |

`upgrade` còn lo ghi số phiên bản và điền bù dữ liệu (ví dụ cấp bù UNID) — plugin không cần bận tâm.

## Sao lưu

Sao lưu cơ sở dữ liệu trước khi migration — chuyện hiển nhiên nhưng đáng ghi vào README của plugin:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Đừng để bản sao lưu trong web root** — tệp `.sql` sẽ bị tải trực tiếp.

## Danh sách kiểm tra

- [ ] Cả `.mysql.sql` và `.sqlite.sql` đều đã viết, cả hai đều chạy thử trên máy local
- [ ] Tên tệp bắt đầu bằng `YYYYMMDD_`
- [ ] Không ALTER bảng của lõi
- [ ] Không thêm khóa ngoài trỏ tới bảng của lõi
- [ ] Lệnh chạy xong cho đầu ra dễ hiểu (một con số hoặc một câu)
