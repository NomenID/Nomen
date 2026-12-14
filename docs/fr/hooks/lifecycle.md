# Hooks : requêtes et routage

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après une modification du code — les modifications manuelles seront écrasées.
>
> Source : `docs-internal/docmeta/hooks.json` et les points d'appel de `Hooks::filter` / `Hooks::emit` dans le code

## Hooks de ce groupe

| Hook | Type | Arguments | Moment |
|---|---|---|---|
| `request.before` | run | method, path | avant la correspondance de route (le chemin de base est déjà retiré, les motifs `?page=` sont aussi normalisés) ; renvoyer `false` signifie que le plugin a déjà émis une réponse et la correspondance s'arrête. Adapté aux pages de maintenance, au blocage d'IP et aux redirections de tout le site |
| `route.not_found` | run | method, path | avant le 404 unifié lorsqu'aucune route ne correspond ; renvoyer `false` signifie que le plugin l'a géré (permaliens personnalisés, redirections d'anciennes adresses, etc.) |

## Points d'appel

### request.before

- Type : run
- Arguments : method, path
- Moment : avant la correspondance de route (le chemin de base est déjà retiré, les motifs `?page=` sont aussi normalisés) ; renvoyer `false` signifie que le plugin a déjà émis une réponse et la correspondance s'arrête. Adapté aux pages de maintenance, au blocage d'IP et aux redirections de tout le site
- Points d'appel :
  - `src/Router.php` (run)

### route.not_found

- Type : run
- Arguments : method, path
- Moment : avant le 404 unifié lorsqu'aucune route ne correspond ; renvoyer `false` signifie que le plugin l'a géré (permaliens personnalisés, redirections d'anciennes adresses, etc.)
- Points d'appel :
  - `src/Router.php` (run)
