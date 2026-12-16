<h1>寫一個外掛</h1>

外掛是一個目錄 `plugins/<slug>/`，裡面有 `plugin.json`。裝外掛不用改核心程式碼：放進 `plugins/`，用 `php bin/nomen plugins enable <slug>` 啟用（它會把目錄名寫進 `config/plugins.php` 的 `enabled`）。

這篇從骨架倉庫開始，一步一步改出一個能用的外掛。後面幾篇分別講清單、鉤子、頁面、後台、模板、前端插槽、 遷移、API 和多語言。

## 一、取得骨架

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

或者直接複製一份目錄。骨架裡已經有一個特殊頁、一個鉤子和一份樣式表：

```
example/
├── plugin.json            清單
├── src/Plugin.php         boot + 鉤子處理函數
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

啟用它：

```bash
php bin/nomen plugins enable example
```

這一步會跑外掛自己的遷移、調用清單裡的 `install` / `enable` 回呼，然後寫 `config/plugins.php`。 也可以直接改那個檔案的 `enabled` 陣列，效果一樣，只是跳過回呼。

前往 `/special/example`，能看到骨架自帶的那個小表格；登入頁上方會多一行提示。

```bash
php bin/nomen plugins list
```

會列出所有外掛和三態：`啟用` / `未啟用` / `啟用但載入失敗`。載入失敗的那行上面通常還有一行原因，比如 `需要 Nomen >=1.5.0，目前 1.3.10`。

## 二、請求進來時發生了什麼

1. `public/index.php` 調 `Plugins::boot()`。
1. 讀 `config/plugins.php` 的 `enabled`，按 `requires.plugins` 排好先後，再逐個讀 `plugins/<slug>/plugin.json`。
1. 校驗 `requires`（Nomen 版本、PHP 擴充、依賴的外掛）。不滿足就跳過，`error_log` 裡記一條，頁面上什麼都不顯示。
1. 註冊 `autoload` 的 PSR-4 前綴，掛 `hooks`、`provides`、`permissions`、`settings`、頁面、掛載點、`assets`、 `schedule`，最後才調 `boot`。
1. 核心路由註冊在外掛路由之後，所以外掛覆蓋不掉 `/login`、`/oauth/*` 這些入口。

`boot` 只跑一次，適合註冊路由、後台頁面、CLI 命令。**不要**在 `boot` 裡查資料庫、寄信、寫日誌——每個請求都會跑它。

## 三、第一次改動：換個 slug

骨架裡的 slug 是 `example`，換成你自己的名字（比如 `bookmarks`）要動四處：

| 位置 | 改什麼 |
| --- | --- |
| 目錄名 | `plugins/bookmarks/` |
| `plugin.json` | `name`、`description`，`autoload` 的前綴、`boot` 和鉤子裡的類別名稱 |
| `src/Plugin.php` | `namespace Nomen\Plugin\Bookmarks;` |
| `Assets` 的登記 | `Plugins::style('bookmarks', 'bookmarks.css')`，資源檔名一起改 |

命名空間前綴習慣是 `Nomen\Plugin\<首字母大寫的 slug>`，目錄是 `src/`。類別名稱和檔名要對上，PSR-4 才找得到。

## 四、改這一頁

`src/Plugin.php` 的 `renderStatus()` 回傳 HTML 字串，核心把它放進特殊頁外殼裡：

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<模板>', $資料)` 渲染 `templates/status.php` 並把結果當字串回傳。資料用關聯陣列傳， 模板裡直接當變數用（`extract()` 過的）。

模板裡所有輸出都要轉義，這是硬性要求：

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 五、改文案要改詞典

`t()` 的鍵是**英文原句**，不是一個短識別碼。`t('Bookmarks')` 在英文站原樣輸出，在中文站去 `i18n/zh-hans.json` 找 `"Bookmarks"` 對應的譯文；找不到就回退到英文原句。

所以新加一句文案要做兩件事：程式碼裡寫 `t('English sentence.')`，然後把這一句加到 `i18n/en.json`（鍵=值）和 `i18n/zh-hans.json`（鍵=中文譯文）。其餘語言缺了只會回退成英文，不會報錯。

## 六、除錯

- **白畫面 / 500**：看 PHP 錯誤日誌（`/www/wwwlogs/<網域>.error.log`，本地看 `php -S` 的輸出）。外掛載入失敗 不一定是致命錯誤，`plugins list` 裡會標示出來。
- **改了沒反應**：opcache 開著且關了時間戳校驗時要 reload PHP-FPM；純 PHP 檔案儲存後重新整理通常就生效。
- **路由 404**：`Plugins::route()` 只在 `boot` 裡有效；掛載點在 `plugin.json` 裡宣告了也要自己註冊路由。
- **鉤子沒跑**：先用 `php bin/nomen plugins list` 確認外掛是 `啟用`，再看清單裡 `hooks` 的類別名稱和方法名稱是否拼對。

## 七、別做的事

- **不要 ALTER 核心表。** 核心表結構不是外掛 API，升級時會變。要存資料就用外掛自己的表（見 [遷移與命令](migrations.nomen)）。
- **不要把 `vendor/` 塞進外掛目錄。** 依賴裝到專案根，外掛直接用自動載入。
- **不要把金鑰、Token、密碼寫進 `ActivityLog` 或通知內容。** 後台和 CSV 匯出都會把它們帶出來。
- **外掛跑的是全權限 PHP**，等於站點程式碼權限。只裝信得過的外掛。

## 接下來

| 想看什麼 | 去哪 |
| --- | --- |
| `plugin.json` 每個欄位 | [清單欄位](manifest.nomen) |
| 寫說明文字、註冊語法 | [NomenCode](../nomencode.nomen) |
| 掛鉤子改行為 | [鉤子](hooks.nomen) |
| 加頁面、加路由、加公開入口 | [頁面與路由](pages-and-routes.nomen) |
| 加後台頁面 | [後台頁面](admin-pages.nomen) |
| 往前端頁面裡掛 UI | [前端插槽](ui-slots.nomen) |
| 模板與靜態資源 | [模板與資源](templates-and-assets.nomen) |
| 建表、跑遷移、註冊命令 | [遷移與命令](migrations.nomen) |
| 啟用、停用、卸載、升級 | [生命週期](lifecycle.nomen) |
| 給 `/nomen-api` 加模組 | [站點 API](api.nomen) |
| 多語言 | [多語言](i18n.nomen) |
| 行動裝置狀態輪詢 | [行動裝置狀態與手機確認登入](mobile-status.nomen) |
| 發佈 | [發佈](release.nomen) |
