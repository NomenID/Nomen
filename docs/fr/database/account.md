# Tables de la base de données : comptes et identité

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles sont écrasées.
>
> Source : `database/schema.sql` et `docs-internal/docmeta/tables.json`

## Comptes et identité

### users

Table principale des comptes. Une ligne par compte ; le hachage du mot de passe, le statut, le rôle et l'interrupteur TOTP se trouvent tous ici.

| Colonne | Type | Nullable | Par défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `unid` | CHAR(26) | Non | — | Identifiant public (ULID de 26 caractères ; c'est le seul affiché dans l'interface) |
| `oauth_id` | VARCHAR(100) | Oui | NULL | ID externe laissé par une ancienne connexion tierce ; les intégrations ultérieures passent par `user_identities` |
| `username` | VARCHAR(32) | Non | — | Nom de connexion, unique ; l'interface préfère afficher `display_name` |
| `email` | VARCHAR(255) | Oui | NULL | E-mail principal (colonne héritée ; les vraies données multi-e-mails sont dans `user_emails`) |
| `country` | CHAR(2) | Oui | NULL | Code pays / région ; collecté uniquement lorsque la fonctionnalité optionnelle `country` est activée |
| `birth_date` | DATE | Oui | NULL | Date de naissance ; utilisée dans la vérification de l'âge du consentement |
| `gender` | VARCHAR(30) | Oui | NULL | Genre ; les valeurs autorisées sont définies dans `config/genders.php` |
| `locale` | VARCHAR(16) | Oui | NULL | Préférence de langue du compte ; a priorité sur la langue du navigateur |
| `skin` | VARCHAR(32) | Oui | NULL | Skin choisi par le compte ; les appareils non connectés utilisent le skin par défaut du site |
| `timezone` | VARCHAR(64) | Oui | NULL | Fuseau horaire personnel (nom IANA) ; s'il est vide, il suit le fuseau horaire du site depuis `config/time.php` |
| `dashboard_order` | TEXT | Oui | — | — |
| `admin_columns` | TEXT | Oui | — | Préférence de colonnes pour la liste des utilisateurs dans le panneau d'administration (tableau JSON) ; lue uniquement dans la zone d'administration, sans effet sur le front-end |
| `password_hash` | VARCHAR(255) | Non | '' | Hachage du mot de passe (salé avec le pepper de `config/app.php`) |
| `display_name` | VARCHAR(64) | Oui | NULL | Nom d'affichage ; s'il est vide, l'interface revient au nom d'utilisateur |
| `avatar` | VARCHAR(512) | Oui | NULL | URL de l'avatar ; les avatars téléversés sont stockés sous `public/assets/avatars/` |
| `bio` | TEXT | Oui | — | Bio du profil |
| `email_verified` | TINYINT(1) | Non | 0 | Si l'e-mail principal est vérifié ; les comptes non vérifiés sont bloqués à `/activate` |
| `email_send_disabled` | TINYINT(1) | Non | 0 | — |
| `email_verify_token` | VARCHAR(64) | Oui | NULL | Jeton d'activation de l'inscription (à usage unique) |
| `email_verify_token_expires_at` | DATETIME | Oui | NULL | Date d'expiration du jeton d'activation |
| `email_verify_last_sent_at` | DATETIME | Oui | NULL | Dernier envoi de l'e-mail d'activation ; utilisé pour la limitation de débit |
| `pending_email` | VARCHAR(255) | Oui | NULL | La nouvelle adresse conservée lors du changement d'e-mail ; écrite dans `user_emails` uniquement après vérification |
| `pending_email_token` | VARCHAR(64) | Oui | NULL | Jeton de confirmation du changement d'e-mail |
| `pending_email_token_expires_at` | DATETIME | Oui | NULL | Date d'expiration du jeton de changement d'e-mail |
| `status` | TINYINT(1) | Non | 1 | 1 activé, 0 désactivé ; les comptes désactivés sont toujours refusés à la connexion |
| `role` | ENUM('USER','ADMIN') | Non | user | `user` ou `admin` |
| `created_by` | INT | Oui | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | Non | new_device | Politique de vérification en deux étapes : `every_login` l'exige à chaque connexion, `new_device` uniquement sur les nouveaux appareils |
| `two_factor_disabled` | TINYINT(1) | Non | 0 | — |
| `last_login_at` | DATETIME | Oui | NULL | Dernière heure de connexion ; écrite uniquement lors d'une connexion réussie |
| `last_login_ip` | VARCHAR(45) | Oui | NULL | Dernière IP de connexion |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Heure de création |
| `updated_at` | DATETIME | Non | CURRENT_TIMESTAMP | Heure de la dernière modification |
| `password_reset_code` | VARCHAR(6) | Oui | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Oui | NULL | Heure |

