# config/csp.php

> דף זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש אחרי שינוי בקוד — עריכות ידניות יימחקו.
>
> מקור: `config/csp.php`

מדיניות אבטחת תוכן: כברירת מחדל רק דיווח (Content-Security-Policy-Report-Only); עבור ל-enforce לאחר שמנהל האתר עיין ביומני `/csp-report`. enforce חוסם סקריפטים מוטמעים ומאפייני `onclick` ללא nonce בסקינים / תוספים.

סך הכול 2 פריטים.

## פריטי תצורה

| מפתח | משתנה סביבה | ברירת מחדל | תיאור |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | כתובת URL לדיווח הפרות. ריק = ללא report-uri. |
