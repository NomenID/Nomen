# Tabele danych: OAuth i otwarta platforma

> Ta strona jest generowana przez `code-scripts/docgen.php`; po zmianie kodu wystarczy wygenerować ją ponownie — ręczne edycje zostaną nadpisane.
>
> Źródło: `database/schema.sql` oraz `docs-internal/docmeta/tables.json`

## OAuth i otwarta platforma

### oauth_clients

Aplikacje OAuth. `client_id` / `client_secret`, whitelist callbacków, dozwolone scope'y i właściciel-programista — wszystko jest w tej tabeli.

| Pole | Typ | Może być NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny auto-inkrementowany |
| `client_id` | VARCHAR(64) | Nie | — | Publiczny identyfikator aplikacji, widoczny w linkach autoryzacji |
| `client_secret` | VARCHAR(128) | Nie | — | Sekret aplikacji; przechowywany jest tylko hash; pokazywany właścicielowi witryny raz, przy tworzeniu |
| `client_type` | VARCHAR(20) | Nie | confidential | — |
| `pkce_required` | TINYINT(1) | Nie | 0 | — |
| `name` | VARCHAR(128) | Nie | — | — |
| `icon` | VARCHAR(255) | Tak | NULL | — |
| `description` | TEXT | Tak | — | — |
| `homepage_url` | VARCHAR(512) | Tak | NULL | — |
| `logo_url` | VARCHAR(512) | Tak | NULL | — |
| `redirect_uris` | TEXT | Nie | — | Whitelist adresów URL callback; wiele pozycji oddzielanych nową linią, musi być identycznych bajt po bajcie |
| `scopes` | VARCHAR(512) | Nie | openid profile email | — |
| `owner_id` | INT | Tak | NULL | — |
| `developer_id` | INT | Tak | NULL | Programista-właściciel (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Tak | NULL | Który BotKey go utworzył (przechowuje `bot_keys.key_uid`); treści utworzone przez ten BotKey są mu przypisywane |
| `status` | TINYINT(1) | Nie | 1 | Flaga statusu |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |
| `updated_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas ostatniej modyfikacji |

Indeksy: klucz główny `PRIMARY` (id); unikalny `client_id` (client_id); zwykły `idx_client_id` (client_id); zwykły `owner_id` (owner_id); zwykły `idx_developer_id` (developer_id)

### oauth_authorization_codes

Jednorazowe kody autoryzacji. Ważne 10 minut; natychmiast unieważniane przy wymianie na token; każdy kod można wykorzystać tylko raz.

| Pole | Typ | Może być NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny auto-inkrementowany |
| `code` | VARCHAR(128) | Nie | — | — |
| `client_id` | VARCHAR(64) | Nie | — | Aplikacja-właściciel (`oauth_clients.client_id`) |
| `user_id` | INT | Nie | — | Konto-właściciel (`users.id`) |
| `redirect_uri` | VARCHAR(512) | Nie | — | — |
| `scopes` | VARCHAR(512) | Nie | — | — |
| `code_challenge` | VARCHAR(256) | Tak | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Tak | NULL | — |
| `nonce` | VARCHAR(255) | Tak | NULL | — |
| `expires_at` | DATETIME | Nie | — | Czas |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |

Indeksy: klucz główny `PRIMARY` (id); unikalny `code` (code); zwykły `idx_code` (code); zwykły `idx_expires` (expires_at); zwykły `client_id` (client_id); zwykły `user_id` (user_id)

### oauth_access_tokens

Wydane tokeny dostępu. W tabeli jest tylko hash; jawny tekst jest zwracany aplikacji tylko raz, przy wydaniu.

| Pole | Typ | Może być NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny auto-inkrementowany |
| `token_hash` | VARCHAR(128) | Nie | — | — |
| `client_id` | VARCHAR(64) | Nie | — | Aplikacja-właściciel (`oauth_clients.client_id`) |
| `user_id` | INT | Nie | — | Konto-właściciel (`users.id`) |
| `scopes` | VARCHAR(512) | Nie | — | — |
| `expires_at` | DATETIME | Nie | — | Czas |
| `revoked` | TINYINT(1) | Nie | 0 | — |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |

Indeksy: klucz główny `PRIMARY` (id); unikalny `token_hash` (token_hash); zwykły `idx_token_hash` (token_hash); zwykły `idx_expires` (expires_at); zwykły `client_id` (client_id); zwykły `user_id` (user_id)

### oauth_refresh_tokens

Tokeny odświeżania. Podobnie — przechowywany jest tylko hash; po jednokrotnym odświeżeniu stary natychmiast traci ważność i wydawany jest nowy.

| Pole | Typ | Może być NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny auto-inkrementowany |
| `token_hash` | VARCHAR(128) | Nie | — | — |
| `access_token_id` | INT | Nie | — | — |
| `client_id` | VARCHAR(64) | Nie | — | Aplikacja-właściciel (`oauth_clients.client_id`) |
| `user_id` | INT | Nie | — | Konto-właściciel (`users.id`) |
| `scopes` | VARCHAR(512) | Nie | — | — |
| `expires_at` | DATETIME | Nie | — | Czas |
| `revoked` | TINYINT(1) | Nie | 0 | — |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |

Indeksy: klucz główny `PRIMARY` (id); unikalny `token_hash` (token_hash); zwykły `idx_token_hash` (token_hash); zwykły `access_token_id` (access_token_id); zwykły `client_id` (client_id); zwykły `user_id` (user_id)

### developers

Profile programistów aplikacji. Na otwartej platformie jeden programista może posiadać wiele aplikacji; aplikacje wskazują z powrotem na niego przez `developer_id`.

| Pole | Typ | Może być NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny auto-inkrementowany |
| `user_id` | INT | Nie | — | Konto-właściciel (`users.id`) |
| `name` | VARCHAR(128) | Nie | — | — |
| `icon` | VARCHAR(255) | Tak | NULL | — |
| `api_token_hash` | VARCHAR(128) | Tak | NULL | — |
| `status` | TINYINT(1) | Nie | 1 | Flaga statusu |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |
| `updated_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas ostatniej modyfikacji |

Indeksy: klucz główny `PRIMARY` (id); unikalny `uk_user` (user_id)

### user_authorizations

Rekordy autoryzacji udzielonych aplikacjom przez użytkowników. Służą do stwierdzenia, że „raz autoryzowane nie wymaga ponownego potwierdzenia", oraz do umożliwienia użytkownikowi cofnięcia autoryzacji na stronie ustawień.

| Pole | Typ | Może być NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny auto-inkrementowany |
| `user_id` | INT | Nie | — | Konto-właściciel (`users.id`) |
| `client_id` | VARCHAR(64) | Nie | — | Aplikacja-właściciel (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | Nie | — | — |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |
| `updated_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas ostatniej modyfikacji |

Indeksy: klucz główny `PRIMARY` (id); unikalny `uk_user_client` (user_id, client_id); zwykły `client_id` (client_id)

### user_app_subjects

Mapowanie sub na poziomie aplikacji. `sub` OIDC jest generowany per aplikacja; ta sama osoba otrzymuje różne wartości w różnych aplikacjach.

| Pole | Typ | Może być NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny auto-inkrementowany |
| `user_id` | INT | Nie | — | Konto-właściciel (`users.id`) |
| `client_id` | VARCHAR(64) | Nie | — | Aplikacja-właściciel (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | Nie | — | Numer użytkownika widziany przez tę aplikację; unikalny globalnie i niezmienny przy zmianie nazwy konta |
| `created_at` | TIMESTAMP | Tak | CURRENT_TIMESTAMP | Czas utworzenia |

Indeksy: klucz główny `PRIMARY` (id); unikalny `uq_user_client` (user_id, client_id); unikalny `uq_subject` (subject_id); zwykły `client_id` (client_id)