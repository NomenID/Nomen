<h1>Site-API</h1>

`/nomen-api` is een alleen-lezeninterface waarmee externe programma's gegevens kunnen opvragen; de parameters volgen de MediaWiki-conventie: `action=query` plus `meta` / `list` / `titles`. De kern levert de modules site-informatie en versie; paginagerelateerde modules registreert de Pages-plugin zelf — andere plugins koppelen hun eigen modules op dezelfde manier in `boot`.

## Registratie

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

Alle vier registratiemethoden hebben dezelfde signatuur: `(name, callback, access, description, parameters)`. `parameters` koppelt een parameternaam aan een Engelse beschrijving en verschijnt zo in `action=help`; schrijf beschrijvingen en foutmeldingen in het Engels — API-uitvoer wordt niet vertaald. Toegang kent drie waarden:

| Waarde | Wie kan lezen |
| --- | --- |
| `public` | Voor iedereen leesbaar, ook zonder account |
| `admin` | Administratorsessie, of `Authorization: Bearer` met een admin-OAuth-token |
| Naam van een capability, bijv. `users.manage` | Het account achter de sessie of het token heeft deze capability (eerst registreren met `Permissions::register()`) |

**Een verkeerde rechtennaam levert direct een 500 op** en wordt niet als public behandeld. Dat is bewust: fouten in de rechtencontrole moeten klinken.

Capability-namen worden in de plugin-`boot()` geregistreerd; de pagina «Rechten» in het beheerspaneel krijgt dan een kolom extra, en de sitebeheerder bepaalt welke groep hem krijgt:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## De vier modulestypen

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

De teruggegeven array dient direct als response-body.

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

De teruggegeven array wordt in `query` verwerkt. Een `continue`-sleutel wordt naar het hoogste niveau gehesen (net als bij MediaWiki); de client gebruikt hem om verder te bladeren.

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

De core bouwt `query.pages` op in de volgorde van `titles`; items die niet in de terugkeer zitten worden gemarkeerd met `missing`. **De volgorde garandeert de core**; jij hoeft alleen de array aan te leveren.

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

Gaat in dezelfde laag als `query` zitten; geschikt voor «kleine statistieken op siteniveau».

## Parameters

`$params` bevat de samengevoegde ruwe stringparameters (`$_GET` + `$_POST`); `limit`, `offset` enzovoort moet je zelf parsen en begrenzen. **Neem niet aan dat niet-meegestuurde sleutels bestaan** — geef ze allemaal een standaardwaarde. Alleen een `prop`-callback krijgt de opgesplitste `titles`-array (gesplitst op `|`).

Voor `limit` leg je zelf een maximum op. Laat één aanvraag niet de hele tabel wegslepen—de API is openbaar en wordt gescand.

## Fouten

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Uniforme uitvoer:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` doet direct `exit`, dus je hoeft niet meer te `return`en.

## Schrijfoperaties

De core verzorgt alleen **lees**-rechten. Wil je een schrijfinterface aanbieden, valideer dan zelf:

- Sessie + CSRF: `Api::requireAdmin()` regelt de rechten; CSRF verifieer je zelf met `Csrf::verify()`
- Bearer-tokens: ontwerp ze zelf, gebruik niet de tokens van anderen uit `oauth_access_tokens`

Een schrijfinterface op `/nomen-api` zetten verdient overleg: de hoofdschakelaar ervan is ontworpen voor «alleen-lezen data», en als de beheerder hem uit zet verdwijnt ook jouw schrijfinterface. Voor schrijfoperaties is meestal een aparte, gewone route duidelijker.

## Hoofdschakelaar

In «Instellingen» van het beheerspaneel staat `api.nomen_api`, standaard aan. Als hij uit gaat, geeft de hele `/nomen-api` een 404, ook de modules die jij hebt aangemeld.

`action=help` toont elk geïnstalleerd module met beschrijving, toegang en parameterdocumentatie — **schrijf de beschrijving (vierde argument) en parameterdocumentatie (vijfde argument) in het Engels**; beschrijvingen en foutmeldingen lopen niet door `t()`.

## Probeer

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Zonder modus voor URL-rewriting is het pad `/index.php?page=nomen-api&action=...` (zie [modus zonder URL-rewriting](../config.nomen)).

## Checklist

- [ ] Elke module heeft een omschrijving die in `action=help` te begrijpen is
- [ ] `limit` heeft een maximum
- [ ] `titles` overleeft 200 items tegelijk (in delen opvragen)
- [ ] Openbare modules bevatten geen gebruikersprivacy (e-mail, IP en interne id's niet lekken)
