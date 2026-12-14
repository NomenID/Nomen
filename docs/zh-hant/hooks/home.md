# 鉤子：首頁

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼重新產生即可；手動修改會被覆蓋。
>
> 來源：`docs-internal/docmeta/hooks.json` 和程式碼裡的 `Hooks::filter` / `Hooks::emit` 呼叫點

## 本組鉤子

| 鉤子 | 類型 | 參數 | 時機 |
|---|---|---|---|
| `homepage.links` | filter | links | 首頁底部連結組；追加條目帶 `by`（外掛顯示名）的話，後台「首頁」編輯器會標「由 X 託管」 |
| `homepage.sections` | filter | sections, home | 預設首頁正文區塊；外掛回傳 HTML 片段陣列 |

## 觸發點

### homepage.links

- 類型：filter
- 參數：links
- 時機：首頁底部連結組；追加條目帶 `by`（外掛顯示名）的話，後台「首頁」編輯器會標「由 X 託管」
- 觸發點：
  - `src/Homepage.php`（filter）

### homepage.sections

- 類型：filter
- 參數：sections, home
- 時機：預設首頁正文區塊；外掛回傳 HTML 片段陣列
- 觸發點：
  - `templates/home.php`（filter）
