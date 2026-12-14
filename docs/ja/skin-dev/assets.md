<h1>静的リソース</h1>

スキンの CSS / JS はスキン自身の `assets/` ディレクトリに置き、コアの `/skin-assets/<slug>/` ルートから配信します。コンテンツハッシュ付き、キャッシュ 7 日間です。`public/assets/skins/` にファイルをコピーするのはやめてください。

コアの CSS は `public/css/` にあり、全スキンで共有されます。**スキンでコアのファイルを変更しないでください**。アップグレードで上書きされます。

## ファイルとして配置する

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

レイアウトでは `Skins::assetUrl()` で URL を生成します:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` はファイル内容の md5 の先頭 8 桁で、ファイルを変更すると自動で変わるので手書きは不要です。リソースはスキンがインストールされている場合（`skins/<slug>/skin.json` が存在する場合）にのみ配信されます。パストラバーサルとホワイトリスト外の拡張子は拒否されます。この機能には Nomen 1.14.3+ が必要です。

数十行程度の微調整ならレイアウトに直接インラインで書けますが、キャッシュされず、1 回変えるとページ全体が大きくなります。本格的なスキンでは上記の `assets/` を使ってください。

## CSS 変数

配色を変えるにはこれらの変数を上書きします。セレクタの中の色は変えないでください。コアの `public/css/style.css` に一式が定義されています（ダークがデフォルトで、 `[data-theme="light"]` 以下がライトです）。スキンは `:root` と `[data-theme="light"]` の 2 箇所を上書きすれば十分です:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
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

ライトテーマは `[data-theme="light"] { --color-bg: #ffffff; ... }` と書きます。**2 セットとも用意してください**。片方だけだと、テーマを切り替えたときに色の半分が追従しません。

コンポーネントでの使い方:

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

フォールバック値 `var(--color-bg-secondary, #161b22)` を付けるとより安定します。スキン側で定義を忘れても透明になりません。

## ダーク / ライト

- 色を 1 セットだけ書く = テーマは 1 つだけ対応。2 セット書くか、全部変数経由にしてください。
- テーマの最終値はレイアウトが `<html data-theme>` に書きます。ユーザー設定がなければシステムに従い、ユーザーが明るい / 暗いを固定することもできます。コンポーネントの CSS は `[data-theme="light"]` しか見ないので、自分で `prefers-color-scheme` を監視しないでください。サイト側のローカル設定と衝突します。
- 初回表示のちらつき防止: レイアウトで CSS の前にインラインスクリプトで `data-theme` を設定します（スケルトンにこの処理があります）。

## RTL

アラビア語、ヘブライ語、ペルシア語はミラーが必要です。コアには `public/css/rtl.css` があり、RTL 言語のときに読み込みます:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

スキン自身の CSS で `margin-left` / `padding-right` のような方向性プロパティは使わず `margin-inline-start`、 `padding-inline-end`、`text-align: start` を使ってください。方向性プロパティを使ったら `rtl.css` でもミラーし直す必要があり、漏れやすいです。

`<html dir="...">` はレイアウトが出力します（`I18n::dir()`）。`ltr` に固定しないでください。

## フォント

`--font` にはすでに中国語のフォールバック（`Noto Sans SC`）が入っています。スキンでフォントを変えたい場合:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

自前のフォントファイルは `assets/fonts/` に置き、CSS では相対パス `url("fonts/foo.woff2")` を使います。CSS は `/skin-assets/<slug>/skin.css` から配信されるので、相対パスはスキン自身の `assets/` 内に解決されます。`.woff2` を優先し、`.woff` をフォールバックに。 **外部フォント CDN は使わないでください**。地域によっては読み込めず、ページが一瞬ちらつきます。

## 画像

- スキンで使うアイコンは SVG を優先し、`assets/` に置きます。
- CSS では相対パス `url("images/foo.svg")` を使うか、PHP では `Skins::assetUrl($self, 'images/foo.svg')` で絶対 URL を生成します。
- 装飾用の画像には `alt=""` を付け、情報を持つ画像には `alt` を明記します。

## チェックリスト

- [ ] リソースは `Skins::assetUrl()` で生成し、`/assets/skins/` パスを手書きしていない
- [ ] ライトテーマでも確認した（ダークだけのテストではない）
- [ ] RTL 言語でも確認した
- [ ] スマホで開いて、横スクロールバーがない
- [ ] `public/css/` 内のファイルを一切変更していない
