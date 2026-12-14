<h1>Bot 金鑰</h1>

給腳本、CI 或 AI 工具使用的受限金鑰。金鑰只在本站簽發，資源站拿到金鑰後回本站驗證；本站不替資源站執行具體操作。

這是一個可選功能，預設關閉。開啟方式：在 `config/installed.php` 的 `features` 裡加入 `'botkeys' => true`，或設定 `FEATURE_BOTKEYS=1`。新安裝的站可以在安裝精靈的「擴充功能」一步勾選。

## 金鑰

- 格式 `clbk_` 加上 43 位隨機字串；只在建立時顯示一次，資料庫裡只存 SHA-256 雜湊。
- 每把金鑰屬於一個使用者，可以同時勾選多個平台（本站 / 生態系網站），每個平台各帶一組 scope 和可選的資源白名單。
- 有效期在簽發時定死，之後只能看不能改：按天數（預設 30 天，可選 1 / 7 / 30 / 90）、指定截止日期，或無限期（站台設定 `ttl.allow_never` 關掉就沒有這一項）。預設上限 90 天，`ttl.max_days` 最多能調到 365。
- 到期後自動撤銷：排程器每小時把到期的金鑰標成 `expired`；驗證介面本來就不認過期金鑰，這一步只是讓列表狀態顯示正確。
- 簽發後可以改名字、平台、權限、資源白名單和「完全存取」開關；已經撤銷或過期的只能改名字。
- 完全存取是金鑰自己的開關：打開後，這把金鑰範圍內的寫入操作直接執行，不再逐次審批（destructive 動作也一樣）。簽發和編輯時都要先讀完 5 秒的風險提示，倒數計時只在前端。
- 撤銷立即生效。撤銷或過期之後可以在頁面上「刪除」，刪掉的是金鑰那一行；活動日誌和審批記錄留著。
- 入口在 **設定 → Bot keys**（`/settings/bot`）。`/bot` 會跳到新位址，審批頁仍在 `/bot/approvals/{uid}`。

網頁簽發和管理需要 `features.botkeys` 打開；OAuth 應用要給使用者簽發金鑰，需要在自己的用戶端 scope 裡登記 `bot.keys`，並且在 `config/botkeys.php` 的 `clients` 裡對應到相應 audience（外掛程式也可以走 `bot.clients` 鉤子登記，見下面「擴充點」）。應用簽出來的金鑰只能留在它自己那個平台，使用者也沒辦法在頁面上把它改到別的平台。

`bot.keys` 在授權頁按**高風險**排：預設不勾，勾了提交前還要再確認一次。等級見 [OpenID Connect](oidc.nomen) 的「scope 與風險」。裝了快速登入外掛程式的站，第一方應用整頁跳過確認，使用者不會看到這條提示。

## 使用者怎麼用

打開 **設定 → Bot keys**，填名字，勾平台，在每個平台裡按「資源 → 級別」選權限（無 / 讀 / 寫，寫包含讀），需要的話再勾站台白名單，最後選有效期。要讓這把金鑰的寫入操作免審批，打開「允許完全存取」，讀完 5 秒提示再確認。金鑰只顯示一次。

每個平台的權限表下面固定有一行「由此 BotKey 建立的內容」，永遠勾選、不能取消。它只放寬這把金鑰能碰到的資源，不額外給權限：只選了讀，自己建的東西也只能讀；有寫權限時，自己建的東西不受站台白名單限制。

列表裡每把金鑰顯示狀態（生效 / 已過期 / 已撤銷）、平台、權限摘要、建立時間、到期時間和最後使用時間。生效中的可以編輯或撤銷；過期和已撤銷的可以刪除。

預設情況下，機器人呼叫寫入操作時不會直接執行：它拿到 `202` 和審批位址，使用者在 `/bot/approvals/{uid}` 看過摘要後批准，伺服器端才執行資料庫裡存的那份輸入，機器人再輪詢結果。金鑰開了完全存取就不再走這一步。

審批前要確認本人：開了 2FA 的，要求 10 分鐘內驗證過；沒開的，要求 10 分鐘內重新登入過。

## 本站的示範 scope

核心只內建一組「本站操作」，不包含任何第三方網站的業務：

