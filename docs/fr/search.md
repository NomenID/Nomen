<h1>Recherche</h1>

La recherche est un plugin fourni avec le paquet (`plugins/search/`) et **non activé par défaut**. Elle recherche dans les pages publiées du plugin Pages ; les brouillons n'apparaissent pas.

## Activer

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

`base_path` est le point de montage ; il peut aussi être modifié depuis les « Points d'accès » dans la zone d'administration.

## Moteurs

| `engine` | Description |
| --- | --- |
| `db` (par défaut) | Effectue un `LIKE` sur la table `pages` ; les correspondances de titre passent en premier. Rien à installer |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Comme OpenSearch ; la configuration s'écrit dans la section `elasticsearch` |

Quand le moteur externe est injoignable, il **retombe automatiquement sur `db`** ; seule une ligne est écrite dans le journal et le champ de recherche ne renvoie pas de 500.

## Construire l'index

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` n'a pas besoin de construire d'index. `--fresh` a une fenêtre (d'abord vider, puis remplir) ; comment les gros sites obtiennent zéro interruption, voir [Backends de recherche](integrate/search-backends.nomen).

## Interface

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Renvoie `total`, `engine`, `results` depuis `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## Détails

Options de configuration, cache, segmentation des mots chinois, fenêtre de reconstruction : voir [Plugin officiel / Search](plugins/search.nomen) et [Backends de recherche](integrate/search-backends.nomen).
