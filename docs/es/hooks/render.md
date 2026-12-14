# Hooks: renderizado de páginas y navegación

> Esta página la genera `code-scripts/docgen.php`; después de cambiar el código basta con regenerarla; las modificaciones manuales se sobrescribirán.
>
> Fuente: `docs-internal/docmeta/hooks.json` y los puntos de llamada de `Hooks::filter` / `Hooks::emit` en el código

## Hooks de este grupo

| Hook | Tipo | Parámetros | Momento |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | HTML final del pie de página (tras el renderizado de config/footer.php o del partial de la skin) |
| `footer.links` | filter | links, brand, layout | Matriz de enlaces del pie de página |
| `layout.body.end` | filter | html, layout | Antes del `</body>` del layout |
| `layout.body.start` | filter | html, layout | Después del `<body>` del layout |
| `layout.head` | filter | html, layout | Antes del `</head>` del layout; el valor de retorno se genera tal cual (el núcleo genera aquí primero la meta de generator / versión / skin / idioma) |
| `meta.robots` | filter | directives, layout, path | Al ensamblar la meta robots del head; devuelve la matriz de directivas (p. ej. `['noindex']`), una matriz vacía significa que no se genera nada. El layout de administración usa por defecto `noindex, nofollow`; los plugins pueden permitirlo por ruta o añadir directivas como `noarchive` |
| `meta.tags` | filter | tags, layout | Tras ensamblar la meta del head de la página; las que empiezan por `og:` se generan como `property`, el resto como `name` |
| `nav.items` | filter | items, userId | Tras ensamblar la navegación del sitio (compartida por el layout PHP y la shell de Vue) |
| `viewer.props` | filter | viewer, userId, user | Tras ensamblar los datos viewer de la SPA |

## Puntos de activación

### footer.html

- Tipo: filter
- Parámetros: html, layout, brand, links
- Momento: HTML final del pie de página (tras el renderizado de config/footer.php o del partial de la skin)
- Puntos de activación:
  - `src/Footer.php` (filter)

### footer.links

- Tipo: filter
- Parámetros: links, brand, layout
- Momento: matriz de enlaces del pie de página
- Puntos de activación:
  - `src/Footer.php` (filter)

### layout.body.end

- Tipo: filter
- Parámetros: html, layout
- Momento: antes del `</body>` del layout
- Puntos de activación: lo activa el layout de la skin; el código fuente está en su propio repositorio

### layout.body.start

- Tipo: filter
- Parámetros: html, layout
- Momento: después del `<body>` del layout
- Puntos de activación: lo activa el layout de la skin; el código fuente está en su propio repositorio

### layout.head

- Tipo: filter
- Parámetros: html, layout
- Momento: antes del `</head>` del layout; el valor de retorno se genera tal cual (el núcleo genera aquí primero la meta de generator / versión / skin / idioma)
- Puntos de activación: lo activa el layout de la skin; el código fuente está en su propio repositorio

### meta.robots

- Tipo: filter
- Parámetros: directives, layout, path
- Momento: al ensamblar la meta robots del head; devuelve la matriz de directivas (p. ej. `['noindex']`), una matriz vacía significa que no se genera nada. El layout de administración usa por defecto `noindex, nofollow`; los plugins pueden permitirlo por ruta o añadir directivas como `noarchive`
- Puntos de activación:
  - `src/Meta.php` (filter)

### meta.tags

- Tipo: filter
- Parámetros: tags, layout
- Momento: tras ensamblar la meta del head de la página; las que empiezan por `og:` se generan como `property`, el resto como `name`
- Puntos de activación:
  - `src/Meta.php` (filter)

### nav.items

- Tipo: filter
- Parámetros: items, userId
- Momento: tras ensamblar la navegación del sitio (compartida por el layout PHP y la shell de Vue)
- Puntos de activación:
  - `src/Nav.php` (filter)

### viewer.props

- Tipo: filter
- Parámetros: viewer, userId, user
- Momento: tras ensamblar los datos viewer de la SPA
- Puntos de activación:
  - `src/AppData.php` (filter)
