# config/nomencode.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; wystarczy wygenerować ją ponownie po zmianie kodu; ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/nomencode.php`

Ustawienia parsera NomenCode: użycie PHP lub rezydentnego demona / lokalnie zainstalowanego pliku wykonywalnego C, rozwinięcie szablonów plików, przełącznik białej listy HTML oraz wartość domyślna używana, gdy `@redirect` nie określa kodu statusu.

Łącznie 9 elementów.

## Elementy konfiguracji

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `engine` | — | php | Parser: `php` używa implementacji wbudowanej w rdzeń (domyślnie), `c` używa rezydentnego demona lub pliku wykonywalnego NomenCode wskazanego przez `binary`, a `auto` używa C, jeśli dostępna jest jedna z tych opcji. |
| `socket` | — | '' | Ścieżka gniazda Unix dla `nomencode daemon --socket`, np. `/run/nomencode/render.sock`. Jeśli jest ustawiona, najpierw używany jest proces rezydentny; pojedyncze renderowanie kosztuje tylko jedną lokalną podróż w obie strony; w razie braku połączenia automatycznie następuje powrót do `binary` i PHP. |
| `endpoint` | — | '' | `host:port` demona, dla systemu Windows lub innej maszyny; `socket` ma priorytet. |
| `binary` | — | '' | Bezwzględna ścieżka parsera C; służy do uruchamiania procesu podrzędnego, gdy nie ma demona. Pozostawienie puste oznacza rezygnację z C. Na hostach BaoTa ten katalog należy dodać do `open_basedir`. |
| `templates` | — | true | Czy rozwijać `{{Name\|arg}}` przez hook `nomencode.template`. Rdzeń sam nie czyta plików; szablony dostarcza Pages. |
| `template_depth` | — | 16 | Maksymalna głębokość zagnieżdżenia szablonów; po przekroczeniu oryginalny tekst jest zachowywany i zapisywany jest dziennik. |
| `html` | — | true | Czy zezwalać na surowy HTML i bloki `::html`. Po wyłączeniu obie formy są wyświetlane jako kod, a cała zawartość jest escape'owana. |
| `timeout` | — | 1 | Ile sekund może maksymalnie czekać pojedyncze renderowanie C (demon lub proces podrzędny); po przekroczeniu to renderowanie wraca do PHP. |
| `redirect_status` | — | 301 | Kod statusu używany, gdy `@redirect` nie określa `code=` / `status=` / `permanent` / `temporary`; może to być tylko 301 lub 302. Pages domyślnie używa 301; napisz 302, aby być zgodnym z wersją C z linii poleceń. |
