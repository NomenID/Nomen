# config/app.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; po zmianie kodu wystarczy wygenerować ją ponownie — ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/app.php`

Główna konfiguracja frameworka: numer wersji, parametry bezpieczeństwa, czas życia sesji, progi limitowania żądań, przełączniki opcjonalnych funkcji, połączenia z bazą danych i Redisem. Większość kluczy można nadpisać przez `.env` lub wygenerowany przez instalator plik `config/installed.php`; «wartość domyślna» w tabeli to wartość zapasowa używana, gdy żadna z tych opcji nie jest ustawiona.

Łącznie 59 pozycji.

## Basics

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `name` | — | ← brand.name | Pobrane z `name` w `config/brand.php` |
| `version` | — | 1.17.3 | Numer wersji; jedyne miejsce w całym repozytorium. Zmień tutaj przy wydaniu; skrypt pakowania bierze stąd nazwę pakietu |
| `base_url` | — | ← brand.base_url | Pobrane z `base_url` w `config/brand.php` |

## Security

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | OSTRZEŻENIE: pepper jest częścią każdego hasha hasła. Po wdrożeniu nie wolno go już zmieniać; zmiana sprawia, że każde istniejące hasło staje się niezweryfikowalne, bez możliwości wycofania. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | Obecnie nieużywany; przechowywany do przyszłego użycia. |
| `csrf_enabled` | — | true | Czy weryfikować token CSRF. Normalnie nie wyłączaj; wyłączone oznacza brak ochrony między witrynami dla wszystkich formularzy |

## Session

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `session_lifetime` | — | 7200 | Czas życia cookie dla niezalogowanych odwiedzających: 2 godziny |
| `session_name` | — | ← brand.session_name | Pobrane z `session_name` w `config/brand.php` |
| `login_ttl` | — | 2592000 | Domyślny czas życia po zalogowaniu: zaloguj się ponownie po 30 dniach bezczynności; każda wizyta go wydłuża. |
| `login_max_ttl` | — | 7776000 | Twardy limit od momentu zalogowania: 90 dni, po czym wymagane jest ponowne zalogowanie. |
| `login_captcha_threshold` | — | 5 | Ochrona logowania: próby logowania na IP na minutę, powyżej których wymagany jest captcha |
| `login_ip_hard_limit` | — | 20 | Twardy limit prób logowania na IP na minutę; powyżej — odrzuć |
| `two_factor_pending_ttl` | — | 600 | Czas życia oczekującej sesji drugiego czynnika (sekundy) |
| `login_failed_method_ttl` | — | 900 | Jak długo strona logowania pamięta, że «ta metoda była już próbowana» (sekundy); potem podpowiedź znika, aby powrót następnego dnia nie był mylący. |
| `support_email` | — | ← brand.support_email | Publiczny adres kontaktowy pokazywany użytkownikom; nie używaj tu osobistej skrzynki administratora. |
| `admin_notify_email` | — | ← brand.admin_notify_email | Odbiorca powiadomień administracyjnych «nowe zgłoszenie»: własna skrzynka administratora, oddzielona od support_email. Powiadomienia są grupowane według admin_notify_window poniżej; nie jeden e-mail na zgłoszenie. |
| `recovery_ctx_ttl` | — | 7200 | Czas życia kontekstu konta dla odzyskiwania konta na stronie odwołania (sekundy) |
| `recovery_submit_limit` | — | 5 | Odwołania wysłane na IP |
| `recovery_submit_window` | — | 3600 | Okno dla powyższego limitu (sekundy) |
| `recovery_token_ttl` | — | 604800 | Czas życia linku logowania do odzyskiwania (sekundy) |
| `recovery_attach_max_bytes` | — | 1048576 | Limit dowodu na obraz (1 MB; większe pliki są odrzucane) |
| `recovery_attach_max_count` | — | 5 | Maksymalna liczba obrazów na odwołanie |
| `recovery_attach_tmp_ttl` | — | 7200 | Jak długo przechowywane są przygotowane, nieprzesłane obrazy (sekundy) |
| `recovery_upload_limit` | — | 40 | Przesyłania na IP na godzinę |
| `recovery_upload_window` | — | 3600 | Okno statystyczne dla powyższego limitu przesyłania (sekundy) |
| `admin_notify_window` | — | 86400 | Okno ograniczania powiadomień administracyjnych «nowe zgłoszenie» (sekundy). Jedno okno jest współdzielone w całej witrynie: pierwsze zgłoszenie w oknie natychmiast wysyła e-mail podsumowujący; późniejsze zgłoszenia w tym samym oknie są zapisywane bez e-maila i uwzględniane w następnym oknie. 86400 = maksymalnie jeden e-mail dziennie (żądana wartość domyślna); zmniejsz dla szybszych powiadomień. |

