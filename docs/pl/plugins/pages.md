<h1>Pages: Dokumentacja w witrynie</h1>

Pisz strony Markdown bezpośrednio w witrynie, bez zakładania osobnej strony dokumentacji. Domyślnie jest zamontowane pod `/w`.

## Instalacja

Dołączone do pakietu i domyślnie włączone:

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr'],
```

## Konfiguracja

`config/plugins/pages.json`:

```json
{
    "base_path": "/w",
    "sitemap": true,
    "sitemap_interval": 3600
}
```

`base_path` to punkt montowania. Można go też zmienić na stronie „Punkty wejścia” w panelu administracyjnym (modyfikowany jest ten sam plik). Wtyczka zastępuje `/` i puste wartości wartością `/w`, więc nie licz na umieszczenie w ten sposób dokumentacji w ścieżce głównej — kolidowałoby to ze stroną główną.

## Jakie adresy są udostępniane

| Adres | Dostęp | Przeznaczenie |
| --- | --- | --- |
| `GET /w` | Publiczny | Strona główna katalogów, listuje strony pogrupowane według katalogów |
| `GET /w/{slug}` | Publiczny | Pojedyncza strona; slug obsługuje hierarchię (`local-docs/install`) |
| `GET /w/{slug}/edit` | Administrator | Edytor Markdown (stary formularz bezpośredni; panel administracyjny jest teraz SPA) |
| `POST /w/{slug}/edit` | Administrator | Zapis |
| `POST /w/{slug}/delete` | Administrator | Usunięcie |
| `POST /w/-/nav` | Administrator | Zapis paska bocznego |
| `GET /w/sitemap` | Publiczny | Sitemap dokumentacji (generowany automatycznie; `/w/sitemap.xml` to synonim) |
| `GET /w/assets/pages` | Publiczny | Arkusz stylów dokumentacji |

W panelu administracyjnym, pod „Treść”: trzy zakładki „Wszystkie / Opublikowane / Wersje robocze” oraz strona „Katalog” do zarządzania paskiem bocznym i rekordami katalogów.

## Sitemap

`/w/sitemap` (alias `/w/sitemap.xml`) jest generowany na podstawie opublikowanych stron w bazie; po utworzeniu, zmodyfikowaniu lub usunięciu strony nie trzeba aktualizować go ręcznie. Wersje robocze się nie pojawiają; strona `index` katalogu jest udostępniana pod adresem katalogu (`/w/local-docs`), a `/w/local-docs/index` pozostaje tylko wtedy, gdy sam katalog również ma stronę o tej samej nazwie. Wpisy stron mają `lastmod`, a odpowiedź ma `ETag` oraz `Cache-Control: public, max-age=...` (maksymalnie 3600 sekund).

`sitemap` jest domyślnie włączony; `sitemap_interval` to odstęp ponownego generowania (sekundy, 60–86400, domyślnie 3600). Po utworzeniu, zmodyfikowaniu, usunięciu lub zaimportowaniu strony klucz pamięci podręcznej również się zmienia, więc następne żądanie generuje go od nowa i stary sitemap nie będzie dalej używany.

Jeśli witryna ma skonfigurowane [zaplanowane zadania](../ops/schedule.nomen), `pages.sitemap` jest generowany z wyprzedzeniem według `sitemap_interval`; witryny bez cron liczą go na bieżąco przy żądaniu, z pamięcią podręczną przez ten sam czas. Po ustawieniu `sitemap` na `false`, `/w/sitemap` zwraca 404, a główny `/sitemap.xml` również generuje pusty `urlset`.

`/sitemap.xml` w katalogu głównym witryny jest dostarczany przez rdzeń i jest indeksem wskazującym na sitemap tej dokumentacji; `/robots.txt` również już na niego wskazuje.

## Pamięć podręczna

Lista stron jest buforowana przez 10 minut, HTML treści i spis treści tej strony są buforowane przez 7 dni według hasha treści, a sitemap jest buforowany przez `sitemap_interval` (domyślnie 1 godzina, odświeżany przez zaplanowane zadania; jeśli żądanie go nie znajdzie, jest liczony na bieżąco i buforowany na ten sam czas). Utworzenie, edycja, usunięcie lub import strony oraz zmiana menu katalogów zwiększają numer generacji o +1, przez co stare klucze natychmiast przestają być trafiane; zmiana jednego znaku w treści to już nowy hash. Całość można wyczyścić przez „Ustawienia → Pamięć podręczna → Wyczyść pamięć podręczną” w panelu administracyjnym.

## Dane

Dwie tabele, tworzone przez samą wtyczkę (`CREATE TABLE IF NOT EXISTS`, nie trzeba uruchamiać migracji):

| Tabela | Przechowuje |
| --- | --- |
| `pages` | Strony: slug, tytuł, treść (Markdown), status, sortowanie, streszczenie, czas aktualizacji |
| `page_menus` | Rekordy katalogów: ścieżka, tytuł, streszczenie, sortowanie, `mode` (`auto` / `manual`) |

Kolumny `page_menus` są **uzupełniane automatycznie**: przy pierwszej wizycie po zaktualizowaniu starej witryny do wersji 1.2.0 wtyczka sama wykonuje `ALTER TABLE`, dodając `title` / `summary` / `sort_order` / `mode`; nie trzeba uruchamiać migracji ręcznie.

## Dwa tryby paska bocznego

- `manual`: lista wpisów pisana ręcznie w panelu administracyjnym; dla starych witryn to tryb domyślny, zachowanie bez zmian.
- `auto`: generowany na bieżąco z drzewa slug. Podkatalogi tworzą grupę; **rozwija się tylko łańcuch, w którym znajduje się bieżąca strona**, pozostałe są zwinięte. Liście są sortowane według `sort_order`, a następnie według tytułu. Tytuł grupy to link do pierwszego dokumentu w grupie (najpierw `index`) — bez JS przechodzi bezpośrednio, z JS kliknięcie tylko rozwija lub zwija, a kliknięcie Ctrl / środkowym przyciskiem otwiera nową kartę jak zwykle.

Po przełączeniu na auto nowo dodane strony automatycznie pojawiają się na pasku bocznym, bez ręcznego dodawania wpisu za każdym razem.

## Nawigacja czytania

- **Spis treści tej strony**: h2 / h3 treści generują spis treści; na szerokich ekranach jest po prawej stronie, na wąskich zwija się do składanej sekcji „Spis treści tej strony” nad treścią; strony bez h2 / h3 go nie pokazują. Wszystkie nagłówki mają kotwice (`## 安装` → `#安装`), więc można linkować bezpośrednio do konkretnej sekcji.
- **Breadcrumb**: jeden wiersz nad treścią: `文档 / 目录 / 子目录 / 当前页`. Nazwa katalogu pochodzi z tytułu w rekordzie katalogu; jeśli go nie ma, używa się tytułu strony `index` tego katalogu; jeśli i tego nie ma, łączniki w slug zastępuje się spacjami.
- **Poprzednia / Następna**: sortowane według kolejności bieżącego paska bocznego (auto i menu pisane ręcznie są takie same); strony nieobecne na pasku bocznym są sortowane według `sort_order` w tym samym katalogu.
- **Zwijanie paska bocznego**: na szerokich ekranach lewy pasek boczny i prawy spis treści mają przycisk „Ukryj”; po zwinięciu nad treścią zostaje mały przycisk umożliwiający ponowne rozwinięcie. Stan zwinięcia jest zapisywany w cookie (`nomen_docs_panes`) i utrzymuje się przy zmianie strony oraz odświeżaniu. Poniżej 1080px te dwa przyciski nie są wyświetlane.

