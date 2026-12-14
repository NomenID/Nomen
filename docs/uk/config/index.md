# Довідник із налаштувань

По одній сторінці на кожен файл налаштувань. Пріоритет читання конфігурації — **`.env` → `config/installed.php` → літеральні значення у файлі**; «значення за замовчуванням» у таблиці стосується останнього рівня; якщо в стовпці «Змінна середовища» є значення, це означає, що `.env` може його перевизначити.

| Файл | Елементи |
|---|---|
| [activity.php](activity.md) | 3 |
| [app.php](app.md) | 59 |
| [assets.php](assets.md) | 3 |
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

Файли типу даних (`countries.php` / `genders.php` / `consent-age-sources.php`) — це константи списків, а не регульовані елементи; дивіться їх прямо в `config/`; `home-nomenid.php` призначений лише для офіційного сайту й не входить до пакетів релізів.
