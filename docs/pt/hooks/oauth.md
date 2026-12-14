# Ganchos: OAuth e OIDC

> Esta página é gerada por `code-scripts/docgen.php`; basta regenerar após alterar o código; edições manuais serão sobrescritas.
>
> Fonte: `docs-internal/docmeta/hooks.json` e os pontos de chamada `Hooks::filter` / `Hooks::emit` no código

## Ganchos deste grupo

| Gancho | Tipo | Parâmetros | Momento |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | Após a emissão do código de autorização; `silent` significa que desta vez não passou pela página de confirmação (já autorizado, `prompt=none` ou o plugin aprovou o caminho rápido) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | Fase de julgamento da solicitação de autorização; retornar uma string não vazia = a solicitação recebe o código diretamente sem confirmação, com `spicallogin=<返回值>` no callback (retornar `null` segue o fluxo normal de confirmação). Aplicativos já autorizados são redirecionados diretamente; os não autorizados passam por uma página intermediária (animação de marca de seleção + envio automático). Este é um gancho de estratégia de produto; pular ou não a confirmação é decidido pelo plugin |
| `oauth.authorize.quick.settings` | filter | '', userId, client | Disparado quando o plugin aprovou o login rápido, mas o aplicativo ainda não foi autorizado e a página intermediária precisa ser renderizada; retorne um caminho interno do site (começando com /) como link para «onde desativar o login rápido»; retornar string vazia não exibe o link (apenas caminhos internos são aceitos; endereços externos são ignorados) |
| `oauth.scopes` | filter | scopes | Ao ler a tabela de escopos OAuth concedíveis (página de autorização, registro de aplicativos, documento de descoberta OIDC); o plugin adiciona suas próprias entradas na forma «scope => descrição», e os dados correspondentes devem ser adicionados em `userinfo.claims` / `oidc.claims` |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | Após a emissão do access token (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | Após o processamento pelo endpoint de revogação |
| `oidc.claims` | filter | claims, user, scopes | Após a montagem das claims do id_token; `/api/userinfo` não passa por este gancho |
| `userinfo.claims` | filter | claims, user, scopes | Após `/api/userinfo` montar as claims |

## Pontos de disparo

### oauth.authorize.approved

- Tipo: run
- Parâmetros: userId, clientId, scope, silent
- Momento: Após a emissão do código de autorização; `silent` significa que desta vez não passou pela página de confirmação (já autorizado, `prompt=none` ou o plugin aprovou o caminho rápido)
- Pontos de disparo:
  - `controllers/OAuthController.php` (run, 2 lugares)

### oauth.authorize.quick

- Tipo: filter
- Parâmetros: null, userId, client, scopes
- Momento: Fase de julgamento da solicitação de autorização; retornar uma string não vazia = a solicitação recebe o código diretamente sem confirmação, com `spicallogin=<返回值>` no callback (retornar `null` segue o fluxo normal de confirmação). Aplicativos já autorizados são redirecionados diretamente; os não autorizados passam por uma página intermediária (animação de marca de seleção + envio automático). Este é um gancho de estratégia de produto; pular ou não a confirmação é decidido pelo plugin
- Pontos de disparo:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- Tipo: filter
- Parâmetros: '', userId, client
- Momento: Disparado quando o plugin aprovou o login rápido, mas o aplicativo ainda não foi autorizado e a página intermediária precisa ser renderizada; retorne um caminho interno do site (começando com /) como link para «onde desativar o login rápido»; retornar string vazia não exibe o link (apenas caminhos internos são aceitos; endereços externos são ignorados)
- Pontos de disparo:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- Tipo: filter
- Parâmetros: scopes
- Momento: Ao ler a tabela de escopos OAuth concedíveis (página de autorização, registro de aplicativos, documento de descoberta OIDC); o plugin adiciona suas próprias entradas na forma «scope => descrição», e os dados correspondentes devem ser adicionados em `userinfo.claims` / `oidc.claims`
- Pontos de disparo:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- Tipo: run
- Parâmetros: userId, clientId, scopes, grantType
- Momento: Após a emissão do access token (`authorization_code` / `refresh_token`)
- Pontos de disparo:
  - `controllers/OAuthController.php` (run, 2 lugares)

### oauth.token.revoked

- Tipo: run
- Parâmetros: tokenTypeHint
- Momento: Após o processamento pelo endpoint de revogação
- Pontos de disparo:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- Tipo: filter
- Parâmetros: claims, user, scopes
- Momento: Após a montagem das claims do id_token; `/api/userinfo` não passa por este gancho
- Pontos de disparo:
  - `src/Oidc.php` (filter)

### userinfo.claims

- Tipo: filter
- Parâmetros: claims, user, scopes
- Momento: Após `/api/userinfo` montar as claims
- Pontos de disparo:
  - `controllers/ApiController.php` (filter)
