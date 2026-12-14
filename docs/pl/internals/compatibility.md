<h1>Zgodność i aktualizacje</h1>

## Gdzie jest numer wersji

Tylko w jednym miejscu: `version` w `config/app.php`. `build-dist.php` bierze stamtąd nazwę pakietu, `/special/version` go wyświetla, a `/api/version` go zgłasza.

`/api/version` **zgłasza tylko wersję faktycznie uruchomioną na tej witrynie** (sufiks `+qb` wersji quickbuild też jest zwracany bez zmian); nie ma już podziału na dwie kategorie „najnowsza wersja oficjalna / wersja witryny”.

To sprawdzić, czy jest nowa wersja, patrzysz na źródło wydań: na oficjalnej witrynie wtyczka `official` udostępnia `/official-api/releases/latest` (czyta `data/releases.json`); zwykłe witryny domyślnie nie mają tego endpointu, tylko gdy `feed` w `config/autoupdate.php` wskazuje oficjalny adres. Źródło wydań niesie adres pobierania, SHA-256, priorytet i minimalną wspieraną wersję.

## Proces aktualizacji

Najpewniejszy sposób to pozwolić programowi zainstalować się samemu — zna prywatne pliki witryny, sam zrobi kopię zapasową i sam uruchomi migracje:

```bash
# 1. 备份（库 + 文件），备份别放 web root
mysqldump --single-transaction -u<用户> -p <库> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <站点目录>

# 2. 装包：先预演，再执行
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip

# 3. 验版本
curl -s https://<域名>/api/version
```

`deploy` i automatyczne aktualizacje używają tego samego `UpdatePackage`: te same reguły, ta sama próba, ta sama kopia plików. Lista „pominięte”, którą drukuje `--dry-run`, to własne rzeczy witryny — ani jeden bajt z niej nie zostanie ruszony.

`upgrade` robi cztery rzeczy: uruchamia migracje rdzenia, uzupełnia UNID (partiami po 500 wierszy), aktualizuje rekord wersji i czyści tymczasowe pamięci podręczne. **Nie zmieni** niczego w `config/` ani nie ruszy wtyczek.

Wtyczki uruchamia się osobno:

```bash
php bin/nomen plugins migrate
```

### Przy ręcznym zastępowaniu plików

Listy wykluczeń nie przepisuj ręcznie — wygeneruj ją komendą:

```bash
php bin/nomen deploy:exclude
```

Wypisuje gotową linię argumentów rsync; reguły pochodzą z tego samego źródła co logika instalacji pakietu.

## Pliki dzielą się na trzy kategorie

Podczas instalacji pakietu każdy plik jest traktowany według jednej z trzech kategorii; reguły są zapisane tylko w jednym miejscu, w `src/PackageRules.php`:

