# Tabele danych: odzyskiwanie konta i rodziny

> Ta strona jest generowana przez `code-scripts/docgen.php`; po zmianie kodu wygeneruj ją ponownie — ręczne edycje zostaną nadpisane.
>
> Źródło: `database/schema.sql` i `docs-internal/docmeta/tables.json`

## Odzyskiwanie konta i rodziny

### account_recovery_requests

Zgłoszenia dotyczące odzyskania konta. Wypełnione przez użytkownika dane, przesłane materiały dowodowe, decyzja administratora i jednorazowy token odzyskiwania są tu przechowywane.

| Pole | Typ | Może być puste | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | nie | — | klucz główny z autoinkrementacją |
| `unid` | CHAR(26) | nie | — | numer zewnętrzny (26-znakowy ULID, tylko ten jest wyświetlany w interfejsie) |
| `user_id` | INT | nie | — | konto, do którego należy (`users.id`) |
| `username` | VARCHAR(64) | nie | — | — |
| `account_email` | VARCHAR(255) | tak | NULL | — |
| `birth_date_input` | DATE | tak | NULL | — |
| `gender_input` | VARCHAR(32) | tak | NULL | — |
| `birth_date_match` | TINYINT(1) | tak | NULL | — |
| `gender_match` | TINYINT(1) | tak | NULL | — |
| `description` | TEXT | tak | — | — |
| `contact_email` | VARCHAR(255) | nie | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | nie | pending | oznaczenie statusu |
| `admin_note` | TEXT | tak | — | — |
| `skip_extra_methods` | TINYINT(1) | nie | 0 | — |
| `reviewed_by` | INT | tak | NULL | — |
| `reviewed_at` | DATETIME | tak | NULL | czas |
| `recovery_token_hash` | CHAR(128) | tak | NULL | — |
| `recovery_token_expires_at` | DATETIME | tak | NULL | czas |
| `recovery_token_used_at` | DATETIME | tak | NULL | czas |
| `completed_at` | DATETIME | tak | NULL | czas |
| `admin_email_notify_at` | DATETIME | tak | NULL | czas |
| `ip_address` | VARCHAR(45) | tak | NULL | IP klienta |
| `user_agent` | VARCHAR(500) | tak | NULL | UA klienta |
| `created_at` | DATETIME | nie | CURRENT_TIMESTAMP | czas utworzenia |

Indeksy: unikalny `uk_unid` (unid); klucz główny `PRIMARY` (id); zwykły `idx_user` (user_id); zwykły `idx_status_created` (status, created_at); zwykły `idx_token` (recovery_token_hash)

### family_groups

Grupy rodzinne. Używane tylko po włączeniu opcjonalnej funkcji `guardians`; konto osoby niepełnoletniej należy do jednej grupy rodzinnej.

| Pole | Typ | Może być puste | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | nie | — | klucz główny z autoinkrementacją |
| `unid` | CHAR(26) | nie | — | numer zewnętrzny (26-znakowy ULID, tylko ten jest wyświetlany w interfejsie) |
| `status` | VARCHAR(16) | nie | unclaimed | oznaczenie statusu |
| `created_at` | DATETIME | nie | CURRENT_TIMESTAMP | czas utworzenia |
| `claimed_at` | DATETIME | tak | NULL | czas |
| `updated_at` | DATETIME | nie | CURRENT_TIMESTAMP | czas ostatniej modyfikacji |

Indeksy: unikalny `uk_unid` (unid); klucz główny `PRIMARY` (id)

### family_members

Członkowie rodziny i relacje opieki. Rejestruje, kto jest opiekunem kogo, czy zaproszenie zostało przyjęte oraz czy relacja została już rozwiązana.

| Pole | Typ | Może być puste | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | nie | — | klucz główny z autoinkrementacją |
| `group_id` | INT | nie | — | — |
| `kind` | VARCHAR(8) | nie | — | — |
| `user_id` | INT | tak | NULL | konto, do którego należy (`users.id`) |
| `email` | VARCHAR(255) | tak | NULL | — |
| `relationship` | VARCHAR(16) | tak | NULL | — |
| `status` | VARCHAR(16) | nie | — | oznaczenie statusu |
| `consent_at` | DATETIME | tak | NULL | czas |
| `release_requested_at` | DATETIME | tak | NULL | czas |
| `independent_at` | DATETIME | tak | NULL | czas |
| `independent_reason` | VARCHAR(16) | tak | NULL | — |
| `left_at` | DATETIME | tak | NULL | czas |
| `created_at` | DATETIME | nie | CURRENT_TIMESTAMP | czas utworzenia |
| `updated_at` | DATETIME | nie | CURRENT_TIMESTAMP | czas ostatniej modyfikacji |

Indeksy: klucz główny `PRIMARY` (id); zwykły `idx_group` (group_id); zwykły `idx_user_kind` (user_id, kind); zwykły `idx_guardian_email` (email)
