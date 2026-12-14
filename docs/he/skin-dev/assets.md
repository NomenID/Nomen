<h1>נכסים סטטיים</h1>

ה-CSS/JS של הסקין נמצאים בתיקיית `assets/` הפרטית של הסקין, ונשלחים דרך הנתיב `/skin-assets/<slug>/` של הליבה, עם hash תוכן וקאש של 7 ימים. אל תעתיקו עוד קבצים אל `public/assets/skins/`.

ה-CSS של הליבה נמצא ב-`public/css/` ומשותף לכל הסקינים. **אל תשנו קבצי ליבה בסקין** — הם יוחלפו בשדרוג.

## כקבצים

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

ב-layout, צרו כתובות עם `Skins::assetUrl()`:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` הוא 8 התווים הראשונים של ה-md5 של תוכן הקובץ; הוא משתנה אוטומטית כשהקובץ משתנה, ואין צורך לכתוב אותו ידנית. נכסים נשלחים רק אם הסקין מותקן (קיים `skins/<slug>/skin.json`); חציית נתיב (path traversal) וסיומות שאינן ברשימת ההיתרים נדחות. יכולת זו דורשת Nomen 1.14.3+.

גם שינויים קטנים של כמה עשרות שורות אפשר להטמיע ישירות ב-layout, אבל אי אפשר לשמור אותם בקאש, וכל שינוי מכביד על כל העמוד; סקין רציני משתמש ב-`assets/` שלמעלה.

## משתני CSS

כדי לשנות את הצבעים של סקין, דרסו (override) את המשתנים האלה — אל תשנו את הצבעים בתוך הסלקטורים. הליבה מגדירה סט ב-`public/css/style.css` (כהה הוא ברירת המחדל, ובהיר תחת `[data-theme="light"]`); מספיק שהסקין ידרוס את שני המקומות `:root` ו-`[data-theme="light"]`:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

לתמה הבהירה כתבו `[data-theme="light"] { --color-bg: #ffffff; ... }`. **צריך לספק את שני הסטים**, אחרת משתמש שמחליף תמה יראה שחצי מהצבעים לא השתנו בהתאם.

שימוש ברכיבים (components):

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

הוספת ערך גיבוי `var(--color-bg-secondary, #161b22)` יציבה יותר: אם הסקין שוכח הגדרה, הצבע לא יהפוך לשקוף.

## כהה / בהיר

- כתיבת סט צבעים אחד בלבד משמעותה תמיכה בתמה אחת בלבד. או שכותבים את שני הסטים, או שמשתמשים במשתנים בכל מקום.
- את הערך הסופי של התמה כותב ה-layout על `<html data-theme>`: ללא העדפת משתמש הוא עוקב אחרי המערכת, והמשתמש יכול גם לנעול בהיר/כהה. ה-CSS של הרכיבים מזהה רק את `[data-theme="light"]`; אל תקשיבו בעצמכם ל-`prefers-color-scheme`, אחרת תהיה התנגשות עם ההעדפה המקומית של האתר.
- מניעת הבזק במסך הראשון: ב-layout, לפני ה-CSS, הגדירו את `data-theme` עם סקריפט מוטמע (הקטע הזה קיים בשלד).

## RTL

ערבית, עברית ופרסית דורשות שיקוף (mirror). לליבה יש `public/css/rtl.css`, שנטען לשפות RTL:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

אל תכתבו ב-CSS של הסקין מאפיינים כיווניים כמו `margin-left` / `padding-right`; השתמשו ב-`margin-inline-start`, `padding-inline-end` ו-`text-align: start`. אם כותבים מאפיינים כיווניים, צריך לשקף אותם שוב ב-`rtl.css`, וקל לפספס את זה.

את `<html dir="...">` הפיק ה-layout (`I18n::dir()`); אל תקבעו אותו בקוד קשיח ל-`ltr`.

## גופנים

`--font` כבר כולל גיבוי סיני (`Noto Sans SC`). אם הסקין רוצה להחליף גופן:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

קובצי גופן משל עצמכם נכנסים ל-`assets/fonts/`, ובקובץ ה-CSS מתייחסים אליהם בנתיב יחסי כמו `url("fonts/foo.woff2")` — ה-CSS נשלח מ-`/skin-assets/<slug>/skin.css`, כך שהנתיב היחסי נופל בתוך `assets/` של הסקין עצמו. `.woff2` עדיף, ו-`.woff` כגיבוי. **אל תפנו ל-CDN גופנים חיצוני** — באזורים מסוימים הוא לא נטען כלל, והעמוד מהבהב.

## תמונות

- לאייקונים שהסקין משתמש בהם, העדיפו SVG; שימו אותם ב-`assets/`.
- ב-CSS השתמשו בנתיב יחסי `url("images/foo.svg")`, או ב-PHP צרו כתובת מוחלטת עם `Skins::assetUrl($self, 'images/foo.svg')`.
- לתמונות דקורטיביות הוסיפו `alt=""`; לתמונות עם מידע כתבו `alt` ברור.

## רשימת בדיקה

- [ ] הנכסים נוצרים עם `Skins::assetUrl()`; אין נתיבי `/assets/skins/` כתובים ידנית
- [ ] נבדק תחת התמה הבהירה (לא רק כהה)
- [ ] נבדק בשפת RTL
- [ ] נפתח בטלפון; אין פס גלילה אופקי
- [ ] לא שונה אף קובץ ב-`public/css/`
