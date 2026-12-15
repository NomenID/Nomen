# Hooks: início de sessão e contas

> Esta página é gerada por `code-scripts/docgen.php`; volte a gerá-la depois de alterar o código — as edições manuais serão substituídas.
>
> Fonte: `docs-internal/docmeta/hooks.json` e os pontos de chamada de `Hooks::filter` / `Hooks::emit` no código

## Hooks neste grupo

| Hook | Tipo | Argumentos | Quando |
|---|---|---|---|
| `auth.human_check` | filter | check, context | verificação humana ao renderizar e enviar as páginas de início de sessão / registo; `check` é `required` (se é necessário um CAPTCHA) / `verified` (se já foi superado), `context` tem page (login / register), stage (render / verify), identifier, ip, user_agent. Os plugins podem substituir o CAPTCHA aritmético central por esquemas como PoW: com `verified=true` o CAPTCHA deixa de ser exigido e com `required=false` nem o campo de entrada é mostrado |
| `auth.login.accounts` | filter | accounts, identifier | Após o login resolver as contas candidatas e antes da verificação de senha / código / chave temporária; `accounts` traz apenas campos públicos (id / username / display_name / email / avatar / status / role / estado de verificação de e-mail e 2FA / locale / skin / as_primary, deliberadamente sem password_hash). Plugins podem remover ou reordenar candidatos por id; ids desconhecidos e duplicados são ignorados e o núcleo preenche de volta a partir das linhas originais |
| `auth.login.addresses` | filter | options, userId, context | Quando o login por nome de usuário precisa que o usuário escolha o endereço de recebimento entre vários e-mails vinculados; `options` traz apenas id / endereço mascarado / is_primary, `context` tem is_ajax. Retornar um array substitui a lista de candidatos |
| `auth.login.candidates` | filter | options, accounts, context | Quando o e-mail corresponde a várias contas e são renderizados os candidatos «Selecione uma conta»; `options` é o que é enviado ao front-end — id / username / display_name / avatar / as_primary; `accounts` são os candidatos brutos (sem hash); `context` tem identifier / is_ajax. Retornar um array substitui a lista de candidatos |
| `auth.login.failed` | run | message, userId, context | a saída unificada de falha de início de sessão (depois de escrita a entrada do registo de atividade); `context` transporta method, identifier, ip, is_ajax e também decision quando um rastreio de risco rejeita a tentativa |
| `auth.login.pre` | filter | screen, context | pontos de entrada de início de sessão baseados em credenciais antes de verificar as credenciais / estabelecer a sessão (palavra-passe, código de e-mail, início de sessão de terceiros). `screen` é `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` tem method, identifier, accounts (apenas id / username / email), ip, user_agent, is_ajax. `challenge` faz a tentativa seguinte exigir um CAPTCHA de imagem; os plugins nunca veem a palavra-passe e não podem deixar passar o utilizador sem verificação |
| `auth.notice` | filter | html | abaixo do cabeçalho da página de início de sessão / registo; o valor devolvido é emitido tal como está e aplica-se aos dois percursos de renderização, PHP e Vue |
| `auth.page` | run | page, context | antes de renderizar a página de início de sessão / registo / chave temporária; `page` é `login` / `register` / `fast-pass`, os plugins podem neste passo definir cookies do dispositivo ou pré-configurar o estado do desafio |
| `auth.register.pre` | filter | screen, context | antes de a página de registo central e a criação de contas de terceiros escreverem na base de dados; `screen` tem a mesma forma que `auth.login.pre`, `context` tem username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | depois de o avatar ser alterado e escrito na base de dados; nenhum dos dois nomes de ficheiro transporta o prefixo `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | Antes de a exclusão de conta gravar o registro de atividade e apagar os dados (exclusão pelo painel, sudo `user delete` e autoexclusão de conta não ativada passam por aqui); `screen` tem o mesmo formato do gancho de segurança de senha / recuperação (allow / block / degraded; em block, message é o motivo da falha), e `context` tem user_id, username, email, actor_id, actor_username, source (admin / self). block interrompe a exclusão |
| `user.deleted` | run | userId, username, email | antes de uma conta não verificada ser removida da base de dados; recebe a imagem capturada antes da remoção |
| `user.email.changed` | run | userId, oldEmail, newEmail | depois de a troca do e-mail principal ser bem-sucedida |
| `user.login.succeeded` | run | userId, username | depois de a sessão ser estabelecida |
| `user.logout` | run | userId, username | antes de a sessão ser limpa |
| `user.password.change.pre` | filter | screen, context | antes de ser escrito o novo hash da palavra-passe (alteração pela página de definições, alteração no fluxo de recuperação, reposição por código de e-mail, reposição pelo administrador). `screen` é `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` tem user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (a nova palavra-passe em texto simples), ip, user_agent, além de admin_id / admin_username numa reposição pelo administrador. block interrompe a escrita e devolve uma resposta de falha |
| `user.password.changed` | run | userId, source | depois de ser escrito o novo hash da palavra-passe; `source` é `settings` (alteração pela página de definições) / `recovery` (fluxo de recuperação) / `email_code` (reposição por código de e-mail) |
| `user.profile.changed` | run | userId, profile, before | depois de o perfil (nome apresentado / bio) ser guardado; `profile` é o novo valor, `before` o antigo |
| `user.registered` | run | userId, username, email (pode ser null) | depois de um registo bem-sucedido e da sincronização do registo de e-mail |

## Pontos de chamada

### auth.human_check

- Tipo: filter
- Argumentos: check, context
- Quando: verificação humana ao renderizar e enviar as páginas de início de sessão / registo; `check` é `required` (se é necessário um CAPTCHA) / `verified` (se já foi superado), `context` tem page (login / register), stage (render / verify), identifier, ip, user_agent. Os plugins podem substituir o CAPTCHA aritmético central por esquemas como PoW: com `verified=true` o CAPTCHA deixa de ser exigido e com `required=false` nem o campo de entrada é mostrado
- Pontos de chamada:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- Tipo: filter
- Argumentos: accounts, identifier
- Quando: Após o login resolver as contas candidatas e antes da verificação de senha / código / chave temporária; `accounts` traz apenas campos públicos (id / username / display_name / email / avatar / status / role / estado de verificação de e-mail e 2FA / locale / skin / as_primary, deliberadamente sem password_hash). Plugins podem remover ou reordenar candidatos por id; ids desconhecidos e duplicados são ignorados e o núcleo preenche de volta a partir das linhas originais
- Pontos de chamada:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- Tipo: filter
- Argumentos: options, userId, context
- Quando: Quando o login por nome de usuário precisa que o usuário escolha o endereço de recebimento entre vários e-mails vinculados; `options` traz apenas id / endereço mascarado / is_primary, `context` tem is_ajax. Retornar um array substitui a lista de candidatos
- Pontos de chamada:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- Tipo: filter
- Argumentos: options, accounts, context
- Quando: Quando o e-mail corresponde a várias contas e são renderizados os candidatos «Selecione uma conta»; `options` é o que é enviado ao front-end — id / username / display_name / avatar / as_primary; `accounts` são os candidatos brutos (sem hash); `context` tem identifier / is_ajax. Retornar um array substitui a lista de candidatos
- Pontos de chamada:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Tipo: run
- Argumentos: message, userId, context
- Quando: a saída unificada de falha de início de sessão (depois de escrita a entrada do registo de atividade); `context` transporta method, identifier, ip, is_ajax e também decision quando um rastreio de risco rejeita a tentativa
- Pontos de chamada:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Tipo: filter
- Argumentos: screen, context
- Quando: pontos de entrada de início de sessão baseados em credenciais antes de verificar as credenciais / estabelecer a sessão (palavra-passe, código de e-mail, início de sessão de terceiros). `screen` é `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` tem method, identifier, accounts (apenas id / username / email), ip, user_agent, is_ajax. `challenge` faz a tentativa seguinte exigir um CAPTCHA de imagem; os plugins nunca veem a palavra-passe e não podem deixar passar o utilizador sem verificação
- Pontos de chamada:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Tipo: filter
- Argumentos: html
- Quando: abaixo do cabeçalho da página de início de sessão / registo; o valor devolvido é emitido tal como está e aplica-se aos dois percursos de renderização, PHP e Vue
- Pontos de chamada:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Tipo: run
- Argumentos: page, context
- Quando: antes de renderizar a página de início de sessão / registo / chave temporária; `page` é `login` / `register` / `fast-pass`, os plugins podem neste passo definir cookies do dispositivo ou pré-configurar o estado do desafio
- Pontos de chamada:
  - `controllers/AuthController.php` (run, 3 pontos)

### auth.register.pre

- Tipo: filter
- Argumentos: screen, context
- Quando: antes de a página de registo central e a criação de contas de terceiros escreverem na base de dados; `screen` tem a mesma forma que `auth.login.pre`, `context` tem username, email, ip, user_agent, data
- Pontos de chamada:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Tipo: run
- Argumentos: userId, oldAvatar, newAvatar
- Quando: depois de o avatar ser alterado e escrito na base de dados; nenhum dos dois nomes de ficheiro transporta o prefixo `/assets/avatars/`
- Pontos de chamada:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- Tipo: filter
- Argumentos: screen, context
- Quando: Antes de a exclusão de conta gravar o registro de atividade e apagar os dados (exclusão pelo painel, sudo `user delete` e autoexclusão de conta não ativada passam por aqui); `screen` tem o mesmo formato do gancho de segurança de senha / recuperação (allow / block / degraded; em block, message é o motivo da falha), e `context` tem user_id, username, email, actor_id, actor_username, source (admin / self). block interrompe a exclusão
- Pontos de chamada:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- Tipo: run
- Argumentos: userId, username, email
- Quando: antes de uma conta não verificada ser removida da base de dados; recebe a imagem capturada antes da remoção
- Pontos de chamada:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Tipo: run
- Argumentos: userId, oldEmail, newEmail
- Quando: depois de a troca do e-mail principal ser bem-sucedida
- Pontos de chamada:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Tipo: run
- Argumentos: userId, username
- Quando: depois de a sessão ser estabelecida
- Pontos de chamada:
  - `controllers/AuthController.php` (run)

### user.logout

- Tipo: run
- Argumentos: userId, username
- Quando: antes de a sessão ser limpa
- Pontos de chamada:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Tipo: filter
- Argumentos: screen, context
- Quando: antes de ser escrito o novo hash da palavra-passe (alteração pela página de definições, alteração no fluxo de recuperação, reposição por código de e-mail, reposição pelo administrador). `screen` é `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` tem user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (a nova palavra-passe em texto simples), ip, user_agent, além de admin_id / admin_username numa reposição pelo administrador. block interrompe a escrita e devolve uma resposta de falha
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 pontos)

### user.password.changed

- Tipo: run
- Argumentos: userId, source
- Quando: depois de ser escrito o novo hash da palavra-passe; `source` é `settings` (alteração pela página de definições) / `recovery` (fluxo de recuperação) / `email_code` (reposição por código de e-mail)
- Pontos de chamada:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 pontos)

### user.profile.changed

- Tipo: run
- Argumentos: userId, profile, before
- Quando: depois de o perfil (nome apresentado / bio) ser guardado; `profile` é o novo valor, `before` o antigo
- Pontos de chamada:
  - `controllers/DashboardController.php` (run)

### user.registered

- Tipo: run
- Argumentos: userId, username, email (pode ser null)
- Quando: depois de um registo bem-sucedido e da sincronização do registo de e-mail
- Pontos de chamada:
  - `controllers/AuthController.php` (run, 2 pontos)
  - `controllers/IdentityController.php` (run)
