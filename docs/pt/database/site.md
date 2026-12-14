# Tabelas do banco de dados: sites e conteúdo

> Esta página é gerada por `code-scripts/docgen.php`; depois de alterar o código, basta gerá-la novamente. Edições manuais serão sobrescritas.
>
> Fontes: `database/schema.sql` e `docs-internal/docmeta/tables.json`

## Sites e conteúdo

### site_settings

Configurações do site que podem ser alteradas na página «Configurações» do painel administrativo. São armazenadas como pares chave–valor e sobrescrevem os valores padrão de mesmo nome em `config/`.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Não | — | — |
| `v` | TEXT | Não | — | — |

Índices: chave primária `PRIMARY` (k)

### app_meta

Metadados do site. Registram a versão instalada e o estado da atualização; `php bin/nomen upgrade` usa-os para determinar se há migrações a executar.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Não | — | — |
| `v` | TEXT | Não | — | — |

Índices: chave primária `PRIMARY` (k)

### activity_logs

Registro de atividade. Logins, alterações de senha e operações administrativas são registrados aqui; o painel administrativo os exibe por UNID, e os plugins gravam por meio de `ActivityLog::record`.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | BIGINT | Não | — | chave primária autoincrementada |
| `unid` | CHAR(26) | Não | — | número externo (ULID de 26 caracteres; apenas ele é mostrado na interface) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | Não | user | — |
| `actor_id` | INT | Sim | NULL | — |
| `actor_username` | VARCHAR(64) | Sim | NULL | — |
| `action` | VARCHAR(64) | Não | — | — |
| `category` | VARCHAR(32) | Não | — | — |
| `level` | VARCHAR(16) | Não | blue | — |
| `target_type` | VARCHAR(32) | Sim | NULL | — |
| `target_id` | VARCHAR(64) | Sim | NULL | — |
| `target_name` | VARCHAR(255) | Sim | NULL | — |
| `summary` | VARCHAR(255) | Sim | NULL | — |
| `changes` | MEDIUMTEXT | Sim | — | — |
| `ip_address` | VARCHAR(45) | Sim | NULL | IP do cliente |
| `user_agent` | VARCHAR(500) | Sim | NULL | UA do cliente |
| `device_name` | VARCHAR(100) | Sim | NULL | — |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | data de criação |

Índices: único `uk_unid` (unid); chave primária `PRIMARY` (id); comum `idx_actor` (actor_type, actor_id, created_at); comum `idx_action` (action, created_at); comum `idx_category` (category, created_at); comum `idx_level` (level, created_at); comum `idx_created` (created_at)

### notifications

Notificações no site. `notification.created` é acionado somente depois que o registro é inserido; o envio de e-mail é decidido pelos interruptores de categoria do usuário.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | BIGINT | Não | — | chave primária autoincrementada |
| `user_id` | INT | Não | — | conta proprietária (`users.id`) |
| `category` | VARCHAR(20) | Não | — | — |
| `title` | VARCHAR(190) | Não | — | — |
| `body` | TEXT | Não | — | — |
| `link` | VARCHAR(500) | Sim | NULL | — |
| `link_text` | VARCHAR(50) | Sim | NULL | — |
| `dedupe_key` | VARCHAR(64) | Sim | NULL | — |
| `email_sent_at` | DATETIME | Sim | NULL | data |
| `read_at` | DATETIME | Sim | NULL | data |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | data de criação |

Índices: chave primária `PRIMARY` (id); único `uk_user_dedupe` (user_id, dedupe_key); comum `idx_user_read` (user_id, read_at)

### user_notification_settings

Interruptores das categorias de notificação. Sem registro, tudo segue os padrões; uma linha só é salva para a categoria que o usuário alterou.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `user_id` | INT | Não | — | conta proprietária (`users.id`) |
| `notify_system_important` | TINYINT | Não | 1 | — |
| `notify_system_general` | TINYINT | Não | 0 | — |
| `notify_system_interact` | TINYINT | Não | 0 | — |
| `updated_at` | DATETIME | Não | CURRENT_TIMESTAMP | data da última modificação |

Índices: chave primária `PRIMARY` (user_id)

