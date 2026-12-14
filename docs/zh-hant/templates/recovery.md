# 範本：帳戶復原頁

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：程式碼中的 `Response::view()` 呼叫點與 `docs-internal/docmeta/templates.json`

### recovery

帳戶復原的申訴入口。填寫帳戶資訊、聯絡方式、證明資料，送出後會產生工單。

- 檔案: `templates/recovery.php`
- 變數: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

家庭群組相關的復原頁。走監護人這條路徑時使用它，與一般申訴分開。

- 檔案: `templates/recovery-family.php`
- 變數: `username`, `maskedGuardian`, `error`

### recovery-secure

復原憑證的設定與展示頁。復原碼、新的雙重驗證綁定在這裡完成，`TotpSection` 的 QR code 由 totp-qr 外掛在本機繪製。

- 檔案: `templates/recovery-secure.php`
- 變數: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

申訴送出成功的提示頁。不透露工單是否存在，避免被拿來偵測帳戶。

- 檔案: `templates/recovery-sent.php`
- 變數: `title`, `contact`

