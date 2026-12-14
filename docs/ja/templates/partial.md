# テンプレート：共通フラグメント

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典：コード内の `Response::view()` 呼び出し箇所と `docs-internal/docmeta/templates.json`

### _email_list

アカウントのメール一覧フラグメント。管理画面のユーザー詳細で描画され、各メールの検証状態とメインのメールのマークを表示します。

- ファイル：`templates/_email_list.php`
- 変数：`emails`、`maxEmails`、`recoveryMode`
- 注意：`Response::viewPartial` で文字列に描画して JSON に埋め込みます。単独のページとしては表示しません。

### _lang_picker

言語セレクター。JS がない場合は `/special/lang` を指す通常のリンクの集まりで、JS がある場合はスクリプトがドロップダウンに拡張します。

- ファイル：`templates/_lang_picker.php`
- 変数：なし（`include` で直接読み込むか、描画側が `$props` などでまとめて渡す）
- 注意：スキンのレイアウトが `require` で読み込みます。変数はレイアウトのスコープから来ます。

### _mobile_menu

モバイルのドロワーメニュー。言語の入口は `/special/lang` の 1 通りだけで、ホームページは `rt` パラメータを持ちません。

- ファイル：`templates/_mobile_menu.php`
- 変数：なし（`include` で直接読み込むか、描画側が `$props` などでまとめて渡す）
- 注意：スキンのレイアウトが `viewPartial` で描画します。

### _site_sky

星空の背景。既定のスキンがページの最下層として敷きます。星空のないスキンはこのファイルを読み込みません。

- ファイル：`templates/_site_sky.php`
- 変数：なし（`include` で直接読み込むか、描画側が `$props` などでまとめて渡す）
- 注意：スキンのレイアウトが `require` で読み込みます。それ自体は変数を受け取りません。

