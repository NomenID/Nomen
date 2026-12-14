# Tabelle dati: OAuth e piattaforma aperta

> Questa pagina è generata da `code-scripts/docgen.php`; dopo aver modificato il codice, rigenerala e basta — le modifiche manuali verranno sovrascritte.
>
> Fonte: `database/schema.sql` e `docs-internal/docmeta/tables.json`

## OAuth e piattaforma aperta

### oauth_clients

Applicazioni OAuth. `client_id` / `client_secret`, whitelist dei callback, scope consentiti e sviluppatore proprietario sono tutti in questa tabella.

| Campo | Tipo | Nullable | Default | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `client_id` | VARCHAR(64) | No | — | Identificativo pubblico dell'applicazione, compare nei link di autorizzazione |
| `client_secret` | VARCHAR(128) | No | — | Segreto dell'applicazione; viene salvato solo l'hash; mostrato una sola volta al proprietario del sito al momento della creazione |
| `client_type` | VARCHAR(20) | No | confidential | — |
| `pkce_required` | TINYINT(1) | No | 0 | — |
| `name` | VARCHAR(128) | No | — | — |
| `icon` | VARCHAR(255) | Sì | NULL | — |
| `description` | TEXT | Sì | — | — |
| `homepage_url` | VARCHAR(512) | Sì | NULL | — |
| `logo_url` | VARCHAR(512) | Sì | NULL | — |
| `redirect_uris` | TEXT | No | — | Whitelist degli URL di callback; più voci sono separate da nuove righe e devono corrispondere byte per byte |
| `scopes` | VARCHAR(512) | No | openid profile email | — |
| `owner_id` | INT | Sì | NULL | — |
| `developer_id` | INT | Sì | NULL | Sviluppatore proprietario (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Sì | NULL | Quale BotKey l'ha creata (salva `bot_keys.key_uid`); i contenuti creati da questa BotKey vengono attribuiti a essa |
| `status` | TINYINT(1) | No | 1 | Indicatore di stato |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Data di creazione |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Data dell'ultima modifica |

Indici: chiave primaria `PRIMARY` (id); univoco `client_id` (client_id); normale `idx_client_id` (client_id); normale `owner_id` (owner_id); normale `idx_developer_id` (developer_id)

### oauth_authorization_codes

Codici di autorizzazione monouso. Validi 10 minuti; vengono invalidati immediatamente quando vengono scambiati con un token; ogni codice può essere usato una sola volta.

| Campo | Tipo | Nullable | Default | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `code` | VARCHAR(128) | No | — | — |
| `client_id` | VARCHAR(64) | No | — | Applicazione proprietaria (`oauth_clients.client_id`) |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `redirect_uri` | VARCHAR(512) | No | — | — |
| `scopes` | VARCHAR(512) | No | — | — |
| `code_challenge` | VARCHAR(256) | Sì | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Sì | NULL | — |
| `nonce` | VARCHAR(255) | Sì | NULL | — |
| `expires_at` | DATETIME | No | — | Data |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Data di creazione |

Indici: chiave primaria `PRIMARY` (id); univoco `code` (code); normale `idx_code` (code); normale `idx_expires` (expires_at); normale `client_id` (client_id); normale `user_id` (user_id)

### oauth_access_tokens

Token di accesso emessi. Nella tabella c'è solo l'hash; il testo in chiaro viene restituito all'applicazione una sola volta, al momento dell'emissione.

| Campo | Tipo | Nullable | Default | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `token_hash` | VARCHAR(128) | No | — | — |
| `client_id` | VARCHAR(64) | No | — | Applicazione proprietaria (`oauth_clients.client_id`) |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `scopes` | VARCHAR(512) | No | — | — |
| `expires_at` | DATETIME | No | — | Data |
| `revoked` | TINYINT(1) | No | 0 | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Data di creazione |

Indici: chiave primaria `PRIMARY` (id); univoco `token_hash` (token_hash); normale `idx_token_hash` (token_hash); normale `idx_expires` (expires_at); normale `client_id` (client_id); normale `user_id` (user_id)

### oauth_refresh_tokens

Token di aggiornamento (refresh). Anche qui viene salvato solo l'hash; al primo refresh quello vecchio viene invalidato subito e ne viene emesso uno nuovo.

| Campo | Tipo | Nullable | Default | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `token_hash` | VARCHAR(128) | No | — | — |
| `access_token_id` | INT | No | — | — |
| `client_id` | VARCHAR(64) | No | — | Applicazione proprietaria (`oauth_clients.client_id`) |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `scopes` | VARCHAR(512) | No | — | — |
| `expires_at` | DATETIME | No | — | Data |
| `revoked` | TINYINT(1) | No | 0 | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Data di creazione |

Indici: chiave primaria `PRIMARY` (id); univoco `token_hash` (token_hash); normale `idx_token_hash` (token_hash); normale `access_token_id` (access_token_id); normale `client_id` (client_id); normale `user_id` (user_id)

### developers

Profili degli sviluppatori di applicazioni. Nella piattaforma aperta uno sviluppatore può possedere più applicazioni; le applicazioni puntano di nuovo a lui tramite `developer_id`.

| Campo | Tipo | Nullable | Default | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `name` | VARCHAR(128) | No | — | — |
| `icon` | VARCHAR(255) | Sì | NULL | — |
| `api_token_hash` | VARCHAR(128) | Sì | NULL | — |
| `status` | TINYINT(1) | No | 1 | Indicatore di stato |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Data di creazione |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Data dell'ultima modifica |

Indici: chiave primaria `PRIMARY` (id); univoco `uk_user` (user_id)

### user_authorizations

Registri delle autorizzazioni concesse dagli utenti alle applicazioni. Servono a stabilire che "se già autorizzato non serve confermare di nuovo" e a permettere agli utenti di revocare nella pagina delle impostazioni.

| Campo | Tipo | Nullable | Default | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `client_id` | VARCHAR(64) | No | — | Applicazione proprietaria (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | No | — | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Data di creazione |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Data dell'ultima modifica |

Indici: chiave primaria `PRIMARY` (id); univoco `uk_user_client` (user_id, client_id); normale `client_id` (client_id)

### user_app_subjects

Mapping del sub a livello di applicazione. Il `sub` di OIDC viene generato per applicazione; la stessa persona ottiene valori diversi in applicazioni diverse.

| Campo | Tipo | Nullable | Default | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `client_id` | VARCHAR(64) | No | — | Applicazione proprietaria (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | No | — | Numero utente visibile a quell'applicazione; univoco a livello globale e non cambia quando l'account viene rinominato |
| `created_at` | TIMESTAMP | Sì | CURRENT_TIMESTAMP | Data di creazione |

Indici: chiave primaria `PRIMARY` (id); univoco `uq_user_client` (user_id, client_id); univoco `uq_subject` (subject_id); normale `client_id` (client_id)