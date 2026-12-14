<h1>Klucze bota</h1>

Ograniczone klucze dla skryptów, zadań CI lub narzędzi AI. Klucze są wydawane tylko na tej stronie; gdy witryna zasobów otrzyma klucz, weryfikuje go tutaj. Ta strona nie wykonuje rzeczywistych operacji w imieniu witryny zasobów.

To funkcja opcjonalna, domyślnie wyłączona. Sposób włączenia: dodaj `'botkeys' => true` do `features` w `config/installed.php` lub ustaw `FEATURE_BOTKEYS=1`. Nowo zainstalowane strony mogą zaznaczyć ją w kroku «Rozszerzenia» kreatora instalacji.

## Klucze

- Format: `clbk_` plus losowy ciąg 43 znaków; wyświetlany tylko raz przy tworzeniu, a w bazie danych przechowywany jest tylko skrót SHA-256.
- Każdy klucz należy do jednego użytkownika i może obejmować kilka platform jednocześnie (ta strona / strony ekosystemu); każda platforma ma własny zestaw zakresów (scopes) i opcjonalną listę dozwolonych zasobów.
- Okres ważności jest ustalany przy wydaniu i później można go tylko podejrzeć: w dniach (domyślnie 30, opcje 1 / 7 / 30 / 90), z konkretną datą końcową lub bez wygaśnięcia (ta opcja znika, gdy konfiguracja strony `ttl.allow_never` jest wyłączona). Domyślny limit to 90 dni; `ttl.max_days` można podnieść maksymalnie do 365.
- Klucze, których ważność minęła, są wycofywane automatycznie: planista (scheduler) co godzinę oznacza klucze po terminie ważności jako `expired`; punkt końcowy weryfikacji i tak odrzuca przeterminowane klucze, więc ten krok tylko utrzymuje poprawny status na liście.
- Po wydaniu można zmienić nazwę, platformy, uprawnienia, listę dozwolonych zasobów i przełącznik «Pełny dostęp»; klucze już wycofane lub przeterminowane można tylko przemianować.
- Pełny dostęp to przełącznik należący do klucza: gdy jest włączony, operacje zapisu w zakresie klucza są wykonywane bezpośrednio, bez zatwierdzania każdej operacji (także działania destrukcyjne). Zarówno przy wydaniu, jak i przy edycji trzeba przeczytać ostrzeżenie o ryzyku przez 5 sekund; odliczanie istnieje tylko we frontendzie.
- Wycofanie działa natychmiast. Po wycofaniu lub wygaśnięciu można «usunąć» klucz na stronie — usuwa się tylko wiersz klucza; dziennik aktywności i rekordy zatwierdzeń zostają.
- Punkt wejścia: **Ustawienia → Bot keys** (`/settings/bot`). `/bot` przekierowuje na nowy adres; strona zatwierdzeń nadal znajduje się pod `/bot/approvals/{uid}`.

Strony internetowe wydawania i zarządzania kluczami wymagają włączonego `features.botkeys`; aby aplikacja OAuth wydawała klucze użytkownikom, `bot.keys` musi być zarejestrowane w zakresach klienta aplikacji i odwzorowane na odpowiedniego odbiorcę (audience) w `clients` pliku `config/botkeys.php` (wtyczki mogą też rejestrować się przez hook `bot.clients` — patrz «Punkty rozszerzeń» poniżej). Klucze wydane przez aplikację mogą pozostać tylko na platformie tej aplikacji, a użytkownik nie może przenieść ich na inną platformę nawet ze strony.

`bot.keys` jest na stronie autoryzacji oznaczone jako **wysokiego ryzyka**: domyślnie nie zaznaczone, a zaznaczenie wymaga jednego dodatkowego potwierdzenia przed wysłaniem. Poziomy ryzyka są opisane w [OpenID Connect](oidc.nomen), w sekcji «Zakresy i ryzyko». Na stronach z wtyczką szybkiego logowania aplikacje pierwszej strony pomijają całą stronę potwierdzenia, więc użytkownik nigdy nie widzi tego komunikatu.

## Jak korzystają z tego użytkownicy

