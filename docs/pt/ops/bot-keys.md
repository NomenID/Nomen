<h1>Chaves de bot</h1>

Chaves restritas para scripts, trabalhos de CI ou ferramentas de IA. As chaves são emitidas apenas neste site; quando um site de recursos recebe uma chave, ele a verifica aqui. Este site não executa as operações reais em nome do site de recursos.

Este é um recurso opcional, desativado por padrão. Como ativá-lo: adicione `'botkeys' => true` em `features` dentro de `config/installed.php`, ou defina `FEATURE_BOTKEYS=1`. Sites recém-instalados podem marcá-lo na etapa «Extensões» do assistente de instalação.

## Chaves

- Formato: `clbk_` mais uma string aleatória de 43 caracteres; exibida apenas uma vez na criação, e apenas o hash SHA-256 é armazenado no banco de dados.
- Cada chave pertence a um usuário e pode cobrir várias plataformas ao mesmo tempo (este site / sites do ecossistema); cada plataforma carrega seu próprio conjunto de scopes e uma lista de recursos permitidos opcional.
- A validade é fixada na emissão e depois só pode ser consultada: por dias (padrão 30, opções 1 / 7 / 30 / 90), com uma data de término específica, ou sem expiração (essa opção desaparece quando a configuração do site `ttl.allow_never` está desativada). O limite máximo padrão é 90 dias; `ttl.max_days` pode ser elevado até 365.
- Chaves expiradas são revogadas automaticamente: o agendador (scheduler) marca a cada hora as chaves que passaram da expiração como `expired`; o endpoint de verificação já rejeita chaves expiradas, então este passo apenas mantém o status da lista correto.
- Após a emissão, podem ser alterados o nome, as plataformas, as permissões, a lista de recursos permitidos e o interruptor «Acesso total»; chaves já revogadas ou expiradas só podem ter o nome alterado.
- O acesso total é um interruptor próprio de cada chave: quando ativado, as operações de gravação dentro do escopo da chave são executadas diretamente, sem aprovação por operação (também ações destrutivas). Tanto na emissão quanto na edição é preciso ler um aviso de risco de 5 segundos; a contagem regressiva só existe no frontend.
- A revogação entra em vigor imediatamente. Após a revogação ou expiração, você pode «excluir» a chave na página — apenas a linha da chave é excluída; o registro de atividades e os registros de aprovações permanecem.
- Ponto de entrada: **Configurações → Bot keys** (`/settings/bot`). `/bot` redireciona para o novo endereço; a página de aprovações continua em `/bot/approvals/{uid}`.

As páginas web de emissão e gerenciamento de chaves exigem `features.botkeys` ativado; para um aplicativo OAuth emitir chaves aos usuários, `bot.keys` deve ser registrado nos scopes do cliente do aplicativo e mapeado para o audience correspondente em `clients` de `config/botkeys.php` (os plugins também podem se registrar pelo hook `bot.clients` — veja «Pontos de extensão» abaixo). Chaves emitidas por um aplicativo só podem permanecer na plataforma desse próprio aplicativo, e os usuários também não podem movê-las para outra plataforma pela página.

`bot.keys` é listado na página de autorização como **de alto risco**: não marcado por padrão, e marcá-lo exige mais uma confirmação antes do envio. Os níveis de risco estão em [OpenID Connect](oidc.nomen), na seção «Scopes e risco». Em sites com o plugin de login rápido, os aplicativos de primeira parte pulam toda a página de confirmação, então o usuário nunca vê este aviso.

## Como os usuários usam

Abra **Configurações → Bot keys**, digite um nome, marque as plataformas, escolha em cada plataforma as permissões por «recurso → nível» (nenhuma / leitura / gravação, gravação inclui leitura), marque a lista de sites permitidos se necessário e, por fim, escolha a validade. Para que as operações de gravação desta chave fiquem isentas de aprovação, ative «Permitir acesso total» e confirme após ler o aviso de 5 segundos. A chave é exibida apenas uma vez.

Abaixo da tabela de permissões de cada plataforma há uma linha fixa, «Conteúdo criado por este BotKey», sempre marcada e impossível de desmarcar. Ela apenas amplia os recursos que esta chave pode alcançar, sem conceder permissões extras: se apenas leitura for selecionada, até o que você mesmo cria é somente leitura; com permissão de gravação, o que você mesmo cria não é restrito pela lista de sites permitidos.

A lista mostra de cada chave o status (ativa / expirada / revogada), as plataformas, um resumo de permissões, o tempo de criação, o tempo de expiração e o último tempo de uso. Chaves ativas podem ser editadas ou revogadas; expiradas e revogadas podem ser excluídas.

Por padrão, as chamadas de gravação de um bot não são executadas diretamente: ele recebe `202` e um endereço de aprovação, o usuário analisa o resumo em `/bot/approvals/{uid}` e aprova, então o servidor executa a entrada armazenada e o bot consulta o resultado. Com acesso total na chave, este passo é pulado.

