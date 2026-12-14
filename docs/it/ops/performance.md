<h1>Prestazioni e capacità</h1>

Il costo di una richiesta si concentra principalmente su quattro cose: avvio di PHP e caricamento del framework, query al database, template e hook, servizi esterni (Redis / ricerca / SMTP). Ottimizza in questo ordine: i benefici vanno dal più alto al più basso.

## Prima misura

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

Log delle query lente del database (MySQL):

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

A ogni richiesta PHP deve analizzare tutti i file. opcache mantiene il risultato della compilazione in memoria: **è l'ottimizzazione con il miglior rapporto qualità/prezzo**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` significa che dopo aver modificato un file le modifiche sono effettive entro 2 secondi; **non serve un reload durante la distribuzione**. Disattivarlo (`=0`) offre prestazioni leggermente migliori, ma ogni modifica al codice richiede un reload di PHP-FPM — se te ne dimentichi, «le modifiche non hanno effetto».

```bash
php -i | grep opcache
```

## Redis

Sessione e cache possono essere salvate su Redis. Se Redis si blocca si torna ai file, ma le scritture concorrenti della cache su file si attendono a vicenda con i lock: con alta concorrenza la differenza è evidente.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

Se il tasso di hit resta sotto l'80% per molto tempo, il design delle chiavi di cache è sbagliato (TTL troppo breve, chiavi troppo frammentate): aggiungere cache non serve.

Quando condividi un'istanza Redis, imposta `maxmemory-policy` su `volatile-lru`. Con `noeviction` le scritture vengono rifiutate quando la memoria è piena: la cache che non si scrive è solo un miss, **ma la sessione che non si scrive significa logout**. Ogni sito usa un `REDIS_DB` diverso: non accalcarle nella stessa database.

## Database

| Problema | Sintomo | Soluzione |
| --- | --- | --- |
| Indici mancanti | Le pagine elenco rallentano sempre più andando avanti | Crea indici secondo `WHERE` / `ORDER BY` |
| `LIKE '%parola%'` | Ricerca lenta (motore predefinito del plugin di ricerca) | Oltre diecimila pagine passa a Meilisearch |
| `COUNT(*)` su tabelle grandi | Totale di pagina lento | Metti in cache il totale, oppure passa a «ce n'è ancora» |
| Query N+1 | Centinaia di query nelle pagine elenco | Recupera tutto in una volta con una singola `IN (...)` |

Controlla se gli indici vengono davvero usati:

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

Se `type` è `ALL`, si tratta di una scansione completa della tabella.

## Disco: lettura casuale e lettura/scrittura sequenziale sono due cose diverse

Su due dischi della stessa macchina la scrittura sequenziale può essere veloce su entrambi, **ma la lettura casuale può essere decine di volte più lenta**:

| Scenario | Dove metterlo |
| --- | --- |
| Log, backup, archivi | Va bene un disco lento (scrittura sequenziale) |
| Database, indici di ricerca | Serve un disco veloce (lettura casuale intensa) |

Dati misurati: spostando l'indice di Meilisearch su un disco lento, la stessa query è passata da **60 ms a 9645 ms**; tornando al disco veloce è subito riscesa a 46 ms.

Misura la velocità reale di un disco (**`iflag=direct` è indispensabile**, altrimenti leggi la page cache e entrambi i dischi sembrano velocissimi):

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

Non fidarti di `/sys/block/*/queue/rotational`: sulle macchine virtuali questo valore è spesso invertito.

## Memoria

**Non giudicare usando `used` di `free` o la somma degli RSS di `ps`**: librerie condivise e opcache vengono conteggiate più volte, e il risultato è gonfiato di due o tre volte.

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300` sopra 10 è solo allora vera pressione. Se l'uso dello swap è alto ma `so` di `vmstat` è 0, si tratta solo di pagine fredde lasciate dal picco storico: **non usare `swapoff -a` per liberarle** — quando la memoria disponibile non basta a contenerle scatta direttamente l'OOM.

## Concorrenza

`pm.max_children` di PHP-FPM determina il limite massimo di concorrenza. Valore indicativo:

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

L'occupazione reale per processo si calcola con Pss (non RSS). Troppo alto → memoria esaurita; troppo basso → richieste in coda (502 / 504).

## Artefatti del frontend

`public/assets/dist/` contiene JS/CSS già compilati. Il pacchetto di rilascio li include già: non serve compilare sul posto.

- Se modifichi il codice sorgente di `frontend/` devi eseguire `npm run build`.
- Gli asset statici hanno `?v=`: se li modifichi, cambia il numero di versione.
- Non escludere `dist/` dal backup pensando «si può ricompilare, quindi non serve» — sul server non c'è node installato e non si può ricompilare.

## Riferimenti di capacità

| Scala | Consiglio |
| --- | --- |
| Poche centinaia di utenti, migliaia di pagine | Una macchina 2C4G + SQLite o MySQL, cache su file sufficiente |
| Decine di migliaia di utenti, centomila pagine | 4C8G + MySQL + Redis, ricerca su Meilisearch (disco veloce) |
| Oltre | Database e ricerca su macchine separate, CDN davanti |

**Prima misura, poi ridimensiona**. Aggiungere memoria e passare a un disco veloce è spesso più efficace che cambiare architettura, e «passare ai microservizi» a questa scala non porta benefici.
