<h1>תחזוקה יומית</h1>

רשום לפי תדירות. ניתן לאמת כל פריט בפקודה אחת, בלי להסתמך על זיכרון.

## מדי יום (או כשמופעלת התראה)

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

df -h /
```

## שבועי

```bash
ls -lh /backup/nomen-*.sql.gz | tail -3

mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

du -sh /www/wwwlogs/
```

קריטריון השיפוט לגיבוי הוא «ניתן לשחזור», לא «הקובץ קיים». בצעו תרגול לפחות פעם בחודש (ראו [גיבוי ושחזור](../integrate/backup-restore.nomen)).

## חודשי

| פריט | איך בודקים |
| --- | --- |
| תוקף האישור | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| עדכון מסד GeoIP | הורידו שוב את mmdb (GeoLite2 מתעדכן מדי שבוע; בלי עדכון, מיקום העיר ייסחף) |
| גידול ביומן הפעילות | `SELECT COUNT(*) FROM activity_logs;` — אם גדול מדי, ארכבו לפי זמן |
| אבטחת תלויות | `composer audit` (אם יש composer) |
| שאילתות איטיות | בדקו אם הופיע משהו חדש ב־`slow_query_log` |

## רבעוני

- **תרגול שחזור**: שחזרו פעם אחת מגיבוי בסביבת בדיקה; זה נחשב רק אם אפשר להיכנס.
- **בחינת הרשאות**: `SELECT id, unid, username, role FROM users WHERE role='admin';` הסירו את מה שיש להסיר.
- **ניקוי tokens**: אפשר למחוק `oauth_access_tokens` / `oauth_refresh_tokens` שפג תוקפם.
- **עדכוני תוספים**: השתמשו ב־`php bin/nomen plugins list` כדי לראות אם משהו דולג בגלל דרישות גרסה.

## סיבוב יומנים

בלי סיבוב, היומנים ימלאו את הדיסק במוקדם או במאוחר.

```
/www/wwwlogs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    create 640 www www
}
```

צריך לכסות גם את יומן השגיאות של PHP-FPM וגם את יומני nginx. **אחרי השינוי, בצעו ריצה יבשה עם `logrotate -d`** כדי לוודא שהקבצים תואמים.

## מה לנטר

| מדד | תקין | סף התראה |
| --- | --- | --- |
| קוד סטטוס HTTP | 2xx/3xx | 5xx מופיע ברציפות |
| זמן תגובה | \< 500ms | \> 2s למשך דקה |
| לחץ זיכרון `full avg300` | \< 5 | \> 10 |
| לחץ IO `full avg300` | \< 10 | \> 20 |
| שימוש בדיסק | \< 80% | \> 90% |
| מספר חיבורי מסד נתונים | יציב | קרוב למקסימום |

לבדיקות חיצוניות מומלץ לכוון לכתובת **שבאמת מעבדת PHP** (למשל `/special/version`) — היא משקפת את המצב האמיתי טוב יותר מעמוד בית סטטי.

## עדכון התוכנה

```bash
git fetch && git log --oneline HEAD..origin/main
```

להליך המלא ולחריגים ראו [התקנה / שדרוג](../install.nomen) ו־ [תאימות ושדרוגים](../internals/compatibility.nomen).

## עניינים עונתיים

- בדקו את הקיבולת לפני פתיחת שנת הלימודים / אירוע, ואל תרחיבו ביום האירוע עצמו.
- רשמו בלוח השנה את תאריכי התפוגה של הדומיין והאישור.
- לפני מסירת התפעול (כולל לזיכרון של עצמכם בעוד שלושה חודשים), כתבו «איזו מכונה, איזה תיקייה, איפה הגיבויים».