As aprovações exigem que a pessoa confirme quem é: com 2FA ativado, ela deve ter se verificado nos últimos 10 minutos; sem ele, deve ter feito login novamente nos últimos 10 minutos.

## Scopes de exemplo deste site

O núcleo fornece apenas um conjunto de «operações deste site» — nenhum negócio de sites terceiros:

| Scope | Grupo de recursos | Nível | O que pode fazer |
| --- | --- | --- | --- |
| `site.authorizations.read` | Aplicativos autorizados | Leitura | Listar os aplicativos que o usuário atual autorizou |
| `site.authorizations.revoke` | Aplicativos autorizados | Gravação | Revogar a autorização e os tokens de um aplicativo |
| `site.apps.read` | Aplicativos de desenvolvedor | Leitura | Listar os aplicativos de plataforma aberta que você possui |
| `site.apps.write` | Aplicativos de desenvolvedor | Gravação | Criar / modificar / excluir aplicativos de plataforma aberta que você possui |

Toda gravação passa por aprovação: o bot chama `POST /bot-api/v1/actions`, recebe `202` e um endereço de aprovação; após a aprovação do usuário, o servidor executa a entrada armazenada e o bot consulta `GET /bot-api/v1/operations/{uid}`.

Aplicativos de plataforma aberta criados por uma chave registram o uid da chave em `oauth_clients.created_by_bot_key`; na resposta de `apps.list`, `owned_by_key` marca quais foram criados por esta mesma chave.

## Pontos de extensão

O núcleo deixa hooks para todas as quatro coisas — plataformas, permissões, recursos, aprovações —, então os plugins não precisam tocar no código do núcleo:

| Hook | Tipo | Finalidade |
| --- | --- | --- |
| `bot.scopes` | filter | Adicionar audiences / scopes para plataformas do ecossistema, ou alterar label / risk / group |
| `bot.clients` | filter | Adicionar mapeamentos «cliente OAuth → plataforma emissível» sem tocar na configuração do site |
| `bot.resources` | filter | Assumir a lista de recursos de uma plataforma; apenas um retorno `null` cai no provider da configuração |
| `bot.resource.allowed` | filter | Validar tipos de recurso diferentes de `sites` (projetos / repositórios / canais) |
| `bot.key.create` | filter | Examinar / modificar o `plan` antes da criação (nome, plataformas, validade, `full_access`), ou lançar uma exceção para recusar |
| `bot.action` | filter | Registrar, substituir ou remover operações deste site |
| `bot.action.approval` | filter | Decidir se uma operação precisa de aprovação desta vez |
| `bot.approval.ttl` | filter | Ajustar a validade da aprovação (60–3600 segundos) |
| `bot.verify` | filter | Mudar o veredito antes de a resposta de verificação voltar ao site de recursos |

Algumas convenções:

- **Listas de recursos**: o valor inicial de `bot.resources` é `null`. Um plugin que retorna um array assume a lista (um array vazio significa que a plataforma não tem recursos selecionáveis e o provider não será consultado); apenas um retorno `null` cai no `provider` de `config/botkeys.php`. Uma nova plataforma de plugin só precisa de `resources.label` em `bot.scopes` para a página de emissão renderizar esse bloco.
- **Recursos não-sites**: `bot.resource.allowed` recebe o booleano calculado pelo núcleo e pode permitir ou negar. O site de recursos ainda passa apenas uma string `resource` ao chamar `/bot-api/verify`; como interpretá-la é acordado entre o plugin e o site de recursos.
- **Verificações antes da criação**: o `plan` retornado por `bot.key.create` é revalidado pelo núcleo — um plugin não pode usá-lo para adicionar scopes inexistentes, anexar outras plataformas a um cliente ou estender a validade além do limite do site.
- **Política de aprovação**: o 6º argumento de `BotActions::register()` pode ser `'always'` / `'never'` / um callback. Por padrão, segue o risco (leituras executadas diretamente; gravações e ações destrutivas precisam de aprovação). `bot.action.approval` é a última barreira — retornar `false` faz até ações destrutivas executarem diretamente, então pense antes de conectá-lo.
- **Acesso total**: com `full_access` na chave, a aprovação padrão é totalmente pulada (destrutivas inclusive); um plugin ainda pode retornar `true` de `bot.action.approval` para enviar uma operação de volta à aprovação. Este interruptor não amplia os scopes da chave — apenas para de perguntar a uma pessoa a cada vez.
- **Retenção de eventos**: o agendador limpa `bot_events` a cada hora conforme `events.retention_days` (padrão 90 dias; `0` significa nunca limpar).

## Configuração para sites de recursos

