<h1>API witryny</h1>

`/nomen-api` to interfejs tylko do odczytu, dzięki któremu programy zewnętrzne pobierają dane; parametry są zgodne z konwencją MediaWiki: `action=query` plus `meta` / `list` / `titles`. Rdzeń dostarcza moduły informacji o witrynie i wersji; moduły stron rejestruje sama wtyczka Pages — inne wtyczki mogą w ten sam sposób podpiąć swoje moduły w `boot`.

## Rejestracja

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

Cztery metody rejestracji mają tę samą sygnaturę: `(name, callback, access, description, parameters)`. `parameters` mapuje nazwę parametru na angielski opis i pojawia się w `action=help`; opisuj i pisz błędy po angielsku — wynik API nie jest tłumaczony. Dostęp ma trzy wartości:

| Wartość | Kto może czytać |
| --- | --- |
| `public` | Może czytać każdy anonimowo |
| `admin` | Sesja administratora lub `Authorization: Bearer` z tokenem OAuth administratora |
| Nazwa możliwości, np. `users.manage` | Konto przypisane do sesji lub tokena ma tę możliwość (najpierw zarejestruj ją przez `Permissions::register()`) |

**Błędna nazwa uprawnienia od razu daje 500** i nie zostanie potraktowana jak public. To zamierzone: błędy w sprawdzaniu uprawnień muszą być głośne.

Nazwy możliwości rejestruje się w `boot()` pluginu; na stronie «Uprawnienia» w panelu administracyjnym pojawi się wtedy dodatkowa kolumna, a o tym, której grupie ją przyznać, decyduje administrator witryny:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## Cztery typy modułów

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

Zwrócona tablica jest bezpośrednio treścią odpowiedzi.

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

Zwrócona tablica jest włączana do `query`. Klucz `continue` jest wynoszony na najwyższy poziom (tak samo jak w MediaWiki), a klient używa go do przechodzenia między stronami.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

Rdzeń składa `query.pages` w kolejności z `titles`; pozycje, których brak w odpowiedzi, oznacza `missing`. **Kolejność gwarantuje rdzeń**, ty tylko podajesz tablicę.

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

Wchodzi do tej samej warstwy co `query`; nadaje się do „niewielkich statystyk na poziomie witryny”.

## Parametry

`$params` zawiera połączone surowe parametry tekstowe (`$_GET` + `$_POST`); sam parsuj i ograniczaj `limit`, `offset` itd. **Nie zakładaj, że nieprzesłane klucze istnieją** — nadaj wszystkim domyślne wartości. Tylko callback `prop` dostaje podzieloną tablicę `titles` (po `|`).

`limit` samemu obetnij górną granicą. Nie pozwól, by jedno zapytanie wyciągało całą tabelę—API jest publiczne, będzie skanowane.

## Błędy

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Wyjście jest ujednolicone:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` bezpośrednio wywołuje `exit`, więc nie trzeba już `return`.

## Operacje zapisu

Rdzeń zajmuje się tylko uprawnieniami do **odczytu**. Jeśli chcesz udostępnić interfejs zapisu, waliduj sam:

- Sesja + CSRF: `Api::requireAdmin()` zajmuje się uprawnieniami; CSRF weryfikuj sam przez `Csrf::verify()`
- Tokeny Bearer: zaprojektuj je sam, nie używaj cudzych tokenów z `oauth_access_tokens`

Umieszczenie interfejsu zapisu na `/nomen-api` wymaga zastanowienia: jego główny przełącznik jest zaprojektowany dla „danych tylko do odczytu” i gdy administrator go wyłączy, twój interfejs zapisu zniknie razem z nim. Jeśli potrzebujesz operacji zapisu, zwykle jaśniej jest otworzyć osobną, zwykłą trasę.

## Główny przełącznik

W «Ustawieniach» panelu administracyjnego jest `api.nomen_api`, domyślnie włączony. Po wyłączeniu cały `/nomen-api` zwraca 404, łącznie z modułami, które zarejestrowałeś.

`action=help` wymienia każdy zainstalowany moduł z opisem, dostępem i dokumentacją parametrów — **opis (czwarty argument) i dokumentację parametrów (piąty argument) pisz po angielsku**; opisy i komunikaty błędów nie przechodzą przez `t()`.

## Spróbuj

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Gdy lokalnie nie ma trybu przyjaznych adresów, ścieżka to `/index.php?page=nomen-api&action=...` (zobacz [tryb bez przyjaznych adresów](../config.nomen)).

## Lista kontrolna

- [ ] Każdy moduł ma opis, zrozumiały w `action=help`
- [ ] `limit` ma górną granicę
- [ ] `titles` nie wywala się przy 200 pozycjach naraz (zapytania partiami)
- [ ] Publiczne moduły nie zawierają prywatności użytkowników (e-mail, IP, wewnętrzne id—nie ujawniaj)
