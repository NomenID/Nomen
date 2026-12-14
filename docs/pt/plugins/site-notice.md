<h1>Site Notice: barra de aviso da página de login</h1>

Pendura um aviso abaixo do cabeçalho da página de login e da página de registro. O site de demonstração oficial o usa para explicar que «as contas deste site pertencem apenas a este site, não ao CaelLabID».

**Não é distribuído com o pacote de lançamento**. O texto está escrito no código e é para o site de demonstração; outros sites devem alterar o texto ou escrever um próprio.

## Instalar

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

Requer núcleo **≥ 1.5.0**.

## O que ele faz

Engata em `auth.notice`: emite um fragmento de HTML abaixo do cabeçalho das páginas de login / registro. Se alguém já escreveu conteúdo, ele não sobrescreve (retorna o valor original).

Também registra o gancho `homepage.notice`, mas o **núcleo atualmente não dispara esse evento**, ou seja, ele dorme — o aviso da página inicial vai por outro caminho (o item de configuração «Página inicial» na área administrativa); não espere que este plugin exiba algo na página inicial.

## Alterar o texto

O texto está em `src/Plugin.php`, como uma chave `t()`:

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

Para alterá-lo, é preciso alterar também as 25 entradas sob `i18n/` (a chave é exatamente essa frase em inglês). Depois da alteração, execute:

```bash
php docs-internal/i18n/extract.php --check
```

## Estilo

`assets/notice.css`: toma as cores de variáveis do site e acompanha os temas claro e escuro. Para mudar a aparência, edite este arquivo; para aparências diferentes por página, as classes passadas são `site-notice` e `site-notice--plain`.

## Armadilhas

- **Não use como um sistema real de avisos**. Ele só aparece nas páginas de login / registro, não tem botão «fechar» e não rastreia o «lido». Para avisos, escreva seu próprio gancho `auth.notice` ou use o item da página inicial na área administrativa.
- **Ao desativar o plugin, o aviso desaparece imediatamente**, sem precisar limpar o cache.
- **O domínio no texto** (`id.caellab.com`) está fixo no código; se o site trocar de domínio, é preciso alterá-lo.

## Usar como modelo

Se quiser escrever seu próprio plugin de aviso, este é o menor exemplo completo: um gancho + um CSS + 25 entradas, sem rotas, sem tabelas. Copiá-lo e alterar o texto é mais rápido do que começar de um esqueleto.
