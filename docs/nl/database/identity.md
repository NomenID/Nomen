# Datatabel: aanmelding via derden

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer opnieuw na codewijzigingen; handmatige wijzigingen worden overschreven.
>
> Bron: `database/schema.sql` en `docs-internal/docmeta/tables.json`

## Aanmelding via derden

### identity_providers

Configuratie van providers voor aanmelding via derden. GitHub / Google / Microsoft / CaelLabID zijn vooraf ingesteld; je kunt ook je eigen OAuth2-provider toevoegen.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Auto-increment primaire sleutel |
| `slug` | VARCHAR(32) | Nee | — | — |
| `name` | VARCHAR(64) | Nee | — | — |
| `logo` | VARCHAR(255) | Nee | '' | — |
| `type` | VARCHAR(16) | Nee | oauth2 | — |
| `client_id` | VARCHAR(255) | Nee | '' | Bijbehorende applicatie (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | Nee | '' | — |
| `authorize_url` | VARCHAR(500) | Nee | '' | — |
| `token_url` | VARCHAR(500) | Nee | '' | — |
| `userinfo_url` | VARCHAR(500) | Nee | '' | — |
| `emails_url` | VARCHAR(500) | Nee | '' | — |
| `scopes` | VARCHAR(500) | Nee | '' | — |
| `subject_field` | VARCHAR(64) | Nee | sub | — |
| `email_field` | VARCHAR(64) | Nee | email | — |
| `name_field` | VARCHAR(64) | Nee | name | — |
| `avatar_field` | VARCHAR(64) | Nee | picture | — |
| `email_verified_field` | VARCHAR(64) | Nee | '' | — |
| `token_auth` | VARCHAR(8) | Nee | post | — |
| `extra_authorize_params` | VARCHAR(500) | Nee | '' | — |
| `enabled` | TINYINT(1) | Nee | 1 | — |
| `sort_order` | INT | Nee | 0 | — |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |
| `updated_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Laatste wijzigingstijd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `uk_identity_providers_slug` (slug)

### user_identities

Bindingsrelatie tussen gebruiker en identiteit van derde partij. Eén account kan aan meerdere providers worden gebonden; alleen identiteiten met een geverifieerd e-mailadres worden automatisch samengevoegd met het account met hetzelfde e-mailadres.

| Veld | Type | Nullable | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | BIGINT | Nee | — | Auto-increment primaire sleutel |
| `user_id` | INT | Nee | — | Bijbehorend account (`users.id`) |
| `provider_id` | INT | Nee | — | — |
| `subject` | VARCHAR(191) | Nee | — | — |
| `email` | VARCHAR(255) | Ja | NULL | — |
| `display_name` | VARCHAR(191) | Ja | NULL | — |
| `avatar_url` | VARCHAR(500) | Ja | NULL | — |
| `raw` | MEDIUMTEXT | Ja | — | — |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |
| `updated_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Laatste wijzigingstijd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `uk_user_identities_provider_subject` (provider_id, subject); uniek `uk_user_identities_user_provider` (user_id, provider_id); normale index `idx_user_identities_user` (user_id)
