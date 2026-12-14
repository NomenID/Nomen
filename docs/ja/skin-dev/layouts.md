<h1>レイアウト</h1>

レイアウトはページの外殻です: `<html>`、head、ヘッダー、フッター、スクリプト。コアテンプレートは本文だけを担当し、`Response::view()` が本文を文字列にレンダリングして `$content` に入れ、その後 `require` でレイアウトを読み込みます。

3つのレイアウトは役割が違い、書き方も違います:

| レイアウト | 特徴 |
| --- | --- |
| `default` | 完全な PHP 出力: ヘッダーナビゲーション、フッター、モバイルドロワー、スクリプトがすべてここにあります |
| `app` | マウントポイントとリソースだけ。インターフェースの外殻はフロントエンドコンポーネントが描画します |
| `admin-app` | 同上、管理画面用です |

## default レイアウト

スケルトン版(`layouts/default.php`)の骨組み構造:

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

### 絶対に欠かせない4行

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` はコアの generator / version / skin / language の meta と、プラグインの head コンテンツを出力します。漏れるとこれらのタグが消えます。
- `body.start` / `body.end` はプラグインがスクリプトやオーバーレイを追加する場所です。
- 3番目の引数はレイアウト名(`default` / `app` / `admin`)です。プラグインはこれで「この行は app レイアウトにだけ追加する」と区別します。

`Csrf::field()` はグローバルな CSRF 隠しフィールドを出力します。フロントエンドのスクリプトはここから token を取得します。**省略しないでください。**

### どんな変数があるか

| 変数 | 説明 |
| --- | --- |
| `$content` | ページの本文。必ず出力します |
| `$title` | ページのタイトル。設定されていない場合もあります |
| `$extraCss` | 追加のスタイル URL の配列。ない場合もあります |
| `$extraJs` | 追加のスクリプト URL。ない場合もあります |

`$title` の組み立て方はコアと同じです:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### ナビゲーション

ナビゲーション項目は `Nav::items($userId)` が返します。コアもプラグインもここに追加するので、レイアウトにハードコードしないでください:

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

各項目には `key` / `href` / `label` / `icon` があります。`key` は特別な処理に使います(たとえば `notifications` に未読数を足すなど)。

### フッター

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

まず `config/footer.php`(サイト管理者が自分で変更したもの)を探し、なければ現在のスキンの `partials/footer.php` を使います。ですから**スキンには `partials/footer.php` を含めてください**。そうしないと、管理者が設定していない場合フッターは空になります。

フラグメント内で使える変数: `$brand`、`$links`、`$layout`。

### 言語と RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

RTL 言語はミラー用スタイルを読み込む必要があります:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

言語セレクターは切り替えが許可されているときだけ表示されます:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### モバイルドロワー

`_mobile_menu` はコアのフラグメントで、スキンが上書きできます。使い方:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

ドロワーが不要なら出力自体をやめます。コアの他の場所はこれに依存していません。

### テーマ切り替え

コアの `app.js` に `toggleTheme()` があるので、レイアウトにボタンを1つ追加すれば使えます:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

初期表示でちらつかせないように: CSS の前にインラインスクリプトで `data-theme` を設定します(スケルトンと公式スキンの両方にこの記述があるので、そのままコピーしてください)。

## app / admin-app レイアウト

この2つはドキュメントの骨組みとリソースだけを出力し、インターフェースはフロントエンドが描画します:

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

- `ViteAssets::entry()` がビルド成果物から正しいハッシュ付きファイル名を見つけます。`/assets/dist/app-xxxx.js` を手書きしないでください。
- 管理画面側は `src/entries/admin.js` に変え、`admin.css` を head に追加します。
- この2つのページでは**PHP のヘッダー/フッターを出力しないでください**。Vue コンポーネントが自分で描画します。ナビゲーションを重ねると2重になります。
- `<meta name="robots" content="noindex">` を追加します。ログイン後のページはインデックスされるべきではありません。

## チェックリスト

- [ ] 3つのレイアウトがすべてある
- [ ] 3つの `layout.*` フックがすべて呼ばれ、3番目の引数が正しい
- [ ] `$content` が出力されている
- [ ] `Csrf::field()` が `</body>` の前にある
- [ ] `Footer::render()` が呼ばれ、`partials/footer.php` が存在する
- [ ] `Plugins::styles()` / `scripts()` が両方ともループで出力されている(プラグインのリソースはこれで読み込まれる)
- [ ] RTL スタイルが接続されている
- [ ] スマホでナビゲーションが1か所に固まらない
