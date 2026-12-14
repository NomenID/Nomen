<h1>リバースプロキシとCDN</h1>

nginx + Cloudflare の背後に置くのが最も一般的なデプロイ構成です。このページは「必ずペアで設定すべき箇所」と「異常が出たときに確認する箇所」をまとめたものです。

## root は public を指す

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root は `public/` でなければなりません**。プロジェクトルートではありません。プロジェクトルートには `config/`、`docs/`、`data/` があり、誤って指定するとサイト全体のパスワードと設定が ダウンロードできてしまいます。

## Pretty URL

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- `try_files` がない場合：トップページしか開けず、`/login` はすべて 404 になります。
- `$uri/` がない場合：ディレクトリ型のアドレス（`/w/`）が 404 になります。
- 宝塔：サイト設定 → Pretty URL の欄に、この一節を貼り付けます。

Pretty URL を使わないサイトでは、`config/installed.php` の `app.pretty_urls` を `false` に設定し、`index.php?page=` を使用します。

## 必ず通す必要がある 2 つのパス

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**：多くのパネルの vhost には `location ~ .*\.(js|css)?$` が組み込まれており、PHP より先にディスク上で `/plugin-assets/xxx/portal.css` を探してしまい、見つからなければ 404 になります。症状は「ページは開けるが、プラグインのスタイルとスクリプトがすべて失われる」です。 `^~` の接頭辞マッチは正規表現より優先されるため、必ず PHP に到達します。

**`/.well-known/`**：OIDC のディスカバリードキュメントです。通していない場合の症状は「ディスカバリードキュメントが 404 になるが、他の OAuth エンドポイントは正常」——連携側は 最初のステップで詰まり、しかも OIDC を実装していないように見えます。

## 実際の IP

セッション、レート制限、ログイン保護はすべて IP 単位で計算されます。前面に CDN があると、PHP から見えるのはすべて CDN の IP になり、サイト全体が 1 つのレート制限バケットを共有しているのと同じことになります。

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare 网段，按官方列表补全
real_ip_header CF-Connecting-IP;
```

設定後、ログで 1 件確認し、訪問者の IP が記録されていることを確かめてください。**`X-Forwarded-For` の最初のセグメントは信頼しないでください**。これはクライアントが自由に書けるもので、 Cloudflare は実際の IP を `CF-Connecting-IP` に入れます。

レート制限の落とし穴：`login_ip_hard_limit` は毎分 20 回です。CDN が実際の IP を透過しない場合、同じオフィスの人が同時にログインするだけで発動します。

## キャッシュ

| 内容 | キャッシュすべきか |
| --- | --- |
| HTML ページ | キャッシュしない（動的、セッション状態を持つ） |
| `/css/*` `/js/*` `/assets/*` | キャッシュする、`?v=` でバージョンを変える |
| `/plugin-assets/*` | キャッシュする、バージョンはファイルの変更時刻 |
| `/.well-known/*` | 短いキャッシュ（5 分）で十分 |
| `/oauth/*` `/api/*` | 絶対にキャッシュしない |

Cloudflare はデフォルトで、拡張子が静的リソースに見えるレスポンスをキャッシュします。**あるアドレスがキャッシュされているか、それともオリジンに戻っているかを判断するには**：

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# 看 cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` はエラーではなく、今回はキャッシュを使わずにオリジンへ戻ったことを意味します；`DYNAMIC` は動的コンテンツなのでキャッシュされません。

**404 もキャッシュされます**（オリジンが 404 に `Cache-Control` を付けている場合）。修正後も古いアドレスが 404 のままなら、まず `cf-cache-status` を確認してください。 回避策は `?v=` を変えて URL を変えてしまうことです。

静的リソースに `Set-Cookie` が付いている場合（一部の WAF が付けます）、CF はキャッシュしません。これはパネルの WAF の動作であり、Nomen の問題ではありません。

## HTTPS

- 全サイトを HTTPS にし、HTTP は 301 でリダイレクトします。`base_url` には `https://` を設定します。
- `webauthn_origin` はブラウザのアドレスバーと一致させる必要があります。そうしないと生体認証の登録が失敗します（`SecurityError`）。
- OAuth の `redirect_uri` も https である必要があります（`localhost` を除く）。

## サブパスでのデプロイ

**推奨しません**が、動かすことはできます：

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

同時に `config/brand.php` の `base_url` に `/nomen` を含める必要があります。そうしないと、生成されるリンク、canonical、OAuth コールバックがすべて ルートパスを指してしまいます。多くの箇所で絶対パスを組み立てているため、サブパスでは漏れる場所が発生しやすくなります；サブドメインにできるならサブドメインにしましょう。

## ファイル権限

```bash
chown -R www:www /www/wwwroot/<站点>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

書き込みが必要なディレクトリ：`data/`、`public/assets/{avatars,recovery,develops}/`、`public/assets/skins/`。 リリースパッケージから展開されたファイルは 666 になっていることが多く、公開前に一律 644 に変更してください。

## パネルによるよくあるブロック

- **`.user.ini` が `chattr +i`** でロックされている場合：`rsync --delete` はエラー番号 23 を報告するので、デプロイ時には除外してください。
- **機密ファイル規則が末尾でブロックする**：`/license`、`/w/changelog` のようなアドレスが規則に該当し、ページにコンテンツはあるのにステータスコードが 404 になることがあります。 許可はサイトの extension conf に記述します。
- **パネルが vhost を書き換える**：パネルでサイト設定を変更した後、`grep` で上記のセクションがまだ残っているか確認してください。

## チェックリスト

- [ ] root が `public/` を指している
- [ ] `try_files` に `$uri/` が含まれている
- [ ] `/plugin-assets/` と `/.well-known/` が通る
- [ ] CDN が実際の IP を透過している
- [ ] HTML はキャッシュせず、静的リソースに `?v=` を付ける
- [ ] `base_url` / `webauthn_origin` が実際のアドレスと一致している
- [ ] ファイルの所有者が `www:www`、ファイル 644、ディレクトリ 755
