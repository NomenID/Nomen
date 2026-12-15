<h1>דפי ניהול</h1>

מעטפת הניהול היא אפליקציית Vue חד-עמודית; דפי התוספים עדיין **HTML שמוחזר מהשרת**: הפרונטאנד מביא `{title, description, tabs, body}` מ-`/api/admin/plugin/<slug>` ומכניס את `body` לפאנל. אז תוסף לא צריך להבין Vue; מספיק שיוציא HTML.

## רישום

כתבו במניפסט:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

או כתבו קוד ב-`boot` (שקול):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| שדה | תיאור |
| --- | --- |
| `title` | שם הדף, כתוב כמשפט האנגלי המקורי; עובר דרך `t()` בעת רינדור |
| `description` | שורת התיאור מתחת לשם הדף; עוברת גם דרך `t()` |
| `handler` | מחזיר מחרוזת HTML |
| `menu` | מחרוזת = טקסט תפריט; `false` = לא נכנס לתפריט, נגיש רק ישירות ב-`/admin/<slug>` |
| `ability` | אופציונלי. היכולת הנדרשת לצפייה בעמוד ולקריאה ל-API של הנתונים (למשל `bookmarks.manage`); אם לא נכתב, נדרשת רק `admin.access`. תפריטים, `/api/admin/plugin/<slug>` והבקרים נחסמים לפיה |
| `group` | שם קבוצת סרגל הצד; אם לא נכתב, מוצג יחד עם דפי הליבה באותו מישור |
| `order` | ככל שהמספר קטן יותר כך הדף מוקדם יותר; דפי הליבה משתמשים ב-10–30 |

ב-slug מותרים רק `a-z`, `0-9` ומקף; אם נכתב בטעות, תיווסף שורה ביומן והעמוד לא יירשם. נקודות קצה POST של שליחת טפסים, כשאלו רושמות נתיב בעצמן, צריכות גם הן middleware של אותה יכולת, ולא להגן רק על ה-API של העמוד.

## טאבים

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

כשיש `tabs`, `handler` כבר לא בשימוש. הפרונטאנד מחליף טאבים על ידי שינוי `?tab=<id>` והבאת JSON מחדש, אז ה-handler של כל טאב חייב להיות מסוגל לרנדר באופן עצמאי.

## טפסים

הוסיפו `data-admin-ajax` לטופס; את השליחה מטפלת המעטפת: היא שולחת POST אל ה-`action` של הטופס, ואחרי הצלחה הפאנל מתעדכן אוטומטית.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- אם רוצים קודם חלון אישור: `data-admin-confirm="Delete this bookmark?"` (הטקסט עובר escape, אז כתבו את הטקסט ישירות).
- אם רוצים לחזור לדף ניהול אחרי הטיפול: שימו בטופס `<input type="hidden" name="_return" value="admin">`, ותבדקו זאת בעצמכם בקונטרולר.
- **CSRF חובה**: `Csrf::field()` מוציא שדה נסתר; בפונקציית הטיפול `Csrf::verify()`.
- קישורים אל `/admin/...` מטופלים על ידי ה-SPA; לקישורים חיצוניים הוסיפו `target="_blank"`.

## סגנונות

הניהול מגיע עם סט מחלקות; השתמשו בהן ישירות, אל תעתיקו סט אחר:

| מחלקה | שימוש |
| --- | --- |
| `a-card` | מיכל כרטיס לבן |
| `a-table` | טבלה |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | כפתורים |
| `a-input` / `a-select` / `a-textarea` | בקרות טופס |
| `a-field` | עטיפה של תווית + בקרה |
| `a-tabs` | סרגל טאבים |
| `a-empty` | מצב ריק |

צריכים CSS / JS נוסף:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

שני אלה מופקים רק בפריסת הניהול. הנתיבים יחסיים לשורש האתר, לא לתיקיית התוסף.

## שינוי דפי ניהול של הליבה

כל רשימה בניהול פותחת `filter`; תוספים יכולים להוסיף לנתונים (בלי להסיר את המשמעות של שדות הליבה):

