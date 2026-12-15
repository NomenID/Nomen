# Ganchos: API de conteúdo e do site

> Esta página é gerada por `code-scripts/docgen.php`; basta regenerá-la após alterar o código — edições manuais serão sobrescritas.
>
> Fonte: `docs-internal/docmeta/hooks.json` e os pontos de chamada de `Hooks::filter` / `Hooks::emit` no código

## Ganchos deste grupo

| Gancho | Tipo | Parâmetros | Momento |
|---|---|---|---|
| `activity.levels` | filter | levels | antes de as entradas do registro de atividades serem gravadas / exibidas; plugins adicionam suas próprias cores com "nome da ação => white|blue|amber|red" |
| `api.request` | filter | params | depois que os parâmetros de `/nomen-api` (`$_GET` + `$_POST`) são mesclados e filtrados por tipo, antes da validação de format / action; pode modificar parâmetros ou rotear por action |
| `api.response` | filter | data | antes de uma resposta normal de `/nomen-api` ser codificada em JSON; respostas de erro (`api.error`) não passam por aqui |
| `api.siteinfo` | filter | info, siprops, params | depois que o siteinfo de `/nomen-api` é montado |
| `app.shell.props` | filter | props, userId, page | Depois que o shell SPA da área de aplicativo monta os props completos (viewer / brand / footerHtml / csrf / locales / page); compartilhado por `/api/app/*` e pelo carregamento inicial; `page` é o array page / data da página atual. Retornar algo não nulo substitui todos os props |
| `asset.base_url` | filter | base, kind, config | quando `Assets::url()` resolve a base de um tipo de recurso; `base` é o prefixo calculado a partir de `config/assets.php` e `asset.kinds` (string vazia = caminho relativo ao site), `config` é o array de configuração carregado. Retorne non-null para substituir a base |
| `asset.deleted` | run | kind, file, context | depois que um arquivo local antigo é realmente excluído; atualmente disparado ao trocar o avatar, `context` contém user_id |
| `asset.kinds` | filter | kinds | ao ler a tabela de tipos de recursos enviados; `kinds` mapeia tipo => prefixo padrão do site (avatars / develops / recovery por padrão); plugins podem adicionar tipos ou alterar seu prefixo |
| `asset.stored` | run | kind, file, context | depois que um arquivo enviado é gravado; `file` é relativo a `/assets/<kind>/` (anexos de recuperação usam `id da solicitação/nome do arquivo`), `context` traz informações de origem (avatares têm user_id / previous; anexos têm request_id / name) |
| `asset.url` | filter | url, kind, path, context | quando uma URL de recurso enviado é gerada (avatares, ícones de aplicativo / login, anexos de recuperação de conta); `url` é a URL final já montada, `kind` é `avatars` / `develops` / `recovery`, `path` é relativo a `/assets/<kind>/`, `context` contém `base` (prefixo externo, string vazia = relativo ao site). Retorne non-null para substituir a URL final |
| `bot.action` | filter | actions | depois que a lista de ações de BotKey deste site é montada; plugins podem registrar, substituir ou remover ações |
| `bot.action.approval` | filter | needs, action, key, input | antes de decidir se uma ação precisa de aprovação; retornar true força a aprovação, false executa diretamente (ações destructive também são executadas diretamente) |
| `bot.approval.decide` | run | approval, approved | depois que um usuário aprova ou rejeita uma aprovação de BotKey |
| `bot.approval.ttl` | filter | seconds, key, scope, action | ao criar um evento de aprovação; ajusta o período de validade, o núcleo o limita a 60–3600 segundos |
| `bot.clients` | filter | clients | ao ler o mapeamento "cliente OAuth → plataforma emitível"; plugins podem adicionar seus próprios clientes sem alterar a configuração do site |
| `bot.event` | run | event | depois que um evento de BotKey é gravado; `event` é a matriz bruta (sem a chave bruta) |
| `bot.key.create` | filter | plan, user, clientId | antes de uma BotKey ser criada; `plan` contém name / platforms / expires_at / full_access, plugins podem restringi-lo ou rejeitar lançando uma exceção, e o núcleo ainda revalida após as alterações |
| `bot.key.created` | run | key, user | depois que uma BotKey é gravada no banco de dados; `key` é a linha do banco (sem a chave bruta), plugins podem notificar ou sincronizar nesta etapa |
| `bot.key.deleted` | run | key, userId | depois que uma BotKey revogada / expirada é excluída; as entradas do registro de atividades e os registros de aprovação são mantidos |
| `bot.key.revoked` | run | key | depois que uma BotKey é revogada |
| `bot.key.updated` | run | key, before, userId | depois que o nome / as plataformas / as permissões de uma BotKey são alterados; `before` é o publicRow anterior à alteração |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | ao verificar se uma chave pode operar em um recurso; tipos de recurso diferentes de sites (projects / repositories / channels) usam esta extensão |
| `bot.resources` | filter | items, audience, user, meta | quando a página de emissão monta a lista de recursos de uma plataforma; retornar uma matriz (possivelmente vazia) entrega o controle ao plugin, retornar null recorre ao provider da configuração do site |
| `bot.scopes` | filter | audiences | depois que o catálogo de audience / scope do BotKey é montado; plugins podem acrescentar scopes de sites do ecossistema, ou modificar label / risk |
| `bot.verify` | filter | result, key, client | depois que a resposta de verificação de BotKey do site de recursos é montada, antes de ser retornada; plugins podem alterar a decisão (faixas de IP, níveis de risco) |
| `brand.data` | filter | data | Depois que `Brand::all()` carrega `config/brand.php` pela primeira vez; `data` é o array completo de configuração da marca; retornar um array substitui; filtra apenas uma vez e faz cache |
| `error.page` | filter | html, code, message, id | Depois que a página de erro independente gera o HTML e antes da saída (`ErrorPage::show()` / exceção não capturada / erro fatal); `id` só existe para 5xx em modo não-debug. Retornar uma string substitui todo o HTML da página |
| `gate.check` | filter | allowed, ability, userId, context | depois que `Gate::userCan()` calcula a decisão do grupo; plugins podem alterar a decisão (por faixa de IP, por interruptor do site), retornar um booleano sobrescreve o resultado |
| `gate.groups` | filter | groups, userId | Depois que `Gate::userGroups()` lê os grupos do banco e antes de avaliar as permissões; `groups` é a lista de nomes de grupos (anônimo tem apenas `*`); plugins podem adicionar ou remover grupos conforme fontes externas (mapeamento SSO corporativo, identidade por faixa de IP etc.); retornar um array substitui; nomes de grupo inválidos são ignorados |
| `http.headers` | filter | headers, kind | antes de a resposta ser enviada; `kind` é `view` / `json` / `redirect`. Retorne uma matriz `name => value`; se um valor for ele próprio uma matriz, vários cabeçalhos com o mesmo nome são enviados. Apenas adiciona cabeçalhos, não altera o código de status |
| `login.methods` | filter | methods | quando a página de login monta os métodos de login; plugins retornam entradas para registrar seu próprio método (id / label texto pronto / entrada url / logo opcional / by nome de exibição do plugin), a página de login os renderiza como opções separadas que podem ser definidas como método padrão |
| `nomencode.cache.key` | filter | key, text, context | antes da análise de NomenCode; retorne uma chave de cache personalizada, por padrão gerada a partir da tabela de diretivas e de um hash do texto |
| `nomencode.cache.ttl` | filter | ttl, context | antes da análise de NomenCode; retorne segundos de cache, 0 significa não armazenar em cache desta vez. `context` é o contexto passado pelo chamador |
| `nomencode.directives` | filter | directives | quando a tabela de diretivas do NomenCode é montada; retorne `name => ['bare' => bool, 'strip' => bool]` ou uma lista de names; apenas diretivas registradas são analisadas |
| `nomencode.functions` | filter | functions | quando a tabela de funções do NomenCode é montada; retorne `name => callable`, plugins podem adicionar funções nativas `{name:arg|arg}` |
| `nomencode.link` | filter | url, target, context | quando um link interno nativo `{link:destino}` é resolvido; retorne uma string de URL, retornar null significa que não foi resolvido (renderizado como um link vermelho) |
| `nomencode.link.cache.key` | filter | key, target, context | chave de cache de resolução de links internos; adicione o context à chave quando ele afetar o resultado da resolução |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | cache de resolução de links internos; retorne segundos, 0 significa não armazenar em cache desta vez |
| `nomencode.parse` | filter | parsed, context | depois que a análise de NomenCode termina ou há um acerto de cache; recebe a estrutura `text` / `directives`, pode reescrever o resultado |
| `nomencode.render` | filter | html, context | depois que NomenCode renderiza para HTML, antes de ser retornado; pode modificar todo o resultado |
| `nomencode.render.cache.key` | filter | key, text, context | chave de cache de renderização de NomenCode; adicione o context à chave quando ele afetar a saída |
| `nomencode.render.cache.ttl` | filter | ttl, context | cache de renderização de NomenCode; retorne segundos, 0 significa não armazenar em cache desta vez |
| `nomencode.tags` | filter | tags | quando a tabela de tags do NomenCode é montada; retorne `name => callable`, plugins podem adicionar tags nativas `{name}...{/name}` |
| `nomencode.template` | filter | template, name, context | ao expandir `{{nome\|argumentos}}`, obtenha o corpo do template; os argumentos são o nome do template e o context, retorne uma string como fonte do corpo, retornar null significa que não existe tal template (mantenha o texto original) |
| `nomencode.template.signature` | filter | signature | depois que o corpo do template muda, invalide caches antigos de análise / renderização; retorne uma string que represente a versão atual do template |
| `pages.admin.editor.extras` | filter | html, page | abaixo do editor Markdown administrativo do plugin Pages; o valor de retorno é enviado como está, usado para adicionar fragmentos extras de formulário ao editor |
| `pages.content.before_save` | filter | data, existing, isNew | antes de o plugin Pages gravar no banco de dados; campos podem ser modificados |
| `pages.content.deleted` | run | pageId, page, userId | antes de o plugin Pages excluir |
| `pages.content.saved` | run | pageId, data, isNew, userId | depois que o plugin Pages salva |
| `permissions.changed` | run | event, context | Depois que alterações de regras de permissão / aplicação de papéis / grupos personalizados / vínculo de grupos de usuários são persistidas; `event` é `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, e `context` traz os campos correspondentes group, ability, allowed, label, user_id, actor_id etc.; plugins podem usar isso para limpar caches ou sincronizar sistemas externos |
| `plugin.disabled` | run | slug, manifest | depois que o plugin é desativado e a lista de habilitados é gravada de volta; dados e configurações ainda estão lá |
| `plugin.enabled` | run | slug, manifest, firstTime | depois que o plugin é habilitado e a lista de habilitados é gravada de volta; `firstTime` indica se é a primeira instalação |
| `plugin.installed` | run | slug, manifest | depois que um plugin é habilitado pela primeira vez e o callback de install termina (`plugins enable`; não em toda requisição) |
| `plugin.settings.saved` | run | slug, changed, before | depois que as configurações do plugin são gravadas com sucesso; `changed` contém apenas as chaves que realmente mudaram, `before` é o valor completo antes de salvar |
| `plugin.uninstalled` | run | slug, purge | depois que o plugin é desinstalado; `purge` true significa que o arquivo de configuração do site para ele foi excluído |
| `plugin.upgraded` | run | slug, from, to, manifest | depois que a versão do plugin muda e as migrações mais o callback de upgrade terminam (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | antes de um administrador executar uma ação ao revisar um ticket de recuperação (aprovar / rejeitar / reenviar link); `context` tem action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | antes de a solicitação de recuperação ser gravada no banco de dados e as notificações serem enviadas; `context` tem user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block retorna à página de solicitação e mantém o conteúdo preenchido |
| `response.html` | filter | html, layout | depois que o layout da página renderiza e `Url::filterHtml` executa, antes da saída; adequado para processamento de página inteira, como injetar scripts de análise ou reescrever links do site inteiro |
| `response.json` | filter | data, status, context | `Response::json()` antes de codificar e emitir; todas as APIs JSON que passam por Response (incluindo /api/app/*, APIs do painel, respostas de upload, códigos de verificação) passam por aqui. `context` é method / path / ajax; retornar algo não nulo substitui os dados da resposta; o código de status não é alterado aqui |
| `response.minify` | filter | enabled, layout | antes de o HTML da página ser enviado; retornar false pula a minificação de espaços em branco e indentação entre tags; conteúdo dentro de `pre` / `textarea` / `script` / `style` não é afetado |
| `response.redirect` | filter | url, status, context | `Response::redirect()` antes de enviar o cabeçalho Location; `url` já passou por `Url::to()`, e `context` é method / path / ajax. Retornar uma string não vazia substitui o endereço final de redirecionamento |
| `robots.txt` | filter | body | antes de `/robots.txt` ser enviado; retorne o corpo completo |
| `schedule.budget` | filter | budget | quando `schedule run` inicia; retorne os segundos que este heartbeat pode levar, com um limite inferior de 5 segundos |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | depois que `Schedule::soon()` grava uma tarefa na tabela de fila; `rowId` é o id da linha da fila |
| `schedule.handlers` | filter | handlers | antes de executar tarefas de fila únicas; retorne `id => callable(payload)`, apenas tarefas registradas podem ser agendadas para o próximo minuto com `Schedule::soon()` |
| `schedule.run.after` | run | lines | quando `schedule run` termina; `lines` são as linhas de log a imprimir nesta execução |
| `schedule.run.before` | run | budget | quando `schedule run` inicia, antes de executar qualquer tarefa; `budget` é o orçamento de tempo desta execução |
| `schedule.task.after` | run | id, source, status, error, seconds | depois que uma tarefa normal ou de fila é executada; `status` é `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | antes de uma tarefa normal ou de fila ser executada; `source` é `task` / `queue`, retornar false pula esta tarefa |
| `schedule.tasks` | filter | tasks | quando a lista de tarefas agendadas é montada (`schedule run`, página administrativa de configurações); retorne entradas registrando as tarefas próprias do plugin, ids usam `slug.name`, intervalos são escritos como `every` (segundos) ou `daily_at` (HH:MM), `run` é o callback |
| `site.settings.get` | filter | value, key, default | Quando `Settings::get()` lê uma configuração individual do site; `value` é o valor do banco ou o padrão, `key` é o nome da configuração e `default` é o padrão passado; retornar algo não nulo substitui o resultado |
| `sitemap.xml` | filter | xml | antes de `/sitemap.xml` ser enviado; retorne o XML completo |
| `sudo.commands` | filter | commands, actorId | quando a tabela de comandos do terminal sudo é montada (terminal administrativo, `php bin/nomen sudo`); retorne "nome do comando => entrada" para adicionar seus próprios comandos, o `run` da entrada é `(Commander $shell, array $args, array $flags)`, `actorId` é a conta atual |
| `update.completed` | run | from, to, info | na primeira requisição normal do site após uma atualização automática bem-sucedida (plugins iniciaram com o novo código); não é acionado dentro do processo de atualização, dispara uma vez por atualização |
| `update.preflight` | filter | reason, offer, current | antes de a atualização automática sobrescrever arquivos após baixar e verificar o pacote; retornar uma string não vazia aborta esta atualização (neste ponto os plugins ainda executam o código antigo e os arquivos e o banco de dados estão intactos, então abortar é seguro) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Antes de a validação de upload verificar o MIME real (avatar kind=avatars, ícones de aplicativos / login kind=develops, anexos de recuperação kind=recovery); retorne um array de tipos MIME permitidos; array vazio ou não-array usa o padrão |
| `upload.max_bytes` | filter | bytes, kind, context | Antes de validar o limite de tamanho do arquivo enviado; `bytes` é o limite padrão / configurado (avatar e ícones 2MB; anexos de recuperação leem `config/recovery.php`); retorne um inteiro positivo para sobrescrever; 0 ou não numérico usa o padrão |
| `view.data` | filter | data, template, layout | Antes de `Response::view()` renderizar o modelo; `data` é o array de variáveis do modelo, que pode ser adicionado, removido ou alterado; se o valor retornado não for um array, renderiza com os dados originais |

