<h1>Pages: Documentação no site</h1>

Escreva páginas Markdown dentro do site, sem precisar montar um site de documentação separado. Por padrão, fica montado em `/w`.

## Instalação

Acompanha o pacote e é ativado por padrão:

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr'],
```

## Configuração

`config/plugins/pages.json`:

```json
{
    "base_path": "/w",
    "sitemap": true,
    "sitemap_interval": 3600
}
```

`base_path` é o ponto de montagem. Também dá para alterar na página "Pontos de Entrada" do painel de administração (altera o mesmo arquivo). O plugin usa `/` e valores vazios como fallback para `/w`, então não espere colocá-lo para servir a documentação na raiz — isso colidiria com a página inicial.

## Quais endereços são abertos

| Endereço | Acesso | Função |
| --- | --- | --- |
| `GET /w` | Público | Página inicial de diretórios, listando páginas agrupadas por diretório |
| `GET /w/{slug}` | Público | Página única; o slug suporta hierarquia (`local-docs/install`) |
| `GET /w/{slug}/edit` | Administrador | Editor Markdown (formulário antigo de saída direta; o painel agora é SPA) |
| `POST /w/{slug}/edit` | Administrador | Salvar |
| `POST /w/{slug}/delete` | Administrador | Excluir |
| `POST /w/-/nav` | Administrador | Salvar barra lateral |
| `GET /w/sitemap` | Público | Sitemap da documentação (gerado automaticamente; `/w/sitemap.xml` é sinônimo) |
| `GET /w/assets/pages` | Público | Folha de estilos da documentação |

No painel de administração, em "Conteúdo": três abas "Todos / Publicados / Rascunhos", mais uma página "Diretório" para gerenciar a barra lateral e os registros de diretório.

## Sitemap

`/w/sitemap` (alias `/w/sitemap.xml`) é gerado a partir das páginas publicadas no banco; depois de criar, modificar ou excluir páginas, não é preciso atualizá-lo manualmente. Rascunhos não aparecem; a página `index` do diretório é servida no endereço do diretório (`/w/local-docs`), e `/w/local-docs/index` só é mantida se o próprio diretório também tiver uma página com o mesmo nome. Os itens de página levam `lastmod`, e a resposta leva `ETag` e `Cache-Control: public, max-age=...` (no máximo 3600 segundos).

`sitemap` vem ativado por padrão; `sitemap_interval` é o intervalo de regeneração (segundos, 60–86400, padrão 3600). Depois de criar, modificar, excluir ou importar uma página, a chave de cache muda junto, então a próxima requisição regenera o sitemap e o antigo não continua sendo usado.

Se o site configurar [tarefas agendadas](../ops/schedule.nomen), `pages.sitemap` é gerado previamente conforme `sitemap_interval`; sites sem cron calculam na hora da requisição, com o cache pelo mesmo tempo. Depois que `sitemap` for definido como `false`, `/w/sitemap` retorna 404, e o `/sitemap.xml` do núcleo também gera um `urlset` vazio.

O `/sitemap.xml` na raiz do site é fornecido pelo núcleo e é um índice que aponta para o sitemap desta documentação; o `/robots.txt` também já aponta para ele.

## Cache

A lista de páginas é cacheada por 10 minutos, o HTML do conteúdo e o índice desta página são cacheados por 7 dias conforme o hash do conteúdo, e o sitemap é cacheado por `sitemap_interval` (padrão 1 hora, atualizado por tarefas agendadas; se uma requisição não encontrar, calcula na hora e cachela pelo mesmo tempo). Criar, editar, excluir ou importar uma página, ou mudar o menu de diretórios, incrementa o número de geração em +1, e as chaves antigas imediatamente deixam de bater; mudar um caractere no conteúdo já gera um novo hash. Dá para limpar tudo pelo "Configurações → Cache → Limpar Cache" do painel de administração.

## Dados

Duas tabelas, criadas pelo próprio plugin (`CREATE TABLE IF NOT EXISTS`, não precisa rodar migração):

| Tabela | O que armazena |
| --- | --- |
| `pages` | Páginas: slug, título, conteúdo (Markdown), status, ordenação, resumo, data de atualização |
| `page_menus` | Registros de diretório: caminho, título, resumo, ordenação, `mode` (`auto` / `manual`) |

As colunas de `page_menus` são **completadas automaticamente**: no primeiro acesso depois que um site antigo atualiza para 1.2.0, o próprio plugin executa `ALTER TABLE` para adicionar `title` / `summary` / `sort_order` / `mode`; não é preciso rodar migração manualmente.

## Dois modos de barra lateral

- `manual`: você escreve a lista de itens à mão no painel; é o padrão para sites antigos, o comportamento não muda.
- `auto`: gerado na hora a partir da árvore de slugs. Subdiretórios formam um grupo; **apenas a cadeia em que a página atual está é expandida**, o resto fica recolhido. As folhas são ordenadas por `sort_order` e depois por título. O título do grupo é um link para o primeiro documento do grupo (priorizando `index`) — sem JS ele navega direto, com JS o clique só expande ou recolhe, e Ctrl / clique do botão do meio abre nova aba normalmente.

Depois de mudar para auto, as páginas recém-adicionadas aparecem automaticamente na barra lateral, sem precisar adicionar um item manualmente toda vez.

## Navegação de leitura

- **Índice desta página**: os h2 / h3 do conteúdo geram um índice; em telas largas ele fica à direita, em telas estreitas vira um bloco recolhível chamado "Índice desta Página" acima do conteúdo; páginas sem h2 / h3 não exibem. Todos os títulos têm âncoras (`## 安装` → `#安装`), então dá para linkar direto para uma seção.
- **Breadcrumb**: uma linha acima do conteúdo: `文档 / 目录 / 子目录 / 当前页`. O nome do diretório vem do título no registro do diretório; se não houver, usa o título da página `index` do diretório; se ainda não houver, troca os hífens do slug por espaços.
- **Anterior / Próxima**: ordenadas pela ordem da barra lateral atual (auto e menu escrito à mão são iguais); páginas que não estão na barra lateral são ordenadas pelo `sort_order` do mesmo diretório.
- **Recolher barra lateral**: em telas largas, a barra esquerda e o índice direito têm cada um um "Ocultar"; depois de recolher, fica um botão pequeno acima do conteúdo para expandir de novo. O estado recolhido fica num cookie (`nomen_docs_panes`) e se mantém ao trocar de página e ao recarregar. Abaixo de 1080px esses dois botões não aparecem.

