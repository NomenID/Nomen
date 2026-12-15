# Hooki: logowanie i konta

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne edycje zostaną nadpisane.
>
> Źródło: `docs-internal/docmeta/hooks.json` oraz miejsca wywołania `Hooks::filter` / `Hooks::emit` w kodzie

## Hooki w tej grupie

| Hook | Typ | Argumenty | Kiedy |
|---|---|---|---|
| `auth.human_check` | filter | check, context | weryfikacja człowieka podczas renderowania i wysyłania stron logowania / rejestracji; `check` to `required` (czy CAPTCHA jest potrzebna) / `verified` (czy już przeszła), `context` zawiera page (login / register), stage (render / verify), identifier, ip, user_agent. Pluginy mogą zastąpić centralną arytmetyczną CAPTCHĘ schematami takimi jak PoW: przy `verified=true` CAPTCHA nie jest już wymagana, a przy `required=false` nie jest wyświetlane nawet pole wejściowe |
| `auth.login.accounts` | filter | accounts, identifier | Po ustaleniu kont kandydujących przez logowanie i przed weryfikacją hasła / kodu weryfikacyjnego / klucza tymczasowego; `accounts` zawiera tylko pola publiczne (id / username / display_name / email / avatar / status / role / status weryfikacji e-maila i 2FA / locale / skin / as_primary, celowo bez password_hash). Wtyczki mogą usuwać lub zmieniać kolejność kandydatów według id; nieznane i zduplikowane id są ignorowane, a rdzeń uzupełnia według pierwotnego wiersza |
| `auth.login.addresses` | filter | options, userId, context | Gdy logowanie nazwą użytkownika wymaga, by użytkownik wybrał adres odbiorczy spośród wielu powiązanych adresów e-mail; `options` zawiera tylko id / zamaskowany adres / is_primary, `context` zawiera is_ajax. Zwrócenie tablicy zastępuje listę kandydatów |
| `auth.login.candidates` | filter | options, accounts, context | Gdy adres e-mail pasuje do wielu kont i renderowani są kandydaci „Wybierz konto”; `options` to id / username / display_name / avatar / as_primary wysyłane do frontendu, `accounts` to pierwotni kandydaci (bez skrótu), `context` zawiera identifier / is_ajax. Zwrócenie tablicy zastępuje listę kandydatów |
| `auth.login.failed` | run | message, userId, context | ujednolicone wyjście nieudanego logowania (po zapisaniu wpisu w dzienniku aktywności); `context` przenosi method, identifier, ip, is_ajax, a także decision, gdy kontrola ryzyka odrzuca próbę |
| `auth.login.pre` | filter | screen, context | punkty wejścia logowania opartego na poświadczeniach przed weryfikacją poświadczeń / ustanowieniem sesji (hasło, kod e-mail, logowanie stron trzecich). `screen` to `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` zawiera method, identifier, accounts (tylko id / username / email), ip, user_agent, is_ajax. `challenge` sprawia, że następna próba wymaga CAPTCHA z obrazem; pluginy nigdy nie widzą hasła i nie mogą przepuścić użytkownika bez weryfikacji |
| `auth.notice` | filter | html | pod nagłówkiem strony logowania / rejestracji; wartość zwracana jest wyprowadzana bez zmian i działa w obu ścieżkach renderowania, PHP i Vue |
| `auth.page` | run | page, context | przed renderowaniem strony logowania / rejestracji / klucza tymczasowego; `page` to `login` / `register` / `fast-pass`, pluginy mogą w tym kroku ustawić pliki cookie urządzenia lub wstępnie ustawić stan wyzwania |
| `auth.register.pre` | filter | screen, context | zanim centralna strona rejestracji i tworzenie konta strony trzeciej zapiszą do bazy danych; `screen` ma taki sam kształt jak `auth.login.pre`, `context` zawiera username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | po zmianie awatara i zapisaniu go do bazy danych; żadna z dwóch nazw plików nie ma prefiksu `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | Przed zapisaniem wpisu w dzienniku aktywności i usunięciem danych przy usuwaniu konta (usuwanie z panelu, sudo `user delete`, samodzielne usunięcie nieaktywnego konta — wszystko przechodzi tędy); `screen` ma taki sam kształt jak hook bezpieczeństwa hasła / odzyskiwania (allow / block / degraded, przy block message jest powodem niepowodzenia), `context` zawiera user_id, username, email, actor_id, actor_username, source (admin / self). block przerywa usuwanie |
| `user.deleted` | run | userId, username, email | przed usunięciem niezweryfikowanego konta z bazy danych; otrzymuje migawkę zrobioną przed usunięciem |
| `user.email.changed` | run | userId, oldEmail, newEmail | po pomyślnej zmianie głównego adresu e-mail |
| `user.login.succeeded` | run | userId, username | po ustanowieniu sesji |
| `user.logout` | run | userId, username | przed wyczyszczeniem sesji |
| `user.password.change.pre` | filter | screen, context | przed zapisaniem nowego hasha hasła (zmiana ze strony ustawień, zmiana w procesie odzyskiwania, reset kodem e-mail, reset przez administratora). `screen` to `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` zawiera user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (nowe hasło w postaci jawnej), ip, user_agent, a przy resecie przez administratora także admin_id / admin_username. block przerywa zapis i zwraca odpowiedź błędu |
| `user.password.changed` | run | userId, source | po zapisaniu nowego hasha hasła; `source` to `settings` (zmiana ze strony ustawień) / `recovery` (proces odzyskiwania) / `email_code` (reset kodem e-mail) |
| `user.profile.changed` | run | userId, profile, before | po zapisaniu profilu (wyświetlana nazwa / bio); `profile` to nowa wartość, `before` stara |
| `user.registered` | run | userId, username, email (może być null) | po pomyślnej rejestracji i synchronizacji rekordu e-mail |

## Miejsca wywołania

### auth.human_check

- Typ: filter
- Argumenty: check, context
- Kiedy: weryfikacja człowieka podczas renderowania i wysyłania stron logowania / rejestracji; `check` to `required` (czy CAPTCHA jest potrzebna) / `verified` (czy już przeszła), `context` zawiera page (login / register), stage (render / verify), identifier, ip, user_agent. Pluginy mogą zastąpić centralną arytmetyczną CAPTCHĘ schematami takimi jak PoW: przy `verified=true` CAPTCHA nie jest już wymagana, a przy `required=false` nie jest wyświetlane nawet pole wejściowe
- Miejsca wywołania:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- Typ: filter
- Argumenty: accounts, identifier
- Kiedy: Po ustaleniu kont kandydujących przez logowanie i przed weryfikacją hasła / kodu weryfikacyjnego / klucza tymczasowego; `accounts` zawiera tylko pola publiczne (id / username / display_name / email / avatar / status / role / status weryfikacji e-maila i 2FA / locale / skin / as_primary, celowo bez password_hash). Wtyczki mogą usuwać lub zmieniać kolejność kandydatów według id; nieznane i zduplikowane id są ignorowane, a rdzeń uzupełnia według pierwotnego wiersza
- Miejsca wywołania:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- Typ: filter
- Argumenty: options, userId, context
- Kiedy: Gdy logowanie nazwą użytkownika wymaga, by użytkownik wybrał adres odbiorczy spośród wielu powiązanych adresów e-mail; `options` zawiera tylko id / zamaskowany adres / is_primary, `context` zawiera is_ajax. Zwrócenie tablicy zastępuje listę kandydatów
- Miejsca wywołania:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- Typ: filter
- Argumenty: options, accounts, context
- Kiedy: Gdy adres e-mail pasuje do wielu kont i renderowani są kandydaci „Wybierz konto”; `options` to id / username / display_name / avatar / as_primary wysyłane do frontendu, `accounts` to pierwotni kandydaci (bez skrótu), `context` zawiera identifier / is_ajax. Zwrócenie tablicy zastępuje listę kandydatów
- Miejsca wywołania:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Typ: run
- Argumenty: message, userId, context
- Kiedy: ujednolicone wyjście nieudanego logowania (po zapisaniu wpisu w dzienniku aktywności); `context` przenosi method, identifier, ip, is_ajax, a także decision, gdy kontrola ryzyka odrzuca próbę
- Miejsca wywołania:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Typ: filter
- Argumenty: screen, context
- Kiedy: punkty wejścia logowania opartego na poświadczeniach przed weryfikacją poświadczeń / ustanowieniem sesji (hasło, kod e-mail, logowanie stron trzecich). `screen` to `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` zawiera method, identifier, accounts (tylko id / username / email), ip, user_agent, is_ajax. `challenge` sprawia, że następna próba wymaga CAPTCHA z obrazem; pluginy nigdy nie widzą hasła i nie mogą przepuścić użytkownika bez weryfikacji
- Miejsca wywołania:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Typ: filter
- Argumenty: html
- Kiedy: pod nagłówkiem strony logowania / rejestracji; wartość zwracana jest wyprowadzana bez zmian i działa w obu ścieżkach renderowania, PHP i Vue
- Miejsca wywołania:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Typ: run
- Argumenty: page, context
- Kiedy: przed renderowaniem strony logowania / rejestracji / klucza tymczasowego; `page` to `login` / `register` / `fast-pass`, pluginy mogą w tym kroku ustawić pliki cookie urządzenia lub wstępnie ustawić stan wyzwania
- Miejsca wywołania:
  - `controllers/AuthController.php` (run, 3 miejsca)

### auth.register.pre

- Typ: filter
- Argumenty: screen, context
- Kiedy: zanim centralna strona rejestracji i tworzenie konta strony trzeciej zapiszą do bazy danych; `screen` ma taki sam kształt jak `auth.login.pre`, `context` zawiera username, email, ip, user_agent, data
- Miejsca wywołania:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Typ: run
- Argumenty: userId, oldAvatar, newAvatar
- Kiedy: po zmianie awatara i zapisaniu go do bazy danych; żadna z dwóch nazw plików nie ma prefiksu `/assets/avatars/`
- Miejsca wywołania:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- Typ: filter
- Argumenty: screen, context
- Kiedy: Przed zapisaniem wpisu w dzienniku aktywności i usunięciem danych przy usuwaniu konta (usuwanie z panelu, sudo `user delete`, samodzielne usunięcie nieaktywnego konta — wszystko przechodzi tędy); `screen` ma taki sam kształt jak hook bezpieczeństwa hasła / odzyskiwania (allow / block / degraded, przy block message jest powodem niepowodzenia), `context` zawiera user_id, username, email, actor_id, actor_username, source (admin / self). block przerywa usuwanie
- Miejsca wywołania:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- Typ: run
- Argumenty: userId, username, email
- Kiedy: przed usunięciem niezweryfikowanego konta z bazy danych; otrzymuje migawkę zrobioną przed usunięciem
- Miejsca wywołania:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Typ: run
- Argumenty: userId, oldEmail, newEmail
- Kiedy: po pomyślnej zmianie głównego adresu e-mail
- Miejsca wywołania:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Typ: run
- Argumenty: userId, username
- Kiedy: po ustanowieniu sesji
- Miejsca wywołania:
  - `controllers/AuthController.php` (run)

### user.logout

- Typ: run
- Argumenty: userId, username
- Kiedy: przed wyczyszczeniem sesji
- Miejsca wywołania:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Typ: filter
- Argumenty: screen, context
- Kiedy: przed zapisaniem nowego hasha hasła (zmiana ze strony ustawień, zmiana w procesie odzyskiwania, reset kodem e-mail, reset przez administratora). `screen` to `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` zawiera user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (nowe hasło w postaci jawnej), ip, user_agent, a przy resecie przez administratora także admin_id / admin_username. block przerywa zapis i zwraca odpowiedź błędu
- Miejsca wywołania:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 miejsca)

### user.password.changed

- Typ: run
- Argumenty: userId, source
- Kiedy: po zapisaniu nowego hasha hasła; `source` to `settings` (zmiana ze strony ustawień) / `recovery` (proces odzyskiwania) / `email_code` (reset kodem e-mail)
- Miejsca wywołania:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 miejsca)

### user.profile.changed

- Typ: run
- Argumenty: userId, profile, before
- Kiedy: po zapisaniu profilu (wyświetlana nazwa / bio); `profile` to nowa wartość, `before` stara
- Miejsca wywołania:
  - `controllers/DashboardController.php` (run)

### user.registered

- Typ: run
- Argumenty: userId, username, email (może być null)
- Kiedy: po pomyślnej rejestracji i synchronizacji rekordu e-mail
- Miejsca wywołania:
  - `controllers/AuthController.php` (run, 2 miejsca)
  - `controllers/IdentityController.php` (run)