Otwórz **Ustawienia → Bot keys**, wpisz nazwę, zaznacz platformy, wybierz na każdej platformie uprawnienia według «zasób → poziom» (brak / odczyt / zapis, zapis zawiera odczyt), w razie potrzeby zaznacz listę dozwolonych stron, a na końcu wybierz okres ważności. Aby operacje zapisu tego klucza były zwolnione z zatwierdzania, włącz «Zezwól na pełny dostęp» i potwierdź po przeczytaniu ostrzeżenia przez 5 sekund. Klucz jest wyświetlany tylko raz.

Pod tabelą uprawnień każdej platformy znajduje się stały wiersz «Treść utworzona przez ten BotKey», zawsze zaznaczony i niemożliwy do odznaczenia. Rozszerza tylko zasoby, do których może sięgnąć ten klucz, nie przyznając dodatkowych uprawnień: jeśli wybrano tylko odczyt, nawet to, co utworzysz sam, jest tylko do odczytu; przy uprawnieniu zapisu to, co utworzysz sam, nie jest ograniczone listą dozwolonych stron.

Lista pokazuje dla każdego klucza status (aktywny / wygasły / wycofany), platformy, podsumowanie uprawnień, czas utworzenia, czas wygaśnięcia i czas ostatniego użycia. Aktywne klucze można edytować lub wycofać; wygasłe i wycofane można usunąć.

Domyślnie wywołania zapisu bota nie są wykonywane bezpośrednio: bot otrzymuje `202` i adres zatwierdzenia, użytkownik przegląda podsumowanie pod `/bot/approvals/{uid}` i zatwierdza, a następnie serwer wykonuje zapisane dane wejściowe, a bot odpytuje o wynik. Przy pełnym dostępie na kluczu ten krok jest pomijany.

Zatwierdzenia wymagają potwierdzenia tożsamości osoby: przy włączonym 2FA musi ona zweryfikować się w ciągu ostatnich 10 minut; bez niego musi ponownie zalogować się w ciągu ostatnich 10 minut.

## Przykładowe zakresy tej strony

Rdzeń zawiera tylko jeden zestaw «operacji tej strony» — żadnych spraw stron trzecich:

| Zakres | Grupa zasobów | Poziom | Co może zrobić |
| --- | --- | --- | --- |
| `site.authorizations.read` | Autoryzowane aplikacje | Odczyt | Wyświetla aplikacje autoryzowane przez bieżącego użytkownika |
| `site.authorizations.revoke` | Autoryzowane aplikacje | Zapis | Wycofuje autoryzację i tokeny aplikacji |
| `site.apps.read` | Aplikacje deweloperskie | Odczyt | Wyświetla własne aplikacje otwartej platformy |
| `site.apps.write` | Aplikacje deweloperskie | Zapis | Tworzy / modyfikuje / usuwa własne aplikacje otwartej platformy |

Każdy zapis przechodzi przez zatwierdzenie: bot wywołuje `POST /bot-api/v1/actions`, otrzymuje `202` i adres zatwierdzenia; po zatwierdzeniu przez użytkownika serwer wykonuje zapisane dane wejściowe, a bot odpytuje `GET /bot-api/v1/operations/{uid}`.

Aplikacje otwartej platformy utworzone przez klucz zapisują uid klucza w `oauth_clients.created_by_bot_key`; w odpowiedzi `apps.list` pole `owned_by_key` wskazuje, które aplikacje utworzył sam klucz.

## Punkty rozszerzeń

Rdzeń zostawia hooki dla wszystkich czterech spraw — platform, uprawnień, zasobów, zatwierdzeń — więc wtyczki nie muszą dotykać kodu rdzenia:

| Hook | Typ | Przeznaczenie |
| --- | --- | --- |
| `bot.scopes` | filter | Dodawanie odbiorców / zakresów dla platform ekosystemu lub zmiana label / risk / group |
| `bot.clients` | filter | Dodawanie odwzorowań «klient OAuth → platforma, na której można wydawać» bez dotykania konfiguracji strony |
| `bot.resources` | filter | Przejęcie listy zasobów platformy; tylko zwrot `null` spada na dostawcę (provider) z konfiguracji |
| `bot.resource.allowed` | filter | Walidacja typów zasobów innych niż `sites` (projekty / repozytoria / kanały) |
| `bot.key.create` | filter | Przeglądanie / modyfikowanie `plan` przed utworzeniem (nazwa, platformy, ważność, `full_access`) lub odrzucenie przez wyjątek |
| `bot.action` | filter | Rejestrowanie, zastępowanie lub usuwanie operacji tej strony |
| `bot.action.approval` | filter | Decydowanie, czy operacja wymaga teraz zatwierdzenia |
| `bot.approval.ttl` | filter | Regulacja ważności zatwierdzenia (60–3600 sekund) |
| `bot.verify` | filter | Zmiana werdyktu, zanim odpowiedź weryfikacji wróci do witryny zasobów |

