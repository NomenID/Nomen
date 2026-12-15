<h1>郵件（SMTP）</h1>

沒配 SMTP 站點也能跑，只是不發信：註冊啟用、找回密碼、通知郵件全部靜默跳過，頁面上不會報錯。 **所以「註冊完收不到郵件」第一件事是看 SMTP 配了沒。**

## 配置

`config/email.php`（或者 `.env` 的 `SMTP_*`，或者安裝器寫進 `config/installed.php` 的 `smtp` 段）：

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

優先級：`.env` → `installed.php` → 這裡的字面量。`host` 空 = 不發信。

常見組合：

| 連接埠 | encryption | 說明 |
| --- | --- | --- |
| 587 | `tls` | 標準提交連接埠，先明文再 STARTTLS，**首選** |
| 465 | `ssl` | 一上來就 TLS，老服務商常用 |
| 25 | 空 | 伺服器之間投遞，很多雲廠商封了出站的 25 埠 |

`from_email` 要和 `host` 的網域對得上，否則會被對方拒。`from_name` 是顯示名，留空用站點名。

## 寄件網域的三條 DNS

配了 SMTP 只是「能寄出去」，進不進收件匣看這三樣：

| 記錄 | 作用 |
| --- | --- |
| SPF | 聲明哪些伺服器可以替你發信。`v=spf1 include:... ~all` |
| DKIM | 給郵件簽名，證明沒被改過。服務商給一段 TXT，填上即可 |
| DMARC | 告訴對方 SPF/DKIM 不通過時怎麼辦。`v=DMARC1; p=none; rua=mailto:...` |

先設 `p=none` 觀察一段時間，收集報告，再收緊到 `quarantine` / `reject`。**跳過 SPF 直接發，Gmail 基本直接進垃圾郵件匣。**

## 信箱策略

`config/email-policy.php` 攔掉一些明顯是編的地址：

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- 保留網域和保留後綴是 RFC 2606 / 6761 / 7686 裡的，DNS 上永遠收不到信。
- `blocked_domains` 是給站長加自己討厭的網域用的。
- 攔下來統一回**同一句文案**（`EmailPolicy::REJECT_MESSAGE`），不按網域分理由——分開說等於告訴對方 「只差一個網域就過了」。

## 通知郵件的節流

管理員「新工單」提醒按 `admin_notify_window` 彙總：視窗內第一個工單進來時發一封，其餘只入庫，等下一個視窗一起發。預設 86400 秒（每天最多一封）。

使用者側的通知分類開關在 `user_notification_settings` 裡，沒有紀錄表示走預設（發）。

## 測試

最快的辦法是用「忘記密碼」走一遍：

1. 填一個**真實能收信**的信箱。
1. 看頁面提示是否成功（不管發沒發出去，頁面都提示成功——防止探測信箱是否存在）。
1. 去信箱收；沒收到就看錯誤紀錄。

錯誤紀錄裡會有 SMTP 的連線結果和錯誤碼。常見：

| 報錯 | 原因 |
| --- | --- |
| `Connection refused` | host / port 錯，或者出站被封 |
| `Authentication failed` | 使用者名稱或密碼錯，或者該用「授權碼」而不是登入密碼 |
| `Sender address rejected` | `from_email` 的網域不是這個 SMTP 帳號允許的 |
| `Certificate verify failed` | 用 `ssl` 連了不支援的服務，或者伺服器時間不對 |

命令列快速驗證（不經過 Nomen）：

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## 別做的事

- **別在 `from_email` 裡填使用者的信箱**。會被當成偽造，直接進垃圾郵件匣。
- **別頻繁重發同一封**。啟用郵件有節流（`email_verify_last_sent_at`），繞過去就是給自己找限流。
- **別在郵件正文裡放令牌以外的隱私**。郵件會被轉發、會被歸檔。
- **別把 SMTP 密碼寫進倉庫**。`config/email.php` 是隨包分發的檔案，密碼放 `.env` 或 `installed.php`。

## 檢查清單

- [ ] `host` 非空
- [ ] 連接埠和 encryption 配套（587+tls / 465+ssl）
- [ ] `from_email` 的網域和 SMTP 帳號一致
- [ ] SPF / DKIM / DMARC 都配了
- [ ] 用真實信箱收過一次
- [ ] 錯誤紀錄裡沒有認證失敗
