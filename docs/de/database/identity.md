# Datentabelle: Drittanbieter-Login

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen einfach neu generieren; manuelle Änderungen werden überschrieben.
>
> Quelle: `database/schema.sql` und `docs-internal/docmeta/tables.json`

## Drittanbieter-Login

### identity_providers

Konfiguration der Anbieter für den Drittanbieter-Login. GitHub / Google / Microsoft / CaelLabID sind voreingestellt; eigene OAuth2-Anbieter können ebenfalls hinzugefügt werden.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `slug` | VARCHAR(32) | Nein | — | — |
| `name` | VARCHAR(64) | Nein | — | — |
| `logo` | VARCHAR(255) | Nein | '' | — |
| `type` | VARCHAR(16) | Nein | oauth2 | — |
| `client_id` | VARCHAR(255) | Nein | '' | Zugehörige Anwendung (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | Nein | '' | — |
| `authorize_url` | VARCHAR(500) | Nein | '' | — |
| `token_url` | VARCHAR(500) | Nein | '' | — |
| `userinfo_url` | VARCHAR(500) | Nein | '' | — |
| `emails_url` | VARCHAR(500) | Nein | '' | — |
| `scopes` | VARCHAR(500) | Nein | '' | — |
| `subject_field` | VARCHAR(64) | Nein | sub | — |
| `email_field` | VARCHAR(64) | Nein | email | — |
| `name_field` | VARCHAR(64) | Nein | name | — |
| `avatar_field` | VARCHAR(64) | Nein | picture | — |
| `email_verified_field` | VARCHAR(64) | Nein | '' | — |
| `token_auth` | VARCHAR(8) | Nein | post | — |
| `extra_authorize_params` | VARCHAR(500) | Nein | '' | — |
| `enabled` | TINYINT(1) | Nein | 1 | — |
| `sort_order` | INT | Nein | 0 | — |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeit |
| `updated_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Zeit der letzten Änderung |

Indizes: Primärschlüssel `PRIMARY` (id); eindeutig `uk_identity_providers_slug` (slug)

### user_identities

Bindungsbeziehung zwischen Benutzer und Drittanbieter-Identität. Ein Konto kann an mehrere Anbieter gebunden werden; nur Identitäten mit verifizierter E-Mail werden automatisch mit dem Konto derselben E-Mail zusammengeführt.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | BIGINT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `user_id` | INT | Nein | — | Zugehöriges Konto (`users.id`) |
| `provider_id` | INT | Nein | — | — |
| `subject` | VARCHAR(191) | Nein | — | — |
| `email` | VARCHAR(255) | Ja | NULL | — |
| `display_name` | VARCHAR(191) | Ja | NULL | — |
| `avatar_url` | VARCHAR(500) | Ja | NULL | — |
| `raw` | MEDIUMTEXT | Ja | — | — |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeit |
| `updated_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Zeit der letzten Änderung |

Indizes: Primärschlüssel `PRIMARY` (id); eindeutig `uk_user_identities_provider_subject` (provider_id, subject); eindeutig `uk_user_identities_user_provider` (user_id, provider_id); normaler Index `idx_user_identities_user` (user_id)
