<h1>מודל הנתונים</h1>

30 טבלאות, כשהמרכזית שבהן היא `users`. בין הטבלאות **אין אילוצי מפתח זר**; יחסי ההפניה מתוחזקים בשכבת היישום — כך שמחיקת משתמש, העברת מסד נתונים או הזנת נתוני בדיקה לא נתקלים באילוצים, והמחיר הוא ששורות יתומות צריך לנקות לבד.

## חשבונות

```
users ─┬─ user_emails            一个账号多个邮箱，主邮箱标在这里
       ├─ user_devices           登录过的设备（IP / UA / 是否信任）
       ├─ user_biometrics        WebAuthn 凭据（公钥在库，私钥在用户设备）
       ├─ user_totp_secrets      两步验证密钥
       ├─ user_recovery_codes    一次性恢复码
       ├─ user_temp_keys         临时密钥
       ├─ user_groups            权限组归属（组定义在 config/permissions.php）
       ├─ pending_registrations  没点激活链接的注册（临时数据）
       └─ user_identities ─────── identity_providers   第三方身份绑定
```

בנוסף, להרשאות יש טבלת `group_rules`: עקיפות הרשאה שנרשמו בדף "הרשאות" שבפאנל הניהול (קבוצה × יכולת = היתר / דחייה), המקושרות ל־`user_groups` לפי שם הקבוצה, ואינן תלויות במשתמש ספציפי.

כמה נקודות שקל להיתקל בהן:

- `users.email` הוא **שדה ישן**; הנתונים האמיתיים של ריבוי האימיילים נמצאים ב־`user_emails`. כדי לבדוק "האם יש אימייל מאומת" צריך להסתכל על שני הצדדים.
- `users.unid` הוא ULID בן 26 תווים, ו־**רק הוא חשוף כלפי חוץ**; `users.id` נשאר מפתח ראשי אוטו־אינקרמנטלי, ותוספים ו־hooks מקבלים תמיד int.
- `email_verified` מתייחס רק לאימייל הראשי. לחשבונות ילדים שאין להם אימייל משלהם, האימות עובר דרך אישור הורה (`FamilyHelper::guardianConfirmed()`).
- מכשירים נרשמים "כשנראו", לא לפי רשימת היתרים: `trusted_at` משפיע רק על החלטת המדיניות של אימות דו־שלבי.

## זהויות צד־שלישי ו־sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` הוא המפתח ל־OIDC: **`sub` נוצר לפי אפליקציה**, כך שאותו משתמש מקבל sub שונה בכל אפליקציה, ואי אפשר לקשר משתמשים בין אפליקציות דרך sub. אל תשלחו את `users.id` לצד המחובר.

זהות צד־שלישי עם אימייל מאומת מתמזגת אוטומטית לחשבון עם אותו אימייל; אם האימייל לא אומת או שלא סופק, נוצר חשבון חדש.

## הפלטפורמה הפתוחה

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

בטבלאות הטוקנים **אין טקסט גלוי**. הטקסט הגלוי מוחזר לאפליקציה רק בפעם היחידה שבה הוא מונפק; אם הוא אבד אחר כך, אפשר רק להנפיק הרשאה מחדש.

## משפחה ושחזור

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

ב־`account_recovery_requests` נשמר טוקן שחזור חד־פעמי (גיבוב) ונתיב חומרי ההוכחה. אחרי שהבקשה מאושרת בבדיקה, נשלח קישור חד־פעמי תקף ל־7 ימים, שמתבטל אחרי שימוש אחד.

## תפעול האתר

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` ו־`plugin_migrations` הם **ניתנים לאיבוד**: ניקוי מטמון לא פוגע בעסק, ואם רשומות ההגירה אבדו, הפקודה הבאה של `plugins migrate` תרוץ שוב (לכן סקריפטי ההגירה צריכים להיות ניתנים להרצה חוזרת, או לוודא שהם לא רצו בעבר).

## מה חייבים לגבות

| טבלה | מה קורה אם היא אבדה |
| --- | --- |
| `users` / `user_emails` / `user_identities` | כל החשבונות נעלמים |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | האימות הדו־שלבי והזיהוי הביומטרי של המשתמשים מתבטלים לחלוטין, ונשאר רק מסלול השחזור |
| `oauth_clients` | כל הצדדים המחוברים מתבטלים מיד |
| `site_settings` | הגדרות הפאנל חוזרות לערכי ברירת המחדל של `config/` |
| `activity_logs` / `notifications` | ההיסטוריה אבדה, אבל העסק לא מושפע |

אובדן של `cache_items` / `plugin_migrations` כמעט לא מורגש.

## שיקולי התכנון של UNID

המפתח הראשי נשאר int אוטו־אינקרמנטלי: שינוי המפתח הראשי יחייב שינוי של כל הטבלאות המקושרות, חוזי התוספים ופרמטרי ה־hooks — הרסני מדי. לכן נוספה עמודה נפרדת `unid`:

- ב־`schema.sql` של התקנה חדשה היא `NOT NULL`, ונוצרת במפורש על ידי קוד ההוספה (`Unid::generate()`).
- אתרים ותיקים מקבלים את העמודה ה**ניתנת לריק** דרך הגירה, ו־`Unid::backfill()` שב־`php bin/nomen upgrade` ממלא אותה בקבוצות (500 שורות בכל קבוצה).
- ה־URLs, הלוגים וה־CSV בפאנל משתמשים ב־UNID; התוספים עדיין מקבלים int.

לאילו טבלאות יש `unid`: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. לשאר הטבלאות לא מוסיפים, כי הן לא חושפות מספרים כלפי חוץ.

## שני סוגי מסדי הנתונים

`database/schema.sql` (MySQL/MariaDB) ו־`database/schema.sqlite.sql` (SQLite) **מתוחזקים במקביל**, וגם סקריפטי ההגירה מגיעים בזוגות (`*.mysql.sql` / `*.sqlite.sql`).

בעת כתיבת SQL שימו לב להבדלים בין השניים:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | אין |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + אימות בשכבת היישום |

בשינוי מבנה טבלה יש **לעדכן את שתי הגרסאות**, ולהריץ את שתיהן מקומית לפני המסירה. CI מריץ רק SQLite (`tests/run.php`), ואת שגיאות התחביר של MySQL צריך לבדוק מקומית.

## שאילתות

תוספים ששואלים את הטבלאות שלהם מקבלים PDO דרך `Database::getInstance()`, ועוקבים אחרי הדרייבר של האתר:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

שלושה כללים:

- **תמיד להשתמש ב־prepared statements** — אל תשרשרו קלט משתמש לתוך SQL.
- אל תשאלו את המסד בתוך לולאה (הסוג שרץ שוב לפני שסיים את הפעם הקודמת); או שתשלוף הכל בפעם אחת עם `IN (...)`, או שתשתמש במטמון.
- לעמוד בטבלאות גדולות השתמשו ב־`WHERE id < :last ORDER BY id DESC LIMIT n`, לא ב־`LIMIT offset, n` — ככל שמעמיקים לדפים הבאים זה נהיה איטי יותר.
