# config/identity-providers.php

> דף זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי הקוד — שינויים ידניים יוחלפו.
>
> מקור: `config/identity-providers.php`

הגדרות קבועות מראש לכניסה דרך ספקים חיצוניים. ניתן לעקוף כל שדה בלוח הניהול, בקטע «שיטות כניסה»; טבלה זו מכילה רק את הערכים ההתחלתיים בעת יצירת ספק חדש. שמות השדות תואמים למפתחות ה-JSON שה-userinfo של כל ספק מחזיר.

56 פריטים בסך הכול.

## github

| מפתח | משתנה סביבה | ערך ברירת מחדל | תיאור |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | כתובת האייקון שעל הכפתור; אם ריק, נופל לאות הראשונה |
| `github.name` | — | GitHub | שם מוצג |
| `github.type` | — | oauth2 | סוג פרוטוקול; כרגע רק `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | כתובת דף ההרשאה; המקום שאליו הדפדפן מופנה |
| `github.token_url` | — | https://github.com/login/oauth/access_token | כתובת להחלפת ה-token |
| `github.userinfo_url` | — | https://api.github.com/user | כתובת לשליפת נתוני המשתמש |
| `github.emails_url` | — | https://api.github.com/user/emails | כתובת לשליפת רשימת האימיילים; אם ריק, לא נשאל |
| `github.scopes` | — | read:user user:email | ה-scopes המבוקשים, מופרדים ברווחים |
| `github.subject_field` | — | id | השדה בנתוני המשתמש המשמש כמזהה ייחודי |
| `github.email_field` | — | email | שדה האימייל |
| `github.name_field` | — | name | שדה השם המוצג |
| `github.avatar_field` | — | avatar_url | שדה התמונה |
| `github.email_verified_field` | — | '' | השדה ל«האם האימייל אומת»; אם ריק, סומכים על האימייל שהספק מחזיר |
| `github.token_auth` | — | post | היכן שמים את פרטי האימות בעת החלפת ה-token: `post` בטופס, `basic` בכותרת Authorization |

## google

| מפתח | משתנה סביבה | ערך ברירת מחדל | תיאור |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | כתובת האייקון שעל הכפתור; אם ריק, נופל לאות הראשונה |
| `google.name` | — | Google | שם מוצג |
| `google.type` | — | oidc | סוג פרוטוקול; כרגע רק `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | כתובת דף ההרשאה; המקום שאליו הדפדפן מופנה |
| `google.token_url` | — | https://oauth2.googleapis.com/token | כתובת להחלפת ה-token |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | כתובת לשליפת נתוני המשתמש |
| `google.emails_url` | — | '' | כתובת לשליפת רשימת האימיילים; אם ריק, לא נשאל |
| `google.scopes` | — | openid profile email | ה-scopes המבוקשים, מופרדים ברווחים |
| `google.subject_field` | — | sub | השדה בנתוני המשתמש המשמש כמזהה ייחודי |
| `google.email_field` | — | email | שדה האימייל |
| `google.name_field` | — | name | שדה השם המוצג |
| `google.avatar_field` | — | picture | שדה התמונה |
| `google.email_verified_field` | — | email_verified | השדה ל«האם האימייל אומת»; אם ריק, סומכים על האימייל שהספק מחזיר |
| `google.token_auth` | — | post | היכן שמים את פרטי האימות בעת החלפת ה-token: `post` בטופס, `basic` בכותרת Authorization |

## microsoft

| מפתח | משתנה סביבה | ערך ברירת מחדל | תיאור |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | כתובת האייקון שעל הכפתור; אם ריק, נופל לאות הראשונה |
| `microsoft.name` | — | Microsoft | שם מוצג |
| `microsoft.type` | — | oidc | סוג פרוטוקול; כרגע רק `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | כתובת דף ההרשאה; המקום שאליו הדפדפן מופנה |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | כתובת להחלפת ה-token |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | כתובת לשליפת נתוני המשתמש |
| `microsoft.emails_url` | — | '' | כתובת לשליפת רשימת האימיילים; אם ריק, לא נשאל |
| `microsoft.scopes` | — | openid profile email | ה-scopes המבוקשים, מופרדים ברווחים |
| `microsoft.subject_field` | — | sub | השדה בנתוני המשתמש המשמש כמזהה ייחודי |
| `microsoft.email_field` | — | email | שדה האימייל |
| `microsoft.name_field` | — | name | שדה השם המוצג |
| `microsoft.avatar_field` | — | picture | שדה התמונה |
| `microsoft.email_verified_field` | — | '' | השדה ל«האם האימייל אומת»; אם ריק, סומכים על האימייל שהספק מחזיר |
| `microsoft.token_auth` | — | post | היכן שמים את פרטי האימות בעת החלפת ה-token: `post` בטופס, `basic` בכותרת Authorization |

## caellabid

| מפתח | משתנה סביבה | ערך ברירת מחדל | תיאור |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | כתובת האייקון שעל הכפתור; אם ריק, נופל לאות הראשונה |
| `caellabid.name` | — | CaelLabID | שם מוצג |
| `caellabid.type` | — | oidc | סוג פרוטוקול; כרגע רק `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | כתובת דף ההרשאה; המקום שאליו הדפדפן מופנה |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | כתובת להחלפת ה-token |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | כתובת לשליפת נתוני המשתמש |
| `caellabid.emails_url` | — | '' | כתובת לשליפת רשימת האימיילים; אם ריק, לא נשאל |
| `caellabid.scopes` | — | openid profile | ה-scopes המבוקשים, מופרדים ברווחים |
| `caellabid.subject_field` | — | sub | השדה בנתוני המשתמש המשמש כמזהה ייחודי |
| `caellabid.email_field` | — | email | שדה האימייל |
| `caellabid.name_field` | — | display_name | שדה השם המוצג |
| `caellabid.avatar_field` | — | avatar | שדה התמונה |
| `caellabid.email_verified_field` | — | '' | השדה ל«האם האימייל אומת»; אם ריק, סומכים על האימייל שהספק מחזיר |
| `caellabid.token_auth` | — | post | היכן שמים את פרטי האימות בעת החלפת ה-token: `post` בטופס, `basic` בכותרת Authorization |
