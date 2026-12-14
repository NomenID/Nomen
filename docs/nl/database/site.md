# Databasetabellen: sites en inhoud

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; wijzig je de code, genereer hem dan gewoon opnieuw. Handmatige aanpassingen worden overschreven.
>
> Bronnen: `database/schema.sql` en `docs-internal/docmeta/tables.json`

## Sites en inhoud

### site_settings

Site-instellingen die kunnen worden aangepast op de pagina «Instellingen» in het beheerpaneel. Ze worden als sleutel-waardeparen opgeslagen en overschrijven gelijknamige standaardwaarden in `config/`.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Nee | — | — |
| `v` | TEXT | Nee | — | — |

Indexen: primaire sleutel `PRIMARY` (k)

### app_meta

Metagegevens van de site. Ze registreren de geïnstalleerde versie en de upgradestatus; `php bin/nomen upgrade` gebruikt ze om te bepalen of er migraties moeten worden uitgevoerd.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Nee | — | — |
| `v` | TEXT | Nee | — | — |

Indexen: primaire sleutel `PRIMARY` (k)

### activity_logs

Activiteitenlogboek. Logins, wachtwoordwijzigingen en beheerhandelingen worden hier allemaal opgeslagen; het beheerpaneel toont ze op UNID en plugins schrijven ze via `ActivityLog::record` weg.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | BIGINT | Nee | — | automatisch oplopende primaire sleutel |
| `unid` | CHAR(26) | Nee | — | extern nummer (26 tekens ULID, alleen dit wordt in de interface getoond) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | Nee | user | — |
| `actor_id` | INT | Ja | NULL | — |
| `actor_username` | VARCHAR(64) | Ja | NULL | — |
| `action` | VARCHAR(64) | Nee | — | — |
| `category` | VARCHAR(32) | Nee | — | — |
| `level` | VARCHAR(16) | Nee | blue | — |
| `target_type` | VARCHAR(32) | Ja | NULL | — |
| `target_id` | VARCHAR(64) | Ja | NULL | — |
| `target_name` | VARCHAR(255) | Ja | NULL | — |
| `summary` | VARCHAR(255) | Ja | NULL | — |
| `changes` | MEDIUMTEXT | Ja | — | — |
| `ip_address` | VARCHAR(45) | Ja | NULL | IP van de client |
| `user_agent` | VARCHAR(500) | Ja | NULL | UA van de client |
| `device_name` | VARCHAR(100) | Ja | NULL | — |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | aanmaaktijd |

Indexen: uniek `uk_unid` (unid); primaire sleutel `PRIMARY` (id); gewoon `idx_actor` (actor_type, actor_id, created_at); gewoon `idx_action` (action, created_at); gewoon `idx_category` (category, created_at); gewoon `idx_level` (level, created_at); gewoon `idx_created` (created_at)

### notifications

Sitenotificaties. `notification.created` wordt pas geactiveerd nadat de rij in de database is opgenomen; of er e-mail wordt verzonden, bepaalt de categorie-schakelaar van de gebruiker.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | BIGINT | Nee | — | automatisch oplopende primaire sleutel |
| `user_id` | INT | Nee | — | bijbehorend account (`users.id`) |
| `category` | VARCHAR(20) | Nee | — | — |
| `title` | VARCHAR(190) | Nee | — | — |
| `body` | TEXT | Nee | — | — |
| `link` | VARCHAR(500) | Ja | NULL | — |
| `link_text` | VARCHAR(50) | Ja | NULL | — |
| `dedupe_key` | VARCHAR(64) | Ja | NULL | — |
| `email_sent_at` | DATETIME | Ja | NULL | tijd |
| `read_at` | DATETIME | Ja | NULL | tijd |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | aanmaaktijd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `uk_user_dedupe` (user_id, dedupe_key); gewoon `idx_user_read` (user_id, read_at)

### user_notification_settings

Schakelaars voor notificatiecategorieën. Geen record betekent dat alles de standaardwaarden gebruikt; er wordt pas een rij opgeslagen voor een categorie die de gebruiker heeft aangepast.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `user_id` | INT | Nee | — | bijbehorend account (`users.id`) |
| `notify_system_important` | TINYINT | Nee | 1 | — |
| `notify_system_general` | TINYINT | Nee | 0 | — |
| `notify_system_interact` | TINYINT | Nee | 0 | — |
| `updated_at` | DATETIME | Nee | CURRENT_TIMESTAMP | tijd van laatste wijziging |

Indexen: primaire sleutel `PRIMARY` (user_id)

### cache_items

