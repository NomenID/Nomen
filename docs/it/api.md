<h1>API del sito</h1>

`/nomen-api` è un'interfaccia di sola lettura che i programmi usano per leggere i dati; i parametri seguono la convenzione di MediaWiki: `action=query` insieme a `meta` / `list` / `titles`. La risposta è sempre JSON, con forma fissa `{...}`; non viene negoziata con gli header della richiesta.

## Utilizzo di base

```bash
# 列出所有模块
curl -s 'https://你的站点/nomen-api?action=help'

# 站点信息
curl -s 'https://你的站点/nomen-api?action=query&meta=siteinfo'

# 列出页面
curl -s 'https://你的站点/nomen-api?action=query&list=allpages&limit=20'

# 取页面内容
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=content'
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
| `meta=siteinfo` | query | Nome del sito, indirizzo, lingua, versione, skin, elenco dei plugin |
| `meta=version` | query | Versione del programma, versione di PHP, tipo di database |
| `list=allpages` | query | Pagine Pages pubblicate (richiede il plugin Pages) |
| `prop=info` | titles | Metainformazioni della pagina |
| `prop=content` | titles | Contenuto della pagina (Markdown) |

`allpages` / `info` / `content` sono registrati dal plugin Pages; senza Pages questi tre non esistono.

## Limiti di frequenza e permessi

- **120 richieste al minuto per IP su tutto il sito**; oltre questo limite, 429 + `Retry-After`.
- I moduli hanno due livelli di permesso: `public` (anonimo) e `admin` (sessione amministratore, oppure token OAuth Bearer di un amministratore).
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
| `badvalue` | Parametro non valido (ad esempio `format=xml`) |
| `nosuchaction` | Questa action non esiste |
| `ratelimited` | Limite di frequenza raggiunto |
| `api-disabled` | L'interruttore generale è spento |
| `permissiondenied` | Serve un amministratore |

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
  "product": "Nomen",
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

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
