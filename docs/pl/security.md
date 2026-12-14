<h1>Polityka bezpieczeństwa</h1>

Ta strona dotyczy "które ustawienia fabryczne są związane z bezpieczeństwem i których nie należy ruszać". Kwestie na poziomie wdrożenia (nginx, uprawnienia, kopie zapasowe) znajdują się w [Reverse proxy](integrate/reverse-proxy.nomen) i [Kopie zapasowe i przywracanie](integrate/backup-restore.nomen).

## Haszowanie haseł

Algorytm i parametry znajdują się w `config/passwords.php`, domyślnie `auto`: jeśli host ma Argon2id, a `memory_limit` to pomieści (PHP domyślnie potrzebuje 64 MiB), używany jest Argon2id; w przeciwnym razie automatycznie przechodzi na bcrypt.

- Hosty z małą ilością pamięci nie muszą od razu przechodzić na bcrypt: obniżenie Argon2id do minimalnych parametrów OWASP, `'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1`, jest tańsze. Uwaga: dotyczy to tylko nowych hashy; istniejące hashe Argon2id podczas weryfikacji nadal alokują pamięć według własnego `memory_cost`.
- PHP zbudowane całkowicie bez Argon2 przechodzi na bcrypt, z wierszem `[SECURITY] 密码哈希配置已降级` w logu; stan zdrowia witryny oznacza go jako `recommended`.
- Na ścieżce bcrypt pepper jest przepuszczany przez pre-hash HMAC-SHA-384, dzięki czemu unika się przycięcia bcrypt do 72 bajtów.
- Zmiana algorytmu / parametrów**nie blokuje istniejących użytkowników**: weryfikacja przebiega według algorytmu hasha zapisanego w bazie danych.
- Stare hashe są automatycznie przepisywane po udanym logowaniu (`upgrade => 'on_login'`); starsze hashe bez peppera idą tą samą ścieżką. Ustawienie `off` po prostu czeka, aż użytkownicy sami zmienią hasło.
- **Nie wywołuj `password_hash` bezpośrednio w kontrolerach**; zawsze przechodź przez `Nomen\Src\Password`, w przeciwnym razie część hashy zostanie pominięta przy zmianie algorytmu.

## Pepper

Pepper jest dodawany za tekstem jawnym (Argon2id) lub używany jako klucz HMAC (bcrypt); nigdy nie jest przechowywany w bazie danych.

- Znajduje się w `APP_PEPPER` w pliku `.env` (lub `pepper` w `installed.php`).
- **Nigdy nie zmieniaj go, gdy istnieją już użytkownicy**: zmiana powoduje niepowodzenie każdej kontroli hasła i nie można tego cofnąć.
- Gdy nie jest ustawiony, przy starcie log zapisuje `[SECURITY] APP_PEPPER 未配置`.

## CSRF

Każdy formularz POST niesie token, generowany przez `Csrf::field()` i sprawdzany przez `Csrf::verify()`.

- Własne procedury obsługi POST w pluginie muszą same wywoływać `Csrf::verify()`; warstwa routingu tego nie robi.
- Moduły zapisu API witryny również muszą walidować (rdzeń egzekwuje tylko uprawnienia do odczytu).
- Gdy formularze administracyjne używają `data-admin-ajax`, warstwa zewnętrzna przejmuje token, ale**formularz nadal potrzebuje `Csrf::field()`**.

## Ochrona logowania

| Ustawienie | Domyślne | Cel |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | Captcha wymagana, gdy próby logowania jednego IP na minutę przekroczą tę wartość |
| `login_ip_hard_limit` | 20 | Twardy limit na IP na minutę; powyżej żądania są odrzucane w całości |
| `login_failed_method_ttl` | 900 | Jak długo przechowywane jest przypomnienie "ta metoda właśnie nie zadziałała" |
| `two_factor_pending_ttl` | 600 | Okres ważności oczekującej sesji weryfikacji dwustopniowej |

Limitowanie szybkości jest per**IP**. Gdy przed serwisem jest CDN, prawdziwy adres IP musi być przekazywany dalej; w przeciwnym razie całe biuro dzieli jeden zbiornik limitu.

## Limity szybkości API

| Endpoint | Limit |
| --- | --- |
| `POST /oauth/token` | 30 na minutę na IP |
| `GET /api/userinfo` | 60 na minutę na IP |
| `GET /api/token-info` | 30 na minutę na IP |
| `GET /api/version` | 60 na minutę na IP |
| `GET /auth/<slug>/redirect` | 120 na minutę na IP |

