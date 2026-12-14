<h1>GeoIP</h1>

מאתר את המדינה והמיקום לפי IP, ומשמש בשני מקומות: מילוי מראש של המדינה בדף ההרשמה (דורש הפעלת הפיצ'ר `country`) והצגת מיקום הכניסה ביומן הפעילות.

**התלות ומסד הנתונים אינם בחבילת הגרסה** — עליכם להתקין אותם בעצמכם. בלעדיהם הפיצ'ר מושפל בשקט; הדפים עובדים כרגיל.

## שלושה שלבים

```bash
# 1. 装库（别装 2.x，names 为 null 时会 fatal）
composer require geoip2/geoip2:^3.4

# 2. 下 mmdb（要 MaxMind 账号，GeoLite2 免费）
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

# 3. 看状态
# 管理员打开 /special/geoip
```

הפלאגין מופעל ב-`enabled` כברירת מחדל. שימו את ה-mmdb ב-`data/`, **לא ב-`public/`**.

## התנהגות השפלה

| מצב | התנהגות |
| --- | --- |
| הפלאגין לא מופעל | אין מילוי מראש; היומן מציג «מיקום לא ידוע» |
| `geoip2` לא מותקן | כמו לעיל; `/special/geoip` מציג ספרייה חסרה |
| mmdb חסר / פגום | כמו לעיל; יש `[GeoIP]` ביומן |
| אינטראנט / IP מקומי | «מקומי» או «מיקום לא ידוע» |

**אין השפעה על הרשמה וכניסה**; רק פיצ'ר נוחות אחד פחות.

## פרטים

גרסאות תלויות, עדכוני mmdb, IP אמיתי מאחורי CDN, הערות פרטיות: ראו [פלאגין רשמי / GeoIP](plugins/geoip.nomen).
