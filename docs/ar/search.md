<h1>البحث</h1>

البحث إضافة مرفقة بالحزمة (`plugins/search/`) و**غير مفعّلة افتراضيًا**. يبحث في الصفحات المنشورة لإضافة Pages؛ المسودات لا تظهر.

## التفعيل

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

`base_path` هو نقطة التربيط؛ يمكن أيضًا تغييره من «نقاط الوصول» في لوحة الإدارة.

## المحركات

| `engine` | الوصف |
| --- | --- |
| `db` (الافتراضي) | يجري `LIKE` على جدول `pages`؛ مطابقات العنوان تُرتب أولًا. لا يتطلب تثبيت أي شيء |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | مثل OpenSearch، التكوين في قسم `elasticsearch` |

عندما لا يمكن الاتصال بالمحرك الخارجي **يُعاد تلقائيًا إلى `db`**، مع كتابة سطر واحد فقط في السجل؛ لا يخطئ مربع البحث.

## بناء الفهرس

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` لا يحتاج إلى بناء فهرس. `--fresh` له نافذة (مسح أولًا ثم ملء)؛ كيف تحقق المواقع الكبيرة صفر انقطاع، انظر [محركات البحث الخلفية](integrate/search-backends.nomen).

## الواجهة

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

يعيد `total` و`engine` و`results` من `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## تفاصيل

خيارات التكوين وذاكرة التخزين المؤقت وتقسيم الكلمات الصينية ونافذة إعادة البناء: انظر [الإضافة الرسمية / Search](plugins/search.nomen) و [محركات البحث الخلفية](integrate/search-backends.nomen).