Ponad limit zwracane jest 429 z nagłówkiem `Retry-After`.

## Sesje

| Pozycja | Wartość |
| --- | --- |
| Niezalogowani goście | `session_lifetime` (2 godziny) |
| Ślizgowy okres ważności po zalogowaniu | `login_ttl` (30 dni, odnawiany przy każdej wizycie) |
| Twardy limit po zalogowaniu | `login_max_ttl` (90 dni, liczone od momentu zalogowania) |
| Urządzenia publiczne | Cookie sesji przeglądarki, nieważne po zamknięciu przeglądarki |

`gc_maxlifetime` PHP zostało podniesione do 90 dni (PHP może ustawić je tylko globalnie), więc dane po stronie serwera dla sesji anonimowych również są przechowywane 90 dni.

## Tokeny

- Tokeny access / refresh są**przechowywane wyłącznie jako hashe**; tekst jawny jest zwracany tylko w jedynym momencie wydania.
- Kody autoryzacyjne 10 minut, access 1 godzina, refresh 180 dni.
- Jedno odświeżenie natychmiast unieważnia stary token (rotacja).
- `sub` jest generowany per aplikacja; konta nie mogą być krzyżowane między aplikacjami.

## Nagłówki odpowiedzi

Ustawiane globalnie w `public/index.php`:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

HSTS jest dodawany jednolicie przez nginx i nie jest powtarzany w kodzie. **Nie zacieśniaj CSP tak, aby zakazywać skryptów inline** — layout ma skrypty inline zapobiegające migotaniu, a ich zablokowanie powoduje biały ekran.

## Uploady

- Awatary: 135×135, limit 2MB, trafiają do `public/assets/avatars/`.
- Dokumenty potwierdzające trafiają do `public/assets/recovery/`, 1MB każdy, maksymalnie 5.
- Statyczne zasoby pluginów obsługują tylko typy z białej listy (css/js/obrazy/czcionki/json), a ścieżki nie mogą wychodzić poza `assets/`.
- **Katalogi uploadów nie mogą wykonywać PHP**: `.php` w `public/assets/*` powinno być blokowane przez nginx.

## Przełącznik debugowania

`APP_DEBUG` w `.env`: gdy jest włączony, strony 500 zawierają typ wyjątku, wiersz pliku i stos wywołań.

**Trzymaj go wyłączony na produkcji. Zawsze.** Sprawdź przed dostarczeniem:

```bash
grep -i '^APP_DEBUG' .env
```

## Pluginy i skórki

Pluginy działają z PHP o pełnych uprawnieniach, a szablony skórek są bezpośrednio `require`owane. **Instalacja rozszerzenia zewnętrznego oznacza przekazanie mu uprawnień na poziomie kodu witryny**; instaluj tylko te, którym ufasz. Niezmienniki rdzenia (hasło, weryfikacja dwustopniowa, przegląd odzyskiwania)**nie są wystawiane jako hooki mogące zmienić wynik**.

## Polityka haseł

Nie ma wymuszonej reguły złożoności (długość, klasy znaków) — takie reguły dają niewiele realnych korzyści i rodzą `Password1!`. To, co naprawdę się liczy:

- Argon2id (bcrypt, gdy host go nie obsługuje) + pepper;
- limitowanie logowania + captcha;
- opcjonalna weryfikacja dwustopniowa;
- proces odzyskiwania konta wymaga ręcznego przeglądu.

Aby dodać własne reguły, dodaj walidację w `handleRegister`; haszowanie zawsze przechodzi przez `Nomen\Src\Password`, nie wywołuj `password_hash` bezpośrednio w kontrolerach.

## Lista samokontroli

- [ ] `APP_PEPPER` jest losowy, ma kopię zapasową i nigdy nie był zmieniany
- [ ] `APP_DEBUG` jest wyłączony na produkcji
- [ ] CDN przekazuje prawdziwy adres IP (aby limitowanie miało sens)
- [ ] Katalogi uploadów nie wykonują PHP
- [ ] Zainstalowane są tylko zaufane pluginy / skórki
- [ ] Weryfikacja dwustopniowa jest włączona tam, gdzie trzeba, a SMTP działa
- [ ] Pliki kopii zapasowych nie znajdują się w web root
