<h1>Pesquisa</h1>

A pesquisa é um plugin incluído no pacote (`plugins/search/`) e **não é ativada por padrão**. Ela busca nas páginas publicadas do plugin Pages; rascunhos não aparecem.

## Ativar

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

```json
// config/plugins/search.json（不写也能用，全走默认值）
{
    "base_path": "/search",
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

`base_path` é o ponto de montagem; também pode ser alterado em «Pontos de acesso» na área administrativa.

## Mecanismos

| `engine` | Descrição |
| --- | --- |
| `db` (padrão) | Executa `LIKE` na tabela `pages`; correspondências no título ficam na frente. Não é preciso instalar nada |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Igual ao OpenSearch; a configuração é escrita na seção `elasticsearch` |

Quando o mecanismo externo não está acessível, ele **volta automaticamente para `db`**, escreve apenas uma linha no log e a caixa de pesquisa não retorna 500.

## Construir o índice

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` não precisa construir índice. `--fresh` tem uma janela (primeiro limpa, depois preenche); como sites grandes alcançam zero interrupção, veja [Backends de pesquisa](integrate/search-backends.nomen).

## Interface

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Retorna `total`, `engine`, `results` de `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## Detalhes

Itens de configuração, cache, segmentação de palavras chinesas, janela de reconstrução: veja [Plugin oficial / Search](plugins/search.nomen) e [Backends de pesquisa](integrate/search-backends.nomen).
