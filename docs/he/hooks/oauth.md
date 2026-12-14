# הוק: OAuth ו-OIDC

> עמוד זה נוצר על ידי `code-scripts/docgen.php`; לאחר שינוי הקוד, פשוט צור אותו מחדש — עריכות ידניות יידרסו.
>
> מקור: `docs-internal/docmeta/hooks.json` ונקודות הקריאה ל-`Hooks::filter` / `Hooks::emit` בקוד

## ההוקים בקבוצה זו

| הוק | סוג | פרמטרים | מתי |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | לאחר הנפקת קוד ההרשאה; `silent` מציין שהפעם לא עברו בעמוד האישור (כבר הורשה בעבר, `prompt=none`, או שתוסף אישר את המסלול המהיר) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | בשלב ההכרעה של בקשת ההרשאה; החזרת מחרוזת שאינה ריקה = הבקשה מקבלת קוד ישירות ללא אישור, והקריאה החוזרת נושאת `spicallogin=<ערך מוחזר>` (החזרת `null` עוקבת אחר תהליך האישור הרגיל). יישומים שכבר הורשו מנותבים ישירות; אלה שטרם הורשו עוברים בעמוד ביניים (אנימציית סימון + שליחה אוטומטית). זהו הוק אסטרטגיית מוצר; האם לדלג על האישור או לא, התוסף מחליט בעצמו |
| `oauth.authorize.quick.settings` | filter | '', userId, client | מופעל כאשר תוסף אישר התחברות מהירה אך היישום טרם הורשה ויש להציג את עמוד הביניים; מחזיר נתיב פנימי באתר (המתחיל ב-/) כקישור למיקום שבו אפשר לכבות את ההתחברות המהירה; אם מחזירים מחרוזת ריקה, לא מוצג קישור (מתקבלים רק נתיבים פנימיים באתר; כתובות חיצוניות מתעלמות) |
| `oauth.scopes` | filter | scopes | בעת קריאת טבלת היקפי OAuth הניתנים להענקה (עמוד הרשאה, רישום יישומים, מסמך גילוי OIDC); תוספים מוסיפים את הערכים שלהם בצורה "scope => תיאור", ואת הנתונים המתאימים עליהם להוסיף בעצמם ב-`userinfo.claims` / `oidc.claims` |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | לאחר הנפקת ה-access token (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | לאחר שנקודת הקצה לביטול סיימה לעבד |
| `oidc.claims` | filter | claims, user, scopes | לאחר שהרכיבו את ה-claims של ה-id_token; `/api/userinfo` לא עובר דרך ההוק הזה |
| `userinfo.claims` | filter | claims, user, scopes | לאחר ש-`/api/userinfo` הרכיב את ה-claims |

## נקודות הפעלה

### oauth.authorize.approved

- סוג: run
- פרמטרים: userId, clientId, scope, silent
- מתי: לאחר הנפקת קוד ההרשאה; `silent` מציין שהפעם לא עברו בעמוד האישור (כבר הורשה בעבר, `prompt=none`, או שתוסף אישר את המסלול המהיר)
- נקודות הפעלה:
  - `controllers/OAuthController.php` (run, 2 מקומות)

### oauth.authorize.quick

- סוג: filter
- פרמטרים: null, userId, client, scopes
- מתי: בשלב ההכרעה של בקשת ההרשאה; החזרת מחרוזת שאינה ריקה = הבקשה מקבלת קוד ישירות ללא אישור, והקריאה החוזרת נושאת `spicallogin=<ערך מוחזר>` (החזרת `null` עוקבת אחר תהליך האישור הרגיל). יישומים שכבר הורשו מנותבים ישירות; אלה שטרם הורשו עוברים בעמוד ביניים (אנימציית סימון + שליחה אוטומטית). זהו הוק אסטרטגיית מוצר; האם לדלג על האישור או לא, התוסף מחליט בעצמו
- נקודות הפעלה:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- סוג: filter
- פרמטרים: '', userId, client
- מתי: מופעל כאשר תוסף אישר התחברות מהירה אך היישום טרם הורשה ויש להציג את עמוד הביניים; מחזיר נתיב פנימי באתר (המתחיל ב-/) כקישור למיקום שבו אפשר לכבות את ההתחברות המהירה; אם מחזירים מחרוזת ריקה, לא מוצג קישור (מתקבלים רק נתיבים פנימיים באתר; כתובות חיצוניות מתעלמות)
- נקודות הפעלה:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- סוג: filter
- פרמטרים: scopes
- מתי: בעת קריאת טבלת היקפי OAuth הניתנים להענקה (עמוד הרשאה, רישום יישומים, מסמך גילוי OIDC); תוספים מוסיפים את הערכים שלהם בצורה "scope => תיאור", ואת הנתונים המתאימים עליהם להוסיף בעצמם ב-`userinfo.claims` / `oidc.claims`
- נקודות הפעלה:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- סוג: run
- פרמטרים: userId, clientId, scopes, grantType
- מתי: לאחר הנפקת ה-access token (`authorization_code` / `refresh_token`)
- נקודות הפעלה:
  - `controllers/OAuthController.php` (run, 2 מקומות)

### oauth.token.revoked

- סוג: run
- פרמטרים: tokenTypeHint
- מתי: לאחר שנקודת הקצה לביטול סיימה לעבד
- נקודות הפעלה:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- סוג: filter
- פרמטרים: claims, user, scopes
- מתי: לאחר שהרכיבו את ה-claims של ה-id_token; `/api/userinfo` לא עובר דרך ההוק הזה
- נקודות הפעלה:
  - `src/Oidc.php` (filter)

### userinfo.claims

- סוג: filter
- פרמטרים: claims, user, scopes
- מתי: לאחר ש-`/api/userinfo` הרכיב את ה-claims
- נקודות הפעלה:
  - `controllers/ApiController.php` (filter)