| הוק | מקבל | מוסיף |
| --- | --- | --- |
| `admin.menu.items` | פריטי תפריט סרגל הצד | פריטי תפריט מותאמים (הסוג שלא נכנס לרג'יסטר `pages`) |
| `admin.dashboard.stats` | מספרי הסטטיסטיקות של דף הסיכום | הפחתת חשבונות מיוחדים לפי קריטריוני האתר |
| `admin.dashboard.cards` | כרטיסי סטטיסטיקה של דף הסיכום | כרטיסי מונה משלו של התוסף |
| `admin.dashboard.online` | משתמשים מחוברים | סינון רשימת המחוברים |
| `admin.dashboard.recent_logs` | פעילות אחרונה | סינון הלוגים האחרונים |
| `admin.dashboard.site` | בלוק מידע האתר בדף הסיכום | השלמות כמו מצב ריצה, גרסה |
| `admin.dashboard.news` | כרטיס החדשות בדף הסיכום | הודעות / עדכונים משלו של התוסף |
| `admin.dashboard.data` | כל חבילת נתוני הסיכום | מפלט אחרון: שינוי שדות או פגינציה |
| `admin.site_health.tests` | רשימת בדיקות תקינות האתר | בדיקות תקינות משלו של התוסף |
| `admin.users.query` | שאילתת רשימת המשתמשים | הוספת `where` / `from` / `order` |
| `admin.users.filters` | אפשרויות סינון של רשימת המשתמשים | הוספת אפשרויות סינון |
| `admin.users.sorts` | אפשרויות מיון של רשימת המשתמשים | הוספת דרכי מיון |
| `admin.users.rows` | שורות רשימת המשתמשים | עמודת נתונים לכל משתמש |
| `admin.users.data` | כל חבילת נתוני רשימת המשתמשים | מפלט אחרון: שינוי שדות או פגינציה |
| `admin.user.detail` | payload פרטי המשתמש | הוספת בלוק לדף הפרטים |
| `admin.apps.list` / `admin.apps.detail` | רשימת אפליקציות / פרטים | כמו למעלה |
| `admin.logs.rows` | שורות יומן הפעילות | כמו למעלה |
| `admin.settings.data` | נתוני דף ההגדרות | הוספת מדור לדף ההגדרות |
| `admin.settings.saved` | ערכי הגדרות שנשמרו | שמירה או ניקוי מטמון בהתאם |
| `admin.plugin.page.body` | HTML של דף הניהול של התוסף | הוספת דברים לדפים של תוספים אחרים (נדיר) |

### שאילתת רשימת המשתמשים

`admin.users.query` מקבל `select`, `from`, `where`, `params`, `order`, `limit`, `offset` ו-`search` / `filter` / `sort` / `page`, ומחזיר את אותו מבנה. `where` הוא מערך של קטעי SQL, `params` הם placeholders עם שם; `from` ו-`order` נשזרים ב-SQL כמו שהם, התוסף אחראי לבטיחותם. לסינון לפי טבלה קשורה השתמשו ב-`EXISTS`, לא ב-JOIN של אחד-לרבים, אחרת סכום הפגינציה יוכפל. הוסיפו אפשרויות סינון ב-`admin.users.filters`, ובשאילתה הוסיפו את ה-`where` המתאים לפי `filter`.

### פורמט בדיקות תקינות האתר

כל פריט שמוסף ל-`admin.site_health.tests`:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

את `label` / `description` מתרגם התוסף עצמו; הליבה רק מסווגת ומציגה.

פריטי החדשות בדף הסיכום (`admin.dashboard.news`) משתמשים ב-`{id, title, date, url, priority, summary}`; `priority` משתמש ב-`security` / `critical` / `normal` / `feature`, וזה משפיע רק על צבע התג.

כשמוסיפים שדות ל-`admin.users.rows` שימו לב: **אל תכניסו ערכים רגישים**; רשימות הניהול מיוצאות ל-CSV.

## דוגמה מלאה

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

הכתובת של `save` אינה דף `/admin/...` אלא route POST רגיל, שנרשם ב-`boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

יעד ה-POST של טופס ניהול יכול להיות כל כתובת; `data-admin-ajax` דורש רק להחזיר JSON.
