<h1>API של האתר</h1>

`/nomen-api` הוא ממשק לקריאה בלבד שדרכו תוכניות קוראות נתונים; הפרמטרים עוקבים אחרי המוסכמה של MediaWiki: `action=query` יחד עם `meta` / `list` / `titles`. התשובה היא תמיד JSON בצורה קבועה `{...}`; לא מתנהל משא ומתן עם כותרות הבקשה. כל התיאורים בעזרה, תיאורי המודולים והודעות השגיאה תמיד באנגלית, ללא תלות בשפת האתר.

## שימוש בסיסי

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| פרמטר | תיאור |
| --- | --- |
| `action` | `query` / `help` / פעולות שרשומות על ידי תוספים; בלי שליחה, שווה ערך ל־`help` |
| `format` | רק `json` נתמך (ערכים אחרים מחזירים 400) |
| `meta` | מודול מידע ברמת האתר |
| `list` | מודול רשימות; תומך ב־`limit` / `offset` |
| `titles` / `prop` | שליפת שדות לפי כותרת; ערכים מרובים מופרדים ב־`\|` |

**פרמטרים מסוג מערך נזרקים** (כמו `?x[]=1`); כל הערכים מטופלים כמחרוזות.

## מודולים מרכזיים

| מודול | צורה | תוכן |
| --- | --- | --- |
| `meta=siteinfo` | query | שם האתר, כתובת, שפה, גרסה, לוגו |
| `meta=version` | query | גרסת התוכנה (`product` / `version` / `url`) |
| `list=allpages` | query | דפי Pages שפורסמו (דורש את תוסף Pages) |
| `list=search` | query | חיפוש בדפים שפורסמו (דורש את התוסף Search) |
| `prop=info` | titles | מטא־מידע של הדף |
| `prop=content` | titles | גוף הדף עם `contentmodel` (`markdown` או `nomencode`) |
| `prop=revisions` | titles | היסטוריית הדף (דורש את התוסף Pages) |

`allpages` / `info` / `content` / `revisions` נרשמים על ידי התוסף Pages, ו-`search` על ידי התוסף Search; בלי התוסף אין את המודולים שלו. `meta=siteinfo` מקבל ב-`siprop`: `general` / `extensions` / `skins` / `rights`; `rights` מחזיר גם `groups`.

רשומות הדפים מ-`allpages` ו-`info` כוללות `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at` ו-`updated_at`. `prop=revisions` מחזיר גרסאות מהחדשה לישנה; `content=1` מוסיף את גוף ופורמט כל גרסה. אם ההיסטוריה ציבורית תלוי בהגדרת `history` של Pages.

## מגבלות קצב והרשאות

- **120 בקשות לדקה לכל כתובת IP בכל האתר**; מעבר לכך, 429 + `Retry-After`.
- הגישה יכולה להיות `public` (כולם), `admin` (סשן מנהל או אסימון OAuth Bearer של מנהל), או שם יכולת כגון `users.manage` (החשבון של הסשן או האסימון חייב להחזיק את היכולת הזאת).
- מודול תוסף עם שם הרשאה שגוי מחזיר **500 ישירות**; לא נותנים לו לעבור כברירת מחדל.

## מתג ראשי

`api.nomen_api` נמצא בהגדרות בלוח הניהול, פעיל כברירת מחדל. כשהוא כבוי, כל `/nomen-api` מחזיר 404 — כולל המודולים שנרשמו על ידי תוספים.

אם האתר מתחבר לממשק הזה דרך תוכניות חיצוניות, אשר לפני הכיבוי.

## שגיאות

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | משמעות |
| --- | --- |
| `badvalue` | פרמטר לא תקין (למשל `format=xml`) |
| `missingparam` | חסר פרמטר חובה |
| `nosuchaction` | אין פעולה כזאת |
| `unknownmodule` | אין מודול meta / list / prop כזה |
| `toomanyvalues` | יותר מדי כותרות בבקשה אחת |
| `ratelimited` | הגעת למגבלת הקצב |
| `api-disabled` | המתג הראשי כבוי |
| `permissiondenied` | אין מספיק הרשאה |
| `internalerror` | תוסף כתב שם הרשאה או רמת גישה שגויים |

## הוספת מודולים משלכם

ראו [פיתוח תוספים / API של האתר](plugin-dev/api.nomen).

## באתרים ללא שכתב URL

הכתובת הופכת ל:

```
/index.php?page=nomen-api&action=query&list=allpages
```

החלק `page=nomen-api` הוא המסלול; הפרמטרים שאחריו פועלים כמו במצב הרגיל.

## גרסה ופיד פרסומים

אלה שני ממשקים קטנים, בלתי תלויים ב־`/nomen-api`:

| נקודת קצה | תיאור |
| --- | --- |
| `GET /api/version` | הגרסה שהאתר הזה מריץ בפועל (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | פיד הפרסומים הרשמי, שסופק על ידי תוסף `official` של האתר הרשמי; אתרים רגילים אין להם אותו כברירת מחדל |

פיד הפרסומים מחזיר:

```json
{
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` מסודרות מהחדשה לישנה; `support` לפי גרסת משנה.

`priority` הוא `security` / `critical` / `normal` / `feature`. כללי העדכון האוטומטי נמצאים ב־ [עדכון אוטומטי](ops/auto-update.nomen).

## מלכודות

- **`formatversion`**: צורת התשובה קבועה בסגנון `formatversion=2` (מערך של אובייקטים); הפרמטר `formatversion` אינו מוכר.
- **`continue`**: כשהרשימה לא נכנסת בשלמותה, מצורף `continue`; הלקוח מדפדף איתו, אל תחשבו offset בעצמכם.
- **יותר מדי כותרות בבת אחת ב־`titles`**: כמה עשרות זה בסדר; יותר מאלף יגרום ל־timeout — שלחו בקבוצות.
- **מודולי `admin` עם אסימון OAuth**: האסימון חייב להיות מונפק מחשבון מנהל; אסימון של משתמש רגיל מחזיר גם כן 403.

## רשימת בדיקה

- [ ] `action=help` יכול לרשום את המודולים
- [ ] תוכניות חיצוניות משתמשות ב־`/nomen-api` ולא קוראות את מסד הנתונים ישירות
- [ ] מגבלת הקצב מספיקה (120 בקשות/דקה/IP)
- [ ] תיאמו לפני כיבוי המתג הראשי
- [ ] מודולים עם נתונים פרטיים מסומנים כולם כ־`admin`
