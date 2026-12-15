<h1>סקירת הגדרות</h1>

ההגדרות מחולקות לשלוש שכבות, מהעדיפות הגבוהה לנמוכה:

```
.env  →  config/installed.php  →  ערכים מילוליים ב-config/*.php
```

קבצים כמו `config/app.php` קוראים קודם את `.env`, אחר כך את `installed.php`, ורק אם אין אף אחד מהם משתמשים בערכי ברירת המחדל הכתובים בקובץ. מה שמשנים בעמוד «הגדרות» בלוח הניהול נשמר בטבלת `site_settings` בבסיס הנתונים, בעדיפות **גבוהה יותר** משלוש השכבות שלמעלה (זו עקיפה בזמן ריצה).

## מה כל אחד משלושת המקומות מנהל

| מקום | מי משנה | נכנס ל-git? |
| --- | --- | --- |
| `.env` | צוות תפעול (ops), ידנית | לא (`.gitignore` חוסם) |
| `config/installed.php` | המתקין יוצר, ואחר כך שינוי ידני | לא (מוחרג בפריסה) |
| `config/*.php` | מפתחים / מנהל האתר משנים ערכי ברירת מחדל | כן |
| `config/autoupdate.php` | מנהל האתר מגדיר מקור עדכון / גיבויים / לוח זמנים | התבנית כן; הגרסה ששינתה האתר נשמרת בשדרוג |
| `config/passwords.php` | אלגוריתם גיבוב הסיסמאות / פרמטרים / מדיניות שדרוג | התבנית כן; הגרסה ששינתה האתר נשמרת בשדרוג |
| «הגדרות» בלוח הניהול | מנהל האתר | לתוך בסיס הנתונים |

**בשדרוג החריגו את `config/installed.php` ואת `.env`**, אחרת זה כמו התקנה מחדש; אתרים ששינו את `config/autoupdate.php` צריכים גם להחריג אותו (העדכון האוטומטי לא דורס אותו בעצמו).

