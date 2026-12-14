# Table de données : connexion via un tiers

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après une modification du code ; toute modification manuelle sera écrasée.
>
> Source : `database/schema.sql` et `docs-internal/docmeta/tables.json`

## Connexion via un tiers

### identity_providers

Configuration des fournisseurs de connexion via un tiers. GitHub / Google / Microsoft / CaelLabID sont préconfigurés ; vous pouvez aussi ajouter votre propre fournisseur OAuth2.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `slug` | VARCHAR(32) | Non | — | — |
| `name` | VARCHAR(64) | Non | — | — |
| `logo` | VARCHAR(255) | Non | '' | — |
| `type` | VARCHAR(16) | Non | oauth2 | — |
| `client_id` | VARCHAR(255) | Non | '' | Application propriétaire (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | Non | '' | — |
| `authorize_url` | VARCHAR(500) | Non | '' | — |
| `token_url` | VARCHAR(500) | Non | '' | — |
| `userinfo_url` | VARCHAR(500) | Non | '' | — |
| `emails_url` | VARCHAR(500) | Non | '' | — |
| `scopes` | VARCHAR(500) | Non | '' | — |
| `subject_field` | VARCHAR(64) | Non | sub | — |
| `email_field` | VARCHAR(64) | Non | email | — |
| `name_field` | VARCHAR(64) | Non | name | — |
| `avatar_field` | VARCHAR(64) | Non | picture | — |
| `email_verified_field` | VARCHAR(64) | Non | '' | — |
| `token_auth` | VARCHAR(8) | Non | post | — |
| `extra_authorize_params` | VARCHAR(500) | Non | '' | — |
| `enabled` | TINYINT(1) | Non | 1 | — |
| `sort_order` | INT | Non | 0 | — |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de création |
| `updated_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de dernière modification |

Index : clé primaire `PRIMARY` (id) ; unique `uk_identity_providers_slug` (slug)

### user_identities

Relation de liaison entre l'utilisateur et l'identité du tiers. Un compte peut être lié à plusieurs fournisseurs ; seules les identités dont l'e-mail est vérifié sont automatiquement fusionnées avec le compte du même e-mail.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | BIGINT | Non | — | Clé primaire auto-incrémentée |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `provider_id` | INT | Non | — | — |
| `subject` | VARCHAR(191) | Non | — | — |
| `email` | VARCHAR(255) | Oui | NULL | — |
| `display_name` | VARCHAR(191) | Oui | NULL | — |
| `avatar_url` | VARCHAR(500) | Oui | NULL | — |
| `raw` | MEDIUMTEXT | Oui | — | — |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de création |
| `updated_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de dernière modification |

Index : clé primaire `PRIMARY` (id) ; unique `uk_user_identities_provider_subject` (provider_id, subject) ; unique `uk_user_identities_user_provider` (user_id, provider_id) ; normal `idx_user_identities_user` (user_id)
