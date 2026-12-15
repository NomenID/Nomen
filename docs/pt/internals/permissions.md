<h1>Modelo de permissões</h1>

No Nomen, «quem pode fazer o quê» é um sistema de **grupos + capacidades**: a verificação só pergunta pela capacidade, não pela função. Quem confunde as duas coisas facilmente pensa que «acessar basta para ver» ou que «as páginas de administração estão ao alcance de qualquer plugin».

De cada um dos três sistemas de referência, um ponto: a verificação de capacidades segundo WordPress (`current_user_can`), a sobreposição de grupos segundo MediaWiki (`$wgGroupPermissions`) e a declaração de plugins segundo Flarum (a extensão registra seu próprio ability).

## Estrutura de três camadas

| Camada | Onde existe | Quem altera |
| --- | --- | --- |
| Capacidade ability | registrada no código, ex. `users.manage` | o núcleo e os plugins |
| Grupo group | Grupos integrados são declarados em `config/permissions.php`; grupos criados no painel ficam em `permission_groups`; sobrescritas de regras vão para a tabela `group_rules` | Dono do site |
| Grupos do usuário | tabela `user_groups` | página de detalhes do usuário no painel / CLI |

Um usuário pode estar em vários grupos ao mesmo tempo; as capacidades são unidas. Os grupos padrão estão em `config/permissions.php`:

- `*`: grupo implícito, todos os solicitantes (inclusive não autenticados). Não coloque capacidades sensíveis aqui.
- `user`: grupo implícito; toda conta autenticada em estado normal está automaticamente nele.
- `administrator`: administradores, por padrão `*` (todas as capacidades, incluindo as que os plugins registrarem no futuro).

`users.role` ainda existe, mas só como instantâneo de compatibilidade: a verificação se baseia em grupos; `role = 'admin'` em um banco antigo sem migrações é tratado como pertencente ao grupo `administrator`. `user:promote` / `user:demote` e «Conceder administrador» no painel alteram os dois lados juntos.

## Verificação

```php
Gate::can('users.manage');
Gate::can('pages.edit', $page);
Gate::allows('logs.view');
Gate::userCan($userId, 'logs.view');
Gate::userCanAny($userId, ['users.view', 'users.manage']); // basta qualquer uma das capacidades
```

As regras, em ordem:

1. Todos os grupos do usuário são unidos; **se qualquer grupo negar explicitamente a capacidade, é uma negativa**; caso contrário, passa se qualquer grupo a permitir.
1. Nenhum grupo menciona essa capacidade → negativa padrão.
1. Capacidades com checker registrado, após passar na verificação de grupos, também passam pelo checker («este registro é meu?»).
1. O gancho de filtro `gate.check` dá aos plugins um voto final.

O resultado da verificação fica em cache por requisição, não na sessão: **alterar grupos ou regras tem efeito imediato na sessão atual**, sem novo acesso.

## Visualização e privacidade

Ver também conta como permissão; leitura e escrita são separadas:

| Capacidade | O que vê / pode fazer |
| --- | --- |
| `users.view` | Lista de usuários e dados básicos |
| `users.view.private` | E-mail, aniversário, país/região, gênero, IP de login / atividade, além de métodos de login, aplicativos autorizados, registros de recuperação e relações familiares |
| `users.manage` | Criar conta, ativar/desativar, redefinir senha, interruptor de entrega, política de verificação em duas etapas |
| `users.groups` | Alterar os grupos do usuário e o status de administrator |
| `permissions.manage` | Ver e alterar a grade de permissões e grupos personalizados |

A lista e os detalhes de usuários exigem uma de `users.view`, `users.manage` ou `users.groups`; sem `users.view.private`, o servidor remove diretamente os campos privados e a busca por e-mail também fica indisponível. Os logs continuam exigindo `logs.view` separadamente; na página de visão geral, logs, usuários online, saúde do site, Redis e cartões de estatísticas também são exibidos conforme suas respectivas capacidades.

