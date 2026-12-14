<h1>快取</h1>

快取是加速層，不是資料儲存。**快取掛了頁面不該報錯，只是變慢。**

## 四個後端

後台「設定」→「快取」：

| 值 | 說明 |
| --- | --- |
| `auto`（預設） | Redis 可用就用 Redis，否則檔案 |
| `redis` | 強制 Redis；不可用時回退檔案 |
| `file` | 檔案，落 `data/cache/` |
| `db` | 資料庫表 `cache_items` |

Redis 的庫號走 `config/app.php` 的 `redis.db`，`.env` 的 `REDIS_DB` 可覆寫。同一個 Redis 上跑多個程式時，**給每個站分配不同的庫**：庫號相同的話，鍵名再帶前綴也只能避免誤刪，避免不了 `SCAN`、`DBSIZE` 這些操作互相看見對方的鍵。

外掛可以註冊自己的驅動：

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

驅動實作 `Nomen\Src\Cache\Driver`（`get` / `put` / `forget`，未命中回傳 `null`）。想支援後台一鍵清空， 再實作 `Nomen\Src\Cache\Flushable` 的 `flush()`，**只刪自己的鍵**。

## 回退鏈

```
选中的后端 → file → none
```

每一次回退都往錯誤日誌寫一條 `[cache] ... 不可用`。`none` 不是錯誤狀態：功能全正常，只是每次都會真的查一次。

**為什麼回退到檔案而不是直接放棄**：檔案快取沒有外部依賴，幾乎不會掛。Redis 掛了站點不該跟著掛。

## 現在快取了什麼

| 內容 | 鍵 | TTL |
| --- | --- | --- |
| 版本頁 `/special/version` | `special:version:<locale>` | 60 秒 |
| 「最新正式版」檢查 | `update_check.latest` | 30 分鐘 |
| Pages 頁面清單 | `pages:v<代次>:all:<public\\|drafts>` | 10 分鐘 |
| Pages 正文 HTML + 目錄 | `pages:md:v<版本>:<正文哈希>` | 7 天 |
| 搜尋結果（裝了 search 外掛） | `search:<sha1>` | `cache_ttl`，預設 300 秒 |

版本頁要讀外掛 / 皮膚的清單和許可檔案，快取 60 秒夠擋掉重複掃描。**鍵裡帶 locale**： 以前漏了它，切語言時整頁英文（1.3.5 修過）。

Pages 的正文快取按**正文雜湊**做鍵：改一個字就是新鍵，舊條目到期自己走。

## 改內容時怎麼失效

Pages 的新建、編輯、刪除、匯入、改目錄選單都會 `Cache::bump('pages')`：世代號 +1， 所有 `pages:v<代次>:*` 的舊鍵立刻不再命中，不用逐個找。TTL 只是兜底。

外掛要快取「一改就全失效」的一組資料，也照這個做：

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// 数据改动后
Cache::bump('bookmarks');
```

## 清快取

後台「設定」→「快取」→「清空快取」。只清**本站前綴**下的鍵：

- 檔案：刪 `data/cache/*.cache`
- 資料庫：清空 `cache_items`
- Redis：`SCAN` 出 `nomen:cache:<站点哈希>:*` 再刪，**不是 `FLUSHDB`**——同一個庫裡可能還有別的程式

外掛驅動的後端如果沒實作 `Flushable`，後台會提示不支援，不會假裝清過。

命令列等價操作：

```bash
# 文件缓存
rm -rf data/cache/*

# Redis：只清本站前缀（库编号在 .env 的 REDIS_DB）
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<站点哈希>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

什麼時候需要清：

- 升級程式後版本頁還是舊號（等 60 秒也行）。
- 改了外掛 / 皮膚清單但版本頁沒變。
- 換了快取後端，舊檔案快取不再被讀（可以手動刪 `data/cache/`）。

## 容量與回收

快取不該因為「寫滿了」把站點拖垮。三層各自有上限：

| 後端 | 回收方式 |
| --- | --- |
| `file` | 每次寫入有 1/50 機率整理：先刪過期檔案，超過 `file_max_mb` 再按最舊優先刪到 80% |
| `db` | 寫入時清過期列；單條超過 8 MB 直接不快取 |
| `redis` | 每條都有 TTL，由 Redis 自己過期；單條超過 8 MB 直接不快取 |

**Redis 的 `maxmemory-policy` 是實例級參數，不看前綴也不看庫。** 如果實例設成 `noeviction`， 記憶體滿時所有寫入都會失敗（快取寫不進是未命中，工作階段寫不進就是掉登入）。前綴能保證「我們清的時候 只刪自己的」，但保證不了「滿了只淘汰自己的」。共用實例時把策略設成 `volatile-lru` （只淘汰帶 TTL 的鍵），或者給這個站單獨起一個 Redis 實例。

## 設定項

| 項 | 位置 |
| --- | --- |
| 後端選擇 | `site_settings.cache.backend`，後台「設定」 |
| 檔案快取上限 | `config/app.php` 的 `cache.file_max_mb`（預設 64），或環境變數 `CACHE_FILE_MAX_MB` |
| Redis 連線 | `config/app.php` 的 `redis` 段，`.env` 的 `REDIS_*` |
| 檔案快取目錄 | `data/cache/` |

Redis 連線失敗時工作階段也會回退（`[Session] Redis 不可用，回退文件存储`），這兩條是獨立判斷的。

## 在外掛裡用

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

四條規矩：

- **鍵帶足夠的前綴和維度**（`bookmarks:top` 而不是 `top`）。多個外掛共用一個快取空間。
- **TTL 按「多久能接受舊資料」定**，不是越長越好。
- **不要把「必須即時」的東西放快取**：餘額、權限判斷、限流計數都不該走快取。
- **一組資料一起失效時用 `generation` / `bump`**，別在儲存時逐個 `forget`——漏一個就是長期髒資料。

## 坑

- **鍵裡漏了 locale**：多語言站會出現「整頁英文」，這類 bug 很難重現（要切語言才看得到）。
- **Redis 和檔案混用**：換了後端之後舊鍵不會被讀，別指望「換回去還能命中」。
- **把快取當儲存**：清一次就沒了的東西，不要當資料源。
- **兩套快取各寫一份**：同一份資料別在核心和外掛裡各快取一次，失效邏輯遲早對不上。

## 檢查清單

- [ ] 生產環境用 Redis 或 `auto`
- [ ] 同一個 Redis 上每個程式用不同的庫
- [ ] 共用 Redis 實例時策略不是 `noeviction`
- [ ] 清快取時只清本站前綴
- [ ] 外掛寫的鍵都有前綴和 TTL
- [ ] 快取目錄有監控（檔案快取有上限，但磁碟本身也要看）
