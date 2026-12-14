# Hooks : rendu des pages et navigation

> Cette page est générée par `code-scripts/docgen.php` ; après une modification du code, il suffit de la régénérer ; les modifications manuelles seront écrasées.
>
> Source : `docs-internal/docmeta/hooks.json` et les points d'appel de `Hooks::filter` / `Hooks::emit` dans le code

## Hooks de ce groupe

| Hook | Type | Paramètres | Moment |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | HTML final du pied de page (après le rendu de config/footer.php ou du partial de la skin) |
| `footer.links` | filter | links, brand, layout | Tableau des liens du pied de page |
| `layout.body.end` | filter | html, layout | Avant le `</body>` du layout |
| `layout.body.start` | filter | html, layout | Après le `<body>` du layout |
| `layout.head` | filter | html, layout | Avant le `</head>` du layout ; la valeur de retour est affichée telle quelle (le cœur y place d'abord la meta generator / version / skin / langue) |
| `meta.robots` | filter | directives, layout, path | Lors de l'assemblage de la meta robots dans le head ; renvoie le tableau de directives (p. ex. `['noindex']`) ; un tableau vide signifie aucune sortie. Le layout d'administration utilise par défaut `noindex, nofollow` ; les plugins peuvent ouvrir par chemin ou ajouter des directives comme `noarchive` |
| `meta.tags` | filter | tags, layout | Après l'assemblage de la meta du head de la page ; celles commençant par `og:` sont affichées en `property`, les autres en `name` |
| `nav.items` | filter | items, userId | Après l'assemblage de la navigation du site (partagée par le layout PHP et la coque Vue) |
| `viewer.props` | filter | viewer, userId, user | Après l'assemblage des données viewer de la SPA |

## Points de déclenchement

### footer.html

- Type : filter
- Paramètres : html, layout, brand, links
- Moment : HTML final du pied de page (après le rendu de config/footer.php ou du partial de la skin)
- Points de déclenchement :
  - `src/Footer.php` (filter)

### footer.links

- Type : filter
- Paramètres : links, brand, layout
- Moment : tableau des liens du pied de page
- Points de déclenchement :
  - `src/Footer.php` (filter)

### layout.body.end

- Type : filter
- Paramètres : html, layout
- Moment : avant le `</body>` du layout
- Points de déclenchement : déclenché par le layout de la skin ; le code source se trouve dans son propre dépôt

### layout.body.start

- Type : filter
- Paramètres : html, layout
- Moment : après le `<body>` du layout
- Points de déclenchement : déclenché par le layout de la skin ; le code source se trouve dans son propre dépôt

### layout.head

- Type : filter
- Paramètres : html, layout
- Moment : avant le `</head>` du layout ; la valeur de retour est affichée telle quelle (le cœur y place d'abord la meta generator / version / skin / langue)
- Points de déclenchement : déclenché par le layout de la skin ; le code source se trouve dans son propre dépôt

### meta.robots

- Type : filter
- Paramètres : directives, layout, path
- Moment : lors de l'assemblage de la meta robots dans le head ; renvoie le tableau de directives (p. ex. `['noindex']`) ; un tableau vide signifie aucune sortie. Le layout d'administration utilise par défaut `noindex, nofollow` ; les plugins peuvent ouvrir par chemin ou ajouter des directives comme `noarchive`
- Points de déclenchement :
  - `src/Meta.php` (filter)

### meta.tags

- Type : filter
- Paramètres : tags, layout
- Moment : après l'assemblage de la meta du head de la page ; celles commençant par `og:` sont affichées en `property`, les autres en `name`
- Points de déclenchement :
  - `src/Meta.php` (filter)

### nav.items

- Type : filter
- Paramètres : items, userId
- Moment : après l'assemblage de la navigation du site (partagée par le layout PHP et la coque Vue)
- Points de déclenchement :
  - `src/Nav.php` (filter)

### viewer.props

- Type : filter
- Paramètres : viewer, userId, user
- Moment : après l'assemblage des données viewer de la SPA
- Points de déclenchement :
  - `src/AppData.php` (filter)
