<h1>行動裝置狀態與手機確認登入</h1>

行動裝置用戶端輪詢的狀態（例如等待確認的登入請求）統一由一個端點提供：`GET /api/mobile/status`。外掛透過 `mobile.status` 鉤子加入自己的區段。核心只定義外殼，不依賴任何外掛。

## 端點

| 端點 | 用途 |
| --- | --- |
| `GET /api/mobile/status` | 彙整行動裝置狀態；外掛依區段回傳 |
| `POST /api/mobile/device-token` | 應用程式伺服器用自己的 OAuth 存取權杖換取長效裝置令牌 |

`/api/mobile/status` 支援兩種驗證方式：

- `Authorization: Bearer <access token>`：OAuth 存取權杖或裝置令牌，必須帶有 `mobile.status` scope。
- 同源瀏覽器工作階段：供確認頁使用；只有請求中沒有 Bearer 令牌時才會檢查。

不接受 query 裡的 `access_token`。缺少令牌時回傳 401；有令牌但缺少 `mobile.status` 時回傳 403，並附上 `missing_scope: ["mobile.status"]`，讓用戶端據此重新授權。回應帶有 `Cache-Control: no-store`，並依令牌 / 工作階段限流，超過限制時回傳 429 並附上 `poll_after`。

## 回應

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` 的單位是秒。頂層是閒置時的建議值（預設 15）；區段有工作時可以要求較小的值（例如有待辦時給 1–2），用戶端取所有出現值的最小值。沒有待辦時外掛不輸出區段；沒有外掛掛上 `mobile.status` 時，仍會回傳 `ok` 與空的 `sections`。某個回呼拋出例外時只會缺少它自己的區段；整份回應超過 64 KB 時，會從最後面往前丟棄區段，並加上 `truncated: true`。

## Scope

核心的 scope 表中有 `mobile.status`（中等風險）。外掛用 `oauth.scopes` 註冊自己的 scope；讀取敏感資料的區段必須用自己的 scope 檢查 `context.scopes`，不能只靠基礎的 `mobile.status`——否則之後新裝外掛時，舊令牌會自動看到新資料。

## mobile.status 鉤子

一般 `Hooks::filter` 中只要一個回呼拋出例外就會中斷整條鏈；狀態彙整採用逐個回呼隔離的寫法，實作上等價於 `Hooks::filterIsolated('mobile.status', [], $context)`：

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` 包含 `user_id`、`scopes`（令牌已授予的 scope；工作階段驗證時是全部 scope）、`via`（`token` / `session`）、`client_id`、`user_agent`、`ip`。規則：

- 唯讀、無副作用、可序列化為 JSON；區段的鍵就是外掛 slug。
- 不要把寫入操作塞進狀態端點（確認 / 取消仍走外掛自己的 POST）。
- 狀態端點的整體結果不設跨請求快取。

## 裝置令牌

行動 App 登入後通常拿不到能直接呼叫 ID 的 OAuth 存取權杖。應用程式伺服器拿著自己的存取權杖，可以換一張帶指定 scope 的長效裝置令牌：

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

回傳 `token`（同樣放在 `Authorization: Bearer` 裡使用）、`token_type`、`expires_in`、`scope`。`scope` 不傳就沿用父令牌的全部範圍；請求的範圍只能是父令牌已經有的，缺少時回傳 403 + `missing_scope`。有效期由 `config/app.php` 的 `device_token_ttl` 控制（預設 30 天），與一般存取權杖存同一張表，照常可以撤銷。

## 輪詢紀律

- 只在前景輪詢；頁面隱藏或 App 進到背景就停止，回來時立即查詢一次。
- 閒置時依照頂層 `poll_after`（預設 15 秒），有待辦時依照區段給的值（通常 1–2 秒）。
- 429 時依 `poll_after` / `Retry-After` 退避；請求失敗時也要退避。
- 沒有推播；手機沒開頁面或 App 就收不到，電腦登入頁要保留掃碼等其他方式作為備援。

## 參考實作

隨附的 `device-login` 外掛是完整範例：電腦端 `/device-login/start` 填帳號並顯示兩位數字碼；手機端 `/device-login/confirm` 或 App 用帶 `mobile.status` + `device-login` scope 的令牌輪詢，並在 `POST /device-login/approve` / `deny` 確認或取消。
