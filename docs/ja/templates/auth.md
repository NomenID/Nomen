# テンプレート：ログイン・登録ページ

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成するだけで、手で編集しても上書きされます。
>
> 出典：コード内の `Response::view()` 呼び出し箇所と `docs-internal/docmeta/templates.json`

### login

ログインページ。パスワード、メール検証コード、一時キー、生体認証、第三者ログインの5方式を1ページで切り替えます。どれを表示するかは管理者の「ログイン方式」スイッチで決まります。

- ファイル：`templates/login.php`
- 変数：`error`、`success`、`redirect_to`、`requireCaptcha`、`failedMethods`、`methods`
- 注意：`LoginApp` アイランドをマウントしてページ全体を引き受けます。JavaScript がない場合は英語の案内のみ表示され、純粋な HTML のログインフォームは提供されません。

### register

登録ページ。パスワード登録をオフにすると第三者ログインボタンだけが残ります。この判断は `RegisterApp` の `passwordRegistration` プロパティにあります。

- ファイル：`templates/register.php`
- 変数：`error`、`old`、`detectedCountry`、`passwordRegistration`、`requireCaptcha`、`redirect_to`

### register-verify

登録完了後の「メールに移動してアクティベーションリンクをクリックしてください」という案内ページ。

- ファイル：`templates/register-verify.php`
- 変数：`email`、`maskedEmail`、`isMinor`、`error`、`success`、`resendAfter`、`redirect_to`

### activate

アクティベーションリンクのランディングページ。成功・失敗・すでに有効の3つの結果すべてにこのページを使い、変数で区別します。

- ファイル：`templates/activate.php`
- 変数：`error`、`success`、`email`、`is_minor`、`uses_guardian_address`、`redirect_to`

### 2fa-verify

2段階認証の入力ページ。ログイン判定を通過したらここで停止し、正しい TOTP または復旧コードを入力して初めてセッションが作成されます。

- ファイル：`templates/2fa-verify.php`
- 変数：`pending`、`factors`、`firstFactor`、`emailChoices`、`error`

### authorize

OAuth 認可の確認ページ。アプリ名、要求されたスコープ、現在ログイン中のアカウントを一覧表示します。`prompt=none` またはすでに認可済みの場合はこのページは描画されません。

- ファイル：`templates/authorize.php`
- 変数：`client`、`scope`、`state`、`user`、`scopeDescriptions`、`scopeRisks`、`requestedScopeList`、`redirectUri`、`clientId`、`responseType`、`isFirstParty`、`quickLogin`、`quickSettingsUrl`
- 注意：JavaScript がない場合は英語の案内のみ表示され、認可フォームは描画されません。

### fast-pass

一時キー（Fast Pass）のページ。パスワード入力が不便な場面向けに、使い捨ての資格情報を生成します。

- ファイル：`templates/fast-pass.php`
- 変数：`error`、`success`、`redirect_to`
- 注意：`FastPassApp` アイランドをマウントします。JavaScript がない場合は英語の案内のみ表示され、純粋な HTML フォームは提供されません。