| scope | 資源群組 | 級別 | 能做什麼 |
| --- | --- | --- | --- |
| `site.authorizations.read` | 已授權應用程式 | 讀 | 列出目前使用者授權過的應用程式 |
| `site.authorizations.revoke` | 已授權應用程式 | 寫 | 撤銷某個應用程式的授權和權杖 |
| `site.apps.read` | 開發者應用程式 | 讀 | 列出自己名下的開放平台應用程式 |
| `site.apps.write` | 開發者應用程式 | 寫 | 建立 / 修改 / 刪除自己名下的開放平台應用程式 |

寫入操作全部走審批：機器人呼叫 `POST /bot-api/v1/actions`，拿到 `202` 和審批位址；使用者批准後伺服器端執行資料庫裡存的那份輸入，機器人再輪詢 `GET /bot-api/v1/operations/{uid}`。

透過金鑰建立的開放平台應用會在 `oauth_clients.created_by_bot_key` 記下金鑰 uid；`apps.list` 的回傳裡 `owned_by_key` 標出哪幾個是這把金鑰自己建的。

## 擴充點

核心把「平台、權限、資源、審批」四件事都留了口子，外掛程式不用改核心程式碼：

| 鉤子 | 類型 | 用途 |
| --- | --- | --- |
| `bot.scopes` | filter | 追加生態系平台的 audience / scope，或改 label / risk / group |
| `bot.clients` | filter | 追加「OAuth 用戶端 → 可簽發平台」對應，不用改站台設定 |
| `bot.resources` | filter | 接管某個平台的資源列表；回傳 `null` 才走設定裡的 provider |
| `bot.resource.allowed` | filter | 驗證非 `sites` 的資源類型（專案 / 倉庫 / 頻道） |
| `bot.key.create` | filter | 建立前看 / 改 `plan`（名稱、平台、有效期、`full_access`），或拋例外拒絕 |
| `bot.action` | filter | 註冊、替換、移除本站動作 |
| `bot.action.approval` | filter | 決定某個動作這次要不要審批 |
| `bot.approval.ttl` | filter | 調整審批有效期（60–3600 秒） |
| `bot.verify` | filter | 資源站驗證回應回傳前改判 |

幾個約定：

- **資源列表**：`bot.resources` 的初始值是 `null`。外掛程式回傳陣列就由它接管（空陣列表示這個平台沒有可選資源，也不會再去請求 provider）；回傳 `null` 才走 `config/botkeys.php` 裡的 `provider`。外掛程式新加的平台只要在 `bot.scopes` 裡帶上 `resources.label`，簽發頁就會渲染這塊。
- **非 sites 資源**：`bot.resource.allowed` 拿到核心算出的布林值，可以放行也可以拒絕。資源站呼叫 `/bot-api/verify` 時仍然只需要傳一個 `resource` 字串，怎麼解釋由外掛程式和資源站約定。
- **建立前檢查**：`bot.key.create` 回傳的 `plan` 會被核心重新驗證——外掛程式不能藉它加不存在的 scope、給用戶端加別的平台，或把有效期拉到站台上限之外。
- **審批策略**：`BotActions::register()` 的第 6 個參數可以寫 `'always'` / `'never'` / 回呼。預設按風險走（讀直接執行，寫和 destructive 要審批）。`bot.action.approval` 是最後一道，回傳 `false` 會讓 destructive 動作也直接執行，接之前先想清楚。
- **完全存取**：金鑰開了 `full_access` 後，預設審批直接跳過（包括 destructive）；外掛程式仍可以用 `bot.action.approval` 回傳 `true` 把某個動作攔回審批。這個開關不會擴大金鑰的 scope，只是不再逐次問人。
- **事件保留**：排程器每小時按 `events.retention_days` 清 `bot_events`（預設 90 天，`0` 表示不清理）。

## 給資源站的設定

