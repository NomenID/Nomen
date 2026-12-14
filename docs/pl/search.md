<h1>Szukaj</h1>

Szukaj to wtyczka dołączona do pakietu (`plugins/search/`) i **domyślnie niewłączona**. Przeszukuje opublikowane strony wtyczki Pages; szkice nie są widoczne.

## Włączanie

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

`base_path` to punkt montowania; można go też zmienić z «Punktów dostępu» w panelu administracyjnym.

## Silniki

| `engine` | Opis |
| --- | --- |
| `db` (domyślny) | Wykonuje `LIKE` na tabeli `pages`; trafienia w tytule są na początku. Nie trzeba nic instalować |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Jak OpenSearch; konfiguracja zapisywana w sekcji `elasticsearch` |

Gdy silnik zewnętrzny jest niedostępny, **automatycznie wraca do `db`**; do logu trafia tylko jedna linia, a pole wyszukiwania nie zwraca 500.

## Budowanie indeksu

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` nie wymaga budowania indeksu. `--fresh` ma okno (najpierw czyszczenie, potem wypełnianie); jak duże witryny osiągają zero przestojów, zobacz [Backendy wyszukiwania](integrate/search-backends.nomen).

## Interfejs

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Zwraca `total`, `engine`, `results` z `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## Szczegóły

Opcje konfiguracji, cache, segmentacja słów chińskich, okno przebudowy: zobacz [Oficjalna wtyczka / Search](plugins/search.nomen) i [Backendy wyszukiwania](integrate/search-backends.nomen).