Tabel voor de databasecache-driver. Als Redis niet is geconfigureerd, komt de cache hier terecht; per sleutel worden de vervaltijd en de gserialiseerde waarde opgeslagen.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `k` | VARCHAR(191) | Nee | — | — |
| `v` | MEDIUMTEXT | Nee | — | — |
| `expires_at` | INT | Nee | — | tijd |

Indexen: primaire sleutel `PRIMARY` (k); gewoon `idx_expires_at` (expires_at)

### scheduled_tasks

Uitvoeringsstatus van geplande taken. Elk taak heeft één rij; de interval, de volgende uitvoertijd, het bezettingsslot en het laatste resultaat worden opgeslagen. Alle tijdkolommen zijn Unix-tijdstempels.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Nee | — | taak-id; de core gebruikt `core.tick`, plugins gebruiken `slug.name` |
| `interval_seconds` | INT | Nee | 300 | door de taak opgegeven interval, alleen voor weergave in het beheerpaneel; wanneer hij echt aan de beurt is, bepaalt `next_run_at` |
| `next_run_at` | BIGINT | Nee | 0 | volgende vervaltijd; 0 betekent dat hij bij de volgende heartbeat uitvoert |
| `running_until` | BIGINT | Nee | 0 | vervaltijd van het bezettingsslot; 0 betekent inactief |
| `last_run_at` | BIGINT | Nee | 0 | tijd waarop de vorige uitvoering begon |
| `last_finished_at` | BIGINT | Nee | 0 | tijd waarop de vorige uitvoering eindigde |
| `last_status` | VARCHAR(16) | Nee | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | Nee | '' | foutmelding van de vorige mislukking; wordt gewist bij succes |
| `failures` | INT | Nee | 0 | aantal opeenvolgende mislukkingen; wordt op nul gesteld na één succes |

Indexen: primaire sleutel `PRIMARY` (name)

### scheduled_queue

Wachtrij voor eenmalige taken. `Schedule::soon()` schrijft het taak-id, de payload en de vervaltijd hierin; de volgende heartbeat voert ze uit. Callbacks worden geregistreerd in `schedule.handlers`; closures worden niet opgeslagen.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | BIGINT | Nee | — | automatisch oplopende primaire sleutel |
| `task` | VARCHAR(64) | Nee | — | id van de wachtrijtaak, komt overeen met de in `schedule.handlers` geregistreerde callback |
| `payload` | MEDIUMTEXT | Nee | — | JSON-tekenreeks, de gegevens die de callback ontvangt |
| `due_at` | BIGINT | Nee | 0 | vervaltijd, Unix-tijdstempel |
| `created_at` | BIGINT | Nee | 0 | tijdstip van in de wachtrij plaatsen |
| `claimed_until` | BIGINT | Nee | 0 | vervaltijd van het uitvoeringsslot; 0 betekent inactief |
| `status` | VARCHAR(16) | Nee | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | Nee | '' | foutmelding van de laatste mislukking |
| `finished_at` | BIGINT | Nee | 0 | eindtijd; 0 betekent dat hij nog niet klaar is |

Indexen: primaire sleutel `PRIMARY` (id); gewoon `idx_scheduled_queue_due` (status, due_at); gewoon `idx_scheduled_queue_task` (task)

### scheduled_runs

Wat de scheduler recent heeft uitgevoerd. Gewone taken en wachtrijtaken krijgen elk een eigen rij; `Schedule::recentRuns()` en `Schedule::running()` lezen deze tabel. Records ouder dan 7 dagen worden door de heartbeat opgeruimd.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | BIGINT | Nee | — | automatisch oplopende primaire sleutel |
| `task` | VARCHAR(64) | Nee | — | taak-id |
| `kind` | VARCHAR(16) | Nee | task | `task` (gewone taak) / `queue` (eenmalige wachtrijtaak) |
| `started_at` | BIGINT | Nee | 0 | starttijd |
| `finished_at` | BIGINT | Nee | 0 | eindtijd; 0 betekent dat hij nog uitvoert |
| `status` | VARCHAR(16) | Nee | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | Nee | '' | foutmelding plus duur; bij succes alleen de duur |

Indexen: primaire sleutel `PRIMARY` (id); gewoon `idx_scheduled_runs_started` (started_at); gewoon `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Uitvoeringsrecords van plugin-migraties. `php bin/nomen plugins migrate` bepaalt op basis van tabel en bestandsnaam welke al zijn uitgevoerd.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | Nee | — | — |
| `filename` | VARCHAR(191) | Nee | — | — |
| `applied_at` | DATETIME | Nee | CURRENT_TIMESTAMP | tijd |

Indexen: primaire sleutel `PRIMARY` (plugin, filename)
