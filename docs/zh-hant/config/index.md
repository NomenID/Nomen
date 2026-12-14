# 設定參考

每個設定檔一頁。讀設定時的優先順序是 **`.env` → `config/installed.php` → 檔案裡的字面值**，表裡的「預設值」指的是最後那一檔；「環境變數」欄有值的，說明 `.env` 可以覆蓋。

| 檔案 | 設定項 |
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

資料類檔案（`countries.php` / `genders.php` / `consent-age-sources.php`）是清單常數，不是可調項，直接在 `config/` 裡看；`home-nomenid.php` 只給官方站用，不進發布包。
