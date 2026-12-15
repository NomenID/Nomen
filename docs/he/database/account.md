# טבלאות מסד הנתונים: חשבונות וזהות

> דף זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי הקוד — עריכות ידניות יוחלפו.
>
> מקור: `database/schema.sql` ו-`docs-internal/docmeta/tables.json`

## חשבונות וזהות

### users

הטבלה הראשית של החשבונות. שורה אחת לכל חשבון; גיבוב הסיסמה, הסטטוס, התפקיד ומתג ה-TOTP נמצאים כולם כאן.

| עמודה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי אוטו-אינקרמנטלי |
| `unid` | CHAR(26) | לא | — | מזהה ציבורי (ULID בן 26 תווים; רק הוא מוצג בממשק) |
| `oauth_id` | VARCHAR(100) | כן | NULL | מזהה חיצוני שנשאר מהתחברות צד-שלישי מוקדמת; אינטגרציות מאוחרות יותר עוברות דרך `user_identities` |
| `username` | VARCHAR(32) | לא | — | שם התחברות, ייחודי; הממשק מעדיף להציג את `display_name` |
| `email` | VARCHAR(255) | כן | NULL | האימייל הראשי (עמודה ישנה; הנתונים האמיתיים של ריבוי אימיילים נמצאים ב-`user_emails`) |
| `country` | CHAR(2) | כן | NULL | קוד מדינה / אזור; נאסף רק כשהתכונה האופציונלית `country` מופעלת |
| `birth_date` | DATE | כן | NULL | תאריך לידה; משתתף בקביעת גיל ההסכמה |
| `gender` | VARCHAR(30) | כן | NULL | מגדר; הערכים המותרים מוגדרים ב-`config/genders.php` |
| `locale` | VARCHAR(16) | כן | NULL | העדפת השפה של החשבון; קודמת לשפת הדפדפן |
| `skin` | VARCHAR(32) | כן | NULL | הסקין שבחר החשבון; מכשירים לא מחוברים משתמשים בסקין ברירת המחדל של האתר |
| `timezone` | VARCHAR(64) | כן | NULL | אזור זמן אישי (שם IANA); כשהוא ריק, עוקב אחר אזור הזמן של האתר מ-`config/time.php` |
| `dashboard_order` | TEXT | כן | — | — |
| `admin_columns` | TEXT | כן | — | העדפת עמודות לרשימת המשתמשים בפאנל הניהול (מערך JSON); נקרא רק באזור הניהול, ללא השפעה על הפרונטאנד |
| `password_hash` | VARCHAR(255) | לא | '' | גיבוב סיסמה (מומלח ב-pepper מ-`config/app.php`) |
| `display_name` | VARCHAR(64) | כן | NULL | שם תצוגה; כשהוא ריק, הממשק חוזר לשם המשתמש |
| `avatar` | VARCHAR(512) | כן | NULL | כתובת התמונה; תמונות שהועלו נשמרות תחת `public/assets/avatars/` |
| `bio` | TEXT | כן | — | ביוגרפיה אישית |
| `email_verified` | TINYINT(1) | לא | 0 | האם האימייל הראשי אומת; חשבונות לא מאומתים נעצרים ב-`/activate` |
| `email_send_disabled` | TINYINT(1) | לא | 0 | — |
| `email_verify_token` | VARCHAR(64) | כן | NULL | אסימון הפעלת רישום (חד-פעמי) |
| `email_verify_token_expires_at` | DATETIME | כן | NULL | זמן התפוגה של אסימון ההפעלה |
| `email_verify_last_sent_at` | DATETIME | כן | NULL | הפעם האחרונה שבה נשלח שוב אימייל ההפעלה; משמש להגבלת קצב |
| `pending_email` | VARCHAR(255) | כן | NULL | הכתובת החדשה שנשמרת בזמני כשמשנים אימייל; נכתבת ל-`user_emails` רק לאחר אימות |
| `pending_email_token` | VARCHAR(64) | כן | NULL | אסימון אישור לשינוי אימייל |
| `pending_email_token_expires_at` | DATETIME | כן | NULL | זמן התפוגה של אסימון שינוי האימייל |
| `status` | TINYINT(1) | לא | 1 | 1 מופעל, 0 מושבת; חשבונות מושבתים נדחים תמיד בהתחברות |
| `role` | ENUM('USER','ADMIN') | לא | user | `user` או `admin` |
| `created_by` | INT | כן | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | לא | new_device | מדיניות אימות דו-שלבי: `every_login` דורש אותו בכל התחברות, `new_device` רק במכשירים חדשים |
| `two_factor_disabled` | TINYINT(1) | לא | 0 | — |
| `last_login_at` | DATETIME | כן | NULL | זמן התחברות אחרון; נכתב רק בהתחברות מוצלחת |
| `last_login_ip` | VARCHAR(45) | כן | NULL | כתובת ה-IP של ההתחברות האחרונה |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |
| `updated_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן השינוי האחרון |
| `password_reset_code` | VARCHAR(6) | כן | NULL | — |
| `password_reset_code_expires_at` | DATETIME | כן | NULL | זמן |

אינדקסים: ייחודי `uk_unid` (unid); מפתח ראשי `PRIMARY` (id); ייחודי `username` (username); ייחודי `email` (email); ייחודי `uk_oauth_id` (oauth_id); רגיל `idx_email` (email); רגיל `idx_username` (username); רגיל `idx_email_verify_token` (email_verify_token); רגיל `idx_pending_email_token` (pending_email_token); רגיל `idx_created_by` (created_by)

### user_activity

זמן פעילות אחרון וכתובת IP. נכתב על ידי בקשות מחוברות לפי מרווח הגבלת הקצב ב-`config/activity.php`; רשימת המשתמשים המחוברים בפאנל הניהול קוראת גם היא את הטבלה הזו ואינה משנה את `users.updated_at`.

| עמודה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `user_id` | INT | לא | — | החשבון המשויך (`users.id`) |
| `last_active_at` | DATETIME | לא | — | זמן |
| `last_active_ip` | VARCHAR(45) | כן | NULL | כתובת ה-IP בפעילות האחרונה; מוצג רק בעמוד הפרטים של הניהול |

אינדקסים: מפתח ראשי `PRIMARY` (user_id); רגיל `idx_last_active` (last_active_at)

### user_emails

האימיילים של חשבון. חשבון יכול להחזיק כמה אימיילים, אחד מהם ראשי; התחברות, הודעות ושחזור כולם מסתמכים על סטטוס האימות כאן.

| עמודה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי אוטו-אינקרמנטלי |
| `user_id` | INT | לא | — | החשבון המשויך (`users.id`) |
| `email` | VARCHAR(255) | לא | — | — |
| `is_primary` | TINYINT(1) | לא | 0 | — |
| `verified` | TINYINT(1) | לא | 0 | — |
| `verify_token` | VARCHAR(64) | כן | NULL | — |
| `verify_token_expires_at` | DATETIME | כן | NULL | זמן |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |
| `verified_at` | DATETIME | כן | NULL | זמן |
| `secondary_email` | VARCHAR(255) | כן | — | — |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `uniq_user_email` (user_id, email); ייחודי `uniq_secondary_email` (secondary_email); רגיל `idx_email` (email)

### pending_registrations

רישומים הממתינים להפעלה. נשמרים כאן לאחר מילוי טופס הרישום ולפני לחיצה על קישור ההפעלה; נמחקים לאחר הפעלה או תפוגה.

| עמודה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | BIGINT | לא | — | מפתח ראשי אוטו-אינקרמנטלי |
| `email` | VARCHAR(255) | לא | — | — |
| `username` | VARCHAR(32) | לא | — | — |
| `password_hash` | VARCHAR(255) | לא | — | גיבוב סיסמה (מומלח ב-pepper מ-`config/app.php`) |
| `country` | CHAR(2) | כן | NULL | — |
| `birth_date` | DATE | כן | NULL | — |
| `gender` | VARCHAR(30) | כן | NULL | — |
| `is_under_16` | TINYINT(1) | לא | 0 | — |
| `code_hash` | CHAR(128) | לא | — | — |
| `attempts` | TINYINT | לא | 0 | — |
| `last_sent_at` | DATETIME | כן | NULL | זמן |
| `expires_at` | DATETIME | לא | — | זמן |
| `ip_address` | VARCHAR(45) | כן | NULL | כתובת ה-IP של הלקוח |
| `user_agent` | VARCHAR(500) | כן | NULL | User agent של הלקוח |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |
| `updated_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן השינוי האחרון |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `uk_email` (email); רגיל `idx_expires` (expires_at)

