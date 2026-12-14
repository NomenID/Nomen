<h1>Strony w witrynie (Pages)</h1>

Pisz strony Markdown bezpośrednio w witrynie, bez zakładania osobnego serwisu dokumentacji. Domyślnie dostępne pod `/w`.

## Włączanie

Dostarczane z pakietem i domyślnie włączone. Punkt montowania:

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

Punkt montowania można zmienić w panelu administracyjnym. `history` może mieć wartość `public`, `editors` lub `admin`; przy `admin` historię stron widzą tylko administratorzy, a zwykli goście (w tym osoby z uprawnieniami do edycji) po otwarciu adresu historii otrzymają 404. `html` jest domyślnie włączony; HTML w treści strony przechodzi przez filtr białej listy; przy `false` wszystko jest zamieniane na tekst. `sitemap` jest domyślnie włączony, a `sitemap_interval` to odstęp między ponownymi generowaniami (w sekundach, 60–86400, domyślnie 3600); gdy tylko strona się zmieni, zmienia się klucz pamięci podręcznej, a następne żądanie natychmiast generuje ją ponownie.

## Tworzenie stron

Panel administracyjny → „Treść" → Nowa, albo zaimportuj katalog:

```bash
php bin/nomen plugins pages:sync                                        # 插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 导入目录
```

- Strony można pisać w Markdownie lub NomenCode, a Pages rozpoznaje format po treści: `@nomencode` samo w linii to deklaracja i cała strona jest renderowana jako NomenCode. Bez deklaracji decyduje pierwsza napotkana cecha — Markdown, jak nagłówek `#`, lista czy link, albo NomenCode, jak nagłówek `::` lub znacznik w linii; jeśli nie ma żadnej, używany jest Markdown. Nagłówki i spis treści po prawej są nadal generowane.
- W treści można pisać HTML bezpośrednio: elementy blokowe (`<div>`, `<table>`, `<details>` itd.) kończą się przy pustej linii, a znaczniki liniowe (`<b>`, `<span>`, `<a>` itd.) zwykle mieszają się z tekstem. Znaczniki i atrybuty przechodzą przez białą listę; skrypty, atrybuty zdarzeń i adresy `javascript:` są odrzucane.
- Strony `@nomencode` i szablony z `templates/` również mogą używać HTML; po rozwinięciu parametrów szablonu treść ponownie przechodzi przez filtr.
- `--prefix` określa ścieżkę w witrynie (`local-docs/install`).
- `--update` nadpisuje istniejące strony; bez tej opcji dodawane są tylko brakujące.
- Katalog jest odczytywany **rekurencyjnie**; nie umieszczaj wewnętrznych notatek w importowanym katalogu.
- Względne linki `.md` są przepisywane na adresy wewnętrzne; odwołania między katalogami wymagają adresów bezwzględnych.

Dodanie `?view=nomenpagesraw` do adresu strony pozwala zobaczyć nieprzetworzoną treść; wynik jest typu `text/plain`. Wersje robocze są dostępne tylko dla osób z uprawnieniami do edycji.

## Historia

Każde zapisanie pozostawia jedną wersję; przycisk „Historia" w prawym górnym rogu strony pozwala porównywać i przywracać. Na stronie historii administratorzy mogą usuwać pojedyncze wersje, a także wyczyścić całą historię strony; treść strony pozostaje nietknięta. Usuwanie wersji jest zapisywane w dzienniku aktywności.

## Pasek boczny

`page_menus` ma dwa tryby:

- `manual`: wpisy pisane ręcznie w panelu (domyślnie w starszych witrynach).
- `auto`: generowany z drzewa slugów; podkatalogi tworzą grupę, a grupa bieżącej strony jest rozwinięta. Nowe strony pojawiają się automatycznie.

## Dane

Dwie tabele, które wtyczka tworzy sama (`CREATE TABLE IF NOT EXISTS`, bez uruchamiania migracji): `pages`, `page_menus`. Po aktualizacji starsza witryna przy pierwszej wizycie automatycznie uzupełnia nowe kolumny tabeli `page_menus`.

## Szczegółowe wyjaśnienia

Lista adresów, szczegóły importu, granica między szablonami a skórkami oraz ograniczenia możliwości Markdown: zobacz [Oficjalna wtyczka / Pages](plugins/pages.nomen).
