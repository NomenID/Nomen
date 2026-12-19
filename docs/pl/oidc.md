<h1>OpenID Connect</h1>

Nomen udostępnia zarówno OAuth 2.0, jak i OpenID Connect. Strona integrująca otrzymuje „kim jest ten użytkownik", bez żadnych innych danych serwisu:

- Potrzebujesz tylko tożsamości i jesteś gotów sam wywołać `/api/userinfo`: użyj przepływu kodu autoryzacji OAuth 2.0.
- Standardowi klienci OIDC: przeczytaj dokument wykrywania i pobierz tożsamość bezpośrednio z `id_token`, bez kolejnego wywołania interfejsu.

**Przełącznik niepotrzebny**: jest zawsze dostępny, gdy PHP ma rozszerzenie openssl; bez openssl udostępniane jest tylko zwykłe OAuth i nie jest wydawany żaden `id_token`.

## Najpierw utwórz aplikację

Utwórz ją w sekcji „Aplikacje" panelu administracyjnego albo na otwartej platformie (z zainstalowanym `open-platform`) pozwól, by deweloperzy tworzyli własne. Należy wypełnić dwie rzeczy:

| Pole | Opis |
| --- | --- |
| Adres zwrotny | Dokąd trafia kod autoryzacji. **Musi się zgadzać bajt po bajcie**, nawet jeden ukośnik więcej nie przejdzie |
| scope | Zaznacz dozwolone scope'y |

Po utworzeniu otrzymujesz `client_id` i `client_secret`. **Secret jest pokazywany tylko raz**; jeśli go zgubisz, pozostaje tylko reset. Aplikacje potrzebujące PKCE mogą zaznaczyć na aplikacji „Wymuś PKCE" (`oauth_clients.pkce_required`).

