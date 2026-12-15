# Estrutura de dados

A estrutura das tabelas segue `database/schema.sql`, que é a origem desta página. A versão SQLite está em `database/schema.sqlite.sql`; as atualizações usam os scripts incrementais em `database/migrations/` (executados por `php bin/nomen upgrade`).

| Grupo | Tabela | Descrição |
|---|---|---|
| Contas e identidade | [users](account.md) | Tabela principal de contas. Uma linha por conta; o hash de senha, o status, o papel e o interruptor TOTP ficam todos aqui. |
| Contas e identidade | [user_activity](account.md) | Último horário de atividade e IP. Escrita por requisições autenticadas no intervalo de limitação de `config/activity.php`; a lista de online do painel do admin também lê esta tabela e não toca em `users.updated_at`. |
| Contas e identidade | [user_emails](account.md) | E-mails de uma conta. Uma conta pode ter vários e-mails, um deles é o principal; login, notificações e recuperação consultam o status de verificação aqui. |
| Contas e identidade | [pending_registrations](account.md) | Registros aguardando ativação. Ficam aqui depois que o formulário de registro é preenchido, antes de o link de ativação ser clicado; são removidos quando ativados ou expirados. |
| Contas e identidade | [user_devices](account.md) | Dispositivos que fizeram login. Distinguidos por `device_id`; registram o IP e o UA, e um `trusted_at` não vazio significa que o admin do site ou o usuário confiou neste dispositivo. |
| Contas e identidade | [user_biometrics](account.md) | Credenciais WebAuthn / biometria. A chave pública fica aqui, a privada permanece no dispositivo do usuário e o login realiza uma verificação de assinatura. |
| Contas e identidade | [user_totp_secrets](account.md) | Segredos e estado habilitado da verificação em duas etapas (TOTP). Os segredos ficam em tabela própria; excluir uma linha equivale a desativar a verificação em duas etapas dessa conta. |
| Contas e identidade | [user_recovery_codes](account.md) | Códigos de recuperação de reserva. Cada código funciona uma vez; um horário é marcado após o uso e, quando todos se esgotam, novos precisam ser gerados. |
| Contas e identidade | [user_temp_keys](account.md) | Chaves temporárias. Credenciais de uso único emitidas para situações em que digitar a senha é inconveniente; elas expiram e param de funcionar. |
| Contas e identidade | [user_groups](account.md) | Associação de usuários a grupos de permissão. Um usuário pode estar em vários grupos ao mesmo tempo e as capacidades são a união; grupos implícitos (`*` / `user`) não são gravados aqui. |
| Contas e identidade | [group_rules](account.md) | Regras de sobreposição gravadas na página "Permissões" do painel do admin; elas têm prioridade sobre os padrões em `config/permissions.php`, e excluir uma linha volta para a configuração. |
| Contas e identidade | [permission_groups](account.md) | Grupos de permissão personalizados criados na página «Permissões» do painel; os grupos integrados continuam definidos em `config/permissions.php`. |
| OAuth e plataforma aberta | [oauth_clients](oauth.md) | Apps OAuth. `client_id` / `client_secret`, a lista de permissão de callback, os scopes permitidos e o desenvolvedor dono ficam todos nesta tabela. |
| OAuth e plataforma aberta | [oauth_authorization_codes](oauth.md) | Códigos de autorização de uso único. Válidos por 10 minutos, invalidados imediatamente ao serem trocados por um token, e cada código só pode ser trocado uma vez. |
| OAuth e plataforma aberta | [oauth_access_tokens](oauth.md) | Tokens de acesso emitidos. A tabela só guarda hashes; o texto puro é devolvido ao app apenas na emissão. |
| OAuth e plataforma aberta | [oauth_refresh_tokens](oauth.md) | Tokens de atualização. Também guardados apenas como hashes; atualizar uma vez invalida o antigo imediatamente e emite um novo. |
| OAuth e plataforma aberta | [developers](oauth.md) | Perfis de desenvolvedores de apps. Na plataforma aberta, um desenvolvedor pode ter vários apps, e os apps apontam de volta por `developer_id`. |
| OAuth e plataforma aberta | [user_authorizations](oauth.md) | Registros das autorizações de um usuário para apps. Usado para decidir "já autorizado, não precisa confirmar de novo" e para deixar os usuários revogarem pela página de configurações. |
| OAuth e plataforma aberta | [user_app_subjects](oauth.md) | Mapeamento de subjects por app. O `sub` do OIDC é gerado por app, então a mesma pessoa obtém valores diferentes de apps diferentes. |
| Chaves de bot | [bot_keys](bot.md) | Tabela principal do BotKey. Apenas o hash SHA-256 da chave bruta é armazenado; as plataformas, os scopes, a lista de permissão de recursos e o prazo de expiração ficam todos aqui. Uma chave pode cobrir várias plataformas ao mesmo tempo. |
| Chaves de bot | [bot_approvals](bot.md) | Eventos de aprovação dos BotKeys deste site. O payload e o hash são fixados na criação; o que é executado após a aprovação é exatamente esta cópia. |
| Chaves de bot | [bot_events](bot.md) | Log de eventos leve dos BotKeys. Registra chamadas de chave, aprovações, resultados de execução e IPs de origem; chaves brutas nunca são armazenadas. |
| Login de terceiros | [identity_providers](identity.md) | Configuração de provedores para login de terceiros. GitHub / Google / Microsoft / CaelLabID vêm pré-configurados, e você pode adicionar seus próprios provedores OAuth2. |
| Login de terceiros | [user_identities](identity.md) | Vínculo entre usuários e identidades de terceiros. Uma conta pode ser vinculada a vários provedores; apenas e-mails verificados são mesclados automaticamente na conta com o mesmo e-mail. |
| Recuperação de conta e família | [account_recovery_requests](recovery.md) | Chamados para recuperação de conta. Os dados preenchidos pelo usuário, as provas enviadas, o resultado da análise do admin e o token de recuperação de uso único ficam todos aqui. |
| Recuperação de conta e família | [family_groups](recovery.md) | Grupos familiares. Usados apenas quando o recurso opcional `guardians` está habilitado; uma conta de menor pertence a um grupo familiar. |
| Recuperação de conta e família | [family_members](recovery.md) | Membros da família e tutela. Registra quem é tutor de quem, se um convite foi aceito e se o relacionamento terminou. |
| Site e conteúdo | [site_settings](site.md) | Configurações do site editáveis na página "Configurações" do painel do admin. Armazenamento chave-valor que sobrepõe padrões de mesmo nome em `config/`. |
| Site e conteúdo | [app_meta](site.md) | Metadados do site. Registra a versão instalada e o estado da atualização; `php bin/nomen upgrade` usa isso para decidir se migrações precisam ser executadas. |
| Site e conteúdo | [activity_logs](site.md) | Log de atividades. Logins, mudanças de senha e ações de admin são todos registrados aqui; o painel do admin os exibe por UNID e plugins gravam via `ActivityLog::record`. |
| Site e conteúdo | [notifications](site.md) | Notificações no site. Só depois de armazenada é que `notification.created` dispara; o envio de e-mail é decidido pelos interruptores por categoria do usuário. |
| Site e conteúdo | [user_notification_settings](site.md) | Interruptores para categorias de notificação. Nenhuma linha significa que tudo segue os padrões; uma linha só é armazenada para uma categoria que o usuário alterou. |
| Site e conteúdo | [cache_items](site.md) | Tabela usada pelo driver de cache do banco. Quando Redis não está configurado, o cache fica aqui, guardando o prazo de expiração e o valor serializado por chave. |
| Site e conteúdo | [scheduled_tasks](site.md) | Estado de execução das tarefas agendadas. Uma linha por tarefa, registrando o intervalo, o próximo horário de execução, o lock de apropriação e o último resultado; as colunas de tempo são timestamps Unix. |
| Site e conteúdo | [scheduled_queue](site.md) | Fila para tarefas de uso único. `Schedule::soon()` grava aqui o id da tarefa, o payload e a data de vencimento, executado no próximo heartbeat; callbacks são registrados em `schedule.handlers` e closures nunca são armazenados. |
| Site e conteúdo | [scheduled_runs](site.md) | O que o agendador executou recentemente. Tarefas comuns e em fila ganham uma linha cada; `Schedule::recentRuns()` e `Schedule::running()` leem esta tabela, e linhas com mais de 7 dias são limpas pelo heartbeat. |
| Site e conteúdo | [plugin_migrations](site.md) | Registros de execução das migrações de plugins. `php bin/nomen plugins migrate` decide quais já rodaram por tabela e nome de arquivo. |
