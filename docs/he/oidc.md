<h1>OpenID Connect</h1>

Nomen מספק גם OAuth 2.0 וגם OpenID Connect. מה שהגוף המשתלב מקבל הוא «מי המשתמש הזה», בלי שום נתון אחר של האתר:

- אם צריך רק זהות ואתה מוכן לקרוא ל־`/api/userinfo` בעצמך: השתמש בזרימת קוד ההרשאה של OAuth 2.0.
- לקוחות OIDC סטנדרטיים: קראו את מסמך הגילוי וקחו את הזהות ישירות מ־`id_token`, בלי קריאת ממשק נוספת.

**אין צורך במתג**: זה זמין תמיד כש־PHP כוללת את הרחבת openssl; בלי openssl מסופק רק OAuth רגיל ולא מונפק `id_token`.

## קודם צור אפליקציה

צור אחת בקטע «אפליקציות» בלוח הניהול, או בפלטפורמה הפתוחה (עם `open-platform` מותקן) כדי שמפתחים ייצרו בעצמם. שני דברים צריך למלא:

| שדה | תיאור |
| --- | --- |
| כתובת קריאה חוזרת | לאן נשלח קוד ההרשאה. **חייבת להתאים בייט־בייט**, אפילו לוכסן אחד נוסף אסור |
| scope | סמן את ההיקפים המותרים |

אחרי היצירה מקבלים `client_id` ו־`client_secret`. **הסוד מוצג פעם אחת בלבד**; אם אבד, נשאר רק לאפס. אפליקציות שצריכות PKCE יכולות לסמן «כפיית PKCE» על האפליקציה (`oauth_clients.pkce_required`).

