<h1>品牌與外觀</h1>

站台名、圖示、版權、法律連結、頁尾、首頁，都來自兩處：`config/brand.php` 的預設值，和後台「設定」裡的實際值。 **不要在版面和模板裡寫死這些東西**，否則換站台名要改一堆檔案。

## brand.php 所有鍵

| 鍵 | 環境變數 | 說明 |
| --- | --- | --- |
| `name` | `BRAND_NAME` | 站台名。標題、頁首、頁尾、郵件主題前綴都用它 |
| `base_url` | `APP_URL` | 絕對位址（`https://example.com`，末尾不帶斜線） |
| `support_email` | `SUPPORT_EMAIL` | 對外支援信箱，顯示在頁面上 |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | 管理員工單提醒的收件人，和上面分開 |
| `session_name` | `SESSION_NAME` | 會話 cookie 名稱 |
| `logo` | `BRAND_LOGO` | 站台圖示，頁首 / favicon / 頁尾都用；留空用套件內圖示 |
| `copyright` | `BRAND_COPYRIGHT` | 頁尾版權行，留空不顯示 |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | 各自的環境變數 | 政策頁，留空不顯示 |
| `policies` | — | 最多三條政策，`role` 取 `privacy` / `terms` / `other` |
| `additional_terms` | — | 附加條款，不限條數，單獨一組展示 |
| `legal_links` | — | 驗證頁的法律聲明連結清單 |
| `support_name` | `BRAND_SUPPORT_NAME` | 支援團隊名，留空寫「支援團隊」 |
| `footer_links` | — | 頁尾連結陣列 |
| `powered_by` | — | 頁尾 `Powered by Nomen`，`false` 關掉 |

## 版權行可以帶連結

```php
'copyright' => '© 2026 [虛舟實驗室](https://www.caellab.com)',
```

`[文字](連結)` 會被渲染成 `<a>`，其餘部分轉義。只支援這一種語法，別塞 HTML。

## 三種法律連結的區別

| 鍵 | 出現在哪 | 條數 |
| --- | --- | --- |
| `policies` | 註冊頁勾選框、頁尾 | 最多 3 條，`role` 決定用途 |
| `additional_terms` | 單獨一組 | 不限 |
| `legal_links` | 登入頁 / 臨時金鑰頁底部 | 不限，留空回退到 `privacy_url` 那三條 |

`policies` 的 `label` 留空時，`privacy` / `terms` 用字典鍵（會翻譯），`other` 必須自己寫 label。

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**後台改過的以資料庫為準**，`brand.php` 只是預設值。

## 圖示

兩條路：

1. 後台「設定」上傳（135×135，2MB 上限，落在 `public/assets/develops/`）。
1. 直接給位址：`BRAND_LOGO=/assets/brand/icon.svg`。

伺服器缺 GD 或目錄不可寫時，上傳會自動降級成「填連結」。**favicon 用的也是這個檔案**， 所以它最好是方形的 SVG 或 PNG。

## 首頁三種模式

後台「首頁」裡選：

| 模式 | 渲染 | 什麼時候用 |
| --- | --- | --- |
| 預設 | `templates/home.php` | 大多數站台 |
| 指定 Pages 頁面 | `templates/home-page.php` | 首頁就是一篇文件 |
| 自訂模板 | `templates/home-custom.php` + `config/home-*.php` | 要完全自訂版式 |

自訂模板的例子（`config/home-example.php`）：

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => '一句話說明這是做什麼用的',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

模板檔案回傳的陣列裡，`sections` 是 HTML 片段陣列。**這裡的 HTML 不會被轉義**，所以只能寫自己控制的字串。

## 首頁的標題 / 副標題 / 按鈕

預設首頁的這幾樣從後台讀，留空時回退成字典裡的預設值：

| 設定項 | 留空時 |
| --- | --- |
| 標題 | 站台名 |
| 副標題 | 「自由的帳號星系」（按語言翻譯） |
| 主按鈕 | 「下載」，指向 `/w/download` |
| 次按鈕 | 「演示」，指向 `/login` |

底部那一行連結（文件 / 版本資訊 / GitHub）可以單獨隱藏，也能加自訂連結。

## 頁尾

統一走 `Footer::render()`：先找 `config/footer.php`，沒有就用目前皮膚的 `partials/footer.php`。

```bash
cp config/footer.example.php config/footer.php
```

片段裡能用 `$brand` / `$links` / `$layout`。外掛用 `footer.links` 加連結，`footer.html` 改最終 HTML。

`config/footer.php` **不進 git**（裡面有站台自己的東西），升級時也不會被覆蓋。

## 品牌前綴的其他地方

`Brand` 的取值還被這些地方用：

- 郵件主題前綴（`EmailTemplate::subjectPrefix()`）
- TOTP 的 issuer（驗證器裡顯示的名字）
- WebAuthn 的 RP name（生物辨識彈窗裡的名字）
- 站內通知的標題前綴

改站台名之後這些都跟著變，不用逐個改。

## 常見陷阱

- **`base_url` 末尾帶斜線**：拼出來的連結會變成 `//login`，OAuth 回呼也對不上。
- **後台改了站台名，郵件還是舊名字**：郵件前綴讀的是同一份品牌設定，檢查 `installed.php` 裡的 `app.name`。
- **版權行寫了 HTML**：只支援 `[文字](連結)`，`<br>` 之類會原樣顯示成文字。
- **`powered_by` 關掉之後**：頁尾不再有版本頁入口，純 HTML 裡就沒有通往 `/special/version` 的連結了。

## 檢查清單

- [ ] 站台名、`base_url`、支援信箱都填了
- [ ] 圖示是方形的，favicon 顯示正常
- [ ] 法律連結點開都是真頁面
- [ ] 首頁三種模式各切一次看過
- [ ] 頁尾版權行和連結對
- [ ] 手機上打開看過
