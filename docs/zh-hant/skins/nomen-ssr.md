<h1>nomen-ssr（輕量皮膚）</h1>

沒有星圖、沒有卡片堆疊，文字優先、窄欄閱讀。首頁和文檔都由 PHP 直接輸出。

> **從 2026-11-25 起不再隨發布包分發。** 需要時手動安裝： `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`， 再把 `nomen-ssr` 加進 `config/skins.php` 的 `enabled`。 如果站點是從舊包升級上來的，升級會刪掉包裡帶的舊副本；還想用它就先裝好，並在 `config/autoupdate.php` 的 `protect` 裡加上 `skins/nomen-ssr`。

## 目錄

```
nomen-ssr/
├── skin.json
├── layouts/
│   ├── default.php        普通頁面：極簡頁頭、窄欄正文、樸素頁腳
│   ├── app.php            應用區（仍然要 Vue 外殼）
│   └── admin-app.php      後臺
├── partials/footer.php
├── templates/home.php     覆蓋核心首頁，改成文字優先的版式
└── i18n/
```

## 特點

- **`templates/home.php`** 覆蓋了核心默認首頁：標題、一段說明、幾個連結，沒有能力卡和按鈕組。
- **無星野背景**：不 `require` `_site_sky`，頁面底色就是 `--color-bg`。
- **窄欄**：`max-width` 收窄，行高放寬，適合長文。
- **仍然用核心 CSS**：不另寫一套樣式表，換它只是換佈局和首頁版式。

## 什麼時候選它

- 站點主要在寫文檔（配合 Pages 插件），訪客是來讀東西的。
- 伺服器弱、想少載入一點東西（它的佈局裡沒有多餘裝飾）。
- 不喜歡深色星空的觀感。

## 和默認皮膚的差別

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| 星野背景 | 有 | 無 |
| 首頁 | 核心默認首頁（標題 + 按鈕 + 區塊） | 覆蓋成文字優先版式 |
| 認證頁 | 居中卡片 | 同核心樣式，窄欄 |
| 頁腳 | 版權 + 連結 + Powered by | 同樣三樣，更樸素 |
| 前端產物 | 都要 | **都要**（應用區和後台是 Vue，這部分省不掉） |

**它並不是「無 JS」皮膚**：`/dashboard`、`/settings`、`/admin` 仍然是 Vue 單頁。它省掉的是首屏裝飾， 不是前端框架。

## 坑

- **覆蓋了 `home.php`**：站長在後台把首頁切成「Pages 頁面」或「自定義模板」時，這個覆蓋就不生效了。
- **窄欄 + 寬表格**：文檔裡的大表格會橫向溢出，Pages 的樣式已經在處理，自己寫模板時注意 `overflow-x: auto`。
- **別刪 `app.php`**：有人以為「SSR 皮膚不需要 Vue」把它刪了，結果 `/dashboard` 直接 500。

## 源碼

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr)（Apache-2.0）
