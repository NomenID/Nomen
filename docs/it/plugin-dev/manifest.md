<h1>Campi del manifest</h1>

`plugin.json` è JSON rigoroso (niente commenti `//` — una sola riga sbagliata e l'intero plugin non si carica). Come minimo servono `name`, `version` e almeno uno tra `autoload` / `boot`; il resto lo aggiungi secondo necessità.

Il manifest dello scheletro (skeleton):

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## Panoramica dei campi

| Campo | Tipo | Descrizione |
| --- | --- | --- |
| `name` | Stringa | Nome visualizzato, elencato su `/special/version` |
| `version` | Stringa | La versione propria del plugin, indipendente dalla versione del nucleo |
| `description` | Stringa | **Scrivilo come frase sorgente in inglese**; al rendering passa da `t()`; le traduzioni vanno in `i18n/<lingua>.json` |
| `license` | Stringa | Identificatore SPDX, ad esempio `Apache-2.0`, `GPL-3.0-only` |
| `author` | Array | Nome(i) dell'autore, uno o più |
| `homepage` | Stringa | URL della pagina di presentazione del plugin, linkata da `/special/version` |
| `requires.Nomen` | Stringa | Vincolo di versione come `>=1.2.0`, `>=1.5`; se non rispettato, l'intero plugin viene saltato |
| `requires.php` | Array | Estensioni PHP richieste; se ne manca una, viene saltato, es. `["curl", "fileinfo"]` |
| `autoload` | Oggetto | PSR-4: prefisso dello spazio dei nomi → directory, relativa alla radice del plugin |
| `boot` | Array | `[classe, metodo]`, chiamato una volta dopo tutte le registrazioni |
| `hooks` | Oggetto | Nome evento → callback, vedi [Hook](hooks.nomen) |
| `nomenCode` | Oggetto | Registrare tag / funzioni / direttive NomenCode nel manifest |
| `provides` | Oggetto | Hook che attiverai tu → descrizione; devono iniziare con lo slug del plugin più un punto; vedi [I tuoi hook](hooks.md#i-tuoi-hook) |
| `specialPages` | Oggetto | Pagine `/special/<slug>` |
| `adminPages` | Oggetto | Pagine `/admin/<slug>` |
| `mounts` | Oggetto | Dichiarazioni di punti di montaggio pubblici; la pagina «Punti di montaggio dei plugin» dell'amministrazione mostra e modifica i percorsi |
| `requires.plugins` | Oggetto | Altri plugin da cui dipendi, che determinano l'ordine di caricamento; se mancano, non viene caricato |
| `requires.message` | Stringa | Spiegare i prerequisiti in NomenCode; senza, l'amministrazione elenca lo stato automaticamente dalle dipendenze |
| `permissions` | Oggetto | Dichiarare capacità (abilities) e concessioni predefinite |
| `settings` | Oggetto | Dichiarare i campi di configurazione; il nucleo li valida e li salva |
| `assets` | Oggetto | Dichiarare stili / script con dipendenze e condizioni di pagina |
| `schedule` | Oggetto | Dichiarare attività pianificate |
| `lifecycle` | Oggetto | Callback di abilitazione / disabilitazione / aggiornamento / disinstallazione |

## I due tipi di requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

Il confronto delle versioni usa il `version_compare` di PHP; tutte le forme come `>=`, `<` e `^` sono riconosciute. Nei numeri di versione quick-build (`1.5.0+qb.20261112`) la parte dopo `+` viene rimossa prima del confronto, quindi sviluppare contro una versione qb non richiede modifiche ai vincoli.

**Un requisito non soddisfatto non produce una pagina di errore** — solo una riga in `error_log`, e `php bin/nomen plugins list` mostra `non abilitato` o `abilitato ma caricamento non riuscito`. Se ti chiedi perché un plugin non reagisce, inizia da qui.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

Il prefisso deve terminare con `\\` (una barra rovesciata con escape nel JSON). La classe `Nomen\Plugin\Example\Hooks` corrisponde a `src/Hooks.php`. Nome file e nome classe devono coincidere esattamente, maiuscole incluse — Linux è sensibile alle maiuscole, e i test in minuscolo su Windows ingannano.

Un plugin può registrare più prefissi, oppure scriverne uno che non ha bisogno di alcuna directory `src/` (funzioni hook pure scritte dentro `boot`).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

Ordine di registrazione: `autoload` → `hooks` → `provides` (solo registrazione) → `specialPages` → `adminPages` → `mounts` → **`boot`**. Quindi `boot` può usare direttamente tutto ciò che è già registrato, ma il codice nei hook non può dare per scontato che `boot` sia già stato eseguito (viene eseguito per ultimo).

`boot` è adatto per: registrare rotte (`Plugins::route()`), registrare pagine di amministrazione (`Admin::page()`), registrare comandi (`Plugins::command()`) e registrare driver di cache (`Cache::registerDriver()`).

Non adatto per: query al database, invio di email, scrittura di log. `boot` viene eseguito a ogni richiesta.

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- L'indirizzo è `/special/<slug>`; lo slug è la chiave qui.
- `title` va scritto come frase sorgente in inglese e passa da `t()` al rendering.
- `access` può essere `public`, `auth`, `admin` oppure `can:bookmarks.manage` (per più capacità scrivi `can:a|b`). `admin` richiede di essere loggati e amministratori; `can:` richiede di essere loggati e di possedere quella capacità; altrimenti 302 alla pagina di login o 403.
- `handler` restituisce una stringa HTML; il nucleo la inserisce nel guscio della pagina speciale (`templates/special.php`).

Dettagli in [Pagine e rotte](pages-and-routes.nomen).

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` come stringa è il testo del menu; come `false` la pagina resta fuori dal menu (raggiungibile solo direttamente su `/admin/<slug>`).
- `ability` è la capacità necessaria per vedere la pagina e chiamare gli endpoint dati; se omessa si richiede solo `admin.access`. Menu, endpoint della pagina e controller vengono bloccati tutti da essa.
- `group` è il nome del gruppo nella barra laterale; senza, la pagina resta piatta accanto alle pagine del nucleo.
- Più piccolo è `order`, più avanti appare.

Dettagli in [Pagine di amministrazione](admin-pages.nomen).

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

Un punto di montaggio è una **dichiarazione di un punto di ingresso pubblico**, non una rotta. La sua funzione: la pagina «Punti di montaggio dei plugin» dell'amministrazione elenca quale indirizzo occupa il plugin e il proprietario del sito può cambiare il percorso; la modifica viene riscritta in `config/plugins/<slug>.json` e il plugin la rilegge con `Plugins::config()`.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

Le rotte vere vengono comunque registrate in `boot` con `Plugins::route()`, prendendo il percorso da `mountUrl()` — non scriverlo a mano.

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- All'avvio l'ordine viene ordinato secondo questa tabella; i plugin da cui dipendi si caricano per primi.
- Una dipendenza non installata, non abilitata o con versione non soddisfatta significa: **questo plugin non si carica affatto**; il motivo appare in `error_log` e in `plugins list`.
- I vincoli si scrivono come `requires.Nomen`: `>=1.4`, `^1.4`, `~1.4.2`; la stringa vuota significa qualsiasi versione.
- Le integrazioni che «funzionano se c'è, e girano bene anche senza» non vanno qui; decidi con `class_exists` / hook.

## requires.message

Opzionale, un pezzo di NomenCode che spiega perché servono questi plugin. La pagina `/special/plugins` dell'amministrazione lo renderizza come testo descrittivo; senza: con dipendenze vengono elencate etichette di stato (abilitato / non installato / versione troppo vecchia / caricamento non riuscito), e senza dipendenze appare «nessun requisito dei plugin».

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` va scritto come frase sorgente in inglese e passa da `t()` prima del rendering; per tradurlo, copia l'intera frase (inclusa la sintassi `{}`) nel `i18n/<lingua>.json` proprio del plugin. La sintassi è in [NomenCode](../nomencode.nomen).

## nomenCode

Un plugin può registrare la propria sintassi NomenCode senza toccare il nucleo. Una volta installato, abilitato e con l'autoload agganciato, il nucleo lo registra da questa tabella:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}`, callback `($inner, $context)`.
- `functions`: `{references}` / `{references:arg|arg}`, callback `($args, $context)`.
- `directives`: `@cite|...`, valori uguali alle opzioni di `NomenCode::registerDirective()`; per uso nudo scrivi `"bare": true`.
- Un callback che restituisce una stringa viene escapato come testo semplice; restituire `['html' => ...]` lo emette così com'è.
- Puoi anche chiamare `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` direttamente in `boot`; stesso effetto. La sintassi è in [NomenCode](../nomencode.nomen).

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- I nomi delle capacità usano lettere minuscole, cifre e punti; si consiglia un prefisso del plugin (`bookmarks.`) per evitare collisioni con il nucleo o altri plugin.
- `label` / `description` sono chiavi di dizionario, passano da `t()` al rendering.
- `defaults` riempie solo i vuoti dove nessuno ha deciso: le regole scritte nell'amministrazione e `config/permissions.php` lo superano entrambe. Un aggiornamento del plugin che cambia i valori predefiniti non ripristinerà silenziosamente le scelte del proprietario.
- La valutazione resta basata solo sulla capacità: nel middleware della rotta scrivi `['can:bookmarks.manage']`, oppure nel codice `Gate::can('bookmarks.manage')`. Per una qualsiasi capacità usa `Gate::canAny()` / `Gate::userCanAny()` o il middleware `can:a|b`.
- Per la valutazione della proprietà, in `boot` chiama `Permissions::register('bookmarks.edit', [...], $checker)`, oppure usa direttamente `Permissions::owns()`.
- L'hook di filtro `gate.groups` può aggiungere o rimuovere gruppi all'utente in base a fonti esterne; `permissions.changed` scatta dopo modifiche a regole, ruoli, gruppi personalizzati e appartenenze, per svuotare la cache o sincronizzare sistemi esterni. Entrambi si usano solo nel codice dei plugin lato server.

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| Chiave | Descrizione |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | Usato quando non è stato salvato alcun valore; un valore non valido ricade sul predefinito del tipo e viene registrato |
| `label` / `description` | Chiavi di dizionario |
| `required` | Rifiuta il salvataggio quando viene inviato vuoto |
| `secret` | Non viene ripresentato negli export dell'amministrazione; appare solo una maschera |
| `min` / `max` | Intervallo per i campi numerici |
| `max_length` | Lunghezza di troncamento per le stringhe |
| `pattern` | La regex che la stringa deve rispettare, es. `/^[a-z0-9-]+$/` |
| `options` | Valori candidati per `enum` |

I valori vivono in `config/plugins/<slug>.settings.json`, non nella directory del plugin, quindi un aggiornamento del plugin non li sovrascrive. Lettura e scrittura:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

Anche la riga di comando può cambiarli:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- I percorsi sono relativi alla directory `assets/` del plugin; `styles` accetta solo `.css` e `scripts` solo `.js`.
- `deps` garantisce l'ordine puntando a un altro file dello stesso tipo; un refuso viene solo registrato, la risorsa non va persa.
- `when` è un jolly di percorso, `*` corrisponde a qualsiasi carattere; senza, viene caricato in tutto il sito. `/admin*` corrisponde sia a `/admin` sia a `/admin/users`.
- Più piccolo è `priority`, prima viene emesso; il confronto avviene solo tra risorse senza relazione di dipendenza.
- Puoi anche continuare a registrare dinamicamente in `boot` con `Plugins::style()` / `Plugins::script()`; i due modi si fondono e vengono deduplicati.

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- Gli id di attività senza punto ricevono automaticamente un prefisso `<slug>.`; `every` è in secondi, minimo 30.
- `daily_at` usa il `HH:MM` del fuso orario del sito; scegli o questo o `every`.
- Le attività compaiono nell'elenco attività della pagina di configurazione dell'amministrazione e vengono eseguite anche da `php bin/nomen schedule run`.
- Per più controllo (registrazione dinamica, attività condizionali), l'hook `schedule.tasks` resta disponibile.

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- Girano solo da `php bin/nomen plugins enable/disable/upgrade/uninstall`; le richieste normali non li toccano.
- Ordine: migrazioni → `install` (solo la prima volta) → `enable`. `enable` riceve un argomento che dice se è la prima installazione.
- `upgrade($from, $to)` viene chiamato solo quando cambia la versione del manifest; il `$purge` di `uninstall($purge)` significa che il proprietario del sito ha chiesto di ripulire la configurazione del sito.
- Un'eccezione in un callback interrompe l'abilitazione / disabilitazione; l'elenco `enabled` non viene scritto.
- Dettagli e rollback in [Ciclo di vita](lifecycle.nomen).

## Errori comuni

| Sintomo | Causa |
| --- | --- |
| L'elenco dei plugin mostra `abilitato ma caricamento non riuscito` e il log dice «non richiamabile» | Un nome di classe o metodo in `hooks` è sbagliato, oppure il prefisso `autoload` non corrisponde al `namespace` |
| Le modifiche non hanno effetto | I file esistono ma non sono stati aggiunti a `enabled`; oppure opcache non è stato aggiornato |
| `plugin.json` dichiara `specialPages` eppure 404 | Se le maiuscole della chiave sono giuste, controlla se `handler` è richiamabile; gli slug delle pagine speciali corrispondono in minuscolo |
| La descrizione è ancora in inglese sul sito cinese | `i18n/zh-hans.json` manca di questa voce; la chiave di `description` è la frase sorgente inglese stessa |

Leggendo configurazione / variabili d'ambiente, per le chiavi dove 0 è un valore legittimo (come un limite superiore di un interruttore) **non usare `?:` come fallback** — in PHP `"0"` è falsy, quindi un 0 impostato dall'utente ricade silenziosamente sul valore predefinito senza che si veda alcun errore. Usa `??` per gli array e un controllo esplicito di vuotezza per le variabili d'ambiente:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
