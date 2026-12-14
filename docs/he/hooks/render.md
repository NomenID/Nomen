# הוקס: עיבוד דפים וניווט

> דף זה נוצר על ידי `code-scripts/docgen.php`; לאחר שינוי הקוד פשוט צרו אותו מחדש; עריכות ידניות יוחלפו.
>
> מקור: `docs-internal/docmeta/hooks.json` ונקודות הקריאה `Hooks::filter` / `Hooks::emit` בקוד

## ההוקס בקבוצה זו

| הוק | סוג | פרמטרים | מועד |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | ה-HTML הסופי של תחתית העמוד (לאחר עיבוד config/footer.php או ה-partial של הסקין) |
| `footer.links` | filter | links, brand, layout | מערך קישורי תחתית העמוד |
| `layout.body.end` | filter | html, layout | לפני `</body>` של הפריסה |
| `layout.body.start` | filter | html, layout | אחרי `<body>` של הפריסה |
| `layout.head` | filter | html, layout | לפני `</head>` של הפריסה; ערך ההחזרה מופיע כפי שהוא (הליבה מכניסה כאן קודם את ה-meta של generator / גרסה / סקין / שפה) |
| `meta.robots` | filter | directives, layout, path | בעת הרכבת meta robots ב-head; מחזיר מערך הוראות (למשל `['noindex']`), מערך ריק פירושו ללא פלט. פריסת הניהול משתמשת כברירת מחדל ב-`noindex, nofollow`; תוספים יכולים לפתוח לפי נתיב או להוסיף הוראות כמו `noarchive` |
| `meta.tags` | filter | tags, layout | לאחר הרכבת ה-meta ב-head של הדף; אלה שמתחילים ב-`og:` מופיעים כ-`property`, והשאר כ-`name` |
| `nav.items` | filter | items, userId | לאחר הרכבת הניווט של האתר (משותף לפריסת PHP ולמעטפת Vue) |
| `viewer.props` | filter | viewer, userId, user | לאחר הרכבת נתוני ה-viewer של ה-SPA |

## נקודות הפעלה

### footer.html

- סוג: filter
- פרמטרים: html, layout, brand, links
- מועד: ה-HTML הסופי של תחתית העמוד (לאחר עיבוד config/footer.php או ה-partial של הסקין)
- נקודות הפעלה:
  - `src/Footer.php` (filter)

### footer.links

- סוג: filter
- פרמטרים: links, brand, layout
- מועד: מערך קישורי תחתית העמוד
- נקודות הפעלה:
  - `src/Footer.php` (filter)

### layout.body.end

- סוג: filter
- פרמטרים: html, layout
- מועד: לפני `</body>` של הפריסה
- נקודות הפעלה: מופעל על ידי פריסת הסקין; קוד המקור נמצא במאגר שלו

### layout.body.start

- סוג: filter
- פרמטרים: html, layout
- מועד: אחרי `<body>` של הפריסה
- נקודות הפעלה: מופעל על ידי פריסת הסקין; קוד המקור נמצא במאגר שלו

### layout.head

- סוג: filter
- פרמטרים: html, layout
- מועד: לפני `</head>` של הפריסה; ערך ההחזרה מופיע כפי שהוא (הליבה מכניסה כאן קודם את ה-meta של generator / גרסה / סקין / שפה)
- נקודות הפעלה: מופעל על ידי פריסת הסקין; קוד המקור נמצא במאגר שלו

### meta.robots

- סוג: filter
- פרמטרים: directives, layout, path
- מועד: בעת הרכבת meta robots ב-head; מחזיר מערך הוראות (למשל `['noindex']`), מערך ריק פירושו ללא פלט. פריסת הניהול משתמשת כברירת מחדל ב-`noindex, nofollow`; תוספים יכולים לפתוח לפי נתיב או להוסיף הוראות כמו `noarchive`
- נקודות הפעלה:
  - `src/Meta.php` (filter)

### meta.tags

- סוג: filter
- פרמטרים: tags, layout
- מועד: לאחר הרכבת ה-meta ב-head של הדף; אלה שמתחילים ב-`og:` מופיעים כ-`property`, והשאר כ-`name`
- נקודות הפעלה:
  - `src/Meta.php` (filter)

### nav.items

- סוג: filter
- פרמטרים: items, userId
- מועד: לאחר הרכבת הניווט של האתר (משותף לפריסת PHP ולמעטפת Vue)
- נקודות הפעלה:
  - `src/Nav.php` (filter)

### viewer.props

- סוג: filter
- פרמטרים: viewer, userId, user
- מועד: לאחר הרכבת נתוני ה-viewer של ה-SPA
- נקודות הפעלה:
  - `src/AppData.php` (filter)
