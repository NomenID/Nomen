# Tabela de dados: chaves Bot

> Esta página é gerada por `code-scripts/docgen.php`; regenere-a após alterar o código. Edições manuais serão sobrescritas.
>
> Fonte: `database/schema.sql` e `docs-internal/docmeta/tables.json`

## Chaves Bot

### bot_keys

Tabela principal do BotKey. Armazena apenas o hash SHA-256 da chave original; plataforma, escopos, lista de permissões de recursos e hora de expiração estão todos aqui. Uma chave pode cobrir várias plataformas ao mesmo tempo.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | Chave primária autoincrementada |
| `key_uid` | CHAR(26) | Não | — | Identificador externo (ULID de 26 caracteres), usado em URLs e logs; não expõe o hash |
| `token_hash` | VARCHAR(128) | Não | — | Hash SHA-256 da chave original; o texto simples só é retornado uma vez, na criação |
| `token_prefix` | VARCHAR(16) | Não | — | Prefixo da chave, usado na página para identificar qual é; não participa da verificação |
| `user_id` | INT | Não | — | Conta proprietária (`users.id`) |
| `name` | VARCHAR(80) | Não | — | — |
| `audience` | VARCHAR(32) | Não | — | Plataforma principal (a primeira quando há várias); a lista completa está nas chaves de scopes |
| `scopes` | TEXT | Não | — | Mapeamento JSON plataforma → lista de escopos, ex.: `{"local":["site.apps.read","own"]}`; dados antigos são uma matriz de escopos, convertidos por audience na leitura |
| `resources` | TEXT | Sim | NULL | Lista de permissões de recursos agrupada por plataforma (JSON, ex.: `{"space":{"sites":["my-site"]}}`); dados antigos são `{"sites":[...]}` |
| `full_access` | TINYINT(1) | Não | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Sim | NULL | Qual aplicativo OAuth o emitiu; quando não vazio, esta chave só pode permanecer naquela plataforma |
| `expires_at` | DATETIME | Não | — | Hora |
| `last_used_at` | DATETIME | Sim | NULL | Hora |
| `last_ip` | VARCHAR(45) | Sim | NULL | — |
| `revoked_at` | DATETIME | Sim | NULL | Hora |
| `revoked_reason` | VARCHAR(16) | Sim | NULL | `manual` = revogado manualmente, `expired` = revogado automaticamente na expiração |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora de criação |
| `updated_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora da última modificação |

Índices: chave primária `PRIMARY` (id); única `uk_bot_keys_uid` (key_uid); única `uk_bot_keys_hash` (token_hash); normal `idx_bot_keys_user` (user_id); normal `idx_bot_keys_expires` (expires_at)

### bot_approvals

Eventos de aprovação do BotKey neste site. O payload e o hash são fixados na criação; o que é executado após a aprovação é exatamente este conteúdo.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | Chave primária autoincrementada |
| `approval_uid` | CHAR(26) | Não | — | — |
| `key_id` | INT | Não | — | — |
| `key_uid` | CHAR(26) | Não | — | — |
| `user_id` | INT | Não | — | Conta proprietária (`users.id`) |
| `audience` | VARCHAR(32) | Não | — | — |
| `scope` | VARCHAR(96) | Não | — | — |
| `action` | VARCHAR(64) | Não | — | — |
| `summary` | TEXT | Não | — | — |
| `payload` | TEXT | Não | — | — |
| `payload_hash` | CHAR(64) | Não | — | SHA-256 da ação + conteúdo de entrada; tanto a aprovação quanto a execução baseiam-se nele |
| `status` | VARCHAR(16) | Não | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Sim | NULL | — |
| `user_agent` | VARCHAR(255) | Sim | NULL | UA do cliente |
| `expires_at` | DATETIME | Não | — | Hora |
| `decided_at` | DATETIME | Sim | NULL | Hora |
| `decided_ip` | VARCHAR(45) | Sim | NULL | — |
| `executed_at` | DATETIME | Sim | NULL | Hora |
| `result` | MEDIUMTEXT | Sim | NULL | — |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora de criação |

Índices: chave primária `PRIMARY` (id); única `uk_bot_approvals_uid` (approval_uid); normal `idx_bot_approvals_key` (key_id); normal `idx_bot_approvals_user_status` (user_id, status); normal `idx_bot_approvals_hash` (payload_hash); normal `idx_bot_approvals_expires` (expires_at)

### bot_events

Log de eventos leve do BotKey. Registra chamadas de chave, aprovações, resultados de execução e IP de origem; a chave original não é armazenada.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | BIGINT | Não | — | Chave primária autoincrementada |
| `key_id` | INT | Sim | NULL | — |
| `key_uid` | CHAR(26) | Sim | NULL | — |
| `user_id` | INT | Sim | NULL | Conta proprietária (`users.id`) |
| `audience` | VARCHAR(32) | Não | '' | — |
| `scope` | VARCHAR(96) | Não | '' | — |
| `action` | VARCHAR(64) | Não | '' | — |
| `status` | VARCHAR(16) | Não | '' | Marcador de status |
| `detail` | TEXT | Sim | NULL | — |
| `ip` | VARCHAR(45) | Sim | NULL | — |
| `user_agent` | VARCHAR(255) | Sim | NULL | UA do cliente |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora de criação |

Índices: chave primária `PRIMARY` (id); normal `idx_bot_events_user` (user_id); normal `idx_bot_events_key` (key_id); normal `idx_bot_events_created` (created_at)
