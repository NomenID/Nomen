<h1>nomen-2026（預設皮膚）</h1>

星空背景 + 卡片式認證頁。預設皮膚，新裝站開箱就是這個。

## 目錄

```
nomen-2026/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：页头导航、星野背景、页脚、移动端抽屉
│   ├── app.php            应用区：只出挂载点 + Vite 入口
│   └── admin-app.php      后台：同上，换 admin 入口
├── partials/footer.php
├── templates/landing.php  落地页模板（覆盖核心同名模板）
└── i18n/
```

## 特點

- **星空背景**：`require Skins::template('_site_sky')` 引入核心片段，鋪在頁面底層。 不想要就覆蓋 `_site_sky` 成空檔案——這也是「皮膚能覆蓋公共片段」的範例。
- **深淺色**：`data-theme` 掛在 `<html>` 上，`style.css` 裡兩組變數。首屏有內嵌腳本防閃爍。
- **卡片式認證頁**：登入 / 註冊 / 兩步驗證都是置中卡片，樣式來自核心 CSS，皮膚只負責排版。
- **行動端抽屜**：`_mobile_menu` 片段，登入後帶通知角標。

## 使用者能看到什麼

- 首頁：標題 + 副標題 + 兩個按鈕 + 內文區塊（區塊來自 `homepage.sections` 鉤子）。
- 頁首：logo、導覽（`Nav::items()`）、語言選擇器（允許切換時）、主題切換、通知圖示。
- 頁尾：版權行（支援 `[文字](連結)`）、政策連結、`Powered by Nomen`。

## 自訂建議

| 想改 | 改哪 |
| --- | --- |
| 配色 | 覆蓋 CSS 變數 `:root` 和 `[data-theme="light"]` 兩處 |
| 首頁文案 / 按鈕 | 後台「首頁」，不用碰皮膚 |
| 去掉星空 | 覆蓋 `_site_sky` 範本 |
| 頁尾 | 複製 `config/footer.example.php` 成 `config/footer.php` |
| 頁首導覽項 | `nav.items` 鉤子，別改版面 |

## 坑

- **別把 `landing.php` 和 `home.php` 搞混**：前者是這個皮膚自帶的落地頁範本，後者是核心的預設首頁。 後台把首頁切成「預設模式」時用的是 `home.php`。
- **`app.php` / `admin-app.php` 不要加 PHP 頁首**：Vue 元件自己畫導覽，加了會疊兩層。
- **改完 CSS 記得換 `?v=`**：`style.css` 的版本號在版面裡寫死，改了檔案不換版本，瀏覽器和 CDN 還拿舊的。

## 原始碼

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026)（Apache-2.0）
