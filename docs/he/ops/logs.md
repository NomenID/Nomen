<h1>יומנים וניטור</h1>

כשמשהו מתקלקל, הדבר הכי שווה הם היומנים. היומנים של Nomen מגיעים בשלוש שכבות: nginx, PHP-FPM והאפליקציה.

## איפה הם נמצאים

| יומן | מיקום (פאנל BT) | תוכן |
| --- | --- | --- |
| גישת nginx | `/www/wwwlogs/<domain>.log` | לכל בקשה: IP, UA, קוד סטטוס, זמן |
| שגיאת nginx | `/www/wwwlogs/<domain>.error.log` | חריגות timeout של upstream, קריסות PHP |
| PHP-FPM | אותו דבר (`error_log` מצביע אליו) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| אפליקציה | אותו דבר | פלט של `error_log()` |

בלי פאנל BT: בדקו את `error_log` ב-`php.ini` ואת ההנחיות `access_log` / `error_log` של nginx.

## מוסכמות קידומות

| קידומת | מקור | כדאי לטפל? |
| --- | --- | --- |
| `[nomen]` | שגיאות ליבה; קוד 500 נושא קוד בן 8 תווים | כן |
| `[Plugins]` | כשלים בטעינת תוספים / רישום hooks | כן |
| `[SECURITY]` | דברים כמו pepper שלא הוגדר | **חובה** |
| `[Session]` / `[redis]` / `[cache]` | נסיגות (fallback) של הצד האחורי | מדי פעם |
| `[GeoIP]` | ספרייה חסרה / כשלי ניתוח | להתעלם |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## איך לברר שגיאה שהמשתמש דיווח עליה

המשתמש נותן לך קוד בן 8 תווים (זה שמוצג בעמוד):

```bash
grep '3f9a1c7e' <域名>.error.log
```

קודים קיימים רק לשגיאות מעל 500; 4xx לא מייצר אחד (זו דחייה רגילה).

אין קוד? תנו נקודת זמן בתוספת כתובת העמוד:

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## מה אפשר לראות ביומן הגישה

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**שימו לב ל-log\_format של nginx**: הפורמט ברירת המחדל לא כולל זמן; הוסיפו `$request_time` בעצמכם ב-vhost.

## מה לא לצפות מהיומנים

- **יומן השגיאות של PHP עלול להיות כבוי**: עם `display_errors=Off` ו-`log_errors=Off` לא נכתב כלום. בדקו עם `php -i | grep log_errors`.
- **היומנים של CLI ו-FPM הם לא אותו מקום**: השגיאות של `php bin/nomen` הולכות ל-stderr, לא ליומני nginx.
- **`error_log()` כותב ל-error\_log של PHP**, לא לקובץ משלך של האפליקציה. כדי להפריד, השתמשו ב-`error_log($msg, 3, '/path')`.

## ניטור

אם בדיקות חיצוניות מספיקות, אל תתקינו ערימת סוכנים. לפחות מומלץ:

1. **בדיקת HTTP**: פגיעה בכתובת שבאמת מרנדרת PHP (`/special/version`), פעם בדקה, התראה אחרי 3 כשלונות רצופים.
1. **דיסק**: התראה מעל 85%.
1. **אישורים**: התראה 14 ימים לפני התפוגה.
1. **גיבויים**: התראה כשקובץ לא עודכן מעל 26 שעות.

אם אתם מארחים Uptime Kuma בעצמכם, נתוני ה-heartbeat נמצאים ב-MySQL (לא ב-SQLite). לשאילתת הסטטוס האחרון:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

כשמשהו נופל, הסתכלו קודם על **ציר הזמן** (מתי, אילו אתרים, מה הסיבה) — אמין יותר מדגימה חוזרת ונשנית בעצמכם.

## שמירה ופרטיות

- יומני גישה מכילים IP ו-UA — מידע אישי; רשמו את תקופת השמירה במדיניות הפרטיות.
- **אל תרשמו ביומן tokens, סיסמאות או קודי אימייל**. אחרי הניפוי, אל תשכחו למחוק את שורת `error_log`.
- שמירת יומנים דחוסים למשך 14 יום מספיקה כדי לאתר בעיות אחרונות; מגמות ארוכות טווח רואים בניטור, לא ביומנים.

## רשימת בדיקה

- [ ] `log_errors` פעיל ולשגיאות יש מקום לנחות
- [ ] רוטציית יומנים מוגדרת ו-`logrotate -d` הופעל בניסיון יבש
- [ ] אפשר לחפש את קודי ה-500 ביומנים
- [ ] יש בדיקת HTTP שפוגעת בעמוד דינמי
- [ ] אין ערכים רגישים ביומנים
