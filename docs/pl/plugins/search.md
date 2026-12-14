<h1>Search：wyszukiwanie na stronie</h1>

Wyszukuje opublikowane strony dokumentacji według słów kluczowych. Domyślnie odpytuje bazę danych i działa od razu po instalacji; gdy stron jest dużo, można podłączyć Meilisearch / OpenSearch / Elasticsearch.

**Dołączony do pakietu, ale domyślnie wyłączony** — nie każda strona potrzebuje pola wyszukiwania na stronie głównej.

## Instalacja

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Bez wtyczki Pages nic nie znajdzie (przeszukuje tabelę `pages`).

## Konfiguracja

`config/plugins/search.json` (jeśli nie utworzysz tego pliku, używany jest silnik bazodanowy):

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

Pełna konfiguracja przejścia na zewnętrzny silnik jest w [backends wyszukiwania](../integrate/search-backends.nomen).

## Otwierane trasy

| Trasa | Co robi |
| --- | --- |
| `GET /search?q=<词>&page=<页>` | Strona wyszukiwania |
| `GET /nomen-api?action=query&list=search&srsearch=<词>` | Forma API |

Punkt montażu domyślnie to `/search`; w panelu można go zmienić w « Punkty dostępu ».

## Polecenia

```bash
php bin/nomen plugins search:reindex            # 补新增的页面
php bin/nomen plugins search:reindex --fresh    # 清空后全量重建
```

Przy silniku `db` to polecenie nic nie robi (baza danych nie potrzebuje indeksu).

## Jak wyszukuje

| Silnik | Zachowanie |
| --- | --- |
| `db` | Szuka w tytułach i treści `pages` przez `LIKE '%词%'`, z indeksami i paginacją |
| `meilisearch` | Wrzuca dokumenty i sortuje wg trafności Meilisearch |
| `opensearch` / `elasticsearch` | Tak samo, przez własne API HTTP |

**Gdy zewnętrzny silnik jest nieosiągalny, automatycznie wraca do bazy danych**; strona wyszukiwania nie zgłasza błędu, tylko wyniki i szybkość są jak dla bazy danych. Więc jeśli „skonfigurowałeś Meili, ale wydaje się, że nie działa”, najpierw sprawdź logi błędów.

## Cache

Wyniki są buforowane przez `cache_ttl` sekund według „silnik + słowo kluczowe + numer strony + liczba na stronę” (domyślnie 300). Po zmianie treści strony wyszukiwanie odzwierciedli ją maksymalnie po 5 minutach. Ustawienie `0` wyłącza cache.

## Pułapki

- **Wersje robocze nie trafiają do indeksu**. Wysyłane są tylko strony `published`, więc to normalne, że świeżo napisana treść nie jest znajdowana.
- **Segmentacja chińskiego**: silnik bazodanowy to `LIKE`, dopasowuje chiński dosłownie, bez potrzeby segmentacji; przy Meilisearch trzeba dla chińskiego wybrać właściwy tokenizer, inaczej wyniki są gorsze.
- **`--fresh` ma lukę**: najpierw czyści, potem wypełnia; w tym czasie wyszukiwanie jest puste. Duże strony wymagające zerowych przerw nie powinny używać `--fresh`; zobacz metodę wymiany indeksów w [backends wyszukiwania](../integrate/search-backends.nomen).
- **Stronę wyszukiwania trzeba samemu dodać do nawigacji**. Wtyczka nie wstawia wpisu do głównej nawigacji; dodaj go hookiem `nav.items` albo po prostu pomiń go w menu panelu.

## Lista kontrolna

- [ ] Dodane do `enabled`
- [ ] Wtyczka Pages też jest włączona
- [ ] `/search?q=测试` daje wyniki
- [ ] Zewnętrzny silnik uruchomił `search:reindex` i liczba się zgadza
- [ ] W nawigacji jest wpis (jeśli chcesz)