### user_devices

מכשירים שהתחברו. מובחנים לפי `device_id`; נרשמים ה-IP וה-UA, ו-`trusted_at` לא ריק משמעותו שמנהל האתר או המשתמש סמכו על מכשיר זה.

| עמודה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי אוטו-אינקרמנטלי |
| `user_id` | INT | לא | — | החשבון המשויך (`users.id`) |
| `device_id` | VARCHAR(64) | לא | — | — |
| `device_name` | VARCHAR(200) | לא | '' | — |
| `ip_address` | VARCHAR(45) | לא | '' | כתובת ה-IP של הלקוח |
| `user_agent` | TEXT | כן | — | User agent של הלקוח |
| `first_seen_at` | TIMESTAMP | כן | CURRENT_TIMESTAMP | זמן |
| `last_seen_at` | TIMESTAMP | כן | NULL | זמן |
| `trusted_at` | TIMESTAMP | כן | NULL | זמן |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `uk_device` (user_id, device_id)

### user_biometrics

אישורי WebAuthn / ביומטריה. המפתח הציבורי נשמר כאן, המפתח הפרטי נשאר במכשיר המשתמש, וההתחברות מבצעת אימות חתימה אחד.

| עמודה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | BIGINT | לא | — | מפתח ראשי אוטו-אינקרמנטלי |
| `user_id` | INT | לא | — | החשבון המשויך (`users.id`) |
| `credential_id` | TEXT | לא | — | — |
| `public_key` | TEXT | לא | — | — |
| `sign_count` | INT | כן | 0 | — |
| `transports` | TEXT | כן | — | — |
| `device_type` | VARCHAR(50) | כן | NULL | — |
| `revoked` | TINYINT | כן | 0 | — |
| `created_at` | DATETIME | כן | CURRENT_TIMESTAMP | זמן יצירה |

