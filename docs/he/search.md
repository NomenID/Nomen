<h1>חיפוש</h1>

החיפוש הוא תוסף שמגיע עם החבילה (`plugins/search/`) ו**אינו פעיל כברירת מחדל**. הוא מחפש בעמודים שפורסמו בתוסף Pages; טיוטות לא מופיעות.

## הפעלה

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

```json
// config/plugins/search.json（不写也能用，全走默认值）
{
    "base_path": "/search",
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

`base_path` הוא נקודת החיבור; אפשר לשנות אותה גם מ«נקודות גישה» באזור הניהול.

## מנועים

| `engine` | תיאור |
| --- | --- |
| `db` (ברירת מחדל) | מריץ `LIKE` על הטבלה `pages`; התאמות בכותרת עולות קודם. אין צורך להתקין כלום |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | כמו OpenSearch; התצורה נכתבת בחלק `elasticsearch` |

כשהמנוע החיצוני לא זמין, הוא **חוזר אוטומטית ל־`db`**; רק שורה אחת נכתבת ביומן ותיבת החיפוש לא מחזירה 500.

## בניית אינדקס

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` לא צריך בניית אינדקס. ל־`--fresh` יש חלון (קודם מנקים, אחר כך ממלאים); איך אתרים גדולים מגיעים לאפס הפרעות, ראו [מנועי חיפוש אחוריים](integrate/search-backends.nomen).

## ממשק

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

מחזיר את `total`, `engine` ו־`results` מתוך `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## פרטים

אפשרויות תצורה, מטמון, פילוח מילים סיניות, חלון בנייה מחדש: ראו [תוסף רשמי / Search](plugins/search.nomen) ו [מנועי חיפוש אחוריים](integrate/search-backends.nomen).
