# Hooki: żądania i routing

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne edycje zostaną nadpisane.
>
> Źródło: `docs-internal/docmeta/hooks.json` oraz miejsca wywołania `Hooks::filter` / `Hooks::emit` w kodzie

## Hooki w tej grupie

| Hook | Typ | Argumenty | Kiedy |
|---|---|---|---|
| `request.before` | run | method, path | przed dopasowaniem tras (ścieżka bazowa już usunięta, wzorce `?page=` również znormalizowane); zwrócenie `false` oznacza, że plugin sam wyprowadził odpowiedź i dopasowanie się kończy. Nadaje się do stron konserwacyjnych, blokowania IP i przekierowań całej witryny |
| `route.not_found` | run | method, path | przed ujednoliconym 404, gdy żadna trasa nie pasuje; zwrócenie `false` oznacza, że plugin to obsłużył (niestandardowe linki bezpośrednie, przekierowania starych adresów itp.) |

## Miejsca wywołania

### request.before

- Typ: run
- Argumenty: method, path
- Kiedy: przed dopasowaniem tras (ścieżka bazowa już usunięta, wzorce `?page=` również znormalizowane); zwrócenie `false` oznacza, że plugin sam wyprowadził odpowiedź i dopasowanie się kończy. Nadaje się do stron konserwacyjnych, blokowania IP i przekierowań całej witryny
- Miejsca wywołania:
  - `src/Router.php` (run)

### route.not_found

- Typ: run
- Argumenty: method, path
- Kiedy: przed ujednoliconym 404, gdy żadna trasa nie pasuje; zwrócenie `false` oznacza, że plugin to obsłużył (niestandardowe linki bezpośrednie, przekierowania starych adresów itp.)
- Miejsca wywołania:
  - `src/Router.php` (run)
