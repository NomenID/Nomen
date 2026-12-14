<h1>Recursos estáticos</h1>

O CSS / JS do skin fica no diretório `assets/` do próprio skin, servido pela rota `/skin-assets/<slug>/` do núcleo, com hash de conteúdo e cache de 7 dias. Não copie mais arquivos para `public/assets/skins/`.

O CSS do núcleo fica em `public/css/`, compartilhado por todos os skins. **O skin não deve alterar arquivos do núcleo**; eles serão sobrescritos na atualização.

## Como arquivos

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

No layout, use `Skins::assetUrl()` para gerar o endereço:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` são os 8 primeiros caracteres do md5 do conteúdo do arquivo; mudam automaticamente quando você altera o arquivo, não precisa escrever à mão. Os recursos só são servidos se o skin estiver instalado (existir `skins/<slug>/skin.json`); path traversal e extensões fora da whitelist são rejeitados. Esse recurso requer Nomen 1.14.3+.

Ajustes finos de algumas dezenas de linhas também podem ficar inline direto no layout, mas não são cacheados e cada mudança aumenta a página inteira; para skins sérios use a `assets/` acima.

## Variáveis CSS

Para mudar as cores do skin, sobrescreva essas variáveis; não altere cores dentro dos seletores. O núcleo define um conjunto em `public/css/style.css` (o escuro é o padrão, `[data-theme="light"]` abaixo contém o claro); basta o skin sobrescrever `:root` e `[data-theme="light"]`:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

No tema claro escreva `[data-theme="light"] { --color-bg: #ffffff; ... }`; **os dois conjuntos são obrigatórios**, senão quando o usuário trocar de tema metade das cores não acompanha.

Uso em componentes:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

Adicionar um valor de fallback `var(--color-bg-secondary, #161b22)` é mais estável: se o skin esquecer uma definição, não fica transparente.

## Escuro / claro

- Escrever só um conjunto de cores = suportar só um tema. Ou escreva os dois, ou tudo por variáveis.
- O valor final do tema é escrito pelo layout em `<html data-theme>`: sem preferência do usuário segue o sistema, e o usuário também pode fixar claro / escuro. O CSS dos componentes só reconhece `[data-theme="light"]`; não fique você mesmo escutando `prefers-color-scheme`, senão conflita com a preferência local do site.
- Evitar flash na primeira tela: no layout, antes do CSS, defina `data-theme` com um script inline (esse trecho está no esqueleto).

## RTL

Árabe, hebraico e persa precisam de espelhamento. O núcleo tem `public/css/rtl.css`, carregado em idiomas RTL:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

No CSS do próprio skin não escreva propriedades direcionais como `margin-left` / `padding-right`; use `margin-inline-start`, `padding-inline-end`,`text-align: start`. Se escrever propriedades direcionais, precisa espelhá-las de novo em `rtl.css` — fácil de esquecer.

`<html dir="...">` é emitido pelo layout (`I18n::dir()`); não fixe `ltr`.

## Fontes

`--font` já traz um fallback para chinês (`Noto Sans SC`). Se o skin quiser trocar as fontes:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

Arquivos de fonte próprios vão em `assets/fonts/`; no CSS use caminho relativo `url("fonts/foo.woff2")` — o CSS é servido de `/skin-assets/<slug>/skin.css`, então o caminho relativo cai dentro do `assets/` do próprio skin. Prefira `.woff2`, com `.woff` como fallback. **Não use CDNs externas de fontes**; em algumas regiões não carregam de jeito nenhum e a página pisca.

## Imagens

- Ícones usados pelo skin: prefira SVG, coloque em `assets/`.
- No CSS use caminho relativo `url("images/foo.svg")`, ou no PHP gere o endereço absoluto com `Skins::assetUrl($self, 'images/foo.svg')`.
- Imagens decorativas ganham `alt=""`; imagens com informação escreva um `alt` claro.

## Lista de verificação

- [ ] Recursos gerados com `Skins::assetUrl()`, sem caminhos `/assets/skins/` escritos à mão
- [ ] Visto no tema claro (não só testado no escuro)
- [ ] Visto em um idioma RTL
- [ ] Aberto no celular, sem barra de rolagem horizontal
- [ ] Nenhum arquivo em `public/css/` alterado
