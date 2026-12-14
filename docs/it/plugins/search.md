<h1>Search：ricerca nel sito</h1>

Cerca le pagine di documentazione pubblicate per parola chiave. Per impostazione predefinita interroga il database e funziona subito dopo l'installazione; quando le pagine aumentano, puoi collegare Meilisearch / OpenSearch / Elasticsearch.

**Incluso nel pacchetto ma disattivato per impostazione predefinita** — non ogni sito ha bisogno di un campo di ricerca in homepage.

## Installazione

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Senza il plugin Pages non trova nulla (cerca nella tabella `pages`).

## Configurazione

`config/plugins/search.json` (se non crei questo file, viene usato il motore del database):

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

La configurazione completa per passare a un motore esterno è in [backend di ricerca](../integrate/search-backends.nomen).

## Rotte esposte

| Rotta | Scopo |
| --- | --- |
| `GET /search?q=<词>&page=<页>` | Pagina di ricerca |
| `GET /nomen-api?action=query&list=search&srsearch=<词>` | Forma API |

Il punto di montaggio predefinito è `/search`; può essere modificato nel pannello tramite « Punti di accesso ».

## Comandi

```bash
php bin/nomen plugins search:reindex            # 补新增的页面
php bin/nomen plugins search:reindex --fresh    # 清空后全量重建
```

Con il motore `db` questo comando non fa nulla (il database non ha bisogno di indici).

## Come cerca

| Motore | Comportamento |
| --- | --- |
| `db` | Cerca in titoli e corpo di `pages` con `LIKE '%词%'`, con indici e paginazione |
| `meilisearch` | Invia i documenti e ordina per rilevanza di Meilisearch |
| `opensearch` / `elasticsearch` | Come sopra, tramite le rispettive API HTTP |

**Quando un motore esterno non è raggiungibile, si torna automaticamente al database**; la pagina di ricerca non segnala errori, solo i risultati e la velocità seguono il database. Quindi se hai « configurato Meili ma sembra non avere effetto », controlla prima il registro degli errori.

## Cache

I risultati vengono memorizzati nella cache per `cache_ttl` secondi in base a « motore + parola chiave + numero di pagina + risultati per pagina » (predefinito 300). Dopo aver modificato il contenuto di una pagina, la ricerca lo riflette entro al massimo 5 minuti. Impostare `0` disattiva la cache.

## Insidie

- **Le bozze non entrano nell'indice**. Vengono inviate solo le pagine `published`, quindi è normale che i contenuti appena scritti non vengano trovati.
- **Segmentazione del cinese**: il motore del database è `LIKE` e corrisponde al cinese in modo letterale, senza bisogno di segmentazione; con Meilisearch per il cinese bisogna scegliere il tokenizer giusto, altrimenti i risultati peggiorano.
- **`--fresh` lascia un vuoto**: prima svuota, poi riempie; durante quel periodo la ricerca è vuota. Se un sito grande richiede zero interruzioni, non usare `--fresh`; vedi il metodo di scambio dell'indice in [backend di ricerca](../integrate/search-backends.nomen).
- **La pagina di ricerca va aggiunta alla navigazione da soli**. Il plugin non inserisce una voce nella navigazione principale; aggiungila con l'hook `nav.items`, oppure lasciala semplicemente fuori dal menu del pannello.

## Lista di controllo

- [ ] Aggiunto in `enabled`
- [ ] Anche il plugin Pages è attivato
- [ ] `/search?q=测试` restituisce risultati
- [ ] Il motore esterno ha eseguito `search:reindex` e il conteggio corrisponde
- [ ] La navigazione contiene una voce (se desiderata)
