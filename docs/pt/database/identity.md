# Tabela de dados: login de terceiros

> Esta página é gerada por `code-scripts/docgen.php`; gere-a novamente após alterar o código; edições manuais serão sobrescritas.
>
> Fonte: `database/schema.sql` e `docs-internal/docmeta/tables.json`

## Login de terceiros

### identity_providers

Configuração dos provedores de login de terceiros. GitHub / Google / Microsoft / CaelLabID são predefinidos; você também pode adicionar seu próprio provedor OAuth2.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | Chave primária autoincrementada |
| `slug` | VARCHAR(32) | Não | — | — |
| `name` | VARCHAR(64) | Não | — | — |
| `logo` | VARCHAR(255) | Não | '' | — |
| `type` | VARCHAR(16) | Não | oauth2 | — |
| `client_id` | VARCHAR(255) | Não | '' | Aplicativo ao qual pertence (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | Não | '' | — |
| `authorize_url` | VARCHAR(500) | Não | '' | — |
| `token_url` | VARCHAR(500) | Não | '' | — |
| `userinfo_url` | VARCHAR(500) | Não | '' | — |
| `emails_url` | VARCHAR(500) | Não | '' | — |
| `scopes` | VARCHAR(500) | Não | '' | — |
| `subject_field` | VARCHAR(64) | Não | sub | — |
| `email_field` | VARCHAR(64) | Não | email | — |
| `name_field` | VARCHAR(64) | Não | name | — |
| `avatar_field` | VARCHAR(64) | Não | picture | — |
| `email_verified_field` | VARCHAR(64) | Não | '' | — |
| `token_auth` | VARCHAR(8) | Não | post | — |
| `extra_authorize_params` | VARCHAR(500) | Não | '' | — |
| `enabled` | TINYINT(1) | Não | 1 | — |
| `sort_order` | INT | Não | 0 | — |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora de criação |
| `updated_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora da última modificação |

Índices: chave primária `PRIMARY` (id); única `uk_identity_providers_slug` (slug)

### user_identities

Relação de vínculo entre o usuário e a identidade de terceiros. Uma conta pode ser vinculada a vários provedores; apenas identidades com e-mail verificado são mescladas automaticamente com a conta do mesmo e-mail.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | BIGINT | Não | — | Chave primária autoincrementada |
| `user_id` | INT | Não | — | Conta à qual pertence (`users.id`) |
| `provider_id` | INT | Não | — | — |
| `subject` | VARCHAR(191) | Não | — | — |
| `email` | VARCHAR(255) | Sim | NULL | — |
| `display_name` | VARCHAR(191) | Sim | NULL | — |
| `avatar_url` | VARCHAR(500) | Sim | NULL | — |
| `raw` | MEDIUMTEXT | Sim | — | — |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora de criação |
| `updated_at` | DATETIME | Não | CURRENT_TIMESTAMP | Hora da última modificação |

Índices: chave primária `PRIMARY` (id); única `uk_user_identities_provider_subject` (provider_id, subject); única `uk_user_identities_user_provider` (user_id, provider_id); normal `idx_user_identities_user` (user_id)
