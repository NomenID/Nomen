# Dokumentacja konfiguracji

Każdy plik konfiguracyjny ma swoją stronę. Priorytet odczytu konfiguracji to **`.env` → `config/installed.php` → wartości literałów w pliku**; „wartość domyślna" w tabeli odnosi się do tego ostatniego poziomu; jeśli kolumna „Zmienna środowiskowa" ma wartość, oznacza to, że `.env` może ją nadpisać.

| Plik | Elementy |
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

Pliki typu danych (`countries.php` / `genders.php` / `consent-age-sources.php`) są stałymi list, a nie elementami do regulacji — zobacz je bezpośrednio w `config/`; `home-nomenid.php` jest przeznaczony tylko dla oficjalnej witryny i nie wchodzi w skład pakietów wydań.
