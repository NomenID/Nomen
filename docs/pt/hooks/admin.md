# Hooks: Administração

> Esta página é gerada por `code-scripts/docgen.php`; gere-a novamente depois de alterar o código — as edições manuais serão sobrescritas.
>
> Fonte: `docs-internal/docmeta/hooks.json` e os pontos de chamada `Hooks::filter` / `Hooks::emit` no código

## Hooks deste grupo

| Hook | Tipo | Argumentos | Quando |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | antes de os detalhes do app serem retornados |
| `admin.apps.list` | filter | apps | antes de a lista de apps ser retornada |
| `admin.dashboard.cards` | filter | cards, stats | cartões de estatísticas do painel |
| `admin.dashboard.data` | filter | data, admin | antes de o payload completo do painel ser retornado |
| `admin.dashboard.news` | filter | items, context | cartão de notícias do painel |
| `admin.dashboard.online` | filter | online | usuários online do painel |
| `admin.dashboard.recent_logs` | filter | rows | atividade recente do painel |
| `admin.dashboard.site` | filter | site | bloco de informações do site no painel |
| `admin.dashboard.stats` | filter | stats, context | depois que as estatísticas do painel são montadas (context.today é hoje às 00:00 UTC no fuso horário do site) |
| `admin.logs.rows` | filter | rows | antes de a lista do registro de atividade ser retornada |
| `admin.menu.items` | filter | items | depois que o menu da barra lateral de administração é montado |
| `admin.mounts.list` | filter | mounts | antes de a lista de pontos de montagem ser retornada |
| `admin.permissions.grid` | filter | grid | depois que os dados da matriz da página «Permissões» da administração são montados; a matriz retornada é usada diretamente como resposta da API |
| `admin.plugin.page.body` | filter | html, slug, page, tab | antes de a página de administração do plugin ser renderizada |
| `admin.recovery.detail` | filter | payload, request, user | antes de os detalhes do ticket de recuperação serem retornados |
| `admin.settings.data` | filter | payload | dados da página de configurações do site |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | depois que as configurações do site são salvas |
| `admin.shell.props` | filter | props, adminId | dados iniciais do SPA de administração |
| `admin.site_health.tests` | filter | tests, context | lista de testes de saúde do site |
| `admin.user.created` | run | userId, adminId | depois que um administrador cria uma conta diretamente na área de administração |
| `admin.user.detail` | filter | payload, userId, user, admin | antes de os detalhes do usuário serem retornados |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | depois que os grupos de um usuário são alterados na área de administração; `groups` é a nova lista de nomes de grupos, `oldGroups` o que era antes |
| `admin.user.role_changed` | run | userId, role, adminId | depois que um administrador concede ou revoga o papel de administrador |
| `admin.user.status_changed` | run | userId, status, adminId | depois que um administrador ativa ou desativa uma conta |
| `admin.users.data` | filter | data, admin | antes de o payload completo da lista de usuários ser retornado |
| `admin.users.filters` | filter | filters, context | opções de filtro da lista de usuários |
| `admin.users.query` | filter | query, admin | antes da consulta da lista de usuários (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | antes de a lista de usuários ser retornada |
| `admin.users.sorts` | filter | sorts, context | opções de ordenação da lista de usuários |

## Pontos de chamada

### admin.apps.detail

- Tipo: filter
- Argumentos: app, clientId
- Quando: antes de os detalhes do app serem retornados
- Pontos de chamada:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Tipo: filter
- Argumentos: apps
- Quando: antes de a lista de apps ser retornada
- Pontos de chamada:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Tipo: filter
- Argumentos: cards, stats
- Quando: cartões de estatísticas do painel
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Tipo: filter
- Argumentos: data, admin
- Quando: antes de o payload completo do painel ser retornado
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Tipo: filter
- Argumentos: items, context
- Quando: cartão de notícias do painel
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Tipo: filter
- Argumentos: online
- Quando: usuários online do painel
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Tipo: filter
- Argumentos: rows
- Quando: atividade recente do painel
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Tipo: filter
- Argumentos: site
- Quando: bloco de informações do site no painel
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Tipo: filter
- Argumentos: stats, context
- Quando: depois que as estatísticas do painel são montadas (context.today é hoje às 00:00 UTC no fuso horário do site)
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Tipo: filter
- Argumentos: rows
- Quando: antes de a lista do registro de atividade ser retornada
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Tipo: filter
- Argumentos: items
- Quando: depois que o menu da barra lateral de administração é montado
- Pontos de chamada:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Tipo: filter
- Argumentos: mounts
- Quando: antes de a lista de pontos de montagem ser retornada
- Pontos de chamada:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Tipo: filter
- Argumentos: grid
- Quando: depois que os dados da matriz da página «Permissões» da administração são montados; a matriz retornada é usada diretamente como resposta da API
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Tipo: filter
- Argumentos: html, slug, page, tab
- Quando: antes de a página de administração do plugin ser renderizada
- Pontos de chamada:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Tipo: filter
- Argumentos: payload, request, user
- Quando: antes de os detalhes do ticket de recuperação serem retornados
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Tipo: filter
- Argumentos: payload
- Quando: dados da página de configurações do site
- Pontos de chamada:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Tipo: run
- Argumentos: policy, backend, adminId, apiEnabled
- Quando: depois que as configurações do site são salvas
- Pontos de chamada:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Tipo: filter
- Argumentos: props, adminId
- Quando: dados iniciais do SPA de administração
- Pontos de chamada:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Tipo: filter
- Argumentos: tests, context
- Quando: lista de testes de saúde do site
- Pontos de chamada:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Tipo: run
- Argumentos: userId, adminId
- Quando: depois que um administrador cria uma conta diretamente na área de administração
- Pontos de chamada:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Tipo: filter
- Argumentos: payload, userId, user, admin
- Quando: antes de os detalhes do usuário serem retornados
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Tipo: run
- Argumentos: userId, groups, oldGroups, actorId
- Quando: depois que os grupos de um usuário são alterados na área de administração; `groups` é a nova lista de nomes de grupos, `oldGroups` o que era antes
- Pontos de chamada:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Tipo: run
- Argumentos: userId, role, adminId
- Quando: depois que um administrador concede ou revoga o papel de administrador
- Pontos de chamada:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Tipo: run
- Argumentos: userId, status, adminId
- Quando: depois que um administrador ativa ou desativa uma conta
- Pontos de chamada:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Tipo: filter
- Argumentos: data, admin
- Quando: antes de o payload completo da lista de usuários ser retornado
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Tipo: filter
- Argumentos: filters, context
- Quando: opções de filtro da lista de usuários
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Tipo: filter
- Argumentos: query, admin
- Quando: antes da consulta da lista de usuários (select / from / where / params / order / limit / offset)
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Tipo: filter
- Argumentos: rows
- Quando: antes de a lista de usuários ser retornada
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Tipo: filter
- Argumentos: sorts, context
- Quando: opções de ordenação da lista de usuários
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

