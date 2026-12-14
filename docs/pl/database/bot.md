# Tabela bazy danych: klucze Bot

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ponownie po zmianie kodu. Ręczne edycje zostaną nadpisane.
>
> Źródło: `database/schema.sql` i `docs-internal/docmeta/tables.json`

## Klucze Bot

### bot_keys

Tabela główna BotKey. Przechowuje tylko hash SHA-256 oryginalnego klucza; platforma, scope, lista dozwolonych zasobów i czas wygaśnięcia są tutaj. Jeden klucz może obejmować jednocześnie wiele platform.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny auto-inkrementowany |
| `key_uid` | CHAR(26) | Nie | — | Zewnętrzny identyfikator (26-znakowy ULID), używany w adresach URL i logach; nie ujawnia hasha |
| `token_hash` | VARCHAR(128) | Nie | — | Hash SHA-256 oryginalnego klucza; tekst jawny jest zwracany tylko raz, podczas tworzenia |
| `token_prefix` | VARCHAR(16) | Nie | — | Prefiks klucza, używany na stronie do rozpoznania, który to klucz; nie uczestniczy w weryfikacji |
| `user_id` | INT | Nie | — | Konto właściciela (`users.id`) |
| `name` | VARCHAR(80) | Nie | — | — |
| `audience` | VARCHAR(32) | Nie | — | Główna platforma (pierwsza, gdy jest ich wiele); pełna lista to klucze scopes |
| `scopes` | TEXT | Nie | — | Odwzorowanie JSON platforma → lista scope, np. `{"local":["site.apps.read","own"]}`; stare dane to tablica scope, przeliczana według audience podczas odczytu |
| `resources` | TEXT | Tak | NULL | Lista dozwolonych zasobów pogrupowana według platformy (JSON, np. `{"space":{"sites":["my-site"]}}`); stare dane to `{"sites":[...]}` |
| `full_access` | TINYINT(1) | Nie | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Tak | NULL | Która aplikacja OAuth go wystawiła; jeśli niepuste, klucz może pozostać tylko na tej platformie |
| `expires_at` | DATETIME | Nie | — | Czas |
| `last_used_at` | DATETIME | Tak | NULL | Czas |
| `last_ip` | VARCHAR(45) | Tak | NULL | — |
| `revoked_at` | DATETIME | Tak | NULL | Czas |
| `revoked_reason` | VARCHAR(16) | Tak | NULL | `manual` = unieważniony ręcznie, `expired` = automatycznie unieważniony po wygaśnięciu |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |
| `updated_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas ostatniej modyfikacji |

Indeksy: klucz główny `PRIMARY` (id); unikalny `uk_bot_keys_uid` (key_uid); unikalny `uk_bot_keys_hash` (token_hash); zwykły `idx_bot_keys_user` (user_id); zwykły `idx_bot_keys_expires` (expires_at)

### bot_approvals

Zdarzenia zatwierdzania BotKey na tej stronie. Payload i hash są ustalane podczas tworzenia; to, co zostaje wykonane po zatwierdzeniu, to dokładnie ta treść.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny auto-inkrementowany |
| `approval_uid` | CHAR(26) | Nie | — | — |
| `key_id` | INT | Nie | — | — |
| `key_uid` | CHAR(26) | Nie | — | — |
| `user_id` | INT | Nie | — | Konto właściciela (`users.id`) |
| `audience` | VARCHAR(32) | Nie | — | — |
| `scope` | VARCHAR(96) | Nie | — | — |
| `action` | VARCHAR(64) | Nie | — | — |
| `summary` | TEXT | Nie | — | — |
| `payload` | TEXT | Nie | — | — |
| `payload_hash` | CHAR(64) | Nie | — | SHA-256 akcji + zawartości wejściowej; zarówno zatwierdzanie, jak i wykonanie opiera się na nim |
| `status` | VARCHAR(16) | Nie | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Tak | NULL | — |
| `user_agent` | VARCHAR(255) | Tak | NULL | UA klienta |
| `expires_at` | DATETIME | Nie | — | Czas |
| `decided_at` | DATETIME | Tak | NULL | Czas |
| `decided_ip` | VARCHAR(45) | Tak | NULL | — |
| `executed_at` | DATETIME | Tak | NULL | Czas |
| `result` | MEDIUMTEXT | Tak | NULL | — |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |

Indeksy: klucz główny `PRIMARY` (id); unikalny `uk_bot_approvals_uid` (approval_uid); zwykły `idx_bot_approvals_key` (key_id); zwykły `idx_bot_approvals_user_status` (user_id, status); zwykły `idx_bot_approvals_hash` (payload_hash); zwykły `idx_bot_approvals_expires` (expires_at)

### bot_events

Lekki dziennik zdarzeń BotKey. Rejestruje wywołania kluczy, zatwierdzenia, wyniki wykonania i IP źródłowe; oryginalny klucz nie jest przechowywany.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `id` | BIGINT | Nie | — | Klucz główny auto-inkrementowany |
| `key_id` | INT | Tak | NULL | — |
| `key_uid` | CHAR(26) | Tak | NULL | — |
| `user_id` | INT | Tak | NULL | Konto właściciela (`users.id`) |
| `audience` | VARCHAR(32) | Nie | '' | — |
| `scope` | VARCHAR(96) | Nie | '' | — |
| `action` | VARCHAR(64) | Nie | '' | — |
| `status` | VARCHAR(16) | Nie | '' | Znacznik statusu |
| `detail` | TEXT | Tak | NULL | — |
| `ip` | VARCHAR(45) | Tak | NULL | — |
| `user_agent` | VARCHAR(255) | Tak | NULL | UA klienta |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |

Indeksy: klucz główny `PRIMARY` (id); zwykły `idx_bot_events_user` (user_id); zwykły `idx_bot_events_key` (key_id); zwykły `idx_bot_events_created` (created_at)