## Import Markdown

```bash
php bin/nomen plugins pages:sync                                # 导入插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs     # 导入某个目录
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix` to prefiks ścieżki importu do witryny; określa slug (`local-docs/install`).
- Tytuł: najpierw `title` z frontmatter; jeśli go nie ma, bierze się pierwszy H1 z treści (i usuwa ten wiersz z treści); jeśli nie ma obu, używa się nazwy pliku.
- `--update` nadpisuje istniejące strony; bez niego uzupełniane są tylko braki, a treści zmienione w witrynie nie są nadpisywane. Jeśli plik nie zawiera `sort:`, zachowana zostaje kolejność ustalona w witrynie.
- Katalogi są **rekurencyjne**: nie wkładaj katalogu, którego nie chcesz importować, do katalogu importowanego (np. nie umieszczaj notatek wewnętrznych pod `docs/`).
- Względne linki `.md` są automatycznie przepisywane na `/w/<前缀>/xxx`; odwołania wychodzące poza katalog trzeba podawać jako adresy bezwzględne, inaczej będą martwymi linkami.

## Szablony i skórki

Szablony treści (`templates/page.php`, `templates/index.php`) znajdują się we własnym katalogu wtyczki i są **dołączane bezpośrednio przez `require`, więc skórka nie może ich nadpisać**. Zewnętrzna warstwa używa rdzeniowego `templates/special.php`, który skórka może nadpisać, dzięki czemu nagłówek i stopka strony są spójne z witryną.

Chcesz zmienić układ stron dokumentacji:

- Zmień arkusz stylów: CSS serwowany przez `GET /w/assets/pages` (dołączony do wtyczki) albo dodaj reguły nadpisujące we własnej skórce.
- Zmień powłokę: nadpisz szablon rdzeniowy `special`; pamiętaj, że przekazuje trzy zmienne: `hideTitle` / `pageClass` / `extraCss`.

## Pułapki

- **`README` w slug**: `/w/*` Pages ma białą listę nginx (`pages-mount.conf`), więc wrażliwe słowo jako slug nie da 404; nie próbuj jednak obejścia ścieżek w rodzaju `..`.
- **Zmiana `base_path` nie przekierowuje starych adresów**: stare linki zwracają po prostu 404, linki w witrynie są przepisywane, a zewnętrznymi zajmij się sam.
- **Treść istnieje tylko w bazie**: strony takie jak `/w/readme`, `/w/download` są edytowane w panelu administracyjnym, nie ma ich w repozytorium; `docs/` w repozytorium to tylko źródło importu.
- **Markdown nie obsługuje surowego HTML**: najpierw przechodzi przez `htmlspecialchars`, a potem jest renderowany, więc wpisanie `<div>` wyświetli się dosłownie jako tekst.

## Lista kontrolna

- [ ] `base_path` nie koliduje z innymi trasami
- [ ] Import użył właściwego `--prefix`
- [ ] Tryb paska bocznego dobrany poprawnie (dla nowych witryn zalecany auto)
- [ ] Linki w witrynie sprawdzone jeden po drugim; nie ma czegoś takiego jak `/w/../`
