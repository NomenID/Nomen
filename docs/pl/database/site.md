# Tabele bazy danych: witryny i treść

> Ta strona jest generowana przez `code-scripts/docgen.php`; po zmianie kodu po prostu wygeneruj ją ponownie. Ręczne zmiany zostaną nadpisane.
>
> Źródła: `database/schema.sql` i `docs-internal/docmeta/tables.json`

## Witryny i treść

### site_settings

Ustawienia witryny, które można zmieniać na stronie «Ustawienia» w panelu administracyjnym. Są przechowywane jako pary klucz–wartość i nadpisują domyślne wartości o tej samej nazwie z `config/`.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Nie | — | — |
| `v` | TEXT | Nie | — | — |

Indeksy: klucz główny `PRIMARY` (k)

### app_meta

Metadane witryny. Rejestrują zainstalowaną wersję i stan aktualizacji; `php bin/nomen upgrade` na ich podstawie określa, czy są migracje do uruchomienia.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Nie | — | — |
| `v` | TEXT | Nie | — | — |

Indeksy: klucz główny `PRIMARY` (k)

### activity_logs

Dziennik aktywności. Logowania, zmiany hasła i operacje administracyjne są tutaj rejestrowane; panel administracyjny wyświetla je według UNID, a wtyczki zapisują je przez `ActivityLog::record`.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `id` | BIGINT | Nie | — | klucz główny z autoinkrementacją |
| `unid` | CHAR(26) | Nie | — | identyfikator zewnętrzny (26-znakowy ULID, tylko on jest pokazywany w interfejsie) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | Nie | user | — |
| `actor_id` | INT | Tak | NULL | — |
| `actor_username` | VARCHAR(64) | Tak | NULL | — |
| `action` | VARCHAR(64) | Nie | — | — |
| `category` | VARCHAR(32) | Nie | — | — |
| `level` | VARCHAR(16) | Nie | blue | — |
| `target_type` | VARCHAR(32) | Tak | NULL | — |
| `target_id` | VARCHAR(64) | Tak | NULL | — |
| `target_name` | VARCHAR(255) | Tak | NULL | — |
| `summary` | VARCHAR(255) | Tak | NULL | — |
| `changes` | MEDIUMTEXT | Tak | — | — |
| `ip_address` | VARCHAR(45) | Tak | NULL | IP klienta |
| `user_agent` | VARCHAR(500) | Tak | NULL | UA klienta |
| `device_name` | VARCHAR(100) | Tak | NULL | — |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | czas utworzenia |

Indeksy: unikalny `uk_unid` (unid); klucz główny `PRIMARY` (id); zwykły `idx_actor` (actor_type, actor_id, created_at); zwykły `idx_action` (action, created_at); zwykły `idx_category` (category, created_at); zwykły `idx_level` (level, created_at); zwykły `idx_created` (created_at)

### notifications

Powiadomienia w witrynie. `notification.created` jest wyzwalane dopiero po zapisaniu wiersza; o tym, czy wysłać e-mail, decyduje przełącznik kategorii użytkownika.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `id` | BIGINT | Nie | — | klucz główny z autoinkrementacją |
| `user_id` | INT | Nie | — | konto właściciela (`users.id`) |
| `category` | VARCHAR(20) | Nie | — | — |
| `title` | VARCHAR(190) | Nie | — | — |
| `body` | TEXT | Nie | — | — |
| `link` | VARCHAR(500) | Tak | NULL | — |
| `link_text` | VARCHAR(50) | Tak | NULL | — |
| `dedupe_key` | VARCHAR(64) | Tak | NULL | — |
| `email_sent_at` | DATETIME | Tak | NULL | czas |
| `read_at` | DATETIME | Tak | NULL | czas |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | czas utworzenia |

Indeksy: klucz główny `PRIMARY` (id); unikalny `uk_user_dedupe` (user_id, dedupe_key); zwykły `idx_user_read` (user_id, read_at)

### user_notification_settings

Przełączniki kategorii powiadomień. Brak rekordu oznacza, że wszystko działa na wartościach domyślnych; wiersz jest zapisywany tylko dla kategorii, którą użytkownik zmienił.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `user_id` | INT | Nie | — | konto właściciela (`users.id`) |
| `notify_system_important` | TINYINT | Nie | 1 | — |
| `notify_system_general` | TINYINT | Nie | 0 | — |
| `notify_system_interact` | TINYINT | Nie | 0 | — |
| `updated_at` | DATETIME | Nie | CURRENT_TIMESTAMP | czas ostatniej modyfikacji |

Indeksy: klucz główny `PRIMARY` (user_id)

### cache_items

