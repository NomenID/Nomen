<h1>Cache</h1>

La cache è un livello di accelerazione, non un archivio dati. **Se la cache si guasta, le pagine non devono dare errori: diventano solo più lente.**

## Quattro backend

Nel pannello di amministrazione: «Impostazioni» → «Cache»:

| Valore | Descrizione |
| --- | --- |
| `auto` (predefinito) | Usa Redis se disponibile, altrimenti i file |
| `redis` | Redis forzato; se non disponibile ricade sui file |
| `file` | File, salvati in `data/cache/` |
| `db` | Tabella di database `cache_items` |

Il numero del database Redis proviene da `redis.db` in `config/app.php`; `REDIS_DB` in `.env` può sovrascriverlo. Quando più programmi girano sullo stesso Redis, **assegna un database diverso a ogni sito**: se i numeri di database coincidono, anche con chiavi prefissate si evita solo la cancellazione accidentale, ma non si evita che operazioni come `SCAN` e `DBSIZE` vedano le chiavi degli altri.

I plugin possono registrare un proprio driver:

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

Il driver implementa `Nomen\Src\Cache\Driver` (`get` / `put` / `forget`; in caso di miss restituisce `null`). Per supportare lo svuotamento in un clic dal pannello, implementa anche `flush()` di `Nomen\Src\Cache\Flushable`; **cancella solo le proprie chiavi**.

## Catena di ricaduta

```
选中的后端 → file → none
```

Ogni ricaduta scrive una riga `[cache] ... 不可用` nel log degli errori. `none` non è uno stato di errore: tutto funziona normalmente, semplicemente si interroga davvero ogni volta.

**Perché ricadere sui file invece di rinunciare del tutto**: la cache su file non ha dipendenze esterne e difficilmente si guasta. Se Redis si guasta, il sito non deve guastarsi con lui.

## Cosa viene attualmente memorizzato nella cache

| Contenuto | Chiave | TTL |
| --- | --- | --- |
| Pagina versione `/special/version` | `special:version:<locale>` | 60 secondi |
| Controllo «ultima versione stabile» | `update_check.latest` | 30 minuti |
| Elenco pagine di Pages | `pages:v<代次>:all:<public\\|drafts>` | 10 minuti |
| HTML del contenuto Pages + sommario | `pages:md:v<版本>:<正文哈希>` | 7 giorni |
| Risultati di ricerca (con il plugin search installato) | `search:<sha1>` | `cache_ttl`, di default 300 secondi |

La pagina versione deve leggere i manifest e i file di licenza di plugin e skin; 60 secondi di cache bastano per evitare scansioni ripetute. **La chiave include la locale**: prima mancava e cambiando lingua l'intera pagina diventava in inglese (corretto nella 1.3.5).

La cache del contenuto di Pages usa come chiave l'**hash del contenuto**: cambiare anche un solo carattere crea una chiave nuova, e le vecchie voci scadono da sole.

## Come si invalida quando il contenuto cambia

La creazione, la modifica, l'eliminazione, l'importazione e i cambiamenti al menu del sommario di Pages chiamano tutti `Cache::bump('pages')`: il numero di generazione aumenta di 1, e tutte le vecchie chiavi `pages:v<代次>:*` smettono subito di essere trovate, senza doverle cercare una a una. Il TTL è solo una rete di sicurezza.

