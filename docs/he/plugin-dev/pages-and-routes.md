<h1>דפים וניתוב</h1>

תוסף יכול לחשוף כתובות חיצוניות בשלוש דרכים, ולכל אחת מטרה שונה:

| דרך | כתובת | מתאים ל |
| --- | --- | --- |
| דף מיוחד | `/special/<slug>` | דפי מצב, דפי הסבר, דפי בדיקה למנהלים |
| נקודת הרכבה + מסלול | אתה קובע; ברירת המחדל `/example` | הכניסה הרשמית של התוסף; מנהל האתר עשוי לשנות את הנתיב |
| רישום מסלול בלבד | נתיב קבוע | ממשקי API פנימיים, יציאת נכסים, כתובות חזרה |

## דף מיוחד

מספיק לרשום אותו במניפסט; אין צורך לכתוב מסלול:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

slug יכול להכיל קווים נטויים; `"pages/allpages"` הופך ל-`/special/pages/allpages`, ואין חובה להשתמש בקידומת של התוסף עצמו.

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- פונקציית הטיפול מחזירה **מחרוזת HTML**; הליבה מכניסה אותה למעטפת `templates/special.php` (הכותרת ופירורי הלחם מטופלים על ידי המעטפת).
- `access` הוא `public`, `auth`, `admin` או `can:bookmarks.manage` (לכמה אפשרויות נכתב `can:a|b`). `auth` מפנה ב-302 לעמוד ההתחברות עם כתובת החזרה כשאין התחברות; `admin` חוסם גם מי שאינו מנהל; `can:` דורש התחברות והחזקה ביכולת המתאימה.
- `styles` הוא רשימת כתובות של גיליונות עיצוב נוספים שיופיעו ב-head של הדף; את קובצי העיצוב יש לשרת בעצמך דרך מסלול או נקודת הרכבה.
- את `title` כותבים כנוסח המקורי באנגלית; בזמן הרינדור הוא עובר דרך `t()`.

היתרון של דף מיוחד הוא שאין צורך לנהל כלום: הכתובת קבועה, הוא לא תופס מקום בניווט, והמעטפת תואמת לסקין של האתר. **אם דף מיוחד מספיק — אל תבנה מסלול משלך.**

## נקודת הרכבה + מסלול

נקודת הרכבה מצהירה "איזו כתובת ציבורית התוסף תופס"; מנהל האתר יכול לראות ולשנות אותה בדף "נקודות גישה" בלוח הניהול:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` מתייחס לשם מפתח בתוך `config/plugins/<slug>.json`. כשמנהל האתר משנה את הנתיב, זה נכתב לקובץ הזה והתוסף קורא אותו מחדש:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` מחזיר `null` כשהתוסף לא מותקן; בשימוש באתר שלך אפשר ליפול חזרה לערך ברירת המחדל.

את המסלולים רושמים ב-`boot`, כשהנתיב נלקח מ-`basePath()`:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### פרמטרי נתיב

`{name}` תואם לקטע אחד (ללא `/`); `{path:.*}` תואם למספר קטעים. הפרמטרים מועברים לפונקציית הטיפול לפי **שם**:

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

השם חייב להתאים בדיוק למה שבתוך `{}`. אם כותבים `$name` כשהמסלול משתמש ב-`{slug}`, מקבלים שגיאת פרמטר.

יש שתי דרכי כתיבה:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### מידלוור

הארגומנט השלישי הוא מערך של middleware:

| שם | השפעה |
| --- | --- |
| `auth` | מפנה ב-302 משתמש לא מחובר אל `/login`, עם כתובת חזרה |
| `admin` | בנוסף ל-`auth` דורש גם הרשאת מנהל; אחרת 403 |
| `can:<יכולת>` | דורש שלמשתמש הנוכחי תהיה היכולת הזו, אחרת 403; לכמה אפשרויות נכתב `can:a\|b` ודי שאחת תתקיים |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

בפונקציית טיפול מסוג POST צריך לאמת CSRF בעצמך (`Csrf::verify()`); שכבת המסלולים לא עושה את זה.

## שני שערים גלובליים

שני השערים — דוא"ל לא מאומת ו"מצב שחזור" — רצים לפני המסלולים:

- חשבונות עם דוא"ל לא מאומת מופנים ב-302 אל `/activate`. דפי תוסף לא נמצאים ברשימת ההיתר, **אז אל תצפה לשרת דפים למשתמשים לא מאומתים**.
- כשמצב השחזור פעיל, דפים רגילים נחסמים, אבל נקודות הקצה POST של התוסף נשארות נגישות. במקומות שבאמת צריך לחסום — תשפוט בעצמך:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## סדר המסלולים

מסלולי התוסף נרשמים **לפני** מסלולי הליבה; נתיבים מדויקים באותו שם יוחלפו על ידי הליבה. לכן:

- אם רוצים לדרוס כתובת — תוסף לא יכול (וזה מכוון);
- מסלול wildcard רחב במיוחד (למשל `/{path:.*}`) יחטוף את כל כתובות הליבה; אל תעשה את זה.

## נכסים סטטיים

שני סוגים:

1. תיקיית `assets/` + `/plugin-assets/<slug>/<path>` — הליבה כבר רושמת אותה; צריך רק לרשום את העיצוב:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. רישום מסלול משלך לשרת קבצים (כשצריך בדיקת הרשאות, או כשהקובץ לא נמצא תחת `assets/`). ה-`/plugin-assets/` של הליבה משרת רק סוגים מרשימת ההיתר (css, js, תמונות, פונטים, json); הנתיב לא יכול לצאת מ-`assets/`.

פרטים ב-[תבניות ונכסים](templates-and-assets.nomen).

## דוגמה מלאה

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $数据, 'default')` משתמש בפריסת ברירת המחדל של האתר; אם רוצים שהתוסף יביא פריסה משלו, כותבים `'@<slug>/<布局名>'` — והסקין עדיין יכול לדרוס אותה.