## Pontos de chamada

### activity.levels

- Tipo: filter
- Parâmetros: levels
- Momento: antes de as entradas do registro de atividades serem gravadas / exibidas; plugins adicionam suas próprias cores com "nome da ação => white|blue|amber|red"
- Pontos de chamada:
  - `src/ActivityLog.php` (filter)

### api.request

- Tipo: filter
- Parâmetros: params
- Momento: depois que os parâmetros de `/nomen-api` (`$_GET` + `$_POST`) são mesclados e filtrados por tipo, antes da validação de format / action; pode modificar parâmetros ou rotear por action
- Pontos de chamada:
  - `src/Api.php` (filter)

### api.response

- Tipo: filter
- Parâmetros: data
- Momento: antes de uma resposta normal de `/nomen-api` ser codificada em JSON; respostas de erro (`api.error`) não passam por aqui
- Pontos de chamada:
  - `src/Api.php` (filter)

### api.siteinfo

- Tipo: filter
- Parâmetros: info, siprops, params
- Momento: depois que o siteinfo de `/nomen-api` é montado
- Pontos de chamada:
  - `src/Api/Core.php` (filter)

### app.shell.props

- Tipo: filter
- Parâmetros: props, userId, page
- Momento: Depois que o shell SPA da área de aplicativo monta os props completos (viewer / brand / footerHtml / csrf / locales / page); compartilhado por `/api/app/*` e pelo carregamento inicial; `page` é o array page / data da página atual. Retornar algo não nulo substitui todos os props
- Pontos de chamada:
  - `src/AppData.php` (filter)