Index : unique `uk_unid` (unid) ; clé primaire `PRIMARY` (id) ; unique `username` (username) ; unique `email` (email) ; unique `uk_oauth_id` (oauth_id) ; simple `idx_email` (email) ; simple `idx_username` (username) ; simple `idx_email_verify_token` (email_verify_token) ; simple `idx_pending_email_token` (pending_email_token) ; simple `idx_created_by` (created_by)

### user_activity

Dernière heure d'activité et IP. Écrite par les requêtes connectées selon l'intervalle de limitation de `config/activity.php` ; la liste en ligne du panneau d'administration lit aussi cette table et ne modifie pas `users.updated_at`.

| Colonne | Type | Nullable | Par défaut | Description |
|---|---|---|---|---|
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `last_active_at` | DATETIME | Non | — | Heure |
| `last_active_ip` | VARCHAR(45) | Oui | NULL | IP à la dernière activité ; affichée uniquement sur la page de détail de l'administration |

Index : clé primaire `PRIMARY` (user_id) ; simple `idx_last_active` (last_active_at)

### user_emails

Les e-mails d'un compte. Un compte peut avoir plusieurs e-mails, dont un principal ; la connexion, les notifications et la récupération consultent tous le statut de vérification ici.

| Colonne | Type | Nullable | Par défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `email` | VARCHAR(255) | Non | — | — |
| `is_primary` | TINYINT(1) | Non | 0 | — |
| `verified` | TINYINT(1) | Non | 0 | — |
| `verify_token` | VARCHAR(64) | Oui | NULL | — |
| `verify_token_expires_at` | DATETIME | Oui | NULL | Heure |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Heure de création |
| `verified_at` | DATETIME | Oui | NULL | Heure |
| `secondary_email` | VARCHAR(255) | Oui | — | — |

Index : clé primaire `PRIMARY` (id) ; unique `uniq_user_email` (user_id, email) ; unique `uniq_secondary_email` (secondary_email) ; simple `idx_email` (email)

### pending_registrations

Inscriptions en attente d'activation. Conservées ici après le remplissage du formulaire d'inscription et avant le clic sur le lien d'activation ; supprimées une fois activées ou expirées.

| Colonne | Type | Nullable | Par défaut | Description |
|---|---|---|---|---|
| `id` | BIGINT | Non | — | Clé primaire auto-incrémentée |
| `email` | VARCHAR(255) | Non | — | — |
| `username` | VARCHAR(32) | Non | — | — |
| `password_hash` | VARCHAR(255) | Non | — | Hachage du mot de passe (salé avec le pepper de `config/app.php`) |
| `country` | CHAR(2) | Oui | NULL | — |
| `birth_date` | DATE | Oui | NULL | — |
| `gender` | VARCHAR(30) | Oui | NULL | — |
| `is_under_16` | TINYINT(1) | Non | 0 | — |
| `code_hash` | CHAR(128) | Non | — | — |
| `attempts` | TINYINT | Non | 0 | — |
| `last_sent_at` | DATETIME | Oui | NULL | Heure |
| `expires_at` | DATETIME | Non | — | Heure |
| `ip_address` | VARCHAR(45) | Oui | NULL | IP du client |
| `user_agent` | VARCHAR(500) | Oui | NULL | User agent du client |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Heure de création |
| `updated_at` | DATETIME | Non | CURRENT_TIMESTAMP | Heure de la dernière modification |

Index : clé primaire `PRIMARY` (id) ; unique `uk_email` (email) ; simple `idx_expires` (expires_at)

### user_devices

Appareils qui se sont connectés. Distingués par `device_id` ; l'IP et l'UA sont enregistrés, et un `trusted_at` non vide signifie que l'administrateur du site ou l'utilisateur a fait confiance à cet appareil.

| Colonne | Type | Nullable | Par défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `device_id` | VARCHAR(64) | Non | — | — |
| `device_name` | VARCHAR(200) | Non | '' | — |
| `ip_address` | VARCHAR(45) | Non | '' | IP du client |
| `user_agent` | TEXT | Oui | — | User agent du client |
| `first_seen_at` | TIMESTAMP | Oui | CURRENT_TIMESTAMP | Heure |
| `last_seen_at` | TIMESTAMP | Oui | NULL | Heure |
| `trusted_at` | TIMESTAMP | Oui | NULL | Heure |

Index : clé primaire `PRIMARY` (id) ; unique `uk_device` (user_id, device_id)

### user_biometrics

Identifiants WebAuthn / biométriques. La clé publique est stockée ici, la clé privée reste sur l'appareil de l'utilisateur, et la connexion effectue une vérification de signature.

| Colonne | Type | Nullable | Par défaut | Description |
|---|---|---|---|---|
| `id` | BIGINT | Non | — | Clé primaire auto-incrémentée |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `credential_id` | TEXT | Non | — | — |
| `public_key` | TEXT | Non | — | — |
| `sign_count` | INT | Oui | 0 | — |
| `transports` | TEXT | Oui | — | — |
| `device_type` | VARCHAR(50) | Oui | NULL | — |
| `revoked` | TINYINT | Oui | 0 | — |
| `created_at` | DATETIME | Oui | CURRENT_TIMESTAMP | Heure de création |

