# config/brand.php

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成するだけでよく、手動での編集は上書きされます。
>
> ソース: `config/brand.php`

ブランド関連のフォールバック値: サイト名、アドレス、サポートメール、アイコン、フッターの著作権、法的リンク。インストーラーのウィザードと管理画面の「設定」は `installed.php` とデータベースに書き込みます。ここにあるリテラルは初期値にすぎず、管理画面で変更した値がここに書き戻されることはありません。

全 18 項目。

## 設定項目

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | サイトアイコン: ヘッダー、ファビコン、フッターで使用されます。空 = 同梱の Nomen アイコン。 |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | ソーシャルプレビュー画像 (og:image)。多くのプラットフォームは SVG を拒否するため、サイトアイコンとは別です。デフォルトは同梱の 1200x630 カバーです。独自の画像を設定するか、og:image を省略するには空のままにします。 |
| `loading_logo` | — | false | 最初の描画のローディングマークとしてサイトアイコンを使用します。デフォルト false: 常に同梱の Nomen マークを使用するため、サイトアイコンを置き換えてもローディングアニメーションが認識しやすいままになります。 |
| `copyright` | `BRAND_COPYRIGHT` | '' | フッターの著作権行で、サイト所有者が記入します。空 = 非表示。リンクは [text](https://example.com) の形式を使用します。 |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | 公開ポリシーページと開発者向けガイドライン。空の値は対応するリンクを非表示にします。 |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | 空の配列 | サイトのポリシー、最大 3 件。role は privacy / terms / other のいずれかで、アイテムが登録チェックボックスとポリシーリンクでどう使われるかを決めます。privacy / terms では label を空にできます (辞書キーが使われます) が、other では必須です。url が空だとアイテムは非表示になります。管理画面の設定ページが一度使われればデータベースが優先され、これらはデフォルト値です。 |
| `additional_terms` | — | 空の配列 | 追加の規約: アイテムは何件でも設定でき、3 つのポリシースロットを使わずに別グループとして表示されます。各アイテム: ['label' => ..., 'url' => ...] |
| `legal_links` | — | 空の配列 | 認証ページ (サインイン / 一時キー) の法的リンク。それぞれ ['label' => ..., 'url' => ...] です。ラベルは書かれたまま表示され、'Privacy Policy' などの辞書キーは翻訳されます。空 = この順で privacy_url / terms_url / developer_guidelines_url にフォールバックします。 |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | サインイン・復旧ページで使われるサポートチーム名。空 = "Support team"。 |
| `footer_links` | — | 空の配列 | フッターリンク。必要に応じて追加: ['label' => 'Privacy', 'url' => '/privacy'] Pages プラグインが有効な場合、Brand::footerLinks() はドキュメント項目も追加します。 |
| `powered_by` | — | true | フッターの帰属表示。任意です。無効にしてもライセンスには影響しません (NOTICE は参考情報です)。有効な場合 /special/version にリンクし、JS なしでは href が直接バージョンページを指します。 |
