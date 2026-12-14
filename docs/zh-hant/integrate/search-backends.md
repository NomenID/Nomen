<h1>搜尋後端</h1>

搜尋外掛（`search`）預設直接查資料庫，裝了就能用。頁面變多以後可以換成 Meilisearch、 OpenSearch 或 Elasticsearch。

**換引擎前先確認真的需要**：資料庫引擎在幾萬頁的規模上還夠用（`LIKE` 查詢 + 索引）， 換外部引擎代表多一個要維護、要備份、會掛掉的服務。

## 設定

`config/plugins/search.json`：

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<搜索密钥>",
        "index": "nomen_pages"
    }
}
```

| 鍵 | 說明 |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | 每頁條數，1–50，預設 10 |
| `cache_ttl` | 結果快取秒數，預設 300；`0` 關閉快取 |
| `<engine>` | 對應引擎的連線參數 |

各引擎的參數：

| 引擎 | 鍵 |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` 不帶結尾斜線也行，程式會處理。`index` 預設 `nomen_pages`。

**引擎填錯或連不上時會自動退回資料庫**，搜尋頁不會報錯，只是慢一點。所以「配了 Meili 但感覺 沒生效」先看錯誤日誌。

## 建立索引

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- 不帶 `--fresh`：只補新文件（按 slug 覆蓋寫入）。
- 帶 `--fresh`：**先清空同名索引裡的所有文件**，再全量推。

`engine` 是 `db` 時這條命令什麼都不做，直接告訴你不需要建立索引。

## 全量重建的空窗期

`--fresh` 是「原地清空再填」：從清空到填完之間，搜尋是空的。頁面只有幾百條時幾秒鐘，幾萬條時可能要幾十秒。

**站台大又不想中斷**，就別用 `--fresh`，改成兩步：

1. 在 Meilisearch 裡手動建一個新索引名（例如 `nomen_pages_new`），把 `config/plugins/search.json` 的 `index` 指過去，跑一次不帶 `--fresh` 的 `search:reindex`（新索引本來就是空的）。
1. 推完把 `index` 改回正式名稱，用 Meilisearch 的 `POST /swap-indexes` 原子互換，再刪掉舊索引。

**磁碟放不下「舊 + 新」兩份的站台，這個取捨要自己拍板**：`--fresh` 會有空窗，swap 要多一份空間。

## Meilisearch 裝在哪裡

機器是機械式硬碟的話，**索引必須放在快的硬碟上**。實測把 Meilisearch 的 LMDB 索引放到慢的 硬碟，搜尋延遲從 60ms 變成 9.6 秒。循序讀寫的日誌、備份放慢的硬碟沒問題，隨機讀密集的不行。

```bash
# 确认数据目录
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

正式環境至少給 Meilisearch 單獨一個程序和一個 `master_key`，`api_key` 用唯讀的 搜尋金鑰，別把 admin key 填進外掛設定檔——外掛只需要寫文件與搜尋。

## 索引裡放什麼

外掛推的是**已發布的 Pages 頁面**：標題、摘要、正文純文字、slug、更新時間。`--fresh` 之後如果搜尋頁一條都搜不到，按這個順序查：

1. 頁面是不是 `published`（草稿不進索引）。
1. `search:reindex` 的輸出條數是否和後台頁面數對得上。
1. 引擎裡 `index` 名稱是否和設定一致（大小寫、有沒有多空格）。

## 搜尋頁面

掛載點預設 `/search`，可以在後台「端點」改。查詢串 `?q=`，頁碼 `?page=`。

也可以走站台 API：

```
GET /nomen-api?action=query&list=search&srsearch=<关键词>
```

回傳結果裡帶 `engine` 欄位，可以看出這次是哪個引擎回答的——排查時有用。

## 快取

`cache_ttl` 預設 300 秒。搜尋結果按「引擎 + 關鍵字 + 頁碼 + 每頁條數」快取，所以：

- 改了頁面內容，最多 5 分鐘後搜尋才反映出來；要立刻生效就清快取。
- 快取後端是站台統一的那個（Redis / 檔案 / 資料庫），沒配 Redis 時落到檔案。

## 檢查清單

- [ ] `engine` 拼寫正確
- [ ] `host` 從本站能連通（`curl http://127.0.0.1:7700/health`）
- [ ] `api_key` 是搜尋金鑰，不是 master key
- [ ] `search:reindex` 跑過，條數對得上
- [ ] 大站重建前確認了磁碟餘量和空窗可接受
- [ ] 快取時間按「內容更新頻率」調過
