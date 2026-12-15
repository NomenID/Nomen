# フック: サインインとアカウント

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典: `docs-internal/docmeta/hooks.json` と、コード内の `Hooks::filter` / `Hooks::emit` の呼び出し箇所

## このグループのフック

| フック | 種類 | 引数 | タイミング |
|---|---|---|---|
| `auth.human_check` | filter | check, context | サインイン / 登録ページの表示時と送信時の人機検証。`check` は `required`（CAPTCHA が必要か）/ `verified`（すでに通過済みか）、`context` には page (login / register)、stage (render / verify)、identifier、ip、user_agent があります。プラグインは PoW などの仕組みでコアの計算式 CAPTCHA を置き換えられます: `verified=true` のとき CAPTCHA は不要になり、`required=false` のときは入力欄すら表示されません |
| `auth.login.accounts` | filter | accounts, identifier | ログインが候補アカウントを解決した後、パスワード / 確認コード / 一時キーの検証前。`accounts` は公開項目のみを持ちます（id / username / display_name / email / avatar / status / role / メール確認と 2FA の状態 / locale / skin / as_primary。password_hash は意図的に含めません）。プラグインは id で候補を削除・並べ替えできます。未知の id と重複 id は無視され、コアは元の行に沿って補完します |
| `auth.login.addresses` | filter | options, userId, context | ユーザー名ログインで、複数の紐付け済みメールから受信アドレスを選ぶ必要があるとき。`options` は id / マスク済みアドレス / is_primary のみ、`context` には is_ajax があります。配列を返すと候補リストが置き換わります |
| `auth.login.candidates` | filter | options, accounts, context | メールが複数アカウントに一致し、「アカウントを選択」候補を描画するとき。`options` はフロントエンドに渡す id / username / display_name / avatar / as_primary、`accounts` は元の候補（ハッシュなし）、`context` には identifier / is_ajax があります。配列を返すと候補リストが置き換わります |
| `auth.login.failed` | run | message, userId, context | サインイン失敗の統一された出口（活動ログへの書き込み後）。`context` には method、identifier、ip、is_ajax があり、リスクスクリーニングが試行を拒否したときは decision もあります |
| `auth.login.pre` | filter | screen, context | 資格情報の検証 / セッション確立の前にある、資格情報ベースのサインイン入口（パスワード、メールコード、サードパーティのサインイン）。`screen` は `decision`（`allow` / `block` / `challenge` / `degraded`）/ `message` / `payload`、`context` には method、identifier、accounts（id / username / email のみ）、ip、user_agent、is_ajax があります。`challenge` にすると次の試行で画像 CAPTCHA が要求されます。プラグインはパスワードを見ることはできず、検証なしでユーザーを通すこともできません |
| `auth.notice` | filter | html | サインイン / 登録ページのヘッダー下部。戻り値はそのまま出力され、PHP と Vue の両方のレンダリング経路で有効です |
| `auth.page` | run | page, context | サインイン / 登録 / 一時キーページの表示前。`page` は `login` / `register` / `fast-pass` で、プラグインはこの段階でデバイスクッキーを設定したりチャレンジ状態を事前設定したりできます |
| `auth.register.pre` | filter | screen, context | コアの登録ページとサードパーティのアカウント作成がデータベースに書き込む前。`screen` の形は `auth.login.pre` と同じで、`context` には username、email、ip、user_agent、data があります |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | アバターが変更されデータベースに書き込まれた後。どちらのファイル名も `/assets/avatars/` プレフィックスを持ちません |
| `user.delete.pre` | filter | screen, context | アカウント削除が操作ログを書き、データを削除する前（管理画面からの削除、sudo `user delete`、未有効化アカウントのセルフサービス削除はすべてここを通ります）。`screen` の形はパスワード / 復旧セキュリティフックと同じ（allow / block / degraded、block のとき message が失敗理由になります）。`context` には user_id、username、email、actor_id、actor_username、source（admin / self）があります。block すると削除が中止されます |
| `user.deleted` | run | userId, username, email | 未検証のアカウントをデータベースから削除する前。削除前に撮られたスナップショットを受け取ります |
| `user.email.changed` | run | userId, oldEmail, newEmail | プライマリメールの切り替えが成功した後 |
| `user.login.succeeded` | run | userId, username | セッション確立後 |
| `user.logout` | run | userId, username | セッションをクリアする前 |
| `user.password.change.pre` | filter | screen, context | 新しいパスワードハッシュを書き込む前（設定ページでの変更、復旧フローでの変更、メールコードによるリセット、管理者によるリセット）。`screen` は `decision`（`allow` / `block` / `degraded`）/ `message` / `payload`。`context` には user_id、username、source（`settings` / `recovery` / `email_code` / `admin`）、new_password（平文の新しいパスワード）、ip、user_agent があり、管理者リセット時は admin_id / admin_username もあります。block は書き込みを中止し、失敗レスポンスを返します |
| `user.password.changed` | run | userId, source | 新しいパスワードハッシュを書き込んだ後。`source` は `settings`（設定ページでの変更）/ `recovery`（復旧フロー）/ `email_code`（メールコードによるリセット） |
| `user.profile.changed` | run | userId, profile, before | プロフィール（表示名 / 自己紹介）の保存後。`profile` は新しい値、`before` は古い値です |
| `user.registered` | run | userId, username, email（null の場合あり） | 登録成功とメールレコードの同期後 |

