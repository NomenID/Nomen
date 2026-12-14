# טבלת נתונים: מפתחות Bot

> דף זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי הקוד; עריכות ידניות יוחלפו.
>
> מקור: `database/schema.sql` ו-`docs-internal/docmeta/tables.json`

## מפתחות Bot

### bot_keys

הטבלה הראשית של BotKey. היא שומרת רק את גיבוב ה-SHA-256 של המפתח המקורי; הפלטפורמה, ה-scopes, רשימת ההיתרים של המשאבים ומועד התפוגה נמצאים כולם כאן. מפתח אחד יכול לכסות כמה פלטפורמות בו-זמנית.

| עמודה | סוג | בר-ריק | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי בהגדלה עצמית |
| `key_uid` | CHAR(26) | לא | — | מזהה חיצוני (ULID של 26 תווים), בשימוש בכתובות וביומנים; אינו חושף את הגיבוב |
| `token_hash` | VARCHAR(128) | לא | — | גיבוב SHA-256 של המפתח המקורי; הטקסט הגלוי מוחזר פעם אחת בלבד, בזמן היצירה |
| `token_prefix` | VARCHAR(16) | לא | — | קידומת המפתח, משמשת בדפים לזיהוי איזה מפתח זה; אינה חלק מהאימות |
| `user_id` | INT | לא | — | החשבון המשויך (`users.id`) |
| `name` | VARCHAR(80) | לא | — | — |
| `audience` | VARCHAR(32) | לא | — | הפלטפורמה הראשית (הראשונה כשהן מרובות); הרשימה המלאה במפתחות של scopes |
| `scopes` | TEXT | לא | — | מיפוי JSON של פלטפורמה → רשימת scopes, למשל `{"local":["site.apps.read","own"]}`; נתונים ישנים הם מערך scopes, המומרים לפי audience בעת הקריאה |
| `resources` | TEXT | כן | NULL | רשימת היתרים של משאבים מקובצת לפי פלטפורמה (JSON, למשל `{"space":{"sites":["my-site"]}}`); נתונים ישנים הם `{"sites":[...]}` |
| `full_access` | TINYINT(1) | לא | 0 | — |
| `created_by_client_id` | VARCHAR(64) | כן | NULL | איזו אפליקציית OAuth הנפיקה אותו; אם אינו ריק, מפתח זה יכול להישאר רק בפלטפורמה ההיא |
| `expires_at` | DATETIME | לא | — | מועד |
| `last_used_at` | DATETIME | כן | NULL | מועד |
| `last_ip` | VARCHAR(45) | כן | NULL | — |
| `revoked_at` | DATETIME | כן | NULL | מועד |
| `revoked_reason` | VARCHAR(16) | כן | NULL | `manual` = בוטל ידנית, `expired` = בוטל אוטומטית עם התפוגה |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | מועד יצירה |
| `updated_at` | DATETIME | לא | CURRENT_TIMESTAMP | מועד השינוי האחרון |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `uk_bot_keys_uid` (key_uid); ייחודי `uk_bot_keys_hash` (token_hash); רגיל `idx_bot_keys_user` (user_id); רגיל `idx_bot_keys_expires` (expires_at)

### bot_approvals

אירועי האישור של BotKey באתר זה. ה-payload והגיבוב נקבעים בזמן היצירה; לאחר האישור מתבצעת בדיוק הגרסה הזו.

| עמודה | סוג | בר-ריק | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי בהגדלה עצמית |
| `approval_uid` | CHAR(26) | לא | — | — |
| `key_id` | INT | לא | — | — |
| `key_uid` | CHAR(26) | לא | — | — |
| `user_id` | INT | לא | — | החשבון המשויך (`users.id`) |
| `audience` | VARCHAR(32) | לא | — | — |
| `scope` | VARCHAR(96) | לא | — | — |
| `action` | VARCHAR(64) | לא | — | — |
| `summary` | TEXT | לא | — | — |
| `payload` | TEXT | לא | — | — |
| `payload_hash` | CHAR(64) | לא | — | גיבוב SHA-256 של הפעולה יחד עם תוכן הקלט; גם האישור וגם הביצוע מסתמכים עליו |
| `status` | VARCHAR(16) | לא | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | כן | NULL | — |
| `user_agent` | VARCHAR(255) | כן | NULL | UA של הלקוח |
| `expires_at` | DATETIME | לא | — | מועד |
| `decided_at` | DATETIME | כן | NULL | מועד |
| `decided_ip` | VARCHAR(45) | כן | NULL | — |
| `executed_at` | DATETIME | כן | NULL | מועד |
| `result` | MEDIUMTEXT | כן | NULL | — |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | מועד יצירה |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `uk_bot_approvals_uid` (approval_uid); רגיל `idx_bot_approvals_key` (key_id); רגיל `idx_bot_approvals_user_status` (user_id, status); רגיל `idx_bot_approvals_hash` (payload_hash); רגיל `idx_bot_approvals_expires` (expires_at)

### bot_events

יומן אירועים קל משקל של BotKey. מתעד קריאות מפתח, אישורים, תוצאות ביצוע וכתובות IP של מקור; המפתח המקורי אינו נשמר לעולם במסד הנתונים.

| עמודה | סוג | בר-ריק | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | BIGINT | לא | — | מפתח ראשי בהגדלה עצמית |
| `key_id` | INT | כן | NULL | — |
| `key_uid` | CHAR(26) | כן | NULL | — |
| `user_id` | INT | כן | NULL | החשבון המשויך (`users.id`) |
| `audience` | VARCHAR(32) | לא | '' | — |
| `scope` | VARCHAR(96) | לא | '' | — |
| `action` | VARCHAR(64) | לא | '' | — |
| `status` | VARCHAR(16) | לא | '' | סמן מצב |
| `detail` | TEXT | כן | NULL | — |
| `ip` | VARCHAR(45) | כן | NULL | — |
| `user_agent` | VARCHAR(255) | כן | NULL | UA של הלקוח |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | מועד יצירה |

אינדקסים: מפתח ראשי `PRIMARY` (id); רגיל `idx_bot_events_user` (user_id); רגיל `idx_bot_events_key` (key_id); רגיל `idx_bot_events_created` (created_at)
