<h1>Hooki</h1>

Hooki to aktywne otwarcia, które rdzeń udostępnia z własnej inicjatywy; są dwa rodzaje: `run` to "coś się wydarzyło, zawiadom", a `filter` to "tę wartość możesz jeszcze zmienić".

**To, czy kontrola hasła, weryfikacja dwuetapowa i weryfikacja odzyskiwania mogą przejść, nadal decyduje rdzeń**; wtyczka nie może zwolnić użytkownika z weryfikacji. Jeśli chcesz na podstawie adresu IP, urządzenia lub oceny ryzyka zdecydować, czy to logowanie należy najpierw zablokować, użyj `auth.login.pre` / `auth.register.pre`: mogą one tylko przepuścić, odrzucić lub zażądać dodatkowej weryfikacji człowieka; nie otrzymują hasła i nie mogą ominąć drugiego czynnika.

## Dwie semantyki

|  | Co otrzymuje funkcja zwrotna | Co zwraca funkcja zwrotna | Kogo to dotyczy |
| --- | --- | --- | --- |
| `run` | Parametry zdarzenia | `null` / `true` kontynuuje, `false` przerywa | Tylko późniejsze funkcje zwrotne |
| `filter` | Bieżąca wartość + parametry kontekstu | `null` nie zmienia, inne wartości zastępują | Wynik, który otrzymuje rdzeń |

Funkcja zwrotna `run` **może zwracać tylko `null`, `true` lub `false`**. Zwrócenie innej wartości, np. tablicy lub ciągu znaków, spowoduje wyrzucenie wyjątku `UnexpectedValueException` i całe żądanie zakończy się kodem 500 — to najczęstszy błąd; zapis w stylu `return $this->log(...)` jest po prostu błędny.

Zdarzenia `run` można domyślnie przerwać (pierwsza funkcja zwrotna zwracająca `false` zatrzymuje wszystkie kolejne). W zdarzeniu zadeklarowanym jako `abortable: false` zwrócenie `false` spowoduje natychmiastowe wyrzucenie wyjątku `RuntimeException`.

## Rejestrowanie w manifeście

Trzy sposoby zapisu; priorytet domyślnie wynosi 10, im mniejsza liczba, tym wcześniej wykonywane:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

Można je też zapisać w kodzie (w `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

To, co da się wyrazić w manifeście, nie wymaga kodu: rejestracje w kodzie są trudniejsze do znalezienia, a przy debugowaniu trzeba zaglądać w dwa miejsca.

## Usuwanie i zastępowanie funkcji zwrotnych innych

Wtyczki nie muszą zmieniać cudzego kodu: ta, która ładuje się później, może usunąć to, co podpięła inna:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` zwraca informację, czy faktycznie coś usunięto. Stare nazwy zarejestrowane przez alias (`Hooks::alias()`) są uwzględniane razem; nie trzeba usuwać w dwóch miejscach.

Zastąpienie zachowania rdzenia polega na podpięciu własnej implementacji na `Hooks::EARLY`, a następnie usunięciu funkcji zwrotnej rdzenia przez `remove()`. Funkcje zwrotne rdzenia mają źródło oznaczone jako `core`; `php bin/nomen hooks` pokazuje, kto jest podpięty do każdego zdarzenia.

Stałe priorytetów: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). Liczby też można po prostu wpisywać.

## Sprawdzanie kontekstu w funkcji zwrotnej

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: liczba wywołań w bieżącym żądaniu, łącznie z tym przerwanym.
- `Hooks::doing($event)`: czy znajdujesz się w stosie funkcji zwrotnych tego zdarzenia (przydatne przy zagnieżdżonych wywołaniach).
- `Hooks::current()`: nazwa aktualnie wykonywanego zdarzenia; poza funkcją zwrotną zwraca `null`.

## all: hook widzący wszystkie zdarzenia

Przy debugowaniu, śledzeniu zdarzeń czy zbieraniu statystyk nie trzeba podpinać się do każdego zdarzenia osobno:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Jest wywoływany przed każdym zdarzeniem i otrzymuje nazwę zdarzenia oraz tablicę parametrów. **Wartość zwrotna jest zawsze ignorowana** i nie można też przerwać zdarzenia — aby zmienić wartość, podepnij się do konkretnego zdarzenia. Sam `all` nie wyzwala ponownie `all`; nie ma rekurencji.

## Jak napisać filter

Pierwszy argument to bieżąca wartość, kolejne argumenty to kontekst:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

Zwrócenie `null` oznacza brak zmian. Jeśli chcesz "pozwolić innym zmienić najpierw, a samemu posprzątać na końcu", ustaw wyższy `priority`.

**Wartość zwracana przez `filter` jest używana bez zmian**, więc wkładając ciągi znaków do hooków takich jak `meta.tags` czy `layout.head`, musisz samodzielnie escapować zawarte w nich dane użytkownika: `htmlspecialchars()`.

