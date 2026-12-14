# Hooks: início de sessão e contas

> Esta página é gerada por `code-scripts/docgen.php`; volte a gerá-la depois de alterar o código — as edições manuais serão substituídas.
>
> Fonte: `docs-internal/docmeta/hooks.json` e os pontos de chamada de `Hooks::filter` / `Hooks::emit` no código

## Hooks neste grupo

| Hook | Tipo | Argumentos | Quando |
|---|---|---|---|
| `auth.human_check` | filter | check, context | verificação humana ao renderizar e enviar as páginas de início de sessão / registo; `check` é `required` (se é necessário um CAPTCHA) / `verified` (se já foi superado), `context` tem page (login / register), stage (render / verify), identifier, ip, user_agent. Os plugins podem substituir o CAPTCHA aritmético central por esquemas como PoW: com `verified=true` o CAPTCHA deixa de ser exigido e com `required=false` nem o campo de entrada é mostrado |
| `auth.login.failed` | run | message, userId, context | a saída unificada de falha de início de sessão (depois de escrita a entrada do registo de atividade); `context` transporta method, identifier, ip, is_ajax e também decision quando um rastreio de risco rejeita a tentativa |
| `auth.login.pre` | filter | screen, context | pontos de entrada de início de sessão baseados em credenciais antes de verificar as credenciais / estabelecer a sessão (palavra-passe, código de e-mail, início de sessão de terceiros). `screen` é `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` tem method, identifier, accounts (apenas id / username / email), ip, user_agent, is_ajax. `challenge` faz a tentativa seguinte exigir um CAPTCHA de imagem; os plugins nunca veem a palavra-passe e não podem deixar passar o utilizador sem verificação |
| `auth.notice` | filter | html | abaixo do cabeçalho da página de início de sessão / registo; o valor devolvido é emitido tal como está e aplica-se aos dois percursos de renderização, PHP e Vue |
| `auth.page` | run | page, context | antes de renderizar a página de início de sessão / registo / chave temporária; `page` é `login` / `register` / `fast-pass`, os plugins podem neste passo definir cookies do dispositivo ou pré-configurar o estado do desafio |
| `auth.register.pre` | filter | screen, context | antes de a página de registo central e a criação de contas de terceiros escreverem na base de dados; `screen` tem a mesma forma que `auth.login.pre`, `context` tem username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | depois de o avatar ser alterado e escrito na base de dados; nenhum dos dois nomes de ficheiro transporta o prefixo `/assets/avatars/` |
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
