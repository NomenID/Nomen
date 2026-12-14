<h1>Painel de administração</h1>

`/admin` é a entrada do painel. A interface é um SPA em Vue, os dados passam por `/api/admin/*`, mas **as páginas de plugins ainda são renderizadas no servidor como HTML**, e inseridas no painel pelo shell.

## Barra lateral

| Menu | Endereço | Para que serve |
| --- | --- | --- |
| Visão geral | `/admin` | estatísticas, versão, atividade recente, status dos plugins |
| Permissões | `/admin/permissions` | grade de grupos × capacidades, alternância de três estados: permitir / negar / padrão |
| Início | `/admin/homepage` | modo da página inicial, título, botões, links do rodapé |
| Usuários | `/admin/users` | lista, busca, ativar/desativar, mudar papel, atribuir grupos, ver detalhes |
| Apps | `/admin/apps` | apps OAuth: criar, editar, redefinir secret, excluir |
| Métodos de login | `/admin/identities` | interruptores dos cinco métodos, método de login padrão, método de verificação em duas etapas, gerenciamento de provedores externos |
| Pontos de montagem | `/admin/mounts` | endereços públicos ocupados por plugins, caminho pode ser alterado |
| Pedidos de recuperação | `/admin/recovery` | análise de recursos |
| Registro de atividade | `/admin/logs` | histórico de logins e operações, exportável em CSV |
| Configurações | `/admin/settings` | política de verificação em duas etapas, backend de cache e limpeza, interruptor da API do site |
| Páginas de plugins | `/admin/<slug>` | páginas registradas por plugins, agrupadas sob categorias como "Conteúdo" |

Páginas de plugins são registradas por `adminPages` ou `Admin::page()`; o texto do menu e o grupo são fornecidos pelo plugin.

O menu só aparece quando a capacidade correspondente existe (sem `users.manage`, por exemplo, não se vê "Usuários"), mas o bloqueio de verdade está na API: cada `/api/admin/*` tem seu próprio middleware `can:<能力>`. Veja [Modelo de permissões](internals/permissions.nomen) para detalhes.

## Página de permissões

Grade de grupos e capacidades. Linhas são grupos, colunas são capacidades (as do núcleo estão incluídas; as registradas por plugins aparecem automaticamente).

- Ciclo de três estados da célula: padrão → permitir → negar → padrão. **Negar sempre vence permitir**, inclusive com vários grupos ao mesmo tempo.
- "Padrão" vem de `config/permissions.php`; regras marcadas vão para a tabela `group_rules`; células com ponto foram sobrescritas por uma regra do banco.
- Grupos implícitos (`*` / `user`) são apenas de exibição: não podem ser atribuídos nem ter regras alteradas.
- Mudar o grupo `administrator` para "não pode nada" também salva — é a liberdade do dono do site; depois disso, a recuperação só é possível com `php bin/nomen group:assign <账号> administrator`.

## Página de usuários