| Kategoria | Przykład | Przy instalacji |
| --- | --- | --- |
| Prywatne dla witryny | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, katalog przesyłania, `public/.user.ini` | Nie nadpisuj, nie usuwaj |
| Zachowaj, jeśli istnieje | `vendor/`, `composer.json`, `composer.lock`, pozostałe pliki w `config/` oprócz `app.php`, `public/assets/brand/` | Braki uzupełnij, istniejących nie ruszaj |
| Pliki programu | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`… | Nadpisuj; to, czego nowa wersja już nie potrzebuje, usuń według listy |

`config/app.php` to jedyny wyjątek: idzie za nową wersją; to przez niego przekazywane są numer wersji i nowe klucze konfiguracji.

Jeśli na witrynie są pliki, których program nie zna (własny szablon strony głównej, ręcznie zainstalowane zależności), wpisz je do `protect` w `config/autoupdate.php`, przy instalacji ich też nie tkniemy.

**Dlaczego to jest zapisane w kodzie, a nie w dokumentacji**: kiedyś skrypt pakowania, komenda deploy i dokumentacja operacyjna miały każdy własną listę wykluczeń; dodanie jednego prywatnego pliku witryny oznaczało poprawki w trzech miejscach. Jeśli jedno przeoczysz, plik zostanie usunięty przy następnym wdrożeniu — nie chodziło o brak zapisu, tylko o zapisanie go trzy razy, a potem rozjazd wersji.

## Co liczy się jako zmiana łamiąca

| Zmiana | Łamiąca | Dlaczego |
| --- | --- | --- |
| Dodanie tabeli / kolumny (nullable) | Nie | Stare dane nie wymagają zmian |
| Dodanie haka / parametru (dopisanego na końcu) | Nie | Stare callbacki ignorują dodatkowe parametry |
| Zmiana kolejności parametrów haka / usunięcie haka | Tak | Callbacki wtyczek dostaną przesunięte dane |
| Zmiana struktury tabel rdzenia (usunięcie kolumny, zmiana typu) | Tak | Wtyczka może czytać tę kolumnę |
| Zmiana pól wymaganych w `plugin.json` | Tak | Stare wtyczki się nie załadują |
| Zmiana nazw zmiennych szablonu | Tak | Szablony nadpisane przez skórki dostaną undefined |
| Dodanie zmiennej szablonu | Nie (ale skórki jej nie używają) | Stare szablony ignorują nową zmienną |
| Zmiana nazw kluczy w `config/` | Tak | Konfiguracja starej witryny przestaje działać, cicho spada do wartości domyślnych |

Zmiany łamiące muszą trafić na pozycję `major`, a w dokumentacji aktualizacji musi być jasno opisane, jak migrować.

## Ciche różnice przy aktualizacji starych witryn

Bardziej kłopotliwe niż awaria jest „bez błędu, ale inne zachowanie”:

- Brakujący nowy klucz w `config/installed.php` użyje swojej wartości domyślnej. Zwykle nie ma problemu, ale uważaj na klucze takie jak `pretty_urls`, gdzie **niezapisanie równa się true**; to taki klucz, na który warto zwrócić uwagę.
- Wtyczka, której `requires.Nomen` nie jest spełniony, zostanie **po cichu pominięta**; w `error_log` zapisze się tylko jeden wiersz. Po aktualizacji zawsze uruchom `php bin/nomen plugins list` i sprawdź, czy nie ma `未启用`.
- Skórka bez potrzebnego layoutu wraca do skórki domyślnej; wygląda to jak „dziwna stylizacja”, a nie jak błąd.
- `data/build.json` to znacznik wersji quickbuild; oficjalne pakiety go nie mają. Przy przejściu z quickbuild na oficjalny pakiet trzeba go usunąć, inaczej strona wersji będzie ciągle pokazywać informacje o buildzie.

## Tryb bez przyjaznych adresów URL

`app.pretty_urls` w `config/installed.php`:

| Wartość | Zachowanie |
| --- | --- |
| `true` / nie zapisane | Zwykłe ścieżki (`/login`) |
| `false` | Tryb query string (`index.php?page=login`) |

Na witrynach bez przyjaznych adresów `Router` bierze ścieżkę z `$_GET['page']`; `Response::redirect()` i wewnętrzne linki w szablonach są przepisywane przez `Url::filterHtml()`. **Wtyczki i skórki nie muszą zmieniać kodu z tego powodu**, ale ręcznie napisane adresy absolutne muszą przejść przez `Url::to()`:

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

Samodzielnie napisany `<a href="/example">` w trybie query string zostanie zmieniony przez `filterHtml()` (zmieniane są tylko adresy, pod którymi w `public/` nie ma prawdziwego pliku), więc zwykle nie musisz się tym przejmować; ale adresów składanych w JS nie da się zmienić — trzeba je samemu zbudować przez `window.Nomen.url()`.

## Środowisko uruchomieniowe

| Element | Wymaganie |
| --- | --- |
| PHP | 8.1 / 8.2 / 8.3 (CI uruchamia wszystkie trzy) |
| Rozszerzenia | `openssl`, `pdo_mysql` lub `pdo_sqlite`; opcjonalnie `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

Bez `openssl` OIDC wysyła tylko zwykły OAuth (bez id\_token); bez `gd` przesyłanie awatara spada do podania linku; bez `fileinfo` przesyłanie idzie po rozszerzeniu pliku; bez `redis` sesja i pamięć podręczna wracają do plików / bazy danych.

**Wszystkie te degradacje są ciche**; `php bin/nomen doctor` wypisze możliwości bieżącego środowiska.

## Zgodny sposób pisania migracji

Pisząc migrację, zakładaj, że „wersja tej witryny może być bardzo stara”:

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

Zmiany nieodwracalne (usunięcie kolumny, zmiana typu) wymagają osobnej wersji; najpierw cały kod czytający tę kolumnę ma przestać ją czytać, a dopiero potem ją usuń.

## Lista kontrolna

- [ ] Przed aktualizacją zrobiono kopię bazy i plików; kopia nie jest w web root
- [ ] Uruchomiono i `upgrade`, i `plugins migrate`
- [ ] W `plugins list` nie ma cicho pominiętych wtyczek
- [ ] `/api/version` pokazuje nowy numer
- [ ] Na stronie wersji nie ma pozostałości `data/build.json`
- [ ] Na witrynie bez przyjaznych adresów wyrywkowo sprawdzono linki wewnętrzne
