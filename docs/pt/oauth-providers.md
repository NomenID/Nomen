<h1>Início de sessão de terceiros</h1>

Os utilizadores podem iniciar sessão com GitHub, Google, Microsoft, CaelLabID ou qualquer provedor compatível com OAuth2 / OIDC. Os provedores são armazenados na base de dados `identity_providers`; `config/identity-providers.php` é apenas a «pré-definição usada ao criar um novo».

## Criar um novo

Administração → «Métodos de início de sessão» → Adicionar:

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

O significado dos campos: ver [ligar um provedor de identidade externo](integrate/oauth-provider.nomen).

**O endereço de callback é fixo**: `https://你的站点/auth/<slug>/callback`; aparece em tempo real no formulário da administração, com um botão para copiar. Ao inseri-lo na administração do provedor, deve corresponder byte a byte.

## Detalhes do protocolo

- Fluxo de código de autorização; `state` protege contra CSRF e **PKCE S256** (ativado se o provedor suportar).
- Limitação por IP da parte que solicita: `/auth/<slug>/redirect` 120 vezes por minuto.
- `type` aceita `oauth2` ou `oidc`; com `oidc`, os endpoints são obtidos do documento de descoberta (se o provedor o tiver).
- `token_auth` aceita `post` ou `basic`; decide onde as credenciais são colocadas ao trocar o token.

## Regras de associação de contas

| Situação | Comportamento |
| --- | --- |
| O provedor devolve um e-mail **verificado** e o site já tem uma conta com esse e-mail | Associar automaticamente a essa conta |
| E-mail não verificado / sem e-mail | Criar uma nova conta (conflitos de nome de utilizador recebem automaticamente um sufixo) |
| A mesma conta externa iniciar sessão novamente | Usar a associação existente |

**Deixar `email_verified_field` vazio significa confiar no e-mail devolvido pelo provedor**. É uma cedência de segurança: com o campo vazio, um e-mail não verificado pode ser fundido numa conta existente, o que permite a suplantação de identidade. Se o provedor fornecer a marca de verificação, o campo deve ser preenchido.

## Pré-definições

| Identificador | Tipo | Scope predefinido | Notas |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | O e-mail nas informações do utilizador pode estar vazio; nesse caso, `/user/emails` é consultado adicionalmente |
| `google` | oidc | `openid profile email` | Verifica `email_verified` |
| `microsoft` | oidc | `openid profile email` | Usa `sub` como ID, não `id` |
| `caellabid` | oidc | `openid profile` | `avatar` é um caminho relativo do site; o scope de e-mail não está ativado por predefinição |

## Relação com o interruptor geral dos métodos de início de sessão

- «Início de sessão de terceiros» na página «Métodos de início de sessão» é o **interruptor geral**; quando desligado, todos os `/auth/*` devolvem 404.
- O «Ativar» de um provedor individual só controla se o botão aparece e se a autorização pode ser iniciada.
- Com o interruptor geral desligado, a verificação de disponibilidade não conta o início de sessão de terceiros como método disponível.

## Resolução de problemas

| Sintoma | Causa |
| --- | --- |
| 400 `invalid_client` | client\_id / secret errados, ou `token_auth` preenchido incorretamente |
| 500 na página de callback | Mapeamento de campos errado ou falha na troca do token; ver os registos (logs) |
| Não fundido numa conta existente após iniciar sessão | O e-mail do provedor não está verificado |
| Botão não aparece | Provedor não ativado, ou interruptor geral desligado |
| Volta sempre à página de início de sessão | `state` não coincide (cookie apagado? domínio cruzado?) |

## Lista de verificação

- [ ] Endereço de callback inserido byte a byte na administração do provedor
- [ ] `subject_field` é um campo estável
- [ ] `email_verified_field` preenchido (se o provedor o fornecer)
- [ ] E-mail solicitado no scope
- [ ] Um início de sessão completo feito uma vez com uma conta nova