- A lista mostra UNID — **ids autoincrementais não aparecem na interface**.
- Dá para buscar por nome de usuário / e-mail / UNID.
- "Novo usuário" cria a conta direto: nome de usuário, e-mail, nome de exibição, senha (em branco gera automaticamente); país / região, data de nascimento e sexo são opcionais. Contas criadas por administradores são consideradas ativadas, sem precisar de e-mail de verificação.
- Quando o e-mail fica em branco, `用户名@0user.nomenid.org` é usado como endereço provisório (o campo email do OAuth não pode ficar vazio), e esse endereço é tratado automaticamente como "nunca enviar".
- Ao criar a conta, dá para marcar "considerar este e-mail como ativado, mas nunca enviar para ele". Marcado, vale `users.email_send_disabled = 1` e **nenhum e-mail será entregue a esse endereço em todo o site** (`Email::sendDetailed()` intercepta tudo); útil para endereços de teste inexistentes. Quando o usuário troca e verifica um novo e-mail por conta própria, a marcação é limpa automaticamente; o administrador também pode alternar manualmente na página de detalhes.
- Ações por linha: desativar / ativar, tornar administrador / remover administrador. Essas duas ações disparam os hooks `admin.user.status_changed` e `admin.user.role_changed`.
- Página de detalhes: perfil, lista de e-mails, dispositivos, status da verificação em duas etapas, vínculos externos, **grupos de permissão** (marcar e salvar dispara `admin.user.groups_changed`), atividade recente.
- Na página de detalhes dá para **redefinir a senha**: digite uma nova ou deixe em branco para gerar automaticamente; dá para marcar "enviar a nova senha para o e-mail da conta". Se o e-mail estiver marcado como "nunca enviar", ou a conta não tiver endereço utilizável, não é enviado — a interface explica o motivo. A redefinição revoga todos os tokens OAuth e as outras sessões da conta.
- O menu suspenso de **verificação em duas etapas** da página de detalhes permite escolher "nunca habilitar" (`users.two_factor_disabled = 1`). Essa opção se sobrepõe à política do site; serve para contas cujo e-mail é um endereço provisório e não recebem códigos; se o usuário mudar a política nas próprias configurações, a sobreposição é cancelada.
- **Excluir conta** só aparece na página de detalhes e só para contas comuns criadas há menos de 7 dias (não dá para excluir a si mesmo nem outros administradores). Antes de excluir, nome de usuário, e-mail, país, nascimento e sexo são gravados no registro de atividade (`admin.user_delete`); depois as tabelas de runtime sem chaves estrangeiras são limpas conforme o fluxo de desativação; o hook `user.deleted` dispara normalmente.
- As colunas da exportação CSV são "编号 / 操作者编号 / 目标编号"; os valores são todos UNID.

## Página de apps

Criar um app exige: nome, URLs de callback (várias, uma por linha), scopes e se PKCE é obrigatório.

- `client_secret` é **mostrado apenas uma vez**; depois só dá para redefinir.
- Redefinir o secret invalida o secret antigo imediatamente.
- Excluir o app **não revoga os tokens já emitidos** (os tokens expiram naturalmente).

## Registro de atividade

Registra logins, mudanças de senha, operações do painel e alterações na verificação em duas etapas. Dá para filtrar por ação, categoria e tempo.

**Não escreva valores sensíveis nele**: nada de senhas, tokens ou secrets — o registro é exportado e copiado. `ActivityLog` tem uma lista negra de campos; plugins também devem evitá-los ao escrever logs.

## Página de configurações

| Seção | O que dá para mudar |
| --- | --- |
| Verificação em duas etapas no login | `off` / `new_device` / `every_login` |
| Cache | `auto` / `redis` / `file` / `db`, além de "limpar cache" (só o prefixo deste site) |
| API do site | interruptor geral |
| Início | modo, título, subtítulo, botões, links |
| Métodos de login | interruptores dos cinco métodos, método de login padrão, método de duas etapas |

As mudanças valem na hora (gravadas em `site_settings`; a próxima requisição já lê do banco).

## Pedidos de recuperação

A página de análise mostra os dados preenchidos pelo usuário, as provas, o resultado da comparação com o banco e os fatores disponíveis na conta. Após a aprovação, um link de uso único é enviado.

Detalhes em [Recuperação de conta](recovery.nomen).

## Pontos cegos

- **O painel não mostra ids autoincrementais**: ao investigar, use UNID; não confira pelo id no banco.
- **Estilo das páginas de plugins**: use as classes `a-*`, não crie um conjunto próprio (vai brigar com o tema do painel).
- **O painel não é adaptado para mobile**: no celular até funciona, mas operação séria é no desktop.
- **Idiomas do painel**: a interface é fixa em chinês (`tIn('zh-hans', ...)`). É uma escolha de design, não tradução faltando.
- **Cache do painel**: `/api/admin/*` não é cacheado; os dados são sempre em tempo real.

## Checklist

- [ ] Pelo menos duas contas de administrador (se uma travar, ainda há outra)
- [ ] Pedidos de recuperação têm um fluxo de análise claro (quem analisa, em quanto tempo)
- [ ] O registro de atividade tem política de retenção (não deixe crescer sem limite)
- [ ] Páginas de plugins aparecem corretamente no painel
