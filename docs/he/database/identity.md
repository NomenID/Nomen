# טבלת נתונים: התחברות דרך צד שלישי

> עמוד זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי בקוד; עריכות ידניות יוחלפו.
>
> מקור: `database/schema.sql` ו-`docs-internal/docmeta/tables.json`

## התחברות דרך צד שלישי

### identity_providers

הגדרות של ספקי התחברות דרך צד שלישי. GitHub / Google / Microsoft / CaelLabID הם ברירת מחדל; אפשר גם להוסיף ספק OAuth2 משלך.

| שדה | סוג | אפשרי NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | INT | לא | — | מפתח ראשי בהגדלה עצמית |
| `slug` | VARCHAR(32) | לא | — | — |
| `name` | VARCHAR(64) | לא | — | — |
| `logo` | VARCHAR(255) | לא | '' | — |
| `type` | VARCHAR(16) | לא | oauth2 | — |
| `client_id` | VARCHAR(255) | לא | '' | היישום שאליו הוא שייך (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | לא | '' | — |
| `authorize_url` | VARCHAR(500) | לא | '' | — |
| `token_url` | VARCHAR(500) | לא | '' | — |
| `userinfo_url` | VARCHAR(500) | לא | '' | — |
| `emails_url` | VARCHAR(500) | לא | '' | — |
| `scopes` | VARCHAR(500) | לא | '' | — |
| `subject_field` | VARCHAR(64) | לא | sub | — |
| `email_field` | VARCHAR(64) | לא | email | — |
| `name_field` | VARCHAR(64) | לא | name | — |
| `avatar_field` | VARCHAR(64) | לא | picture | — |
| `email_verified_field` | VARCHAR(64) | לא | '' | — |
| `token_auth` | VARCHAR(8) | לא | post | — |
| `extra_authorize_params` | VARCHAR(500) | לא | '' | — |
| `enabled` | TINYINT(1) | לא | 1 | — |
| `sort_order` | INT | לא | 0 | — |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |
| `updated_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן השינוי האחרון |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `uk_identity_providers_slug` (slug)

### user_identities

קשר קישור בין משתמש לזהות צד שלישי. חשבון אחד יכול להיקשר למספר ספקים; רק זהויות עם אימייל מאומת מתמזגות אוטומטית עם החשבון בעל אותו אימייל.

| שדה | סוג | אפשרי NULL | ברירת מחדל | תיאור |
|---|---|---|---|---|
| `id` | BIGINT | לא | — | מפתח ראשי בהגדלה עצמית |
| `user_id` | INT | לא | — | החשבון שאליו הוא שייך (`users.id`) |
| `provider_id` | INT | לא | — | — |
| `subject` | VARCHAR(191) | לא | — | — |
| `email` | VARCHAR(255) | כן | NULL | — |
| `display_name` | VARCHAR(191) | כן | NULL | — |
| `avatar_url` | VARCHAR(500) | כן | NULL | — |
| `raw` | MEDIUMTEXT | כן | — | — |
| `created_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן יצירה |
| `updated_at` | DATETIME | לא | CURRENT_TIMESTAMP | זמן השינוי האחרון |

אינדקסים: מפתח ראשי `PRIMARY` (id); ייחודי `uk_user_identities_provider_subject` (provider_id, subject); ייחודי `uk_user_identities_user_provider` (user_id, provider_id); רגיל `idx_user_identities_user` (user_id)
