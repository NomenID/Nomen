<h1>定時任務</h1>

伺服器上一條 crontab 每分鐘叫一次核心，具體跑什麼由每個任務自己宣告的間隔決定。

## 配置

crontab 加一行，路徑換成站點根目錄：

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

寶塔：計劃任務 → Shell 腳本 → 每分鐘一次，命令填 `php /www/wwwroot/.../bin/nomen schedule run`。 面板裡選的 PHP 版本要和站點一致；命令列 `php` 不在 PATH 裡時寫完整路徑 （`/www/server/php/83/bin/php`）。

配完等一分鐘，後台「設定 → 定時任務」能看到心跳時間；沒跑起來會顯示上次心跳是幾點。

## 不配會怎樣

站點照常運作。沒有 cron 時任務不按時跑：Pages 的 sitemap 回到請求時現算，外掛註冊的任務要站長 在後台按「立即執行」。功能不會因為缺少 cron 而消失，只是不新鮮。

## 任務從哪來

- 核心：`core.tick`，每分鐘一次，本身什麼都不做 —— 它的 `last_run_at` 就是 cron 的健康訊號。
- 核心：`update.check`，每小時被叫一次，但真正要不要查由 [自動更新](auto-update.nomen) 的 `config/autoupdate.php`（`interval` / `check_at`）決定；後台開關關著時只查不裝。
- 外掛：註冊 `schedule.tasks` 鉤子，見 [鉤子參考](../hooks/index.nomen)。

任務 id 帶點（`pages.sitemap`），同 id 先註冊的生效，核心的不會被外掛頂掉。

## 看狀態 / 手動跑

```bash
php bin/nomen schedule list
```

會列出每個任務的間隔、上次 / 下次時間、失敗次數，以及要加的那行 crontab。 後台「設定 → 定時任務」是同一份資料；「立即執行」只是把任務排到下一次心跳，不在網頁請求裡執行。

## 行為

- 跑之前先在 `scheduled_tasks` 裡佔一行鎖，最多佔 10 分鐘；同一分鐘起了兩個程序也只有一個會執行。
- 一次 `schedule run` 最多跑 45 秒，剩下的任務留給下一分鐘（`NOMEN_SCHEDULE_BUDGET` 可改）。
- 任務失敗只記 `last_error` 和失敗次數，不會自動停用，也不會讓站點報錯。
- 錯過的任務不補跑：服務停了一天再起來，任務只跑一次，然後按自己的間隔重新計時。
- `daily_at` 按 PHP 時區算（`date_default_timezone_get()`），不是 UTC。

## 表

`scheduled_tasks`，`php bin/nomen upgrade` 時建立。時間欄都是 Unix 時間戳。 要暫時停掉一個任務，把它的 `next_run_at` 改到很遠（比如一年後）—— 心跳只補缺行、不改這個值； 刪掉整行則下一次心跳會重新建立，按「立即到期」處理。

## 和郵件佇列的關係

通知郵件的補發還是 `scripts/mail-drain.php` 常駐程序（見[安裝文件](../install.nomen)的「郵件」一節）， 不在這個排程器裡。
