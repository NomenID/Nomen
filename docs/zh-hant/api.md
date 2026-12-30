<h1>站點 API</h1>

`/nomen-api` 是給程式讀資料的唯讀介面，參數照 MediaWiki 的習慣：`action=query` 加 `meta` / `list` / `titles`。 回傳的永遠是 JSON，形狀固定成 `{...}`，不跟請求標頭協商。 help 裡的說明、模組描述和錯誤訊息固定是英文，不隨站點語言變化。

## 基本用法

```bash
# 列出所有模塊
curl -s 'https://你的站點/nomen-api?action=help'

# 站點信息
curl -s 'https://你的站點/nomen-api?action=query&meta=siteinfo'

# 列出頁面
curl -s 'https://你的站點/nomen-api?action=query&list=allpages&limit=20'

# 取頁面內容
curl -s 'https://你的站點/nomen-api?action=query&titles=start&prop=content'
```

| 參數 | 說明 |
| --- | --- |
| `action` | `query` / `help` / 外掛註冊的 action；不傳等於 `help` |
| `format` | 只支援 `json`（別的值 400） |
| `meta` | 站點級資訊模組 |
| `list` | 列表模組，支援 `limit` / `offset` |
| `titles` / `prop` | 依標題取欄位，多個用 `\|` 分隔 |

**陣列參數會被丟掉**（`?x[]=1` 這種），所有值按字串處理。

## 核心模組

| 模組 | 形狀 | 內容 |
| --- | --- | --- |
| `meta=siteinfo` | query | 站點名稱、位址、語言、版本、標誌 |
| `meta=version` | query | 程式版本（`product` / `version` / `url`） |
| `list=allpages` | query | 已發佈的 Pages 頁面（需要 Pages 外掛） |
| `list=search` | query | 搜尋已發佈的頁面（需要 Search 外掛） |
| `prop=info` | titles | 頁面中繼資料 |
| `prop=content` | titles | 頁面正文，附 `contentmodel`（`markdown` 或 `nomencode`） |
| `prop=revisions` | titles | 頁面歷史（需要 Pages 外掛） |

`allpages` / `info` / `content` / `revisions` 由 Pages 外掛註冊，`search` 由 Search 外掛註冊；沒裝對應外掛就沒有這些模組。 `meta=siteinfo` 的 `siprop` 認 `general` / `extensions` / `skins` / `rights`，`rights` 會一起給出 `groups`。

`allpages` 和 `info` 的每個頁面項目包含 `slug`、`title`、`summary`、`url`、`status`、`sort_order`、`created_at`、`updated_at`。`prop=revisions` 由新到舊回傳版本，帶 `content=1` 時附上每版正文和格式。頁面歷史是否公開跟著 Pages 的 `history` 設定走。

## 限流與權限

- **全站 120 次 / 分鐘 / IP**，超過 429 + `Retry-After`。
- 權限可以是 `public`（匿名）、`admin`（管理員工作階段，或管理員 OAuth Bearer 權杖），或一個能力名稱（如 `users.manage`，工作階段或 OAuth 權杖對應的帳號要持有這個能力）。
- 寫錯權限名的外掛模組會**直接 500**，不會預設放行。

## 總開關

後台「設定」裡的 `api.nomen_api`，預設開啟。關掉後整個 `/nomen-api` 回 404——包括外掛註冊的模組。

如果站點在用外部程式對接這個介面，關閉之前先確認。

## 錯誤

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | 含義 |
| --- | --- |
| `badvalue` | 參數不合法（比如 `format=xml`） |
| `missingparam` | 缺少必填參數 |
| `nosuchaction` | 沒有這個 action |
| `unknownmodule` | 沒有這個 meta / list / prop 模組 |
| `toomanyvalues` | 一次給的標題太多 |
| `ratelimited` | 觸發限流 |
| `api-disabled` | 總開關關著 |
| `permissiondenied` | 權限不夠 |
| `internalerror` | 外掛寫錯了權限名稱或存取層級 |

## 自己加模組

見 [外掛開發 / 站點 API](plugin-dev/api.nomen)。

## 在無偽靜態的站點上

位址變成：

```
/index.php?page=nomen-api&action=query&list=allpages
```

`page=nomen-api` 這一段是路由，後面的參數和正常模式一樣。

## 版本與發布源

這兩個是獨立於 `/nomen-api` 的小介面：

| 端點 | 說明 |
| --- | --- |
| `GET /api/version` | 本站實際在跑的版本（`product` / `version` / `url`） |
| `GET /official-api/releases/latest` | 官方發布源，由官方站的 `official` 外掛提供；普通站點預設沒有 |

發布源回傳：

```json
{
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` 新的在前，`support` 按次版本號列支援期。

`priority` 是 `security` / `critical` / `normal` / `feature`。自動更新的規則見 [自動更新](ops/auto-update.nomen)。

## 坑

- **`formatversion`**：回傳形狀固定是 `formatversion=2` 的風格（物件陣列），不認 `formatversion` 參數。
- **`continue`**：列表放不下時會帶 `continue`，用戶端拿它翻頁，別自己算 offset。
- **`titles` 一次給太多**：幾十個沒問題，上千個會逾時——分批。
- **`admin` 模組用 OAuth 令牌**：令牌必須是管理員帳號簽發的，一般使用者的令牌一樣 403。

## 檢查清單

- [ ] `action=help` 能列出模組
- [ ] 外部程式用的是 `/nomen-api` 而不是直接讀庫
- [ ] 限流夠不夠用（120 次/分鐘/IP）
- [ ] 關掉總開關之前溝通過
- [ ] 私有資料的模組都標了 `admin`
