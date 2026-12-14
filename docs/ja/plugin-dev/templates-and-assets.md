<h1>テンプレートとアセット</h1>

プラグインの HTML の行き先は2つしかありません：`templates/` 内の PHP ファイルか、処理関数内で直接文字列を組み立てるかです。**20行を超える HTML は組み立てないで**、 テンプレートに入れましょう。スキンからも上書きできます。

## テンプレート

```
plugins/example/
├── templates/
│   ├── status.php        パネルの本文
│   └── list.php          一覧ページ
├── layouts/
│   └── wide.php          プラグイン付属のレイアウト（任意）
└── assets/
    └── example.css
```

レンダリング：

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // サイトのデフォルトレイアウトを適用
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // プラグイン自身のレイアウトを適用
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // 断片だけ取得、レイアウトなし
```

`@` の後ろはプラグインの slug です。テンプレートで使える変数は第2引数の配列のキー（`extract()` 済み）なので：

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

ファイル冒頭の `@var` コメントは人間向けで必須ではありませんが、PHP エディタが補完に使うので書く価値があります。

**出力はすべてエスケープしましょう。** テンプレートは素の PHP で、自動エスケープの層はありません。`<?= $row['title'] ?>` は XSS です。

### スキンが上書きできる

検索順序（`Skins::template()`）：

1. 現在のスキン `skins/<skin>/templates/@example/list.php`
1. デフォルトスキン `skins/<skin>/templates/@example/list.php`
1. プラグイン自身 `plugins/example/templates/list.php`

プラグイン付属のレイアウトも同様で、スキンは `skins/<skin>/layouts/@example/wide.php` に置きます。つまりプラグインは内容を、スキンは見た目を担当し、 管理者がスキンを替えるとプラグインのページも追随して変わります。

### 共通断片をコピーしない

サイト内に既にある断片はコアが提供するものを使い、プラグイン内に写しを作らないでください：

```php
require \Nomen\Src\Skins::template('_lang_picker');          // 言語セレクタ
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // モバイル用ドロワー
```

`Skins::template()` はパスを返すので、`require` で読み込み、変数は現在のスコープから取ります。スキンはこれらの断片も上書きできます。

## 静的アセット

`plugins/example/assets/` に置き、コアが登録済みの `/plugin-assets/<slug>/<パス>` で配信されます。

マニフェストでの宣言を優先しましょう。レイアウトが自動で出力し、依存関係やどのページでのみ読み込むかも明記できます：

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

`when` はパスのワイルドカードで、空なら全サイトです。フィールドの詳細は [マニフェストのフィールド](manifest.md#assets) を参照。

実行時の値で何を読み込むか決める必要があるなら、`boot` で登録します：

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

2つの方法は統合され重複が除かれ、マニフェストで宣言したものが先に並びます。

アセットの URL を取得するには（テンプレートで `<img>` を手書きする場合）：

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` は `/plugin-assets/example/icon.svg?v=<内容ハッシュの先頭8文字>` を生成します——ファイルを変えれば URL も変わるので、`?v=` を手で書き換える必要はありません。

### 配信できるもの

| 種類 | 拡張子 |
| --- | --- |
| スタイル | css |
| スクリプト | js |
| 画像 | svg png jpg jpeg gif webp ico |
| フォント | woff woff2 ttf |
| データ | json |

その他の種類はすべて 404 です。`.php`、`.sql`、`.env` などは決して配信されず、パスも `assets/` の外へ出られません。

アセットのレスポンスには `Cache-Control: public, max-age=604800`（7日間）が付きます。**ファイルを変更してもバージョン番号が変わらないと**、CDN やブラウザが古いものを取得するかもしれません。 `assetUrl()` の mtime バージョン番号で解決できます。手書きの URL なら自分で `?v=<8文字のランダム>` を足してください。

### CSS はサイトの変数を使う

プラグインのスタイルはサイトのライト／ダークに追従させ、色を書き込まないでください：

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

`var()` の2番目の引数はフォールバック値で、スキンがその変数を定義していないときに使われます。変数の完全な一覧は [スキンの静的アセット](../skin-dev/assets.nomen) を参照。 ブランドカラーはアクセントに留め、面全体には敷かないでください。

## 他のコンポーネントに機能を足す

プラグインがページを出力せず、コアの何らかのコンポーネントに能力を追加するケースがあります。慣例は **グローバルオブジェクト + 能力の検出** で、コアが取得できなければフォールバックします：

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // コアはこの2つのフィールドで <svg> を描画する
    }
};
```

コア側：

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // プラグインが提供する能力を使う
} else {
    // フォールバック：テキストを表示して手動入力してもらう
}
```

既存の例は `totp-qr` プラグインです。ブラウザ内で二段階認証の QR コードを描画し、シークレットはサイトの外へ出ません。このプラグインがない場合、設定ページはシークレットのテキストだけを表示します。 こうしたプラグインを書くときは、**コアはあなたの存在を知らなくても動ける** ことを忘れないでください。プラグインがないだけで白画面にしないでください。

## チェックリスト

- [ ] テンプレート内のすべての `<?=` に `htmlspecialchars()` がある
- [ ] `@<slug>` がディレクトリ名と一致している
- [ ] アセットはすべて `Plugins::style()` / `script()` で登録し、テンプレートに `<link>` を手書きしていない
- [ ] 色は CSS 変数を使い、ライトとダークの両方で試した
- [ ] スマホで開いて確認した（プラグインの一覧ページは横にはみ出しやすい）
