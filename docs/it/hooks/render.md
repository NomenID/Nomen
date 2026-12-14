# Hook: rendering delle pagine e navigazione

> Questa pagina è generata da `code-scripts/docgen.php`; dopo una modifica al codice basta rigenerarla; le modifiche manuali verranno sovrascritte.
>
> Fonte: `docs-internal/docmeta/hooks.json` e i punti di chiamata di `Hooks::filter` / `Hooks::emit` nel codice

## Hook di questo gruppo

| Hook | Tipo | Parametri | Momento |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | HTML finale del footer (dopo il rendering di config/footer.php o del partial della skin) |
| `footer.links` | filter | links, brand, layout | Array dei link del footer |
| `layout.body.end` | filter | html, layout | Prima del `</body>` del layout |
| `layout.body.start` | filter | html, layout | Dopo il `<body>` del layout |
| `layout.head` | filter | html, layout | Prima del `</head>` del layout; il valore di ritorno viene emesso così com'è (il core inserisce qui per primo la meta generator / versione / skin / lingua) |
| `meta.robots` | filter | directives, layout, path | Durante l'assemblaggio della meta robots nell'head; restituisce l'array di direttive (es. `['noindex']`), un array vuoto significa nessuna emissione. Il layout admin usa per impostazione predefinita `noindex, nofollow`; i plugin possono aprire per percorso o aggiungere direttive come `noarchive` |
| `meta.tags` | filter | tags, layout | Dopo l'assemblaggio della meta dell'head della pagina; quelle che iniziano con `og:` vengono emesse come `property`, le altre come `name` |
| `nav.items` | filter | items, userId | Dopo l'assemblaggio della navigazione del sito (condivisa dal layout PHP e dalla shell Vue) |
| `viewer.props` | filter | viewer, userId, user | Dopo l'assemblaggio dei dati viewer della SPA |

## Punti di attivazione

### footer.html

- Tipo: filter
- Parametri: html, layout, brand, links
- Momento: HTML finale del footer (dopo il rendering di config/footer.php o del partial della skin)
- Punti di attivazione:
  - `src/Footer.php` (filter)

### footer.links

- Tipo: filter
- Parametri: links, brand, layout
- Momento: array dei link del footer
- Punti di attivazione:
  - `src/Footer.php` (filter)

### layout.body.end

- Tipo: filter
- Parametri: html, layout
- Momento: prima del `</body>` del layout
- Punti di attivazione: attivato dal layout della skin; il codice sorgente è nel suo repository

### layout.body.start

- Tipo: filter
- Parametri: html, layout
- Momento: dopo il `<body>` del layout
- Punti di attivazione: attivato dal layout della skin; il codice sorgente è nel suo repository

### layout.head

- Tipo: filter
- Parametri: html, layout
- Momento: prima del `</head>` del layout; il valore di ritorno viene emesso così com'è (il core inserisce qui per primo la meta generator / versione / skin / lingua)
- Punti di attivazione: attivato dal layout della skin; il codice sorgente è nel suo repository

### meta.robots

- Tipo: filter
- Parametri: directives, layout, path
- Momento: durante l'assemblaggio della meta robots nell'head; restituisce l'array di direttive (es. `['noindex']`), un array vuoto significa nessuna emissione. Il layout admin usa per impostazione predefinita `noindex, nofollow`; i plugin possono aprire per percorso o aggiungere direttive come `noarchive`
- Punti di attivazione:
  - `src/Meta.php` (filter)

### meta.tags

- Tipo: filter
- Parametri: tags, layout
- Momento: dopo l'assemblaggio della meta dell'head della pagina; quelle che iniziano con `og:` vengono emesse come `property`, le altre come `name`
- Punti di attivazione:
  - `src/Meta.php` (filter)

### nav.items

- Tipo: filter
- Parametri: items, userId
- Momento: dopo l'assemblaggio della navigazione del sito (condivisa dal layout PHP e dalla shell Vue)
- Punti di attivazione:
  - `src/Nav.php` (filter)

### viewer.props

- Tipo: filter
- Parametri: viewer, userId, user
- Momento: dopo l'assemblaggio dei dati viewer della SPA
- Punti di attivazione:
  - `src/AppData.php` (filter)
