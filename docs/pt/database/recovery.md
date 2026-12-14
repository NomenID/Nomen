# Tabelas de dados: recuperação de contas e famílias

> Esta página é gerada por `code-scripts/docgen.php`; após alterar o código, gere-a novamente — edições manuais serão sobrescritas.
>
> Fonte: `database/schema.sql` e `docs-internal/docmeta/tables.json`

## Recuperação de contas e famílias

### account_recovery_requests

Solicitações de recurso para recuperar uma conta. Os dados preenchidos pelo usuário, os materiais de comprovação enviados, a conclusão da revisão do administrador e o token de recuperação de uso único ficam todos aqui.

| Campo | Tipo | Pode ser nulo | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | não | — | chave primária autoincrementada |
| `unid` | CHAR(26) | não | — | número externo (ULID de 26 caracteres, apenas este é exibido na interface) |
| `user_id` | INT | não | — | conta à qual pertence (`users.id`) |
| `username` | VARCHAR(64) | não | — | — |
| `account_email` | VARCHAR(255) | sim | NULL | — |
| `birth_date_input` | DATE | sim | NULL | — |
| `gender_input` | VARCHAR(32) | sim | NULL | — |
| `birth_date_match` | TINYINT(1) | sim | NULL | — |
| `gender_match` | TINYINT(1) | sim | NULL | — |
| `description` | TEXT | sim | — | — |
| `contact_email` | VARCHAR(255) | não | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | não | pending | marcador de status |
| `admin_note` | TEXT | sim | — | — |
| `skip_extra_methods` | TINYINT(1) | não | 0 | — |
| `reviewed_by` | INT | sim | NULL | — |
| `reviewed_at` | DATETIME | sim | NULL | data/hora |
| `recovery_token_hash` | CHAR(128) | sim | NULL | — |
| `recovery_token_expires_at` | DATETIME | sim | NULL | data/hora |
| `recovery_token_used_at` | DATETIME | sim | NULL | data/hora |
| `completed_at` | DATETIME | sim | NULL | data/hora |
| `admin_email_notify_at` | DATETIME | sim | NULL | data/hora |
| `ip_address` | VARCHAR(45) | sim | NULL | IP do cliente |
| `user_agent` | VARCHAR(500) | sim | NULL | UA do cliente |
| `created_at` | DATETIME | não | CURRENT_TIMESTAMP | data/hora de criação |

Índices: exclusivo `uk_unid` (unid); chave primária `PRIMARY` (id); comum `idx_user` (user_id); comum `idx_status_created` (status, created_at); comum `idx_token` (recovery_token_hash)

### family_groups

Grupos familiares. Só são usados quando o recurso opcional `guardians` está ativado; uma conta de menor de idade pertence a um grupo familiar.

| Campo | Tipo | Pode ser nulo | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | não | — | chave primária autoincrementada |
| `unid` | CHAR(26) | não | — | número externo (ULID de 26 caracteres, apenas este é exibido na interface) |
| `status` | VARCHAR(16) | não | unclaimed | marcador de status |
| `created_at` | DATETIME | não | CURRENT_TIMESTAMP | data/hora de criação |
| `claimed_at` | DATETIME | sim | NULL | data/hora |
| `updated_at` | DATETIME | não | CURRENT_TIMESTAMP | data/hora da última modificação |

Índices: exclusivo `uk_unid` (unid); chave primária `PRIMARY` (id)

### family_members

Membros da família e relações de tutela. Registra quem é o tutor de quem, se o convite foi aceito e se a relação já foi encerrada.

| Campo | Tipo | Pode ser nulo | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | não | — | chave primária autoincrementada |
| `group_id` | INT | não | — | — |
| `kind` | VARCHAR(8) | não | — | — |
| `user_id` | INT | sim | NULL | conta à qual pertence (`users.id`) |
| `email` | VARCHAR(255) | sim | NULL | — |
| `relationship` | VARCHAR(16) | sim | NULL | — |
| `status` | VARCHAR(16) | não | — | marcador de status |
| `consent_at` | DATETIME | sim | NULL | data/hora |
| `release_requested_at` | DATETIME | sim | NULL | data/hora |
| `independent_at` | DATETIME | sim | NULL | data/hora |
| `independent_reason` | VARCHAR(16) | sim | NULL | — |
| `left_at` | DATETIME | sim | NULL | data/hora |
| `created_at` | DATETIME | não | CURRENT_TIMESTAMP | data/hora de criação |
| `updated_at` | DATETIME | não | CURRENT_TIMESTAMP | data/hora da última modificação |

Índices: chave primária `PRIMARY` (id); comum `idx_group` (group_id); comum `idx_user_kind` (user_id, kind); comum `idx_guardian_email` (email)
