# תבנית: מעטפת דף

> דף זה נוצר על ידי `code-scripts/docgen.php`; אחרי שינוי קוד פשוט צור מחדש; עריכות ידניות יימחקו.
>
> מקור: נקודות הקריאה ל-`Response::view()` בקוד וב-`docs-internal/docmeta/templates.json`

### app-shell

מעטפת אפליקציית ה-Vue של הפרונטאנד. מוציאה רק את נקודת ההרכבה והנתונים הראשוניים; את תוכן הדף מטפל הראוטר של הפרונטאנד.

- קובץ: `templates/app-shell.php`
- משתנים: `appProps`, `title`

### admin-shell

מעטפת אפליקציית ה-Vue של הניהול. כמו הפרונטאנד, זה נקודת הרכבה + נתונים ראשוניים; את הפריסה מספק ה-`admin-app.php` של הסקין.

- קובץ: `templates/admin-shell.php`
- משתנים: `appProps`

### special

המעטפת של דפים מיוחדים. דפי גרסה, דפי רישיון, דפי תוספים — כל דפי ה-`/special/<slug>` משתמשים בשכבה זו.

- קובץ: `templates/special.php`
- משתנים: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: העבירו true כדי לא לרנדר את כותרת הדף (תוסף Pages משתמש בזה)
  - `pageClass`: מחלקה שמתווספת למיכל, למשל `special-page--docs`
  - `extraCss`: מערך של כתובות גליונות סגנון נוספים
