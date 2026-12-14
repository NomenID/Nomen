<h1>ブランドと外観</h1>

サイト名、アイコン、著作権、法的リンク、フッター、ホームページはすべて、`config/brand.php` のデフォルト値と、管理画面「設定」の実際の値の2つの場所から来ます。 **レイアウトやテンプレートにハードコードしないでください**。そうしないと、サイト名を変えるたびに大量のファイルを編集することになります。

## brand.php の全キー

| キー | 環境変数 | 説明 |
| --- | --- | --- |
| `name` | `BRAND_NAME` | サイト名。タイトル、ヘッダー、フッター、メールの件名プレフィックスに使われます |
| `base_url` | `APP_URL` | 絶対アドレス（`https://example.com`、末尾にスラッシュなし） |
| `support_email` | `SUPPORT_EMAIL` | 公開用サポートメール、ページに表示されます |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | 管理チケット通知の受信者、上記とは別 |
| `session_name` | `SESSION_NAME` | セッション cookie の名前 |
| `logo` | `BRAND_LOGO` | サイトのロゴ。ヘッダー / favicon / フッターで使用。空なら同梱アイコンにフォールバック |
| `copyright` | `BRAND_COPYRIGHT` | フッターの著作権行。空なら表示しない |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | それぞれの環境変数 | ポリシーページ。空なら表示しない |
| `policies` | — | 最大3件のポリシー。`role` は `privacy` / `terms` / `other` |
| `additional_terms` | — | 追加規約。件数無制限で、別グループとして表示 |
| `legal_links` | — | 認証ページの法的声明リンクのリスト |
| `support_name` | `BRAND_SUPPORT_NAME` | サポートチーム名。空なら「サポートチーム」と書かれます |
| `footer_links` | — | フッターリンクの配列 |
| `powered_by` | — | フッターの `Powered by Nomen`。`false` でオフ |

## 著作権行にはリンクを載せられる

```php
'copyright' => '© 2026 [虚舟实验室](https://www.caellab.com)',
```

`[テキスト](リンク)` は `<a>` に変換され、残りはエスケープされます。対応しているのはこの1種類だけなので、HTML を混ぜないでください。

## 3種類の法的リンクの違い

| キー | 表示される場所 | 件数 |
| --- | --- | --- |
| `policies` | 登録ページのチェックボックス、フッター | 最大3件。`role` で用途が決まる |
| `additional_terms` | 別グループ | 無制限 |
| `legal_links` | ログインページ / 一時キーページの下部 | 無制限。空なら `privacy_url` の3件にフォールバック |

`policies` の `label` が空の場合、`privacy` / `terms` は辞書キーを使います（翻訳されます）。`other` は自分で label を書く必要があります。

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**管理画面で変更した内容が優先されます**。`brand.php` はあくまでデフォルト値です。

## ロゴ

2つの方法:

1. 管理画面「設定」からアップロード（135×135、上限 2MB、`public/assets/develops/` に配置）。
1. 直接アドレスを指定: `BRAND_LOGO=/assets/brand/icon.svg`。

サーバーに GD がないかディレクトリが書き込み不可の場合、アップロードは自動的に「リンクを入力」に変わります。**favicon もこの同じファイルを使います**ので、 正方形の SVG か PNG にするのが最適です。

## ホームページの3つのモード

管理画面「ホームページ」で選択:

| モード | レンダリング | 使う場面 |
| --- | --- | --- |
| デフォルト | `templates/home.php` | ほとんどのサイト |
| 指定した Pages ページ | `templates/home-page.php` | ホームページがドキュメント1枚の場合 |
| カスタムテンプレート | `templates/home-custom.php` + `config/home-*.php` | レイアウトを完全にカスタマイズしたい場合 |

カスタムテンプレートの例（`config/home-example.php`）:

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => '一段话说明这是干什么的',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

テンプレートファイルが返す配列の中で、`sections` は HTML 断片の配列です。**ここでの HTML はエスケープされません**ので、自分で管理できる文字列だけを書いてください。

## ホームページのタイトル / サブタイトル / ボタン

デフォルトのホームページではこれらは管理画面から読み取られ、空の場合は辞書のデフォルト値にフォールバックします:

| 設定項目 | 空の場合 |
| --- | --- |
| タイトル | サイト名 |
| サブタイトル | 「自由なアカウントの銀河」（言語ごとに翻訳） |
| メインボタン | 「ダウンロード」、`/w/download` を指す |
| サブボタン | 「デモ」、`/login` を指す |

下部のリンク行（ドキュメント / バージョン情報 / GitHub）は個別に非表示にでき、カスタムリンクも追加できます。

## フッター

すべて `Footer::render()` を通ります。まず `config/footer.php` を探し、なければ現在のスキンの `partials/footer.php` にフォールバックします。

```bash
cp config/footer.example.php config/footer.php
```

フラグメントでは `$brand` / `$links` / `$layout` が使えます。プラグインは `footer.links` でリンクを追加し、`footer.html` で最終的な HTML を変更します。

`config/footer.php` は **git に入りません**（サイト固有のものが含まれるため）。アップグレード時にも上書きされません。

## ブランドを使うその他の場所

`Brand` の値は次の場所でも使われます:

- メールの件名プレフィックス（`EmailTemplate::subjectPrefix()`）
- TOTP の issuer（認証アプリに表示される名前）
- WebAuthn の RP name（生体認証のダイアログに表示される名前）
- サイト内通知のタイトルプレフィックス

サイト名を変えるとこれらもすべて連動して変わるので、個別に編集する必要はありません。

## 落とし穴

- **`base_url` の末尾にスラッシュを付けた**: 組み立てたリンクが `//login` のようになり、OAuth コールバックも一致しなくなります。
- **管理画面でサイト名を変えてもメールは古い名前のまま**: メールのプレフィックスは同じブランド設定を読みます。`installed.php` の `app.name` を確認してください。
- **著作権行に HTML を書いた**: 対応しているのは `[テキスト](リンク)` だけです。`<br>` などはそのままテキストとして表示されます。
- **`powered_by` をオフにした後**: フッターにバージョンページへの入口がなくなり、素の HTML では `/special/version` へのリンクがなくなります。

## チェックリスト

- [ ] サイト名、`base_url`、サポートメールがすべて入力されている
- [ ] ロゴが正方形で、favicon が正常に表示される
- [ ] 法的リンクを開くとすべて実在のページが表示される
- [ ] ホームページの3つのモードをそれぞれ一度切り替えて確認した
- [ ] フッターの著作権行とリンクが正しい
- [ ] スマホで開いて確認した
