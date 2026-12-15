<h1>שדות המניפסט</h1>

`plugin.json` הוא JSON מחמיר (אי אפשר לכתוב הערות `//` — שורה אחת פגומה וכל התוסף לא נטען). כמינימום צריך `name`, `version` ו- לפחות אחד מבין `autoload` / `boot`; את השאר מוסיפים לפי הצורך.

המניפסט של השלד (skeleton):

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## סקירת שדות

| שדה | סוג | תיאור |
| --- | --- | --- |
| `name` | מחרוזת | שם מוצג, מופיע ב-`/special/version` |
| `version` | מחרוזת | מספר הגרסה של התוסף עצמו, ללא קשר לגרסת הליבה |
| `description` | מחרוזת | **כתבו אותו כמשפט מקור באנגלית**; בעת רינדור הוא עובר דרך `t()`; התרגומים נמצאים ב-`i18n/<שפה>.json` |
| `license` | מחרוזת | מזהה SPDX, למשל `Apache-2.0`, `GPL-3.0-only` |
| `author` | מערך | שם היוצר, אחד או יותר |
| `homepage` | מחרוזת | כתובת דף ההצגה של התוסף, מקושר מ-`/special/version` |
| `requires.Nomen` | מחרוזת | אילוץ גרסה כמו `>=1.2.0`, `>=1.5`; אם אינו מתמלא, כל התוסף נדלג |
| `requires.php` | מערך | הרחבות PHP נדרשות; אם חסרה אחת, נדלג, למשל `["curl", "fileinfo"]` |
| `autoload` | אובייקט | PSR-4: קידומת מרחב שמות ← תיקייה, יחסית לשורש התוסף |
| `boot` | מערך | `[מחלקה, מתודה]`, נקרא פעם אחת אחרי כל ההרשמות |
| `hooks` | אובייקט | שם אירוע ← קריאה חוזרת, ראו [הוקים](hooks.nomen) |
| `nomenCode` | אובייקט | הרשמת תגיות / פונקציות / פקודות NomenCode במניפסט |
| `provides` | אובייקט | הוקים שאתם תפעילו ← תיאור; חייבים להתחיל ב-slug של התוסף פלוס נקודה; ראו [הוקים משלכם](hooks.md#הוקים-משלכם) |
| `specialPages` | אובייקט | דפים `/special/<slug>` |
| `adminPages` | אובייקט | דפים `/admin/<slug>` |
| `mounts` | אובייקט | הצהרות נקודות חיבור ציבוריות; דף «נקודות עיגון של תוספים» בלוח הניהול מציג ומשנה את הנתיבים |
| `requires.plugins` | אובייקט | תוספים אחרים שתלויים בהם, קובעים את סדר הטעינה; אם חסרים, לא נטען |
| `requires.message` | מחרוזת | הסבר את התנאים המוקדמים ב-NomenCode; בלי זה לוח הניהול מציג את הסטטוס אוטומטית לפי התלויות |
| `permissions` | אובייקט | הצהרת יכולות (abilities) והרשאות ברירת מחדל |
| `settings` | אובייקט | הצהרת שדות הגדרות; הליבה מאמתת ושומרת אותם |
| `assets` | אובייקט | הצהרת סגנונות / סקריפטים עם תלויות ותנאי דפים |
| `schedule` | אובייקט | הצהרת משימות מתוזמנות |
| `lifecycle` | אובייקט | קריאות חוזרות להפעלה / השבתה / שדרוג / הסרת התקנה |

## שני הסוגים של requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

השוואת גרסאות משתמשת ב-`version_compare` של PHP; כל הצורות כמו `>=`, `<` ו-`^` מוכרות. במספרי גרסה quick-build (`1.5.0+qb.20261112`) החלק שאחרי `+` מוסר לפני ההשוואה, כך שפיתוח מול גרסת qb אינו דורש שינוי אילוצים.

**דרישה שלא מתמלאת לא מייצרת דף שגיאה** — רק שורה ב-`error_log`, ו-`php bin/nomen plugins list` מציג `לא מופעל` או `הופעל אך הטעינה נכשלה`. אם אתם תוהים למה תוסף לא מגיב, התחילו מכאן.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

הקידומת חייבת להסתיים ב-`\\` (קו נטוי הפוך עם escape ב-JSON). המחלקה `Nomen\Plugin\Example\Hooks` מתאימה ל-`src/Hooks.php`. שם הקובץ ושם המחלקה חייבים להתאים בדיוק, כולל אותיות גדולות/קטנות — לינוקס רגיש לרישיות, ובדיקות באותיות קטנות בווינדוס מטעות.

תוסף יכול להרשם עם כמה קידומות, או לכתוב תוסף שלא צריך בכלל תיקיית `src/` (פונקציות הוק טהורות הכתובות בתוך `boot`).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

סדר ההרשמה: `autoload` ← `hooks` ← `provides` (רק רישום) ← `specialPages` ← `adminPages` ← `mounts` ← **`boot`**. לכן `boot` יכול להשתמש ישירות בכל מה שכבר נרשם, אבל קוד בתוך הוקים לא יכול להניח ש-`boot` כבר רץ (הוא רץ אחרון).

`boot` מתאים ל: רישום נתיבים (`Plugins::route()`), רישום דפי ניהול (`Admin::page()`), רישום פקודות (`Plugins::command()`) ורישום דרייברים למטמון (`Cache::registerDriver()`).

לא מתאים ל: שאילתות מסד נתונים, שליחת דואר, כתיבת יומנים. `boot` רץ בכל בקשה.

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- הכתובת היא `/special/<slug>`, כשה-slug הוא המפתח כאן.
- `title` נכתב כמשפט מקור באנגלית ועובר דרך `t()` בעת רינדור.
- `access` יכול להיות `public`, `auth`, `admin` או `can:bookmarks.manage` (לכמה אפשרויות נכתב `can:a|b`). `admin` דורש התחברות וסטטוס מנהל; `can:` דורש התחברות והחזקה ביכולת; אחרת 302 לעמוד ההתחברות או 403.
- `handler` מחזיר מחרוזת HTML; הליבה מכניסה אותה למעטפת הדף המיוחד (`templates/special.php`).

פרטים ב-[דפים ונתיבים](pages-and-routes.nomen).

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` כמחרוזת הוא טקסט התפריט; כ-`false` הדף נשאר מחוץ לתפריט (נגיש רק ישירות ב-`/admin/<slug>`).
- `ability` היא היכולת הנדרשת לצפייה בעמוד ולקריאה ל-API של הנתונים; אם לא נכתב, נדרשת רק `admin.access`. תפריטים, ה-API של העמוד והבקרים נחסמים לפיה.
- `group` הוא שם הקבוצה בסרגל הצד; בלי זה הדף נשאר שטוח לצד דפי הליבה.
- ככל ש-`order` קטן יותר, כך הוא מופיע מוקדם יותר.

פרטים ב-[דפי ניהול](admin-pages.nomen).

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

נקודת חיבור היא **הצהרה על נקודת כניסה ציבורית**, לא נתיב (route). תפקידה: דף «נקודות עיגון של תוספים» בלוח הניהול מציג באיזו כתובת התוסף תופס מקום ובעל האתר יכול לשנות את הנתיב; השינוי נכתב חזרה ל-`config/plugins/<slug>.json` והתוסף קורא אותו מחדש עם `Plugins::config()`.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

הנתיבים האמיתיים עדיין נרשמים ב-`boot` עם `Plugins::route()`, כשהנתיב נלקח מ-`mountUrl()` — אל תקבעו אותו בקוד.

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- בהפעלה, הסדר ממוין לפי טבלה זו; תוספים שתלויים בהם נטענים ראשונים.
- תלות שלא הותקנה, לא הופעלה או לא ממלאת את הגרסה משמעה: **התוסף הזה לא נטען בכלל**; הסיבה נראית ב-`error_log` וב-`plugins list`.
- כתיבת האילוצים כמו `requires.Nomen`: `>=1.4`, `^1.4`, `~1.4.2`; מחרוזת ריקה משמעה כל גרסה.
- אינטגרציות ש"עובדות אם הוא קיים ורצות מצוין בלעדיו" לא שייכות לכאן; החליטו עם `class_exists` / הוקים.

## requires.message

אופציונלי, קטע NomenCode שמסביר למה התוספים האלה נדרשים. דף `/special/plugins` בלוח הניהול מרנדר אותו כטקסט תיאורי; בלי זה: עם תלויות מוצגות תוויות סטטוס (מופעל / לא מותקן / גרסה ישנה מדי / טעינה נכשלה), ובלי תלויות מוצג «אין דרישות מוקדמות לתוספים».

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` נכתב כמשפט מקור באנגלית ועובר דרך `t()` לפני הרינדור; כדי לתרגם, העתיקו את כל המשפט (כולל התחביר `{}`) אל `i18n/<שפה>.json` של התוסף עצמו. התחביר ב-[NomenCode](../nomencode.nomen).

## nomenCode

תוסף יכול להרשם עם תחביר NomenCode משלו בלי לגעת בליבה. אחרי התקנה, הפעלה וחיבור ה-autoload, הליבה רושמת אותו מטבלה זו:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}`, קריאה חוזרת `($inner, $context)`.
- `functions`: `{references}` / `{references:ארגומנט|ארגומנט}`, קריאה חוזרת `($args, $context)`.
- `directives`: `@cite|...`, ערכים כמו באפשרויות של `NomenCode::registerDirective()`; לשימוש חשוף כתבו `"bare": true`.
- קריאה חוזרת שמחזירה מחרוזת עוברת escape כטקסט פשוט; החזרת `['html' => ...]` מוצאת כפי שהיא.
- אפשר גם לקרוא ל-`NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` ישירות ב-`boot`; אותה תוצאה. התחביר ב-[NomenCode](../nomencode.nomen).

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- שמות יכולות משתמשים באותיות קטנות, ספרות ונקודות; קידומת תוסף (`bookmarks.`) מומלצת כדי שלא יתנגשו עם הליבה או תוספים אחרים.
- `label` / `description` הם מפתחות מילון, עוברים דרך `t()` בעת רינדור.
- `defaults` ממלא רק את הפערים שבהם אף אחד לא קבע: חוקים שנכתבים בלוח הניהול ו-`config/permissions.php` — שניהם גוברים עליו. שדרוג תוסף שמשנה את ברירות המחדל לא יחזיר בשקט את בחירות בעל האתר.
- ההכרעה עדיין מתבססת רק על יכולת: ב-middleware של הנתיב כתבו `['can:bookmarks.manage']`, או בקוד `Gate::can('bookmarks.manage')`. לאחת מהיכולות השתמשו ב-`Gate::canAny()` / `Gate::userCanAny()` או ב-middleware `can:a|b`.
- בדיקת הבעלות נקראת ב-`boot` דרך `Permissions::register('bookmarks.edit', [...], $checker)`, או ישירות דרך `Permissions::owns()`.
- ה-hook לסינון `gate.groups` יכול להוסיף או להסיר קבוצות למשתמש לפי מקור חיצוני; `permissions.changed` מופעל לאחר שינוי כללים, תפקידים, קבוצות מותאמות אישית ושיוך משתמשים, לניקוי מטמון או סנכרון עם מערכות חיצוניות. שניהם משמשים רק בקוד תוסף בצד השרת.

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| מפתח | תיאור |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | משמש כשאף ערך לא נשמר; ערך לא תקין נופל לברירת המחדל של הסוג ונרשם ביומן |
| `label` / `description` | מפתחות מילון |
| `required` | דוחה שמירה כשמוגש ריק |
| `secret` | לא מוצג בחזרה בייצוא של לוח הניהול; רק מסכה מופיעה |
| `min` / `max` | טווח לשדות מספריים |
| `max_length` | אורך קיצוץ למחרוזות |
| `pattern` | ה-regex שהמחרוזת חייבת להתאים לו, למשל `/^[a-z0-9-]+$/` |
| `options` | ערכי מועמדים ל-`enum` |

הערכים נמצאים ב-`config/plugins/<slug>.settings.json`, לא בתיקיית התוסף, כך ששדרוג התוסף לא דורס אותם. קריאה וכתיבה:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

אפשר לשנות אותם גם משורת הפקודה:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- הנתיבים יחסיים לתיקיית `assets/` של התוסף; `styles` מקבל רק `.css` ו-`scripts` רק `.js`.
- `deps` מבטיח סדר בכך שהוא מצביע על קובץ אחר מאותו סוג; שגיאת כתיב רק נרשמת ביומן, המשאב לא אובד.
- `when` הוא תו כללי לנתיב, `*` מתאים לכל תו; בלי זה, טעינה בכל האתר. `/admin*` מתאים גם ל-`/admin` וגם ל-`/admin/users`.
- ככל ש-`priority` קטן יותר, הוא יוצא מוקדם יותר; משווים רק בין משאבים שאין ביניהם קשר תלות.
- אפשר גם להמשיך להרשם דינמית ב-`boot` עם `Plugins::style()` / `Plugins::script()`; שני הדרכים מתמזגות ומסירות כפילויות.

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- מזהי משימות בלי נקודה מקבלים אוטומטית קידומת `<slug>.`; `every` בשניות, מינימום 30.
- `daily_at` משתמש ב-`HH:MM` של אזור הזמן של האתר; בוחרים או אותו או `every`.
- המשימות מופיעות ברשימת המשימות של דף ההגדרות בלוח הניהול ומופעלות גם דרך `php bin/nomen schedule run`.
- לשליטה רבה יותר (הרשמה דינמית, משימות עם תנאים), הוק `schedule.tasks` עדיין זמין.

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- רצים רק מ-`php bin/nomen plugins enable/disable/upgrade/uninstall`; בקשות רגילות לא נוגעות בהם.
- סדר: מיגרציות ← `install` (רק בפעם הראשונה) ← `enable`. `enable` מקבל ארגומנט שאומר אם זו ההתקנה הראשונה.
- `upgrade($from, $to)` נקרא רק כשגרסת המניפסט השתנתה; ה-`$purge` של `uninstall($purge)` אומר שבעל האתר ביקש לנקות את הגדרות האתר.
- חריגה בקריאה חוזרת עוצרת את ההפעלה / ההשבתה; רשימת `enabled` לא נכתבת.
- פרטים וגלגול לאחור ב-[מחזור חיים](lifecycle.nomen).

## טעויות נפוצות

| תסמין | סיבה |
| --- | --- |
| רשימת התוספים מציגה `הופעל אך הטעינה נכשלה` והיומן אומר «לא ניתן לקריאה» | שם מחלקה או מתודה ב-`hooks` שגוי, או שקידומת `autoload` לא תואמת ל-`namespace` |
| שינויים לא נכנסים לתוקף | הקבצים קיימים אבל לא נוספו ל-`enabled`; או opcache לא רענן |
| `plugin.json` מצהיר על `specialPages` ובכל זאת 404 | אם הרישיות של המפתח תקינה, בדקו אם `handler` ניתן לקריאה; ה-slugs של דפים מיוחדים מתאימים באותיות קטנות |
| התיאור עדיין באנגלית באתר הסיני | ל-`i18n/zh-hans.json` חסרה הערך הזה; המפתח של `description` הוא משפט המקור האנגלי עצמו |

בקריאת הגדרות / משתני סביבה, במפתחות שבהם 0 הוא ערך לגיטימי (כמו גבול עליון של מתג) **אל תשתמשו ב-`?:` כגיבוי** — ב-PHP, `"0"` הוא falsy, כך ש-0 שהמשתמש הגדיר חוזר בשקט לברירת המחדל בלי שנראה שום שגיאה. השתמשו ב-`??` למערכים ובדיקת ריקנות מפורשת למשתני סביבה:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