## Kilka często używanych

### `auth.notice` / `homepage.sections`: wstawianie treści do strony

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` znajduje się pod nagłówkiem strony logowania i rejestracji i działa zarówno w renderowaniu PHP, jak i Vue; to najprostsze miejsce, aby "wywiesić ogłoszenie". `homepage.sections` to tablica — zwracasz tablicę fragmentów HTML, która zostanie dołączona do domyślnej treści strony głównej.

### `nav.items`: dodawanie linków do nawigacji

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

Layout PHP i powłoka Vue korzystają z tego samego wyniku — dodaj raz, a pojawi się w obu. `href` musi być adresem wewnątrz witryny lub pełnym adresem bezwzględnym.

### `user.registered` / `user.login.succeeded`: prowadzenie własnego rejestru

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

Funkcja zwrotna `run` **bez wartości zwrotnej** po prostu zwraca `null`; nie pisz wyrażeń innych niż `return true;`.

### `meta.tags`: dodawanie tagów meta

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Tagi zaczynające się od `og:` są wyprowadzane jako `property`, pozostałe jako `name`. Wartości są escapowane raz.

### `oauth.authorize.quick`: pomijanie strony potwierdzenia

To hook strategii produktu; pierwszy argument ma wartość `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

Zwrócony ciąg znaków jest wysyłany do strony integrującej jako parametr `spicallogin`, więc nie umieszczaj w nim danych użytkownika. Logikę decyzji musisz napisać samodzielnie i jasno; domyślnie najbezpieczniej jest zwracać `null`.

Aplikacje już autoryzowane są przekierowywane bezpośrednio (użytkownik wcześniej wyraził zgodę); te, które nie zostały jeszcze autoryzowane, najpierw pokazują stronę pośrednią (animację znacznika), a następnie wysyłają się automatycznie. Strona pośrednia nie zawiera `spicallogin`, aby strona integrująca nie musiała ponownie wyświetlać komunikatu.

### `oauth.authorize.quick.settings`: wejście do ustawień na stronie pośredniej

Na stronie pośredniej znajduje się zdanie "szybkie logowanie można w każdej chwili wyłączyć w ustawieniach"; ten hook decyduje, dokąd prowadzi link:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

Jest wywoływany tylko wtedy, gdy `oauth.authorize.quick` zatwierdzi szybkie logowanie i ma zostać wyrenderowana strona pośrednia. Rdzeń nie zapisuje na stałe adresów stron ustawień żadnej wtyczki.

### `oauth.scopes`: wtyczka dodaje własne scopes

Zwróć pełną tabelę "scope =\> opis na stronie autoryzacji". Rdzeń ma wbudowane `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`; wtyczka po prostu dodaje własne pozycje. Strona autoryzacji, rejestracja aplikacji i dokument odkrywania OIDC czytają to wspólnie:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

Scope decyduje tylko o tym, czy dane można otrzymać; same dane musisz dodać w `userinfo.claims` (`/api/userinfo`) lub `oidc.claims` (id\_token). Po stronie aplikacji ten scope trzeba też zaznaczyć podczas rejestracji, w przeciwnym razie zostanie odrzucony z żądania autoryzacji.

## Kontrola ryzyka logowania / rejestracji: `auth.login.pre` / `auth.register.pre`

To hooki typu "najpierw zablokuj"; zwracają tablicę:

| Klucz | Opis |
| --- | --- |
| `decision` | `allow` (przepuść), `block` (odrzuć), `challenge` (zażądaj weryfikacji człowieka), `degraded` (zależna usługa niedostępna) |
| `message` | Gotowy komunikat wyświetlany użytkownikowi; jeśli pozostawisz go pusty, rdzeń użyje wbudowanego komunikatu zapasowego |
| `payload` | Dołączany tylko do odpowiedzi błędu AJAX, do samodzielnego obsłużenia przez frontend (np. wywołanie proof-of-work) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` obejmuje hasło, kod weryfikacyjny e-mail i logowanie przez strony trzecie; `auth.register.pre` obejmuje centralną stronę rejestracji i pierwsze utworzenie konta przez strony trzecie. `context` zawiera `identifier`, `accounts` (tylko `id` / `username` / `email`), `ip` i `user_agent`, **nie ma hasła**. Zwrócenie `challenge` sprawi, że przy następnej próbie ten klient otrzyma CAPTCHĘ z obrazem.

Gdy sama usługa kontroli ryzyka jest niedostępna, musisz jawnie wybrać strategię: zwróć `allow` (przepuść) lub `degraded` (odrzuć i poinformuj, że usługa jest niedostępna). Nie pozwól, aby wyjątki wydostały się poza hook — spowodowałoby to błąd 500 przy logowaniu dla wszystkich.

Do rejestrowania liczby nieudanych prób lub raportowania wyniku kontroli ryzyka użyj `auth.login.failed` (`message, userId, context`). Po udanym logowaniu użyj `user.login.succeeded`, a po udanej rejestracji `user.registered`.

`auth.page` (`page, context`) jest wywoływany przed wyrenderowaniem strony logowania, rejestracji lub klucza tymczasowego; dobrze nadaje się do ustawiania cookie urządzenia lub wstępnego ustawienia stanu wyzwania. Jest wykonywany tylko wtedy, gdy te strony są faktycznie renderowane, nie przy każdym żądaniu.

## Przechwytywanie w procesach hasła / odzyskiwania: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Te trzy hooki używają tej samej struktury decyzji co kontrola ryzyka logowania, ale **nie mają `challenge`** — procesy hasła i odzyskiwania nie mają punktu weryfikacji człowieka. `decision` może być tylko `allow` (przepuść), `block` (przerwij tę operację) lub `degraded` (zależna usługa niedostępna); `message` to gotowy komunikat, a `payload` jest dołączany tylko do odpowiedzi błędu AJAX.

`user.password.change.pre` jest wywoływany przed zapisaniem nowego hasha hasła i obejmuje cztery wejścia, rozróżniane po `context.source`: `settings` (zmiana hasła ze strony ustawień), `recovery` (zmiana hasła w procesie odzyskiwania), `email_code` (reset kodem weryfikacyjnym e-mail) oraz `admin` (reset przez administratora; dodatkowo `admin_id` / `admin_username`). `context.new_password` to **nowe hasło w postaci jawnej**, nadaje się do porównania ze słabymi hasłami / bazą wyciekłych haseł; jako wtyczka pamiętaj, aby nie zapisywać go w logach. Kontrole rdzenia dotyczące długości, potwierdzenia hasła i starego hasła zostały już zakończone przed tym momentem; wtyczka przechwytuje sytuację "kontrola przeszła, ale polityka na to nie pozwala".

`recovery.submit.pre` jest wywoływany przed zapisaniem zgłoszenia odzyskiwania do bazy danych i wysłaniem powiadomienia; `context` zawiera `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip` i `user_agent`. Przechwycenie powoduje powrót na stronę zgłoszenia z zachowaniem wypełnionej treści i nie powstaje żadne zgłoszenie obsługi.

`recovery.review.pre` jest wywoływany zanim administrator zatwierdzi, odrzuci lub prześle ponownie link odzyskiwania; `context.action` to `approve` / `reject` / `resend`, a dodatkowo otrzymujesz `request` (wiersz zgłoszenia), `user` (wiersz konta), `admin_id`, `admin_username` i `note`. Nadaje się do polityk witryny typu "zgłoszenia wysokiego ryzyka muszą być weryfikowane przez dwie osoby".

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## Weryfikacja człowieka: `auth.human_check`

Jeśli witryna chce użyć PoW, wyzwań od stron trzecich itp. zamiast arytmetycznej CAPTCHA rdzenia, użyj tego filtra:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`: czy tym razem CAPTCHA jest wymagana; przy `false` strona nie pokazuje pola wprowadzania.
- `verified`: wtyczka zakończyła już weryfikację człowieka; przy `true` rdzeń nie sprawdza już CAPTCHA.
- `context.page` to `login` / `register`; `context.stage` to `render` (renderowanie strony) / `verify` (przy wysyłaniu).
- Wartość domyślna to pierwotne zachowanie rdzenia: przy logowaniu decyduje częstotliwość adresów IP, przy rejestracji zawsze wymagana. Zwrócenie czegoś innego niż tablica lub wyrzucenie wyjątku jest traktowane jak wartość domyślna.

## SEO i nagłówki odpowiedzi

### `meta.robots`: sterowanie noindex

Zwróć tablicę dyrektyw. Układ panelu administracyjnego ma domyślnie już `noindex, nofollow`; w przypadku innych stron możesz decydować na podstawie ścieżki:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

Dyrektywy są składane w `<meta name="robots" content="noindex, nofollow">`; pusta tablica oznacza, że ten wiersz nie jest wyprowadzany. `meta.tags` również może zmienić `robots`, ale `meta.robots` jest bardziej jednoznaczny; przy decyzjach zależnych od ścieżki lepiej używać jego.

### `http.headers`: nagłówki odpowiedzi, takie jak CSP i HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` to `view` / `json` / `redirect`. Tablica wartości jest wysyłana jako wiele nagłówków o tej samej nazwie; znaki nowej linii w nazwach i wartościach nagłówków są usuwane.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): przed wyprowadzeniem całej strony HTML; nadaje się do wstrzykiwania skryptów analitycznych lub jednolitej zmiany linków.
- `robots.txt` (`body`): zwróć pełną treść; możesz dodać wpisy `Disallow`.
- `sitemap.xml` (`xml`): zwróć pełny XML.

