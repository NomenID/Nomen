# Tabelas de dados: OAuth e plataforma aberta

> Esta página é gerada por `code-scripts/docgen.php`; basta regenerá-la depois de alterar o código — edições manuais serão sobrescritas.
>
> Fonte: `database/schema.sql` e `docs-internal/docmeta/tables.json`

## OAuth e plataforma aberta

### oauth_clients

Aplicativos OAuth. `client_id` / `client_secret`, lista de permissão de callback, scopes permitidos e desenvolvedor responsável estão todos nesta tabela.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | chave primária autoincrementada |
| `client_id` | VARCHAR(64) | Não | — | Identificador público do aplicativo, aparece nos links de autorização |
| `client_secret` | VARCHAR(128) | Não | — | Segredo do aplicativo; apenas o hash é armazenado; exibido uma vez ao administrador do site na criação |
| `client_type` | VARCHAR(20) | Não | confidential | — |
| `pkce_required` | TINYINT(1) | Não | 0 | — |
| `name` | VARCHAR(128) | Não | — | — |
| `icon` | VARCHAR(255) | Sim | NULL | — |
| `description` | TEXT | Sim | — | — |
| `homepage_url` | VARCHAR(512) | Sim | NULL | — |
| `logo_url` | VARCHAR(512) | Sim | NULL | — |
| `redirect_uris` | TEXT | Não | — | Lista de permissão de endereços de callback; vários endereços separados por quebras de linha; deve corresponder byte a byte |
| `scopes` | VARCHAR(512) | Não | openid profile email | — |
| `owner_id` | INT | Sim | NULL | — |
| `developer_id` | INT | Sim | NULL | Desenvolvedor responsável (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Sim | NULL | BotKey que o criou (armazena `bot_keys.key_uid`); "conteúdo criado por este BotKey" é atribuído a ela |
| `status` | TINYINT(1) | Não | 1 | marcador de status |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | hora da criação |
| `updated_at` | DATETIME | Não | CURRENT_TIMESTAMP | hora da última modificação |

Índices: chave primária `PRIMARY`（id）；única `client_id`（client_id）；comum `idx_client_id`（client_id）；comum `owner_id`（owner_id）；comum `idx_developer_id`（developer_id）

### oauth_authorization_codes

Códigos de autorização de uso único. Validade de 10 minutos; são invalidados imediatamente ao serem trocados por token, e cada código só pode ser usado uma vez.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | chave primária autoincrementada |
| `code` | VARCHAR(128) | Não | — | — |
| `client_id` | VARCHAR(64) | Não | — | Aplicativo ao qual pertence (`oauth_clients.client_id`) |
| `user_id` | INT | Não | — | Conta à qual pertence (`users.id`) |
| `redirect_uri` | VARCHAR(512) | Não | — | — |
| `scopes` | VARCHAR(512) | Não | — | — |
| `code_challenge` | VARCHAR(256) | Sim | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Sim | NULL | — |
| `nonce` | VARCHAR(255) | Sim | NULL | — |
| `expires_at` | DATETIME | Não | — | hora |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | hora da criação |

Índices: chave primária `PRIMARY`（id）；única `code`（code）；comum `idx_code`（code）；comum `idx_expires`（expires_at）；comum `client_id`（client_id）；comum `user_id`（user_id）

### oauth_access_tokens

Tokens de acesso emitidos. A tabela contém apenas hashes; o texto claro é retornado ao aplicativo apenas uma vez, no momento da emissão.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | chave primária autoincrementada |
| `token_hash` | VARCHAR(128) | Não | — | — |
| `client_id` | VARCHAR(64) | Não | — | Aplicativo ao qual pertence (`oauth_clients.client_id`) |
| `user_id` | INT | Não | — | Conta à qual pertence (`users.id`) |
| `scopes` | VARCHAR(512) | Não | — | — |
| `expires_at` | DATETIME | Não | — | hora |
| `revoked` | TINYINT(1) | Não | 0 | — |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | hora da criação |

Índices: chave primária `PRIMARY`（id）；única `token_hash`（token_hash）；comum `idx_token_hash`（token_hash）；comum `idx_expires`（expires_at）；comum `client_id`（client_id）；comum `user_id`（user_id）

### oauth_refresh_tokens

Tokens de atualização. Também armazenam apenas hashes; a cada atualização o antigo é invalidado imediatamente e um novo é emitido.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | chave primária autoincrementada |
| `token_hash` | VARCHAR(128) | Não | — | — |
| `access_token_id` | INT | Não | — | — |
| `client_id` | VARCHAR(64) | Não | — | Aplicativo ao qual pertence (`oauth_clients.client_id`) |
| `user_id` | INT | Não | — | Conta à qual pertence (`users.id`) |
| `scopes` | VARCHAR(512) | Não | — | — |
| `expires_at` | DATETIME | Não | — | hora |
| `revoked` | TINYINT(1) | Não | 0 | — |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | hora da criação |

Índices: chave primária `PRIMARY`（id）；única `token_hash`（token_hash）；comum `idx_token_hash`（token_hash）；comum `access_token_id`（access_token_id）；comum `client_id`（client_id）；comum `user_id`（user_id）

### developers

Perfis de desenvolvedores de aplicativos. Na plataforma aberta, um desenvolvedor pode possuir vários aplicativos; o aplicativo aponta de volta pelo `developer_id`.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | chave primária autoincrementada |
| `user_id` | INT | Não | — | Conta à qual pertence (`users.id`) |
| `name` | VARCHAR(128) | Não | — | — |
| `icon` | VARCHAR(255) | Sim | NULL | — |
| `api_token_hash` | VARCHAR(128) | Sim | NULL | — |
| `status` | TINYINT(1) | Não | 1 | marcador de status |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | hora da criação |
| `updated_at` | DATETIME | Não | CURRENT_TIMESTAMP | hora da última modificação |

Índices: chave primária `PRIMARY`（id）；única `uk_user`（user_id）

### user_authorizations

Registros de autorizações concedidas por usuários a aplicativos. Servem para determinar que "já autorizado não precisa de nova confirmação" e para permitir que o usuário revogue na página de configurações.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | chave primária autoincrementada |
| `user_id` | INT | Não | — | Conta à qual pertence (`users.id`) |
| `client_id` | VARCHAR(64) | Não | — | Aplicativo ao qual pertence (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | Não | — | — |
| `created_at` | DATETIME | Não | CURRENT_TIMESTAMP | hora da criação |
| `updated_at` | DATETIME | Não | CURRENT_TIMESTAMP | hora da última modificação |

Índices: chave primária `PRIMARY`（id）；única `uk_user_client`（user_id, client_id）；comum `client_id`（client_id）

### user_app_subjects

Mapeamento do sub em nível de aplicativo. O `sub` do OIDC é gerado por aplicativo; a mesma pessoa obtém valores diferentes em aplicativos diferentes.

| Campo | Tipo | Anulável | Padrão | Descrição |
|---|---|---|---|---|
| `id` | INT | Não | — | chave primária autoincrementada |
| `user_id` | INT | Não | — | Conta à qual pertence (`users.id`) |
| `client_id` | VARCHAR(64) | Não | — | Aplicativo ao qual pertence (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | Não | — | Identificador do usuário como visto pelo aplicativo; globalmente único, não muda quando a conta é renomeada |
| `created_at` | TIMESTAMP | Sim | CURRENT_TIMESTAMP | hora da criação |

Índices: chave primária `PRIMARY`（id）；única `uq_user_client`（user_id, client_id）；única `uq_subject`（subject_id）；comum `client_id`（client_id）
