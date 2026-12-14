# config/brand.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`config/brand.php`

與品牌相關的備用值：網站名稱、網址、支援信箱、圖示、頁尾版權、法律連結。安裝精靈和後台「設定」寫入的是 `installed.php` 和資料庫，這裡的字面值只是初始值；在後台改過的內容不會回頭覆蓋這裡。

共 18 項。

## 設定項目

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | 網站圖示：用於頁首、favicon 和頁尾。留空 = 內建的 Nomen 圖示。 |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | 社群分享預覽圖（og:image）。許多平台不接受 SVG，因此它與網站圖示分開。預設為內建的 1200x630 封面；設定自己的圖片，或留空以省略 og:image。 |
| `loading_logo` | — | false | 將網站圖示用作首次繪製時的載入標記。預設 false：一律使用內建的 Nomen 標記，讓更換網站圖示後載入動畫仍然容易辨識。 |
| `copyright` | `BRAND_COPYRIGHT` | '' | 頁尾版權列，由網站擁有者填寫。留空 = 隱藏。連結使用 [text](https://example.com) 格式。 |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | 公開的政策頁面和開發者指南；留空會隱藏對應的連結。 |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | 空陣列 | 網站政策，最多三項。role 為 privacy / terms / other，決定該項目在註冊核取方塊和政策連結中的用法；label 在 privacy / terms 時可以留空（使用字典鍵），但在 other 時必須填寫；url 留空會隱藏該項目。一旦使用過後台的設定頁面，資料庫便優先；這些只是預設值。 |
| `additional_terms` | — | 空陣列 | 其他條款：項目數量不限，以獨立群組呈現，不使用三個政策欄位。每個項目：['label' => ..., 'url' => ...] |
| `legal_links` | — | 空陣列 | 認證頁面（登入 / 臨時金鑰）上的法律連結，每個為 ['label' => ..., 'url' => ...]。標籤按原樣顯示；'Privacy Policy' 這類字典鍵會被翻譯。留空 = 依序改為使用 privacy_url / terms_url / developer_guidelines_url。 |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | 登入和復原頁面使用的支援團隊名稱；留空顯示 "Support team"。 |
| `footer_links` | — | 空陣列 | 頁尾連結，依需要新增：['label' => 'Privacy', 'url' => '/privacy'] 啟用 Pages 外掛後，Brand::footerLinks() 也會加入 docs 項目。 |
| `powered_by` | — | true | 頁尾署名。可選：關閉不影響任何授權（NOTICE 僅為建議性質）。啟用時會連結到 /special/version；沒有 JavaScript 時 href 會直接指向版本頁面。 |
