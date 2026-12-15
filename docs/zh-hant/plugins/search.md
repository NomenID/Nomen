<h1>Search：站內搜尋</h1>

依關鍵字搜尋已發布的文件頁。預設查資料庫，裝了就能用；頁面多了可以接 Meilisearch / OpenSearch / Elasticsearch。

**隨包附帶但預設關閉**——不是每個站都需要在首頁放個搜尋框。

## 安裝

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

沒有 Pages 外掛時它搜不到東西（搜的就是 `pages` 資料表）。

## 設定

`config/plugins/search.json`（不建這個檔案就用資料庫引擎）：

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

換外部引擎的完整設定見 [搜尋後端](../integrate/search-backends.nomen)。

## 開了哪些位址

| 位址 | 用途 |
| --- | --- |
| `GET /search?q=<詞>&page=<頁>` | 搜尋頁 |
| `GET /nomen-api?action=query&list=search&srsearch=<詞>` | API 形式 |

掛載點預設 `/search`，後台「接入點」能改。

## 指令

```bash
php bin/nomen plugins search:reindex            # 補新增的頁面
php bin/nomen plugins search:reindex --fresh    # 清空後全量重建
```

引擎是 `db` 時這條指令什麼都不做（資料庫不需要建索引）。

## 它怎麼搜

| 引擎 | 行為 |
| --- | --- |
| `db` | `LIKE '%詞%'` 查 `pages` 的標題和內文，帶索引和分頁 |
| `meilisearch` | 把文件推進索引，依 Meilisearch 的相關性排序 |
| `opensearch` / `elasticsearch` | 同上，走各自的 HTTP API |

**外部引擎連不上時自動退回資料庫**，搜尋頁不會報錯，只是結果和速度按資料庫算。所以「配了 Meili 但感覺沒生效」 先看錯誤日誌。

## 快取

結果依「引擎 + 關鍵字 + 頁碼 + 每頁條數」快取 `cache_ttl` 秒（預設 300）。改了頁面內容，最多 5 分鐘後搜尋 才反映出來。設 `0` 關閉快取。

## 陷阱

- **草稿不會進索引**。只推 `published` 的頁面，所以剛寫的內容搜不到是正常的。
- **中文分詞**：資料庫引擎是 `LIKE`，中文按字面比對，不需要分詞；Meilisearch 對中文要選對分詞器， 不然效果反而更差。
- **`--fresh` 有空窗期**：先清空再填入，期間搜尋是空的。大站要零中斷就別用 `--fresh`，見 [搜尋後端](../integrate/search-backends.nomen) 的換索引辦法。
- **搜尋頁要自己放進導覽**。外掛不會往主導覽塞入口，用 `nav.items` 鉤子加，或者後台選單不放也完全可以。

## 檢查清單

- [ ] `enabled` 裡有加
- [ ] Pages 外掛也在啟用狀態
- [ ] `/search?q=測試` 有結果
- [ ] 外部引擎跑過 `search:reindex` 且條數對得上
- [ ] 導覽裡有入口（如果希望有）
