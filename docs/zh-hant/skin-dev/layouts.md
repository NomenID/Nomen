<h1>佈局</h1>

佈局是頁面的外殼：`<html>`、head、頁頭、頁尾、腳本。核心模板只負責正文，`Response::view()` 把正文 渲染成字串塞進 `$content`，再 `require` 佈局。

三個佈局的職責不一樣，寫法也不一樣：

| 佈局 | 特點 |
| --- | --- |
| `default` | 完整的 PHP 輸出：頁頭導覽、頁尾、行動端抽屜、腳本都在這裡 |
| `app` | 只有掛載點和資源，介面外殼由前端元件渲染 |
| `admin-app` | 同上，後台用的 |

## default 佈局

骨架版本（`layouts/default.php`）的骨架結構：

```php
<?php $brand = \Nomen\Src\Brand::all(); ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="...">
    <title>...</title>
    <link rel="stylesheet" href="/css/style.css?v=k2f9xw6t">
    <?php foreach (\Nomen\Src\Plugins::styles() as $href): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($href) ?>">
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
</head>
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>

    <header>... 导航 ...</header>

    <main><?= $content ?></main>

    <?php \Nomen\Src\Footer::render('default'); ?>

    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <script src="/js/app.js?v=kbjnj594"></script>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
    <?= \Nomen\Src\Csrf::field() ?>
</body>
</html>
```

### 不能漏的四行

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` 負責輸出核心的 generator / 版本 / 皮膚 / 語言 meta，還有插件的 head 內容。漏了這些標籤就沒了。
- `body.start` / `body.end` 是插件加腳本、加浮層的位置。
- 第三個參數是佈局名（`default` / `app` / `admin`），插件靠它區分「我這條只在 app 佈局加」。

`Csrf::field()` 輸出一個全域的 CSRF 隱藏欄位，前端腳本靠它拿 token。**別省。**

### 有哪些變數

| 變數 | 說明 |
| --- | --- |
| `$content` | 頁面正文，必須輸出 |
| `$title` | 頁面標題，可能沒設 |
| `$extraCss` | 額外的樣式位址陣列，可能沒有 |
| `$extraJs` | 額外的腳本位址，可能沒有 |

`$title` 的拼法跟核心一致：

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### 導覽

導覽項由 `Nav::items($userId)` 給出，核心和插件都會往裡加，別在佈局裡寫死：

```php
<?php
$navUserId = \Nomen\Src\Session::get('user_id');
$navUserId = $navUserId ? (int)$navUserId : null;
$navItems = \Nomen\Src\Nav::items($navUserId);
?>
<?php foreach ($navItems as $item): ?>
    <a href="<?= htmlspecialchars($item['href']) ?>"><?= htmlspecialchars($item['label']) ?></a>
<?php endforeach; ?>
```

每項有 `key` / `href` / `label` / `icon`。`key` 用來做特殊處理（比如 `notifications` 加未讀數）。

### 頁尾

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

它會先找 `config/footer.php`（站長自己改的），沒有就用目前皮膚的 `partials/footer.php`。 所以**皮膚要帶一個 `partials/footer.php`**，否則站長沒配的時候頁尾是空的。

片段裡能用的變數：`$brand`、`$links`、`$layout`。

### 語言與 RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

RTL 語言要載入鏡像樣式：

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

語言選擇器只在允許切換時出現：

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### 行動端抽屜

`_mobile_menu` 是核心片段，皮膚可以覆蓋。用法：

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

不想要抽屜就整個不輸出；核心沒有別的地方依賴它。

### 主題切換

核心的 `app.js` 裡有 `toggleTheme()`，佈局裡加一個按鈕就能用：

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

首屏別閃：在 CSS 之前用內聯腳本設好 `data-theme`（骨架和官方皮膚都有這段，照抄即可）。

## app / admin-app 佈局

這兩個只輸出文件骨架和資源，介面由前端渲染：

```php
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'app') ?>
    <?= $content ?>
    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <?= \Nomen\Src\ViteAssets::entry('src/entries/app.js') ?>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'app') ?>
</body>
```

- `ViteAssets::entry()` 負責從建置產物裡找正確的雜湊檔名，別手寫 `/assets/dist/app-xxxx.js`。
- 後台那份換成 `src/entries/admin.js`，再把 `admin.css` 加進 head。
- 這兩個頁面**不要**輸出 PHP 頁頭頁尾，Vue 元件自己畫；重複的導覽會疊兩層。
- 加 `<meta name="robots" content="noindex">`，登入後的頁面不該被索引。

## 檢查清單

- [ ] 三個佈局都在
- [ ] 三個 `layout.*` 鉤子都呼叫了，第三個參數寫對
- [ ] `$content` 輸出了
- [ ] `Csrf::field()` 在 `</body>` 前
- [ ] `Footer::render()` 呼叫了，`partials/footer.php` 存在
- [ ] `Plugins::styles()` / `scripts()` 都遍歷輸出了（插件資源靠這個載入）
- [ ] RTL 樣式接上了
- [ ] 手機上導覽不會擠成一團