### asset.base_url

- Tipo: filter
- Parâmetros: base, kind, config
- Momento: quando `Assets::url()` resolve a base de um tipo de recurso; `base` é o prefixo calculado a partir de `config/assets.php` e `asset.kinds` (string vazia = caminho relativo ao site), `config` é o array de configuração carregado. Retorne non-null para substituir a base
- Pontos de chamada:
  - `src/Assets.php` (filter)

### asset.deleted

- Tipo: run
- Parâmetros: kind, file, context
- Momento: depois que um arquivo local antigo é realmente excluído; atualmente disparado ao trocar o avatar, `context` contém user_id
- Pontos de chamada:
  - `src/Assets.php` (run)

### asset.kinds

- Tipo: filter
- Parâmetros: kinds
- Momento: ao ler a tabela de tipos de recursos enviados; `kinds` mapeia tipo => prefixo padrão do site (avatars / develops / recovery por padrão); plugins podem adicionar tipos ou alterar seu prefixo
- Pontos de chamada:
  - `src/Assets.php` (filter)

### asset.stored

- Tipo: run
- Parâmetros: kind, file, context
- Momento: depois que um arquivo enviado é gravado; `file` é relativo a `/assets/<kind>/` (anexos de recuperação usam `id da solicitação/nome do arquivo`), `context` traz informações de origem (avatares têm user_id / previous; anexos têm request_id / name)
- Pontos de chamada:
  - `src/Assets.php` (run)

