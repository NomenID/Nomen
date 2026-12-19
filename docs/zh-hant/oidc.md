<h1>OpenID Connect</h1>

Nomen 同時提供 OAuth 2.0 和 OpenID Connect。接入方拿到的是「這個使用者是誰」，不涉及站點的其他資料：

- 只需要身分、願意自己調 `/api/userinfo`：走 OAuth 2.0 授權碼流程。
- 標準 OIDC 用戶端：讀發現文件，從 `id_token` 直接拿身分，不用再調一次介面。

**不需要開關**：PHP 有 openssl 擴充就一直可用；沒有 openssl 時只提供一般 OAuth，不發 `id_token`。

## 先建應用

後台「應用」裡新建，或者在開放平台（裝了 `open-platform`）讓開發者自助建。要填兩樣：

| 欄位 | 說明 |
| --- | --- |
| 回呼位址 | 授權碼送到哪。**必須逐位元組一致**，多一個斜線都不行 |
| scope | 允許申請的 scope 勾上 |

建完拿到 `client_id` 和 `client_secret`。**secret 只顯示一次**，丟了只能重設。需要 PKCE 的應用可以在應用上勾「強制 PKCE」（`oauth_clients.pkce_required`）。

CaelLabID 是其中一個實例，開放平台在 [https://id.caellab.com/open](https://id.caellab.com/open)；其他 Nomen 實例把範例裡的網域換成自己的。

## scope 與風險

授權頁按風險檔位排布：低風險預設勾上，中、高風險預設不勾，要使用者自己點；勾了中或高風險的，提交前再彈一次確認。

| scope | 風險 | 能給什麼 |
| --- | --- | --- |
| `openid` | 低 | 必給，只給 `sub` |
| `profile` | 低 | 使用者名稱、暱稱、頭像 |
| `email` | 中 | 已驗證的電子郵件 |
| `gender` | 中 | 性別 |
| `birthdate` | 中 | 出生日期，`YYYY-MM-DD` |
| `country` | 中 | 國家 / 地區 (`ISO 3166-1 alpha-2`) |
| `bot.keys` | 高 | 以使用者身分簽發 Bot 金鑰，金鑰能代使用者寫 |

檔位在 `config/app.php` 的 `scope_risks` 裡改，只認 `low` / `medium` / `high`；外掛補的 scope 沒宣告風險時按 `high` 算。改完發現文件裡的 scope 清單沒跟上，就是這裡漏了。

裝了 `quick-central-login` 的站，第一方應用會整頁跳過確認——那是按「這個應用就是本站自己的」設計的，使用者側的提示只剩回呼裡的 `spicallogin`。

## 端點

| 位址 | 用途 |
| --- | --- |
| `/.well-known/openid-configuration` | 發現文件：端點、scope、簽章演算法，標準用戶端一般只讀這一個 |
| `/oidc/jwks.json` | id\_token 的簽章公鑰（RS256），帶 `kid` |
| `/oauth/authorize` | 授權頁（OAuth 和 OIDC 共用） |
| `/oauth/token` | 授權碼換 token、重新整理 token |
| `/api/userinfo` | 讀使用者資訊（Bearer） |
| `/api/token-info` | 校驗令牌是否有效 |
| `/oauth/revoke` | 撤銷 token |

發現文件的 `issuer` 取 `base_url`，接入方校驗 `iss` 以它為準。

**nginx 必須放行 `/.well-known/`**：

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

漏了的表現是「發現文件 404，其餘端點都正常」——很容易被誤判成沒實作 OIDC。

## 授權碼流程

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<隨機串，回來要校驗>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<隨機串，只有 OIDC 用>
```

使用者確認後跳回：

```
https://app.example.com/callback?code=<碼>&state=<原樣帶回>&spicallogin=<可選>
```

- **`state` 必須校驗**，不然是 CSRF。
- **`spicallogin` 只是「快速登入」標記**，值別比對（站點之間不一樣），看到就當提示用。
- `code` 有效期 **10 分鐘**，用一次立刻作廢。

換 token：

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<碼>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

也可以把 `client_id` / `client_secret` 放表單裡，兩種都支援。回傳：

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## 令牌

| 類型 | 有效期 |
| --- | --- |
| 授權碼 | 10 分鐘 |
| access\_token | 1 小時 |
| refresh\_token | 180 天，**重新整理一次舊的立刻失效** |

令牌只存雜湊，發出去之後站點自己也拿不到明文。撤銷用 `POST /oauth/revoke`（`token` + 可選 `token_type_hint=access_token|refresh_token`），怎麼都回 200。 用戶端認證：`client_id` + `client_secret`（機密用戶端），或只帶 `client_id`（公開用戶端），也可用 Basic 認證。

重新整理時新的 refresh\_token 有效期重新按 180 天算。

## id\_token

`id_token` 是 RS256 簽章的 JWT，`kid` 對應 JWKS。

| claim | 什麼時候有 | 說明 |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | 總是 | `aud` 是 client\_id；`exp` 按 `access_token_ttl` |
| `nonce` | 授權請求帶了 `nonce` | 原樣回寫，用戶端自己比對 |
| `preferred_username` / `name` / `picture` | scope 含 `profile` | `picture` 是絕對位址 |
| `email` / `email_verified` | scope 含 `email` |  |
| `gender` | scope 含 `gender` | 取值由 `config/genders.php` 決定 |
| `birthdate` | scope 含 `birthdate` | `YYYY-MM-DD`，沒填就不出這個 claim |
| `country` | scope 含 `country` | `ISO 3166-1 alpha-2` |

**`sub` 是應用級的**：同一個人在不同應用拿到的 `sub` 不同，和 `/api/userinfo` 回傳的是同一個值。想跨應用關聯必須用別的手段。

重新整理令牌時也會重新發 `id_token`，但不再回寫 `nonce`（規範只要求授權碼那一步帶）。

## 簽章金鑰

第一次用到時產生 RSA 2048，存在 `data/oidc-key.json`（0600，不進倉庫、不進發布包）。

- **刪掉這個檔案等於換金鑰**：快取過 JWKS 的接入方要重新拉一次，已簽發的 id\_token 全部驗不過。
- 多台機器共用金鑰需要共用 `data/`。
- 沒有 openssl 時 `jwks.json` 回傳空清單、`/oauth/token` 不發 `id_token`，其餘流程照常。

## 驗證 id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
// 用 kid 找到對應公鑰，驗證 RS256 簽名
// 再校驗 iss / aud / exp / nonce
```

**別只看 payload 不驗簽**：`id_token` 是 JWT，payload 是 base64，誰都能改。

## 使用者資訊

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

欄位按 scope 給：`openid` 給 `sub`；`profile` 給 `username` / `display_name` / `avatar`；`email` 給 `email` / `email_verified`； `gender` 給 `gender`；`birthdate` 給 `birthdate`（`YYYY-MM-DD`）。後兩項沒填時回傳 `null`，接入方可以據此清掉舊值。 `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` 可能是站內相對路徑**，拼上站點位址再用。
- **`sub` 是應用級的**，別用它跨應用識別同一個人。

|  | id\_token | userinfo |
| --- | --- | --- |
| 形式 | 一次性簽章令牌 | 每次要帶 Bearer 去調 |
| `picture` | 絕對位址 | `avatar` 是站內相對路徑 |
| claim 客製 | `oidc.claims` 鉤子 | `userinfo.claims` 鉤子 |

兩個鉤子不互通：`oidc.claims` 只影響 id\_token。

## 限流

| 端點 | 限制（按請求方 IP） |
| --- | --- |
| `/oauth/token` | 30 次 / 分鐘 |
| `/api/userinfo` | 60 次 / 分鐘 |
| `/api/token-info` | 30 次 / 分鐘 |

超了回 429，回應頭帶 `Retry-After`。**伺服器之間呼叫不要按每個使用者去換 token**，快取 access\_token 到過期。

## 錯誤

統一格式：

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | 常見原因 |
| --- | --- |
| `invalid_client` | client\_id / secret 錯，或認證方式不對 |
| `invalid_grant` | 碼過期、用過、redirect\_uri 不一致 |
| `invalid_request` | 缺參數、`response_type` 不對 |
| `invalid_scope` | 申請了沒勾選的 scope |
| `rate_limited` | 觸發限流 |

`redirect_uri` 不一致是最常見的一類。除錯時把兩邊的位址各印一份逐字元比，注意結尾斜線、http/https、連接埠號。

## 測試

不用真帳號能驗一大半：

```bash
curl -s https://你的站點/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站點/oidc/jwks.json | python -m json.tool
```

結構對、`kid` 和公鑰對得上，簽章鏈路就是通的。真跑一次登入仍然要使用者點授權（可能還有兩步驗證）。

## 坑

- **反向代理只放行了 `/oauth/*`**：發現文件 404。
- **CF 快取了 `/.well-known/*`**：金鑰輪換後接入方還拿舊的。給這個路徑短快取。
- **`iss` 和 `base_url` 不一致**：換了網域沒改 `base_url`，所有接入方的 `iss` 校驗都會失敗。
- **私鑰檔案權限**：`data/oidc-key.json` 必須是 0600 且屬主是 `www`。
- **`redirect_uri` 多一個斜線**：授權碼換 token 時直接 `invalid_grant`。

## 檢查清單

- [ ] 發現文件 200，`issuer` 是正確位址
- [ ] `jwks.json` 有 `kid`
- [ ] nginx 放行了 `/.well-known/`
- [ ] `data/oidc-key.json` 在備份裡
- [ ] 校驗了 `state`
- [ ] 驗簽並校驗了 `iss` / `aud` / `exp` / `nonce`
- [ ] `sub` 當使用者主鍵，不是電子郵件
- [ ] 存了 `refresh_token` 並處理「舊的失效」
- [ ] 令牌快取到過期，不是每次請求都換一次
