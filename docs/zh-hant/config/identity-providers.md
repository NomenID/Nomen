# config/identity-providers.php

> 本頁由 `code-scripts/docgen.php` 生成，改程式碼後重新生成即可；手改會被覆蓋。
>
> 來源：`config/identity-providers.php`

第三方登入的預設。後台「登入方式」裡可以逐欄位覆蓋，這張表只是新建提供方時的初始值；欄位名對應各家 userinfo 回傳的 JSON 鍵。

共 56 項。

## github

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | 按鈕上的圖示位址，留空回退成首字母 |
| `github.name` | — | GitHub | 顯示名稱 |
| `github.type` | — | oauth2 | 協定類型，目前只有 `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | 授權頁位址，瀏覽器跳過去的地方 |
| `github.token_url` | — | https://github.com/login/oauth/access_token | 換 token 的位址 |
| `github.userinfo_url` | — | https://api.github.com/user | 取使用者資料的位址 |
| `github.emails_url` | — | https://api.github.com/user/emails | 取電子郵件清單的位址，留空就不查 |
| `github.scopes` | — | read:user user:email | 請求的 scope，空格分隔 |
| `github.subject_field` | — | id | 使用者資料裡當唯一 ID 的欄位 |
| `github.email_field` | — | email | 電子郵件欄位 |
| `github.name_field` | — | name | 暱稱欄位 |
| `github.avatar_field` | — | avatar_url | 頭像欄位 |
| `github.email_verified_field` | — | '' | 「電子郵件是否已驗證」的欄位；留空表示信任對方回傳的電子郵件 |
| `github.token_auth` | — | post | 換 token 時憑證放哪：`post` 放表單，`basic` 放 Authorization 標頭 |

## google

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | 按鈕上的圖示位址，留空回退成首字母 |
| `google.name` | — | Google | 顯示名稱 |
| `google.type` | — | oidc | 協定類型，目前只有 `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | 授權頁位址，瀏覽器跳過去的地方 |
| `google.token_url` | — | https://oauth2.googleapis.com/token | 換 token 的位址 |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | 取使用者資料的位址 |
| `google.emails_url` | — | '' | 取電子郵件清單的位址，留空就不查 |
| `google.scopes` | — | openid profile email | 請求的 scope，空格分隔 |
| `google.subject_field` | — | sub | 使用者資料裡當唯一 ID 的欄位 |
| `google.email_field` | — | email | 電子郵件欄位 |
| `google.name_field` | — | name | 暱稱欄位 |
| `google.avatar_field` | — | picture | 頭像欄位 |
| `google.email_verified_field` | — | email_verified | 「電子郵件是否已驗證」的欄位；留空表示信任對方回傳的電子郵件 |
| `google.token_auth` | — | post | 換 token 時憑證放哪：`post` 放表單，`basic` 放 Authorization 標頭 |

## microsoft

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | 按鈕上的圖示位址，留空回退成首字母 |
| `microsoft.name` | — | Microsoft | 顯示名稱 |
| `microsoft.type` | — | oidc | 協定類型，目前只有 `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | 授權頁位址，瀏覽器跳過去的地方 |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | 換 token 的位址 |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | 取使用者資料的位址 |
| `microsoft.emails_url` | — | '' | 取電子郵件清單的位址，留空就不查 |
| `microsoft.scopes` | — | openid profile email | 請求的 scope，空格分隔 |
| `microsoft.subject_field` | — | sub | 使用者資料裡當唯一 ID 的欄位 |
| `microsoft.email_field` | — | email | 電子郵件欄位 |
| `microsoft.name_field` | — | name | 暱稱欄位 |
| `microsoft.avatar_field` | — | picture | 頭像欄位 |
| `microsoft.email_verified_field` | — | '' | 「電子郵件是否已驗證」的欄位；留空表示信任對方回傳的電子郵件 |
| `microsoft.token_auth` | — | post | 換 token 時憑證放哪：`post` 放表單，`basic` 放 Authorization 標頭 |

## caellabid

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | 按鈕上的圖示位址，留空回退成首字母 |
| `caellabid.name` | — | CaelLabID | 顯示名稱 |
| `caellabid.type` | — | oidc | 協定類型，目前只有 `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | 授權頁位址，瀏覽器跳過去的地方 |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | 換 token 的位址 |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | 取使用者資料的位址 |
| `caellabid.emails_url` | — | '' | 取電子郵件清單的位址，留空就不查 |
| `caellabid.scopes` | — | openid profile | 請求的 scope，空格分隔 |
| `caellabid.subject_field` | — | sub | 使用者資料裡當唯一 ID 的欄位 |
| `caellabid.email_field` | — | email | 電子郵件欄位 |
| `caellabid.name_field` | — | display_name | 暱稱欄位 |
| `caellabid.avatar_field` | — | avatar | 頭像欄位 |
| `caellabid.email_verified_field` | — | '' | 「電子郵件是否已驗證」的欄位；留空表示信任對方回傳的電子郵件 |
| `caellabid.token_auth` | — | post | 換 token 時憑證放哪：`post` 放表單，`basic` 放 Authorization 標頭 |
