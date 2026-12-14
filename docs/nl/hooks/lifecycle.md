# Hooks: verzoeken en routing

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer hem opnieuw na codewijzigingen — handmatige bewerkingen worden overschreven.
>
> Bron: `docs-internal/docmeta/hooks.json` en de aanroeppunten van `Hooks::filter` / `Hooks::emit` in de code

## Hooks in deze groep

| Hook | Type | Argumenten | Wanneer |
|---|---|---|---|
| `request.before` | run | method, path | vóór het matchen van routes (het basispad is al verwijderd, `?page=`-patronen zijn ook genormaliseerd); `false` retourneren betekent dat de plugin zelf al een respons heeft uitgevoerd en het matchen stopt. Geschikt voor onderhoudspagina's, IP-blokkering en omleidingen voor de hele site |
| `route.not_found` | run | method, path | vóór de uniforme 404 wanneer geen enkele route matcht; `false` retourneren betekent dat de plugin het heeft afgehandeld (aangepaste permalinks, omleidingen van oude adressen en dergelijke) |

## Aanroeppunten

### request.before

- Type: run
- Argumenten: method, path
- Wanneer: vóór het matchen van routes (het basispad is al verwijderd, `?page=`-patronen zijn ook genormaliseerd); `false` retourneren betekent dat de plugin zelf al een respons heeft uitgevoerd en het matchen stopt. Geschikt voor onderhoudspagina's, IP-blokkering en omleidingen voor de hele site
- Aanroeppunten:
  - `src/Router.php` (run)

### route.not_found

- Type: run
- Argumenten: method, path
- Wanneer: vóór de uniforme 404 wanneer geen enkele route matcht; `false` retourneren betekent dat de plugin het heeft afgehandeld (aangepaste permalinks, omleidingen van oude adressen en dergelijke)
- Aanroeppunten:
  - `src/Router.php` (run)
