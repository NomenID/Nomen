# Tabelle del database: recupero account e famiglia

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice: le modifiche manuali verranno sovrascritte.
>
> Fonte: `database/schema.sql` e `docs-internal/docmeta/tables.json`

## Recupero account e famiglia

### account_recovery_requests

Ticket per il recupero dell'account. I dati inseriti dall'utente, le prove caricate, l'esito della revisione dell'amministratore e il token di recupero monouso si trovano tutti qui.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `unid` | CHAR(26) | No | — | Identificatore pubblico (ULID di 26 caratteri; è l'unico mostrato nell'interfaccia) |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `username` | VARCHAR(64) | No | — | — |
| `account_email` | VARCHAR(255) | Sì | NULL | — |
| `birth_date_input` | DATE | Sì | NULL | — |
| `gender_input` | VARCHAR(32) | Sì | NULL | — |
| `birth_date_match` | TINYINT(1) | Sì | NULL | — |
| `gender_match` | TINYINT(1) | Sì | NULL | — |
| `description` | TEXT | Sì | — | — |
| `contact_email` | VARCHAR(255) | No | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | No | pending | Indicatore di stato |
| `admin_note` | TEXT | Sì | — | — |
| `skip_extra_methods` | TINYINT(1) | No | 0 | — |
| `reviewed_by` | INT | Sì | NULL | — |
| `reviewed_at` | DATETIME | Sì | NULL | Ora |
| `recovery_token_hash` | CHAR(128) | Sì | NULL | — |
| `recovery_token_expires_at` | DATETIME | Sì | NULL | Ora |
| `recovery_token_used_at` | DATETIME | Sì | NULL | Ora |
| `completed_at` | DATETIME | Sì | NULL | Ora |
| `admin_email_notify_at` | DATETIME | Sì | NULL | Ora |
| `ip_address` | VARCHAR(45) | Sì | NULL | IP del client |
| `user_agent` | VARCHAR(500) | Sì | NULL | User agent del client |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Creato il |

Indici: univoco `uk_unid` (unid); chiave primaria `PRIMARY` (id); normale `idx_user` (user_id); normale `idx_status_created` (status, created_at); normale `idx_token` (recovery_token_hash)

### family_groups

Gruppi familiari. Usati solo quando la funzione facoltativa `guardians` è attiva; un account di un minore appartiene a un gruppo familiare.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `unid` | CHAR(26) | No | — | Identificatore pubblico (ULID di 26 caratteri; è l'unico mostrato nell'interfaccia) |
| `status` | VARCHAR(16) | No | unclaimed | Indicatore di stato |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Creato il |
| `claimed_at` | DATETIME | Sì | NULL | Ora |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Ultima modifica |

Indici: univoco `uk_unid` (unid); chiave primaria `PRIMARY` (id)

### family_members

Membri della famiglia e rapporti di tutela. Registra chi è il tutore di chi, se l'invito è stato accettato e se il rapporto è terminato.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `group_id` | INT | No | — | — |
| `kind` | VARCHAR(8) | No | — | — |
| `user_id` | INT | Sì | NULL | Account proprietario (`users.id`) |
| `email` | VARCHAR(255) | Sì | NULL | — |
| `relationship` | VARCHAR(16) | Sì | NULL | — |
| `status` | VARCHAR(16) | No | — | Indicatore di stato |
| `consent_at` | DATETIME | Sì | NULL | Ora |
| `release_requested_at` | DATETIME | Sì | NULL | Ora |
| `independent_at` | DATETIME | Sì | NULL | Ora |
| `independent_reason` | VARCHAR(16) | Sì | NULL | — |
| `left_at` | DATETIME | Sì | NULL | Ora |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Creato il |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Ultima modifica |

Indici: chiave primaria `PRIMARY` (id); normale `idx_group` (group_id); normale `idx_user_kind` (user_id, kind); normale `idx_guardian_email` (email)