## Cykl życia żądania

Te hooki nie dotyczą konkretnych funkcji; dają punkty zaczepienia **samego żądania**:

| Hook | Typ | Parametry | Zastosowanie |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | Przed dopasowaniem tras; zwrócenie `false` oznacza, że już wysłałeś odpowiedź i dopasowanie nie jest kontynuowane |
| `route.not_found` | run | `method, path` | Gdy żadna trasa nie pasuje, przed wspólnym kodem 404; zwrócenie `false` oznacza, że sam to obsłużyłeś |
| `api.request` | filter | `params` | Po połączeniu parametrów `/nomen-api` i przed walidacją; parametry można modyfikować |
| `api.response` | filter | `data` | Przed zakodowaniem normalnej odpowiedzi `/nomen-api` |

`request.before` nadaje się do stron konserwacji, blokowania IP i przekierowań całej witryny; `route.not_found` do własnych permalinków i przekierowań starych adresów. Gdy oba zwracają `false`, **musisz samodzielnie wysłać odpowiedź** (`Response::redirect()` / `Response::view()` / `echo` — wszystko działa), w przeciwnym razie odwiedzający zobaczy pustą stronę z kodem 200.

## Powiadomienia o zmianach konta

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`) i `user.deleted` (`userId, username, email`) są wywoływane po pomyślnym wykonaniu odpowiedniej akcji. `source` to `settings` / `recovery` / `email_code`; użyj go, gdy trzeba odróżnić źródło zmiany hasła. Hook awatara podaje tylko nazwę pliku, bez prefiksu `/assets/avatars/`. Te hooki działają po zapisie do bazy danych; hook usuwania konta — przed usunięciem.

## Własne hooki wtyczki

Wtyczka może również udostępniać własne hooki, na które mogą się podpinać inne wtyczki. Najpierw zadeklaruj je w `plugin.json`:

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

Wartość jako ciąg znaków to po prostu opis; przy obiekcie można podać `type` (`run` / `filter`), `args` i `since`.

Zasady:

- Nazwa hooka musi zaczynać się od sluga wtyczki i kropki (`bookmarks.`); rdzeń zapisze do logu nazwy niezgodne z wymogami i je pominie.
- Deklaracja to tylko rejestracja; faktyczne wywołanie to nadal `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- Można je też zarejestrować kodem w `boot`; efekt jest taki sam:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Inne wtyczki subskrybują go jak zwykły hook — można to zapisać w sekcji `hooks` manifestu lub w `boot`.
- `php bin/nomen hooks` wypisuje katalog hooków rdzenia (typy, parametry), słuchaczy **w czasie działania**, które hooki zadeklarowały wtyczki oraz które są przestarzałe; `php bin/nomen hooks bookmarks.saved` pokazuje typ, parametry i słuchaczy pojedynczego hooka. Katalog rdzenia dostarcza `src/HookCatalog.php`, docgen generuje go z `hooks.json`, a CI sprawdza, czy nie jest nieaktualny.

### Zmiana nazwy i oznaczanie jako przestarzałe: `Hooks::alias()`

Gdy trzeba zmienić nazwę hooka, nie usuwaj po prostu starej nazwy — stare wtyczki przestaną działać po cichu. Dodaj alias:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Działa w obie strony: wywołanie nowej nazwy uruchamia starych słuchaczy, a wywołanie starej nazwy uruchamia też nowych; pierwsze użycie starej nazwy zapisze do `error_log` komunikat o przestarzałości. **Parametry muszą pozostać kompatybilne** — alias zmienia tylko nazwę, nie kolejność ani znaczenie parametrów.

## Wszystkie hooki

Pełna lista pogrupowana według domen (typy, parametry, moment i plik wyzwalający) znajduje się w [Referencja hooków](../hooks/index.nomen). Jest ona generowana; jeśli hook zostanie usunięty z kodu, a dokumentacja nie zostanie zaktualizowana, CI zgłosi błąd.

## Debugowanie

Najpierw sprawdź, czy wtyczka została załadowana:

```bash
php bin/nomen plugins list
```

Następnie sprawdź, czy hook został zarejestrowany. Najszybszym sposobem jest tymczasowe wpisanie w pierwszej linii własnej funkcji zwrotnej:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` zapisuje do logu błędów serwera i nie pojawia się na stronie. Po zakończeniu debugowania pamiętaj o usunięciu go.

Jeśli hook nie działa na stronie renderowanej przez Vue, najpierw ustal, która ścieżka renderowania jest używana: `auth.notice` działa na obu ścieżkach, grupa `admin.*` wpływa tylko na dane zwracane przez `/api/admin/*`; pamięć podręczna lub stan frontendu na stronie mogą sprawić, że hook będzie wydawał się nie działać.
