<h1>故障排除</h1>

按現象查。每一條都寫明「先看什麼」和「怎麼確認」，不要一上來就重啟。

## 網站打不開

先分清楚是**網路層**還是**應用層**。

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| 結果 | 判斷 |
| --- | --- |
| TCP 都不通 | 機器或網路的問題，不是 Nomen |
| TCP 通、HTTP 無回應 | 應用層堵住了：PHP-FPM 跑滿、資料庫連不上 |
| HTTP 有回應但是 5xx | 看錯誤記錄檔，見下面「500」 |

**TCP 通但 SSH 認證卡住**：機器可能被跑滿了（CPU 搶不到，連 sshd 自己都回應不了）。 別再重試，隔一兩分鐘看一次，同時準備從主機面板／控制台進去。

## 500

1. 頁面上有一個 8 位編號（`[3f9a1c7e]`），`grep` 它。
1. 記錄檔裡會有例外類型、檔案、行號。

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

常見原因：

| 記錄檔裡看到 | 原因 |
| --- | --- |
| `SQLSTATE` | 資料庫連不上 / 資料庫不存在 / 權限 |
| `Class "..." not found` | 外掛的 autoload 前綴和 namespace 不一致 |
| `Undefined variable` / 在 `null` 上呼叫方法 | 範本變數少了（外觀覆蓋時最容易發生） |
| `Allowed memory size exhausted` | 記憶體不夠，看看是不是某個查詢撈太多 |

暫時打開詳細報錯：`.env` 裡設 `APP_DEBUG=1`，**驗完立刻改回 0**。

## 404

| 現象 | 原因 |
| --- | --- |
| 只有首頁打得開，其他全 404 | nginx 少了 `try_files` |
| 目錄網址（`/w/`）404 | `try_files` 少了 `$uri/` |
| 外掛頁面 404 | 外掛沒啟用，或路由沒註冊（用 `plugins list` 看狀態） |
| `/special/*` 404 | slug 拼錯，或外掛沒載入 |
| 頁面有內容但狀態 404 | 主機面板的敏感檔案規則按結尾攔了，看 nginx 的攔截規則 |
| 明明活著卻測出 404 | 用 `curl -I`（HEAD）測的：路由只註冊 GET，HEAD 一律 404。要驗活改用 `curl -s -o /dev/null -w '%{http_code}'`；只有靜態資源的快取標頭才能用 `-I` |

## 外掛樣式／腳本全沒了

現象：頁面打得開，但外掛的 CSS、JS 都沒載入（圖示錯位、互動失效）。

原因：vhost 裡有 `location ~ .*\.(js|css)?$` 這種正規表示式區塊，搶在 PHP 前面去磁碟找 `/plugin-assets/xxx.css`， 找不到就 404。

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

`^~` 前綴匹配優先於正規表示式。加完 `nginx -t` 再 `reload`。

## 一直 302 到 /activate

帳號沒有任何已驗證的信箱。

- 自己註冊的：去收啟用郵件，或重發。
- 改了信箱但沒驗證：`user_emails` 裡那一條是 `verified = 0`。
- 孩子帳號：家長確認（`consent_at`）也算通過，檢查 `family_members`。

## 一直 302 到 /recovery/secure

帳號處於「復原模式」（安全修復還沒完成）。

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

修復流程跑完（`status = completed`）就會解除。卡住的話，看看是不是權杖用掉了但流程沒跑完。

## 無法登入

| 現象 | 原因 |
| --- | --- |
| 密碼對，卻提示錯誤 | pepper 變了（資料庫和 `installed.php` 不是同一套） |
| 密碼對，反覆跳回登入頁 | cookie 被清、`session_name` 變了、跨網域 |
| 二驗輸對又跳回來 | `two_factor_pending_ttl` 太短，或工作階段儲存不可寫 |
| 管理員進不了後台 | `users.role` 不是 `admin`；執行 `php bin/nomen user:promote <使用者>` |
| 五種登入方式全關 | 執行 `php bin/nomen auth:reset` |

## 收不到郵件

1. `smtp.host` 是不是空的（空的 = 不發信，而且**頁面照樣顯示成功**）。
1. 錯誤記錄檔裡搜 `SMTP`。
1. 用命令列單獨試：`swaks ...`（見 [SMTP](../integrate/smtp.nomen)）。
1. 收件端垃圾郵件匣：查 SPF / DKIM / DMARC。

## 改了內容但頁面還是舊的

按這個順序排：

1. **PHP 層**：opcache 開著且關了時間戳記校驗 → reload PHP-FPM。
1. **快取**：`data/cache/` 或 Redis（版本頁 60 秒、更新檢查 30 分鐘）。
1. **CDN**：用 `curl -skI -A 'Mozilla/5.0' <url>` 看 `cf-cache-status`。`HIT` 就是快取，加個沒用的 `?v=1` 繞過去驗證一下。
1. **瀏覽器**：強制重新整理（Ctrl+F5）。

靜態資源（CSS/JS）改了要換 `?v=`，否則瀏覽器和 CDN 都不會來抓新的。

## 上傳失敗

| 現象 | 原因 |
| --- | --- |
| 顯示成功但檔案沒變 | `public/assets/...` 不可寫（屬主不是 `www`） |
| 413 | nginx 的 `client_max_body_size` 太小 |
| 只有頭像失敗 | 缺 GD / fileinfo；上傳會自動降級成「填連結」 |
| 證明資料上傳失敗 | 單張 1MB、最多 5 張的上限 |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## 突然變很慢

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| 指標 | 正常 | 緊張 |
| --- | --- | --- |
| `pressure/memory` 的 `full avg300` | \< 5 | \> 10 |
| `pressure/io` 的 `full avg300` | \< 10 | \> 20 |
| swap 的 `si` / `so` | 0 | 持續非 0 |

**別用 `free` 的 used 或 RSS 總和來判斷記憶體**：共享頁會被重複計算。要看真實佔用， 把 `/proc/*/smaps_rollup` 的 `Pss` 累加。

## 磁碟滿了

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

先分類再刪：一次性垃圾（舊記錄檔、舊備份）、會增長的快取（記錄檔、暫存檔案）、真正的資料。 **別對 GB 級檔案做全量校驗**，在慢磁碟上會非常慢。

沒設定記錄檔輪替是最常見的「磁碟慢慢滿」原因。

## 排查的基本順序

1. **唯讀**：記錄檔、狀態碼、`df`/`free`/`uptime`。
1. **確認**：能不能重現，是不是所有人都遇到。
1. **最小變更**：先試 reload，再考慮重啟。
1. **回滾預案**：動手前先想好怎麼退。

「我判斷它快掛了」不是自己動手的理由——要停服務、改設定、搬資料，先把改什麼、為什麼、怎麼回滾說清楚。
