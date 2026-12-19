<h1>OpenID Connect</h1>

O Nomen oferece tanto OAuth 2.0 quanto OpenID Connect. O que a parte integradora recebe é "quem é este usuário", sem nenhum outro dado do site:

- Você só precisa da identidade e está disposto a chamar `/api/userinfo` você mesmo: use o fluxo de código de autorização do OAuth 2.0.
- Clientes OIDC padrão: leia o documento de descoberta e obtenha a identidade diretamente do `id_token`, sem chamar uma interface novamente.

**Nenhum interruptor necessário**: está sempre disponível quando o PHP tem a extensão openssl; sem openssl, apenas OAuth comum é oferecido e nenhum `id_token` é emitido.

## Crie um aplicativo primeiro

Crie um na seção "Aplicativos" do painel de administração, ou na plataforma aberta (com `open-platform` instalado) deixe os desenvolvedores criarem o deles. Duas coisas para preencher:

| Campo | Descrição |
| --- | --- |
| URL de retorno | Para onde vai o código de autorização. **Deve corresponder byte a byte**; nem uma barra a mais |
| scope | Marque os scopes permitidos |

Ao concluir, você recebe `client_id` e `client_secret`. **O secret é exibido apenas uma vez**; se perder, só resta redefinir. Aplicativos que precisam de PKCE podem marcar "Forçar PKCE" no aplicativo (`oauth_clients.pkce_required`).

