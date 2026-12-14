# 鉤子：請求與路由

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`docs-internal/docmeta/hooks.json` 和程式碼裡的 `Hooks::filter` / `Hooks::emit` 呼叫點

## 本組鉤子

| 鉤子 | 類型 | 參數 | 時機 |
|---|---|---|---|
| `request.before` | run | method, path | 路由比對之前（已去掉 base path，`?page=` 模式也已歸一）；回傳 `false` 表示外掛自己已經輸出回應，不再往下比對。適合維護頁面、IP 攔截、整站跳轉 |
| `route.not_found` | run | method, path | 沒有任何路由命中、統一 404 之前；回傳 `false` 表示外掛已處理（自訂固定連結、舊位址跳轉這類） |

## 觸發點

### request.before

- 類型：run
- 參數：method, path
- 時機：路由比對之前（已去掉 base path，`?page=` 模式也已歸一）；回傳 `false` 表示外掛自己已經輸出回應，不再往下比對。適合維護頁面、IP 攔截、整站跳轉
- 觸發點：
  - `src/Router.php` (run)

### route.not_found

- 類型：run
- 參數：method, path
- 時機：沒有任何路由命中、統一 404 之前；回傳 `false` 表示外掛已處理（自訂固定連結、舊位址跳轉這類）
- 觸發點：
  - `src/Router.php` (run)
