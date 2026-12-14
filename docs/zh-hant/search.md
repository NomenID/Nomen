<h1>搜尋</h1>

搜尋是隨包附帶的外掛（`plugins/search/`），**預設不啟用**。搜的是 Pages 外掛已發布的頁面，草稿不會出現。

## 開啟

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

`base_path` 是掛載點，後台「接入點」也能改。

## 引擎

| `engine` | 說明 |
| --- | --- |
| `db`（預設） | 對 `pages` 資料表做 `LIKE`，標題命中排前面。不用裝任何東西 |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | 同 OpenSearch，設定寫在 `elasticsearch` 區段 |

外部引擎連不上時**自動退回 `db`**，只往日誌寫一行，搜尋框不會 500。

## 建索引

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` 不需要建索引。`--fresh` 有視窗期（先清後填），大站怎麼做到零中斷見 [搜尋後端](integrate/search-backends.nomen)。

## 介面

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

回傳 `query.search` 裡的 `total`、`engine`、`results`（`slug` / `title` / `summary` / `excerpt` / `url`）。

## 詳細說明

設定項目、快取、中文斷詞、重建視窗期：見 [官方外掛 / Search](plugins/search.nomen) 和 [搜尋後端](integrate/search-backends.nomen)。
