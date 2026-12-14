# Tabella dati: chiavi Bot

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice; le modifiche manuali verranno sovrascritte.
>
> Fonte: `database/schema.sql` e `docs-internal/docmeta/tables.json`

## Chiavi Bot

### bot_keys

Tabella principale di BotKey. Memorizza solo l'hash SHA-256 della chiave originale; piattaforma, scope, lista bianca delle risorse e data di scadenza sono tutti qui. Una singola chiave può coprire più piattaforme contemporaneamente.

| Campo | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `key_uid` | CHAR(26) | No | — | Identificatore pubblico (ULID di 26 caratteri), usato negli indirizzi e nei log; non espone l'hash |
| `token_hash` | VARCHAR(128) | No | — | Hash SHA-256 della chiave originale; il testo in chiaro viene restituito una sola volta, alla creazione |
| `token_prefix` | VARCHAR(16) | No | — | Prefisso della chiave, usato sulle pagine per riconoscere quale chiave è; non partecipa alla validazione |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `name` | VARCHAR(80) | No | — | — |
| `audience` | VARCHAR(32) | No | — | Piattaforma principale (la prima quando ce ne sono più); l'elenco completo sta nelle chiavi di scopes |
| `scopes` | TEXT | No | — | Mapping JSON piattaforma → elenco di scope, es. `{"local":["site.apps.read","own"]}`; i dati vecchi sono un array di scope, normalizzati in base ad audience alla lettura |
| `resources` | TEXT | Sì | NULL | Lista bianca delle risorse raggruppata per piattaforma (JSON, es. `{"space":{"sites":["my-site"]}}`); i dati vecchi sono `{"sites":[...]}` |
| `full_access` | TINYINT(1) | No | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Sì | NULL | Quale applicazione OAuth l'ha emessa; se non vuoto, questa chiave può restare solo su quella piattaforma |
| `expires_at` | DATETIME | No | — | Data |
| `last_used_at` | DATETIME | Sì | NULL | Data |
| `last_ip` | VARCHAR(45) | Sì | NULL | — |
| `revoked_at` | DATETIME | Sì | NULL | Data |
| `revoked_reason` | VARCHAR(16) | Sì | NULL | `manual` = revocata manualmente, `expired` = revocata automaticamente alla scadenza |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Data di creazione |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Data dell'ultima modifica |

Indici: chiave primaria `PRIMARY` (id); unico `uk_bot_keys_uid` (key_uid); unico `uk_bot_keys_hash` (token_hash); normale `idx_bot_keys_user` (user_id); normale `idx_bot_keys_expires` (expires_at)

### bot_approvals

Eventi di approvazione di BotKey di questo sito. Il payload e l'hash sono fissati alla creazione; dopo l'approvazione viene eseguita esattamente questa versione.

| Campo | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `approval_uid` | CHAR(26) | No | — | — |
| `key_id` | INT | No | — | — |
| `key_uid` | CHAR(26) | No | — | — |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `audience` | VARCHAR(32) | No | — | — |
| `scope` | VARCHAR(96) | No | — | — |
| `action` | VARCHAR(64) | No | — | — |
| `summary` | TEXT | No | — | — |
| `payload` | TEXT | No | — | — |
| `payload_hash` | CHAR(64) | No | — | SHA-256 dell'azione più il contenuto in ingresso; sia l'approvazione che l'esecuzione fanno riferimento a esso |
| `status` | VARCHAR(16) | No | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Sì | NULL | — |
| `user_agent` | VARCHAR(255) | Sì | NULL | UA del client |
| `expires_at` | DATETIME | No | — | Data |
| `decided_at` | DATETIME | Sì | NULL | Data |
| `decided_ip` | VARCHAR(45) | Sì | NULL | — |
| `executed_at` | DATETIME | Sì | NULL | Data |
| `result` | MEDIUMTEXT | Sì | NULL | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Data di creazione |

Indici: chiave primaria `PRIMARY` (id); unico `uk_bot_approvals_uid` (approval_uid); normale `idx_bot_approvals_key` (key_id); normale `idx_bot_approvals_user_status` (user_id, status); normale `idx_bot_approvals_hash` (payload_hash); normale `idx_bot_approvals_expires` (expires_at)

### bot_events

Registro eventi leggero di BotKey. Registra chiamate di chiave, approvazioni, risultati di esecuzione e IP di origine; la chiave originale non viene mai salvata nel database.

| Campo | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | BIGINT | No | — | Chiave primaria auto-incrementale |
| `key_id` | INT | Sì | NULL | — |
| `key_uid` | CHAR(26) | Sì | NULL | — |
| `user_id` | INT | Sì | NULL | Account proprietario (`users.id`) |
| `audience` | VARCHAR(32) | No | '' | — |
| `scope` | VARCHAR(96) | No | '' | — |
| `action` | VARCHAR(64) | No | '' | — |
| `status` | VARCHAR(16) | No | '' | Indicatore di stato |
| `detail` | TEXT | Sì | NULL | — |
| `ip` | VARCHAR(45) | Sì | NULL | — |
| `user_agent` | VARCHAR(255) | Sì | NULL | UA del client |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Data di creazione |

Indici: chiave primaria `PRIMARY` (id); normale `idx_bot_events_user` (user_id); normale `idx_bot_events_key` (key_id); normale `idx_bot_events_created` (created_at)
