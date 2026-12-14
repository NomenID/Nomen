<h1>公式プラグイン</h1>

リリースパッケージに同梱されるのはこの6つです: `pages`、`open-platform`、`geoip`、`totp-qr`、`search` と `api-code`。もう2つ（`quick-central-login` と `site-notice`）はパッケージに入っていないので、必要に応じて自分でインストールしてください。

各プラグインは**独立したリポジトリ、Apache-2.0**で、コアのリリースサイクルとは関係ありません。有効化の方法はすべて同じです: ディレクトリを `plugins/` に入れ、名前を `config/plugins.php` の `enabled` に 書きます。

| プラグイン | デフォルトで有効 | 機能 | 追加で必要なもの |
| --- | --- | --- | --- |
| [pages](pages.nomen) | はい | サイト内ドキュメント: サイト内に Markdown ページを書く | なし |
| [open-platform](open-platform.nomen) | はい | 開発者ポータル: 他の人が自分で OAuth アプリを作れる | なし |
| [geoip](geoip.nomen) | はい | IP から国 / 場所を調べる | **geoip2 と mmdb を自分でインストールする必要があります** |
| [totp-qr](totp-qr.nomen) | はい | ブラウザで2段階認証の QR コードを描く | なし |
| [search](search.nomen) | **いいえ** | サイト内検索 | 外部エンジンは任意 |
| [api-code](../api-code.nomen) | **いいえ** | 識別子のバインド + HTTP エンドポイントで認証コードログイン | コードを送ることができる HTTP エンドポイント |
| [quick-central-login](quick-central-login.nomen) | 同梱なし | ファーストパーティアプリの確認なしログイン | コア ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | 同梱なし | ログインページの通知バー | コア ≥ 1.5.0 |

## 同梱されていないものをインストールする

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

その後 `enabled` に書き、実行します:

```bash
php bin/nomen plugins list      # 「有効」であることを確認（「有効だが読み込み失敗」ではない）
```

## トラブルシューティングの一般的な3ステップ

1. `php bin/nomen plugins list` — 読み込まれたか、どの条件でスキップされたか（バージョン / PHP 拡張）。
1. `error_log` を確認。プラグインの読み込みに失敗すると原因が1行書かれます。
1. そのプラグインのページを見る: マニフェストの `mounts` のパス、`specialPages` の slug。

スキップされる最も多い原因は `requires.Nomen` を満していないことです。コアのアップグレード後にプラグインが突然「反応しない」場合は、 まずこれを確認してください。
