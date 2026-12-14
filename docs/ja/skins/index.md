<h1>公式スキン</h1>

すべて独立したリポジトリで、Apache-2.0 ライセンスです。`nomen-2026` はパッケージに同梱されます。`nomen-ssr` は 2026-11-25 から手動インストールに変更されました：

| スキン | 役割 | インストール |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | デフォルトスキン：星空の背景、カード型認証ページ | 同梱 |
| [nomen-ssr](nomen-ssr.nomen) | 軽量：星空なし、純粋な PHP 出力、狭い欄での読書 | 手動 |

`nomen-ssr` のインストール：`skins/nomen-ssr/` に clone し、`nomen-ssr` を `config/skins.php` の `enabled` に追加します。

## 有効化と切り替え

`config/skins.php`：

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`：ログインしていない訪問者に表示されるスキン。`DEFAULT_SKIN` 環境変数が優先されます。
- `enabled`：ユーザーが設定ページで選択できるスキン。キー全体を書かない場合は制限なし。
- `default` が存在しないスキンを指す場合、自動的にリスト内の最初に利用可能なものにフォールバックします。

ユーザーの選択はサイトのデフォルトより優先されます：アカウント設定 → cookie `nomen_skin` → サイトのデフォルト。したがって、デフォルトスキンを変更しても**既存ユーザーには影響しません**。

## 共通構造

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

スタイルはすべてコアの `public/css/style.css` を再利用します。スキン自体は CSS ファイルを持ちません — 配色の変更は CSS 変数で行い、スタイルシートの上書きでは行いません。

## 自分で作る

[スキンを作る](../skin-dev/index.nomen) とスケルトンリポジトリ [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton) を参照してください。
