<h1>API del sito</h1>

`/nomen-api` è un'interfaccia di sola lettura per far recuperare dati ai programmi esterni; i parametri seguono la convenzione di MediaWiki: `action=query` più `meta` / `list` / `titles`. Il core fornisce solo le informazioni del sito; i moduli relativi alle pagine sono registrati dal plugin Pages stesso—anche gli altri plugin possono montare i propri moduli in `boot`.

## Registrazione

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

I quattro metodi di registrazione hanno la stessa firma: `(nome, callback, permesso, descrizione)`. Il permesso ha tre valori:

| Valore | Chi può leggere |
| --- | --- |
| `public` | Leggibile in forma anonima |
| `admin` | Sessione amministratore, oppure `Authorization: Bearer` con token OAuth da amministratore |
| Nome della capacità, es. `users.manage` | L'account della sessione o del token possiede questa capacità (registrala prima con `Permissions::register()`) |

**Un nome di permesso errato provoca direttamente un 500**, non verrà trattato come public. È intenzionale: gli errori di controllo dei permessi devono essere fragorosi.

I nomi delle capacità si registrano nel `boot()` del plugin; la pagina «Permessi» del pannello di amministrazione guadagna una colonna, e decide l'amministratore del sito a quale gruppo assegnarla:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## I quattro tipi di modulo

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

L'array restituito fa direttamente da corpo della risposta.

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

L'array restituito viene fuso in `query`. La chiave `continue` viene sollevata al livello superiore (come in MediaWiki), e il client la usa per passare alla pagina successiva.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);   // slug => 字段
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

Il core compone `query.pages` nell'ordine di `titles`; ciò che manca nella risposta viene marcato `missing`. **L'ordine è garantito dal core**, a te basta fornire l'array.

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

Va a fondersi nello stesso livello di `query`, adatto a «piccole statistiche a livello di sito».

## Parametri

`$params` sono i parametri di query già analizzati: oltre a `action` / `format`, `limit`, `offset`, `titles` ecc. vengono già separati e passati; `titles` è un array (separato da `|`). **Non dare per scontata l'esistenza delle chiavi non passate**, fornisci sempre un valore predefinito.

Per `limit` imposta tu il limite massimo. Non lasciare che una singola richiesta scarichi l'intera tabella—l'API è pubblica e verrà scansionata.

## Errori

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Output uniforme:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` chiama direttamente `exit`, quindi non serve più `return`.

## Operazioni di scrittura

Il core gestisce solo i permessi di **lettura**. Per offrire un'interfaccia di scrittura, validala tu:

- Sessione + CSRF: `Api::requireAdmin()` gestisce i permessi; per il CSRF verifica con `Csrf::verify()`
- Token Bearer: progettalo tu, non riutilizzare i token altrui in `oauth_access_tokens`

Mettere un'interfaccia di scrittura su `/nomen-api` va valutato con attenzione: il suo interruttore generale è pensato per «dati di sola lettura», e quando l'amministratore lo spegne sparisce anche la tua interfaccia di scrittura. Per le operazioni di scrittura di solito è più chiaro aprire una normale rotta separata.

## Interruttore generale

Nelle «Impostazioni» del pannello di amministrazione c'è `api.nomen_api`, attivo di default. Una volta spento, tutto `/nomen-api` risponde 404, compresi i moduli che hai registrato.

`action=help` elenca tutti i moduli attualmente installati—**scrivi bene il testo descrittivo (il quarto parametro)**: è l'unico modo con cui gli altri scoprono il tuo modulo.

## Prova

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

In locale, senza il modo URL amichevoli, il percorso è `/index.php?page=nomen-api&action=...` (vedi [modo senza URL amichevoli](../config.nomen)).

## Lista di controllo

- [ ] Ogni modulo ha una descrizione, comprensibile in `action=help`
- [ ] `limit` ha un tetto massimo
- [ ] `titles` non crasha quando riceve 200 elementi in una volta (query a lotti)
- [ ] I moduli pubblici non espongono dati privati degli utenti (niente email, IP o id interni)
