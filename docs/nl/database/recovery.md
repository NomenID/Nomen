# Gegevenstabellen: accountherstel en gezinnen

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer opnieuw nadat u de code hebt gewijzigd — handmatige bewerkingen worden overschreven.
>
> Bron: `database/schema.sql` en `docs-internal/docmeta/tables.json`

## Accountherstel en gezinnen

### account_recovery_requests

Herstelverzoeken voor het terugvinden van een account. De door de gebruiker ingevulde gegevens, de geüploade bewijsmaterialen, de beoordeling van de beheerder en het eenmalige hersteltoken worden hier allemaal opgeslagen.

| Veld | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | nee | — | automatisch oplopende primaire sleutel |
| `unid` | CHAR(26) | nee | — | extern nummer (26-tekens ULID, alleen dit wordt in de interface getoond) |
| `user_id` | INT | nee | — | eigen account (`users.id`) |
| `username` | VARCHAR(64) | nee | — | — |
| `account_email` | VARCHAR(255) | ja | NULL | — |
| `birth_date_input` | DATE | ja | NULL | — |
| `gender_input` | VARCHAR(32) | ja | NULL | — |
| `birth_date_match` | TINYINT(1) | ja | NULL | — |
| `gender_match` | TINYINT(1) | ja | NULL | — |
| `description` | TEXT | ja | — | — |
| `contact_email` | VARCHAR(255) | nee | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | nee | pending | statusmarkering |
| `admin_note` | TEXT | ja | — | — |
| `skip_extra_methods` | TINYINT(1) | nee | 0 | — |
| `reviewed_by` | INT | ja | NULL | — |
| `reviewed_at` | DATETIME | ja | NULL | tijdstip |
| `recovery_token_hash` | CHAR(128) | ja | NULL | — |
| `recovery_token_expires_at` | DATETIME | ja | NULL | tijdstip |
| `recovery_token_used_at` | DATETIME | ja | NULL | tijdstip |
| `completed_at` | DATETIME | ja | NULL | tijdstip |
| `admin_email_notify_at` | DATETIME | ja | NULL | tijdstip |
| `ip_address` | VARCHAR(45) | ja | NULL | IP van de client |
| `user_agent` | VARCHAR(500) | ja | NULL | useragent van de client |
| `created_at` | DATETIME | nee | CURRENT_TIMESTAMP | aanmaaktijd |

Indexen: uniek `uk_unid` (unid); primaire sleutel `PRIMARY` (id); gewoon `idx_user` (user_id); gewoon `idx_status_created` (status, created_at); gewoon `idx_token` (recovery_token_hash)

### family_groups

Familiegroepen. Worden alleen gebruikt wanneer de optionele functie `guardians` is ingeschakeld; een minderjarig account behoort tot één familiegroep.

| Veld | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | nee | — | automatisch oplopende primaire sleutel |
| `unid` | CHAR(26) | nee | — | extern nummer (26-tekens ULID, alleen dit wordt in de interface getoond) |
| `status` | VARCHAR(16) | nee | unclaimed | statusmarkering |
| `created_at` | DATETIME | nee | CURRENT_TIMESTAMP | aanmaaktijd |
| `claimed_at` | DATETIME | ja | NULL | tijdstip |
| `updated_at` | DATETIME | nee | CURRENT_TIMESTAMP | laatste wijzigingstijd |

Indexen: uniek `uk_unid` (unid); primaire sleutel `PRIMARY` (id)

### family_members

Gezinsleden en voogdijrelaties. Legt vast wie de voogd is van wie, of de uitnodiging is geaccepteerd en of de relatie al is beëindigd.

| Veld | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | nee | — | automatisch oplopende primaire sleutel |
| `group_id` | INT | nee | — | — |
| `kind` | VARCHAR(8) | nee | — | — |
| `user_id` | INT | ja | NULL | eigen account (`users.id`) |
| `email` | VARCHAR(255) | ja | NULL | — |
| `relationship` | VARCHAR(16) | ja | NULL | — |
| `status` | VARCHAR(16) | nee | — | statusmarkering |
| `consent_at` | DATETIME | ja | NULL | tijdstip |
| `release_requested_at` | DATETIME | ja | NULL | tijdstip |
| `independent_at` | DATETIME | ja | NULL | tijdstip |
| `independent_reason` | VARCHAR(16) | ja | NULL | — |
| `left_at` | DATETIME | ja | NULL | tijdstip |
| `created_at` | DATETIME | nee | CURRENT_TIMESTAMP | aanmaaktijd |
| `updated_at` | DATETIME | nee | CURRENT_TIMESTAMP | laatste wijzigingstijd |

Indexen: primaire sleutel `PRIMARY` (id); gewoon `idx_group` (group_id); gewoon `idx_user_kind` (user_id, kind); gewoon `idx_guardian_email` (email)
