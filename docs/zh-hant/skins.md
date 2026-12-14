<h1>皮膚</h1>

皮膚決定站點長什麼樣，不碰路由、不碰資料。一個皮膚是 `skins/<slug>/` 目錄加一份 `skin.json`。

## 啟用與選擇

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`：未登入訪客看到的，`DEFAULT_SKIN` 環境變數優先。
- `enabled`：使用者能在設定頁裡選的。整個鍵不寫表示不限制。
- `default` 指向不存在的皮膚時，自動落到清單裡第一個可用的。
- 使用者選擇優先：帳號設定 → cookie `nomen_skin` → 站點預設。

## 三個佈局必須都在

| 佈局 | 用在哪 |
| --- | --- |
| `default` | 所有直出頁面 |
| `app` | 登入後的應用區（Vue 外殼） |
| `admin-app` | 後台（Vue 外殼） |

**核心沒有佈局兜底**：缺一個只會回退到預設皮膚的同名佈局；如果這個皮膚自己就是預設皮膚，那個頁面直接 500。

## 官方皮膚

| 皮膚 | 定位 | 安裝 |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | 預設：星野背景、卡片式認證頁 | 隨包 |
| [nomen-ssr](skins/nomen-ssr.nomen) | 輕量：無星圖、文字優先、窄欄 | 手動安裝 |

`nomen-ssr` 從 2026-11-25 起不再隨發布包分發，需要的話手動 clone 到 `skins/nomen-ssr/`。

它們都用核心的 `public/css/style.css`，皮膚本身不帶樣式表——改配色靠 CSS 變數。

## 自己寫

從骨架開始：[https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| 主題 | 文件 |
| --- | --- |
| 目錄、安裝、第一次改動 | [寫一個皮膚](skin-dev/index.nomen) |
| 佈局的職責和必備呼叫 | [佈局](skin-dev/layouts.nomen) |
| 覆蓋模板的查找順序 | [模板覆蓋](skin-dev/templates.nomen) |
| CSS 變數、深淺色、RTL、`?v=` | [靜態資源](skin-dev/assets.nomen) |
| 發版與啟用規則 | [發布皮膚](skin-dev/release.nomen) |
