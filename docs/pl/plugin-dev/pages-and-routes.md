<h1>Strony i trasy</h1>

Plugin może udostępniać adresy na zewnątrz na trzy sposoby, każdy o innym zastosowaniu:

| Sposób | Adres | Zastosowanie |
| --- | --- | --- |
| Strona specjalna | `/special/<slug>` | strony statusu, strony wyjaśniające, strony kontrolne dla administratorów |
| Punkt montowania + trasy | ustalasz sam, domyślnie `/example` | główne wejście pluginu; administrator witryny może zmienić ścieżkę |
| Tylko trasy | stała ścieżka | wewnętrzne endpointy, wyjścia zasobów, adresy callback |

## Strona specjalna

Wystarczy zarejestrować ją w manifeście; pisanie tras nie jest potrzebne:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

Slug może zawierać ukośniki: `"pages/allpages"` oznacza `/special/pages/allpages`. Własny prefiks pluginu nie jest wymagany.

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- Funkcja obsługi zwraca **łańcuch HTML**; rdzeń umieszcza go w powłoce `templates/special.php` (powłoka odpowiada za tytuł i breadcrumbs).
- `access` to `public`, `auth`, `admin` lub `can:bookmarks.manage` (dla wielu wpisz `can:a|b`). `auth` przy braku logowania zwraca 302 do strony logowania z adresem powrotu; `admin` blokuje też nie-administratorów; `can:` wymaga zalogowania i posiadania odpowiedniej zdolności.
- `styles` to lista adresów dodatkowych arkuszy stylów, które trafiają do sekcji head strony; pliki arkuszy stylów udostępniasz sam, przez trasy lub punkty montowania.
- `title` piszesz jako oryginalne zdanie angielskie; podczas renderowania przechodzi przez `t()`.

Zaletą strony specjalnej jest to, że o nic nie musisz dbać: adres jest stały, nawigacja niczego nie zajmuje, a powłoka pasuje do skórki witryny. **Używaj strony specjalnej, kiedy możesz, zamiast budować własne trasy.**

## Punkty montowania + trasy

Punkt montowania deklaruje, który publiczny adres zajmuje plugin; administrator witryny widzi go i może zmienić na stronie „Punkty montowania" w panelu:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` wskazuje nazwę klucza w `config/plugins/<slug>.json`. Gdy administrator zmienia ścieżkę, zapisuje się ją w tym pliku, a plugin czyta go ponownie:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` zwraca `null`, gdy plugin nie jest zainstalowany; do własnego użytku w witrynie możesz po prostu wrócić do wartości domyślnej.

Trasy rejestruje się w `boot`; ścieżka pochodzi z `basePath()`:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### Parametry ścieżki

`{name}` dopasowuje jeden segment (bez `/`); `{path:.*}` dopasowuje kilka. Argumenty są przekazywane do funkcji obsługi po **nazwie**:

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

Nazwa musi dokładnie odpowiadać temu, co jest w `{}`. Jeśli napiszesz `$name`, a w trasie jest `{slug}`, dostaniesz błąd argumentu.

Dwie formy:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Middleware

Trzeci parametr to tablica middleware:

| Nazwa | Działanie |
| --- | --- |
| `auth` | Niezalogowani odwiedzający dostają 302 na `/login` z linkiem powrotu |
| `admin` | Oprócz `auth` wymaga również administratora, w przeciwnym razie 403 |
| `can:<zdolność>` | Wymaga, by bieżący użytkownik miał tę zdolność, inaczej 403; dla wielu wpisz `can:a\|b`, wystarczy jedna spełniona |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

Handlery POST muszą same zweryfikować CSRF (`Csrf::verify()`); warstwa tras tego nie robi.

## Dwie globalne bramy

Dwie bramy — niezweryfikowany e-mail i „tryb odzyskiwania" — działają przed trasami:

- Konta z niezweryfikowanym e-mailem dostają 302 na `/activate`. Strony pluginów nie są na białej liście, **więc nie planuj udostępniania stron niezweryfikowanym użytkownikom**.
- Gdy tryb odzyskiwania jest aktywny, zwykłe strony są blokowane, ale endpointy POST pluginu pozostają dostępne. Tam, gdzie blokowanie jest naprawdę potrzebne, zdecyduj sam:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Kolejność tras

Trasy pluginów są rejestrowane **przed** trasami rdzenia, więc identyczna dokładna ścieżka zostanie nadpisana przez rdzeń. Dlatego:

- Plugin nie może nadpisać adresu (to zamierzone);
- Bardzo szeroka trasa wildcard (np. `/{path:.*}`) przechwyci wszystkie adresy rdzenia — nie rób tego.

## Zasoby statyczne

Dwa rodzaje:

1. Katalog `assets/` + `/plugin-assets/<slug>/<path>`; rdzeń już go zarejestrował, wystarczy tylko zgłosić style:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Zarejestruj własną trasę do serwowania plików (gdy potrzebne są kontrole uprawnień albo pliki nie leżą w `assets/`). `/plugin-assets/` rdzenia serwuje tylko typy z białej listy (css, js, obrazy, czcionki, json); ścieżka nie może wydostać się poza `assets/`.

Szczegóły: [Szablony i zasoby](templates-and-assets.nomen).

## Kompletny przykład

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $数据, 'default')` używa domyślnego układu witryny; jeśli chcesz dostarczyć plugin z własnym układem, napisz `'@<slug>/<布局名>'` — skórka nadal może go nadpisać.