Um arquivo privado do site, `config/botkeys.php` (não sobrescrito por atualizações):

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- As chaves de `scopes` são os scopes que o site de recursos reconhece; o site de recursos mantém um catálogo correspondente, e ambas as partes se baseiam na resposta de `/bot-api/scopes?audience=...` deste site.
- `group` / `level` são opcionais: se escritos, fundem-se em uma linha da tabela de permissões, com `level` sendo `read` ou `write`; se não, cada scope tem sua própria linha, o layout antigo. `own` é adicionado automaticamente pelo núcleo — não precisa ser declarado aqui.
- `resources` só é escrito para audiences que precisam de «seleção por site». `provider` é o endpoint somente leitura da lista do site de recursos; as requisições carregam `X-Bot-Key` (o valor vem da variável de ambiente apontada por `provider_key_env`).
- `clients` decide qual aplicativo OAuth pode emitir chaves para qual audience; clientes não registrados nunca obtêm `bot.keys`.

## Endpoint de verificação

O site de recursos se autentica com seu próprio `client_id` / `client_secret` OAuth via autenticação Basic:

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

Resposta:

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` e `key.resources` contêm apenas a plataforma do chamador; `key.uid` é a base para o site de recursos registrar «qual chave construiu isto», e `can_manage_own` é simplesmente se `own` está na lista. Uma chave inválida / expirada / revogada retorna `200` + `{"active": false}`; credenciais de cliente erradas retornam `401`. Tanto `sub` quanto `id` são sujeitos com escopo de aplicativo, gerados por cliente chamador, consistentes com `/api/userinfo`.

## Lista de verificação de integração do site de recursos

1. Na administração do Nomen / ID, adicione `bot.keys` ao cliente OAuth do site de recursos.
1. Defina o catálogo de scopes em `audiences` de `config/botkeys.php` e mapeie o cliente para um audience em `clients`.
1. O site de recursos armazena `client_id` / `client_secret` apenas na configuração do lado do servidor.
1. Chame primeiro `/bot-api/verify` em cada requisição, com scope e resource.
1. Mapeie `user.sub` para a conta local do site de recursos; se não houver conta local, peça ao usuário para entrar uma vez.
1. Armazene `key.uid` como criador ao criar recursos; ao decidir se algo pode ser modificado / excluído, verifique «foi construído por esta chave?» além de `scope_ok`.
1. Coloque as operações de gravação em fila e retorne `202` + o endereço de aprovação; revalide a chave e o hash do payload antes de executar.
1. A página de aprovação mostra o resumo da operação, o IP de origem e o prefixo da chave; exija um login recente antes de aprovar.
1. Registre eventos, mas nunca registre a chave bruta.

## Solução de problemas

| Sintoma | Veja |
| --- | --- |
| `active:false` | A chave está expirada ou revogada, ou esta plataforma não está na chave |
| `scope_ok:false` | O scope solicitado não está nas permissões da chave para aquela plataforma |
| `resource_ok:false` | O recurso não está na lista permitida marcada na emissão, nem foi criado por esta chave |
| 401 | O `client_id` / `client_secret` do site de recursos está errado |
| 503 | O site de recursos não alcança o endpoint de verificação, ou a própria configuração não está completa |
| Usuário não corresponde | O usuário nunca entrou no site de recursos, ou falta o mapeamento de `sub` |
| Status errado na lista | O agendador não está rodando: o crontab deve chamar `php bin/nomen schedule run` a cada minuto |

## Hooks de plugins

- `bot.scopes`: adicionar ou modificar audiences / scopes.
- `bot.clients`: adicionar mapeamentos de cliente OAuth → plataforma.
- `bot.resources`: assumir a lista de recursos da página de emissão; um retorno `null` cai no provider.
- `bot.resource.allowed`: validar tipos de recurso diferentes de `sites`.
- `bot.key.create`: validar / restringir antes da criação; pode recusar lançando uma exceção.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`: após emissão, edição, revogação ou exclusão.
- `bot.verify`: pode mudar o veredito antes de a resposta de verificação ser retornada.
- `bot.action`: registrar ou substituir operações deste site.
- `bot.action.approval`: decidir se esta operação precisa de aprovação.
- `bot.approval.ttl`: ajustar a validade da aprovação.
- `bot.approval.decide`: depois que o usuário aprova ou recusa.
- `bot.event`: depois que um evento é escrito.

## Limites de segurança

- A chave bruta aparece exatamente uma vez; nunca é registrada em logs ou registros de atividade.
- Um BotKey não é um token OAuth; `/api/userinfo`, alterações de senha, 2FA e endpoints de administração não o aceitam.
- Plataformas, permissões e a lista de recursos permitidos podem ser restringidos após a emissão; a validade não pode ser estendida — emita uma chave nova.
- Todas as operações de gravação exigem aprovação, e uma aprovação está vinculada ao hash SHA-256 da entrada; trocar o conteúdo após a aprovação não tem efeito.
- Dê a cada ferramenta de IA sua própria chave, emitida com o menor scope e a menor validade, e revogue-a ao terminar.