Kilka ustaleń:

- **Listy zasobów**: początkową wartością `bot.resources` jest `null`. Wtyczka zwracająca tablicę przejmuje listę (pusta tablica oznacza, że platforma nie ma zasobów do wyboru i dostawca nie będzie pytany); tylko zwrot `null` spada na `provider` z `config/botkeys.php`. Nowa platforma wtyczki potrzebuje tylko `resources.label` w `bot.scopes`, aby strona wydawania wyrenderowała ten blok.
- **Zasoby inne niż sites**: `bot.resource.allowed` otrzymuje wartość logiczną obliczoną przez rdzeń i może zezwolić lub odmówić. Witryna zasobów nadal przekazuje tylko jeden ciąg `resource` przy wywołaniu `/bot-api/verify`; sposób interpretacji ustalają wtyczka i witryna zasobów.
- **Kontrole przed utworzeniem**: `plan` zwrócony przez `bot.key.create` jest ponownie walidowany przez rdzeń — wtyczka nie może za jego pomocą dodać nieistniejących zakresów, doczepić innych platform do klienta ani wydłużyć ważności ponad limit strony.
- **Polityka zatwierdzania**: 6. argument `BotActions::register()` może być `'always'` / `'never'` / wywołaniem zwrotnym. Domyślnie działa według ryzyka (odczyt wykonywany bezpośrednio; zapis i działania destrukcyjne wymagają zatwierdzenia). `bot.action.approval` to ostatnia brama — zwrot `false` pozwala nawet działaniom destrukcyjnym wykonać się bezpośrednio, więc zastanów się, zanim go podłączysz.
- **Pełny dostęp**: przy `full_access` na kluczu domyślne zatwierdzanie jest całkowicie pomijane (także destrukcyjne); wtyczka może jednak zwrócić `true` z `bot.action.approval`, aby odesłać operację do zatwierdzenia. Ten przełącznik nie rozszerza zakresów klucza — po prostu przestaje pytać człowieka za każdym razem.
- **Przechowywanie zdarzeń**: planista czyści `bot_events` co godzinę według `events.retention_days` (domyślnie 90 dni; `0` oznacza nigdy nie czyścić).

## Konfiguracja dla witryn zasobów

Prywatny plik strony, `config/botkeys.php` (nie nadpisywany przez aktualizacje):

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- Klucze `scopes` to zakresy, które rozpoznaje witryna zasobów; witryna zasobów prowadzi odpowiadający katalog, a obie strony opierają się na odpowiedzi `/bot-api/scopes?audience=...` tej strony.
- `group` / `level` są opcjonalne: jeśli są podane, łączą się w jeden wiersz tabeli uprawnień, przy czym `level` to `read` lub `write`; jeśli nie, każdy zakres ma własny wiersz — stary układ. `own` jest dodawane automatycznie przez rdzeń — nie trzeba go tu deklarować.
- `resources` jest zapisywane tylko dla odbiorców, którzy potrzebują «wyboru według strony». `provider` to punkt końcowy listy tylko do odczytu witryny zasobów; żądania niosą `X-Bot-Key` (wartość pochodzi ze zmiennej środowiskowej, na którą wskazuje `provider_key_env`).
- `clients` decyduje, która aplikacja OAuth może wydawać klucze dla którego odbiorcy; niezarejestrowani klienci nigdy nie otrzymują `bot.keys`.

## Punkt końcowy weryfikacji

Witryna zasobów uwierzytelnia się własnym `client_id` / `client_secret` OAuth przez uwierzytelnianie Basic:

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

