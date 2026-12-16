<h1>Pisanie wtyczki</h1>

Wtyczka to katalog `plugins/<slug>/` zawierający `plugin.json`. Instalacja wtyczki nie wymaga zmian w kodzie rdzenia: wrzuć ją do `plugins/` i włącz poleceniem `php bin/nomen plugins enable <slug>` (zapisuje ono nazwę katalogu w polu `enabled` pliku `config/plugins.php`).

Ta strona zaczyna od repozytorium szkieletu i krok po kroku przerabia je na działającą wtyczkę. Kolejne strony omawiają odpowiednio manifest, hooki, strony, strony administracyjne, szablony, sloty front-endowe, migracje, API i obsługę wielu języków.

## 1. Pobierz szkielet

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

Albo po prostu skopiuj katalog. Szkielet zawiera już jedną stronę specjalną, jeden hook i jeden arkusz stylów:

```
example/
├── plugin.json            清單
├── src/Plugin.php         boot + 鉤子處理函數
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

Włącz ją:

```bash
php bin/nomen plugins enable example
```

Ten krok uruchamia migracje samej wtyczki, wywołuje callbacki `install` / `enable` z manifestu, a następnie zapisuje `config/plugins.php`. Możesz też bezpośrednio edytować tablicę `enabled` w tym pliku — efekt ten sam, tylko callbacki są pomijane.

Wejdź na `/special/example`, a zobaczysz małą tabelkę dołączoną do szkieletu; nad stroną logowania pojawi się dodatkowy wiersz komunikatu.

```bash
php bin/nomen plugins list
```

wypisuje wszystkie wtyczki i ich trzy stany: `włączona` / `nie włączona` / `włączona, ale nie udało się załadować`. Nad wierszem, który się nie załadował, zwykle jest wiersz z przyczyną, np. `wymaga Nomen >=1.5.0, obecnie 1.3.10`.

## 2. Co się dzieje, gdy nadchodzi żądanie

1. `public/index.php` wywołuje `Plugins::boot()`.
1. Czyta `enabled` z `config/plugins.php`, sortuje kolejność według `requires.plugins`, po czym czyta każdy plik `plugins/<slug>/plugin.json`.
1. Weryfikuje `requires` (wersję Nomen, rozszerzenia PHP, zależne wtyczki). Jeśli coś nie jest spełnione, wtyczka jest pomijana, do `error_log` trafia jeden wiersz, a na stronie nic się nie wyświetla.
1. Rejestruje prefiks PSR-4 dla `autoload`, podpina `hooks`, `provides`, `permissions`, `settings`, strony, punkty podpięcia, `assets`, `schedule`, a na końcu wywołuje `boot`.
1. Trasy rdzenia są rejestrowane po trasach wtyczek, więc wtyczka nie może nadpisać takich wejść jak `/login` czy `/oauth/*`.

`boot` wykonuje się tylko raz i nadaje się do rejestrowania tras, stron administracyjnych i poleceń CLI. **Nie** odpytuj bazy, nie wysyłaj maili ani nie pisz logów w `boot` — wykonuje się przy każdym żądaniu.

## 3. Pierwsza zmiana: zmiana sluga

Slug szkieletu to `example`; zmiana na własną nazwę (np. `bookmarks`) wymaga zmian w czterech miejscach:

| Miejsce | Co zmienić |
| --- | --- |
| Nazwa katalogu | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, prefiks `autoload` oraz nazwy klas w `boot` i hookach |
| `src/Plugin.php` | Wiersz `namespace Nomen\Plugin\Bookmarks;` |
| Rejestracja `Assets` | `Plugins::style('bookmarks', 'bookmarks.css')`, razem z nazwą pliku zasobów |

Prefiks przestrzeni nazw zwykle wygląda tak: `Nomen\Plugin\<slug z wielkiej litery>`, a katalog to `src/`. Nazwa klasy i nazwa pliku muszą się zgadzać, inaczej PSR-4 ich nie znajdzie.

## 4. Zmiana tej strony

`renderStatus()` z `src/Plugin.php` zwraca ciąg HTML, a rdzeń wkłada go do otoczki strony specjalnej:

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<szablon>', $dane)` renderuje `templates/status.php` i zwraca wynik jako ciąg znaków. Dane przekazuje się jako tablicę asocjacyjną i w szablonie używa się ich bezpośrednio jako zmiennych (po `extract()`).

Cała zawartość generowana przez szablon musi być escapowana — to twardy wymóg:

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. Zmiana tekstu oznacza zmianę słownika

Klucze `t()` to**oryginalne zdania angielskie**, a nie krótkie identyfikatory. `t('Bookmarks')` na angielskiej stronie wyświetla się bez zmian; na chińskiej stronie szuka tłumaczenia `"Bookmarks"` w pliku `i18n/zh-hans.json`; jeśli go nie ma, wraca do oryginalnego zdania angielskiego.

Dlatego dodanie jednego tekstu wymaga dwóch rzeczy: napisz w kodzie `t('English sentence.')`, a następnie dodaj to zdanie do `i18n/en.json` (klucz = wartość) i `i18n/zh-hans.json` (klucz = tłumaczenie chińskie). Brakujące języki po prostu wracają do angielskiego, bez błędu.

## 6. Debugowanie

- **Biały ekran / 500**: sprawdź log błędów PHP (`/www/wwwlogs/<domena>.error.log`; lokalnie wyjście `php -S`). Wtyczka, która się nie załadowała, niekoniecznie oznacza błąd krytyczny; `plugins list` to oznaczy.
- **Zmiany nie działają**: jeśli opcache jest włączony, a sprawdzanie znaczników czasu wyłączone, przeładuj PHP-FPM; zwykłe pliki PHP zwykle działają od razu po zapisaniu i odświeżeniu.
- **Trasa zwraca 404**: `Plugins::route()` działa tylko wewnątrz `boot`; nawet jeśli punkt podpięcia jest zadeklarowany w `plugin.json`, trasy i tak trzeba rejestrować samodzielnie.
- **Hooki nie działają**: najpierw potwierdź poleceniem `php bin/nomen plugins list`, że wtyczka jest `włączona`, potem sprawdź, czy nazwy klas i metod w `hooks` manifestu są poprawnie zapisane.

## 7. Czego nie robić

- **Nie rób ALTER na tabelach rdzenia.** Struktura tabel rdzenia nie jest API wtyczek i zmienia się przy aktualizacjach. Jeśli chcesz przechowywać dane, użyj własnych tabel (zobacz [Migracje i polecenia](migrations.nomen)).
- **Nie wkładaj `vendor/` do katalogu wtyczki.** Zależności instaluj w katalogu głównym projektu; wtyczka po prostu korzysta z autoloadera.
- **Nie zapisuj sekretów, tokenów ani haseł w `ActivityLog` ani w treści powiadomień.** Zarówno panel administracyjny, jak i eksport CSV je wyprowadzą.
- **Wtyczki działają z PHP o pełnych uprawnieniach**, czyli na poziomie kodu strony. Instaluj tylko wtyczki, którym ufasz.

## Co dalej

| Co chcesz zobaczyć | Gdzie |
| --- | --- |
| Każde pole `plugin.json` | [Pola manifestu](manifest.nomen) |
| Pisanie opisów, rejestrowanie składni | [NomenCode](../nomencode.nomen) |
| Podpinanie hooków do zmiany zachowania | [Hooki](hooks.nomen) |
| Dodawanie stron, tras i publicznych wejść | [Strony i trasy](pages-and-routes.nomen) |
| Dodawanie stron administracyjnych | [Strony administracyjne](admin-pages.nomen) |
| Doczepianie UI do stron front-endowych | [Sloty front-endowe](ui-slots.nomen) |
| Szablony i zasoby statyczne | [Szablony i zasoby](templates-and-assets.nomen) |
| Tworzenie tabel, migracje, rejestrowanie poleceń | [Migracje i polecenia](migrations.nomen) |
| Włączanie, wyłączanie, odinstalowywanie, aktualizacja | [Cykl życia](lifecycle.nomen) |
| Dodawanie modułów do `/nomen-api` | [API strony](api.nomen) |
| Wiele języków | [Wiele języków](i18n.nomen) |
| Polling statusu mobilnego | [Status mobilny i potwierdzanie na telefonie](mobile-status.nomen) |
| Wydanie | [Wydanie](release.nomen) |
