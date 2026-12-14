<h1>جستجو</h1>

جستجو یک افزونه همراه بسته است (`plugins/search/`) و **به‌طور پیش‌فرض فعال نیست**. صفحات منتشرشده افزونه Pages را جستجو می‌کند؛ پیش‌نویس‌ها ظاهر نمی‌شوند.

## فعال‌سازی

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

`base_path` نقطه اتصال است؛ از «نقاط دسترسی» در بخش مدیریت هم قابل تغییر است.

## موتورها

| `engine` | توضیح |
| --- | --- |
| `db` (پیش‌فرض) | روی جدول `pages` `LIKE` اجرا می‌کند؛ نتایجِ دارای عنوانِ منطبق جلوتر می‌آیند. نصب هیچ چیزی لازم نیست |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | مثل OpenSearch؛ پیکربندی در بخش `elasticsearch` نوشته می‌شود |

وقتی موتور خارجی در دسترس نباشد **به‌طور خودکار به `db` برمی‌گردد**؛ فقط یک خط در لاگ نوشته می‌شود و جعبه جستجو 500 نمی‌دهد.

## ساخت ایندکس

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` نیازی به ساخت ایندکس ندارد. `--fresh` یک بازه دارد (اول پاک‌سازی، بعد پر کردن)؛ اینکه سایت‌های بزرگ چطور قطعی صفر می‌کنند، ببینید [بک‌اندهای جستجو](integrate/search-backends.nomen).

## رابط

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

`total`، `engine` و `results` را از `query.search` برمی‌گرداند (`slug` / `title` / `summary` / `excerpt` / `url`).

## جزئیات

گزینه‌های پیکربندی، کش، بخش‌بندی کلمات چینی، بازه بازسازی: ببینید [افزونه رسمی / Search](plugins/search.nomen) و [بک‌اندهای جستجو](integrate/search-backends.nomen).
