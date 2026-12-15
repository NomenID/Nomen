<h1>Pagina&#39;s en routes</h1>

Een plugin kan op drie manieren adressen aan de buitenwereld aanbieden, elk met een ander doel:

| Manier | Adres | Geschikt voor |
| --- | --- | --- |
| Speciale pagina | `/special/<slug>` | Statuspagina's, uitlegpagina's, controlepagina's voor beheerders |
| Mountpunt + routes | Bepaal je zelf, standaard `/example` | De echte ingang van de plugin; de sitebeheerder kan het pad wijzigen |
| Alleen routes registreren | Vast pad | Interne endpoints, uitvoer van assets, callback-adressen |

## Speciale pagina

Registreren in het manifest is genoeg; routes schrijven hoeft niet:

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

Een slug mag slashes bevatten: `"pages/allpages"` is dan `/special/pages/allpages`. Een eigen prefix van de plugin is niet vereist.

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

- De handler geeft een **HTML-string** terug; de core plaatst die in de shell `templates/special.php` (de shell zorgt voor titel en breadcrumbs).
- `access` is `public`, `auth`, `admin` of `can:bookmarks.manage` (bij meerdere schrijf je `can:a|b`). `auth` geeft bij niet ingelogd 302 naar de inlogpagina met terugkeer-URL; `admin` blokkeert ook niet-beheerders; `can:` vereist ingelogd zijn en de bijbehorende capaciteit hebben.
- `styles` is een lijst met URL's van extra stylesheets die in de head van de pagina verschijnen; de stylesheetbestanden serveer je zelf via routes of mountpunten.
- `title` schrijf je als originele Engelse zin; bij het renderen gaat hij door `t()`.

Het mooie van een speciale pagina is dat je nergens om hoeft te denken: het adres is vast, de navigatie neemt niets in beslag en de shell past bij de skin van de site. **Gebruik een speciale pagina wanneer je kunt, in plaats van zelf routes te bouwen.**

## Mountpunten + routes

Een mountpunt geeft aan welk openbaar adres deze plugin inneemt; de sitebeheerder ziet en wijzigt het op de pagina 'Mountpunten' in de backend:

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

`config` verwijst naar een sleutelnaam in `config/plugins/<slug>.json`. Wanneer de sitebeheerder het pad wijzigt, wordt dat in dat bestand geschreven en leest de plugin het opnieuw:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` geeft `null` terug als de plugin niet is geïnstalleerd; voor eigen gebruik binnen je site kun je gewoon terugvallen op de standaardwaarde.

Routes worden geregistreerd in `boot`; het pad komt uit `basePath()`:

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

### Padparameters

`{name}` komt overeen met één segment (zonder `/`); `{path:.*}` komt overeen met meerdere. Argumenten worden op **naam** aan de handler doorgegeven:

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

De naam moet exact overeenkomen met wat er in `{}` staat. Schrijf je `$name` terwijl de route `{slug}` is, dan krijg je een argumentfout.

Twee vormen:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Middleware

De derde parameter is een middleware-array:

| Naam | Effect |
| --- | --- |
| `auth` | Niet-ingelogde bezoekers krijgen een 302 naar `/login` met een terugkeerlink |
| `admin` | Eist naast `auth` ook een beheerder, anders 403 |
| `can:<capaciteit>` | Vereist dat de huidige gebruiker die capaciteit heeft, anders 403; bij meerdere schrijf je `can:a\|b`, één daarvan is voldoende |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

POST-handlers moeten de CSRF zelf verifiëren (`Csrf::verify()`); de routelaag doet dat niet.

## De twee globale poorten

De twee poorten — ongeverifieerd e-mailadres en 'recoverymodus' — draaien vóór de routes:

- Accounts met een ongeverifieerd e-mailadres krijgen een 302 naar `/activate`. Pluginpagina's staan niet op de whitelist, **reken er dus niet op dat je pagina's aan ongeverifieerde gebruikers aanbiedt**.
- Wanneer de recoverymodus actief is, worden gewone pagina's geblokkeerd, maar blijven de POST-endpoints van je plugin bereikbaar. Waar blokkeren echt nodig is, bepaal je zelf:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Volgorde van routes

Pluginroutes worden **vóór** de routes van de core geregistreerd; een identiek exact pad wordt daardoor door de core overschreven. Daarom:

- Een adres overschrijven kan een plugin niet (dat is bewust zo);
- Een heel brede wildcardroute (zoals `/{path:.*}`) onderschept alle core-adressen — doe dat niet.

## Statische assets

Twee soorten:

1. De map `assets/` + `/plugin-assets/<slug>/<path>`; de core heeft dit al geregistreerd, je hoeft alleen stijlen aan te melden:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Registreer zelf een route om bestanden te serveren (als je rechten moet controleren, of als de bestanden niet onder `assets/` staan). De `/plugin-assets/` van de core serveert alleen whitelist-typen (css, js, afbeeldingen, lettertypen, json); paden kunnen niet buiten `assets/` uitbreken.

Details in [Sjablonen en assets](templates-and-assets.nomen).

## Een volledig voorbeeld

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

`Response::view('@<slug>/<模板>', $数据, 'default')` gebruikt de standaardlayout van de site; wil je dat de plugin een eigen layout meebrengt, schrijf dan `'@<slug>/<布局名>'` — de skin kan die nog steeds overschrijven.
