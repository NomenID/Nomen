<h1>Wydawanie wtyczek</h1>

Numer wersji wtyczki, README, licencja i proces wydawania to dwie sprawy całkowicie odrębne od rdzenia. Aktualizacja rdzenia nie powinna zmuszać do aktualizowania wtyczki, a wtyczka nie powinna zakładać, że zawsze wydaje się ją synchronicznie z rdzeniem.

## Numer wersji

`major.minor.patch`, zapisany w `version` w `plugin.json`:

| Część | Kiedy zmieniać |
| --- | --- |
| `patch` | Tylko poprawki błędów, zmiany tekstów lub zmiana licencji |
| `minor` | Dodano możliwości (nowe haki, nowe strony, nowe polecenia) |
| `major` | Zmiany niezgodne: usunięte klucze konfiguracji, zmieniona struktura tabeli, wymagana nowsza wersja rdzenia |

`requires.Nomen` zmienia się razem z tym: jeśli używasz interfejsu dostępnego tylko w nowym rdzeniu, podnieś dolny limit. **Niższy dolny limit nie zaszkodzi**; za wysoki oznacza odcięcie starych witryn, które wciąż działają.

## Przed wydaniem

```bash
# 1. 清单能读、插件能加载
php bin/nomen plugins list

# 2. 多语言齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find plugins/example -name '*.php' -exec php -l {} \;

# 4. 两种数据库都试过迁移
php bin/nomen plugins migrate example
```

Punkt 4 łatwo pominąć: jakkolwiek poprawnie napisany jest `.mysql.sql`, wersja SQLite może mieć różnicę składniową; jeśli nie przetestujesz lokalnie, zostanie ci czekanie, aż zgłosi to użytkownik.

## Co musi znaleźć się w pakiecie

```
example/
├── plugin.json        必须
├── src/
├── templates/         有页面就带
├── layouts/           插件自带布局
├── assets/            CSS / JS / 图片
├── i18n/              25 份
├── database/migrations/
├── README.md          必须：写清这个插件干什么、装在哪、开了哪些地址
├── LICENSE            必须：协议全文
└── .git/              不要带进发布包
```

Pierwszy akapit `LICENSE` to deklaracja samego autora, a po pustej linii następuje pełny tekst licencji; `license` w `plugin.json` przyjmuje identyfikator SPDX, oba muszą się zgadzać. Nagłówek plików źródłowych również trzyma się tej samej konwencji (zwyczaj w tym repozytorium to siedem linii: prawa autorskie, licencja, odwołanie do LICENSE, Source, Project).

## Co README musi jasno opisać

- Do czego służy wtyczka i gdzie się ją instaluje (`enabled` w `config/plugins.php`)
- Jakie adresy są otwarte: strony specjalne, punkty montowania, strony administracyjne, trasy (route)
- Czy tworzy tabele i jakie migracje zostały uruchomione
- Jakie polecenia rejestruje
- Jakich rozszerzeń PHP wymaga i jakiej wersji rdzenia potrzebuje
- Licencję

**Nie pozwól, aby następna osoba utrzymująca wtyczkę musiała zgadywać.** To jedyna część kontraktu wtyczki, której nie da się sprawdzić automatycznie, a która najbardziej wpływa na długoterminowe utrzymanie.

## Wydanie

```bash
git tag v1.2.0
git push origin main --tags
```

W GitHub Release napisz, co zmieniło się w tej wersji (zmiany odczuwalne dla użytkownika, nie tytuły commitów) i dołącz zip lub pakiet źródłowy. Wtyczka zwykle nie potrzebuje osobnej strony do pobierania: `git clone` jest sposobem instalacji.

## Dystrybucja z pakietem rdzenia

Jeśli wtyczka ma być wydawana razem z pakietem wydawniczym rdzenia (obecnie jest ich sześć: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`), trzeba zrobić trzy rzeczy:

1. Dodać slug do `$bundledPlugins` w `code-scripts/build-dist.php` repozytorium rdzenia;
1. Domyślna lista `enabled` w `config/plugins.php` decyduje, czy po instalacji wtyczka jest domyślnie włączona—**bądź ostrożny**, domyślne włączenie oznacza, że każda nowa witryna zyskuje dodatkową powierzchnię ataku i koszt utrzymania; `search` to przykład wtyczki dołączanej do pakietu, ale domyślnie wyłączonej;
1. Dodać wiersz do oficjalnej tabeli wtyczek w `docs/plugins/index.md`.

Skrypt pakujący najpierw klonuje te wtyczki do `plugins/`, a potem pakuje; jeśli którejś brakuje, od razu kończy pracę z błędem.

## Dystrybucja bez dołączania do pakietu

Wtyczka może nadal być wydawana tylko we własnym repozytorium; użytkownik klonuje ją do `plugins/<slug>` i włącza. Dzięki temu pakiet rdzenia nie rośnie przez wtyczki. Oficjalny `quick-central-login` jest właśnie takim przypadkiem.

## Nie zgub danych użytkownika przy aktualizacji

- Migracje tylko dodają; już wydanych plików się nie zmienia.
- Przy zmianie nazwy klucza konfiguracji trzeba jednocześnie czytać stary klucz (`Plugins::config()` scala plik z wartościami domyślnymi, więc dopóki stary klucz istnieje, można go odczytać), a usunąć go w następnej wersji major.
- Odinstalowanie wtyczki**nie jest tym samym** co usunięcie tabeli. To dobrze, że dane zostają w bazie po usunięciu katalogu przez użytkownika; jeśli naprawdę trzeba posprzątać, udostępnij polecenie `example:uninstall`, aby to użytkownik zdecydował.
