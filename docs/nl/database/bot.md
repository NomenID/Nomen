# Databasetabel: Bot-sleutels

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer opnieuw na het wijzigen van de code. Handmatige wijzigingen worden overschreven.
>
> Bron: `database/schema.sql` en `docs-internal/docmeta/tables.json`

## Bot-sleutels

### bot_keys

Hoofdtabel van BotKey. Slaat alleen de SHA-256-hash van de oorspronkelijke sleutel op; platform, scopes, resourcelijst (allowlist) en vervaldatum staan hier allemaal. Eén sleutel kan meerdere platforms tegelijk dekken.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Auto-increment primaire sleutel |
| `key_uid` | CHAR(26) | Nee | — | Extern identificatienummer (26-teken ULID), gebruikt in URL's en logs; de hash wordt niet geëxposeerd |
| `token_hash` | VARCHAR(128) | Nee | — | SHA-256-hash van de oorspronkelijke sleutel; de platte tekst wordt slechts één keer teruggegeven bij het aanmaken |
| `token_prefix` | VARCHAR(16) | Nee | — | Sleutelvoorvoegsel, op de pagina gebruikt om te zien welke sleutel het is; niet betrokken bij validatie |
| `user_id` | INT | Nee | — | Eigenaaraccount (`users.id`) |
| `name` | VARCHAR(80) | Nee | — | — |
| `audience` | VARCHAR(32) | Nee | — | Hoofdplatform (het eerste bij meerdere); volledige lijst zie de sleutels van scopes |
| `scopes` | TEXT | Nee | — | JSON-mapping platform → scopelijst, bijv. `{"local":["site.apps.read","own"]}`; oude gegevens zijn een reeks scopes, bij het lezen omgerekend op basis van audience |
| `resources` | TEXT | Ja | NULL | Per platform gegroepeerde resourcelijst (JSON, bijv. `{"space":{"sites":["my-site"]}}`); oude gegevens zijn `{"sites":[...]}` |
| `full_access` | TINYINT(1) | Nee | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Ja | NULL | Door welke OAuth-app uitgeven; als dit niet leeg is, mag deze sleutel alleen op dat platform blijven |
| `expires_at` | DATETIME | Nee | — | Tijd |
| `last_used_at` | DATETIME | Ja | NULL | Tijd |
| `last_ip` | VARCHAR(45) | Ja | NULL | — |
| `revoked_at` | DATETIME | Ja | NULL | Tijd |
| `revoked_reason` | VARCHAR(16) | Ja | NULL | `manual` = handmatig ingetrokken, `expired` = automatisch ingetrokken bij vervaldatum |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |
| `updated_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Laatst gewijzigde tijd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `uk_bot_keys_uid` (key_uid); uniek `uk_bot_keys_hash` (token_hash); gewoon `idx_bot_keys_user` (user_id); gewoon `idx_bot_keys_expires` (expires_at)

### bot_approvals

Goedkeuringsgebeurtenissen van BotKey op deze site. Payload en hash worden bij het aanmaken vastgelegd; wat na goedkeuring wordt uitgevoerd, is precies deze inhoud.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Auto-increment primaire sleutel |
| `approval_uid` | CHAR(26) | Nee | — | — |
| `key_id` | INT | Nee | — | — |
| `key_uid` | CHAR(26) | Nee | — | — |
| `user_id` | INT | Nee | — | Eigenaaraccount (`users.id`) |
| `audience` | VARCHAR(32) | Nee | — | — |
| `scope` | VARCHAR(96) | Nee | — | — |
| `action` | VARCHAR(64) | Nee | — | — |
| `summary` | TEXT | Nee | — | — |
| `payload` | TEXT | Nee | — | — |
| `payload_hash` | CHAR(64) | Nee | — | SHA-256 van actie + invoerinhoud; zowel goedkeuring als uitvoering baseren zich hierop |
| `status` | VARCHAR(16) | Nee | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Ja | NULL | — |
| `user_agent` | VARCHAR(255) | Ja | NULL | Client-UA |
| `expires_at` | DATETIME | Nee | — | Tijd |
| `decided_at` | DATETIME | Ja | NULL | Tijd |
| `decided_ip` | VARCHAR(45) | Ja | NULL | — |
| `executed_at` | DATETIME | Ja | NULL | Tijd |
| `result` | MEDIUMTEXT | Ja | NULL | — |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `uk_bot_approvals_uid` (approval_uid); gewoon `idx_bot_approvals_key` (key_id); gewoon `idx_bot_approvals_user_status` (user_id, status); gewoon `idx_bot_approvals_hash` (payload_hash); gewoon `idx_bot_approvals_expires` (expires_at)

### bot_events

Lichtgewicht gebeurtenislogboek van BotKey. Registreert sleutelaanroepen, goedkeuringen, uitvoeringsresultaten en bron-IP; de oorspronkelijke sleutel wordt niet opgeslagen.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | BIGINT | Nee | — | Auto-increment primaire sleutel |
| `key_id` | INT | Ja | NULL | — |
| `key_uid` | CHAR(26) | Ja | NULL | — |
| `user_id` | INT | Ja | NULL | Eigenaaraccount (`users.id`) |
| `audience` | VARCHAR(32) | Nee | '' | — |
| `scope` | VARCHAR(96) | Nee | '' | — |
| `action` | VARCHAR(64) | Nee | '' | — |
| `status` | VARCHAR(16) | Nee | '' | Statusmarkering |
| `detail` | TEXT | Ja | NULL | — |
| `ip` | VARCHAR(45) | Ja | NULL | — |
| `user_agent` | VARCHAR(255) | Ja | NULL | Client-UA |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |

Indexen: primaire sleutel `PRIMARY` (id); gewoon `idx_bot_events_user` (user_id); gewoon `idx_bot_events_key` (key_id); gewoon `idx_bot_events_created` (created_at)
