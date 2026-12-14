<h1>API של האתר</h1>

`/nomen-api` הוא ממשק לקריאה בלבד שדרכו תוכניות קוראות נתונים; הפרמטרים עוקבים אחרי המוסכמה של MediaWiki: `action=query` יחד עם `meta` / `list` / `titles`. התשובה היא תמיד JSON בצורה קבועה `{...}`; לא מתנהל משא ומתן עם כותרות הבקשה.

## שימוש בסיסי

```bash
# 列出所有模块
curl -s 'https://你的站点/nomen-api?action=help'

# 站点信息
curl -s 'https://你的站点/nomen-api?action=query&meta=siteinfo'

# 列出页面
curl -s 'https://你的站点/nomen-api?action=query&list=allpages&limit=20'

# 取页面内容
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=content'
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
| `meta=siteinfo` | query | שם האתר, כתובת, שפה, גרסה, ערכת נושא, רשימת תוספים |
| `meta=version` | query | גרסת התוכנה, גרסת PHP, סוג מסד הנתונים |
| `list=allpages` | query | דפי Pages שפורסמו (דורש את תוסף Pages) |
| `prop=info` | titles | מטא־מידע של הדף |
| `prop=content` | titles | תוכן הדף (Markdown) |

`allpages` / `info` / `content` נרשמים על ידי תוסף Pages; בלי Pages שלושת אלה לא קיימים.

## מגבלות קצב והרשאות

- **120 בקשות לדקה לכל כתובת IP בכל האתר**; מעבר לכך, 429 + `Retry-After`.
- למודולים יש שתי רמות הרשאה: `public` (אנונימי) ו־`admin` (הפעלת מנהל, או אסימון OAuth Bearer של מנהל).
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
| `badvalue` | פרמטר לא תקין (לדוגמה `format=xml`) |
| `nosuchaction` | אין פעולה כזו |
| `ratelimited` | מגבלת הקצב הופעלה |
| `api-disabled` | המתג הראשי כבוי |
| `permissiondenied` | נדרש מנהל |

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
  "product": "Nomen",
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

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