## 呼び出し箇所

### auth.human_check

- 種類: filter
- 引数: check, context
- タイミング: サインイン / 登録ページの表示時と送信時の人機検証。`check` は `required`（CAPTCHA が必要か）/ `verified`（すでに通過済みか）、`context` には page (login / register)、stage (render / verify)、identifier、ip、user_agent があります。プラグインは PoW などの仕組みでコアの計算式 CAPTCHA を置き換えられます: `verified=true` のとき CAPTCHA は不要になり、`required=false` のときは入力欄すら表示されません
- 呼び出し箇所:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- 種類: filter
- 引数: accounts, identifier
- タイミング: ログインが候補アカウントを解決した後、パスワード / 確認コード / 一時キーの検証前。`accounts` は公開項目のみを持ちます（id / username / display_name / email / avatar / status / role / メール確認と 2FA の状態 / locale / skin / as_primary。password_hash は意図的に含めません）。プラグインは id で候補を削除・並べ替えできます。未知の id と重複 id は無視され、コアは元の行に沿って補完します
- 呼び出し箇所:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- 種類: filter
- 引数: options, userId, context
- タイミング: ユーザー名ログインで、複数の紐付け済みメールから受信アドレスを選ぶ必要があるとき。`options` は id / マスク済みアドレス / is_primary のみ、`context` には is_ajax があります。配列を返すと候補リストが置き換わります
- 呼び出し箇所:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- 種類: filter
- 引数: options, accounts, context
- タイミング: メールが複数アカウントに一致し、「アカウントを選択」候補を描画するとき。`options` はフロントエンドに渡す id / username / display_name / avatar / as_primary、`accounts` は元の候補（ハッシュなし）、`context` には identifier / is_ajax があります。配列を返すと候補リストが置き換わります
- 呼び出し箇所:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- 種類: run
- 引数: message, userId, context
- タイミング: サインイン失敗の統一された出口（活動ログへの書き込み後）。`context` には method、identifier、ip、is_ajax があり、リスクスクリーニングが試行を拒否したときは decision もあります
- 呼び出し箇所:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- 種類: filter
- 引数: screen, context
- タイミング: 資格情報の検証 / セッション確立の前にある、資格情報ベースのサインイン入口（パスワード、メールコード、サードパーティのサインイン）。`screen` は `decision`（`allow` / `block` / `challenge` / `degraded`）/ `message` / `payload`、`context` には method、identifier、accounts（id / username / email のみ）、ip、user_agent、is_ajax があります。`challenge` にすると次の試行で画像 CAPTCHA が要求されます。プラグインはパスワードを見ることはできず、検証なしでユーザーを通すこともできません
- 呼び出し箇所:
  - `controllers/AuthController.php` (filter)

