# מדריך ההגדרות

עמוד אחד לכל קובץ הגדרות. סדר העדיפויות בקריאת ההגדרות הוא **`.env` → `config/installed.php` → הערכים המילוליים בקובץ**; «ערך ברירת מחדל» בטבלה מתייחס לרמה האחרונה; אם בעמודה «משתנה סביבה» יש ערך, פירושו ש-`.env` יכול לדרוס אותו.

| קובץ | הגדרות |
|---|---|
| [activity.php](activity.md) | 3 |
| [app.php](app.md) | 59 |
| [assets.php](assets.md) | 2 |
| [autoupdate.php](autoupdate.md) | 25 |
| [brand.php](brand.md) | 18 |
| [consent-age.php](consent-age.md) | 46 |
| [csp.php](csp.md) | 2 |
| [email-policy.php](email-policy.md) | 11 |
| [email.php](email.md) | 7 |
| [identity-providers.php](identity-providers.md) | 56 |
| [nomencode.php](nomencode.md) | 9 |
| [passwords.php](passwords.md) | 3 |
| [permissions.php](permissions.md) | 17 |
| [plugins.php](plugins.md) | 1 |
| [profile.php](profile.md) | 2 |
| [recovery.php](recovery.md) | 3 |
| [report.php](report.md) | 1 |
| [skins.php](skins.md) | 2 |
| [sudo.php](sudo.md) | 4 |
| [time.php](time.md) | 4 |

קבצים מסוג נתונים (`countries.php` / `genders.php` / `consent-age-sources.php`) הם קבועי רשימה, לא פריטים הניתנים לכיוונון — הסתכלו ישירות ב-`config/`; `home-nomenid.php` מיועד רק לאתר הרשמי ואינו נכלל בחבילות הפרסום.
