<h1>日常運維</h1>

按頻率列出。每一項都能用一條命令確認，不靠記憶。

## 每天（或告警觸發）

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## 每週

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

備份的判定標準是「能還原」，不是「檔案存在」。至少每月演練一次（見 [備份與還原](../integrate/backup-restore.nomen)）。

## 每月

| 項目 | 怎麼查 |
| --- | --- |
| 憑證有效期 | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| GeoIP 庫更新 | 重新下載 mmdb（GeoLite2 每週更新，不更新的話城市定位會飄） |
| 活動日誌增長 | `SELECT COUNT(*) FROM activity_logs;`，太大就按時間封存 |
| 依賴安全 | `composer audit`（有 composer 的話） |
| 慢查詢 | `slow_query_log` 裡看看有沒有新出現的 |

## 每季

- **還原演練**：拿備份在測試環境還原一次，能登入才算過。
- **權限複查**：`SELECT id, unid, username, role FROM users WHERE role='admin';` 該撤的撤。
- **token 清理**：過期的 `oauth_access_tokens` / `oauth_refresh_tokens` 可以刪。
- **外掛更新**：`php bin/nomen plugins list` 看有沒有被版本要求跳過的。

## 日誌輪替

不配輪替，日誌遲早把磁碟吃滿。

```
/www/wwwlogs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    create 640 www www
}
```

PHP-FPM 的錯誤日誌和 nginx 的日誌都要涵蓋。**改完 `logrotate -d` 乾跑一次**確認有對應到檔案。

## 監控要盯什麼

| 指標 | 正常 | 告警閾值 |
| --- | --- | --- |
| HTTP 狀態碼 | 2xx/3xx | 5xx 連續出現 |
| 回應時間 | \< 500ms | \> 2s 持續 1 分鐘 |
| 記憶體壓力 `full avg300` | \< 5 | \> 10 |
| IO 壓力 `full avg300` | \< 10 | \> 20 |
| 磁碟使用 | \< 80% | \> 90% |
| 資料庫連線數 | 穩定 | 接近上限 |

外部探針建議打一個**會真渲染 PHP 的地址**（比如 `/special/version`），比打靜態首頁更能反映實際狀態。

## 更新程式

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

完整流程和排除項見 [安裝 / 升級](../install.nomen) 和 [相容與升級](../internals/compatibility.nomen)。

## 季節性的事

- 開學 / 活動前看一眼容量，別等活動當天擴。
- 網域和憑證到期時間記在行事曆裡。
- 換了運維（包括換自己三個月後的記憶）之前，把「哪台機器、哪個目錄、備份在哪」寫下來。
