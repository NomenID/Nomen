# Hook: כניסה וחשבונות

> דף זה נוצר על ידי `code-scripts/docgen.php`; צרו אותו מחדש לאחר שינוי בקוד — עריכות ידניות יוחלפו.
>
> מקור: `docs-internal/docmeta/hooks.json` ונקודות הקריאה של `Hooks::filter` / `Hooks::emit` בקוד

## הוקס בקבוצה זו

| Hook | סוג | ארגומנטים | מתי |
|---|---|---|---|
| `auth.human_check` | filter | check, context | אימות אנושי בעת רינדור ושליחת דפי הכניסה / ההרשמה; `check` הוא `required` (האם נדרש CAPTCHA) / `verified` (האם כבר עבר בהצלחה), `context` מכיל page (login / register), stage (render / verify), identifier, ip, user_agent. פלאגינים יכולים להחליף את ה-CAPTCHA החשבוני המרכזי בשיטות כמו PoW: כשערך `verified=true` כבר לא נדרש CAPTCHA, וכשערך `required=false` אפילו שדה הקלט לא מוצג |
| `auth.login.accounts` | filter | accounts, identifier | לאחר שההתחברות מזהה את החשבונות המועמדים ולפני בדיקת סיסמה / קוד אימות / מפתח זמני; `accounts` מכיל רק שדות ציבוריים (id / username / display_name / email / avatar / status / role / מצב אימות אימייל ו-2FA / locale / skin / as_primary, ובמכוון לא password_hash). תוספים יכולים להסיר או לסדר מחדש מועמדים לפי id; מזהים לא מוכרים וכפולים מתעלמים מהם, והליבה משלימה מהשורות המקוריות |
| `auth.login.addresses` | filter | options, userId, context | כשהתחברות בשם משתמש מחייבת את המשתמש לבחור כתובת קבלה מבין כמה אימיילים מקושרים; `options` מכיל רק id / כתובת מוסתרת / is_primary, וב-`context` יש is_ajax. החזרת מערך מחליפה את רשימת המועמדים |
| `auth.login.candidates` | filter | options, accounts, context | כשאימייל מתאים לכמה חשבונות ומוצגים המועמדים «בחרו חשבון»; `options` הוא מה שנשלח לחזית: id / username / display_name / avatar / as_primary, `accounts` הם המועמדים הגולמיים (ללא hash), וב-`context` יש identifier / is_ajax. החזרת מערך מחליפה את רשימת המועמדים |
| `auth.login.failed` | run | message, userId, context | היציאה המאוחדת לכישלון כניסה (לאחר כתיבת הרשומה ביומן הפעילות); `context` נושא method, identifier, ip, is_ajax וגם decision כשבדיקת סיכונים דוחה את הניסיון |
| `auth.login.pre` | filter | screen, context | נקודות כניסה המבוססות על פרטי התחברות לפני אימות הפרטים / הקמת ההפעלה (סיסמה, קוד אימייל, כניסה של צד שלישי). `screen` הוא `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` מכיל method, identifier, accounts (רק id / username / email), ip, user_agent, is_ajax. `challenge` גורם לניסיון הבא לדרוש CAPTCHA תמונה; פלאגינים לעולם לא רואים את הסיסמה ואינם יכולים להעביר את המשתמש ללא אימות |
| `auth.notice` | filter | html | מתחת לראש דף הכניסה / ההרשמה; ערך ההחזרה מוצג כמות שהוא וחל על שני נתיבי הרינדור, PHP ו-Vue |
| `auth.page` | run | page, context | לפני רינדור דף הכניסה / ההרשמה / המפתח הזמני; `page` הוא `login` / `register` / `fast-pass`, פלאגינים יכולים בשלב זה להגדיר עוגיות מכשיר או להגדיר מראש את מצב האתגר |
| `auth.register.pre` | filter | screen, context | לפני שדף ההרשמה המרכזי ויצירת חשבון צד שלישי כותבים למסד הנתונים; `screen` בעל אותה צורה כמו `auth.login.pre`, `context` מכיל username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | לאחר שינוי התמונה האישית וכתיבתה למסד הנתונים; אף אחד משני שמות הקבצים אינו נושא את הקידומת `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | לפני שמחיקת חשבון כותבת את יומן הפעילות ומוחקת נתונים (מחיקה מפאנל הניהול, sudo `user delete`, מחיקה עצמית של חשבונות לא פעילים עוברים כולם כאן); `screen` הוא באותה צורה כמו ה-hook לאבטחת סיסמה / שחזור (allow / block / degraded, וב-block message הוא סיבת הכישלון), ו-`context` מכיל user_id, username, email, actor_id, actor_username, source (admin / self). block עוצר את המחיקה |
| `user.deleted` | run | userId, username, email | לפני מחיקת חשבון לא מאומת ממסד הנתונים; מקבל את התצלום שצולם לפני המחיקה |
| `user.email.changed` | run | userId, oldEmail, newEmail | לאחר שהחלפת האימייל הראשי הצליחה |
| `user.login.succeeded` | run | userId, username | לאחר הקמת ההפעלה |
| `user.logout` | run | userId, username | לפני ניקוי ההפעלה |
| `user.password.change.pre` | filter | screen, context | לפני כתיבת ה-hash החדש של הסיסמה (שינוי מדף ההגדרות, שינוי בזרם השחזור, איפוס בקוד אימייל, איפוס על ידי מנהל). `screen` הוא `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` מכיל user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (הסיסמה החדשה בטקסט פשוט), ip, user_agent, ובאיפוס על ידי מנהל גם admin_id / admin_username. block עוצר את הכתיבה ומחזיר תשובת כישלון |
| `user.password.changed` | run | userId, source | לאחר כתיבת ה-hash החדש של הסיסמה; `source` הוא `settings` (שינוי מדף ההגדרות) / `recovery` (זרם השחזור) / `email_code` (איפוס בקוד אימייל) |
| `user.profile.changed` | run | userId, profile, before | לאחר שמירת הפרופיל (שם תצוגה / ביוגרפיה); `profile` הוא הערך החדש, `before` הישן |
| `user.registered` | run | userId, username, email (יכול להיות null) | לאחר הרשמה מוצלחת וסנכרון רשומת האימייל |

## נקודות קריאה

### auth.human_check

- סוג: filter
- ארגומנטים: check, context
- מתי: אימות אנושי בעת רינדור ושליחת דפי הכניסה / ההרשמה; `check` הוא `required` (האם נדרש CAPTCHA) / `verified` (האם כבר עבר בהצלחה), `context` מכיל page (login / register), stage (render / verify), identifier, ip, user_agent. פלאגינים יכולים להחליף את ה-CAPTCHA החשבוני המרכזי בשיטות כמו PoW: כשערך `verified=true` כבר לא נדרש CAPTCHA, וכשערך `required=false` אפילו שדה הקלט לא מוצג
- נקודות קריאה:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- סוג: filter
- ארגומנטים: accounts, identifier
- מתי: לאחר שההתחברות מזהה את החשבונות המועמדים ולפני בדיקת סיסמה / קוד אימות / מפתח זמני; `accounts` מכיל רק שדות ציבוריים (id / username / display_name / email / avatar / status / role / מצב אימות אימייל ו-2FA / locale / skin / as_primary, ובמכוון לא password_hash). תוספים יכולים להסיר או לסדר מחדש מועמדים לפי id; מזהים לא מוכרים וכפולים מתעלמים מהם, והליבה משלימה מהשורות המקוריות
- נקודות קריאה:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- סוג: filter
- ארגומנטים: options, userId, context
- מתי: כשהתחברות בשם משתמש מחייבת את המשתמש לבחור כתובת קבלה מבין כמה אימיילים מקושרים; `options` מכיל רק id / כתובת מוסתרת / is_primary, וב-`context` יש is_ajax. החזרת מערך מחליפה את רשימת המועמדים
- נקודות קריאה:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- סוג: filter
- ארגומנטים: options, accounts, context
- מתי: כשאימייל מתאים לכמה חשבונות ומוצגים המועמדים «בחרו חשבון»; `options` הוא מה שנשלח לחזית: id / username / display_name / avatar / as_primary, `accounts` הם המועמדים הגולמיים (ללא hash), וב-`context` יש identifier / is_ajax. החזרת מערך מחליפה את רשימת המועמדים
- נקודות קריאה:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- סוג: run
- ארגומנטים: message, userId, context
- מתי: היציאה המאוחדת לכישלון כניסה (לאחר כתיבת הרשומה ביומן הפעילות); `context` נושא method, identifier, ip, is_ajax וגם decision כשבדיקת סיכונים דוחה את הניסיון
- נקודות קריאה:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- סוג: filter
- ארגומנטים: screen, context
- מתי: נקודות כניסה המבוססות על פרטי התחברות לפני אימות הפרטים / הקמת ההפעלה (סיסמה, קוד אימייל, כניסה של צד שלישי). `screen` הוא `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` מכיל method, identifier, accounts (רק id / username / email), ip, user_agent, is_ajax. `challenge` גורם לניסיון הבא לדרוש CAPTCHA תמונה; פלאגינים לעולם לא רואים את הסיסמה ואינם יכולים להעביר את המשתמש ללא אימות
- נקודות קריאה:
  - `controllers/AuthController.php` (filter)

### auth.notice

- סוג: filter
- ארגומנטים: html
- מתי: מתחת לראש דף הכניסה / ההרשמה; ערך ההחזרה מוצג כמות שהוא וחל על שני נתיבי הרינדור, PHP ו-Vue
- נקודות קריאה:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- סוג: run
- ארגומנטים: page, context
- מתי: לפני רינדור דף הכניסה / ההרשמה / המפתח הזמני; `page` הוא `login` / `register` / `fast-pass`, פלאגינים יכולים בשלב זה להגדיר עוגיות מכשיר או להגדיר מראש את מצב האתגר
- נקודות קריאה:
  - `controllers/AuthController.php` (run, 3 נקודות)

### auth.register.pre

- סוג: filter
- ארגומנטים: screen, context
- מתי: לפני שדף ההרשמה המרכזי ויצירת חשבון צד שלישי כותבים למסד הנתונים; `screen` בעל אותה צורה כמו `auth.login.pre`, `context` מכיל username, email, ip, user_agent, data
- נקודות קריאה:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- סוג: run
- ארגומנטים: userId, oldAvatar, newAvatar
- מתי: לאחר שינוי התמונה האישית וכתיבתה למסד הנתונים; אף אחד משני שמות הקבצים אינו נושא את הקידומת `/assets/avatars/`
- נקודות קריאה:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- סוג: filter
- ארגומנטים: screen, context
- מתי: לפני שמחיקת חשבון כותבת את יומן הפעילות ומוחקת נתונים (מחיקה מפאנל הניהול, sudo `user delete`, מחיקה עצמית של חשבונות לא פעילים עוברים כולם כאן); `screen` הוא באותה צורה כמו ה-hook לאבטחת סיסמה / שחזור (allow / block / degraded, וב-block message הוא סיבת הכישלון), ו-`context` מכיל user_id, username, email, actor_id, actor_username, source (admin / self). block עוצר את המחיקה
- נקודות קריאה:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- סוג: run
- ארגומנטים: userId, username, email
- מתי: לפני מחיקת חשבון לא מאומת ממסד הנתונים; מקבל את התצלום שצולם לפני המחיקה
- נקודות קריאה:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- סוג: run
- ארגומנטים: userId, oldEmail, newEmail
- מתי: לאחר שהחלפת האימייל הראשי הצליחה
- נקודות קריאה:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- סוג: run
- ארגומנטים: userId, username
- מתי: לאחר הקמת ההפעלה
- נקודות קריאה:
  - `controllers/AuthController.php` (run)

### user.logout

- סוג: run
- ארגומנטים: userId, username
- מתי: לפני ניקוי ההפעלה
- נקודות קריאה:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- סוג: filter
- ארגומנטים: screen, context
- מתי: לפני כתיבת ה-hash החדש של הסיסמה (שינוי מדף ההגדרות, שינוי בזרם השחזור, איפוס בקוד אימייל, איפוס על ידי מנהל). `screen` הוא `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` מכיל user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (הסיסמה החדשה בטקסט פשוט), ip, user_agent, ובאיפוס על ידי מנהל גם admin_id / admin_username. block עוצר את הכתיבה ומחזיר תשובת כישלון
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 נקודות)

### user.password.changed

- סוג: run
- ארגומנטים: userId, source
- מתי: לאחר כתיבת ה-hash החדש של הסיסמה; `source` הוא `settings` (שינוי מדף ההגדרות) / `recovery` (זרם השחזור) / `email_code` (איפוס בקוד אימייל)
- נקודות קריאה:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 נקודות)

### user.profile.changed

- סוג: run
- ארגומנטים: userId, profile, before
- מתי: לאחר שמירת הפרופיל (שם תצוגה / ביוגרפיה); `profile` הוא הערך החדש, `before` הישן
- נקודות קריאה:
  - `controllers/DashboardController.php` (run)

### user.registered

- סוג: run
- ארגומנטים: userId, username, email (יכול להיות null)
- מתי: לאחר הרשמה מוצלחת וסנכרון רשומת האימייל
- נקודות קריאה:
  - `controllers/AuthController.php` (run, 2 נקודות)
  - `controllers/IdentityController.php` (run)
