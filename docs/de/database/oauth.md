# Datenbanktabellen: OAuth und die offene Plattform

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach einer Codeänderung einfach neu generieren; manuelle Änderungen werden überschrieben.
>
> Quelle: `database/schema.sql` und `docs-internal/docmeta/tables.json`

## OAuth und die offene Plattform

### oauth_clients

OAuth-Anwendungen. `client_id` / `client_secret`, die Whitelist der Rückruf-URLs, die erlaubten Scopes und der zugehörige Entwickler stehen in dieser Tabelle.

| Feld | Typ | Nullable | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `client_id` | VARCHAR(64) | Nein | — | Öffentlicher Anwendungsbezeichner, der im Autorisierungslink erscheint |
| `client_secret` | VARCHAR(128) | Nein | — | Anwendungsgeheimnis; wird nur als Hash gespeichert und bei der Erstellung einmal dem Administrator angezeigt |
| `client_type` | VARCHAR(20) | Nein | confidential | — |
| `pkce_required` | TINYINT(1) | Nein | 0 | — |
| `name` | VARCHAR(128) | Nein | — | — |
| `icon` | VARCHAR(255) | Ja | NULL | — |
| `description` | TEXT | Ja | — | — |
| `homepage_url` | VARCHAR(512) | Ja | NULL | — |
| `logo_url` | VARCHAR(512) | Ja | NULL | — |
| `redirect_uris` | TEXT | Nein | — | Whitelist der Rückruf-Adressen; mehrere durch Zeilenumbrüche getrennt, müssen byteweise übereinstimmen |
| `scopes` | VARCHAR(512) | Nein | openid profile email | — |
| `owner_id` | INT | Ja | NULL | — |
| `developer_id` | INT | Ja | NULL | Zugehöriger Entwickler (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Ja | NULL | Von welchem BotKey erstellt wurde (gespeichert als `bot_keys.key_uid`); „von diesem BotKey erstellte Inhalte" werden darüber zugeordnet |
| `status` | TINYINT(1) | Nein | 1 | Statusmarkierung |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeitpunkt |
| `updated_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Zeitpunkt der letzten Änderung |

Indizes: Primärschlüssel `PRIMARY` (id); Unique `client_id` (client_id); normal `idx_client_id` (client_id); normal `owner_id` (owner_id); normal `idx_developer_id` (developer_id)

### oauth_authorization_codes

Einmalige Autorisierungscodes. Gültig für 10 Minuten; werden beim Eintausch gegen ein Token sofort ungültig; jeder Code kann nur einmal eingetauscht werden.

| Feld | Typ | Nullable | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `code` | VARCHAR(128) | Nein | — | — |
| `client_id` | VARCHAR(64) | Nein | — | Zugehörige Anwendung (`oauth_clients.client_id`) |
| `user_id` | INT | Nein | — | Zugehöriger Account (`users.id`) |
| `redirect_uri` | VARCHAR(512) | Nein | — | — |
| `scopes` | VARCHAR(512) | Nein | — | — |
| `code_challenge` | VARCHAR(256) | Ja | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Ja | NULL | — |
| `nonce` | VARCHAR(255) | Ja | NULL | — |
| `expires_at` | DATETIME | Nein | — | Zeitpunkt |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeitpunkt |

Indizes: Primärschlüssel `PRIMARY` (id); Unique `code` (code); normal `idx_code` (code); normal `idx_expires` (expires_at); normal `client_id` (client_id); normal `user_id` (user_id)

### oauth_access_tokens

Ausgestellte Zugriffstoken. Die Tabelle enthält nur den Hash; der Klartext wird der Anwendung nur einmal bei der Ausstellung zurückgegeben.

| Feld | Typ | Nullable | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `token_hash` | VARCHAR(128) | Nein | — | — |
| `client_id` | VARCHAR(64) | Nein | — | Zugehörige Anwendung (`oauth_clients.client_id`) |
| `user_id` | INT | Nein | — | Zugehöriger Account (`users.id`) |
| `scopes` | VARCHAR(512) | Nein | — | — |
| `expires_at` | DATETIME | Nein | — | Zeitpunkt |
| `revoked` | TINYINT(1) | Nein | 0 | — |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeitpunkt |

Indizes: Primärschlüssel `PRIMARY` (id); Unique `token_hash` (token_hash); normal `idx_token_hash` (token_hash); normal `idx_expires` (expires_at); normal `client_id` (client_id); normal `user_id` (user_id)

### oauth_refresh_tokens

Refresh-Token. Werden ebenfalls nur als Hash gespeichert; nach einer Aktualisierung wird das alte Token sofort ungültig und ein neues ausgestellt.

| Feld | Typ | Nullable | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `token_hash` | VARCHAR(128) | Nein | — | — |
| `access_token_id` | INT | Nein | — | — |
| `client_id` | VARCHAR(64) | Nein | — | Zugehörige Anwendung (`oauth_clients.client_id`) |
| `user_id` | INT | Nein | — | Zugehöriger Account (`users.id`) |
| `scopes` | VARCHAR(512) | Nein | — | — |
| `expires_at` | DATETIME | Nein | — | Zeitpunkt |
| `revoked` | TINYINT(1) | Nein | 0 | — |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeitpunkt |

Indizes: Primärschlüssel `PRIMARY` (id); Unique `token_hash` (token_hash); normal `idx_token_hash` (token_hash); normal `access_token_id` (access_token_id); normal `client_id` (client_id); normal `user_id` (user_id)

### developers

Entwicklerprofile von Anwendungen. Auf der offenen Plattform kann ein Entwickler mehrere Anwendungen besitzen; die Anwendung verweist über `developer_id` auf ihn zurück.

| Feld | Typ | Nullable | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `user_id` | INT | Nein | — | Zugehöriger Account (`users.id`) |
| `name` | VARCHAR(128) | Nein | — | — |
| `icon` | VARCHAR(255) | Ja | NULL | — |
| `api_token_hash` | VARCHAR(128) | Ja | NULL | — |
| `status` | TINYINT(1) | Nein | 1 | Statusmarkierung |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeitpunkt |
| `updated_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Zeitpunkt der letzten Änderung |

Indizes: Primärschlüssel `PRIMARY` (id); Unique `uk_user` (user_id)

### user_authorizations

Autorisierungsdatensätze der Benutzer für Anwendungen. Dienen dazu, festzustellen, dass nach einer bereits erteilten Autorisierung keine erneute Bestätigung nötig ist, und ermöglichen dem Benutzer, die Autorisierung auf der Einstellungsseite zu widerrufen.

| Feld | Typ | Nullable | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `user_id` | INT | Nein | — | Zugehöriger Account (`users.id`) |
| `client_id` | VARCHAR(64) | Nein | — | Zugehörige Anwendung (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | Nein | — | — |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeitpunkt |
| `updated_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Zeitpunkt der letzten Änderung |

Indizes: Primärschlüssel `PRIMARY` (id); Unique `uk_user_client` (user_id, client_id); normal `client_id` (client_id)

### user_app_subjects

Zuordnung der anwendungsspezifischen `sub`-Werte. Der `sub`-Wert von OIDC wird pro Anwendung generiert; dieselbe Person erhält in verschiedenen Anwendungen unterschiedliche Werte.

| Feld | Typ | Nullable | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `user_id` | INT | Nein | — | Zugehöriger Account (`users.id`) |
| `client_id` | VARCHAR(64) | Nein | — | Zugehörige Anwendung (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | Nein | — | Die Benutzernummer, die diese Anwendung sieht; global eindeutig und unverändert, wenn der Account umbenannt wird |
| `created_at` | TIMESTAMP | Ja | CURRENT_TIMESTAMP | Erstellungszeitpunkt |

Indizes: Primärschlüssel `PRIMARY` (id); Unique `uq_user_client` (user_id, client_id); Unique `uq_subject` (subject_id); normal `client_id` (client_id)
