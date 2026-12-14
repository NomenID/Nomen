<h1>Search：pesquisa no site</h1>

Pesquisa páginas de documentação publicadas por palavra-chave. Por padrão, consulta o banco de dados e funciona logo após a instalação; quando as páginas aumentarem, você pode conectar Meilisearch / OpenSearch / Elasticsearch.

**Acompanha o pacote, mas fica desativado por padrão** — nem todo site precisa de uma caixa de pesquisa na página inicial.

## Instalação

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Sem o plugin Pages, ele não encontra nada (o que ele pesquisa é a tabela `pages`).

## Configuração

`config/plugins/search.json` (sem este arquivo, o motor de banco de dados é usado):

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

A configuração completa para trocar para um motor externo está em [backends de pesquisa](../integrate/search-backends.nomen).

## Rotas abertas

| Rota | Função |
| --- | --- |
| `GET /search?q=<词>&page=<页>` | Página de pesquisa |
| `GET /nomen-api?action=query&list=search&srsearch=<词>` | Forma de API |

O ponto de montagem é `/search` por padrão; o painel, em « Pontos de acesso », pode alterá-lo.

## Comandos

```bash
php bin/nomen plugins search:reindex            # 补新增的页面
php bin/nomen plugins search:reindex --fresh    # 清空后全量重建
```

Com o motor `db`, este comando não faz nada (o banco de dados não precisa de índice).

## Como ele pesquisa

| Motor | Comportamento |
| --- | --- |
| `db` | Pesquisa em títulos e corpo de `pages` com `LIKE '%词%'`, com índices e paginação |
| `meilisearch` | Envia os documentos e ordena pela relevância do Meilisearch |
| `opensearch` / `elasticsearch` | Igual, pelas próprias APIs HTTP |

**Quando um motor externo está inacessível, ele volta automaticamente para o banco de dados**; a página de pesquisa não mostra erro, apenas os resultados e a velocidade ficam no nível do banco de dados. Então, se você « configurou o Meili mas parece que não fez efeito », veja primeiro o log de erros.

## Cache

Os resultados são armazenados em cache por `cache_ttl` segundos com base em « motor + palavra-chave + número da página + itens por página » (padrão 300). Depois de editar o conteúdo de uma página, a pesquisa reflete em no máximo 5 minutos. Definir `0` desativa o cache.

## Armadilhas

- **Rascunhos não entram no índice**. Apenas páginas `published` são enviadas, então é normal que o conteúdo recém-escrito não seja encontrado.
- **Segmentação de chinês**: o motor do banco de dados é `LIKE`, que casa o chinês literalmente, sem precisar de segmentação; com o Meilisearch, é preciso escolher o tokenizador certo para chinês, senão o resultado piora.
- **`--fresh` deixa uma lacuna**: primeiro limpa e depois preenche; durante esse período, a pesquisa fica vazia. Se um site grande precisa de zero interrupção, não use `--fresh`; veja o método de troca de índice em [backends de pesquisa](../integrate/search-backends.nomen).
- **A página de pesquisa precisa ser colocada na navegação por conta própria**. O plugin não insere uma entrada na navegação principal; adicione uma com o hook `nav.items`, ou simplesmente deixe fora do menu do painel.

## Lista de verificação

- [ ] Adicionado em `enabled`
- [ ] O plugin Pages também está ativado
- [ ] `/search?q=测试` retorna resultados
- [ ] O motor externo executou `search:reindex` e a contagem confere
- [ ] A navegação tem uma entrada (se desejar)
