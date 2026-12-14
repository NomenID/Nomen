# Gegevenstabellen: OAuth en het open platform

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer hem opnieuw nadat je de code hebt gewijzigd — handmatige wijzigingen worden overschreven.
>
> Bron: `database/schema.sql` en `docs-internal/docmeta/tables.json`

## OAuth en het open platform

### oauth_clients

OAuth-toepassingen. `client_id` / `client_secret`, de callback-whitelist, toegestane scopes en de eigenaar-ontwikkelaar staan allemaal in deze tabel.

| Veld | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `client_id` | VARCHAR(64) | Nee | — | Openbare toepassings-ID, verschijnt in autorisatielinks |
| `client_secret` | VARCHAR(128) | Nee | — | Toepassingsgeheim; alleen de hash wordt opgeslagen; bij het aanmaken één keer aan de site-eigenaar getoond |
| `client_type` | VARCHAR(20) | Nee | confidential | — |
| `pkce_required` | TINYINT(1) | Nee | 0 | — |
| `name` | VARCHAR(128) | Nee | — | — |
| `icon` | VARCHAR(255) | Ja | NULL | — |
| `description` | TEXT | Ja | — | — |
| `homepage_url` | VARCHAR(512) | Ja | NULL | — |
| `logo_url` | VARCHAR(512) | Ja | NULL | — |
| `redirect_uris` | TEXT | Nee | — | Whitelist van callback-URL's; meerdere vermeldingen worden gescheiden door nieuwe regels en moeten byte voor byte overeenkomen |
| `scopes` | VARCHAR(512) | Nee | openid profile email | — |
| `owner_id` | INT | Ja | NULL | — |
| `developer_id` | INT | Ja | NULL | Eigenaar-ontwikkelaar (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Ja | NULL | Door welke BotKey deze is aangemaakt (slaat `bot_keys.key_uid` op); inhoud die door deze BotKey is gemaakt wordt eraan toegeschreven |
| `status` | TINYINT(1) | Nee | 1 | Statusmarkering |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |
| `updated_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Laatst gewijzigd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `client_id` (client_id); gewoon `idx_client_id` (client_id); gewoon `owner_id` (owner_id); gewoon `idx_developer_id` (developer_id)

### oauth_authorization_codes

Eenmalige autorisatiecodes. 10 minuten geldig; wordt onmiddellijk ongeldig wanneer hij wordt ingewisseld voor een token; elke code kan maar één keer worden gebruikt.

| Veld | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `code` | VARCHAR(128) | Nee | — | — |
| `client_id` | VARCHAR(64) | Nee | — | Eigenaar-toepassing (`oauth_clients.client_id`) |
| `user_id` | INT | Nee | — | Eigenaar-account (`users.id`) |
| `redirect_uri` | VARCHAR(512) | Nee | — | — |
| `scopes` | VARCHAR(512) | Nee | — | — |
| `code_challenge` | VARCHAR(256) | Ja | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Ja | NULL | — |
| `nonce` | VARCHAR(255) | Ja | NULL | — |
| `expires_at` | DATETIME | Nee | — | Tijd |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `code` (code); gewoon `idx_code` (code); gewoon `idx_expires` (expires_at); gewoon `client_id` (client_id); gewoon `user_id` (user_id)

### oauth_access_tokens

Afgegeven toegangstokens. In de tabel staat alleen de hash; de platte tekst wordt slechts één keer aan de toepassing teruggegeven, bij het afgeven.

| Veld | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `token_hash` | VARCHAR(128) | Nee | — | — |
| `client_id` | VARCHAR(64) | Nee | — | Eigenaar-toepassing (`oauth_clients.client_id`) |
| `user_id` | INT | Nee | — | Eigenaar-account (`users.id`) |
| `scopes` | VARCHAR(512) | Nee | — | — |
| `expires_at` | DATETIME | Nee | — | Tijd |
| `revoked` | TINYINT(1) | Nee | 0 | — |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `token_hash` (token_hash); gewoon `idx_token_hash` (token_hash); gewoon `idx_expires` (expires_at); gewoon `client_id` (client_id); gewoon `user_id` (user_id)

### oauth_refresh_tokens

Refresh-tokens. Ook hier wordt alleen de hash opgeslagen; bij één refresh wordt de oude direct ongeldig en wordt een nieuwe afgegeven.

| Veld | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `token_hash` | VARCHAR(128) | Nee | — | — |
| `access_token_id` | INT | Nee | — | — |
| `client_id` | VARCHAR(64) | Nee | — | Eigenaar-toepassing (`oauth_clients.client_id`) |
| `user_id` | INT | Nee | — | Eigenaar-account (`users.id`) |
| `scopes` | VARCHAR(512) | Nee | — | — |
| `expires_at` | DATETIME | Nee | — | Tijd |
| `revoked` | TINYINT(1) | Nee | 0 | — |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `token_hash` (token_hash); gewoon `idx_token_hash` (token_hash); gewoon `access_token_id` (access_token_id); gewoon `client_id` (client_id); gewoon `user_id` (user_id)

### developers

Profielen van toepassingsontwikkelaars. Op het open platform kan één ontwikkelaar meerdere toepassingen bezitten; toepassingen wijzen via `developer_id` terug naar hem.

| Veld | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `user_id` | INT | Nee | — | Eigenaar-account (`users.id`) |
| `name` | VARCHAR(128) | Nee | — | — |
| `icon` | VARCHAR(255) | Ja | NULL | — |
| `api_token_hash` | VARCHAR(128) | Ja | NULL | — |
| `status` | TINYINT(1) | Nee | 1 | Statusmarkering |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |
| `updated_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Laatst gewijzigd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `uk_user` (user_id)

### user_authorizations

Registratie van autorisaties die gebruikers aan toepassingen hebben verleend. Wordt gebruikt om te bepalen dat "eenmaal geautoriseerd niet opnieuw hoeft te worden bevestigd" en om gebruikers de mogelijkheid te geven ze in te trekken op de instellingenpagina.

| Veld | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `user_id` | INT | Nee | — | Eigenaar-account (`users.id`) |
| `client_id` | VARCHAR(64) | Nee | — | Eigenaar-toepassing (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | Nee | — | — |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |
| `updated_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Laatst gewijzigd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `uk_user_client` (user_id, client_id); gewoon `client_id` (client_id)

### user_app_subjects

Toewijzing van sub op toepassingsniveau. De `sub` van OIDC wordt per toepassing gegenereerd; dezelfde persoon krijgt in verschillende toepassingen verschillende waarden.

| Veld | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `user_id` | INT | Nee | — | Eigenaar-account (`users.id`) |
| `client_id` | VARCHAR(64) | Nee | — | Eigenaar-toepassing (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | Nee | — | Het gebruikersnummer dat die toepassing ziet; wereldwijd uniek en verandert niet bij een hernoeming van het account |
| `created_at` | TIMESTAMP | Ja | CURRENT_TIMESTAMP | Aanmaaktijd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `uq_user_client` (user_id, client_id); uniek `uq_subject` (subject_id); gewoon `client_id` (client_id)