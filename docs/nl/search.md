<h1>Zoeken</h1>

Zoeken is een bij het pakket meegeleverde plugin (`plugins/search/`) en is **standaard niet ingeschakeld**. Er wordt gezocht in de gepubliceerde pagina's van de Pages-plugin; concepten verschijnen niet.

## Inschakelen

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

`base_path` is het aansluitpunt; het kan ook worden gewijzigd via 'Aansluitpunten' in de beheeromgeving.

## Motoren

| `engine` | Beschrijving |
| --- | --- |
| `db` (standaard) | Voert `LIKE` uit op de tabel `pages`; titelmatchtellers staan bovenaan. Er hoeft niets te worden geïnstalleerd |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Zoals OpenSearch; de configuratie wordt geschreven in de sectie `elasticsearch` |

Als de externe motor niet bereikbaar is, **valt automatisch terug op `db`**; er wordt alleen een regel naar het logboek geschreven en het zoekveld geeft geen 500.

## Index opbouwen

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` hoeft geen index op te bouwen. `--fresh` heeft een venster (eerst legen, dan vullen); hoe grote sites nul onderbreking bereiken, zie [Zoek-backends](integrate/search-backends.nomen).

## Interface

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Geeft `total`, `engine`, `results` uit `query.search` terug (`slug` / `title` / `summary` / `excerpt` / `url`).

## Details

Configuratieopties, cache, Chinese woordsegmentatie, venster voor herbouw: zie [Officiële plugin / Search](plugins/search.nomen) en [Zoek-backends](integrate/search-backends.nomen).
