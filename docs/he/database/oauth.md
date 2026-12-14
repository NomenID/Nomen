# טבלאות נתונים: OAuth והפלטפורמה הפתוחה

> דף זה נוצר על ידי `code-scripts/docgen.php`; לאחר שינוי קוד, פשוט צור אותו מחדש; עריכות ידניות יוחלפו.
>
> מקור: `database/schema.sql` ו-`docs-internal/docmeta/tables.json`

## OAuth והפלטפורמה הפתוחה

### oauth_clients

יישומי OAuth. `client_id` / `client_secret`, רשימת ההיתרים לכתובות החזרה, ההיקפים המותרים והמפתח אליו היישום שייך — כולם נמצאים בטבלה זו.

| שדה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי בהגדלה אוטומטית |
| `client_id` | VARCHAR(64) | לא | — | מזהה היישום הציבורי, המופיע בקישור ההרשאה |
| `client_secret` | VARCHAR(128) | לא | — | סוד היישום; נשמר רק כגיבוב (hash); מוצג למנהל האתר פעם אחת בעת היצירה |
| `client_type` | VARCHAR(20) | לא | confidential | — |
| `pkce_required` | TINYINT(1) | לא | 0 | — |
| `name` | VARCHAR(128) | לא | — | — |
| `icon` | VARCHAR(255) | כן | NULL | — |
| `description` | TEXT | כן | — | — |
| `homepage_url` | VARCHAR(512) | כן | NULL | — |
| `logo_url` | VARCHAR(512) | כן | NULL | — |
| `redirect_uris` | TEXT | לא | — | רשימת ההיתרים לכתובות החזרה; כמה כתובות מופרדות בשורות חדשות וחייבות להתאים בייט-בייט |
| `scopes` | VARCHAR(512) | לא | openid profile email | — |
| `owner_id` | INT | כן | NULL | — |
| `developer_id` | INT | כן | NULL | המפתח אליו הוא שייך (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | כן | NULL | באיזה BotKey הוא נוצר (נשמר ב-`bot_keys.key_uid`); "התוכן שנוצר על ידי BotKey זה" מיוחס לפיו |
| `status` | TINYINT(1) | לא | 1 | סמן מצב |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |
| `updated_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן השינוי האחרון |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `client_id` (client_id); רגיל `idx_client_id` (client_id); רגיל `owner_id` (owner_id); רגיל `idx_developer_id` (developer_id)

### oauth_authorization_codes

קודי הרשאה חד-פעמיים. תקפים ל-10 דקות; מתבטלים מיד בעת החלפתם ב-token; ניתן להמיר כל קוד פעם אחת בלבד.

| שדה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי בהגדלה אוטומטית |
| `code` | VARCHAR(128) | לא | — | — |
| `client_id` | VARCHAR(64) | לא | — | היישום אליו הוא שייך (`oauth_clients.client_id`) |
| `user_id` | INT | לא | — | החשבון אליו הוא שייך (`users.id`) |
| `redirect_uri` | VARCHAR(512) | לא | — | — |
| `scopes` | VARCHAR(512) | לא | — | — |
| `code_challenge` | VARCHAR(256) | כן | NULL | — |
| `code_challenge_method` | VARCHAR(10) | כן | NULL | — |
| `nonce` | VARCHAR(255) | כן | NULL | — |
| `expires_at` | DATETIME | לא | — | זמן |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `code` (code); רגיל `idx_code` (code); רגיל `idx_expires` (expires_at); רגיל `client_id` (client_id); רגיל `user_id` (user_id)

### oauth_access_tokens

אסימוני גישה שהונפקו. הטבלה מכילה רק את הגיבוב; הטקסט הברור מוחזר ליישום פעם אחת בלבד, בעת ההנפקה.

| שדה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי בהגדלה אוטומטית |
| `token_hash` | VARCHAR(128) | לא | — | — |
| `client_id` | VARCHAR(64) | לא | — | היישום אליו הוא שייך (`oauth_clients.client_id`) |
| `user_id` | INT | לא | — | החשבון אליו הוא שייך (`users.id`) |
| `scopes` | VARCHAR(512) | לא | — | — |
| `expires_at` | DATETIME | לא | — | זמן |
| `revoked` | TINYINT(1) | לא | 0 | — |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `token_hash` (token_hash); רגיל `idx_token_hash` (token_hash); רגיל `idx_expires` (expires_at); רגיל `client_id` (client_id); רגיל `user_id` (user_id)

### oauth_refresh_tokens

אסימוני רענון. גם הם נשמרים רק כגיבוב; לאחר כל רענון, האסימון הישן מתבטל מיד ומתפרסם אסימון חדש.

| שדה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי בהגדלה אוטומטית |
| `token_hash` | VARCHAR(128) | לא | — | — |
| `access_token_id` | INT | לא | — | — |
| `client_id` | VARCHAR(64) | לא | — | היישום אליו הוא שייך (`oauth_clients.client_id`) |
| `user_id` | INT | לא | — | החשבון אליו הוא שייך (`users.id`) |
| `scopes` | VARCHAR(512) | לא | — | — |
| `expires_at` | DATETIME | לא | — | זמן |
| `revoked` | TINYINT(1) | לא | 0 | — |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `token_hash` (token_hash); רגיל `idx_token_hash` (token_hash); רגיל `access_token_id` (access_token_id); רגיל `client_id` (client_id); רגיל `user_id` (user_id)

### developers

פרופיל מפתח היישומים. בפלטפורמה הפתוחה, מפתח אחד יכול להחזיק כמה יישומים; היישום מצביע אליו בחזרה דרך `developer_id`.

| שדה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי בהגדלה אוטומטית |
| `user_id` | INT | לא | — | החשבון אליו הוא שייך (`users.id`) |
| `name` | VARCHAR(128) | לא | — | — |
| `icon` | VARCHAR(255) | כן | NULL | — |
| `api_token_hash` | VARCHAR(128) | כן | NULL | — |
| `status` | TINYINT(1) | לא | 1 | סמן מצב |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |
| `updated_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן השינוי האחרון |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `uk_user` (user_id)

### user_authorizations

רשומות הרשאות של משתמשים ליישומים. משמשות לקביעה שאם כבר הורשה אין צורך באישור נוסף, וכדי לאפשר למשתמש לבטל את ההרשאה מדף ההגדרות.

| שדה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי בהגדלה אוטומטית |
| `user_id` | INT | לא | — | החשבון אליו הוא שייך (`users.id`) |
| `client_id` | VARCHAR(64) | לא | — | היישום אליו הוא שייך (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | לא | — | — |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |
| `updated_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן השינוי האחרון |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `uk_user_client` (user_id, client_id); רגיל `client_id` (client_id)

### user_app_subjects

מיפוי ה-`sub` ברמת היישום. ערך ה-`sub` של OIDC נוצר לכל יישום בנפרד; אותו אדם מקבל ערכים שונים ביישומים שונים.

| שדה | סוג | ניתן ל-NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי בהגדלה אוטומטית |
| `user_id` | INT | לא | — | החשבון אליו הוא שייך (`users.id`) |
| `client_id` | VARCHAR(64) | לא | — | היישום אליו הוא שייך (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | לא | — | מזהה המשתמש שיישום זה רואה; ייחודי גלובלית ואינו משתנה בעת שינוי שם החשבון |
| `created_at` | TIMESTAMP | כן | CURRENT_TIMESTAMP | זמן יצירה |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `uq_user_client` (user_id, client_id); ייחודי `uq_subject` (subject_id); רגיל `client_id` (client_id)
