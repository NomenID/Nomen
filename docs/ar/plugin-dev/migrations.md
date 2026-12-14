<h1>الترحيلات والأوامر</h1>

إذا احتاجت الإضافة إلى تخزين بيانات، فأنشئ **جداول خاصة بها**. بنية جداول النواة ليست واجهة برمجة للإضافات — فهي تتغير مع كل إصدار، ولا يجوز للإضافات لمسها.

## ملفات الترحيل

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

قاعدة التسمية: `<التاريخ>_<ماذا>.sql`؛ وعند الحاجة إلى التمييز بين قواعد البيانات، استخدم اللاحقة `.mysql.sql` / `.sqlite.sql`.

| اللاحقة | متى يُشغَّل |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` يُعامل كـ `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | يُشغَّل على الاثنين (يجب كتابة SQL بصيغة يفهمها الاثنان) |

تُنفَّذ الملفات حسب **الترتيب المعجمي لاسم الملف**، لذا يجب أن تكون بادئة التاريخ بصيغة ثابتة الطول مثل `YYYYMMDD`، لا تكتب `2026-1-3`.

التشغيل:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

تُسجَّل الملفات التي تم تشغيلها في جدول `plugin_migrations` (المفتاح الأساسي `plugin` + `filename`). **لا تعدّل** ملف ترحيل صدر بالفعل — فهو لن يُشغَّل مرة أخرى، ولا تأثير لتعديله على المواقع التي شغّلته؛ بل سيجعل بنية جداول المواقع الجديدة مختلفة عن القديمة. إذا أردت تعديلًا، أضف ملفًا جديدًا.

## ملاحظات حول كتابة الترحيلات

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

بضع تجارب:

- أسماء الجداول بلا بادئة (النواة تستخدم أيضًا أسماء جداول مجردة).
- إذا أردت إظهار رقم للخارج، أضف `unid` المولَّد عبر `\Nomen\Src\Unid::generate()`، ولا تكشف معرف التزايد التلقائي للمستخدمين.
- من المقبول أن يشير `user_id` إلى `users.id` في النواة (إنه مرجع، لا تعديل)، لكن **لا تضف قيود مفاتيح أجنبية**: النواة لا تريد أن تعترضها إضافة عند حذف المستخدمين، الإضافة تنظف بنفسها بعد حذف المستخدم، أو تترك صفوفًا يتيمة.
- استخدم `datetime` بشكل موحد للوقت، ولا تستخدم `timestamp` (مشكلات المنطقة الزمنية وسنة 2038 في MySQL).
- أنشئ الفهارس حسب الاستعلامات؛ ما يشبه `user_id` مطلوب في كل الأحوال تقريبًا.

## الأوامر

يمكن للإضافات تسجيل أوامر CLI لاستكمال البيانات أو إعادة بناء الفهارس أو تشغيل إصلاحات لمرة واحدة:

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

اصطلاح القيمة المرجعة:

| الإرجاع | المخرجات |
| --- | --- |
| سلسلة نصية | تُطبع كما هي |
| عدد صحيح | `اكتمل (N)` |
| `null` | لا يُطبع شيء |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

أسماء الأوامر تتبع العادة `<slug>:<إجراء>`. معالجة الوسائط مسؤوليتك: `$argv` يحتوي على الأمر كاملًا؛ لكتابة مثل `php bin/nomen plugins example:sync --dry-run`، ستحتاج إلى تحليل `$GLOBALS['argv']` بنفسك داخل دالة المعالجة.

## الفرق عن ترحيلات النواة

|  | النواة | الإضافة |
| --- | --- | --- |
| الدليل | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| الأمر | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| جدول التسجيل | يُسجَّل الإصدار في `app_meta` | `plugin_migrations` |
| من المسؤول | مطوّرو النواة | مؤلفو الإضافات |

يقوم `upgrade` أيضًا بتسجيل رقم الإصدار وردّ البيانات (مثل استكمال أرقام UNID)؛ لا علاقة للإضافات بهذه الأمور.

## النسخ الاحتياطي

انسخ قاعدة البيانات احتياطيًا قبل الترحيل — هذا أمر بديهي، لكن يستحق الكتابة في README الخاص بالإضافة:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**لا تضع النسخ الاحتياطية داخل جذر الويب**؛ يمكن تنزيل ملفات `.sql` مباشرة.

## قائمة الفحص

- [ ] كُتب ملفا `.mysql.sql` و`.sqlite.sql` معًا، وشُغِّلا كلاهما محليًا
- [ ] اسم الملف يبدأ بـ `YYYYMMDD_`
- [ ] لا يوجد ALTER على جداول النواة
- [ ] لا توجد مفاتيح أجنبية تشير إلى جداول النواة
- [ ] يعطي الأمر مخرجات مفهومة عند الانتهاء (رقمًا أو جملة واحدة)
