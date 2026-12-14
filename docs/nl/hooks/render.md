# Hooks: paginarendering en navigatie

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; na een codewijziging gewoon opnieuw genereren; handmatige aanpassingen worden overschreven.
>
> Bron: `docs-internal/docmeta/hooks.json` en de `Hooks::filter` / `Hooks::emit`-aanroepen in de code

## Hooks in deze groep

| Hook | Type | Parameters | Moment |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | Uiteindelijke footer-HTML (nadat config/footer.php of de skin-partial is gerenderd) |
| `footer.links` | filter | links, brand, layout | Footer-links-array |
| `layout.body.end` | filter | html, layout | Vóór de `</body>` van het layout |
| `layout.body.start` | filter | html, layout | Na de `<body>` van het layout |
| `layout.head` | filter | html, layout | Vóór de `</head>` van het layout; de retourwaarde wordt ongewijzigd uitgevoerd (de core plaatst hier eerst de generator / versie / skin / taal meta) |
| `meta.robots` | filter | directives, layout, path | Wanneer de robots-meta in de head wordt samengesteld; retourneert de directives-array (bijv. `['noindex']`), een lege array betekent geen output. Het admin-layout gebruikt standaard `noindex, nofollow`; plugins kunnen per pad vrijgeven of directives zoals `noarchive` toevoegen |
| `meta.tags` | filter | tags, layout | Nadat de meta van de paginakop is samengesteld; items die met `og:` beginnen worden uitgevoerd als `property`, de rest als `name` |
| `nav.items` | filter | items, userId | Nadat de sitenavigatie is samengesteld (gedeeld door het PHP-layout en de Vue-shell) |
| `viewer.props` | filter | viewer, userId, user | Nadat de viewer-gegevens van de SPA zijn samengesteld |

## Triggerpunten

### footer.html

- Type: filter
- Parameters: html, layout, brand, links
- Moment: uiteindelijke footer-HTML (nadat config/footer.php of de skin-partial is gerenderd)
- Triggerpunten:
  - `src/Footer.php` (filter)

### footer.links

- Type: filter
- Parameters: links, brand, layout
- Moment: footer-links-array
- Triggerpunten:
  - `src/Footer.php` (filter)

### layout.body.end

- Type: filter
- Parameters: html, layout
- Moment: vóór de `</body>` van het layout
- Triggerpunten: wordt getriggerd door het skin-layout; de broncode staat in het eigen repository

### layout.body.start

- Type: filter
- Parameters: html, layout
- Moment: na de `<body>` van het layout
- Triggerpunten: wordt getriggerd door het skin-layout; de broncode staat in het eigen repository

### layout.head

- Type: filter
- Parameters: html, layout
- Moment: vóór de `</head>` van het layout; de retourwaarde wordt ongewijzigd uitgevoerd (de core plaatst hier eerst de generator / versie / skin / taal meta)
- Triggerpunten: wordt getriggerd door het skin-layout; de broncode staat in het eigen repository

### meta.robots

- Type: filter
- Parameters: directives, layout, path
- Moment: wanneer de robots-meta in de head wordt samengesteld; retourneert de directives-array (bijv. `['noindex']`), een lege array betekent geen output. Het admin-layout gebruikt standaard `noindex, nofollow`; plugins kunnen per pad vrijgeven of directives zoals `noarchive` toevoegen
- Triggerpunten:
  - `src/Meta.php` (filter)

### meta.tags

- Type: filter
- Parameters: tags, layout
- Moment: nadat de meta van de paginakop is samengesteld; items die met `og:` beginnen worden uitgevoerd als `property`, de rest als `name`
- Triggerpunten:
  - `src/Meta.php` (filter)

### nav.items

- Type: filter
- Parameters: items, userId
- Moment: nadat de sitenavigatie is samengesteld (gedeeld door het PHP-layout en de Vue-shell)
- Triggerpunten:
  - `src/Nav.php` (filter)

### viewer.props

- Type: filter
- Parameters: viewer, userId, user
- Moment: nadat de viewer-gegevens van de SPA zijn samengesteld
- Triggerpunten:
  - `src/AppData.php` (filter)
