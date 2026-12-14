# テンプレート：アカウント復旧ページ

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典: コード内の `Response::view()` 呼び出し箇所と `docs-internal/docmeta/templates.json`

### recovery

アカウント復旧の申請窓口です。アカウント情報、連絡先、証明資料を入力すると、送信後にチケットが作成されます。

- ファイル: `templates/recovery.php`
- 変数: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

ファミリーグループ関連の復旧ページです。保護者の経路をたどるときに使われ、通常の申請とは分かれています。

- ファイル: `templates/recovery-family.php`
- 変数: `username`, `maskedGuardian`, `error`

### recovery-secure

復旧資格情報の設定・表示ページです。復旧コードや新しい二段階認証のバインドはここで完了します。`TotpSection` の QR コードは totp-qr プラグインがローカルで描画します。

- ファイル: `templates/recovery-secure.php`
- 変数: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

申請が正常に送信されたことを示すページです。チケットの有無を明かさず、アカウントの探索に使われるのを防ぎます。

- ファイル: `templates/recovery-sent.php`
- 変数: `title`, `contact`

