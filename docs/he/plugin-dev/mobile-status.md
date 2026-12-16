<h1>סטטוס נייד ואישור מהטלפון</h1>

הסטטוס שהלקוחות הניידים סוקרים (למשל בקשות התחברות שממתינות לאישור) מגיע מנקודת קצה אחת, `GET /api/mobile/status`. תוספים מוסיפים סעיפים משלהם דרך הוק `mobile.status`. הליבה מגדירה רק את המעטפת ואינה תלויה בתוסף כלשהו.

## נקודות קצה

| נקודת קצה | מטרה |
| --- | --- |
| `GET /api/mobile/status` | לאסוף את הסטטוס הנייד; התוספים מחזירים סעיפים |
| `POST /api/mobile/device-token` | שרת של אפליקציה מחליף את ה-OAuth access token שלו ב-token מכשיר ארוך טווח |

`/api/mobile/status` מקבל שני סוגי אימות:

- `Authorization: Bearer <access token>`: OAuth access token או token מכשיר שנושא את ה-scope `mobile.status`.
- הפעלת דפדפן מאותו origin: משמשת עמוד אישור; נבדקת רק כשאין token Bearer.

הפרמטר `access_token` ב-query אינו מתקבל. token חסר מחזיר 401; token בלי `mobile.status` מחזיר 403 עם `missing_scope: ["mobile.status"]` כדי שהלקוח יוכל להרשות מחדש. התשובות נושאות `Cache-Control: no-store` ומוגבלות בקצב לפי token/הפעלה; מעבר למגבלה מחזיר 429 עם `poll_after`.

## תשובה

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` בשניות. הערך ברמה העליונה הוא ההצעה בזמן סרק (ברירת מחדל 15); סעיף יכול לבקש ערך קטן יותר כשיש לו עבודה (למשל 1–2 בזמן שיש בקשות ממתינות), והלקוחות משתמשים בערך הקטן ביותר שקיים. תוספים משמיטים את הסעיף שלהם כשאין מה לדווח; בלי מאזינים ל-`mobile.status` התשובה עדיין כוללת `ok` ו-`sections` ריק. אם callback אחד זורק חריגה, חסר רק הסעיף שלו. אם כל התשובה עולה על 64 KB, סעיפים מושלחים מהסוף ונוסף `truncated: true`.

## Scopes

טבלת ה-scope של הליבה מכילה את `mobile.status` (סיכון בינוני). תוספים רושמים scopes משלהם דרך `oauth.scopes`; סעיף שקורא נתונים רגישים חייב לבדוק ב-`context.scopes` את ה-scope שלו עצמו, לא רק את ה-scope הבסיסי `mobile.status` — אחרת token שהונפק לפני התקנת התוסף יראה אוטומטית את הנתונים החדשים.

## הוק mobile.status

ב-`Hooks::filter` הרגיל, חריגה ב-callback אחד הייתה מפסיקה את כל השרשרת; איסוף הסטטוס מבודד כל callback. זה שקול ל-`Hooks::filterIsolated('mobile.status', [], $context)`:

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` מכיל `user_id`, `scopes` (ה-scopes שהוענקו ל-token; באימות הפעלה — כל ה-scopes), `via` (`token` / `session`), `client_id`, `user_agent` ו-`ip`. כללים:

- קריאה בלבד, בלי תופעות לוואי, ניתן לסריאליזציה ל-JSON; המפתח של הסעיף הוא ה-slug של התוסף.
- אין לשים כתיבות בנקודת הקצה של הסטטוס (אישור/ביטול עדיין משתמשים ב-POST של התוסף עצמו).
- תוצאת נקודת הקצה של הסטטוס אף פעם לא נשמרת ב-cache בין בקשות.

## Tokens מכשיר

אפליקציה ניידת בדרך כלל לא יכולה לקרוא לאתר ה-ID ישירות אחרי התחברות. השרת שלה יכול להחליף את ה-access token שלו ב-token מכשיר ארוך טווח שנושא scopes מסוימים:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

מחזיר `token` (משתמשים בו באותו אופן ב-`Authorization: Bearer`), `token_type`, `expires_in` ו-`scope`. אם `scope` מושמט, משתמשים בכל ה-scopes של ה-token האב; ה-scopes המבוקשים חייבים כבר להשתייך ל-token האב, ומי שחסרים מחזירים 403 + `missing_scope`. תוקף נשלט על ידי `device_token_ttl` ב-`config/app.php` (ברירת מחדל 30 יום); tokens מכשיר יושבים באותה טבלה כמו access tokens רגילים וניתנים לביטול באותה דרך.

## משמעת polling

- בצעו polling רק בחזית; עצרו כשהדף מוסתר או כשהאפליקציה עוברת לרקע, ובדקו פעם אחת בחזרה.
- בסרק השתמשו ב-`poll_after` ברמה העליונה (15 שניות כברירת מחדל). בזמן שיש בקשות ממתינות, השתמשו בערך של הסעיף (בדרך כלל 1–2 שניות).
- ב-429 נסוגו לפי `poll_after` / `Retry-After`; נסוגו גם בכשלים.
- אין push. טלפון שלא פתוח בו הדף או האפליקציה לא יקבל כלום; השאירו התחברות ב-QR או חלופה אחרת בעמוד ההתחברות של המחשב.

## מימוש לדוגמה

התוסף `device-login` המצורף הוא דוגמה שלמה: במחשב, `/device-login/start` מקבל את החשבון ומציג קוד בן שתי ספרות; בטלפון, `/device-login/confirm` או אפליקציה מבצעים polling עם token שנושא את ה-scopes `mobile.status` + `device-login` ומאשרים או מבטלים דרך `POST /device-login/approve` / `deny`.
