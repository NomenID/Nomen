# Tabelas do banco de dados: contas e identidade

> Esta página é gerada por `code-scripts/docgen.php`; gere novamente depois de alterar o código — edições manuais são sobrescritas.
>
> Fonte: `database/schema.sql` e `docs-internal/docmeta/tables.json`

## Contas e identidade

### users

Tabela principal de contas. Uma linha por conta; o hash da senha, o status, o papel e o interruptor de TOTP estão todos aqui.

| Coluna | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | Chave primária de autoincremento |
| `unid` | CHAR(26) | Não | — | Identificador público (ULID de 26 caracteres; é o único mostrado na interface) |
| `oauth_id` | VARCHAR(100) | Sim | NULL | ID externo deixado por um início de sessão antigo de terceiros; as integrações posteriores passam por `user_identities` |
| `username` | VARCHAR(32) | Não | — | Nome de início de sessão, único; a interface prefere mostrar `display_name` |
| `email` | VARCHAR(255) | Sim | NULL | E-mail principal (coluna antiga; os dados reais de vários e-mails estão em `user_emails`) |
| `country` | CHAR(2) | Sim | NULL | Código de país / região; só é recolhido quando o recurso opcional `country` está ativado |
| `birth_date` | DATE | Sim | NULL | Data de nascimento; participa da determinação da idade de consentimento |
| `gender` | VARCHAR(30) | Sim | NULL | Género; os valores permitidos são definidos em `config/genders.php` |
| `locale` | VARCHAR(16) | Sim | NULL | Preferência de idioma da conta; tem prioridade sobre o idioma do navegador |
| `skin` | VARCHAR(32) | Sim | NULL | Skin escolhido pela conta; dispositivos não autenticados usam o skin padrão do site |
| `timezone` | VARCHAR(64) | Sim | NULL | Fuso horário pessoal (nome IANA); se vazio, segue o fuso horário do site de `config/time.php` |
| `dashboard_order` | TEXT | Sim | — | — |
| `admin_columns` | TEXT | Sim | — | Preferência de colunas para a lista de utilizadores no painel de administração (matriz JSON); lida apenas na área de administração, sem efeito no frontend |
| `password_hash` | VARCHAR(255) | Não | '' | Hash da senha (com o pepper de `config/app.php`) |
| `display_name` | VARCHAR(64) | Sim | NULL | Nome de exibição; se vazio, a interface volta ao nome de utilizador |
| `avatar` | VARCHAR(512) | Sim | NULL | URL do avatar; os carregados são guardados em `public/assets/avatars/` |
| `bio` | TEXT | Sim | — | Biografia do perfil |
| `email_verified` | TINYINT(1) | Não | 0 | Se o e-mail principal está verificado; contas não verificadas são bloqueadas em `/activate` |
| `email_send_disabled` | TINYINT(1) | Não | 0 | — |
| `email_verify_token` | VARCHAR(64) | Sim | NULL | Token de ativação do registo (de uso único) |
| `email_verify_token_expires_at` | DATETIME | Sim | NULL | Hora de expiração do token de ativação |
| `email_verify_last_sent_at` | DATETIME | Sim | NULL | Último reenvio do e-mail de ativação; usado para limitar a frequência |
| `pending_email` | VARCHAR(255) | Sim | NULL | O novo endereço guardado ao mudar de e-mail; só é escrito em `user_emails` após a verificação |
| `pending_email_token` | VARCHAR(64) | Sim | NULL | Token de confirmação para mudar de e-mail |
| `pending_email_token_expires_at` | DATETIME | Sim | NULL | Hora de expiração do token de mudança de e-mail |
| `status` | TINYINT(1) | Não | 1 | 1 ativado, 0 desativado; contas desativadas são sempre recusadas no início de sessão |
| `role` | ENUM('USER','ADMIN') | Não | user | `user` ou `admin` |
| `created_by` | INT | Sim | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | Não | new_device | Política de verificação em duas etapas: `every_login` exige-a em cada início de sessão, `new_device` apenas em novos dispositivos |
| `two_factor_disabled` | TINYINT(1) | Não | 0 | — |
| `last_login_at` | DATETIME | Sim | NULL | Última hora de início de sessão; só é escrita quando o início de sessão é bem-sucedido |
| `last_login_ip` | VARCHAR(45) | Sim | NULL | Último IP de início de sessão |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora de criação |
| `updated_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora da última modificação |
| `password_reset_code` | VARCHAR(6) | Sim | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Sim | NULL | Hora |

Índices: único `uk_unid` (unid); chave primária `PRIMARY` (id); único `username` (username); único `email` (email); único `uk_oauth_id` (oauth_id); comum `idx_email` (email); comum `idx_username` (username); comum `idx_email_verify_token` (email_verify_token); comum `idx_pending_email_token` (pending_email_token); comum `idx_created_by` (created_by)

### user_activity

Última hora de atividade e IP. Escrita por pedidos autenticados segundo o intervalo de limitação de `config/activity.php`; a lista online do painel de administração também lê esta tabela e não altera `users.updated_at`.

| Coluna | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `user_id` | INT | Não | — | Conta proprietária (`users.id`) |
| `last_active_at` | DATETIME | Não | — | Hora |
| `last_active_ip` | VARCHAR(45) | Sim | NULL | IP na última atividade; só é mostrado na página de detalhe da administração |

Índices: chave primária `PRIMARY` (user_id); comum `idx_last_active` (last_active_at)

### user_emails

E-mails de uma conta. Uma conta pode ter vários e-mails, um dos quais é o principal; o início de sessão, as notificações e a recuperação consultam o estado de verificação aqui.

| Coluna | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | Chave primária de autoincremento |
| `user_id` | INT | Não | — | Conta proprietária (`users.id`) |
| `email` | VARCHAR(255) | Não | — | — |
| `is_primary` | TINYINT(1) | Não | 0 | — |
| `verified` | TINYINT(1) | Não | 0 | — |
| `verify_token` | VARCHAR(64) | Sim | NULL | — |
| `verify_token_expires_at` | DATETIME | Sim | NULL | Hora |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora de criação |
| `verified_at` | DATETIME | Sim | NULL | Hora |
| `secondary_email` | VARCHAR(255) | Sim | — | — |

Índices: chave primária `PRIMARY` (id); único `uniq_user_email` (user_id, email); único `uniq_secondary_email` (secondary_email); comum `idx_email` (email)

### pending_registrations

Registos à espera de ativação. Guardados aqui depois de preencher o formulário de registo e antes de clicar no link de ativação; removidos após ativação ou expiração.

| Coluna | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | BIGINT | Não | — | Chave primária de autoincremento |
| `email` | VARCHAR(255) | Não | — | — |
| `username` | VARCHAR(32) | Não | — | — |
| `password_hash` | VARCHAR(255) | Não | — | Hash da senha (com o pepper de `config/app.php`) |
| `country` | CHAR(2) | Sim | NULL | — |
| `birth_date` | DATE | Sim | NULL | — |
| `gender` | VARCHAR(30) | Sim | NULL | — |
| `is_under_16` | TINYINT(1) | Não | 0 | — |
| `code_hash` | CHAR(128) | Não | — | — |
| `attempts` | TINYINT | Não | 0 | — |
| `last_sent_at` | DATETIME | Sim | NULL | Hora |
| `expires_at` | DATETIME | Não | — | Hora |
| `ip_address` | VARCHAR(45) | Sim | NULL | IP do cliente |
| `user_agent` | VARCHAR(500) | Sim | NULL | Agente do utilizador do cliente |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora de criação |
| `updated_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora da última modificação |