Odpowiedź:

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` i `key.resources` zawierają tylko platformę wywołującego; `key.uid` jest podstawą, na której witryna zasobów zapisuje, «który klucz to zbudował», a `can_manage_own` to po prostu obecność `own` na liście. Klucz nieprawidłowy / wygasły / wycofany zwraca `200` + `{"active": false}`; błędne dane klienta zwracają `401`. Zarówno `sub`, jak i `id` to podmioty ograniczone do aplikacji, generowane dla każdego wywołującego klienta, zgodne z `/api/userinfo`.

## Lista kontrolna integracji witryny zasobów

1. W panelu administracyjnym Nomen / ID dodaj `bot.keys` do klienta OAuth witryny zasobów.
1. Zdefiniuj katalog zakresów pod `audiences` w `config/botkeys.php` i odwzoruj klienta na odbiorcę w `clients`.
1. Witryna zasobów przechowuje `client_id` / `client_secret` tylko w swojej konfiguracji po stronie serwera.
1. Przy każdym żądaniu najpierw wywołaj `/bot-api/verify`, z zakresem i zasobem.
1. Odwzoruj `user.sub` na lokalne konto witryny zasobów; jeśli lokalnego konta nie ma, poproś użytkownika o jednorazowe zalogowanie.
1. Przy tworzeniu zasobów zapisz `key.uid` jako twórcę; decydując, czy można coś zmodyfikować / usunąć, sprawdź obok `scope_ok` również «czy zbudował to ten klucz».
1. Umieść operacje zapisu w kolejce i zwróć `202` + adres zatwierdzenia; przed wykonaniem ponownie zweryfikuj klucz i hash danych (payload).
1. Strona zatwierdzenia pokazuje podsumowanie operacji, adres IP źródła i prefiks klucza; przed zatwierdzeniem wymagaj niedawnego logowania.
1. Rejestruj zdarzenia, ale nigdy nie rejestruj surowego klucza.

## Rozwiązywanie problemów

| Objaw | Sprawdź |
| --- | --- |
| `active:false` | Klucz wygasł lub został wycofany, albo tej platformy nie ma na kluczu |
| `scope_ok:false` | Żądany zakres nie znajduje się w uprawnieniach klucza dla tej platformy |
| `resource_ok:false` | Zasób nie znajduje się na liście dozwolonych zaznaczonej przy wydaniu ani nie został utworzony przez ten klucz |
| 401 | `client_id` / `client_secret` witryny zasobów są błędne |
| 503 | Witryna zasobów nie sięga punktu końcowego weryfikacji albo jej konfiguracja nie jest kompletna |
| Użytkownik nie pasuje | Użytkownik nigdy nie zalogował się na witrynie zasobów albo brak odwzorowania `sub` |
| Błędny status na liście | Planista nie działa: crontab powinien wywoływać `php bin/nomen schedule run` co minutę |

## Hooki wtyczek

- `bot.scopes`: dodawanie lub modyfikowanie odbiorców / zakresów.
- `bot.clients`: dodawanie odwzorowań klient OAuth → platforma.
- `bot.resources`: przejęcie listy zasobów strony wydawania; zwrot `null` spada na dostawcę.
- `bot.resource.allowed`: walidacja typów zasobów innych niż `sites`.
- `bot.key.create`: walidacja / zaostrzanie przed utworzeniem; może odmówić wyjątkiem.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`: po wydaniu, edycji, wycofaniu lub usunięciu.
- `bot.verify`: może zmienić werdykt przed zwróceniem odpowiedzi weryfikacji.
- `bot.action`: rejestrowanie lub zastępowanie operacji tej strony.
- `bot.action.approval`: decydowanie, czy ta operacja wymaga zatwierdzenia.
- `bot.approval.ttl`: regulacja ważności zatwierdzenia.
- `bot.approval.decide`: po zatwierdzeniu lub odrzuceniu przez użytkownika.
- `bot.event`: po zapisaniu zdarzenia.

## Granice bezpieczeństwa

- Surowe klucz pojawia się dokładnie raz; nigdy nie jest rejestrowany w logach ani rekordach aktywności.
- BotKey nie jest tokenem OAuth; `/api/userinfo`, zmiany hasła, 2FA i punkty końcowe administracyjne go nie akceptują.
- Platformy, uprawnienia i listę dozwolonych zasobów można zaostrzyć po wydaniu; ważności nie można przedłużyć — wydaj nowy klucz.
- Wszystkie operacje zapisu wymagają zatwierdzenia, a zatwierdzenie jest powiązane ze skrótem SHA-256 danych wejściowych; podmiana treści po zatwierdzeniu nie działa.
- Daj każdemu narzędziu AI własny klucz, wydaj go z najmniejszym zakresem i najkrótszą ważnością, a po skończonej pracy wycofaj.
