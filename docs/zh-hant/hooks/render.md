# 鉤子：頁面渲染與導覽

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`docs-internal/docmeta/hooks.json` 和程式碼裡的 `Hooks::filter` / `Hooks::emit` 呼叫點

## 本組鉤子

| 鉤子 | 類型 | 參數 | 時機 |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | 頁尾最終 HTML（config/footer.php 或佈景主題 partial 渲染完） |
| `footer.links` | filter | links, brand, layout | 頁尾連結陣列 |
| `layout.body.end` | filter | html, layout | 版面 `</body>` 前 |
| `layout.body.start` | filter | html, layout | 版面 `<body>` 後 |
| `layout.head` | filter | html, layout | 版面 `</head>` 前；回傳值原樣輸出（核心先在這裡給出 generator / 版本 / 佈景主題 / 語言 meta） |
| `meta.robots` | filter | directives, layout, path | head 裡的 robots meta 組裝時；回傳指令陣列（如 `['noindex']`），空陣列表示不輸出。後台版面預設 `noindex, nofollow`，外掛可按路徑放開或追加 `noarchive` 這類指令 |
| `meta.tags` | filter | tags, layout | 頁面 head 的 meta 組裝完；以 `og:` 開頭的按 `property` 輸出，其餘按 `name` |
| `nav.items` | filter | items, userId | 站台導覽組裝完（PHP 版面與 Vue 外殼共用） |
| `viewer.props` | filter | viewer, userId, user | SPA 的 viewer 資料組裝完 |

## 觸發點

### footer.html

- 類型：filter
- 參數：html, layout, brand, links
- 時機：頁尾最終 HTML（config/footer.php 或佈景主題 partial 渲染完）
- 觸發點：
  - `src/Footer.php`（filter）

### footer.links

- 類型：filter
- 參數：links, brand, layout
- 時機：頁尾連結陣列
- 觸發點：
  - `src/Footer.php`（filter）

### layout.body.end

- 類型：filter
- 參數：html, layout
- 時機：版面 `</body>` 前
- 觸發點：佈景主題版面那邊觸發，原始碼在它自己的倉庫裡

### layout.body.start

- 類型：filter
- 參數：html, layout
- 時機：版面 `<body>` 後
- 觸發點：佈景主題版面那邊觸發，原始碼在它自己的倉庫裡

### layout.head

- 類型：filter
- 參數：html, layout
- 時機：版面 `</head>` 前；回傳值原樣輸出（核心先在這裡給出 generator / 版本 / 佈景主題 / 語言 meta）
- 觸發點：佈景主題版面那邊觸發，原始碼在它自己的倉庫裡

### meta.robots

- 類型：filter
- 參數：directives, layout, path
- 時機：head 裡的 robots meta 組裝時；回傳指令陣列（如 `['noindex']`），空陣列表示不輸出。後台版面預設 `noindex, nofollow`，外掛可按路徑放開或追加 `noarchive` 這類指令
- 觸發點：
  - `src/Meta.php`（filter）

### meta.tags

- 類型：filter
- 參數：tags, layout
- 時機：頁面 head 的 meta 組裝完；以 `og:` 開頭的按 `property` 輸出，其餘按 `name`
- 觸發點：
  - `src/Meta.php`（filter）

### nav.items

- 類型：filter
- 參數：items, userId
- 時機：站台導覽組裝完（PHP 版面與 Vue 外殼共用）
- 觸發點：
  - `src/Nav.php`（filter）

### viewer.props

- 類型：filter
- 參數：viewer, userId, user
- 時機：SPA 的 viewer 資料組裝完
- 觸發點：
  - `src/AppData.php`（filter）