אינדקסים: מפתח ראשי `PRIMARY` (id); רגיל `idx_user_id` (user_id)

### user_totp_secrets

מפתחות וסטטוס הפעלה של האימות הדו-שלבי (TOTP). המפתחות בטבלה נפרדת; מחיקת שורה שקולה לכיבוי האימות הדו-שלבי של אותו חשבון.

| עמודה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי אוטו-אינקרמנטלי |
| `user_id` | INT | לא | — | החשבון המשויך (`users.id`) |
| `secret` | VARCHAR(64) | לא | — | — |
| `verified` | TINYINT(1) | לא | 0 | — |
| `created_at` | TIMESTAMP | כן | CURRENT_TIMESTAMP | זמן יצירה |
| `updated_at` | TIMESTAMP | כן | CURRENT_TIMESTAMP | זמן השינוי האחרון |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `uk_user` (user_id)

### user_recovery_codes

קודי שחזור גיבוי. כל קוד בשימוש חד-פעמי; לאחר השימוש נרשם זמן, וכשכולם מוצו צריך לייצר קודים חדשים.

| עמודה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי אוטו-אינקרמנטלי |
| `user_id` | INT | לא | — | החשבון המשויך (`users.id`) |
| `code_hash` | VARCHAR(255) | לא | — | — |
| `batch_id` | VARCHAR(32) | לא | — | — |
| `used_at` | TIMESTAMP | כן | NULL | זמן |
| `created_at` | TIMESTAMP | כן | CURRENT_TIMESTAMP | זמן יצירה |

