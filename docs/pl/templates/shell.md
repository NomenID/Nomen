# Szablon: powłoka strony

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu; ręczne zmiany zostaną nadpisane.
>
> Źródło: miejsca wywołań `Response::view()` w kodzie oraz `docs-internal/docmeta/templates.json`

### app-shell

Powłoka frontendowej aplikacji Vue. Wyprowadza tylko punkt montowania i dane początkowe; treść strony przejmuje router frontendu.

- Plik: `templates/app-shell.php`
- Zmienne: `appProps`, `title`

### admin-shell

Powłoka administracyjnej aplikacji Vue. Tak jak frontend, jest to punkt montowania + dane początkowe; układ dostarcza plik `admin-app.php` skórki.

- Plik: `templates/admin-shell.php`
- Zmienne: `appProps`

### special

Powłoka stron specjalnych. Strony wersji, strony licencji, strony wtyczek — wszystkie strony `/special/<slug>` korzystają z tej warstwy.

- Plik: `templates/special.php`
- Zmienne: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: przekaż true, aby nie renderować tytułu strony (używa tego wtyczka Pages)
  - `pageClass`: klasa dodawana do kontenera, np. `special-page--docs`
  - `extraCss`: tablica adresów dodatkowych arkuszy stylów