### asset.url

- Tipo: filter
- Parâmetros: url, kind, path, context
- Momento: quando uma URL de recurso enviado é gerada (avatares, ícones de aplicativo / login, anexos de recuperação de conta); `url` é a URL final já montada, `kind` é `avatars` / `develops` / `recovery`, `path` é relativo a `/assets/<kind>/`, `context` contém `base` (prefixo externo, string vazia = relativo ao site). Retorne non-null para substituir a URL final
- Pontos de chamada:
  - `src/Assets.php` (filter)

### bot.action

- Tipo: filter
- Parâmetros: actions
- Momento: depois que a lista de ações de BotKey deste site é montada; plugins podem registrar, substituir ou remover ações
- Pontos de chamada:
  - `src/BotActions.php` (filter)

### bot.action.approval

- Tipo: filter
- Parâmetros: needs, action, key, input
- Momento: antes de decidir se uma ação precisa de aprovação; retornar true força a aprovação, false executa diretamente (ações destructive também são executadas diretamente)
- Pontos de chamada:
  - `src/BotActions.php` (filter, 2 locais)

### bot.approval.decide

- Tipo: run
- Parâmetros: approval, approved
- Momento: depois que um usuário aprova ou rejeita uma aprovação de BotKey
- Pontos de chamada:
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- Tipo: filter
- Parâmetros: seconds, key, scope, action
- Momento: ao criar um evento de aprovação; ajusta o período de validade, o núcleo o limita a 60–3600 segundos
- Pontos de chamada:
  - `src/BotApprovals.php` (filter)

