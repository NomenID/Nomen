<h1>API do site</h1>

`/nomen-api` é uma interface somente leitura para programas lerem dados; os parâmetros seguem a convenção do MediaWiki: `action=query` mais `meta` / `list` / `titles`. O retorno é sempre JSON, com forma fixa `{...}`, sem negociação com o cabeçalho da requisição.

## Uso básico

```bash
# 列出所有模块
curl -s 'https://你的站点/nomen-api?action=help'

# 站点信息
curl -s 'https://你的站点/nomen-api?action=query&meta=siteinfo'

# 列出页面
curl -s 'https://你的站点/nomen-api?action=query&list=allpages&limit=20'

# 取页面内容
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=content'
```

| Parâmetro | Descrição |
| --- | --- |
| `action` | `query` / `help` / ações registradas por plugins; não enviar equivale a `help` |
| `format` | suporta apenas `json` (outros valores retornam 400) |
| `meta` | módulo de informações do site |
| `list` | módulo de listas, suporta `limit` / `offset` |
| `titles` / `prop` | busca campos por título; vários separados por `\|` |

**Parâmetros de array são descartados** (como `?x[]=1`); todos os valores são tratados como strings.

## Módulos principais

| Módulo | Forma | Conteúdo |
| --- | --- | --- |
| `meta=siteinfo` | query | nome do site, endereço, idioma, versão, pele, lista de plugins |
| `meta=version` | query | versão do programa, versão do PHP, tipo de banco de dados |
| `list=allpages` | query | páginas Pages publicadas (requer o plugin Pages) |
| `prop=info` | titles | metadados da página |
| `prop=content` | titles | conteúdo da página (Markdown) |

`allpages` / `info` / `content` são registrados pelo plugin Pages; sem o Pages instalado, esses três não existem.

## Limite de taxa e permissões

- **120 vezes / minuto / IP para todo o site**; acima disso, 429 + `Retry-After`.
- Os módulos têm dois níveis de permissão: `public` (anônimo) e `admin` (sessão de administrador ou token OAuth Bearer de um administrador).
- Um módulo de plugin com nome de permissão escrito errado**retorna 500 diretamente**; não é liberado por padrão.

## Interruptor geral

`api.nomen_api` em "Configurações" no backend, ativado por padrão. Se desativado, todo o `/nomen-api` retorna 404 — incluindo módulos registrados por plugins.

Se o site usa programas externos para integrar esta interface, confirme antes de desativar.

## Erros

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | Significado |
| --- | --- |
| `badvalue` | parâmetro inválido (por exemplo, `format=xml`) |
| `nosuchaction` | ação inexistente |
| `ratelimited` | limite de taxa atingido |
| `api-disabled` | interruptor geral desativado |
| `permissiondenied` | requer administrador |

## Adicionar seus próprios módulos

Veja [Desenvolvimento de plugins / API do site](plugin-dev/api.nomen).

## Em sites sem reescrita de URL

O endereço fica:

```
/index.php?page=nomen-api&action=query&list=allpages
```

A parte `page=nomen-api` é a rota; os parâmetros depois dela são iguais aos do modo normal.

## Versão e fonte de lançamento

Estes dois são pequenas interfaces independentes de `/nomen-api`:

| Endpoint | Descrição |
| --- | --- |
| `GET /api/version` | a versão que este site realmente executa (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | fonte oficial de lançamentos, fornecida pelo plugin `official` do site oficial; sites comuns não a têm por padrão |

A fonte de lançamento retorna:

```json
{
  "product": "Nomen",
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

`priority` é `security` / `critical` / `normal` / `feature`. As regras de atualização automática, veja [Atualização automática](ops/auto-update.nomen).

## Armadilhas

- **`formatversion`**: o formato retornado é sempre no estilo `formatversion=2` (matriz de objetos) e o parâmetro `formatversion` não é reconhecido.
- **`continue`**: quando a lista não couber, `continue` é incluído; o cliente o usa para paginar — não calcule o offset você mesmo.
- **passar muitos `titles` de uma vez**: dezenas tudo bem, milhares vão expirar — envie em lotes.
- **módulos `admin` com tokens OAuth**: o token deve ser emitido por uma conta de administrador; tokens de usuários comuns também dão 403.

## Lista de verificação

- [ ] `action=help` consegue listar módulos
- [ ] programas externos usam `/nomen-api` em vez de ler o banco de dados diretamente
- [ ] o limite é suficiente (120 vezes / minuto / IP)
- [ ] houve comunicação antes de desativar o interruptor geral
- [ ] módulos com dados privados estão todos marcados como `admin`
