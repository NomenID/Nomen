<h1>Backendy wyszukiwania</h1>

Wtyczka wyszukiwania (`search`) domyślnie przeszukuje bezpośrednio bazę danych i działa od razu po instalacji. Gdy stron jest więcej, można przejść na Meilisearch, OpenSearch lub Elasticsearch.

**Przed zmianą silnika najpierw potwierdź, że naprawdę tego potrzebujesz**: silnik bazy danych nadal działa przy skali dziesiątek tysięcy stron (zapytania `LIKE` + indeksy); przejście na silnik zewnętrzny oznacza kolejną usługę do utrzymania, tworzenia kopii zapasowych i taką, która może się wysypać.

## Konfiguracja

`config/plugins/search.json`:

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<klucz-wyszukiwania>",
        "index": "nomen_pages"
    }
}
```

| Klucz | Opis |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | Liczba wyników na stronę, 1–50, domyślnie 10 |
| `cache_ttl` | Sekundy buforowania wyników, domyślnie 300; `0` wyłącza buforowanie |
| `<engine>` | Parametry połączenia odpowiedniego silnika |

Parametry poszczególnych silników:

| Silnik | Klucze |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` może być bez ukośnika na końcu; kod to obsłuży. `index` domyślnie `nomen_pages`.

**Jeśli silnik jest wpisany błędnie lub nie można się połączyć, automatycznie wraca do bazy danych**; strona wyszukiwania nie zgłasza błędu, tylko jest wolniejsza. Więc jeśli «skonfigurowałeś Meili, ale wydaje się, że nie działa», najpierw sprawdź logi błędów.

## Budowanie indeksu

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- Bez `--fresh`: tylko dodaje nowe dokumenty (nadpisuje według sluga).
- Z `--fresh`: **najpierw czyści wszystkie dokumenty w indeksie o tej samej nazwie**, a potem wgrywa wszystko.

Gdy `engine` to `db`, to polecenie nic nie robi i po prostu mówi, że nie trzeba budować indeksu.

## Okno pełnej przebudowy

`--fresh` to «wyczyść w miejscu i napełnij ponownie»: między wyczyszczeniem a napełnieniem wyszukiwanie jest puste. Kilka sekund przy zaledwie kilkuset stronach; może kilkadziesiąt sekund przy dziesiątkach tysięcy.

**Jeśli strona jest duża i nie chcesz przerwy**, nie używaj `--fresh`; zrób to w dwóch krokach:

1. Ręcznie utwórz nową nazwę indeksu w Meilisearch (np. `nomen_pages_new`), wskaż `index` w `config/plugins/search.json` na nią, uruchom `search:reindex` raz bez `--fresh` (nowy indeks i tak jest pusty).
1. Po wgraniu przywróć `index` do oficjalnej nazwy, zamień atomowo poleceniem `POST /swap-indexes` Meilisearch, a potem usuń stary indeks.

**W przypadku stron, na których dysk nie pomieści dwóch kopii «stara + nowa», ten wybór musisz podjąć sam**: `--fresh` ma okno pustki, a swap wymaga o jedną kopię więcej miejsca.

## Gdzie zainstalować Meilisearch

Jeśli maszyna ma dysk mechaniczny, **indeks musi trafić na szybki dysk**. W testach umieszczenie indeksu LMDB Meilisearch na wolnym dysku zmieniło opóźnienie wyszukiwania z 60 ms na 9,6 sekundy. Logi i kopie zapasowe o sekwencyjnym odczycie/zapisie mogą być na wolnym dysku; dane o intensywnym odczycie losowym nie mogą.

```bash
# sprawdź katalog danych
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

W środowisku produkcyjnym daj Meilisearch przynajmniej osobny proces i `master_key`; jako `api_key` użyj klucza wyszukiwania tylko do odczytu i nie wpisuj admin key do konfiguracji wtyczki, wtyczka potrzebuje tylko zapisywać dokumenty i szukać.

## Co trafia do indeksu

Wtyczka wgrywa **opublikowane strony Pages**: tytuł, streszczenie, czysty tekst treści, slug, czas aktualizacji. Jeśli po `--fresh` strona wyszukiwania nie znajduje nic, sprawdź w tej kolejności:

1. Czy strona jest `published` (szkice nie trafiają do indeksu).
1. Czy liczba wyników `search:reindex` zgadza się z liczbą stron w panelu administracyjnym.
1. Czy nazwa `index` w silniku zgadza się z konfiguracją (wielkość liter, czy nie ma dodatkowych spacji).

## Strona wyszukiwania

Punkt montowania domyślnie `/search`; można go zmienić w panelu administracyjnym w sekcji «Punkty dostępu». Ciąg zapytania to `?q=`; numer strony to `?page=`.

Można też skorzystać z API witryny:

```
GET /nomen-api?action=query&list=search&srsearch=<słowo-kluczowe>
```

Wynik zawiera pole `engine`, z którego widać, który silnik odpowiedział tym razem, przydatne przy diagnozowaniu.

## Pamięć podręczna

`cache_ttl` domyślnie 300 sekund. Wyniki wyszukiwania są buforowane według «silnik + słowo kluczowe + numer strony + liczba wyników na stronę», więc:

- Po zmianie treści strony wyszukiwanie odzwierciedli ją najpóźniej po 5 minutach; aby zadziałało natychmiast, wyczyść pamięć podręczną.
- Backend pamięci podręcznej to ten wspólny dla witryny (Redis / plik / baza danych); bez skonfigurowanego Redis zapisuje do plików.

## Lista kontrolna

- [ ] `engine` napisany poprawnie
- [ ] `host` osiągalny z tej witryny (`curl http://127.0.0.1:7700/health`)
- [ ] `api_key` to klucz wyszukiwania, nie master key
- [ ] `search:reindex` uruchomione, liczby się zgadzają
- [ ] Przy dużej witrynie potwierdzono wolną przestrzeń na dysku i akceptowalne okno pustki przed przebudową
- [ ] Czas buforowania dopasowany do «częstotliwości aktualizacji treści»
