# Справочник по настройкам

По одной странице на каждый файл настроек. Приоритет чтения конфигурации — **`.env` → `config/installed.php` → литеральные значения в файле**; «значение по умолчанию» в таблице относится к последнему уровню; если в столбце «Переменная окружения» есть значение, значит `.env` может его переопределить.

| Файл | Элементы |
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

Файлы типа данных (`countries.php` / `genders.php` / `consent-age-sources.php`) — это константы списков, а не настраиваемые элементы; смотрите их прямо в `config/`; `home-nomenid.php` предназначен только для официального сайта и не входит в пакеты релизов.