## OAuth

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | Czas życia kodu autoryzacyjnego: 10 minut |
| `access_token_ttl` | — | 3600 | Czas życia tokenu dostępu: 1 godzina |
| `refresh_token_ttl` | — | 15552000 | Czas życia tokenu odświeżania: 180 dni |
| `token_hash_algorithm` | — | sha512 | Algorytm hashowania tokenów (utrzymuje stare wiersze SHA-256 weryfikowalne) |

## features

Funkcje opcjonalne: wszystkie domyślnie wyłączone, więc witryny włączają tylko to, czego potrzebują. guardians — nadzór rodzinny i nad nieletnimi (zgoda rodzica, e-mail rodzica, strona rodzinna); country — pytanie o kraj / region przy rejestracji (z przedwypełnieniem wg IP). Krok «Rozszerzenia» instalatora może je włączyć; później edytuj sekcję features w config/installed.php lub użyj zmiennych środowiskowych.

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `features.guardians` | — | wyłączone (włącz przez FEATURE_* lub `installed.php`) | Nadzór rodzinny i nad nieletnimi: zgoda rodzica, e-mail rodzica, strona rodzinna |
| `features.country` | — | wyłączone (włącz przez FEATURE_* lub `installed.php`) | Wpisanie kraju / regionu przy rejestracji (z przedwypełnieniem wg IP) |
| `features.botkeys` | — | wyłączone (włącz przez FEATURE_* lub `installed.php`) | — |

## Inne

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | Język zapasowy, gdy użytkownik jest wylogowany i język przeglądarki nie pasuje do niczego; krok «Witryna» instalatora go ustawia. |
| `language_allow_switch` | — | true | Gdy wyłączone, witryna zawsze używa domyślnego języka: selektor języka, ?lang= i preferencja dla konta przestają działać. |

## Database

Sterownik to mysql / mariadb / sqlite; SQLite używa path, względem katalogu głównego projektu; pozostałe pola są ignorowane.

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`; przy `sqlite` brany jest pod uwagę tylko `path` |
| `db.host` | `DB_HOST` | 127.0.0.1 | Nazwa hosta MySQL lub IP |
| `db.port` | `DB_PORT` | 3306 | Port MySQL |
| `db.name` | `DB_NAME` | nomen | Nazwa bazy danych |
| `db.user` | `DB_USER` | nomen | Konto bazy danych. Każda baza z własnym dedykowanym kontem; nie używaj root |
| `db.pass` | `DB_PASS` | '' | Hasło bazy danych |
| `db.path` | `DB_PATH` | database/nomen.sqlite | Ścieżka pliku SQLite; ścieżki względne liczone są od katalogu głównego projektu |

## Redis

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Nazwa hosta Redis lub IP |
| `redis.port` | `REDIS_PORT` | 6379 | Port Redis |
| `redis.db` | `REDIS_DB` | 0 | Numer bazy Redis; przesuń, gdy instancja jest współdzielona z innymi programami |
| `redis.password` | `REDIS_PASSWORD` | '' | Hasło Redis; zostaw puste, jeśli nie ustawiono hasła |

## Cache

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | Limit katalogu cache plików; najstarsze wpisy są usuwane najpierw. 0 = bez limitu. |

## OAuth scopes

Dostępne zakresy OAuth

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `scopes.openid` | — | Podstawowy profil | Daje tylko `sub`, identyfikator tożsamości |
| `scopes.profile` | — | nazwa użytkownika, nazwa wyświetlana, awatar | Nazwa wyświetlana i awatar |
| `scopes.email` | — | Zweryfikowany e-mail | Zweryfikowany e-mail |
| `scopes.gender` | — | Płeć | — |
| `scopes.birthdate` | — | Data urodzenia | — |
| `scopes.bot.keys` | — | Tworzenie i zarządzanie kluczami bota za Ciebie | — |

## scope_risks

Poziomy ryzyka strony autoryzacji (low / medium / high). Niewpisane wartości używają domyślnych ustawień rdzenia (patrz OAuthClients): tożsamość niski, kontakt i profil średni, to, co może działać w imieniu użytkownika — wysoki. Zakresy dodane przez wtyczki domyślnie high.

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## Inne

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | RP ID dla WebAuthn; musi być zgodne z witryną w pasku adresu przeglądarki |
| `webauthn_rp_name` | — | ← brand.name | Nazwa witryny wyświetlana w oknie WebAuthn |