O CaelLabID é uma dessas instâncias, com sua plataforma aberta em [https://id.caellab.com/open](https://id.caellab.com/open); as demais instâncias do Nomen substituem o domínio dos exemplos pelo seu.

## Scopes e riscos

A página de autorização é organizada por nível de risco: scopes de baixo risco vêm marcados por padrão, os de risco médio e alto não, e o usuário precisa marcá-los; se um risco médio ou alto for marcado, aparece outra confirmação antes do envio.

| scope | Risco | O que concede |
| --- | --- | --- |
| `openid` | baixo | Sempre concedido, apenas `sub` |
| `profile` | baixo | Nome de usuário, nome de exibição, avatar |
| `email` | médio | O e-mail verificado |
| `gender` | médio | Sexo |
| `birthdate` | médio | Data de nascimento, `YYYY-MM-DD` |
| `country` | médio | País / Região (`ISO 3166-1 alpha-2`) |
| `bot.keys` | alto | Emite chaves Bot em nome do usuário; as chaves podem escrever em nome dele |

Os níveis são alterados em `scope_risks` de `config/app.php` e só aceitam `low` / `medium` / `high`; scopes adicionados por plugins contam como `high` quando não declaram risco. Se depois de uma alteração a lista de scopes no documento de descoberta não acompanhar, a falta está aqui.

Em sites com `quick-central-login` instalado, aplicativos de primeira parte pulam a confirmação inteira — isso é projetado no princípio "este aplicativo é do próprio site"; como única dica para o usuário resta `spicallogin` no retorno.

## Pontos de extremidade

| Endereço | Uso |
| --- | --- |
| `/.well-known/openid-configuration` | Documento de descoberta: pontos de extremidade, scopes, algoritmos de assinatura; clientes padrão geralmente leem só este |
| `/oidc/jwks.json` | Chaves públicas de assinatura do `id_token` (RS256), com `kid` |
| `/oauth/authorize` | A página de autorização (compartilhada por OAuth e OIDC) |
| `/oauth/token` | Trocar código de autorização por tokens, renovar tokens |
| `/api/userinfo` | Ler informações do usuário (Bearer) |
| `/api/token-info` | Verificar se um token é válido |
| `/oauth/revoke` | Revogar token |

O `issuer` do documento de descoberta vem de `base_url`; a parte integradora valida `iss` com base nele.

**O nginx precisa liberar `/.well-known/`**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

O sintoma da falta: "o documento de descoberta dá 404, os demais pontos de extremidade funcionam" — fácil de confundir com OIDC não implementado.

## Fluxo de código de autorização

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

Após a confirmação do usuário, redireciona de volta:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **`state` precisa ser validado**; caso contrário, é CSRF.
- **`spicallogin` é apenas uma marca de "login rápido"**; não compare o valor (difere entre sites), trate como uma dica quando vê-lo.
- `code` é válido por **10 minutos** e é invalidado imediatamente após um único uso.

Troca por token:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

Você também pode colocar `client_id` / `client_secret` no formulário; ambas as formas são suportadas. Resposta:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## Tokens

| Tipo | Validade |
| --- | --- |
| Código de autorização | 10 minutos |
| access\_token | 1 hora |
| refresh\_token | 180 dias; **um único refresh invalida o antigo na hora** |

Os tokens são armazenados apenas como hash; depois de emitidos, nem o próprio site consegue recuperar o texto em claro. A revogação usa `POST /oauth/revoke` (`token` + opcionalmente `token_type_hint=access_token|refresh_token`); sempre retorna 200. Autenticação do cliente: `client_id` + `client_secret` (clientes confidenciais) ou só `client_id` (clientes públicos), também com Basic.

Ao renovar, a validade do novo `refresh_token` volta a contar 180 dias.

## id\_token

O `id_token` é um JWT assinado com RS256, cujo `kid` corresponde ao JWKS.

| claim | Quando existe | Descrição |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | sempre | `aud` é o client\_id; `exp` segue `access_token_ttl` |
| `nonce` | quando a solicitação de autorização tinha um `nonce` | Devolvido como está; o cliente compara por conta própria |
| `preferred_username` / `name` / `picture` | quando o scope inclui `profile` | `picture` é um endereço absoluto |
| `email` / `email_verified` | quando o scope inclui `email` |  |
| `gender` | quando o scope inclui `gender` | Os valores são decididos por `config/genders.php` |
| `birthdate` | quando o scope inclui `birthdate` | `YYYY-MM-DD`; se não preenchido, esse claim não sai |
| `country` | quando o scope inclui `country` | `ISO 3166-1 alpha-2` |

**O `sub` é no nível do aplicativo**: a mesma pessoa recebe `sub` diferentes em aplicativos diferentes, e é o mesmo valor retornado por `/api/userinfo`. Relacionar entre aplicativos exige outros meios.

Ao renovar o token, o `id_token` também é reemitido, mas o `nonce` não é mais devolvido (a especificação só o exige na etapa do código de autorização).

## Chaves de assinatura

Uma RSA 2048 é gerada no primeiro uso e armazenada em `data/oidc-key.json` (0600, não entra no repositório nem no pacote de lançamento).

- **Excluir este arquivo equivale a trocar a chave**: os integradores que armazenaram o JWKS em cache precisam buscá-lo de novo, e todo id\_token já emitido falha na validação.
- Compartilhar a chave entre várias máquinas exige compartilhar `data/`.
- Sem openssl, `jwks.json` retorna uma lista vazia e `/oauth/token` não emite `id_token`; o restante segue normalmente.

## Validar id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**Não fique só no payload sem verificar a assinatura**: o `id_token` é um JWT, o payload é base64 — qualquer um pode alterá-lo.

## Informações do usuário

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

Os campos são concedidos por scope: `openid` dá `sub`; `profile` dá `username` / `display_name` / `avatar`; `email` dá `email` / `email_verified`; `gender` dá `gender`; `birthdate` dá `birthdate` (`YYYY-MM-DD`). Quando os dois últimos não são preenchidos, `null` é retornado e o integrador pode limpar valores antigos com base nisso. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` pode ser um caminho relativo do site**; acrescente o endereço do site antes de usá-lo.
- **O `sub` é no nível do aplicativo**; não use para identificar a mesma pessoa entre aplicativos.

|  | id\_token | userinfo |
| --- | --- | --- |
| Forma | Token assinado de uso único | Precisa ser chamado com Bearer toda vez |
| `picture` | Endereço absoluto | `avatar` é um caminho relativo do site |
| Personalização de claims | Hook `oidc.claims` | Hook `userinfo.claims` |

Os dois hooks não se comunicam: `oidc.claims` afeta apenas o id\_token.

## Limite de taxa

| Ponto de extremidade | Limite (por IP solicitante) |
| --- | --- |
| `/oauth/token` | 30 por minuto |
| `/api/userinfo` | 60 por minuto |
| `/api/token-info` | 30 por minuto |

Acima do limite, retorna 429 com o cabeçalho `Retry-After`. **Em chamadas entre servidores, não troque um token por usuário**; mantenha o access\_token em cache até expirar.

## Erros

Formato unificado:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | Causas comuns |
| --- | --- |
| `invalid_client` | client\_id / secret errados, ou método de autenticação incorreto |
| `invalid_grant` | Código expirado, já usado ou redirect\_uri não correspondente |
| `invalid_request` | Parâmetros ausentes ou `response_type` incorreto |
| `invalid_scope` | Solicitou um scope não marcado |
| `rate_limited` | Limite de taxa acionado |

A não correspondência de `redirect_uri` é a categoria mais comum. Ao depurar, imprima os dois endereços e compare caractere por caractere, observando a barra final, http/https e o número da porta.

## Testes

Sem uma conta real, dá para verificar boa parte:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

Se a estrutura está correta e `kid` corresponde à chave pública, a cadeia de assinatura funciona. Um login real ainda exige que o usuário aprove a autorização (possivelmente mais uma verificação em duas etapas).

## Armadilhas

- **O proxy reverso só libera `/oauth/*`**: o documento de descoberta dá 404.
- **O Cloudflare armazenou `/.well-known/*` em cache**: após a rotação da chave, os integradores ainda recebem o antigo. Dê a esse caminho um cache curto.
- **`iss` e `base_url` não coincidem**: o domínio mudou, mas `base_url` não, então a validação de `iss` de todos os integradores falha.
- **Permissões do arquivo de chave privada**: `data/oidc-key.json` deve ser 0600 e pertencer a `www`.
- **Uma barra a mais no `redirect_uri`**: a troca do código de autorização por um token falha na hora com `invalid_grant`.

## Lista de verificação

- [ ] O documento de descoberta retorna 200 e `issuer` é o endereço correto
- [ ] `jwks.json` tem um `kid`
- [ ] O nginx libera `/.well-known/`
- [ ] `data/oidc-key.json` está nos backups
- [ ] `state` foi validado
- [ ] A assinatura foi verificada e `iss` / `aud` / `exp` / `nonce` validados
- [ ] `sub` é usado como chave primária do usuário, não o e-mail
- [ ] `refresh_token` é armazenado e "o antigo invalidado" é tratado
- [ ] Os tokens ficam em cache até expirar, não são trocados a cada solicitação
