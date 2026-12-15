<h1>התקנה</h1>

שתי דרכי התקנה: אשף האינטרנט (מומלץ) ושורת הפקודה. אחרי ההתקנה יש כמה דברים שחובה לעשות; דילוג עליהם ישאיר בעיות נסתרות.

## דרישות סביבה

| פריט | דרישה | פקודת בדיקה |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| הרחבות | `openssl`, `mbstring`, `pdo_mysql` או `pdo_sqlite` | `php -m` |
| הרחבות אופציונליות | `gd`, `fileinfo`, `curl`, `redis` | כמו למעלה |
| מסד נתונים | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| שרת Web | nginx (גם Apache עובד; הדוגמאות הן nginx) | — |

הרחבות אופציונליות חסרות גורמות **להידרדרות**, לא לשגיאה: בלי `gd` העלאת תמונות פרופיל הופכת להזנת קישור, בלי `fileinfo` ההחלטה נעשית לפי סיומת הקובץ, ובלי `redis` הפעלות ומטמון נופלים לקבצים. `php bin/nomen doctor` מפרט את היכולות הזמינות כרגע.

גם Argon2 אופציונלי: כש-PHP נבנה בלי Argon2, הסיסמאות עוברות אוטומטית ל-bcrypt, עם שורה `[SECURITY] תצורת גיבוב הסיסמאות הונמכה` ביומן. במארחים דלי זיכרון אפשר להגדיר `memory_cost` ל-19456 (19 MiB) ב-`config/passwords.php` ולהמשיך להשתמש ב-Argon2id.

## 1. שימו את הקבצים

```bash
cd /www/wwwroot
unzip nomen-<version>.zip -d nomenid
```

**כוונו את שורש ה-web אל `public/`, לא אל שורש הפרויקט.** אם מכוונים לא נכון, `config/` ו-`data/` ניתנים להורדה כולם.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

בלי `try_files` רק דף הבית נפתח; בלי `/plugin-assets/` כל הסגנונות של התוספים נעלמים; בלי `/.well-known/` מסמך הגילוי של OIDC מחזיר 404.

## 2. הרשאות

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

הקבצים שחולצו מחבילת הפרסום הם פעמים רבות 666; **חייבים לשנות ל-644**, אחרת הלוח והסקריפטים לא יוכלו לשנות אותם, וייתכן שיתייחסו אליהם כאל קבצי הרצה.

## 3. הרצת אשף ההתקנה

פותחים את שורש האתר בדפדפן; הוא מפנה (302) אל `/nomen-install/`. השלבים:

1. **בדיקת סביבה**: הרחבות, הרשאות כתיבה לתיקיות, גרסת PHP. תקנו קודם את האדומים.
1. **מסד נתונים**: הזינו מארח, שם מסד נתונים, חשבון, סיסמה. **השתמשו בחשבון ייעודי למסד נתונים זה, לא ב-root**.
1. **פרטי אתר**: שם אתר, כתובת (מתחילה ב-`https://`, בלי קו נטוי בסוף), שפת ברירת מחדל, האם מותר להחליף שפה. בשלב הזה יש גם מתג "כתובות קצרות" — כבו אותו אם השרת לא מוגדר עם rewrite של כתובות יפות.
1. **מנהל**: חשבון, דואר אלקטרוני, סיסמה.
1. **הרחבות**: סמנו את התוספים שרוצים להפעיל.
1. **דואר אלקטרוני**: SMTP. אפשר להשאיר ריק ולמלא אחר כך בלוח הניהול.
1. **אישור**: בדקו שוב, ואז לחצו על התקנה.

אחרי ההתקנה, מחקו או שנו את השם של `public/nomen-install/` (אופציונלי, אבל מומלץ לאתרים ציבוריים).

## 4. חובה אחרי התקנה

### 1. הגדרת pepper

```env
APP_PEPPER=<64 תווים אקראיים>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**ברגע שיש משתמשים, אסור לשנות את ה-pepper לעולם**: הוא משתתף בכל גיבוב סיסמה — שינוי ינעל את כולם החוצה בלי דרך חזרה. המתקין יוצר אחד, אבל **כשמעבירים אתר ישן מתוכנית אחרת, ודאו שהוא מוגדר**. אם הוא לא מוגדר, יומן השגיאות מראה `[SECURITY] APP_PEPPER לא מוגדר`.

### 2. כיבוי ניפוי שגיאות

```env
APP_DEBUG=0
```

### 3. הגדרת SMTP

עובד גם בלעדיו, רק לא שולח (הפעלת חשבון, שחזור סיסמה והתראות — כולם מדולגים בשקט).

### 4. בדיקה מלאה

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://your-site.example/api/version
```

