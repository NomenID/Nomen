<h1>Backend di ricerca</h1>

Il plugin di ricerca (`search`) interroga direttamente il database per impostazione predefinita e funziona subito dopo l'installazione. Quando le pagine aumentano, puoi passare a Meilisearch, OpenSearch o Elasticsearch.

**Prima di cambiare motore, verifica che serva davvero**: il motore del database funziona ancora su una scala di decine di migliaia di pagine (query `LIKE` + indici), passare a un motore esterno significa avere un servizio in più da mantenere, da sottoporre a backup e che può andare giù.

## Configurazione

`config/plugins/search.json`:

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<chiave-di-ricerca>",
        "index": "nomen_pages"
    }
}
```

| Chiave | Descrizione |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | Risultati per pagina, 1–50, predefinito 10 |
| `cache_ttl` | Secondi di cache dei risultati, predefinito 300; `0` disattiva la cache |
| `<engine>` | Parametri di connessione del motore corrispondente |

Parametri dei vari motori:

| Motore | Chiavi |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` può essere senza la barra finale; il codice la gestisce. `index` predefinito `nomen_pages`.

**Se il motore è configurato male o non raggiungibile, si torna automaticamente al database**: la pagina di ricerca non mostra errori, solo è più lenta. Quindi se «hai configurato Meili ma sembra non funzionare», guarda prima i log degli errori.

## Creazione dell'indice

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- Senza `--fresh`: aggiunge solo i nuovi documenti (sovrascrive per slug).
- Con `--fresh`: **prima cancella tutti i documenti nell'indice con lo stesso nome**, poi invia tutto di nuovo.

Quando `engine` è `db`, questo comando non fa nulla e ti dice direttamente che non serve creare un indice.

## Finestra della ricostruzione completa

`--fresh` è «svuota sul posto e riempi»: tra lo svuotamento e il riempimento, la ricerca è vuota. Con poche centinaia di pagine servono secondi; con decine di migliaia, forse decine di secondi.

**Se il sito è grande e non vuoi interruzioni**, non usare `--fresh`; fai invece due passaggi:

1. Crea manualmente un nuovo nome di indice in Meilisearch (per esempio `nomen_pages_new`), punta `index` in `config/plugins/search.json` a quel nome, esegui `search:reindex` una volta senza `--fresh` (il nuovo indice è comunque vuoto).
1. Dopo l'invio, riporta `index` al nome definitivo, scambia in modo atomico con `POST /swap-indexes` di Meilisearch, poi elimina il vecchio indice.

**Per i siti il cui disco non può contenere due copie «vecchia + nuova», la scelta spetta a te**: `--fresh` ha una finestra vuota, lo swap richiede uno spazio in più.

## Dove installare Meilisearch

Se la macchina ha un disco meccanico, **l'indice deve stare su un disco veloce**. Nei test, mettendo l'indice LMDB di Meilisearch su un disco lento, la latenza di ricerca è passata da 60 ms a 9,6 secondi. Log e backup con lettura/scrittura sequenziale vanno bene su un disco lento; i dati con letture casuali intense no.

```bash
# verifica la directory dei dati
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

In produzione, dai a Meilisearch almeno un processo dedicato e una `master_key`; usa una chiave di ricerca in sola lettura come `api_key` e non mettere la admin key nella configurazione del plugin, il plugin serve solo a scrivere documenti e cercare.

## Cosa va nell'indice

Il plugin invia le **pagine Pages pubblicate**: titolo, riassunto, testo del corpo in chiaro, slug, data di aggiornamento. Se dopo `--fresh` la pagina di ricerca non trova nulla, controlla in questo ordine:

1. La pagina è `published` (le bozze non entrano nell'indice).
1. Il numero di righe in output di `search:reindex` corrisponde al numero di pagine nel pannello di amministrazione.
1. Il nome `index` nel motore corrisponde alla configurazione (maiuscole/minuscole, spazi in più).

## Pagina di ricerca

Il punto di montaggio predefinito è `/search`; puoi cambiarlo nel pannello di amministrazione, sezione «Punti di accesso». La stringa di query è `?q=`; il numero di pagina è `?page=`.

Puoi anche usare l'API del sito:

```
GET /nomen-api?action=query&list=search&srsearch=<parola-chiave>
```

Il risultato include il campo `engine`, che indica quale motore ha risposto questa volta, utile durante la risoluzione dei problemi.

## Cache

`cache_ttl` predefinito 300 secondi. I risultati di ricerca sono memorizzati in cache per «motore + parola chiave + numero di pagina + risultati per pagina», quindi:

- Dopo aver modificato il contenuto di una pagina, la ricerca lo riflette al massimo dopo 5 minuti; per un effetto immediato, svuota la cache.
- Il backend della cache è quello unificato del sito (Redis / file / database); senza Redis configurato, ricade sui file.

## Lista di controllo

- [ ] `engine` è scritto correttamente
- [ ] `host` è raggiungibile dal sito (`curl http://127.0.0.1:7700/health`)
- [ ] `api_key` è una chiave di ricerca, non la master key
- [ ] `search:reindex` è stato eseguito e i conteggi corrispondono
- [ ] Per i siti grandi, prima della ricostruzione hai verificato lo spazio su disco e che la finestra sia accettabile
- [ ] Il tempo di cache è stato regolato in base alla frequenza di aggiornamento dei contenuti