Index : clé primaire `PRIMARY` (id) ; simple `idx_user_id` (user_id)

### user_totp_secrets

Clés et état d'activation de la vérification en deux étapes (TOTP). Les clés sont dans une table séparée ; supprimer une ligne équivaut à désactiver la vérification en deux étapes de ce compte.

| Colonne | Type | Nullable | Par défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `secret` | VARCHAR(64) | Non | — | — |
| `verified` | TINYINT(1) | Non | 0 | — |
| `created_at` | TIMESTAMP | Oui | CURRENT_TIMESTAMP | Heure de création |
| `updated_at` | TIMESTAMP | Oui | CURRENT_TIMESTAMP | Heure de la dernière modification |

Index : clé primaire `PRIMARY` (id) ; unique `uk_user` (user_id)

### user_recovery_codes

Codes de récupération de secours. Chaque code ne sert qu'une fois ; l'heure est marquée après usage, et quand tous sont épuisés, il faut en générer de nouveaux.

| Colonne | Type | Nullable | Par défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `code_hash` | VARCHAR(255) | Non | — | — |
| `batch_id` | VARCHAR(32) | Non | — | — |
| `used_at` | TIMESTAMP | Oui | NULL | Heure |
| `created_at` | TIMESTAMP | Oui | CURRENT_TIMESTAMP | Heure de création |

Index : clé primaire `PRIMARY` (id) ; simple `idx_user` (user_id) ; simple `idx_user_used` (user_id, used_at) ; simple `idx_batch` (batch_id)

### user_temp_keys

Clés temporaires. Identifiants à usage unique délivrés pour les situations où la saisie du mot de passe est peu pratique ; ils expirent et cessent de fonctionner.

| Colonne | Type | Nullable | Par défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `key_hash` | VARCHAR(255) | Non | — | — |
| `label` | VARCHAR(50) | Oui | NULL | — |
| `expires_at` | DATETIME | Non | — | Heure |
| `last_used_at` | DATETIME | Oui | NULL | Heure |
| `created_at` | DATETIME | Oui | CURRENT_TIMESTAMP | Heure de création |

Index : clé primaire `PRIMARY` (id) ; simple `idx_user_temp_keys_user` (user_id) ; simple `idx_user_temp_keys_expires` (expires_at)

### user_groups

Appartenance des utilisateurs aux groupes de permissions. Un utilisateur peut être dans plusieurs groupes à la fois et les capacités s'additionnent ; les groupes implicites (`*` / `user`) ne sont pas écrits ici.

| Colonne | Type | Nullable | Par défaut | Description |
|---|---|---|---|---|
| `user_id` | INT | Non | — | ID du compte, correspond à `users.id` |
| `grp` | VARCHAR(64) | Non | — | Nom du groupe. Les groupes et leurs octrois par défaut sont définis dans `config/permissions.php` |
| `granted_by` | INT | Non | 0 | ID du compte ayant effectué l'octroi ; 0 signifie que l'installateur ou la ligne de commande l'a écrit |
| `granted_at` | TIMESTAMP | Non | CURRENT_TIMESTAMP | Heure de l'octroi |

Index : clé primaire `PRIMARY` (user_id, grp) ; simple `idx_user_groups_grp` (grp)

### group_rules

Règles de remplacement écrites depuis la page « Permissions » du panneau d'administration ; elles ont priorité sur les valeurs par défaut de `config/permissions.php`, et supprimer une ligne revient à la configuration.

> `allowed` = 0 est un refus explicite et l'emporte sur l'autorisation de tout autre groupe.

| Colonne | Type | Nullable | Par défaut | Description |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | Non | — | Nom du groupe |
| `ability` | VARCHAR(128) | Non | — | Nom de la capacité, p. ex. `users.manage` ; les jokers `*` et `users.*` sont aussi pris en charge |
| `allowed` | TINYINT | Non | 1 | 1 autorisé, 0 refusé |
| `updated_at` | TIMESTAMP | Non | CURRENT_TIMESTAMP | Heure de la dernière modification |

Index : clé primaire `PRIMARY` (grp, ability)

### permission_groups

Groupes de permissions personnalisés créés dans la page « Permissions » de l'administration ; les groupes intégrés sont toujours définis dans `config/permissions.php`.

> L'appartenance est dans `user_groups` et les règles de capacité dans `group_rules` ; seuls les groupes vides peuvent être supprimés.

| Colonne | Type | Nullable | Par défaut | Description |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Non | — | Nom du groupe, unique ; lettres minuscules, chiffres et tirets |
| `label` | VARCHAR(191) | Non | — | Nom du groupe affiché dans l'administration |
| `created_by` | INT | Non | 0 | id du compte créateur |
| `created_at` | TIMESTAMP | Non | CURRENT_TIMESTAMP | Date de création |

Index : clé primaire `PRIMARY` (name)
