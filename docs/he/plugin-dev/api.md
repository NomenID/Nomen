<h1>API של האתר</h1>

`/nomen-api` הוא ממשק קריאה־בלבד לשליפת נתונים על ידי תוכנות חיצוניות; הפרמטרים עוקבים אחרי המוסכמה של MediaWiki: `action=query` עם `meta` / `list` / `titles`. הליבה מספקת את מודולי מידע האתר והגרסה; מודולים הקשורים לדפים נרשמים על ידי התוסף Pages עצמו — תוספים אחרים יכולים לצרף מודולים משלהם ב-`boot` באותה הדרך.

## רישום

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

לארבע שיטות הרישום אותה חתימה: `(name, callback, access, description, parameters)`. `parameters` ממפה שם פרמטר לתיאור באנגלית ומופיע כפי שהוא ב-`action=help`; כתוב תיאורים והודעות שגיאה באנגלית — פלט ה-API אינו מתורגם. לגישה שלושה ערכים:

| ערך | מי יכול לקרוא |
| --- | --- |
| `public` | כל אחד, אפילו בלי התחברות |
| `admin` | הפעלת מנהל, או `Authorization: Bearer` עם טוקן OAuth של מנהל |
| שם של יכולת, למשל `users.manage` | לחשבון שמתאים להפעלה או לטוקן יש יכולת זו (תירשם קודם עם `Permissions::register()`) |

**שם הרשאה שגוי מחזיר 500 ישירות** ולא מטופל כמו public. זה מכוון: שגיאות בבדיקת הרשאות חייבות להיות רועשות.

שמות יכולות נרשמים ב־`boot()` של התוסף; אז מופיעה עמודה נוספת בעמוד «הרשאות» בלוח הניהול, ומנהל האתר מחליט לאיזו קבוצה להעניק אותה:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## ארבעה סוגי מודולים

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

המערך המוחזר משמש ישירות כגוף התשובה.

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

המערך המוחזר מתמזג לתוך `query`. מפתח `continue` מורם לרמה העליונה (כמו ב־MediaWiki), והקליינט משתמש בו למעבר בין דפים.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

הליבה בונה את `query.pages` לפי הסדר של `titles`; מה שלא מופיע בתשובה מסומן `missing`. **את הסדר מבטיחה הליבה** — אתה רק צריך למסור את המערך.

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

מתמזג באותה רמה של `query`; מתאים ל«סטטיסטיקות קטנות ברמת האתר».

## פרמטרים

`$params` מכיל את פרמטרי המחרוזת הגולמיים הממוזגים (`$_GET` + `$_POST`); עליך לפרסר ולהגביל בעצמך את `limit`, `offset` וכו'. **אל תניח שמפתחות שלא נשלחו קיימים** — תן לכולם ברירת מחדל. רק callback של `prop` מקבל את מערך `titles` המפוצל (לפי `|`).

תחום את `limit` בעצמך. אל תיתן לבקשה אחת לשלוף את כל הטבלה — ה־API ציבורי ויסרקו אותו.

## שגיאות

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

הפלט אחיד:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` קורא ישירות ל־`exit`, אז אין צורך ב־`return` אחריו.

## פעולות כתיבה

הליבה אחראית רק להרשאת**קריאה**. כדי לספק ממשק כתיבה, תבדוק בעצמך:

- הפעלה + CSRF: `Api::requireAdmin()` מטפל בהרשאה; את ה־CSRF תבדוק בעצמך עם `Csrf::verify()`
- טוקן Bearer: עצב משלך; אל תעשה שימוש חוזר בטוקנים של אחרים ב־`oauth_access_tokens`

להניח ממשק כתיבה על `/nomen-api` דורש זהירות: המתג הכללי שלו נועד ל«נתונים לקריאה בלבד»; אם מנהל האתר מכבה אותו, ממשקי הכתיבה שלך נעלמים יחד איתו. אם אתה צריך פעולות כתיבה, בדרך כלל פתיחת נתיב רגיל נפרד ברורה יותר.

## המתג הכללי

ב«הגדרות» בלוח הניהול יש `api.nomen_api`, דולק כברירת מחדל. אחרי כיבויו, כל `/nomen-api` מחזיר 404, כולל המודולים שרשמת.

`action=help` מציג כל מודול מותקן עם תיאור, גישה ותיעוד פרמטרים — **כתוב את התיאור (הארגומנט הרביעי) ותיעוד הפרמטרים (הארגומנט החמישי) באנגלית**; תיאורים והודעות שגיאה לא עוברים דרך `t()`.

## נסה

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

בלי URL נקיים בסביבה מקומית, הנתיב הוא `/index.php?page=nomen-api&action=...` (ראה [מצב ללא URLs נקיים](../config.nomen)).

## רשימת בדיקה

- [ ] לכל מודול יש תיאור מובן ב־`action=help`
- [ ] ל־`limit` יש תקרה
- [ ] `titles` עם 200 ערכים בבת אחת לא קורס (שאל בקבוצות)
- [ ] מודולים ציבוריים לא חושפים פרטיות של משתמשים (לא אימייל, לא IP, לא מזהים פנימיים)
