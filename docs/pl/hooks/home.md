# Hak: strona główna

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu; ręczne zmiany zostaną nadpisane.
>
> Źródło: `docs-internal/docmeta/hooks.json` oraz miejsca wywołań `Hooks::filter` / `Hooks::emit` w kodzie

## Hooki z tej grupy

| Hak | Typ | Argumenty | Kiedy |
|---|---|---|---|
| `homepage.links` | filter | links | grupa linków na dole strony głównej; jeśli dodany wpis ma `by` (nazwę wyświetlaną wtyczki), edytor „Strona główna" w panelu oznacza go „hostowane przez X" |
| `homepage.sections` | filter | sections, home | domyślne bloki treści strony głównej; wtyczki zwracają tablicę fragmentów HTML |

## Punkty wyzwalania

### homepage.links

- Typ: filter
- Argumenty: links
- Kiedy: grupa linków na dole strony głównej; jeśli dodany wpis ma `by` (nazwę wyświetlaną wtyczki), edytor „Strona główna" w panelu oznacza go „hostowane przez X"
- Punkty wyzwalania:
  - `src/Homepage.php` (filter)

### homepage.sections

- Typ: filter
- Argumenty: sections, home
- Kiedy: domyślne bloki treści strony głównej; wtyczki zwracają tablicę fragmentów HTML
- Punkty wyzwalania:
  - `templates/home.php` (filter)
