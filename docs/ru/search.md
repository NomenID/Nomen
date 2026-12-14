<h1>Поиск</h1>

Поиск — это плагин, входящий в пакет (`plugins/search/`), и **по умолчанию не включён**. Ищет по опубликованным страницам плагина Pages; черновики не появляются.

## Включение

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

`base_path` — точка подключения; её можно изменить и в разделе «Точки доступа» админ-панели.

## Движки

| `engine` | Описание |
| --- | --- |
| `db` (по умолчанию) | Выполняет `LIKE` по таблице `pages`; совпадения в заголовке идут первыми. Ничего устанавливать не нужно |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Как OpenSearch, конфигурация пишется в разделе `elasticsearch` |

Когда внешний движок недоступен, **автоматически откатывается на `db`**, в лог пишется только одна строка, и поле поиска не отдаёт 500.

## Построение индекса

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` не требует построения индекса. У `--fresh` есть окно (сначала очистка, потом заполнение); как крупные сайты добиваются нулевого простоя, см. [Поисковые бэкенды](integrate/search-backends.nomen).

## Интерфейс

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Возвращает `total`, `engine`, `results` из `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## Подробности

Параметры конфигурации, кеш, сегментация китайских слов, окно перестройки: см. [Официальный плагин / Search](plugins/search.nomen) и [Поисковые бэкенды](integrate/search-backends.nomen).