### cache_items

Tabela usada pelo driver de cache do banco de dados. Quando o Redis não está configurado, o cache fica aqui; por chave, são armazenados o prazo de validade e o valor serializado.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `k` | VARCHAR(191) | Não | — | — |
| `v` | MEDIUMTEXT | Não | — | — |
| `expires_at` | INT | Não | — | data |

Índices: chave primária `PRIMARY` (k); comum `idx_expires_at` (expires_at)

### scheduled_tasks

Estado de execução das tarefas agendadas. Uma linha por tarefa, registrando intervalo, próximo horário de execução, bloqueio de ocupação e último resultado; todas as colunas de tempo são timestamps Unix.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Não | — | id da tarefa; o núcleo usa `core.tick`, plugins usam `slug.name` |
| `interval_seconds` | INT | Não | 300 | intervalo declarado pela tarefa, apenas para exibição no painel administrativo; o vencimento real é determinado por `next_run_at` |
| `next_run_at` | BIGINT | Não | 0 | próximo vencimento; 0 significa que roda no próximo heartbeat |
| `running_until` | BIGINT | Não | 0 | prazo do bloqueio de ocupação; 0 significa ocioso |
| `last_run_at` | BIGINT | Não | 0 | horário do último início de execução |
| `last_finished_at` | BIGINT | Não | 0 | horário do último término |
| `last_status` | VARCHAR(16) | Não | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | Não | '' | mensagem de erro da última falha; limpa em caso de sucesso |
| `failures` | INT | Não | 0 | número de falhas consecutivas; zerado após um sucesso |

Índices: chave primária `PRIMARY` (name)

### scheduled_queue

Fila de tarefas únicas. `Schedule::soon()` grava aqui o id da tarefa, o payload e o vencimento; o próximo heartbeat executa. Os callbacks são registrados em `schedule.handlers`; closures não são armazenadas.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | BIGINT | Não | — | chave primária autoincrementada |
| `task` | VARCHAR(64) | Não | — | id da tarefa da fila, corresponde ao callback registrado em `schedule.handlers` |
| `payload` | MEDIUMTEXT | Não | — | string JSON, os dados recebidos pelo callback |
| `due_at` | BIGINT | Não | 0 | vencimento, timestamp Unix |
| `created_at` | BIGINT | Não | 0 | horário de entrada na fila |
| `claimed_until` | BIGINT | Não | 0 | prazo do bloqueio de execução; 0 significa ocioso |
| `status` | VARCHAR(16) | Não | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | Não | '' | mensagem de erro da última falha |
| `finished_at` | BIGINT | Não | 0 | horário de término; 0 significa que ainda não terminou |

Índices: chave primária `PRIMARY` (id); comum `idx_scheduled_queue_due` (status, due_at); comum `idx_scheduled_queue_task` (task)

### scheduled_runs

O que o agendador executou recentemente. Tarefas comuns e tarefas de fila têm uma linha cada; `Schedule::recentRuns()` e `Schedule::running()` leem esta tabela. Registros com mais de 7 dias são limpos pelo heartbeat.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | BIGINT | Não | — | chave primária autoincrementada |
| `task` | VARCHAR(64) | Não | — | id da tarefa |
| `kind` | VARCHAR(16) | Não | task | `task` (tarefa comum) / `queue` (tarefa única da fila) |
| `started_at` | BIGINT | Não | 0 | horário de início |
| `finished_at` | BIGINT | Não | 0 | horário de término; 0 significa que ainda está em execução |
| `status` | VARCHAR(16) | Não | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | Não | '' | mensagem de falha mais duração; em caso de sucesso, apenas a duração |

Índices: chave primária `PRIMARY` (id); comum `idx_scheduled_runs_started` (started_at); comum `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Registros de execução das migrações de plugins. `php bin/nomen plugins migrate` determina, por tabela e nome de arquivo, quais já foram executadas.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | Não | — | — |
| `filename` | VARCHAR(191) | Não | — | — |
| `applied_at` | DATETIME | Não | CURRENT_TIMESTAMP | data |

Índices: chave primária `PRIMARY` (plugin, filename)
