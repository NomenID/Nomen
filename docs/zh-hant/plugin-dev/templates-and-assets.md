<h1>模板與資源</h1>

外掛的 HTML 只有兩條出路：`templates/` 裡的 PHP 檔案，或者在處理函式裡直接拼字串。**超過二十行的 HTML 就別拼了**， 放進模板，皮膚還能覆蓋它。

## 模板

```
plugins/example/
├── templates/
│   ├── status.php        面板正文
│   └── list.php          列表頁
├── layouts/
│   └── wide.php          插件自帶的佈局（可選）
└── assets/
    └── example.css
```

渲染：

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // 套站點默認佈局
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // 套插件自己的佈局
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // 只要片段，不要佈局
```

`@` 後面是外掛的 slug。模板裡能用的變數就是第二個參數陣列裡的鍵（會被 `extract()` 出來），所以：

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

檔案開頭那段 `@var` 註解是寫給人看的，不是必須的，但 PHP 編輯器靠它自動補全，值得寫。

**所有輸出都要跳脫。** 模板是純 PHP，沒有自動跳脫這一層，`<?= $row['title'] ?>` 就是 XSS。

### 皮膚能覆蓋

查找順序（`Skins::template()`）：

1. 目前皮膚 `skins/<skin>/templates/@example/list.php`
1. 預設皮膚 `skins/<skin>/templates/@example/list.php`
1. 外掛自己的 `plugins/example/templates/list.php`

外掛自帶佈局同理，皮膚放在 `skins/<skin>/layouts/@example/wide.php`。所以外掛管內容、皮膚管外觀， 站長換皮膚時外掛頁面跟著變。

### 共用片段別自己複製

站點裡現成的片段用核心提供的，別在外掛裡再抄一份：

```php
require \Nomen\Src\Skins::template('_lang_picker');          // 語言選擇器
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // 移動端抽屜
```

`Skins::template()` 回傳的是路徑，`require` 進去，變數從目前作用域拿。皮膚同樣能覆蓋這些片段。

## 靜態資源

放在 `plugins/example/assets/`，走核心已經註冊好的 `/plugin-assets/<slug>/<路徑>`。

優先在外掛清單（manifest）裡宣告，佈局會自動輸出，還能寫清楚依賴和只在哪些頁面載入：

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` 是路徑萬用字元，空著就是全站。欄位細節見[清單欄位](manifest.md#assets)。

需要依照執行時的值決定載入什麼，就在 `boot` 裡登記：

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

兩種方式會合併去重，清單裡宣告的排在前。

要取某個資源的網址（在模板裡手寫 `<img>` 時用）：

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` 會產生 `/plugin-assets/example/icon.svg?v=<內容雜湊前 8 位>`——改了檔案網址就跟著變，不用手工換 `?v=`。

### 能發什麼

| 類型 | 副檔名 |
| --- | --- |
| 樣式 | css |
| 腳本 | js |
| 圖片 | svg png jpg jpeg gif webp ico |
| 字型 | woff woff2 ttf |
| 資料 | json |

其它類型一律 404。`.php`、`.sql`、`.env` 這些永遠發不出去，路徑也不能跳出 `assets/`。

資源回應帶 `Cache-Control: public, max-age=604800`（7 天）。**改了檔案但版本號沒變時**，CDN 和瀏覽器可能還拿到舊的； `assetUrl()` 的 mtime 版本號能解決這個，手寫網址的話自己加 `?v=<8 位隨機>`。

### CSS 用站點的變數

外掛樣式要跟著站點的深淺色走，別寫死顏色：

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

`var()` 的第二個參數是後備值，皮膚沒定義這個變數時就用它。完整的變數表見 [皮膚的靜態資源](../skin-dev/assets.nomen)。 品牌色只做點綴，別整塊鋪。

## 幫別的元件補東西

有一種情況是外掛不輸出頁面，而是幫核心的某個元件補能力。約定是**全域物件 + 能力偵測**，核心拿不到就降級：

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // 核心拿這兩個字段畫 <svg>
    }
};
```

核心側：

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // 用插件給的能力
} else {
    // 降級：顯示文字讓用戶手動輸
}
```

現成的例子是 `totp-qr` 外掛：它在瀏覽器裡畫兩步驟驗證的 QR code，金鑰不會離開站點；沒裝這個外掛時設定頁只顯示金鑰文字。 寫這類外掛記得**核心不知道你的存在也能跑**，別讓缺了外掛就白屏。

## 檢查清單

- [ ] 模板裡的每個 `<?=` 都有 `htmlspecialchars()`
- [ ] `@<slug>` 和目錄名稱一致
- [ ] 資源都登記了 `Plugins::style()` / `script()`，沒在模板裡手寫 `<link>`
- [ ] 顏色走 CSS 變數，深淺色都試過
- [ ] 手機上打開看過（外掛的列表頁最容易水平溢出）
