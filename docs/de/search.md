<h1>Suche</h1>

Suche ist ein mitgeliefertes Plugin (`plugins/search/`) und **standardmäßig nicht aktiviert**. Durchsucht werden die veröffentlichten Seiten des Pages-Plugins; Entwürfe erscheinen nicht.

## Aktivieren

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

`base_path` ist der Einhängepunkt; er kann auch im Adminbereich unter „Einhängepunkte“ geändert werden.

## Engines

| `engine` | Beschreibung |
| --- | --- |
| `db` (Standard) | Führt `LIKE` auf der Tabelle `pages` aus; Titel-Treffer stehen weiter oben. Keine Installation nötig |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Wie OpenSearch, Konfiguration im Abschnitt `elasticsearch` |

Wenn eine externe Engine nicht erreichbar ist, **fällt automatisch auf `db` zurück**; es wird nur eine Zeile ins Log geschrieben, das Suchfeld liefert keinen 500.

## Index aufbauen

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` benötigt keinen Indexaufbau. `--fresh` hat ein Zeitfenster (erst leeren, dann befüllen); wie große Sites ohne Ausfallzeiten vorgehen, siehe [Such-Backends](integrate/search-backends.nomen).

## API

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Gibt `total`, `engine` und `results` aus `query.search` zurück (`slug` / `title` / `summary` / `excerpt` / `url`).

## Details

Konfigurationsoptionen, Cache, chinesische Wortsegmentierung, Fenster für den Neuaufbau: siehe [Offizielles Plugin / Search](plugins/search.nomen) und [Such-Backends](integrate/search-backends.nomen).
