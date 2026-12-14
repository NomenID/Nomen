<h1>פלאגינים רשמיים</h1>

ששה מגיעים עם חבילת הגרסה: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` ו-`api-code`. שני האחרים (`quick-central-login` ו-`site-notice`) אינם בחבילה; התקינו אותם בעצמכם לפי הצורך.

כל פלאגין הוא **מאגר משלו, Apache-2.0**, בקצב גרסה עצמאי בלי קשר לליבה. ההפעלה עובדת באותה דרך לכולם: שימו את התיקייה ב-`plugins/` והוסיפו את השם ל-`enabled` ב `config/plugins.php`.

| פלאגין | פעיל כברירת מחדל | מה הוא עושה | דרישות נוספות |
| --- | --- | --- | --- |
| [pages](pages.nomen) | כן | תיעוד באתר: כתיבת עמודי Markdown בתוך האתר | אין |
| [open-platform](open-platform.nomen) | כן | שער מפתחים: לאפשר לאחרים ליצור אפליקציות OAuth בעצמם | אין |
| [geoip](geoip.nomen) | כן | חיפוש מדינה / מקום לפי IP | **עליכם להתקין geoip2 ואת קובץ ה-mmdb בעצמכם** |
| [totp-qr](totp-qr.nomen) | כן | מצייר את קוד ה-QR של האימות הדו-שלבי בדפדפן | אין |
| [search](search.nomen) | **לא** | חיפוש באתר | מנוע חיצוני אופציונלי |
| [api-code](../api-code.nomen) | **לא** | קישור מזהה + התחברות בקוד דרך נקודת קצה HTTP | נקודת קצה HTTP שיכולה לשלוח קודים |
| [quick-central-login](quick-central-login.nomen) | לא בחבילה | התחברות ללא אישור לאפליקציות של צד ראשון | ליבה ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | לא בחבילה | פס הודעה בעמוד ההתחברות | ליבה ≥ 1.5.0 |

## התקנת אחד שאינו בחבילה

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

אחר כך הוסיפו אותו ל-`enabled` והריצו:

```bash
php bin/nomen plugins list      # ודאו שהוא «פעיל», לא «פעיל אבל הטעינה נכשלה»
```

## שלושה שלבים כלליים לפתרון בעיות

1. `php bin/nomen plugins list` — האם נטען, ואיזה תנאי דילג עליו (גרסה / הרחבת PHP).
1. הביטו ב-`error_log`; טעינת פלאגין שנכשלה כותבת שורה עם הסיבה.
1. הביטו בעמודים של הפלאגין: הנתיבים של `mounts` וה-slugs של `specialPages` במניפסט שלו.

הסיבה הנפוצה ביותר לדילוג היא ש-`requires.Nomen` לא מתמלא. אם פלאגין פתאום «מפסיק להגיב» אחרי שדרוג של הליבה, בדקו קודם את זה.
