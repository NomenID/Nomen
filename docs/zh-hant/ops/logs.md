<h1>日誌與監控</h1>

出問題時最值錢的是日誌。Nomen 的日誌分三層：nginx、PHP-FPM、應用程式。

## 在哪裡

| 日誌 | 位置（寶塔） | 內容 |
| --- | --- | --- |
| nginx 存取 | `/www/wwwlogs/<域名>.log` | 每個請求：IP、UA、狀態碼、耗時 |
| nginx 錯誤 | `/www/wwwlogs/<域名>.error.log` | 上游逾時、PHP 崩潰 |
| PHP-FPM | 同上（`error_log` 指向它） | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| 應用程式 | 同上 | `error_log()` 的輸出 |

非寶塔：看 `php.ini` 的 `error_log` 和 nginx 的 `access_log` / `error_log` 指令。

## 前綴約定

| 前綴 | 來源 | 該不該管 |
| --- | --- | --- |
| `[nomen]` | 核心報錯，500 帶 8 位編號 | 要看 |
| `[Plugins]` | 外掛載入 / 鉤子註冊失敗 | 要看 |
| `[SECURITY]` | pepper 沒配這類 | **必須看** |
| `[Session]` / `[redis]` / `[cache]` | 後端回退 | 偶爾 |
| `[GeoIP]` | 程式庫缺失 / 解析失敗 | 忽略 |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## 使用者報錯時怎麼查

使用者給你一個 8 位編號（頁面上顯示的那個）：

```bash
grep '3f9a1c7e' <域名>.error.log
```

編號只有 500 以上的錯誤才有，4xx 不產生（那是正常拒絕）。

沒有編號就給個時間點 + 頁面位址：

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## 存取日誌裡能看出什麼

```bash
# 今天 5xx 的請求
awk '$9 >= 500' <域名>.log | tail -20

# 請求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的請求（$request_time 是最後一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**注意 nginx 的 log\_format**：預設格式裡沒有耗時，要自己在 vhost 裡加 `$request_time`。

## 別指望日誌裡的東西

- **PHP 的錯誤日誌可能沒開**：`display_errors=Off` 且 `log_errors=Off` 時什麼都不寫。檢查 `php -i | grep log_errors`。
- **CLI 和 FPM 的日誌不是同一個地方**：`php bin/nomen` 的錯誤打到 stderr，不在 nginx 日誌裡。
- **`error_log()` 寫的是 PHP 的 error\_log**，不是應用程式自己的檔案。想分離就用 `error_log($msg, 3, '/path')`。

## 監控

外部探針夠了就不要裝一堆 agent。建議至少要有：

1. **HTTP 探針**：打一個真的會渲染 PHP 的位址（`/special/version`），1 分鐘一次，連續 3 次失敗告警。
1. **磁碟**：\> 85% 告警。
1. **憑證**：到期前 14 天告警。
1. **備份**：檔案超過 26 小時沒更新告警。

自己架 Uptime Kuma 的話，心跳資料在 MySQL 裡（不在 SQLite），查最近一次狀態：

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

斷線時先看**時間軸**（幾點、哪些站、什麼原因），比自己反覆取樣準。

## 保留與隱私

- 存取日誌裡有 IP 和 UA，屬於個人資料，保留期限寫進隱私權政策。
- **別在日誌裡記令牌、密碼、電子郵件驗證碼**。除錯完記得刪掉 `error_log` 那行。
- 日誌壓縮後保留 14 天足夠定位最近的問題，長期趨勢看監控而不是日誌。

## 檢查清單

- [ ] `log_errors` 有開，錯誤有地方記錄
- [ ] 日誌輪替配好了，`logrotate -d` 試跑過
- [ ] 500 的編號能在日誌裡搜到
- [ ] 有 HTTP 探針，打的是動態頁面
- [ ] 日誌裡沒有敏感值