## Middleware de rotas

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);
```

Rotas sem middleware são públicas e acessíveis anonimamente. Um nome de middleware escrito errado causa 500, não libera por padrão. `can:pages.view|pages.manage` significa que qualquer uma das capacidades basta.

As próprias APIs do painel foram separadas por capacidade: a lista e os detalhes de usuários exigem `users.view`, `users.manage` ou `users.groups`; a página de logs exige `logs.view`; a de configurações exige `settings.manage`; a de permissões exige `permissions.manage`… A interface `/admin` só exige `admin.access`. O grupo `administrator` é `*`, então os administradores veem o mesmo que antes.

## API do site

O terceiro parâmetro de `Api::action/list/meta/prop`:

| access | quem |
| --- | --- |
| `public` | legível anonimamente |
| `admin` | `admin.access`: sessão de administrador, ou token OAuth Bearer de um **administrador** |
| nome de capacidade, ex. `users.manage` | o usuário da sessão ou do token possui essa capacidade |

Um nome de access errado gera 500, nunca passagem padrão.

## Escopos OAuth / OIDC

| scope | o que concede |
| --- | --- |
| `openid` | `sub` (identificador em nível de aplicativo) |
| `profile` | apelido, avatar |
| `email` | e-mail verificado |

**O escopo é para o aplicativo ver, não uma permissão visível ao usuário**; é uma dimensão ortogonal a este sistema de capacidades. Na página de confirmação o usuário vê exatamente esses itens; coisas como «se o usuário pode mudar a senha» não são da alçada do escopo.

O `sub` é gerado por aplicativo (`user_app_subjects`), então o mesmo usuário é uma identidade diferente em aplicativos diferentes — eles não conseguem usá-lo para ligar contas entre si.

## Plugins: declare capacidades, não julgue os administradores você mesmo

Os plugins registram suas próprias capacidades (chamado em `boot()`):

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',
    'description' => 'Create and edit documentation pages',
]);

Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

Para «operar apenas no seu próprio conteúdo», use o `Permissions::owns()` pronto em vez de escrever um closure. Ele compara o autor do recurso por campo e também pode deixar passar quem tem direito de gestão:

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

Quando o segundo parâmetro tem um nome de capacidade de gestão, quem a possui também pode editar conteúdo alheio; sem ele, só o próprio autor é aceito. `owns()` aceita tanto arrays quanto objetos.

Então:

```php
Gate::can('pages.edit', $page)
```

Essa coluna aparece automaticamente na página «Permissões» do painel; o administrador do site a concede ao grupo que quiser, e só esse grupo pode usá-la — **o plugin não precisa mudar o núcleo nem adicionar um interruptor no painel**.

Os plugins ainda precisam verificar a titularidade dos próprios recursos. `Gate` responde «posso mexer nesse tipo de coisa», não «este registro é seu» — o segundo caso ou por um checker, ou na consulta com `WHERE user_id = :me`:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**A forma mais comum de extrapolar as permissões** é pegar o id e depois excluir sem verificar a titularidade. O ponto-chave do código acima é a linha `$row['user_id'] !== $userId`.

Pontos de entrada para plugins se conectarem ao sistema de permissões:

- A página do painel define `ability` (no manifest `adminPages.<slug>.ability` ou `Admin::page()['ability']`); menus, rotas de API e controladores são bloqueados por ela.
- O `access` de páginas especiais pode usar `can:bookmarks.manage` (ou `can:a|b`), sem precisar escrever você mesmo a verificação de login e administrador.
- No código, use `Gate::canAny()` / `Gate::userCanAny()` para avaliar «qualquer capacidade», e `Permissions::canManageTarget()` / `canGrantGroup()` para avaliar os limites da operação.
- O gancho de filtro `gate.groups` adiciona ou remove grupos do usuário antes da avaliação (mapeamento SSO, diretórios externos); `permissions.changed` é disparado após alterações em regras, papéis, grupos personalizados e vínculo de membros, para limpar caches ou sincronizar sistemas externos.
- Grupos personalizados e regras podem ser gerenciados pelas APIs do painel ou chamando `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()` (passe o id do operador atual; a validação é a mesma do painel).

## Funções predefinidas

O administrador do site não precisa marcar capacidades uma a uma. A seção `roles` de `config/permissions.php` dá nome a combinações comuns (ex. `moderator` = gerenciar usuários + revisar recuperações + ver logs); na página «Permissões» do painel, escolha grupo + função e aplique com um clique.

Aplicar escreve as capacidades da função uma a uma como regras allow do grupo, **só adiciona, nunca remove** — depois ainda dá para alterar um item específico. Passa pela mesma verificação da tabela: grupos implícitos e o grupo superadmin não se aplicam, capacidades protegidas continuam exigindo sudo para serem concedidas. Mudar a definição de uma função só afeta as próximas aplicações, não altera grupos já aplicados.

## Grupos personalizados

A página «Permissões» do painel permite criar, renomear e excluir grupos personalizados (armazenados em `permission_groups`); os grupos integrados continuam definidos na configuração. Só grupos vazios podem ser excluídos; grupos integrados e `superadmin` não podem; as regras continuam sendo gravadas em `group_rules`.

## Limites de delegação

Um administrador não é naturalmente um administrador de permissões; cada ação exige que a capacidade e o escopo sejam satisfeitos ao mesmo tempo:

- Alterar a grade de permissões exige `permissions.manage`. Só se podem conceder capacidades que você já possui (curingas são expandidos para as capacidades atualmente registradas e verificados uma a uma), e não se podem alterar regras de capacidades além do seu próprio grupo; capacidades protegidas continuam reconhecendo apenas `sudo.access`.
- Alterar grupos exige `users.groups`. Só se podem adicionar grupos que você mesmo pode cobrir, não se pode alterar contas com mais capacidades que as suas (exceto superadministradores) nem o próprio grupo; o último root não pode ser removido.
- A conta-alvo de alterações (redefinir senha, política de verificação em duas etapas, desativar etc.) não pode ter permissões superiores às do operador; excluir administradores ainda exige `users.delete.any`.

## O que o usuário vê

Em «Configurações → O que posso fazer», o usuário vê a lista de capacidades que obtém conforme seus grupos e sabe o que sua conta pode fazer neste site. Capacidades com verificação de titularidade são marcadas como «apenas seu próprio conteúdo» sem abrir detalhes; capacidades protegidas não são exibidas.

## Linha de comando

```bash
php bin/nomen group:list
php bin/nomen group:list alice
php bin/nomen group:assign alice support
php bin/nomen group:remove alice support
php bin/nomen perms:list
php bin/nomen group:assign alice administrator
```

A tabela no painel permite deixar o grupo `administrator` sem nenhuma permissão — essa é a liberdade do administrador do site. Se você se trancar para fora de verdade, salve-se com o último comando.

## Famílias e menores

Ativar o recurso `guardians` adiciona uma camada de **relações**, que não é uma capacidade:

- Contas de menores pertencem a um grupo familiar; responsáveis podem ver parte das informações da criança e consentir em nome dela.
- Quando a conta da criança não tem e-mail de verificação próprio, a confirmação dos pais (`consent_at`) também conta como passagem do portão de verificação.
- Essas relações vivem em `family_members`; `FamilyHelper` tem funções de verificação prontas.

Para o que, em um plugin, deve ser «visível apenas para responsáveis», use `FamilyHelper`; não escreva SQL próprio para determinar relações.

## O que não é

- **Ganchos não são permissões**. Um gancho `run` que retorna `false` pode interromper callbacks seguintes, mas não serve para decidir «se essa pessoa pode acessar».
- **Skins não são permissões**. O skin só decide a aparência; os dados do template vêm do controlador; um skin pode esconder um botão, mas não o endpoint.
- **Ocultar um menu não é permissão**. `menu => false` apenas o tira da barra lateral; o endereço continua acessível; para bloquear é preciso middleware ou `access`.
- **`users.role` não é fonte de permissões**. É um instantâneo de compatibilidade; a verificação olha os grupos; quando os dois divergem, vale a união de grupos e `role`.

## Lista de verificação

- [ ] Toda rota que altera dados tem `auth` (ou algo mais rígido)
- [ ] Todo POST chama `Csrf::verify()`
- [ ] Toda busca de dados por id verifica a titularidade
- [ ] Endpoints de gestão usam middleware (`can:xxx` / `admin`), não um `if (!isAdmin()) return 404;` escrito à mão nas funções
- [ ] A API de visualização de campos privados exige separadamente `users.view.private` — não é «quem entra no painel pode ver»
- [ ] As operações de concessão verificam se o operador possui essa capacidade e se a conta-alvo é superior à sua, não apenas o menu ou o nome do papel
- [ ] Novos recursos de plugins registram capacidades, em vez de deixar o administrador do site configurar
- [ ] Acesso não autorizado a recurso privado retorna 404, não 403
