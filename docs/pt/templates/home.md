# Modelos: página inicial

> Esta página é gerada por `code-scripts/docgen.php`; gere novamente depois de alterar o código — edições manuais são sobrescritas.
>
> Fonte: pontos de chamada `Response::view()` no código e `docs-internal/docmeta/templates.json`

### home

A página inicial padrão. Saída PHP pura; o título, o subtítulo e os botões são lidos das definições do site, e as secções do corpo são decididas pelo hook `homepage.sections`.

- Ficheiro: `templates/home.php`
- Variáveis: `home`, `brand`, `urls`, `links`

### home-page

O invólucro quando a página inicial aponta para uma página Pages. Coloca o corpo da página na casca do site sem layout adicional.

- Ficheiro: `templates/home-page.php`
- Variáveis: `page`, `html`

### home-custom

O invólucro para modelos de página inicial personalizados. O HTML devolvido por `config/home-*.php` é incorporado diretamente; o site oficial usa-o para montar `home-nomenid.php`.

- Ficheiro: `templates/home-custom.php`
- Variáveis: `body`