Se un plugin deve memorizzare nella cache un gruppo di dati che si invalida tutto insieme a ogni modifica, si fa allo stesso modo:

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// 数据改动后
Cache::bump('bookmarks');
```

## Svuotare la cache

Nel pannello: «Impostazioni» → «Cache» → «Svuota cache». Svuota solo le chiavi sotto il **prefisso del sito corrente**:

- File: elimina `data/cache/*.cache`
- Database: svuota `cache_items`
- Redis: individua con `SCAN` le chiavi `nomen:cache:<站点哈希>:*` e le elimina; **niente `FLUSHDB`** — nello stesso database potrebbero esserci altri programmi

Se il backend del driver di un plugin non implementa `Flushable`, il pannello avvisa che non è supportato e non finge di aver svuotato.

Operazione equivalente da riga di comando:

```bash
# 文件缓存
rm -rf data/cache/*

# Redis：只清本站前缀（库编号在 .env 的 REDIS_DB）
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<站点哈希>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

Quando serve svuotare:

- Dopo un aggiornamento, la pagina versione mostra ancora il numero vecchio (si può anche aspettare 60 secondi).
- Il manifest di un plugin o skin è cambiato ma la pagina versione non è aggiornata.
- È stato cambiato il backend della cache e i vecchi file di cache non vengono più letti (si può eliminare a mano `data/cache/`).

## Capacità e riutilizzo dello spazio

La cache non deve far crollare il sito per «scritture piene». I tre livelli hanno ciascuno un limite:

| Backend | Modalità di riutilizzo |
| --- | --- |
| `file` | A ogni scrittura c'è 1/50 di probabilità di riordino: prima elimina le voci scadute, poi se supera `file_max_mb` elimina le più vecchie fino all'80% |
| `db` | Alla scrittura elimina le righe scadute; le voci singole oltre 8 MB non vengono memorizzate |
| `redis` | Ogni voce ha un TTL e scade da sola tramite Redis; le voci singole oltre 8 MB non vengono memorizzate |

**La `maxmemory-policy` di Redis è un parametro a livello di istanza: non guarda prefissi né database.** Se l'istanza è impostata su `noeviction`, quando la memoria è piena tutte le scritture falliscono (una scrittura in cache che fallisce è solo un miss, ma una sessione che non si scrive significa logout). Il prefisso garantisce che «quando puliamo noi, cancelliamo solo i nostri», ma non garantisce che «quando è piena, venga eliminato solo il nostro». Su un'istanza condivisa imposta la politica su `volatile-lru` (elimina solo le chiavi con TTL), oppure avvia un'istanza Redis separata per questo sito.

## Voci di configurazione

| Voce | Posizione |
| --- | --- |
| Scelta del backend | `site_settings.cache.backend`, pannello «Impostazioni» |
| Limite della cache su file | `cache.file_max_mb` in `config/app.php` (default 64), oppure la variabile d'ambiente `CACHE_FILE_MAX_MB` |
| Connessione Redis | sezione `redis` in `config/app.php`, `REDIS_*` in `.env` |
| Directory della cache su file | `data/cache/` |

Se la connessione Redis fallisce, ricade anche la sessione (`[Session] Redis 不可用，回退文件存储`); le due cose sono giudicate indipendentemente.

## Uso nei plugin

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

Quattro regole:

- **La chiave ha prefisso e dimensione sufficienti** (`bookmarks:top` e non `top`). Più plugin condividono lo stesso spazio di cache.
- **Il TTL si decide in base a «quanto tempo è accettabile avere dati vecchi»**, non è meglio se è più lungo.
- **Non mettere in cache ciò che deve essere in tempo reale**: saldi, controlli di permessi e conteggi di rate limit non devono passare dalla cache.
- **Quando un gruppo di dati si invalida insieme, usa `generation` / `bump`**, non fare `forget` uno per uno al salvataggio — basta sbagliarne uno per avere dati sporchi a lungo.

## Insidie

- **Locale mancante nella chiave**: sui siti multilingue compare «tutta la pagina in inglese»; bug di questo tipo è difficile da riprodurre (bisogna cambiare lingua per vederlo).
- **Mescolare Redis e file**: dopo aver cambiato backend le vecchie chiavi non vengono lette; non contare sul «tornare indietro e trovare ancora le corrispondenze».
- **Usare la cache come archivio**: ciò che sparisce con uno svuotamento non va trattato come fonte di dati.
- **Due cache che scrivono ciascuna la propria copia**: gli stessi dati non vanno memorizzati due volte, una nel core e una nel plugin; prima o poi le logiche di invalidazione non corrisponderanno.

## Checklist

- [ ] In produzione usare Redis o `auto`
- [ ] Ogni programma sullo stesso Redis usa un database diverso
- [ ] Su un'istanza Redis condivisa la politica non è `noeviction`
- [ ] Svuotando la cache si cancella solo il prefisso del sito corrente
- [ ] Le chiavi scritte dai plugin hanno tutte prefisso e TTL
- [ ] La directory della cache è monitorata (la cache su file ha un limite, ma va controllato anche il disco)
