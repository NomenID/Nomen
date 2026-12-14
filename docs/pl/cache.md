<h1>Pamięć podręczna</h1>

Pamięć podręczna to warstwa przyspieszająca, a nie magazyn danych. **Gdy pamięć podręczna zawiedzie, strona nie powinna zgłaszać błędu — po prostu działa wolniej.**

## Cztery backendy

Panel "Ustawienia" → "Pamięć podręczna":

| Wartość | Opis |
| --- | --- |
| `auto` (domyślnie) | Redis, jeśli dostępny; w przeciwnym razie pliki |
| `redis` | Wymusza Redis; w razie niedostępności przechodzi na pliki |
| `file` | Pliki, zapisywane w `data/cache/` |
| `db` | Tabela bazy danych `cache_items` |

Numer bazy Redis pochodzi z `redis.db` w `config/app.php`; `REDIS_DB` w `.env` może go nadpisać. Gdy na tym samym Redisie działa wiele programów, **przydziel każdej witrynie inną bazę**: przy tej samej bazie przedrostek klucza może co najwyżej zapobiec przypadkowemu usunięciu, ale nie uchroni przed tym, że operacje takie jak `SCAN` czy `DBSIZE` będą widzieć klucze innych programów.

Wtyczki mogą rejestrować własny sterownik:

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

Sterownik implementuje `Nomen\Src\Cache\Driver` (`get` / `put` / `forget`; przy braku trafienia zwraca `null`). Aby obsłużyć czyszczenie jednym kliknięciem z panelu, zaimplementuj także `flush()` z `Nomen\Src\Cache\Flushable` — **usuwaj tylko własne klucze**.

## Łańcuch powrotu

```
wybrany backend → file → none
```

Każde przejście awaryjne zapisuje do dziennika błędów wpis `[cache] ... niedostępny`. `none` nie jest stanem błędu: wszystko działa normalnie, tyle że za każdym razem następuje prawdziwe odczytanie.

**Dlaczego powrót na pliki, a nie rezygnacja**: pamięć podręczna plikowa nie ma zależności zewnętrznych i prawie nigdy nie zawodzi. Gdy Redis padnie, witryna nie powinna paść razem z nim.

## Co jest teraz w pamięci podręcznej

| Zawartość | Klucz | TTL |
| --- | --- | --- |
| Strona wersji `/special/version` | `special:version:<locale>` | 60 sekund |
| Sprawdzanie "najnowszej stabilnej wersji" | `update_check.latest` | 30 minut |
| Lista stron Pages | `pages:v<generacja>:all:<public\\|drafts>` | 10 minut |
| HTML treści Pages + spis treści | `pages:md:v<wersja>:<hash treści>` | 7 dni |
| Wyniki wyszukiwania (z wtyczką search) | `search:<sha1>` | `cache_ttl`, domyślnie 300 sekund |

Strona wersji musi odczytywać manifesty i pliki licencji wtyczek i skórek; 60 sekund pamięci podręcznej wystarczy, by uniknąć wielokrotnych skanów. **Klucz zawiera locale**: wcześniej go brakowało i po zmianie języka cała strona była po angielsku (naprawione w 1.3.5).

Pamięć podręczna treści Pages używa jako klucza **hasha treści**: zmiana jednego znaku oznacza nowy klucz, a stare wpisy same wygasną.

## Jak unieważnić przy zmianie treści

Tworzenie, edycja, usuwanie, import i zmiana menu stron Pages wywołują `Cache::bump('pages')`: numer generacji rośnie o 1, a wszystkie stare klucze `pages:v<generacja>:*` natychmiast przestają być trafiane — nie trzeba ich szukać pojedynczo. TTL to tylko siatka bezpieczeństwa.

