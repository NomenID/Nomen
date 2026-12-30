<h1>API do site</h1>

`/nomen-api` é uma interface somente leitura para programas lerem dados; os parâmetros seguem a convenção do MediaWiki: `action=query` mais `meta` / `list` / `titles`. O retorno é sempre JSON, com forma fixa `{...}`, sem negociação com o cabeçalho da requisição. Todas as descrições na ajuda, descrições dos módulos e mensagens de erro são sempre em inglês, independentemente do idioma do site.

## Uso básico

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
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
| `meta=siteinfo` | query | nome do site, endereço, idioma, versão, logo |
| `meta=version` | query | versão do programa (`product` / `version` / `url`) |
| `list=allpages` | query | páginas Pages publicadas (requer o plugin Pages) |
| `list=search` | query | pesquisar páginas publicadas (requer o plugin Search) |
| `prop=info` | titles | metadados da página |
| `prop=content` | titles | corpo da página com `contentmodel` (`markdown` ou `nomencode`) |
| `prop=revisions` | titles | histórico da página (requer o plugin Pages) |

`allpages` / `info` / `content` / `revisions` são registrados pelo plugin Pages, `search` pelo plugin Search; sem o plugin, seus módulos não existem. `meta=siteinfo` aceita em `siprop`: `general` / `extensions` / `skins` / `rights`; `rights` também retorna `groups`.

As entradas de `allpages` e `info` contêm `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at` e `updated_at`. `prop=revisions` retorna as revisões da mais recente para a mais antiga; `content=1` adiciona corpo e formato de cada revisão. A visibilidade do histórico segue a configuração `history` do Pages.

## Limite de taxa e permissões

- **120 vezes / minuto / IP para todo o site**; acima disso, 429 + `Retry-After`.
- O acesso pode ser `public` (todos), `admin` (sessão de administrador ou token OAuth Bearer de administrador) ou o nome de uma habilidade como `users.manage` (a conta da sessão ou do token OAuth precisa tê-la).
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
| `badvalue` | parâmetro inválido (por exemplo `format=xml`) |
| `missingparam` | falta um parâmetro obrigatório |
| `nosuchaction` | essa action não existe |
| `unknownmodule` | esse módulo meta / list / prop não existe |
| `toomanyvalues` | títulos demais em uma solicitação |
| `ratelimited` | limite de taxa atingido |
| `api-disabled` | chave mestra desligada |
| `permissiondenied` | permissão insuficiente |
| `internalerror` | um plugin escreveu um nome de permissão ou nível de acesso errado |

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
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` está da mais recente para a mais antiga; `support` por versão menor.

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
