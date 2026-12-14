# Tabella dati: accesso di terze parti

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice; le modifiche manuali verranno sovrascritte.
>
> Fonte: `database/schema.sql` e `docs-internal/docmeta/tables.json`

## Accesso di terze parti

### identity_providers

Configurazione dei provider di accesso di terze parti. GitHub / Google / Microsoft / CaelLabID sono preimpostati; puoi anche aggiungere un tuo provider OAuth2.

| Campo | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `slug` | VARCHAR(32) | No | — | — |
| `name` | VARCHAR(64) | No | — | — |
| `logo` | VARCHAR(255) | No | '' | — |
| `type` | VARCHAR(16) | No | oauth2 | — |
| `client_id` | VARCHAR(255) | No | '' | Applicazione di appartenenza (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | No | '' | — |
| `authorize_url` | VARCHAR(500) | No | '' | — |
| `token_url` | VARCHAR(500) | No | '' | — |
| `userinfo_url` | VARCHAR(500) | No | '' | — |
| `emails_url` | VARCHAR(500) | No | '' | — |
| `scopes` | VARCHAR(500) | No | '' | — |
| `subject_field` | VARCHAR(64) | No | sub | — |
| `email_field` | VARCHAR(64) | No | email | — |
| `name_field` | VARCHAR(64) | No | name | — |
| `avatar_field` | VARCHAR(64) | No | picture | — |
| `email_verified_field` | VARCHAR(64) | No | '' | — |
| `token_auth` | VARCHAR(8) | No | post | — |
| `extra_authorize_params` | VARCHAR(500) | No | '' | — |
| `enabled` | TINYINT(1) | No | 1 | — |
| `sort_order` | INT | No | 0 | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Orario di creazione |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Orario dell'ultima modifica |

Indici: chiave primaria `PRIMARY` (id); unica `uk_identity_providers_slug` (slug)

### user_identities

Relazione di collegamento tra utente e identità di terze parti. Un account può essere collegato a più provider; solo le identità con email verificata vengono unite automaticamente all'account con lo stesso email.

| Campo | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | BIGINT | No | — | Chiave primaria auto-incrementale |
| `user_id` | INT | No | — | Account di appartenenza (`users.id`) |
| `provider_id` | INT | No | — | — |
| `subject` | VARCHAR(191) | No | — | — |
| `email` | VARCHAR(255) | Sì | NULL | — |
| `display_name` | VARCHAR(191) | Sì | NULL | — |
| `avatar_url` | VARCHAR(500) | Sì | NULL | — |
| `raw` | MEDIUMTEXT | Sì | — | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Orario di creazione |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Orario dell'ultima modifica |

Indici: chiave primaria `PRIMARY` (id); unica `uk_user_identities_provider_subject` (provider_id, subject); unica `uk_user_identities_user_provider` (user_id, provider_id); normale `idx_user_identities_user` (user_id)
