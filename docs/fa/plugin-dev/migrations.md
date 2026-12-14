<h1>مهاجرت‌ها و دستورها</h1>

اگر افزونه می‌خواهد داده ذخیره کند، **جدول‌های خودش** را بسازد. ساختار جدول‌های هسته API افزونه نیست — با هر نسخه تغییر می‌کند و افزونه‌ها نباید به آن دست بزنند.

## فایل‌های مهاجرت

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

قانون نام‌گذاری: `<تاریخ>_<چه>.sql`؛ وقتی باید بین پایگاه‌های داده تفکیک قائل شوید، از پسوند `.mysql.sql` / `.sqlite.sql` استفاده کنید.

| پسوند | چه زمانی اجرا می‌شود |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` مانند `mysql` در نظر گرفته می‌شود) |
| `.sqlite.sql` | SQLite |
| `.sql` | روی هر دو اجرا می‌شود (SQL باید به شکلی نوشته شود که هر دو بفهمند) |

فایل‌ها به **ترتیب واژه‌نامه‌ای نام فایل** اجرا می‌شوند، پس پیشوند تاریخ باید قالب ثابت‌الطول مانند `YYYYMMDD` باشد؛ `2026-1-3` ننویسید.

اجرا:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

فایل‌های اجراشده در جدول `plugin_migrations` ثبت می‌شوند (کلید اصلی `plugin` + `filename`). فایل مهاجرت منتشرشده را **تغییر ندهید** — دوباره اجرا نمی‌شود، و تغییر آن هیچ اثری بر سایت‌هایی که قبلاً اجرایش کرده‌اند ندارد؛ فقط باعث می‌شود ساختار جدول‌های سایت‌های جدید با سایت‌های قدیمی فرق کند. برای تغییر، یک مورد جدید اضافه کنید.

## نکات نوشتن مهاجرت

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

چند تجربه:

- نام جدول بدون پیشوند (هسته هم نام جدول خام دارد).
- اگر می‌خواهید شماره‌ای به بیرون بدهید، `unid` اضافه کنید که با `\Nomen\Src\Unid::generate()` ساخته می‌شود؛ شناسه خودافزاینده را به کاربران نشان ندهید.
- اشاره `user_id` به `users.id` هسته مجاز است (مرجع است، نه تغییر)، اما **قید کلید خارجی اضافه نکنید**: هسته هنگام حذف کاربر نمی‌خواهد افزونه جلویش را بگیرد، افزونه خودش پس از حذف کاربر پاک‌سازی کند، یا ردیف‌های یتیم بگذارد.
- برای زمان به‌طور یکنواخت `datetime` استفاده کنید، نه `timestamp` (مسئله منطقه زمانی و سال ۲۰۳۸ در MySQL).
- ایندکس‌ها را بر اساس کوئری‌ها بسازید؛ نمونه‌هایی مانند `user_id` تقریباً همیشه لازم‌اند.

## دستورها

افزونه‌ها می‌توانند دستورهای CLI ثبت کنند تا داده‌ها را تکمیل، ایندکس‌ها را بازسازی یا تعمیرهای یک‌باره اجرا کنند:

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

قرارداد مقدار بازگشتی:

| بازگشت | خروجی |
| --- | --- |
| رشته | همان‌طور که هست چاپ می‌شود |
| عدد صحیح | `انجام شد (N)` |
| `null` | چیزی چاپ نمی‌شود |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

نام دستورها طبق عادت `<slug>:<عمل>` است. پردازش آرگومان‌ها با خودتان است: `$argv` کل دستور را در اختیارتان می‌گذارد؛ برای نوشتن چیزی مانند `php bin/nomen plugins example:sync --dry-run`، باید `$GLOBALS['argv']` را خودتان در تابع پردازش تجزیه کنید.

## تفاوت با مهاجرت‌های هسته

|  | هسته | افزونه |
| --- | --- | --- |
| دایرکتوری | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| دستور | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| جدول ثبت | نسخه در `app_meta` ثبت می‌شود | `plugin_migrations` |
| مسئول | نگهبانان هسته | نویسندگان افزونه |

`upgrade` کارهایی مانند ثبت شماره نسخه و بازگردانی داده (مثلاً تکمیل شماره‌های UNID) را هم انجام می‌دهد؛ افزونه‌ها نیازی به درگیری با آن ندارند.

## پشتیبان‌گیری

قبل از مهاجرت از پایگاه داده پشتیبان بگیرید — این کار بدیهی است، اما نوشتنش در README افزونه ارزشمند است:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**پشتیبان را در ریشه وب نگذارید**؛ فایل‌های `.sql` ممکن است مستقیماً دانلود شوند.

## فهرست بررسی

- [ ] هر دو فایل `.mysql.sql` و `.sqlite.sql` نوشته شده و هر دو محلی اجرا شده‌اند
- [ ] نام فایل با `YYYYMMDD_` شروع می‌شود
- [ ] هیچ ALTER روی جدول‌های هسته
- [ ] هیچ کلید خارجی به سمت جدول‌های هسته
- [ ] دستور در پایان خروجی قابل‌فهم می‌دهد (یک عدد یا یک جمله)