Tabela używana przez sterownik pamięci podręcznej w bazie danych. Gdy Redis nie jest skonfigurowany, pamięć podręczna trafia tutaj; dla każdego klucza zapisywany jest czas wygaśnięcia i zserializowana wartość.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `k` | VARCHAR(191) | Nie | — | — |
| `v` | MEDIUMTEXT | Nie | — | — |
| `expires_at` | INT | Nie | — | czas |

Indeksy: klucz główny `PRIMARY` (k); zwykły `idx_expires_at` (expires_at)

### scheduled_tasks

Stan uruchamiania zadań zaplanowanych. Jedno zadanie = jeden wiersz; zapisywane są interwał, następny czas uruchomienia, blokada zajętości i ostatni wynik. Wszystkie kolumny czasu to znaczniki czasu Unix.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Nie | — | id zadania; rdzeń używa `core.tick`, wtyczki używają `slug.name` |
| `interval_seconds` | INT | Nie | 300 | interwał zadeklarowany przez zadanie, tylko do wyświetlania w panelu administracyjnym; o rzeczywistym terminie decyduje `next_run_at` |
| `next_run_at` | BIGINT | Nie | 0 | następny termin; 0 oznacza, że wykona się przy następnym heartbeat |
| `running_until` | BIGINT | Nie | 0 | czas wygaśnięcia blokady zajętości; 0 oznacza, że jest wolna |
| `last_run_at` | BIGINT | Nie | 0 | czas rozpoczęcia poprzedniego uruchomienia |
| `last_finished_at` | BIGINT | Nie | 0 | czas zakończenia poprzedniego uruchomienia |
| `last_status` | VARCHAR(16) | Nie | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | Nie | '' | komunikat błędu poprzedniej porażki; czyszczony przy sukcesie |
| `failures` | INT | Nie | 0 | liczba kolejnych porażek; zerowana po jednym sukcesie |

Indeksy: klucz główny `PRIMARY` (name)

### scheduled_queue

Kolejka zadań jednorazowych. `Schedule::soon()` zapisuje tu id zadania, payload i czas wygaśnięcia; wykonanie następuje przy następnym heartbeat. Callbacki są rejestrowane w `schedule.handlers`; domknięcia nie są przechowywane.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `id` | BIGINT | Nie | — | klucz główny z autoinkrementacją |
| `task` | VARCHAR(64) | Nie | — | id zadania kolejki, odpowiada callbackowi zarejestrowanemu w `schedule.handlers` |
| `payload` | MEDIUMTEXT | Nie | — | ciąg JSON, dane otrzymywane przez callback |
| `due_at` | BIGINT | Nie | 0 | czas wygaśnięcia, znacznik czasu Unix |
| `created_at` | BIGINT | Nie | 0 | czas dodania do kolejki |
| `claimed_until` | BIGINT | Nie | 0 | czas wygaśnięcia blokady wykonania; 0 oznacza, że jest wolna |
| `status` | VARCHAR(16) | Nie | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | Nie | '' | komunikat błędu ostatniej porażki |
| `finished_at` | BIGINT | Nie | 0 | czas zakończenia; 0 oznacza, że jeszcze nie zakończono |

Indeksy: klucz główny `PRIMARY` (id); zwykły `idx_scheduled_queue_due` (status, due_at); zwykły `idx_scheduled_queue_task` (task)

### scheduled_runs

Co ostatnio wykonał scheduler. Zadania zwykłe i zadania z kolejki mają po jednym wierszu; `Schedule::recentRuns()` i `Schedule::running()` odczytują tę tabelę. Rekordy starsze niż 7 dni są usuwane przez heartbeat.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `id` | BIGINT | Nie | — | klucz główny z autoinkrementacją |
| `task` | VARCHAR(64) | Nie | — | id zadania |
| `kind` | VARCHAR(16) | Nie | task | `task` (zadanie zwykłe) / `queue` (jednorazowe zadanie z kolejki) |
| `started_at` | BIGINT | Nie | 0 | czas rozpoczęcia |
| `finished_at` | BIGINT | Nie | 0 | czas zakończenia; 0 oznacza, że nadal działa |
| `status` | VARCHAR(16) | Nie | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | Nie | '' | komunikat błędu plus czas trwania; przy sukcesie tylko czas trwania |

Indeksy: klucz główny `PRIMARY` (id); zwykły `idx_scheduled_runs_started` (started_at); zwykły `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Rekordy wykonania migracji wtyczek. `php bin/nomen plugins migrate` na podstawie tabeli i nazwy pliku określa, które już zostały uruchomione.

| Pole | Typ | Nullable | Domyślne | Opis |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | Nie | — | — |
| `filename` | VARCHAR(191) | Nie | — | — |
| `applied_at` | DATETIME | Nie | CURRENT_TIMESTAMP | czas |

Indeksy: klucz główny `PRIMARY` (plugin, filename)
