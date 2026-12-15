<h1>Pagine e rotte</h1>

Un plugin può esporre indirizzi verso l'esterno in tre modi, con scopi diversi:

| Modo | Indirizzo | Adatto per |
| --- | --- | --- |
| Pagina speciale | `/special/<slug>` | Pagine di stato, pagine illustrative, pagine di verifica per gli amministratori |
| Punto di mount + rotta | Lo decidi tu; di default `/example` | L'ingresso ufficiale del plugin; l'amministratore del sito potrebbe modificare il percorso |
| Solo registrazione della rotta | Percorso fisso | API interne, erogazione di risorse, indirizzi di callback |

## Pagina speciale

Basta registrarla nel manifest; non serve scrivere rotte:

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

Lo slug può contenere barre; `"pages/allpages"` diventa `/special/pages/allpages` e non è obbligatorio usare il prefisso del plugin stesso.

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

- La funzione handler restituisce una **stringa HTML**; il core la inserisce nell'involucro `templates/special.php` (titolo e breadcrumb li gestisce l'involucro).
- `access` è `public`, `auth`, `admin` oppure `can:bookmarks.manage` (per più voci scrivi `can:a|b`). `auth` senza login fa 302 alla pagina di login con l'URL di ritorno; `admin` blocca anche i non amministratori; `can:` richiede di essere loggati e di possedere la capacità corrispondente.
- `styles` è l'elenco degli indirizzi dei fogli di stile aggiuntivi che finiscono nell'head della pagina; i file di stile li eroghi tu tramite una rotta o un punto di mount.
- `title` si scrive con la frase originale in inglese; durante il rendering passa attraverso `t()`.

Il vantaggio della pagina speciale è che non devi gestire nulla: indirizzo fisso, nessuno spazio nella navigazione, involucro coerente con lo skin del sito. **Se una pagina speciale basta, non creare una rotta tua.**

## Punto di mount + rotta

Il punto di mount dichiara "quale indirizzo pubblico occupa questo plugin"; l'amministratore del sito può vederlo e modificarlo nella pagina "punti di accesso" del pannello di amministrazione:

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

`config` si riferisce al nome di una chiave dentro `config/plugins/<slug>.json`. Quando l'amministratore cambia il percorso, il valore viene scritto in quel file e il plugin lo rilegge:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` restituisce `null` se il plugin non è installato; per l'uso interno al tuo sito puoi ripiegare sul valore predefinito.

Le rotte vanno registrate in `boot`, prendendo il percorso da `basePath()`:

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

### Parametri di percorso

`{name}` corrisponde a un segmento (senza `/`); `{path:.*}` corrisponde a più segmenti. I parametri vengono passati alla funzione handler per **nome**:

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

Il nome deve coincidere esattamente con quello dentro `{}`. Scrivere `$name` quando la rotta usa `{slug}` produce un errore di parametro.

Due modi di scriverla:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Middleware

Il terzo parametro è un array di middleware:

| Nome | Effetto |
| --- | --- |
| `auth` | Reindirizza con 302 chi non ha effettuato l'accesso a `/login`, con indirizzo di ritorno |
| `admin` | Oltre a `auth`, richiede anche l'amministratore; altrimenti 403 |
| `can:<capacità>` | Richiede che l'utente corrente possieda questa capacità, altrimenti 403; per più voci scrivi `can:a\|b`, basta che una sia soddisfatta |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

Nelle funzioni handler POST devi verificare tu stesso il CSRF (`Csrf::verify()`); il livello delle rotte non lo fa.

## Due cancelli globali

I due cancelli — email non verificata e "modalità di recupero" — vengono eseguiti prima delle rotte:

- Gli account con email non verificata ricevono un 302 verso `/activate`. Le pagine dei plugin non sono nella whitelist, **quindi non aspettarti di servire pagine agli utenti non verificati**.
- Quando la modalità di recupero è attiva, le pagine normali vengono bloccate, ma gli endpoint POST del plugin restano raggiungibili. Dove serve davvero bloccare, valuta tu:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Ordine delle rotte

Le rotte dei plugin vengono registrate **prima** di quelle del core; i percorsi esatti con lo stesso nome vengono sovrascritti dal core. Quindi:

- Se vuoi sovrascrivere un indirizzo, un plugin non può farlo (è voluto);
- Definire una rotta wildcard troppo ampia (per esempio `/{path:.*}`) intercetterebbe tutti gli indirizzi del core; non farlo.

## Risorse statiche

Due tipi:

1. Directory `assets/` + `/plugin-assets/<slug>/<path>` — il core la registra già; basta registrare gli stili:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Registrare una rotta propria per servire file (quando serve un controllo dei permessi, oppure il file non sta sotto `assets/`). Il `/plugin-assets/` del core serve solo i tipi in whitelist (css, js, immagini, font, json); il percorso non può uscire da `assets/`.

Dettagli in [Template e risorse](templates-and-assets.nomen).

## Un esempio completo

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

`Response::view('@<slug>/<模板>', $数据, 'default')` usa il layout predefinito del sito; se vuoi che il plugin porti un layout proprio, scrivi `'@<slug>/<布局名>'` e lo skin potrà comunque sovrascriverlo.
