# Szablony: strona główna

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne edycje zostaną nadpisane.
>
> Źródło: miejsca wywołań `Response::view()` w kodzie i `docs-internal/docmeta/templates.json`

### home

Domyślna strona główna. Czyste wyjście PHP; tytuł, podtytuł i przyciski są czytane z ustawień serwisu, a sekcje treści wyznacza hook `homepage.sections`.

- Plik: `templates/home.php`
- Zmienne: `home`, `brand`, `urls`, `links`

### home-page

Otoczka, gdy strona główna wskazuje stronę Pages. Umieszcza treść strony w powłoce serwisu bez dodatkowego układu.

- Plik: `templates/home-page.php`
- Zmienne: `page`, `html`

### home-custom

Otoczka dla niestandardowych szablonów strony głównej. HTML zwracany przez `config/home-*.php` jest osadzany bezpośrednio; oficjalny serwis używa go do zamontowania `home-nomenid.php`.

- Plik: `templates/home-custom.php`
- Zmienne: `body`
