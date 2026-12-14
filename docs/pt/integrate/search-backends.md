<h1>Backends de pesquisa</h1>

O plugin de pesquisa (`search`) consulta o banco de dados diretamente por padrão e funciona logo após a instalação. Quando o número de páginas aumenta, você pode trocar para Meilisearch, OpenSearch ou Elasticsearch.

**Antes de trocar de motor, confirme que realmente precisa**: o motor do banco de dados ainda funciona na escala de dezenas de milhares de páginas (consultas `LIKE` + índices); trocar para um motor externo significa mais um serviço para manter, para fazer backup e que pode cair.

## Configuração

`config/plugins/search.json`:

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<chave-de-pesquisa>",
        "index": "nomen_pages"
    }
}
```

| Chave | Descrição |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | Resultados por página, 1–50, padrão 10 |
| `cache_ttl` | Segundos de cache dos resultados, padrão 300; `0` desativa o cache |
| `<engine>` | Parâmetros de conexão do motor correspondente |

Parâmetros de cada motor:

| Motor | Chaves |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` pode ficar sem a barra final; o código trata disso. `index` padrão `nomen_pages`.

**Se o motor estiver preenchido errado ou inacessível, há retorno automático ao banco de dados**; a página de pesquisa não mostra erro, só fica mais lenta. Então, se «configurei o Meili mas parece que não funcionou», veja primeiro o log de erros.

## Criar o índice

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- Sem `--fresh`: apenas adiciona novos documentos (sobrescreve por slug).
- Com `--fresh`: **primeiro esvazia todos os documentos do índice com o mesmo nome** e depois envia tudo.

Quando `engine` for `db`, este comando não faz nada e apenas informa que não é necessário criar índice.

## Janela da reconstrução completa

`--fresh` é «esvaziar no lugar e preencher de novo»: entre esvaziar e preencher, a pesquisa fica vazia. Alguns segundos com apenas algumas centenas de páginas; talvez dezenas de segundos com dezenas de milhares.

**Se o site é grande e você não quer interrupção**, não use `--fresh`; faça em duas etapas:

1. Crie manualmente um novo nome de índice no Meilisearch (por exemplo, `nomen_pages_new`), aponte `index` em `config/plugins/search.json` para ele, execute `search:reindex` uma vez sem `--fresh` (o novo índice já está vazio mesmo).
1. Depois de enviar, volte `index` para o nome oficial, troque atomicamente com `POST /swap-indexes` do Meilisearch e exclua o índice antigo.

**Para sites cujo disco não comporta duas cópias «antiga + nova», você mesmo precisa decidir essa troca**: `--fresh` tem uma janela vazia; o swap exige mais um espaço de cópia.

## Onde instalar o Meilisearch

Se a máquina tem disco mecânico, **o índice precisa ficar em um disco rápido**. No teste, colocar o índice LMDB do Meilisearch em um disco lento fez a latência de pesquisa passar de 60 ms para 9,6 segundos. Logs e backups de leitura/gravação sequencial podem ficar em disco lento; dados com leitura aleatória intensa não podem.

```bash
# confirme o diretório de dados
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

Em produção, dê ao Meilisearch pelo menos um processo próprio e uma `master_key`; use uma chave de pesquisa somente leitura como `api_key` e não coloque a admin key na configuração do plugin, o plugin só precisa gravar documentos e pesquisar.

## O que entra no índice

O plugin envia **páginas Pages publicadas**: título, resumo, texto puro do conteúdo, slug, hora de atualização. Se depois de `--fresh` a página de pesquisa não encontrar nada, verifique nesta ordem:

1. A página está `published` (rascunhos não entram no índice).
1. A contagem de saída do `search:reindex` bate com o número de páginas no painel administrativo.
1. O nome `index` no motor bate com a configuração (maiúsculas/minúsculas, se há espaços extras).

## Página de pesquisa

O ponto de montagem padrão é `/search`; você pode alterá-lo no painel administrativo, em «Pontos de acesso». A string de consulta é `?q=`; o número da página é `?page=`.

Também dá para usar a API do site:

```
GET /nomen-api?action=query&list=search&srsearch=<palavra-chave>
```

O resultado retorna com o campo `engine`, que mostra qual motor respondeu desta vez, útil na resolução de problemas.

## Cache

`cache_ttl` padrão 300 segundos. Os resultados de pesquisa são armazenados em cache por «motor + palavra-chave + número da página + resultados por página», então:

- Depois de alterar o conteúdo de uma página, a pesquisa reflete isso em no máximo 5 minutos; para efeito imediato, limpe o cache.
- O backend do cache é o unificado do site (Redis / arquivo / banco de dados); sem Redis configurado, cai para arquivos.

## Lista de verificação

- [ ] `engine` escrito corretamente
- [ ] `host` acessível a partir deste site (`curl http://127.0.0.1:7700/health`)
- [ ] `api_key` é uma chave de pesquisa, não a master key
- [ ] `search:reindex` executado, contagens batem
- [ ] Em sites grandes, confirmou o espaço em disco e a janela vazia aceitável antes da reconstrução
- [ ] Tempo de cache ajustado pela «frequência de atualização do conteúdo»
