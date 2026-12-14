# Gancho: página inicial

> Esta página é gerada por `code-scripts/docgen.php`; regenere-a após alterar o código; edições manuais serão sobrescritas.
>
> Fonte: `docs-internal/docmeta/hooks.json` e os pontos de chamada de `Hooks::filter` / `Hooks::emit` no código

## Ganchos deste grupo

| Gancho | Tipo | Argumentos | Quando |
|---|---|---|---|
| `homepage.links` | filter | links | o grupo de links na parte inferior da página inicial; se uma entrada adicionada trouxer `by` (o nome de exibição da extensão), o editor «Página inicial» da administração a marca como «hospedado por X» |
| `homepage.sections` | filter | sections, home | os blocos de conteúdo padrão da página inicial; as extensões retornam um array de fragmentos HTML |

## Pontos de acionamento

### homepage.links

- Tipo: filter
- Argumentos: links
- Quando: o grupo de links na parte inferior da página inicial; se uma entrada adicionada trouxer `by` (o nome de exibição da extensão), o editor «Página inicial» da administração a marca como «hospedado por X»
- Pontos de acionamento:
  - `src/Homepage.php` (filter)

### homepage.sections

- Tipo: filter
- Argumentos: sections, home
- Quando: os blocos de conteúdo padrão da página inicial; as extensões retornam um array de fragmentos HTML
- Pontos de acionamento:
  - `templates/home.php` (filter)