Índices: chave primária `PRIMARY` (id); único `uk_email` (email); comum `idx_expires` (expires_at)

### user_devices

Dispositivos que iniciaram sessão. Distinguidos por `device_id`; registam o IP e o UA, e um `trusted_at` não vazio significa que o administrador do site ou o utilizador confiou neste dispositivo.

| Coluna | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | Chave primária de autoincremento |
| `user_id` | INT | Não | — | Conta proprietária (`users.id`) |
| `device_id` | VARCHAR(64) | Não | — | — |
| `device_name` | VARCHAR(200) | Não | '' | — |
| `ip_address` | VARCHAR(45) | Não | '' | IP do cliente |
| `user_agent` | TEXT | Sim | — | Agente do utilizador do cliente |
| `first_seen_at` | TIMESTAMP | Sim | CURRENT_TIMESTAMP | Hora |
| `last_seen_at` | TIMESTAMP | Sim | NULL | Hora |
| `trusted_at` | TIMESTAMP | Sim | NULL | Hora |

Índices: chave primária `PRIMARY` (id); único `uk_device` (user_id, device_id)

### user_biometrics

Credenciais WebAuthn / biométricas. A chave pública é guardada aqui, a chave privada fica no dispositivo do utilizador, e o início de sessão faz uma verificação de assinatura.

| Coluna | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | BIGINT | Não | — | Chave primária de autoincremento |
| `user_id` | INT | Não | — | Conta proprietária (`users.id`) |
| `credential_id` | TEXT | Não | — | — |
| `public_key` | TEXT | Não | — | — |
| `sign_count` | INT | Sim | 0 | — |
| `transports` | TEXT | Sim | — | — |
| `device_type` | VARCHAR(50) | Sim | NULL | — |
| `revoked` | TINYINT | Sim | 0 | — |
| `created_at` | DATETIME | Sim | CURRENT_TIMESTAMP | Hora de criação |

