# Ganchos: renderização de páginas e navegação

> Esta página é gerada por `code-scripts/docgen.php`; basta regenerá-la após alterar o código; edições manuais serão sobrescritas.
>
> Fonte: `docs-internal/docmeta/hooks.json` e os pontos de chamada `Hooks::filter` / `Hooks::emit` no código

## Ganchos deste grupo

| Gancho | Tipo | Parâmetros | Momento |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | HTML final do rodapé (após a renderização de config/footer.php ou do partial do skin) |
| `footer.links` | filter | links, brand, layout | Array de links do rodapé |
| `layout.body.end` | filter | html, layout | Antes do `</body>` do layout |
| `layout.body.start` | filter | html, layout | Após o `<body>` do layout |
| `layout.head` | filter | html, layout | Antes do `</head>` do layout; o valor de retorno é emitido como está (o núcleo fornece aqui os metas de generator / versão / skin / idioma) |
| `meta.robots` | filter | directives, layout, path | Ao montar o meta robots no head; retorna o array de diretivas (ex.: `['noindex']`); um array vazio significa que nada é emitido. O layout do painel usa `noindex, nofollow` por padrão; plugins podem liberar por caminho ou acrescentar diretivas como `noarchive` |
| `meta.tags` | filter | tags, layout | Após a montagem dos metas do head da página; os que começam com `og:` são emitidos como `property`, os demais como `name` |
| `nav.items` | filter | items, userId | Após a montagem da navegação do site (compartilhada pelo layout PHP e pelo shell Vue) |
| `viewer.props` | filter | viewer, userId, user | Após a montagem dos dados do viewer da SPA |

## Pontos de disparo

### footer.html

- Tipo: filter
- Parâmetros: html, layout, brand, links
- Momento: HTML final do rodapé (após a renderização de config/footer.php ou do partial do skin)
- Pontos de disparo:
  - `src/Footer.php`（filter）

### footer.links

- Tipo: filter
- Parâmetros: links, brand, layout
- Momento: Array de links do rodapé
- Pontos de disparo:
  - `src/Footer.php`（filter）

### layout.body.end

- Tipo: filter
- Parâmetros: html, layout
- Momento: Antes do `</body>` do layout
- Pontos de disparo: acionado pelo layout do skin; o código-fonte está no repositório do próprio skin

### layout.body.start

- Tipo: filter
- Parâmetros: html, layout
- Momento: Após o `<body>` do layout
- Pontos de disparo: acionado pelo layout do skin; o código-fonte está no repositório do próprio skin

### layout.head

- Tipo: filter
- Parâmetros: html, layout
- Momento: Antes do `</head>` do layout; o valor de retorno é emitido como está (o núcleo fornece aqui os metas de generator / versão / skin / idioma)
- Pontos de disparo: acionado pelo layout do skin; o código-fonte está no repositório do próprio skin

### meta.robots

- Tipo: filter
- Parâmetros: directives, layout, path
- Momento: Ao montar o meta robots no head; retorna o array de diretivas (ex.: `['noindex']`); um array vazio significa que nada é emitido. O layout do painel usa `noindex, nofollow` por padrão; plugins podem liberar por caminho ou acrescentar diretivas como `noarchive`
- Pontos de disparo:
  - `src/Meta.php`（filter）

### meta.tags

- Tipo: filter
- Parâmetros: tags, layout
- Momento: Após a montagem dos metas do head da página; os que começam com `og:` são emitidos como `property`, os demais como `name`
- Pontos de disparo:
  - `src/Meta.php`（filter）

### nav.items

- Tipo: filter
- Parâmetros: items, userId
- Momento: Após a montagem da navegação do site (compartilhada pelo layout PHP e pelo shell Vue)
- Pontos de disparo:
  - `src/Nav.php`（filter）

### viewer.props

- Tipo: filter
- Parâmetros: viewer, userId, user
- Momento: Após a montagem dos dados do viewer da SPA
- Pontos de disparo:
  - `src/AppData.php`（filter）
