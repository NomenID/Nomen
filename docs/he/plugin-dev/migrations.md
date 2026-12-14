<h1>מיגרציות ופקודות</h1>

אם תוסף צריך לשמור נתונים, הוא יוצר **טבלאות משלו**. מבנה הטבלאות של הליבה אינו API לתוספים — הוא משתנה עם כל גרסה, ותוספים אסור לגעת בו.

## קבצי מיגרציה

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

כלל שמות: `<תאריך>_<מה>.sql`; כשצריך להבדיל בין מסדי נתונים, השתמשו בסיומת `.mysql.sql` / `.sqlite.sql`.

| סיומת | מתי הוא רץ |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` מטופל כמו `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | רץ על שניהם (יש לכתוב את ה-SQL בצורה ששניהם מבינים) |

הקבצים רצים לפי **סדר לקסיקוגרפי של שם הקובץ**, לכן קידומת התאריך חייבת להיות בפורמט באורך קבוע כמו `YYYYMMDD` — אל תכתבו `2026-1-3`.

הרצה:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

קבצים שכבר רצו נרשמים בטבלת `plugin_migrations` (מפתח ראשי `plugin` + `filename`). **אל תשנו** קובץ מיגרציה שכבר פורסם — הוא לא ירוץ שוב, ולשינוי אין כל השפעה על אתרים שכבר הריצו אותו; הוא רק יגרום למבנה הטבלאות של אתרים חדשים להיות שונה מזה של אתרים ישנים. אם רוצים לשנות, מוסיפים קובץ חדש.

## הערות לכתיבת מיגרציות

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

כמה ניסיון מצטבר:

- שמות טבלאות ללא קידומת (גם הליבה משתמשת בשמות טבלאות חשופים).
- כדי לחשוף מספר כלפי חוץ, הוסיפו `unid`, שנוצר עם `\Nomen\Src\Unid::generate()`; אל תחשיפו למשתמשים את המזהה האוטו-אינקרמנטלי.
- זה תקין ש-`user_id` יצביע אל `users.id` של הליבה (זו הפניה, לא שינוי), אבל **אל תוסיפו אילוצי מפתח זר**: הליבה לא רוצה שתוסף יחסום אותה כשמשתמשים נמחקים, התוסף מנקה בעצמו אחרי מחיקת המשתמש, או משאיר שורות יתומות.
- לזמנים השתמשו באופן אחיד ב-`datetime`, לא ב-`timestamp` (בעיות אזור זמן ושנת 2038 ב-MySQL).
- צרו אינדקסים לפי השאילתות; כאלה כמו `user_id` דרושים כמעט תמיד.

## פקודות

תוספים יכולים לרשום פקודות CLI כדי להשלים נתונים, לבנות אינדקסים מחדש או להריץ תיקונים חד-פעמיים:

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

מוסכמת ערך החזרה:

| החזרה | פלט |
| --- | --- |
| מחרוזת | מודפסת כמו שהיא |
| מספר שלם | `הושלם (N)` |
| `null` | שום דבר לא מודפס |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

שמות הפקודות נוהגים לפי `<slug>:<פעולה>`. הטיפול בארגומנטים הוא עליכם: `$argv` מכיל את כל הפקודה; לכתיבה כמו `php bin/nomen plugins example:sync --dry-run`, תצטרכו לנתח את `$GLOBALS['argv']` בעצמכם בתוך פונקציית הטיפול.

## ההבדל ממיגרציות הליבה

|  | הליבה | תוסף |
| --- | --- | --- |
| ספרייה | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| פקודה | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| טבלת רישום | הגרסה נרשמת ב-`app_meta` | `plugin_migrations` |
| מי אחראי | מתחזקי הליבה | כותבי התוספים |

`upgrade` עושה גם רישום של מספר גרסה ומילוי נתונים (למשל השלמת מספרי UNID); לתוספים אין צורך להתעסק בזה.

## גיבויים

גבו את מסד הנתונים לפני מיגרציה — זה מובן מאליו, אבל כדאי לכתוב זאת ב-README של התוסף:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**אל תשימו גיבויים בשורש ה-web**; קבצי `.sql` עלולים להורדה ישירה.

## רשימת בדיקה

- [ ] נכתבו גם `.mysql.sql` וגם `.sqlite.sql`, ושניהם רצו מקומית
- [ ] שם הקובץ מתחיל ב-`YYYYMMDD_`
- [ ] אין ALTER על טבלאות הליבה
- [ ] אין מפתחות זרים המצביעים לטבלאות הליבה
- [ ] הפקודה נותנת פלט מובן בסיום (מספר או משפט אחד)
