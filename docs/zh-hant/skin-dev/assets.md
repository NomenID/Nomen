<h1>靜態資源</h1>

皮膚的 CSS / JS 放在皮膚自己的 `assets/` 目錄，由核心的 `/skin-assets/<slug>/` 路由發出，帶內容雜湊和 7 天快取。不要再往 `public/assets/skins/` 複製檔案。

核心的 CSS 在 `public/css/`，所有皮膚共用。**皮膚不要改核心檔案**，升級會被覆蓋。

## 放成檔案

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

佈局裡用 `Skins::assetUrl()` 產生位址：

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` 是檔案內容的 md5 前 8 位，改檔案自動變，不用手寫。只有安裝了皮膚（`skins/<slug>/skin.json` 存在）才會發資源；路徑遍歷和非白名單後綴會被拒絕。這個能力需要 Nomen 1.14.3+。

數十行的微調也可以直接內嵌在佈局裡，但不能快取，改一次整頁變大；正式的皮膚用上面的 `assets/`。

## CSS 變數

皮膚改配色就覆蓋這些變數，別去改選擇器裡的顏色。核心 `public/css/style.css` 裡定義了一套（深色是預設， `[data-theme="light"]` 下面是淺色），皮膚覆蓋 `:root` 和 `[data-theme="light"]` 兩處就夠：

```css
:root {
    --color-bg: #0d1117;              /* 頁面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更淺一層 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的說明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按鈕 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

淺色主題寫 `[data-theme="light"] { --color-bg: #ffffff; ... }`，**兩套都要給**，否則使用者切換主題時會看到一半顏色沒跟上。

元件裡的用法：

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

加上備用值 `var(--color-bg-secondary, #161b22)` 更穩妥：皮膚自己漏掉定義時不會變成透明。

## 深色 / 淺色

- 只寫一套顏色 = 只支援一種主題。要嘛兩套都寫，要嘛全部走變數。
- 主題的最終值由佈局寫在 `<html data-theme>`：沒有使用者偏好時跟隨系統，使用者也可以固定亮 / 暗。元件 CSS 只認 `[data-theme="light"]`，不要自己監聽 `prefers-color-scheme`，否則會和網站的本地偏好衝突。
- 首屏防閃爍：佈局裡在 CSS 之前用內嵌腳本設定 `data-theme`（骨架裡有這段）。

## RTL

阿拉伯語、希伯來語、波斯語要鏡像。核心有 `public/css/rtl.css`，RTL 語言時載入：

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

皮膚自己的 CSS 裡別寫 `margin-left` / `padding-right` 這種方向性屬性，用 `margin-inline-start`、 `padding-inline-end`、`text-align: start`。寫了方向性屬性就得在 `rtl.css` 裡再鏡像一遍，容易漏。

`<html dir="...">` 由佈局輸出（`I18n::dir()`），別寫死成 `ltr`。

## 字型

`--font` 裡已經帶了中文回退（`Noto Sans SC`）。皮膚想換字型：

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

自帶字型檔案放 `assets/fonts/`，CSS 裡用相對路徑 `url("fonts/foo.woff2")`——CSS 是從 `/skin-assets/<slug>/skin.css` 發出的，相對路徑就落在皮膚自己的 `assets/` 裡。`.woff2` 優先，`.woff` 作備用。 **別引外部字型 CDN**，有些地區直接載入不出來，頁面會閃一下。

## 圖片

- 皮膚用到的圖示優先 SVG，放在 `assets/`。
- CSS 裡用相對路徑 `url("images/foo.svg")`，或 PHP 裡用 `Skins::assetUrl($self, 'images/foo.svg')` 產生絕對位址。
- 裝飾性圖片加 `alt=""`，有資訊的圖寫清 `alt`。

## 檢查清單

- [ ] 資源用 `Skins::assetUrl()` 產生，沒有手寫 `/assets/skins/` 路徑
- [ ] 淺色主題下看過一遍（不是只測深色）
- [ ] RTL 語言下看過一遍
- [ ] 手機上開過，沒有橫向捲動軸
- [ ] 沒有改動 `public/css/` 裡的任何檔案
