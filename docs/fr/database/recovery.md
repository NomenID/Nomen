# Tables de base de données : récupération de compte et famille

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles seront écrasées.
>
> Source : `database/schema.sql` et `docs-internal/docmeta/tables.json`

## Récupération de compte et famille

### account_recovery_requests

Tickets de récupération de compte. Les informations renseignées par l'utilisateur, les justificatifs téléversés, le résultat de la vérification de l'administrateur et le jeton de récupération à usage unique se trouvent tous ici.

| Colonne | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire à incrémentation automatique |
| `unid` | CHAR(26) | Non | — | Identifiant public (ULID de 26 caractères ; c'est le seul affiché dans l'interface) |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `username` | VARCHAR(64) | Non | — | — |
| `account_email` | VARCHAR(255) | Oui | NULL | — |
| `birth_date_input` | DATE | Oui | NULL | — |
| `gender_input` | VARCHAR(32) | Oui | NULL | — |
| `birth_date_match` | TINYINT(1) | Oui | NULL | — |
| `gender_match` | TINYINT(1) | Oui | NULL | — |
| `description` | TEXT | Oui | — | — |
| `contact_email` | VARCHAR(255) | Non | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | Non | pending | Indicateur d'état |
| `admin_note` | TEXT | Oui | — | — |
| `skip_extra_methods` | TINYINT(1) | Non | 0 | — |
| `reviewed_by` | INT | Oui | NULL | — |
| `reviewed_at` | DATETIME | Oui | NULL | Heure |
| `recovery_token_hash` | CHAR(128) | Oui | NULL | — |
| `recovery_token_expires_at` | DATETIME | Oui | NULL | Heure |
| `recovery_token_used_at` | DATETIME | Oui | NULL | Heure |
| `completed_at` | DATETIME | Oui | NULL | Heure |
| `admin_email_notify_at` | DATETIME | Oui | NULL | Heure |
| `ip_address` | VARCHAR(45) | Oui | NULL | IP du client |
| `user_agent` | VARCHAR(500) | Oui | NULL | User agent du client |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Créé le |

Index : unique `uk_unid` (unid) ; clé primaire `PRIMARY` (id) ; simple `idx_user` (user_id) ; simple `idx_status_created` (status, created_at) ; simple `idx_token` (recovery_token_hash)

### family_groups

Groupes familiaux. Utilisés uniquement lorsque la fonctionnalité facultative `guardians` est activée ; un compte de mineur appartient à un groupe familial.

| Colonne | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire à incrémentation automatique |
| `unid` | CHAR(26) | Non | — | Identifiant public (ULID de 26 caractères ; c'est le seul affiché dans l'interface) |
| `status` | VARCHAR(16) | Non | unclaimed | Indicateur d'état |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Créé le |
| `claimed_at` | DATETIME | Oui | NULL | Heure |
| `updated_at` | DATETIME | Non | CURRENT_TIMESTAMP | Dernière modification |

Index : unique `uk_unid` (unid) ; clé primaire `PRIMARY` (id)

### family_members

Membres de la famille et relations de tutelle. Enregistre qui est le tuteur de qui, si l'invitation a été acceptée et si la relation a pris fin.

| Colonne | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire à incrémentation automatique |
| `group_id` | INT | Non | — | — |
| `kind` | VARCHAR(8) | Non | — | — |
| `user_id` | INT | Oui | NULL | Compte propriétaire (`users.id`) |
| `email` | VARCHAR(255) | Oui | NULL | — |
| `relationship` | VARCHAR(16) | Oui | NULL | — |
| `status` | VARCHAR(16) | Non | — | Indicateur d'état |
| `consent_at` | DATETIME | Oui | NULL | Heure |
| `release_requested_at` | DATETIME | Oui | NULL | Heure |
| `independent_at` | DATETIME | Oui | NULL | Heure |
| `independent_reason` | VARCHAR(16) | Oui | NULL | — |
| `left_at` | DATETIME | Oui | NULL | Heure |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Créé le |
| `updated_at` | DATETIME | Non | CURRENT_TIMESTAMP | Dernière modification |

Index : clé primaire `PRIMARY` (id) ; simple `idx_group` (group_id) ; simple `idx_user_kind` (user_id, kind) ; simple `idx_guardian_email` (email)
