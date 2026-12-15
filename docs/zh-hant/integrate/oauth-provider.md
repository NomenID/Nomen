<h1>接入外部身分提供方</h1>

除了內建的 GitHub / Google / Microsoft / CaelLabID，還能接任何標準 OAuth2 提供方。設定在後台 「登入方式」裡改，不寫進程式碼。

## 在後台建立

後台 →「登入方式」→ 新增提供方。欄位：

| 欄位 | 說明 |
| --- | --- |
| slug | 網址裡用，`/auth/<slug>/redirect` |
| 名稱 | 按鈕上的文字，填英文原文（會經過 `t()`） |
| 類型 | 目前只有 `oauth2` |
| 授權網址 | 瀏覽器跳過去的地方 |
| 令牌網址 | 換取 token 的地方 |
| 使用者資訊網址 | 取得資料的地方 |
| 信箱列表網址 | 選填，要取多個信箱時用 |
| scopes | 用空格分隔，例如 `read:user user:email` |
| 欄位對應 | 對方的 JSON 裡哪個鍵是唯一 ID / 信箱 / 暱稱 / 頭像 |
| token 驗證方式 | `post`（預設）或 `basic` |

**回呼網址是站內固定格式**，在管理頁上會即時顯示，附複製按鈕：

```
https://你的站點/auth/<slug>/callback
```

把它填進對方應用程式的後台。**逐位元組一致**，包括 http/https 和結尾的斜線。

## 預設

`config/identity-providers.php` 裡預置了四家的網址和欄位對應，在後台新增時會自動帶出。改這份檔案只影響 **新增時**的初始值，已經在後台建過的以資料庫為準。

| 預設 | 欄位對應要點 |
| --- | --- |
| GitHub | `subject_field: id`，信箱要另外查 `emails_url` |
| Google | 有 `email_verified` |
| Microsoft | 用 `sub` 當 ID，不是 `id` |
| CaelLabID | `avatar` 是站內相對路徑，要補上前綴 |

## 欄位對應的實際含義

對方回傳的 JSON 長這樣（舉例）：

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

對應就填：

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- `subject_field` 是**唯一 ID**，必須穩定不變。用信箱當 ID 是錯的——信箱會改。
- `email_verified_field` 留空表示**信任對方回傳的信箱**。對方有驗證標記（例如 `email_verified: true`）就填上， 否則未驗證的信箱也能自動合併到既有帳號，等於給了冒名頂替的入口。
- 欄位是**點號路徑**時按巢狀取值（例如 `user.email`），具體看管理頁的提示。

## 已驗證信箱才合併

接入方的信箱**已驗證**，且和站內某個帳號的已驗證信箱相同時，會合併到那個帳號；否則就新建一個。

這條規則決定了「能不能用信箱當作跨站身分」：

- 已驗證 → 是同一個人，合併。
- 未驗證 → 可能是別人登記的，另外建號，不合併。

## 解綁與衝突

使用者在「設定」裡可以解綁第三方身分。解綁後帳號還在，只是不能再從那個入口登入。

一個帳號可以綁多個提供方。如果兩個身分指向同一個信箱、但其中一個沒驗證過，會各建各的——這是預期行為。

## 自訂提供方的坑

- **PKCE**：如果對方要求 PKCE（`S256`），在後台建的時候要勾選；Nomen 會自己生成並驗證 verifier。
- **token 驗證方式**：GitHub 用 `post`，有些服務只認 `Authorization: Basic`。填錯的表現是 `invalid_client`。
- **scope 分隔符**：絕大多數用空格。少數服務要用逗號，那種得改成自訂實作。
- **使用者資訊網址需要 token**：Nomen 會自動帶上 `Authorization: Bearer <token>`。
- **回傳的不是 JSON**：有些服務回傳表單格式，或需要特定的 `Accept` 標頭，這種要另外寫配接程式。

## 排查

登入鏈路卡住時，先看瀏覽器停在哪個網域：

| 停在哪 | 說明 |
| --- | --- |
| 對方的網域 | 對方那邊的問題：帳號沒登入、應用沒授權、回呼網址沒登記 |
| 本站 `/auth/<slug>/callback` 但 500 | 欄位對應或 token 交換出錯，看錯誤日誌 |
| 本站 `/login` 又回來了，沒登入成功 | 回呼裡的 `state` 不匹配，或是建立使用者的邏輯拒絕了（信箱被策略擋下） |

日誌裡會有對方回傳的狀態碼和錯誤內容，**不包含令牌**。

## 檢查清單

- [ ] 回呼網址逐位元組填進對方後台
- [ ] `subject_field` 用的是穩定不變的欄位
- [ ] `email_verified_field` 填了（如果對方有提供）
- [ ] scopes 申請了信箱（不然拿不到 email）
- [ ] 這個提供方在後台是啟用狀態
- [ ] 用一個新帳號從對方登入一次，確認能建號也能登入
