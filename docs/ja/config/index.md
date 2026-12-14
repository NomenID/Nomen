# 設定リファレンス

設定ファイルごとに 1 ページ。設定を読む際の優先順位は **`.env` → `config/installed.php` → ファイル内のリテラル値**です。表の「デフォルト値」は最後の段のことを指します。「環境変数」列に値がある場合は、`.env` で上書きできることを意味します。

| ファイル | 設定項目 |
|---|---|
| [activity.php](activity.md) | 3 |
| [app.php](app.md) | 59 |
| [assets.php](assets.md) | 2 |
| [autoupdate.php](autoupdate.md) | 25 |
| [brand.php](brand.md) | 18 |
| [consent-age.php](consent-age.md) | 46 |
| [csp.php](csp.md) | 2 |
| [email-policy.php](email-policy.md) | 11 |
| [email.php](email.md) | 7 |
| [identity-providers.php](identity-providers.md) | 56 |
| [nomencode.php](nomencode.md) | 9 |
| [passwords.php](passwords.md) | 3 |
| [permissions.php](permissions.md) | 17 |
| [plugins.php](plugins.md) | 1 |
| [profile.php](profile.md) | 2 |
| [recovery.php](recovery.md) | 3 |
| [report.php](report.md) | 1 |
| [skins.php](skins.md) | 2 |
| [sudo.php](sudo.md) | 4 |
| [time.php](time.md) | 4 |

データ系ファイル（`countries.php` / `genders.php` / `consent-age-sources.php`）はリスト定数であり、調整項目ではありません。直接 `config/` で確認してください。`home-nomenid.php` は公式サイト専用で、リリースパッケージには含まれません。
