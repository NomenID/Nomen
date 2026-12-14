# 模板：登入與註冊頁

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼重新產生即可；手動修改會被覆蓋。
>
> 來源：程式碼裡的 `Response::view()` 呼叫點和 `docs-internal/docmeta/templates.json`

### login

登入頁。密碼、信箱驗證碼、臨時金鑰、生物辨識、第三方登入五種方式在同一頁切換，實際顯示哪些由站長的「登入方式」開關決定。

- 檔案：`templates/login.php`
- 變數：`error`、`success`、`redirect_to`、`requireCaptcha`、`failedMethods`、`methods`
- 注意：掛載 `LoginApp` 島嶼接管整頁；沒有 JavaScript 時只顯示英文提示，不提供純 HTML 登入表單。

### register

註冊頁。密碼註冊關閉時只剩第三方登入按鈕，這個判斷在 `RegisterApp` 的 `passwordRegistration` 屬性裡。

- 檔案：`templates/register.php`
- 變數：`error`、`old`、`detectedCountry`、`passwordRegistration`、`requireCaptcha`、`redirect_to`

### register-verify

註冊完成後的「去信箱點啟用連結」提示頁。

- 檔案：`templates/register-verify.php`
- 變數：`email`、`maskedEmail`、`isMinor`、`error`、`success`、`resendAfter`、`redirect_to`

### activate

啟用連結的落地頁。成功、失敗、已啟用三種結果都用這一頁，靠變數區分。

- 檔案：`templates/activate.php`
- 變數：`error`、`success`、`email`、`is_minor`、`uses_guardian_address`、`redirect_to`

### 2fa-verify

兩步驗證的輸入頁。登入判定通過後停在這裡，輸入正確的 TOTP 或恢復碼才會真正建立工作階段。

- 檔案：`templates/2fa-verify.php`
- 變數：`pending`、`factors`、`firstFactor`、`emailChoices`、`error`

### authorize

OAuth 授權確認頁。列出應用程式名稱、要求的 scope 和目前登入的帳號；`prompt=none` 或已授權時不會渲染這一頁。

- 檔案：`templates/authorize.php`
- 變數：`client`、`scope`、`state`、`user`、`scopeDescriptions`、`scopeRisks`、`requestedScopeList`、`redirectUri`、`clientId`、`responseType`、`isFirstParty`、`quickLogin`、`quickSettingsUrl`
- 注意：沒有 JavaScript 時只顯示英文提示，不渲染授權表單。

### fast-pass

臨時金鑰（快速通行）頁。產生一次性憑證給不方便輸入密碼的場景使用。

- 檔案：`templates/fast-pass.php`
- 變數：`error`、`success`、`redirect_to`
- 注意：掛載 `FastPassApp` 島嶼；沒有 JavaScript 時只顯示英文提示，不提供純 HTML 表單。
