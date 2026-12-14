# Szablony: wspólne fragmenty (partials)

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu. Ręczne zmiany zostaną nadpisane.
>
> Źródło: miejsca wywołań `Response::view()` w kodzie oraz `docs-internal/docmeta/templates.json`

### _email_list

Fragment listy e-maili konta. Renderowany w szczegółach użytkownika w panelu administracyjnym, pokazuje status weryfikacji każdego e-maila i oznaczenie e-maila głównego.

- Plik: `templates/_email_list.php`
- Zmienne: `emails`, `maxEmails`, `recoveryMode`
- Uwaga: renderowany przez `Response::viewPartial` do ciągu znaków osadzonego w JSON; nie jest wyświetlany jako osobna strona.

### _lang_picker

Selektor języka. Bez JS jest to zestaw zwykłych linków wskazujących na `/special/lang`; z JS skrypt rozbudowuje je do menu rozwijanego.

- Plik: `templates/_lang_picker.php`
- Zmienne: brak (dołączany bezpośrednio przez `include` lub przekazywany w całości przez renderer przez `$props` lub podobne)
- Uwaga: dołączany przez układ skórki (skin) przez `require`; zmienne pochodzą z zakresu układu.

### _mobile_menu

Menu wysuwane (drawer) dla urządzeń mobilnych. Wejście do języka ma tylko jedną drogę: `/special/lang`; strona główna nie niesie parametru `rt`.

- Plik: `templates/_mobile_menu.php`
- Zmienne: brak (dołączany bezpośrednio przez `include` lub przekazywany w całości przez renderer przez `$props` lub podobne)
- Uwaga: renderowany przez układ skórki przez `viewPartial`.

### _site_sky

Tło z rozgwieżdżonym niebem. Domyślna skórka używa go jako najniższej warstwy strony; skórki bez rozgwieżdżonego nieba nie dołączają tego pliku.

- Plik: `templates/_site_sky.php`
- Zmienne: brak (dołączany bezpośrednio przez `include` lub przekazywany w całości przez renderer przez `$props` lub podobne)
- Uwaga: dołączany przez układ skórki przez `require`; sam nie przyjmuje zmiennych.