站台私有檔案 `config/botkeys.php`（升級不覆蓋）：

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- `scopes` 的鍵就是資源站認識的 scope；資源站那邊也有一份同樣的目錄，雙方以本站 `/bot-api/scopes?audience=...` 的回傳為準。
- `group` / `level` 是可選的：寫了就併進權限表的一行，`level` 取 `read` 或 `write`；不寫就每個 scope 單獨一行，是舊設定的排法。`own` 由核心自動加，不用在這裡宣告。
- `resources` 只有需要「按站台勾選」的 audience 才寫。`provider` 是資源站的唯讀列表介面，請求會帶 `X-Bot-Key`（值取 `provider_key_env` 指向的環境變數）。
- `clients` 決定哪個 OAuth 應用能給哪個 audience 簽發金鑰；沒登記的用戶端拿不到 `bot.keys`。

## 驗證介面

資源站用自己的 OAuth `client_id` / `client_secret` 做 Basic 認證：

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

回傳：

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` 和 `key.resources` 只含呼叫方那個平台的；`key.uid` 是資源站記錄「這東西是哪把金鑰建的」的依據，`can_manage_own` 就是 `own` 在不在裡面。金鑰無效 / 過期 / 撤銷回傳 `200` + `{"active": false}`；用戶端憑證錯誤回傳 `401`。`sub` 和 `id` 都是按呼叫方用戶端產生的 app-scoped 主體，和 `/api/userinfo` 的值一致。

## 資源站接入清單

1. 在 Nomen / ID 後台給資源站的 OAuth 用戶端加上 `bot.keys`。
1. 在 `config/botkeys.php` 的 `audiences` 定義 scope 目錄，`clients` 對應到 audience。
1. 資源站保存 `client_id` / `client_secret`，只放在伺服器端設定裡。
1. 每次請求先呼叫 `/bot-api/verify`，scope 和 resource 都帶上。
1. `user.sub` 對應到資源站的本地帳號；沒有本地帳號就提示使用者先登入一次。
1. 建資源時把 `key.uid` 存成建立者；判斷能不能改 / 刪時，`scope_ok` 之外再看一眼「是不是這把金鑰建的」。
1. 寫入操作落佇列，回傳 `202` + 審批位址；執行前再驗證一次 key 和 payload 雜湊。
1. 審批頁顯示操作摘要、來源 IP、key 前綴；批准前要求近期重新登入。
1. 記錄事件，但不要記錄原始金鑰。

## 排解

| 現象 | 先看 |
| --- | --- |
| `active:false` | 金鑰過期、被撤銷，或這個平台不在金鑰裡 |
| `scope_ok:false` | 請求的 scope 不在金鑰的該平台權限裡 |
| `resource_ok:false` | 資源不在簽發時勾選的白名單裡，也不是這把金鑰自己建的 |
| 401 | 資源站的 `client_id` / `client_secret` 不對 |
| 503 | 資源站連不上驗證介面，或自己的設定沒填全 |
| 使用者對不上 | 使用者沒在資源站登入過，或 `sub` 對應沒做 |
| 列表裡狀態不對 | 排程器沒跑：`php bin/nomen schedule run` 由 crontab 每分鐘呼叫一次 |

## 外掛程式鉤子

- `bot.scopes`：追加或修改 audience / scope。
- `bot.clients`：追加 OAuth 用戶端 → 平台的對應。
- `bot.resources`：接管簽發頁的資源列表；回傳 `null` 走 provider。
- `bot.resource.allowed`：驗證非 `sites` 的資源類型。
- `bot.key.create`：建立前驗證 / 收緊，可拋例外拒絕。
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`：簽發、編輯、撤銷、刪除之後。
- `bot.verify`：驗證回應回傳前，可以改判。
- `bot.action`：註冊或替換本站動作。
- `bot.action.approval`：決定這次動作要不要審批。
- `bot.approval.ttl`：調整審批有效期。
- `bot.approval.decide`：使用者批准 / 拒絕之後。
- `bot.event`：事件寫入之後。

## 安全邊界

- 原始金鑰只出現一次，日誌和活動記錄裡都不落原文。
- BotKey 不是 OAuth 權杖，`/api/userinfo`、改密碼、2FA、管理介面都不認它。
- 平台、權限和資源白名單在簽發後可以收緊；有效期不能延長，只能重新簽一把。
- 寫入操作全部審批，審批綁定輸入內容的 SHA-256 雜湊；批准後換內容無效。
- 建議每個 AI 工具一把獨立金鑰，按最小 scope 和最短有效期簽發，用完撤銷。
