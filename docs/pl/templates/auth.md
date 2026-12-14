# Szablon: strony logowania i rejestracji

> Ta strona jest generowana przez `code-scripts/docgen.php`; po zmianie kodu wystarczy wygenerować ją ponownie — ręczne edycje zostaną nadpisane.
>
> Źródło: miejsca wywołań `Response::view()` w kodzie oraz `docs-internal/docmeta/templates.json`

### login

Strona logowania. Pięć metod przełącza się na jednej stronie: hasło, kod weryfikacyjny e-mail, klucz tymczasowy, weryfikacja biometryczna i logowanie przez stronę trzecią; o tym, które się pojawią, decyduje przełącznik „Metoda logowania" administratora.

- Plik: `templates/login.php`
- Zmienne: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Uwaga: wyspa `LoginApp` jest montowana i przejmuje całą stronę; bez JavaScript wyświetlany jest tylko komunikat po angielsku, a czysty formularz logowania HTML nie jest udostępniany.

### register

Strona rejestracji. Gdy rejestracja hasłem jest wyłączona, zostaje tylko przycisk logowania przez stronę trzecią; ten warunek znajduje się we właściwości `passwordRegistration` klasy `RegisterApp`.

- Plik: `templates/register.php`
- Zmienne: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Strona komunikatu „wejdź na swoją skrzynkę e-mail i kliknij link aktywacyjny" po ukończeniu rejestracji.

- Plik: `templates/register-verify.php`
- Zmienne: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Strona docelowa linku aktywacyjnego. Wszystkie trzy wyniki — sukces, błąd lub już aktywowano — korzystają z tej samej strony i są rozróżniane za pomocą zmiennych.

- Plik: `templates/activate.php`
- Zmienne: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Strona wprowadzania weryfikacji dwustopniowej. Po przejściu kontroli logowania proces zatrzymuje się tutaj; sesja jest faktycznie tworzona dopiero po podaniu poprawnego TOTP lub kodu odzyskiwania.

- Plik: `templates/2fa-verify.php`
- Zmienne: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Strona potwierdzenia autoryzacji OAuth. Wymienia nazwę aplikacji, żądane scope'y i aktualnie zalogowane konto; przy `prompt=none` lub gdy autoryzacja została już udzielona, strona nie jest renderowana.

- Plik: `templates/authorize.php`
- Zmienne: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Uwaga: bez JavaScript wyświetlany jest tylko komunikat po angielsku, a formularz autoryzacji nie jest renderowany.

### fast-pass

Strona klucza tymczasowego (Fast Pass). Generuje jednorazowe poświadczenia dla sytuacji, w których wpisywanie hasła jest niewygodne.

- Plik: `templates/fast-pass.php`
- Zmienne: `error`, `success`, `redirect_to`
- Uwaga: wyspa `FastPassApp` jest montowana; bez JavaScript wyświetlany jest tylko komunikat po angielsku, a czysty formularz HTML nie jest udostępniany.
