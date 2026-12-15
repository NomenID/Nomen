<h1>第三方登入</h1>

使用者可以用 GitHub、Google、Microsoft、CaelLabID 或任何相容 OAuth2 / OIDC 的提供方登入。 提供方存在資料庫 `identity_providers`，`config/identity-providers.php` 只是「新增時的預設」。

## 新增一個

後台 →「登入方式」→ 新增：

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

欄位含義見 [串接外部身分提供方](integrate/oauth-provider.nomen)。

**回呼位址是固定的**：`https://你的站點/auth/<slug>/callback`，後台表單會即時顯示並附複製按鈕。 填進對方後台時必須逐位元組一致。

## 協定細節

- 授權碼模式，`state` 防 CSRF，**PKCE S256**（對方支援就啟用）。
- 請求方 IP 限流：`/auth/<slug>/redirect` 每分鐘 120 次。
- `type` 取 `oauth2` 或 `oidc`；`oidc` 會走探索文件拿端點（如果對方有）。
- `token_auth` 取 `post` 或 `basic`，決定換 token 時憑證放哪。

## 帳號綁定規則

| 情況 | 行為 |
| --- | --- |
| 對方回傳**已驗證**信箱，站內已有同信箱帳號 | 自動綁定到該帳號 |
| 信箱未驗證 / 沒給信箱 | 建立一個新帳號（使用者名稱衝突自動加後綴） |
| 同一個外部帳號重複登入 | 走既有綁定 |

**`email_verified_field` 留空表示信任對方回傳的信箱**。這是個安全取捨：留空時未驗證的信箱也能合併到既有帳號， 可能被冒名。對方給驗證標記就一定要填。

## 預設

| 標識 | 類型 | 預設 scope | 備註 |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | 使用者資訊裡信箱可能為空，會再查 `/user/emails` |
| `google` | oidc | `openid profile email` | 檢查 `email_verified` |
| `microsoft` | oidc | `openid profile email` | 用 `sub` 當 ID，不是 `id` |
| `caellabid` | oidc | `openid profile` | `avatar` 是站內相對路徑；信箱 scope 預設沒開 |

## 和登入方式總開關的關係

- 後台「登入方式」頁的「第三方登入」是**總開關**，關閉後所有 `/auth/*` 回 404。
- 單一提供方的「啟用」只控制按鈕顯示與否、能不能發起授權。
- 總開關關閉時，可用性檢查不會把第三方算作可用方式。

## 排錯

| 現象 | 原因 |
| --- | --- |
| 400 `invalid_client` | client\_id / secret 錯，或 `token_auth` 填錯 |
| 回呼頁 500 | 欄位對應錯、token 交換失敗，看日誌 |
| 登入後沒合併到既有帳號 | 對方信箱未驗證 |
| 按鈕不顯示 | 提供方沒啟用，或總開關關著 |
| 一直跳回登入頁 | `state` 不相符（cookie 被清？跨網域？） |

## 檢查清單

- [ ] 回呼位址逐位元組填進對方後台
- [ ] `subject_field` 是穩定欄位
- [ ] `email_verified_field` 填了（對方提供的話）
- [ ] scope 裡申請了信箱
- [ ] 用一個新帳號完整登入過一次
