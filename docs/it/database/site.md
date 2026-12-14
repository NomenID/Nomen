# Tabelle di dati: siti e contenuti

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali verranno sovrascritte.
>
> Fonte: `database/schema.sql` e `docs-internal/docmeta/tables.json`

## Siti e contenuti

### site_settings

Impostazioni del sito modificabili dalla pagina "Impostazioni" del pannello di amministrazione. Memorizzate come coppie chiave-valore, sovrascrivono i valori predefiniti con lo stesso nome in `config/`.

| Campo | Tipo | Nullabile | Default | Descrizione |
|---|---|---|---|---|
| `k` | VARCHAR(64) | No | — | — |
| `v` | TEXT | No | — | — |

Indici: chiave primaria `PRIMARY` (k)

### app_meta

Metadati del sito. Registra la versione installata e lo stato dell'aggiornamento; `php bin/nomen upgrade` li usa per determinare se ci sono migrazioni da eseguire.

| Campo | Tipo | Nullabile | Default | Descrizione |
|---|---|---|---|---|
| `k` | VARCHAR(64) | No | — | — |
| `v` | TEXT | No | — | — |

Indici: chiave primaria `PRIMARY` (k)

### activity_logs

Registro attività. Accessi, cambio password e operazioni nel pannello di amministrazione vengono registrati qui; il pannello di amministrazione li mostra per UNID e i plugin vi scrivono tramite `ActivityLog::record`.

