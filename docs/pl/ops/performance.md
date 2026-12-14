<h1>Wydajność i pojemność</h1>

Koszt jednego żądania rozkłada się głównie na cztery rzeczy: start PHP i ładowanie frameworka, zapytania do bazy danych, szablony i hooki oraz usługi zewnętrzne (Redis / wyszukiwanie / SMTP). Optymalizuj w tej kolejności: zysk maleje od najwyższego do najniższego.

## Najpierw zmierz

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

Dziennik wolnych zapytań bazy danych (MySQL):

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHP przy każdym żądaniu musi przeanalizować wszystkie pliki. opcache trzyma wynik kompilacji w pamięci — **to pozycja o najwyższym stosunku zysku do kosztu**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` oznacza, że zmiany pliku są widoczne po maksymalnie 2 sekundach; **przy wdrażaniu nie trzeba przeładowywać (reload)**. Wyłączenie go (`=0`) daje nieco lepszą wydajność, ale przy każdej zmianie kodu trzeba przeładować PHP-FPM — jak zapomnisz, masz „zmieniłem, a nie działa".

```bash
php -i | grep opcache
```

## Redis

Sesje i cache mogą trafiać do Redis. Gdy Redis padnie, następuje powrót do plików, ale współbieżne zapisy do cache plikowego czekają wzajemnie na locki; przy wysokiej współbieżności różnica jest wyraźna.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

Jeśli współczynnik trafień przez długi czas utrzymuje się poniżej 80%, oznacza to problem z projektem kluczy cache (TTL za krótkie, klucze zbyt rozdrobnione) — dodawanie cache nic nie da.

Gdy współdzielisz jedną instancję Redis, ustaw `maxmemory-policy` na `volatile-lru`. Przy `noeviction` zapisy są odrzucane, gdy pamięć jest pełna: cache, który się nie zapisuje, to tylko miss, **ale sesja, która się nie zapisuje, oznacza wylogowanie**. Każda strona używa innego `REDIS_DB`; nie stłaczaj ich w jednej bazie.

## Baza danych

| Problem | Objaw | Rozwiązanie |
| --- | --- | --- |
| Brak indeksów | Listy stron są coraz wolniejsze przy przewijaniu | Twórz indeksy wg `WHERE` / `ORDER BY` |
| `LIKE '%słowo%'` | Wolne wyszukiwanie (domyślny silnik wtyczki wyszukiwania) | Gdy stron jest ponad dziesięć tysięcy, przejdź na Meilisearch |
| `COUNT(*)` na dużych tabelach | Wolna liczba stron paginacji | Buforuj liczbę lub zmień na „jest więcej" |
| Zapytania N+1 | Setki zapytań na stronach list | Pobierz wszystko naraz jednym `IN (...)` |

Sprawdź, czy indeksy są faktycznie używane:

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

`type` równe `ALL` oznacza pełne skanowanie tabeli.

## Dysk: odczyt losowy a odczyt/zapis sekwencyjny to dwie różne rzeczy

Na dwóch dyskach tego samego komputera zapis sekwencyjny może być szybki na obu, **ale odczyt losowy może różnić się dziesiątkami razy**:

| Scenariusz | Gdzie umieścić |
| --- | --- |
| Logi, kopie zapasowe, archiwa | Wolny dysk jest ok (zapis sekwencyjny) |
| Baza danych, indeksy wyszukiwania | Musi być szybki dysk (intensywny odczyt losowy) |

Dane z pomiarów: gdy indeks Meilisearch trafił na wolny dysk, to samo zapytanie wzrosło z **60 ms do 9645 ms**; po przeniesieniu z powrotem na szybki dysk od razu wróciło do 46 ms.

Aby zmierzyć realną prędkość dysku (**`iflag=direct` jest obowiązkowe**; inaczej czytasz tylko page cache i oba dyski wydają się bardzo szybkie):

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

Nie ufaj `/sys/block/*/queue/rotational`: na maszynach wirtualnych ta wartość często jest odwrócona.

## Pamięć

**Nie oceniaj na podstawie `used` z `free` ani sumy RSS z `ps`**: biblioteki współdzielone i opcache są liczone wielokrotnie, więc wynik jest zawyżony 2–3 razy.

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300` powyżej 10 dopiero oznacza realne ciśnienie. Jeśli użycie swap jest wysokie, ale `so` z `vmstat` wynosi 0, to tylko zimne strony pozostałe po historycznym szczycie; **nie czyść ich komendą `swapoff -a`** — gdy dostępna pamięć nie pomieści tych stron, nastąpi od razu OOM.

## Współbieżność

`pm.max_children` w PHP-FPM określa górny limit współbieżności. Wartość poglądowa:

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

Rzeczywiste zajęcie pojedynczego procesu liczysz wg Pss (nie RSS). Za duże → wyczerpanie pamięci; za małe → żądania czekają w kolejce (502 / 504).

## Artefakty frontendu

`public/assets/dist/` to zbudowane JS/CSS. Pakiet wydania ma je już w sobie; nie trzeba budować na miejscu.

- Zmiana kodu źródłowego w `frontend/` wymaga `npm run build`.
- Statyczne zasoby mają `?v=`; po zmianie trzeba zmienić numer wersji.
- Nie wykluczaj `dist/` z kopii zapasowej myśląc „da się przebudować, więc nie trzeba dbać" — na serwerze nie ma zainstalowanego node, więc nie da się przebudować.

## Referencja pojemności

| Skala | Zalecenie |
| --- | --- |
| Kilkuset użytkowników, kilka tysięcy stron | Jeden serwer 2C4G + SQLite lub MySQL, cache plikowy wystarczy |
| Dziesiątki tysięcy użytkowników, sto tysięcy stron | 4C8G + MySQL + Redis, wyszukiwanie na Meilisearch (szybki dysk) |
| Wyżej | Baza danych i wyszukiwanie na osobnych maszynach, CDN z przodu |

**Najpierw zmierz, potem skaluj**. Dodanie pamięci i szybki dysk często działają lepiej niż zmiana architektury, a „przejście na mikrousługi" na tej skali nie daje żadnych korzyści.
