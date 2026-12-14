# טבלאות מסד נתונים: שחזור חשבון ומשפחה

> דף זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי קוד — עריכות ידניות יוחלפו.
>
> מקור: `database/schema.sql` ו-`docs-internal/docmeta/tables.json`

## שחזור חשבון ומשפחה

### account_recovery_requests

כרטיסי בקשה לשחזור חשבון. הפרטים שמילא המשתמש, ההוכחות שהועלו, תוצאת הבדיקה של המנהל ואסימון השחזור החד־פעמי — הכול נמצא כאן.

| עמודה | סוג | ניתן לריק | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי עם הגדלה אוטומטית |
| `unid` | CHAR(26) | לא | — | מזהה ציבורי (ULID באורך 26 תווים; רק זה מוצג בממשק) |
| `user_id` | INT | לא | — | החשבון השייך (`users.id`) |
| `username` | VARCHAR(64) | לא | — | — |
| `account_email` | VARCHAR(255) | כן | NULL | — |
| `birth_date_input` | DATE | כן | NULL | — |
| `gender_input` | VARCHAR(32) | כן | NULL | — |
| `birth_date_match` | TINYINT(1) | כן | NULL | — |
| `gender_match` | TINYINT(1) | כן | NULL | — |
| `description` | TEXT | כן | — | — |
| `contact_email` | VARCHAR(255) | לא | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | לא | pending | דגל מצב |
| `admin_note` | TEXT | כן | — | — |
| `skip_extra_methods` | TINYINT(1) | לא | 0 | — |
| `reviewed_by` | INT | כן | NULL | — |
| `reviewed_at` | DATETIME | כן | NULL | זמן |
| `recovery_token_hash` | CHAR(128) | כן | NULL | — |
| `recovery_token_expires_at` | DATETIME | כן | NULL | זמן |
| `recovery_token_used_at` | DATETIME | כן | NULL | זמן |
| `completed_at` | DATETIME | כן | NULL | זמן |
| `admin_email_notify_at` | DATETIME | כן | NULL | זמן |
| `ip_address` | VARCHAR(45) | כן | NULL | כתובת IP של הלקוח |
| `user_agent` | VARCHAR(500) | כן | NULL | סוכן משתמש של הלקוח |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |

אינדקסים: ייחודי `uk_unid` (unid); מפתח ראשי `PRIMARY` (id); רגיל `idx_user` (user_id); רגיל `idx_status_created` (status, created_at); רגיל `idx_token` (recovery_token_hash)

### family_groups

קבוצות משפחתיות. בשימוש רק כשהתכונה האופציונלית `guardians` מופעלת; חשבון של קטין שייך לקבוצה משפחתית אחת.

| עמודה | סוג | ניתן לריק | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי עם הגדלה אוטומטית |
| `unid` | CHAR(26) | לא | — | מזהה ציבורי (ULID באורך 26 תווים; רק זה מוצג בממשק) |
| `status` | VARCHAR(16) | לא | unclaimed | דגל מצב |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |
| `claimed_at` | DATETIME | כן | NULL | זמן |
| `updated_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן שינוי אחרון |

אינדקסים: ייחודי `uk_unid` (unid); מפתח ראשי `PRIMARY` (id)

### family_members

בני משפחה ויחסי אפוטרופסות. מתעד מי הוא האפוטרופוס של מי, האם ההזמנה התקבלה והאם היחסים הסתיימו.

| עמודה | סוג | ניתן לריק | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי עם הגדלה אוטומטית |
| `group_id` | INT | לא | — | — |
| `kind` | VARCHAR(8) | לא | — | — |
| `user_id` | INT | כן | NULL | החשבון השייך (`users.id`) |
| `email` | VARCHAR(255) | כן | NULL | — |
| `relationship` | VARCHAR(16) | כן | NULL | — |
| `status` | VARCHAR(16) | לא | — | דגל מצב |
| `consent_at` | DATETIME | כן | NULL | זמן |
| `release_requested_at` | DATETIME | כן | NULL | זמן |
| `independent_at` | DATETIME | כן | NULL | זמן |
| `independent_reason` | VARCHAR(16) | כן | NULL | — |
| `left_at` | DATETIME | כן | NULL | זמן |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |
| `updated_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן שינוי אחרון |

אינדקסים: מפתח ראשי `PRIMARY` (id); רגיל `idx_group` (group_id); רגיל `idx_user_kind` (user_id, kind); רגיל `idx_guardian_email` (email)
