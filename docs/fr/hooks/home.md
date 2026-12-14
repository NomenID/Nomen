# Hook : page d'accueil

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code ; les modifications manuelles seront écrasées.
>
> Source : `docs-internal/docmeta/hooks.json` et les appels à `Hooks::filter` / `Hooks::emit` dans le code

## Hooks de ce groupe

| Hook | Type | Arguments | Quand |
|---|---|---|---|
| `homepage.links` | filter | links | le groupe de liens en bas de la page d'accueil ; si une entrée ajoutée porte `by` (le nom affiché de l'extension), l'éditeur « Page d'accueil » de l'administration la marque « hébergée par X » |
| `homepage.sections` | filter | sections, home | les blocs de contenu par défaut de la page d'accueil ; les extensions renvoient un tableau de fragments HTML |

## Points de déclenchement

### homepage.links

- Type : filter
- Arguments : links
- Quand : le groupe de liens en bas de la page d'accueil ; si une entrée ajoutée porte `by` (le nom affiché de l'extension), l'éditeur « Page d'accueil » de l'administration la marque « hébergée par X »
- Points de déclenchement :
  - `src/Homepage.php` (filter)

### homepage.sections

- Type : filter
- Arguments : sections, home
- Quand : les blocs de contenu par défaut de la page d'accueil ; les extensions renvoient un tableau de fragments HTML
- Points de déclenchement :
  - `templates/home.php` (filter)
