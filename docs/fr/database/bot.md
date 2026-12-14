# Table de données : clés Bot

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code ; les modifications manuelles seront écrasées.
>
> Source : `database/schema.sql` et `docs-internal/docmeta/tables.json`

## Clés Bot

### bot_keys

Table principale de BotKey. Elle ne stocke que le hachage SHA-256 de la clé d'origine ; la plateforme, les scopes, la liste blanche des ressources et la date d'expiration se trouvent ici. Une seule clé peut couvrir plusieurs plateformes à la fois.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `key_uid` | CHAR(26) | Non | — | Identifiant public (ULID de 26 caractères), utilisé dans les adresses et les journaux ; n'expose pas le hachage |
| `token_hash` | VARCHAR(128) | Non | — | Hachage SHA-256 de la clé d'origine ; le texte en clair n'est renvoyé qu'une seule fois, à la création |
| `token_prefix` | VARCHAR(16) | Non | — | Préfixe de la clé, utilisé sur les pages pour reconnaître de quelle clé il s'agit ; ne participe pas à la validation |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `name` | VARCHAR(80) | Non | — | — |
| `audience` | VARCHAR(32) | Non | — | Plateforme principale (la première quand il y en a plusieurs) ; voir les clés de scopes pour la liste complète |
| `scopes` | TEXT | Non | — | Mappage JSON plateforme → liste de scopes, p. ex. `{"local":["site.apps.read","own"]}` ; les anciennes données sont un tableau de scopes, normalisées selon audience à la lecture |
| `resources` | TEXT | Oui | NULL | Liste blanche de ressources groupée par plateforme (JSON, p. ex. `{"space":{"sites":["my-site"]}}`) ; les anciennes données sont `{"sites":[...]}` |
| `full_access` | TINYINT(1) | Non | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Oui | NULL | Application OAuth qui l'a délivrée ; si non vide, cette clé ne peut rester que sur cette plateforme |
| `expires_at` | DATETIME | Non | — | Date |
| `last_used_at` | DATETIME | Oui | NULL | Date |
| `last_ip` | VARCHAR(45) | Oui | NULL | — |
| `revoked_at` | DATETIME | Oui | NULL | Date |
| `revoked_reason` | VARCHAR(16) | Oui | NULL | `manual` = révocation manuelle, `expired` = révocation automatique à l'expiration |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de création |
| `updated_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de dernière modification |

Index : clé primaire `PRIMARY` (id) ; unique `uk_bot_keys_uid` (key_uid) ; unique `uk_bot_keys_hash` (token_hash) ; normal `idx_bot_keys_user` (user_id) ; normal `idx_bot_keys_expires` (expires_at)

### bot_approvals

Événements d'approbation de BotKey de ce site. Le payload et le hachage sont fixés à la création ; après approbation, c'est exactement cette version qui est exécutée.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `approval_uid` | CHAR(26) | Non | — | — |
| `key_id` | INT | Non | — | — |
| `key_uid` | CHAR(26) | Non | — | — |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `audience` | VARCHAR(32) | Non | — | — |
| `scope` | VARCHAR(96) | Non | — | — |
| `action` | VARCHAR(64) | Non | — | — |
| `summary` | TEXT | Non | — | — |
| `payload` | TEXT | Non | — | — |
| `payload_hash` | CHAR(64) | Non | — | SHA-256 de l'action plus le contenu d'entrée ; l'approbation et l'exécution s'y réfèrent |
| `status` | VARCHAR(16) | Non | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Oui | NULL | — |
| `user_agent` | VARCHAR(255) | Oui | NULL | UA du client |
| `expires_at` | DATETIME | Non | — | Date |
| `decided_at` | DATETIME | Oui | NULL | Date |
| `decided_ip` | VARCHAR(45) | Oui | NULL | — |
| `executed_at` | DATETIME | Oui | NULL | Date |
| `result` | MEDIUMTEXT | Oui | NULL | — |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de création |

Index : clé primaire `PRIMARY` (id) ; unique `uk_bot_approvals_uid` (approval_uid) ; normal `idx_bot_approvals_key` (key_id) ; normal `idx_bot_approvals_user_status` (user_id, status) ; normal `idx_bot_approvals_hash` (payload_hash) ; normal `idx_bot_approvals_expires` (expires_at)

### bot_events

Journal d'événements léger de BotKey. Il enregistre les appels de clés, les approbations, les résultats d'exécution et les IP d'origine ; la clé d'origine n'est jamais stockée dans la base de données.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | BIGINT | Non | — | Clé primaire auto-incrémentée |
| `key_id` | INT | Oui | NULL | — |
| `key_uid` | CHAR(26) | Oui | NULL | — |
| `user_id` | INT | Oui | NULL | Compte propriétaire (`users.id`) |
| `audience` | VARCHAR(32) | Non | '' | — |
| `scope` | VARCHAR(96) | Non | '' | — |
| `action` | VARCHAR(64) | Non | '' | — |
| `status` | VARCHAR(16) | Non | '' | Marqueur d'état |
| `detail` | TEXT | Oui | NULL | — |
| `ip` | VARCHAR(45) | Oui | NULL | — |
| `user_agent` | VARCHAR(255) | Oui | NULL | UA du client |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de création |

Index : clé primaire `PRIMARY` (id) ; normal `idx_bot_events_user` (user_id) ; normal `idx_bot_events_key` (key_id) ; normal `idx_bot_events_created` (created_at)
