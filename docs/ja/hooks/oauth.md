# フック：OAuth と OIDC

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動での変更は上書きされます。
>
> 出典: `docs-internal/docmeta/hooks.json` とコード内の `Hooks::filter` / `Hooks::emit` 呼び出し箇所

## このグループのフック

| フック | タイプ | パラメータ | タイミング |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | 認可コードの発行後。`silent` は今回確認ページを経由していないことを示す（すでに認可済み、`prompt=none`、またはプラグインが高速経路を承認した場合） |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | 認可リクエストの判定段階。空でない文字列を返す = そのリクエストは確認なしで直接コードを発行し、コールバックに `spicallogin=<戻り値>` が付く（`null` を返すと通常の確認フロー）。すでに認可済みのアプリは直接リダイレクトされ、未認可のアプリは中間ページ（チェックマークのアニメーション + 自動送信）を経由する。これは製品戦略フックであり、確認をスキップするかどうかはプラグイン自身が判断する |
| `oauth.authorize.quick.settings` | filter | '', userId, client | プラグインがクイックログインを承認したがアプリがまだ認可されておらず、中間ページを描画する必要があるときに発火。先頭が / のサイト内パスを「クイックログインをどこで無効化できるか」のリンクとして返す。空文字を返すとリンクは表示されない（サイト内パスのみ受け付け、外部アドレスは無視される） |
| `oauth.scopes` | filter | scopes | 付与可能な OAuth scope の一覧を読み取るとき（認可ページ、アプリ登録、OIDC ディスカバリドキュメント）。プラグインは「scope => 説明」の形で自分のエントリを追加し、対応するデータは自分で `userinfo.claims` / `oidc.claims` に追加する必要がある |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | access token の発行後（`authorization_code` / `refresh_token`） |
| `oauth.token.revoked` | run | tokenTypeHint | 失効エンドポイントの処理完了後 |
| `oidc.claims` | filter | claims, user, scopes | id_token の claims の組み立て完了後。`/api/userinfo` はこのフックを通らない |
| `userinfo.claims` | filter | claims, user, scopes | `/api/userinfo` が claims を組み立てた後 |

## 発火箇所

### oauth.authorize.approved

- タイプ: run
- パラメータ: userId, clientId, scope, silent
- タイミング: 認可コードの発行後。`silent` は今回確認ページを経由していないことを示す（すでに認可済み、`prompt=none`、またはプラグインが高速経路を承認した場合）
- 発火箇所:
  - `controllers/OAuthController.php`（run、2 箇所）

### oauth.authorize.quick

- タイプ: filter
- パラメータ: null, userId, client, scopes
- タイミング: 認可リクエストの判定段階。空でない文字列を返す = そのリクエストは確認なしで直接コードを発行し、コールバックに `spicallogin=<戻り値>` が付く（`null` を返すと通常の確認フロー）。すでに認可済みのアプリは直接リダイレクトされ、未認可のアプリは中間ページ（チェックマークのアニメーション + 自動送信）を経由する。これは製品戦略フックであり、確認をスキップするかどうかはプラグイン自身が判断する
- 発火箇所:
  - `controllers/OAuthController.php`（filter）

### oauth.authorize.quick.settings

- タイプ: filter
- パラメータ: '', userId, client
- タイミング: プラグインがクイックログインを承認したがアプリがまだ認可されておらず、中間ページを描画する必要があるときに発火。先頭が / のサイト内パスを「クイックログインをどこで無効化できるか」のリンクとして返す。空文字を返すとリンクは表示されない（サイト内パスのみ受け付け、外部アドレスは無視される）
- 発火箇所:
  - `controllers/OAuthController.php`（filter）

### oauth.scopes

- タイプ: filter
- パラメータ: scopes
- タイミング: 付与可能な OAuth scope の一覧を読み取るとき（認可ページ、アプリ登録、OIDC ディスカバリドキュメント）。プラグインは「scope => 説明」の形で自分のエントリを追加し、対応するデータは自分で `userinfo.claims` / `oidc.claims` に追加する必要がある
- 発火箇所:
  - `src/OAuthClients.php`（filter）

### oauth.token.issued

- タイプ: run
- パラメータ: userId, clientId, scopes, grantType
- タイミング: access token の発行後（`authorization_code` / `refresh_token`）
- 発火箇所:
  - `controllers/OAuthController.php`（run、2 箇所）

### oauth.token.revoked

- タイプ: run
- パラメータ: tokenTypeHint
- タイミング: 失効エンドポイントの処理完了後
- 発火箇所:
  - `controllers/OAuthController.php`（run）

### oidc.claims

- タイプ: filter
- パラメータ: claims, user, scopes
- タイミング: id_token の claims の組み立て完了後。`/api/userinfo` はこのフックを通らない
- 発火箇所:
  - `src/Oidc.php`（filter）

### userinfo.claims

- タイプ: filter
- パラメータ: claims, user, scopes
- タイミング: `/api/userinfo` が claims を組み立てた後
- 発火箇所:
  - `controllers/ApiController.php`（filter）
