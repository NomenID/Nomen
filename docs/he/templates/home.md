# תבניות: דף הבית

> דף זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי הקוד — עריכות ידניות יוחלפו.
>
> מקור: נקודות קריאה ל-`Response::view()` בקוד ו-`docs-internal/docmeta/templates.json`

### home

דף הבית המוגדר כברירת מחדל. פלט PHP טהור; הכותרת, כותרת המשנה והכפתורים נקראים מהגדרות האתר, ומקטעי התוכן נקבעים על ידי ה-hook `homepage.sections`.

- קובץ: `templates/home.php`
- משתנים: `home`, `brand`, `urls`, `links`

### home-page

העטיפה כשדף הבית מצביע על דף של Pages. מכניס את גוף הדף למעטפת האתר ללא עיצוב נוסף.

- קובץ: `templates/home-page.php`
- משתנים: `page`, `html`

### home-custom

העטיפה לתבניות דף בית מותאמות אישית. ה-HTML שהוחזר על ידי `config/home-*.php` מוטמע ישירות; האתר הרשמי משתמש בו כדי להרכיב את `home-nomenid.php`.

- קובץ: `templates/home-custom.php`
- משתנים: `body`
