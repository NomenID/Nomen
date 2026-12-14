# Hooks: renderowanie stron i nawigacja

> Ta strona jest generowana przez `code-scripts/docgen.php`; po zmianie kodu wystarczy wygenerować ją ponownie; ręczne zmiany zostaną nadpisane.
>
> Źródło: `docs-internal/docmeta/hooks.json` oraz punkty wywołań `Hooks::filter` / `Hooks::emit` w kodzie

## Hooki z tej grupy

| Hook | Typ | Parametry | Moment |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | Końcowe HTML stopki (po wyrenderowaniu config/footer.php lub partiala skórki) |
| `footer.links` | filter | links, brand, layout | Tablica linków stopki |
| `layout.body.end` | filter | html, layout | Przed `</body>` layoutu |
| `layout.body.start` | filter | html, layout | Po `<body>` layoutu |
| `layout.head` | filter | html, layout | Przed `</head>` layoutu; wartość zwracana jest wypisywana bez zmian (rdzeń najpierw umieszcza tu meta generator / wersja / skórka / język) |
| `meta.robots` | filter | directives, layout, path | Podczas składania meta robots w head; zwraca tablicę dyrektyw (np. `['noindex']`), pusta tablica oznacza brak wypisania. Layout panelu domyślnie używa `noindex, nofollow`; wtyczki mogą odblokowywać według ścieżki lub dodawać dyrektywy takie jak `noarchive` |
| `meta.tags` | filter | tags, layout | Po złożeniu meta w head strony; te zaczynające się od `og:` są wypisywane jako `property`, pozostałe jako `name` |
| `nav.items` | filter | items, userId | Po złożeniu nawigacji witryny (współdzielonej przez layout PHP i powłokę Vue) |
| `viewer.props` | filter | viewer, userId, user | Po złożeniu danych viewer SPA |

## Punkty wyzwalania

### footer.html

- Typ: filter
- Parametry: html, layout, brand, links
- Moment: końcowe HTML stopki (po wyrenderowaniu config/footer.php lub partiala skórki)
- Punkty wyzwalania:
  - `src/Footer.php` (filter)

### footer.links

- Typ: filter
- Parametry: links, brand, layout
- Moment: tablica linków stopki
- Punkty wyzwalania:
  - `src/Footer.php` (filter)

### layout.body.end

- Typ: filter
- Parametry: html, layout
- Moment: przed `</body>` layoutu
- Punkty wyzwalania: wyzwala layout skórki; kod źródłowy znajduje się w jego własnym repozytorium

### layout.body.start

- Typ: filter
- Parametry: html, layout
- Moment: po `<body>` layoutu
- Punkty wyzwalania: wyzwala layout skórki; kod źródłowy znajduje się w jego własnym repozytorium

### layout.head

- Typ: filter
- Parametry: html, layout
- Moment: przed `</head>` layoutu; wartość zwracana jest wypisywana bez zmian (rdzeń najpierw umieszcza tu meta generator / wersja / skórka / język)
- Punkty wyzwalania: wyzwala layout skórki; kod źródłowy znajduje się w jego własnym repozytorium

### meta.robots

- Typ: filter
- Parametry: directives, layout, path
- Moment: podczas składania meta robots w head; zwraca tablicę dyrektyw (np. `['noindex']`), pusta tablica oznacza brak wypisania. Layout panelu domyślnie używa `noindex, nofollow`; wtyczki mogą odblokowywać według ścieżki lub dodawać dyrektywy takie jak `noarchive`
- Punkty wyzwalania:
  - `src/Meta.php` (filter)

### meta.tags

- Typ: filter
- Parametry: tags, layout
- Moment: po złożeniu meta w head strony; te zaczynające się od `og:` są wypisywane jako `property`, pozostałe jako `name`
- Punkty wyzwalania:
  - `src/Meta.php` (filter)

### nav.items

- Typ: filter
- Parametry: items, userId
- Moment: po złożeniu nawigacji witryny (współdzielonej przez layout PHP i powłokę Vue)
- Punkty wyzwalania:
  - `src/Nav.php` (filter)

### viewer.props

- Typ: filter
- Parametry: viewer, userId, user
- Moment: po złożeniu danych viewer SPA
- Punkty wyzwalania:
  - `src/AppData.php` (filter)
