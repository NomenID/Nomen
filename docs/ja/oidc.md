<h1>OpenID Connect</h1>

Nomen は OAuth 2.0 と OpenID Connect の両方を提供します。連携側が得られるのは「このユーザーが誰か」であり、サイトの他のデータには一切触れません:

- 身元だけが必要で、自分で `/api/userinfo` を呼べるなら: OAuth 2.0 の認可コードフローを使います。
- 標準の OIDC クライアント: ディスカバリードキュメントを読み、`id_token` から直接身元を取り出します。もう一度 API を呼ぶ必要はありません。

**切り替えは不要**: PHP に openssl 拡張があれば常に利用可能です。openssl がない場合は通常の OAuth のみ提供され、`id_token` は発行されません。

## まずアプリを作成する

管理画面の「アプリ」セクションで作成するか、オープンプラットフォーム（`open-platform` をインストール済み）で開発者に自分で作成させます。記入するものは2つ:

| 項目 | 説明 |
| --- | --- |
| コールバックURL | 認可コードの送信先。**バイト単位で完全一致必須**。スラッシュが1つ多いだけでもダメ |
| scope | 申請を許可する scope にチェック |

作成が終わると `client_id` と `client_secret` が得られます。**secret は一度だけ表示されます**。失くしたら再設定しかありません。PKCE が必要なアプリは、アプリ側で「PKCE を強制」にチェックできます（`oauth_clients.pkce_required`）。

