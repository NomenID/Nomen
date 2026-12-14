<h1>サードパーティログイン</h1>

ユーザーは GitHub、Google、Microsoft、CaelLabID、または OAuth2 / OIDC に対応した任意のプロバイダーでログインできます。

プロバイダーはデータベース `identity_providers` に保存され、`config/identity-providers.php` は「新規作成時のプリセット」にすぎません。

## 新しく作成する

管理画面 →「ログイン方式」→ 追加：

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

各フィールドの意味は [外部アイデンティティプロバイダーの連携](integrate/oauth-provider.nomen) を参照してください。

**コールバック URL は固定です**：`https://你的站点/auth/<slug>/callback`。管理画面のフォームにリアルタイムで表示され、コピーボタン付きです。 相手側の管理画面に入力する際は、必ずバイト単位で一致させてください。

## プロトコルの詳細

- 認可コードフロー、CSRF 対策の `state`、**PKCE S256**（相手が対応していれば有効化）。
- リクエスト元 IP のレート制限：`/auth/<slug>/redirect` は毎分 120 回。
- `type` は `oauth2` または `oidc`；`oidc` はディスカバリードキュメントからエンドポイントを取得します（相手が持っている場合）。
- `token_auth` は `post` または `basic` で、トークン交換時に認証情報をどこに置くかを決めます。

## アカウント連携のルール

| 状況 | 動作 |
| --- | --- |
| 相手が**検証済み**メールを返し、サイト内に同じメールのアカウントがすでにある | そのアカウントに自動的に連携 |
| メール未検証 / メールが提供されない | 新しいアカウントを作成（ユーザー名の衝突時は自動的に接尾辞を追加） |
| 同じ外部アカウントで繰り返しログイン | 既存の連携を使用 |

**`email_verified_field` を空のままにすると、相手が返したメールを信頼することになります**。これはセキュリティ上のトレードオフです：空のままにすると、未検証のメールでも既存アカウントに統合でき、 なりすましの余地があります。相手が検証フラグを提供するなら、必ず入力してください。

## プリセット

| 識別子 | タイプ | デフォルト scope | 備考 |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | ユーザー情報のメールが空のことがあるため、`/user/emails` を追加で照会 |
| `google` | oidc | `openid profile email` | `email_verified` をチェック |
| `microsoft` | oidc | `openid profile email` | `id` ではなく `sub` を ID に使用 |
| `caellabid` | oidc | `openid profile` | `avatar` はサイト内の相対パス；メール scope はデフォルトで無効 |

## ログイン方式の総合スイッチとの関係

- 管理画面の「ログイン方式」ページの「サードパーティログイン」は**総合スイッチ**です。オフにすると、すべての `/auth/*` が 404 を返します。
- 個々のプロバイダーの「有効化」は、ボタンを表示するかどうかと認可を開始できるかどうかのみを制御します。
- 総合スイッチがオフのとき、可用性チェックはサードパーティログインを利用可能な方式として数えません。

## トラブルシューティング

| 現象 | 原因 |
| --- | --- |
| 400 `invalid_client` | client\_id / secret が誤り、または `token_auth` の入力ミス |
| コールバックページが 500 | フィールドのマッピング誤り、トークン交換の失敗。ログを確認 |
| ログインしても既存アカウントに統合されない | 相手のメールが未検証 |
| ボタンが表示されない | プロバイダーが未有効化、または総合スイッチがオフ |
| ログインページに何度も戻される | `state` が不一致（cookie が消えた？クロスドメイン？） |

## チェックリスト

- [ ] コールバック URL を相手側の管理画面にバイト単位で入力した
- [ ] `subject_field` が安定したフィールドである
- [ ] `email_verified_field` を入力した（相手が提供する場合）
- [ ] scope でメールを申請した
- [ ] 新しいアカウントで一度フルログインした
