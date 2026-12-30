<h1>API del sito</h1>

`/nomen-api` è un'interfaccia di sola lettura che i programmi usano per leggere i dati; i parametri seguono la convenzione di MediaWiki: `action=query` insieme a `meta` / `list` / `titles`. La risposta è sempre JSON, con forma fissa `{...}`; non viene negoziata con gli header della richiesta. Tutte le descrizioni nell'aiuto, le descrizioni dei moduli e i messaggi di errore sono sempre in inglese, indipendentemente dalla lingua del sito.

## Utilizzo di base

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| Parametro | Descrizione |
| --- | --- |
| `action` | `query` / `help` / action registrate dai plugin; se omesso equivale a `help` |
| `format` | Supporta solo `json` (gli altri valori restituiscono 400) |
| `meta` | Modulo informativo a livello di sito |
| `list` | Modulo elenchi; supporta `limit` / `offset` |
| `titles` / `prop` | Recupera campi per titolo; più valori separati da `\|` |

**I parametri di tipo array vengono scartati** (come `?x[]=1`); tutti i valori sono trattati come stringhe.

## Moduli principali

| Modulo | Forma | Contenuto |
| --- | --- | --- |
| `meta=siteinfo` | query | nome del sito, indirizzo, lingua, versione, logo |
| `meta=version` | query | versione del programma (`product` / `version` / `url`) |
| `list=allpages` | query | Pagine Pages pubblicate (richiede il plugin Pages) |
| `list=search` | query | cerca le pagine pubblicate (richiede il plugin Search) |
| `prop=info` | titles | Metainformazioni della pagina |
| `prop=content` | titles | corpo della pagina con `contentmodel` (`markdown` o `nomencode`) |
| `prop=revisions` | titles | cronologia della pagina (richiede il plugin Pages) |

`allpages` / `info` / `content` / `revisions` sono registrati dal plugin Pages, `search` dal plugin Search; senza il plugin i suoi moduli non esistono. `meta=siteinfo` accetta in `siprop`: `general` / `extensions` / `skins` / `rights`; `rights` restituisce anche `groups`.

Le voci di `allpages` e `info` contengono `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at` e `updated_at`. `prop=revisions` restituisce le versioni dalla più recente alla più vecchia; `content=1` aggiunge corpo e formato di ogni versione. La visibilità della cronologia segue l'impostazione `history` di Pages.

## Limiti di frequenza e permessi

- **120 richieste al minuto per IP su tutto il sito**; oltre questo limite, 429 + `Retry-After`.
- L'accesso può essere `public` (tutti), `admin` (sessione amministratore o token OAuth Bearer di un amministratore), oppure un nome di ability come `users.manage` (l'account della sessione o del token OAuth deve possederla).
- Un modulo di plugin con un nome di permesso scritto male restituisce **subito 500**; non viene fatto passare di default.

## Interruttore generale

`api.nomen_api` si trova nelle Impostazioni del pannello di amministrazione, attivo di default. Una volta disattivato, tutto `/nomen-api` risponde 404, inclusi i moduli registrati dai plugin.

Se il sito usa programmi esterni per dialogare con questa interfaccia, conferma prima di disattivarla.

## Errori

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | Significato |
| --- | --- |
| `badvalue` | parametro non valido (per esempio `format=xml`) |
| `missingparam` | manca un parametro obbligatorio |
| `nosuchaction` | questa action non esiste |
| `unknownmodule` | questo modulo meta / list / prop non esiste |
| `toomanyvalues` | troppi titoli in una richiesta |
| `ratelimited` | limite di frequenza raggiunto |
| `api-disabled` | interruttore principale spento |
| `permissiondenied` | permessi insufficienti |
| `internalerror` | un plugin ha scritto un nome di permesso o un livello di accesso errato |

## Aggiungere i propri moduli

Vedi [Sviluppo plugin / API del sito](plugin-dev/api.nomen).

## Sui siti senza riscrittura degli URL

L'indirizzo diventa:

```
/index.php?page=nomen-api&action=query&list=allpages
```

La parte `page=nomen-api` è la route; i parametri successivi funzionano come nel modo normale.

## Versione e feed di rilascio

Queste due sono piccole interfacce, indipendenti da `/nomen-api`:

| Endpoint | Descrizione |
| --- | --- |
| `GET /api/version` | La versione realmente in esecuzione su questo sito (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | Feed di rilascio ufficiale, fornito dal plugin `official` del sito ufficiale; i siti normali non ce l'hanno di default |

Il feed di rilascio restituisce:

```json
{
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` è ordinato dal più recente; `support` è per versione minore.

`priority` è `security` / `critical` / `normal` / `feature`. Le regole dell'aggiornamento automatico sono in [Aggiornamento automatico](ops/auto-update.nomen).

## Insidie

- **`formatversion`**: la forma della risposta è fissa nello stile di `formatversion=2` (array di oggetti); il parametro `formatversion` non viene riconosciuto.
- **`continue`**: se la lista non entra tutta, viene incluso `continue`; il client lo usa per impaginare, non calcolare l'offset da soli.
- **Troppi titoli in una volta in `titles`**: qualche decina va bene; più di un migliaio va in timeout — procedi a lotti.
- **Moduli `admin` con token OAuth**: il token deve essere emesso da un account amministratore; il token di un utente normale restituisce comunque 403.

## Lista di controllo

- [ ] `action=help` riesce a elencare i moduli
- [ ] I programmi esterni usano `/nomen-api` invece di leggere direttamente il database
- [ ] Il limite di frequenza basta (120 richieste/minuto/IP)
- [ ] Si è concordato prima di spegnere l'interruttore generale
- [ ] I moduli con dati privati sono tutti marcati `admin`