CaelLabID הוא אחד מהמופעים האלה; הפלטפורמה הפתוחה שלו ב־[https://id.caellab.com/open](https://id.caellab.com/open); מופעי Nomen אחרים מחליפים את הדומיין בדוגמאות בדומיין שלהם.

## היקפים וסיכונים

דף ההרשאה מסודר לפי רמת סיכון: היקפים בסיכון נמוך מסומנים כברירת מחדל, בינוני וגבוה לא מסומנים והמשתמש צריך לסמן אותם; אם סומן סיכון בינוני או גבוה, מופיע עוד אישור לפני השליחה.

| scope | סיכון | מה הוא מעניק |
| --- | --- | --- |
| `openid` | נמוך | ניתן תמיד, רק `sub` |
| `profile` | נמוך | שם משתמש, שם תצוגה, אווטאר |
| `email` | בינוני | האימייל המאומת |
| `gender` | בינוני | מין |
| `birthdate` | בינוני | תאריך לידה, `YYYY-MM-DD` |
| `country` | בינוני | מדינה / אזור (`ISO 3166-1 alpha-2`) |
| `bot.keys` | גבוה | מנפיק מפתחות Bot בשם המשתמש; המפתחות יכולים לכתוב בשמו |

הרמות משתנות ב־`scope_risks` שבתוך `config/app.php`, ומתקבלים רק `low` / `medium` / `high`; היקפים שתוספים מוסיפים נספרים כ־`high` אם לא הצהירו על סיכון. אם אחרי שינוי רשימת ההיקפים במסמך הגילוי לא מתעדכנת, החסר כאן.

באתרים עם `quick-central-login` מותקן, אפליקציות צד־ראשון מדלגות על האישור לגמרי — זה מעוצב על פי «האפליקציה הזו שייכת לאתר עצמו»; לרמז היחיד בצד המשתמש נשאר `spicallogin` בקריאה החוזרת.

## נקודות קצה

| כתובת | שימוש |
| --- | --- |
| `/.well-known/openid-configuration` | מסמך גילוי: נקודות קצה, היקפים, אלגוריתמי חתימה; לקוחות סטנדרטיים קוראים בדרך כלל רק את זה |
| `/oidc/jwks.json` | מפתחות ציבוריים לחתימת `id_token` (RS256), עם `kid` |
| `/oauth/authorize` | דף ההרשאה (משותף ל־OAuth ול־OIDC) |
| `/oauth/token` | החלפת קוד הרשאה בטוקנים, חידוש טוקנים |
| `/api/userinfo` | קריאת פרטי משתמש (Bearer) |
| `/api/token-info` | בדיקת תקינות טוקן |
| `/oauth/revoke` | ביטול טוקן |

ה־`issuer` של מסמך הגילוי נלקח מ־`base_url`; הגוף המשתלב מאמת את `iss` לפיו.

**nginx חייב לאפשר מעבר של `/.well-known/`**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

הסימפטום של החסר: «מסמך הגילוי מחזיר 404 ושאר נקודות הקצה עובדות» — קל לטעות ולחשוב ש־OIDC לא מיושם.

## זרימת קוד הרשאה

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

אחרי שהמשתמש אישר, מפנים חזרה:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **יש לאמת את `state`**, אחרת זה CSRF.
- **`spicallogin` הוא רק סימון «כניסה מהירה»**; אל תשווה את הערך שלו (הוא שונה בין אתרים), ראה בו רמז כשאתה פוגש אותו.
- `code` תקף **10 דקות** ומתבטל מיד אחרי שימוש אחד.

החלפה לטוקן:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

אפשר גם לשים את `client_id` / `client_secret` בטופס; שתי הצורות נתמכות. תשובה:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## טוקנים

| סוג | תוקף |
| --- | --- |
| קוד הרשאה | 10 דקות |
| access\_token | שעה אחת |
| refresh\_token | 180 יום; **חידוש אחד מבטל מיד את הישן** |

הטוקנים נשמרים רק כגיבוב; אחרי ההנפקה אפילו האתר עצמו לא יכול לקבל את הטקסט הגלוי. הביטול נעשה עם `POST /oauth/revoke` (`token` + אופציונלי `token_type_hint=access_token|refresh_token`) ומחזיר תמיד 200. אימות לקוח: `client_id` + `client_secret` (לקוחות חסויים) או רק `client_id` (לקוחות ציבוריים), או Basic.

בחידוש, התוקף של ה־`refresh_token` החדש נספר שוב מ־180 יום.

## id\_token

`id_token` הוא JWT חתום ב־RS256, וה־`kid` שלו מתאים ל־JWKS.

| claim | מתי קיים | תיאור |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | תמיד | `aud` הוא client\_id; `exp` לפי `access_token_ttl` |
| `nonce` | כשבקשת ההרשאה נשאה `nonce` | נכתב חזרה כמו שהוא; הלקוח משווה בעצמו |
| `preferred_username` / `name` / `picture` | כשההיקף כולל `profile` | `picture` הוא כתובת מוחלטת |
| `email` / `email_verified` | כשההיקף כולל `email` |  |
| `gender` | כשההיקף כולל `gender` | הערכים נקבעים על ידי `config/genders.php` |
| `birthdate` | כשההיקף כולל `birthdate` | `YYYY-MM-DD`; אם לא מולא, ה־claim הזה לא יוצא |
| `country` | כשההיקף כולל `country` | `ISO 3166-1 alpha-2` |

**`sub` הוא ברמת האפליקציה**: אותו אדם מקבל `sub` שונה באפליקציות שונות, והוא אותו ערך ש־`/api/userinfo` מחזיר. כדי לשייך בין אפליקציות צריך אמצעי אחר.

בחידוש הטוקן גם `id_token` מונפק מחדש, אבל `nonce` כבר לא נכתב חזרה (התקן דורש אותו רק בשלב קוד ההרשאה).

## מפתחות חתימה

בשימוש הראשון נוצר מפתח RSA 2048 ונשמר ב־`data/oidc-key.json` (0600, לא נכנס למאגר ולא לחבילת השחרור).

- **מחיקת הקובץ הזה שקולה להחלפת מפתח**: גופים משתלבים ששמרו את JWKS במטמון צריכים להביא אותו שוב, וכל id\_token שכבר הונפק נכשל באימות.
- שיתוף המפתח בין כמה מכונות דורש שיתוף של `data/`.
- בלי openssl, `jwks.json` מחזיר רשימה ריקה ו־`/oauth/token` לא מנפיק `id_token`; שאר הזרימה עובדת כרגיל.

## אימות id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**אל תקרא רק את ה־payload בלי לאמת את החתימה**: `id_token` הוא JWT, וה־payload הוא base64 — כל אחד יכול לשנות אותו.

## פרטי משתמש

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

השדות ניתנים לפי ההיקף: `openid` נותן `sub`; `profile` נותן `username` / `display_name` / `avatar`; `email` נותן `email` / `email_verified`; `gender` נותן `gender`; `birthdate` נותן `birthdate` (`YYYY-MM-DD`). כשהשניים האחרונים לא מולאו, מוחזר `null` והגוף המשתלב יכול לנקות ערכים ישנים לפיו. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` יכול להיות נתיב יחסי בתוך האתר**; הוסף לפניו את כתובת האתר לפני השימוש.
- **`sub` הוא ברמת האפליקציה**; אל תשתמש בו לזיהוי אותו אדם בין אפליקציות.

|  | id\_token | userinfo |
| --- | --- | --- |
| צורה | טוקן חתום חד־פעמי | צריך לקרוא עם Bearer בכל פעם |
| `picture` | כתובת מוחלטת | `avatar` הוא נתיב יחסי באתר |
| התאמת claims | הוק `oidc.claims` | הוק `userinfo.claims` |

שני ההוקים לא מתקשרים: `oidc.claims` משפיע רק על id\_token.

## הגבלת קצב

| נקודת קצה | הגבלה (לפי IP מבקש) |
| --- | --- |
| `/oauth/token` | 30 לדקה |
| `/api/userinfo` | 60 לדקה |
| `/api/token-info` | 30 לדקה |

מעבר לקצב מחזיר 429, וכותרת התשובה נושאת `Retry-After`. **בקריאות בין שרתים אל תחליף טוקן לכל משתמש**; שמור את ה־access\_token במטמון עד לתום התוקף.

## שגיאות

פורמט אחיד:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | סיבות נפוצות |
| --- | --- |
| `invalid_client` | client\_id / secret שגוי, או שיטת אימות לא נכונה |
| `invalid_grant` | הקוד פג, כבר נעשה בו שימוש, או redirect\_uri לא תואם |
| `invalid_request` | חסרים פרמטרים או `response_type` שגוי |
| `invalid_scope` | בוקש scope שלא סומן |
| `rate_limited` | הופעלה הגבלת הקצב |

חוסר התאמה של `redirect_uri` הוא הסוג הנפוץ ביותר. בניפוי באגים הדפס את שתי הכתובות והשווה תו־תו, תוך שימת לב ללוכסן הסופי, ל־http/https ולמספר הפורט.

## בדיקות

בלי חשבון אמיתי אפשר לבדוק חלק גדול:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

אם המבנה נכון וה־`kid` תואם למפתח הציבורי, שרשרת החתימה עובדת. כניסה אמיתית עדיין דורשת שהמשתמש יאשר את ההרשאה (אולי בתוספת אימות דו־שלבי).

## מלכודות

- **הפרוקסי ההפוך מאפשר רק `/oauth/*`**: מסמך הגילוי מחזיר 404.
- **Cloudflare שמר במטמון את `/.well-known/*`**: אחרי רוטציית מפתח, הגוף המשתלב עדיין מקבל את הישן. תן לנתיב הזה מטמון קצר.
- **`iss` ו־`base_url` לא תואמים**: הדומיין השתנה אבל `base_url` לא, ולכן אימות ה־`iss` של כל הגופים המשתלבים נכשל.
- **הרשאות קובץ המפתח הפרטי**: `data/oidc-key.json` חייב להיות 0600 ובבעלות `www`.
- **לוכסן אחד נוסף ב־`redirect_uri`**: החלפת קוד ההרשאה בטוקן נכשלת מיד עם `invalid_grant`.

## רשימת בדיקה

- [ ] מסמך הגילוי מחזיר 200 וה־`issuer` הוא הכתובת הנכונה
- [ ] `jwks.json` כולל `kid`
- [ ] nginx מאפשר מעבר של `/.well-known/`
- [ ] `data/oidc-key.json` נמצא בגיבויים
- [ ] `state` אומת
- [ ] החתימה נבדקה ו־`iss` / `aud` / `exp` / `nonce` אומתו
- [ ] `sub` משמש כמפתח ראשי של המשתמש, לא האימייל
- [ ] `refresh_token` נשמר ו«הישן התבטל» מטופל
- [ ] טוקנים נשמרים במטמון עד לתום התוקף, לא מוחלפים בכל בקשה
