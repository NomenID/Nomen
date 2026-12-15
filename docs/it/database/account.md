# Tabelle del database: account e identità

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali vengono sovrascritte.
>
> Sorgente: `database/schema.sql` e `docs-internal/docmeta/tables.json`

## Account e identità

### users

Tabella principale degli account. Una riga per account; hash della password, stato, ruolo e interruttore TOTP stanno tutti qui.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `unid` | CHAR(26) | No | — | Identificatore pubblico (ULID di 26 caratteri; solo questo è mostrato nell'interfaccia) |
| `oauth_id` | VARCHAR(100) | Sì | NULL | ID esterno rimasto da un vecchio accesso di terze parti; le integrazioni successive passano da `user_identities` |
| `username` | VARCHAR(32) | No | — | Nome di accesso, unico; l'interfaccia preferisce mostrare `display_name` |
| `email` | VARCHAR(255) | Sì | NULL | Email principale (colonna legacy; i dati reali delle email multiple stanno in `user_emails`) |
| `country` | CHAR(2) | Sì | NULL | Codice paese / regione; raccolto solo quando la funzione opzionale `country` è attiva |
| `birth_date` | DATE | Sì | NULL | Data di nascita; partecipa alla determinazione dell'età del consenso |
| `gender` | VARCHAR(30) | Sì | NULL | Genere; i valori ammessi sono definiti in `config/genders.php` |
| `locale` | VARCHAR(16) | Sì | NULL | Preferenza linguistica dell'account; ha priorità sulla lingua del browser |
| `skin` | VARCHAR(32) | Sì | NULL | Skin scelto dall'account; i dispositivi non connessi usano lo skin predefinito del sito |
| `timezone` | VARCHAR(64) | Sì | NULL | Fuso orario personale (nome IANA); se vuoto, segue il fuso orario del sito da `config/time.php` |
| `dashboard_order` | TEXT | Sì | — | — |
| `admin_columns` | TEXT | Sì | — | Preferenza di colonne per l'elenco utenti nel pannello di amministrazione (array JSON); letta solo nell'area di amministrazione, non influisce sul frontend |
| `password_hash` | VARCHAR(255) | No | '' | Hash della password (salato con il pepper di `config/app.php`) |
| `display_name` | VARCHAR(64) | Sì | NULL | Nome visualizzato; se vuoto, l'interfaccia torna al nome utente |
| `avatar` | VARCHAR(512) | Sì | NULL | URL dell'avatar; quelli caricati finiscono in `public/assets/avatars/` |
| `bio` | TEXT | Sì | — | Bio del profilo |
| `email_verified` | TINYINT(1) | No | 0 | Se l'email principale è verificata; gli account non verificati sono bloccati su `/activate` |
| `email_send_disabled` | TINYINT(1) | No | 0 | — |
| `email_verify_token` | VARCHAR(64) | Sì | NULL | Token di attivazione della registrazione (monouso) |
| `email_verify_token_expires_at` | DATETIME | Sì | NULL | Scadenza del token di attivazione |
| `email_verify_last_sent_at` | DATETIME | Sì | NULL | Ultimo reinvio dell'email di attivazione; usato per la limitazione della frequenza |
| `pending_email` | VARCHAR(255) | Sì | NULL | Il nuovo indirizzo tenuto da parte durante il cambio email; scritto in `user_emails` solo dopo la verifica |
| `pending_email_token` | VARCHAR(64) | Sì | NULL | Token di conferma per il cambio email |
| `pending_email_token_expires_at` | DATETIME | Sì | NULL | Scadenza del token di cambio email |
| `status` | TINYINT(1) | No | 1 | 1 attivo, 0 disattivato; gli account disattivati sono sempre rifiutati all'accesso |
| `role` | ENUM('USER','ADMIN') | No | user | `user` o `admin` |
| `created_by` | INT | Sì | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | No | new_device | Politica di verifica in due passaggi: `every_login` la richiede a ogni accesso, `new_device` solo su nuovi dispositivi |
| `two_factor_disabled` | TINYINT(1) | No | 0 | — |
| `last_login_at` | DATETIME | Sì | NULL | Ultimo accesso; scritto solo quando l'accesso riesce |
| `last_login_ip` | VARCHAR(45) | Sì | NULL | Ultimo IP di accesso |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Ora di creazione |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Ora dell'ultima modifica |
| `password_reset_code` | VARCHAR(6) | Sì | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Sì | NULL | Ora |

Indici: unico `uk_unid` (unid); chiave primaria `PRIMARY` (id); unico `username` (username); unico `email` (email); unico `uk_oauth_id` (oauth_id); normale `idx_email` (email); normale `idx_username` (username); normale `idx_email_verify_token` (email_verify_token); normale `idx_pending_email_token` (pending_email_token); normale `idx_created_by` (created_by)

### user_activity

Ultima attività e IP. Scritta dalle richieste connesse secondo l'intervallo di limitazione in `config/activity.php`; anche l'elenco online del pannello di amministrazione legge questa tabella e non tocca `users.updated_at`.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `last_active_at` | DATETIME | No | — | Ora |
| `last_active_ip` | VARCHAR(45) | Sì | NULL | IP all'ultima attività; mostrato solo nella pagina di dettaglio dell'amministrazione |

Indici: chiave primaria `PRIMARY` (user_id); normale `idx_last_active` (last_active_at)

### user_emails

Le email di un account. Un account può avere più email, una delle quali principale; accesso, notifiche e recupero consultano tutti lo stato di verifica qui.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `email` | VARCHAR(255) | No | — | — |
| `is_primary` | TINYINT(1) | No | 0 | — |
| `verified` | TINYINT(1) | No | 0 | — |
| `verify_token` | VARCHAR(64) | Sì | NULL | — |
| `verify_token_expires_at` | DATETIME | Sì | NULL | Ora |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Ora di creazione |
| `verified_at` | DATETIME | Sì | NULL | Ora |
| `secondary_email` | VARCHAR(255) | Sì | — | — |

Indici: chiave primaria `PRIMARY` (id); unico `uniq_user_email` (user_id, email); unico `uniq_secondary_email` (secondary_email); normale `idx_email` (email)

### pending_registrations

Registrazioni in attesa di attivazione. Tenute qui dopo aver compilato il modulo di registrazione e prima di cliccare sul link di attivazione; eliminate dopo l'attivazione o la scadenza.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | BIGINT | No | — | Chiave primaria auto-incrementale |
| `email` | VARCHAR(255) | No | — | — |
| `username` | VARCHAR(32) | No | — | — |
| `password_hash` | VARCHAR(255) | No | — | Hash della password (salato con il pepper di `config/app.php`) |
| `country` | CHAR(2) | Sì | NULL | — |
| `birth_date` | DATE | Sì | NULL | — |
| `gender` | VARCHAR(30) | Sì | NULL | — |
| `is_under_16` | TINYINT(1) | No | 0 | — |
| `code_hash` | CHAR(128) | No | — | — |
| `attempts` | TINYINT | No | 0 | — |
| `last_sent_at` | DATETIME | Sì | NULL | Ora |
| `expires_at` | DATETIME | No | — | Ora |
| `ip_address` | VARCHAR(45) | Sì | NULL | IP del client |
| `user_agent` | VARCHAR(500) | Sì | NULL | User agent del client |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Ora di creazione |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Ora dell'ultima modifica |

Indici: chiave primaria `PRIMARY` (id); unico `uk_email` (email); normale `idx_expires` (expires_at)

### user_devices

Dispositivi che hanno effettuato l'accesso. Distinti per `device_id`; registrano IP e UA, e un `trusted_at` non vuoto significa che l'amministratore del sito o l'utente si è fidato di questo dispositivo.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `device_id` | VARCHAR(64) | No | — | — |
| `device_name` | VARCHAR(200) | No | '' | — |
| `ip_address` | VARCHAR(45) | No | '' | IP del client |
| `user_agent` | TEXT | Sì | — | User agent del client |
| `first_seen_at` | TIMESTAMP | Sì | CURRENT_TIMESTAMP | Ora |
| `last_seen_at` | TIMESTAMP | Sì | NULL | Ora |
| `trusted_at` | TIMESTAMP | Sì | NULL | Ora |

Indici: chiave primaria `PRIMARY` (id); unico `uk_device` (user_id, device_id)

### user_biometrics

Credenziali WebAuthn / biometriche. La chiave pubblica è qui, quella privata resta sul dispositivo dell'utente, e l'accesso esegue una verifica della firma.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | BIGINT | No | — | Chiave primaria auto-incrementale |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `credential_id` | TEXT | No | — | — |
| `public_key` | TEXT | No | — | — |
| `sign_count` | INT | Sì | 0 | — |
| `transports` | TEXT | Sì | — | — |
| `device_type` | VARCHAR(50) | Sì | NULL | — |
| `revoked` | TINYINT | Sì | 0 | — |
| `created_at` | DATETIME | Sì | CURRENT_TIMESTAMP | Ora di creazione |

Indici: chiave primaria `PRIMARY` (id); normale `idx_user_id` (user_id)

### user_totp_secrets

Segreti e stato di attivazione della verifica in due passaggi (TOTP). I segreti stanno in una tabella separata; cancellare una riga equivale a spegnere la verifica in due passaggi di quell'account.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `secret` | VARCHAR(64) | No | — | — |
| `verified` | TINYINT(1) | No | 0 | — |
| `created_at` | TIMESTAMP | Sì | CURRENT_TIMESTAMP | Ora di creazione |
| `updated_at` | TIMESTAMP | Sì | CURRENT_TIMESTAMP | Ora dell'ultima modifica |

Indici: chiave primaria `PRIMARY` (id); unico `uk_user` (user_id)

### user_recovery_codes

Codici di recupero di riserva. Ogni codice si usa una sola volta; dopo l'uso viene segnata l'ora, e quando finiscono tutti bisogna generarne di nuovi.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `code_hash` | VARCHAR(255) | No | — | — |
| `batch_id` | VARCHAR(32) | No | — | — |
| `used_at` | TIMESTAMP | Sì | NULL | Ora |
| `created_at` | TIMESTAMP | Sì | CURRENT_TIMESTAMP | Ora di creazione |

Indici: chiave primaria `PRIMARY` (id); normale `idx_user` (user_id); normale `idx_user_used` (user_id, used_at); normale `idx_batch` (batch_id)

### user_temp_keys

Chiavi temporanee. Credenziali monouso rilasciate per le situazioni in cui digitare la password è scomodo; scadono e smettono di funzionare.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `id` | INT | No | — | Chiave primaria auto-incrementale |
| `user_id` | INT | No | — | Account proprietario (`users.id`) |
| `key_hash` | VARCHAR(255) | No | — | — |
| `label` | VARCHAR(50) | Sì | NULL | — |
| `expires_at` | DATETIME | No | — | Ora |
| `last_used_at` | DATETIME | Sì | NULL | Ora |
| `created_at` | DATETIME | Sì | CURRENT_TIMESTAMP | Ora di creazione |

Indici: chiave primaria `PRIMARY` (id); normale `idx_user_temp_keys_user` (user_id); normale `idx_user_temp_keys_expires` (expires_at)

### user_groups

Appartenenza degli utenti ai gruppi di permessi. Un utente può stare in più gruppi contemporaneamente e le capacità si uniscono; i gruppi impliciti (`*` / `user`) non sono scritti qui.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `user_id` | INT | No | — | ID dell'account, corrisponde a `users.id` |
| `grp` | VARCHAR(64) | No | — | Nome del gruppo. I gruppi e le loro concessioni predefinite sono definiti in `config/permissions.php` |
| `granted_by` | INT | No | 0 | ID dell'account che ha fatto la concessione; 0 significa scritto dall'installer o dalla riga di comando |
| `granted_at` | TIMESTAMP | No | CURRENT_TIMESTAMP | Ora della concessione |

Indici: chiave primaria `PRIMARY` (user_id, grp); normale `idx_user_groups_grp` (grp)

### group_rules

Regole di override scritte dalla pagina «Permessi» del pannello di amministrazione; hanno priorità sui valori predefiniti di `config/permissions.php`, e cancellare una riga torna alla configurazione.

> `allowed` = 0 è un rifiuto esplicito e prevale sul permesso di qualsiasi altro gruppo.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | No | — | Nome del gruppo |
| `ability` | VARCHAR(128) | No | — | Nome della capacità, es. `users.manage`; supporta anche i jolly `*` e `users.*` |
| `allowed` | TINYINT | No | 1 | 1 permesso, 0 rifiutato |
| `updated_at` | TIMESTAMP | No | CURRENT_TIMESTAMP | Ora dell'ultima modifica |

Indici: chiave primaria `PRIMARY` (grp, ability)

### permission_groups

Gruppi di permessi personalizzati creati nella pagina “Permessi” del pannello; i gruppi predefiniti restano definiti in `config/permissions.php`.

> Le appartenenze sono in `user_groups`, le regole di capacità in `group_rules`; si possono eliminare solo i gruppi vuoti.

| Colonna | Tipo | Nullabile | Predefinito | Descrizione |
|---|---|---|---|---|
| `name` | VARCHAR(64) | No | — | Nome del gruppo, univoco; lettere minuscole, cifre e trattini |
| `label` | VARCHAR(191) | No | — | Nome del gruppo mostrato nel pannello di amministrazione |
| `created_by` | INT | No | 0 | id dell'account creatore |
| `created_at` | TIMESTAMP | No | CURRENT_TIMESTAMP | Ora di creazione |

Indici: chiave primaria `PRIMARY` (name)
