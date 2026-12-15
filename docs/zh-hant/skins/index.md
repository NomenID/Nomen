<h1>官方皮膚</h1>

都是獨立倉庫、Apache-2.0。`nomen-2026` 隨套件分發；`nomen-ssr` 從 2026-11-25 起改為手動安裝：

| 皮膚 | 定位 | 安裝 |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | 預設皮膚：星野背景、卡片式認證頁 | 隨套件 |
| [nomen-ssr](nomen-ssr.nomen) | 輕量：無星圖、純 PHP 輸出、窄欄閱讀 | 手動安裝 |

`nomen-ssr` 安裝：clone 到 `skins/nomen-ssr/`，再把 `nomen-ssr` 加進 `config/skins.php` 的 `enabled`。

## 啟用與切換

`config/skins.php`：

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`：未登入訪客看到的皮膚，`DEFAULT_SKIN` 環境變數優先。
- `enabled`：使用者能在設定頁裡選的那些。整個鍵不寫表示不限制。
- `default` 指向不存在的皮膚時自動落到清單裡第一個可用的。

使用者的選擇優先於網站預設：帳號設定 → cookie `nomen_skin` → 網站預設。所以換預設皮膚**不影響既有使用者**。

## 共同結構

```
layouts/default.php     普通頁面
layouts/app.php         登錄後的應用區（Vue 外殼）
layouts/admin-app.php   後臺（Vue 外殼）
partials/footer.php     頁腳
i18n/                   皮膚特有詞條
```

樣式都複用核心的 `public/css/style.css`，皮膚本身不帶 CSS 檔案——改配色靠 CSS 變數，不靠覆蓋樣式表。

## 自己寫一個

見 [寫一個皮膚](../skin-dev/index.nomen) 和骨架倉庫 [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)。