`doctor` מדווח על חיבור מסד הנתונים, הרשאות תיקיות, pepper והרחבות אופציונליות.

תוספים כמו GeoIP וחיפוש דורשים תלויות נוספות (geoip2 / mmdb, מנוע חיפוש חיצוני); אפשר להריץ בלעדיהן, רק שהפונקציונליות ריקה; איך להתקין אותם מופיע ב-[תוספים רשמיים](plugins/index.nomen).

## 5. התקנה משורת הפקודה

לא רוצים את אשף האינטרנט:

```bash
php bin/nomen install
```

הוא שואל את אותן שאלות באינטראקטיביות. מתאים לפריסה סקריפטית; אחר כך חלים אותם ארבעת הדברים שלעיל.

## 6. שדרוג

מגרסה 1.9.1 מומלץ `bin/nomen deploy`: הוא חולק את החוקים עם עדכון אוטומטי — קודם הרצת יבש, ואחרי אישור גיבוי אוטומטי, דילוג על קבצי האתר הפרטיים והרצת מיגרציות.

```bash
php bin/nomen deploy /tmp/nomen-<version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<version>.zip
```

אם מחליפים ידנית:

```bash
# 1. גיבוי
mysqldump --single-transaction -u<user> -p <db> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. החלפת קבצים, לא כולל את אלה
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini (נעול ב-chattr +i)
#    config/autoupdate.php (אם שיניתם את מקור העדכון / גיבויים / לוח זמנים)
#
#    רשימות ה-enabled ב-plugins.php וב-skins.php הן תצורת אתר, לא תבניות חבילת פרסום —
#    החלפה על ידי החבילה תאפס את התוספים / הסקינים שהפעלתם לברירת המחדל.

# 3. מיגרציה
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. אימות
curl -s https://your-site.example/api/version
```

האתר יכול גם להריץ [עדכון אוטומטי](ops/auto-update.nomen) בעצמו: הוא מגבה קודם את מסד הנתונים והקבצים, ואז מחליף, מריץ מיגרציות וחוזר.

פרטי השדרוג ו"מה נחשב לשינוי שובר" מופיעים ב-[תאימות ושדרוגים](internals/compatibility.nomen).

## 7. הרצה מקומית

אפשר להריץ גם בלי nginx; השרת המובנה של PHP מספיק:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` מדמה את `try_files` של nginx:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// השרת המובנה של PHP מציב את SCRIPT_NAME כנתיב המבוקש עצמו עבור כתובות עם סיומת;
// תחת nginx אמיתי הוא /index.php. בלי התיקון הזה, /plugin-assets/*.css ו-/sitemap.xml מחזירים 404.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## פתרון תקלות

| תופעה | סיבה |
| --- | --- |
| כל הדפים 404, רק דף הבית נפתח | חסר `try_files` |
| כתובות של תיקיות (`/w/`) מחזירות 404 | ב-`try_files` חסר `$uri/` |
| כל הסגנונות של התוספים נעלמו, הדפים נפתחים | ב-vhost יש `location ~ .*\.(js\|css)?$` שקופץ לפני PHP; הוסיפו `^~ /plugin-assets/` |
| 500 עם `[nomen] [xxxxxxxx]` ביומן | חפשו את המספר הזה ביומן השגיאות עם grep |
| מפנה כל הזמן (302) אל `/nomen-install/` | `config/installed.php` לא נוצר; ההתקנה לא הסתיימה |
| אף אחד לא יכול להיכנס | ה-pepper השתנה, או שמסד הנתונים ו-`installed.php` לא תואמים |
| סינית הופכת לסימני שאלה | חיבור מסד הנתונים אינו utf8mb4 |

## רשימת בדיקה

- [ ] root מצביע אל `public/`
- [ ] `try_files` כולל `$uri/`; `/plugin-assets/` ו-`/.well-known/` מורשים לעבור
- [ ] בעלות הקבצים `www:www`, 644; תיקיות כתיבה 775
- [ ] `APP_PEPPER` הוא ערך אקראי ששמור במקום בטוח
- [ ] `APP_DEBUG` כבוי
- [ ] SMTP מוגדר (או במפורש לא שולחים)
- [ ] `/api/version` מחזיר תשובה
- [ ] סקריפט הגיבוי מחובר ללוח זמנים