Gdy wtyczka chce buforować grupę danych, która unieważnia się cała przy jednej zmianie, rób tak samo:

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// po zmianie danych
Cache::bump('bookmarks');
```

## Czyszczenie pamięci podręcznej

Panel "Ustawienia" → "Pamięć podręczna" → "Wyczyść pamięć podręczną". Czyszczone są tylko klucze pod **przedrostkiem tej witryny**:

- Pliki: usuń `data/cache/*.cache`
- Baza danych: opróżnij `cache_items`
- Redis: znajdź przez `SCAN` klucze `nomen:cache:<hash witryny>:*` i usuń je — **nie `FLUSHDB`**: w tej samej bazie mogą być jeszcze inne programy

Jeśli backend sterownika wtyczki nie implementuje `Flushable`, panel poinformuje, że czyszczenie nie jest obsługiwane — nie będzie udawał, że wyczyścił.

Odpowiednik w wierszu poleceń:

```bash
# pamięć podręczna plikowa
rm -rf data/cache/*

# Redis: wyczyść tylko przedrostek tej witryny (numer bazy w REDIS_DB w .env)
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<hash witryny>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

Kiedy trzeba czyścić:

- Po aktualizacji strona wersji pokazuje jeszcze stary numer (albo poczekaj 60 sekund).
- Zmieniono manifesty wtyczek / skórek, ale strona wersji się nie zmieniła.
- Zmieniono backend pamięci podręcznej, a stara pamięć plikowa nie jest już odczytywana (można ręcznie usunąć `data/cache/`).

## Pojemność i odzysk

Pamięć podręczna nie powinna kłaść witryny z powodu "zapchania". Każda z trzech warstw ma własny limit:

| Backend | Sposób odzysku |
| --- | --- |
| `file` | Każdy zapis ma 1/50 szansy na porządki: najpierw usuwanie wygasłych plików; powyżej `file_max_mb` usuwanie najstarszych, aż do 80% |
| `db` | Przy zapisie usuwane są wygasłe wiersze; pojedynczy wpis powyżej 8 MB w ogóle nie jest buforowany |
| `redis` | Każdy wpis ma TTL i wygasa sam przez Redis; pojedynczy wpis powyżej 8 MB w ogóle nie jest buforowany |

**`maxmemory-policy` w Redis to parametr poziomu instancji — nie patrzy na przedrostki ani bazy.** Jeśli instancja ma ustawione `noeviction`, przy pełnej pamięci wszystkie zapisy kończą się niepowodzeniem (nieudany zapis cache to tylko brak trafienia, ale nieudany zapis sesji oznacza wylogowanie). Przedrostek gwarantuje, że "przy czyszczeniu usuwamy tylko swoje", ale nie gwarantuje, że "przy przepełnieniu usuwane są tylko nasze". We wspólnej instancji ustaw politykę na `volatile-lru` (usuwaj tylko klucze z TTL) albo uruchom dla tej witryny osobną instancję Redis.

## Elementy konfiguracji

| Element | Miejsce |
| --- | --- |
| Wybór backendu | `site_settings.cache.backend`, panel "Ustawienia" |
| Limit pamięci plikowej | `cache.file_max_mb` w `config/app.php` (domyślnie 64) albo zmienna środowiskowa `CACHE_FILE_MAX_MB` |
| Połączenie Redis | sekcja `redis` w `config/app.php`, `REDIS_*` w `.env` |
| Katalog pamięci plikowej | `data/cache/` |

Gdy połączenie z Redis zawiedzie, również sesja przechodzi awaryjnie (`[Session] Redis niedostępny, powrót do magazynu plikowego`) — to dwie niezależne decyzje.

## Użycie we wtyczce

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

Cztery zasady:

- **Klucz niech ma odpowiedni przedrostek i wymiar** (`bookmarks:top` zamiast `top`). Wiele wtyczek dzieli jedną przestrzeń pamięci podręcznej.
- **TTL ustalaj według tego, "jak długo stare dane są do przyjęcia"**, a nie "im dłużej, tym lepiej".
- **Nie buforuj rzeczy, które "muszą być na bieżąco"**: salda, sprawdzanie uprawnień i liczniki rate-limit nie powinny iść do pamięci podręcznej.
- **Gdy cała grupa danych unieważnia się razem, używaj `generation` / `bump`**; nie wołaj przy zapisie pojedynczo `forget` — jedno przeoczenie oznacza trwałe nieaktualne dane.

## Pułapki

- **Brak locale w kluczu**: na stronach wielojęzycznych pojawia się "cała strona po angielsku" — takie błędy trudno odtworzyć (trzeba najpierw zmienić język).
- **Mieszanie Redis i plików**: po zmianie backendu stare klucze nie są odczytywane; nie licz na "po powrocie znów trafię".
- **Traktowanie pamięci podręcznej jak magazynu**: to, co znika po jednym czyszczeniu, nie może być źródłem danych.
- **Dwie kopie tej samej pamięci**: nie buforuj tych samych danych osobno w rdzeniu i we wtyczce — prędzej czy później logika unieważniania się rozjedzie.

## Lista kontrolna

- [ ] Środowisko produkcyjne używa Redis lub `auto`
- [ ] Każdy program na tym samym Redisie używa innej bazy
- [ ] W wspólnej instancji Redis polityka nie jest `noeviction`
- [ ] Przy czyszczeniu pamięci podręcznej czyści się tylko przedrostek tej witryny
- [ ] Klucze pisane przez wtyczki mają przedrostek i TTL
- [ ] Katalog pamięci podręcznej jest monitorowany (pamięć plikowa ma limit, ale sam dysk też trzeba pilnować)
