# תבנית: דפי התחברות והרשמה

> דף זה נוצר על ידי `code-scripts/docgen.php`; לאחר שינוי בקוד פשוט יוצרים אותו מחדש; עריכה ידנית תידרס.
>
> מקור: נקודות הקריאה ל-`Response::view()` בקוד ו-`docs-internal/docmeta/templates.json`

### login

דף התחברות. חמש דרכים מתחלפות בעמוד אחד: סיסמה, קוד אימות בדוא"ל, מפתח זמני, אימות ביומטרי והתחברות דרך צד שלישי; מה יוצג נקבע על ידי מתג «דרך ההתחברות» של המנהל.

- קובץ: `templates/login.php`
- משתנים: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- הערה: מותקן האי `LoginApp` שמשתלט על כל העמוד; ללא JavaScript מוצגת רק הודעה באנגלית, ללא טופס התחברות HTML טהור.

### register

דף הרשמה. כשהרישום בסיסמה כבוי, נשאר רק כפתור ההתחברות דרך צד שלישי; החלטה זו נמצאת במאפיין `passwordRegistration` של `RegisterApp`.

- קובץ: `templates/register.php`
- משתנים: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

דף ההודעה «גש לדואר שלך ולחץ על קישור ההפעלה» לאחר השלמת ההרשמה.

- קובץ: `templates/register-verify.php`
- משתנים: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

דף היעד של קישור ההפעלה. כל שלוש התוצאות — הצלחה, כישלון או הופעל כבר — משתמשות באותו דף ומובחנות באמצעות משתנים.

- קובץ: `templates/activate.php`
- משתנים: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

דף הקלט לאימות דו-שלבי. לאחר שעברתם את בדיקת ההתחברות, הדף עוצר כאן; רק עם TOTP או קוד שחזור נכון נוצרת בפועל הפעלה (session).

- קובץ: `templates/2fa-verify.php`
- משתנים: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

דף אישור הרשאת OAuth. מפרט את שם האפליקציה, את ה-scopes המבוקשים ואת החשבון המחובר כעת; עם `prompt=none` או אם ההרשאה כבר ניתנה, הדף הזה לא מעובד.

- קובץ: `templates/authorize.php`
- משתנים: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- הערה: ללא JavaScript מוצגת רק הודעה באנגלית וטופס ההרשאה לא מעובד.

### fast-pass

דף מפתח זמני (Fast Pass). יוצר אישורים חד-פעמיים למצבים שבהם הקלדת סיסמה אינה נוחה.

- קובץ: `templates/fast-pass.php`
- משתנים: `error`, `success`, `redirect_to`
- הערה: מותקן האי `FastPassApp`; ללא JavaScript מוצגת רק הודעה באנגלית, ללא טופס HTML טהור.
