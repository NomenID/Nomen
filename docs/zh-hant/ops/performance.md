<h1>效能與容量</h1>

一個請求的開銷主要花在四件事上：PHP 啟動與框架載入、資料庫查詢、模板與鉤子、外部服務（Redis / 搜尋 / SMTP）。 按照這個順序最佳化，收益從高到低。

## 先測量

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

資料庫慢查詢日誌（MySQL）：

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHP 每次請求都要解析全部檔案。opcache 讓編譯結果留在記憶體裡，**這是性價比最高的一項**。

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` 表示改完檔案後最多 2 秒生效，**部署時不用 reload**。 關掉它（`=0`）效能略好，但每次改程式碼都要 reload PHP-FPM——忘了就是「改了沒反應」。

```bash
php -i | grep opcache
```

## Redis

工作階段和快取都能放進 Redis。Redis 掛掉會回退到檔案快取，但檔案快取的並行寫入會互相等鎖，高並發時差異很明顯。

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

命中率長期低於 80% 表示快取鍵的設計有問題（TTL 太短、鍵太碎），加快取也沒用。

共用 Redis 實例時把 `maxmemory-policy` 設成 `volatile-lru`。`noeviction` 在記憶體滿時會直接拒絕寫入： 快取寫不進去只是未命中，**工作階段寫不進去就是掉登入**。每個站用不同的 `REDIS_DB`，別全擠在同一個庫。

## 資料庫

| 問題 | 表現 | 處理 |
| --- | --- | --- |
| 缺索引 | 列表頁往後翻越來越慢 | 按 `WHERE` / `ORDER BY` 建索引 |
| `LIKE '%词%'` | 搜尋慢（搜尋插件的預設引擎） | 頁面上萬就換 Meilisearch |
| 大表 `COUNT(*)` | 分頁總數慢 | 快取總數，或改成「還有更多」 |
| N+1 查詢 | 列表頁幾百次查詢 | 一次 `IN (...)` 撈回來 |

檢查索引有沒有被用到：

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

`type` 是 `ALL` 就是全表掃描。

## 磁碟：隨機讀和順序讀寫是兩回事

同一台機器上的兩顆磁碟，順序寫可能都很快，**隨機讀能差幾十倍**：

| 場景 | 適合放哪 |
| --- | --- |
| 日誌、備份、封存 | 慢碟沒關係（順序寫） |
| 資料庫、搜尋索引 | 一定要快碟（隨機讀密集） |

實測數據：把 Meilisearch 的索引放到慢碟，同一個查詢從 **60ms 變成 9645ms**；搬回快碟立刻回到 46ms。

測一顆磁碟的真實速度（**`iflag=direct` 一定要有**，否則讀到的是頁快取，兩顆磁碟都飛快）：

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

別信 `/sys/block/*/queue/rotational`：虛擬機上這個值常常是顛倒的。

## 記憶體

**別用 `free` 的 `used` 或 `ps` 的 RSS 總和來判斷**：共享函式庫和 opcache 會被重複計算，虛高兩三倍。

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300` 超過 10 才算真的緊張。swap 使用率高但 `vmstat` 的 `so` 是 0，那只是歷史峰值留下的冷頁， **別用 `swapoff -a` 去清**——可用記憶體裝不下那些頁時會直接 OOM。

## 並發

PHP-FPM 的 `pm.max_children` 決定並發上限。經驗值：

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

單一行程的實際占用按 Pss 算（不是 RSS）。設太大 → 記憶體耗盡；設太小 → 請求排隊（502 / 504）。

## 前端產物

`public/assets/dist/` 是建置好的 JS/CSS。發布包自帶，不用現場建置。

- 改了 `frontend/` 原始碼要 `npm run build`。
- 靜態資源帶 `?v=`，改了要換版本號。
- 別把 `dist/` 排除在備份之外，當成「能重建所以不用管」——伺服器上沒裝 node，重建不了。

## 容量參考

| 規模 | 建議 |
| --- | --- |
| 幾百個使用者、幾千個頁面 | 一台 2C4G + SQLite 或 MySQL，檔案快取就夠 |
| 上萬個使用者、十萬個頁面 | 4C8G + MySQL + Redis，搜尋上 Meilisearch（放快碟） |
| 再往上 | 資料庫和搜尋分機器，前面加 CDN |

**先測量再擴充**。加記憶體和換快碟常常比換架構有效，而「上微服務」在這種規模上沒有收益。
