# テンプレートリファレンス

コアテンプレートは `templates/` にあります。スキンは同名のファイルを上書きできます（`skins/<slug>/templates/`）。変数列が数えるのは、**コアコード**内の `Response::view('<テンプレート>', [...])` の呼び出し箇所だけです: プラグインが同じテンプレートを呼ぶときは自分の変数を渡しますが、それは数えません。リストにキーがひとつ足りないと、ページ上では undefined になります。

| グループ | テンプレート |
|---|---|
| サインインと登録 | [login](auth.md) |
| サインインと登録 | [register](auth.md) |
| サインインと登録 | [register-verify](auth.md) |
| サインインと登録 | [activate](auth.md) |
| サインインと登録 | [2fa-verify](auth.md) |
| サインインと登録 | [authorize](auth.md) |
| サインインと登録 | [fast-pass](auth.md) |
| アカウント復旧 | [recovery](recovery.md) |
| アカウント復旧 | [recovery-family](recovery.md) |
| アカウント復旧 | [recovery-secure](recovery.md) |
| アカウント復旧 | [recovery-sent](recovery.md) |
| ページシェル | [app-shell](shell.md) |
| ページシェル | [admin-shell](shell.md) |
| ページシェル | [special](shell.md) |
| ホームページ | [home](home.md) |
| ホームページ | [home-page](home.md) |
| ホームページ | [home-custom](home.md) |
| 共有パーシャル | [_email_list](partial.md) |
| 共有パーシャル | [_lang_picker](partial.md) |
| 共有パーシャル | [_mobile_menu](partial.md) |
| 共有パーシャル | [_site_sky](partial.md) |