Índices: chave primária `PRIMARY` (id); comum `idx_user_id` (user_id)

### user_totp_secrets

Segredos e estado ativado da verificação em duas etapas (TOTP). Os segredos estão numa tabela separada; eliminar uma linha equivale a desativar a verificação em duas etapas dessa conta.

| Coluna | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | Chave primária de autoincremento |
| `user_id` | INT | Não | — | Conta proprietária (`users.id`) |
| `secret` | VARCHAR(64) | Não | — | — |
| `verified` | TINYINT(1) | Não | 0 | — |
| `created_at` | TIMESTAMP | Sim | CURRENT_TIMESTAMP | Hora de criação |
| `updated_at` | TIMESTAMP | Sim | CURRENT_TIMESTAMP | Hora da última modificação |

Índices: chave primária `PRIMARY` (id); único `uk_user` (user_id)

### user_recovery_codes

Códigos de recuperação de reserva. Cada código é usado uma vez; a hora é marcada após o uso, e quando todos se esgotam é preciso gerar novos.

| Coluna | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | Chave primária de autoincremento |
| `user_id` | INT | Não | — | Conta proprietária (`users.id`) |
| `code_hash` | VARCHAR(255) | Não | — | — |
| `batch_id` | VARCHAR(32) | Não | — | — |
| `used_at` | TIMESTAMP | Sim | NULL | Hora |
| `created_at` | TIMESTAMP | Sim | CURRENT_TIMESTAMP | Hora de criação |

Índices: chave primária `PRIMARY` (id); comum `idx_user` (user_id); comum `idx_user_used` (user_id, used_at); comum `idx_batch` (batch_id)

### user_temp_keys

Chaves temporárias. Credenciais de uso único emitidas para situações em que digitar a senha é inconveniente; expiram e deixam de funcionar.

| Coluna | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | Chave primária de autoincremento |
| `user_id` | INT | Não | — | Conta proprietária (`users.id`) |
| `key_hash` | VARCHAR(255) | Não | — | — |
| `label` | VARCHAR(50) | Sim | NULL | — |
| `expires_at` | DATETIME | Não | — | Hora |
| `last_used_at` | DATETIME | Sim | NULL | Hora |
| `created_at` | DATETIME | Sim | CURRENT_TIMESTAMP | Hora de criação |

Índices: chave primária `PRIMARY` (id); comum `idx_user_temp_keys_user` (user_id); comum `idx_user_temp_keys_expires` (expires_at)

### user_groups

Pertencimento de utilizadores a grupos de permissões. Um utilizador pode estar em vários grupos ao mesmo tempo e as capacidades juntam-se; os grupos implícitos (`*` / `user`) não são escritos aqui.

| Coluna | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `user_id` | INT | Não | — | ID da conta, corresponde a `users.id` |
| `grp` | VARCHAR(64) | Não | — | Nome do grupo. Os grupos e as suas concessões padrão são definidos em `config/permissions.php` |
| `granted_by` | INT | Não | 0 | ID da conta que fez a concessão; 0 significa que foi escrito pelo instalador ou pela linha de comandos |
| `granted_at` | TIMESTAMP | Não | CURRENT_TIMESTAMP | Hora da concessão |

Índices: chave primária `PRIMARY` (user_id, grp); comum `idx_user_groups_grp` (grp)

### group_rules

Regras de sobreposição escritas na página «Permissões» do painel de administração; têm prioridade sobre os valores padrão de `config/permissions.php`, e eliminar uma linha volta à configuração.

> `allowed` = 0 é uma recusa explícita e prevalece sobre a permissão de qualquer outro grupo.

| Coluna | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | Não | — | Nome do grupo |
| `ability` | VARCHAR(128) | Não | — | Nome da capacidade, ex. `users.manage`; também suporta os curingas `*` e `users.*` |
| `allowed` | TINYINT | Não | 1 | 1 permitir, 0 recusar |
| `updated_at` | TIMESTAMP | Não | CURRENT_TIMESTAMP | Hora da última modificação |

Índices: chave primária `PRIMARY` (grp, ability)

### permission_groups

Grupos de permissão personalizados criados na página «Permissões» do painel; os grupos integrados continuam definidos em `config/permissions.php`.

> O vínculo de membros fica em `user_groups` e as regras de capacidade em `group_rules`; só grupos vazios podem ser excluídos.

| Coluna | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Não | — | Nome do grupo, único; letras minúsculas, dígitos e hífen |
| `label` | VARCHAR(191) | Não | — | Nome do grupo exibido no painel |
| `created_by` | INT | Não | 0 | Id da conta do criador |
| `created_at` | TIMESTAMP | Não | CURRENT_TIMESTAMP | Data de criação |

Índices: chave primária `PRIMARY` (name)
