# Hooks: Seiten-Rendering und Navigation

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach einer Codeänderung einfach neu generieren; manuelle Änderungen werden überschrieben.
>
> Quelle: `docs-internal/docmeta/hooks.json` und die `Hooks::filter`-/`Hooks::emit`-Aufrufstellen im Code

## Hooks dieser Gruppe

| Hook | Typ | Parameter | Zeitpunkt |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | Finales Footer-HTML (nach dem Rendern von config/footer.php oder des Skin-Partials) |
| `footer.links` | filter | links, brand, layout | Footer-Links-Array |
| `layout.body.end` | filter | html, layout | Vor dem `</body>` des Layouts |
| `layout.body.start` | filter | html, layout | Nach dem `<body>` des Layouts |
| `layout.head` | filter | html, layout | Vor dem `</head>` des Layouts; der Rückgabewert wird unverändert ausgegeben (der Kern gibt hier zunächst die generator-/Versions-/Skin-/Sprach-meta aus) |
| `meta.robots` | filter | directives, layout, path | Beim Zusammenbau der robots-Meta im head; gibt das Direktiven-Array zurück (z. B. `['noindex']`); ein leeres Array bedeutet keine Ausgabe. Das Admin-Layout verwendet standardmäßig `noindex, nofollow`; Plugins können per Pfad freigeben oder Direktiven wie `noarchive` anhängen |
| `meta.tags` | filter | tags, layout | Nachdem die Meta des Seiten-heads zusammengebaut wurde; solche, die mit `og:` beginnen, werden als `property` ausgegeben, die übrigen als `name` |
| `nav.items` | filter | items, userId | Nachdem die Site-Navigation zusammengebaut wurde (von PHP-Layout und Vue-Shell gemeinsam genutzt) |
| `viewer.props` | filter | viewer, userId, user | Nachdem die viewer-Daten der SPA zusammengebaut wurden |

## Auslösepunkte

### footer.html

- Typ: filter
- Parameter: html, layout, brand, links
- Zeitpunkt: finales Footer-HTML (nach dem Rendern von config/footer.php oder des Skin-Partials)
- Auslösepunkte:
  - `src/Footer.php` (filter)

### footer.links

- Typ: filter
- Parameter: links, brand, layout
- Zeitpunkt: Footer-Links-Array
- Auslösepunkte:
  - `src/Footer.php` (filter)

### layout.body.end

- Typ: filter
- Parameter: html, layout
- Zeitpunkt: vor dem `</body>` des Layouts
- Auslösepunkte: wird vom Skin-Layout ausgelöst; der Quellcode liegt in dessen eigenem Repository

### layout.body.start

- Typ: filter
- Parameter: html, layout
- Zeitpunkt: nach dem `<body>` des Layouts
- Auslösepunkte: wird vom Skin-Layout ausgelöst; der Quellcode liegt in dessen eigenem Repository

### layout.head

- Typ: filter
- Parameter: html, layout
- Zeitpunkt: vor dem `</head>` des Layouts; der Rückgabewert wird unverändert ausgegeben (der Kern gibt hier zunächst die generator-/Versions-/Skin-/Sprach-meta aus)
- Auslösepunkte: wird vom Skin-Layout ausgelöst; der Quellcode liegt in dessen eigenem Repository

### meta.robots

- Typ: filter
- Parameter: directives, layout, path
- Zeitpunkt: beim Zusammenbau der robots-Meta im head; gibt das Direktiven-Array zurück (z. B. `['noindex']`); ein leeres Array bedeutet keine Ausgabe. Das Admin-Layout verwendet standardmäßig `noindex, nofollow`; Plugins können per Pfad freigeben oder Direktiven wie `noarchive` anhängen
- Auslösepunkte:
  - `src/Meta.php` (filter)

### meta.tags

- Typ: filter
- Parameter: tags, layout
- Zeitpunkt: nachdem die Meta des Seiten-heads zusammengebaut wurde; solche, die mit `og:` beginnen, werden als `property` ausgegeben, die übrigen als `name`
- Auslösepunkte:
  - `src/Meta.php` (filter)

### nav.items

- Typ: filter
- Parameter: items, userId
- Zeitpunkt: nachdem die Site-Navigation zusammengebaut wurde (von PHP-Layout und Vue-Shell gemeinsam genutzt)
- Auslösepunkte:
  - `src/Nav.php` (filter)

### viewer.props

- Typ: filter
- Parameter: viewer, userId, user
- Zeitpunkt: nachdem die viewer-Daten der SPA zusammengebaut wurden
- Auslösepunkte:
  - `src/AppData.php` (filter)
