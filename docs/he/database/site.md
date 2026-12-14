# טבלאות נתונים: אתרים ותוכן

> דף זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי הקוד — עריכות ידניות יוחלפו.
>
> מקור: `database/schema.sql` ו-`docs-internal/docmeta/tables.json`

## אתרים ותוכן

### site_settings

הגדרות אתר שניתן לשנות מעמוד "הגדרות" בלוח הניהול. מאוחסנות כצמדי מפתח-ערך, ועוקפות את ברירות המחדל בעלות אותו שם ב-`config/`.

| שדה | סוג | בר-אפס | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `k` | VARCHAR(64) | לא | — | — |
| `v` | TEXT | לא | — | — |

אינדקסים: מפתח ראשי `PRIMARY` (k)

### app_meta

מטא-מידע של האתר. מתעד את הגרסה המותקנת ואת מצב השדרוג; `php bin/nomen upgrade` משתמש בו כדי לקבוע אם יש מיגרציות להריץ.

| שדה | סוג | בר-אפס | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `k` | VARCHAR(64) | לא | — | — |
| `v` | TEXT | לא | — | — |

אינדקסים: מפתח ראשי `PRIMARY` (k)

### activity_logs

יומן פעילות. כניסות, שינויי סיסמה ופעולות בלוח הניהול נרשמות כאן; לוח הניהול מציג לפי UNID, ותוספים כותבים דרכו `ActivityLog::record`.

| שדה | סוג | בר-אפס | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | BIGINT | לא | — | מפתח ראשי אוטומטי |
| `unid` | CHAR(26) | לא | — | מזהה חיצוני (ULID באורך 26 תווים; הממשק מציג רק את זה) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | לא | user | — |
| `actor_id` | INT | כן | NULL | — |
| `actor_username` | VARCHAR(64) | כן | NULL | — |
| `action` | VARCHAR(64) | לא | — | — |
| `category` | VARCHAR(32) | לא | — | — |
| `level` | VARCHAR(16) | לא | blue | — |
| `target_type` | VARCHAR(32) | כן | NULL | — |
| `target_id` | VARCHAR(64) | כן | NULL | — |
| `target_name` | VARCHAR(255) | כן | NULL | — |
| `summary` | VARCHAR(255) | כן | NULL | — |
| `changes` | MEDIUMTEXT | כן | — | — |
| `ip_address` | VARCHAR(45) | כן | NULL | IP של הלקוח |
| `user_agent` | VARCHAR(500) | כן | NULL | UA של הלקוח |
| `device_name` | VARCHAR(100) | כן | NULL | — |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |

אינדקסים: ייחודי `uk_unid` (unid); מפתח ראשי `PRIMARY` (id); רגיל `idx_actor` (actor_type, actor_id, created_at); רגיל `idx_action` (action, created_at); רגיל `idx_category` (category, created_at); רגיל `idx_level` (level, created_at); רגיל `idx_created` (created_at)

### notifications

התראות בתוך האתר. `notification.created` מופעל רק לאחר הכנסת הרשומה למסד הנתונים; שליחת המייל נקבעת לפי מתג הקטגוריות של המשתמש.

| שדה | סוג | בר-אפס | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | BIGINT | לא | — | מפתח ראשי אוטומטי |
| `user_id` | INT | לא | — | החשבון המשויך (`users.id`) |
| `category` | VARCHAR(20) | לא | — | — |
| `title` | VARCHAR(190) | לא | — | — |
| `body` | TEXT | לא | — | — |
| `link` | VARCHAR(500) | כן | NULL | — |
| `link_text` | VARCHAR(50) | כן | NULL | — |
| `dedupe_key` | VARCHAR(64) | כן | NULL | — |
| `email_sent_at` | DATETIME | כן | NULL | זמן |
| `read_at` | DATETIME | כן | NULL | זמן |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `uk_user_dedupe` (user_id, dedupe_key); רגיל `idx_user_read` (user_id, read_at)

### user_notification_settings

מתגים לקטגוריות התראות. היעדר רשומות פירושו שהכל עובד עם ברירות המחדל; שורה נשמרת רק לקטגוריה שהמשתמש שינה.

