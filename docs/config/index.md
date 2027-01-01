# 配置参考

每个配置文件一页。读配置时的优先级是 **`.env` → `config/installed.php` → 文件里的字面量**，表里的「默认值」指的是最后那一档；「环境变量」列有值的，说明 `.env` 可以覆盖。

| 文件 | 配置项 |
|---|---|
| [account.php](account.md) | 4 |
| [activity.php](activity.md) | 3 |
| [app.php](app.md) | 65 |
| [assets.php](assets.md) | 4 |
| [autoupdate.php](autoupdate.md) | 25 |
| [brand.php](brand.md) | 18 |
| [consent-age.php](consent-age.md) | 46 |
| [csp.php](csp.md) | 4 |
| [email-policy.php](email-policy.md) | 11 |
| [email.php](email.md) | 7 |
| [identity-providers.php](identity-providers.md) | 56 |
| [nomencode.php](nomencode.md) | 9 |
| [passwords.php](passwords.md) | 3 |
| [permissions.php](permissions.md) | 17 |
| [plugins.php](plugins.md) | 1 |
| [profile.php](profile.md) | 2 |
| [recovery.php](recovery.md) | 3 |
| [registration.php](registration.md) | 8 |
| [report.php](report.md) | 1 |
| [security.php](security.md) | 8 |
| [skins.php](skins.md) | 2 |
| [sudo.php](sudo.md) | 4 |
| [time.php](time.md) | 4 |
| [version.php](version.md) | 1 |

数据类文件（`countries.php` / `genders.php` / `consent-age-sources.php`）是列表常量，不是可调项，直接在 `config/` 里看；`home-nomenid.php` 只给官方站用，不进发布包。