קבצי הגדרות אופציונליים (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **בהיעדרם משתמשים בערכי ברירת מחדל מובנים** בלי שגיאה; `config/app.php` (כולל חיבור בסיס הנתונים) ו-`installed.php` עדיין חובה.

## שינויים מקומיים של האתר: `config/NomenModification.php`

כשאינך רוצה לכתוב פלאגין לשינוי קטן, שים את הקוד בקובץ הזה. הוא רץ אחרי טעינת הפלאגינים ויכול להשתמש ב-`Nomen\Src\Hooks::add()` וב-`Nomen\Src\Nav::add()` ישירות — הוקס וניווט עובדים בדיוק כמו בפלאגינים. שדרוגים לא דורסים אותו (כמו שאר `config/*.php`, גרסת האתר נשמרת).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

פריטי הניווט נרשמים לפני ניווט הליבה; פריטים בעלי שם זהה לפריטי הליבה נקלטים על ידי הליבה. כדי לשנות את הטקסט / הנראות של פריט ניווט של הליבה, השתמשו בהוק `nav.items`. הקובץ הזה רץ בשלב מוקדם של הבקשה; אל תשימו בו פלט, עבודה כבדה או לוגיקה שתלויה במצב ההתחברות.

## דומיין חיצוני למשאבים שהועלו

אווטרים, סמלי אפליקציות וכניסה וקבצים מצורפים של שחזור חשבון משתמשים כברירת מחדל ב-`/assets/...` של אתר זה. כדי שדפדפנים יטענו קבצים אלה מדומיין אחר, הגדרו אותו ב-`config/assets.php`:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` מחליף רק את הדומיין ושומר על הנתיב `/assets/<type>/...`; `types` מחליף את כל הקידומת עבור סוג אחד (אחרת משתמשים ב-`base_url`). Nomen משנה רק את הקישורים שמופקים; **הקבצים נשארים באתר זה**: עליכם לשקף, להעביר ב-reverse proxy או לסנכרן את התיקיות המתאימות תחת `public/assets/` לדומיין הזה, כולל העלאות חדשות, אחרת יופיע 404. מומלץ HTTPS לדומיין החיצוני: ה-CSP המוגדר כברירת מחדל `img-src` מתיר רק `https:`; דומיין http ייחסם על ידי הדפדפן לאחר מעבר ל-enforce. אווטרים שכבר הם קישורי `http(s)://` נשמרים כפי שהם ואינם משתמשים בדומיין החיצוני. תוספים יכולים לעקוף כתובות URL באמצעות ההוקים `asset.*`; ראו את מדריך ההוקים.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 תווים אקראיים>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<סיסמה>
# לשימוש ב-SQLite השתמשו בשורה הזו, עם driver שהוא sqlite
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<סיסמה>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env` בפורמט CRLF בסדר** (נחתך בעת ניתוח), אבל אל תשימו רווחים בערכים מחוץ למירכאות.

## installed.php

מה שהמתקין כותב, בערך:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 תווים אקראיים>',
    'secret' => '<אקראי>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

כמה מפתחות שקל להתעלם מהם:

| מפתח | תיאור |
| --- | --- |
| `app.base_url` | canonical, `redirect_uri` של OAuth וקישורי דואר משתמשים בו כולם — **שינוי דומיין דורש שינוי כאן** |
| `app.pretty_urls` | `false` משתמש ב-`index.php?page=`; הפעילו אותו כשכתובות נקיות אינן מוגדרות |
| `app.features` | שתי התכונות האופציונליות `guardians` / `country`, כבויות כברירת מחדל |
| `pepper` | משתתף בגיבוב סיסמאות; **לעולם אל תשנו אותו אחרי שיש משתמשים** |
| `redis.db` | כשכמה תוכניות חולקות Redis אחד, תנו לכל אתר בסיס משלו |

## config/\*.php

ההסבר המפורט של כל מפתח בכל קובץ נמצא בעמודים משלו ב-[ייחוס ההגדרות](config/index.nomen). כאן רק איך לשנות:

```php
// config/brand.php: שינוי ערכי ברירת המחדל
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

שינוי הערכים המילוליים כאן משפיע רק על המצב «אף אחת משתי השכבות הראשונות לא קיימת». ערכים שכבר נקבעו בלוח הניהול לא נדרסים לאחור.

## הגדרות ניהול

לוח ניהול ← עמוד «הגדרות», נכתב לתוך `site_settings`:

| מפתח | תיאור |
| --- | --- |
| `security.login_2fa` | מדיניות אימות דו-שלבי לכל האתר |
| `cache.backend` | backend של מטמון |
| `api.nomen_api` | מתג ראשי של ה-API של האתר |
| `homepage.*` | מצב עמוד הבית, כותרת, כפתורים, קישורים |
| `login.method_*` | מתגים לחמש דרכי ההתחברות |
| `security.2fa_method_*` | מתגים לדרכי האימות הדו-שלבי (`oauth_<slug>` מתאים לספקים צד-שלישי) |

שינויי הניהול נכנסים לתוקף **מיד** (הבקשה הבאה קוראת את בסיס הנתונים); אין צורך בטעינת PHP מחדש.

## מתי שינויים נכנסים לתוקף

| מה שונה | איך זה נכנס לתוקף |
| --- | --- |
| `.env` / `config/*.php` | הבקשה הבאה. אם opcache פעיל ובדיקת חותם הזמן כבויה, טענו את PHP-FPM מחדש |
| הגדרות ניהול | הבקשה הבאה |
| Frontend `frontend/` | לבנות מחדש (`npm run build`); אין צורך בכלום כשפורסים מחבילת גרסה |
| סקין / פלאגין | הבקשה הבאה |
| nginx | קודם `nginx -t`, אחר כך `reload` |

## לבדוק שההגדרות נכנסו לתוקף

```bash
# הגרסה שרצה בפועל באתר הזה
curl -s https://your-site.example/api/version

# מקור הגרסה הרשמי (פלאגין official; רק באתר הרשמי יש אותו)
curl -s https://nomenid.org/official-api/releases/latest

# עמוד הגרסה מציג את שם האתר, הסקין והשפה
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

כשהגדרה שגויה מונעת מהאתר לעלות, הפעילו `APP_DEBUG=1` זמנית (**כבו אותו מיד אחרי הבדיקה**) כדי לראות בדיוק איזה קובץ ואיזו שורה.

## מלכודות

- **שיניתי את `config/app.php` אבל אין השפעה**: קיים מפתח באותו שם ב-`.env` או ב-`installed.php` (עדיפות גבוהה יותר).
- **שיניתי את הדומיין רק ב-nginx**: `base_url` לא נגע, אז callbacks של התחברות וקישורי דואר מצביעים כולם על הדומיין הישן.
- **`config('app.pepper')` לא מחזיר כלום**: קבצי ההגדרות נכללים בשלמותם עם `require`; קראו מפתחות עם `$config['pepper']`.
- **`installed.php` נדרס על ידי חבילת שדרוג**: זה התקנה מחדש — בסיס הנתונים לא מתחבר וה-`pepper` השתנה.

## רשימת בדיקה

- [ ] `.env` ו-`installed.php` שניהם בגיבויים
- [ ] `base_url` תואם לכתובת האמיתית (כולל https)
- [ ] `APP_PEPPER` שמור במקום בטוח
- [ ] `APP_DEBUG` כבוי בפרודקשן
- [ ] אחרי שינוי ההגדרות, נבדק עם `/api/version`
