# Hook: homepage

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer opnieuw na codeaanpassingen; handmatige bewerkingen worden overschreven.
>
> Bron: `docs-internal/docmeta/hooks.json` en de `Hooks::filter` / `Hooks::emit`-aanroepen in de code

## Hooks in deze groep

| Hook | Type | Argumenten | Wanneer |
|---|---|---|---|
| `homepage.links` | filter | links | de linkgroep onderaan de homepage; als een toegevoegde vermelding `by` draagt (de weergavenaam van de plug-in), markeert de homepage-editor in de admin deze als "gehost door X" |
| `homepage.sections` | filter | sections, home | de standaard inhoudsblokken van de homepage; plug-ins geven een array van HTML-fragmenten terug |

## Triggerpunten

### homepage.links

- Type: filter
- Argumenten: links
- Wanneer: de linkgroep onderaan de homepage; als een toegevoegde vermelding `by` draagt (de weergavenaam van de plug-in), markeert de homepage-editor in de admin deze als "gehost door X"
- Triggerpunten:
  - `src/Homepage.php` (filter)

### homepage.sections

- Type: filter
- Argumenten: sections, home
- Wanneer: de standaard inhoudsblokken van de homepage; plug-ins geven een array van HTML-fragmenten terug
- Triggerpunten:
  - `templates/home.php` (filter)
