<h1>תבניות ומשאבים</h1>

ל-HTML של תוסף יש רק שתי דרכים: קובצי PHP בתוך `templates/`, או מחרוזות שנבנות ישירות בפונקציית הטיפול. **אל תבנה HTML ארוך מעשרים שורות**, שים אותו בתבנית, והסקין יוכל לדרוס אותה.

## תבניות

```
plugins/example/
├── templates/
│   ├── status.php        面板正文
│   └── list.php          列表页
├── layouts/
│   └── wide.php          插件自带的布局（可选）
└── assets/
    └── example.css
```

עיבוד (rendering):

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // 套站点默认布局
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // 套插件自己的布局
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // 只要片段，不要布局
```

אחרי `@` בא ה-slug של התוסף. המשתנים הזמינים בתבנית הם המפתחות של המערך בפרמטר השני (הוא עובר דרך `extract()`), אז:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

ההערה `@var` בתחילת הקובץ מיועדת לבני אדם; היא לא חובה, אבל עורכי PHP מסתמכים עליה להשלמה אוטומטית, אז שווה לכתוב אותה.

**כל פלט חייב להיות מוצל (escaped).** תבניות הן PHP טהור, בלי שכבת הצללה אוטומטית; `<?= $row['title'] ?>` הוא XSS.

### הסקין יכול לדרוס

סדר החיפוש (`Skins::template()`):

1. הסקין הנוכחי `skins/<skin>/templates/@example/list.php`
1. הסקין ברירת המחדל `skins/<skin>/templates/@example/list.php`
1. התוסף עצמו `plugins/example/templates/list.php`

כך גם לגבי הפריסות (layouts) של התוסף עצמו; הסקין שם אותן ב-`skins/<skin>/layouts/@example/wide.php`. כלומר התוסף אחראי על התוכן והסקין על המראה; כשמנהל האתר מחליף סקין, דפי התוסף משתנים יחד איתו.

### אל תעתיק בעצמך קטעים משותפים

לקטעים שכבר קיימים באתר, השתמש באלה שהליבה מספקת; אל תעתיק גרסה משלך לתוך התוסף:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // 语言选择器
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // 移动端抽屉
```

`Skins::template()` מחזיר נתיב; הכנס אותו ב-`require`, והמשתנים נלקחים מהסקופ הנוכחי. הסקין יכול לדרוס גם את הקטעים האלה.

## משאבים סטטיים

שים אותם ב-`plugins/example/assets/`; הם נשלחים דרך הנתיב שכבר רשום: `/plugin-assets/<slug>/<路径>`.

עדיף להצהיר עליהם במניפסט; הפריסה פולטת אותם אוטומטית, ואפשר גם לציין תלויות ובאילו דפים בלבד לטעון אותם:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` הוא תבנית wildcard לנתיב; ריק פירושו כל האתר. פרטי השדות ב-[שדות המניפסט](manifest.md#assets).

אם צריך להחליט מה לטעון לפי ערכי זמן ריצה, רשום אותם ב-`boot`:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

שתי הדרכים מתמזגות ומנקות כפילויות; מה שהוצהר במניפסט בא קודם.

קבלת כתובת של משאב (כשכותבים `<img>` ידנית בתבנית):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` יוצר `/plugin-assets/example/icon.svg?v=<内容哈希前 8 位>` – הכתובת משתנה כשהקובץ משתנה, אז אין צורך להחליף `?v=` ידנית.

### מה אפשר לשלוח

| סוג | סיומת |
| --- | --- |
| סגנונות | css |
| סקריפטים | js |
| תמונות | svg png jpg jpeg gif webp ico |
| גופנים | woff woff2 ttf |
| נתונים | json |

כל סוג אחר מחזיר 404. `.php`, `.sql`, `.env` וכאלה לעולם לא נשלחים, והנתיב לא יכול לקפוץ החוצה מ-`assets/`.

תגובות משאבים נושאות `Cache-Control: public, max-age=604800` (7 ימים). **כששינית קובץ אבל מספר הגרסה לא השתנה**, CDN והדפדפן עלולים עדיין לשלוח את הישן; מספר הגרסה מבוסס ה-mtime של `assetUrl()` פותר את זה; אם אתה כותב את הכתובת ידנית, הוסף בעצמך `?v=<8 位随机>`.

### ב-CSS השתמש במשתנים של האתר

הסגנונות של התוסף צריכים לעקוב אחרי הנושא הבהיר/כהה של האתר; אל תקבע צבעים קבועים:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

הפרמטר השני של `var()` הוא ערך הגיבוי; משתמשים בו כשהסקין לא מגדיר את המשתנה. הטבלה המלאה של המשתנים ב-[משאבים סטטיים של סקינים](../skin-dev/assets.nomen). צבעי המותג רק כנגיעות; אל תכסה בהם בלוקים שלמים.

## הוספת דברים לרכיבים אחרים

יש מקרה שבו תוסף לא מוציא דף, אלא מוסיף יכולת לאחד מרכיבי הליבה. המוסכמה היא **אובייקט גלובלי + זיהוי יכולת**; אם הליבה לא משיגה אותו, היא מתדרדרת:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // 核心拿这两个字段画 <svg>
    }
};
```

בצד הליבה:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // 用插件给的能力
} else {
    // 降级：显示文字让用户手动输
}
```

הדוגמה הקיימת היא תוסף `totp-qr`: הוא מצייר בדפדפן את קוד ה-QR של אימות דו-שלבי, והמפתח לא יוצא מהאתר; בלי התוסף הזה, דף ההגדרות מציג רק את טקסט המפתח. כשכותבים תוספים כאלה, זכור: **הליבה חייבת לפעול גם בלי לדעת שאתה קיים**; אל תיתן לחסרונו של תוסף לגרום למסך לבן.

## רשימת בדיקה

- [ ] לכל `<?=` בתבניות יש `htmlspecialchars()`
- [ ] `@<slug>` תואם לשם התיקייה
- [ ] המשאבים נרשמו דרך `Plugins::style()` / `script()`; אין `<link>` כתוב ידנית בתבניות
- [ ] הצבעים עוברים דרך משתני CSS; נבדקו בהיר וכהה
- [ ] נפתח בטלפון (דפי הרשימה של תוספים נוטים ביותר לגלישה אופקית)