CaelLabID jest jedną z takich instancji; jej otwarta platforma znajduje się pod [https://id.caellab.com/open](https://id.caellab.com/open); pozostałe instancje Nomen zastępują domenę w przykładach własną.

## Scope'y i ryzyko

Strona autoryzacji jest ułożona według poziomu ryzyka: scope'y niskiego ryzyka są domyślnie zaznaczone, średniego i wysokiego nie — użytkownik musi je zaznaczyć sam; po zaznaczeniu średniego lub wysokiego ryzyka przed wysłaniem pojawia się jeszcze jedno potwierdzenie.

| scope | Ryzyko | Co daje |
| --- | --- | --- |
| `openid` | niskie | Zawsze dawany, tylko `sub` |
| `profile` | niskie | Nazwa użytkownika, nazwa wyświetlana, awatar |
| `email` | średnie | Zweryfikowany adres e-mail |
| `gender` | średnie | Płeć |
| `birthdate` | średnie | Data urodzenia, `YYYY-MM-DD` |
| `country` | średnie | Kraj / region (`ISO 3166-1 alpha-2`) |
| `bot.keys` | wysokie | Wydaje klucze Bot w imieniu użytkownika; klucze mogą pisać w jego imieniu |

Poziomy zmienia się w `scope_risks` w `config/app.php`; akceptowane są tylko `low` / `medium` / `high`; scope'y dodawane przez wtyczki liczą się jako `high`, jeśli nie deklarują ryzyka. Jeśli po zmianie lista scope'ów w dokumencie wykrywania nie nadąża, to właśnie tutaj jest brak.

Na serwisach z zainstalowanym `quick-central-login` aplikacje pierwszej strony pomijają potwierdzenie całkowicie — to projekt oparty na zasadzie „ta aplikacja należy do samego serwisu"; jedyną wskazówką dla użytkownika zostaje `spicallogin` w zwrotce.

## Punkty końcowe

| Adres | Zastosowanie |
| --- | --- |
| `/.well-known/openid-configuration` | Dokument wykrywania: punkty końcowe, scope'y, algorytmy podpisu; standardowi klienci zwykle czytają tylko ten |
| `/oidc/jwks.json` | Publiczne klucze podpisu `id_token` (RS256), z `kid` |
| `/oauth/authorize` | Strona autoryzacji (wspólna dla OAuth i OIDC) |
| `/oauth/token` | Wymiana kodu autoryzacji na tokeny, odświeżanie tokenów |
| `/api/userinfo` | Odczyt informacji o użytkowniku (Bearer) |
| `/api/token-info` | Sprawdzenie, czy token jest ważny |
| `/oauth/revoke` | Unieważnienie tokenu |

`issuer` z dokumentu wykrywania pochodzi z `base_url`; strona integrująca waliduje `iss` na tej podstawie.

**nginx musi przepuszczać `/.well-known/`**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Objaw braku: „dokument wykrywania zwraca 404, pozostałe punkty końcowe działają" — łatwo pomylić z niezaimplementowanym OIDC.

## Przepływ kodu autoryzacji

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

Po potwierdzeniu przez użytkownika następuje przekierowanie z powrotem:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **`state` trzeba bezwzględnie walidować**, w przeciwnym razie to CSRF.
- **`spicallogin` to tylko znacznik „szybkiego logowania"**; nie porównuj jego wartości (różni się między serwisami), traktuj go jako wskazówkę, gdy go zobaczysz.
- `code` jest ważny **10 minut** i traci ważność natychmiast po jednorazowym użyciu.

Wymiana na token:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

Możesz też umieścić `client_id` / `client_secret` w formularzu; oba warianty są obsługiwane. Odpowiedź:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## Tokeny

| Typ | Okres ważności |
| --- | --- |
| Kod autoryzacji | 10 minut |
| access\_token | 1 godzina |
| refresh\_token | 180 dni; **jedno odświeżenie natychmiast unieważnia stary** |

Tokeny są przechowywane tylko jako hasz; po wydaniu nawet sam serwis nie może pobrać tekstu jawnego. Unieważnienie wykonuje się przez `POST /oauth/revoke` (`token` + opcjonalnie `token_type_hint=access_token|refresh_token`); zawsze odpowiada 200. Uwierzytelnianie klienta: `client_id` + `client_secret` (klienci poufni) lub tylko `client_id` (klienci publiczni), także przez Basic.

Przy odświeżaniu okres ważności nowego `refresh_token` liczy się ponownie od 180 dni.

## id\_token

`id_token` to JWT podpisany algorytmem RS256, którego `kid` odpowiada JWKS.

| claim | Kiedy występuje | Opis |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | zawsze | `aud` to client\_id; `exp` wynika z `access_token_ttl` |
| `nonce` | gdy żądanie autoryzacji zawierało `nonce` | Zwracany bez zmian; klient porównuje sam |
| `preferred_username` / `name` / `picture` | gdy scope zawiera `profile` | `picture` to adres bezwzględny |
| `email` / `email_verified` | gdy scope zawiera `email` |  |
| `gender` | gdy scope zawiera `gender` | Wartości ustala `config/genders.php` |
| `birthdate` | gdy scope zawiera `birthdate` | `YYYY-MM-DD`; jeśli nie wypełnione, ten claim nie występuje |
| `country` | gdy scope zawiera `country` | `ISO 3166-1 alpha-2` |

**`sub` jest na poziomie aplikacji**: ta sama osoba otrzymuje w różnych aplikacjach różne `sub`, i jest to ta sama wartość, którą zwraca `/api/userinfo`. Łączenie między aplikacjami wymaga innych środków.

Przy odświeżaniu tokenu `id_token` również jest wydawany ponownie, ale `nonce` nie jest już zwracany (specyfikacja wymaga go tylko na etapie kodu autoryzacji).

## Klucze podpisu

Przy pierwszym użyciu generowany jest klucz RSA 2048 i zapisywany w `data/oidc-key.json` (0600, nie trafia do repozytorium ani do pakietu wydania).

- **Usunięcie tego pliku oznacza zmianę klucza**: strony integrujące, które zbuforowały JWKS, muszą pobrać go ponownie, a każdy już wydany id\_token nie przejdzie walidacji.
- Udostępnianie klucza między wieloma maszynami wymaga udostępnienia `data/`.
- Bez openssl `jwks.json` zwraca pustą listę, a `/oauth/token` nie wydaje `id_token`; reszta przebiega normalnie.

## Walidacja id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**Nie czytaj tylko payloadu bez weryfikacji podpisu**: `id_token` to JWT, a payload jest w base64 — każdy może go zmienić.

## Informacje o użytkowniku

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

Pola są przyznawane według scope: `openid` daje `sub`; `profile` daje `username` / `display_name` / `avatar`; `email` daje `email` / `email_verified`; `gender` daje `gender`; `birthdate` daje `birthdate` (`YYYY-MM-DD`). Gdy dwa ostatnie nie są wypełnione, zwracany jest `null`, a strona integrująca może na tej podstawie wyczyścić stare wartości. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` może być ścieżką względną serwisu**; przed użyciem poprzedź ją adresem serwisu.
- **`sub` jest na poziomie aplikacji**; nie używaj go do rozpoznawania tej samej osoby między aplikacjami.

|  | id\_token | userinfo |
| --- | --- | --- |
| Forma | Jednorazowy podpisany token | Wymaga wywołania z Bearer za każdym razem |
| `picture` | Adres bezwzględny | `avatar` to ścieżka względna serwisu |
| Dostosowanie claimów | Hook `oidc.claims` | Hook `userinfo.claims` |

Te dwa hooki nie komunikują się: `oidc.claims` wpływa tylko na id\_token.

## Limit szybkości

| Punkt końcowy | Limit (na żądające IP) |
| --- | --- |
| `/oauth/token` | 30 na minutę |
| `/api/userinfo` | 60 na minutę |
| `/api/token-info` | 30 na minutę |

Po przekroczeniu limitu zwracane jest 429, a nagłówek odpowiedzi zawiera `Retry-After`. **W wywołaniach między serwerami nie wymieniaj tokenu dla każdego użytkownika**; buforuj access\_token do wygaśnięcia.

## Błędy

Jednolity format:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | Typowe przyczyny |
| --- | --- |
| `invalid_client` | Błędny client\_id / secret lub błędna metoda uwierzytelniania |
| `invalid_grant` | Kod wygasł, został użyty lub redirect\_uri nie pasuje |
| `invalid_request` | Brak parametrów lub błędny `response_type` |
| `invalid_scope` | Zażądano niezaznaczonego scope |
| `rate_limited` | Aktywowano limit szybkości |

Niezgodność `redirect_uri` to najczęstsza kategoria. Podczas debugowania wydrukuj oba adresy i porównaj znak po znaku, zwracając uwagę na końcowy ukośnik, http/https i numer portu.

## Testowanie

Bez prawdziwego konta można zweryfikować większość:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

Jeśli struktura się zgadza, a `kid` odpowiada kluczowi publicznemu, łańcuch podpisu działa. Prawdziwe logowanie wciąż wymaga zatwierdzenia autoryzacji przez użytkownika (możliwe, że z dwustopniową weryfikacją).

## Pułapki

- **Odwrócony proxy przepuszcza tylko `/oauth/*`**: dokument wykrywania zwraca 404.
- **Cloudflare zbuforował `/.well-known/*`**: po rotacji klucza strona integrująca wciąż otrzymuje stary. Daj tej ścieżce krótki cache.
- **`iss` i `base_url` nie są zgodne**: zmieniono domenę, ale nie `base_url`, więc walidacja `iss` u wszystkich stron integrujących zawodzi.
- **Uprawnienia pliku klucza prywatnego**: `data/oidc-key.json` musi mieć 0600 i właściciela `www`.
- **Jeden ukośnik więcej w `redirect_uri`**: wymiana kodu autoryzacji na token natychmiast kończy się `invalid_grant`.

## Lista kontrolna

- [ ] Dokument wykrywania zwraca 200, a `issuer` to poprawny adres
- [ ] `jwks.json` zawiera `kid`
- [ ] nginx przepuszcza `/.well-known/`
- [ ] `data/oidc-key.json` jest w kopii zapasowej
- [ ] `state` został zwalidowany
- [ ] Podpis zweryfikowano i zwalidowano `iss` / `aud` / `exp` / `nonce`
- [ ] `sub` jest używany jako klucz główny użytkownika, nie e-mail
- [ ] `refresh_token` jest zapisywany i obsłużone „unieważnienie starego"
- [ ] Tokeny są buforowane do wygaśnięcia, nie wymieniane przy każdym żądaniu
