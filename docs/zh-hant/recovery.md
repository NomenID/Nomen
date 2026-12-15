<h1>帳號恢復</h1>

密碼、電子郵件、雙重驗證全丟了之後的最後一條路。**這是人工審核流程，不是自動重置**——這是刻意設計， 自動重置等於給社交工程留後門。

## 流程

```
用戶填申訴  →  工單 pending  →  管理員審核
                                 ├─ 駁回 → rejected（用戶看到統一回覆，不透露原因）
                                 └─ 通過 → approved，發一次性恢復連結（7 天）
                                            ↓
                                      用戶點連結 → 強制安全修復
                                            ↓
                                     completed（新密碼 + 新雙重驗證）
```

## 用戶側

入口：`/recovery`。

1. 填帳號資訊（用戶名稱、可能的電子郵件、註冊時填過的生日/性別等）。
1. 留聯絡方式。
1. 上傳證明文件（選填，最多 5 張，單張 1MB）。
1. 提交。

提交後到 `/recovery/sent`，**不管工單是否真的存在都顯示同樣的提示**——防止用來探查帳號。

相關介面：

| 路徑 | 用途 |
| --- | --- |
| `POST /recovery` | 提交申訴 |
| `POST /recovery/upload` | 上傳證明文件（暫存） |
| `GET /recovery/ticket` | 查詢自己的工單狀態 |
| `GET /recovery/secure` | 憑一次性連結進入的安全修復頁 |
| `POST /recovery/secure/finish` | 提交新密碼 / 新雙重驗證，結束恢復模式 |

## 管理員側

後台的「恢復」頁面列出工單，可以看到：

- 用戶填的資料，以及**和資料庫的比對結果**（生日/性別是否相符，`birth_date_match` / `gender_match`）。
- 上傳的證明文件。
- 這個帳號還有哪些可用因素（有沒有密碼、有沒有已驗證的電子郵件、有沒有 TOTP）——判斷可信度的依據。

審核動作透過 `POST /admin/recovery/{unid}/{approve,reject}` 這類端點，工單以 UNID 定位，不暴露自增 id。

通過後系統會寄一封帶一次性連結的電子郵件，連結裡是令牌的雜湊，**用一次即作廢**。

## 恢復模式

用戶點開連結後，帳號進入「恢復模式」：

- 除了修復所需的頁面外，所有 **GET 頁面**都會被 302 到 `/recovery/secure`。
- POST / AJAX 不攔（修復動作本身就是 POST）。
- 放行清單：`/recovery*`、`/2fa/*`、`/biometric/*`、`/settings/biometrics`、`/settings/emails/verify`、 `/activate*`、`/logout`、`/captcha`。

在外掛裡判斷這個狀態：

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 這個賬號正在強制修復，插件自己的接口要不要拒？
}
```

修復完成後 `completed`，恢復模式解除。

## 資料

`account_recovery_requests`：

| 欄位 | 說明 |
| --- | --- |
| `unid` | 對外編號，後台 URL 使用它 |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | 用戶填的和資料庫的比對結果 |
| `recovery_token_hash` | 一次性連結的令牌雜湊 |
| `recovery_token_expires_at` | 7 天 |
| `recovery_token_used_at` | 使用掉的時間 |
| `admin_note` / `reviewed_by` / `reviewed_at` | 審核紀錄 |

證明文件放在 `public/assets/recovery/`，**只有管理員能存取**，別放在公開目錄。

## 限流

| 項目 | 預設 |
| --- | --- |
| 單一 IP 申訴提交 | 5 次 / 小時 |
| 單一 IP 上傳 | 40 次 / 小時 |
| 暫存圖片清理 | 超過 2 小時未提交就刪除 |
| 一次性連結 | 7 天 |

都在 `config/app.php` 的 `recovery_*` 裡。

## 雷點

- **證明文件目錄要能寫但不可執行**：`public/assets/recovery/` 裡不接受 `.php`。
- **電子郵件裡別帶工單詳情**：電子郵件會被轉寄。只發連結。
- **一次性連結被郵件用戶端預先擷取**：有些企業信箱會預先擷取連結，導致令牌被用掉。緩解方式是連結先到一個確認頁面， 點按鈕才真正消耗令牌。
- **管理員審核要兩人**：單人審核的社交工程風險高，站點小也就那樣，但要知道這個取捨。
- **恢復完成後舊會話沒清**：用戶可能還有其他瀏覽器保持登入，恢復流程結束時要清除其他會話。

## 檢查清單

- [ ] 申訴頁面能提交，證明文件能上傳
- [ ] 工單在後台看得到，比對結果顯示正確
- [ ] 通過後電子郵件收得到，連結能用一次
- [ ] 恢復模式下一般頁面確實被攔住
- [ ] 修復完成後恢復模式解除
- [ ] 證明文件目錄不公開