| Campo | Tipo | Nullabile | Default | Descrizione |
|---|---|---|---|---|
| `id` | BIGINT | No | — | chiave primaria auto-incrementale |
| `unid` | CHAR(26) | No | — | ID esterno (ULID di 26 caratteri; l'interfaccia mostra solo questo) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | No | user | — |
| `actor_id` | INT | Sì | NULL | — |
| `actor_username` | VARCHAR(64) | Sì | NULL | — |
| `action` | VARCHAR(64) | No | — | — |
| `category` | VARCHAR(32) | No | — | — |
| `level` | VARCHAR(16) | No | blue | — |
| `target_type` | VARCHAR(32) | Sì | NULL | — |
| `target_id` | VARCHAR(64) | Sì | NULL | — |
| `target_name` | VARCHAR(255) | Sì | NULL | — |
| `summary` | VARCHAR(255) | Sì | NULL | — |
| `changes` | MEDIUMTEXT | Sì | — | — |
| `ip_address` | VARCHAR(45) | Sì | NULL | IP del client |
| `user_agent` | VARCHAR(500) | Sì | NULL | UA del client |
| `device_name` | VARCHAR(100) | Sì | NULL | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | ora di creazione |

Indici: unico `uk_unid` (unid); chiave primaria `PRIMARY` (id); normale `idx_actor` (actor_type, actor_id, created_at); normale `idx_action` (action, created_at); normale `idx_category` (category, created_at); normale `idx_level` (level, created_at); normale `idx_created` (created_at)

### notifications

Notifiche interne al sito. `notification.created` viene attivato solo dopo l'inserimento della riga; l'invio dell'email dipende dall'interruttore per categoria dell'utente.

| Campo | Tipo | Nullabile | Default | Descrizione |
|---|---|---|---|---|
| `id` | BIGINT | No | — | chiave primaria auto-incrementale |
| `user_id` | INT | No | — | account proprietario (`users.id`) |
| `category` | VARCHAR(20) | No | — | — |
| `title` | VARCHAR(190) | No | — | — |
| `body` | TEXT | No | — | — |
| `link` | VARCHAR(500) | Sì | NULL | — |
| `link_text` | VARCHAR(50) | Sì | NULL | — |
| `dedupe_key` | VARCHAR(64) | Sì | NULL | — |
| `email_sent_at` | DATETIME | Sì | NULL | ora |
| `read_at` | DATETIME | Sì | NULL | ora |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | ora di creazione |

Indici: chiave primaria `PRIMARY` (id); unico `uk_user_dedupe` (user_id, dedupe_key); normale `idx_user_read` (user_id, read_at)

### user_notification_settings

Interruttori per le categorie di notifica. Nessun record significa che tutto usa i valori predefiniti; una riga viene salvata solo per le categorie modificate dall'utente.

| Campo | Tipo | Nullabile | Default | Descrizione |
|---|---|---|---|---|
| `user_id` | INT | No | — | account proprietario (`users.id`) |
| `notify_system_important` | TINYINT | No | 1 | — |
| `notify_system_general` | TINYINT | No | 0 | — |
| `notify_system_interact` | TINYINT | No | 0 | — |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | ora dell'ultima modifica |

Indici: chiave primaria `PRIMARY` (user_id)

### cache_items

Tabella usata dal driver di cache del database. Se Redis non è configurato, la cache viene salvata qui, con tempo di scadenza e valore serializzato per chiave.

| Campo | Tipo | Nullabile | Default | Descrizione |
|---|---|---|---|---|
| `k` | VARCHAR(191) | No | — | — |
| `v` | MEDIUMTEXT | No | — | — |
| `expires_at` | INT | No | — | ora |

Indici: chiave primaria `PRIMARY` (k); normale `idx_expires_at` (expires_at)

### scheduled_tasks

Stato di esecuzione delle attività pianificate. Una riga per attività, con intervallo, prossima esecuzione, lock di occupazione e ultimo risultato; tutte le colonne temporali sono timestamp Unix.

| Campo | Tipo | Nullabile | Default | Descrizione |
|---|---|---|---|---|
| `name` | VARCHAR(64) | No | — | ID dell'attività; quello del core è `core.tick`, i plugin usano `slug.name` |
| `interval_seconds` | INT | No | 300 | Intervallo dichiarato dall'attività; solo per la visualizzazione nel pannello di amministrazione — l'esecuzione effettiva dipende da `next_run_at` |
| `next_run_at` | BIGINT | No | 0 | Prossima scadenza; 0 significa che viene eseguita al prossimo heartbeat |
| `running_until` | BIGINT | No | 0 | Tempo di scadenza del lock di occupazione; 0 significa inattivo |
| `last_run_at` | BIGINT | No | 0 | Ora dell'ultima esecuzione |
| `last_finished_at` | BIGINT | No | 0 | Ora di fine dell'ultima esecuzione |
| `last_status` | VARCHAR(16) | No | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | No | '' | Messaggio d'errore dell'ultimo fallimento; viene svuotato al successo |
| `failures` | INT | No | 0 | Numero di fallimenti consecutivi; azzerato dopo un successo |

Indici: chiave primaria `PRIMARY` (name)

### scheduled_queue

Coda di attività una tantum. `Schedule::soon()` vi scrive l'ID dell'attività, il payload e la scadenza; il prossimo heartbeat la esegue. Le callback sono registrate in `schedule.handlers`; le closure non vengono memorizzate.

| Campo | Tipo | Nullabile | Default | Descrizione |
|---|---|---|---|---|
| `id` | BIGINT | No | — | chiave primaria auto-incrementale |
| `task` | VARCHAR(64) | No | — | ID dell'attività in coda, corrispondente alla callback registrata in `schedule.handlers` |
| `payload` | MEDIUMTEXT | No | — | Stringa JSON; i dati ricevuti dalla callback |
| `due_at` | BIGINT | No | 0 | Scadenza, timestamp Unix |
| `created_at` | BIGINT | No | 0 | ora di accodamento |
| `claimed_until` | BIGINT | No | 0 | Tempo di scadenza del lock di esecuzione; 0 significa inattivo |
| `status` | VARCHAR(16) | No | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | No | '' | Messaggio d'errore dell'ultimo fallimento |
| `finished_at` | BIGINT | No | 0 | Ora di fine; 0 significa che non è ancora terminata |

Indici: chiave primaria `PRIMARY` (id); normale `idx_scheduled_queue_due` (status, due_at); normale `idx_scheduled_queue_task` (task)

### scheduled_runs

Cosa ha eseguito di recente lo scheduler. Attività regolari e attività in coda vengono registrate con una riga ciascuna; `Schedule::recentRuns()` e `Schedule::running()` leggono questa tabella. I record più vecchi di 7 giorni vengono rimossi dal heartbeat.

| Campo | Tipo | Nullabile | Default | Descrizione |
|---|---|---|---|---|
| `id` | BIGINT | No | — | chiave primaria auto-incrementale |
| `task` | VARCHAR(64) | No | — | ID dell'attività |
| `kind` | VARCHAR(16) | No | task | `task` (attività regolare) / `queue` (attività in coda una tantum) |
| `started_at` | BIGINT | No | 0 | ora di inizio |
| `finished_at` | BIGINT | No | 0 | Ora di fine; 0 significa che è ancora in esecuzione |
| `status` | VARCHAR(16) | No | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | No | '' | Messaggio di errore più durata; al successo solo la durata |

Indici: chiave primaria `PRIMARY` (id); normale `idx_scheduled_runs_started` (started_at); normale `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Registrazioni di esecuzione delle migrazioni dei plugin. `php bin/nomen plugins migrate` verifica per tabella e nome file quali sono già state eseguite.

| Campo | Tipo | Nullabile | Default | Descrizione |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | No | — | — |
| `filename` | VARCHAR(191) | No | — | — |
| `applied_at` | DATETIME | No | CURRENT_TIMESTAMP | ora |

Indici: chiave primaria `PRIMARY` (plugin, filename)
