# Modelo: invólucro da página

> Esta página é gerada por `code-scripts/docgen.php`; regenere-a após alterar o código; edições manuais serão sobrescritas.
>
> Fonte: os pontos de chamada de `Response::view()` no código e `docs-internal/docmeta/templates.json`

### app-shell

O invólucro do aplicativo Vue do frontend. Ele só gera o ponto de montagem e os dados iniciais; o conteúdo da página é assumido pelo roteador do frontend.

- Arquivo: `templates/app-shell.php`
- Variáveis: `appProps`, `title`

### admin-shell

O invólucro do aplicativo Vue de administração. Como o frontend, é um ponto de montagem + dados iniciais; o layout é fornecido pelo `admin-app.php` do skin.

- Arquivo: `templates/admin-shell.php`
- Variáveis: `appProps`

### special

O invólucro das páginas especiais. Páginas de versão, páginas de licença, páginas de extensões: todas as páginas `/special/<slug>` usam esta camada.

- Arquivo: `templates/special.php`
- Variáveis: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: passe true para não renderizar o título da página (a extensão Pages usa isso)
  - `pageClass`: uma classe adicionada ao contêiner, por exemplo `special-page--docs`
  - `extraCss`: um array de endereços de folhas de estilo extras
