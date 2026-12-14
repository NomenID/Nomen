# Haki: OAuth i OIDC

> Ta strona jest generowana przez `code-scripts/docgen.php`; po zmianie kodu wystarczy wygenerować ponownie; ręczne edycje zostaną nadpisane.
>
> Źródło: `docs-internal/docmeta/hooks.json` oraz punkty wywołań `Hooks::filter` / `Hooks::emit` w kodzie

## Haki z tej grupy

| Hak | Typ | Parametry | Moment |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | Po wydaniu kodu autoryzacyjnego; `silent` oznacza, że tym razem nie przechodzono przez stronę potwierdzenia (już autoryzowano, `prompt=none` lub wtyczka zatwierdziła szybką ścieżkę) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | Etap oceny żądania autoryzacji; zwrócenie niepustego ciągu = żądanie otrzyma kod bezpośrednio bez potwierdzenia, a callback otrzyma `spicallogin=<返回值>` (zwrócenie `null` oznacza zwykły proces potwierdzenia). Aplikacje już autoryzowane są przekierowywane bezpośrednio; nieautoryzowane przechodzą przez stronę pośrednią (animacja znacznika + automatyczne wysyłanie). To hak strategii produktu — czy pominąć potwierdzenie, decyduje wtyczka |
| `oauth.authorize.quick.settings` | filter | '', userId, client | Wyzwalany, gdy wtyczka zatwierdziła szybkie logowanie, ale aplikacja nie została jeszcze autoryzowana i trzeba wyrenderować stronę pośrednią; zwróć ścieżkę wewnątrz witryny (zaczynającą się od /) jako link do «gdzie wyłączyć szybkie logowanie»; zwrócenie pustego ciągu oznacza brak linku (akceptowane są tylko ścieżki wewnętrzne; adresy zewnętrzne są ignorowane) |
| `oauth.scopes` | filter | scopes | Podczas odczytu tabeli możliwych do przyznania zakresów OAuth (strona autoryzacji, rejestracja aplikacji, dokument discovery OIDC); wtyczka dodaje własne wpisy w formie «scope => opis», a odpowiadające dane należy dodać samodzielnie w `userinfo.claims` / `oidc.claims` |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | Po wydaniu access token (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | Po przetworzeniu przez punkt końcowy unieważniania |
| `oidc.claims` | filter | claims, user, scopes | Po złożeniu claims id_token; `/api/userinfo` nie używa tego haka |
| `userinfo.claims` | filter | claims, user, scopes | Po złożeniu claims przez `/api/userinfo` |

## Punkty wyzwalania

### oauth.authorize.approved

- Typ: run
- Parametry: userId, clientId, scope, silent
- Moment: Po wydaniu kodu autoryzacyjnego; `silent` oznacza, że tym razem nie przechodzono przez stronę potwierdzenia (już autoryzowano, `prompt=none` lub wtyczka zatwierdziła szybką ścieżkę)
- Punkty wyzwalania:
  - `controllers/OAuthController.php` (run, 2 miejsca)

### oauth.authorize.quick

- Typ: filter
- Parametry: null, userId, client, scopes
- Moment: Etap oceny żądania autoryzacji; zwrócenie niepustego ciągu = żądanie otrzyma kod bezpośrednio bez potwierdzenia, a callback otrzyma `spicallogin=<返回值>` (zwrócenie `null` oznacza zwykły proces potwierdzenia). Aplikacje już autoryzowane są przekierowywane bezpośrednio; nieautoryzowane przechodzą przez stronę pośrednią (animacja znacznika + automatyczne wysyłanie). To hak strategii produktu — czy pominąć potwierdzenie, decyduje wtyczka
- Punkty wyzwalania:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- Typ: filter
- Parametry: '', userId, client
- Moment: Wyzwalany, gdy wtyczka zatwierdziła szybkie logowanie, ale aplikacja nie została jeszcze autoryzowana i trzeba wyrenderować stronę pośrednią; zwróć ścieżkę wewnątrz witryny (zaczynającą się od /) jako link do «gdzie wyłączyć szybkie logowanie»; zwrócenie pustego ciągu oznacza brak linku (akceptowane są tylko ścieżki wewnętrzne; adresy zewnętrzne są ignorowane)
- Punkty wyzwalania:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- Typ: filter
- Parametry: scopes
- Moment: Podczas odczytu tabeli możliwych do przyznania zakresów OAuth (strona autoryzacji, rejestracja aplikacji, dokument discovery OIDC); wtyczka dodaje własne wpisy w formie «scope => opis», a odpowiadające dane należy dodać samodzielnie w `userinfo.claims` / `oidc.claims`
- Punkty wyzwalania:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- Typ: run
- Parametry: userId, clientId, scopes, grantType
- Moment: Po wydaniu access token (`authorization_code` / `refresh_token`)
- Punkty wyzwalania:
  - `controllers/OAuthController.php` (run, 2 miejsca)

### oauth.token.revoked

- Typ: run
- Parametry: tokenTypeHint
- Moment: Po przetworzeniu przez punkt końcowy unieważniania
- Punkty wyzwalania:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- Typ: filter
- Parametry: claims, user, scopes
- Moment: Po złożeniu claims id_token; `/api/userinfo` nie używa tego haka
- Punkty wyzwalania:
  - `src/Oidc.php` (filter)

### userinfo.claims

- Typ: filter
- Parametry: claims, user, scopes
- Moment: Po złożeniu claims przez `/api/userinfo`
- Punkty wyzwalania:
  - `controllers/ApiController.php` (filter)