### auth.notice

- 種類: filter
- 引数: html
- タイミング: サインイン / 登録ページのヘッダー下部。戻り値はそのまま出力され、PHP と Vue の両方のレンダリング経路で有効です
- 呼び出し箇所:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- 種類: run
- 引数: page, context
- タイミング: サインイン / 登録 / 一時キーページの表示前。`page` は `login` / `register` / `fast-pass` で、プラグインはこの段階でデバイスクッキーを設定したりチャレンジ状態を事前設定したりできます
- 呼び出し箇所:
  - `controllers/AuthController.php` (run、3 箇所)

### auth.register.pre

- 種類: filter
- 引数: screen, context
- タイミング: コアの登録ページとサードパーティのアカウント作成がデータベースに書き込む前。`screen` の形は `auth.login.pre` と同じで、`context` には username、email、ip、user_agent、data があります
- 呼び出し箇所:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- 種類: run
- 引数: userId, oldAvatar, newAvatar
- タイミング: アバターが変更されデータベースに書き込まれた後。どちらのファイル名も `/assets/avatars/` プレフィックスを持ちません
- 呼び出し箇所:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- 種類: filter
- 引数: screen, context
- タイミング: アカウント削除が操作ログを書き、データを削除する前（管理画面からの削除、sudo `user delete`、未有効化アカウントのセルフサービス削除はすべてここを通ります）。`screen` の形はパスワード / 復旧セキュリティフックと同じ（allow / block / degraded、block のとき message が失敗理由になります）。`context` には user_id、username、email、actor_id、actor_username、source（admin / self）があります。block すると削除が中止されます
- 呼び出し箇所:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- 種類: run
- 引数: userId, username, email
- タイミング: 未検証のアカウントをデータベースから削除する前。削除前に撮られたスナップショットを受け取ります
- 呼び出し箇所:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- 種類: run
- 引数: userId, oldEmail, newEmail
- タイミング: プライマリメールの切り替えが成功した後
- 呼び出し箇所:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- 種類: run
- 引数: userId, username
- タイミング: セッション確立後
- 呼び出し箇所:
  - `controllers/AuthController.php` (run)

### user.logout

- 種類: run
- 引数: userId, username
- タイミング: セッションをクリアする前
- 呼び出し箇所:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- 種類: filter
- 引数: screen, context
- タイミング: 新しいパスワードハッシュを書き込む前（設定ページでの変更、復旧フローでの変更、メールコードによるリセット、管理者によるリセット）。`screen` は `decision`（`allow` / `block` / `degraded`）/ `message` / `payload`。`context` には user_id、username、source（`settings` / `recovery` / `email_code` / `admin`）、new_password（平文の新しいパスワード）、ip、user_agent があり、管理者リセット時は admin_id / admin_username もあります。block は書き込みを中止し、失敗レスポンスを返します
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter、2 箇所)

### user.password.changed

- 種類: run
- 引数: userId, source
- タイミング: 新しいパスワードハッシュを書き込んだ後。`source` は `settings`（設定ページでの変更）/ `recovery`（復旧フロー）/ `email_code`（メールコードによるリセット）
- 呼び出し箇所:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run、2 箇所)

### user.profile.changed

- 種類: run
- 引数: userId, profile, before
- タイミング: プロフィール（表示名 / 自己紹介）の保存後。`profile` は新しい値、`before` は古い値です
- 呼び出し箇所:
  - `controllers/DashboardController.php` (run)

### user.registered

- 種類: run
- 引数: userId, username, email（null の場合あり）
- タイミング: 登録成功とメールレコードの同期後
- 呼び出し箇所:
  - `controllers/AuthController.php` (run、2 箇所)
  - `controllers/IdentityController.php` (run)
