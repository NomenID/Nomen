<h1>API 發碼登入</h1>

API 發碼登入是隨包外掛（`plugins/api-code/`），**預設不啟用**。它註冊一種新的登入方式：使用者綁定一個 識別碼（手機號碼、電子郵件或任何你的 API 能送達的東西），登入時網站把驗證碼透過你設定的 HTTP 介面發送出去， 輸碼即登入。簡訊閘道、API 發信服務、自建 webhook 都能接。

## 啟用

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

外掛裝了但沒設定發送端點時，登入頁**不會出現**這種方式，只佔用一個 `/api-code` 頁面。設定寫在 `config/plugins/api-code.json`：

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "你的密鑰" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "短信驗證碼",
    "base_path": "/api-code"
}
```

| 鍵 | 說明 |
| --- | --- |
| `url` | **必填**。非空才會在登入頁出現這種方式；清空即關閉 |
| `method` | `POST`（預設）或 `GET`。GET 模式下自己把 `{{identifier}}` / `{{code}}` 放進 URL，數值會做 URL 編碼 |
| `headers` | 原樣發送；密鑰寫在這裡，別提交進儲存庫 |
| `body` | POST 內文模板，`{{identifier}}` 和 `{{code}}` 原樣替換；Content-Type 由你在 headers 裡宣告 |
| `timeout` | 秒，1–15，預設 5 |
| `label` | 登入頁顯示的名稱，預設取用辭典的「API 驗證碼」 |
| `base_path` | 外掛頁面位址，預設 `/api-code`，後台「接入點」也能改 |

介面回 2xx 算發送成功，外掛不解析閘道的回應內文。**帶請求簽章的雲端廠商 API**（阿里雲、騰訊雲簡訊這類 HMAC 簽章）不適合這個通用模板——幫它們包一層你自己的轉發服務即可。

## 綁定

使用者登入後造訪 `/api-code`：新增識別碼 → 收碼確認 → 綁定成功。綁定本身也要過一次驗證碼， 所以只有真的能送達的識別碼才會被綁上。每個帳號最多綁 5 個，第一個自動成為主要識別碼； 主要識別碼可更換，刪除後最早剩下的自動遞補。

一個識別碼全域唯一，只指向一個帳號，登入時不存在「選帳號」的歧義。

## 登入

登入頁出現「API 驗證碼」（或你設定的名稱）選項，進入後輸識別碼 → 收碼 → 輸碼 → 登入。 流程和信箱驗證碼登入一致：該走兩步驗證就走兩步驗證，未啟用帳號照樣進啟用頁。

## 安全行為

- 驗證碼只存雜湊，10 分鐘有效，輸錯 5 次作廢；重新傳送即替換舊碼。
- 發送限流：同一識別碼 60 秒一張，同一 IP 每小時 10 張（依賴 Redis，Redis 不可用時放行，與核心口徑一致）。
- 登入頁不區分「識別碼存在與否」，沒綁定的識別碼也走同一句「已發送」提示，避免帳號列舉。
- 發送失敗只寫日誌，介面不暴露閘道狀態。

## License

Apache-2.0，見外掛儲存庫的 [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE)。