## Importar Markdown

```bash
php bin/nomen plugins pages:sync                                # 导入插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs     # 导入某个目录
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix` é o prefixo de caminho da importação para o site e determina o slug (`local-docs/install`).
- Para o título, primeiro olha o `title` do frontmatter; se não houver, pega o primeiro H1 do conteúdo (e remove essa linha do conteúdo); se não houver nenhum dos dois, usa o nome do arquivo.
- `--update` sobrescreve páginas existentes; sem ele, só preenche as faltantes e o que foi alterado no site não é sobrescrito. Quando o arquivo não tem `sort:`, a ordem definida no site é mantida.
- Diretórios são **recursivos**: não coloque um diretório que você não quer importar dentro de um diretório importado (por exemplo, não deixe notas internas sob `docs/`).
- Links relativos `.md` são reescritos automaticamente para `/w/<前缀>/xxx`; referências que saem do diretório precisam de endereço absoluto, senão viram link quebrado.

## Modelos e skins

Os modelos de conteúdo (`templates/page.php`, `templates/index.php`) ficam no diretório do próprio plugin e são **incluídos diretamente via `require`, então a skin não consegue sobrescrevê-los**. A camada externa usa o `templates/special.php` do núcleo, que a skin pode sobrescrever, então cabeçalho e rodapé ficam consistentes com o site.

Para mudar o layout das páginas de documentação:

- Mudar a folha de estilos: o CSS servido por `GET /w/assets/pages` (incluso no plugin), ou adicionar regras de sobrescrita na sua própria skin.
- Mudar o invólucro: sobrescreva o modelo `special` do núcleo; repare que ele traz três variáveis: `hideTitle` / `pageClass` / `extraCss`.

## Pegadinhas

- **`README` no slug**: o `/w/*` do Pages tem uma lista de permissões do nginx (`pages-mount.conf`), então palavra sensível como slug não dá 404; mas não tente atravessamento de caminho como `..`.
- **Mudar o `base_path` não redireciona endereços antigos**: links antigos simplesmente dão 404, links internos do site são reescritos e os externos você resolve por conta própria.
- **O conteúdo existe só no banco**: páginas como `/w/readme`, `/w/download` são editadas no painel, não ficam no repositório; o `docs/` do repositório é só fonte de importação.
- **Markdown não suporta HTML puro**: passa por `htmlspecialchars` antes de renderizar, então escrever `<div>` aparece literalmente como texto.

## Lista de verificação

- [ ] `base_path` não colide com outras rotas
- [ ] A importação usou o `--prefix` correto
- [ ] O modo de barra lateral está certo (para sites novos, auto é recomendado)
- [ ] Os links internos foram clicados um por um; não há nada como `/w/../`