### bot.clients

- Tipo: filter
- Parâmetros: clients
- Momento: ao ler o mapeamento "cliente OAuth → plataforma emitível"; plugins podem adicionar seus próprios clientes sem alterar a configuração do site
- Pontos de chamada:
  - `src/BotScopes.php` (filter)

### bot.event

- Tipo: run
- Parâmetros: event
- Momento: depois que um evento de BotKey é gravado; `event` é a matriz bruta (sem a chave bruta)
- Pontos de chamada:
  - `src/BotEvents.php` (run)

### bot.key.create

- Tipo: filter
- Parâmetros: plan, user, clientId
- Momento: antes de uma BotKey ser criada; `plan` contém name / platforms / expires_at / full_access, plugins podem restringi-lo ou rejeitar lançando uma exceção, e o núcleo ainda revalida após as alterações
- Pontos de chamada:
  - `src/BotKeys.php` (filter)

### bot.key.created

- Tipo: run
- Parâmetros: key, user
- Momento: depois que uma BotKey é gravada no banco de dados; `key` é a linha do banco (sem a chave bruta), plugins podem notificar ou sincronizar nesta etapa
- Pontos de chamada:
  - `src/BotKeys.php` (run)

### bot.key.deleted

- Tipo: run
- Parâmetros: key, userId
- Momento: depois que uma BotKey revogada / expirada é excluída; as entradas do registro de atividades e os registros de aprovação são mantidos
- Pontos de chamada:
  - `src/BotKeys.php` (run)

### bot.key.revoked

- Tipo: run
- Parâmetros: key
- Momento: depois que uma BotKey é revogada
- Pontos de chamada:
  - `src/BotKeys.php` (run)

### bot.key.updated

- Tipo: run
- Parâmetros: key, before, userId
- Momento: depois que o nome / as plataformas / as permissões de uma BotKey são alterados; `before` é o publicRow anterior à alteração
- Pontos de chamada:
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- Tipo: filter
- Parâmetros: allowed, key, resource, audience
- Momento: ao verificar se uma chave pode operar em um recurso; tipos de recurso diferentes de sites (projects / repositories / channels) usam esta extensão
- Pontos de chamada:
  - `src/BotScopes.php` (filter)

### bot.resources

- Tipo: filter
- Parâmetros: items, audience, user, meta
- Momento: quando a página de emissão monta a lista de recursos de uma plataforma; retornar uma matriz (possivelmente vazia) entrega o controle ao plugin, retornar null recorre ao provider da configuração do site
- Pontos de chamada:
  - `src/BotScopes.php` (filter)

### bot.scopes

- Tipo: filter
- Parâmetros: audiences
- Momento: depois que o catálogo de audience / scope do BotKey é montado; plugins podem acrescentar scopes de sites do ecossistema, ou modificar label / risk
- Pontos de chamada:
  - `src/BotScopes.php` (filter)

### bot.verify

- Tipo: filter
- Parâmetros: result, key, client
- Momento: depois que a resposta de verificação de BotKey do site de recursos é montada, antes de ser retornada; plugins podem alterar a decisão (faixas de IP, níveis de risco)
- Pontos de chamada:
  - `controllers/BotApiController.php` (filter)

### brand.data

- Tipo: filter
- Parâmetros: data
- Momento: Depois que `Brand::all()` carrega `config/brand.php` pela primeira vez; `data` é o array completo de configuração da marca; retornar um array substitui; filtra apenas uma vez e faz cache
- Pontos de chamada:
  - `src/Brand.php` (filter)

### error.page

- Tipo: filter
- Parâmetros: html, code, message, id
- Momento: Depois que a página de erro independente gera o HTML e antes da saída (`ErrorPage::show()` / exceção não capturada / erro fatal); `id` só existe para 5xx em modo não-debug. Retornar uma string substitui todo o HTML da página
- Pontos de chamada:
  - `src/ErrorPage.php` (filter)

### gate.check

