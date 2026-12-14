<h1>Пошук</h1>

Пошук — це плагін, що входить до пакета (`plugins/search/`), і **за замовчуванням не ввімкнений**. Шукає опублікованими сторінками плагіна Pages; чернетки не з'являються.

## Увімкнення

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

`base_path` — точка монтування; її можна змінити й у розділі «Точки доступу» адмін-панелі.

## Рушії

| `engine` | Опис |
| --- | --- |
| `db` (за замовчуванням) | Виконує `LIKE` по таблиці `pages`; збіги в заголовку йдуть першими. Нічого встановлювати не потрібно |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Як OpenSearch, конфігурація пишеться в розділі `elasticsearch` |

Коли зовнішній рушій недоступний, **автоматично повертається до `db`**, у журнал пишеться лише один рядок, і поле пошуку не віддає 500.

## Побудова індексу

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` не потребує побудови індексу. У `--fresh` є вікно (спершу очищення, потім заповнення); як великі сайти досягають нульового простою, див. [Пошукові бекенди](integrate/search-backends.nomen).

## Інтерфейс

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Повертає `total`, `engine`, `results` з `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## Деталі

Параметри конфігурації, кеш, сегментація китайських слів, вікно перебудови: див. [Офіційний плагін / Search](plugins/search.nomen) і [Пошукові бекенди](integrate/search-backends.nomen).
