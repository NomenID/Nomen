<h1>外掛</h1>

外掛是 `plugins/<slug>/` 目錄加一份 `plugin.json`。裝外掛不改核心程式碼：目錄放進 `plugins/`， 名字寫進 `config/plugins.php` 的 `enabled`。

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## 狀態三態

| 狀態 | 意思 |
| --- | --- |
| 啟用 | 正常載入 |
| 未啟用 | 在 `plugins/` 裡但不在 `enabled` 裡 |
| 啟用但載入失敗 | 在 `enabled` 裡但被跳過了，上一行有原因（版本不滿足 / 缺 PHP 擴充 / 類別不可呼叫） |

載入失敗**不會讓站點報錯**，只在 `error_log` 裡記一行。外掛「突然沒反應」先看這個狀態。

## 隨包與獨立

- 隨包六個：`pages`、`open-platform`、`geoip`、`totp-qr`、`search`、`api-code`（`search` 和 `api-code` 裝好預設關閉）。
- 不隨包：`quick-central-login`、`site-notice`，自己 clone。
- 每個都是獨立倉庫、Apache-2.0，跟核心版本節奏無關。

清單見 [官方外掛](plugins/index.nomen)。

## 核心保持通用

Nomen 核心只放所有站點都會用到的東西。某個站特有的流程、頁面、登入方式、驗證元件，應該做成外掛， 而不是改核心——否則那個站每次升級都要維護一個分叉。第一方站點也按這個規矩來：核心是上游依賴， 站點定製放在 `plugins/` 裡。登入 / 註冊 / 兩步驟驗證頁的前端擴充點見 [前端插槽](plugin-dev/ui-slots.nomen)。

## 設定檔放哪

外掛設定在 `config/plugins/<slug>.json`，不在外掛目錄裡。升級外掛不會覆蓋站點管理員的設定。

```json
{"base_path": "/w"}
```

讀的時候合併到預設值上，檔案不存在就用預設值。後台「掛載點」改路徑時寫的就是這個檔案。

## 自己寫

從骨架開始：[https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| 主題 | 文件 |
| --- | --- |
| 目錄、清單、第一次改動 | [寫一個外掛](plugin-dev/index.nomen) |
| 清單每個欄位 | [清單欄位](plugin-dev/manifest.nomen) |
| 鉤子 | [鉤子](plugin-dev/hooks.nomen) |
| 頁面與路由 | [頁面與路由](plugin-dev/pages-and-routes.nomen) |
| 後台頁面 | [後台頁面](plugin-dev/admin-pages.nomen) |
| 模板與資源 | [模板與資源](plugin-dev/templates-and-assets.nomen) |
| 建表與命令 | [遷移與命令](plugin-dev/migrations.nomen) |
| 站點 API | [站點 API](plugin-dev/api.nomen) |
| 多語言 | [多語言](plugin-dev/i18n.nomen) |
| 發版 | [發布外掛](plugin-dev/release.nomen) |

鉤子的完整清單在 [鉤子參考](hooks/index.nomen)（那份是生成的，程式碼裡刪了鉤子而文件沒跟上時 CI 會報錯）。

## 別做的事

- **不要 ALTER 核心表**。核心表結構不是外掛 API，升級會變。
- **不要把 `vendor/` 塞進外掛目錄**。依賴裝到專案根目錄。
- **不要把金鑰、令牌寫進活動日誌或通知正文**。
- **外掛跑的是全權限 PHP**。只裝信得過的。
