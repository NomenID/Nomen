<h1>Ricerca</h1>

La ricerca è un plugin incluso nel pacchetto (`plugins/search/`) e **non è attivata per impostazione predefinita**. Cerca nelle pagine pubblicate del plugin Pages; le bozze non compaiono.

## Attivare

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

```json
// config/plugins/search.json（不写也能用，全走默认值）
{
    "base_path": "/search",
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

`base_path` è il punto di montaggio; si può modificare anche dai «Punti di accesso» nell'area di amministrazione.

## Motori

| `engine` | Descrizione |
| --- | --- |
| `db` (predefinito) | Esegue `LIKE` sulla tabella `pages`; le corrispondenze nel titolo vanno in cima. Non serve installare nulla |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Come OpenSearch, la configurazione si scrive nella sezione `elasticsearch` |

Quando il motore esterno non è raggiungibile, **ricade automaticamente su `db`**, scrive solo una riga nel log e la casella di ricerca non dà 500.

## Costruire l'indice

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` non ha bisogno di costruire l'indice. `--fresh` ha una finestra (prima svuota, poi riempie); come i siti grandi ottengono zero interruzioni, vedi [Backend di ricerca](integrate/search-backends.nomen).

## Interfaccia

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Restituisce `total`, `engine`, `results` da `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## Dettagli

Opzioni di configurazione, cache, segmentazione delle parole cinesi, finestra di ricostruzione: vedi [Plugin ufficiale / Search](plugins/search.nomen) e [Backend di ricerca](integrate/search-backends.nomen).