- Tipo: filter
- Parâmetros: allowed, ability, userId, context
- Momento: depois que `Gate::userCan()` calcula a decisão do grupo; plugins podem alterar a decisão (por faixa de IP, por interruptor do site), retornar um booleano sobrescreve o resultado
- Pontos de chamada:
  - `src/Gate.php` (filter)

### gate.groups

- Tipo: filter
- Parâmetros: groups, userId
- Momento: Depois que `Gate::userGroups()` lê os grupos do banco e antes de avaliar as permissões; `groups` é a lista de nomes de grupos (anônimo tem apenas `*`); plugins podem adicionar ou remover grupos conforme fontes externas (mapeamento SSO corporativo, identidade por faixa de IP etc.); retornar um array substitui; nomes de grupo inválidos são ignorados
- Pontos de chamada:
  - `src/Gate.php` (filter)

### http.headers

- Tipo: filter
- Parâmetros: headers, kind
- Momento: antes de a resposta ser enviada; `kind` é `view` / `json` / `redirect`. Retorne uma matriz `name => value`; se um valor for ele próprio uma matriz, vários cabeçalhos com o mesmo nome são enviados. Apenas adiciona cabeçalhos, não altera o código de status
- Pontos de chamada:
  - `src/Response.php` (filter)

### login.methods

- Tipo: filter
- Parâmetros: methods
- Momento: quando a página de login monta os métodos de login; plugins retornam entradas para registrar seu próprio método (id / label texto pronto / entrada url / logo opcional / by nome de exibição do plugin), a página de login os renderiza como opções separadas que podem ser definidas como método padrão
- Pontos de chamada:
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- Tipo: filter
- Parâmetros: key, text, context
- Momento: antes da análise de NomenCode; retorne uma chave de cache personalizada, por padrão gerada a partir da tabela de diretivas e de um hash do texto
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- Tipo: filter
- Parâmetros: ttl, context
- Momento: antes da análise de NomenCode; retorne segundos de cache, 0 significa não armazenar em cache desta vez. `context` é o contexto passado pelo chamador
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### nomencode.directives

- Tipo: filter
- Parâmetros: directives
- Momento: quando a tabela de diretivas do NomenCode é montada; retorne `name => ['bare' => bool, 'strip' => bool]` ou uma lista de names; apenas diretivas registradas são analisadas
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### nomencode.functions

- Tipo: filter
- Parâmetros: functions
- Momento: quando a tabela de funções do NomenCode é montada; retorne `name => callable`, plugins podem adicionar funções nativas `{name:arg|arg}`
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### nomencode.link

- Tipo: filter
- Parâmetros: url, target, context
- Momento: quando um link interno nativo `{link:destino}` é resolvido; retorne uma string de URL, retornar null significa que não foi resolvido (renderizado como um link vermelho)
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- Tipo: filter
- Parâmetros: key, target, context
- Momento: chave de cache de resolução de links internos; adicione o context à chave quando ele afetar o resultado da resolução
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- Tipo: filter
- Parâmetros: ttl, target, context
- Momento: cache de resolução de links internos; retorne segundos, 0 significa não armazenar em cache desta vez
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### nomencode.parse

- Tipo: filter
- Parâmetros: parsed, context
- Momento: depois que a análise de NomenCode termina ou há um acerto de cache; recebe a estrutura `text` / `directives`, pode reescrever o resultado
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### nomencode.render

- Tipo: filter
- Parâmetros: html, context
- Momento: depois que NomenCode renderiza para HTML, antes de ser retornado; pode modificar todo o resultado
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- Tipo: filter
- Parâmetros: key, text, context
- Momento: chave de cache de renderização de NomenCode; adicione o context à chave quando ele afetar a saída
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- Tipo: filter
- Parâmetros: ttl, context
- Momento: cache de renderização de NomenCode; retorne segundos, 0 significa não armazenar em cache desta vez
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### nomencode.tags

- Tipo: filter
- Parâmetros: tags
- Momento: quando a tabela de tags do NomenCode é montada; retorne `name => callable`, plugins podem adicionar tags nativas `{name}...{/name}`
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### nomencode.template

- Tipo: filter
- Parâmetros: template, name, context
- Momento: ao expandir `{{nome\|argumentos}}`, obtenha o corpo do template; os argumentos são o nome do template e o context, retorne uma string como fonte do corpo, retornar null significa que não existe tal template (mantenha o texto original)
- Pontos de chamada:
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- Tipo: filter
- Parâmetros: signature
- Momento: depois que o corpo do template muda, invalide caches antigos de análise / renderização; retorne uma string que represente a versão atual do template
- Pontos de chamada:
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- Tipo: filter
- Parâmetros: html, page
- Momento: abaixo do editor Markdown administrativo do plugin Pages; o valor de retorno é enviado como está, usado para adicionar fragmentos extras de formulário ao editor
- Nota: um hook do próprio plugin Pages; o núcleo não o aciona. Sem Pages habilitado, este hook não existe.
- Pontos de chamada: acionado do lado do plugin Pages; o código-fonte fica no repositório do próprio plugin

