<h1>Site-API</h1>

`/nomen-api` ist eine schreibgeschützte Schnittstelle zum Abrufen von Daten für externe Programme; die Parameter folgen der MediaWiki-Konvention: `action=query` plus `meta` / `list` / `titles`. Der Kern bringt die Module Site-Informationen und Version mit; seitenbezogene Module registriert das Pages-Plugin selbst — andere Plugins können ihre eigenen Module genauso in `boot` einhängen.

## Registrierung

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

Alle vier Registrierungsmethoden haben dieselbe Signatur: `(name, callback, access, description, parameters)`. `parameters` ordnet einen Parameternamen einer englischen Beschreibung zu und wird in `action=help` angezeigt; Beschreibungen und Fehlermeldungen immer auf Englisch schreiben — die API-Ausgabe wird nicht übersetzt. Die Berechtigung hat drei Werte:

| Wert | Wer lesen kann |
| --- | --- |
| `public` | Jeder kann lesen, auch anonym |
| `admin` | Admin-Sitzung oder `Authorization: Bearer` mit Admin-OAuth-Token |
| Name einer Fähigkeit, z. B. `users.manage` | Das Konto der Sitzung bzw. des Tokens besitzt diese Fähigkeit (zuvor mit `Permissions::register()` registrieren) |

**Ein falscher Berechtigungsname führt direkt zu 500** und wird nicht wie public behandelt. Das ist Absicht: Fehler bei der Berechtigungsprüfung müssen laut sein.

Fähigkeitsnamen werden im `boot()` des Plugins registriert; dann erscheint im Admin-Bereich eine zusätzliche Spalte auf der Seite „Berechtigungen", in der der Site-Betreiber entscheidet, welcher Gruppe die Fähigkeit zugeteilt wird:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## Die vier Modultypen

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

Das zurückgegebene Array wird direkt als Antworttext verwendet.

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

Das zurückgegebene Array wird in `query` eingefügt. Ein `continue`-Schlüssel wird auf die oberste Ebene gehoben (wie bei MediaWiki); der Client nutzt ihn zum Blättern.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);   // slug => Felder
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

Der Kern setzt `query.pages` in der Reihenfolge von `titles` zusammen; nicht enthaltene Einträge werden mit `missing` markiert. **Die Reihenfolge garantiert der Kern** — du musst nur das Array liefern.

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

Wird auf derselben Ebene in `query` zusammengeführt; geeignet für „kleine Statistiken auf Site-Ebene".

## Parameter

`$params` enthält die zusammengeführten rohen String-Parameter (`$_GET` + `$_POST`); `limit`, `offset` usw. musst du selbst parsen und begrenzen. **Nimm nicht an, dass nicht übergebene Schlüssel existieren** — gib allen einen Standardwert. Nur ein `prop`-Callback erhält das aufgeteilte `titles`-Array (durch `|` getrennt).

Begrenze `limit` selbst nach oben. Lass nicht einen einzigen Request die ganze Tabelle ziehen — die API ist öffentlich und wird abgescannt.

## Fehler

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Ausgabe ist einheitlich:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` ruft direkt `exit` auf, also ist kein weiteres `return` nötig.

## Schreiboperationen

Der Kern übernimmt nur die**Lese**berechtigung. Für Schreibschnittstellen musst du selbst prüfen:

- Sitzung + CSRF: `Api::requireAdmin()` übernimmt die Berechtigung; CSRF selbst mit `Csrf::verify()` prüfen
- Bearer-Token: selbst entwerfen; nicht die Tokens anderer aus `oauth_access_tokens` wiederverwenden

Schreibschnittstellen unter `/nomen-api` solltest du mit Bedacht platzieren: Der globale Schalter dafür ist für „nur lesende Daten" gedacht; wenn der Site-Betreiber ihn ausschaltet, verschwinden auch deine Schreibschnittstellen. Für Schreiboperationen ist meist eine separate normale Route klarer.

## Globaler Schalter

In den „Einstellungen" des Admin-Bereichs gibt es `api.nomen_api`, standardmäßig aktiviert. Ist er deaktiviert, antwortet das gesamte `/nomen-api` mit 404, einschließlich deiner registrierten Module.

`action=help` listet jedes installierte Modul mit Beschreibung, Berechtigung und Parameterdoku — **schreibe Beschreibung (viertes Argument) und Parameterdoku (fünftes Argument) auf Englisch**; Beschreibungen und Fehlermeldungen laufen nicht durch `t()`.

## Ausprobieren

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Ohne Pretty-URLs vor Ort lautet der Pfad `/index.php?page=nomen-api&action=...` (siehe [Modus ohne Pretty-URLs](../config.nomen)).

## Checkliste

- [ ] Jedes Modul hat eine Beschreibung, die in `action=help` verständlich ist
- [ ] `limit` hat eine Obergrenze
- [ ] `titles` mit 200 Einträgen auf einmal crasht nicht (in Batches abfragen)
- [ ] Öffentliche Module legen keine Nutzerdaten offen (weder E-Mail noch IP noch interne IDs)