CaelLabID もその1つで、オープンプラットフォームは [https://id.caellab.com/open](https://id.caellab.com/open) にあります。他の Nomen インスタンスは例のドメインを自分のものに置き換えてください。

## scope とリスク

認可ページはリスクの階級ごとに並んでいます: 低リスクはデフォルトでチェック済み、中・高リスクはデフォルトで未チェックでユーザーが自分でチェックします。中または高リスクにチェックした場合、送信前に再度確認が出ます。

| scope | リスク | 与えられるもの |
| --- | --- | --- |
| `openid` | 低 | 必ず与えられ、`sub` のみ |
| `profile` | 低 | ユーザー名、表示名、アバター |
| `email` | 中 | 検証済みのメール |
| `gender` | 中 | 性別 |
| `birthdate` | 中 | 生年月日、`YYYY-MM-DD` |
| `country` | 中 | 国 / 地域 (`ISO 3166-1 alpha-2`) |
| `bot.keys` | 高 | ユーザーに代わって Bot キーを発行。キーはユーザーに代わって書き込み可能 |

階級は `config/app.php` の `scope_risks` で変更し、`low` / `medium` / `high` しか受け付けません。プラグインが追加する scope はリスク未宣言なら `high` 扱いです。変更後にディスカバリードキュメントの scope 一覧が追従しないのは、ここが抜けているからです。

`quick-central-login` をインストールしたサイトでは、ファーストパーティアプリは確認を丸ごとスキップします — 「このアプリはこのサイト自身のもの」という設計です。ユーザー側に残るヒントはコールバック内の `spicallogin` だけです。

## エンドポイント

| アドレス | 用途 |
| --- | --- |
| `/.well-known/openid-configuration` | ディスカバリードキュメント: エンドポイント、scope、署名アルゴリズム。標準クライアントは通常これだけを読みます |
| `/oidc/jwks.json` | `id_token` の署名公開鍵（RS256）、`kid` 付き |
| `/oauth/authorize` | 認可ページ（OAuth と OIDC で共用） |
| `/oauth/token` | 認可コードをトークンに交換、トークンを更新 |
| `/api/userinfo` | ユーザー情報を読む（Bearer） |
| `/api/token-info` | トークンが有効かを確認 |
| `/oauth/revoke` | トークンを取り消す |

ディスカバリードキュメントの `issuer` は `base_url` から取ります。連携側は `iss` をそれに照らして検証します。

**nginx は `/.well-known/` を通す必要があります**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

抜けている場合の症状は「ディスカバリードキュメントだけ 404、他のエンドポイントは正常」— OIDC 未実装と誤判定されやすいです。

## 認可コードフロー

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

ユーザーが確認すると、戻ってきます:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **`state` は必ず検証**。しないと CSRF です。
- **`spicallogin` は「クイックログイン」の印にすぎません**。値は比較しないでください（サイトごとに違います）。見かけたらヒントとして扱ってください。
- `code` は **10分** 有効で、一度使うと即失効します。

トークンに交換:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

`client_id` / `client_secret` をフォームに入れる方法もあり、どちらも対応しています。レスポンス:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## トークン

| 種類 | 有効期間 |
| --- | --- |
| 認可コード | 10分 |
| access\_token | 1時間 |
| refresh\_token | 180日。**一度更新すると旧トークンは即失効** |

トークンはハッシュでのみ保存されます。発行後はサイト自身も平文を取り出せません。取り消しは `POST /oauth/revoke`（`token` + 任意の `token_type_hint=access_token|refresh_token`）で、常に 200 を返します。 クライアント認証：`client_id` + `client_secret`（機密クライアント）、または `client_id` のみ（パブリッククライアント）、Basic 認証も可。

更新時、新しい `refresh_token` の有効期間は再び 180日から数えます。

## id\_token

`id_token` は RS256 で署名された JWT で、`kid` が JWKS に対応します。

| claim | いつ含まれるか | 説明 |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | 常に | `aud` は client\_id。`exp` は `access_token_ttl` に従う |
| `nonce` | 認可リクエストに `nonce` があった場合 | そのまま書き戻す。比較はクライアント側で |
| `preferred_username` / `name` / `picture` | scope に `profile` が含まれる場合 | `picture` は絶対アドレス |
| `email` / `email_verified` | scope に `email` が含まれる場合 |  |
| `gender` | scope に `gender` が含まれる場合 | 値は `config/genders.php` が決める |
| `birthdate` | scope に `birthdate` が含まれる場合 | `YYYY-MM-DD`。未入力ならこの claim は出ない |
| `country` | scope に `country` が含まれる場合 | `ISO 3166-1 alpha-2` |

**`sub` はアプリ単位**: 同じ人でもアプリが違えば `sub` は違い、`/api/userinfo` が返す値と同じです。アプリをまたいで関連付けるには別の手段が必要です。

トークン更新時は `id_token` も再発行されますが、`nonce` は書き戻されません（仕様が求めるのは認可コードの段階だけ）。

## 署名鍵

初回使用時に RSA 2048 が生成され、`data/oidc-key.json` に保存されます（0600、リポジトリにもリリースパッケージにも入りません）。

- **このファイルを消すと鍵を変えたことになります**: JWKS をキャッシュしていた連携側は取り直す必要があり、発行済みの id\_token はすべて検証に失敗します。
- 複数マシンで鍵を共有するには `data/` を共有する必要があります。
- openssl がない場合、`jwks.json` は空リストを返し、`/oauth/token` は `id_token` を発行しません。他の流れは通常どおりです。

## id\_token を検証する

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**payload だけ読んで署名を検証しないのはダメ**: `id_token` は JWT で、payload は base64 — 誰でも改変できます。

## ユーザー情報

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

フィールドは scope に応じて与えられます: `openid` は `sub`、`profile` は `username` / `display_name` / `avatar`、`email` は `email` / `email_verified`、 `gender` は `gender`、`birthdate` は `birthdate`（`YYYY-MM-DD`）。最後の2つが未入力の場合は `null` が返り、連携側はそれに基づいて古い値を消せます。 `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` はサイト内の相対パスの場合があります**。使う前にサイトのアドレスを前につなげてください。
- **`sub` はアプリ単位**。アプリをまたいで同一人物の識別に使わないでください。

|  | id\_token | userinfo |
| --- | --- | --- |
| 形式 | 使い捨ての署名済みトークン | 毎回 Bearer で呼ぶ必要がある |
| `picture` | 絶対アドレス | `avatar` はサイト内の相対パス |
| claim のカスタマイズ | `oidc.claims` フック | `userinfo.claims` フック |

2つのフックは互いに通じません: `oidc.claims` は id\_token にのみ影響します。

## レート制限

| エンドポイント | 制限（リクエスト元 IP ごと） |
| --- | --- |
| `/oauth/token` | 30回 / 分 |
| `/api/userinfo` | 60回 / 分 |
| `/api/token-info` | 30回 / 分 |

超過すると 429 が返り、レスポンスヘッダーに `Retry-After` が付きます。**サーバー間の呼び出しでユーザーごとにトークンを交換しないでください**。access\_token を期限までキャッシュしてください。

## エラー

統一形式:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | よくある原因 |
| --- | --- |
| `invalid_client` | client\_id / secret が違う、または認証方式が誤り |
| `invalid_grant` | コード期限切れ、使用済み、または redirect\_uri 不一致 |
| `invalid_request` | パラメータ不足、または `response_type` が誤り |
| `invalid_scope` | チェックしていない scope を申請した |
| `rate_limited` | レート制限に達した |

`redirect_uri` の不一致が最も多いケースです。デバッグ時は両方のアドレスを1つずつ出力して1文字ずつ比べ、末尾のスラッシュ、http/https、ポート番号に注意してください。

## テスト

本物のアカウントなしで大半を確認できます:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

構造が正しく、`kid` と公開鍵が一致すれば、署名の連鎖は通っています。実際にログインするには、それでもユーザーの認可承認が必要です（二段階検証が加わることもあります）。

## 落とし穴

- **リバースプロキシが `/oauth/*` しか通していない**: ディスカバリードキュメントが 404。
- **Cloudflare が `/.well-known/*` をキャッシュしている**: 鍵をローテーションしても連携側はまだ古いのを受け取ります。このパスには短いキャッシュを。
- **`iss` と `base_url` が一致しない**: ドメインを変えたのに `base_url` を変えていないため、全連携側の `iss` 検証が失敗します。
- **秘密鍵ファイルの権限**: `data/oidc-key.json` は 0600 で、所有者は `www` でなければなりません。
- **`redirect_uri` にスラッシュが1つ多い**: 認可コードをトークンに交換する際、即 `invalid_grant` になります。

## チェックリスト

- [ ] ディスカバリードキュメントが 200 を返し、`issuer` が正しいアドレス
- [ ] `jwks.json` に `kid` がある
- [ ] nginx が `/.well-known/` を通している
- [ ] `data/oidc-key.json` がバックアップに入っている
- [ ] `state` を検証した
- [ ] 署名を検証し、`iss` / `aud` / `exp` / `nonce` を確認した
- [ ] `sub` をユーザーの主キーにしている（メールではない）
- [ ] `refresh_token` を保存し、「旧トークンの失効」に対応している
- [ ] トークンを期限までキャッシュし、リクエストごとに交換していない