### pages.content.before_save

- Tipo: filter
- Parâmetros: data, existing, isNew
- Momento: antes de o plugin Pages gravar no banco de dados; campos podem ser modificados
- Pontos de chamada: acionado do lado do plugin Pages; o código-fonte fica no repositório do próprio plugin

### pages.content.deleted

- Tipo: run
- Parâmetros: pageId, page, userId
- Momento: antes de o plugin Pages excluir
- Pontos de chamada: acionado do lado do plugin Pages; o código-fonte fica no repositório do próprio plugin

### pages.content.saved

- Tipo: run
- Parâmetros: pageId, data, isNew, userId
- Momento: depois que o plugin Pages salva
- Pontos de chamada: acionado do lado do plugin Pages; o código-fonte fica no repositório do próprio plugin

### permissions.changed

- Tipo: run
- Parâmetros: event, context
- Momento: Depois que alterações de regras de permissão / aplicação de papéis / grupos personalizados / vínculo de grupos de usuários são persistidas; `event` é `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, e `context` traz os campos correspondentes group, ability, allowed, label, user_id, actor_id etc.; plugins podem usar isso para limpar caches ou sincronizar sistemas externos
- Pontos de chamada:
  - `src/Permissions.php` (run, 8 pontos)

### plugin.disabled

- Tipo: run
- Parâmetros: slug, manifest
- Momento: depois que o plugin é desativado e a lista de habilitados é gravada de volta; dados e configurações ainda estão lá
- Pontos de chamada:
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- Tipo: run
- Parâmetros: slug, manifest, firstTime
- Momento: depois que o plugin é habilitado e a lista de habilitados é gravada de volta; `firstTime` indica se é a primeira instalação
- Pontos de chamada:
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- Tipo: run
- Parâmetros: slug, manifest
- Momento: depois que um plugin é habilitado pela primeira vez e o callback de install termina (`plugins enable`; não em toda requisição)
- Pontos de chamada:
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- Tipo: run
- Parâmetros: slug, changed, before
- Momento: depois que as configurações do plugin são gravadas com sucesso; `changed` contém apenas as chaves que realmente mudaram, `before` é o valor completo antes de salvar
- Pontos de chamada:
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- Tipo: run
- Parâmetros: slug, purge
- Momento: depois que o plugin é desinstalado; `purge` true significa que o arquivo de configuração do site para ele foi excluído
- Pontos de chamada:
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- Tipo: run
- Parâmetros: slug, from, to, manifest
- Momento: depois que a versão do plugin muda e as migrações mais o callback de upgrade terminam (`plugins upgrade`)
- Pontos de chamada:
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- Tipo: filter
- Parâmetros: screen, context
- Momento: antes de um administrador executar uma ação ao revisar um ticket de recuperação (aprovar / rejeitar / reenviar link); `context` tem action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- Pontos de chamada:
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- Tipo: filter
- Parâmetros: screen, context
- Momento: antes de a solicitação de recuperação ser gravada no banco de dados e as notificações serem enviadas; `context` tem user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block retorna à página de solicitação e mantém o conteúdo preenchido
- Pontos de chamada:
  - `controllers/RecoveryController.php` (filter)

### response.html

- Tipo: filter
- Parâmetros: html, layout
- Momento: depois que o layout da página renderiza e `Url::filterHtml` executa, antes da saída; adequado para processamento de página inteira, como injetar scripts de análise ou reescrever links do site inteiro
- Pontos de chamada:
  - `src/Response.php` (filter)

### response.json

- Tipo: filter
- Parâmetros: data, status, context
- Momento: `Response::json()` antes de codificar e emitir; todas as APIs JSON que passam por Response (incluindo /api/app/*, APIs do painel, respostas de upload, códigos de verificação) passam por aqui. `context` é method / path / ajax; retornar algo não nulo substitui os dados da resposta; o código de status não é alterado aqui
- Pontos de chamada:
  - `src/Response.php` (filter)

### response.minify

- Tipo: filter
- Parâmetros: enabled, layout
- Momento: antes de o HTML da página ser enviado; retornar false pula a minificação de espaços em branco e indentação entre tags; conteúdo dentro de `pre` / `textarea` / `script` / `style` não é afetado
- Pontos de chamada:
  - `src/Response.php` (filter)

### response.redirect

- Tipo: filter
- Parâmetros: url, status, context
- Momento: `Response::redirect()` antes de enviar o cabeçalho Location; `url` já passou por `Url::to()`, e `context` é method / path / ajax. Retornar uma string não vazia substitui o endereço final de redirecionamento
- Pontos de chamada:
  - `src/Response.php` (filter)

### robots.txt

- Tipo: filter
- Parâmetros: body
- Momento: antes de `/robots.txt` ser enviado; retorne o corpo completo
- Pontos de chamada:
  - `public/index.php` (filter)

### schedule.budget

- Tipo: filter
- Parâmetros: budget
- Momento: quando `schedule run` inicia; retorne os segundos que este heartbeat pode levar, com um limite inferior de 5 segundos
- Pontos de chamada:
  - `src/Schedule.php` (filter)

### schedule.enqueued

- Tipo: run
- Parâmetros: id, payload, dueAt, rowId
- Momento: depois que `Schedule::soon()` grava uma tarefa na tabela de fila; `rowId` é o id da linha da fila
- Pontos de chamada:
  - `src/Schedule.php` (run)

### schedule.handlers

- Tipo: filter
- Parâmetros: handlers
- Momento: antes de executar tarefas de fila únicas; retorne `id => callable(payload)`, apenas tarefas registradas podem ser agendadas para o próximo minuto com `Schedule::soon()`
- Pontos de chamada:
  - `src/Schedule.php` (filter)

### schedule.run.after

- Tipo: run
- Parâmetros: lines
- Momento: quando `schedule run` termina; `lines` são as linhas de log a imprimir nesta execução
- Pontos de chamada:
  - `src/Schedule.php` (run)

### schedule.run.before

- Tipo: run
- Parâmetros: budget
- Momento: quando `schedule run` inicia, antes de executar qualquer tarefa; `budget` é o orçamento de tempo desta execução
- Pontos de chamada:
  - `src/Schedule.php` (run)

### schedule.task.after

- Tipo: run
- Parâmetros: id, source, status, error, seconds
- Momento: depois que uma tarefa normal ou de fila é executada; `status` é `ok` / `skipped` / `error`
- Pontos de chamada:
  - `src/Schedule.php` (run, 2 locais)

### schedule.task.before

- Tipo: run
- Parâmetros: id, source, payload
- Momento: antes de uma tarefa normal ou de fila ser executada; `source` é `task` / `queue`, retornar false pula esta tarefa
- Pontos de chamada:
  - `src/Schedule.php` (run, 2 locais)

### schedule.tasks

- Tipo: filter
- Parâmetros: tasks
- Momento: quando a lista de tarefas agendadas é montada (`schedule run`, página administrativa de configurações); retorne entradas registrando as tarefas próprias do plugin, ids usam `slug.name`, intervalos são escritos como `every` (segundos) ou `daily_at` (HH:MM), `run` é o callback
- Pontos de chamada:
  - `src/Schedule.php` (filter)

### site.settings.get

- Tipo: filter
- Parâmetros: value, key, default
- Momento: Quando `Settings::get()` lê uma configuração individual do site; `value` é o valor do banco ou o padrão, `key` é o nome da configuração e `default` é o padrão passado; retornar algo não nulo substitui o resultado
- Pontos de chamada:
  - `src/Settings.php` (filter)

### sitemap.xml

- Tipo: filter
- Parâmetros: xml
- Momento: antes de `/sitemap.xml` ser enviado; retorne o XML completo
- Pontos de chamada:
  - `public/index.php` (filter)

### sudo.commands

- Tipo: filter
- Parâmetros: commands, actorId
- Momento: quando a tabela de comandos do terminal sudo é montada (terminal administrativo, `php bin/nomen sudo`); retorne "nome do comando => entrada" para adicionar seus próprios comandos, o `run` da entrada é `(Commander $shell, array $args, array $flags)`, `actorId` é a conta atual
- Pontos de chamada:
  - `src/Sudo/Commands.php` (filter)

### update.completed

- Tipo: run
- Parâmetros: from, to, info
- Momento: na primeira requisição normal do site após uma atualização automática bem-sucedida (plugins iniciaram com o novo código); não é acionado dentro do processo de atualização, dispara uma vez por atualização
- Pontos de chamada:
  - `src/AutoUpdate.php` (run)

### update.preflight

- Tipo: filter
- Parâmetros: reason, offer, current
- Momento: antes de a atualização automática sobrescrever arquivos após baixar e verificar o pacote; retornar uma string não vazia aborta esta atualização (neste ponto os plugins ainda executam o código antigo e os arquivos e o banco de dados estão intactos, então abortar é seguro)
- Pontos de chamada:
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- Tipo: filter
- Parâmetros: mimes, kind, context
- Momento: Antes de a validação de upload verificar o MIME real (avatar kind=avatars, ícones de aplicativos / login kind=develops, anexos de recuperação kind=recovery); retorne um array de tipos MIME permitidos; array vazio ou não-array usa o padrão
- Pontos de chamada:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- Tipo: filter
- Parâmetros: bytes, kind, context
- Momento: Antes de validar o limite de tamanho do arquivo enviado; `bytes` é o limite padrão / configurado (avatar e ícones 2MB; anexos de recuperação leem `config/recovery.php`); retorne um inteiro positivo para sobrescrever; 0 ou não numérico usa o padrão
- Pontos de chamada:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- Tipo: filter
- Parâmetros: data, template, layout
- Momento: Antes de `Response::view()` renderizar o modelo; `data` é o array de variáveis do modelo, que pode ser adicionado, removido ou alterado; se o valor retornado não for um array, renderiza com os dados originais
- Pontos de chamada:
  - `src/Response.php` (filter)
