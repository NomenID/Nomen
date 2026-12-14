# Tabela danych: logowanie przez stronę trzecią

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu; ręczne zmiany zostaną nadpisane.
>
> Źródło: `database/schema.sql` i `docs-internal/docmeta/tables.json`

## Logowanie przez stronę trzecią

### identity_providers

Konfiguracja dostawców logowania przez stronę trzecią. GitHub / Google / Microsoft / CaelLabID są predefiniowani; możesz też dodać własnego dostawcę OAuth2.

| Pole | Typ | Nullowalne | Domyślne | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny z auto-inkrementacją |
| `slug` | VARCHAR(32) | Nie | — | — |
| `name` | VARCHAR(64) | Nie | — | — |
| `logo` | VARCHAR(255) | Nie | '' | — |
| `type` | VARCHAR(16) | Nie | oauth2 | — |
| `client_id` | VARCHAR(255) | Nie | '' | Aplikacja, do której należy (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | Nie | '' | — |
| `authorize_url` | VARCHAR(500) | Nie | '' | — |
| `token_url` | VARCHAR(500) | Nie | '' | — |
| `userinfo_url` | VARCHAR(500) | Nie | '' | — |
| `emails_url` | VARCHAR(500) | Nie | '' | — |
| `scopes` | VARCHAR(500) | Nie | '' | — |
| `subject_field` | VARCHAR(64) | Nie | sub | — |
| `email_field` | VARCHAR(64) | Nie | email | — |
| `name_field` | VARCHAR(64) | Nie | name | — |
| `avatar_field` | VARCHAR(64) | Nie | picture | — |
| `email_verified_field` | VARCHAR(64) | Nie | '' | — |
| `token_auth` | VARCHAR(8) | Nie | post | — |
| `extra_authorize_params` | VARCHAR(500) | Nie | '' | — |
| `enabled` | TINYINT(1) | Nie | 1 | — |
| `sort_order` | INT | Nie | 0 | — |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |
| `updated_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas ostatniej modyfikacji |

Indeksy: klucz główny `PRIMARY` (id); unikalny `uk_identity_providers_slug` (slug)

### user_identities

Relacja powiązania między użytkownikiem a tożsamością strony trzeciej. Jedno konto może być powiązane z wieloma dostawcami; tylko tożsamości ze zweryfikowanym adresem e-mail są automatycznie łączone z kontem o tym samym adresie e-mail.

| Pole | Typ | Nullowalne | Domyślne | Opis |
|---|---|---|---|---|
| `id` | BIGINT | Nie | — | Klucz główny z auto-inkrementacją |
| `user_id` | INT | Nie | — | Konto, do którego należy (`users.id`) |
| `provider_id` | INT | Nie | — | — |
| `subject` | VARCHAR(191) | Nie | — | — |
| `email` | VARCHAR(255) | Tak | NULL | — |
| `display_name` | VARCHAR(191) | Tak | NULL | — |
| `avatar_url` | VARCHAR(500) | Tak | NULL | — |
| `raw` | MEDIUMTEXT | Tak | — | — |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |
| `updated_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas ostatniej modyfikacji |

Indeksy: klucz główny `PRIMARY` (id); unikalny `uk_user_identities_provider_subject` (provider_id, subject); unikalny `uk_user_identities_user_provider` (user_id, provider_id); zwykły `idx_user_identities_user` (user_id)