אינדקסים: מפתח ראשי `PRIMARY` (id); רגיל `idx_user` (user_id); רגיל `idx_user_used` (user_id, used_at); רגיל `idx_batch` (batch_id)

### user_temp_keys

מפתחות זמניים. אישורים חד-פעמיים שניתנים למצבים שבהם הקלדת סיסמה אינה נוחה; הם פוקעים ומפסיקים לפעול.

| עמודה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי אוטו-אינקרמנטלי |
| `user_id` | INT | לא | — | החשבון המשויך (`users.id`) |
| `key_hash` | VARCHAR(255) | לא | — | — |
| `label` | VARCHAR(50) | כן | NULL | — |
| `expires_at` | DATETIME | לא | — | זמן |
| `last_used_at` | DATETIME | כן | NULL | זמן |
| `created_at` | DATETIME | כן | CURRENT_TIMESTAMP | זמן יצירה |

אינדקסים: מפתח ראשי `PRIMARY` (id); רגיל `idx_user_temp_keys_user` (user_id); רגיל `idx_user_temp_keys_expires` (expires_at)

### user_groups

שיוך משתמשים לקבוצות הרשאות. משתמש יכול להיות בכמה קבוצות בו-זמנית והיכולות מתאחדות; קבוצות מרומזות (`*` / `user`) אינן נכתבות כאן.

| עמודה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `user_id` | INT | לא | — | מזהה חשבון, תואם ל-`users.id` |
| `grp` | VARCHAR(64) | לא | — | שם הקבוצה. הקבוצות וההענקות כברירת מחדל מוגדרות ב-`config/permissions.php` |
| `granted_by` | INT | לא | 0 | מזהה החשבון שביצע את ההענקה; 0 פירושו שנכתב על ידי המתקין או שורת הפקודה |
| `granted_at` | TIMESTAMP | לא | CURRENT_TIMESTAMP | זמן ההענקה |

אינדקסים: מפתח ראשי `PRIMARY` (user_id, grp); רגיל `idx_user_groups_grp` (grp)

### group_rules

כללי עקיפה שנכתבים בעמוד «הרשאות» בפאנל הניהול; הם קודמים לערכי ברירת המחדל ב-`config/permissions.php`, ומחיקת שורה חוזרת להגדרות.

> `allowed` = 0 הוא סירוב מפורש וגובר על ההיתר של כל קבוצה אחרת.

| עמודה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | לא | — | שם הקבוצה |
| `ability` | VARCHAR(128) | לא | — | שם היכולת, למשל `users.manage`; נתמכים גם תווי גלוב `*` ו-`users.*` |
| `allowed` | TINYINT | לא | 1 | 1 היתר, 0 סירוב |
| `updated_at` | TIMESTAMP | לא | CURRENT_TIMESTAMP | זמן השינוי האחרון |

אינדקסים: מפתח ראשי `PRIMARY` (grp, ability)

### permission_groups

קבוצות הרשאה מותאמות אישית שנוצרו בעמוד «הרשאות» בפאנל הניהול; הקבוצות המובנות עדיין מוגדרות ב-`config/permissions.php`.

> השיוך נמצא ב-`user_groups` וכללי היכולות ב-`group_rules`; רק קבוצות ריקות ניתנות למחיקה.

| עמודה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `name` | VARCHAR(64) | לא | — | שם הקבוצה, ייחודי; אותיות לטיניות קטנות, ספרות ומקפים |
| `label` | VARCHAR(191) | לא | — | שם הקבוצה המוצג בפאנל הניהול |
| `created_by` | INT | לא | 0 | מזהה חשבון היוצר |
| `created_at` | TIMESTAMP | לא | CURRENT_TIMESTAMP | זמן יצירה |

אינדקסים: מפתח ראשי `PRIMARY` (name)
