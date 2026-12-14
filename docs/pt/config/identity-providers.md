# config/identity-providers.php

> Esta página é gerada por `code-scripts/docgen.php`; gere-a novamente depois de alterar o código — edições manuais serão sobrescritas.
>
> Origem: `config/identity-providers.php`

Predefinições para início de sessão de terceiros. Cada campo pode ser substituído na secção de administração "Métodos de início de sessão"; esta tabela contém apenas os valores iniciais usados quando um fornecedor é criado. Os nomes dos campos correspondem às chaves JSON devolvidas pelo userinfo de cada fornecedor.

56 itens no total.

## github

| Chave | Variável de ambiente | Padrão | Descrição |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | URL do ícone no botão; vazio recai na primeira letra |
| `github.name` | — | GitHub | Nome de exibição |
| `github.type` | — | oauth2 | Tipo de protocolo; atualmente apenas `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | URL da página de autorização; onde o navegador é redirecionado |
| `github.token_url` | — | https://github.com/login/oauth/access_token | URL para trocar o token |
| `github.userinfo_url` | — | https://api.github.com/user | URL para obter os dados do utilizador |
| `github.emails_url` | — | https://api.github.com/user/emails | URL para obter a lista de e-mails; vazio = não consultado |
| `github.scopes` | — | read:user user:email | Scopes solicitados, separados por espaços |
| `github.subject_field` | — | id | Campo nos dados do utilizador usado como ID exclusivo |
| `github.email_field` | — | email | Campo de e-mail |
| `github.name_field` | — | name | Campo de nome de exibição |
| `github.avatar_field` | — | avatar_url | Campo de avatar |
| `github.email_verified_field` | — | '' | O campo "o e-mail está verificado"; vazio = confiar no e-mail devolvido pelo fornecedor |
| `github.token_auth` | — | post | Onde as credenciais são colocadas ao trocar o token: `post` no corpo do formulário, `basic` no cabeçalho Authorization |

## google

| Chave | Variável de ambiente | Padrão | Descrição |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | URL do ícone no botão; vazio recai na primeira letra |
| `google.name` | — | Google | Nome de exibição |
| `google.type` | — | oidc | Tipo de protocolo; atualmente apenas `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | URL da página de autorização; onde o navegador é redirecionado |
| `google.token_url` | — | https://oauth2.googleapis.com/token | URL para trocar o token |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | URL para obter os dados do utilizador |
| `google.emails_url` | — | '' | URL para obter a lista de e-mails; vazio = não consultado |
| `google.scopes` | — | openid profile email | Scopes solicitados, separados por espaços |
| `google.subject_field` | — | sub | Campo nos dados do utilizador usado como ID exclusivo |
| `google.email_field` | — | email | Campo de e-mail |
| `google.name_field` | — | name | Campo de nome de exibição |
| `google.avatar_field` | — | picture | Campo de avatar |
| `google.email_verified_field` | — | email_verified | O campo "o e-mail está verificado"; vazio = confiar no e-mail devolvido pelo fornecedor |
| `google.token_auth` | — | post | Onde as credenciais são colocadas ao trocar o token: `post` no corpo do formulário, `basic` no cabeçalho Authorization |

## microsoft

| Chave | Variável de ambiente | Padrão | Descrição |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | URL do ícone no botão; vazio recai na primeira letra |
| `microsoft.name` | — | Microsoft | Nome de exibição |
| `microsoft.type` | — | oidc | Tipo de protocolo; atualmente apenas `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | URL da página de autorização; onde o navegador é redirecionado |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | URL para trocar o token |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | URL para obter os dados do utilizador |
| `microsoft.emails_url` | — | '' | URL para obter a lista de e-mails; vazio = não consultado |
| `microsoft.scopes` | — | openid profile email | Scopes solicitados, separados por espaços |
| `microsoft.subject_field` | — | sub | Campo nos dados do utilizador usado como ID exclusivo |
| `microsoft.email_field` | — | email | Campo de e-mail |
| `microsoft.name_field` | — | name | Campo de nome de exibição |
| `microsoft.avatar_field` | — | picture | Campo de avatar |
| `microsoft.email_verified_field` | — | '' | O campo "o e-mail está verificado"; vazio = confiar no e-mail devolvido pelo fornecedor |
| `microsoft.token_auth` | — | post | Onde as credenciais são colocadas ao trocar o token: `post` no corpo do formulário, `basic` no cabeçalho Authorization |

## caellabid

| Chave | Variável de ambiente | Padrão | Descrição |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | URL do ícone no botão; vazio recai na primeira letra |
| `caellabid.name` | — | CaelLabID | Nome de exibição |
| `caellabid.type` | — | oidc | Tipo de protocolo; atualmente apenas `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | URL da página de autorização; onde o navegador é redirecionado |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | URL para trocar o token |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | URL para obter os dados do utilizador |
| `caellabid.emails_url` | — | '' | URL para obter a lista de e-mails; vazio = não consultado |
| `caellabid.scopes` | — | openid profile | Scopes solicitados, separados por espaços |
| `caellabid.subject_field` | — | sub | Campo nos dados do utilizador usado como ID exclusivo |
| `caellabid.email_field` | — | email | Campo de e-mail |
| `caellabid.name_field` | — | display_name | Campo de nome de exibição |
| `caellabid.avatar_field` | — | avatar | Campo de avatar |
| `caellabid.email_verified_field` | — | '' | O campo "o e-mail está verificado"; vazio = confiar no e-mail devolvido pelo fornecedor |
| `caellabid.token_auth` | — | post | Onde as credenciais são colocadas ao trocar o token: `post` no corpo do formulário, `basic` no cabeçalho Authorization |