| שדה | סוג | בר-אפס | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `user_id` | INT | לא | — | החשבון המשויך (`users.id`) |
| `notify_system_important` | TINYINT | לא | 1 | — |
| `notify_system_general` | TINYINT | לא | 0 | — |
| `notify_system_interact` | TINYINT | לא | 0 | — |
| `updated_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן שינוי אחרון |

אינדקסים: מפתח ראשי `PRIMARY` (user_id)

### cache_items

טבלה המשמשת את מנהל ההתקן של מטמון מסד הנתונים. כש-Redis לא מוגדר, המטמון נשמר כאן; לכל מפתח נשמרים זמן התפוגה והערך המסודרל.

| שדה | סוג | בר-אפס | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `k` | VARCHAR(191) | לא | — | — |
| `v` | MEDIUMTEXT | לא | — | — |
| `expires_at` | INT | לא | — | זמן |

אינדקסים: מפתח ראשי `PRIMARY` (k); רגיל `idx_expires_at` (expires_at)

### scheduled_tasks

מצב הריצה של משימות מתוזמנות. שורה אחת לכל משימה; נרשמים המרווח, זמן הריצה הבא, נעילת התפוסה והתוצאה האחרונה. כל עמודות הזמן הן חותמות Unix.

| שדה | סוג | בר-אפס | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `name` | VARCHAR(64) | לא | — | מזהה המשימה; זה של הליבה הוא `core.tick`, ותוספים משתמשים ב-`slug.name` |
| `interval_seconds` | INT | לא | 300 | המרווח שהוכרז על ידי המשימה; מיועד לתצוגה בלוח הניהול בלבד — זמן ההרצה בפועל נקבע לפי `next_run_at` |
| `next_run_at` | BIGINT | לא | 0 | מועד היעד הבא; 0 פירושו שהיא תרוץ בפעימת הלב הבאה |
| `running_until` | BIGINT | לא | 0 | זמן התפוגה של נעילת התפוסה; 0 פירושו פנוי |
| `last_run_at` | BIGINT | לא | 0 | זמן תחילת הריצה האחרונה |
| `last_finished_at` | BIGINT | לא | 0 | זמן סיום הריצה האחרונה |
| `last_status` | VARCHAR(16) | לא | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | לא | '' | הודעת השגיאה מהכשל האחרון; נמחקת עם הצלחה |
| `failures` | INT | לא | 0 | מספר הכשלונות הרצופים; מתאפס עם הצלחה אחת |

אינדקסים: מפתח ראשי `PRIMARY` (name)

### scheduled_queue

תור משימות חד-פעמי. `Schedule::soon()` כותב לכאן את מזהה המשימה, ה-payload ומועד היעד; פעימת הלב הבאה מבצעת אותו. הקולבקים נרשמים ב-`schedule.handlers`; closures לא נשמרים.

| שדה | סוג | בר-אפס | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | BIGINT | לא | — | מפתח ראשי אוטומטי |
| `task` | VARCHAR(64) | לא | — | מזהה משימת התור, המתאים לקולבק שנרשם ב-`schedule.handlers` |
| `payload` | MEDIUMTEXT | לא | — | מחרוזת JSON; הנתונים שהקולבק מקבל |
| `due_at` | BIGINT | לא | 0 | מועד היעד; חותמת Unix |
| `created_at` | BIGINT | לא | 0 | זמן ההוספה לתור |
| `claimed_until` | BIGINT | לא | 0 | זמן התפוגה של נעילת הביצוע; 0 פירושו פנוי |
| `status` | VARCHAR(16) | לא | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | לא | '' | הודעת השגיאה מהכשל האחרון |
| `finished_at` | BIGINT | לא | 0 | זמן סיום; 0 פירושו שעדיין לא הסתיים |

אינדקסים: מפתח ראשי `PRIMARY` (id); רגיל `idx_scheduled_queue_due` (status, due_at); רגיל `idx_scheduled_queue_task` (task)

### scheduled_runs

מה שהמתזמן הריץ לאחרונה. משימות רגילות ומשימות תור נרשמות כל אחת בשורה; `Schedule::recentRuns()` ו-`Schedule::running()` קוראים מהטבלה הזו. רשומות מעל 7 ימים מנוקות על ידי פעימת הלב.

| שדה | סוג | בר-אפס | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | BIGINT | לא | — | מפתח ראשי אוטומטי |
| `task` | VARCHAR(64) | לא | — | מזהה המשימה |
| `kind` | VARCHAR(16) | לא | task | `task` (משימה רגילה) / `queue` (משימת תור חד-פעמית) |
| `started_at` | BIGINT | לא | 0 | זמן התחלה |
| `finished_at` | BIGINT | לא | 0 | זמן סיום; 0 פירושו שעדיין רץ |
| `status` | VARCHAR(16) | לא | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | לא | '' | הודעת שגיאה וזמן ביצוע; בהצלחה רק זמן הביצוע |

אינדקסים: מפתח ראשי `PRIMARY` (id); רגיל `idx_scheduled_runs_started` (started_at); רגיל `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

רשומות ביצוע של מיגרציות תוספים. `php bin/nomen plugins migrate` בודק לפי טבלה ושם קובץ אילו כבר רצו.

| שדה | סוג | בר-אפס | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | לא | — | — |
| `filename` | VARCHAR(191) | לא | — | — |
| `applied_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן |

אינדקסים: מפתח ראשי `PRIMARY` (plugin, filename)
