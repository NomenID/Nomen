<h1>模板覆寫</h1>

皮膚調整版面的方式是**放一個同名檔案**。核心渲染 `login` 時先找皮膚目錄，找到就用你的，找不到才用核心的。

## 查詢順序

`Response::view('login', $data)`：

1. 目前皮膚的 `skins/<skin>/templates/login.php`
1. 預設皮膚的 `skins/<default>/templates/login.php`
1. 核心的 `templates/login.php`

外掛模板（`@<slug>/<name>`）多一層：

1. 目前皮膚 `skins/<skin>/templates/@example/list.php`
1. 預設皮膚 `skins/<default>/templates/@example/list.php`
1. 外掛自己的 `plugins/example/templates/list.php`

所以**外掛模板也能被皮膚統一外觀**——這是外掛和皮膚能分開維護的關鍵。

## 該覆寫哪些

| 想改 | 覆寫 | 說明 |
| --- | --- | --- |
| 登入頁排版 | `templates/login.php` | 表單欄位名稱、`action` 都不能改，改了登入就廢 |
| 註冊頁 | `templates/register.php` | 同上 |
| 首頁 | `templates/home.php` | 只是版型的話，標題和按鈕去後台「首頁」改更省事 |
| 特殊頁外殼 | `templates/special.php` | 版本頁、許可頁都用它 |
| 帳號恢復的四個頁面 | `templates/recovery*.php` | 四個是一組，改一個就一起改 |

每個模板能用哪些變數，看 [模板參考](../templates/index.nomen)——那份是從所有 `Response::view()` 呼叫點產生的，比手寫清單可靠。

## 變數是呼叫方給的

模板裡的變數來自 `Response::view('login', [...])` 那個陣列，皮膚不能憑空多要一個。想讓模板多一個變數，只能改核心程式碼——所以**覆寫模板時要照著原來的變數用**，別自己加。

一個實際例子（`templates/login.php` 的變數）：

```php
/**
 * @var string $error
 * @var bool $success
 * @var string $redirect_to
 * @var bool $requireCaptcha
 * @var array $failedMethods
 * @var array $methods
 */
```

調整版面時把這些變數都保留，只動 HTML 結構和 class。

## 頁面外殼和內容層次

佈局（`layouts/`）負責外殼，模板（`templates/`）負責正文。兩件事分開：

- 只改頁頭頁尾 → 動佈局
- 只改某一頁內部 → 動模板
- 改配色 → 動 CSS 變數（見 [靜態資源](assets.nomen)）

把整頁 HTML 都抄進模板、讓佈局只剩 `$content` 也能跑，但這樣一來核心更新佈局時（比如加了一個新的 meta）你就落後了。**能只改佈局就別抄模板。**

## 首頁的三種模式

首頁不是固定一個模板，取決於後台「首頁」怎麼配：

| 模式 | 渲染 |
| --- | --- |
| 預設 | `templates/home.php` |
| 指定 Pages 頁面 | `templates/home-page.php`（正文來自頁面內容） |
| `config/home-*.php` | `templates/home-custom.php`（外殼，內容由那個檔案回傳） |

覆寫 `home.php` 只影響第一種模式。站長換了模式，你的覆寫就不生效了——這是預期行為，不是 bug。

## 皮膚自己的片段

皮膚可以有自己的 `partials/`，佈局裡直接 `require`：

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**不打算被覆寫的片段這樣寫沒問題**；如果這個片段也想讓「目前皮膚」被別的皮膚替換（比如你做了個皮膚家族），就放進 `templates/` 用 `Skins::template()` 取：

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

核心的兩個公共片段（`_lang_picker`、`_mobile_menu`）就是這種用法，皮膚可以覆寫，外掛也能重用。

## 別改核心檔案

`templates/` 和 `public/css/` 是核心的，皮膚改了下次升級就被覆寫。所有改動都放在皮膚目錄裡：

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 發出
```

## 檢查清單

- [ ] 覆寫的模板裡變數一個沒少
- [ ] 表單的 `method` / `action` / 欄位名稱 / CSRF 欄位都沒動
- [ ] 首頁三種模式各切一次看過
- [ ] 換回預設皮膚，網站仍然正常（說明覆寫沒有污染核心）
